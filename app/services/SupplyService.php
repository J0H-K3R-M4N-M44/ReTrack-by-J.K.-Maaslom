<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\SupplyModel;
use PDO;

/**
 * SupplyService — Transactional Inventory Engine & State Machine.
 *
 * Enforces strict invariants:
 * - Row-level locking (SELECT ... FOR UPDATE) inside transactions on every stock mutation.
 * - stock_qty >= 0, reserved_qty >= 0, reserved_qty <= stock_qty.
 * - Strict branch isolation between ticket/invoice/request and supply rows.
 * - Strict state machine for supply_requests (no double-receiving or re-approving).
 * - Idempotent ticket reservation / consumption / release via ticket_part_allocations.
 */
class SupplyService
{
    private PDO $db;

    /** Allowed state transitions for supply_requests */
    private const REQUEST_TRANSITIONS = [
        'Pending'   => ['Approved', 'Rejected', 'Cancelled'],
        'Approved'  => ['Ordered', 'Rejected', 'Received'],
        'Ordered'   => ['Received'],
        'Received'  => [],
        'Rejected'  => [],
        'Cancelled' => [],
    ];

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Reserve branch stock for all accepted quote items linked to a supply_id.
     * Called when a customer approves a quote.
     */
    public function reserveForTicketQuote(int $ticketId, int $quoteId, ?int $actorId = null): ?array
    {
        $tSt = $this->db->prepare("SELECT id, branch_id, ticket_code, technician_id FROM tickets WHERE id = :id LIMIT 1");
        $tSt->execute(['id' => $ticketId]);
        $ticket = $tSt->fetch();
        if (!$ticket) {
            return null;
        }
        $branchId = (int) $ticket['branch_id'];

        $qSt = $this->db->prepare(
            "SELECT supply_id, SUM(qty) AS total_qty
             FROM quote_items
             WHERE quote_id = :qid AND supply_id IS NOT NULL AND (is_optional = 0 OR customer_accepted = 1)
             GROUP BY supply_id"
        );
        $qSt->execute(['qid' => $quoteId]);
        $needed = $qSt->fetchAll();
        if (empty($needed)) {
            return null;
        }

        $shortages = [];
        $ownTx = !$this->db->inTransaction();
        if ($ownTx) {
            $this->db->beginTransaction();
        }
        try {
            foreach ($needed as $row) {
                $supplyId = (int) $row['supply_id'];
                $qty = (int) $row['total_qty'];
                if ($qty <= 0) {
                    continue;
                }

                $sRow = $this->lockSupply($supplyId);
                if (!$sRow || (int) $sRow['branch_id'] !== $branchId) {
                    continue;
                }

                // Check existing allocation so repeated calls are idempotent
                $aSt = $this->db->prepare(
                    "SELECT id, qty_reserved, status FROM ticket_part_allocations
                     WHERE ticket_id = :tid AND supply_id = :sid FOR UPDATE"
                );
                $aSt->execute(['tid' => $ticketId, 'sid' => $supplyId]);
                $alloc = $aSt->fetch();

                $alreadyReserved = ($alloc && $alloc['status'] === 'Reserved') ? (int) $alloc['qty_reserved'] : 0;
                $delta = $qty - $alreadyReserved;
                if ($delta <= 0) {
                    continue;
                }

                $stockQty = (int) $sRow['stock_qty'];
                $reservedQty = (int) $sRow['reserved_qty'];
                $available = max(0, $stockQty - $reservedQty);

                // Reserve up to what is actually available, and record any shortfall for Admin/Tech alerts
                $toReserve = min($delta, $available);
                if ($toReserve < $delta) {
                    $shortages[] = sprintf('%s (SKU %s): need %d, reserved %d', $sRow['name'], $sRow['sku'], $qty, $alreadyReserved + $toReserve);
                }
                if ($toReserve <= 0) {
                    continue;
                }

                $newReserved = $reservedQty + $toReserve;
                $this->db->prepare("UPDATE supplies SET reserved_qty = :r WHERE id = :id")
                    ->execute(['r' => $newReserved, 'id' => $supplyId]);

                $finalReserved = $alreadyReserved + $toReserve;
                $this->db->prepare(
                    "INSERT INTO ticket_part_allocations (ticket_id, supply_id, qty_reserved, qty_consumed, status)
                     VALUES (:tid, :sid, :qr, 0, 'Reserved')
                     ON DUPLICATE KEY UPDATE qty_reserved = :qr2, status = 'Reserved'"
                )->execute([
                    'tid' => $ticketId,
                    'sid' => $supplyId,
                    'qr'  => $finalReserved,
                    'qr2' => $finalReserved,
                ]);

                $this->logMovement(
                    $supplyId,
                    $branchId,
                    'RESERVE',
                    -$toReserve,
                    $stockQty,
                    $stockQty,
                    'ticket',
                    $ticketId,
                    $actorId,
                    "Reserved {$toReserve} unit(s) for ticket {$ticket['ticket_code']} (Quote #{$quoteId})"
                );
            }

            if ($ownTx) {
                $this->db->commit();
            }
        } catch (\Throwable $e) {
            if ($ownTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        if (empty($shortages)) {
            return null;
        }
        $report = ['ticket'=>$ticket, 'shortages'=>$shortages, 'quote_id'=>$quoteId];
        if ($ownTx) {
            $this->notifyShortage($report);
        }
        return $report;
    }

    public function notifyShortage(array $report): void
    {
        $ticket = $report['ticket'];
        $ticketId = (int)$ticket['id'];
        $shortages = $report['shortages'];
        $quoteId = $report['quote_id'];
        $summary = implode('; ', $shortages);
        AuditLogger::log(
            'STOCK_RESERVATION_SHORTAGE',
            'ticket',
            $ticketId,
            $ticketId,
            "Approved quote #{$quoteId} stock shortage on {$ticket['ticket_code']}: {$summary}"
        );
        $notifier = new NotificationService();
        $notifier->notifyRole(
            'admin',
            null,
            'Stock Shortage on Approved Ticket ' . $ticket['ticket_code'],
            'Customer approved Quote #' . $quoteId . ', but branch stock is short: ' . $summary,
            'staff_stock_shortage',
            $ticketId,
            '/supplies?tab=requests'
        );
        if (!empty($ticket['technician_id'])) {
            $tech = (new \App\Models\UserModel())->find((int) $ticket['technician_id']);
            if ($tech) {
                $notifier->notifyStaff(
                    $tech,
                    'Part Stock Shortage: ' . $ticket['ticket_code'],
                    'Branch stock ran short after customer quote approval: ' . $summary . '. Please submit a part order request if needed.',
                    'staff_stock_shortage',
                    $ticketId,
                    '/technician/ticket/' . $ticketId
                );
            }
        }
    }

    /**
     * Release all active Reserved allocations for a ticket (idempotent).
     * Called on Quote Denied, Quote Expired, or Ticket Marked Unrepairable.
     */
    public function releaseTicketReservations(int $ticketId, ?int $actorId = null, string $reason = 'Ticket closed/denied'): void
    {
        $tSt = $this->db->prepare("SELECT id, branch_id, ticket_code FROM tickets WHERE id = :id LIMIT 1");
        $tSt->execute(['id' => $ticketId]);
        $ticket = $tSt->fetch();
        if (!$ticket) {
            return;
        }

        $ownTx = !$this->db->inTransaction();
        if ($ownTx) {
            $this->db->beginTransaction();
        }
        try {
            $aSt = $this->db->prepare(
                "SELECT id, supply_id, qty_reserved
                 FROM ticket_part_allocations
                 WHERE ticket_id = :tid AND status = 'Reserved' AND qty_reserved > 0
                 FOR UPDATE"
            );
            $aSt->execute(['tid' => $ticketId]);
            $allocs = $aSt->fetchAll();

            foreach ($allocs as $a) {
                $supplyId = (int) $a['supply_id'];
                $qtyRel = (int) $a['qty_reserved'];
                $sRow = $this->lockSupply($supplyId);
                if (!$sRow) {
                    continue;
                }
                $stockQty = (int) $sRow['stock_qty'];
                $newReserved = max(0, (int) $sRow['reserved_qty'] - $qtyRel);

                $this->db->prepare("UPDATE supplies SET reserved_qty = :r WHERE id = :id")
                    ->execute(['r' => $newReserved, 'id' => $supplyId]);

                $this->db->prepare(
                    "UPDATE ticket_part_allocations SET qty_reserved = 0, status = 'Released' WHERE id = :id"
                )->execute(['id' => (int) $a['id']]);

                $this->logMovement(
                    $supplyId,
                    (int) $sRow['branch_id'],
                    'RELEASE_RESERVATION',
                    $qtyRel,
                    $stockQty,
                    $stockQty,
                    'ticket',
                    $ticketId,
                    $actorId,
                    "Released {$qtyRel} reserved unit(s) from {$ticket['ticket_code']} ({$reason})"
                );
            }

            if ($ownTx) {
                $this->db->commit();
            }
        } catch (\Throwable $e) {
            if ($ownTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Consume branch stock when Technician submits Final Receipt ("Repaired").
     * Reconciles reserved allocations vs actual receipt items and prevents negative stock.
     */
    public function consumeForTicketReceipt(int $ticketId, int $receiptId, ?int $actorId = null): void
    {
        $tSt = $this->db->prepare("SELECT id, branch_id, ticket_code FROM tickets WHERE id = :id LIMIT 1");
        $tSt->execute(['id' => $ticketId]);
        $ticket = $tSt->fetch();
        if (!$ticket) {
            throw new \RuntimeException('Ticket not found.');
        }
        $branchId = (int) $ticket['branch_id'];

        // Aggregate actual supply usage from receipt_items
        $rSt = $this->db->prepare(
            "SELECT supply_id, SUM(qty) AS total_qty
             FROM receipt_items
             WHERE receipt_id = :rid AND supply_id IS NOT NULL
             GROUP BY supply_id"
        );
        $rSt->execute(['rid' => $receiptId]);
        $usedMap = [];
        foreach ($rSt->fetchAll() as $row) {
            $usedMap[(int) $row['supply_id']] = (int) $row['total_qty'];
        }

        $ownTx = !$this->db->inTransaction();
        if ($ownTx) {
            $this->db->beginTransaction();
        }
        try {
            $aSt = $this->db->prepare(
                "SELECT id, supply_id, qty_reserved
                 FROM ticket_part_allocations
                 WHERE ticket_id = :tid AND status = 'Reserved'
                 FOR UPDATE"
            );
            $aSt->execute(['tid' => $ticketId]);
            $reservedMap = [];
            foreach ($aSt->fetchAll() as $a) {
                $reservedMap[(int) $a['supply_id']] = (int) $a['qty_reserved'];
            }

            $allSupplyIds = array_unique(array_merge(array_keys($usedMap), array_keys($reservedMap)));
            sort($allSupplyIds); // Consistent lock ordering prevents deadlocks

            foreach ($allSupplyIds as $supplyId) {
                $used = $usedMap[$supplyId] ?? 0;
                $reserved = $reservedMap[$supplyId] ?? 0;

                $sRow = $this->lockSupply($supplyId);
                if (!$sRow) {
                    throw new \RuntimeException("Referenced supply item #{$supplyId} no longer exists.");
                }
                if ((int) $sRow['branch_id'] !== $branchId) {
                    throw new \RuntimeException("Supply '{$sRow['name']}' belongs to a different branch.");
                }

                $stockQty = (int) $sRow['stock_qty'];
                $totalReserved = (int) $sRow['reserved_qty'];
                $availableUnreserved = max(0, $stockQty - $totalReserved);

                $extraNeeded = max(0, $used - $reserved);
                if ($extraNeeded > $availableUnreserved) {
                    throw new \RuntimeException(
                        "Insufficient branch stock for '{$sRow['name']}' (SKU {$sRow['sku']}): need {$used}, only "
                        . ($reserved + $availableUnreserved) . " available."
                    );
                }

                $newStock = $stockQty - $used;
                $newReserved = max(0, $totalReserved - $reserved);
                if ($newStock < 0 || $newReserved > $newStock) {
                    throw new \RuntimeException("Stock invariant check failed for '{$sRow['name']}'.");
                }

                $this->db->prepare("UPDATE supplies SET stock_qty = :s, reserved_qty = :r WHERE id = :id")
                    ->execute(['s' => $newStock, 'r' => $newReserved, 'id' => $supplyId]);

                $allocStatus = $used > 0 ? 'Consumed' : 'Released';
                $this->db->prepare(
                    "INSERT INTO ticket_part_allocations (ticket_id, supply_id, qty_reserved, qty_consumed, status)
                     VALUES (:tid, :sid, 0, :qc, :st)
                     ON DUPLICATE KEY UPDATE qty_reserved = 0, qty_consumed = qty_consumed + :qc2, status = :st2"
                )->execute([
                    'tid' => $ticketId,
                    'sid' => $supplyId,
                    'qc'  => $used,
                    'st'  => $allocStatus,
                    'qc2' => $used,
                    'st2' => $allocStatus,
                ]);

                if ($used > 0) {
                    $this->logMovement(
                        $supplyId,
                        $branchId,
                        'OUT_REPAIR',
                        -$used,
                        $stockQty,
                        $newStock,
                        'receipt',
                        $receiptId,
                        $actorId,
                        "Consumed {$used} unit(s) on repair ticket {$ticket['ticket_code']}"
                    );
                }

                $unusedReserved = max(0, $reserved - $used);
                if ($unusedReserved > 0) {
                    $this->logMovement(
                        $supplyId,
                        $branchId,
                        'RELEASE_RESERVATION',
                        $unusedReserved,
                        $newStock,
                        $newStock,
                        'receipt',
                        $receiptId,
                        $actorId,
                        "Released {$unusedReserved} unused reserved unit(s) on {$ticket['ticket_code']}"
                    );
                }
            }

            if ($ownTx) {
                $this->db->commit();
            }
        } catch (\Throwable $e) {
            if ($ownTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Admin manual stock adjustment (damage, physical audit count correction).
     * Blocks reducing stock below reserved_qty and requires a non-empty reason.
     */
    public function adjustStock(int $supplyId, int $delta, string $reason, int $adminId): array
    {
        $reason = SupplyInput::text($reason, 'Adjustment reason', 250, true);
        SupplyInput::integer($delta, 'Adjustment quantity', -SupplyInput::MAX_QUANTITY);
        if ($delta === 0) {
            throw new \InvalidArgumentException('Adjustment quantity cannot be zero.');
        }
        $this->requireActor($adminId, 'admin');
        $owned = !$this->db->inTransaction();
        if ($owned) $this->db->beginTransaction();
        try {
            $sRow = $this->lockSupply($supplyId);
            if (!$sRow) {
                throw new \DomainException('Supply item not found.');
            }
            $before = (int) $sRow['stock_qty'];
            $reserved = (int) $sRow['reserved_qty'];
            $after = $before + $delta;

            if ($after < 0) {
                throw new \DomainException("Cannot reduce stock below 0 (current stock: {$before}).");
            }
            if ($after < $reserved) {
                throw new \DomainException(
                    "Cannot reduce stock to {$after} because {$reserved} unit(s) are currently reserved for approved repairs."
                );
            }
            if ($after > SupplyInput::MAX_STOCK) {
                throw new \DomainException('The adjusted stock exceeds the supported quantity.');
            }

            $this->db->prepare("UPDATE supplies SET stock_qty = :s WHERE id = :id")
                ->execute(['s' => $after, 'id' => $supplyId]);

            $type = $delta > 0 ? 'ADJUST_IN' : 'ADJUST_OUT';
            $this->logMovement(
                $supplyId,
                (int) $sRow['branch_id'],
                $type,
                $delta,
                $before,
                $after,
                'adjustment',
                $supplyId,
                $adminId,
                $reason
            );

            AuditLogger::log(
                'SUPPLY_STOCK_ADJUSTED',
                'supply',
                $supplyId,
                null,
                "Adjusted {$sRow['sku']} by {$delta} ({$before} -> {$after}): {$reason}"
            );
            if ($owned) $this->db->commit();

            return ['before' => $before, 'after' => $after, 'sku' => $sRow['sku'], 'name' => $sRow['name']];
        } catch (\Throwable $e) {
            if ($owned && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Transition a Technician Part Order Request along the strict state machine.
     */
    public function transitionRequest(
        int $requestId,
        string $targetStatus,
        int $actorId,
        string $actorRole,
        ?string $remarks = null,
        ?string $poReference = null
    ): array {
        $actor = $this->requireActor($actorId, $actorRole);
        $remarksClean = SupplyInput::text($remarks ?? '', 'Request remarks', 5000);
        $poClean = SupplyInput::text($poReference ?? '', 'Purchase order reference', 80);
        $owned = !$this->db->inTransaction();
        if ($owned) $this->db->beginTransaction();
        try {
            $st = $this->db->prepare("SELECT * FROM supply_requests WHERE id = :id FOR UPDATE");
            $st->execute(['id' => $requestId]);
            $req = $st->fetch();
            if (!$req) {
                throw new \DomainException('Part request not found.');
            }

            $current = (string) $req['status'];
            $allowed = self::REQUEST_TRANSITIONS[$current] ?? [];
            if (!in_array($targetStatus, $allowed, true)) {
                throw new \DomainException("Cannot transition part request from '{$current}' to '{$targetStatus}'.");
            }

            if ($targetStatus === 'Cancelled') {
                if ($actorRole !== 'admin' && ($actorRole !== 'technician'
                    || (int) $req['requested_by'] !== $actorId || (int) $req['branch_id'] !== (int) $actor['branch_id'])) {
                    throw new \DomainException('Only the requesting technician or an admin can cancel this request.');
                }
            } else {
                if ($actorRole !== 'admin') {
                    throw new \DomainException('Only admins can approve, reject, or mark part requests ordered.');
                }
            }

            if ($targetStatus === 'Received') {
                throw new \DomainException('Part requests can only be marked Received via a Supplier Stock-In Invoice.');
            }

            if ($targetStatus === 'Rejected' && $remarksClean === '') {
                throw new \InvalidArgumentException('Please provide rejection remarks for the technician.');
            }

            $poClean = $poClean !== '' ? $poClean : ($req['po_reference'] ?? null);
            $adminId = $actorRole === 'admin' ? $actorId : ($req['admin_id'] ?: null);

            $this->db->prepare(
                "UPDATE supply_requests
                 SET status = :st,
                     admin_id = :aid,
                     admin_remarks = COALESCE(:rem, admin_remarks),
                     po_reference = :po
                 WHERE id = :id"
            )->execute([
                'st'  => $targetStatus,
                'aid' => $adminId,
                'rem' => $remarksClean !== '' ? $remarksClean : null,
                'po'  => $poClean,
                'id'  => $requestId,
            ]);

            AuditLogger::log(
                'SUPPLY_REQUEST_' . strtoupper($targetStatus),
                'supply_request',
                $requestId,
                !empty($req['ticket_id']) ? (int) $req['ticket_id'] : null,
                "Part request '{$req['part_name']}' moved {$current} -> {$targetStatus}" . ($remarksClean !== '' ? " ({$remarksClean})" : '')
            );
            if ($owned) $this->db->commit();
            return array_replace($req, ['status' => $targetStatus, 'admin_id' => $adminId,
                'admin_remarks' => $remarksClean !== '' ? $remarksClean : $req['admin_remarks'], 'po_reference' => $poClean]);
        } catch (\Throwable $e) {
            if ($owned && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Admin receives stock and records a Supplier Stock-In Invoice.
     * Supports both regular restocking and fulfilling Approved/Ordered Technician Part Requests
     * (auto-creating a new branch supply SKU if the requested part didn't exist yet).
     */
    public function receiveSupplierInvoice(array $header, array $lines, int $adminId): array
    {
        $branchId = SupplyInput::integer($header['branch_id'] ?? 0, 'Branch', 1, SupplyInput::MAX_STOCK);
        // Supply catalog supplier_name is VARCHAR(120), including existing items restocked here.
        $supplierName = SupplyInput::text($header['supplier_name'] ?? '', 'Supplier name', 120, true);
        $supplierRef = SupplyInput::text($header['supplier_reference'] ?? '', 'Supplier reference', 100) ?: null;
        $invoiceDate = SupplyInput::date($header['invoice_date'] ?? date('Y-m-d'));
        $notes = SupplyInput::text($header['notes'] ?? '', 'Invoice notes', 5000) ?: null;
        if (!$lines || !array_is_list($lines) || count($lines) > 100) {
            throw new \InvalidArgumentException('Enter between 1 and 100 received part lines.');
        }
        $this->requireActor($adminId, 'admin');
        $normalized = [];
        $requestIds = [];
        $totalCents = 0;
        foreach ($lines as $line) {
            if (!is_array($line)) throw new \InvalidArgumentException('The invoice lines could not be read.');
            $qty = SupplyInput::integer($line['qty'] ?? 0, 'Received quantity', 1);
            $unitCents = InvoiceAmounts::cents($line['unit_cost'] ?? 0, 'Unit cost');
            if ($unitCents > 0 && $qty > intdiv(SupplyInput::MAX_TOTAL_CENTS, $unitCents)) {
                throw new \InvalidArgumentException('A received line exceeds the supported invoice total.');
            }
            $lineCents = $qty * $unitCents;
            $totalCents += $lineCents;
            if ($totalCents > SupplyInput::MAX_TOTAL_CENTS) {
                throw new \InvalidArgumentException('The invoice total exceeds the supported amount.');
            }
            $supplyId = SupplyInput::optionalId($line['supply_id'] ?? null, 'Supply item') ?? 0;
            $requestId = SupplyInput::optionalId($line['supply_request_id'] ?? null, 'Part request') ?? 0;
            if ($requestId > 0) {
                if (isset($requestIds[$requestId])) {
                    throw new \InvalidArgumentException("Part request #{$requestId} cannot be fulfilled twice in one invoice.");
                }
                $requestIds[$requestId] = $requestId;
            }
            $category = $line['category'] ?? 'Other';
            if (!in_array($category, SupplyModel::CATEGORIES, true)) {
                throw new \InvalidArgumentException('Select a valid part category.');
            }
            $normalized[] = [
                'supply_id' => $supplyId, 'request_id' => $requestId, 'qty' => $qty,
                'unit_cost' => $unitCents / 100, 'line_total' => $lineCents / 100,
                'selling_price' => !isset($line['selling_price']) || $line['selling_price'] === ''
                    ? null : InvoiceAmounts::cents($line['selling_price'], 'Selling price') / 100,
                'part_name' => SupplyInput::text($line['part_name'] ?? '', 'Part name', 150),
                'sku' => strtoupper(SupplyInput::text($line['sku'] ?? '', 'SKU', 40)),
                'category' => $category,
                'compatible_device' => SupplyInput::text($line['compatible_device'] ?? '', 'Compatible device', 150),
                'description' => SupplyInput::text($line['description'] ?? '', 'Line description', 200),
            ];
        }

        $owned = !$this->db->inTransaction();
        if ($owned) $this->db->beginTransaction();
        try {
            $branch = $this->db->prepare('SELECT id FROM branches WHERE id = :id AND is_active = 1');
            $branch->execute(['id' => $branchId]);
            if (!$branch->fetch()) throw new \DomainException('Select an active branch for this invoice.');

            // Lock ticket parents before request/supply rows, matching repair allocation writes.
            sort($requestIds, SORT_NUMERIC);
            $ticketIds = [];
            foreach ($requestIds as $requestId) {
                $query = $this->db->prepare('SELECT ticket_id FROM supply_requests WHERE id = :id');
                $query->execute(['id' => $requestId]);
                $ticketId = (int) ($query->fetchColumn() ?: 0);
                if ($ticketId > 0) $ticketIds[$ticketId] = $ticketId;
            }
            sort($ticketIds, SORT_NUMERIC);
            $ticketBranches = [];
            foreach ($ticketIds as $ticketId) {
                $query = $this->db->prepare('SELECT branch_id FROM tickets WHERE id = :id FOR UPDATE');
                $query->execute(['id' => $ticketId]);
                $ticketBranches[$ticketId] = (int) ($query->fetchColumn() ?: 0);
            }
            $requests = [];
            foreach ($requestIds as $requestId) {
                $query = $this->db->prepare('SELECT * FROM supply_requests WHERE id = :id FOR UPDATE');
                $query->execute(['id' => $requestId]);
                $request = $query->fetch();
                if (!$request || !in_array($request['status'], ['Approved', 'Ordered'], true)) {
                    throw new \DomainException("Part request #{$requestId} is no longer Approved or Ordered and cannot be received.");
                }
                if ((int) $request['branch_id'] !== $branchId
                    || (!empty($request['ticket_id']) && ($ticketBranches[(int) $request['ticket_id']] ?? 0) !== $branchId)) {
                    throw new \DomainException("Part request #{$requestId} belongs to a different branch.");
                }
                $requests[$requestId] = $request;
            }
            $supplyIds = [];
            foreach ($normalized as &$line) {
                $request = $requests[$line['request_id']] ?? null;
                if ($request) {
                    if ($line['qty'] < (int) $request['qty']) {
                        throw new \DomainException("Receive at least {$request['qty']} unit(s) to complete part request #{$request['id']}. Partial fulfillment is not supported.");
                    }
                    $requestedSupply = (int) ($request['supply_id'] ?? 0);
                    if ($requestedSupply > 0) {
                        if ($line['supply_id'] > 0 && $line['supply_id'] !== $requestedSupply) {
                            throw new \DomainException("Part request #{$request['id']} must be received into its linked supply item.");
                        }
                        $line['supply_id'] = $requestedSupply;
                    }
                    if ($line['part_name'] === '') $line['part_name'] = $request['part_name'];
                    if ($line['compatible_device'] === '') $line['compatible_device'] = $request['compatible_device'];
                }
                if ($line['supply_id'] > 0) $supplyIds[$line['supply_id']] = $line['supply_id'];
            }
            unset($line);
            sort($supplyIds, SORT_NUMERIC);
            foreach ($supplyIds as $supplyId) {
                $supply = $this->lockSupply($supplyId);
                if (!$supply || (int) $supply['branch_id'] !== $branchId) {
                    throw new \DomainException('Every received supply item must belong to the invoice branch.');
                }
                if (!(int) $supply['is_active']) {
                    throw new \DomainException("Reactivate supply '{$supply['name']}' before receiving stock.");
                }
            }

            $invoiceNumber = $this->generateInvoiceNumber();
            $this->db->prepare(
                'INSERT INTO supply_invoices
                 (invoice_number, branch_id, supplier_name, supplier_reference, invoice_date, total_cost, received_by, notes)
                 VALUES (:num, :bid, :sup, :sref, :idate, :total, :uid, :notes)'
            )->execute(['num' => $invoiceNumber, 'bid' => $branchId, 'sup' => $supplierName,
                'sref' => $supplierRef, 'idate' => $invoiceDate, 'total' => $totalCents / 100, 'uid' => $adminId, 'notes' => $notes]);
            $invoiceId = (int) $this->db->lastInsertId();

            foreach ($normalized as $line) {
                $supplyId = $line['supply_id'];
                $requestId = $line['request_id'];
                $request = $requests[$requestId] ?? null;
                $qty = $line['qty'];
                if ($supplyId === 0) {
                    if ($line['part_name'] === '') throw new \InvalidArgumentException('Part name is required for a new supply item.');
                    $sku = $line['sku'] !== '' ? $line['sku'] : $this->generateUniqueSku($branchId, $line['part_name']);
                    $duplicate = $this->db->prepare('SELECT id FROM supplies WHERE branch_id = :bid AND sku = :sku LIMIT 1');
                    $duplicate->execute(['bid' => $branchId, 'sku' => $sku]);
                    if ($duplicate->fetch()) {
                        throw new \DomainException("SKU '{$sku}' already exists. Select that catalog item instead.");
                    }
                    $selling = $line['selling_price'] ?? round($line['unit_cost'] * 1.45, 2);
                    InvoiceAmounts::cents($selling, 'Default selling price');
                    $this->db->prepare(
                        'INSERT INTO supplies
                         (branch_id, sku, name, category, compatible_device, supplier_name, cost_price, selling_price, stock_qty, reserved_qty, reorder_level, is_active)
                         VALUES (:bid, :sku, :name, :cat, :compat, :sup, :cost, :sell, 0, 0, 2, 1)'
                    )->execute(['bid' => $branchId, 'sku' => $sku, 'name' => $line['part_name'], 'cat' => $line['category'],
                        'compat' => $line['compatible_device'], 'sup' => $supplierName, 'cost' => $line['unit_cost'], 'sell' => $selling]);
                    $supplyId = (int) $this->db->lastInsertId();
                }
                $supply = $this->lockSupply($supplyId);
                $before = (int) $supply['stock_qty'];
                $after = $before + $qty;
                if ($after > SupplyInput::MAX_STOCK || (int) $supply['reserved_qty'] > $after) {
                    throw new \DomainException("Received stock exceeds the supported quantity for '{$supply['name']}'.");
                }
                $this->db->prepare(
                    'UPDATE supplies SET stock_qty = :after, cost_price = :cost, selling_price = :sell, supplier_name = :sup WHERE id = :id'
                )->execute(['after' => $after, 'cost' => $line['unit_cost'],
                    'sell' => $line['selling_price'] ?? $supply['selling_price'], 'sup' => $supplierName, 'id' => $supplyId]);
                $this->db->prepare(
                    'INSERT INTO supply_invoice_items
                     (supply_invoice_id, supply_id, supply_request_id, description, qty, unit_cost, line_total)
                     VALUES (:inv, :sid, :req, :description, :qty, :cost, :total)'
                )->execute(['inv' => $invoiceId, 'sid' => $supplyId, 'req' => $requestId ?: null,
                    'description' => $line['description'] !== '' ? $line['description'] : $supply['name'],
                    'qty' => $qty, 'cost' => $line['unit_cost'], 'total' => $line['line_total']]);
                $this->logMovement($supplyId, $branchId, 'IN_PURCHASE', $qty, $before, $after, 'supply_invoice', $invoiceId, $adminId,
                    "Received via {$invoiceNumber} from {$supplierName}" . ($requestId ? " (Fulfilled Req #{$requestId})" : ''));
                if ($request) {
                    $this->db->prepare(
                        "UPDATE supply_requests SET status = 'Received', supply_id = :sid, fulfilled_invoice_id = :inv, admin_id = :aid WHERE id = :id"
                    )->execute(['sid' => $supplyId, 'inv' => $invoiceId, 'aid' => $adminId, 'id' => $requestId]);
                    if (!empty($request['ticket_id'])) {
                        $this->db->prepare(
                            "INSERT INTO ticket_events (kind, ticket_id, note_user_id, body, is_visible_to_customer, created_at)
                             VALUES ('note', :tid, :uid, :note, 1, NOW())"
                        )->execute(['tid' => (int) $request['ticket_id'], 'uid' => $adminId,
                            'note' => "Replacement part arrived in stock: {$supply['name']} (Qty: {$qty}, SKU: {$supply['sku']})."]);
                    }
                }
            }
            AuditLogger::log('SUPPLY_INVOICE_RECEIVED', 'supply_invoice', $invoiceId, null,
                "Received {$invoiceNumber} from {$supplierName} (Branch #{$branchId}, " . count($normalized)
                . ' line(s), Total PHP ' . number_format($totalCents / 100, 2) . ')');
            if ($owned) $this->db->commit();
            return ['id' => $invoiceId, 'invoice_number' => $invoiceNumber, 'total_cost' => $totalCents / 100];
        } catch (\Throwable $error) {
            if ($owned && $this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    private function requireActor(int $actorId, string $role): array
    {
        $query = $this->db->prepare('SELECT id, role, branch_id, is_active FROM users WHERE id = :id');
        $query->execute(['id' => $actorId]);
        $actor = $query->fetch();
        if (!$actor || !(int) $actor['is_active'] || $actor['role'] !== $role || !in_array($role, ['admin', 'technician'], true)) {
            throw new \DomainException('Your account no longer has permission for this inventory action.');
        }
        return $actor;
    }

    private function lockSupply(int $supplyId): ?array
    {
        $st = $this->db->prepare("SELECT * FROM supplies WHERE id = :id FOR UPDATE");
        $st->execute(['id' => $supplyId]);
        $row = $st->fetch();
        return $row ?: null;
    }

    private function logMovement(
        int $supplyId,
        int $branchId,
        string $type,
        int $qtyChange,
        int $stockBefore,
        int $stockAfter,
        string $refType,
        int $refId,
        ?int $userId,
        string $remarks
    ): void {
        $this->db->prepare(
            "INSERT INTO supply_movements
                (supply_id, branch_id, movement_type, qty_change, stock_before, stock_after,
                 reference_type, reference_id, user_id, remarks)
             VALUES
                (:sid, :bid, :type, :chg, :bef, :aft, :rtype, :rid, :uid, :rem)"
        )->execute([
            'sid'   => $supplyId,
            'bid'   => $branchId,
            'type'  => $type,
            'chg'   => $qtyChange,
            'bef'   => $stockBefore,
            'aft'   => $stockAfter,
            'rtype' => $refType,
            'rid'   => $refId,
            'uid'   => $userId,
            'rem'   => mb_substr($remarks, 0, 250),
        ]);
    }

    private function generateInvoiceNumber(): string
    {
        $prefix = 'SUP-' . date('Ymd') . '-';
        $st = $this->db->prepare("SELECT COUNT(*) FROM supply_invoices WHERE invoice_number LIKE :p");
        $st->execute(['p' => $prefix . '%']);
        $seq = (int) $st->fetchColumn() + 1;
        return $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
    }

    private function generateUniqueSku(int $branchId, string $name): string
    {
        $slug = strtoupper((string) preg_replace('/[^A-Z0-9]+/i', '', $name));
        $base = 'PRT-' . substr($slug ?: 'ITEM', 0, 6) . '-' . strtoupper(bin2hex(random_bytes(2)));
        $chk = $this->db->prepare("SELECT id FROM supplies WHERE branch_id = :b AND sku = :s LIMIT 1");
        $chk->execute(['b' => $branchId, 's' => $base]);
        if ($chk->fetch()) {
            return $base . random_int(10, 99);
        }
        return $base;
    }
}
