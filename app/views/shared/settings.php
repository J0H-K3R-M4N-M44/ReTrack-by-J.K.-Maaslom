<?php
use App\Core\Csrf;
use App\Core\Helpers;

$hiddenSet = array_flip($prefs['hidden_tabs'] ?? []);
$accents = [
    ''        => 'Theme Default',
    '#2563eb' => 'Cobalt',
    '#0d9488' => 'Teal',
    '#4f46e5' => 'Indigo',
    '#059669' => 'Emerald',
    '#d97706' => 'Amber',
    '#e11d48' => 'Rose',
];
?>
<div class="card mb-3">
    <div class="card-body py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <ul class="nav nav-pills gap-1" id="rtSettingsTabs" aria-label="Account settings sections">
            <li class="nav-item">
                <a id="rtSettingsProfileLink" class="nav-link py-1 px-3 <?= $activeTab === 'profile' ? 'active' : '' ?>"
                   href="<?= Helpers::e(Helpers::url('/settings?tab=profile')) ?>">
                    <i class="bi bi-person me-1"></i>Profile &amp; Contact
                </a>
            </li>
            <li class="nav-item">
                <a id="rtSettingsSecurityLink" class="nav-link py-1 px-3 <?= $activeTab === 'security' ? 'active' : '' ?>"
                   href="<?= Helpers::e(Helpers::url('/settings?tab=security')) ?>">
                    <i class="bi bi-shield-lock me-1"></i>Security &amp; Password
                </a>
            </li>
            <li class="nav-item">
                <a id="rtSettingsWorkspaceLink" class="nav-link py-1 px-3 <?= $activeTab === 'tabs' ? 'active' : '' ?>"
                   href="<?= Helpers::e(Helpers::url('/settings?tab=tabs')) ?>">
                    <i class="bi bi-layout-text-sidebar me-1"></i>Customize Tabs &amp; Workspace
                </a>
            </li>
        </ul>
    </div>
</div>

<!-- TAB 1: PROFILE & CONTACT -->
<div id="rtSettingsContent">
<?php if ($activeTab === 'profile'): ?>
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-person-badge me-2 text-primary"></i>Account Profile
            </div>
            <div class="card-body">
                <form method="POST" action="<?= Helpers::e(Helpers::url('/settings/profile')) ?>" class="row g-3">
                    <?= Csrf::field() ?>
                    <div class="col-12">
                        <label class="form-label small fw-semibold" for="profName">Display Name *</label>
                        <input type="text" id="profName" name="full_name" class="form-control" required maxlength="120"
                               value="<?= Helpers::e($currentUser['full_name']) ?>">
                        <div class="form-text">Appears on your TopBar avatar menu, tickets, and progress notes.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold" for="profEmail">Email Address *</label>
                        <input type="email" id="profEmail" name="email" class="form-control" required maxlength="150"
                               value="<?= Helpers::e($currentUser['email']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold" for="profPhone">Contact Number</label>
                        <input type="text" id="profPhone" name="contact_number" class="form-control" maxlength="30"
                               placeholder="09XXXXXXXXX"
                               value="<?= Helpers::e($currentUser['contact_number'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Role</label>
                        <input type="text" class="form-control bg-light text-uppercase" value="<?= Helpers::e($currentUser['role']) ?>" disabled>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Assigned Branch</label>
                        <input type="text" class="form-control bg-light"
                               value="<?= Helpers::e($currentUser['branch_name'] ?? 'All Branches (HQ)') ?>" disabled>
                    </div>
                    <div class="col-12 text-end">
                        <button type="submit" class="btn btn-primary fw-semibold">
                            <i class="bi bi-check2 me-1"></i>Save Profile
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-patch-check me-2 text-primary"></i>Contact Verification
            </div>
            <div class="card-body d-flex flex-column gap-3">
                <p class="small text-muted mb-0">
                    Verify your email or phone number via 6-digit OTP so system alerts and approvals reach you cleanly. Changing email or phone resets its verification badge.
                </p>

                <div class="p-3 rounded-3 border bg-light">
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                        <div class="small text-truncate">
                            <i class="bi bi-envelope me-1 text-muted"></i><?= Helpers::e($currentUser['email']) ?>
                        </div>
                        <?php if (!empty($currentUser['email_verified_at'])): ?>
                            <span class="badge rounded-pill bg-success-subtle text-success"><i class="bi bi-check-circle-fill me-1"></i>Verified</span>
                        <?php else: ?>
                            <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2"
                                    data-verify-channel="email"
                                    data-verify-value="<?= Helpers::e($currentUser['email']) ?>">Verify Email</button>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($currentUser['contact_number'])): ?>
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <div class="small font-monospace">
                                <i class="bi bi-telephone me-1 text-muted"></i><?= Helpers::e($currentUser['contact_number']) ?>
                            </div>
                            <?php if (!empty($currentUser['phone_verified_at'])): ?>
                                <span class="badge rounded-pill bg-success-subtle text-success"><i class="bi bi-check-circle-fill me-1"></i>Verified</span>
                            <?php else: ?>
                                <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2"
                                        data-verify-channel="phone"
                                        data-verify-value="<?= Helpers::e($currentUser['contact_number']) ?>">Verify Phone</button>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="small text-muted">Add a contact number on the left to enable SMS verification.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- TAB 2: SECURITY & PASSWORD -->
<?php if ($activeTab === 'security'): ?>
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-key me-2 text-primary"></i>Change Password
            </div>
            <div class="card-body">
                <form method="POST"
                      action="<?= Helpers::e(Helpers::url('/settings/password')) ?>"
                      class="row g-3"
                      data-confirm-title="Change your password?"
                      data-confirm-text="Your session ID will be regenerated immediately."
                      data-confirm-btn="Yes, update password"
                      data-loading-text="Updating password…">
                    <?= Csrf::field() ?>
                    <div class="col-12">
                        <label class="form-label small fw-semibold" for="curPw">Current Password *</label>
                        <input type="password" id="curPw" name="current_password" class="form-control" required autocomplete="current-password">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold" for="newPw">New Password *</label>
                        <input type="password" id="newPw" name="new_password" class="form-control" required minlength="8" autocomplete="new-password">
                        <div class="form-text">Minimum 8 characters. Avoid using demo passwords on online servers.</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold" for="confPw">Confirm New Password *</label>
                        <input type="password" id="confPw" name="confirm_password" class="form-control" required minlength="8" autocomplete="new-password">
                    </div>
                    <div class="col-12 text-end">
                        <button type="submit" class="btn btn-primary fw-semibold">
                            <i class="bi bi-shield-check me-1"></i>Update Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- TAB 3: CUSTOMIZE NAVIGATION TABS & WORKSPACE -->
<?php if ($activeTab === 'tabs'): ?>
    <div class="row g-3">
        <form class="col-lg-6" method="POST" action="<?= Helpers::e(Helpers::url('/settings/preferences')) ?>" id="tabPrefsForm">
            <?= Csrf::field() ?>
            <input type="hidden" name="tabs_panel_present" value="1">
            <div class="card h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-semibold"><i class="bi bi-list-check me-2 text-primary"></i>Navigation Tabs (TopBar &amp; Mobile)</span>
                    <button type="submit" name="reset_tabs" value="1" class="btn btn-sm btn-outline-secondary py-0 px-2">Reset Default</button>
                </div>
                <div class="card-body">
                    <p class="small text-muted mb-3">
                        Show, hide, or reorder any navigation tab for your role — including your Primary Home Tab. The RepairTrack logo and User Menu always let you return home.
                    </p>
                    <div id="rtAllTabsHiddenHint" class="alert alert-info py-2 px-3 small mb-2 <?= count(array_filter($permittedTabs, fn($t) => !isset($hiddenSet[$t['href']]))) === 0 ? '' : 'd-none' ?>">
                        <i class="bi bi-info-circle me-1"></i>
                        All navigation tabs are currently hidden. You will still see a <strong>Tabs Hidden · Customize</strong> link in the top bar alongside the RepairTrack logo and User Menu.
                    </div>
                    <div id="rtTabCustomList" class="d-flex flex-column gap-2">
                        <?php foreach ($permittedTabs as $idx => $tItem): ?>
                            <?php $isVisible = !isset($hiddenSet[$tItem['href']]); ?>
                            <div class="d-flex align-items-center justify-content-between gap-2 p-2 rounded-3 border bg-light rt-tab-sort-row">
                                <div class="form-check m-0 d-flex align-items-center gap-2">
                                    <input class="form-check-input"
                                           type="checkbox"
                                           name="visible_tabs[]"
                                           value="<?= Helpers::e($tItem['href']) ?>"
                                           id="tabChk_<?= $idx ?>"
                                           <?= $isVisible ? 'checked' : '' ?>>
                                    <label class="form-check-label small fw-semibold d-flex align-items-center gap-2" for="tabChk_<?= $idx ?>">
                                        <i class="bi <?= Helpers::e($tItem['icon']) ?> text-primary"></i>
                                        <span><?= Helpers::e($tItem['label']) ?></span>
                                        <span class="font-monospace text-muted fw-normal" style="font-size:0.72rem;"><?= Helpers::e($tItem['href']) ?></span>
                                    </label>
                                    <input type="hidden" name="tab_order[]" value="<?= Helpers::e($tItem['href']) ?>">
                                </div>
                                <div class="btn-group btn-group-sm" role="group" aria-label="Reorder tab">
                                    <button type="button" class="btn btn-outline-secondary py-0 px-2 rt-move-up" title="Move up"><i class="bi bi-chevron-up"></i></button>
                                    <button type="button" class="btn btn-outline-secondary py-0 px-2 rt-move-down" title="Move down"><i class="bi bi-chevron-down"></i></button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="text-end mt-3">
                        <button type="submit" class="btn btn-primary fw-semibold">Save Tabs</button>
                    </div>
                </div>
            </div>
        </form>

        <form class="col-lg-6" method="POST" action="<?= Helpers::e(Helpers::url('/settings/preferences')) ?>">
            <?= Csrf::field() ?>
            <div class="card h-100">
                <div class="card-header bg-white fw-semibold">
                    <i class="bi bi-palette me-2 text-primary"></i>Workspace &amp; Display Defaults
                </div>
                <div class="card-body row g-3">
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold" for="wsTheme">Theme Palette</label>
                        <select name="theme" id="wsTheme" class="form-select form-select-sm">
                            <?php foreach (['system' => 'System Default', 'slate' => 'Slate (Light)', 'linen' => 'Linen (Warm Light)', 'tide' => 'Tide (Dark Navy)', 'ember' => 'Ember (Warm Dark)', 'forest' => 'Forest (Botanical Dark)'] as $tv => $tl): ?>
                                <option value="<?= $tv ?>" <?= ($prefs['theme'] ?? 'system') === $tv ? 'selected' : '' ?>><?= Helpers::e($tl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold" for="wsAccent">Accent Color</label>
                        <select name="accent" id="wsAccent" class="form-select form-select-sm">
                            <?php if (!array_key_exists($prefs['accent'], $accents)): ?>
                                <option value="<?= Helpers::e($prefs['accent']) ?>" selected>Custom accent</option>
                            <?php endif; ?>
                            <?php foreach ($accents as $av => $al): ?>
                                <option value="<?= Helpers::e($av) ?>" <?= ($prefs['accent'] ?? '') === $av ? 'selected' : '' ?>><?= Helpers::e($al) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold" for="wsDensity">UI Density</label>
                        <select name="density" id="wsDensity" class="form-select form-select-sm">
                            <option value="comfortable" <?= ($prefs['density'] ?? 'comfortable') === 'comfortable' ? 'selected' : '' ?>>Comfortable</option>
                            <option value="compact" <?= ($prefs['density'] ?? '') === 'compact' ? 'selected' : '' ?>>Compact</option>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold" for="wsTypography">Typography</label>
                        <select name="typography" id="wsTypography" class="form-select form-select-sm">
                            <?php foreach (['default' => 'RepairTrack Default', 'system' => 'System Sans', 'jakarta' => 'Plus Jakarta Sans'] as $font => $label): ?>
                                <option value="<?= $font ?>" <?= $prefs['typography'] === $font ? 'selected' : '' ?>><?= Helpers::e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold" for="wsView">Default Board View</label>
                        <select name="board_view" id="wsView" class="form-select form-select-sm">
                            <option value="kanban" <?= ($prefs['board_view'] ?? 'kanban') === 'kanban' ? 'selected' : '' ?>>Kanban Pipeline</option>
                            <option value="table" <?= ($prefs['board_view'] ?? '') === 'table' ? 'selected' : '' ?>>Table View</option>
                            <option value="list" <?= ($prefs['board_view'] ?? '') === 'list' ? 'selected' : '' ?>>Compact List</option>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold" for="wsSort">Default Ticket Sort</label>
                        <select name="board_sort" id="wsSort" class="form-select form-select-sm">
                            <option value="urgency" <?= ($prefs['board_sort'] ?? 'urgency') === 'urgency' ? 'selected' : '' ?>>Urgency &amp; Age</option>
                            <option value="oldest" <?= ($prefs['board_sort'] ?? '') === 'oldest' ? 'selected' : '' ?>>Oldest First</option>
                            <option value="newest" <?= ($prefs['board_sort'] ?? '') === 'newest' ? 'selected' : '' ?>>Newest First</option>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold" for="wsPageSize">Table Rows per Page</label>
                        <select name="page_size" id="wsPageSize" class="form-select form-select-sm">
                            <?php foreach ([8, 10, 25, 50] as $ps): ?>
                                <option value="<?= $ps ?>" <?= (int) ($prefs['page_size'] ?? 8) === $ps ? 'selected' : '' ?>><?= $ps ?> rows</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input type="hidden" name="mine_default" value="0">
                            <input class="form-check-input" type="checkbox" name="mine_default" id="wsMine" value="1" <?= !empty($prefs['mine_default']) ? 'checked' : '' ?>>
                            <label class="form-check-label small fw-medium" for="wsMine">
                                Default Status Board filter to "Mine" tickets only
                            </label>
                        </div>
                    </div>
                    <div class="col-12 text-end mt-auto">
                        <button type="submit" class="btn btn-primary fw-semibold">
                            <i class="bi bi-check2-circle me-1"></i>Save Workspace Settings
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>

<script>
(function() {
    const list = document.getElementById('rtTabCustomList');
    const emptyHint = document.getElementById('rtAllTabsHiddenHint');
    const syncEmptyHint = () => {
        if (!list || !emptyHint) return;
        const checked = list.querySelectorAll('input[name="visible_tabs[]"]:checked').length;
        emptyHint.classList.toggle('d-none', checked > 0);
    };
    if (list) {
        list.addEventListener('change', syncEmptyHint);
        syncEmptyHint();
        list.addEventListener('click', (e) => {
            const up = e.target.closest('.rt-move-up');
            const dn = e.target.closest('.rt-move-down');
            if (up) {
                const row = up.closest('.rt-tab-sort-row');
                if (row && row.previousElementSibling) list.insertBefore(row, row.previousElementSibling);
            } else if (dn) {
                const row = dn.closest('.rt-tab-sort-row');
                if (row && row.nextElementSibling) list.insertBefore(row.nextElementSibling, row);
            }
        });
    }

    // Sync saved workspace defaults to client localStorage when form submits
    document.getElementById('tabPrefsForm')?.addEventListener('submit', () => {
        try {
            const next = {
                theme: document.getElementById('wsTheme').value,
                accent: document.getElementById('wsAccent').value,
                density: document.getElementById('wsDensity').value,
                view: document.getElementById('wsView').value,
                sort: document.getElementById('wsSort').value,
                pageSize: parseInt(document.getElementById('wsPageSize').value, 10) || 8,
                mine: document.getElementById('wsMine').checked,
            };
            localStorage.setItem('rt_user_settings_v1', JSON.stringify(next));
        } catch {}
    });
})();
</script>
<?php endif; ?>

</div>
