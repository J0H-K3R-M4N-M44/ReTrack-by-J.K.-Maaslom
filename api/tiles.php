<?php
declare(strict_types=1);

// Serves OpenStreetMap tiles (PNG/JPEG/WebP) from local disk cache or MBTiles
// (both TMS and XYZ row numbering), falling back to live OSM without writing
// arbitrary unauthenticated requests to disk.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    exit();
}

$zRaw = $_GET['z'] ?? '';
$xRaw = $_GET['x'] ?? '';
$yRaw = $_GET['y'] ?? '';
if (!ctype_digit((string) $zRaw) || !ctype_digit((string) $xRaw) || !ctype_digit((string) $yRaw)) {
    http_response_code(400);
    exit();
}

$z = (int) $zRaw;
$x = (int) $xRaw;
$y = (int) $yRaw;
if ($z < 0 || $z > 19) {
    http_response_code(400);
    exit();
}
$maxTile = (1 << $z) - 1;
if ($x < 0 || $x > $maxTile || $y < 0 || $y > $maxTile) {
    http_response_code(400);
    exit();
}

$offlineOnly = ($_GET['mode'] ?? 'auto') === 'offline';
$storageDir = __DIR__ . '/../storage';
$tilePath = $storageDir . "/tiles/{$z}/{$x}/{$y}.png";

$serveImage = static function (string $bytes, string $mime, string $source): never {
    header('X-Content-Type-Options: nosniff');
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . strlen($bytes));
    header('Cache-Control: public, max-age=86400');
    header('X-Tile-Source: ' . $source);
    echo $bytes;
    exit();
};

$detectMime = static function (string $bytes): ?string {
    if (str_starts_with($bytes, "\x89PNG\r\n\x1a\n")) {
        return 'image/png';
    }
    if (str_starts_with($bytes, "\xFF\xD8\xFF")) {
        return 'image/jpeg';
    }
    if (strlen($bytes) >= 12 && str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WEBP') {
        return 'image/webp';
    }
    return null;
};

if (is_file($tilePath) && filesize($tilePath) > 0) {
    $bytes = file_get_contents($tilePath);
    if ($bytes !== false && ($mime = $detectMime($bytes)) !== null) {
        $serveImage($bytes, $mime, 'cache');
    }
}

$mbtilesPath = $storageDir . '/map.mbtiles';
if (is_file($mbtilesPath) && extension_loaded('pdo_sqlite')) {
    try {
        $sqlite = new PDO('sqlite:' . $mbtilesPath, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $tmsY = $maxTile - $y;
        $stmt = $sqlite->prepare(
            'SELECT tile_data FROM tiles WHERE zoom_level = ? AND tile_column = ? AND tile_row IN (?, ?) LIMIT 1',
        );
        $stmt->execute([$z, $x, $tmsY, $y]);
        $blob = $stmt->fetchColumn();
        if (is_string($blob) && ($mime = $detectMime($blob)) !== null) {
            $serveImage($blob, $mime, 'mbtiles');
        }
    } catch (Throwable $error) {
        error_log('RepairTrack MBTiles read error: ' . $error->getMessage());
    }
}

$allowLiveUpstream = !$offlineOnly &&
    ini_get('allow_url_fopen') &&
    (PHP_SAPI !== 'cli-server' || getenv('REPAIRTRACK_ALLOW_CLI_LIVE_TILES') === '1');

if ($allowLiveUpstream) {
    $remoteUrl = "https://tile.openstreetmap.org/{$z}/{$x}/{$y}.png";
    $ctx = stream_context_create([
        'http' => [
            'timeout' => 1.5,
            'follow_location' => true,
            'user_agent' => 'RepairTrack/1.0 (Map Tile Client)',
        ],
    ]);
    $bytes = @file_get_contents($remoteUrl, false, $ctx);
    if (is_string($bytes) && strlen($bytes) > 64 && ($mime = $detectMime($bytes)) !== null) {
        // Do not persist arbitrary public tile requests. Persistent tile caching is
        // available only through the authenticated, rate-limited cache endpoint.
        $serveImage($bytes, $mime, 'osm-live');
    }
}

http_response_code(204);
header('X-Content-Type-Options: nosniff');
header('X-Tile-Source: fallback');
