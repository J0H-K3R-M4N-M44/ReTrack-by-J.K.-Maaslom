<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Controllers\SettingsController;
use App\Services\DashboardLayout;

function checkDashboard(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
    echo "PASS {$message}\n";
}

function rejectDashboard(mixed $input): bool
{
    try {
        DashboardLayout::fromInput($input);
        return false;
    } catch (InvalidArgumentException $e) {
        return $e->getMessage() !== '';
    }
}

$defaults = DashboardLayout::defaults();
checkDashboard(count($defaults) === 8
    && array_column($defaults, 'id') === array_keys(DashboardLayout::catalog())
    && DashboardLayout::normalize(null) === $defaults,
    'An account without a layout receives every default widget.');

$custom = array_reverse($defaults);
$custom[0]['size'] = 'full';
$custom[1]['visible'] = false;
$custom[7]['size'] = 'wide';
$json = json_encode($custom, JSON_THROW_ON_ERROR);
checkDashboard(DashboardLayout::fromInput($json) === $custom
    && DashboardLayout::normalize($custom) === $custom,
    'Custom order, valid sizes, and hidden widgets survive a JSON roundtrip.');

$stored = [
    ['id' => 'revenue', 'size' => 'not-a-size', 'visible' => false],
    ['id' => 'revenue', 'size' => 'full', 'visible' => true],
    ['id' => 'unknown', 'size' => 'full', 'visible' => true],
    ['id' => ['invalid'], 'size' => 'wide', 'visible' => true],
    ['id' => 'open_tickets', 'size' => 'wide', 'visible' => 'false'],
    null,
];
$recovered = DashboardLayout::normalize($stored);
checkDashboard(count($recovered) === 8
    && count(array_unique(array_column($recovered, 'id'))) === 8
    && $recovered[0] === ['id' => 'revenue', 'size' => 'wide', 'visible' => false]
    && $recovered[1] === ['id' => 'open_tickets', 'size' => 'wide', 'visible' => true],
    'Old malformed preferences recover safely and missing widgets are appended.');

$badShape = [
    null, [], '', 'not-json', '{}', 'null', '[]', str_repeat(' ', 8193),
    json_encode(array_slice($defaults, 0, 7)), json_encode((object) $defaults),
];
checkDashboard(array_reduce($badShape, fn(bool $ok, mixed $input): bool => $ok && rejectDashboard($input), true),
    'Unreadable, oversized, and incomplete submitted layouts are rejected.');

$invalidLayouts = [];
$bad = $defaults;
$bad[0]['id'] = 'unknown';
$invalidLayouts[] = $bad;
$bad = $defaults;
$bad[1] = $bad[0];
$invalidLayouts[] = $bad;
$bad = $defaults;
$bad[0]['size'] = 'full';
$invalidLayouts[] = $bad;
$bad = $defaults;
$bad[4]['size'] = 'compact';
$invalidLayouts[] = $bad;
$bad = $defaults;
$bad[0]['visible'] = 'false';
$invalidLayouts[] = $bad;
$bad = $defaults;
$bad[0]['visible'] = 1;
$invalidLayouts[] = $bad;
$bad = $defaults;
$bad[0]['extra'] = 'unrecognized';
$invalidLayouts[] = $bad;
checkDashboard(array_reduce($invalidLayouts, fn(bool $ok, array $input): bool =>
    $ok && rejectDashboard(json_encode($input, JSON_THROW_ON_ERROR)), true),
    'Unknown or duplicate widgets, invalid sizes, and coerced visibility values are rejected.');

$allHidden = array_map(static function (array $row): array {
    $row['visible'] = false;
    return $row;
}, $defaults);
$recoveredHidden = DashboardLayout::normalize($allHidden);
checkDashboard(rejectDashboard(json_encode($allHidden, JSON_THROW_ON_ERROR))
    && $recoveredHidden[0]['visible']
    && count(array_filter($recoveredHidden, fn(array $row): bool => $row['visible'])) === 1,
    'An empty dashboard cannot be saved and an older empty layout remains usable.');

$preferences = SettingsController::decodePreferences(json_encode([
    'theme' => 'forest',
    'typography' => 'jakarta',
    'mine_default' => true,
    'hidden_tabs' => ['/catalog'],
    'dashboard_layout' => $custom,
], JSON_THROW_ON_ERROR));
checkDashboard($preferences['dashboard_layout'] === $custom
    && $preferences['theme'] === 'forest'
    && $preferences['typography'] === 'jakarta'
    && $preferences['mine_default'] === true
    && $preferences['hidden_tabs'] === ['/catalog'],
    'Dashboard decoding preserves the existing workspace and navigation preferences.');

echo "Dashboard layout checks completed.\n";
