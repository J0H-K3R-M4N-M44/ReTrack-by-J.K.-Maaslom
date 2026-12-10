<?php
/**
 * UserMenu Component
 * Trigger: Avatar + First Name (collapses to avatar only on 1024-1279px) + Chevron.
 * Dropdown: Full Name, Email, Role Badge (shown ONCE), Current Branch, Profile/Settings, Destructive Log out.
 */
use App\Core\Csrf;
use App\Core\Helpers;
?>
<div class="rt-tb-dropdown" data-tb-dropdown>
    <button type="button"
            class="rt-tb-user-btn"
            data-tb-trigger
            aria-haspopup="menu"
            aria-expanded="false"
            aria-label="User menu for <?= Helpers::e($cleanFullName) ?>">
        <span class="rt-tb-avatar" aria-hidden="true"><?= Helpers::e($initials) ?></span>
        <span class="rt-tb-user-name"><?= Helpers::e($firstName) ?></span>
        <i class="bi bi-chevron-down rt-tb-user-chevron" style="font-size:0.68rem;color:var(--tb-ink-subtle);" aria-hidden="true"></i>
    </button>

    <div class="rt-tb-menu" data-tb-menu role="menu" style="min-width:248px;">
        <div class="rt-tb-menu-head">
            <div class="d-flex justify-content-between align-items-center gap-2">
                <div class="fw-semibold text-truncate" style="font-size:0.9rem;color:#0f172a;"><?= Helpers::e($cleanFullName) ?></div>
                <span class="badge rounded-pill text-uppercase" style="background:#eff6ff;color:#1d4ed8;font-size:0.66rem;"><?= Helpers::e($staff['role']) ?></span>
            </div>
            <div class="small text-muted text-truncate"><?= Helpers::e($staff['email']) ?></div>
            <div class="small text-muted mt-1">
                <i class="bi bi-building me-1" aria-hidden="true"></i><?= Helpers::e($staff['branch_name'] ?? 'All Branches') ?>
            </div>
        </div>

        <div class="rt-tb-menu-divider" role="separator"></div>

        <a class="rt-tb-menu-item" role="menuitem" href="<?= Helpers::e(Helpers::url('/settings')) ?>">
            <i class="bi bi-person-gear" aria-hidden="true"></i>
            <span>Account &amp; Tab Settings</span>
        </a>
        <button type="button" class="rt-tb-menu-item" role="menuitem" data-open-settings>
            <i class="bi bi-sliders" aria-hidden="true"></i>
            <span>Quick Theme &amp; Display</span>
        </button>
        <button type="button" class="rt-tb-menu-item" role="menuitem" data-start-tour>
            <i class="bi bi-compass" aria-hidden="true"></i>
            <span>Start Guided Tour</span>
        </button>
        <a class="rt-tb-menu-item" role="menuitem" href="<?= Helpers::e(Helpers::url('/guide')) ?>">
            <i class="bi bi-question-circle" aria-hidden="true"></i>
            <span>Help &amp; Guide</span>
        </a>

        <div class="rt-tb-menu-divider" role="separator"></div>

        <form method="POST"
              action="<?= Helpers::e(Helpers::url('/staff/logout')) ?>"
              class="m-0"
              data-confirm-title="Log out of RepairTrack?"
              data-confirm-text="You will need to sign in again to access your workspace."
              data-confirm-btn="Yes, log out"
              data-loading-text="Signing out…">
            <?= Csrf::field() ?>
            <button type="submit" class="rt-tb-menu-item is-danger" role="menuitem">
                <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                <span>Log out</span>
            </button>
        </form>
    </div>
</div>
