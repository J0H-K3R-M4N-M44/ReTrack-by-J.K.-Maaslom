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
    public function reserveForTicketQuote(int $ticketId, int $quoteId, ?int $actorId = null): void
    {
        $tSt = $this->db->prepare("SELECT id, branch_id, ticket_code, technician_id FROM tickets WHERE id = :id LIMIT 1");
        $tSt->execute(['id' => $ticketId]);
        $ticket = $tSt->fetch();
        if (!$ticket) {
            return;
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
            return;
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

                // Reserve up to what is actually available and record any shortage for staff escalation
                $toReserve = min($delta, $available);
                if ($toReserve < $delta) {
                    $shortages[] = sprintf(
                        '%s (%s): needed %d, reserved %d (short %d)',
                        $sRow['name'] ?? ('Supply #' . $supplyId),
                        $sRow['sku'] ?? 'N/A',
                        $delta,
                        $toReserve,
                        $delta - $toReserve
                    );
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

            if (!empty($shortages)) {
                $summary = 'Stock shortage while reserving approved quote #' . $quoteId . ' for ticket ' . $ticket['ticket_code'] . ': ' . implode('; ', $shortages);
                AuditLogger::log('STOCK_RESERVATION_SHORTAGE', 'ticket', $ticketId, $ticketId, $summary);
                $this->notifyStockShortage($ticket, $shortages);
            }
        } catch (\Throwable $e) {
            if ($ownTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Release all active Reserved allocations for a ticket (idempotent).
     * Called on Quote Denied, Quote Expired, or Ticket Marked Unrepairable.
     */
    public function releaseTicketReservations(int $ticketId, ?int $actorId = null, string $reason = 'Ticket closed/denied'): void
    {
        $tSt = $this->db->prepare("SELECT id, branch_id, ticket_code, technician_id FROM tickets WHERE id = :id LIMIT 1");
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
        $tSt = $this->db->prepare("SELECT id, branch_id, ticket_code, technician_id FROM tickets WHERE id = :id LIMIT 1");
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
        $reason = trim($reason);
        if ($delta === 0) {
            throw new \InvalidArgumentException('Adjustment quantity cannot be zero.');
        }
        if ($reason === '') {
            throw new \InvalidArgumentException('A reason is required for manual stock adjustments.');
        }

        $this->db->beginTransaction();
        try {
            $sRow = $this->lockSupply($supplyId);
            if (!$sRow) {
                throw new \RuntimeException('Supply item not found.');
            }
            $before = (int) $sRow['stock_qty'];
            $reserved = (int) $sRow['reserved_qty'];
            $after = $before + $delta;

            if ($after < 0) {
                throw new \RuntimeException("Cannot reduce stock below 0 (current stock: {$before}).");
            }
            if ($after < $reserved) {
                throw new \RuntimeException(
                    "Cannot reduce stock to {$after} because {$reserved} unit(s) are currently reserved for approved repairs."
                );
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

            $this->db->commit();
            AuditLogger::log(
                'SUPPLY_STOCK_ADJUSTED',
                'supply',
                $supplyId,
                null,
                "Adjusted {$sRow['sku']} by {$delta} ({$before} -> {$after}): {$reason}"
            );

            return ['before' => $before, 'after' => $after, 'sku' => $sRow['sku'], 'name' => $sRow['name']];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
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
        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare("SELECT * FROM supply_requests WHERE id = :id FOR UPDATE");
            $st->execute(['id' => $requestId]);
            $req = $st->fetch();
            if (!$req) {
                throw new \RuntimeException('Part request not found.');
            }

            $current = (string) $req['status'];
            $allowed = self::REQUEST_TRANSITIONS[$current] ?? [];
            if (!in_array($targetStatus, $allowed, true)) {
                throw new \RuntimeException("Cannot transition part request from '{$current}' to '{$targetStatus}'.");
            }

            if ($targetStatus === 'Cancelled') {
                if ($actorRole !== 'admin' && (int) $req['requested_by'] !== $actorId) {
                    throw new \RuntimeException('Only the requesting technician or an admin can cancel this request.');
                }
            } else {
                if ($actorRole !== 'admin') {
                    throw new \RuntimeException('Only admins can approve, reject, or mark part requests ordered.');
                }
            }

            if ($targetStatus === 'Received') {
                throw new \RuntimeException('Part requests can only be marked Received via a Supplier Stock-In Invoice.');
            }

            $remarksClean = trim((string) ($remarks ?? ''));
            if ($targetStatus === 'Rejected' && $remarksClean === '') {
                throw new \InvalidArgumentException('Please provide rejection remarks for the technician.');
            }

            $poClean = trim((string) ($poReference ?? '')) ?: ($req['po_reference'] ?? null);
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

            $this->db->commit();

            AuditLogger::log(
                'SUPPLY_REQUEST_' . strtoupper($targetStatus),
                'supply_request',
                $requestId,
                !empty($req['ticket_id']) ? (int) $req['ticket_id'] : null,
                "Part request '{$req['part_name']}' moved {$current} -> {$targetStatus}" . ($remarksClean !== '' ? " ({$remarksClean})" : '')
            );

            return $req;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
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
        $branchId = (int) ($header['branch_id'] ?? 0);
        $supplierName = trim((string) ($header['supplier_name'] ?? ''));
        $supplierRef = trim((string) ($header['supplier_reference'] ?? '')) ?: null;
        $invoiceDate = trim((string) ($header['invoice_date'] ?? date('Y-m-d')));
        $notes = trim((string) ($header['notes'] ?? '')) ?: null;

        if ($branchId <= 0 || $supplierName === '') {
            throw new \InvalidArgumentException('Branch and Supplier Name are required.');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $invoiceDate)) {
            $invoiceDate = date('Y-m-d');
        }
        if (empty($lines)) {
            throw new \InvalidArgumentException('At least one received part line item is required.');
        }

        $this->db->beginTransaction();
        try {
            $invoiceNumber = $this->generateInvoiceNumber();
            $invSt = $this->db->prepare(
                "INSERT INTO supply_invoices
                    (invoice_number, branch_id, supplier_name, supplier_reference, invoice_date, total_cost, received_by, notes)
                 VALUES
                    (:num, :bid, :sup, :sref, :idate, 0.00, :uid, :notes)"
            );
            $invSt->execute([
                'num'   => $invoiceNumber,
                'bid'   => $branchId,
                'sup'   => $supplierName,
                'sref'  => $supplierRef,
                'idate' => $invoiceDate,
                'uid'   => $adminId,
                'notes' => $notes,
            ]);
            $invoiceId = (int) $this->db->lastInsertId();

            $totalCost = 0.0;
            $processedRequests = [];

            foreach ($lines as $line) {
                $qty = (int) ($line['qty'] ?? 0);
                $unitCost = round(max(0.0, (float) ($line['unit_cost'] ?? 0)), 2);
                $sellingPrice = isset($line['selling_price']) && $line['selling_price'] !== ''
                    ? round(max(0.0, (float) $line['selling_price']), 2)
                    : null;
                $supplyId = !empty($line['supply_id']) ? (int) $line['supply_id'] : 0;
                $requestId = !empty($line['supply_request_id']) ? (int) $line['supply_request_id'] : 0;

                if ($qty < 1) {
                    throw new \InvalidArgumentException('Every received line item must have quantity >= 1.');
                }

                $reqRow = null;
                if ($requestId > 0) {
                    if (isset($processedRequests[$requestId])) {
                        throw new \InvalidArgumentException("Part request #{$requestId} cannot be fulfilled twice in one invoice.");
                    }
                    $rqSt = $this->db->prepare("SELECT * FROM supply_requests WHERE id = :id FOR UPDATE");
                    $rqSt->execute(['id' => $requestId]);
                    $reqRow = $rqSt->fetch();
                    if (!$reqRow) {
                        throw new \RuntimeException("Part request #{$requestId} not found.");
                    }
                    if (!in_array($reqRow['status'], ['Approved', 'Ordered'], true)) {
                        throw new \RuntimeException("Part request #{$requestId} is '{$reqRow['status']}' and cannot be received.");
                    }
                    if ((int) $reqRow['branch_id'] !== $branchId) {
                        throw new \RuntimeException("Part request #{$requestId} belongs to a different branch.");
                    }
                    if ($supplyId === 0 && !empty($reqRow['supply_id'])) {
                        $supplyId = (int) $reqRow['supply_id'];
                    }
                    $processedRequests[$requestId] = true;
                }

                // Auto-create new branch supply record if this is a brand-new special-order part
                if ($supplyId === 0) {
                    $newName = trim((string) ($line['part_name'] ?? ($reqRow['part_name'] ?? '')));
                    if ($newName === '') {
                        throw new \InvalidArgumentException('Part name is required when receiving a new supply item.');
                    }
                    $category = (string) ($line['category'] ?? ($reqRow['category'] ?? 'Other'));
                    if (!in_array($category, SupplyModel::CATEGORIES, true)) {
                        $category = 'Other';
                    }
                    $compat = trim((string) ($line['compatible_device'] ?? ($reqRow['compatible_device'] ?? '')));
                    $sku = strtoupper(trim((string) ($line['sku'] ?? '')));
                    if ($sku === '') {
                        $sku = $this->generateUniqueSku($branchId, $newName);
                    }
                    $autoSell = $sellingPrice !== null && $sellingPrice > 0
                        ? $sellingPrice
                        : round($unitCost * 1.45, 2);

                    $insSup = $this->db->prepare(
                        "INSERT INTO supplies
                            (branch_id, sku, name, category, compatible_device, supplier_name, cost_price, selling_price, stock_qty, reserved_qty, reorder_level, is_active)
                         VALUES
                            (:bid, :sku, :name, :cat, :compat, :sup, :cost, :sell, 0, 0, 2, 1)"
                    );
                    $insSup->execute([
                        'bid'    => $branchId,
                        'sku'    => $sku,
                        'name'   => $newName,
                        'cat'    => $category,
                        'compat' => $compat,
                        'sup'    => $supplierName,
                        'cost'   => $unitCost,
                        'sell'   => $autoSell,
                    ]);
                    $supplyId = (int) $this->db->lastInsertId();
                }

                $sRow = $this->lockSupply($supplyId);
                if (!$sRow) {
                    throw new \RuntimeException("Supply #{$supplyId} not found.");
                }
                if ((int) $sRow['branch_id'] !== $branchId) {
                    throw new \RuntimeException("Supply '{$sRow['name']}' belongs to a different branch than the invoice.");
                }

                $before = (int) $sRow['stock_qty'];
                $after = $before + $qty;
                $newSell = ($sellingPrice !== null && $sellingPrice > 0) ? $sellingPrice : (float) $sRow['selling_price'];

                $this->db->prepare(
                    "UPDATE supplies
                     SET stock_qty = :after, cost_price = :cost, selling_price = :sell, supplier_name = :sup
                     WHERE id = :id"
                )->execute([
                    'after' => $after,
                    'cost'  => $unitCost,
                    'sell'  => $newSell,
                    'sup'   => $supplierName,
                    'id'    => $supplyId,
                ]);

                $lineTotal = round($qty * $unitCost, 2);
                $totalCost += $lineTotal;
                $desc = trim((string) ($line['description'] ?? $sRow['name']));

                $this->db->prepare(
                    "INSERT INTO supply_invoice_items
                        (supply_invoice_id, supply_id, supply_request_id, description, qty, unit_cost, line_total)
                     VALUES
                        (:inv, :sid, :req, :desc, :qty, :ucost, :ltot)"
                )->execute([
                    'inv'   => $invoiceId,
                    'sid'   => $supplyId,
                    'req'   => $requestId > 0 ? $requestId : null,
                    'desc'  => $desc,
                    'qty'   => $qty,
                    'ucost' => $unitCost,
                    'ltot'  => $lineTotal,
                ]);

                $this->logMovement(
                    $supplyId,
                    $branchId,
                    'IN_PURCHASE',
                    $qty,
                    $before,
                    $after,
                    'supply_invoice',
                    $invoiceId,
                    $adminId,
                    "Received via {$invoiceNumber} from {$supplierName}" . ($requestId ? " (Fulfilled Req #{$requestId})" : '')
                );

                // Mark linked part request as Received & notify ticket progress notes if ticket-linked
                if ($reqRow) {
                    $this->db->prepare(
                        "UPDATE supply_requests
                         SET status = 'Received', supply_id = :sid, fulfilled_invoice_id = :inv, admin_id = :aid
                         WHERE id = :id"
                    )->execute([
                        'sid' => $supplyId,
                        'inv' => $invoiceId,
                        'aid' => $adminId,
                        'id'  => $requestId,
                    ]);

                    if (!empty($reqRow['ticket_id'])) {
                        $this->db->prepare(
                            "INSERT INTO progress_notes (ticket_id, user_id, note)
                             VALUES (:tid, :uid, :note)"
                        )->execute([
                            'tid'  => (int) $reqRow['ticket_id'],
                            'uid'  => $adminId,
                            'note' => "Replacement part arrived in stock: {$sRow['name']} (Qty: {$qty}, SKU: {$sRow['sku']}).",
                        ]);
                    }
                }
            }

            $this->db->prepare("UPDATE supply_invoices SET total_cost = :tot WHERE id = :id")
                ->execute(['tot' => round($totalCost, 2), 'id' => $invoiceId]);

            $this->db->commit();

            AuditLogger::log(
                'SUPPLY_INVOICE_RECEIVED',
                'supply_invoice',
                $invoiceId,
                null,
                "Received {$invoiceNumber} from {$supplierName} (Branch #{$branchId}, " . count($lines) . " line(s), Total PHP " . number_format($totalCost, 2) . ")"
            );

            return [
                'id'             => $invoiceId,
                'invoice_number' => $invoiceNumber,
                'total_cost'     => round($totalCost, 2),
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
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

    private function notifyStockShortage(array $ticket, array $shortages): void
    {
        try {
            $notify = new NotificationService();
            $subject = 'Stock Shortage Alert - Ticket ' . ($ticket['ticket_code'] ?? '');
            $body = '<p>A customer approved a repair quote, but branch inventory was insufficient to reserve all parts:</p><ul><li>'
                . implode('</li><li>', array_map('htmlspecialchars', $shortages))
                . '</li></ul><p>Please restock or submit a parts purchase order immediately.</p>';

            $recipients = $this->db->query(
                "SELECT email, full_name FROM users WHERE role = 'admin' AND is_active = 1 AND email IS NOT NULL AND email != ''"
            )->fetchAll();

            if (!empty($ticket['technician_id'])) {
                $tSt = $this->db->prepare("SELECT email, full_name FROM users WHERE id = :id AND is_active = 1 LIMIT 1");
                $tSt->execute(['id' => (int) $ticket['technician_id']]);
                if ($tech = $tSt->fetch()) {
                    $recipients[] = $tech;
                }
            }

            $sent = [];
            foreach ($recipients as $r) {
                $em = strtolower(trim((string) ($r['email'] ?? '')));
                if ($em === '' || isset($sent[$em])) {
                    continue;
                }
                $sent[$em] = true;
                $notify->sendEmail($em, (string) ($r['full_name'] ?? 'Staff'), $subject, $body, (int) ($ticket['id'] ?? 0));
            }
        } catch (\Throwable $e) {
            // Best-effort alert; shortage is already recorded in audit_logs
        }
    }
}
