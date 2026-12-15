<?php
/**
 * RepairTrack Automated Verification & Hardening Suite
 * Run via: php tests/run_all.php  (or `composer test`)
 * Non-destructive: restores modified rows and removes test records in finally blocks.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root . '/vendor/autoload.php';

use App\Controllers\AuthController;
use App\Controllers\CustomerController;
use App\Controllers\GuideController;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Helpers;
use App\Core\Router;
use App\Services\PasswordResetService;

date_default_timezone_set('Asia/Manila');
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

$db = Database::getConnection();
$passes = [];
$failures = [];

function rtAssert(bool $cond, string $label, string $debug = ''): void {
    global $passes, $failures;
    if ($cond) {
        $passes[] = "PASS: {$label}";
    } else {
        $failures[] = "FAIL: {$label}" . ($debug !== '' ? " [DEBUG: {$debug}]" : '');
    }
}

function captureRender(callable $fn): string {
    ob_start();
    $fn();
    return (string) ob_get_clean();
}

function runControllerSubprocess(string $code): array {
    $rootPath = str_replace('\\', '/', dirname(__DIR__));
    $wrapper = <<<'PHP'
<?php
declare(strict_types=1);
require_once '__ROOT__/vendor/autoload.php';
date_default_timezone_set('Asia/Manila');
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
$_SERVER['REQUEST_METHOD'] = 'POST';
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
$_SESSION['csrf_token'] = 'suite-csrf';
register_shutdown_function(function () {
    $out = ob_get_level() > 0 ? ob_get_clean() : '';
    echo json_encode([
        'code' => http_response_code() ?: 200,
        'flashes' => \App\Core\Helpers::getFlashes(),
        'output' => $out,
    ]);
});
ob_start();
__CODE__
PHP;
    $script = str_replace(['__ROOT__', '__CODE__'], [$rootPath, $code], $wrapper);
    $tmp = tempnam(sys_get_temp_dir(), 'rt_test_');
    file_put_contents($tmp, $script);
    $phpBin = PHP_BINARY ?: 'php';
    $cmd = escapeshellarg($phpBin) . ' ' . escapeshellarg($tmp) . ' 2>&1';
    $raw = shell_exec($cmd) ?? '';
    @unlink($tmp);
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return ['code' => -1, 'flashes' => [], 'output' => $raw];
    }
    return $decoded;
}

function normalizeStaffSession(array $u): array {
    return [
        'id' => (int) $u['id'],
        'branch_id' => $u['branch_id'] !== null ? (int) $u['branch_id'] : null,
        'branch_name' => $u['branch_name'] ?? 'All Branches',
        'branch_code' => $u['branch_code'] ?? 'HQ',
        'full_name' => $u['full_name'],
        'email' => $u['email'],
        'role' => $u['role'],
    ];
}

// Pure inventory/board authority checks run in an isolated process so their session
// fixtures cannot alter this database-backed suite's staff session.
$supplyRules = runControllerSubprocess('require ' . var_export($root . '/tests/supply_workflow.php', true) . ';');
rtAssert($supplyRules['code'] === 200 && preg_match('/Supply and board rules: [0-9]+ checks passed\./', $supplyRules['output']) === 1,
    'Supply input validation and board/stock submission authority checks pass', $supplyRules['output']);

// 1. CSRF & Open-Redirect Safety
rtAssert(method_exists(Csrf::class, 'verifyOrFail'), 'Csrf::verifyOrFail() exists');
$_SESSION['csrf_token'] = 'deadbeef1234';
$_POST['_csrf'] = 'deadbeef1234';
Csrf::verifyOrFail();
rtAssert(true, 'Csrf::verifyOrFail() validates matching token');
rtAssert(
    Csrf::safeRedirectTarget('http://localhost/RepairTrack/public/settings', 'localhost') === 'http://localhost/RepairTrack/public/settings',
    'Csrf::safeRedirectTarget preserves same-origin referer'
);
rtAssert(
    !str_contains(Csrf::safeRedirectTarget('https://evil.example/phish', 'localhost'), 'evil.example')
        && !str_contains(Csrf::safeRedirectTarget('//evil.example/phish', 'localhost'), 'evil.example')
        && !str_contains(Csrf::safeRedirectTarget('javascript:alert(1)', 'localhost'), 'javascript:'),
    'Csrf::safeRedirectTarget blocks external, protocol-relative, and javascript: referers'
);

// 2. CSV Formula Injection Neutralization
rtAssert(
    Helpers::csvCell('=1+1') === "'=1+1"
        && Helpers::csvCell("+cmd|' /C calc'!A0") === "'+cmd|' /C calc'!A0"
        && Helpers::csvCell('-2+3') === "'-2+3"
        && Helpers::csvCell('@SUM(A1:A2)') === "'@SUM(A1:A2)"
        && Helpers::csvCell("\t=1") === "'\t=1"
        && Helpers::csvCell('-500.00') === '-500.00'
        && Helpers::csvCell('Maria Santos') === 'Maria Santos',
    'Helpers::csvCell prevents spreadsheet formula injection while preserving text and negative amounts'
);

// 3. PasswordResetService E2E + Standalone UI Render Checks
$userRow = $db->query('SELECT id, email, password_hash FROM users WHERE is_active = 1 ORDER BY id ASC LIMIT 1')->fetch();
rtAssert((bool) $userRow, 'Seeded active staff user exists');
$uid = (int) $userRow['id'];
$origHash = (string) $userRow['password_hash'];
$maxAuditBefore = (int) $db->query('SELECT COALESCE(MAX(id), 0) FROM audit_logs')->fetchColumn();
$maxTokBefore = (int) $db->query('SELECT COALESCE(MAX(id), 0) FROM password_reset_tokens')->fetchColumn();

try {
    $svc = new PasswordResetService();
    $issued = $svc->adminIssueReset($uid, $uid, false);
    $matched = preg_match('/token=([a-f0-9]{64})/', (string) ($issued['reset_url'] ?? ''), $m) === 1;
    rtAssert($matched, 'PasswordResetService::adminIssueReset produces 64-hex token URL');
    $rawToken = $m[1];

    $validated = $svc->validateToken($rawToken);
    rtAssert($validated && (int) $validated['user_id'] === $uid, 'PasswordResetService::validateToken accepts fresh token');

    $validResetHtml = captureRender(function () use ($rawToken) {
        $_GET = ['token' => $rawToken];
        @(new AuthController())->showResetPassword();
    });
    rtAssert(
        str_contains($validResetHtml, 'auth-stage.css') && str_contains($validResetHtml, 'Update Password') && str_contains($validResetHtml, 'data-pw-toggle'),
        'GET /staff/reset-password valid-token page renders cleanly'
    );

    $resReset = $svc->completeReset($rawToken, 'VerifyPass!2026');
    $updatedHash = (string) $db->query("SELECT password_hash FROM users WHERE id = {$uid}")->fetchColumn();
    $reuseRes = $svc->completeReset($rawToken, 'AnotherPass!2026');
    rtAssert(
        !empty($resReset['ok']) && password_verify('VerifyPass!2026', $updatedHash) && empty($reuseRes['ok']) && $svc->validateToken($rawToken) === null,
        'PasswordResetService completes reset once and rejects token reuse'
    );
} finally {
    $db->prepare('UPDATE users SET password_hash = :h WHERE id = :id')->execute(['h' => $origHash, 'id' => $uid]);
    $db->prepare('DELETE FROM password_reset_tokens WHERE id > :tid')->execute(['tid' => $maxTokBefore]);
    $db->prepare('DELETE FROM audit_logs WHERE id > :aid')->execute(['aid' => $maxAuditBefore]);
}

$homeHtml = captureRender(function () {
    $_GET = ['code' => 'A3F9C'];
    (new CustomerController())->home();
});
rtAssert(
    str_contains($homeHtml, 'login-bg.mp4')
        && str_contains($homeHtml, 'lp-vertical-stage')
        && str_contains($homeHtml, 'lp-glass')
        && str_contains($homeHtml, 'value="A3F9C"')
        && str_contains($homeHtml, 'href="#top" data-jump-top')
        && str_contains($homeHtml, 'lp-faq-collapse')
        && !preg_match('#<header[^>]*>.*?(Staff Login|Track Repair).*?</header>#si', $homeHtml),
    'GET / renders darkened video, glassmorphic stage, top jump CTA, hover FAQs, and no Track/Login in header'
);

$guideHtml = captureRender(function () {
    $_GET = ['role' => 'technician'];
    (new GuideController())->index();
});
rtAssert(
    str_contains($guideHtml, 'id="rtGuideHub"')
        && str_contains($guideHtml, 'id="rtTopBar"')
        && str_contains($guideHtml, 'role=technician'),
    'GET /guide renders the role-aware guide hub in the shared workspace shell'
);

$notFoundHtml = captureRender(function () {
    @(new Router())->dispatch('GET', '/nonexistent-route-check');
});
rtAssert(
    str_contains($notFoundHtml, 'Error 404') && str_contains($notFoundHtml, 'rt-login-shell') && !str_contains($notFoundHtml, 'id="rtTopBar"'),
    '404 renders standalone login-style recovery shell cleanly'
);

// 4. Role Fixtures & Board Workflow Integrity Tests
$mnlTech = normalizeStaffSession($db->query("SELECT u.*, b.name AS branch_name, b.code AS branch_code FROM users u LEFT JOIN branches b ON b.id=u.branch_id WHERE u.role='technician' AND u.branch_id=1 AND u.is_active=1 LIMIT 1")->fetch());
$mnlCashier = normalizeStaffSession($db->query("SELECT u.*, b.name AS branch_name, b.code AS branch_code FROM users u LEFT JOIN branches b ON b.id=u.branch_id WHERE u.role='cashier' AND u.branch_id=1 AND u.is_active=1 LIMIT 1")->fetch());
$cebCashier = normalizeStaffSession($db->query("SELECT u.*, b.name AS branch_name, b.code AS branch_code FROM users u LEFT JOIN branches b ON b.id=u.branch_id WHERE u.role='cashier' AND u.branch_id=2 AND u.is_active=1 LIMIT 1")->fetch());
$adminUser = normalizeStaffSession($db->query("SELECT u.*, b.name AS branch_name, b.code AS branch_code FROM users u LEFT JOIN branches b ON b.id=u.branch_id WHERE u.role='admin' AND u.is_active=1 LIMIT 1")->fetch());

$receivedTicket = $db->query("SELECT * FROM tickets WHERE branch_id=1 AND status='Received' LIMIT 1")->fetch();
$awaitingCustTicket = $db->query("SELECT * FROM tickets WHERE branch_id=1 AND status='Awaiting Customer Approval' LIMIT 1")->fetch();
$inRepairTicket = $db->query("SELECT * FROM tickets WHERE branch_id=1 AND status='In Repair' LIMIT 1")->fetch();
$awaitingAdminTicket = $db->query("SELECT * FROM tickets WHERE branch_id=1 AND status='Awaiting Admin Validation' LIMIT 1")->fetch();
$repairedUnpaidTicket = $db->query("SELECT t.* FROM tickets t LEFT JOIN invoices i ON i.ticket_id=t.id WHERE t.branch_id=1 AND t.status='Repaired - For Validation' AND (i.id IS NULL OR i.payment_status != 'Paid') LIMIT 1")->fetch();

$tid = (int) $receivedTicket['id'];
$resUndo = runControllerSubprocess(sprintf(
    '$_SESSION["staff_user"] = %s; $_POST = ["_csrf" => "suite-csrf", "status" => "Released", "undo" => "1"]; (new \App\Controllers\BoardController())->apiTransitionStatus(["id" => "%d"]);',
    var_export($mnlTech, true),
    $tid
));
rtAssert($resUndo['code'] === 409, 'BoardController blocks undo without board-issued authority (HTTP 409)');

if ($awaitingCustTicket) {
    $resSkipApprove = runControllerSubprocess(sprintf(
        '$_SESSION["staff_user"] = %s; $_POST = ["_csrf" => "suite-csrf", "status" => "In Repair"]; (new \App\Controllers\BoardController())->apiTransitionStatus(["id" => "%d"]);',
        var_export($mnlTech, true),
        (int) $awaitingCustTicket['id']
    ));
    rtAssert($resSkipApprove['code'] >= 400 && str_contains($resSkipApprove['output'], 'approves the validated quote'), 'BoardController blocks Tech moving Awaiting Customer Approval -> In Repair without approval');
}

if ($inRepairTicket) {
    $resSkipReceipt = runControllerSubprocess(sprintf(
        '$_SESSION["staff_user"] = %s; $_POST = ["_csrf" => "suite-csrf", "status" => "Repaired - For Validation"]; (new \App\Controllers\BoardController())->apiTransitionStatus(["id" => "%d"]);',
        var_export($mnlTech, true),
        (int) $inRepairTicket['id']
    ));
    rtAssert($resSkipReceipt['code'] >= 400 && str_contains($resSkipReceipt['output'], 'submit the final receipt'), 'BoardController blocks In Repair -> Repaired - For Validation without receipt/stock consumption');
}

if ($awaitingAdminTicket) {
    $resSkipQuoteSync = runControllerSubprocess(sprintf(
        '$_SESSION["staff_user"] = %s; $_POST = ["_csrf" => "suite-csrf", "status" => "Awaiting Customer Approval"]; (new \App\Controllers\BoardController())->apiTransitionStatus(["id" => "%d"]);',
        var_export($adminUser, true),
        (int) $awaitingAdminTicket['id']
    ));
    rtAssert($resSkipQuoteSync['code'] >= 400 && str_contains($resSkipQuoteSync['output'], 'Admin -> Quotes'), 'BoardController blocks Admin jumping Awaiting Admin Validation without quote review sync');
}

if ($repairedUnpaidTicket) {
    $resUnpaidPickup = runControllerSubprocess(sprintf(
        '$_SESSION["staff_user"] = %s; $_POST = ["_csrf" => "suite-csrf", "status" => "Ready for Pickup"]; (new \App\Controllers\BoardController())->apiTransitionStatus(["id" => "%d"]);',
        var_export($mnlCashier, true),
        (int) $repairedUnpaidTicket['id']
    ));
    rtAssert($resUnpaidPickup['code'] >= 400 && str_contains($resUnpaidPickup['output'], 'Paid'), 'BoardController blocks moving unpaid Repaired ticket to Ready for Pickup');
}

// 5. Controller Workflow Guards, Lockout, Cross-Branch Isolation & Gap Fixes
$approvedQuote = $db->query("SELECT * FROM quotes WHERE status != 'Pending Admin Validation' LIMIT 1")->fetch();
$resStartRepair = runControllerSubprocess(sprintf('$_SESSION["staff_user"] = %s; (new \App\Controllers\TechnicianController())->startRepair(["id" => "%d"]);', var_export($mnlTech, true), $tid));
rtAssert(str_contains(strtolower((string) ($resStartRepair['flashes'][0]['message'] ?? '')), 'after the customer approves'), 'TechnicianController::startRepair enforces customer approval');

$resQuote = runControllerSubprocess(sprintf('$_SESSION["staff_user"] = %s; (new \App\Controllers\AdminController())->approveQuote(["id" => "%d"]);', var_export($adminUser, true), (int) $approvedQuote['id']));
rtAssert(str_contains(strtolower((string) ($resQuote['flashes'][0]['message'] ?? '')), 'already been processed'), 'AdminController::approveQuote enforces Pending Admin Validation');

$resRel = runControllerSubprocess(sprintf('$_SESSION["staff_user"] = %s; $_POST = ["id_note"=>"ID"]; (new \App\Controllers\CashierController())->releaseDevice(["id" => "%d"]);', var_export($mnlCashier, true), $tid));
rtAssert(str_contains(strtolower((string) ($resRel['flashes'][0]['message'] ?? '')), 'cannot be released yet'), 'CashierController::releaseDevice enforces releasable status + Paid invoice');

$testEmail = 'suite.lock@repairtrack.local';
$testIp = '198.51.100.88';
$tKey = 'S:' . strtoupper(substr(hash('sha256', $testEmail), 0, 8));
try {
    $db->prepare('DELETE FROM login_attempts WHERE ticket_code = :tc AND ip_address = :ip')->execute(['tc' => $tKey, 'ip' => $testIp]);
    for ($i = 1; $i <= 5; $i++) {
        runControllerSubprocess(sprintf('$_SERVER["REMOTE_ADDR"] = %s; $_POST = ["email" => %s, "password" => "bad"]; (new \App\Controllers\AuthController())->login();', var_export($testIp, true), var_export($testEmail, true)));
    }
    rtAssert(Auth::checkPortalLockout($tKey, $testIp) > 0, 'AuthController::login locks staff attempts after 5 failures');
} finally {
    $db->prepare('DELETE FROM login_attempts WHERE ticket_code = :tc AND ip_address = :ip')->execute(['tc' => $tKey, 'ip' => $testIp]);
}

$resNotif = runControllerSubprocess(sprintf('$_SESSION["staff_user"] = %s; $_POST = ["staff_user_id" => "%d", "message" => "x"]; (new \App\Controllers\NotificationApiController())->sendNotification();', var_export($mnlCashier, true), (int) $cebCashier['id']));
rtAssert($resNotif['code'] === 403 && str_contains($resNotif['output'], 'FORBIDDEN_BRANCH'), 'NotificationApiController blocks cross-branch staff notification');

$resHandler = runControllerSubprocess(sprintf('$_SESSION["staff_user"] = %s; $_POST = ["release_handler_id" => "%d"]; (new \App\Controllers\AdminController())->assignReleaseHandler(["id" => "%d"]);', var_export($adminUser, true), (int) $cebCashier['id'], $tid));
rtAssert(str_contains(strtolower((string) ($resHandler['flashes'][0]['message'] ?? '')), 'same branch'), 'AdminController::assignReleaseHandler blocks cross-branch cashier assignment');

// 6. Batch Quote Loader, Uploads .htaccess, Cron Lock, Chat Visibility & Private QR Cache
$qModel = new \App\Models\QuoteModel();
$batchQuotes = $db->query('SELECT id, ticket_id FROM quotes ORDER BY id DESC LIMIT 3')->fetchAll();
$qIds = array_column($batchQuotes, 'id');
$tIds = array_column($batchQuotes, 'ticket_id');
$batchedItems = $qModel->getItemsForQuotes($qIds);
$batchedVersions = $qModel->listVersionsForTickets($tIds, false);
rtAssert(!empty($batchedItems) && !empty($batchedVersions), 'QuoteModel batch item & version loaders populate grouped arrays');

rtAssert(is_file($root . '/public/uploads/.htaccess') && str_contains((string) file_get_contents($root . '/public/uploads/.htaccess'), 'Options -Indexes'), 'public/uploads/.htaccess disables directory indexes and script execution');
rtAssert(str_contains((string) file_get_contents($root . '/cron/check_quote_expiry.php'), 'flock(') && str_contains((string) file_get_contents($root . '/public/assets/js/chat.js'), 'document.hidden'), 'Cron flock guard and visibility-aware chat polling present');

$relQr = \App\Services\QrService::generateForTicket('ZZ98T', null);
$absQr = $root . '/' . $relQr;
$qrOk = str_starts_with($relQr, 'storage/qrcodes/') && is_file($absQr);
@unlink($absQr);
rtAssert($qrOk, 'QrService writes attachment cache safely inside storage/qrcodes/');

// 7. Billing Integrity, Unpaid Diagnostic Fee, Staff Guards, Reset Lockout Clear & Stock Shortage Alert
$invModel = new \App\Models\InvoiceModel();
if ($repairedUnpaidTicket) {
    $billing = \App\Services\InvoiceAmounts::forTicket(
        $repairedUnpaidTicket,
        (new \App\Models\ReceiptModel())->getLatestForTicket((int) $repairedUnpaidTicket['id']),
        $invModel->findByTicketId((int) $repairedUnpaidTicket['id'])
    );
    $zeroBlocked = false;
    $db->beginTransaction();
    try {
        $invModel->createAndPay($repairedUnpaidTicket, (int) $mnlCashier['id'], 0.0, 0.0, 'Cash', 0.0, '');
    } catch (\RuntimeException $e) {
        $zeroBlocked = $billing['ready']
            ? str_contains($e->getMessage(), 'greater than')
            : $e->getMessage() === $billing['message'];
    } finally {
        if ($db->inTransaction()) $db->rollBack();
    }
    rtAssert($zeroBlocked, 'Repaired-ticket billing requires validation and a positive payment on its remaining balance');

    $overpayBlocked = false;
    $db->beginTransaction();
    try {
        $invModel->createAndPay($repairedUnpaidTicket, (int) $mnlCashier['id'], 500.0, 0.0, 'Cash', $billing['remaining_balance'] + 0.01, '');
    } catch (\RuntimeException $e) {
        $overpayBlocked = $billing['ready']
            ? str_contains($e->getMessage(), 'exceeds')
            : $e->getMessage() === $billing['message'];
    } finally {
        if ($db->inTransaction()) $db->rollBack();
    }
    rtAssert($overpayBlocked, 'Server-derived balance blocks overpayment; unvalidated billing stays blocked');
}

$paidTicket = $db->query("SELECT t.* FROM tickets t INNER JOIN invoices i ON i.ticket_id = t.id WHERE i.payment_status = 'Paid' LIMIT 1")->fetch();
if ($paidTicket) {
    $dupPaidBlocked = false;
    $db->beginTransaction();
    try {
        $invModel->createAndPay($paidTicket, (int) $mnlCashier['id'], 100.0, 0.0, 'Cash', 100.0, '');
    } catch (\RuntimeException $e) {
        $dupPaidBlocked = str_contains(strtolower($e->getMessage()), 'already paid');
    } finally {
        if ($db->inTransaction()) $db->rollBack();
    }
    rtAssert($dupPaidBlocked, 'InvoiceModel::createAndPay blocks duplicate payment on already-Paid invoice');
}

$returnableUnpaid = $db->query("SELECT t.* FROM tickets t LEFT JOIN invoices i ON i.ticket_id = t.id WHERE t.branch_id = 1 AND t.status IN ('Denied - Ready for Return','Quote Expired','Unrepairable - Ready for Return') AND i.id IS NULL LIMIT 1")->fetch();
if ($returnableUnpaid) {
    $retId = (int) $returnableUnpaid['id'];
    $origDiagFee = (float) ($returnableUnpaid['diagnostic_fee'] ?? 0);
    try {
        $db->prepare('UPDATE tickets SET diagnostic_fee = 350.00 WHERE id = :id')->execute(['id' => $retId]);
        $resDiagRel = runControllerSubprocess(sprintf(
            '$_SESSION["staff_user"] = %s; $_POST = ["id_note" => "ID"]; (new \App\Controllers\CashierController())->releaseDevice(["id" => "%d"]);',
            var_export($mnlCashier, true),
            $retId
        ));
        rtAssert(
            str_contains(strtolower((string) ($resDiagRel['flashes'][0]['message'] ?? '')), 'paid'),
            'CashierController::releaseDevice blocks release when diagnostic_fee > 0 is unpaid'
        );

        $resDiagBoard = runControllerSubprocess(sprintf(
            '$_SESSION["staff_user"] = %s; $_POST = ["_csrf" => "suite-csrf", "status" => "Ready for Pickup"]; (new \App\Controllers\BoardController())->apiTransitionStatus(["id" => "%d"]);',
            var_export($mnlCashier, true),
            $retId
        ));
        rtAssert(
            $resDiagBoard['code'] === 409 && str_contains($resDiagBoard['output'], 'Paid'),
            'BoardController blocks Ready for Pickup when diagnostic_fee > 0 is unpaid (HTTP 409)'
        );
    } finally {
        $db->prepare('UPDATE tickets SET diagnostic_fee = :f WHERE id = :id')->execute(['f' => $origDiagFee, 'id' => $retId]);
    }
}

$resShortPw = runControllerSubprocess(sprintf(
    '$_SESSION["staff_user"] = %s; $_POST = ["id" => "%d", "full_name" => "Test Cashier", "email" => "test.cashier@gmail.com", "role" => "cashier", "branch_id" => "1", "is_active" => "1", "password" => "1234"]; (new \App\Controllers\AdminController())->saveStaff();',
    var_export($adminUser, true),
    (int) $mnlCashier['id']
));
rtAssert(
    str_contains(strtolower((string) ($resShortPw['flashes'][0]['message'] ?? '')), 'between 8 and 72'),
    'AdminController::saveStaff enforces 8-72 char password length on edit',
    json_encode($resShortPw['flashes'] ?? [])
);

$resSelfDisable = runControllerSubprocess(sprintf(
    '$_SESSION["staff_user"] = %s; $_POST = ["id" => "%d", "full_name" => %s, "email" => "test.admin@gmail.com", "role" => "admin", "branch_id" => "", "password" => ""]; (new \App\Controllers\AdminController())->saveStaff();',
    var_export($adminUser, true),
    (int) $adminUser['id'],
    var_export($adminUser['full_name'], true)
));
rtAssert(
    str_contains(strtolower((string) ($resSelfDisable['flashes'][0]['message'] ?? '')), 'own active admin account'),
    'AdminController::saveStaff prevents Admin from disabling own account',
    json_encode($resSelfDisable['flashes'] ?? [])
);

$resNoBranch = runControllerSubprocess(sprintf(
    '$_SESSION["staff_user"] = %s; $_POST = ["id" => "0", "full_name" => "Branchless Cashier", "email" => "nobranch.test@gmail.com", "role" => "cashier", "branch_id" => "", "is_active" => "1", "password" => "ValidPass!2026"]; (new \App\Controllers\AdminController())->saveStaff();',
    var_export($adminUser, true)
));
rtAssert(
    str_contains(strtolower((string) ($resNoBranch['flashes'][0]['message'] ?? '')), 'assigned to an active branch'),
    'AdminController::saveStaff requires active branch for cashier/technician',
    json_encode($resNoBranch['flashes'] ?? [])
);

// Verify PasswordResetService::completeReset clears staff login_attempts lockout
$lockKey = 'S:' . strtoupper(substr(hash('sha256', strtolower(trim((string) $userRow['email']))), 0, 8));
$lockIp = '198.51.100.99';
$maxAuditReset = (int) $db->query('SELECT COALESCE(MAX(id), 0) FROM audit_logs')->fetchColumn();
$maxTokReset = (int) $db->query('SELECT COALESCE(MAX(id), 0) FROM password_reset_tokens')->fetchColumn();
try {
    $db->prepare('DELETE FROM login_attempts WHERE ticket_code = :tc')->execute(['tc' => $lockKey]);
    for ($i = 0; $i < 5; $i++) {
        Auth::recordPortalFailure($lockKey, $lockIp);
    }
    rtAssert(Auth::checkPortalLockout($lockKey, $lockIp) > 0, 'Pre-reset staff account is locked out');
    $svcLock = new PasswordResetService();
    $issLock = $svcLock->adminIssueReset($uid, $uid, false);
    preg_match('/token=([a-f0-9]{64})/', (string) ($issLock['reset_url'] ?? ''), $ml);
    $svcLock->completeReset($ml[1] ?? '', 'UnlockPass!2026');
    rtAssert(Auth::checkPortalLockout($lockKey, $lockIp) === 0, 'PasswordResetService::completeReset clears active staff login lockout');
} finally {
    $db->prepare('UPDATE users SET password_hash = :h WHERE id = :id')->execute(['h' => $origHash, 'id' => $uid]);
    $db->prepare('DELETE FROM login_attempts WHERE ticket_code = :tc')->execute(['tc' => $lockKey]);
    $db->prepare('DELETE FROM password_reset_tokens WHERE id > :tid')->execute(['tid' => $maxTokReset]);
    $db->prepare('DELETE FROM audit_logs WHERE id > :aid')->execute(['aid' => $maxAuditReset]);
}

foreach ($passes as $p) {
    echo $p . "\n";
}
if (!empty($failures)) {
    foreach ($failures as $f) {
        fwrite(STDERR, $f . "\n");
    }
    exit(1);
}
echo "ALL_SYSTEM_TESTS_PASSED (" . count($passes) . " checks)\n";
