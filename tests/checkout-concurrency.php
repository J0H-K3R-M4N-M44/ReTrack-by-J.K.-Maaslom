<?php
declare(strict_types=1);

// Run with: php tests/payment-pickup.php --concurrency
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

require_once __DIR__ . '/../app/console/repository.php';
require_once __DIR__ . '/../app/web.php';

function runCheckoutWorker(): void
{
    require_once __DIR__ . '/../app/db.php';
    require_once __DIR__ . '/../app/payments/repository.php';
    $pdo = getPDO();
    if (!str_starts_with((string) $pdo->query('SELECT DATABASE()')->fetchColumn(), 'repairtrack_test_')) {
        throw new RuntimeException('Select a disposable test database.');
    }
    // The parent releases both connections only after each is ready.
    echo "ready\n";
    fflush(STDOUT);
    [$action, $actor, $id, $version, $technicianId] = array_pad(
        json_decode((string) fgets(STDIN), true, flags: JSON_THROW_ON_ERROR),
        5,
        null,
    );
    try {
        switch ($action) {
            case 'assign':
                if (!is_int($technicianId) && !ctype_digit((string) $technicianId)) {
                    throw new RuntimeException('Assignment worker needs a technician ID.');
                }
                consoleSave($pdo, (int) $actor, (int) $id, (string) $version, [
                    'action' => 'assign',
                    'technician' => (string) $technicianId,
                ]);
                break;
            case 'reserve':
                stockChange($pdo, $actor, $id, (int) $version, 0, 'reserve');
                break;
            case 'progress':
                consoleSave($pdo, $actor, $id, $version, [
                    'action' => 'progress', 'status' => 'READY_FOR_PICKUP', 'note' => 'Counter check complete.',
                ]);
                break;
            case 'issue':
                cashIssueFinalBill($pdo, $actor, $id, $version);
                break;
            case 'payment':
                cashRecordPayment($pdo, $actor, $id, $version, '100.00', bin2hex(random_bytes(32)));
                break;
            case 'handover':
                cashCompleteHandover($pdo, $actor, $id, $version, 'Test recipient', 'CUSTOMER', 'yes');
                break;
            case 'exception-request':
                $payload = json_decode((string) $technicianId, true, flags: JSON_THROW_ON_ERROR);
                if (!is_array($payload)) {
                    throw new RuntimeException('Exception request worker needs a JSON payload.');
                }
                $requestId = cashRequestBillException(
                    $pdo, $actor, $id, (string) $version, (string) $payload['action'],
                    $payload['amount'] ?? null, (string) $payload['reason'],
                    (string) $payload['nonce'], true,
                );
                echo 'ok:' . $requestId;
                return;
            case 'exception-approve':
                echo cashDecideBillException(
                    $pdo, $actor, $id, (string) $version === 'approve', (string) $technicianId,
                );
                return;
            default:
                throw new RuntimeException('Unexpected worker action.');
        }
        echo 'ok';
    } catch (DomainException $error) {
        echo $error->getMessage();
    }
}

function raceCheckout(string $action, array $staff, int $id, string $version): array
{
    $workers = [];
    try {
        foreach ($staff as $actor) {
            $process = proc_open([getenv('REPAIRTRACK_TEST_PHP') ?: PHP_BINARY, __FILE__, '--worker'],
                [['pipe', 'r'], ['pipe', 'w'], STDERR], $pipes);
            if (!is_resource($process)) {
                throw new RuntimeException('Could not start a PHP test worker.');
            }
            $workers[] = [$process, $pipes, $actor];
        }
        foreach ($workers as [, $pipes]) {
            if (fgets($pipes[1]) !== "ready\n") {
                throw new RuntimeException('Worker did not connect to the test database.');
            }
        }
        foreach ($workers as [, $pipes, $actor]) {
            $args = [
                $action,
                $actor['user_id'],
                $actor['target_id'] ?? $id,
                $actor['item_id'] ?? $version,
                $actor['technician_id'] ?? null,
            ];
            fwrite($pipes[0], json_encode($args, JSON_THROW_ON_ERROR) . "\n");
            fclose($pipes[0]);
        }
        $results = [];
        foreach ($workers as [, $pipes]) {
            $results[] = stream_get_contents($pipes[1]);
        }
        return $results;
    } finally {
        foreach ($workers as [$process, $pipes]) {
            foreach ($pipes as $pipe) {
                if (is_resource($pipe)) {
                    fclose($pipe);
                }
            }
            proc_close($process);
        }
    }
}

function testTechnicianAssignmentRace(PDO $pdo, int $ticket, array $staff): void
{
    [$manager, , , $otherManager, $technician] = $staff;
    $limit = technicianActiveLimit();

    $locationQuery = $pdo->prepare(
        'SELECT physical_location_id FROM ticket_devices WHERE ticket_id = ? ORDER BY ticket_device_id LIMIT 1',
    );
    $locationQuery->execute([$ticket]);
    $locationId = $locationQuery->fetchColumn();

    $sequenceQuery = $pdo->prepare(
        'SELECT COALESCE(MAX(child_sequence), 0) FROM ticket_devices WHERE ticket_id = ?',
    );
    $sequenceQuery->execute([$ticket]);
    $sequence = (int) $sequenceQuery->fetchColumn();

    $createdDevices = [];
    $insert = $pdo->prepare(
        "INSERT INTO ticket_devices (
            ticket_id, child_sequence, item_code, device_type_snapshot,
            reported_symptoms, condition_notes, alternative_identifiers,
            accessory_checklist_completed, repair_status, custody_state,
            assigned_technician_id, physical_location_id
        ) VALUES (?, ?, ?, 'Laptop', 'Technician capacity race',
            'Synthetic concurrency fixture', ?, 1, 'DIAGNOSING', 'AT_LOCATION', ?, ?)",
    );

    // Fill the technician to one slot below the configured limit.
    for ($index = 0; $index < $limit - 1; $index++) {
        $sequence++;
        $suffix = bin2hex(random_bytes(6));
        $insert->execute([
            $ticket,
            $sequence,
            'CAP-' . $suffix,
            'CAPACITY-' . $suffix,
            $technician['user_id'],
            $locationId,
        ]);
        $createdDevices[] = (int) $pdo->lastInsertId();
    }

    // Two independent managers now compete for the technician's final slot.
    $targets = [];
    for ($index = 0; $index < 2; $index++) {
        $sequence++;
        $suffix = bin2hex(random_bytes(6));
        $insert->execute([
            $ticket,
            $sequence,
            'RACE-' . $suffix,
            'RACE-DEVICE-' . $suffix,
            null,
            $locationId,
        ]);
        $targets[] = (int) $pdo->lastInsertId();
        $createdDevices[] = (int) $pdo->lastInsertId();
    }

    $firstVersion = consoleVersion(consoleDevice($pdo, $manager, $targets[0]));
    $secondVersion = consoleVersion(consoleDevice($pdo, $manager, $targets[1]));
    $results = raceCheckout('assign', [
        [
            'user_id' => $manager['user_id'],
            'target_id' => $targets[0],
            'item_id' => $firstVersion,
            'technician_id' => $technician['user_id'],
        ],
        [
            'user_id' => $otherManager['user_id'],
            'target_id' => $targets[1],
            'item_id' => $secondVersion,
            'technician_id' => $technician['user_id'],
        ],
    ], 0, '');

    $accepted = array_keys($results, 'ok', true);
    expectResult(
        count($accepted) === 1,
        'Technician capacity race must allow exactly one assignment: ' . implode(' / ', $results),
    );
    $refusal = $results[1 - $accepted[0]];
    expectResult(
        str_contains($refusal, 'active-device limit'),
        'Losing assignment returned an unexpected refusal: ' . $refusal,
    );

    $count = $pdo->prepare(
        "SELECT COUNT(*) FROM ticket_devices d
         JOIN repair_tickets t ON t.ticket_id = d.ticket_id
         WHERE d.assigned_technician_id = ? AND t.record_stage = 'ISSUED'
           AND t.case_state = 'OPEN'
           AND d.repair_status NOT IN ('COMPLETED', 'CANCELLED')",
    );
    $count->execute([$technician['user_id']]);
    expectResult(
        (int) $count->fetchColumn() === $limit,
        'Concurrent assignment exceeded or failed to fill the configured technician capacity.',
    );

    $targetCount = $pdo->prepare(
        'SELECT COUNT(*) FROM ticket_devices
         WHERE ticket_device_id IN (?, ?) AND assigned_technician_id = ?',
    );
    $targetCount->execute([$targets[0], $targets[1], $technician['user_id']]);
    expectResult((int) $targetCount->fetchColumn() === 1,
        'Both or neither competing devices were assigned to the technician.');

    // Keep the shared billing fixture unchanged for the later checkout race.
    $delete = $pdo->prepare('DELETE FROM ticket_devices WHERE ticket_device_id = ?');
    foreach ($createdDevices as $createdDeviceId) {
        $delete->execute([$createdDeviceId]);
    }

    echo "PASS: concurrent manager assignments respect the configured technician capacity.\n";
}

function testCheckoutRaces(PDO $pdo, int $ticket, int $device, array $staff): void
{
    testTechnicianAssignmentRace($pdo, $ticket, $staff);
    [$manager, $firstCashier, $secondCashier, $otherManager, $technician] = $staff;
    $pdo->prepare('UPDATE ticket_devices SET assigned_technician_id = ? WHERE ticket_device_id = ?')
        ->execute([$technician['user_id'], $device]);
    $version = consoleVersion(consoleDevice($pdo, $technician, $device));
    $results = raceCheckout('progress', [$technician, $technician], $device, $version);
    sort($results);
    expectResult($results === ['This device changed. Reload before saving.', 'ok'],
        'Both technician sessions saved the same review: ' . implode(' / ', $results));
    $events = $pdo->prepare('SELECT COUNT(*) FROM ticket_status_events WHERE ticket_device_id = ?');
    $events->execute([$device]);
    expectResult((int) $events->fetchColumn() === 1, 'Duplicate technician progress event.');
    $version = cashTicketVersion(cashPageTicket($pdo, $manager, $ticket));
    $results = raceCheckout('issue', [$manager, $otherManager], $ticket, $version);
    expectResult($results === ['ok', 'ok'], 'Both issuance requests must resolve to the existing bill.');
    $query = $pdo->prepare('SELECT bill_id FROM repair_bills WHERE ticket_id = ?');
    $query->execute([$ticket]);
    $bills = $query->fetchAll(PDO::FETCH_COLUMN);
    expectResult(count($bills) === 1, 'Managers created duplicate bills.');
    $bill = (int) $bills[0];
    foreach (['payment', 'handover'] as $action) {
        $record = cashBillDetails($pdo, $firstCashier, $bill);
        $results = raceCheckout($action, [$firstCashier, $secondCashier], $bill, $record['version']);
        $accepted = array_keys($results, 'ok', true);
        expectResult(count($accepted) === 1, "$action race: " . implode(' / ', $results));
        $refusal = $results[1 - $accepted[0]];
        $normalizedRefusal = strtolower($refusal);
        expectResult(
            str_contains($normalizedRefusal, 'bill changed') ||
            str_contains($normalizedRefusal, 'open ticket') ||
            str_contains($normalizedRefusal, 'ticket unavailable or already closed'),
            "$action returned an unexpected refusal: $refusal",
        );
    }
    $record = cashBillDetails($pdo, $firstCashier, $bill);
    expectResult(count($record['payments']) === 1 && $record['amount_paid'] === '100.00'
        && $record['case_state'] === 'CLOSED', 'Unexpected final receipts or ticket state.');
    $query = $pdo->prepare("SELECT COUNT(*) FROM device_custody_events
        WHERE ticket_device_id = ? AND event_type = 'RETURNED_TO_CUSTOMER'");
    $query->execute([$device]);
    expectResult((int) $query->fetchColumn() === 1, 'Duplicate or missing custody event.');
    echo "PASS: one technician update, one bill, one payment and one handover under concurrent submissions.\n";
}

if (($argv[1] ?? '') === '--worker') {
    runCheckoutWorker();
}