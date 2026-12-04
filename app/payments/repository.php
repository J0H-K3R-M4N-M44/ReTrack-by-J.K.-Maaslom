<?php
declare(strict_types=1);
require_once __DIR__ . '/../quotes/repository.php';
require_once __DIR__ . '/../authorization/policy.php';

function cashCanOpen(array $user): bool
{
    $role = (string) ($user['role'] ?? '');
    return rtRoleHasCapability($role, 'billing.issue') ||
        rtRoleHasCapability($role, 'billing.payment.record') ||
        rtRoleHasCapability($role, 'billing.pickup.complete');
}

function cashCanCollect(array $user): bool
{
    $role = (string) ($user['role'] ?? '');
    return rtRoleHasCapability($role, 'billing.payment.record') ||
        rtRoleHasCapability($role, 'billing.pickup.complete');
}

function cashAmountCents(string $value): int
{
    if (!preg_match('/^([0-9]{1,10})(?:\.([0-9]{1,2}))?$/D', trim($value), $parts)) {
        throw new DomainException('Enter a cash amount using up to two decimal places.');
    }
    return (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
}

function cashAmountText(int $cents): string
{
    return intdiv($cents, 100) . '.' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
}

function cashPageTicket(PDO $pdo, array $user, int $ticketId): array
{
    if (!rtRoleHasCapability((string) ($user['role'] ?? ''), 'billing.issue')) {
        throw new DomainException('Your role cannot issue a final bill.');
    }
    $query = $pdo->prepare(
        "SELECT t.ticket_id, t.ticket_code, t.case_state, t.closure_outcome,
            t.accountable_branch_id, b.branch_name
        FROM repair_tickets t JOIN branches b ON b.branch_id = t.accountable_branch_id
        WHERE t.ticket_id = ? AND t.record_stage = 'ISSUED'
        AND EXISTS (
            SELECT 1 FROM user_branch_assignments a
            JOIN branches active ON active.branch_id = a.branch_id
            WHERE a.user_id = ? AND a.branch_id = t.accountable_branch_id AND active.is_active = 1
        )",
    );
    $query->execute([$ticketId, (int) $user['user_id']]);
    $ticket = $query->fetch();
    if (!$ticket) {
        throw new DomainException('Ticket unavailable or outside your assigned branches.');
    }

    $devices = $pdo->prepare(
        'SELECT d.ticket_device_id, d.item_code, d.device_type_snapshot, d.make_snapshot,
            d.model_snapshot, d.repair_status, d.custody_state, d.physical_location_id,
            l.location_name, l.branch_id AS location_branch_id,
            q.quote_id, q.quote_status, q.total_amount, q.updated_at AS quote_updated_at
        FROM ticket_devices d
        LEFT JOIN storage_locations l ON l.location_id = d.physical_location_id
        LEFT JOIN repair_quotes q ON q.quote_id = (
            SELECT latest.quote_id FROM repair_quotes latest
            WHERE latest.ticket_device_id = d.ticket_device_id
            ORDER BY latest.version_no DESC, latest.quote_id DESC LIMIT 1
        )
        WHERE d.ticket_id = ? ORDER BY d.child_sequence',
    );
    $devices->execute([$ticketId]);
    $ticket['devices'] = $devices->fetchAll();
    return $ticket;
}

function cashTicketVersion(array $ticket): string
{
    return hash(
        'sha256',
        json_encode(
            [
                $ticket['ticket_id'],
                $ticket['case_state'],
                array_map(
                    static fn(array $device): array => [
                        $device['ticket_device_id'],
                        $device['repair_status'],
                        $device['custody_state'],
                        $device['physical_location_id'],
                        $device['quote_id'],
                        $device['quote_status'],
                        $device['quote_updated_at'],
                    ],
                    $ticket['devices'],
                ),
            ],
            JSON_THROW_ON_ERROR,
        ),
    );
}

function cashBillDetails(PDO $pdo, array $user, int $billId): array
{
    if (!cashCanOpen($user)) {
        throw new DomainException('Your role cannot open the cash desk.');
    }
    $query = $pdo->prepare(
        'SELECT rb.*, t.ticket_code, t.case_state, t.closure_outcome,
            t.accountable_branch_id, b.branch_name,
            COALESCE(payments.amount_paid, 0) AS amount_paid,
            COALESCE(payments.latest_payment_id, 0) AS latest_payment_id
        FROM repair_bills rb
        JOIN repair_tickets t ON t.ticket_id = rb.ticket_id
        JOIN branches b ON b.branch_id = t.accountable_branch_id
        LEFT JOIN (
            SELECT bill_id, SUM(amount) AS amount_paid, MAX(payment_id) AS latest_payment_id
            FROM repair_bill_payments GROUP BY bill_id
        ) payments ON payments.bill_id = rb.bill_id
        WHERE rb.bill_id = ? AND t.record_stage = \'ISSUED\'
        AND EXISTS (
            SELECT 1 FROM user_branch_assignments a
            JOIN branches active ON active.branch_id = a.branch_id
            WHERE a.user_id = ? AND active.is_active = 1
                AND a.branch_id = t.accountable_branch_id
        )',
    );
    $query->execute([$billId, (int) $user['user_id']]);
    $bill = $query->fetch();
    if (!$bill) {
        throw new DomainException('Bill unavailable or outside your assigned branches.');
    }
    $lines = $pdo->prepare(
        'SELECT bi.ticket_device_id, d.item_code, bi.item_type, bi.description,
            bi.quantity, bi.unit_price, bi.line_total
        FROM repair_bill_items bi
        LEFT JOIN ticket_devices d ON d.ticket_device_id = bi.ticket_device_id
        WHERE bi.bill_id = ? ORDER BY bi.bill_item_id',
    );
    $lines->execute([$billId]);
    $bill['items'] = $lines->fetchAll();
    $payments = $pdo->prepare(
        'SELECT payment_id, payment_method, amount, received_at, u.full_name AS collector
        FROM repair_bill_payments p JOIN users u ON u.user_id = p.received_by_user_id
        WHERE p.bill_id = ? ORDER BY p.payment_id DESC',
    );
    $payments->execute([$billId]);
    $bill['payments'] = $payments->fetchAll();
    cashLoadBillChanges($pdo, $bill);
    $bill['version'] = cashBillVersion($bill);
    return $bill;
}

function cashHandoverPreview(PDO $pdo, array $user, int $ticketId): array
{
    if (!cashCanOpen($user)) {
        throw new DomainException('Your role cannot open this cash record.');
    }
    $query = $pdo->prepare(
        "SELECT t.ticket_id, t.ticket_code, t.case_state, t.accountable_branch_id,
            b.branch_name, d.ticket_device_id, d.item_code, d.device_type_snapshot,
            d.model_snapshot, d.repair_status, d.custody_state, d.physical_location_id,
            l.location_name, l.branch_id AS location_branch_id
        FROM repair_tickets t JOIN branches b ON b.branch_id = t.accountable_branch_id
        JOIN ticket_devices d ON d.ticket_id = t.ticket_id
        LEFT JOIN storage_locations l ON l.location_id = d.physical_location_id
        WHERE t.ticket_id = ? AND t.record_stage = 'ISSUED'
        AND EXISTS (
            SELECT 1 FROM user_branch_assignments a
            JOIN branches active ON active.branch_id = a.branch_id
            WHERE a.user_id = ? AND active.is_active = 1
                AND a.branch_id = t.accountable_branch_id
        ) ORDER BY d.child_sequence",
    );
    $query->execute([$ticketId, (int) $user['user_id']]);
    $devices = $query->fetchAll();
    if (!$devices) {
        throw new DomainException('Ticket unavailable or outside your assigned branches.');
    }
    $ticket = array_intersect_key($devices[0], array_flip([
        'ticket_id', 'ticket_code', 'case_state', 'accountable_branch_id', 'branch_name',
    ]));
    $ticket['devices'] = array_map(
        static fn(array $device): array => array_intersect_key($device, array_flip([
            'ticket_device_id', 'item_code', 'device_type_snapshot', 'model_snapshot',
            'repair_status', 'custody_state', 'physical_location_id', 'location_name',
            'location_branch_id',
        ])),
        $devices,
    );
    return $ticket;
}

function cashBillVersion(array $bill): string
{
    return hash(
        'sha256',
        implode('|', [
            $bill['bill_id'],
            $bill['bill_status'],
            $bill['total_amount'],
            $bill['updated_at'],
            $bill['amount_paid'],
            $bill['latest_payment_id'],
            $bill['latest_change_id'],
        ]),
    );
}

// A ticket receives one final bill after every device passes testing and is ready.
// One disclosed diagnostic fee covers the whole as-is return. Quotes never move stock.
function cashCancellationFee(array $decision): int
{
    if (($decision['confirm'] ?? '') !== 'yes' || trim($decision['reason'] ?? '') === '' ||
        mb_strlen($decision['reason']) > 240) {
        throw new DomainException('Record how the customer agreed to the return and fee.');
    }
    return cashAmountCents($decision['amount'] ?? '');
}

function cashCancelDevice(PDO $pdo, array $device, int $actorId, string $reason): void
{
    $id = (int) $device['ticket_device_id'];
    if (in_array($device['repair_status'], ['DRAFT', 'COMPLETED', 'CANCELLED'], true)) {
        throw new DomainException('Every device must still be open for this whole-ticket cancellation.');
    }
    // Keep historical installations; only physically unreturned parts block diagnostic-only checkout.
    $parts = $pdo->prepare("SELECT u.ticket_part_use_id FROM ticket_parts_used u
        JOIN inventory_transactions m ON m.inventory_transaction_id = u.inventory_transaction_id
        WHERE u.ticket_device_id = ? AND NOT EXISTS (
            SELECT 1 FROM inventory_transactions r
            WHERE r.transaction_type = 'RETURN' AND r.ticket_device_id = u.ticket_device_id
            AND r.reference_code = CONCAT('RETURN-USE-', m.inventory_transaction_id)
        ) AND NOT EXISTS (
            SELECT 1 FROM stock_quarantines q WHERE q.source_type='INSTALLATION'
            AND q.original_use_movement_id=m.inventory_transaction_id
        ) LIMIT 1 FOR UPDATE");
    $parts->execute([$id]);
    if ($parts->fetchColumn()) {
        throw new DomainException('Review installed parts before using diagnostic-only checkout.');
    }
    if ($device['quote_id']) {
        stockReleaseQuote($pdo, (int) $device['quote_id']);
    }
    $pdo->prepare("UPDATE ticket_devices SET repair_status = 'CANCELLED',
        public_summary = 'Approved for as-is return.' WHERE ticket_device_id = ?")->execute([$id]);
    $pdo->prepare("UPDATE repair_quotes SET quote_status = 'SUPERSEDED'
        WHERE ticket_device_id = ? AND quote_status IN ('DRAFT','AWAITING_CUSTOMER')")->execute([$id]);
    $pdo->prepare("INSERT INTO ticket_status_events
        (ticket_device_id, from_status, to_status, actor_type, actor_user_id, internal_note,
        public_summary, is_customer_visible, created_at) VALUES (?, ?, 'CANCELLED', 'USER', ?, ?,
        'Approved for as-is return.', 1, UTC_TIMESTAMP())")->execute([$id, $device['repair_status'], $actorId, $reason]);
}

function cashIssueFinalBill(
    PDO $pdo,
    int $actorId,
    int $ticketId,
    string $expectedVersion,
    ?array $cancellation = null,
): int {
    $pdo->beginTransaction();
    try {
        $actorQuery = $pdo->prepare(
            'SELECT user_id, role, is_active FROM users WHERE user_id = ? FOR UPDATE',
        );
        $actorQuery->execute([$actorId]);
        $actor = $actorQuery->fetch();
        if (!$actor || !(int) $actor['is_active']) {
            throw new DomainException('Your account cannot issue this bill.');
        }
        $ticket = cashPageTicketForUpdate($pdo, $actor, $ticketId);
        if (!hash_equals(cashTicketVersion($ticket), $expectedVersion)) {
            throw new DomainException('The ticket changed. Reload before issuing the bill.');
        }
        if ($ticket['case_state'] !== 'OPEN' || !$ticket['devices']) {
            throw new DomainException('This ticket is closed or has no issued devices.');
        }

        $existing = $pdo->prepare(
            "SELECT bill_id FROM repair_bills WHERE ticket_id = ? AND bill_status = 'ISSUED'
            ORDER BY version_no DESC LIMIT 1 FOR UPDATE",
        );
        $existing->execute([$ticketId]);
        $existingId = $existing->fetchColumn();
        if ($existingId && $cancellation !== null) {
            throw new DomainException('A bill already exists. Reopen the cash record.');
        }
        if ($existingId) {
            $pdo->commit();
            return (int) $existingId;
        }

        $billLines = [];
        $subtotalCents = 0;
        if ($cancellation !== null) {
            $subtotalCents = cashCancellationFee($cancellation);
            $fee = cashAmountText($subtotalCents);
            $billLines[] = [
                'ticket_device_id' => null, 'quote_item_id' => null, 'item_type' => 'DIAGNOSTIC',
                'description' => 'Agreed diagnostic fee for as-is return', 'quantity' => 1,
                'unit_price' => $fee, 'line_total' => $fee,
            ];
        }
        foreach ($ticket['devices'] as $device) {
            if (
                ($cancellation === null && $device['repair_status'] !== 'READY_FOR_PICKUP') ||
                $device['custody_state'] !== 'AT_LOCATION' ||
                !$device['physical_location_id'] ||
                (int) $device['location_branch_id'] !== (int) $ticket['accountable_branch_id']
            ) {
                throw new DomainException(
                    'Every device must pass testing and be stored at its assigned branch before billing.',
                );
            }
            if ($cancellation !== null) {
                cashCancelDevice($pdo, $device, $actorId, $cancellation['reason']);
                continue;
            }
            $quote = quoteLatest($pdo, (int) $device['ticket_device_id'], true);
            if (!$quote || $quote['quote_status'] !== 'APPROVED') {
                throw new DomainException(
                    'Every device needs a current approved estimate before the final bill can be issued.',
                );
            }
            stockCheckInstalled($pdo, (int) $device['ticket_device_id'], (int) $quote['quote_id']);
            $items = $pdo->prepare(
                'SELECT quote_item_id, item_type, description, quantity, unit_price, line_total
                FROM repair_quote_items WHERE quote_id = ? ORDER BY quote_item_id',
            );
            $items->execute([(int) $quote['quote_id']]);
            $quoteItems = $items->fetchAll();
            $quoteTotal = 0;
            foreach ($quoteItems as $item) {
                $lineCents = cashAmountCents((string) $item['line_total']);
                $quoteTotal += $lineCents;
                $subtotalCents += $lineCents;
                $billLines[] = [
                    'ticket_device_id' => (int) $device['ticket_device_id'],
                    'quote_item_id' => (int) $item['quote_item_id'],
                    'item_type' => $item['item_type'],
                    'description' => $item['description'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'line_total' => $item['line_total'],
                ];
            }
            if ($quoteTotal !== cashAmountCents((string) $quote['total_amount'])) {
                throw new DomainException(
                    'An estimate total does not match its line items. Ask a manager to review it.',
                );
            }
        }
        if (!$billLines || $subtotalCents < 0) {
            throw new DomainException('The approved estimates have no billable line items.');
        }

        $nextVersion = $pdo->prepare(
            'SELECT COALESCE(MAX(version_no), 0) + 1 FROM repair_bills WHERE ticket_id = ?',
        );
        $nextVersion->execute([$ticketId]);
        $version = (int) $nextVersion->fetchColumn();
        if ($version > 65535) {
            throw new DomainException('The bill revision limit has been reached.');
        }
        $billNumber = 'RTB-' . strtoupper(bin2hex(random_bytes(5)));
        $amount = cashAmountText($subtotalCents);
        $insertBill = $pdo->prepare(
            "INSERT INTO repair_bills
            (ticket_id, version_no, bill_number, bill_status, subtotal, total_amount,
                prepared_by_user_id, issued_at)
            VALUES (?, ?, ?, 'ISSUED', ?, ?, ?, UTC_TIMESTAMP())",
        );
        $insertBill->execute([
            $ticketId,
            $version,
            $billNumber,
            $amount,
            $amount,
            $actorId,
        ]);
        $billId = (int) $pdo->lastInsertId();
        $insertLine = $pdo->prepare(
            'INSERT INTO repair_bill_items
            (bill_id, ticket_device_id, quote_item_id, item_type, description,
                quantity, unit_price, line_total)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        );
        $usedQuoteItem = $pdo->prepare(
            'SELECT 1 FROM repair_bill_items WHERE quote_item_id = ? LIMIT 1',
        );
        foreach ($billLines as $line) {
            $usedQuoteItem->execute([$line['quote_item_id']]);
            // A voided old bill may already own the unique quote item. The replacement keeps a snapshot.
            $quoteItemId = $usedQuoteItem->fetchColumn() ? null : $line['quote_item_id'];
            $insertLine->execute([
                $billId,
                $line['ticket_device_id'],
                $quoteItemId,
                $line['item_type'],
                $line['description'],
                $line['quantity'],
                $line['unit_price'],
                $line['line_total'],
            ]);
        }
        cashAudit($pdo, $actorId, 'repair_bill', $billId, 'BILL_ISSUED', [
            'ticket_code' => $ticket['ticket_code'],
            'bill_number' => $billNumber,
            'total_amount' => $amount,
        ]);
        $pdo->commit();
        return $billId;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function cashPageTicketForUpdate(PDO $pdo, array $actor, int $ticketId): array
{
    if (!rtRoleHasCapability((string) $actor['role'], 'billing.issue')) {
        throw new DomainException('Your role cannot issue a final bill.');
    }
    $ticketQuery = $pdo->prepare(
        "SELECT t.ticket_id, t.ticket_code, t.case_state, t.closure_outcome,
            t.accountable_branch_id, b.branch_name
        FROM repair_tickets t JOIN branches b ON b.branch_id = t.accountable_branch_id
        WHERE t.ticket_id = ? AND t.record_stage = 'ISSUED'
        AND EXISTS (
            SELECT 1 FROM user_branch_assignments a
            JOIN branches active ON active.branch_id = a.branch_id
            WHERE a.user_id = ? AND a.branch_id = t.accountable_branch_id AND active.is_active = 1
        ) FOR UPDATE",
    );
    $ticketQuery->execute([$ticketId, (int) $actor['user_id']]);
    $ticket = $ticketQuery->fetch();
    if (!$ticket) {
        throw new DomainException('Ticket unavailable or outside your assigned branches.');
    }
    $deviceQuery = $pdo->prepare(
        'SELECT d.ticket_device_id, d.item_code, d.repair_status, d.custody_state,
            d.physical_location_id, l.branch_id AS location_branch_id,
            q.quote_id, q.quote_status, q.updated_at AS quote_updated_at
        FROM ticket_devices d LEFT JOIN storage_locations l ON l.location_id = d.physical_location_id
        LEFT JOIN repair_quotes q ON q.quote_id = (
            SELECT latest.quote_id FROM repair_quotes latest
            WHERE latest.ticket_device_id = d.ticket_device_id
            ORDER BY latest.version_no DESC, latest.quote_id DESC LIMIT 1
        )
        WHERE d.ticket_id = ? ORDER BY d.child_sequence FOR UPDATE',
    );
    $deviceQuery->execute([$ticketId]);
    $ticket['devices'] = $deviceQuery->fetchAll();
    return $ticket;
}

function cashActiveDeliveryExists(PDO $pdo, int $ticketId): bool
{
    $query = $pdo->prepare(
        "SELECT delivery_run_id FROM delivery_runs
        WHERE ticket_id = ? AND run_status IN ('ASSIGNED','DISPATCHED','IN_PROGRESS')
        LIMIT 1"
    );
    $query->execute([$ticketId]);
    return (bool) $query->fetchColumn();
}

function cashRecordPayment(
    PDO $pdo,
    int $actorId,
    int $billId,
    string $expectedVersion,
    string $amountText,
    string $requestKey,
): void {
    $amountCents = cashAmountCents($amountText);
    if ($amountCents <= 0 || !preg_match('/^[a-f0-9]{64}$/D', $requestKey)) {
        throw new DomainException('Enter a valid amount and reopen the payment form.');
    }
    $pdo->beginTransaction();
    try {
        $actor = cashLockActor($pdo, $actorId);
        if (!rtRoleHasCapability((string) $actor['role'], 'billing.payment.record')) {
            throw new DomainException('Your role cannot record cash payments.');
        }
        $bill = cashBillForUpdate($pdo, $actor, $billId);
        if (cashActiveDeliveryExists($pdo, (int) $bill['ticket_id'])) {
            throw new DomainException('A customer delivery is active. Return the run before recording counter cash.');
        }
        cashRefreshPaymentTotals($pdo, $bill);
        cashLoadBillChanges($pdo, $bill, true);
        if (!hash_equals(cashBillVersion($bill), $expectedVersion)) {
            throw new DomainException('The bill changed. Reload before recording another payment.');
        }
        if ($bill['bill_status'] !== 'ISSUED' || ($bill['case_state'] !== 'OPEN' && !$bill['latest_change_id'])) {
            throw new DomainException('This bill cannot receive another payment.');
        }
        $balance = $bill['balance_cents'];
        if ($amountCents > $balance) {
            throw new DomainException('The payment cannot be greater than the remaining balance.');
        }
        $pdo->prepare(
            "INSERT INTO repair_bill_payments
            (bill_id, payment_method, amount, request_key, received_by_user_id, received_at)
            VALUES (?, 'COUNTER_CASH', ?, ?, ?, UTC_TIMESTAMP())",
        )->execute([$billId, cashAmountText($amountCents), $requestKey, $actorId]);
        $pdo->prepare('UPDATE repair_bills SET updated_at = UTC_TIMESTAMP() WHERE bill_id = ?')->execute([
            $billId,
        ]);
        cashAudit($pdo, $actorId, 'repair_bill', $billId, 'COUNTER_CASH_RECEIVED', [
            'amount' => cashAmountText($amountCents),
            'balance_after' => cashAmountText($balance - $amountCents),
        ]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

// Corrections set a new total. Refunds change net cash while leaving the original receipts intact.
function cashLoadBillChanges(PDO $pdo, array &$bill, bool $lock = false): void
{
    $query = $pdo->prepare($lock
        ? 'SELECT c.* FROM repair_bill_changes c WHERE c.bill_id = ? ORDER BY c.bill_change_id FOR UPDATE'
        : 'SELECT c.*, u.full_name FROM repair_bill_changes c JOIN users u ON u.user_id = c.actor_user_id
            WHERE c.bill_id = ? ORDER BY c.bill_change_id');
    $query->execute([(int) $bill['bill_id']]);
    $bill['changes'] = $query->fetchAll();
    $bill['latest_change_id'] = 0;
    $bill['corrected_cents'] = cashAmountCents((string) $bill['total_amount']);
    $bill['refunded_cents'] = 0;
    foreach ($bill['changes'] as $change) {
        $amount = cashAmountCents((string) $change['amount']);
        if ($change['change_type'] === 'CORRECTION') {
            $bill['corrected_cents'] = $amount;
        } else {
            $bill['refunded_cents'] += $amount;
        }
        $bill['latest_change_id'] = (int) $change['bill_change_id'];
    }
    $paid = cashAmountCents((string) $bill['amount_paid']) - $bill['refunded_cents'];
    $difference = $bill['corrected_cents'] - $paid;
    $bill['balance_cents'] = max(0, $difference);
    $bill['refund_due_cents'] = max(0, -$difference);
}

// Void only an unpaid issued bill. Paid bills must use the audited correction/refund workflow.
function cashVoidUnpaidBill(
    PDO $pdo,
    int $actorId,
    int $billId,
    string $expectedVersion,
    string $reason,
    bool $confirmed,
): void {
    $reason = trim($reason);
    if (!$confirmed || $reason === '' || mb_strlen($reason) > 500) {
        throw new DomainException('Enter a reason and confirm the unpaid bill void.');
    }
    $pdo->beginTransaction();
    try {
        $actor = cashLockActor($pdo, $actorId);
        if (!in_array($actor['role'], ['ADMIN', 'MANAGER'], true)) {
            throw new DomainException('Only an administrator or manager can void an unpaid bill.');
        }
        $bill = cashBillForUpdate($pdo, $actor, $billId);
        cashRefreshPaymentTotals($pdo, $bill);
        cashLoadBillChanges($pdo, $bill, true);
        if (!hash_equals(cashBillVersion($bill), $expectedVersion)) {
            throw new DomainException('The bill changed. Reopen it before voiding.');
        }
        if ($bill['bill_status'] !== 'ISSUED' || $bill['case_state'] !== 'OPEN') {
            throw new DomainException('Only an issued bill on an open ticket can be voided.');
        }
        if ((int) $bill['latest_payment_id'] > 0 || cashAmountCents((string) $bill['amount_paid']) > 0 ||
            $bill['changes']) {
            throw new DomainException('This bill has financial activity. Use the correction/refund workflow instead.');
        }
        if (cashActiveDeliveryExists($pdo, (int) $bill['ticket_id'])) {
            throw new DomainException('Return the active delivery before voiding this bill.');
        }
        $void = $pdo->prepare(
            "UPDATE repair_bills SET bill_status = 'VOIDED', voided_at = UTC_TIMESTAMP(),
                void_reason = ?, updated_at = UTC_TIMESTAMP()
            WHERE bill_id = ? AND bill_status = 'ISSUED'",
        );
        $void->execute([$reason, $billId]);
        if ($void->rowCount() !== 1) {
            throw new DomainException('The bill is no longer available to void.');
        }
        cashAudit($pdo, $actorId, 'repair_bill', $billId, 'BILL_VOIDED', [
            'ticket_code' => $bill['ticket_code'],
            'bill_number' => $bill['bill_number'],
            'reason' => $reason,
            'total_amount' => $bill['total_amount'],
        ]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function cashRecordBillChange(
    PDO $pdo,
    int $actorId,
    int $billId,
    string $version,
    string $action,
    string $amountText,
    string $reason,
    bool $confirmed,
): void {
    $amount = cashAmountCents($amountText);
    $reason = trim($reason);
    if (!in_array($action, ['correction', 'refund'], true) || !$confirmed ||
        $reason === '' || mb_strlen($reason) > 500) {
        throw new DomainException('Enter a reason and confirm the change.');
    }
    $pdo->beginTransaction();
    try {
        $actor = cashLockActor($pdo, $actorId);
        $roles = $action === 'correction' ? ['ADMIN', 'MANAGER'] : ['ADMIN', 'CASHIER'];
        if (!in_array($actor['role'], $roles, true)) {
            throw new DomainException('Your role cannot record this change.');
        }
        $bill = cashBillForUpdate($pdo, $actor, $billId);
        if (cashActiveDeliveryExists($pdo, (int) $bill['ticket_id'])) {
            throw new DomainException('A customer delivery is active. Return the run before changing the bill.');
        }
        cashRefreshPaymentTotals($pdo, $bill);
        cashLoadBillChanges($pdo, $bill, true);
        if (!hash_equals(cashBillVersion($bill), $version) || $bill['bill_status'] !== 'ISSUED') {
            throw new DomainException('The bill changed. Reopen it before recording this change.');
        }
        if ($action === 'correction' && ($amount === $bill['corrected_cents'] ||
            cashAmountCents((string) $bill['amount_paid']) === 0)) {
            throw new DomainException('A paid bill and a different total are required.');
        }
        if ($action === 'refund' && ($amount <= 0 || $amount > $bill['refund_due_cents'])) {
            throw new DomainException('The refund must be greater than zero and at most the remaining refund due.');
        }
        $pdo->prepare(
            'INSERT INTO repair_bill_changes (bill_id, change_type, amount, reason, actor_user_id, created_at)
            VALUES (?, ?, ?, ?, ?, UTC_TIMESTAMP())',
        )->execute([$billId, strtoupper($action), cashAmountText($amount), $reason, $actorId]);
        cashAudit($pdo, $actorId, 'repair_bill', $billId, strtoupper($action) . '_RECORDED', [
            'amount' => cashAmountText($amount),
            'reason' => $reason,
        ]);
        $pdo->commit();
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}

// Use the same eligibility rules in the preview and on locked records at confirmation.
function cashHandoverBlockers(array $bill, array $ticket): array
{
    if ($bill['bill_status'] !== 'ISSUED' || $bill['case_state'] !== 'OPEN') {
        return ['Only an issued bill on an open ticket can be handed over.'];
    }

    $blockers = [];
    if ($bill['balance_cents'] > 0) {
        $blockers[] = 'Collect the full bill balance before releasing the device.';
    }
    if ($bill['refund_due_cents'] > 0) {
        $blockers[] = 'Record the outstanding refund before handover.';
    }
    if (!$ticket['devices']) {
        $blockers[] = 'This ticket has no devices to return.';
    }
    foreach ($ticket['devices'] as $device) {
        $code = $device['item_code'];
        if (!in_array($device['repair_status'], ['READY_FOR_PICKUP', 'CANCELLED'], true)) {
            $status = strtolower(str_replace('_', ' ', $device['repair_status']));
            $blockers[] = $code . ' is ' . $status . '. Mark it ready for pickup before handover.';
        }
        if ($device['custody_state'] !== 'AT_LOCATION' || !$device['physical_location_id'] ||
            (int) $device['location_branch_id'] !== (int) $ticket['accountable_branch_id']) {
            $blockers[] = $code . ' must be received at the assigned branch before handover.';
        }
    }

    return $blockers;
}

function cashCompleteHandover(
    PDO $pdo,
    int $actorId,
    int $billId,
    string $expectedVersion,
    string $recipient,
    string $relationship,
    string $conditionConfirmed,
): void {
    $recipient = trim($recipient);
    if (
        $recipient === '' ||
        mb_strlen($recipient) > 160 ||
        !in_array($relationship, ['CUSTOMER', 'AUTHORIZED_REPRESENTATIVE'], true) ||
        $conditionConfirmed !== 'yes'
    ) {
        throw new DomainException(
            'Enter the recipient name, choose their relationship, and confirm the device check.',
        );
    }
    $pdo->beginTransaction();
    try {
        $actor = cashLockActor($pdo, $actorId);
        if (!rtRoleHasCapability((string) $actor['role'], 'billing.pickup.complete')) {
            throw new DomainException('Your role cannot complete a counter handover.');
        }
        $bill = cashBillForUpdate($pdo, $actor, $billId);
        if (cashActiveDeliveryExists($pdo, (int) $bill['ticket_id'])) {
            throw new DomainException('A customer delivery is active. Return the run before completing a counter pickup.');
        }
        cashRefreshPaymentTotals($pdo, $bill);
        cashLoadBillChanges($pdo, $bill, true);
        if (!hash_equals(cashBillVersion($bill), $expectedVersion)) {
            throw new DomainException('The bill changed. Reload before confirming handover.');
        }
        if ($bill['bill_status'] !== 'ISSUED' || $bill['case_state'] !== 'OPEN') {
            throw new DomainException('Only an issued bill on an open ticket can be handed over.');
        }
        $ticket = cashPageTicketForHandover($pdo, $actor, (int) $bill['ticket_id']);
        $blockers = cashHandoverBlockers($bill, $ticket);
        if ($blockers) {
            throw new DomainException($blockers[0]);
        }

        $relationshipLabel = $relationship === 'CUSTOMER'
            ? 'customer'
            : 'authorized representative';
        $internalNote = 'Released to ' . $recipient . ' (' . $relationshipLabel .
            '). Recipient confirmed the device and accessories were checked.';
        foreach ($ticket['devices'] as $device) {
            $deviceId = (int) $device['ticket_device_id'];
            $returnedStatus = $device['repair_status'] === 'CANCELLED' ? 'CANCELLED' : 'COMPLETED';
            $pdo->prepare(
                "UPDATE ticket_devices SET repair_status = ?, custody_state = 'WITH_CUSTOMER',
                    physical_location_id = NULL, return_handover_at = UTC_TIMESTAMP(), return_handover_by = ?
                WHERE ticket_device_id = ?",
            )->execute([$returnedStatus, $actorId, $deviceId]);
            $pdo->prepare(
                "INSERT INTO ticket_status_events
                (ticket_device_id, from_status, to_status, actor_type, actor_user_id,
                    internal_note, public_summary, is_customer_visible, created_at)
                VALUES (?, ?, ?, 'USER', ?, ?,
                    'Device returned to the customer.', 1, UTC_TIMESTAMP())",
            )->execute([$deviceId, $device['repair_status'], $returnedStatus, $actorId, $internalNote]);
            $pdo->prepare(
                "INSERT INTO device_custody_events
                (ticket_device_id, event_type, from_location_id, performed_by_user_id, note, happened_at)
                VALUES (?, 'RETURNED_TO_CUSTOMER', ?, ?, ?, UTC_TIMESTAMP())",
            )->execute([
                $deviceId,
                $device['physical_location_id'],
                $actorId,
                $internalNote,
            ]);
        }
        $statuses = array_unique(array_column($ticket['devices'], 'repair_status'));
        $outcome = count($statuses) > 1 ? 'MIXED_OUTCOME'
            : ($statuses[0] === 'CANCELLED' ? 'ALL_CANCELLED' : 'ALL_COMPLETED');
        $pdo->prepare(
            "UPDATE repair_tickets SET case_state = 'CLOSED', closure_outcome = ?,
                closed_at = UTC_TIMESTAMP() WHERE ticket_id = ? AND case_state = 'OPEN'",
        )->execute([$outcome, (int) $bill['ticket_id']]);
        cashAudit($pdo, $actorId, 'repair_ticket', (int) $bill['ticket_id'], 'TICKET_HANDED_OVER', [
            'bill_id' => $billId,
            'recipient' => $recipient,
            'relationship' => $relationship,
            'device_count' => count($ticket['devices']),
        ]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function cashLockActor(PDO $pdo, int $actorId): array
{
    $query = $pdo->prepare('SELECT user_id, role, is_active FROM users WHERE user_id = ? FOR UPDATE');
    $query->execute([$actorId]);
    $actor = $query->fetch();
    if (!$actor || !(int) $actor['is_active']) {
        throw new DomainException('Your account cannot record cash or handover actions.');
    }
    return $actor;
}

function cashBillForUpdate(PDO $pdo, array $actor, int $billId): array
{
    $query = $pdo->prepare(
        'SELECT rb.bill_id, rb.ticket_id, rb.bill_number, rb.bill_status, rb.total_amount,
            rb.currency, rb.updated_at, t.ticket_code, t.case_state, t.closure_outcome,
            t.accountable_branch_id, b.branch_name,
            COALESCE(payments.amount_paid, 0) AS amount_paid,
            COALESCE(payments.latest_payment_id, 0) AS latest_payment_id
        FROM repair_bills rb
        JOIN repair_tickets t ON t.ticket_id = rb.ticket_id
        JOIN branches b ON b.branch_id = t.accountable_branch_id
        LEFT JOIN (
            SELECT bill_id, SUM(amount) AS amount_paid, MAX(payment_id) AS latest_payment_id
            FROM repair_bill_payments GROUP BY bill_id
        ) payments ON payments.bill_id = rb.bill_id
        WHERE rb.bill_id = ? AND t.record_stage = \'ISSUED\'
        AND EXISTS (
            SELECT 1 FROM user_branch_assignments a
            JOIN branches active ON active.branch_id = a.branch_id
            WHERE a.user_id = ? AND active.is_active = 1
                AND a.branch_id = t.accountable_branch_id
        ) FOR UPDATE',
    );
    $query->execute([$billId, (int) $actor['user_id']]);
    $bill = $query->fetch();
    if (!$bill) {
        throw new DomainException('Bill unavailable or outside your assigned branches.');
    }
    return $bill;
}

// Lock and total payment rows after locking the bill, so concurrent cash actions see the latest balance.
function cashRefreshPaymentTotals(PDO $pdo, array &$bill): void
{
    $query = $pdo->prepare(
        'SELECT payment_id, amount FROM repair_bill_payments WHERE bill_id = ? ORDER BY payment_id FOR UPDATE',
    );
    $query->execute([(int) $bill['bill_id']]);
    $paidCents = 0;
    $latestPaymentId = 0;
    foreach ($query->fetchAll() as $payment) {
        $paidCents += cashAmountCents((string) $payment['amount']);
        $latestPaymentId = (int) $payment['payment_id'];
    }
    $bill['amount_paid'] = cashAmountText($paidCents);
    $bill['latest_payment_id'] = $latestPaymentId;
}

function cashPageTicketForHandover(PDO $pdo, array $actor, int $ticketId): array
{
    $query = $pdo->prepare(
        "SELECT t.ticket_id, t.case_state, t.accountable_branch_id
        FROM repair_tickets t
        WHERE t.ticket_id = ? AND t.record_stage = 'ISSUED' AND t.case_state = 'OPEN'
        AND EXISTS (
            SELECT 1 FROM user_branch_assignments a
            JOIN branches active ON active.branch_id = a.branch_id
            WHERE a.user_id = ? AND active.is_active = 1
                AND a.branch_id = t.accountable_branch_id
        ) FOR UPDATE",
    );
    $query->execute([$ticketId, (int) $actor['user_id']]);
    $ticket = $query->fetch();
    if (!$ticket) {
        throw new DomainException('Ticket unavailable or already closed.');
    }
    $devices = $pdo->prepare(
        'SELECT d.ticket_device_id, d.item_code, d.repair_status, d.custody_state,
            d.physical_location_id, l.branch_id AS location_branch_id
        FROM ticket_devices d LEFT JOIN storage_locations l ON l.location_id = d.physical_location_id
        WHERE d.ticket_id = ? ORDER BY d.child_sequence FOR UPDATE',
    );
    $devices->execute([$ticketId]);
    $ticket['devices'] = $devices->fetchAll();
    return $ticket;
}

function cashAudit(
    PDO $pdo,
    int $actorId,
    string $entityType,
    int $entityId,
    string $action,
    array $after,
): void {
    $pdo->prepare(
        "INSERT INTO audit_events
        (actor_type, actor_user_id, entity_type, entity_id, action, after_data, created_at)
        VALUES ('USER', ?, ?, ?, ?, ?, UTC_TIMESTAMP())",
    )->execute([$actorId, $entityType, $entityId, $action, json_encode($after, JSON_THROW_ON_ERROR)]);
}

function cashIsRetryableTransactionError(Throwable $error): bool
{
    if (!$error instanceof PDOException) {
        return false;
    }
    $sqlState = (string) ($error->errorInfo[0] ?? $error->getCode());
    $driverCode = (int) ($error->errorInfo[1] ?? 0);
    return $sqlState === '40001' || in_array($driverCode, [1205, 1213], true);
}

function cashRequestBillException(
    PDO $pdo,
    int $actorId,
    int $billId,
    string $expectedVersion,
    string $action,
    ?string $amountText,
    string $reason,
    string $requestNonce,
    bool $confirmed,
): int {
    $action = strtoupper(trim($action));
    $reason = trim($reason);
    if (!$confirmed || !in_array($action, ['VOID', 'CORRECTION', 'REFUND'], true) ||
        $reason === '' || mb_strlen($reason) > 500 ||
        !preg_match('/^[a-f0-9]{64}$/D', $requestNonce)) {
        throw new DomainException('Enter a valid reason and confirm the exception request.');
    }
    $amount = null;
    if ($action === 'VOID') {
        if ($amountText !== null && trim($amountText) !== '') {
            throw new DomainException('An unpaid bill void must not include an amount.');
        }
    } else {
        if ($amountText === null) {
            throw new DomainException('Enter the requested financial amount.');
        }
        $amount = cashAmountCents($amountText);
        if ($amount <= 0) {
            throw new DomainException('The requested amount must be greater than zero.');
        }
    }
    $requestKey = hash('sha256', $requestNonce);
    for ($attempt = 1; $attempt <= 3; $attempt++) {
        $pdo->beginTransaction();
        try {
        $actor = cashLockActor($pdo, $actorId);
        $allowed = $action === 'CORRECTION'
            ? ['BRANCH_MANAGER', 'MANAGER']
            : ['FRONT_DESK', 'INTAKE_AGENT', 'CASHIER', 'BRANCH_MANAGER', 'MANAGER'];
        if (!in_array($actor['role'], $allowed, true)) {
            throw new DomainException('Your role cannot request this bill exception.');
        }
        // Resolve an identical nonce retry before checking mutable bill state: an
        // already-approved request necessarily changed the bill version.
        $existingKey = $pdo->prepare(
            'SELECT request_id, bill_id, branch_id, action_type, requested_amount, reason,
                requested_by_user_id
             FROM repair_bill_exception_requests WHERE request_key = ? FOR UPDATE',
        );
        $existingKey->execute([$requestKey]);
        $existing = $existingKey->fetch();
        if ($existing) {
            $same = (int) $existing['bill_id'] === $billId &&
                $existing['action_type'] === $action &&
                $existing['requested_amount'] === ($amount === null ? null : cashAmountText($amount)) &&
                $existing['reason'] === $reason &&
                (int) $existing['requested_by_user_id'] === $actorId;
            if (!$same) {
                throw new DomainException('This request nonce was already used for different request data.');
            }
            $pdo->commit();
            return (int) $existing['request_id'];
        }
        $bill = cashBillForUpdate($pdo, $actor, $billId);
        cashRefreshPaymentTotals($pdo, $bill);
        cashLoadBillChanges($pdo, $bill, true);
        $version = cashBillVersion($bill);
        if (!hash_equals($version, $expectedVersion) || $bill['bill_status'] !== 'ISSUED') {
            throw new DomainException('The bill changed. Reopen it before requesting an exception.');
        }
        if (cashActiveDeliveryExists($pdo, (int) $bill['ticket_id'])) {
            throw new DomainException('A customer delivery is active. Return the run before requesting a bill change.');
        }
        if ($action === 'VOID') {
            if ($bill['case_state'] !== 'OPEN' || (int) $bill['latest_payment_id'] > 0 ||
                cashAmountCents((string) $bill['amount_paid']) > 0 || $bill['changes']) {
                throw new DomainException('Only an unpaid issued bill on an open ticket with no prior changes can be voided.');
            }
        } elseif ($action === 'CORRECTION') {
            if (cashAmountCents((string) $bill['amount_paid']) <= 0 ||
                $amount === $bill['corrected_cents']) {
                throw new DomainException('A correction requires a paid bill and a different target total.');
            }
        } elseif ($amount > (int) $bill['refund_due_cents']) {
            throw new DomainException('The refund exceeds the currently refundable balance.');
        }

        $pending = $pdo->prepare(
            "SELECT request_id FROM repair_bill_exception_requests
             WHERE bill_id = ? AND status = 'PENDING' LIMIT 1 FOR UPDATE",
        );
        $pending->execute([$billId]);
        if ($pending->fetchColumn()) {
            throw new DomainException('A financial exception request is already pending for this bill.');
        }
        $insert = $pdo->prepare(
            "INSERT INTO repair_bill_exception_requests
            (bill_id, branch_id, action_type, requested_amount, reason, bill_version_hash,
                request_key, status, requested_by_user_id, requested_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'PENDING', ?, UTC_TIMESTAMP())",
        );
        $insert->execute([
            $billId, (int) $bill['accountable_branch_id'], $action,
            $amount === null ? null : cashAmountText($amount), $reason, $version,
            $requestKey, $actorId,
        ]);
        $requestId = (int) $pdo->lastInsertId();
        cashAudit($pdo, $actorId, 'repair_bill_exception', $requestId, 'BILL_EXCEPTION_REQUESTED', [
            'request_id' => $requestId, 'bill_id' => $billId,
            'branch_id' => (int) $bill['accountable_branch_id'],
            'action_type' => $action, 'requested_amount' => $amount === null ? null : cashAmountText($amount),
            'maker_user_id' => $actorId, 'reason' => $reason,
        ]);
        $pdo->commit();
        return $requestId;
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($attempt < 3 && cashIsRetryableTransactionError($error)) {
                usleep(random_int(10000, 40000) * $attempt);
                continue;
            }
            throw $error;
        }
    }
    throw new RuntimeException('Financial exception transaction retry limit reached.');
}

/**
 * Decide and, on approval, execute the bill exception in the same transaction.
 * Returns the terminal request status; STALE is a committed no-mutation result.
 */
function cashDecideBillException(
    PDO $pdo,
    int $approverId,
    int $requestId,
    bool $approve,
    string $decisionReason,
): string {
    $decisionReason = trim($decisionReason);
    if (!$approve && ($decisionReason === '' || mb_strlen($decisionReason) > 500)) {
        throw new DomainException('A rejection reason is required.');
    }
    if ($approve && mb_strlen($decisionReason) > 500) {
        throw new DomainException('The approval note is too long.');
    }
    for ($attempt = 1; $attempt <= 3; $attempt++) {
        $pdo->beginTransaction();
        try {
        $approver = cashLockActor($pdo, $approverId);
        if (!in_array($approver['role'], ['BRANCH_MANAGER', 'MANAGER'], true)) {
            throw new DomainException('Only an assigned Branch Manager can decide a bill exception.');
        }
        $lookup = $pdo->prepare(
            'SELECT bill_id FROM repair_bill_exception_requests WHERE request_id = ?',
        );
        $lookup->execute([$requestId]);
        $billId = $lookup->fetchColumn();
        if (!$billId) {
            throw new DomainException('The exception request is unavailable.');
        }
        $bill = cashBillForUpdate($pdo, $approver, (int) $billId);
        $requestQuery = $pdo->prepare(
            'SELECT * FROM repair_bill_exception_requests WHERE request_id = ? AND bill_id = ? FOR UPDATE',
        );
        $requestQuery->execute([$requestId, (int) $billId]);
        $request = $requestQuery->fetch();
        if (!$request || $request['status'] !== 'PENDING') {
            throw new DomainException('This exception request is no longer pending.');
        }
        if ((int) $request['requested_by_user_id'] === $approverId) {
            throw new DomainException('The requester cannot approve their own exception.');
        }
        if ((int) $request['branch_id'] !== (int) $bill['accountable_branch_id']) {
            throw new DomainException('The bill branch changed. This request cannot be approved.');
        }

        cashRefreshPaymentTotals($pdo, $bill);
        cashLoadBillChanges($pdo, $bill, true);
        $currentVersion = cashBillVersion($bill);
        if (!hash_equals((string) $request['bill_version_hash'], $currentVersion) ||
            $bill['bill_status'] !== 'ISSUED' ||
            cashActiveDeliveryExists($pdo, (int) $bill['ticket_id'])) {
            $stale = $pdo->prepare(
                "UPDATE repair_bill_exception_requests SET status = 'STALE',
                    decided_by_user_id = ?, decision_reason = ?, decided_at = UTC_TIMESTAMP()
                 WHERE request_id = ? AND status = 'PENDING'",
            );
            $stale->execute([$approverId, 'Bill state or version changed after submission.', $requestId]);
            cashAudit($pdo, $approverId, 'repair_bill_exception', $requestId, 'BILL_EXCEPTION_STALE', [
                'request_id' => $requestId, 'bill_id' => (int) $billId,
                'maker_user_id' => (int) $request['requested_by_user_id'],
                'checker_user_id' => $approverId, 'action_type' => $request['action_type'],
            ]);
            $pdo->commit();
            return 'STALE';
        }

        if (!$approve) {
            $reject = $pdo->prepare(
                "UPDATE repair_bill_exception_requests SET status = 'REJECTED',
                    decided_by_user_id = ?, decision_reason = ?, decided_at = UTC_TIMESTAMP()
                 WHERE request_id = ? AND status = 'PENDING'",
            );
            $reject->execute([$approverId, $decisionReason, $requestId]);
            if ($reject->rowCount() !== 1) {
                throw new DomainException('This exception request was already decided.');
            }
            cashAudit($pdo, $approverId, 'repair_bill_exception', $requestId, 'BILL_EXCEPTION_REJECTED', [
                'request_id' => $requestId, 'bill_id' => (int) $billId,
                'maker_user_id' => (int) $request['requested_by_user_id'],
                'checker_user_id' => $approverId, 'action_type' => $request['action_type'],
                'reason' => $decisionReason,
            ]);
            $pdo->commit();
            return 'REJECTED';
        }

        $action = (string) $request['action_type'];
        $amount = $request['requested_amount'] === null
            ? null
            : cashAmountCents((string) $request['requested_amount']);
        if ($action === 'VOID') {
            if ($bill['case_state'] !== 'OPEN' || (int) $bill['latest_payment_id'] > 0 ||
                cashAmountCents((string) $bill['amount_paid']) > 0 || $bill['changes']) {
                throw new DomainException('The bill no longer meets unpaid-void requirements.');
            }
            $void = $pdo->prepare(
                "UPDATE repair_bills SET bill_status = 'VOIDED', voided_at = UTC_TIMESTAMP(),
                    void_reason = ?, updated_at = UTC_TIMESTAMP()
                 WHERE bill_id = ? AND bill_status = 'ISSUED'",
            );
            $void->execute([(string) $request['reason'], (int) $billId]);
            if ($void->rowCount() !== 1) {
                throw new DomainException('The bill is no longer available to void.');
            }
            cashAudit($pdo, $approverId, 'repair_bill', (int) $billId, 'BILL_VOIDED', [
                'request_id' => $requestId, 'maker_user_id' => (int) $request['requested_by_user_id'],
                'checker_user_id' => $approverId, 'reason' => $request['reason'],
                'total_amount' => $bill['total_amount'],
            ]);
        } elseif ($action === 'CORRECTION') {
            if ($amount === null || cashAmountCents((string) $bill['amount_paid']) <= 0 ||
                $amount === $bill['corrected_cents']) {
                throw new DomainException('The bill no longer meets correction requirements.');
            }
        } elseif ($action === 'REFUND') {
            if ($amount === null || $amount <= 0 || $amount > (int) $bill['refund_due_cents']) {
                throw new DomainException('The refund exceeds the current refundable balance.');
            }
        } else {
            throw new DomainException('Unknown bill exception action.');
        }

        $changeId = null;
        if (in_array($action, ['CORRECTION', 'REFUND'], true)) {
            $insertChange = $pdo->prepare(
                'INSERT INTO repair_bill_changes
                (bill_id, change_type, amount, reason, actor_user_id, created_at)
                 VALUES (?, ?, ?, ?, ?, UTC_TIMESTAMP())',
            );
            $insertChange->execute([
                (int) $billId, $action,
                cashAmountText((int) $amount), (string) $request['reason'], $approverId,
            ]);
            $changeId = (int) $pdo->lastInsertId();
            cashAudit($pdo, $approverId, 'repair_bill', (int) $billId, $action . '_RECORDED', [
                'request_id' => $requestId, 'maker_user_id' => (int) $request['requested_by_user_id'],
                'checker_user_id' => $approverId, 'amount' => cashAmountText((int) $amount),
                'reason' => $request['reason'],
            ]);
        }
        $complete = $pdo->prepare(
            "UPDATE repair_bill_exception_requests SET status = 'APPROVED',
                decided_by_user_id = ?, decision_reason = ?, decided_at = UTC_TIMESTAMP(),
                executed_at = UTC_TIMESTAMP(), result_bill_change_id = ?
             WHERE request_id = ? AND status = 'PENDING'",
        );
        $complete->execute([
            $approverId, $decisionReason !== '' ? $decisionReason : null,
            $changeId, $requestId,
        ]);
        if ($complete->rowCount() !== 1) {
            throw new DomainException('This exception request was already decided.');
        }
        cashAudit($pdo, $approverId, 'repair_bill_exception', $requestId, 'BILL_EXCEPTION_APPROVED', [
            'request_id' => $requestId, 'bill_id' => (int) $billId,
            'maker_user_id' => (int) $request['requested_by_user_id'],
            'checker_user_id' => $approverId, 'action_type' => $action,
            'requested_amount' => $request['requested_amount'],
            'result_bill_change_id' => $changeId,
        ]);
        $pdo->commit();
        return 'APPROVED';
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($attempt < 3 && cashIsRetryableTransactionError($error)) {
                usleep(random_int(10000, 40000) * $attempt);
                continue;
            }
            throw $error;
        }
    }
    throw new RuntimeException('Financial exception transaction retry limit reached.');
}

function cashLoadBillExceptionHistory(PDO $pdo, array &$bill): void
{
    $query = $pdo->prepare(
        'SELECT r.request_id, r.action_type, r.requested_amount, r.reason, r.status,
            r.requested_at, r.decided_at, r.executed_at, r.decision_reason,
            maker.full_name AS requester_name, checker.full_name AS checker_name
         FROM repair_bill_exception_requests r
         JOIN users maker ON maker.user_id = r.requested_by_user_id
         LEFT JOIN users checker ON checker.user_id = r.decided_by_user_id
         WHERE r.bill_id = ? ORDER BY r.request_id DESC',
    );
    $query->execute([(int) $bill['bill_id']]);
    $bill['exception_requests'] = $query->fetchAll();
}

function cashPendingBillExceptions(PDO $pdo, array $user): array
{
    if (!in_array($user['role'] ?? '', ['BRANCH_MANAGER', 'MANAGER'], true)) {
        throw new DomainException('Only a Branch Manager can review financial exceptions.');
    }
    $query = $pdo->prepare(
        "SELECT r.request_id, r.bill_id, r.branch_id, r.action_type, r.requested_amount,
            r.reason, r.requested_at, r.requested_by_user_id,
            maker.full_name AS requester_name, rb.bill_number, rb.bill_status,
            t.ticket_code, b.branch_name
         FROM repair_bill_exception_requests r
         JOIN repair_bills rb ON rb.bill_id = r.bill_id
         JOIN repair_tickets t ON t.ticket_id = rb.ticket_id
         JOIN branches b ON b.branch_id = r.branch_id AND b.branch_id = t.accountable_branch_id
         JOIN users maker ON maker.user_id = r.requested_by_user_id
         WHERE r.status = 'PENDING' AND r.requested_by_user_id <> ?
            AND b.is_active = 1
            AND EXISTS (
                SELECT 1 FROM user_branch_assignments a
                WHERE a.user_id = ? AND a.branch_id = r.branch_id
            )
         ORDER BY r.requested_at, r.request_id",
    );
    $query->execute([(int) $user['user_id'], (int) $user['user_id']]);
    return $query->fetchAll();
}

function cashBillExceptionForReview(PDO $pdo, array $user, int $requestId): array
{
    if (!in_array($user['role'] ?? '', ['BRANCH_MANAGER', 'MANAGER'], true)) {
        throw new DomainException('Only a Branch Manager can review financial exceptions.');
    }
    $query = $pdo->prepare(
        "SELECT r.request_id, r.bill_id, r.branch_id, r.action_type, r.requested_amount,
            r.reason, r.requested_at, r.requested_by_user_id,
            maker.full_name AS requester_name, rb.bill_number, rb.bill_status,
            rb.total_amount, t.ticket_code, b.branch_name
         FROM repair_bill_exception_requests r
         JOIN repair_bills rb ON rb.bill_id = r.bill_id
         JOIN repair_tickets t ON t.ticket_id = rb.ticket_id
         JOIN branches b ON b.branch_id = r.branch_id AND b.branch_id = t.accountable_branch_id
         JOIN users maker ON maker.user_id = r.requested_by_user_id
         WHERE r.request_id = ? AND r.status = 'PENDING'
            AND r.requested_by_user_id <> ? AND b.is_active = 1
            AND EXISTS (
                SELECT 1 FROM user_branch_assignments a
                WHERE a.user_id = ? AND a.branch_id = r.branch_id
            )",
    );
    $query->execute([$requestId, (int) $user['user_id'], (int) $user['user_id']]);
    $request = $query->fetch();
    if (!$request) {
        throw new DomainException('Pending request unavailable or outside your assigned branches.');
    }
    return $request;
}

