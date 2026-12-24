<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/console/audit_history.php';

startAppSession();
$user = requireAccount();
header('Cache-Control: private, no-store');

if (!rtRoleHasCapability((string) $user['role'], 'platform.audit.view') &&
    !rtRoleHasCapability((string) $user['role'], 'branch.audit.view')) {
    unavailablePage('Audit history is unavailable to this account.', 403);
}
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    unavailablePage('Open Audit history from your workspace.', 405);
}

$search = mb_substr(trim(requestText($_GET, 'q')), 0, 100, 'UTF-8');
$category = requestText($_GET, 'category');
if (!in_array($category, ['', 'repairs', 'estimates', 'billing', 'requests', 'inventory', 'staff', 'branches'], true)) {
    $category = '';
}
$link = static fn(int $number): string => '?' . http_build_query([
    'category' => $category, 'q' => $search, 'page' => $number,
]);

try {
    $events = auditHistoryPage(getPDO(), $user, $_GET);
} catch (Throwable $error) {
    error_log('RepairTrack audit history: ' . $error->getMessage());
    unavailablePage('Audit history is temporarily unavailable. Ask your administrator to check the database.');
}

require __DIR__ . '/../views/console/audit-history.php';
