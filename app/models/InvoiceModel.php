<?php

namespace App\Models;

use App\Core\Database;
use App\Services\AuditLogger;
use App\Services\CodeGenerator;
use App\Services\InvoiceAmounts;
use PDO;

class InvoiceModel
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function findByTicketId(int $ticketId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM invoices WHERE ticket_id = :tid LIMIT 1');
        $stmt->execute(['tid' => $ticketId]);
        $inv = $stmt->fetch();
        if (!$inv) {
            return null;
        }
        $pStmt = $this->pdo->prepare(
            'SELECT p.*, u.full_name AS recorded_by_name
             FROM payments p
             INNER JOIN users u ON u.id = p.recorded_by_user_id
             WHERE p.invoice_id = :iid
             ORDER BY p.paid_at DESC'
        );
        $pStmt->execute(['iid' => $inv['id']]);
        $inv['payments'] = $pStmt->fetchAll();
        return $inv;
    }

    /**
     * Create invoice (if not exists) and record a payment.
     */
    public function createAndPay(
        array $ticket,
        int $cashierId,
        float $subtotal,
        float $diagnosticFee,
        string $paymentMethod,
        float $paymentAmount,
        ?string $referenceNo
    ): int {
        $owned = !$this->pdo->inTransaction();
        if ($owned) {
            $this->pdo->beginTransaction();
        }
        try {
            // Lock the parent row even before an invoice exists. Two sessions
            // cannot both create an initial invoice for the same ticket.
            $ticketLock = $this->pdo->prepare('SELECT * FROM tickets WHERE id = :id FOR UPDATE');
            $ticketLock->execute(['id' => (int) ($ticket['id'] ?? 0)]);
            $currentTicket = $ticketLock->fetch();
            if (!$currentTicket || (int) $currentTicket['branch_id'] !== (int) ($ticket['branch_id'] ?? 0)) {
                throw new \RuntimeException('The ticket changed. Refresh it before recording payment.');
            }
            $ticket = $currentTicket;
            $exSt = $this->pdo->prepare('SELECT * FROM invoices WHERE ticket_id = :tid LIMIT 1 FOR UPDATE');
            $exSt->execute(['tid' => (int) $ticket['id']]);
            $existing = $exSt->fetch() ?: null;

            $receipt = null;
            if (!$existing) {
                $receiptQuery = $this->pdo->prepare('SELECT total_amount, validated_at FROM receipts WHERE ticket_id = :tid ORDER BY id DESC LIMIT 1 FOR UPDATE');
                $receiptQuery->execute(['tid' => (int) $ticket['id']]);
                $receipt = $receiptQuery->fetch() ?: null;
            }
            $amounts = InvoiceAmounts::forTicket($ticket, $receipt, $existing);
            if (!$amounts['ready']) {
                throw new \RuntimeException($amounts['message']);
            }
            try {
                $paymentCents = InvoiceAmounts::cents($paymentAmount, 'Payment amount');
            } catch (\InvalidArgumentException $error) {
                throw new \RuntimeException($error->getMessage(), 0, $error);
            }
            if ($amounts['remaining_cents'] > 0 && $paymentCents <= 0) {
                throw new \RuntimeException('Payment amount must be greater than ₱0.00.');
            }
            if ($paymentCents > $amounts['remaining_cents']) {
                throw new \RuntimeException('Payment amount exceeds remaining balance (' . \App\Core\Helpers::formatPeso($amounts['remaining_balance']) . ').');
            }
            if (!in_array($paymentMethod, ['Cash', 'GCash', 'Maya', 'Bank Transfer', 'Card'], true)) {
                throw new \RuntimeException('Choose a supported payment method.');
            }
            $referenceNo = trim((string) $referenceNo);
            if (mb_strlen($referenceNo) > 100) {
                throw new \RuntimeException('Payment reference must not exceed 100 characters.');
            }

            // The public signature keeps existing callers compatible. The posted
            // subtotal and diagnosticFee never determine a new invoice's charges.
            $subtotal = $amounts['subtotal'];
            $diagnosticFee = $amounts['diagnostic_fee'];
            $totalAmount = $amounts['total_amount'];
            $paymentAmount = $paymentCents / 100;

            if (!$existing) {
                $invoiceNo = CodeGenerator::generateInvoiceNumber();
                $stmt = $this->pdo->prepare(
                    "INSERT INTO invoices (invoice_number, ticket_id, branch_id, cashier_id, subtotal, diagnostic_fee, total_amount, amount_paid, payment_status, created_at)
                     VALUES (:inv_no, :tid, :bid, :cid, :sub, :diag, :total, 0.00, 'Unpaid', NOW())"
                );
                $stmt->execute([
                    'inv_no' => $invoiceNo,
                    'tid' => $ticket['id'],
                    'bid' => $ticket['branch_id'],
                    'cid' => $cashierId,
                    'sub' => $subtotal,
                    'diag' => $diagnosticFee,
                    'total' => $totalAmount,
                ]);
                $invoiceId = (int) $this->pdo->lastInsertId();
            } else {
                $invoiceId = (int) $existing['id'];
            }

            if ($paymentAmount > 0) {
                $this->pdo->prepare(
                    'INSERT INTO payments (invoice_id, ticket_id, recorded_by_user_id, payment_method, amount, reference_no, paid_at, created_at)
                     VALUES (:iid, :tid, :uid, :method, :amt, :ref, NOW(), NOW())'
                )->execute([
                    'iid' => $invoiceId,
                    'tid' => $ticket['id'],
                    'uid' => $cashierId,
                    'method' => $paymentMethod,
                    'amt' => $paymentAmount,
                    'ref' => $referenceNo ?: null,
                ]);
            }

            $newPaidCents = $amounts['total_cents'] - $amounts['remaining_cents'] + $paymentCents;
            $newPaid = $newPaidCents / 100;
            $status = 'Unpaid';
            if ($amounts['total_cents'] === 0) {
                $status = 'Paid';
            } elseif ($newPaidCents === $amounts['total_cents']) {
                $status = 'Paid';
            } elseif ($newPaidCents > 0) {
                $status = 'Partial';
            }

            $this->pdo->prepare(
                'UPDATE invoices SET amount_paid = :paid, payment_status = :status, updated_at = NOW() WHERE id = :id'
            )->execute(['paid' => $newPaid, 'status' => $status, 'id' => $invoiceId]);

            AuditLogger::log(
                'PAYMENT_RECORDED',
                'invoice',
                $invoiceId,
                (int) $ticket['id'],
                sprintf('Recorded %s payment of PHP %.2f (Status: %s)', $paymentMethod, $paymentAmount, $status)
            );

            if ($owned) {
                $this->pdo->commit();
            }

            return $invoiceId;
        } catch (\Throwable $e) {
            if ($owned && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function listFiltered(array $filters = []): array
    {
        $sql = 'SELECT i.*, t.ticket_code, t.brand, t.model, t.status AS ticket_status,
                       c.full_name AS customer_name, b.name AS branch_name, u.full_name AS cashier_name
                FROM invoices i
                INNER JOIN tickets t ON t.id = i.ticket_id
                INNER JOIN customers c ON c.id = t.customer_id
                INNER JOIN branches b ON b.id = i.branch_id
                INNER JOIN users u ON u.id = i.cashier_id
                WHERE 1=1';
        $params = [];

        if (!empty($filters['branch_id'])) {
            $sql .= ' AND i.branch_id = :branch_id';
            $params['branch_id'] = (int) $filters['branch_id'];
        }
        if (!empty($filters['from_date'])) {
            $sql .= ' AND DATE(i.created_at) >= :from_date';
            $params['from_date'] = $filters['from_date'];
        }
        if (!empty($filters['to_date'])) {
            $sql .= ' AND DATE(i.created_at) <= :to_date';
            $params['to_date'] = $filters['to_date'];
        }

        $sql .= ' ORDER BY i.created_at DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
