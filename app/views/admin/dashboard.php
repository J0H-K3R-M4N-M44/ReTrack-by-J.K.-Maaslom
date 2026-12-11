<?php
use App\Core\Csrf;
use App\Core\Helpers;

$totalStatusTickets = array_reduce($charts['status'], fn($c, $r) => $c + (int) $r['cnt'], 0);
$maxStatusCount = max(1, ...array_map(fn($r) => (int) $r['cnt'], $charts['status'] ?: [['cnt' => 1]]));
?>
<style>
/* Fit-to-viewport zero-scroll Admin Dashboard with distinct elevated cards */
@media (min-width: 992px) {
    body:has(.rt-admin-fit) {
        overflow: hidden;
        height: 100vh;
    }
    body:has(.rt-admin-fit) main {
        padding-top: 12px !important;
        padding-bottom: 12px !important;
        height: calc(100vh - var(--tb-height, 72px));
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }
    body:has(.rt-admin-fit) .rt-footer {
        display: none;
    }
}

.rt-admin-fit {
    display: flex;
    flex-direction: column;
    gap: 12px;
    height: 100%;
    min-height: 0;
}

.rt-dash-card {
    background: #ffffff;
    border: 1px solid #cbd5e1 !important;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06) !important;
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

.rt-dash-kpi {
    padding: 12px 16px;
}

.rt-dash-grid {
    flex: 1 1 auto;
    min-height: 0;
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    grid-template-rows: repeat(2, minmax(0, 1fr));
    gap: 12px;
}

@media (max-width: 991.98px) {
    .rt-dash-grid {
        grid-template-columns: 1fr;
        grid-template-rows: auto;
    }
    .rt-dash-chart-body {
        height: 220px;
    }
}

.rt-dash-card-head {
    padding: 10px 14px;
    border-bottom: 1px solid #e2e8f0;
    background: #ffffff;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    font-size: 0.86rem;
    font-weight: 600;
    color: #0f172a;
    flex-shrink: 0;
}

.rt-dash-chart-body {
    flex: 1 1 auto;
    min-height: 0;
    padding: 10px 14px;
    position: relative;
}

.rt-stage-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 6px 16px;
    height: 100%;
    align-content: start;
}
</style>

<div class="rt-admin-fit">
    <!-- Row 1: 4 Distinct KPI Cards (No bulky header above -> zero scroll) -->
    <div class="row g-3 flex-shrink-0">
        <div class="col-xl-3 col-sm-6">
            <div class="card rt-dash-card rt-dash-kpi h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="kpi-label">
                            Open Tickets
                            <?php if (!empty($activeBranch)): ?>
                                <span class="badge bg-primary-subtle text-primary ms-1"><?= Helpers::e($activeBranch['code']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="kpi-value mt-1" style="font-size:1.45rem;"><?= number_format($kpi['open_tickets']) ?></div>
                        <div class="small text-muted">
                            <a href="<?= Helpers::e(Helpers::url('/admin/quotes' . (!empty($activeBranch) ? '?branch_id=' . (int) $activeBranch['id'] : ''))) ?>" class="text-primary text-decoration-none fw-medium">
                                <?= (int) $kpi['pending_quotes'] ?> pending quote<?= (int) $kpi['pending_quotes'] === 1 ? '' : 's' ?>
                            </a>
                        </div>
                    </div>
                    <span class="kpi-icon bg-primary-subtle text-primary"><i class="bi bi-ticket-perforated"></i></span>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="card rt-dash-card rt-dash-kpi h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="kpi-label">Repaired This Month</div>
                        <div class="kpi-value mt-1" style="font-size:1.45rem;"><?= number_format($kpi['repaired_month']) ?></div>
                        <div class="small text-success">Completed devices</div>
                    </div>
                    <span class="kpi-icon bg-success-subtle text-success"><i class="bi bi-check-circle"></i></span>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="card rt-dash-card rt-dash-kpi h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="kpi-label">Total Revenue</div>
                        <div class="kpi-value mt-1" style="font-size:1.45rem;"><?= Helpers::e(Helpers::formatPeso($kpi['total_revenue'])) ?></div>
                        <div class="small text-muted">Collected payments</div>
                    </div>
                    <span class="kpi-icon bg-info-subtle text-info"><i class="bi bi-wallet2"></i></span>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="card rt-dash-card rt-dash-kpi h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="kpi-label">Avg. Repair Time</div>
                        <div class="kpi-value mt-1" style="font-size:1.45rem;"><?= number_format($kpi['avg_repair_hours'], 1) ?> <span class="fs-6 fw-medium text-muted">hrs</span></div>
                        <form method="POST"
                              action="<?= Helpers::e(Helpers::url('/admin/run-expiry-check')) ?>"
                              class="d-inline"
                              data-confirm-title="Run quote expiry check?"
                              data-confirm-text="This sends reminder emails for quotes nearing expiry and expires overdue quotes."
                              data-confirm-btn="Yes, run check"
                              data-loading-text="Checking quotes…">
                            <?= Csrf::field() ?>
                            <button type="submit" class="btn btn-link p-0 small text-danger text-decoration-none fw-medium" style="font-size:0.78rem;">
                                <i class="bi bi-clock-history me-1"></i>Run expiry check
                            </button>
                        </form>
                    </div>
                    <span class="kpi-icon bg-warning-subtle text-warning"><i class="bi bi-stopwatch"></i></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Row 2 & 3: 2x2 Elevated Card Grid (Auto-fills remaining viewport height) -->
    <div class="rt-dash-grid">
        <!-- Card 1: Revenue Over Time -->
        <div class="card rt-dash-card">
            <div class="rt-dash-card-head">
                <span>Revenue Over Time <span class="small text-muted fw-normal ms-1">(₱)</span></span>
                <a href="<?= Helpers::e(Helpers::url('/admin/invoices')) ?>" class="small text-decoration-none fw-medium">Invoices →</a>
            </div>
            <div class="rt-dash-chart-body">
                <canvas id="revenueChart"></canvas>
            </div>
        </div>

        <!-- Card 2: Pipeline by Stage (Compact 2-Column Ranked Bars, Zero Internal Scroll) -->
        <div class="card rt-dash-card">
            <div class="rt-dash-card-head">
                <span>Pipeline by Stage</span>
                <a href="<?= Helpers::e(Helpers::url('/board')) ?>" class="small text-decoration-none fw-medium">Open Board →</a>
            </div>
            <div class="rt-dash-chart-body">
                <?php if (empty($charts['status'])): ?>
                    <div class="text-muted small text-center py-4">No ticket data yet.</div>
                <?php else: ?>
                    <div class="rt-stage-grid">
                        <?php foreach (array_slice($charts['status'], 0, 12) as $row): ?>
                            <?php
                            $cnt = (int) $row['cnt'];
                            $pct = round(($cnt / $maxStatusCount) * 100);
                            ?>
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-1" style="font-size:0.76rem;">
                                    <span class="text-truncate pe-2 fw-medium" title="<?= Helpers::e($row['status']) ?>"><?= Helpers::e($row['status']) ?></span>
                                    <span class="font-monospace fw-semibold text-dark"><?= $cnt ?></span>
                                </div>
                                <div class="progress" style="height:5px;background:#f1f5f9;">
                                    <div class="progress-bar bg-primary" role="progressbar" style="width:<?= $pct ?>%;" aria-valuenow="<?= $cnt ?>" aria-valuemin="0" aria-valuemax="<?= $totalStatusTickets ?>"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Card 3: Tickets per Branch -->
        <div class="card rt-dash-card">
            <div class="rt-dash-card-head">
                <span>Tickets per Branch</span>
                <a href="<?= Helpers::e(Helpers::url('/admin/branches')) ?>" class="small text-decoration-none fw-medium">Manage →</a>
            </div>
            <div class="rt-dash-chart-body">
                <canvas id="branchChart"></canvas>
            </div>
        </div>

        <!-- Card 4: Tickets per Technician -->
        <div class="card rt-dash-card">
            <div class="rt-dash-card-head">
                <span>Tickets per Technician</span>
                <a href="<?= Helpers::e(Helpers::url('/admin/staff')) ?>" class="small text-decoration-none fw-medium">Staff →</a>
            </div>
            <div class="rt-dash-chart-body">
                <canvas id="techChart"></canvas>
            </div>
        </div>
    </div>
</div>

<?php $vendorSection = 'chart_js'; require dirname(__DIR__) . '/components/VendorAssets.php'; ?>
<script>
(function() {
    Chart.defaults.font.family = "'Inter', -apple-system, BlinkMacSystemFont, sans-serif";
    Chart.defaults.color = '#64748b';

    const revData = <?= json_encode($charts['revenue']) ?>;
    const branchData = <?= json_encode($charts['branch']) ?>;
    const techData = <?= json_encode($charts['technician']) ?>;

    function formatDateLabel(isoDate) {
        if (!isoDate) return '';
        const d = new Date(isoDate + 'T00:00:00');
        return d.toLocaleDateString('en-PH', { month: 'short', day: '2-digit', year: 'numeric' });
    }
    function formatPeso(val) {
        return '₱' + Number(val || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    const cleanTooltip = {
        backgroundColor: '#0f172a',
        titleColor: '#f8fafc',
        bodyColor: '#e2e8f0',
        padding: 10,
        cornerRadius: 8,
        displayColors: false
    };

    const subtleGrid = { color: '#f1f5f9', drawBorder: false };

    // 1. Revenue Over Time
    new Chart(document.getElementById('revenueChart'), {
        type: 'line',
        data: {
            labels: revData.map(r => formatDateLabel(r.pay_date)),
            datasets: [{
                label: 'Daily Revenue',
                data: revData.map(r => Number(r.daily_total)),
                borderColor: '#2563eb',
                backgroundColor: 'rgba(37, 99, 235, 0.08)',
                borderWidth: 2.5,
                fill: true,
                tension: 0.3,
                pointBackgroundColor: '#ffffff',
                pointBorderColor: '#2563eb',
                pointBorderWidth: 2,
                pointRadius: 3.5,
                pointHoverRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    ...cleanTooltip,
                    callbacks: {
                        title: ctx => ctx[0].label,
                        label: ctx => 'Revenue: ' + formatPeso(ctx.parsed.y)
                    }
                }
            },
            scales: {
                x: { grid: { display: false } },
                y: {
                    beginAtZero: true,
                    grid: subtleGrid,
                    ticks: { maxTicksLimit: 5, callback: v => '₱' + Number(v).toLocaleString('en-PH') }
                }
            }
        }
    });

    // 2. Tickets per Branch
    new Chart(document.getElementById('branchChart'), {
        type: 'bar',
        data: {
            labels: branchData.map(r => r.label),
            datasets: [{
                label: 'Tickets',
                data: branchData.map(r => Number(r.cnt)),
                backgroundColor: ['#2563eb', '#0d9488', '#4f46e5', '#ea580c'],
                borderRadius: 6,
                barThickness: 24
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    ...cleanTooltip,
                    callbacks: { label: ctx => ctx.parsed.x + ' ticket(s)' }
                }
            },
            scales: {
                x: { beginAtZero: true, grid: subtleGrid, ticks: { precision: 0 } },
                y: { grid: { display: false } }
            }
        }
    });

    // 3. Tickets per Technician
    new Chart(document.getElementById('techChart'), {
        type: 'bar',
        data: {
            labels: techData.map(r => r.label),
            datasets: [{
                label: 'Assigned Tickets',
                data: techData.map(r => Number(r.cnt)),
                backgroundColor: '#2563eb',
                borderRadius: 6,
                barThickness: 22
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    ...cleanTooltip,
                    callbacks: { label: ctx => ctx.parsed.x + ' assigned ticket(s)' }
                }
            },
            scales: {
                x: { beginAtZero: true, grid: subtleGrid, ticks: { precision: 0 } },
                y: { grid: { display: false } }
            }
        }
    });
})();
</script>
