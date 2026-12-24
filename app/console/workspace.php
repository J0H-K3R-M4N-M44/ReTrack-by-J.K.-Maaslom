<?php
declare(strict_types=1);

require_once __DIR__ . '/../authorization/policy.php';
require_once __DIR__ . '/evidence.php';

function technicianActiveLimit(): int
{
    $file = __DIR__ . '/../../config/config.php';
    $config = is_file($file) ? require $file : [];
    return max(1, min(50, (int) ($config['technician_active_limit'] ?? 5)));
}
function consoleActiveSql(): string
{
    return "t.case_state = 'OPEN' AND d.repair_status NOT IN ('COMPLETED', 'CANCELLED')";
}

function consoleCanViewReports(array $user): bool
{
    $role = (string) ($user['role'] ?? '');
    return rtRoleHasCapability($role, 'platform.reports.view') ||
        rtRoleHasCapability($role, 'branch.reports.view') ||
        rtRoleHasCapability($role, 'cash.report.view') ||
        rtRoleHasCapability($role, 'repair.own_reports.view');
}

// Old bookmarks and console view links open the same report with the same filters.
function redirectToStaffReport(array $input): never
{
    $filters = array_intersect_key($input, array_flip(['days', 'branch', 'page']));
    $query = http_build_query($filters);
    header('Location: reports.php' . ($query === '' ? '' : '?' . $query));
    exit();
}

function consoleView(array $user, array $input): string
{
    $role = (string) ($user['role'] ?? '');
    $allowed = ['overview'];
    if (rtRoleHasCapability($role, 'repair.queue.manage') ||
        rtRoleHasCapability($role, 'repair.assigned.view') ||
        rtRoleHasCapability($role, 'branch.readonly.view') ||
        rtRoleHasCapability($role, 'delivery.assigned.view')) {
        $allowed[] = 'queue';
        $allowed[] = 'history';
    }
    if (rtRoleHasCapability($role, 'repair.queue.manage') ||
        rtRoleHasCapability($role, 'repair.assigned.view') ||
        rtRoleHasCapability($role, 'branch.readonly.view')) {
        $allowed[] = 'board';
    }
    if (rtRoleHasCapability($role, 'intake.register')) {
        $allowed[] = 'drafts';
    }
    if (rtRoleHasCapability($role, 'billing.issue') ||
        rtRoleHasCapability($role, 'billing.payment.record') ||
        rtRoleHasCapability($role, 'billing.pickup.complete')) {
        $allowed[] = 'cash';
    }
    if (consoleCanViewEvidence($user)) {
        $allowed[] = 'evidence';
    }
    $view = requestText($input, 'view');
    return in_array($view, $allowed, true) ? $view : $allowed[0];
}
function workspaceDate(?string $utc): string
{
    if (!$utc) {
        return 'Not recorded';
    }
    return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone('Asia/Manila'))
        ->format('M j, Y · g:i a');
}
// consoleSave locks the technician row before counting, serializing assignments.
function technicianActiveCount(PDO $pdo, int $technicianId): int
{
    $query = $pdo->prepare(
        "SELECT COUNT(*) FROM ticket_devices d
        JOIN repair_tickets t ON t.ticket_id = d.ticket_id
        WHERE d.assigned_technician_id = ? AND t.record_stage = 'ISSUED' AND " . consoleActiveSql(),
    );
    $query->execute([$technicianId]);
    return (int) $query->fetchColumn();
}
// Both the queue preview and the full report count the first recorded start of each device.
function consoleStartsByDay(PDO $pdo, string $scope, array $params, string $fromUtc, string $untilUtc): array
{
    $query = $pdo->prepare("SELECT DATE(CONVERT_TZ(d.repair_started_at, '+00:00', '+08:00')) AS day,
        COUNT(*) AS started FROM ticket_devices d JOIN repair_tickets t ON t.ticket_id = d.ticket_id
        WHERE $scope AND d.repair_started_at >= ? AND d.repair_started_at < ? GROUP BY day");
    $query->execute([...$params, $fromUtc, $untilUtc]);
    return $query->fetchAll();
}

function consoleStartTrend(PDO $pdo, array $user): array
{
    [$scope, $params] = consoleScope($user);
    $today = new DateTimeImmutable('today', new DateTimeZone('Asia/Manila'));
    $from = $today->modify('-6 days');
    $rows = consoleStartsByDay(
        $pdo, $scope, $params,
        $from->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
        $today->modify('+1 day')->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
    );
    $totals = array_column($rows, 'started', 'day');
    $days = [];
    for ($offset = 0; $offset < 7; $offset++) {
        $day = $from->modify('+' . $offset . ' days');
        $days[] = [
            'label' => $day->format('M j'),
            'date' => $day->format('F j, Y'),
            'total' => (int) ($totals[$day->format('Y-m-d')] ?? 0),
        ];
    }
    return $days;
}
function consoleCashDesk(PDO $pdo, array $user, array $input): array
{
    if (!rtRoleHasCapability((string) ($user['role'] ?? ''), 'billing.issue') &&
        !rtRoleHasCapability((string) ($user['role'] ?? ''), 'billing.payment.record') &&
        !rtRoleHasCapability((string) ($user['role'] ?? ''), 'billing.pickup.complete')) {
        throw new DomainException('This role cannot open the cash desk.');
    }
    $term = likePattern(mb_substr(trim(requestText($input, 'q')), 0, 100));
    $sql = "SELECT rb.bill_id, rb.bill_number, rb.bill_status,
        COALESCE((SELECT c.amount FROM repair_bill_changes c WHERE c.bill_id = rb.bill_id
            AND c.change_type = 'CORRECTION' ORDER BY c.bill_change_id DESC LIMIT 1), rb.total_amount) AS total_amount,
        rb.currency,
        rb.issued_at, t.ticket_code, t.portal_code, b.branch_name,
        COALESCE((SELECT SUM(p.amount) FROM repair_bill_payments p WHERE p.bill_id = rb.bill_id), 0)
        - COALESCE((SELECT SUM(c.amount) FROM repair_bill_changes c WHERE c.bill_id = rb.bill_id
            AND c.change_type = 'REFUND'), 0) AS amount_paid
        FROM repair_bills rb JOIN repair_tickets t ON t.ticket_id = rb.ticket_id
        JOIN branches b ON b.branch_id = t.accountable_branch_id AND b.is_active = 1
        WHERE t.record_stage = 'ISSUED' AND rb.bill_status <> 'DRAFT'
        AND EXISTS (SELECT 1 FROM user_branch_assignments a WHERE a.user_id = ? AND a.branch_id = b.branch_id)
        AND (t.ticket_code LIKE ? ESCAPE '!' OR t.portal_code LIKE ? ESCAPE '!' OR rb.bill_number LIKE ? ESCAPE '!')";
    return dashboardPage(
        $pdo,
        $sql,
        [(int) $user['user_id'], $term, $term, $term],
        'issued_at DESC, bill_id DESC',
        requestText($input, 'page', '1'),
    );
}

function consoleDisplayMode(array $input): string
{
    return requestText($input, 'mode') === 'cards' ? 'cards' : 'default';
}

// Keep only known list parameters. Never accept an arbitrary return URL.
function workspaceReturnQuery(array $user, string $raw): string
{
    parse_str($raw, $input);
    $params = [
        'view' => consoleView($user, $input),
        'q' => mb_substr(requestText($input, 'q'), 0, 100),
        'status' => consoleStatusFilter($input),
        'page' => max(1, (int) requestText($input, 'page', '1')),
    ];
    if (consoleDisplayMode($input) === 'cards') {
        $params['mode'] = 'cards';
    }
    return http_build_query($params);
}
