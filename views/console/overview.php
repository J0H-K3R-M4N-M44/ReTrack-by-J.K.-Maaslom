<?php
$rtStatusTotals = [];
foreach (($data['counts'] ?? []) as $rtCount) {
    $rtStatusTotals[(string) $rtCount['repair_status']] = (int) $rtCount['total'];
}
$rtStatusTotal = static fn(string $status): int => $rtStatusTotals[$status] ?? 0;
$rtActiveTotal = (int) ($data['page']['total'] ?? 0);
$rtDraftTotal = (int) ($overviewDrafts['total'] ?? 0);
$rtCashTotal = (int) ($overviewCash['total'] ?? 0);
$rtReturn = urlencode($returnQuery);

$rtCards = [];
$rtActions = [];
$rtRows = [];
$rtRowsType = 'device';
$rtRowsTitle = '';
$rtRowsNote = '';
$rtEmptyText = 'There are no matching records in your assigned scope.';

switch ($canonicalRole) {
    case RT_ROLE_BRANCH_MANAGER:
        $rtCards = [
            [
                'label' => 'Open repairs',
                'value' => $rtActiveTotal,
                'note' => 'Issued devices still in progress',
                'tip' => 'Counts issued devices in your assigned branches. Completed and cancelled devices are not included.',
                'icon' => 'repairs',
            ],
            [
                'label' => 'Awaiting customer decision',
                'value' => $rtStatusTotal('AWAITING_CUSTOMER_APPROVAL'),
                'note' => 'Approval step is still pending',
                'tip' => 'These devices are recorded as Awaiting customer approval. Staff must record the customer decision; this count does not approve a quote.',
                'icon' => 'decision',
            ],
            [
                'label' => 'Waiting for parts',
                'value' => $rtStatusTotal('AWAITING_PARTS'),
                'note' => 'Parts wait recorded by staff',
                'tip' => 'These devices are recorded as Awaiting parts. The count does not reserve stock, place an order or imply a supplier delivery date.',
                'icon' => 'parts',
            ],
            [
                'label' => 'Ready for pickup',
                'value' => $rtStatusTotal('READY_FOR_PICKUP'),
                'note' => 'Repair marked ready',
                'tip' => 'Ready for pickup is a repair status. It does not mean the customer has collected the device or that handover is complete.',
                'icon' => 'ready',
            ],
        ];
        $rtActions = [
            ['Repair queue', 'Review assignments and the oldest updates.', 'staff_home.php?view=queue', 'queue'],
            ['Saved drafts', number_format($rtDraftTotal) . ' of your intake drafts are not yet issued.', 'staff_home.php?view=drafts', 'drafts'],
            ['Cash desk', number_format($rtCashTotal) . ' issued bill records in your branch scope.', 'staff_home.php?view=cash', 'cash'],
        ];
        $rtRows = $data['page']['rows'] ?? [];
        $rtRowsTitle = 'Repairs for review';
        $rtRowsNote = 'The queue shows the oldest last update first as an attention aid, not as an overdue score or ETA.';
        $rtEmptyText = 'No active repairs are currently listed in your assigned branches.';
        break;

    case RT_ROLE_FRONT_DESK:
        $rtCards = [
            [
                'label' => 'My saved intake drafts',
                'value' => $rtDraftTotal,
                'note' => 'Created by your account; not yet issued',
                'tip' => 'Counts intake drafts saved by your account. They remain private staff records and do not appear in the customer portal until a ticket is issued.',
                'icon' => 'drafts',
            ],
            [
                'label' => 'Non-draft bill records',
                'value' => $rtCashTotal,
                'note' => 'Issued bills in your branch scope',
                'tip' => 'Counts bill records for issued repair tickets where the bill status is not Draft.',
                'icon' => 'cash',
            ],
            [
                'label' => 'Assigned counter branches',
                'value' => count($branches),
                'note' => 'Your authorized branch scope',
                'tip' => 'Front Desk permissions are limited to the active branch assignments shown here.',
                'icon' => 'branch',
            ],
        ];
        $rtActions = [
            ['New intake', 'Start a new customer check-in and save a draft.', 'intake_create.php', 'intake'],
            ['Saved drafts', 'Reopen an incomplete intake record.', 'staff_home.php?view=drafts', 'drafts'],
            ['Cash desk', 'Search issued bills and record counter cash.', 'staff_home.php?view=cash', 'cash'],
        ];
        $rtRows = $overviewDrafts['rows'] ?? [];
        $rtRowsType = 'draft';
        $rtRowsTitle = 'Saved drafts to continue';
        $rtRowsNote = 'Drafts remain private staff records until they are issued.';
        $rtEmptyText = 'No saved intake drafts are waiting for completion.';
        break;

    case RT_ROLE_TECHNICIAN:
        $rtCapacity = technicianActiveLimit();
        $rtRemaining = max(0, $rtCapacity - (int) $activeLoad);
        $rtCards = [
            [
                'label' => 'Assigned active devices',
                'value' => (int) $activeLoad,
                'note' => 'Your current workload',
                'tip' => 'Workload counts all open devices assigned to you, including those waiting for parts, awaiting a customer decision or ready for pickup until the repair is closed.',
                'icon' => 'repairs',
            ],
            [
                'label' => 'Remaining capacity',
                'value' => $rtRemaining,
                'note' => 'Slots under your configured limit',
                'tip' => 'This is a preview of remaining capacity. The server checks the limit again when a manager assigns work.',
                'icon' => 'capacity',
            ],
            [
                'label' => 'Waiting for parts',
                'value' => $rtStatusTotal('AWAITING_PARTS'),
                'note' => 'Your assigned devices',
                'tip' => 'These devices are recorded as Awaiting parts. This status does not mean stock has been reserved or ordered.',
                'icon' => 'parts',
            ],
            [
                'label' => 'Awaiting customer decision',
                'value' => $rtStatusTotal('AWAITING_CUSTOMER_APPROVAL'),
                'note' => 'Your assigned devices',
                'tip' => 'These devices are recorded as Awaiting customer approval. Do not proceed until the required approval is recorded.',
                'icon' => 'decision',
            ],
        ];
        $rtActions = [
            ['My repair queue', 'Open your assigned repair devices.', 'staff_home.php?view=queue', 'queue'],
            ['Status board', 'Review work grouped by repair stage.', 'staff_home.php?view=board', 'board'],
            ['Repair history', 'Find completed and cancelled devices.', 'staff_home.php?view=history', 'history'],
        ];
        $rtRows = $data['page']['rows'] ?? [];
        $rtRowsTitle = 'Devices assigned to you';
        $rtRowsNote = 'The oldest last update appears first. This helps you review work that may need attention; it is not an automatic deadline.';
        $rtEmptyText = 'No open devices are currently assigned to you.';
        break;

    case RT_ROLE_COURIER:
        $rtOpenTransfers = (int) ($overviewTransfers['total'] ?? 0);
        $rtHistoryTransfers = (int) ($overviewTransferHistory['total'] ?? 0);
        $rtCards = [
            [
                'label' => 'Open handovers',
                'value' => $rtOpenTransfers,
                'note' => 'In transit or exception',
                'tip' => 'Counts transfer items recorded as In transit or Exception in branches assigned to you. It is not a live GPS location or delivery ETA.',
                'icon' => 'transfers',
            ],
            [
                'label' => 'Transfer history',
                'value' => $rtHistoryTransfers,
                'note' => 'Received or cancelled items',
                'tip' => 'Received and cancelled transfer items remain available in history for reference. They are not part of the active handover count.',
                'icon' => 'history',
            ],
        ];
        $rtActions = [
            ['Transfer manifest', 'Review handovers in transit or marked with an exception.', 'staff_home.php?view=queue', 'transfers'],
            ['Device handovers', 'Open the handover workspace.', 'transfers.php', 'handovers'],
            ['Transfer history', 'Review completed or cancelled handovers.', 'staff_home.php?view=history', 'history'],
        ];
        $rtRows = $overviewTransfers['rows'] ?? [];
        $rtRowsType = 'transfer';
        $rtRowsTitle = 'Handovers awaiting receipt or review';
        $rtRowsNote = 'A transfer in this list is still in transit or has an exception recorded.';
        $rtEmptyText = 'No open handovers are currently listed for your assigned branches.';
        break;

    case RT_ROLE_VIEWER:
    default:
        $rtCards = [
            [
                'label' => 'Visible open repairs',
                'value' => $rtActiveTotal,
                'note' => 'Read-only branch overview',
                'tip' => 'Counts open issued devices within your assigned branch scope. Customer contact details and private notes remain hidden.',
                'icon' => 'repairs',
            ],
            [
                'label' => 'Awaiting customer decision',
                'value' => $rtStatusTotal('AWAITING_CUSTOMER_APPROVAL'),
                'note' => 'Recorded repair stage',
                'tip' => 'This stage indicates that a customer decision is pending. The overview does not expose private customer contact information.',
                'icon' => 'decision',
            ],
            [
                'label' => 'Waiting for parts',
                'value' => $rtStatusTotal('AWAITING_PARTS'),
                'note' => 'Recorded repair stage',
                'tip' => 'This stage is a staff-recorded status. It does not provide supplier tracking or a delivery date.',
                'icon' => 'parts',
            ],
            [
                'label' => 'Ready for pickup',
                'value' => $rtStatusTotal('READY_FOR_PICKUP'),
                'note' => 'Recorded repair stage',
                'tip' => 'This is a repair status only. It does not confirm customer collection or completed handover.',
                'icon' => 'ready',
            ],
        ];
        $rtActions = [
            ['Repair queue', 'Read the open repair records in your assigned branches.', 'staff_home.php?view=queue', 'queue'],
            ['Status board', 'Review devices grouped by repair stage.', 'staff_home.php?view=board', 'board'],
            ['Repair history', 'Read completed and cancelled records.', 'staff_home.php?view=history', 'history'],
        ];
        $rtRows = $data['page']['rows'] ?? [];
        $rtRowsTitle = 'Open repair records';
        $rtRowsNote = 'The oldest last update appears first. This is a read-only view without customer contacts or private notes.';
        $rtEmptyText = 'No open repair records are currently available in your assigned branches.';
        break;
}

$rtSymbols = [
    'repairs' => 'M4 5h16v12H4z M8 21h8 M12 17v4 M8 9h8 M8 13h5',
    'decision' => 'M12 3v18 M3 12h18 M7 7l10 10 M17 7 7 17',
    'parts' => 'M3 7h18 M3 12h12 M3 17h8 M17 10l4 2-4 2',
    'ready' => 'M4 12l5 5L20 6 M3 3h18v18H3z',
    'drafts' => 'M5 3h10l4 4v14H5z M8 12h8 M8 16h6 M15 3v5h4',
    'intake' => 'M8 4h8 M9 3h6v3H9z M5 5H4v16h16V5h-1 M8 12l2 2 5-5',
    'capacity' => 'M4 19V5 M4 19h16 M8 15v-3 M12 15V8 M16 15V5',
    'transfers' => 'M4 7h15l-3-3 M20 17H5l3 3',
    'history' => 'M3 12a9 9 0 1 0 3-6.7L3 8 M3 3v5h5 M12 7v5l4 2',
    'cash' => 'M2 5h20v14H2z M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0 M5 8h2 M17 16h2',
    'branch' => 'M3 21h18 M5 21V7l7-4 7 4v14 M9 21v-6h6v6 M8 9h.01 M16 9h.01',
    'queue' => 'M4 5h16 M4 12h16 M4 19h10',
    'board' => 'M3 4h18v16H3z M9 4v16 M15 4v16',
    'handovers' => 'M3 7h18v13H3z M8 7V4h8v3 M8 13h8 M12 10v6',
];
?>
<section class="rt-overview" data-role-overview="<?= h($role) ?>">
    <div class="rt-command-bar">
        <div>
            <p class="eyebrow">Your work at a glance</p>
            <h2>At a glance</h2>
            <p>Counts and recent records reflect the access assigned to your account.</p>
        </div>
        <nav class="rt-command-actions" aria-label="Quick role actions">
            <?php foreach (array_slice($rtActions, 0, 3) as [$rtLabel, $rtNote, $rtUrl]): ?>
                <a class="secondary-btn" href="<?= h($rtUrl) ?>"><?= h($rtLabel) ?></a>
            <?php endforeach; ?>
        </nav>
    </div>

    <section class="rt-overview-cards" aria-label="<?= h($title) ?> metrics">
        <?php foreach ($rtCards as $rtIndex => $rtCard): ?>
            <article class="rt-overview-card">
                <div class="rt-overview-card-head">
                    <span><?= h($rtCard['label']) ?></span>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= h($rtSymbols[$rtCard['icon']]) ?>"/></svg>
                </div>
                <strong class="rt-overview-value"><?= h((string) $rtCard['value']) ?></strong>
                <p class="rt-overview-note"><?= h($rtCard['note']) ?></p>
                <details class="rt-help-tip<?= $rtIndex > 1 ? ' tip-align-end' : '' ?>">
                    <summary aria-label="Explain <?= h($rtCard['label']) ?>" aria-describedby="rt-overview-tip-<?= $rtIndex ?>">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5 M12 7h.01"/></svg>
                    </summary>
                    <span class="rt-help-tooltip" id="rt-overview-tip-<?= $rtIndex ?>" role="tooltip"><?= h($rtCard['tip']) ?></span>
                </details>
            </article>
        <?php endforeach; ?>
    </section>

    <div class="rt-overview-columns">
        <section class="rt-overview-section" aria-labelledby="rt-overview-actions">
            <h2 id="rt-overview-actions">Next actions</h2>
            <div class="rt-overview-actions">
                <?php foreach ($rtActions as [$rtLabel, $rtNote, $rtUrl, $rtIcon]): ?>
                    <a href="<?= h($rtUrl) ?>">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= h($rtSymbols[$rtIcon]) ?>"/></svg>
                        <span><strong><?= h($rtLabel) ?></strong><small><?= h($rtNote) ?></small></span>
                        <span class="rt-overview-arrow" aria-hidden="true">→</span>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php if ($canonicalRole === RT_ROLE_FRONT_DESK): ?>
                <form class="rt-overview-search" method="get" action="staff_home.php">
                    <input type="hidden" name="view" value="cash">
                    <label for="overview-bill-search">Ticket code, tracking code or bill number
                        <input id="overview-bill-search" type="search" name="q" maxlength="100" autocomplete="off">
                    </label>
                    <button type="submit">Find bill</button>
                </form>
                <p class="rt-overview-footnote">Counter cash only. Online payment is not available in this workspace.</p>
            <?php endif; ?>
        </section>

        <?php if ($rtRowsTitle !== ''): ?>
            <section class="rt-overview-section" aria-labelledby="rt-overview-records">
                <div class="rt-overview-section-head">
                    <div>
                        <h2 id="rt-overview-records"><?= h($rtRowsTitle) ?></h2>
                        <?php if ($rtRowsNote !== ''): ?><p><?= h($rtRowsNote) ?></p><?php endif; ?>
                    </div>
                    <?php if ($canonicalRole === RT_ROLE_FRONT_DESK): ?>
                        <a href="staff_home.php?view=drafts">All drafts</a>
                    <?php elseif ($canonicalRole === RT_ROLE_COURIER): ?>
                        <a href="staff_home.php?view=queue">Open manifest</a>
                    <?php else: ?>
                        <a href="staff_home.php?view=queue">Open queue</a>
                    <?php endif; ?>
                </div>
                <?php if (!$rtRows): ?>
                    <div class="rt-overview-empty"><?= h($rtEmptyText) ?></div>
                <?php else: ?>
                    <div class="rt-overview-records">
                        <?php foreach (array_slice($rtRows, 0, 4) as $rtRow): ?>
                            <article class="rt-overview-record">
                                <?php if ($rtRowsType === 'draft'): ?>
                                    <div>
                                        <strong><a href="intake_create.php?id=<?= (int) $rtRow['ticket_id'] ?>">Draft #<?= (int) $rtRow['ticket_id'] ?></a></strong>
                                        <small><?= h($rtRow['customer_name'] ?? 'Customer not linked') ?> · <?= h($rtRow['branch_name']) ?></small>
                                    </div>
                                    <span><?= h(workspaceDate($rtRow['created_at'])) ?></span>
                                <?php elseif ($rtRowsType === 'transfer'): ?>
                                    <div>
                                        <strong><?= h($rtRow['transfer_code']) ?></strong>
                                        <small><?= h($rtRow['item_code']) ?> · <?= h($rtRow['origin']) ?> → <?= h($rtRow['destination']) ?></small>
                                    </div>
                                    <span class="rt-overview-status"><?= h(ucwords(strtolower(str_replace('_', ' ', $rtRow['item_status'])))) ?></span>
                                <?php else: ?>
                                    <div>
                                        <strong><a href="device.php?id=<?= (int) $rtRow['ticket_device_id'] ?>&amp;return=<?= h($rtReturn) ?>"><?= h($rtRow['item_code']) ?></a></strong>
                                        <small><?= h(dashboardDeviceLabel($rtRow)) ?> · <?= h($rtRow['branch_name']) ?></small>
                                    </div>
                                    <div class="rt-overview-record-meta">
                                        <span class="workspace-status status-<?= h(strtolower($rtRow['repair_status'])) ?>"><?= h(dashboardStatusLabel($rtRow['repair_status'])) ?></span>
                                        <small>Updated <?= h(workspaceDate($rtRow['updated_at'])) ?></small>
                                    </div>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </div>
    <?php if ($canonicalRole === RT_ROLE_BRANCH_MANAGER): ?>
    <section class="rt-overview-section rt-map-panel" aria-labelledby="overview-live-map-heading">
        <div class="rt-map-toolbar">
            <div>
                <h2 id="overview-live-map-heading">Live deliveries map</h2>
                <p class="rt-map-sub">Active courier GPS pins and branch locations (refreshes every 10s).</p>
            </div>
            <div class="rt-map-actions">
                <button type="button" class="secondary-btn" id="ov-map-mode-btn">Offline mode: Off</button>
                <a class="secondary-btn" href="deliveries.php">Open deliveries</a>
            </div>
        </div>
        <div id="overview-deliveries-map" class="rt-map-canvas"></div>
        <p class="rt-map-status" id="overview-deliveries-status">Loading live deliveries...</p>
    </section>
    <script>
    window.addEventListener('load', () => {
      const el = document.getElementById('overview-deliveries-map');
      const statusEl = document.getElementById('overview-deliveries-status');
      const modeBtn = document.getElementById('ov-map-mode-btn');
      if (!el || !window.RepairTrackMap || !window.L) return;

      let started = false;
      function bootMap() {
        if (started) return;
        started = true;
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
              inst.map.fitBounds(bounds, { padding: [36, 36], maxZoom: 15 });
              fitted = true;
            }

            const totalRuns = (data.deliveries || []).length;
            statusEl.textContent = totalRuns === 0
              ? 'No active deliveries.'
              : `${liveCount} of ${totalRuns} active delivery run(s) sharing live GPS.`;
          } catch {}
        }

        refresh();
        setInterval(() => {
          if (!document.hidden) refresh();
        }, 10000);
      }

      if (typeof IntersectionObserver === 'function') {
        const observer = new IntersectionObserver((entries) => {
          if (entries.some((entry) => entry.isIntersecting)) {
            observer.disconnect();
            bootMap();
          }
        }, { rootMargin: '120px' });
        observer.observe(el);
      } else {
        bootMap();
      }
    });
    </script>
    <?php endif; ?>
</section>
