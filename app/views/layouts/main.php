<?php
use App\Core\Helpers;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Controllers\SettingsController;

$workspaceStaff = Auth::user();
$workspacePreferences = null;
if ($workspaceStaff) {
    $rawPreferences = null;
    try {
        $query = Database::getConnection()->prepare('SELECT preferences_json FROM users WHERE id = :id');
        $query->execute(['id' => (int) $workspaceStaff['id']]);
        $rawPreferences = $query->fetchColumn() ?: null;
    } catch (\PDOException $e) {
        // Installations that have yet to run staff_settings.sql can still render the workspace.
        if ($e->getCode() !== '42S22') {
            throw $e;
        }
    }
    $workspacePreferences = SettingsController::decodePreferences($rawPreferences);
}
$flashes = Helpers::getFlashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= Helpers::e(($title ?? 'RepairTrack') . ' — RepairTrack') ?></title>
    <link href="<?= Helpers::e(Helpers::url('/assets/css/local.css')) ?>" rel="stylesheet">
    <link href="<?= Helpers::e(Helpers::url('/assets/libs/bootstrap@5.3.3/dist/css/bootstrap.min.css')) ?>" rel="stylesheet">
    <link href="<?= Helpers::e(Helpers::url('/assets/libs/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css')) ?>" rel="stylesheet">
    <link href="<?= Helpers::e(Helpers::url('/assets/css/app.css')) ?>" rel="stylesheet">
    <link href="<?= Helpers::e(Helpers::url('/assets/css/topbar.css')) ?>" rel="stylesheet">
    <link href="<?= Helpers::e(Helpers::url('/assets/css/swal-theme.css')) ?>" rel="stylesheet">
    <link href="<?= Helpers::e(Helpers::url('/assets/css/themes.css')) ?>" rel="stylesheet">
    <link rel="icon" href="<?= Helpers::e(Helpers::url('/assets/brand/favicon.svg')) ?>">
    <link rel="stylesheet" href="<?= Helpers::e(Helpers::url('/assets/css/workspace.css')) ?>">
    <link rel="stylesheet" href="<?= Helpers::e(Helpers::url('/assets/css/walkthroughs.css')) ?>">
    <script>
    window.__RT_WORKSPACE__ = <?= json_encode($workspaceStaff ? [
        'preferences' => array_diff_key($workspacePreferences, array_flip(['hidden_tabs', 'tab_order'])),
        'url' => Helpers::url('/settings/preferences'),
        'csrf' => Csrf::token(),
    ] : null, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    </script>
    <script src="<?= Helpers::e(Helpers::url('/assets/js/preferences.js')) ?>"></script>
</head>
<body class="rt-fusion<?= $workspaceStaff ? ' rt-fusion-staff' : '' ?>" data-staff-id="<?= (int) ($workspaceStaff['id'] ?? 0) ?>">
<a class="rt-skip-link no-print" href="#rtMain">Skip to content</a>
<div id="rtNavProgress" class="rt-nav-progress no-print" aria-hidden="true"></div>

<?php require dirname(__DIR__) . '/components/TopBar.php'; ?>

<div class="rt-workspace<?= $workspaceStaff ? ' rt-workspace-staff' : '' ?>">
<?php require dirname(__DIR__) . '/components/WorkspaceNavigation.php'; ?>
<main id="rtMain" tabindex="-1" class="container-fluid rt-container px-3 px-lg-4 py-3">
    <?php require dirname(__DIR__) . '/components/Walkthrough.php'; ?>
    <?= $content ?>
</main>

<footer class="rt-footer no-print">
    <div class="container-fluid rt-container px-3 px-lg-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span><strong>RepairTrack</strong> · Multi-Branch Device Repair Tracking System</span>
        <span>Secure Customer Portal & Operations Suite</span>
    </div>
</footer>
</div>

<script src="<?= Helpers::e(Helpers::url('/assets/libs/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= Helpers::e(Helpers::url('/assets/libs/sweetalert2.js')) ?>"></script>
<script>
window.__RT_FLASHES__ = <?= json_encode($flashes, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
window.__RT_VERIFY_API__ = <?= json_encode([
    'sendUrl' => Helpers::url('/api/v1/verify/send'),
    'confirmUrl' => Helpers::url('/api/v1/verify/confirm'),
    'csrf' => \App\Core\Csrf::token(),
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
</script>
<script src="<?= Helpers::e(Helpers::url('/assets/js/alerts.js')) ?>"></script>
<script src="<?= Helpers::e(Helpers::url('/assets/js/verify-contact.js')) ?>"></script>
<script src="<?= Helpers::e(Helpers::url('/assets/js/topbar.js')) ?>"></script>
<script src="<?= Helpers::e(Helpers::url('/assets/js/vendor/jsqr.min.js')) ?>"></script>
<script src="<?= Helpers::e(Helpers::url('/assets/js/qr-scanner.js')) ?>"></script>
<script src="<?= Helpers::e(Helpers::url('/assets/js/paginate.js')) ?>"></script>
<script src="<?= Helpers::e(Helpers::url('/assets/js/workspace.js')) ?>"></script>
<script src="<?= Helpers::e(Helpers::url('/assets/js/walkthroughs.js')) ?>" defer></script>
</body>
</html>
