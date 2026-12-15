<?php
declare(strict_types=1);

use App\Core\Database;

if (PHP_SAPI !== 'cli' || ($argv[1] ?? '') !== '--offline-copy') {
    exit("Run php database/migrate.php --offline-copy on an isolated backup copy only.\n");
}
require dirname(__DIR__) . '/vendor/autoload.php';
$db = Database::getConnection();
$sources = [
    'messages' => 'message',
    'progress_notes' => 'note',
    'ticket_status_history' => 'status',
    'notifications_log' => 'email',
    'sms_logs' => 'sms',
    'qr_scan_logs' => 'qr',
];
$tables = $db->query("SELECT TABLE_NAME FROM information_schema.TABLES
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
$legacy = array_intersect(array_keys($sources), $tables);
if (!$legacy && count(array_intersect(['ticket_events','operational_logs'], $tables)) === 2) {
    echo "Already migrated.\n";
    exit(0);
}
if (count($legacy) !== 6) {
    throw new RuntimeException('Expected all six original tables. Inspect the restored database.');
}
function statements(string $filename): array {
    return array_filter(array_map('trim', explode(';', file_get_contents(__DIR__ . '/' . $filename))));
}
foreach (statements('event_tables.sql') as $sql) {
    $db->exec($sql);
}
$db->beginTransaction();
try {
    $existing = $db->query('SELECT (SELECT COUNT(*) FROM ticket_events) + (SELECT COUNT(*) FROM operational_logs)')->fetchColumn();
    if (!$existing) {
        foreach (statements('copy_events.sql') as $sql) {
            $db->exec($sql);
        }
    }
    foreach ($sources as $source => $kind) {
        $events = in_array($kind, ['message','note','status'], true);
        $target = $events ? 'ticket_events' : 'operational_logs';
        $type = $events ? 'kind' : 'channel';
        $columns = $db->query("SHOW COLUMNS FROM `$source`")->fetchAll(PDO::FETCH_COLUMN);
        $checks = ['v.id IS NULL'];
        foreach ($columns as $column) {
            if ($column !== 'id' || $kind === 'message') {
                $checks[] = "NOT (BINARY s.`$column` <=> BINARY v.`$column`)";
            }
        }
        $count = $db->query("SELECT COUNT(*) FROM `$source`")->fetchColumn();
        $copied = $db->query("SELECT COUNT(*) FROM rt_$source")->fetchColumn();
        $diff = $db->query("SELECT COUNT(*) FROM `$source` s
            LEFT JOIN $target t ON t.legacy_id=s.id AND t.$type='$kind'
            LEFT JOIN rt_$source v ON v.id=t.id WHERE " . implode(' OR ', $checks))->fetchColumn();
        if ($diff || $count != $copied) {
            throw new RuntimeException("Reconciliation failed for $source. Restore a clean copy.");
        }
        echo "$source verified ($count rows)\n";
    }
    $db->commit();
} catch (Throwable $error) {
    $db->rollBack();
    throw $error;
}
// DDL commits separately. A retry rechecks the copied data before retiring sources.
$db->exec('DROP TABLE ' . implode(', ', $legacy));
echo "Migration completed.\n";
