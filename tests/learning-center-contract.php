<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

$guides = require __DIR__ . '/../app/learning/guides.php';
$simulations = require __DIR__ . '/../app/learning/simulations.php';

function learningCheck(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

foreach (['CUSTOMER', 'SUPER_ADMIN', 'BRANCH_MANAGER', 'FRONT_DESK', 'TECHNICIAN', 'CASHIER', 'COURIER', 'VIEWER'] as $role) {
    learningCheck(isset($guides[$role]), 'Missing canonical learning guide for ' . $role);
    [$label, $steps] = $guides[$role];
    learningCheck(trim((string) $label) !== '' && count($steps) >= 2, 'Incomplete learning path for ' . $role);
    foreach ($steps as $index => $step) {
        learningCheck(count($step) === 6, 'Malformed lesson ' . $role . ':' . $index);
        foreach ($step as $value) {
            learningCheck(is_string($value) && trim($value) !== '', 'Empty lesson content ' . $role . ':' . $index);
        }
    }
}

foreach ($simulations as $role => $simulation) {
    learningCheck(isset($guides[$role]), 'Simulation has no matching guide: ' . $role);
    learningCheck(is_array($simulation) && count($simulation) === 5, 'Malformed simulation for ' . $role);
    [$stepIndex, $record, $fields, $action, $result] = $simulation;
    learningCheck(isset($guides[$role][1][$stepIndex]), 'Simulation step is outside its guide: ' . $role);
    learningCheck(trim((string) $record) !== '' && trim((string) $action) !== '' && trim((string) $result) !== '',
        'Simulation copy is incomplete: ' . $role);
    learningCheck(is_array($fields) && count($fields) > 0, 'Simulation has no practice fields: ' . $role);
    foreach ($fields as $field) {
        learningCheck(count($field) >= 3, 'Malformed practice field: ' . $role);
    }
}


$tourSource = file_get_contents(__DIR__ . '/../js/rt-tour.js');
$navigationSource = file_get_contents(__DIR__ . '/../views/workspace/navigation.php');
learningCheck(is_string($tourSource) && str_contains($tourSource, 'window.RTTour'), 'Interactive tour engine is missing.');
learningCheck(is_string($navigationSource) && str_contains($navigationSource, 'js/rt-tour.js'), 'Staff navigation does not load the tour engine.');
preg_match_all("/'([^']+\\.php)'\\s*:/", (string) $tourSource, $routeMatches);
$tourRoutes = $routeMatches[1] ?? [];
// JSON/service endpoints are not staff-facing pages and must not receive page tours.
$nonPageAdminRoutes = ['intake_suggestions.php'];
foreach (glob(__DIR__ . '/../admin/*.php') ?: [] as $routeFile) {
    $fileName = basename($routeFile);
    if (in_array($fileName, $nonPageAdminRoutes, true)) {
        continue;
    }
    $route = 'admin/' . $fileName;
    learningCheck(in_array($route, $tourRoutes, true), 'Admin page route has no tour: ' . $route);
}
learningCheck(
    str_contains((string) file_get_contents(__DIR__ . '/../admin/intake_suggestions.php'), "Content-Type: application/json"),
    'Read-only intake suggestion endpoint must remain a JSON service, not a page route.',
);
foreach (['index.php', 'learn.php', 'track.php'] as $route) {
    learningCheck(in_array($route, $tourRoutes, true), 'Public route has no tour: ' . $route);
}

$legacyAdminCopy = implode(' ', array_map(static fn(array $step): string => implode(' ', $step), $guides['ADMIN'][1]));
learningCheck(str_contains($legacyAdminCopy, 'ordinary staff lifecycle remains with the Branch Manager'),
    'Legacy administrator guide must preserve the current staff-governance boundary.');
learningCheck(!str_contains($legacyAdminCopy, 'Open Menu → Staff accounts. Add the staff member'),
    'Legacy administrator guide still teaches Super Admin staff creation.');
learningCheck(!isset($simulations['ADMIN']), 'Legacy administrator simulation must not teach staff creation.');
echo "PASS: canonical role learning paths, lesson structure and fictional practice scenarios.\n";
