<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/delivery/repository.php';
require_once __DIR__ . '/../app/intake/repository.php';
startAppSession();
$user = requireAccount();
if (!deliveryCanManage($user) &&
    !rtRoleHasCapability((string) $user['role'], 'delivery.assigned.view') &&
    !rtRoleHasCapability((string) $user['role'], 'delivery.remittance.receive') &&
    !rtRoleHasCapability((string) $user['role'], 'delivery.remittance.review')) {
    unavailablePage('Your role cannot access delivery operations.', 403);
}
header('Cache-Control: no-store, private');

$pdo = getPDO();
$error = '';
$notice = $_SESSION['delivery_notice'] ?? '';
unset($_SESSION['delivery_notice']);

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfIsValid(requestText($_POST, 'csrf_token'))) {
            unavailablePage('The delivery form expired. Reopen the page and try again.', 403);
        }
        $action = requestText($_POST, 'action');
        if ($action === 'assign') {
            if (requestText($_POST, 'confirm') !== 'yes') {
                throw new DomainException('Confirm that the destination and contact were verified with the customer.');
            }
            deliveryAssignRun(
                $pdo, (int) $user['user_id'], (int) requestText($_POST, 'ticket_id'),
                (int) requestText($_POST, 'courier_id'), requestText($_POST, 'address'),
                requestText($_POST, 'recipient'), requestText($_POST, 'phone'),
                requestText($_POST, 'delivery_note'),
            );
            $_SESSION['delivery_notice'] = 'Delivery run assigned. The courier can now review the private manifest.';
        } elseif ($action === 'reassign') {
            deliveryReassignRun($pdo, (int) $user['user_id'], (int) requestText($_POST, 'run_id'),
                (int) requestText($_POST, 'courier_id'));
            $_SESSION['delivery_notice'] = 'Courier assignment updated. The previous courier no longer has access to this run.';
        } elseif ($action === 'cancel-assigned') {
            deliveryCancelAssignedRun($pdo, (int) $user['user_id'], (int) requestText($_POST, 'run_id'),
                requestText($_POST, 'reason'), requestText($_POST, 'confirm') === 'yes');
            $_SESSION['delivery_notice'] = 'Undispatched delivery assignment cancelled. Devices remain at the branch.';
        } elseif ($action === 'dispatch') {
            deliveryDispatchRun($pdo, (int) $user['user_id'], (int) requestText($_POST, 'run_id'));
            $_SESSION['delivery_notice'] = 'Delivery run dispatched.';
        } elseif ($action === 'return') {
            deliveryReturnRun($pdo, (int) $user['user_id'], (int) requestText($_POST, 'run_id'),
                (int) requestText($_POST, 'location_id'), requestText($_POST, 'reason'),
                requestText($_POST, 'confirm') === 'yes');
            $_SESSION['delivery_notice'] = 'Physical return to the branch recorded. The bill remains unpaid.';
        } elseif ($action === 'remit') {
            deliveryReceiveRemittance($pdo, (int) $user['user_id'], (int) requestText($_POST, 'run_id'),
                requestText($_POST, 'counted_amount'), requestText($_POST, 'variance_reason'));
            $_SESSION['delivery_notice'] = 'Courier cash counted and independently received.';
        } elseif ($action === 'review-remittance') {
            deliveryReviewRemittance($pdo, (int) $user['user_id'], (int) requestText($_POST, 'run_id'),
                requestText($_POST, 'review_note'));
            $_SESSION['delivery_notice'] = 'Courier cash remittance review recorded.';
        } elseif ($action === 'resolve-remittance') {
            deliveryResolveRemittance($pdo, (int) $user['user_id'], (int) requestText($_POST, 'run_id'),
                requestText($_POST, 'decision'), requestText($_POST, 'decision_note'));
            $_SESSION['delivery_notice'] = 'Courier cash discrepancy decision recorded. No ledger amount was changed.';
        } elseif ($action === 'attempt') {
            deliveryRecordAttempt(
                $pdo, (int) $user['user_id'], (int) requestText($_POST, 'run_id'),
                requestText($_POST, 'outcome'), requestText($_POST, 'note'),
                requestText($_POST, 'public_summary'), requestText($_POST, 'recipient'),
                requestText($_POST, 'relationship'), requestText($_POST, 'condition_confirmed'),
                requestText($_POST, 'cash_received'),
            );
            $_SESSION['delivery_notice'] = requestText($_POST, 'outcome') === 'DELIVERED'
                ? 'COD collected, recipient confirmed and device handover recorded.'
                : 'Failed attempt saved. The bill remains unpaid and custody stays unchanged.';
        } else {
            throw new DomainException('Choose a valid delivery action.');
        }
        $redirectRunId = (int) requestText($_POST, 'run_id');
        $redirectUrl = 'deliveries.php' . ($redirectRunId > 0 ? '?run_id=' . $redirectRunId : '');
        header('Location: ' . $redirectUrl, true, 303);
        exit();
    }
    $canViewRuns = deliveryCanManage($user) || rtRoleHasCapability((string) $user['role'], 'delivery.assigned.view');
    $canReceiveRemittance = rtRoleHasCapability((string) $user['role'], 'delivery.remittance.receive');
    $canReviewRemittance = rtRoleHasCapability((string) $user['role'], 'delivery.remittance.review');
    $runs = $canViewRuns ? deliveryRunList($pdo, $user) : [];
    $remittances = ($canReceiveRemittance || $canReviewRemittance)
        ? deliveryRemittanceQueue($pdo, $user) : [];
    $couriers = [];
    if (deliveryCanManage($user)) {
        $courierQuery = $pdo->prepare(
            "SELECT DISTINCT u.user_id, u.full_name, b.branch_name, a.branch_id
            FROM users u
            JOIN user_branch_assignments a ON a.user_id = u.user_id
            JOIN branches b ON b.branch_id = a.branch_id
            JOIN user_branch_assignments mine ON mine.branch_id = a.branch_id AND mine.user_id = ?
            WHERE u.role = 'COURIER' AND u.is_active = 1 AND b.is_active = 1
            ORDER BY b.branch_name, u.full_name"
        );
        $courierQuery->execute([(int) $user['user_id']]);
        $couriers = $courierQuery->fetchAll();
    }
    $selectedRun = null;
    $returnLocations = [];
    $alternateCouriers = [];
    $runId = (int) requestText($_GET, 'run_id');
    if ($runId > 0 && $canViewRuns) {
        $selectedRun = deliveryRunDetails($pdo, $user, $runId);
        if (deliveryCanManage($user)) {
            $alternateCouriers = array_values(array_filter(
                $couriers,
                static fn(array $courier): bool =>
                    (int) $courier['branch_id'] === (int) $selectedRun['branch_id'] &&
                    (int) $courier['user_id'] !== (int) $selectedRun['courier_user_id'],
            ));
            $locationQuery = $pdo->prepare("SELECT location_id, location_name FROM storage_locations
                WHERE branch_id = ? AND is_active = 1 AND location_type IN ('BRANCH_BIN','WORKBENCH') ORDER BY location_name");
            $locationQuery->execute([(int) $selectedRun['branch_id']]);
            $returnLocations = $locationQuery->fetchAll();
        }
    }
} catch (DomainException $problem) {
    $error = $problem->getMessage();
} catch (Throwable $problem) {
    error_log('RepairTrack delivery page: ' . $problem->getMessage());
    $error = 'Customer delivery is unavailable. Check the COD database migration and ask a manager for help.';
}

$workspaceUser = $user;
$currentSection = 'deliveries';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Customer deliveries | RepairTrack</title>
<link rel="stylesheet" href="../css/base.css"><link rel="stylesheet" href="../css/dashboard.css">
<link rel="stylesheet" href="../css/staff.css"><link rel="stylesheet" href="../css/console.css">
<link rel="stylesheet" href="../css/workspace.css"><link rel="stylesheet" href="../css/workspace-design.css">
<link rel="stylesheet" href="../assets/css/leaflet.css">
<script src="../assets/js/leaflet.js" defer></script>
<script src="../js/leaflet-offline-map.js" defer></script>
<script src="../js/workspace-design.js" defer></script>
</head>
<body class="dashboard-body rt-layout">
<?php require __DIR__ . '/../views/workspace/navigation.php'; ?>
<main id="rt-main" class="staff-page workspace rt-content" tabindex="-1">
<header class="staff-heading rt-page-head">
<div><p class="eyebrow">RepairTrack · Cash-on-delivery</p><h1>Customer deliveries</h1>
<p>Branch-assigned delivery runs, courier attempts and cash-on-delivery handover.</p></div>
<a class="secondary-btn" href="cash.php">Cash desk</a>
</header>
<?php if ($notice !== ''): ?><p class="staff-notice" role="status"><?= h($notice) ?></p><?php endif; ?>
<?php if ($error !== ''): ?><p role="alert"><?= h($error) ?></p><?php endif; ?>

<?php if (deliveryCanManage($user)): ?>
<section class="dashboard-card rt-card">
<h2>Assign a customer delivery</h2>
<p>Every device on the ticket must be ready and physically present at its accountable branch. The final bill must have a positive remaining balance. Destination details are staff-only.</p>
<form method="post" class="console-form">
<input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
<input type="hidden" name="action" value="assign">
<label>Ticket ID<input type="number" name="ticket_id" min="1" required></label>
<label>Assigned courier<select name="courier_id" required>
<option value="">Choose an active courier</option>
<?php foreach ($couriers as $courier): ?>
<option value="<?= (int) $courier['user_id'] ?>"><?= h($courier['full_name'] . ' · ' . $courier['branch_name']) ?></option>
<?php endforeach; ?>
</select></label>
<label>Delivery address<textarea name="address" maxlength="500" required rows="2"></textarea></label>
<label>Recipient name<input name="recipient" maxlength="160" required></label>
<label>Contact number<input name="phone" maxlength="40" required></label>
<label>Private delivery note<textarea name="delivery_note" maxlength="500" rows="2"></textarea></label>
<label class="check-row"><input type="checkbox" name="confirm" value="yes" required> I verified the destination and delivery contact with the customer.</label>
<button class="primary-btn">Assign delivery run</button>
</form>
</section>
<?php endif; ?>

<?php if ($canViewRuns): ?>
<section class="dashboard-card rt-card">
<h2><?= rtRoleHasCapability((string) $user['role'], 'delivery.assigned.view') ? 'My assigned delivery runs' : 'Branch delivery runs' ?></h2>
<?php if (!$runs): ?><p>No customer delivery runs are assigned yet.</p><?php else: ?>
<div class="staff-table-wrap"><table>
<thead><tr><th>Run</th><th>Ticket</th><th>Courier</th><th>Status</th><th>Devices</th><th>Destination</th><th>Action</th></tr></thead>
<tbody>
<?php foreach ($runs as $run): ?>
<tr>
<td><?= h($run['run_code']) ?></td><td><?= h($run['ticket_code']) ?></td>
<td><?= h($run['courier_name']) ?></td><td><?= h(str_replace('_',' ', $run['run_status'])) ?></td>
<td><?= (int) $run['device_count'] ?></td><td><?= h($run['destination_address']) ?></td>
<td><a href="deliveries.php?run_id=<?= (int) $run['delivery_run_id'] ?>">Open manifest</a></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
</section>
<?php endif; ?>

<?php if ($canReceiveRemittance || $canReviewRemittance): ?>
<section class="dashboard-card rt-card">
<h2>Courier cash remittances</h2>
<?php if (!$remittances): ?><p>No courier cash remittances are waiting for review.</p><?php else: ?>
<div class="staff-table-wrap delivery-remittance-table"><table><thead><tr><th>Run / ticket</th><th>Courier</th><th>Expected</th><th>Counted</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php foreach ($remittances as $remittance): ?><tr>
<td data-label="Run / ticket"><?= h($remittance['run_code'] . ' · ' . $remittance['ticket_code']) ?></td>
<td data-label="Courier"><?= h($remittance['courier_name']) ?></td>
<td data-label="Expected">₱<?= h($remittance['expected_amount']) ?></td>
<td data-label="Counted"><?= $remittance['counted_amount'] === null ? '—' : '₱' . h($remittance['counted_amount']) ?></td>
<td data-label="Status"><?= h($remittance['remittance_status']) ?></td><td data-label="Action">
<?php if ($remittance['remittance_status'] === 'PENDING' && $canReceiveRemittance): ?>
<form method="post" class="console-form"><input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
<input type="hidden" name="action" value="remit"><input type="hidden" name="run_id" value="<?= (int) $remittance['delivery_run_id'] ?>">
<label>Cash counted (PHP)<input name="counted_amount" inputmode="decimal" pattern="[0-9]+([.][0-9]{1,2})?" required></label>
<label>Variance reason (required if different)<input name="variance_reason" maxlength="500"></label><button class="secondary-btn">Receive cash</button></form>
<?php elseif ($remittance['remittance_status'] === 'RECEIVED' && $canReviewRemittance): ?>
<form method="post" class="console-form"><input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
<input type="hidden" name="action" value="review-remittance"><input type="hidden" name="run_id" value="<?= (int) $remittance['delivery_run_id'] ?>">
<label>Independent review note<input name="review_note" maxlength="500" required></label><button class="secondary-btn">Review remittance</button></form>
<?php elseif ($remittance['remittance_status'] === 'REVIEWED' && $canReviewRemittance &&
    $remittance['expected_amount'] !== $remittance['counted_amount'] && !$remittance['resolution_decision']): ?>
<form method="post" class="console-form"><input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
<input type="hidden" name="action" value="resolve-remittance"><input type="hidden" name="run_id" value="<?= (int) $remittance['delivery_run_id'] ?>">
<label>Discrepancy decision<select name="decision" required>
<?php if ((float) $remittance['counted_amount'] < (float) $remittance['expected_amount']): ?>
<option value="REPAYMENT_CONFIRMED">Shortage repaid and confirmed</option>
<?php else: ?>
<option value="VARIANCE_ACCEPTED">Overage verified and accepted</option>
<?php endif; ?>
</select></label>
<label>Decision evidence / note<input name="decision_note" maxlength="500" required></label>
<button class="secondary-btn">Record decision</button></form>
<?php elseif ($remittance['resolution_decision']): ?>
<?= h(str_replace('_', ' ', $remittance['resolution_decision'])) ?> — <?= h($remittance['resolution_note']) ?>
<?php else: ?><?= h($remittance['receiver_name'] ?? 'Awaiting receipt') ?><?php endif; ?>
</td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
<?php endif; ?>

<?php if (deliveryCanManage($user)): ?>
<section class="dashboard-card rt-card rt-map-panel">
<div class="rt-map-toolbar">
  <div>
    <h2>Live deliveries map</h2>
    <p class="rt-map-sub">Active courier GPS positions for your assigned branches (refreshes every 10 seconds).</p>
  </div>
  <div class="rt-map-actions">
    <button type="button" class="secondary-btn" id="mgr-map-mode-btn">Offline mode: Off</button>
    <button type="button" class="secondary-btn" id="mgr-cache-tiles-btn">Cache area offline</button>
  </div>
</div>
<div id="manager-deliveries-map" class="rt-map-canvas" data-csrf-token="<?= h(csrfToken()) ?>"></div>
<p class="rt-map-status" id="manager-deliveries-status">Loading active deliveries...</p>
</section>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const el = document.getElementById('manager-deliveries-map');
  const statusEl = document.getElementById('manager-deliveries-status');
  const modeBtn = document.getElementById('mgr-map-mode-btn');
  const cacheBtn = document.getElementById('mgr-cache-tiles-btn');
  if (!el || !window.RepairTrackMap || !window.L) return;

  const inst = window.RepairTrackMap.createMap(el, {
    center: [10.3869, 124.9830],
    zoom: 13,
    tilesEndpoint: '../api/tiles.php',
  });
  if (!inst) return;

  const syncMode = () => {
    modeBtn.textContent = inst.getMode() === 'offline' ? 'Offline mode: On' : 'Offline mode: Off';
  };
  syncMode();
  modeBtn.addEventListener('click', () => {
    inst.setMode(inst.getMode() === 'offline' ? 'auto' : 'offline');
    syncMode();
  });
  cacheBtn.addEventListener('click', async () => {
    cacheBtn.disabled = true;
    const c = inst.map.getCenter();
    try {
      const res = await window.RepairTrackMap.cacheArea('../api/cache_viewport_tiles.php', c.lat, c.lng, el.dataset.csrfToken || '');
      const available = Number(res.total_available) || 0;
      const downloaded = Number(res.downloaded) || 0;
      const failed = Number(res.failed) || 0;
      statusEl.textContent = failed > 0
        ? `Offline cache partially ready: ${available} tiles available (${downloaded} new); ${failed} could not be cached.`
        : `Offline cache ready: ${available} tiles (${downloaded} new).`;
    } catch {
      statusEl.textContent = 'Could not download new tiles right now.';
    }
    cacheBtn.disabled = false;
  });

  const markers = new Map();
  const branchMarkers = new Map();
  let fitted = false;

  async function refresh() {
    try {
      const res = await fetch('../api/all_courier_locations.php', { cache: 'no-store' });
      if (!res.ok) return;
      const data = await res.json();
      const bounds = L.latLngBounds();

      (data.branches || []).forEach((b) => {
        const key = `b-${b.branch_id}`;
        const pos = [Number(b.latitude), Number(b.longitude)];
        bounds.extend(pos);
        if (!branchMarkers.has(key)) {
          const m = L.marker(pos, { icon: window.RepairTrackMap.createPin('branch', 'B') })
            .addTo(inst.map)
            .bindPopup(window.RepairTrackMap.createPopup(b.branch_name, [b.branch_code]));
          branchMarkers.set(key, m);
        }
      });

      const activeKeys = new Set();
      let liveCount = 0;
      (data.deliveries || []).forEach((d) => {
        if (!d.has_location) return;
        liveCount++;
        const key = `d-${d.ticket_id}`;
        activeKeys.add(key);
        const pos = [Number(d.latitude), Number(d.longitude)];
        bounds.extend(pos);
        const popupContent = window.RepairTrackMap.createPopup(`${d.ticket_code} (${d.run_code})`, [
          `Courier: ${d.courier_name}`,
          `Status: ${d.run_status}`,
          `Updated: ${d.recorded_at_ph || d.recorded_at}`,
        ]);
        if (markers.has(key)) {
          markers.get(key).setLatLng(pos).setPopupContent(popupContent);
        } else {
          const m = L.marker(pos, { icon: window.RepairTrackMap.createPin('courier', 'C') })
            .addTo(inst.map)
            .bindPopup(popupContent);
          markers.set(key, m);
        }
      });

      for (const [key, m] of markers.entries()) {
        if (!activeKeys.has(key)) {
          inst.map.removeLayer(m);
          markers.delete(key);
        }
      }

      if (!fitted && bounds.isValid()) {
        inst.map.fitBounds(bounds, { padding: [40, 40], maxZoom: 15 });
        fitted = true;
      }

      const totalRuns = (data.deliveries || []).length;
      statusEl.textContent = totalRuns === 0
        ? 'No active deliveries.'
        : `${liveCount} of ${totalRuns} active delivery run(s) sharing live GPS.`;
    } catch {
      statusEl.textContent = 'Live map refresh paused; showing last known positions.';
    }
  }

  refresh();
  setInterval(refresh, 10000);
});
</script>
<?php endif; ?>

<?php if ($selectedRun): ?>
<section class="dashboard-card rt-card">
<h2>Delivery manifest <?= h($selectedRun['run_code']) ?></h2>
<dl class="detail-list">
<div><dt>Ticket</dt><dd><?= h($selectedRun['ticket_code']) ?></dd></div>
<div><dt>Bill</dt><dd><?= h($selectedRun['bill_number']) ?></dd></div>
<div><dt>Courier</dt><dd><?= h($selectedRun['courier_name']) ?></dd></div>
<div><dt>Recipient</dt><dd><?= h($selectedRun['recipient_name']) ?> · <?= h($selectedRun['recipient_phone']) ?></dd></div>
<div><dt>Destination</dt><dd><?= h($selectedRun['destination_address']) ?></dd></div>
<div><dt>Outstanding before delivery</dt><dd>₱<?= h(number_format($selectedRun['balance_cents'] / 100, 2)) ?></dd></div>
</dl>
<div class="rt-map-panel" style="margin-top:16px">
  <div class="rt-map-toolbar">
    <strong>Delivery route &amp; GPS map</strong>
    <div class="rt-map-actions">
      <button type="button" class="secondary-btn" id="run-map-mode-btn">Offline mode: Off</button>
      <?php if (rtRoleHasCapability((string) $user['role'], 'delivery.run.execute') && in_array($selectedRun['run_status'], ['DISPATCHED', 'IN_PROGRESS'], true)): ?>
        <button type="button" class="primary-btn" id="courier-start-gps">Start live GPS tracking</button>
        <button type="button" class="secondary-btn" id="courier-stop-gps" hidden>Stop tracking</button>
        <button type="button" class="secondary-btn" id="courier-test-pin">Send test pin</button>
      <?php endif; ?>
    </div>
  </div>
  <div id="run-delivery-map" class="rt-map-canvas"
       data-ticket-id="<?= (int) $selectedRun['ticket_id'] ?>"
       data-run-id="<?= (int) $selectedRun['delivery_run_id'] ?>"
       data-csrf-token="<?= h(csrfToken()) ?>"
       data-can-post="<?= (rtRoleHasCapability((string) $user['role'], 'delivery.run.execute') && in_array($selectedRun['run_status'], ['DISPATCHED', 'IN_PROGRESS'], true)) ? '1' : '0' ?>"></div>
  <p class="rt-map-status" id="run-delivery-status">Loading map...</p>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const el = document.getElementById('run-delivery-map');
  const statusEl = document.getElementById('run-delivery-status');
  const modeBtn = document.getElementById('run-map-mode-btn');
  if (!el || !window.RepairTrackMap || !window.L) return;

  const ticketId = Number(el.dataset.ticketId);
  const runId = Number(el.dataset.runId);
  const canPost = el.dataset.canPost === '1';
  const csrfToken = el.dataset.csrfToken || '';

  const inst = window.RepairTrackMap.createMap(el, {
    center: [10.3869, 124.9830],
    zoom: 14,
    tilesEndpoint: '../api/tiles.php',
  });
  if (!inst) return;

  const syncMode = () => {
    modeBtn.textContent = inst.getMode() === 'offline' ? 'Offline mode: On' : 'Offline mode: Off';
  };
  syncMode();
  modeBtn.addEventListener('click', () => {
    inst.setMode(inst.getMode() === 'offline' ? 'auto' : 'offline');
    syncMode();
  });

  let branchMarker = null;
  let courierMarker = null;
  let watchId = null;
  let lastSentAt = 0;

  async function postCoords(lat, lng, accuracy) {
    try {
      const res = await fetch('../api/courier_location.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf_token: csrfToken, ticket_id: ticketId, run_id: runId, lat, lng, accuracy }),
      });
      const data = await res.json();
      if (data.ok) {
        updateCourierPin(lat, lng, 'just now');
        statusEl.textContent = `Tracking active · ${lat.toFixed(5)}, ${lng.toFixed(5)} (saved ${data.recorded_at_utc} UTC)`;
      } else {
        statusEl.textContent = data.error || 'Could not save GPS pin.';
      }
    } catch {
      statusEl.textContent = 'Network error saving GPS pin.';
    }
  }

  function updateCourierPin(lat, lng, timeText) {
    if (!courierMarker) {
      courierMarker = L.marker([lat, lng], {
        icon: window.RepairTrackMap.createPin('courier', 'C'),
      }).addTo(inst.map);
    } else {
      courierMarker.setLatLng([lat, lng]);
    }
    courierMarker.bindPopup(window.RepairTrackMap.createPopup('Courier', [`Updated: ${timeText}`]));
  }

  async function loadLatest() {
    try {
      const res = await fetch(`../api/get_location.php?ticket_id=${encodeURIComponent(ticketId)}`, { cache: 'no-store' });
      if (!res.ok) return;
      const data = await res.json();
      if (data.branch_latitude !== null && data.branch_longitude !== null && !branchMarker) {
        branchMarker = L.marker([data.branch_latitude, data.branch_longitude], {
          icon: window.RepairTrackMap.createPin('branch', 'B'),
        }).addTo(inst.map).bindPopup(window.RepairTrackMap.createPopup(data.branch_name || 'Branch'));
        inst.map.setView([data.branch_latitude, data.branch_longitude], 14);
      }
      if (data.has_location) {
        updateCourierPin(data.latitude, data.longitude, data.recorded_at_ph || data.recorded_at);
        if (!watchId) {
          statusEl.textContent = `Last courier pin: ${Number(data.latitude).toFixed(5)}, ${Number(data.longitude).toFixed(5)} (${data.recorded_at_ph || data.recorded_at})`;
        }
      } else if (!watchId) {
        statusEl.textContent = canPost
          ? 'No GPS pin sent yet. Start live GPS tracking or click "Send test pin" / click the map.'
          : 'Waiting for courier location...';
      }
    } catch {}
  }

  loadLatest();
  setInterval(loadLatest, 5000);

  if (canPost) {
    const startBtn = document.getElementById('courier-start-gps');
    const stopBtn = document.getElementById('courier-stop-gps');
    const testBtn = document.getElementById('courier-test-pin');

    startBtn?.addEventListener('click', () => {
      if (!navigator.geolocation) {
        statusEl.textContent = 'Browser geolocation unavailable. Use "Send test pin" or click the map.';
        return;
      }
      startBtn.hidden = true;
      stopBtn.hidden = false;
      statusEl.textContent = 'Starting GPS watch...';
      watchId = navigator.geolocation.watchPosition(
        (pos) => {
          const now = Date.now();
          if (now - lastSentAt < 4500) return;
          lastSentAt = now;
          postCoords(pos.coords.latitude, pos.coords.longitude, pos.coords.accuracy);
        },
        (err) => {
          statusEl.textContent = `GPS error (${err.message}). You can click the map or "Send test pin".`;
        },
        { enableHighAccuracy: true, maximumAge: 5000, timeout: 10000 },
      );
    });

    stopBtn?.addEventListener('click', () => {
      if (watchId !== null) {
        navigator.geolocation.clearWatch(watchId);
        watchId = null;
      }
      stopBtn.hidden = true;
      startBtn.hidden = false;
      statusEl.textContent = 'Live GPS tracking stopped.';
    });

    testBtn?.addEventListener('click', () => {
      const c = inst.map.getCenter();
      postCoords(c.lat + 0.0025, c.lng + 0.0025, 12.0);
    });

    inst.map.on('click', (e) => {
      postCoords(e.latlng.lat, e.latlng.lng, 10.0);
    });
  }
});
</script>
<?php if (deliveryCanManage($user) && $selectedRun['run_status'] === 'ASSIGNED' && $alternateCouriers): ?>
<details class="rt-accordion">
<summary>Reassign courier before dispatch</summary>
<form method="post" class="console-form" style="margin-top:10px">
<input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
<input type="hidden" name="action" value="reassign">
<input type="hidden" name="run_id" value="<?= (int) $selectedRun['delivery_run_id'] ?>">
<label>Reassign courier<select name="courier_id" required>
<?php foreach ($alternateCouriers as $courier): ?>
<option value="<?= (int) $courier['user_id'] ?>"><?= h($courier['full_name']) ?></option>
<?php endforeach; ?>
</select></label>
<button class="secondary-btn">Reassign before dispatch</button>
<p>The previous courier immediately loses access. Reassignment is locked once the run is dispatched.</p>
</form>
</details>
<?php endif; ?>
<?php if (deliveryCanManage($user) && $selectedRun['run_status'] === 'ASSIGNED'): ?>
<details class="rt-accordion">
<summary>Cancel assigned delivery</summary>
<form method="post" class="console-form" style="margin-top:10px">
<input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
<input type="hidden" name="action" value="cancel-assigned">
<input type="hidden" name="run_id" value="<?= (int) $selectedRun['delivery_run_id'] ?>">
<label>Cancellation reason<input name="reason" minlength="10" maxlength="500" required></label>
<label class="check-row"><input type="checkbox" name="confirm" value="yes" required> I confirm this run has not been dispatched.</label>
<button class="secondary-btn">Cancel assigned delivery</button>
<p>Devices remain at the branch. Use courier reassignment if the delivery should continue.</p>
</form>
</details>
<?php elseif (deliveryCanManage($user) && in_array($selectedRun['run_status'], ['DISPATCHED','IN_PROGRESS'], true)): ?>
<details class="rt-accordion">
<summary>Confirm physical return to branch</summary>
<form method="post" class="console-form" style="margin-top:10px">
<input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
<input type="hidden" name="action" value="return">
<input type="hidden" name="run_id" value="<?= (int) $selectedRun['delivery_run_id'] ?>">
<label>Physical return location<select name="location_id" required>
<option value="">Choose a branch bin or workbench</option>
<?php foreach ($returnLocations as $location): ?><option value="<?= (int) $location['location_id'] ?>"><?= h($location['location_name']) ?></option><?php endforeach; ?>
</select></label>
<label>Return reason<input name="reason" minlength="10" maxlength="500" required></label>
<label class="check-row"><input type="checkbox" name="confirm" value="yes" required> I physically verified the devices have returned to this branch.</label>
<button class="secondary-btn">Confirm physical return</button>
</form>
</details>
<?php endif; ?>
<?php if (rtRoleHasCapability((string) $user['role'], 'delivery.run.execute') && $selectedRun['run_status'] === 'ASSIGNED'): ?>
<form method="post"><input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
<input type="hidden" name="action" value="dispatch"><input type="hidden" name="run_id" value="<?= (int) $selectedRun['delivery_run_id'] ?>">
<button class="primary-btn">Dispatch run</button></form>
<?php endif; ?>
<h3>Devices on this run</h3>
<ul><?php foreach ($selectedRun['items'] as $item): ?>
<li><?= h($item['item_code'] . ' · ' . $item['device_type_snapshot'] . ' ' . $item['model_snapshot']) ?>
— <?= h($item['repair_status'] . ' / ' . $item['custody_state'] . ' / ' . $item['item_status']) ?></li>
<?php endforeach; ?></ul>
<h3>Attempt history</h3>
<?php if (!$selectedRun['attempts']): ?><p>No attempts recorded.</p><?php else: ?>
<ul><?php foreach ($selectedRun['attempts'] as $attempt): ?>
<li><?= h($attempt['attempted_at'] . ' · ' . $attempt['outcome'] . ' · ' . $attempt['recorded_by']) ?>
<?php if ($attempt['note']): ?> — <?= h($attempt['note']) ?><?php endif; ?></li>
<?php endforeach; ?></ul>
<?php endif; ?>
<?php if (rtRoleHasCapability((string) $user['role'], 'delivery.run.execute') && in_array($selectedRun['run_status'], ['DISPATCHED','IN_PROGRESS'], true)): ?>
<h3>Record delivery attempt</h3>
<form method="post" class="console-form">
<input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
<input type="hidden" name="action" value="attempt">
<input type="hidden" name="run_id" value="<?= (int) $selectedRun['delivery_run_id'] ?>">
<label>Outcome<select name="outcome" required>
<option value="CUSTOMER_UNAVAILABLE">Customer unavailable</option>
<option value="ADDRESS_ISSUE">Address issue</option>
<option value="CUSTOMER_DECLINED">Customer declined</option>
<option value="OTHER_EXCEPTION">Other exception</option>
<option value="DELIVERED">Delivered — collect COD and hand over</option>
</select></label>
<label>Attempt note<textarea name="note" maxlength="500" rows="2"></textarea></label>

<p>For a successful delivery, complete every field below. Failed outcomes must leave these fields blank.</p>
<label>Recipient name<input name="recipient" maxlength="160"></label>
<label>Relationship<select name="relationship"><option value="">Choose</option>
<option value="CUSTOMER">Customer</option><option value="AUTHORIZED_REPRESENTATIVE">Authorized representative</option></select></label>
<label class="check-row"><input type="checkbox" name="condition_confirmed" value="yes"> Recipient confirmed device and accessories were checked.</label>
<label>Exact cash received (PHP)<input name="cash_received" inputmode="decimal" pattern="[0-9]+([.][0-9]{1,2})?" placeholder="0.00"></label>
<button class="primary-btn">Save delivery attempt</button>
</form>
<?php endif; ?>
</section>
<?php endif; ?>
</main>
</body></html>
