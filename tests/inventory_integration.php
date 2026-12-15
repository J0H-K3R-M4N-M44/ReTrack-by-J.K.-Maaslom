<?php
/**
 * Disposable-database inventory integration gate (real model/service writes).
 * Run with native PHP/PDO MySQL on a fully migrated offline copy only:
 *   php tests/inventory_integration.php --offline-copy
 *
 * Temporary fixtures and the fault-injection trigger are removed in finally.
 * This script never sends notifications. The optional scratch SQLite runner
 * calls inventoryScenarios() only; that serial run does not verify MySQL locks,
 * isolation, SQL dialect, foreign keys, or concurrent receiving.
 */
declare(strict_types=1);

use App\Core\Database;
use App\Core\Helpers;
use App\Models\SupplyModel;
use App\Services\SupplyService;

require_once dirname(__DIR__) . '/vendor/autoload.php';

function inventoryRow(PDO $db, string $sql, array $values = []): ?array
{
    $statement = $db->prepare($sql);
    $statement->execute($values);
    return $statement->fetch() ?: null;
}
function inventoryCount(PDO $db, string $sql, array $values = []): int
{
    $statement = $db->prepare($sql);
    $statement->execute($values);
    return (int) $statement->fetchColumn();
}
function inventoryRejected(callable $action, string $contains): bool
{
    try { $action(); } catch (Throwable $error) { return str_contains($error->getMessage(), $contains); }
    return false;
}

/** Independent processes wait on the same request, then use the production service. */
function inventoryConcurrentReceive(PDO $db, array $staff, array $header, array $lines, int $requestId): array
{
    $workers = [];
    $root = dirname(__DIR__);
    $payload = var_export(compact('staff', 'header', 'lines'), true);
    $source = <<<'CHILD'
<?php
require __ROOT__ . '/vendor/autoload.php';
$data = __PAYLOAD__;
$_SESSION = ['staff_user' => $data['staff']];
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
try {
    $result = (new \App\Services\SupplyService())->receiveSupplierInvoice($data['header'], $data['lines'], $data['staff']['id']);
    echo json_encode(['ok' => true, 'result' => $result]);
} catch (Throwable $error) {
    echo json_encode(['ok' => false, 'class' => get_class($error), 'message' => $error->getMessage()]);
}
CHILD;
    $source = str_replace(['__ROOT__', '__PAYLOAD__'], [var_export($root, true), $payload], $source);
    try {
        $db->beginTransaction();
        inventoryRow($db, 'SELECT id FROM supply_requests WHERE id = ? FOR UPDATE', [$requestId]);
        for ($i = 0; $i < 2; $i++) {
            $file = tempnam(sys_get_temp_dir(), 'rt_inventory_');
            if (!$file || file_put_contents($file, $source) === false) throw new RuntimeException('Could not create receiving worker.');
            $process = proc_open([PHP_BINARY, $file], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root);
            if (!is_resource($process)) { @unlink($file); throw new RuntimeException('Could not start receiving worker.'); }
            fclose($pipes[0]);
            $workers[] = compact('file', 'process', 'pipes');
        }
        usleep(200000);
        $db->commit();
        $results = [];
        foreach ($workers as &$worker) {
            $output = stream_get_contents($worker['pipes'][1]);
            $errors = stream_get_contents($worker['pipes'][2]);
            fclose($worker['pipes'][1]);
            fclose($worker['pipes'][2]);
            $exit = proc_close($worker['process']);
            $worker['process'] = null;
            @unlink($worker['file']);
            $result = json_decode((string) $output, true);
            if ($exit !== 0 || !is_array($result)) throw new RuntimeException('Receiving worker failed: ' . substr((string) $errors, 0, 500));
            $results[] = $result;
        }
        unset($worker);
        return $results;
    } finally {
        if ($db->inTransaction()) $db->rollBack();
        foreach ($workers as $worker) {
            if (is_resource($worker['process'])) {
                foreach ([1, 2] as $pipe) if (is_resource($worker['pipes'][$pipe])) fclose($worker['pipes'][$pipe]);
                proc_terminate($worker['process']);
                proc_close($worker['process']);
            }
            @unlink($worker['file']);
        }
    }
}

function inventoryScenarios(PDO $db, bool $serial = false): int
{
    $tag = bin2hex(random_bytes(4));
    $checks = 0;
    $created = ['branches' => [], 'users' => [], 'customers' => [], 'tickets' => []];
    $trigger = 'rt_inventory_' . $tag;
    $check = static function (bool $condition, string $label) use (&$checks): void {
        if (!$condition) throw new RuntimeException($label);
        $checks++;
        echo "PASS: {$label}\n";
    };
    $insert = static function (string $table, array $values) use ($db, &$created): int {
        $sql = 'INSERT INTO ' . $table . ' (' . implode(',', array_keys($values)) . ') VALUES ('
            . implode(',', array_fill(0, count($values), '?')) . ')';
        $db->prepare($sql)->execute(array_values($values));
        $id = (int) $db->lastInsertId();
        if (array_key_exists($table, $created)) $created[$table][] = $id;
        return $id;
    };
    try {
        foreach (['local', 'other'] as $branch) {
            $branches[$branch] = $insert('branches', ['name' => "Inventory {$branch} {$tag}", 'code' => 'I' . $tag . substr($branch, 0, 1),
                'address' => 'Disposable inventory fixture', 'contact_number' => '0000000000', 'email' => "{$branch}-{$tag}@example.test", 'is_active' => 1]);
        }
        foreach (['admin' => 'admin', 'tech' => 'technician', 'cashier' => 'cashier'] as $name => $role) {
            $staff[$name] = ['id' => $insert('users', ['branch_id' => $branches['local'], 'full_name' => "Inventory {$name} {$tag}",
                'email' => "{$name}-{$tag}@example.test", 'password_hash' => password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT),
                'role' => $role, 'is_active' => 1]), 'branch_id' => $branches['local'], 'role' => $role, 'full_name' => "Inventory {$name} {$tag}"];
        }
        $_SESSION = ['staff_user' => $staff['admin']];
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        $customer = $insert('customers', ['full_name' => "Inventory customer {$tag}", 'contact_number' => '09170001234', 'email' => "customer-{$tag}@example.test"]);
        $ticketValues = ['ticket_code' => 'I' . strtoupper($tag), 'portal_pin' => '1234', 'branch_id' => $branches['local'],
            'customer_id' => $customer, 'cashier_id' => $staff['cashier']['id'], 'technician_id' => $staff['tech']['id'],
            'device_type' => 'Phone', 'brand' => 'Inventory', 'model' => 'Fixture', 'serial_imei' => 'INV-' . $tag,
            'reported_issue' => 'Disposable inventory checks', 'status' => 'In Repair'];
        $ticket = $insert('tickets', $ticketValues);
        $foreignTicket = $insert('tickets', array_replace($ticketValues, ['ticket_code' => 'J' . strtoupper($tag), 'branch_id' => $branches['other']]));
        $model = new SupplyModel();
        $service = new SupplyService();
        $catalog = ['branch_id' => $branches['local'], 'sku' => 'INV-' . $tag, 'name' => 'Inventory battery', 'category' => 'Battery',
            'compatible_device' => 'Fixture', 'cost_price' => '1.23', 'selling_price' => '5.00', 'stock_qty' => '5', 'reorder_level' => '3'];
        $supply = $model->saveSupply($catalog);
        $otherSupply = $model->saveSupply(array_replace($catalog, ['branch_id' => $branches['other']]));
        $substitute = $model->saveSupply(array_replace($catalog, ['sku' => 'ALT-' . $tag, 'name' => 'Different battery', 'stock_qty' => '0', 'is_active' => 0]));
        $stock = static fn(int $id): int => inventoryCount($db, 'SELECT stock_qty FROM supplies WHERE id=?', [$id]);
        $invoices = static fn(): int => inventoryCount($db, 'SELECT COUNT(*) FROM supply_invoices WHERE branch_id=?', [$branches['local']]);
        $requests = static fn(): int => inventoryCount($db, 'SELECT COUNT(*) FROM supply_requests WHERE branch_id=?', [$branches['local']]);
        $movements = static fn(): int => inventoryCount($db, 'SELECT COUNT(*) FROM supply_movements WHERE branch_id=?', [$branches['local']]);
        $check($stock($supply) === 5 && inventoryCount($db, "SELECT COUNT(*) FROM supply_movements WHERE supply_id=? AND reference_type='catalog_opening' AND qty_change=5", [$supply]) === 1,
            'Catalog opening stock commits one matching movement');
        $check(inventoryRejected(fn() => $model->saveSupply(array_replace($catalog, ['id' => $supply, 'branch_id' => $branches['other'], 'name' => 'Forged branch'])), 'another branch')
            && inventoryRow($db, 'SELECT name FROM supplies WHERE id=?', [$supply])['name'] === 'Inventory battery',
            'Catalog edits cannot trust a forged branch to bypass SKU/ownership checks');
        $model->saveSupply(array_replace($catalog, ['id' => $supply, 'branch_id' => null, 'stock_qty' => '999']));
        $check($stock($supply) === 5 && inventoryCount($db, 'SELECT branch_id FROM supplies WHERE id=?', [$supply]) === $branches['local'],
            'An edit derives its immutable branch and cannot overwrite stock from the catalog form');
        $check(inventoryRejected(fn() => $model->saveSupply(array_replace($catalog, ['sku' => 'BAD-' . $tag, 'stock_qty' => '1.5'])), 'whole number'),
            'Fractional opening stock is rejected before catalog insertion');

        $request = ['branch_id' => $branches['local'], 'ticket_id' => $ticket, 'supply_id' => $supply, 'requested_by' => $staff['tech']['id'],
            'part_name' => 'Inventory battery', 'category' => 'Battery', 'qty' => '3', 'estimated_unit_cost' => '1.23'];
        $check(inventoryRejected(fn() => $model->createRequest(array_replace($request, ['supply_id' => $otherSupply])), 'request branch')
            && inventoryRejected(fn() => $model->createRequest(array_replace($request, ['ticket_id' => $foreignTicket])), 'request branch')
            && $requests() === 0, 'Cross-branch supply or ticket IDs cannot enter a part request');
        $check(inventoryRejected(fn() => $model->createRequest(array_replace($request, ['requested_by' => $staff['cashier']['id']])), 'active technician')
            && inventoryRejected(fn() => $model->createRequest(array_replace($request, ['qty' => '-1'])), 'whole number')
            && $requests() === 0, 'Request roles and quantities reject before any procurement write');
        $_SESSION['staff_user'] = $staff['tech'];
        $requestId = $model->createRequest($request + ['set_waiting_parts' => true]);
        $check($requests() === 1 && inventoryRow($db, 'SELECT status FROM tickets WHERE id=?', [$ticket])['status'] === 'Waiting for Parts'
            && inventoryCount($db, "SELECT COUNT(*) FROM ticket_events WHERE ticket_id=? AND kind='status'", [$ticket]) === 1,
            'Part request and optional Waiting for Parts hold are created together');
        $check(inventoryRejected(fn() => $model->createRequest($request + ['set_waiting_parts' => true]), 'no longer In Repair') && $requests() === 1,
            'A stale parts-hold form cannot create an extra request');
        $check(inventoryRejected(fn() => $service->transitionRequest($requestId, 'Approved', $staff['tech']['id'], 'technician'), 'Only admins'),
            'A technician cannot approve procurement');
        $db->prepare('UPDATE users SET branch_id=? WHERE id=?')->execute([$branches['other'], $staff['tech']['id']]);
        $check(inventoryRejected(fn() => $service->transitionRequest($requestId, 'Cancelled', $staff['tech']['id'], 'technician'), 'requesting technician'),
            'A transferred requester cannot cancel an old branch request');
        $db->prepare('UPDATE users SET branch_id=? WHERE id=?')->execute([$branches['local'], $staff['tech']['id']]);
        $_SESSION['staff_user'] = $staff['admin'];
        $service->transitionRequest($requestId, 'Approved', $staff['admin']['id'], 'admin');
        $check(inventoryRejected(fn() => $service->transitionRequest($requestId, 'Approved', $staff['admin']['id'], 'admin'), 'Cannot transition')
            && inventoryRejected(fn() => $service->transitionRequest($requestId, 'Received', $staff['admin']['id'], 'admin'), 'Supplier Stock-In Invoice'),
            'Replayed approvals and direct Received status cannot bypass the procurement state machine');
        $service->transitionRequest($requestId, 'Ordered', $staff['admin']['id'], 'admin', null, 'PO-' . $tag);
        $header = ['branch_id' => $branches['local'], 'supplier_name' => 'Inventory fixture supplier', 'invoice_date' => '2026-01-15'];
        $line = ['supply_id' => $supply, 'supply_request_id' => $requestId, 'qty' => '3', 'unit_cost' => '1.23', 'selling_price' => '0'];
        $check(inventoryRejected(fn() => $service->receiveSupplierInvoice($header, [array_replace($line, ['supply_id' => $substitute])], $staff['admin']['id']), 'linked supply item')
            && inventoryRejected(fn() => $service->receiveSupplierInvoice($header, [array_replace($line, ['qty' => '2'])], $staff['admin']['id']), 'at least 3')
            && $invoices() === 0 && $stock($supply) === 5, 'Wrong SKU and incomplete request receipt leave both stock and invoices unchanged');
        $check(inventoryRejected(fn() => $service->receiveSupplierInvoice($header, [$line, $line], $staff['admin']['id']), 'twice')
            && inventoryRejected(fn() => $service->receiveSupplierInvoice($header, [array_replace($line, ['supply_id' => $otherSupply, 'supply_request_id' => 0])], $staff['admin']['id']), 'invoice branch')
            && $invoices() === 0, 'Duplicate request lines and cross-branch receiving are rejected');
        $check(inventoryRejected(fn() => $service->receiveSupplierInvoice(array_replace($header, ['invoice_date' => '2025-02-29']), [$line], $staff['admin']['id']), 'calendar date')
            && inventoryRejected(fn() => $service->receiveSupplierInvoice($header, [array_replace($line, ['unit_cost' => '-1'])], $staff['admin']['id']), 'non-negative')
            && $invoices() === 0, 'Invalid dates and negative stock-in costs do not silently change the invoice');
        $received = $service->receiveSupplierInvoice($header, [$line, ['supply_id' => $supply, 'qty' => '2', 'unit_cost' => '0.10']], $staff['admin']['id']);
        $requestRow = inventoryRow($db, 'SELECT status,fulfilled_invoice_id FROM supply_requests WHERE id=?', [$requestId]);
        $check($stock($supply) === 10 && abs($received['total_cost'] - 3.89) < 0.0001
            && $requestRow['status'] === 'Received' && (int) $requestRow['fulfilled_invoice_id'] === $received['id']
            && inventoryCount($db, 'SELECT selling_price FROM supplies WHERE id=?', [$supply]) === 0
            && inventoryCount($db, 'SELECT COUNT(*) FROM supply_invoice_items WHERE supply_invoice_id=?', [$received['id']]) === 2,
            'Valid receiving keeps exact-cent totals, cumulative stock, explicit zero price, and fulfillment coherent');
        $check(inventoryRejected(fn() => $service->receiveSupplierInvoice($header, [$line], $staff['admin']['id']), 'no longer Approved')
            && $stock($supply) === 10 && $invoices() === 1, 'A fulfilled request cannot receive stock a second time');
        $db->prepare('UPDATE supplies SET reserved_qty=2 WHERE id=?')->execute([$supply]);
        $movementCount = $movements();
        $check(inventoryRejected(fn() => $service->adjustStock($supply, -9, 'Physical correction', $staff['admin']['id']), 'reserved')
            && $stock($supply) === 10 && $movements() === $movementCount, 'Manual corrections cannot remove stock reserved for repairs');
        $service->adjustStock($supply, 1, 'Physical count corrected', $staff['admin']['id']);
        $check($stock($supply) === 11 && $movements() === $movementCount + 1, 'A valid correction records stock and one movement');
        $new = $service->receiveSupplierInvoice($header, [['part_name' => 'Special part', 'sku' => 'NEW-' . $tag,
            'category' => 'Other', 'qty' => '1', 'unit_cost' => '1.01', 'selling_price' => '']], $staff['admin']['id']);
        $createdSupply = inventoryRow($db, 'SELECT selling_price,stock_qty FROM supplies WHERE branch_id=? AND sku=?', [$branches['local'], 'NEW-' . strtoupper($tag)]);
        $check((float) $createdSupply['selling_price'] === 1.46 && (int) $createdSupply['stock_qty'] === 1,
            'A new unlinked part receives the documented default selling price when blank');
        $check($model->listSupplies(0) === [] && $model->listRequests(0) === [] && $model->getKpis(0, 'technician')['open_requests'] === 0
            && count($model->listSupplies($branches['local'], ['stock_state' => 'attention'], true)) === $model->getKpis($branches['local'], 'admin')['low_stock_count'],
            'An invalid branch never expands scope and Low/out attention matches active KPI rows');
        $sanitized = SupplyModel::sanitizeForRole($model->listSupplies($branches['local']), 'technician');
        $check(!array_key_exists('cost_price', $sanitized[0]) && !array_key_exists('supplier_name', $sanitized[0]),
            'Non-admin supply rows omit wholesale prices and supplier identity');

        $pending = $model->createRequest(array_replace($request, ['supply_id' => null, 'part_name' => 'Atomic special part']));
        $service->transitionRequest($pending, 'Approved', $staff['admin']['id'], 'admin');
        $failureLine = ['supply_request_id' => $pending, 'part_name' => 'Atomic special part', 'sku' => 'FAIL-' . $tag,
            'qty' => '3', 'unit_cost' => '2.00', 'selling_price' => '0'];
        $supplyCount = inventoryCount($db, 'SELECT COUNT(*) FROM supplies WHERE branch_id=?', [$branches['local']]);
        $invoiceCount = $invoices();
        $movementCount = $movements();
        $notes = inventoryCount($db, "SELECT COUNT(*) FROM ticket_events WHERE ticket_id=? AND kind='note'", [$ticket]);
        $adminId = $staff['admin']['id'];
        if ($serial) {
            $db->exec("CREATE TRIGGER {$trigger} BEFORE INSERT ON audit_logs WHEN NEW.user_id={$adminId} BEGIN SELECT RAISE(ABORT, 'inventory fixture audit failure'); END");
        } else {
            $db->exec("CREATE TRIGGER {$trigger} BEFORE INSERT ON audit_logs FOR EACH ROW BEGIN IF NEW.user_id={$adminId} THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='inventory fixture audit failure'; END IF; END");
        }
        $check(inventoryRejected(fn() => $service->receiveSupplierInvoice($header, [$failureLine], $adminId), 'inventory fixture audit failure')
            && !$db->inTransaction() && $invoices() === $invoiceCount && $movements() === $movementCount
            && inventoryCount($db, 'SELECT COUNT(*) FROM supplies WHERE branch_id=?', [$branches['local']]) === $supplyCount
            && inventoryRow($db, 'SELECT status FROM supply_requests WHERE id=?', [$pending])['status'] === 'Approved'
            && inventoryCount($db, "SELECT COUNT(*) FROM ticket_events WHERE ticket_id=? AND kind='note'", [$ticket]) === $notes,
            'An audit failure rolls back new SKU, invoice, lines, movements, fulfillment, and customer note together');
        $check(inventoryRejected(fn() => $service->adjustStock($supply, 1, 'Atomic correction', $adminId), 'inventory fixture audit failure')
            && $stock($supply) === 11 && $movements() === $movementCount, 'A correction audit failure cannot leave a committed stock change');
        $check(inventoryRejected(fn() => $model->saveSupply(array_replace($catalog, ['sku' => 'FAIL-CAT-' . $tag])), 'inventory fixture audit failure')
            && inventoryCount($db, 'SELECT COUNT(*) FROM supplies WHERE branch_id=?', [$branches['local']]) === $supplyCount
            && $movements() === $movementCount, 'Opening stock, ledger, and catalog all roll back on audit failure');
        $db->prepare("UPDATE tickets SET status='In Repair' WHERE id=?")->execute([$ticket]);
        $requestCount = $requests();
        $check(inventoryRejected(fn() => $model->createRequest($request + ['set_waiting_parts' => true]), 'inventory fixture audit failure')
            && $requests() === $requestCount && inventoryRow($db, 'SELECT status FROM tickets WHERE id=?', [$ticket])['status'] === 'In Repair',
            'A parts-hold audit failure rolls back both the new request and ticket stage');
        $db->exec('DROP TRIGGER ' . $trigger);
        $db->beginTransaction();
        $service->receiveSupplierInvoice($header, [$failureLine], $adminId);
        $stillOpen = $db->inTransaction();
        $db->rollBack();
        $check($stillOpen && $invoices() === $invoiceCount && $movements() === $movementCount
            && inventoryRow($db, 'SELECT status FROM supply_requests WHERE id=?', [$pending])['status'] === 'Approved',
            'Receiving joins the caller transaction without an early commit');
        if (!$serial) {
            $results = inventoryConcurrentReceive($db, $staff['admin'], $header, [$failureLine], $pending);
            $successes = array_values(array_filter($results, static fn($row): bool => $row['ok'] === true));
            $rejections = array_values(array_filter($results, static fn($row): bool => $row['ok'] === false));
            $check(count($successes) === 1 && count($rejections) === 1 && $rejections[0]['class'] === DomainException::class
                && str_contains($rejections[0]['message'], 'no longer Approved') && $invoices() === $invoiceCount + 1,
                'Independent concurrent receivers lock and recheck the request: exactly one stock invoice commits');
        }
        return $checks;
    } finally {
        if ($db->inTransaction()) $db->rollBack();
        $db->exec('DROP TRIGGER IF EXISTS ' . $trigger);
        $db->beginTransaction();
        try {
            if ($created['branches']) {
                $marks = implode(',', array_fill(0, count($created['branches']), '?'));
                foreach (['supply_movements', 'supply_requests'] as $table) {
                    $db->prepare('DELETE FROM ' . $table . ' WHERE branch_id IN (' . $marks . ')')->execute($created['branches']);
                }
                $db->prepare('DELETE FROM supply_invoice_items WHERE supply_invoice_id IN (SELECT id FROM supply_invoices WHERE branch_id IN (' . $marks . '))')->execute($created['branches']);
                foreach (['supply_invoices', 'supplies'] as $table) {
                    $db->prepare('DELETE FROM ' . $table . ' WHERE branch_id IN (' . $marks . ')')->execute($created['branches']);
                }
            }
            if ($created['users']) {
                $marks = implode(',', array_fill(0, count($created['users']), '?'));
                $db->prepare('DELETE FROM audit_logs WHERE user_id IN (' . $marks . ')')->execute($created['users']);
            }
            if ($created['tickets']) {
                $marks = implode(',', array_fill(0, count($created['tickets']), '?'));
                $db->prepare('DELETE FROM ticket_events WHERE ticket_id IN (' . $marks . ')')->execute($created['tickets']);
            }
            foreach (['tickets', 'users', 'customers', 'branches'] as $table) {
                if (!$created[$table]) continue;
                $marks = implode(',', array_fill(0, count($created[$table]), '?'));
                $db->prepare('DELETE FROM ' . $table . ' WHERE id IN (' . $marks . ')')->execute($created[$table]);
            }
            $db->commit();
        } catch (Throwable $error) {
            if ($db->inTransaction()) $db->rollBack();
            throw new RuntimeException('Inventory fixture cleanup failed for ' . $tag, 0, $error);
        }
    }
}

// The scratch serial adapter includes this file for scenarios only. It must
// explicitly label its result as serial SQLite; native CLI runs use the gate below.
if (defined('REPAIRTRACK_INVENTORY_SERIAL') && REPAIRTRACK_INVENTORY_SERIAL === true) return;
if (PHP_SAPI !== 'cli' || ($argv[1] ?? '') !== '--offline-copy' || !Helpers::isDemoMode()) {
    fwrite(STDERR, "Use a disposable offline database: php tests/inventory_integration.php --offline-copy\n");
    exit(1);
}
if (!in_array('mysql', PDO::getAvailableDrivers(), true) || !function_exists('proc_open')) {
    fwrite(STDERR, "Inventory integration requires native PHP with PDO MySQL, proc_open, and a migrated disposable database.\n");
    exit(1);
}
try {
    $config = Helpers::config('db');
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $config['host'] ?? '127.0.0.1',
        (int) ($config['port'] ?? 3306), $config['name'] ?? 'repairtrack', $config['charset'] ?? 'utf8mb4');
    $db = new PDO($dsn, $config['user'] ?? 'root', $config['pass'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_TIMEOUT => 3]);
    $db->query('SELECT id FROM supply_invoices LIMIT 0');
    $db->query('SELECT id FROM ticket_events LIMIT 0');
    (new ReflectionProperty(Database::class, 'instance'))->setValue(null, $db);
    $checks = inventoryScenarios($db);
    echo "Inventory MySQL integration: {$checks} checks passed; disposable fixtures removed.\n";
} catch (Throwable $error) {
    fwrite(STDERR, 'FAIL: ' . $error->getMessage() . "\n");
    exit(1);
}
