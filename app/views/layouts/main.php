<?php
use App\Core\Helpers;

$flashes = Helpers::getFlashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= Helpers::e(($title ?? 'RepairTrack') . ' — RepairTrack') ?></title>
    <?php $vendorSection = 'head'; require dirname(__DIR__) . '/components/VendorAssets.php'; ?>
    <link href="<?= Helpers::e(Helpers::url('/assets/css/app.css')) ?>" rel="stylesheet">
    <link href="<?= Helpers::e(Helpers::url('/assets/css/topbar.css')) ?>" rel="stylesheet">
    <link href="<?= Helpers::e(Helpers::url('/assets/css/swal-theme.css')) ?>" rel="stylesheet">
    <link href="<?= Helpers::e(Helpers::url('/assets/css/themes.css')) ?>" rel="stylesheet">
    <script>
    (function(){try{var s=JSON.parse(localStorage.getItem('rt_user_settings_v1')||'{}');var t=s.theme||'system';var r=t==='system'?(matchMedia('(prefers-color-scheme: dark)').matches?'tide':'slate'):t;document.documentElement.dataset.theme=r;if(s.density)document.documentElement.dataset.density=s.density;if(s.accent&&/^#[0-9a-f]{6}$/i.test(s.accent)){document.documentElement.style.setProperty('--rt-primary',s.accent);document.documentElement.style.setProperty('--bd-accent',s.accent);}}catch(e){}})();
    </script>
</head>
<body>
<div id="rtNavProgress" class="rt-nav-progress no-print" aria-hidden="true"></div>

<?php require dirname(__DIR__) . '/components/TopBar.php'; ?>

<main class="container-fluid rt-container px-3 px-lg-4 py-3">
    <?= $content ?>
</main>

<footer class="rt-footer no-print">
    <div class="container-fluid rt-container px-3 px-lg-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span><strong>RepairTrack</strong> · Multi-Branch Device Repair Tracking System</span>
        <span>Secure Customer Portal & Operations Suite</span>
    </div>
</footer>

<?php $vendorSection = 'bootstrap_js'; require dirname(__DIR__) . '/components/VendorAssets.php'; ?>
<?php $vendorSection = 'swal_js'; require dirname(__DIR__) . '/components/VendorAssets.php'; ?>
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
</body>
</html>
