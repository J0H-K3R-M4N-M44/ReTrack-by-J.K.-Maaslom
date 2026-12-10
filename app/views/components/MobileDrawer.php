<?php
/**
 * MobileDrawer Component (<768px)
 * Full role-filtered nav (44x44 touch targets), branch switcher, and Log out at bottom.
 */
use App\Core\Csrf;
use App\Core\Helpers;
?>
<div class="rt-drawer-backdrop no-print" id="rtDrawerBackdrop"></div>
<aside class="rt-mobile-drawer no-print" id="rtMobileDrawer" role="dialog" aria-modal="true" aria-label="Mobile navigation" aria-hidden="true">
    <div class="rt-mobile-drawer-head">
        <span class="rt-tb-brand">
            <span class="rt-tb-brand-icon" aria-hidden="true"><i class="bi bi-wrench-adjustable"></i></span>
            <span>RepairTrack</span>
        </span>
        <button type="button" class="rt-tb-icon-btn" id="rtMobileDrawerClose" aria-label="Close navigation menu" style="width:44px;height:44px;">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
    </div>

    <div class="rt-mobile-drawer-body">
        <?php foreach ($roleNavItems as $item): ?>
            <a class="rt-mobile-drawer-link"
               href="<?= Helpers::e(Helpers::url($item['href'])) ?>"
               <?= !empty($item['active']) ? 'aria-current="page"' : '' ?>>
                <i class="bi <?= Helpers::e($item['icon']) ?>" aria-hidden="true"></i>
                <span><?= Helpers::e($item['label']) ?></span>
            </a>
        <?php endforeach; ?>

        <?php if ($canSwitchBranch): ?>
            <div style="border-top:1px solid var(--tb-border);margin:12px 0 8px;padding-top:12px;">
                <div class="small text-uppercase fw-semibold px-2 mb-2" style="color:var(--tb-ink-subtle);font-size:0.7rem;">Switch Branch</div>
                <a class="rt-mobile-drawer-link" href="<?= Helpers::e(Helpers::url('/board')) ?>" data-branch-switch="All Branches (HQ)">
                    <i class="bi bi-globe2" aria-hidden="true"></i><span>All Branches (HQ)</span>
                </a>
                <?php foreach ($availableBranches as $br): ?>
                    <a class="rt-mobile-drawer-link" href="<?= Helpers::e(Helpers::url('/board?branch_id=' . (int) $br['id'])) ?>" data-branch-switch="<?= Helpers::e($br['name']) ?>">
                        <i class="bi bi-building" aria-hidden="true"></i><span><?= Helpers::e($br['name']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="rt-mobile-drawer-foot">
        <a class="rt-mobile-drawer-link mb-1" href="<?= Helpers::e(Helpers::url('/settings')) ?>">
            <i class="bi bi-person-gear" aria-hidden="true"></i>
            <span>Account &amp; Tab Settings</span>
        </a>
        <button type="button" class="rt-mobile-drawer-link w-100 border-0 bg-transparent mb-1" data-start-tour>
            <i class="bi bi-compass" aria-hidden="true"></i>
            <span>Start Guided Tour</span>
        </button>
        <button type="button" class="rt-mobile-drawer-link w-100 border-0 bg-transparent mb-1" data-open-settings>
            <i class="bi bi-sliders" aria-hidden="true"></i>
            <span>Quick Theme &amp; Display</span>
        </button>
        <form method="POST"
              action="<?= Helpers::e(Helpers::url('/staff/logout')) ?>"
              class="m-0"
              data-confirm-title="Log out of RepairTrack?"
              data-confirm-text="You will need to sign in again to access your workspace."
              data-confirm-btn="Yes, log out"
              data-loading-text="Signing out…">
            <?= Csrf::field() ?>
            <button type="submit" class="rt-mobile-drawer-link w-100 border-0 bg-transparent" style="color:var(--tb-danger);">
                <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                <span>Log out</span>
            </button>
        </form>
    </div>
</aside>
