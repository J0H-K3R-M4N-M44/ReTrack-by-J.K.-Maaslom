<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/delivery/repository.php';
startAppSession();
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, private');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'POST required']);
    exit();
}

$user = currentAccount();
if (!$user || !deliveryCanManage($user)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Delivery management access required']);
    exit();
}

$payload = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($payload)) {
    $payload = $_POST;
}

if (!csrfIsValid((string) ($payload['csrf_token'] ?? ''))) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'A valid session token is required']);
    exit();
}

// One shared limiter caps total persistent tile-cache growth across all staff/IPs.
if (!reserveLoginAttempt('tile-cache-global', $_SERVER['REMOTE_ADDR'] ?? 'unknown')) {
    http_response_code(429);
    header('Retry-After: 900');
    echo json_encode(['ok' => false, 'error' => 'Tile caching is temporarily rate limited']);
    exit();
}

$lat = isset($payload['lat']) ? (float) $payload['lat'] : 10.3869;
$lng = isset($payload['lng']) ? (float) $payload['lng'] : 124.9830;
$minZoom = max(10, min(16, (int) ($payload['min_zoom'] ?? 13)));
$maxZoom = max($minZoom, min(16, (int) ($payload['max_zoom'] ?? 15)));

if (!is_finite($lat) || !is_finite($lng) || $lat < -85 || $lat > 85 || $lng < -180 || $lng > 180) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid coordinates']);
    exit();
}

$tileCoords = static function (float $latDeg, float $lngDeg, int $zoom): array {
    $n = 1 << $zoom;
    $x = (int) floor((($lngDeg + 180.0) / 360.0) * $n);
    $latRad = deg2rad($latDeg);
    $y = (int) floor(((1.0 - log(tan($latRad) + 1.0 / cos($latRad)) / M_PI) / 2.0) * $n);
    return [max(0, min($n - 1, $x)), max(0, min($n - 1, $y))];
};

$tileRoot = __DIR__ . '/../storage/tiles';
$tileCacheLimit = 5000;
$cachedTileFiles = 0;
if (is_dir($tileRoot)) {
    try {
        $tileIterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($tileRoot, FilesystemIterator::SKIP_DOTS),
        );
        foreach ($tileIterator as $tileEntry) {
            if ($tileEntry->isFile() && strtolower($tileEntry->getExtension()) === 'png') {
                $cachedTileFiles++;
                if ($cachedTileFiles >= $tileCacheLimit) {
                    break;
                }
            }
        }
    } catch (Throwable $error) {
        http_response_code(503);
        echo json_encode(['ok' => false, 'error' => 'Tile cache is unavailable']);
        exit();
    }
}
$remainingTileCapacity = max(0, $tileCacheLimit - $cachedTileFiles);
if ($remainingTileCapacity === 0) {
    http_response_code(507);
    echo json_encode(['ok' => false, 'error' => 'The local tile cache has reached its storage limit']);
    exit();
}
$ctx = stream_context_create([
    'http' => [
        'timeout' => 5,
        'follow_location' => true,
        'user_agent' => 'RepairTrack-UAT/1.0 (+http://localhost/RepairTrack-UAT)',
    ],
]);

$cached = 0;
$downloaded = 0;
$failed = 0;
$maxTilesPerRequest = min(80, $remainingTileCapacity);
$processed = 0;

for ($z = $minZoom; $z <= $maxZoom; $z++) {
    [$cx, $cy] = $tileCoords($lat, $lng, $z);
    $radius = $z >= 15 ? 2 : 1;
    $limit = (1 << $z) - 1;
    for ($dx = -$radius; $dx <= $radius; $dx++) {
        for ($dy = -$radius; $dy <= $radius; $dy++) {
            if ($processed >= $maxTilesPerRequest) {
                break 3;
            }
            $x = $cx + $dx;
            $y = $cy + $dy;
            if ($x < 0 || $x > $limit || $y < 0 || $y > $limit) {
                continue;
            }
            $processed++;
            $dest = "{$tileRoot}/{$z}/{$x}/{$y}.png";
            if (is_file($dest) && filesize($dest) > 64) {
                $cached++;
                continue;
            }
            $url = "https://tile.openstreetmap.org/{$z}/{$x}/{$y}.png";
            $bytes = @file_get_contents($url, false, $ctx);
            if (is_string($bytes) && strlen($bytes) > 64 && str_starts_with($bytes, "\x89PNG\r\n\x1a\n")) {
                $dir = dirname($dest);
                if (is_dir($dir) || @mkdir($dir, 0755, true)) {
                    $written = @file_put_contents($dest, $bytes);
                    if ($written !== false && $written === strlen($bytes)) {
                        $downloaded++;
                    } else {
                        @unlink($dest);
                        $failed++;
                    }
                } else {
                    $failed++;
                }
            } else {
                $failed++;
            }
        }
    }
}

echo json_encode([
    'ok' => true,
    'already_cached' => $cached,
    'downloaded' => $downloaded,
    'failed' => $failed,
    'total_available' => $cached + $downloaded,
    'cache_limit' => $tileCacheLimit,
    'cache_remaining' => max(0, $remainingTileCapacity - $downloaded),
]);
