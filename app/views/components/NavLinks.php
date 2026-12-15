<?php
/**
 * NavLinks + MoreMenu Component (Priority+ Overflow Pattern)
 */
use App\Core\Helpers;
?>
<nav class="rt-tb-nav" id="rtTbNav" aria-label="Main">
    <ul class="rt-tb-nav-list" id="rtTbNavList">
        <?php if (!empty($staff) && empty($roleNavItems)): ?>
            <li class="rt-tb-nav-item">
                <a class="rt-tb-link"
                   href="<?= Helpers::e(Helpers::url('/settings?tab=tabs')) ?>"
                   title="All navigation tabs are hidden — click to restore">
                    <i class="bi bi-sliders" aria-hidden="true"></i>
                    <span class="rt-tb-link-label">Tabs Hidden · Customize</span>
                </a>
            </li>
        <?php endif; ?>
        <?php foreach ($roleNavItems as $item): ?>
            <li class="rt-tb-nav-item">
                <a class="rt-tb-link"
                   href="<?= Helpers::e(Helpers::url($item['href'])) ?>"
                   data-label="<?= Helpers::e($item['label']) ?>"
                   title="<?= Helpers::e($item['label']) ?>"
                   <?= !empty($item['active']) ? 'aria-current="page"' : '' ?>>
                    <i class="bi <?= Helpers::e($item['icon']) ?>" aria-hidden="true"></i>
                    <span class="rt-tb-link-label"><?= Helpers::e($item['label']) ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>

    <!-- MoreMenu (shown automatically by ResizeObserver when items overflow) -->
    <div class="rt-tb-dropdown" id="rtTbMoreWrap" data-tb-dropdown style="display:none;">
        <button type="button"
                class="rt-tb-link"
                data-tb-trigger
                aria-haspopup="menu"
                aria-expanded="false"
                aria-label="More navigation links">
            <span>More</span>
            <i class="bi bi-chevron-down" style="font-size:0.72rem;" aria-hidden="true"></i>
        </button>
        <div class="rt-tb-menu is-left" id="rtTbMoreMenu" data-tb-menu role="menu"></div>
    </div>
</nav>
