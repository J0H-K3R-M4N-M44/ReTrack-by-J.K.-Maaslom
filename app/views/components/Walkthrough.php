<?php
use App\Core\Auth;
use App\Core\Helpers;
use App\Services\WalkthroughCatalog;

// View::render supplies the actual template, including standalone customer/home.
$walkthroughData = WalkthroughCatalog::payload(
    isset($template) && is_string($template) ? $template : '',
    Auth::user(),
    Auth::customerTicketId() !== null,
    $_GET['tour'] ?? null
);
?>
<?php if ($walkthroughData !== null): ?>
<div class="rt-tour-launcher-wrap no-print" aria-label="Page guidance">
    <p class="rt-tour-launcher-hint"><i class="bi bi-compass" aria-hidden="true"></i> Get to know this page</p>
    <div class="rt-tour-launcher-actions">
        <button id="rtTourLauncher" class="rt-tour-launcher" type="button" aria-haspopup="dialog" hidden>
            <i class="bi bi-play-circle" aria-hidden="true"></i><span id="rtTourLaunchLabel">Start page tour</span>
        </button>
        <a class="rt-tour-guide-link" href="<?= Helpers::e($walkthroughData['guideUrl']) ?>">Read guide <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
    </div>
    <noscript><span class="rt-tour-launcher-hint">Enable JavaScript for the tour, or read the written guide.</span></noscript>
</div>
<script type="application/json" id="rtWalkthroughData"><?= json_encode($walkthroughData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<?php endif; ?>
