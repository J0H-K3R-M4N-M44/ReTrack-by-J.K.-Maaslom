<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/delivery/repository.php';
startAppSession();
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, private');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'POST required']);
    exit();
}

$user = currentAccount();
if (!$user || !rtRoleHasCapability((string) $user['role'], 'delivery.assigned.view') ||
    !rtRoleHasCapability((string) $user['role'], 'delivery.run.execute')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Staff courier or manager access required']);
    exit();
}

$payload = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($payload)) {
    $payload = $_POST;
}
if (!csrfIsValid((string) ($payload['csrf_token'] ?? ''))) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'A valid session token is required']);
    exit();
}

$ticketId = (int) ($payload['ticket_id'] ?? 0);
$runId = isset($payload['run_id']) ? (int) $payload['run_id'] : null;
$lat = isset($payload['lat']) ? (float) $payload['lat'] : null;
$lng = isset($payload['lng']) ? (float) $payload['lng'] : null;
$accuracy = isset($payload['accuracy']) && is_numeric($payload['accuracy'])
    ? max(0.0, min(99999.99, (float) $payload['accuracy']))
    : null;

if (
    $ticketId <= 0 ||
    $runId === null ||
    $runId <= 0 ||
    $lat === null ||
    $lng === null ||
    !is_finite($lat) ||
    !is_finite($lng) ||
    $lat < -90.0 ||
    $lat > 90.0 ||
    $lng < -180.0 ||
    $lng > 180.0 ||
    ($lat === 0.0 && $lng === 0.0)
) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Valid ticket_id, lat, and lng are required']);
    exit();
}

try {
    $pdo = getPDO();
    try {
        deliveryLocationAccess($pdo, $user, $ticketId, $runId, true);
    } catch (DomainException) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Assigned active delivery run not found']);
        exit();
    }

    $upsert = $pdo->prepare(
        'INSERT INTO courier_locations
            (ticket_id, delivery_run_id, user_id, latitude, longitude, accuracy_meters, recorded_at)
        VALUES (?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())
        ON DUPLICATE KEY UPDATE
            delivery_run_id = VALUES(delivery_run_id),
            user_id = VALUES(user_id),
            latitude = VALUES(latitude),
            longitude = VALUES(longitude),
            accuracy_meters = VALUES(accuracy_meters),
            recorded_at = UTC_TIMESTAMP()',
    );
    $upsert->execute([
        $ticketId,
        $runId,
        (int) $user['user_id'],
        number_format($lat, 7, '.', ''),
        number_format($lng, 7, '.', ''),
        $accuracy !== null ? number_format($accuracy, 2, '.', '') : null,
    ]);

    echo json_encode([
        'ok' => true,
        'ticket_id' => $ticketId,
        'delivery_run_id' => $runId,
        'latitude' => round($lat, 7),
        'longitude' => round($lng, 7),
        'accuracy_meters' => $accuracy !== null ? round($accuracy, 2) : null,
        'recorded_at_utc' => gmdate('Y-m-d H:i:s'),
    ]);
} catch (Throwable $error) {
    error_log('RepairTrack courier_location error: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Could not save courier coordinates']);
}
