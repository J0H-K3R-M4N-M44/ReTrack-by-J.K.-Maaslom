<?php
/**
 * Global User Settings Modal (opened from UserMenu -> Settings or MobileDrawer -> Settings)
 * Manages Theme, Default Board View, Ticket Sort, Table Page Size, "Mine" default,
 * plus Staff Email & Phone OTP Verification.
 */
use App\Core\Database;
use App\Core\Helpers;

$staffVerifyRow = null;
if (!empty($staff['id'])) {
    try {
        $stV = Database::getConnection()->prepare('SELECT email, contact_number, email_verified_at, phone_verified_at FROM users WHERE id = :id LIMIT 1');
        $stV->execute(['id' => (int) $staff['id']]);
        $staffVerifyRow = $stV->fetch() ?: null;
    } catch (\Throwable $e) {
        $staffVerifyRow = null;
    }
}
?>
<div class="modal fade" id="rtSettingsModal" tabindex="-1" aria-labelledby="rtSettingsTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" id="rtSettingsForm">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="rtSettingsTitle">
                    <i class="bi bi-sliders me-2 text-primary"></i>Workspace Settings
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close settings"></button>
            </div>
            <div class="modal-body d-flex flex-column gap-3">
                <?php if ($staffVerifyRow): ?>
                    <div class="p-2 px-3 rounded-3 bg-light border">
                        <div class="small fw-semibold text-muted text-uppercase mb-2" style="font-size:0.7rem;">Contact Verification</div>
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                            <div class="small text-truncate">
                                <i class="bi bi-envelope me-1 text-muted"></i><?= Helpers::e($staffVerifyRow['email']) ?>
                            </div>
                            <?php if (!empty($staffVerifyRow['email_verified_at'])): ?>
                                <span class="badge rounded-pill bg-success-subtle text-success"><i class="bi bi-check-circle-fill me-1"></i>Verified</span>
                            <?php else: ?>
                                <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" data-verify-channel="email" data-verify-value="<?= Helpers::e($staffVerifyRow['email']) ?>">Verify</button>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($staffVerifyRow['contact_number'])): ?>
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <div class="small font-monospace">
                                    <i class="bi bi-telephone me-1 text-muted"></i><?= Helpers::e($staffVerifyRow['contact_number']) ?>
                                </div>
                                <?php if (!empty($staffVerifyRow['phone_verified_at'])): ?>
                                    <span class="badge rounded-pill bg-success-subtle text-success"><i class="bi bi-check-circle-fill me-1"></i>Verified</span>
                                <?php else: ?>
                                    <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" data-verify-channel="phone" data-verify-value="<?= Helpers::e($staffVerifyRow['contact_number']) ?>">Verify</button>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <div>
                    <label class="form-label">Theme Palette</label>
                    <input type="hidden" id="pref_theme" name="theme" value="system">
                    <div class="rt-theme-grid" id="rtThemeGrid">
                        <button type="button" class="rt-theme-option" data-theme-pick="system"><span class="rt-swatch" style="background:#64748b;"></span>System</button>
                        <button type="button" class="rt-theme-option" data-theme-pick="slate"><span class="rt-swatch" style="background:#f8fafc;"></span>Slate</button>
                        <button type="button" class="rt-theme-option" data-theme-pick="linen"><span class="rt-swatch" style="background:#f3ece0;"></span>Linen</button>
                        <button type="button" class="rt-theme-option" data-theme-pick="tide"><span class="rt-swatch" style="background:#0b1120;"></span>Tide</button>
                        <button type="button" class="rt-theme-option" data-theme-pick="ember"><span class="rt-swatch" style="background:#2b231e;"></span>Ember</button>
                        <button type="button" class="rt-theme-option" data-theme-pick="forest"><span class="rt-swatch" style="background:#13221c;"></span>Forest</button>
                    </div>
                </div>

                <div class="row g-2 align-items-center">
                    <div class="col-7">
                        <label class="form-label">Accent Color</label>
                        <input type="hidden" id="pref_accent" name="accent" value="">
                        <div class="rt-accent-row" id="rtAccentRow">
                            <button type="button" class="rt-accent-dot" data-accent-pick="" title="Theme Default" style="background:#64748b;"></button>
                            <button type="button" class="rt-accent-dot" data-accent-pick="#2563eb" title="Cobalt" style="background:#2563eb;"></button>
                            <button type="button" class="rt-accent-dot" data-accent-pick="#0d9488" title="Teal" style="background:#0d9488;"></button>
                            <button type="button" class="rt-accent-dot" data-accent-pick="#4f46e5" title="Indigo" style="background:#4f46e5;"></button>
                            <button type="button" class="rt-accent-dot" data-accent-pick="#059669" title="Emerald" style="background:#059669;"></button>
                            <button type="button" class="rt-accent-dot" data-accent-pick="#d97706" title="Amber" style="background:#d97706;"></button>
                            <button type="button" class="rt-accent-dot" data-accent-pick="#e11d48" title="Rose" style="background:#e11d48;"></button>
                        </div>
                    </div>
                    <div class="col-5">
                        <label class="form-label" for="pref_density">UI Density</label>
                        <select id="pref_density" name="density" class="form-select form-select-sm">
                            <option value="comfortable">Comfortable</option>
                            <option value="compact">Compact</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="form-label" for="pref_typography">Typography</label>
                    <select id="pref_typography" name="typography" class="form-select form-select-sm">
                        <option value="default">RepairTrack Default</option>
                        <option value="system">System Sans</option>
                        <option value="jakarta">Plus Jakarta Sans</option>
                    </select>
                </div>

                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label" for="pref_board_view">Default Board View</label>
                        <select id="pref_board_view" name="board_view" class="form-select form-select-sm">
                            <option value="kanban">Kanban Pipeline</option>
                            <option value="table">Table View</option>
                            <option value="list">Compact List</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="pref_board_sort">Default Ticket Sort</label>
                        <select id="pref_board_sort" name="board_sort" class="form-select form-select-sm">
                            <option value="urgency">Urgency & Age</option>
                            <option value="oldest">Oldest First</option>
                            <option value="newest">Newest First</option>
                        </select>
                    </div>
                </div>

                <div class="row g-2 align-items-center">
                    <div class="col-6">
                        <label class="form-label" for="pref_page_size">Table Rows per Page</label>
                        <select id="pref_page_size" name="page_size" class="form-select form-select-sm">
                            <option value="8">8 rows (compact fit)</option>
                            <option value="10">10 rows</option>
                            <option value="25">25 rows</option>
                            <option value="50">50 rows</option>
                        </select>
                    </div>
                    <div class="col-6 pt-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="pref_mine_default" name="mine_default">
                            <label class="form-check-label small fw-medium" for="pref_mine_default">
                                Show "Mine" tickets by default
                            </label>
                        </div>
                    </div>
                </div>
                <p id="rtSettingsError" class="text-danger small mb-0" role="alert" tabindex="-1" hidden>
                    Could not confirm the save. Try again or reload to check your saved settings.
                </p>
            </div>
            <div class="modal-footer d-flex justify-content-between align-items-center">
                <a href="<?= Helpers::e(Helpers::url('/settings?tab=tabs')) ?>" class="small text-decoration-none fw-medium">
                    <i class="bi bi-person-gear me-1"></i>Profile, Password &amp; Tabs &rarr;
                </a>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-semibold">Save Settings</button>
                </div>
            </div>
        </form>
    </div>
</div>
