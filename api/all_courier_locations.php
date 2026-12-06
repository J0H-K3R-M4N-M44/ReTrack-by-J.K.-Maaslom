<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/delivery/repository.php';
startAppSession();
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, private');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'GET required']);
    exit();
}

$user = currentAccount();
if (!$user || !deliveryCanManage($user)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Admin or manager access required']);
    exit();
}

try {
    $pdo = getPDO();
    $stmt = $pdo->prepare(
        "SELECT r.delivery_run_id, r.run_code, r.run_status, r.destination_address,
                t.ticket_id, t.ticket_code,
                c.full_name AS customer_name,
                u.full_name AS courier_name,
                b.branch_id, b.branch_name, b.latitude AS branch_latitude, b.longitude AS branch_longitude,
                cl.latitude, cl.longitude, cl.accuracy_meters, cl.recorded_at
         FROM delivery_runs r
         JOIN repair_tickets t ON t.ticket_id = r.ticket_id
         LEFT JOIN customers c ON c.customer_id = t.customer_id
         JOIN users u ON u.user_id = r.courier_user_id
         JOIN branches b ON b.branch_id = r.branch_id AND b.is_active = 1
         JOIN user_branch_assignments a ON a.branch_id = b.branch_id AND a.user_id = ?
         LEFT JOIN courier_locations cl ON cl.ticket_id = r.ticket_id AND cl.delivery_run_id = r.delivery_run_id
         WHERE r.run_status IN ('ASSIGNED', 'DISPATCHED', 'IN_PROGRESS')
         ORDER BY COALESCE(cl.recorded_at, r.assigned_at) DESC, r.delivery_run_id DESC",
    );
    $stmt->execute([(int) $user['user_id']]);

    $runs = [];
    foreach ($stmt->fetchAll() as $row) {
        $recordedPh = null;
        if (!empty($row['recorded_at'])) {
            $recordedPh = (new DateTimeImmutable((string) $row['recorded_at'], new DateTimeZone('UTC')))
                ->setTimezone(new DateTimeZone('Asia/Manila'))
                ->format('M j, Y · g:i:s a');
        }
        $runs[] = [
            'delivery_run_id' => (int) $row['delivery_run_id'],
            'run_code' => $row['run_code'],
            'run_status' => $row['run_status'],
            'ticket_id' => (int) $row['ticket_id'],
            'ticket_code' => $row['ticket_code'],
            'customer_name' => $row['customer_name'] ?? 'Customer',
            'courier_name' => $row['courier_name'],
            'destination_address' => $row['destination_address'],
            'branch_id' => (int) $row['branch_id'],
            'branch_name' => $row['branch_name'],
            'branch_latitude' => $row['branch_latitude'] !== null ? (float) $row['branch_latitude'] : null,
            'branch_longitude' => $row['branch_longitude'] !== null ? (float) $row['branch_longitude'] : null,
            'has_location' => $row['latitude'] !== null && $row['longitude'] !== null,
            'latitude' => $row['latitude'] !== null ? (float) $row['latitude'] : null,
            'longitude' => $row['longitude'] !== null ? (float) $row['longitude'] : null,
            'accuracy_meters' => $row['accuracy_meters'] !== null ? (float) $row['accuracy_meters'] : null,
            'recorded_at' => $row['recorded_at'],
            'recorded_at_ph' => $recordedPh,
        ];
    }

    $branchStmt = $pdo->prepare(
        "SELECT b.branch_id, b.branch_code, b.branch_name, b.address, b.latitude, b.longitude
         FROM branches b
         JOIN user_branch_assignments a ON a.branch_id = b.branch_id AND a.user_id = ?
         WHERE b.is_active = 1 AND b.latitude IS NOT NULL AND b.longitude IS NOT NULL
         ORDER BY b.branch_name",
    );
    $branchStmt->execute([(int) $user['user_id']]);

    echo json_encode([
        'ok' => true,
        'deliveries' => $runs,
        'branches' => $branchStmt->fetchAll(),
    ]);
} catch (Throwable $error) {
    error_log('RepairTrack all_courier_locations error: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Server error']);
}
