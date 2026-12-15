<?php
declare(strict_types=1);

use App\Core\Database;

if (PHP_SAPI !== 'cli' || !isset($argv[1]) || !ctype_digit($argv[1]) || (int)$argv[1] < 1
    || (int)$argv[1] > 36500 || count($argv) > 3 || (isset($argv[2]) && $argv[2] !== '--prune')) {
    exit("Usage: php cron/archive_logs.php DAYS [--prune]\n");
}
require dirname(__DIR__) . '/vendor/autoload.php';
$db = Database::getConnection();
$days = (int)$argv[1];
$prune = isset($argv[2]);
$dir = dirname(__DIR__) . '/storage/archives';
umask(0077);
if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
    throw new RuntimeException('Archive directory unavailable.');
}
$lock = fopen($dir . '/archive.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    throw new RuntimeException('Another archive process is running.');
}
$cutoff = $db->query("SELECT NOW() - INTERVAL $days DAY")->fetchColumn();
$max = (int)$db->query('SELECT COALESCE(MAX(id),0) FROM operational_logs')->fetchColumn();
$last = 0;
$rows = 0;
$run = gmdate('Ymd-His') . '-' . bin2hex(random_bytes(6));
while ($last < $max) {
    $db->beginTransaction();
    try {
        $stmt = $db->prepare('SELECT * FROM operational_logs WHERE id>? AND id<=? AND created_at<?
            ORDER BY id LIMIT 500' . ($prune ? ' FOR UPDATE' : ''));
        $stmt->execute([$last, $max, $cutoff]);
        $batch = $stmt->fetchAll();
        if (!$batch) {
            $db->commit();
            break;
        }
        $ids = array_map('intval', array_column($batch, 'id'));
        $last = end($ids);
        $file = "$dir/$run-$last.jsonl";
        $data = '';
        foreach ($batch as $row) {
            $row['details'] = json_decode($row['details'], false, 512, JSON_THROW_ON_ERROR);
            $data .= json_encode($row, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) . "\n";
        }
        if (file_put_contents($file . '.tmp', $data) !== strlen($data)
            || hash_file('sha256', $file . '.tmp') !== hash('sha256', $data)
            || !rename($file . '.tmp', $file)) {
            throw new RuntimeException('Could not publish verified log batch.');
        }
        if ($prune) {
            $deleted = $db->exec('DELETE FROM operational_logs WHERE id IN (' . implode(',', $ids) . ')');
            if ($deleted !== count($ids)) {
                throw new RuntimeException('Archive row count changed.');
            }
        }
        $db->commit();
        $rows += count($batch);
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $error;
    }
}
echo "Archived $rows rows in $dir with prefix $run. Pruning " . ($prune ? 'enabled' : 'disabled') . ".\n";
