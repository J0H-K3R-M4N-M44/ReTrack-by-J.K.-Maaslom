<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

require_once __DIR__ . '/../app/db.php';
$pdo = getPDO();
$database = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
if (!str_starts_with($database, 'repairtrack_test_')) {
    throw new RuntimeException('Password-reset browser fixture requires a disposable repairtrack_test_* database.');
}
$userId = $pdo->query("SELECT user_id FROM users WHERE email='admin@example.test' AND is_active=1 LIMIT 1")
    ->fetchColumn();
if (!$userId) {
    throw new RuntimeException('Active synthetic administrator fixture is missing.');
}

$valid = bin2hex(random_bytes(32));
$expired = bin2hex(random_bytes(32));
$insert = $pdo->prepare('INSERT INTO password_reset_tokens
    (user_id, token_hash, expires_at, created_at)
    VALUES (?, ?, ?, UTC_TIMESTAMP())');
$insert->execute([(int) $userId, hash('sha256', $valid), gmdate('Y-m-d H:i:s', time() + 1800)]);
$insert->execute([(int) $userId, hash('sha256', $expired), gmdate('Y-m-d H:i:s', time() - 60)]);

echo json_encode([
    'valid_token' => $valid,
    'expired_token' => $expired,
], JSON_THROW_ON_ERROR);
