<?php
declare(strict_types=1);

/**
 * Regression test for fused api/tiles.php (Legacy-Main MIME + TMS/XYZ MBTiles + integrity-review no-disk-write hardening).
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

$root = dirname(__DIR__);
$tilesPath = $root . '/api/tiles.php';
$source = (string) file_get_contents($tilesPath);

$check = static function (bool $cond, string $msg): void {
    if (!$cond) {
        throw new RuntimeException($msg);
    }
};

// 1. Static security & feature invariants
$check(!str_contains($source, 'file_put_contents') && !str_contains($source, 'rename('),
    'api/tiles.php must not write arbitrary public tile requests to disk.');
$check(str_contains($source, 'X-Content-Type-Options: nosniff'),
    'api/tiles.php must emit X-Content-Type-Options: nosniff.');
$check(str_contains($source, 'image/png') && str_contains($source, 'image/jpeg') && str_contains($source, 'image/webp'),
    'api/tiles.php must detect PNG, JPEG, and WebP magic bytes.');
$check(str_contains($source, 'tile_row IN (?, ?)'),
    'api/tiles.php must support both TMS and XYZ MBTiles row coordinates.');

// 2. Runtime verification using isolated SQLite MBTiles check (if pdo_sqlite available)
if (extension_loaded('pdo_sqlite')) {
    $storageDir = $root . '/storage';
    $mbPath = $storageDir . '/map.mbtiles';
    $hadExistingMb = is_file($mbPath);
    $backupMb = null;
    if (!is_dir($storageDir)) {
        mkdir($storageDir, 0755, true);
    }
    if ($hadExistingMb) {
        $backupMb = $mbPath . '.bak.' . bin2hex(random_bytes(4));
        rename($mbPath, $backupMb);
    }

    try {
        $sqlite = new PDO('sqlite:' . $mbPath, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $sqlite->exec('CREATE TABLE tiles (zoom_level INTEGER, tile_column INTEGER, tile_row INTEGER, tile_data BLOB)');
        // Insert a minimal valid WebP magic header under XYZ y=5 at z=10 (TMS would be 1018)
        $webpSample = "RIFF\x1a\x00\x00\x00WEBP" . str_repeat("\x01", 16);
        $sqlite->exec("INSERT INTO tiles (zoom_level, tile_column, tile_row, tile_data) VALUES (10, 5, 5, X'" . bin2hex($webpSample) . "')");
        $sqlite = null;
        gc_collect_cycles();

        $runProbe = static function (string $code): string {
            $tmp = tempnam(sys_get_temp_dir(), 'rt_tiles_');
            file_put_contents($tmp, "<?php\n" . $code);
            $phpBin = PHP_BINARY ?: 'php';
            $proc = proc_open([$phpBin, $tmp], [1 => ['pipe', 'wb'], 2 => ['pipe', 'wb']], $pipes);
            $out = stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($proc);
            @unlink($tmp);
            return (string) $out;
        };

        $out = $runProbe(sprintf(
            '$_SERVER["REQUEST_METHOD"]="GET"; $_GET=["z"=>"10","x"=>"5","y"=>"5","mode"=>"offline"]; require %s;',
            var_export($tilesPath, true)
        ));
        $check($out === $webpSample, 'api/tiles.php failed to serve XYZ-indexed WebP tile from map.mbtiles (got len=' . strlen($out) . ').');

        // Verify offline miss returns empty body and creates no storage/tiles file
        $missTile = $storageDir . '/tiles/10/9/9.png';
        @unlink($missTile);
        $outMiss = $runProbe(sprintf(
            '$_SERVER["REQUEST_METHOD"]="GET"; $_GET=["z"=>"10","x"=>"9","y"=>"9","mode"=>"offline"]; require %s;',
            var_export($tilesPath, true)
        ));
        $check($outMiss === '' && !is_file($missTile), 'api/tiles.php must not write files on cache miss.');
    } finally {
        @unlink($mbPath);
        if ($backupMb && is_file($backupMb)) {
            rename($backupMb, $mbPath);
        }
    }
}

echo "PASS: api/tiles.php enforces multi-format MIME detection, TMS/XYZ MBTiles lookup, nosniff, and zero unauthenticated disk writes.\n";
