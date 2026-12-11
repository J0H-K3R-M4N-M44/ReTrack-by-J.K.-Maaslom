<?php

namespace App\Models;

use App\Core\Database;
use App\Core\Helpers;
use PDO;

class QuoteModel
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function getLatestForTicket(int $ticketId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT q.*, ut.full_name AS technician_name, ua.full_name AS admin_name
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
        $this->pdo->beginTransaction();
        try {
            $verStmt = $this->pdo->prepare('SELECT COALESCE(MAX(version), 0) FROM quotes WHERE ticket_id = :tid');
            $verStmt->execute(['tid' => $ticketId]);
            $version = ((int) $verStmt->fetchColumn()) + 1;

            $subtotal = 0.0;
            foreach ($items as $item) {
                $subtotal += ((int) $item['qty']) * ((float) $item['unit_price']);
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
                    'total' => $qty * $price,
                    'opt' => !empty($item['is_optional']) ? 1 : 0,
                ]);
            }

            $this->pdo->commit();
            return $quoteId;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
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

        // Approve: compute approved total based on mandatory items + accepted optional items
        $approvedTotal = 0.0;
        $acceptedMap = array_map('intval', $acceptedOptionalIds);

        foreach ($quote['items'] as $item) {
            $isAccepted = 1;
            if ((int) $item['is_optional'] === 1) {
                $isAccepted = in_array((int) $item['id'], $acceptedMap, true) ? 1 : 0;
            }
            $this->pdo->prepare('UPDATE quote_items SET customer_accepted = :acc WHERE id = :id')
                ->execute(['acc' => $isAccepted, 'id' => $item['id']]);
            if ($isAccepted) {
                $approvedTotal += (float) $item['line_total'];
            }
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
