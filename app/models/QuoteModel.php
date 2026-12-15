<?php

namespace App\Models;

use App\Core\Database;
use App\Core\Helpers;
use App\Services\InvoiceAmounts;
use PDO;

class QuoteModel
{
    private const CUSTOMER_STATUSES = [
        'Awaiting Customer Approval', 'Approved by Customer', 'Denied by Customer', 'Expired',
    ];
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function getLatestForTicket(int $ticketId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT q.*, (q.expires_at IS NOT NULL AND q.expires_at <= NOW()) AS is_overdue, ut.full_name AS technician_name, ua.full_name AS admin_name
             FROM quotes q
             INNER JOIN users ut ON ut.id = q.technician_id
             LEFT JOIN users ua ON ua.id = q.admin_id
             WHERE q.ticket_id = :tid
             ORDER BY q.version DESC, q.id DESC
             LIMIT 1'
        );
        $stmt->execute(['tid' => $ticketId]);
        $quote = $stmt->fetch();
        if (!$quote) {
            return null;
        }
        $quote['items'] = $this->getItems((int) $quote['id']);
        return $quote;
    }

    /**
     * Fetch all quote versions for a ticket (newest first), optionally filtered to prior versions
     * or statuses visible to customers.
     */
    public function listVersionsForTicket(int $ticketId, bool $excludeLatest = false, ?array $onlyStatuses = null): array
    {
        $sql = 'SELECT q.*, ut.full_name AS technician_name, ua.full_name AS admin_name
                FROM quotes q
                INNER JOIN users ut ON ut.id = q.technician_id
                LEFT JOIN users ua ON ua.id = q.admin_id
                WHERE q.ticket_id = :tid';
        $params = ['tid' => $ticketId];

        if (!empty($onlyStatuses)) {
            $inKeys = [];
            foreach (array_values($onlyStatuses) as $idx => $st) {
                $k = 'st_' . $idx;
                $inKeys[] = ':' . $k;
                $params[$k] = $st;
            }
            $sql .= ' AND q.status IN (' . implode(',', $inKeys) . ')';
        }
        $sql .= ' ORDER BY q.version DESC, q.id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        if ($excludeLatest && !empty($rows)) {
            array_shift($rows);
        }

        foreach ($rows as &$r) {
            $r['items'] = $this->getItems((int) $r['id']);
        }
        unset($r);

        return $rows;
    }

    public function listCustomerVersionsForTicket(int $ticketId): array
    {
        return $this->listVersionsForTicket($ticketId, false, self::CUSTOMER_STATUSES);
    }

    public static function isCustomerVisible(array $quote): bool
    {
        return in_array($quote['status'], self::CUSTOMER_STATUSES, true);
    }

    /**
     * Select required items and the requested optional items from this quote only.
     */
    public static function customerSelection(array $items, array $optionalIds): array
    {
        $selected = array_filter($items, static fn(array $item): bool =>
            !(int) $item['is_optional'] || in_array((int) $item['id'], $optionalIds, true)
        );
        $totalCents = 0;
        foreach ($selected as $item) {
            $totalCents += (int) round((float) $item['line_total'] * 100);
        }
        return ['items' => array_values($selected), 'total_cents' => $totalCents];
    }

    public function findById(int $quoteId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM quotes WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $quoteId]);
        $quote = $stmt->fetch();
        if (!$quote) {
            return null;
        }
        $quote['items'] = $this->getItems((int) $quote['id']);
        return $quote;
    }

    public function getItems(int $quoteId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM quote_items WHERE quote_id = :qid ORDER BY is_optional ASC, id ASC');
        $stmt->execute(['qid' => $quoteId]);
        return $stmt->fetchAll();
    }

    /**
     * Batch-fetch quote items keyed by quote_id to prevent N+1 queries.
     *
     * @param int[] $quoteIds
     * @return array<int, array>
     */
    public function getItemsForQuotes(array $quoteIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $quoteIds), static fn(int $id): bool => $id > 0)));
        if (empty($ids)) {
            return [];
        }
        $placeholders = [];
        $params = [];
        foreach ($ids as $idx => $id) {
            $k = 'q_' . $idx;
            $placeholders[] = ':' . $k;
            $params[$k] = $id;
        }
        $stmt = $this->pdo->prepare(
            'SELECT * FROM quote_items WHERE quote_id IN (' . implode(',', $placeholders) . ') ORDER BY quote_id ASC, is_optional ASC, id ASC'
        );
        $stmt->execute($params);
        $grouped = [];
        foreach ($stmt->fetchAll() as $row) {
            $grouped[(int) $row['quote_id']][] = $row;
        }
        return $grouped;
    }

    /**
     * Batch-fetch quote revision histories keyed by ticket_id.
     *
     * @param int[] $ticketIds
     * @return array<int, array>
     */
    public function listVersionsForTickets(array $ticketIds, bool $excludeLatest = true): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ticketIds), static fn(int $id): bool => $id > 0)));
        if (empty($ids)) {
            return [];
        }
        $placeholders = [];
        $params = [];
        foreach ($ids as $idx => $id) {
            $k = 't_' . $idx;
            $placeholders[] = ':' . $k;
            $params[$k] = $id;
        }
        $stmt = $this->pdo->prepare(
            'SELECT q.*, ut.full_name AS technician_name, ua.full_name AS admin_name
             FROM quotes q
             INNER JOIN users ut ON ut.id = q.technician_id
             LEFT JOIN users ua ON ua.id = q.admin_id
             WHERE q.ticket_id IN (' . implode(',', $placeholders) . ')
             ORDER BY q.ticket_id ASC, q.version DESC, q.id DESC'
        );
        $stmt->execute($params);

        $byTicket = [];
        $allIds = [];
        foreach ($stmt->fetchAll() as $row) {
            $tid = (int) $row['ticket_id'];
            $byTicket[$tid][] = $row;
            $allIds[] = (int) $row['id'];
        }

        if ($excludeLatest) {
            foreach ($byTicket as $tid => $list) {
                array_shift($list);
                $byTicket[$tid] = $list;
            }
        }

        $itemsMap = $this->getItemsForQuotes($allIds);
        foreach ($byTicket as $tid => &$list) {
            foreach ($list as &$qRow) {
                $qRow['items'] = $itemsMap[(int) $qRow['id']] ?? [];
            }
            unset($qRow);
        }
        unset($list);

        return $byTicket;
    }

    public function createQuote(int $ticketId, int $technicianId, array $items, float $diagnosticFee): int
    {
        $owned = !$this->pdo->inTransaction();
        if ($owned) {
            $this->pdo->beginTransaction();
        }
        try {
            // Serializes separate browser sessions before checking the next version.
            $ticketLock = $this->pdo->prepare('SELECT status FROM tickets WHERE id = :id FOR UPDATE');
            $ticketLock->execute(['id' => $ticketId]);
            if ($ticketLock->fetchColumn() !== 'Diagnosing') {
                throw new \RuntimeException('Diagnosis is no longer open. Refresh the ticket before submitting a quote.');
            }
            $latestQuery = $this->pdo->prepare('SELECT version, status FROM quotes WHERE ticket_id = :tid ORDER BY version DESC, id DESC LIMIT 1 FOR UPDATE');
            $latestQuery->execute(['tid' => $ticketId]);
            $latest = $latestQuery->fetch();
            if ($latest && $latest['status'] !== 'Returned for Revision') {
                throw new \RuntimeException('A quote is already submitted for this ticket. Refresh to view its current status.');
            }
            $version = $latest ? (int) $latest['version'] + 1 : 1;

            if (!$items) {
                throw new \RuntimeException('Include at least one quote line item.');
            }
            $subtotalCents = 0;
            foreach ($items as &$item) {
                if (!is_array($item) || !is_string($item['description'] ?? null)
                    || trim($item['description']) === '' || mb_strlen(trim($item['description'])) > 255
                    || !in_array($item['item_type'] ?? '', ['Service', 'Part', 'Upgrade', 'Labor'], true)) {
                    throw new \RuntimeException('Each quote item needs a valid type and a description of up to 255 characters.');
                }
                $qty = filter_var($item['qty'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
                if ($qty === false) {
                    throw new \RuntimeException('Quote quantities must be positive whole numbers.');
                }
                try {
                    $priceCents = InvoiceAmounts::cents($item['unit_price'] ?? null, 'Quote unit price');
                } catch (\InvalidArgumentException $error) {
                    throw new \RuntimeException($error->getMessage(), 0, $error);
                }
                if ($priceCents > 0 && $qty > intdiv(InvoiceAmounts::MAX_CENTS - $subtotalCents, $priceCents)) {
                    throw new \RuntimeException('The quote total exceeds the supported amount.');
                }
                $subtotalCents += $qty * $priceCents;
                $item['qty'] = $qty;
                $item['unit_price'] = $priceCents / 100;
                $item['line_total'] = $qty * $priceCents / 100;
            }
            unset($item);
            $subtotal = $subtotalCents / 100;
            try {
                $diagnosticFee = InvoiceAmounts::cents($diagnosticFee, 'Diagnostic fee') / 100;
            } catch (\InvalidArgumentException $error) {
                throw new \RuntimeException($error->getMessage(), 0, $error);
            }

            $qStmt = $this->pdo->prepare(
                "INSERT INTO quotes (ticket_id, technician_id, version, status, subtotal, approved_total, diagnostic_fee, created_at)
                 VALUES (:tid, :tech_id, :ver, 'Pending Admin Validation', :subtotal, :approved_total, :diag_fee, NOW())"
            );
            $qStmt->execute([
                'tid' => $ticketId,
                'tech_id' => $technicianId,
                'ver' => $version,
                'subtotal' => $subtotal,
                'approved_total' => $subtotal,
                'diag_fee' => $diagnosticFee,
            ]);
            $quoteId = (int) $this->pdo->lastInsertId();

            $iStmt = $this->pdo->prepare(
                'INSERT INTO quote_items (quote_id, supply_id, item_type, description, qty, unit_price, line_total, is_optional, customer_accepted, created_at)
                 VALUES (:qid, :sid, :type, :desc, :qty, :price, :total, :opt, 1, NOW())'
            );
            foreach ($items as $item) {
                $qty = max(1, (int) $item['qty']);
                $price = max(0, (float) $item['unit_price']);
                $supplyId = !empty($item['supply_id']) ? (int) $item['supply_id'] : null;
                $iStmt->execute([
                    'qid' => $quoteId,
                    'sid' => $supplyId,
                    'type' => $item['item_type'],
                    'desc' => trim($item['description']),
                    'qty' => $qty,
                    'price' => $price,
                    'total' => $item['line_total'],
                    'opt' => !empty($item['is_optional']) ? 1 : 0,
                ]);
            }

            if ($owned) {
                $this->pdo->commit();
            }
            return $quoteId;
        } catch (\Throwable $e) {
            if ($owned && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function adminApprove(int $quoteId, int $adminId, ?string $remarks = null): void
    {
        $expiryDays = (int) Helpers::config('app.quote_expiry_days', 7);
        $this->pdo->prepare(
            "UPDATE quotes
             SET status = 'Awaiting Customer Approval',
                 admin_id = :admin_id,
                 admin_remarks = :remarks,
                 expires_at = DATE_ADD(NOW(), INTERVAL :days DAY),
                 updated_at = NOW()
             WHERE id = :id"
        )->execute([
            'admin_id' => $adminId,
            'remarks' => $remarks,
            'days' => $expiryDays,
            'id' => $quoteId,
        ]);
    }

    public function adminReturn(int $quoteId, int $adminId, string $remarks): void
    {
        $this->pdo->prepare(
            "UPDATE quotes
             SET status = 'Returned for Revision',
                 admin_id = :admin_id,
                 admin_remarks = :remarks,
                 updated_at = NOW()
             WHERE id = :id"
        )->execute([
            'admin_id' => $adminId,
            'remarks' => trim($remarks),
            'id' => $quoteId,
        ]);
    }

    /**
     * Customer approves or denies the quote, toggling optional upgrades individually.
     */
    public function customerRespond(int $quoteId, string $decision, array $acceptedOptionalIds = []): float
    {
        $quote = $this->findById($quoteId);
        if (!$quote) {
            throw new \RuntimeException('Quote not found.');
        }

        if ($decision === 'deny') {
            $this->pdo->prepare(
                "UPDATE quotes SET status = 'Denied by Customer', approved_total = 0.00, customer_responded_at = NOW() WHERE id = :id"
            )->execute(['id' => $quoteId]);
            return (float) $quote['diagnostic_fee'];
        }

        $selection = self::customerSelection($quote['items'], array_map('intval', $acceptedOptionalIds));
        $acceptedIds = array_column($selection['items'], 'id');
        $approvedTotal = $selection['total_cents'] / 100;
        $updateItem = $this->pdo->prepare('UPDATE quote_items SET customer_accepted = :acc WHERE id = :id');
        foreach ($quote['items'] as $item) {
            $updateItem->execute([
                'acc' => in_array($item['id'], $acceptedIds, true) ? 1 : 0,
                'id' => $item['id'],
            ]);
        }

        $this->pdo->prepare(
            "UPDATE quotes SET status = 'Approved by Customer', approved_total = :total, customer_responded_at = NOW() WHERE id = :id"
        )->execute(['total' => $approvedTotal, 'id' => $quoteId]);

        return $approvedTotal;
    }

    public function listPendingAdminValidation(?int $branchId = null): array
    {
        $sql = "SELECT q.*, t.ticket_code, t.brand, t.model, t.device_type,
                       b.name AS branch_name, c.full_name AS customer_name, ut.full_name AS technician_name
                FROM quotes q
                INNER JOIN tickets t ON t.id = q.ticket_id
                INNER JOIN branches b ON b.id = t.branch_id
                INNER JOIN customers c ON c.id = t.customer_id
                INNER JOIN users ut ON ut.id = q.technician_id
                WHERE q.status = 'Pending Admin Validation'";
        $params = [];
        if ($branchId !== null && $branchId > 0) {
            $sql .= ' AND t.branch_id = :branch_id';
            $params['branch_id'] = $branchId;
        }
        $sql .= ' ORDER BY q.created_at ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
