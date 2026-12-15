<?php
/**
 * Staff workflow integration checks using real controllers and MySQL transactions.
 * Run only on a disposable, fully migrated offline database:
 *   php tests/workflow_integration.php --offline-copy
 *
 * The test creates its own branch/customer/staff/ticket/stock fixtures and removes
 * those records in finally. Notification drivers are replaced in process memory
 * with log/mock drivers. No external email or SMS is sent. A native PHP CLI with
 * PDO MySQL and proc_open is required; PHP-WASM cannot verify MySQL row locks.
 */
declare(strict_types=1);

use App\Core\Database;
use App\Core\Helpers;
use App\Models\InvoiceModel;
use App\Models\QuoteModel;
use App\Models\TicketModel;
use App\Services\InvoiceAmounts;
use App\Services\PaymentSubmission;

require dirname(__DIR__) . '/vendor/autoload.php';

if (PHP_SAPI !== 'cli' || ($argv[1] ?? '') !== '--offline-copy' || !Helpers::isDemoMode()) {
    fwrite(STDERR, "Use a disposable offline database: php tests/workflow_integration.php --offline-copy\n");
    exit(1);
}
if (!in_array('mysql', PDO::getAvailableDrivers(), true) || !function_exists('proc_open')) {
    fwrite(STDERR, "Workflow integration requires native PHP with PDO MySQL, proc_open, and a configured disposable database.\n");
    exit(1);
}

date_default_timezone_set((string) Helpers::config('app.timezone', 'Asia/Manila'));
$config = (array) Helpers::config();
$config['email']['driver'] = 'log';
$config['smtp']['enabled'] = false;
$config['sms']['provider'] = 'mock';
(new ReflectionProperty(Helpers::class, 'config'))->setValue(null, $config);
$dbConfig = $config['db'];
try {
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $dbConfig['host'] ?? '127.0.0.1',
        (int) ($dbConfig['port'] ?? 3306), $dbConfig['name'] ?? 'repairtrack', $dbConfig['charset'] ?? 'utf8mb4');
    $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_TIMEOUT => 3];
    if (!empty($dbConfig['ssl'])) $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
    $db = new PDO($dsn, (string) ($dbConfig['user'] ?? 'root'), (string) ($dbConfig['pass'] ?? ''), $options);
    $db->query('SELECT id, preferences_json FROM users LIMIT 0');
    $db->query('SELECT supply_id FROM receipt_items LIMIT 0');
    $db->query('SELECT id FROM ticket_events LIMIT 0');
    $db->query('SELECT id FROM operational_logs LIMIT 0');
    (new ReflectionProperty(Database::class, 'instance'))->setValue(null, $db);
} catch (Throwable $error) {
    fwrite(STDERR, "Could not connect to the configured disposable MySQL database or verify its staff, supplies, and consolidated event migrations.\n");
    exit(1);
}

$checks = 0;
function workflowAssert(bool $condition, string $label): void
{
    global $checks;
    if (!$condition) throw new RuntimeException($label);
    $checks++;
    echo "PASS: {$label}\n";
}

function workflowRow(PDO $db, string $sql, array $values = []): ?array
{
    $statement = $db->prepare($sql);
    $statement->execute($values);
    return $statement->fetch() ?: null;
}

function workflowCount(PDO $db, string $sql, array $values = []): int
{
    $statement = $db->prepare($sql);
    $statement->execute($values);
    return (int) $statement->fetchColumn();
}

/** Spawn first, then finish separately when exercising independent requests. */
function workflowStartRequest(array $session, string $action, int $ticketId, array $post = []): array
{
    $root = dirname(__DIR__);
    $payload = var_export(compact('session', 'action', 'ticketId', 'post'), true);
    $wrapper = <<<'PHP'
<?php
declare(strict_types=1);
require __ROOT__ . '/vendor/autoload.php';
$request = __PAYLOAD__;
$config = (array) \App\Core\Helpers::config();
$config['email']['driver'] = 'log';
$config['smtp']['enabled'] = false;
$config['sms']['provider'] = 'mock';
(new ReflectionProperty(\App\Core\Helpers::class, 'config'))->setValue(null, $config);
date_default_timezone_set((string) \App\Core\Helpers::config('app.timezone', 'Asia/Manila'));
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['HTTP_ACCEPT'] = 'application/json';
$isGet = in_array($request['action'], ['cashier_show', 'tech_show'], true);
$_SERVER['REQUEST_METHOD'] = $isGet ? 'GET' : 'POST';
session_id('workflow-' . bin2hex(random_bytes(12)));
session_start();
$_SESSION = $request['session'] + ['csrf_token' => 'workflow-test-csrf'];
unset($_SESSION['flash']);
$_GET = [];
$_POST = $request['post'] + ['_csrf' => 'workflow-test-csrf'];
register_shutdown_function(static function (): void {
    $output = ob_get_level() > 0 ? (string) ob_get_clean() : '';
    $response = ['status' => http_response_code() ?: 200, 'output' => $output,
        'flashes' => \App\Core\Helpers::getFlashes(), 'session' => $_SESSION];
    if (session_status() === PHP_SESSION_ACTIVE) session_destroy();
    echo json_encode($response, JSON_THROW_ON_ERROR);
});
ob_start();
if (!$isGet) \App\Core\Csrf::verifyOrFail(); // Matches the router's POST middleware.
$params = ['id' => (string) $request['ticketId']];
switch ($request['action']) {
    case 'quote': (new \App\Controllers\TechnicianController())->submitQuote($params); break;
    case 'repair': (new \App\Controllers\TechnicianController())->startRepair($params); break;
    case 'finish': (new \App\Controllers\TechnicianController())->finishRepaired($params); break;
    case 'validate': (new \App\Controllers\CashierController())->validateReceipt($params); break;
    case 'pay': (new \App\Controllers\CashierController())->recordPayment($params); break;
    case 'dispatch': (new \App\Controllers\CashierController())->dispatchDelivery($params); break;
    case 'release': (new \App\Controllers\CashierController())->releaseDevice($params); break;
    case 'cashier_show': (new \App\Controllers\CashierController())->showTicket($params); break;
    case 'tech_show': (new \App\Controllers\TechnicianController())->showTicket($params); break;
    case 'customer_respond': (new \App\Controllers\CustomerController())->respondQuote(); break;
    default: throw new RuntimeException('Unknown fixture action.');
}
PHP;
    $temporary = tempnam(sys_get_temp_dir(), 'rt_workflow_');
    if ($temporary === false) throw new RuntimeException('Could not allocate controller wrapper.');
    $script = str_replace(['__ROOT__', '__PAYLOAD__'], [var_export($root, true), $payload], $wrapper);
    if (file_put_contents($temporary, $script) === false) {
        @unlink($temporary);
        throw new RuntimeException('Could not write controller wrapper.');
    }
    $process = proc_open([PHP_BINARY, $temporary], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root);
    if (!is_resource($process)) {
        @unlink($temporary);
        throw new RuntimeException('Could not start controller subprocess.');
    }
    fclose($pipes[0]);
    return compact('process', 'pipes', 'temporary');
}

function workflowFinishRequest(array $worker): array
{
    try {
        $output = stream_get_contents($worker['pipes'][1]);
        $errors = stream_get_contents($worker['pipes'][2]);
        fclose($worker['pipes'][1]);
        fclose($worker['pipes'][2]);
        $exit = proc_close($worker['process']);
        $result = json_decode((string) $output, true);
        if ($exit !== 0 || !is_array($result) || !isset($result['status'], $result['output'], $result['session'])) {
            throw new RuntimeException('Controller subprocess failed: ' . substr(trim((string) $errors ?: (string) $output), 0, 1200));
        }
        $result['errors'] = $errors;
        return $result;
    } finally {
        @unlink($worker['temporary']);
    }
}

function workflowRequest(array $session, string $action, int $ticketId, array $post = []): array
{
    return workflowFinishRequest(workflowStartRequest($session, $action, $ticketId, $post));
}

function workflowMessage(array $response, string $fragment): bool
{
    foreach ($response['flashes'] as $flash) {
        if (str_contains(strtolower($flash['message']), strtolower($fragment))) return true;
    }
    return false;
}

function workflowPaymentForm(array $session, array $staff, int $ticketId, int $branchId): array
{
    $previous = $_SESSION ?? [];
    $_SESSION = $session;
    $token = PaymentSubmission::issue((int) $staff['id'], $ticketId, $branchId);
    $session = $_SESSION;
    $_SESSION = $previous;
    return [$session, $token];
}

$tag = bin2hex(random_bytes(4));
$created = ['branches' => [], 'users' => [], 'customers' => [], 'tickets' => [], 'supplies' => []];
$failure = $cleanupFailure = null;
$pendingWorkers = [];
$insert = static function (string $table, array $values) use ($db, &$created): int {
    if (!array_key_exists($table, $created)) throw new InvalidArgumentException('Unexpected fixture table.');
    $sql = 'INSERT INTO `' . $table . '` (`' . implode('`, `', array_keys($values)) . '`) VALUES ('
        . implode(', ', array_fill(0, count($values), '?')) . ')';
    $db->prepare($sql)->execute(array_values($values));
    $id = (int) $db->lastInsertId();
    $created[$table][] = $id;
    return $id;
};

try {
    $branches = [];
    foreach (['local', 'other'] as $name) {
        $branches[$name] = $insert('branches', ['name' => "Workflow {$name} {$tag}", 'code' => 'W' . $tag . substr($name, 0, 1),
            'address' => 'Disposable workflow fixture', 'contact_number' => '0000000000', 'email' => "{$name}-{$tag}@example.test", 'is_active' => 1]);
    }
    $staff = [];
    foreach (['cashier' => ['cashier', 'local'], 'tech' => ['technician', 'local'], 'other_cashier' => ['cashier', 'other']] as $name => [$role, $branch]) {
        $id = $insert('users', ['branch_id' => $branches[$branch], 'full_name' => "Workflow {$name} {$tag}",
            'email' => "{$name}-{$tag}@example.test", 'password_hash' => password_hash(bin2hex(random_bytes(12)), PASSWORD_DEFAULT),
            'role' => $role, 'is_active' => 1]);
        $staff[$name] = ['id' => $id, 'branch_id' => $branches[$branch], 'full_name' => "Workflow {$name} {$tag}",
            'email' => "{$name}-{$tag}@example.test", 'role' => $role, 'branch_name' => "Workflow {$branch}", 'branch_code' => 'TEST'];
    }
    $cashierSession = ['staff_user' => $staff['cashier']];
    $techSession = ['staff_user' => $staff['tech']];
    $_SESSION = $cashierSession;
    $customerId = $insert('customers', ['full_name' => "Workflow customer {$tag}", 'contact_number' => '09170001234', 'email' => "customer-{$tag}@example.test"]);
    $makeTicket = static function (string $status, float $fee = 0) use ($insert, $branches, $staff, $customerId, $tag): int {
        return $insert('tickets', ['ticket_code' => 'W' . strtoupper(bin2hex(random_bytes(4))), 'portal_pin' => '1234',
            'branch_id' => $branches['local'], 'customer_id' => $customerId, 'cashier_id' => $staff['cashier']['id'],
            'technician_id' => $staff['tech']['id'], 'device_type' => 'Phone', 'brand' => 'Workflow', 'model' => 'Fixture',
            'serial_imei' => 'WF-' . $tag, 'reported_issue' => 'Disposable workflow checks', 'status' => $status,
            'diagnostic_fee' => $fee, 'release_method' => 'Pickup']);
    };
    $quotePost = ['item_type' => ['Labor'], 'description' => ['Bench labor'], 'qty' => ['1'], 'unit_price' => ['500.00'], 'diagnostic_fee' => '300.00'];
    $quoteTicket = $makeTicket('Diagnosing');
    $badQuote = workflowRequest($techSession, 'quote', $quoteTicket, array_replace($quotePost, ['unit_price' => ['0.001']]));
    workflowAssert(workflowMessage($badQuote, 'two decimal') && workflowCount($db, 'SELECT COUNT(*) FROM quotes WHERE ticket_id=?', [$quoteTicket]) === 0,
        'Fractional-cent quote input is rejected without a quote or status change');
    $wrongRole = workflowRequest($cashierSession, 'quote', $quoteTicket, $quotePost);
    workflowAssert(workflowMessage($wrongRole, 'permission') && workflowCount($db, 'SELECT COUNT(*) FROM quotes WHERE ticket_id=?', [$quoteTicket]) === 0,
        'Cashier credentials cannot submit a technician quote');

    // Both sessions can read the original diagnosis; the parent lock makes them
    // wait until both workers have started before the write guard can proceed.
    $db->beginTransaction();
    workflowRow($db, 'SELECT id FROM tickets WHERE id=? FOR UPDATE', [$quoteTicket]);
    $pendingWorkers[] = workflowStartRequest($techSession, 'quote', $quoteTicket, $quotePost);
    $pendingWorkers[] = workflowStartRequest($techSession, 'quote', $quoteTicket, $quotePost);
    usleep(200000);
    $db->commit();
    $firstQuoteResponse = workflowFinishRequest(array_shift($pendingWorkers));
    $secondQuoteResponse = workflowFinishRequest(array_shift($pendingWorkers));
    $quote = workflowRow($db, 'SELECT * FROM quotes WHERE ticket_id=? ORDER BY version DESC, id DESC LIMIT 1', [$quoteTicket]);
    workflowAssert(workflowCount($db, 'SELECT COUNT(*) FROM quotes WHERE ticket_id=?', [$quoteTicket]) === 1
        && (int) $quote['version'] === 1
        && workflowRow($db, 'SELECT status FROM tickets WHERE id=?', [$quoteTicket])['status'] === 'Awaiting Admin Validation',
        'Independent simultaneous submissions create one quote and one coherent review stage');
    $db->prepare("UPDATE quotes SET status='Returned for Revision' WHERE id=?")->execute([$quote['id']]);
    $db->prepare("UPDATE tickets SET status='Diagnosing' WHERE id=?")->execute([$quoteTicket]);
    $revised = workflowRequest($techSession, 'quote', $quoteTicket, $quotePost);
    $revision = workflowRow($db, 'SELECT * FROM quotes WHERE ticket_id=? ORDER BY version DESC, id DESC LIMIT 1', [$quoteTicket]);
    workflowAssert(workflowMessage($revised, 'Quote submitted') && (int) $revision['version'] === 2,
        'A returned quote can create exactly the next version when diagnosis is open');
    $db->prepare("UPDATE quotes SET status='Returned for Revision' WHERE id=?")->execute([$revision['id']]);
    $db->prepare("UPDATE tickets SET status='In Repair' WHERE id=?")->execute([$quoteTicket]);
    workflowRequest($techSession, 'quote', $quoteTicket, $quotePost);
    workflowAssert(workflowCount($db, 'SELECT COUNT(*) FROM quotes WHERE ticket_id=?', [$quoteTicket]) === 2,
        'A stale returned-quote form cannot reopen a ticket that left diagnosis');
    $db->prepare("UPDATE tickets SET status='Diagnosing' WHERE id=?")->execute([$quoteTicket]);
    $db->beginTransaction();
    (new QuoteModel())->createQuote($quoteTicket, $staff['tech']['id'], [
        ['item_type' => 'Labor', 'description' => 'Rolled back revision', 'qty' => 1, 'unit_price' => 10.00],
    ], 300);
    $db->rollBack();
    workflowAssert(workflowCount($db, 'SELECT COUNT(*) FROM quotes WHERE ticket_id=?', [$quoteTicket]) === 2,
        'Quote creation joins its caller transaction and disappears on rollback');

    $repairTicket = $makeTicket('Diagnosing', 300);
    $supplyId = $insert('supplies', ['branch_id' => $branches['local'], 'sku' => 'WF-' . $tag, 'name' => 'Fixture battery',
        'category' => 'Battery', 'compatible_device' => 'Workflow Fixture', 'selling_price' => '1200.00', 'stock_qty' => 1, 'reserved_qty' => 0, 'is_active' => 1]);
    $repairPost = ['item_type' => ['Part', 'Labor'], 'description' => ['Fixture battery', 'Installation'], 'qty' => ['1', '1'],
        'unit_price' => ['1200.00', '300.00'], 'supply_id' => [(string) $supplyId, ''], 'diagnostic_fee' => '300.00'];
    workflowRequest($techSession, 'quote', $repairTicket, $repairPost);
    $repairQuote = workflowRow($db, 'SELECT id FROM quotes WHERE ticket_id=?', [$repairTicket]);
    workflowAssert($repairQuote !== null, 'A compatible branch stock item can enter the technician quote');
    $db->prepare("UPDATE quotes SET status='Awaiting Customer Approval', expires_at=DATE_ADD(NOW(), INTERVAL 1 DAY) WHERE id=?")->execute([$repairQuote['id']]);
    $db->prepare("UPDATE tickets SET status='Awaiting Customer Approval' WHERE id=?")->execute([$repairTicket]);
    $customerSession = ['customer_ticket' => ['id' => $repairTicket, 'ticket_code' => 'FIXTURE', 'customer_name' => 'Workflow customer']];
    $review = workflowRequest($customerSession, 'customer_respond', $repairTicket, ['quote_id' => (string) $repairQuote['id'], 'decision' => 'review_approve']);
    $decisionPost = ['quote_id' => (string) $repairQuote['id'], 'decision' => 'approve', 'review_token' => $review['session']['portal_quote_review']['token']];
    $approved = workflowRequest($review['session'], 'customer_respond', $repairTicket, $decisionPost);
    workflowRequest($approved['session'], 'customer_respond', $repairTicket, $decisionPost);
    $stock = workflowRow($db, 'SELECT stock_qty,reserved_qty FROM supplies WHERE id=?', [$supplyId]);
    workflowAssert((int) $stock['stock_qty'] === 1 && (int) $stock['reserved_qty'] === 1
        && workflowCount($db, "SELECT COUNT(*) FROM supply_movements WHERE supply_id=? AND movement_type='RESERVE'", [$supplyId]) === 1,
        'Customer approval reserves the only branch unit once; replay cannot reserve it twice');
    workflowRequest($techSession, 'repair', $repairTicket);
    $bench = workflowRequest($techSession, 'tech_show', $repairTicket);
    workflowAssert(preg_match('~<option(?=[^>]*value="' . $supplyId . '")(?=[^>]*selected)(?=[^>]*data-approved-supply="1")[^>]*>~', $bench['output']) === 1,
        'The final receipt form preserves an approved supply ID even with zero unreserved stock');
    $badReceipt = workflowRequest($techSession, 'finish', $repairTicket, array_replace($repairPost, ['qty' => ['2', '1']]));
    workflowAssert(workflowMessage($badReceipt, 'Insufficient branch stock')
        && workflowCount($db, 'SELECT COUNT(*) FROM receipts WHERE ticket_id=?', [$repairTicket]) === 0
        && workflowRow($db, 'SELECT status FROM tickets WHERE id=?', [$repairTicket])['status'] === 'In Repair',
        'Stock failure rolls back the final receipt and leaves the repair open');
    $finished = workflowRequest($techSession, 'finish', $repairTicket, $repairPost);
    workflowRequest($techSession, 'finish', $repairTicket, $repairPost);
    $stock = workflowRow($db, 'SELECT stock_qty,reserved_qty FROM supplies WHERE id=?', [$supplyId]);
    $allocation = workflowRow($db, 'SELECT qty_reserved,qty_consumed,status FROM ticket_part_allocations WHERE ticket_id=? AND supply_id=?', [$repairTicket, $supplyId]);
    workflowAssert(workflowMessage($finished, 'Repair marked completed')
        && workflowCount($db, 'SELECT COUNT(*) FROM receipts WHERE ticket_id=?', [$repairTicket]) === 1
        && workflowCount($db, "SELECT COUNT(*) FROM supply_movements WHERE supply_id=? AND movement_type='OUT_REPAIR'", [$supplyId]) === 1
        && (int) $stock['stock_qty'] === 0 && (int) $stock['reserved_qty'] === 0
        && (int) $allocation['qty_consumed'] === 1 && $allocation['status'] === 'Consumed',
        'A successful receipt consumes its reservation once and a repeated finish creates no receipt or stock movement');

    [$paySession, $payToken] = workflowPaymentForm($cashierSession, $staff['cashier'], $repairTicket, $branches['local']);
    $payPost = ['payment_submission_token' => $payToken, 'subtotal' => '0', 'diagnostic_fee' => '0', 'amount' => '500.00', 'payment_method' => 'Cash'];
    $unvalidated = workflowRequest($paySession, 'pay', $repairTicket, $payPost);
    workflowAssert(workflowMessage($unvalidated, 'Validate the final') && workflowCount($db, 'SELECT COUNT(*) FROM invoices WHERE ticket_id=?', [$repairTicket]) === 0,
        'A forged payment request cannot bypass final-receipt validation');
    $foreign = workflowRequest(['staff_user' => $staff['other_cashier']], 'pay', $repairTicket, $payPost);
    workflowAssert(workflowMessage($foreign, 'another branch') && workflowCount($db, 'SELECT COUNT(*) FROM invoices WHERE ticket_id=?', [$repairTicket]) === 0,
        'A cashier from another branch cannot record payment');
    $csrf = workflowRequest($paySession, 'pay', $repairTicket, $payPost + ['_csrf' => 'bad-csrf']);
    workflowAssert($csrf['status'] === 419 && workflowCount($db, 'SELECT COUNT(*) FROM invoices WHERE ticket_id=?', [$repairTicket]) === 0,
        'Invalid CSRF prevents payment before any invoice is created');
    workflowRequest($cashierSession, 'validate', $repairTicket);
    $screen = workflowRequest($cashierSession, 'cashier_show', $repairTicket);
    workflowAssert(preg_match('~name="payment_submission_token" value="([a-f0-9]{64})"~', $screen['output'], $tokenMatch) === 1,
        'The validated billing screen issues a scoped payment form token');
    $payToken = $tokenMatch[1];
    $payPost['payment_submission_token'] = $payToken;
    $firstPayment = workflowRequest($screen['session'], 'pay', $repairTicket, $payPost);
    $invoice = workflowRow($db, 'SELECT * FROM invoices WHERE ticket_id=?', [$repairTicket]);
    workflowAssert(workflowMessage($firstPayment, 'payment recorded') && InvoiceAmounts::cents($invoice['total_amount']) === 150000
        && InvoiceAmounts::cents($invoice['diagnostic_fee']) === 0 && InvoiceAmounts::cents($invoice['amount_paid']) === 50000
        && $invoice['payment_status'] === 'Partial',
        'Tampered subtotal and fee fields cannot underbill a validated repair receipt or add a repair diagnostic fee');
    $replay = workflowRequest($firstPayment['session'], 'pay', $repairTicket, array_replace($payPost, ['amount' => '1.00']));
    workflowAssert(workflowMessage($replay, 'already recorded')
        && workflowCount($db, 'SELECT COUNT(*) FROM payments WHERE ticket_id=?', [$repairTicket]) === 1
        && workflowCount($db, "SELECT COUNT(*) FROM audit_logs WHERE ticket_id=? AND action='PAYMENT_RECORDED'", [$repairTicket]) === 1,
        'Replaying a successful partial-payment form returns its original invoice without another payment or audit');
    [$nextSession, $nextToken] = workflowPaymentForm($firstPayment['session'], $staff['cashier'], $repairTicket, $branches['local']);
    $nextPost = array_replace($payPost, ['payment_submission_token' => $nextToken, 'amount' => '1000.01']);
    $overpaid = workflowRequest($nextSession, 'pay', $repairTicket, $nextPost);
    workflowAssert(workflowMessage($overpaid, 'exceeds remaining') && workflowCount($db, 'SELECT COUNT(*) FROM payments WHERE ticket_id=?', [$repairTicket]) === 1,
        'A new form cannot pay more than the locked remaining balance');
    $underpaidRelease = workflowRequest($cashierSession, 'release', $repairTicket, ['id_note' => 'Fixture ID']);
    workflowAssert(workflowMessage($underpaidRelease, 'in full') && workflowRow($db, 'SELECT released_at FROM tickets WHERE id=?', [$repairTicket])['released_at'] === null,
        'Release remains blocked while any invoice balance is unpaid');
    // Once an invoice exists it remains the charge source, even if a receipt is
    // later changed by another workflow. This mutation affects only our fixture.
    $db->prepare('UPDATE receipts SET total_amount=2000.00 WHERE ticket_id=?')->execute([$repairTicket]);
    $almostPaid = workflowRequest($nextSession, 'pay', $repairTicket, array_replace($nextPost, ['amount' => '999.99']));
    $invoice = workflowRow($db, 'SELECT * FROM invoices WHERE ticket_id=?', [$repairTicket]);
    workflowAssert(workflowMessage($almostPaid, 'payment recorded') && InvoiceAmounts::cents($invoice['total_amount']) === 150000
        && InvoiceAmounts::cents($invoice['amount_paid']) === 149999 && $invoice['payment_status'] === 'Partial',
        'Stored invoice charges remain fixed and an unpaid cent is not forgiven');
    [$lastSession, $lastToken] = workflowPaymentForm($almostPaid['session'], $staff['cashier'], $repairTicket, $branches['local']);
    $lastPayment = workflowRequest($lastSession, 'pay', $repairTicket, array_replace($payPost, ['payment_submission_token' => $lastToken, 'amount' => '0.01']));
    $invoice = workflowRow($db, 'SELECT * FROM invoices WHERE ticket_id=?', [$repairTicket]);
    workflowAssert(workflowMessage($lastPayment, 'payment recorded') && $invoice['payment_status'] === 'Paid'
        && workflowRow($db, 'SELECT status FROM tickets WHERE id=?', [$repairTicket])['status'] === 'Ready for Pickup'
        && workflowCount($db, "SELECT COUNT(*) FROM ticket_events WHERE ticket_id=? AND kind='status' AND new_status='Ready for Pickup'", [$repairTicket]) === 1,
        'The final cent commits Paid billing and the Ready for Pickup transition together');
    $invalidRelease = workflowRequest($cashierSession, 'release', $repairTicket, ['verify_code' => 'WRONG', 'verify_pin' => '0000']);
    workflowAssert(workflowMessage($invalidRelease, 'verification failed') && workflowRow($db, 'SELECT released_at FROM tickets WHERE id=?', [$repairTicket])['released_at'] === null,
        'Paid status alone does not bypass customer identity verification');
    workflowRequest($cashierSession, 'release', $repairTicket, ['id_note' => 'Fixture ID checked']);
    workflowRequest($cashierSession, 'release', $repairTicket, ['id_note' => 'Fixture ID checked again']);
    $afterRelease = workflowRequest($firstPayment['session'], 'pay', $repairTicket, $payPost);
    workflowAssert(workflowMessage($afterRelease, 'already recorded')
        && workflowRow($db, 'SELECT status FROM tickets WHERE id=?', [$repairTicket])['status'] === 'Released'
        && workflowCount($db, "SELECT COUNT(*) FROM ticket_events WHERE ticket_id=? AND kind='status' AND new_status='Released'", [$repairTicket]) === 1
        && workflowCount($db, 'SELECT COUNT(*) FROM payments WHERE ticket_id=?', [$repairTicket]) === 3,
        'Repeated release and a saved payment-form replay leave the device released without extra financial writes');

    $returnTicket = $makeTicket('Denied - Ready for Return', 375.25);
    [$returnSession, $returnToken] = workflowPaymentForm($cashierSession, $staff['cashier'], $returnTicket, $branches['local']);
    workflowRequest($returnSession, 'pay', $returnTicket, ['payment_submission_token' => $returnToken, 'subtotal' => '999.00',
        'diagnostic_fee' => '0', 'amount' => '375.25', 'payment_method' => 'Cash']);
    $returnInvoice = workflowRow($db, 'SELECT * FROM invoices WHERE ticket_id=?', [$returnTicket]);
    workflowAssert(InvoiceAmounts::cents($returnInvoice['subtotal']) === 0 && InvoiceAmounts::cents($returnInvoice['diagnostic_fee']) === 37525
        && $returnInvoice['payment_status'] === 'Paid', 'Return billing uses its recorded diagnostic fee despite a posted waiver or extra subtotal');
    $freeTicket = $makeTicket('Unrepairable - Ready for Return', 0);
    [$freeSession, $freeToken] = workflowPaymentForm($cashierSession, $staff['cashier'], $freeTicket, $branches['local']);
    workflowRequest($freeSession, 'pay', $freeTicket, ['payment_submission_token' => $freeToken, 'subtotal' => '999',
        'diagnostic_fee' => '300', 'amount' => '0', 'payment_method' => 'Cash']);
    $freeInvoice = workflowRow($db, 'SELECT * FROM invoices WHERE ticket_id=?', [$freeTicket]);
    $freeCode = workflowRow($db, 'SELECT ticket_code FROM tickets WHERE id=?', [$freeTicket])['ticket_code'];
    workflowRequest($cashierSession, 'release', $freeTicket, ['verify_code' => $freeCode, 'verify_pin' => '1234']);
    workflowAssert(InvoiceAmounts::cents($freeInvoice['total_amount']) === 0 && $freeInvoice['payment_status'] === 'Paid'
        && workflowCount($db, 'SELECT COUNT(*) FROM payments WHERE ticket_id=?', [$freeTicket]) === 0
        && workflowRow($db, 'SELECT status FROM tickets WHERE id=?', [$freeTicket])['status'] === 'Released',
        'An explicitly free return records no payment and can be released with a matching ticket code and PIN');

    $dispatchTicket = $makeTicket('Ready for Pickup');
    $db->prepare('UPDATE tickets SET repair_completed_at=NOW() WHERE id=?')->execute([$dispatchTicket]);
    $dispatch = workflowRequest($cashierSession, 'dispatch', $dispatchTicket, ['delivery_courier' => 'Fixture courier', 'delivery_tracking_no' => 'WF-TRACK']);
    $dispatchState = workflowRow($db, 'SELECT status,delivery_courier,delivery_tracking_no FROM tickets WHERE id=?', [$dispatchTicket]);
    workflowAssert(workflowMessage($dispatch, 'Invoice must be Paid') && $dispatchState['status'] === 'Ready for Pickup'
        && $dispatchState['delivery_courier'] === null && $dispatchState['delivery_tracking_no'] === null,
        'A direct dispatch request cannot bypass payment for a completed repair with a missing invoice');

    $rollbackTicket = $makeTicket('Quote Expired', 50);
    $db->beginTransaction();
    (new InvoiceModel())->createAndPay((new TicketModel())->findFullById($rollbackTicket), $staff['cashier']['id'], 999, 0, 'Cash', 50, 'rollback check');
    $auditInTransaction = workflowCount($db, "SELECT COUNT(*) FROM audit_logs WHERE ticket_id=? AND action='PAYMENT_RECORDED'", [$rollbackTicket]);
    $db->rollBack();
    workflowAssert($auditInTransaction === 1 && workflowCount($db, 'SELECT COUNT(*) FROM invoices WHERE ticket_id=?', [$rollbackTicket]) === 0
        && workflowCount($db, 'SELECT COUNT(*) FROM payments WHERE ticket_id=?', [$rollbackTicket]) === 0
        && workflowCount($db, 'SELECT COUNT(*) FROM audit_logs WHERE ticket_id=?', [$rollbackTicket]) === 0,
        'Invoice, payment, and payment audit join the caller transaction and roll back as one unit');
} catch (Throwable $error) {
    $failure = $error;
} finally {
    if ($db->inTransaction()) $db->rollBack();
    foreach ($pendingWorkers as $worker) {
        try {
            workflowFinishRequest($worker);
        } catch (Throwable $error) {
            $cleanupFailure = $error;
        }
    }
    try {
        $db->beginTransaction();
        if ($created['tickets']) {
            $marks = implode(', ', array_fill(0, count($created['tickets']), '?'));
            foreach (['audit_logs', 'operational_logs'] as $table) {
                $db->prepare('DELETE FROM `' . $table . '` WHERE ticket_id IN (' . $marks . ')')->execute($created['tickets']);
            }
        }
        foreach (['tickets', 'supplies', 'users', 'customers', 'branches'] as $table) {
            if (!$created[$table]) continue;
            $marks = implode(', ', array_fill(0, count($created[$table]), '?'));
            $db->prepare('DELETE FROM `' . $table . '` WHERE id IN (' . $marks . ')')->execute($created[$table]);
        }
        $db->commit();
    } catch (Throwable $error) {
        if ($db->inTransaction()) $db->rollBack();
        $cleanupFailure = $error;
    }
}
if ($failure !== null) fwrite(STDERR, 'FAIL: ' . $failure->getMessage() . "\n");
if ($cleanupFailure !== null) fwrite(STDERR, "Fixture cleanup failed for {$tag}: " . $cleanupFailure->getMessage() . "\n");
if ($failure !== null || $cleanupFailure !== null) exit(1);
echo "Workflow integration: {$checks} checks passed; temporary fixtures removed.\n";
