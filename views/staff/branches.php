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
    <link rel="stylesheet" href="../assets/css/leaflet.css">
    <script src="../assets/js/leaflet.js" defer></script>
    <script src="../js/leaflet-offline-map.js" defer></script>
    <script src="../js/workspace-design.js" defer></script>
</head>
<body class="dashboard-body rt-layout">
<?php
$workspaceUser = $admin;
$currentSection = 'branches';
require __DIR__ . '/../workspace/navigation.php';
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
    <?php if (!empty($managerActivationLink)): ?><section class="dashboard-card invitation" aria-labelledby="manager-invitation-heading"><h2 id="manager-invitation-heading">Initial Branch Manager invitation created</h2><p>Share this one-time activation link privately with the appointed manager. It expires in 24 hours. The manager account remains inactive until they choose a password.</p><label for="branch-manager-activation-link">Private activation link</label><input id="branch-manager-activation-link" readonly value="<?= h($managerActivationLink) ?>"><div class="staff-actions"><button class="secondary-btn" type="button" data-copy-link>Copy link</button><span data-copy-status role="status"></span></div></section><?php endif; ?>
    <?php if ($errors): ?><section class="dashboard-card" role="alert"><h2>Check the branch details</h2>
        <?php foreach ($errors as $message): ?><p class="field-error"><?= h($message) ?></p><?php endforeach; ?>
    </section><?php endif; ?>
    <section class="dashboard-card staff-editor" aria-labelledby="branch-form-heading">
        <h2 id="branch-form-heading"><?= $review ? 'Review branch setup' : ($branchId ? 'Edit branch profile' : 'Create branch and appoint manager') ?></h2>
        <?php if ($review): ?>
            <dl class="staff-review">
                <div><dt>Code</dt><dd><?= h($values['branch_code']) ?></dd></div>
                <div><dt>Name</dt><dd><?= h($values['branch_name']) ?></dd></div>
                <div><dt>Address</dt><dd><?= h($values['address'] ?: 'Not provided') ?></dd></div>
                <div><dt>Phone</dt><dd><?= h($values['phone'] ?: 'Not provided') ?></dd></div>
                <div><dt>Email</dt><dd><?= h($values['email'] ?: 'Not provided') ?></dd></div>
                <div><dt>Latitude</dt><dd><?= h($values['latitude'] ?: 'Not provided') ?></dd></div>
                <div><dt>Longitude</dt><dd><?= h($values['longitude'] ?: 'Not provided') ?></dd></div>
                <?php if (!$branchId): ?><div><dt>Initial Branch Manager</dt><dd><?= h($managerValues['full_name'] ?? '') ?> · <?= h($managerValues['email'] ?? '') ?></dd></div><?php endif; ?>
            </dl>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                <input type="hidden" name="form_key" value="<?= h($key) ?>">
                <div class="staff-actions">
                    <button class="secondary-btn" name="intent" value="edit">Edit details</button>
                    <button class="logout-btn" name="intent" value="confirm"><?= $branchId ? 'Save branch profile' : 'Create branch and appoint manager' ?></button>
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
                <?php if (!$branchId): ?>
                    <h3 class="staff-wide">Initial Branch Manager</h3>
                    <p class="staff-wide">The Super Admin appoints one manager during branch creation. The manager receives a one-time activation link after the branch is saved.</p>
                    <label>Manager full name<input name="manager_full_name" required maxlength="160" autocomplete="name" value="<?= h($managerValues['full_name'] ?? '') ?>"></label>
                    <label>Manager email<input name="manager_email" type="email" required maxlength="190" autocomplete="email" value="<?= h($managerValues['email'] ?? '') ?>"></label>
                <?php endif; ?>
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
        <div class="staff-table-wrap" tabindex="0" aria-label="Branch directory, scroll horizontally on small screens" style="max-width:100%; overflow-x:auto; overflow-y:hidden">
            <table class="staff-table">
                <thead><tr><th scope="col">Branch</th><th scope="col">Branch Manager</th><th scope="col">Contact</th><th scope="col">Active staff</th><th scope="col">Open tickets</th><th scope="col">State</th><th scope="col">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($list as $row): $rowKey = $actionKeys[(int)$row['branch_id']]; ?>
                    <tr>
                        <td data-label="Branch"><strong><?= h($row['branch_name']) ?></strong><br><small><?= h($row['branch_code']) ?></small></td>
                        <td data-label="Branch Manager"><?php if (!empty($row['branch_manager_name'])): ?><strong><?= h($row['branch_manager_name']) ?></strong><br><small><?= h($row['branch_manager_email']) ?></small><br><small><?= (int) $row['branch_manager_active'] ? 'Active' : 'Pending activation / inactive' ?></small><?php else: ?>Not appointed<?php endif; ?></td>
                        <td data-label="Contact and map"><?= h($row['address'] ?: 'No address') ?><br><?= h($row['phone'] ?: '') ?><br><?= h($row['email'] ?: '') ?><br><?= $row['latitude'] !== null && $row['longitude'] !== null ? h($row['latitude'] . ', ' . $row['longitude']) : 'Map location not set' ?></td>
                        <td data-label="Active staff"><?= (int)$row['active_staff'] ?></td>
                        <td data-label="Open tickets"><?= (int)$row['open_tickets'] ?></td>
                        <td data-label="State"><?= (int)$row['is_active'] ? 'Active' : 'Inactive' ?></td>
                        <td data-label="Actions">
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
                <?php if (!$list): ?><tr><td colspan="7">No branches have been configured.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
    <?php
    $mappedBranches = array_values(array_filter($list, static fn(array $row): bool => $row['latitude'] !== null && $row['longitude'] !== null));
    $mapData = array_map(static fn(array $row): array => [
        'name' => (string)$row['branch_name'],
        'code' => (string)$row['branch_code'],
        'address' => (string)($row['address'] ?? ''),
        'latitude' => (float)$row['latitude'],
        'longitude' => (float)$row['longitude'],
        'active' => (int)$row['is_active'] === 1,
        'url' => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($row['latitude'] . ',' . $row['longitude']),
    ], $mappedBranches);
    ?>
    <section class="dashboard-card branch-map-section" aria-labelledby="branch-map-heading">
        <h2 id="branch-map-heading">Branch map</h2>
        <p>All branches with verified coordinates appear together on an interactive map. Select a marker for branch details, or open directions in Google Maps.</p>
        <?php if ($mappedBranches): ?>
            <div id="branch-shared-map" class="branch-shared-map" role="region"
                 aria-label="Interactive map of repair branches"
                 data-api-key="<?= h($googleMapsApiKey) ?>"
                 data-branch-count="<?= count($mappedBranches) ?>">
                <p class="branch-map-fallback" role="status">Google Maps is not configured. Use the branch links below to open locations and directions.</p>
            </div>
            <ul class="branch-map-list" aria-label="Mapped branches">
                <?php foreach ($mappedBranches as $row): ?>
                    <?php $mapQuery = rawurlencode($row['latitude'] . ',' . $row['longitude']); ?>
                    <li>
                        <div><strong><?= h($row['branch_name']) ?></strong> <small><?= h($row['branch_code']) ?></small>
                            <span><?= h($row['address'] ?: 'Address not provided') ?></span>
                        </div>
                        <a class="secondary-btn" href="https://www.google.com/maps/dir/?api=1&amp;destination=<?= $mapQuery ?>" target="_blank" rel="noopener noreferrer">Get directions</a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <script type="application/json" id="branch-map-data"><?= json_encode($mapData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?></script>
            <script>
            document.addEventListener('DOMContentLoaded', () => {
                const element = document.getElementById('branch-shared-map');
                const dataElement = document.getElementById('branch-map-data');
                if (!element || !dataElement || !window.RepairTrackMap || !window.L) return;

                const branches = JSON.parse(dataElement.textContent);
                const center = branches.length
                    ? [branches[0].latitude, branches[0].longitude]
                    : [10.3869, 124.9830];
                const inst = window.RepairTrackMap.createMap(element, {
                    center,
                    zoom: 14,
                    tilesEndpoint: '../api/tiles.php',
                });
                if (!inst) return;

                const bounds = L.latLngBounds();
                branches.forEach((branch) => {
                    const pos = [branch.latitude, branch.longitude];
                    bounds.extend(pos);
                    L.marker(pos, {
                        icon: window.RepairTrackMap.createPin(branch.active ? 'branch' : 'inactive', branch.code),
                    })
                        .addTo(inst.map)
                        .bindPopup(window.RepairTrackMap.createPopup(
                            `${branch.name} (${branch.code})`,
                            [branch.address || 'Address not provided', branch.active ? 'Active branch' : 'Inactive branch'],
                        ));
                });

                if (branches.length > 1) {
                    inst.map.fitBounds(bounds, { padding: [40, 40], maxZoom: 15 });
                }

                // Allow clicking the map to fill latitude/longitude inputs when editing/adding a branch.
                const latInput = document.querySelector('input[name="latitude"]');
                const lngInput = document.querySelector('input[name="longitude"]');
                if (latInput && lngInput) {
                    inst.map.on('click', (e) => {
                        latInput.value = e.latlng.lat.toFixed(7);
                        lngInput.value = e.latlng.lng.toFixed(7);
                    });
                }
            });
            </script>
        <?php else: ?>
            <p>No verified map coordinates yet. Add coordinates to a branch profile to show it on the shared map.</p>
        <?php endif; ?>
    </section>
</main>
<script>
document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-copy-link]');
    if (!button) return;
    const input = document.getElementById('branch-manager-activation-link');
    const status = document.querySelector('[data-copy-status]');
    if (!input || !status) return;
    try {
        await navigator.clipboard.writeText(input.value);
        status.textContent = 'Activation link copied.';
    } catch {
        input.focus();
        input.select();
        status.textContent = 'Select and copy the activation link manually.';
    }
});
</script>
</body>
</html>
