<?php

declare(strict_types=1);

use App\Core\Database;
use App\Core\Helpers;
use App\Models\CatalogModel;
use App\Models\TicketModel;
use App\Models\ReceiptModel;

require dirname(__DIR__) . '/vendor/autoload.php';
if (PHP_SAPI !== 'cli' || !Helpers::isDemoMode()) {
    throw new RuntimeException('Use a disposable offline seeded copy.');
}
function verifyOptimization(bool $ok, string $label): void
{
    if (!$ok) {
        throw new RuntimeException($label);
    }
    echo "PASS $label\n";
}
$db = Database::getConnection();
$catalog = new CatalogModel();
$tickets = new TicketModel();
$original = $catalog->getIntakeCatalogPayload();
$db->beginTransaction();
try {
    $type = $catalog->addType('Demo ' . bin2hex(random_bytes(5)));
    $brand = $catalog->addBrand($type, 'Test brand');
    $model = $catalog->addModel($brand, 'Test model');
    $catalog->addIssue(null, 'Global test issue', 'Hardware');
    $new = $catalog->getIntakeCatalogPayload();
    verifyOptimization(in_array($model, array_column($new['models'], 'id')), 'New model visible after cache refresh');
    $catalog->toggleActive('device_types', $type);
    verifyOptimization(!in_array($model, array_column($catalog->getIntakeCatalogPayload()['models'], 'id')), 'Inactive parent hides descendants');
    foreach (['Wrong parent' => fn() => $catalog->addModel($type, 'Bad'), 'Duplicate model' => fn() => $catalog->addModel($brand, 'Test model')] as $name => $attempt) {
        try {
            $attempt();
            throw new RuntimeException("Unexpected insert: $name");
        } catch (PDOException $e) {
            verifyOptimization($e->getCode() === '23000', $name . ' rejected');
        }
    }
    $first = $tickets->ticketPage([], 1);
    $collected = [];

    for ($page = 1; $page <= $first['pages']; $page++) {
        $result = $tickets->ticketPage([], $page);

        $collected = array_merge(
            $collected,
            array_column($result['rows'], 'id')
        );
    }

    $expected = array_column(
        $tickets->listTickets(),
        'id'
    );

    verifyOptimization(
        $collected === $expected,
        'All ticket pages preserve complete order'
    );
    foreach ($tickets->queueCounts(1) as $queue => $total) {
        $page = $tickets->ticketPage(['branch_id' => 1, 'queue' => $queue], 1);
        verifyOptimization($page['total'] == $total, "Queue count matches $queue");
    }
    $db->exec('SAVEPOINT receipt_test');
    $id = (new ReceiptModel())->createReceipt(5, null, 5, [['qty' => 1, 'unit_price' => 50, 'item_type' => 'Service', 'description' => 'Test']], null, 50);
    $db->exec('ROLLBACK TO SAVEPOINT receipt_test');
    verifyOptimization(!$db->query("SELECT id FROM receipts WHERE id=$id")->fetch(), 'Caller rollback removes the new receipt');
    $invoice = $db->query('SELECT * FROM invoices LIMIT 1')->fetch();
    unset($invoice['id']);
    $invoice['invoice_number'] = 'TEST-' . bin2hex(random_bytes(4));
    try {
        $db->prepare('INSERT INTO invoices (' . implode(',', array_keys($invoice)) . ') VALUES (' .
            implode(',', array_fill(0, count($invoice), '?')) . ')')->execute(array_values($invoice));
        throw new RuntimeException('Duplicate invoice accepted');
    } catch (PDOException $e) {
        verifyOptimization((int)$e->errorInfo[1] === 1062, 'Duplicate ticket invoice rejected');
    }
} finally {
    $db->rollBack();
    @unlink(dirname(__DIR__) . '/storage/catalog-' . sha1($db->query('SELECT DATABASE()')->fetchColumn()) . '.json');
}
