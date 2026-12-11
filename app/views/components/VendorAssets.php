<?php
/**
 * Shared VendorAssets Component
 * Emits self-hosted `/assets/vendor/*` in OFFLINE mode (zero internet required)
 * or CDN links in ONLINE mode (unless `ASSETS_SOURCE=local`).
 *
 * Set `$vendorSection` before requiring:
 *   - 'head'         (Fonts + Bootstrap CSS + Bootstrap Icons CSS)
 *   - 'bootstrap_js' (Bootstrap Bundle JS)
 *   - 'swal_js'      (SweetAlert2 JS)
 *   - 'chart_js'     (Chart.js UMD JS)
 */
use App\Core\Helpers;

$useLocal = Helpers::assetsSource() === 'local';
$section = $vendorSection ?? 'head';

if ($section === 'head'):
    if (!$useLocal): ?>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <?php else: ?>
        <link href="<?= Helpers::e(Helpers::url('/assets/vendor/bootstrap/bootstrap.min.css')) ?>" rel="stylesheet">
        <link href="<?= Helpers::e(Helpers::url('/assets/vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>" rel="stylesheet">
    <?php endif;
elseif ($section === 'bootstrap_js'): ?>
    <script src="<?= Helpers::e($useLocal ? Helpers::url('/assets/vendor/bootstrap/bootstrap.bundle.min.js') : 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js') ?>"></script>
<?php elseif ($section === 'swal_js'): ?>
    <script src="<?= Helpers::e($useLocal ? Helpers::url('/assets/vendor/sweetalert2/sweetalert2.all.min.js') : 'https://cdn.jsdelivr.net/npm/sweetalert2@11') ?>"></script>
<?php elseif ($section === 'chart_js'): ?>
    <script src="<?= Helpers::e($useLocal ? Helpers::url('/assets/vendor/chartjs/chart.umd.min.js') : 'https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js') ?>"></script>
<?php endif;
