<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Branch management | RepairTrack</title>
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
$currentSection = 'branches';
require __DIR__ . '/../views/workspace/navigation.php';
?>
<main id="rt-main" class="staff-page rt-content" tabindex="-1">
    <header class="staff-heading rt-page-head">
        <div>
            <p class="eyebrow">Administration · Organization</p>
            <h1>Branch management</h1>
            <p>Create and maintain branch contact profiles. Active staff assignments or open repair tickets prevent branch deactivation.</p>
        </div>
        <a class="secondary-btn" href="dashboard.php">Back to dashboard</a>
    </header>
    <?php if ($notice): ?><p role="status" class="staff-notice"><?= h($notice) ?></p><?php endif; ?>
    <?php if ($errors): ?><section class="dashboard-card" role="alert"><h2>Check the branch details</h2>
        <?php foreach ($errors as $message): ?><p class="field-error"><?= h($message) ?></p><?php endforeach; ?>
    </section><?php endif; ?>
    <section class="dashboard-card staff-editor" aria-labelledby="branch-form-heading">
        <h2 id="branch-form-heading"><?= $review ? 'Review branch profile' : ($branchId ? 'Edit branch profile' : 'Add a branch') ?></h2>
        <?php if ($review): ?>
            <dl class="staff-review">
                <div><dt>Code</dt><dd><?= h($values['branch_code']) ?></dd></div>
                <div><dt>Name</dt><dd><?= h($values['branch_name']) ?></dd></div>
                <div><dt>Address</dt><dd><?= h($values['address'] ?: 'Not provided') ?></dd></div>
                <div><dt>Phone</dt><dd><?= h($values['phone'] ?: 'Not provided') ?></dd></div>
                <div><dt>Email</dt><dd><?= h($values['email'] ?: 'Not provided') ?></dd></div>
                <div><dt>Latitude</dt><dd><?= h($values['latitude'] ?: 'Not provided') ?></dd></div>
                <div><dt>Longitude</dt><dd><?= h($values['longitude'] ?: 'Not provided') ?></dd></div>
            </dl>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                <input type="hidden" name="form_key" value="<?= h($key) ?>">
                <div class="staff-actions">
                    <button class="secondary-btn" name="intent" value="edit">Edit details</button>
                    <button class="logout-btn" name="intent" value="confirm">Save branch profile</button>
                </div>
            </form>
        <?php else: ?>
            <form method="post" class="staff-form">
                <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                <input type="hidden" name="form_key" value="<?= h($key ?? '') ?>">
                <label>Branch code
                    <input name="branch_code" required minlength="2" maxlength="20" pattern="[A-Za-z0-9][A-Za-z0-9-]{1,19}" value="<?= h($values['branch_code']) ?>" placeholder="SOGOD">
                </label>
                <label>Branch name
                    <input name="branch_name" required maxlength="120" value="<?= h($values['branch_name']) ?>" placeholder="Sogod Service Center">
                </label>
                <label class="staff-wide">Address
                    <textarea name="address" rows="2" maxlength="1000"><?= h($values['address']) ?></textarea>
                </label>
                <label>Contact phone
                    <input name="phone" maxlength="40" value="<?= h($values['phone']) ?>">
                </label>
                <label>Contact email
                    <input name="email" type="email" maxlength="190" value="<?= h($values['email']) ?>">
                </label>
                <label>Latitude (optional)
                    <input name="latitude" type="number" min="-90" max="90" step="0.0000001" inputmode="decimal" value="<?= h($values['latitude']) ?>" placeholder="10."
                        aria-describedby="branch-coordinate-help">
                </label>
                <label>Longitude (optional)
                    <input name="longitude" type="number" min="-180" max="180" step="0.0000001" inputmode="decimal" value="<?= h($values['longitude']) ?>" placeholder="124."
                        aria-describedby="branch-coordinate-help">
                </label>
                <p id="branch-coordinate-help" class="staff-wide">Add coordinates from a verified branch location. Leave both blank if the exact location has not been confirmed.</p>
                <div class="staff-actions staff-wide">
                    <button class="logout-btn" name="intent" value="review">Review branch</button>
                    <?php if ($branchId): ?><a class="secondary-btn" href="branches.php">Cancel editing</a><?php endif; ?>
                </div>
            </form>
        <?php endif; ?>
    </section>
    <section class="dashboard-card staff-directory" aria-labelledby="branch-list-heading">
        <h2 id="branch-list-heading">Branches</h2>
        <p>Branch records are retained for historical tickets and audit records. Deactivation is blocked while open tickets or active staff assignments remain.</p>
        <div class="staff-table-wrap">
            <table class="staff-table">
                <thead><tr><th scope="col">Branch</th><th scope="col">Contact</th><th scope="col">Active staff</th><th scope="col">Open tickets</th><th scope="col">State</th><th scope="col">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($list as $row): $rowKey = $actionKeys[(int)$row['branch_id']]; ?>
                    <tr>
                        <td><strong><?= h($row['branch_name']) ?></strong><br><small><?= h($row['branch_code']) ?></small></td>
                        <td><?= h($row['address'] ?: 'No address') ?><br><?= h($row['phone'] ?: '') ?><br><?= h($row['email'] ?: '') ?><br><?= $row['latitude'] !== null && $row['longitude'] !== null ? h($row['latitude'] . ', ' . $row['longitude']) : 'Map location not set' ?></td>
                        <td><?= (int)$row['active_staff'] ?></td>
                        <td><?= (int)$row['open_tickets'] ?></td>
                        <td><?= (int)$row['is_active'] ? 'Active' : 'Inactive' ?></td>
                        <td>
                            <a class="secondary-btn" href="branches.php?id=<?= (int)$row['branch_id'] ?>">Edit</a>
                            <form method="post" class="staff-actions">
                                <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                                <input type="hidden" name="form_key" value="<?= h($rowKey) ?>">
                                <input type="hidden" name="active" value="<?= (int)$row['is_active'] ? '0' : '1' ?>">
                                <button class="secondary-btn" name="intent" value="toggle"><?= (int)$row['is_active'] ? 'Deactivate' : 'Reactivate' ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$list): ?><tr><td colspan="6">No branches have been configured.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
    <section class="dashboard-card" aria-labelledby="branch-map-heading">
        <h2 id="branch-map-heading">Branch map preview</h2>
        <p>Only branches with verified coordinates appear as map pins. Select a branch to open its Google Maps location.</p>
        <div class="staff-directory">
            <?php foreach ($list as $row): ?>
                <?php if ($row['latitude'] !== null && $row['longitude'] !== null): ?>
                    <?php $mapQuery = rawurlencode($row['latitude'] . ',' . $row['longitude']); ?>
                    <article class="dashboard-card">
                        <h3><?= h($row['branch_name']) ?> <small><?= h($row['branch_code']) ?></small></h3>
                        <p><?= h($row['address'] ?: 'Address not provided') ?></p>
                        <a class="secondary-btn" href="https://www.google.com/maps/search/?api=1&amp;query=<?= $mapQuery ?>" target="_blank" rel="noopener noreferrer">Open in Google Maps</a>
                        <iframe
                            title="Google Maps preview for <?= h($row['branch_name']) ?>"
                            src="https://www.google.com/maps?q=<?= $mapQuery ?>&amp;output=embed"
                            width="100%" height="260" loading="lazy"
                            referrerpolicy="no-referrer"
                            style="border:0;border-radius:12px;margin-top:12px"
                            allowfullscreen></iframe>
                    </article>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php if (!array_filter($list, static fn(array $row): bool => $row['latitude'] !== null && $row['longitude'] !== null)): ?>
            <p>No verified map coordinates yet. Add coordinates to a branch profile to show its map preview.</p>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
