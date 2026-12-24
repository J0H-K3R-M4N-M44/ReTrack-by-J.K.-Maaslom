<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/authorization/policy.php';
require_once __DIR__ . '/../app/staff/repository.php';
require_once __DIR__ . '/../app/console/repository.php';
startAppSession();
$user = requireAccount();
header('Cache-Control: no-store, private');

$role = (string) $user['role'];
$canonicalRole = rtCanonicalRole($role);
if ($canonicalRole === null) {
    http_response_code(403);
    exit('This account has no approved workspace role.');
}
if ($canonicalRole === RT_ROLE_SUPER_ADMIN) {
    header('Location: dashboard.php');
    exit();
}
$roleLabels = [
    RT_ROLE_BRANCH_MANAGER => 'Branch Manager',
    RT_ROLE_FRONT_DESK => 'Front Desk',
    RT_ROLE_TECHNICIAN => 'Technician',
    RT_ROLE_COURIER => 'Courier',
    RT_ROLE_VIEWER => 'Viewer',
];
$roleLabel = $roleLabels[$canonicalRole];
$descriptions = [
    RT_ROLE_BRANCH_MANAGER => [
        'Manager console',
        'Monitor your branches, distribute repair work and prepare intake.',
    ],
    RT_ROLE_FRONT_DESK => [
        'Front desk console',
        'Register devices, reopen drafts, record counter cash and complete pickups.',
    ],
    RT_ROLE_TECHNICIAN => [
        'Technician console',
        'Work on your assigned devices and record repair progress.',
    ],
    RT_ROLE_COURIER => ['Courier console', 'Check transfer manifests for your assigned branches.'],
    RT_ROLE_VIEWER => ['Viewer console', 'Read repair status for your assigned branches.'],
];
[$title, $description] = $descriptions[$canonicalRole];

$notice = $_SESSION['intake_saved'] ?? false;
unset($_SESSION['intake_saved']);
if ($notice && !isset($_GET['view'])) {
    $_GET['view'] = 'drafts';
}

$view = consoleView($user, $_GET);
$_GET['view'] = $view;

if ($view === 'overview') {
    [$title, $description] = match ($canonicalRole) {
        RT_ROLE_BRANCH_MANAGER => ['Branch overview', 'Monitor active repairs, saved intake and branch work queues.'],
        RT_ROLE_FRONT_DESK => ['Front desk overview', 'Start new intake, continue saved drafts and handle counter cash.'],
        RT_ROLE_TECHNICIAN => ['My repair bench', 'Review the devices assigned to you and your current workload.'],
        RT_ROLE_COURIER => ['Transfer overview', 'Review handovers that are still in transit or need an exception check.'],
        RT_ROLE_VIEWER => ['Branch snapshot', 'Review repair progress in your assigned branches.'],
    };
}

$returnQuery = workspaceReturnQuery($user, http_build_query($_GET));
$isCourier = rtRoleHasCapability($role, 'delivery.assigned.view');
$canIntake = rtRoleHasCapability($role, 'intake.register');
$canCash = rtRoleHasCapability($role, 'billing.issue') ||
    rtRoleHasCapability($role, 'billing.payment.record') ||
    rtRoleHasCapability($role, 'billing.pickup.complete');

try {
    $pdo = getPDO();
    $branches = intakeBranches($pdo, (int) $user['user_id']);
    $data = null;
    $trend = [];
    $overviewDrafts = null;
    $overviewCash = null;
    $overviewTransfers = null;
    $overviewTransferHistory = null;

    if ($view === 'overview') {
        if ($isCourier) {
            $overviewTransfers = consoleTransfers($pdo, $user, ['view' => 'queue', 'page' => '1']);
            $overviewTransferHistory = consoleTransfers($pdo, $user, ['view' => 'history', 'page' => '1']);
            $page = $overviewTransfers;
        } elseif ($canonicalRole === RT_ROLE_FRONT_DESK) {
            // Front Desk receives intake/cash aggregates only, never repair queue rows or repair status details.
            $data = ['counts' => [], 'page' => ['rows' => [], 'total' => 0]];
            $page = $data['page'];
            $overviewDrafts = consoleDrafts($pdo, (int) $user['user_id'], ['page' => '1']);
            $overviewCash = consoleCashDesk($pdo, $user, ['page' => '1']);
        } else {
            $data = consoleDevices($pdo, $user, ['view' => 'queue', 'page' => '1']);
            $page = $data['page'];

            if ($canIntake) {
                $overviewDrafts = consoleDrafts($pdo, (int) $user['user_id'], ['page' => '1']);
            }
            if ($canCash) {
                $overviewCash = consoleCashDesk($pdo, $user, ['page' => '1']);
            }
        }
    } elseif ($view === 'cash') {
        $page = consoleCashDesk($pdo, $user, $_GET);
    } elseif ($view === 'evidence') {
        $page = consoleEvidenceRegistry($pdo, $user, $_GET);
    } elseif ($view === 'drafts') {
        $page = consoleDrafts($pdo, (int) $user['user_id'], $_GET);
    } elseif ($isCourier) {
        $page = consoleTransfers($pdo, $user, $_GET);
    } else {
        $data = consoleDevices($pdo, $user, $_GET);
        $page = $data['page'];
        $trend = consoleStartTrend($pdo, $user);
    }

    $activeLoad = $canonicalRole === RT_ROLE_TECHNICIAN
        ? technicianActiveCount($pdo, (int) $user['user_id'])
        : null;
} catch (Throwable $error) {
    error_log('RepairTrack console: ' . $error->getMessage());
    unavailablePage(
        'Your workspace is temporarily unavailable. Ask your administrator to check the staff workspace migration.',
    );
}

require __DIR__ . '/../views/console/home.php';
