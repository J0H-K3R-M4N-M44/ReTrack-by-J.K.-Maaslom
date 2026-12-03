<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

require_once __DIR__ . '/../app/db.php';

$pdo = getPDO();
$database = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
if (!str_starts_with($database, 'repairtrack_test_')) {
    throw new RuntimeException('Use a disposable repairtrack_test_ database.');
}

$fixturePath = getenv('INTAKE_PUBLIC_FIXTURE');
if (!$fixturePath || !is_file($fixturePath)) {
    throw new RuntimeException('The issued-ticket browser fixture is missing.');
}
$fixture = json_decode((string) file_get_contents($fixturePath), true, 512, JSON_THROW_ON_ERROR);
$ticketId = (int) ($fixture['id'] ?? 0);
if ($ticketId < 1) {
    throw new RuntimeException('The issued ticket ID is invalid.');
}

$ticketQuery = $pdo->prepare(
    'SELECT ticket_code, record_stage, accountable_branch_id
     FROM repair_tickets WHERE ticket_id = ?',
);
$ticketQuery->execute([$ticketId]);
$ticket = $ticketQuery->fetch();
if (!$ticket || $ticket['record_stage'] !== 'ISSUED' ||
    !preg_match('/^RT-[A-F0-9]{12}$/D', (string) $ticket['ticket_code'])) {
    throw new RuntimeException('The browser-created ticket is not issued or has an invalid code.');
}

$deviceQuery = $pdo->prepare(
    'SELECT ticket_device_id, repair_status FROM ticket_devices
     WHERE ticket_id = ? ORDER BY child_sequence',
);
$deviceQuery->execute([$ticketId]);
$devices = $deviceQuery->fetchAll();
if (count($devices) !== 1 || $devices[0]['repair_status'] !== 'RECEIVED') {
    throw new RuntimeException('The cross-role browser fixture requires one newly received device.');
}

$branchId = (int) $ticket['accountable_branch_id'];
if ($branchId < 1) {
    throw new RuntimeException('The issued ticket has no accountable branch.');
}

$password = 'CrossRoleJourney2026!';
$accounts = [
    'manager' => 'MANAGER',
    'technician' => 'TECHNICIAN',
    'cashier' => 'CASHIER',
];

foreach ($accounts as $key => $role) {
    $email = 'cross-role-' . $ticketId . '-' . $key . '@example.test';
    $insertUser = $pdo->prepare(
        'INSERT INTO users (full_name, email, password_hash, role, is_active)
         VALUES (?, ?, ?, ?, 1)',
    );
    $insertUser->execute([
        'Cross-role browser ' . ucfirst($key),
        $email,
        password_hash($password, PASSWORD_DEFAULT),
        $role,
    ]);
    $userId = (int) $pdo->lastInsertId();

    $assignment = $pdo->prepare(
        'INSERT INTO user_branch_assignments (user_id, branch_id, is_default)
         VALUES (?, ?, 1)',
    );
    $assignment->execute([$userId, $branchId]);

    $fixture[$key . 'Email'] = $email;
    $fixture[$key . 'Id'] = $userId;
}

$fixture['password'] = $password;
$fixture['ticketCode'] = (string) $ticket['ticket_code'];
$fixture['deviceId'] = (int) $devices[0]['ticket_device_id'];
$fixture['branchId'] = $branchId;

if (file_put_contents(
    $fixturePath,
    json_encode($fixture, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR),
    LOCK_EX,
) === false) {
    throw new RuntimeException('Could not update the cross-role browser fixture.');
}
chmod($fixturePath, 0600);

echo "PASS: one issued intake ticket enriched with branch-scoped manager, technician and cashier test accounts.\n";
