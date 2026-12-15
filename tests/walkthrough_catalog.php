<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Services\WalkthroughCatalog;

function checkWalkthrough(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
    echo "PASS {$message}\n";
}

function captureWalkthrough(string $template, ?array $staff, bool $customerAuthenticated, array $query = []): string
{
    $originalSession = $_SESSION ?? [];
    $originalGet = $_GET;
    $_SESSION = [];
    $_GET = $query;
    if ($staff !== null) {
        $_SESSION['staff_user'] = $staff;
    }
    if ($customerAuthenticated) {
        $_SESSION['customer_ticket'] = ['id' => 99, 'ticket_code' => 'TEST0'];
    }
    ob_start();
    try {
        require dirname(__DIR__) . '/app/views/components/Walkthrough.php';
        return (string) ob_get_clean();
    } finally {
        $_SESSION = $originalSession;
        $_GET = $originalGet;
    }
}

$staffRoles = ['admin', 'cashier', 'technician'];
$roleMatrix = [
    'admin/dashboard' => ['admin'],
    'cashier/dashboard' => ['cashier', 'admin'],
    'cashier/intake' => ['cashier'],
    'cashier/ticket' => ['cashier', 'admin'],
    'technician/dashboard' => ['technician'],
    'technician/ticket' => ['technician', 'admin'],
    'shared/board' => $staffRoles,
    'shared/supplies' => $staffRoles,
    'shared/settings' => $staffRoles,
];
$toursById = [];
foreach ($roleMatrix as $template => $permittedRoles) {
    foreach ([...$staffRoles, 'customer', 'manager', null] as $role) {
        $tours = WalkthroughCatalog::forTemplate($template, $role, true);
        $allowed = in_array($role, $permittedRoles, true);
        checkWalkthrough(($tours !== []) === $allowed,
            $template . ' honors access for ' . ($role ?? 'anonymous') . '.');
        foreach ($tours as $tour) {
            $toursById[$tour['id']] = $tour;
        }
    }
}
checkWalkthrough(WalkthroughCatalog::forTemplate('shared/guide', 'admin') === []
    && WalkthroughCatalog::forTemplate('admin/invoices', 'admin') === []
    && WalkthroughCatalog::forTemplate('/admin', 'admin') === []
    && WalkthroughCatalog::forTemplate('../admin/dashboard', 'admin') === [],
    'Unsupported templates and route-looking strings cannot select a tour.');

foreach (['admin', 'cashier', 'technician', 'customer', null] as $role) {
    $tracker = WalkthroughCatalog::forTemplate('customer/home', $role);
    $portal = WalkthroughCatalog::forTemplate('customer/ticket', $role, true);
    checkWalkthrough(count($tracker) === 1 && $tracker[0]['id'] === 'customer-tracker'
        && WalkthroughCatalog::forTemplate('customer/ticket', $role, false) === []
        && count($portal) === 1 && $portal[0]['id'] === 'customer-portal',
        'Customer pages use public tracker access and authenticated ticket access for ' . ($role ?? 'anonymous') . '.');
    $toursById[$tracker[0]['id']] = $tracker[0];
    $toursById[$portal[0]['id']] = $portal[0];
}
checkWalkthrough(count($toursById) === 11, 'The supported page set exposes eleven distinct walkthroughs.');

$allStepIds = [];
foreach ($toursById as $id => $tour) {
    $schemaValid = array_keys($tour) === ['id', 'title', 'description', 'steps']
        && preg_match('/^[a-z][a-z0-9._-]*$/D', $id) === 1
        && is_string($tour['title']) && $tour['title'] !== ''
        && is_string($tour['description']) && $tour['description'] !== ''
        && count($tour['steps']) >= 4 && count($tour['steps']) <= 7;
    foreach ($tour['steps'] as $step) {
        $schemaValid = $schemaValid
            && array_diff(array_keys($step), ['id', 'title', 'body', 'target', 'optional', 'fallback']) === []
            && isset($step['id'], $step['title'], $step['body'], $step['target'])
            && is_string($step['id']) && preg_match('/^[a-z][a-z0-9._-]*$/D', $step['id']) === 1
            && is_string($step['title']) && $step['title'] !== ''
            && is_string($step['body']) && $step['body'] !== ''
            && is_string($step['target']) && $step['target'] !== ''
            && (!isset($step['optional']) || is_bool($step['optional']))
            && (!isset($step['fallback']) || (is_string($step['fallback']) && strlen($step['fallback']) > 20));
        $allStepIds[] = $step['id'];
    }
    checkWalkthrough($schemaValid, $id . ' has four to seven explanatory steps and no executable action metadata.');
}
checkWalkthrough(count($allStepIds) === count(array_unique($allStepIds)),
    'Step IDs are unique across tours, so saved progress has a stable identity.');

$intakeSteps = array_column($toursById['cashier-intake']['steps'], null, 'id');
$adminSteps = array_column($toursById['admin-overview']['steps'], null, 'id');
$portalSteps = array_column($toursById['customer-portal']['steps'], null, 'id');
checkWalkthrough(isset($intakeSteps['cashier-intake.device']['fallback'],
        $intakeSteps['cashier-intake.arrival']['fallback'],
        $intakeSteps['cashier-intake.review']['fallback'],
        $adminSteps['admin-overview.attention']['fallback'],
        $adminSteps['admin-overview.payments']['fallback'],
        $portalSteps['customer-portal.collection']['fallback']),
    'Hidden intake steps, customized dashboard widgets and conditional release controls have explanatory fallbacks.');

$cashierTours = WalkthroughCatalog::forTemplate('cashier/dashboard', 'cashier');
checkWalkthrough(WalkthroughCatalog::autoStart($cashierTours, 'cashier-queue') === 'cashier-queue',
    'An exact allowed tour ID can start on its rendered page.');
foreach ([null, [], ['cashier-queue'], 1, true, 'admin-overview', 'cashier-ticket', '../cashier-queue',
    'cashier-queue#x', 'cashier-queue&role=admin', '<script>alert(1)</script>', str_repeat('a', 81)] as $badRequest) {
    checkWalkthrough(WalkthroughCatalog::autoStart($cashierTours, $badRequest) === null,
        'Malformed or unrelated autostart input is ignored: ' . get_debug_type($badRequest) . '.');
}
checkWalkthrough(WalkthroughCatalog::guideRole(['admin'], 'cashier') === 'cashier'
    && WalkthroughCatalog::guideRole('owner', 'technician') === 'technician'
    && WalkthroughCatalog::guideRole(null, ['admin']) === 'customer'
    && WalkthroughCatalog::guideRole('admin', 'cashier') === 'admin',
    'Role-query normalization supports educational selection and defaults safely for arrays or unknown values.');

$admin = ['id' => 7, 'role' => 'admin', 'full_name' => '</script><script>alert(1)</script>'];
$cashier = ['id' => 21, 'role' => 'cashier'];
$payload = WalkthroughCatalog::payload('cashier/dashboard', $cashier, false, 'cashier-queue');
checkWalkthrough($payload !== null && $payload['version'] === 1
    && $payload['audience'] === 'staff:21:cashier'
    && $payload['autoStart'] === 'cashier-queue'
    && str_ends_with($payload['guideUrl'], '/guide?role=cashier')
    && json_decode(json_encode($payload, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR) === $payload,
    'The client payload has the versioned contract, account audience and local guide URL.');
checkWalkthrough(WalkthroughCatalog::payload('customer/home', $admin, false)['audience'] === 'customer'
    && WalkthroughCatalog::payload('customer/ticket', $admin, true)['audience'] === 'customer'
    && WalkthroughCatalog::payload('customer/ticket', $admin, false) === null,
    'A simultaneous staff session neither changes the customer audience nor authenticates a ticket.');
checkWalkthrough(WalkthroughCatalog::payload('admin/dashboard', null, true) === null
    && WalkthroughCatalog::payload('admin/dashboard', $cashier, true) === null
    && WalkthroughCatalog::payload('admin/dashboard', ['id' => 0, 'role' => 'admin'], false) === null
    && WalkthroughCatalog::payload('admin/dashboard', ['id' => [], 'role' => ['admin']], false) === null,
    'Public, unrelated-role and malformed sessions cannot emit a staff payload.');
checkWalkthrough(!str_contains(json_encode(WalkthroughCatalog::payload('admin/dashboard', $admin, false)), 'alert(1)'),
    'Catalog data includes no user name or other unnecessary staff profile values.');

foreach (['customer', ...$staffRoles] as $guideRole) {
    foreach ([null, ...$staffRoles] as $sessionRole) {
        foreach (WalkthroughCatalog::guideTours($guideRole, $sessionRole, false) as $card) {
            if ($card['path'] === null) {
                continue;
            }
            $path = $card['path'];
            checkWalkthrough(str_starts_with($path, '/') && !str_starts_with($path, '//')
                && parse_url($path, PHP_URL_HOST) === null && parse_url($path, PHP_URL_SCHEME) === null
                && !str_contains($path, '..'),
                $guideRole . ' guide uses a local allowlisted path for ' . $card['id'] . ' as ' . ($sessionRole ?? 'public') . '.');
        }
    }
}
foreach ($staffRoles as $guideRole) {
    $publicCards = WalkthroughCatalog::guideTours($guideRole, null);
    checkWalkthrough(count(array_filter($publicCards, static fn(array $card): bool => $card['path'] !== null)) === 0,
        'Public readers can study the ' . $guideRole . ' guide without staff launch links.');
}
$adminGuideForCashier = array_column(WalkthroughCatalog::guideTours('admin', 'cashier'), null, 'id');
$cashierGuideForAdmin = array_column(WalkthroughCatalog::guideTours('cashier', 'admin'), null, 'id');
$techGuideForAdmin = array_column(WalkthroughCatalog::guideTours('technician', 'admin'), null, 'id');
checkWalkthrough($adminGuideForCashier['admin-overview']['path'] === null
    && $adminGuideForCashier['status-board']['kind'] === 'tour'
    && $cashierGuideForAdmin['cashier-intake']['path'] === null
    && $cashierGuideForAdmin['cashier-ticket']['path'] === '/cashier'
    && $techGuideForAdmin['technician-queue']['path'] === null
    && $techGuideForAdmin['technician-ticket']['path'] === '/admin/quotes',
    'Reading another role retains actual route permissions and safe ticket-entry paths.');
checkWalkthrough(WalkthroughCatalog::launchPath('cashier-ticket', 'cashier') === null
    && WalkthroughCatalog::launchPath('technician-ticket', 'technician') === null
    && WalkthroughCatalog::launchPath('customer-portal', null, false) === null
    && WalkthroughCatalog::launchPath('customer-portal', null, true) === '/portal/ticket?tour=customer-portal'
    && WalkthroughCatalog::launchPath('supplies', 'cashier') === '/supplies?tab=catalog&tour=supplies'
    && WalkthroughCatalog::launchPath('https://example.com', 'admin', true) === null,
    'Launch paths never invent ticket IDs, bypass customer authentication, or accept arbitrary destinations.');

$component = captureWalkthrough('cashier/dashboard', $cashier, false, ['role' => 'admin', 'tour' => 'cashier-queue']);
checkWalkthrough(str_contains($component, 'id="rtTourLauncher"')
    && preg_match('/<button[^>]*id="rtTourLauncher"[^>]*\bhidden>/', $component) === 1
    && str_contains($component, 'Read guide')
    && str_contains($component, '<noscript>')
    && preg_match('/<script type="application\/json" id="rtWalkthroughData">(.*?)<\/script>/s', $component, $match) === 1,
    'The component keeps its launcher hidden until JavaScript is ready and offers a written guide without JavaScript.');
$componentPayload = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
checkWalkthrough($componentPayload['audience'] === 'staff:21:cashier'
    && $componentPayload['tours'][0]['id'] === 'cashier-queue',
    'A forged educational role query cannot alter the component audience or page tour.');
checkWalkthrough(!str_contains(captureWalkthrough('admin/dashboard', $cashier, false, ['tour' => 'admin-overview']), 'rtTourLauncher')
    && !str_contains(captureWalkthrough('shared/board', null, true), 'rtWalkthroughData')
    && !str_contains(captureWalkthrough('customer/ticket', $admin, false), 'rtTourLauncher'),
    'Unauthorized templates emit neither launch buttons nor tour payloads.');

echo "Walkthrough catalog checks completed.\n";
