<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/intake/repository.php';

startAppSession();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');

$respond = static function (array $payload, int $status = 200): never {
    http_response_code($status);
    echo json_encode($payload, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    exit();
};

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    $respond(['suggestions' => [], 'error' => 'Method not allowed.'], 405);
}
try {
    $account = currentAccount();
} catch (Throwable $error) {
    error_log('RepairTrack intake suggestion authentication: ' . $error->getMessage());
    $respond(['suggestions' => [], 'error' => 'Authentication is temporarily unavailable.'], 503);
}
if (!$account) {
    $respond(['suggestions' => [], 'error' => 'Authentication required.'], 401);
}
if (!rtRoleHasCapability((string) $account['role'], 'intake.register')) {
    $respond(['suggestions' => [], 'error' => 'Not authorized.'], 403);
}

// A rolling per-session ceiling bounds repeated autocomplete requests. The
// endpoint is read-only and each query returns at most ten values.
$now = time();
$requests = array_values(array_filter(
    $_SESSION['intake_suggestion_requests'] ?? [],
    static fn($timestamp): bool => is_int($timestamp) && $timestamp > $now - 60,
));
if (count($requests) >= 30) {
    header('Retry-After: 60');
    $respond(['suggestions' => [], 'error' => 'Please pause before requesting more suggestions.'], 429);
}
$requests[] = $now;
$_SESSION['intake_suggestion_requests'] = $requests;

$kind = requestText($_GET, 'kind');
$term = trim(requestText($_GET, 'q'));
$make = trim(requestText($_GET, 'make'));
if (!in_array($kind, ['make', 'model'], true) || mb_strlen($term) < 2 ||
    mb_strlen($term) > 80 || mb_strlen($make) > 100 || ($kind === 'model' && $make === '')) {
    $respond(['suggestions' => []]);
}

try {
    $pdo = getPDO();
    $branches = intakeBranches($pdo, (int) $account['user_id']);
    $branchIds = array_map(static fn(array $branch): int => (int) $branch['branch_id'], $branches);
    $suggestions = intakeDeviceSuggestions($pdo, $branchIds, $kind, $term, $make);
    $respond(['suggestions' => $suggestions]);
} catch (Throwable $error) {
    error_log('RepairTrack intake suggestions: ' . $error->getMessage());
    $respond(['suggestions' => [], 'error' => 'Suggestions are temporarily unavailable.'], 503);
}
