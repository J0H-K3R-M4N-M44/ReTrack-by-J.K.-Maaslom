<?php use App\Core\Helpers; ?>
<ul class="nav rt-tabs mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabAudit" type="button">Audit Trail <span class="badge rounded-pill bg-light text-secondary border ms-1"><?= count($auditLogs) ?></span></button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabEmail" type="button">Email Logs <span class="badge rounded-pill bg-light text-secondary border ms-1"><?= count($emailLogs) ?></span></button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabSms" type="button">Simulated SMS <span class="badge rounded-pill bg-light text-secondary border ms-1"><?= count($smsLogs) ?></span></button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabQr" type="button">QR Activity <span class="badge rounded-pill bg-light text-secondary border ms-1"><?= count($qrLogs ?? []) ?></span></button></li>
</ul>

<div class="tab-content">
    <div class="tab-pane fade show active" id="tabAudit">
        <div class="card">
            <div class="rt-table-wrap">
                <table class="table table-sm table-hover align-middle" data-paginate="15">
                    <thead>
                        <tr>
                            <th style="width:14%;">Timestamp</th>
                            <th style="width:14%;">Actor</th>
                            <th style="width:9%;" class="d-none d-lg-table-cell">Role</th>
                            <th style="width:16%;">Action</th>
                            <th style="width:8%;">Ticket</th>
                            <th style="width:30%;" class="d-none d-md-table-cell">Details</th>
                            <th style="width:9%;" class="d-none d-xl-table-cell">IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($auditLogs as $log): ?>
                            <tr>
                                <td class="small text-muted"><?= Helpers::e(Helpers::formatDateTime($log['created_at'])) ?></td>
                                <td class="fw-medium small text-truncate"><?= Helpers::e($log['actor_name']) ?></td>
                                <td class="d-none d-lg-table-cell"><span class="badge bg-light text-secondary border text-uppercase"><?= Helpers::e($log['actor_role']) ?></span></td>
                                <td class="font-monospace small text-truncate"><?= Helpers::e($log['action']) ?></td>
                                <td class="font-monospace text-primary small"><?= Helpers::e($log['ticket_code'] ?? '—') ?></td>
                                <td class="small d-none d-md-table-cell"><?= Helpers::e($log['details']) ?></td>
                                <td class="small text-muted font-monospace d-none d-xl-table-cell"><?= Helpers::e($log['ip_address']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tabEmail">
        <div class="card">
            <div class="rt-table-wrap">
                <table class="table table-sm table-hover align-middle" data-paginate="15">
                    <thead>
                        <tr>
                            <th style="width:14%;">Timestamp</th>
                            <th style="width:8%;">Ticket</th>
                            <th style="width:18%;">Recipient</th>
                            <th style="width:24%;">Subject</th>
                            <th style="width:10%;" class="d-none d-lg-table-cell">Event</th>
                            <th style="width:8%;" class="text-center">Status</th>
                            <th style="width:18%;" class="d-none d-xl-table-cell">Note</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($emailLogs as $e): ?>
                            <tr>
                                <td class="small text-muted"><?= Helpers::e(Helpers::formatDateTime($e['created_at'])) ?></td>
                                <td class="font-monospace text-primary small"><?= Helpers::e($e['ticket_code'] ?? '—') ?></td>
                                <td class="small text-truncate"><?= Helpers::e($e['recipient_email']) ?></td>
                                <td class="small fw-medium text-truncate"><?= Helpers::e($e['subject']) ?></td>
                                <td class="small d-none d-lg-table-cell"><?= Helpers::e($e['event_type']) ?></td>
                                <td class="text-center"><span class="badge rounded-pill <?= $e['status'] === 'sent' ? 'bg-success-subtle text-success' : ($e['status'] === 'failed' ? 'bg-danger-subtle text-danger' : 'bg-light text-secondary border') ?>"><?= Helpers::e($e['status']) ?></span></td>
                                <td class="small text-muted text-truncate d-none d-xl-table-cell"><?= Helpers::e($e['error_message']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tabSms">
        <div class="card">
            <div class="rt-table-wrap">
                <table class="table table-sm table-hover align-middle" data-paginate="15">
                    <thead>
                        <tr>
                            <th style="width:15%;">Timestamp</th>
                            <th style="width:8%;">Ticket</th>
                            <th style="width:14%;">Phone</th>
                            <th style="width:12%;" class="d-none d-lg-table-cell">Event</th>
                            <th style="width:42%;">Message</th>
                            <th style="width:9%;" class="d-none d-md-table-cell">Provider</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($smsLogs as $s): ?>
                            <tr>
                                <td class="small text-muted"><?= Helpers::e(Helpers::formatDateTime($s['created_at'])) ?></td>
                                <td class="font-monospace text-primary small"><?= Helpers::e($s['ticket_code'] ?? '—') ?></td>
                                <td class="small font-monospace"><?= Helpers::e($s['recipient_number']) ?></td>
                                <td class="small d-none d-lg-table-cell"><?= Helpers::e($s['event_type']) ?></td>
                                <td class="small"><?= Helpers::e($s['message']) ?></td>
                                <td class="d-none d-md-table-cell"><span class="badge bg-primary-subtle text-primary"><?= Helpers::e($s['provider']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tabQr">
        <div class="card">
            <div class="rt-table-wrap">
                <table class="table table-sm table-hover align-middle" data-paginate="15">
                    <thead>
                        <tr>
                            <th style="width:18%;">Timestamp</th>
                            <th style="width:10%;">Ticket</th>
                            <th style="width:20%;">Actor</th>
                            <th style="width:14%;">Action</th>
                            <th style="width:22%;">Result</th>
                            <th style="width:16%;" class="d-none d-md-table-cell">IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (($qrLogs ?? []) as $q): ?>
                            <tr>
                                <td class="small text-muted"><?= Helpers::e(Helpers::formatDateTime($q['created_at'])) ?></td>
                                <td class="font-monospace text-primary small"><?= Helpers::e($q['ticket_code'] ?? '—') ?></td>
                                <td class="small"><?= Helpers::e($q['actor_name'] ?? ucfirst($q['actor_type'])) ?></td>
                                <td class="font-monospace small"><?= Helpers::e($q['action']) ?></td>
                                <td class="small">
                                    <span class="badge rounded-pill <?= str_starts_with($q['result'], 'ok') || $q['result'] === 'rotated' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' ?>">
                                        <?= Helpers::e($q['result']) ?>
                                    </span>
                                </td>
                                <td class="small text-muted font-monospace d-none d-md-table-cell"><?= Helpers::e($q['ip_address']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
