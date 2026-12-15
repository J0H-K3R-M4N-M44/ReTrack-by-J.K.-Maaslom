<?php
declare(strict_types=1);

use App\Core\Database;

if (PHP_SAPI !== 'cli' || ($argv[1] ?? '') !== '--offline-copy') {
    fwrite(STDERR, "Run on a fresh setup or an isolated 27-table copy only. See docs/MIGRATION.md.\n");
    exit(1);
}
require dirname(__DIR__) . '/vendor/autoload.php';
$db = Database::getConnection();
$tables = $db->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()
    AND TABLE_TYPE='BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
$sources = [
    'device_types' => ['type', null, null],
    'device_brands' => ['brand', 'device_type_id', 'type'],
    'device_models' => ['model', 'brand_id', 'brand'],
    'common_issues' => ['issue', 'device_type_id', 'type'],
];
$old = array_intersect(array_keys($sources), $tables);
if (array_diff(['ticket_events','operational_logs'], $tables) || ($old && count($old) !== 4)
    || (!$old && !in_array('catalog_entries', $tables, true))) {
    throw new RuntimeException('Expected the complete 27-table database or a previous upgrade.');
}
$duplicate = $db->query('SELECT ticket_id FROM invoices GROUP BY ticket_id HAVING COUNT(*)>1 LIMIT 1')->fetchColumn();
if ($duplicate !== false) {
    throw new RuntimeException("Multiple invoices on ticket $duplicate. Reconcile before retrying. No automatic payment merging.");
}
$db->exec(file_get_contents(__DIR__ . '/catalog_entries.sql'));
$indexes = [
    ['invoices', 'one_invoice', 'ticket_id', true],
    ['tickets', 'branch_recent', 'branch_id, updated_at, id', false],
    ['tickets', 'tech_recent', 'technician_id, branch_id, updated_at, id', false],
    ['tickets', 'recent', 'updated_at, id', false],
    ['quotes', 'latest_quote', 'ticket_id, version, id', false],
];
foreach ($indexes as [$table, $index, $columns, $unique]) {
    if (!$db->query("SHOW INDEX FROM $table WHERE Key_name='$index'")->fetch()) {
        $modifier = $unique ? 'UNIQUE ' : '';
        $db->exec("CREATE {$modifier}INDEX $index ON $table ($columns)");
    }
}
foreach (['invoices'=>'idx_invoices_ticket', 'quotes'=>'idx_quotes_ticket'] as $table=>$index) {
    if ($db->query("SHOW INDEX FROM $table WHERE Key_name='$index'")->fetch()) {
        $db->exec("DROP INDEX $index ON $table");
    }
}
if (!$old) {
    echo "Catalog already migrated.\n";
    exit;
}
$db->beginTransaction();
try {
    $insert = $db->prepare('INSERT INTO catalog_entries
        (kind,parent_id,parent_kind,name,category,is_active,created_at,legacy_id) VALUES (?,?,?,?,?,?,?,?)');
    $lookup = $db->prepare('SELECT * FROM catalog_entries WHERE kind=? AND legacy_id=?');
    $ids = [];
    $count = 0;
    foreach ($sources as $table => [$kind, $column, $parentKind]) {
        foreach ($db->query("SELECT * FROM $table ORDER BY id") as $row) {
            $parent = null;
            if ($column && $row[$column] !== null) {
                $parent = $ids[$parentKind][$row[$column]] ?? throw new RuntimeException("Missing parent in $table");
            }
            $expected = [
                'kind'=>$kind, 'parent_id'=>$parent, 'parent_kind'=>$parent ? $parentKind : null,
                'name'=>$row['name'] ?? $row['title'], 'category'=>$row['category'] ?? null,
                'is_active'=>$row['is_active'], 'created_at'=>$row['created_at'], 'legacy_id'=>$row['id'],
            ];
            $lookup->execute([$kind,$row['id']]);
            $copy = $lookup->fetch();
            if (!$copy) {
                $insert->execute(array_values($expected));
                $lookup->execute([$kind,$row['id']]);
                $copy = $lookup->fetch();
            }
            foreach ($expected as $key=>$value) {
                if ($copy[$key] !== $value) {
                    throw new RuntimeException("Mismatch in $table row {$row['id']} field $key");
                }
            }
            $ids[$kind][$row['id']] = $copy['id'];
            $count++;
        }
    }
    if ((int)$db->query('SELECT COUNT(*) FROM catalog_entries')->fetchColumn() !== $count) {
        throw new RuntimeException('Unexpected extra catalog rows.');
    }
    $db->commit();
} catch (Throwable $error) {
    $db->rollBack();
    throw $error;
}
$db->exec('DROP TABLE common_issues, device_models, device_brands, device_types');
echo "Verified $count catalog entries and completed migration.\n";
