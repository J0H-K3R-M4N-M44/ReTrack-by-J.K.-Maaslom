<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class ReceiptModel
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function getLatestForTicket(int $ticketId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT r.*, ut.full_name AS technician_name, uv.full_name AS validator_name
             FROM receipts r
             INNER JOIN users ut ON ut.id = r.technician_id
             LEFT JOIN users uv ON uv.id = r.validated_by_user_id
             WHERE r.ticket_id = :tid
             ORDER BY r.id DESC LIMIT 1'
        );
        $stmt->execute(['tid' => $ticketId]);
        $receipt = $stmt->fetch();
        if (!$receipt) {
            return null;
        }
        $iStmt = $this->pdo->prepare(
            'SELECT ri.*, s.sku AS supply_sku, s.selling_price AS catalog_selling_price, s.name AS supply_name
             FROM receipt_items ri
             LEFT JOIN supplies s ON s.id = ri.supply_id
             WHERE ri.receipt_id = :rid
             ORDER BY ri.id ASC'
        );
        $iStmt->execute(['rid' => $receipt['id']]);
        $receipt['items'] = $iStmt->fetchAll();
        return $receipt;
    }

    public function createReceipt(int $ticketId, ?int $quoteId, int $technicianId, array $items, ?string $notes, float $approvedQuoteTotal): int
    {
        $owned = !$this->pdo->inTransaction();
        if ($owned) {
            $this->pdo->beginTransaction();
        }
        try {
            $total = 0.0;
            foreach ($items as $item) {
                $total += max(1, (int) $item['qty']) * max(0, (float) $item['unit_price']);
            }
            $hasMismatch = abs($total - $approvedQuoteTotal) > 0.01 ? 1 : 0;

            $stmt = $this->pdo->prepare(
                'INSERT INTO receipts (ticket_id, quote_id, technician_id, notes, total_amount, has_mismatch, created_at)
                 VALUES (:tid, :qid, :tech_id, :notes, :total, :mismatch, NOW())'
            );
            $stmt->execute([
                'tid' => $ticketId,
                'qid' => $quoteId,
                'tech_id' => $technicianId,
                'notes' => $notes,
                'total' => $total,
                'mismatch' => $hasMismatch,
            ]);
            $receiptId = (int) $this->pdo->lastInsertId();

            $iStmt = $this->pdo->prepare(
                'INSERT INTO receipt_items (receipt_id, supply_id, item_type, description, qty, unit_price, line_total, created_at)
                 VALUES (:rid, :sid, :type, :desc, :qty, :price, :total, NOW())'
            );
            foreach ($items as $item) {
                $qty = max(1, (int) $item['qty']);
                $price = max(0, (float) $item['unit_price']);
                $supplyId = !empty($item['supply_id']) ? (int) $item['supply_id'] : null;
                $iStmt->execute([
                    'rid' => $receiptId,
                    'sid' => $supplyId,
                    'type' => $item['item_type'],
                    'desc' => trim($item['description']),
                    'qty' => $qty,
                    'price' => $price,
                    'total' => $qty * $price,
                ]);
            }

            if ($owned) {
                $this->pdo->commit();
            }
            return $receiptId;
        } catch (\Throwable $e) {
            if ($owned && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function markValidated(int $receiptId, int $userId): void
    {
        $this->pdo->prepare(
            'UPDATE receipts SET validated_by_user_id = :uid, validated_at = NOW() WHERE id = :id'
        )->execute(['uid' => $userId, 'id' => $receiptId]);
    }

    /**
     * Compare technician final receipt items against customer-accepted quote items.
     */
    public function compareWithQuote(?array $receipt, ?array $quote): array
    {
        $approvedItems = [];
        if ($quote && !empty($quote['items'])) {
            foreach ($quote['items'] as $qi) {
                if ((int) $qi['customer_accepted'] === 1) {
                    $approvedItems[] = $qi;
                }
            }
        }

        $receiptItems = $receipt['items'] ?? [];
        $quoteTotal = (float) ($quote['approved_total'] ?? 0);
        $receiptTotal = (float) ($receipt['total_amount'] ?? 0);
        $diff = $receiptTotal - $quoteTotal;

        // Build lookup by normalized description + type
        $quoteLookup = [];
        foreach ($approvedItems as $qi) {
            $key = strtolower(trim($qi['item_type'] . '|' . $qi['description']));
            $quoteLookup[$key] = $qi;
        }

        $annotatedReceiptItems = [];
        $hasLineMismatch = false;
        foreach ($receiptItems as $ri) {
            $key = strtolower(trim($ri['item_type'] . '|' . $ri['description']));
            $status = 'matched';
            if (!isset($quoteLookup[$key])) {
                $status = 'added';
                $hasLineMismatch = true;
            } elseif ((int) $quoteLookup[$key]['qty'] !== (int) $ri['qty'] || abs((float) $quoteLookup[$key]['unit_price'] - (float) $ri['unit_price']) > 0.01) {
                $status = 'changed';
                $hasLineMismatch = true;
            }
            $ri['match_status'] = $status;
            $ri['catalog_price'] = isset($ri['catalog_selling_price']) && $ri['catalog_selling_price'] !== null
                ? (float) $ri['catalog_selling_price']
                : null;
            $ri['catalog_diff'] = $ri['catalog_price'] !== null
                ? round((float) $ri['unit_price'] - $ri['catalog_price'], 2)
                : null;
            $annotatedReceiptItems[] = $ri;
        }

        return [
            'approved_items' => $approvedItems,
            'receipt_items' => $annotatedReceiptItems,
            'quote_total' => $quoteTotal,
            'receipt_total' => $receiptTotal,
            'difference' => $diff,
            'has_mismatch' => $hasLineMismatch || abs($diff) > 0.01,
        ];
    }
}
