<?php
declare(strict_types=1);
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../web.php';
require_once __DIR__ . '/../dashboard_data.php';
require_once __DIR__ . '/../authorization/policy.php';

// Receipt numbers identify a repair; only a private random code grants access.
function publicRepair(PDO $pdo, string $token, string $pin = '', string $historyPage = '1'): ?array
{
    $shortCode = preg_match('/^[a-f0-9]{5}$/iD', $token) === 1;
    if (!$shortCode && !preg_match('/^[a-f0-9]{64}$/iD', $token)) {
        return null;
    }
    $lookup = $shortCode ? 't.portal_code = ?' : 't.tracking_token_hash = ?';
    $query = $pdo->prepare("SELECT t.ticket_id, t.ticket_code, t.case_state, t.portal_pin_hash, b.branch_name, b.phone
        FROM repair_tickets t JOIN branches b ON b.branch_id = t.accountable_branch_id AND b.is_active = 1
        WHERE $lookup AND t.record_stage = 'ISSUED' LIMIT 1");
    $query->execute([$shortCode ? strtoupper($token) : hash('sha256', strtolower($token))]);
    $repair = $query->fetch();
    if ($shortCode) {
        // Equalize valid-format unknown codes; do not reveal which code exists.
        $dummyHash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        $matches = password_verify($pin, $repair['portal_pin_hash'] ?? $dummyHash);
        if (!$matches || !preg_match('/^[0-9]{4}$/D', $pin)) {
            return null;
        }
    }
    if (!$repair) {
        return null;
    }
    unset($repair['portal_pin_hash']);
    // List safe columns explicitly. Never return contacts, serials, evidence or private notes.
    $devices = $pdo->prepare("SELECT d.ticket_device_id, d.item_code,
        d.device_type_snapshot, d.make_snapshot, d.model_snapshot, d.repair_status,
        d.custody_state, d.public_summary, b.branch_name AS location_branch,
        b.address AS location_address, b.latitude AS location_latitude,
        b.longitude AS location_longitude
        FROM ticket_devices d
        LEFT JOIN storage_locations l ON l.location_id = d.physical_location_id
        LEFT JOIN branches b ON b.branch_id = l.branch_id
        WHERE d.ticket_id = ? ORDER BY d.child_sequence");
    $devices->execute([$repair['ticket_id']]);
    $repair['devices'] = $devices->fetchAll();

    // A branch is a current location only while custody is recorded at that location.
    foreach ($repair['devices'] as &$device) {
        if (
            $device['custody_state'] !== 'AT_LOCATION' ||
            $device['location_latitude'] === null ||
            $device['location_longitude'] === null
        ) {
            $device['location_latitude'] = null;
            $device['location_longitude'] = null;
        }
    }
    unset($device);

    // Resolve the newest revision only after private ticket access is validated.
    // Drafts, superseded prices and staff conversation evidence stay private.
    $quoteQuery = $pdo->prepare(
        'SELECT q.quote_id, q.version_no, q.quote_status, q.currency, q.total_amount,
                q.sent_at, q.expires_at, d.decision_source
         FROM repair_quotes q
         LEFT JOIN repair_quote_decisions d ON d.quote_id = q.quote_id
         WHERE q.ticket_device_id = ?
         ORDER BY q.version_no DESC LIMIT 1',
    );
    foreach ($repair['devices'] as &$device) {
        $device['delivery'] = publicDeliveryProgress($pdo, (int) $device['ticket_device_id']);
        $device['estimate'] = null;
        $quoteQuery->execute([(int) $device['ticket_device_id']]);
        $quote = $quoteQuery->fetch();
        if (
            $quote &&
            $quote['sent_at'] !== null &&
            in_array($quote['quote_status'], ['AWAITING_CUSTOMER', 'APPROVED', 'DECLINED'], true)
        ) {
            $quoteItemsQuery = $pdo->prepare(
                'SELECT item_type, description, quantity, unit_price, line_total
                 FROM repair_quote_items
                 WHERE quote_id = ?
                 ORDER BY quote_item_id',
            );
            $quoteItemsQuery->execute([(int) $quote['quote_id']]);
            $estimateItems = $quoteItemsQuery->fetchAll();

            $device['estimate'] = [
                'revision' => (int) $quote['version_no'],
                'items' => $estimateItems,
                'status' => $quote['quote_status'],
                'currency' => $quote['currency'],
                'total' => $quote['total_amount'],
                'expired' => $quote['quote_status'] === 'AWAITING_CUSTOMER' &&
                    $quote['expires_at'] !== null &&
                    strtotime($quote['expires_at'] . ' UTC') <= time(),
                'decision_source' => $quote['decision_source'],
            ];
        }
    }
    unset($device);

    $repair['history_page'] = dashboardPage(
        $pdo,
        "SELECT e.status_event_id, e.to_status, e.public_summary, e.created_at, d.item_code
        FROM ticket_status_events e JOIN ticket_devices d ON d.ticket_device_id = e.ticket_device_id
        WHERE d.ticket_id = ? AND e.is_customer_visible = 1",
        [$repair['ticket_id']],
        'created_at DESC, status_event_id DESC',
        $historyPage,
    );
    $repair['events'] = $repair['history_page']['rows'];
    return $repair;
}

// Delivery tracking exposes only a safe status and attempt timestamps, never the private manifest.
function publicDeliveryProgress(PDO $pdo, int $deviceId): ?array
{
    try {
        $runQuery = $pdo->prepare(
            "SELECT r.delivery_run_id, r.run_status, r.assigned_at, r.dispatched_at, r.updated_at
             FROM delivery_runs r
             JOIN delivery_run_items i ON i.delivery_run_id = r.delivery_run_id
             WHERE i.ticket_device_id = ?
             ORDER BY r.delivery_run_id DESC LIMIT 1"
        );
        $runQuery->execute([$deviceId]);
        $run = $runQuery->fetch();
    } catch (PDOException $error) {
        // Older databases remain usable until the additive COD migration is applied.
        if ($error->getCode() === '42S02') {
            return null;
        }
        throw $error;
    }

    if (!$run) {
        return null;
    }

    $attemptQuery = $pdo->prepare(
        'SELECT outcome, attempted_at FROM delivery_attempts
         WHERE delivery_run_id = ? ORDER BY attempt_no DESC'
    );
    $attemptQuery->execute([(int) $run['delivery_run_id']]);
    $attempts = [];
    foreach ($attemptQuery->fetchAll() as $attempt) {
        $attempts[] = [
            'outcome' => $attempt['outcome'],
            'label' => match ($attempt['outcome']) {
                'DELIVERED' => 'Delivered successfully',
                'CUSTOMER_UNAVAILABLE' => 'Customer unavailable',
                'ADDRESS_ISSUE' => 'Address needs confirmation',
                'CUSTOMER_DECLINED' => 'Delivery declined',
                default => 'Delivery attempt needs follow-up',
            },
            'summary' => match ($attempt['outcome']) {
                'DELIVERED' => 'Your repaired device was delivered.',
                'CUSTOMER_UNAVAILABLE', 'CUSTOMER_DECLINED' =>
                    'Delivery was not completed. The service team will contact you about the next step.',
                'ADDRESS_ISSUE' =>
                    'The service team needs to confirm the delivery address and will contact you.',
                default => 'The delivery could not be completed. The service team will contact you.',
            },
            'attempted_at' => $attempt['attempted_at'],
        ];
    }

    return [
        'status' => $run['run_status'],
        'label' => match ($run['run_status']) {
            'ASSIGNED' => 'Delivery arranged',
            'DISPATCHED' => 'On the way',
            'IN_PROGRESS' => 'Delivery attempt recorded',
            'COMPLETED' => 'Delivered',
            'RETURNED' => 'Returned to the service branch',
            'CANCELLED' => 'Delivery arrangement cancelled',
            default => 'Delivery status being confirmed',
        },
        'summary' => match ($run['run_status']) {
            'ASSIGNED' => 'The branch has arranged delivery. The courier will update this page after dispatch.',
            'DISPATCHED' => 'Your device is on its way. This page updates when the courier records a delivery attempt.',
            'IN_PROGRESS' => 'A delivery attempt has been recorded. The service team will contact you about the next step.',
            'COMPLETED' => 'The delivery was completed and the device was handed to the recipient.',
            'RETURNED' => 'Delivery was not completed. The device has been returned to the service branch.',
            'CANCELLED' => 'This delivery arrangement was cancelled. Contact the service branch for the next step.',
            default => 'Contact the service branch for the latest delivery information.',
        },
        'updated_at' => $run['updated_at'],
        'attempts' => $attempts,
    ];
}

// A customer may answer only the current, unexpired revision using the private ticket access.
function publicDecideQuote(
    PDO $pdo,
    string $token,
    string $pin,
    int $deviceId,
    int $revision,
    string $decision,
    string $comment = '',
): void {
    $token = strtolower(trim($token));
    $shortCode = preg_match('/^[a-f0-9]{5}$/D', $token) === 1;
    if (!$shortCode && !preg_match('/^[a-f0-9]{64}$/D', $token)) {
        throw new DomainException('Tracking access could not be verified. Re-enter your current code.');
    }
    if ($deviceId < 1 || $revision < 1) {
        throw new DomainException('Refresh tracking and review the current estimate before responding.');
    }
    if (!in_array($decision, ['APPROVED', 'DECLINED'], true)) {
        throw new DomainException('Choose approve or decline for this estimate.');
    }

    $comment = trim($comment);
    if (mb_strlen($comment) > 500) {
        throw new DomainException('Your message must be 500 characters or fewer.');
    }
    if ($shortCode && !preg_match('/^[0-9]{4}$/D', $pin)) {
        throw new DomainException('Tracking access could not be verified. Re-enter your current code and PIN.');
    }

    $lookup = $shortCode ? 't.portal_code = ?' : 't.tracking_token_hash = ?';
    $lookupValue = $shortCode ? strtoupper($token) : hash('sha256', $token);

    $pdo->beginTransaction();
    try {
        $ticketQuery = $pdo->prepare(
            "SELECT t.ticket_id, t.portal_pin_hash, t.case_state
             FROM repair_tickets t
             JOIN branches b ON b.branch_id = t.accountable_branch_id AND b.is_active = 1
             WHERE {$lookup} AND t.record_stage = 'ISSUED'
             LIMIT 1 FOR UPDATE",
        );
        $ticketQuery->execute([$lookupValue]);
        $ticket = $ticketQuery->fetch();

        if (!$ticket || ($shortCode && !password_verify($pin, (string) $ticket['portal_pin_hash']))) {
            throw new DomainException('Tracking access could not be verified. Re-enter your current code and PIN.');
        }

        $deviceQuery = $pdo->prepare(
            'SELECT ticket_device_id, repair_status, custody_state
             FROM ticket_devices
             WHERE ticket_device_id = ? AND ticket_id = ?
             FOR UPDATE',
        );
        $deviceQuery->execute([$deviceId, (int) $ticket['ticket_id']]);
        $device = $deviceQuery->fetch();

        if (
            !$device ||
            $ticket['case_state'] !== 'OPEN' ||
            $device['repair_status'] !== 'AWAITING_CUSTOMER_APPROVAL' ||
            $device['custody_state'] === 'WITH_CUSTOMER'
        ) {
            throw new DomainException('This estimate is no longer waiting for a response. Refresh tracking for the latest status.');
        }

        $quoteQuery = $pdo->prepare(
            'SELECT quote_id, version_no, quote_status, sent_at, expires_at
             FROM repair_quotes
             WHERE ticket_device_id = ?
             ORDER BY version_no DESC
             LIMIT 1 FOR UPDATE',
        );
        $quoteQuery->execute([$deviceId]);
        $quote = $quoteQuery->fetch();

        if (!$quote || (int) $quote['version_no'] !== $revision) {
            throw new DomainException('The estimate has changed. Refresh tracking and review the latest revision.');
        }
        if (
            $quote['quote_status'] !== 'AWAITING_CUSTOMER' ||
            $quote['sent_at'] === null
        ) {
            throw new DomainException('This estimate is no longer available for a response.');
        }
        if (
            $quote['expires_at'] !== null &&
            strtotime($quote['expires_at'] . ' UTC') <= time()
        ) {
            throw new DomainException('The response period ended. Contact the branch for an updated estimate.');
        }

        $quoteId = (int) $quote['quote_id'];
        $pdo->prepare(
            "INSERT INTO repair_quote_decisions
             (quote_id, decision, decision_source, recorded_by_user_id,
              customer_name_at_decision, customer_comment, decision_at)
             VALUES (?, ?, 'CUSTOMER_PORTAL', NULL, NULL, ?, UTC_TIMESTAMP())",
        )->execute([$quoteId, $decision, $comment !== '' ? $comment : null]);

        $pdo->prepare(
            "UPDATE repair_quotes
             SET quote_status = ?
             WHERE quote_id = ? AND quote_status = 'AWAITING_CUSTOMER'",
        )->execute([$decision, $quoteId]);

        // Approval releases the customer-decision gate; a decline keeps the repair paused
        // until the branch follows up. Neither response starts repair work.
        $summary = $decision === 'APPROVED'
            ? 'You approved the estimate. The branch can arrange the repair.'
            : 'You declined the estimate. Contact the branch to discuss next steps.';
        $nextStatus = $decision === 'APPROVED'
            ? 'DIAGNOSING'
            : $device['repair_status'];

        if ($nextStatus !== $device['repair_status']) {
            $pdo->prepare(
                'UPDATE ticket_devices SET repair_status = ? WHERE ticket_device_id = ?',
            )->execute([$nextStatus, $deviceId]);
        }

        $pdo->prepare(
            "INSERT INTO ticket_status_events
             (ticket_device_id, from_status, to_status, actor_type, actor_user_id,
              public_summary, is_customer_visible, created_at)
             VALUES (?, ?, ?, 'CUSTOMER', NULL, ?, 1, UTC_TIMESTAMP())",
        )->execute([$deviceId, $device['repair_status'], $nextStatus, $summary]);

        $pdo->prepare(
            "INSERT INTO audit_events
             (actor_type, actor_user_id, entity_type, entity_id, action,
              before_data, after_data, created_at)
             VALUES ('CUSTOMER', NULL, 'repair_quote', ?, ?, ?, ?, UTC_TIMESTAMP())",
        )->execute([
            $quoteId,
            'QUOTE_CUSTOMER_' . $decision,
            json_encode([
                'status' => 'AWAITING_CUSTOMER',
                'version' => (int) $quote['version_no'],
            ], JSON_THROW_ON_ERROR),
            json_encode([
                'status' => $decision,
                'source' => 'CUSTOMER_PORTAL',
            ], JSON_THROW_ON_ERROR),
        ]);

        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function publicCustody(array $device): string
{
    $branch = $device['location_branch'] ?: 'the service branch';
    return match ($device['custody_state']) {
        'AT_LOCATION' => 'At ' . $branch,
        'IN_TRANSIT' => 'In transit · contact the branch for the next handoff',
        'WITH_CUSTOMER' => 'Returned to the customer',
        default => 'Location awaiting staff confirmation',
    };
}

// Labels explain a staff-recorded estimate; viewing it does not grant approval rights.
function publicEstimateLabel(array $estimate): string
{
    if ($estimate['status'] === 'AWAITING_CUSTOMER' && $estimate['expired']) {
        return 'Response period ended';
    }
    return match ($estimate['status']) {
        'AWAITING_CUSTOMER' => 'Awaiting your response',
        'APPROVED' => ($estimate['decision_source'] ?? '') === 'CUSTOMER_PORTAL'
            ? 'Approved by you'
            : 'Approved (recorded by staff)',
        'DECLINED' => ($estimate['decision_source'] ?? '') === 'CUSTOMER_PORTAL'
            ? 'Declined by you'
            : 'Declined (recorded by staff)',
        default => 'Contact the branch',
    };
}

// Customer labels preserve the difference between active work and waiting states.
function publicStageLabel(array $device): string
{
    if ($device['custody_state'] === 'WITH_CUSTOMER') {
        return 'Returned to customer';
    }
    if ($device['repair_status'] === 'CANCELLED') {
        return 'Cancelled';
    }
    if ($device['custody_state'] === 'IN_TRANSIT') {
        return 'In transit';
    }
    if (($device['estimate']['status'] ?? '') === 'DECLINED') {
        return 'Estimate declined · branch follow-up';
    }
    return match ($device['repair_status']) {
        'AWAITING_CUSTOMER_APPROVAL' => 'Waiting for customer decision',
        'AWAITING_PARTS' => 'Waiting for parts',
        default => dashboardStatusLabel($device['repair_status']),
    };
}

function publicNextStep(array $device): string
{
    if ($device['custody_state'] === 'WITH_CUSTOMER') {
        return 'This device has been returned. Contact the branch if you need further help.';
    }
    if ($device['repair_status'] === 'CANCELLED') {
        return 'Contact the branch to discuss collection arrangements and any remaining charges.';
    }
    if ($device['custody_state'] === 'IN_TRANSIT') {
        return 'The device is in transit. Contact the branch to confirm the next handoff.';
    }

    $estimate = $device['estimate'] ?? null;

    if ($estimate && $estimate['status'] === 'DECLINED') {
        return 'The estimate was declined. Contact the branch to agree on next steps; this does not cancel the repair.';
    }

    if ($device['repair_status'] === 'AWAITING_CUSTOMER_APPROVAL') {
        if ($estimate && $estimate['status'] === 'AWAITING_CUSTOMER') {
            return $estimate['expired']
                ? 'The estimate response period ended. Contact the branch to request an updated estimate.'
                : 'The repair is paused for your decision. Review the current estimate and choose approve or decline below. Your response is saved for this revision.';
        }
        return 'The repair is paused while the branch confirms the estimate and response process. Contact the branch before work continues.';
    }

    if ($device['repair_status'] === 'AWAITING_PARTS') {
        return 'The repair is waiting for required parts. Contact the branch for an updated arrival estimate; this page does not show supplier or delivery tracking.';
    }

    if ($estimate && $estimate['status'] === 'AWAITING_CUSTOMER') {
        return $estimate['expired']
            ? 'The estimate response period ended. Contact the branch to request an updated estimate.'
            : 'Review the current estimate and choose approve or decline below. Your response is saved for this revision.';
    }
    return match ($device['repair_status']) {
        'RECEIVED' => 'The branch has received the device. Staff will begin the assessment.',
        'DIAGNOSING' => $estimate && $estimate['status'] === 'APPROVED'
            ? (($estimate['decision_source'] ?? '') === 'CUSTOMER_PORTAL'
                ? 'You approved the estimate. The branch can arrange the repair.'
                : 'The estimate was recorded as approved. Staff can arrange the repair.')
            : 'Diagnosis is underway. Ask the branch if you need a progress update.',
        'IN_PROGRESS' => 'Repair work is in progress. Check back for the next staff update.',
        'TESTING' => 'The device is being tested. The branch will confirm when it is ready.',
        'READY_FOR_PICKUP' => 'Contact the branch to confirm pickup and any balance before collection. Staff must complete checkout.',
        'COMPLETED' => 'Ask the branch to confirm the final handover details.',
        default => 'Contact the branch for the next confirmed step.',
    };
}

// Recheck account, branch and version inside the transaction before replacing access.
function replaceTrackingCode(
    PDO $pdo,
    int $userId,
    int $ticketId,
    string $expectedHash,
    bool $shortCode = false,
): string {
    $pdo->beginTransaction();
    try {
        $account = $pdo->prepare('SELECT role, is_active FROM users WHERE user_id = ? FOR UPDATE');
        $account->execute([$userId]);
        $user = $account->fetch();
        if (
            !$user ||
            !$user['is_active'] ||
            !rtRoleHasCapability((string) $user['role'], 'customer.tracking.manage')
        ) {
            throw new DomainException('Your account cannot share this repair.');
        }
        $query = $pdo->prepare("SELECT t.tracking_token_hash, t.customer_id, t.portal_code FROM repair_tickets t
            JOIN branches b ON b.branch_id = t.accountable_branch_id AND b.is_active = 1
            JOIN user_branch_assignments a ON a.branch_id = b.branch_id AND a.user_id = ?
            WHERE t.ticket_id = ? AND t.record_stage = 'ISSUED' FOR UPDATE");
        $query->execute([$userId, $ticketId]);
        $ticket = $query->fetch();
        if (!$ticket || !hash_equals((string) $ticket['tracking_token_hash'], $expectedHash)) {
            throw new DomainException(
                'This ticket or tracking access changed. Reopen the receipt.',
            );
        }
        if ($shortCode) {
            $phoneQuery = $pdo->prepare("SELECT normalized_value FROM customer_contacts
                WHERE customer_id = ? AND contact_type = 'PHONE'
                ORDER BY is_primary DESC, contact_id DESC LIMIT 1");
            $phoneQuery->execute([$ticket['customer_id']]);
            $digits = preg_replace('/[^0-9]/', '', (string) $phoneQuery->fetchColumn());
            if (strlen($digits) < 7 || strlen($digits) > 15) {
                throw new DomainException(
                    'Record a valid customer phone number before creating a portal code.',
                );
            }
            // Snapshot the suffix; later contact changes require new portal access.
            $pinHash = password_hash(substr($digits, -4), PASSWORD_BCRYPT, ['cost' => 10]);
            $saved = false;
            for ($attempt = 0; $attempt < 10; $attempt++) {
                $token = strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
                if ($token === $ticket['portal_code']) {
                    continue;
                }
                try {
                    $pdo->prepare(
                        'UPDATE repair_tickets SET portal_code = ?, portal_pin_hash = ?,
                        tracking_token_hash = ?, tracking_token_ciphertext = NULL WHERE ticket_id = ?',
                    )->execute([$token, $pinHash, hash('sha256', random_bytes(32)), $ticketId]);
                    $saved = true;
                    break;
                } catch (PDOException $error) {
                    // The unique database index handles collisions, including concurrent requests.
                    if ((int) ($error->errorInfo[1] ?? 0) !== 1062) {
                        throw $error;
                    }
                }
            }
            if (!$saved) {
                throw new DomainException('Could not allocate a tracking code. Please try again.');
            }
        } else {
            // Preserve legacy private-code integrations; a replacement revokes short access too.
            $token = bin2hex(random_bytes(32));
            $pdo->prepare(
                'UPDATE repair_tickets SET tracking_token_hash = ?, tracking_token_ciphertext = NULL,
                portal_code = NULL, portal_pin_hash = NULL WHERE ticket_id = ?',
            )->execute([hash('sha256', $token), $ticketId]);
        }
        // Record the action, never the usable code.
        $pdo->prepare(
            "INSERT INTO audit_events (actor_type, actor_user_id, entity_type, entity_id, action, created_at)
            VALUES ('USER', ?, 'repair_ticket', ?, 'TRACKING_ACCESS_REPLACED', UTC_TIMESTAMP())",
        )->execute([$userId, $ticketId]);
        $pdo->commit();
        return $token;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}
