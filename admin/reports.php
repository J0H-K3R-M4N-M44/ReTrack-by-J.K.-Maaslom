<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/console/reports.php';

startAppSession();
$user = requireAccount();
header('Cache-Control: no-store, private');
if (!consoleCanViewReports($user)) {
    unavailablePage('Your role does not have access to staff reports.', 403);
}
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    unavailablePage('Open Reports from your workspace.', 405);
}

$role = $user['role'];
$definition = staffReportDefinition($role);
$period = staffReportPeriod($_GET);
$export = trim(requestText($_GET, 'export'));
if ($export !== '' && !in_array($export, ['daily', 'inventory'], true)) {
    unavailablePage('Unsupported report export format.', 400);
}
if ($export === 'inventory' && !staffReportCanViewInventory($user)) {
    unavailablePage('Your role does not have access to inventory movement exports.', 403);
}
$branchId = null;
$branches = [];
$report = null;
$problem = null;
$shopName = 'RepairTrack';

try {
    $pdo = getPDO();
    // Read grants, daily totals and the current snapshot from the same database snapshot.
    $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $pdo->beginTransaction();
    $branches = intakeBranches($pdo, (int) $user['user_id']);
    $branchId = staffReportBranch($_GET, $branches);
    $shopName = shopSettingValue($pdo, 'shop_name', 'RepairTrack');
    if ($branches) {
        $report = loadStaffReport($pdo, $user, $period, $branchId);
    }
    $pdo->commit();
} catch (Throwable $error) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $report = null;
    if ($error instanceof DomainException) {
        http_response_code(403);
        $problem = 'branch';
    } else {
        error_log('RepairTrack staff reports: ' . $error->getMessage());
        http_response_code(503);
        $problem = 'unavailable';
    }
}

if ($report !== null && $export !== '') {
    $branchLabel = rtCanonicalRole((string) $role) === RT_ROLE_SUPER_ADMIN
        ? 'All active branches'
        : 'All assigned branches';
    if ($branchId !== null) {
        foreach ($branches as $b) {
            if ((int) $b['branch_id'] === $branchId) {
                $branchLabel = $b['branch_code'] . ' — ' . $b['branch_name'];
                break;
            }
        }
    }
    $dateStamp = $period['today']->format('Y-m-d');
    if ($export === 'daily') {
        $filename = 'repairtrack-daily-report-' . $dateStamp . '.csv';
        $csv = staffReportBuildDailyCsv($definition, $report, $period, $shopName, $branchLabel);
    } else {
        $filename = 'repairtrack-inventory-movements-' . $dateStamp . '.csv';
        $csv = staffReportBuildInventoryCsv($report['inventory'] ?? ['rows' => []], $period, $shopName, $branchLabel);
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('X-Content-Type-Options: nosniff');
    echo $csv;
    exit();
}

$inventoryPage = null;
if ($report !== null) {
    $metrics = $definition['metrics'];
    $primaryMetric = array_key_first($metrics);
    $chart = staffReportChart($report['daily'], $primaryMetric);
    $peak = max(array_column($chart, 'total'));
    $page = staffReportPage($report['daily'], $_GET);
    if (is_array($report['inventory'] ?? null)) {
        $inventoryPage = staffReportInventoryPage($report['inventory']['rows'], $_GET);
    }
}
require __DIR__ . '/../views/console/reports.php';
