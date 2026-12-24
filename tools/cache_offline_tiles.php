<?php
declare(strict_types=1);

// Pre-cache OpenStreetMap tiles locally under storage/tiles/{z}/{x}/{y}.png
// for offline mapping around Sogod, Southern Leyte (and any branch coordinates in DB).
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

require_once __DIR__ . '/../app/db.php';

$centers = [
    ['name' => 'Sogod, Southern Leyte', 'lat' => 10.3869, 'lng' => 124.9830],
];

try {
    $pdo = getPDO();
    $rows = $pdo->query(
        'SELECT branch_name, latitude, longitude FROM branches WHERE latitude IS NOT NULL AND longitude IS NOT NULL',
    )->fetchAll();
    foreach ($rows as $row) {
        $lat = round((float) $row['latitude'], 4);
        $lng = round((float) $row['longitude'], 4);
        $exists = false;
        foreach ($centers as $c) {
            if (abs($c['lat'] - $lat) < 0.005 && abs($c['lng'] - $lng) < 0.005) {
                $exists = true;
                break;
            }
        }
        if (!$exists) {
            $centers[] = [
                'name' => (string) $row['branch_name'],
                'lat' => $lat,
                'lng' => $lng,
            ];
        }
    }
} catch (Throwable $error) {
    // Allow running offline seeding with default Sogod coordinates.
}

$tileCoords = static function (float $latDeg, float $lngDeg, int $zoom): array {
    $n = 1 << $zoom;
    $x = (int) floor((($lngDeg + 180.0) / 360.0) * $n);
    $latRad = deg2rad($latDeg);
    $y = (int) floor(((1.0 - log(tan($latRad) + 1.0 / cos($latRad)) / M_PI) / 2.0) * $n);
    return [max(0, min($n - 1, $x)), max(0, min($n - 1, $y))];
};

$tileRoot = __DIR__ . '/../storage/tiles';
$queue = [];
$cached = 0;

foreach ($centers as $center) {
    echo "Preparing tiles around {$center['name']} ({$center['lat']}, {$center['lng']})...\n";
    foreach ([12 => 1, 13 => 1, 14 => 2, 15 => 2] as $z => $radius) {
        [$cx, $cy] = $tileCoords($center['lat'], $center['lng'], $z);
        $limit = (1 << $z) - 1;
        for ($dx = -$radius; $dx <= $radius; $dx++) {
            for ($dy = -$radius; $dy <= $radius; $dy++) {
                $x = $cx + $dx;
                $y = $cy + $dy;
                if ($x < 0 || $x > $limit || $y < 0 || $y > $limit) {
                    continue;
                }
                $dest = "{$tileRoot}/{$z}/{$x}/{$y}.png";
                if (is_file($dest) && filesize($dest) > 64) {
                    $cached++;
                    continue;
                }
                $queue["{$z}/{$x}/{$y}"] = [
                    'url' => "https://tile.openstreetmap.org/{$z}/{$x}/{$y}.png",
                    'dest' => $dest,
                ];
            }
        }
    }
}

$downloaded = 0;
$failed = 0;

if ($queue && function_exists('curl_multi_init')) {
    $chunks = array_chunk($queue, 8, true);
    foreach ($chunks as $chunk) {
        $mh = curl_multi_init();
        $handles = [];
        foreach ($chunk as $key => $item) {
            $ch = curl_init($item['url']);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 6,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_USERAGENT => 'RepairTrack-UAT/1.0 (+http://localhost/RepairTrack-UAT)',
            ]);
            curl_multi_add_handle($mh, $ch);
            $handles[$key] = ['ch' => $ch, 'dest' => $item['dest']];
        }
        do {
            $status = curl_multi_exec($mh, $active);
            if ($active) {
                curl_multi_select($mh, 0.2);
            }
        } while ($active && $status === CURLM_OK);

        foreach ($handles as $item) {
            $ch = $item['ch'];
            $bytes = curl_multi_getcontent($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
            if ($code === 200 && is_string($bytes) && strlen($bytes) > 64 && str_starts_with($bytes, "\x89PNG\r\n\x1a\n")) {
                $dir = dirname($item['dest']);
                if (is_dir($dir) || @mkdir($dir, 0755, true)) {
                    @file_put_contents($item['dest'], $bytes);
                    $downloaded++;
                }
            } else {
                $failed++;
            }
        }
        curl_multi_close($mh);
    }
}

echo "Done. Cached: {$cached}, Downloaded: {$downloaded}, Failed: {$failed}\n";
