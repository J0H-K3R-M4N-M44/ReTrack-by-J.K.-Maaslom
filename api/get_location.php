<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/public/tracking.php';
require_once __DIR__ . '/../app/delivery/repository.php';
startAppSession();
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, private');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'GET required']);
    exit();
}

$ticketId = (int) ($_GET['ticket_id'] ?? 0);
if ($ticketId <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'ticket_id required']);
    exit();
}

try {
    $pdo = getPDO();
    $authorized = false;
    $staff = currentAccount();
    $locationScope = null;
    if ($staff) {
        if (!deliveryCanManage($staff) &&
            !rtRoleHasCapability((string) $staff['role'], 'delivery.assigned.view')) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Delivery location access is restricted']);
            exit();
        }
        try {
            $locationScope = deliveryLocationAccess($pdo, $staff, $ticketId);
            $authorized = true;
        } catch (DomainException) {
            $authorized = false;
        }
    } elseif (!empty($_SESSION['public_tracking']) && is_array($_SESSION['public_tracking'])) {
        $access = $_SESSION['public_tracking'];
        if ((int) ($access['expires'] ?? 0) > time()) {
            $repair = publicRepair($pdo, (string) ($access['token'] ?? ''), (string) ($access['pin'] ?? ''));
            $authorized = $repair !== null && (int) $repair['ticket_id'] === $ticketId;
        }
    }

    if (!$authorized) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Tracking session required']);
        exit();
    }

    $runFilter = $staff && !deliveryCanManage($staff) && !empty($locationScope['delivery_run_id'])
        ? ' AND latest.delivery_run_id = ?'
        : '';
    $queryParams = [];
    if ($runFilter !== '') {
        $queryParams[] = (int) $locationScope['delivery_run_id'];
    }
    $queryParams[] = $ticketId;
    $stmt = $pdo->prepare(
        "SELECT cl.latitude, cl.longitude, cl.accuracy_meters, cl.recorded_at,
                r.delivery_run_id, r.run_status, b.branch_name,
                b.latitude AS branch_latitude, b.longitude AS branch_longitude
         FROM repair_tickets t
         JOIN branches b ON b.branch_id = t.accountable_branch_id AND b.is_active = 1
         LEFT JOIN delivery_runs r ON r.delivery_run_id = (
             SELECT latest.delivery_run_id FROM delivery_runs latest
             WHERE latest.ticket_id = t.ticket_id{$runFilter}
             ORDER BY latest.delivery_run_id DESC LIMIT 1
         )
         LEFT JOIN courier_locations cl
           ON cl.ticket_id = t.ticket_id AND cl.delivery_run_id = r.delivery_run_id
         WHERE t.ticket_id = ? AND t.record_stage = 'ISSUED'
         LIMIT 1",
    );
    $stmt->execute($queryParams);
    $row = $stmt->fetch();
    if (!$row) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Ticket not found']);
        exit();
    }

    $recordedPh = null;
    if (!empty($row['recorded_at'])) {
        $recordedPh = (new DateTimeImmutable((string) $row['recorded_at'], new DateTimeZone('UTC')))
            ->setTimezone(new DateTimeZone('Asia/Manila'))
            ->format('M j, Y · g:i:s a');
    }

    echo json_encode([
        'ok' => true,
        'ticket_id' => $ticketId,
        'has_location' => $row['latitude'] !== null && $row['longitude'] !== null,
        'latitude' => $row['latitude'] !== null ? (float) $row['latitude'] : null,
        'longitude' => $row['longitude'] !== null ? (float) $row['longitude'] : null,
        'accuracy_meters' => $row['accuracy_meters'] !== null ? (float) $row['accuracy_meters'] : null,
        'recorded_at' => $row['recorded_at'],
        'recorded_at_ph' => $recordedPh,
        'run_status' => $row['run_status'],
        'branch_name' => $row['branch_name'],
        'branch_latitude' => $row['branch_latitude'] !== null ? (float) $row['branch_latitude'] : null,
        'branch_longitude' => $row['branch_longitude'] !== null ? (float) $row['branch_longitude'] : null,
    ]);
} catch (Throwable $error) {
    error_log('RepairTrack get_location error: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Server error']);
}
