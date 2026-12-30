<?php
// Presentation only: values and authorization are prepared by admin/settings.php.
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Shop settings | RepairTrack</title>
    <link rel="stylesheet" href="../css/base.css">
    <link rel="stylesheet" href="../css/dashboard.css">
    <link rel="stylesheet" href="../css/staff.css">
    <link rel="stylesheet" href="../css/workspace.css">
    <link rel="stylesheet" href="../css/workspace-design.css">
    <script src="../js/workspace-design.js" defer></script>
</head>
<body class="dashboard-body rt-layout">
<?php
$workspaceUser = $admin;
$currentSection = 'settings';
require __DIR__ . '/../workspace/navigation.php';
?>
<main id="rt-main" class="staff-page rt-content" tabindex="-1">
    <header class="staff-heading rt-page-head">
        <div>
            <p class="eyebrow">Administration · Commercial Configuration</p>
            <h1>Shop settings</h1>
            <p>Manage shop branding, estimate defaults, versioned intake terms, and the guided device catalog.</p>
        </div>
        <a class="secondary-btn" href="dashboard.php">Back to dashboard</a>
    </header>

    <nav class="settings-tabs" aria-label="Settings sections">
        <a href="settings.php?tab=shop" class="settings-tab" <?= $tab === 'shop' ? 'aria-current="page"' : '' ?>>
            Branding &amp; defaults
        </a>
        <a href="settings.php?tab=terms" class="settings-tab" <?= $tab === 'terms' ? 'aria-current="page"' : '' ?>>
            Intake terms <span class="settings-tab-count"><?= count($termsVersions) ?></span>
        </a>
        <a href="settings.php?tab=catalog" class="settings-tab" <?= $tab === 'catalog' ? 'aria-current="page"' : '' ?>>
            Device catalog <span class="settings-tab-count"><?= $catalogTotalAll ?></span>
        </a>
    </nav>

    <?php if ($notice): ?>
        <p role="status" class="staff-notice"><?= h($notice) ?></p>
    <?php endif; ?>

    <?php if ($errors): ?>
        <section class="dashboard-card" role="alert">
            <h2>Check the details below</h2>
            <?php foreach ($errors as $message): ?>
                <p class="field-error"><?= h($message) ?></p>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <?php if ($tab === 'shop'): ?>
        <section class="dashboard-card staff-editor" aria-labelledby="shop-branding-heading">
            <h2 id="shop-branding-heading">Shop branding &amp; operational defaults</h2>
            <p>Changes apply immediately to newly shared repair estimates and printable customer receipts.</p>
            <form method="post" action="settings.php?tab=shop" class="staff-form">
                <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                <input type="hidden" name="intent" value="save_shop_settings">

                <label>Shop display name
                    <input name="shop_name" required minlength="2" maxlength="120" value="<?= h($shopValues['shop_name']) ?>" placeholder="e.g. Apex Device Repair">
                </label>
                <label>Shop tagline (optional)
                    <input name="shop_tagline" maxlength="160" value="<?= h($shopValues['shop_tagline']) ?>" placeholder="e.g. Certified electronics repair &amp; diagnostics">
                </label>
                <label>Support email (optional)
                    <input name="support_email" type="email" maxlength="190" value="<?= h($shopValues['support_email']) ?>" placeholder="support@yourshop.com">
                </label>
                <label>Support phone (optional)
                    <input name="support_phone" maxlength="40" value="<?= h($shopValues['support_phone']) ?>" placeholder="+63 917 000 0000">
                </label>
                <label>Default currency
                    <select name="currency_code" required>
                        <?php foreach ($settingDefs['currency_code']['options'] as $code): ?>
                            <option value="<?= h($code) ?>" <?= $shopValues['currency_code'] === $code ? 'selected' : '' ?>><?= h($code) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Display timezone
                    <input name="display_timezone" required maxlength="64" list="settings-tz-list" value="<?= h($shopValues['display_timezone']) ?>" placeholder="Asia/Manila">
                    <datalist id="settings-tz-list">
                        <?php foreach ($commonTimezones as $tz): ?>
                            <option value="<?= h($tz) ?>"></option>
                        <?php endforeach; ?>
                    </datalist>
                </label>
                <label>Default estimate validity (days)
                    <input name="quote_expiry_days" type="number" min="1" max="90" step="1" required value="<?= h($shopValues['quote_expiry_days']) ?>">
                </label>
                <label class="staff-wide">Printable receipt footer note (optional)
                    <textarea name="receipt_footer" rows="3" maxlength="500" placeholder="Warranty notice, pickup hours, or unclaimed-device reminder shown on printed receipts."><?= h($shopValues['receipt_footer']) ?></textarea>
                </label>

                <div class="staff-actions staff-wide">
                    <button class="logout-btn" type="submit">Save shop settings</button>
                </div>
            </form>
        </section>

        <section class="dashboard-card" aria-labelledby="receipt-preview-heading">
            <h2 id="receipt-preview-heading">Receipt header &amp; footer preview</h2>
            <div class="settings-preview-box">
                <strong><?= h($shopValues['shop_name'] ?: 'RepairTrack') ?></strong>
                <?php if ($shopValues['shop_tagline'] !== ''): ?>
                    <p><?= h($shopValues['shop_tagline']) ?></p>
                <?php endif; ?>
                <?php
                $contactBits = array_filter([$shopValues['support_phone'], $shopValues['support_email']]);
                if ($contactBits !== []): ?>
                    <p class="settings-muted"><?= h(implode(' · ', $contactBits)) ?></p>
                <?php endif; ?>
                <p class="settings-muted">
                    Currency: <?= h($shopValues['currency_code']) ?> · Timezone: <?= h($shopValues['display_timezone']) ?> · Estimates valid for <?= h($shopValues['quote_expiry_days']) ?> day(s)
                </p>
                <?php if ($shopValues['receipt_footer'] !== ''): ?>
                    <hr class="settings-divider">
                    <p class="settings-footer-preview"><?= h($shopValues['receipt_footer']) ?></p>
                <?php endif; ?>
            </div>
        </section>

    <?php elseif ($tab === 'terms'): ?>
        <section class="dashboard-card staff-editor" aria-labelledby="terms-publish-heading">
            <h2 id="terms-publish-heading">Publish new intake terms version</h2>
            <p>Published terms are cryptographically hashed (SHA-256) and kept immutable so historical signed tickets always point to the exact text the customer accepted.</p>
            <form method="post" action="settings.php?tab=terms" class="staff-form">
                <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                <input type="hidden" name="intent" value="publish_terms">

                <label>Version code
                    <input name="version_code" required minlength="2" maxlength="40" pattern="[A-Za-z0-9][A-Za-z0-9._ -]{1,39}" value="<?= h($termsDraft['version_code']) ?>" placeholder="e.g. TERMS-2026-v2">
                </label>
                <label>Document title
                    <input name="title" required minlength="3" maxlength="160" value="<?= h($termsDraft['title']) ?>" placeholder="e.g. Standard Repair Intake Terms">
                </label>
                <label class="staff-wide">Terms &amp; conditions text
                    <textarea name="body_text" rows="6" required minlength="20" maxlength="20000" placeholder="Enter the complete terms shown to customers prior to signature at ticket issuance."><?= h($termsDraft['body_text']) ?></textarea>
                </label>
                <label class="staff-wide settings-check-row">
                    <input type="checkbox" name="make_active" value="1" <?= $termsDraft['make_active'] === '1' ? 'checked' : '' ?>>
                    <span>Set as the active default version for new ticket issuances immediately</span>
                </label>
                <div class="staff-actions staff-wide">
                    <button class="logout-btn" type="submit">Publish immutable version</button>
                </div>
            </form>
        </section>

        <section class="dashboard-card staff-directory" aria-labelledby="terms-history-heading">
            <h2 id="terms-history-heading">Published terms versions</h2>
            <p>Active terms are pre-filled on the intake issuance screen and presented to staff before customer signature.</p>
            <div class="staff-table-wrap" tabindex="0" aria-label="Published intake terms table">
                <table class="staff-table">
                    <thead>
                        <tr>
                            <th scope="col">Version</th>
                            <th scope="col">Title &amp; text</th>
                            <th scope="col">SHA-256</th>
                            <th scope="col">Tickets signed</th>
                            <th scope="col">Published</th>
                            <th scope="col">Status</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($termsVersions as $ver): $isActive = (int) $ver['is_active'] === 1; ?>
                        <tr>
                            <td data-label="Version"><span class="settings-mono"><?= h($ver['version_code']) ?></span></td>
                            <td data-label="Title &amp; text">
                                <strong><?= h($ver['title']) ?></strong>
                                <details class="settings-terms-disclosure">
                                    <summary>View text</summary>
                                    <p class="settings-terms-body"><?= h($ver['body_text']) ?></p>
                                </details>
                            </td>
                            <td data-label="SHA-256"><span class="settings-mono" title="<?= h($ver['body_sha256']) ?>"><?= h(substr((string) $ver['body_sha256'], 0, 12)) ?></span></td>
                            <td data-label="Tickets signed"><?= (int) $ver['ticket_count'] ?></td>
                            <td data-label="Published"><?= h($ver['published_at']) ?> UTC<br><small><?= h($ver['publisher_name'] ?: 'System') ?></small></td>
                            <td data-label="Status">
                                <span class="settings-status-dot <?= $isActive ? 'is-active' : 'is-inactive' ?>"></span>
                                <?= $isActive ? 'Active' : 'Archived' ?>
                            </td>
                            <td data-label="Action">
                                <?php if ($isActive): ?>
                                    <span class="settings-muted">Default</span>
                                <?php else: ?>
                                    <form method="post" action="settings.php?tab=terms" class="staff-actions">
                                        <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                                        <input type="hidden" name="intent" value="activate_terms">
                                        <input type="hidden" name="terms_version_id" value="<?= (int) $ver['terms_version_id'] ?>">
                                        <button class="secondary-btn" type="submit">Set active</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($termsVersions === []): ?>
                        <tr><td colspan="7">No intake terms versions have been published yet. Publish one above to pre-fill counter issuances.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

    <?php else: ?>
        <section class="dashboard-card staff-editor" aria-labelledby="catalog-add-heading">
            <h2 id="catalog-add-heading">Add device to autocomplete catalog</h2>
            <p>Active catalog entries immediately appear alongside branch history in the Front Desk intake make and model suggestions.</p>
            <form method="post" action="settings.php?tab=catalog" class="staff-form" data-catalog-add-form>
                <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                <input type="hidden" name="intent" value="add_catalog">

                <label>Device type
                    <select name="device_type" required data-catalog-type>
                        <option value="">Choose a type</option>
                        <?php foreach (intakeDeviceTypes() as $typeOption): ?>
                            <option value="<?= h($typeOption) ?>" <?= $catalogDraft['device_type'] === $typeOption ? 'selected' : '' ?>><?= h($typeOption) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label data-catalog-other-wrap>Other device type
                    <input name="device_other" maxlength="80" value="<?= h($catalogDraft['device_other']) ?>" data-catalog-other placeholder="Required only if Other is chosen">
                </label>
                <label>Brand / make
                    <input name="make" required maxlength="100" value="<?= h($catalogDraft['make']) ?>" placeholder="e.g. Apple, Samsung, Lenovo">
                </label>
                <label>Model
                    <input name="model" required maxlength="160" value="<?= h($catalogDraft['model']) ?>" placeholder="e.g. MacBook Air M3, Galaxy S24">
                </label>

                <div class="staff-actions staff-wide">
                    <button class="logout-btn" type="submit">Add to catalog</button>
                </div>
            </form>
        </section>

        <section class="dashboard-card staff-directory" aria-labelledby="catalog-list-heading">
            <h2 id="catalog-list-heading">Device catalog (<?= (int) $catalogData['total'] ?> matching)</h2>
            <form method="get" action="settings.php" class="staff-filters">
                <input type="hidden" name="tab" value="catalog">
                <label>Search brand or model
                    <input type="search" name="q" value="<?= h($catalogSearch) ?>" placeholder="Search make, model, or type">
                </label>
                <label>Device type
                    <select name="type">
                        <option value="">All types</option>
                        <?php foreach ($catalogData['types'] as $t): ?>
                            <option value="<?= h($t) ?>" <?= $catalogType === $t ? 'selected' : '' ?>><?= h($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Status
                    <select name="state">
                        <option value="all" <?= $catalogState === 'all' ? 'selected' : '' ?>>All entries</option>
                        <option value="active" <?= $catalogState === 'active' ? 'selected' : '' ?>>Active only</option>
                        <option value="inactive" <?= $catalogState === 'inactive' ? 'selected' : '' ?>>Inactive only</option>
                    </select>
                </label>
                <div class="staff-actions">
                    <button class="secondary-btn" type="submit">Filter</button>
                    <?php if ($catalogSearch !== '' || $catalogType !== '' || $catalogState !== 'all'): ?>
                        <a class="secondary-btn" href="settings.php?tab=catalog">Reset</a>
                    <?php endif; ?>
                </div>
            </form>

            <div class="staff-table-wrap" tabindex="0" aria-label="Device catalog table">
                <table class="staff-table">
                    <thead>
                        <tr>
                            <th scope="col">Device type</th>
                            <th scope="col">Brand / make</th>
                            <th scope="col">Model</th>
                            <th scope="col">Status</th>
                            <th scope="col">Updated</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($catalogData['rows'] as $row): $active = (int) $row['is_active'] === 1; ?>
                        <tr>
                            <td data-label="Device type"><?= h($row['device_type']) ?></td>
                            <td data-label="Brand / make"><strong><?= h($row['make']) ?></strong></td>
                            <td data-label="Model"><?= h($row['model']) ?></td>
                            <td data-label="Status">
                                <span class="settings-status-dot <?= $active ? 'is-active' : 'is-inactive' ?>"></span>
                                <?= $active ? 'Active' : 'Inactive' ?>
                            </td>
                            <td data-label="Updated"><?= h($row['updated_at']) ?> UTC</td>
                            <td data-label="Action">
                                <form method="post" action="settings.php?tab=catalog" class="staff-actions">
                                    <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                                    <input type="hidden" name="intent" value="toggle_catalog">
                                    <input type="hidden" name="catalog_id" value="<?= (int) $row['catalog_id'] ?>">
                                    <input type="hidden" name="active" value="<?= $active ? '0' : '1' ?>">
                                    <input type="hidden" name="return_q" value="<?= h($catalogSearch) ?>">
                                    <input type="hidden" name="return_type" value="<?= h($catalogType) ?>">
                                    <input type="hidden" name="return_state" value="<?= h($catalogState) ?>">
                                    <input type="hidden" name="return_page" value="<?= (int) $catalogData['page'] ?>">
                                    <button class="secondary-btn" type="submit"><?= $active ? 'Deactivate' : 'Reactivate' ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($catalogData['rows'] === []): ?>
                        <tr><td colspan="6">No device catalog entries match the current filter.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($catalogData['pages'] > 1): ?>
                <nav class="settings-pagination" aria-label="Device catalog pages">
                    <span>Page <?= (int) $catalogData['page'] ?> of <?= (int) $catalogData['pages'] ?></span>
                    <div class="staff-actions">
                        <?php if ($catalogData['page'] > 1): ?>
                            <a class="secondary-btn" href="<?= h($catalogRedirectUrl($catalogSearch, $catalogType, $catalogState, $catalogData['page'] - 1)) ?>">Previous</a>
                        <?php endif; ?>
                        <?php if ($catalogData['page'] < $catalogData['pages']): ?>
                            <a class="secondary-btn" href="<?= h($catalogRedirectUrl($catalogSearch, $catalogType, $catalogState, $catalogData['page'] + 1)) ?>">Next</a>
                        <?php endif; ?>
                    </div>
                </nav>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-catalog-add-form]');
    if (!form) return;
    const typeSelect = form.querySelector('[data-catalog-type]');
    const otherWrap = form.querySelector('[data-catalog-other-wrap]');
    const otherInput = form.querySelector('[data-catalog-other]');
    if (!typeSelect || !otherWrap || !otherInput) return;
    const syncOther = () => {
        const isOther = typeSelect.value === 'Other';
        otherWrap.hidden = !isOther;
        otherInput.disabled = !isOther;
        otherInput.required = isOther;
    };
    syncOther();
    typeSelect.addEventListener('change', syncOther);
});
</script>
</body>
</html>
