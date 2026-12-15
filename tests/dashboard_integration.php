<?php
/**
 * Dashboard preference and branch-scope integration checks.
 * Run only on a disposable, fully migrated offline database:
 *   php tests/dashboard_integration.php --offline-copy
 *
 * Fixtures are independent of seed IDs. Only records created by this run are
 * removed in finally; existing preferences and ticket assignments are untouched.
 */
declare(strict_types=1);

use App\Controllers\AdminController;
use App\Core\Helpers;
use App\Services\DashboardLayout;

require dirname(__DIR__) . '/vendor/autoload.php';

if (PHP_SAPI !== 'cli' || ($argv[1] ?? '') !== '--offline-copy' || !Helpers::isDemoMode()) {
    fwrite(STDERR, "Use a disposable offline database: php tests/dashboard_integration.php --offline-copy\n");
    exit(1);
}
if (!in_array('mysql', PDO::getAvailableDrivers(), true)) {
    fwrite(STDERR, "Dashboard integration checks require PHP PDO MySQL and a configured disposable database.\n");
    exit(1);
}

date_default_timezone_set((string) Helpers::config('app.timezone', 'Asia/Manila'));
$dbConfig = (array) Helpers::config('db', []);
try {
    // Preflight directly: Database::getConnection() exits on connection failure.
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $dbConfig['host'] ?? '127.0.0.1', (int) ($dbConfig['port'] ?? 3306),
        $dbConfig['name'] ?? 'repairtrack', $dbConfig['charset'] ?? 'utf8mb4');
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 3,
    ];
    if (!empty($dbConfig['ssl'])) {
        $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
    }
    $db = new PDO($dsn, (string) ($dbConfig['user'] ?? 'root'), (string) ($dbConfig['pass'] ?? ''), $options);
    $db->query('SELECT preferences_json FROM users LIMIT 0');
    $db->query('SELECT id FROM audit_logs LIMIT 0');
} catch (Throwable $error) {
    fwrite(STDERR, "Could not open the configured disposable database with staff preferences and audit storage. Complete the local setup first.\n");
    exit(1);
}

$checks = 0;
function dashboardAssert(bool $condition, string $label): void
{
    global $checks;
    if (!$condition) {
        throw new RuntimeException($label);
    }
    $checks++;
    echo "PASS: {$label}\n";
}

/** Execute the real controller with its own PHP session and database connection. */
function dashboardRequest(array $staff, array $post = [], array $get = [], string $action = 'save'): array
{
    if (!function_exists('proc_open')) {
        throw new RuntimeException('These controller checks require proc_open in the local PHP CLI.');
    }
    $payload = var_export(['staff' => $staff, 'post' => $post, 'get' => $get, 'action' => $action], true);
    $root = dirname(__DIR__);
    $wrapper = <<<'PHP'
<?php
declare(strict_types=1);
require __ROOT__ . '/vendor/autoload.php';
$request = __PAYLOAD__;
date_default_timezone_set((string) \App\Core\Helpers::config('app.timezone', 'Asia/Manila'));
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['REQUEST_METHOD'] = $request['action'] === 'save' ? 'POST' : 'GET';
$_SERVER['HTTP_ACCEPT'] = 'application/json';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['REQUEST_URI'] = '/admin';
session_id('dashboard-' . bin2hex(random_bytes(12)));
session_start();
$requestSession = session_id();
$_SESSION = ['staff_user' => $request['staff'], 'csrf_token' => 'dashboard-test-csrf'];
$_POST = $request['post'] + ['_csrf' => 'dashboard-test-csrf'];
$_GET = $request['get'];
register_shutdown_function(static function () use ($requestSession): void {
    $output = ob_get_level() > 0 ? (string) ob_get_clean() : '';
    $status = http_response_code() ?: 200;
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
    echo json_encode(['status' => $status, 'output' => $output, 'session' => $requestSession], JSON_THROW_ON_ERROR);
});
ob_start();
if ($request['action'] === 'save') {
    (new \App\Controllers\SettingsController())->updatePreferences();
} else {
    (new \App\Controllers\AdminController())->dashboard();
}
PHP;
    $script = str_replace(['__ROOT__', '__PAYLOAD__'], [var_export($root, true), $payload], $wrapper);
    $temporary = tempnam(sys_get_temp_dir(), 'rt_dashboard_');
    if ($temporary === false) {
        throw new RuntimeException('Could not create a temporary controller check.');
    }
    try {
        if (file_put_contents($temporary, $script) === false) {
            throw new RuntimeException('Could not write a temporary controller check.');
        }
        $process = proc_open([PHP_BINARY, $temporary], [
            0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w'],
        ], $pipes, $root);
        if (!is_resource($process)) {
            throw new RuntimeException('Could not start the controller check subprocess.');
        }
        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]);
        $errors = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);
        $result = json_decode((string) $output, true);
        if ($exitCode !== 0 || !is_array($result) || !isset($result['status'], $result['output'], $result['session'])) {
            throw new RuntimeException('Controller subprocess failed: ' . trim(substr((string) $errors ?: (string) $output, 0, 1200)));
        }
        if (trim((string) $errors) !== '') {
            throw new RuntimeException('Controller subprocess reported an error: ' . trim(substr((string) $errors, 0, 1200)));
        }
        return $result;
    } finally {
        @unlink($temporary);
    }
}

function dashboardStoredPreferences(PDO $db, int $id): string
{
    $query = $db->prepare('SELECT preferences_json FROM users WHERE id = ?');
    $query->execute([$id]);
    return (string) $query->fetchColumn();
}

function dashboardAuditCount(PDO $db, int $id): int
{
    $query = $db->prepare("SELECT COUNT(*) FROM audit_logs WHERE user_id = ? AND action = 'STAFF_PREFERENCES_UPDATED'");
    $query->execute([$id]);
    return (int) $query->fetchColumn();
}

function dashboardRenderedConfig(array $response): array
{
    if ($response['status'] !== 200 || !preg_match(
        '~<script\b[^>]*\bid=["\']adminDashboardConfig["\'][^>]*>(.*?)</script>~s',
        $response['output'], $match
    )) {
        throw new RuntimeException('The dashboard response did not contain its widget configuration.');
    }
    $config = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($config)) {
        throw new RuntimeException('The dashboard widget configuration was invalid.');
    }
    return $config;
}

$tag = bin2hex(random_bytes(5));
$created = ['branches' => [], 'users' => [], 'customers' => [], 'tickets' => []];
$failure = null;
$cleanupFailure = null;

// The identifiers below are internal constants; values always use placeholders.
$insert = static function (string $table, array $values) use ($db, &$created): int {
    if (!array_key_exists($table, $created)) {
        throw new InvalidArgumentException('Unexpected fixture table.');
    }
    $sql = 'INSERT INTO `' . $table . '` (`' . implode('`, `', array_keys($values)) . '`) VALUES ('
        . implode(', ', array_fill(0, count($values), '?')) . ')';
    $db->prepare($sql)->execute(array_values($values));
    $id = (int) $db->lastInsertId();
    $created[$table][] = $id;
    return $id;
};

try {
    $branchIds = [];
    foreach (['local', 'other'] as $name) {
        $branchIds[$name] = $insert('branches', [
            'name' => "Dashboard {$name} {$tag}", 'code' => 'D' . $tag . substr($name, 0, 1),
            'address' => 'Disposable dashboard fixture', 'contact_number' => '0000000000',
            'email' => "{$name}-{$tag}@example.test", 'is_active' => 1,
        ]);
    }
    $initialPreferences = [
        'theme' => 'linen', 'accent' => '#556677', 'typography' => 'jakarta',
        'density' => 'compact', 'sidebar' => 'expanded', 'board_view' => 'list',
        'board_sort' => 'newest', 'page_size' => 25, 'mine_default' => true,
        'hidden_tabs' => ['/admin/audit'], 'tab_order' => ['/board', '/admin', '/supplies'],
        'extension_setting' => ['enabled' => false, 'value' => 'preserve me'],
    ];
    $passwordHash = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
    $staff = [];
    foreach ([
        'admin' => ['admin', null],
        'cashier' => ['cashier', $branchIds['local']],
        'local_tech' => ['technician', $branchIds['local']],
        'moved_tech' => ['technician', $branchIds['other']],
        'empty_tech' => ['technician', $branchIds['local']],
    ] as $name => [$role, $branchId]) {
        $fullName = "Dashboard {$name} {$tag}";
        $email = "{$name}-{$tag}@example.test";
        $id = $insert('users', [
            'branch_id' => $branchId, 'full_name' => $fullName, 'email' => $email,
            'password_hash' => $passwordHash, 'role' => $role, 'is_active' => 1,
            'preferences_json' => json_encode($initialPreferences, JSON_THROW_ON_ERROR),
        ]);
        $staff[$name] = [
            'id' => $id, 'branch_id' => $branchId, 'full_name' => $fullName,
            'email' => $email, 'role' => $role, 'branch_name' => 'Fixture branch', 'branch_code' => 'TEST',
        ];
    }
    $adminId = $staff['admin']['id'];
    $layout = array_reverse(DashboardLayout::defaults());
    foreach ($layout as &$widget) {
        if ($widget['id'] === 'revenue') {
            $widget['size'] = 'full';
        } elseif ($widget['id'] === 'open_tickets') {
            $widget['visible'] = false;
        } elseif ($widget['id'] === 'repaired_month') {
            $widget['size'] = 'wide';
        }
    }
    unset($widget);
    $layoutJson = json_encode($layout, JSON_THROW_ON_ERROR);

    $saved = dashboardRequest($staff['admin'], ['dashboard_layout' => $layoutJson]);
    $body = json_decode($saved['output'], true, 512, JSON_THROW_ON_ERROR);
    dashboardAssert($saved['status'] === 200 && ($body['ok'] ?? false) === true
        && ($body['preferences']['dashboard_layout'] ?? null) === $layout,
        'Controller acknowledges the canonical order, visibility, and widget sizes');
    $stored = json_decode(dashboardStoredPreferences($db, $adminId), true, 512, JSON_THROW_ON_ERROR);
    dashboardAssert($stored == $initialPreferences + ['dashboard_layout' => $layout],
        'Dashboard save preserves workspace, navigation, and unknown preference properties');
    dashboardAssert(dashboardAuditCount($db, $adminId) === 1,
        'A successful dashboard save records one preference audit entry');

    $partial = dashboardRequest($staff['admin'], ['theme' => 'forest']);
    $expected = $initialPreferences;
    $expected['theme'] = 'forest';
    $expected['dashboard_layout'] = $layout;
    dashboardAssert($partial['status'] === 200
        && json_decode(dashboardStoredPreferences($db, $adminId), true, 512, JSON_THROW_ON_ERROR) == $expected,
        'A later workspace-only patch preserves the dashboard and omitted preferences');

    $beforeInvalid = dashboardStoredPreferences($db, $adminId);
    $beforeAudit = dashboardAuditCount($db, $adminId);
    $unknown = DashboardLayout::defaults();
    $unknown[0]['id'] = 'unrecognized_widget';
    $duplicate = DashboardLayout::defaults();
    $duplicate[1] = $duplicate[0];
    foreach (['Unknown widget' => $unknown, 'Duplicate widget' => $duplicate] as $label => $invalid) {
        $response = dashboardRequest($staff['admin'], [
            'theme' => 'tide', 'dashboard_layout' => json_encode($invalid, JSON_THROW_ON_ERROR),
        ]);
        $error = json_decode($response['output'], true, 512, JSON_THROW_ON_ERROR);
        dashboardAssert($response['status'] === 422 && ($error['ok'] ?? true) === false
            && dashboardStoredPreferences($db, $adminId) === $beforeInvalid
            && dashboardAuditCount($db, $adminId) === $beforeAudit,
            "{$label} is rejected without saving accompanying fields or creating an audit entry");
    }

    foreach (['cashier', 'local_tech'] as $name) {
        $account = $staff[$name];
        $original = dashboardStoredPreferences($db, $account['id']);
        $response = dashboardRequest($account, ['theme' => 'forest', 'dashboard_layout' => $layoutJson]);
        dashboardAssert($response['status'] === 403
            && dashboardStoredPreferences($db, $account['id']) === $original
            && dashboardAuditCount($db, $account['id']) === 0,
            ucfirst($account['role']) . ' cannot save an admin layout or accompanying preference fields');
    }

    $csrfRejected = dashboardRequest($staff['admin'], [
        '_csrf' => 'invalid-token', 'theme' => 'tide', 'dashboard_layout' => $layoutJson,
    ]);
    dashboardAssert($csrfRejected['status'] === 419
        && dashboardStoredPreferences($db, $adminId) === $beforeInvalid
        && dashboardAuditCount($db, $adminId) === $beforeAudit,
        'Invalid CSRF rejects the request without changing preferences or audit records');

    $staleSession = $staff['admin'];
    $staleSession['preferences'] = ['theme' => 'slate', 'dashboard_layout' => DashboardLayout::defaults()];
    $rendered = dashboardRequest($staleSession, [], ['branch_id' => (string) $branchIds['local']], 'dashboard');
    $renderedConfig = dashboardRenderedConfig($rendered);
    dashboardAssert($rendered['session'] !== $saved['session'] && ($renderedConfig['layout'] ?? null) === $layout,
        'A separate session renders the database layout despite stale session preferences');

    $customerId = $insert('customers', [
        'full_name' => "Dashboard customer {$tag}", 'contact_number' => '0000000000',
        'email' => "customer-{$tag}@example.test",
    ]);
    foreach ([
        ['local', 'local_tech'], ['other', 'local_tech'], ['local', 'moved_tech'],
        ['other', 'moved_tech'], ['other', 'moved_tech'],
    ] as [$branch, $technician]) {
        $insert('tickets', [
            'ticket_code' => 'DW' . strtoupper(bin2hex(random_bytes(4))), 'portal_pin' => '0000',
            'branch_id' => $branchIds[$branch], 'customer_id' => $customerId,
            'cashier_id' => $staff['cashier']['id'], 'technician_id' => $staff[$technician]['id'],
            'device_type' => 'Test device', 'brand' => 'Test brand', 'model' => 'Test model',
            'serial_imei' => 'TEST-' . $tag, 'reported_issue' => 'Disposable dashboard fixture',
            'status' => 'Received',
        ]);
    }
    $controller = new AdminController();
    $summaryMethod = new ReflectionMethod(AdminController::class, 'dashboardSummary');
    $localSummary = $summaryMethod->invoke($controller, $db, $branchIds['local']);
    $counts = array_column($localSummary['charts']['technician'], 'cnt', 'label');
    dashboardAssert((int) ($counts[$staff['local_tech']['full_name']] ?? -1) === 1,
        'Selected branch excludes foreign tickets assigned to its current technician');
    dashboardAssert((int) ($counts[$staff['moved_tech']['full_name']] ?? -1) === 1,
        'Selected branch retains its historical tickets assigned to a moved-away technician');
    dashboardAssert((int) ($counts[$staff['empty_tech']['full_name']] ?? -1) === 0,
        'A local technician with no tickets remains visible with a zero count');
    dashboardAssert($localSummary['kpi']['open_tickets'] === 2
        && array_sum(array_column($localSummary['charts']['status'], 'cnt')) === 2
        && array_sum(array_column($localSummary['charts']['technician'], 'cnt')) === 2,
        'Selected branch KPI, pipeline, and assigned-technician totals agree');
    $otherSummary = $summaryMethod->invoke($controller, $db, $branchIds['other']);
    $otherCounts = array_column($otherSummary['charts']['technician'], 'cnt', 'label');
    dashboardAssert($otherSummary['kpi']['open_tickets'] === 3
        && (int) ($otherCounts[$staff['local_tech']['full_name']] ?? -1) === 1
        && (int) ($otherCounts[$staff['moved_tech']['full_name']] ?? -1) === 2
        && !array_key_exists($staff['empty_tech']['full_name'], $otherCounts),
        'Switching branch selects that branch tickets without unrelated zero-count staff');
} catch (Throwable $error) {
    $failure = $error;
} finally {
    try {
        $db->beginTransaction();
        if ($created['users']) {
            $placeholders = implode(', ', array_fill(0, count($created['users']), '?'));
            $db->prepare('DELETE FROM audit_logs WHERE user_id IN (' . $placeholders . ')')->execute($created['users']);
        }
        foreach (['tickets', 'users', 'customers', 'branches'] as $table) {
            if (!$created[$table]) {
                continue;
            }
            $placeholders = implode(', ', array_fill(0, count($created[$table]), '?'));
            $db->prepare('DELETE FROM `' . $table . '` WHERE id IN (' . $placeholders . ')')->execute($created[$table]);
        }
        $db->commit();
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        $cleanupFailure = $error;
    }
}

if ($failure !== null) {
    fwrite(STDERR, 'FAIL: ' . $failure->getMessage() . "\n");
}
if ($cleanupFailure !== null) {
    fwrite(STDERR, "Fixture cleanup failed for {$tag}: " . $cleanupFailure->getMessage() . "\n");
}
if ($failure !== null || $cleanupFailure !== null) {
    exit(1);
}
echo "Dashboard integration: {$checks} checks passed; temporary fixtures removed.\n";
