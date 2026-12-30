<?php
declare(strict_types=1);

require_once __DIR__ . '/repository.php';
require_once __DIR__ . '/../intake/rules.php';
require_once __DIR__ . '/../settings/repository.php';

function staffReportDefinition(string $role): array
{
    return match (rtCanonicalRole($role)) {
        RT_ROLE_TECHNICIAN => [
            'title' => 'Technician report',
            'scope' => 'Milestones on devices currently assigned to you.',
            'metrics' => [
                'started' => ['Repairs started', 'First repair start per device.'],
                'tested' => ['Testing runs', 'Each time a device enters testing.'],
                'ready' => ['Marked ready', 'Transitions to ready for pickup.'],
            ],
        ],
        RT_ROLE_FRONT_DESK => [
            'title' => 'Cash desk report',
            'scope' => 'Counter collections in pesos and device returns across your selected branches.',
            'metrics' => [
                'cash_cents' => ['Gross counter receipts', 'Recorded counter-cash payments on peso bills; excludes refunds and is not a drawer close.'],
                'payments' => ['Payments recorded', 'Each partial payment counts once.'],
                'returned' => ['Devices returned', 'Recorded handovers to customers.'],
            ],
        ],
        RT_ROLE_SUPER_ADMIN => [
            'title' => 'Platform operations report',
            'scope' => 'Read-only aggregate operations across all active branches or a selected branch.',
            'metrics' => [
                'received' => ['Devices received', 'Devices on newly issued tickets.'],
                'started' => ['Repairs started', 'First repair start per device.'],
                'returned' => ['Devices returned', 'Recorded handovers to customers.'],
            ],
        ],
        RT_ROLE_BRANCH_MANAGER => [
            'title' => 'Branch operations report',
            'scope' => 'Track incoming devices, repair starts and customer handovers at your selected branch.',

            'metrics' => [
                'received' => ['Devices received', 'Devices on newly issued tickets.'],
                'started' => ['Repairs started', 'First repair start per device.'],
                'returned' => ['Devices returned', 'Recorded handovers to customers.'],
            ],
        ],
        default => throw new DomainException('Reports are unavailable for this role.'),
    };
}

// A report day runs from midnight to midnight in the Philippines. SQL compares UTC timestamps.
function staffReportPeriod(array $input, ?DateTimeImmutable $now = null): array
{
    $selection = requestText($input, 'days');
    $days = in_array($selection, ['7', '30', '90'], true) ? (int) $selection : 7;
    $manila = new DateTimeZone('Asia/Manila');
    $today = ($now ?? new DateTimeImmutable('now'))->setTimezone($manila)->setTime(0, 0);
    $start = $today->modify('-' . ($days - 1) . ' days');
    $utc = new DateTimeZone('UTC');

    return [
        'days' => $days,
        'start' => $start,
        'today' => $today,
        'fromUtc' => $start->setTimezone($utc)->format('Y-m-d H:i:s'),
        'untilUtc' => $today->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s'),
    ];
}

function staffReportBranch(array $input, array $branches): ?int
{
    $selection = $input['branch'] ?? '';
    if ($selection === '') {
        return count($branches) === 1 ? (int) $branches[0]['branch_id'] : null;
    }
    foreach ($branches as $branch) {
        if ((string) $branch['branch_id'] === $selection) {
            return (int) $branch['branch_id'];
        }
    }
    // A revoked or mistyped branch link must never silently widen to all branches.
    throw new DomainException('This branch is unavailable for your account.');
}

function staffReportLink(int $days, ?int $branchId, int $page = 1, ?string $export = null, int $invPage = 1): string
{
    $query = ['days' => $days];
    if ($branchId !== null) {
        $query['branch'] = $branchId;
    }
    if ($page > 1) {
        $query['page'] = $page;
    }
    if ($invPage > 1) {
        $query['inv_page'] = $invPage;
    }
    if ($export !== null && in_array($export, ['daily', 'inventory'], true)) {
        $query['export'] = $export;
    }
    return 'reports.php?' . http_build_query($query);
}

function staffReportCanViewInventory(array $user): bool
{
    return in_array(rtCanonicalRole((string) ($user['role'] ?? '')), [RT_ROLE_SUPER_ADMIN, RT_ROLE_BRANCH_MANAGER], true);
}

function staffReportActiveRepairDuration(PDO $pdo, string $scope, array $parameters, array $period): array
{
    $query = $pdo->prepare(
        "SELECT
            COUNT(*) AS timed_repairs,
            COALESCE(SUM(TIMESTAMPDIFF(SECOND, repair_started_at, repair_end)), 0) AS repair_seconds
         FROM (
            SELECT
                d.repair_started_at,
                COALESCE(
                    (SELECT MIN(e.created_at)
                     FROM ticket_status_events e
                     WHERE e.ticket_device_id = d.ticket_device_id
                       AND e.to_status IN ('READY_FOR_PICKUP', 'COMPLETED')
                       AND e.created_at >= d.repair_started_at),
                    d.return_handover_at
                ) AS repair_end
            FROM ticket_devices d
            JOIN repair_tickets t ON t.ticket_id = d.ticket_id
            WHERE $scope
              AND d.repair_status = 'COMPLETED'
              AND d.repair_started_at IS NOT NULL
              AND d.return_handover_at >= ?
              AND d.return_handover_at < ?
         ) completed_repairs
         WHERE repair_end IS NOT NULL AND repair_end >= repair_started_at",
    );
    $query->execute([...$parameters, $period['fromUtc'], $period['untilUtc']]);
    $row = $query->fetch(PDO::FETCH_ASSOC);
    $timed = (int) ($row['timed_repairs'] ?? 0);
    $seconds = (int) ($row['repair_seconds'] ?? 0);
    return [
        'timedRepairs' => $timed,
        'activeRepairHours' => $timed > 0 ? $seconds / $timed / 3600 : null,
    ];
}

function staffReportInventoryMovements(PDO $pdo, array $user, array $period, ?int $branchId): array
{
    if (!staffReportCanViewInventory($user)) {
        return ['rows' => [], 'totalMovements' => 0, 'totalIn' => '0.000', 'totalOut' => '0.000', 'skuCount' => 0];
    }
    $canonical = rtCanonicalRole((string) ($user['role'] ?? ''));
    $params = [
        $period['fromUtc'],
        $period['fromUtc'],
        $period['untilUtc'],
        $period['fromUtc'],
        $period['untilUtc'],
        $period['fromUtc'],
        $period['untilUtc'],
        $period['untilUtc'],
        $period['fromUtc'],
        $period['untilUtc'],
    ];
    if ($canonical === RT_ROLE_SUPER_ADMIN) {
        $where = 'b.is_active = 1';
    } else {
        $where = 'b.is_active = 1 AND EXISTS (SELECT 1 FROM user_branch_assignments uba WHERE uba.user_id = ? AND uba.branch_id = b.branch_id)';
        $params[] = (int) $user['user_id'];
    }
    if ($branchId !== null) {
        $where .= ' AND bi.branch_id = ?';
        $params[] = $branchId;
    }
    $sql = "SELECT
                b.branch_id,
                b.branch_code,
                b.branch_name,
                p.part_id,
                p.sku,
                p.part_name,
                CAST(COALESCE(bi.quantity_on_hand, 0) AS DECIMAL(12,3)) AS current_on_hand,
                CAST(COALESCE(SUM(CASE WHEN tx.created_at < ? THEN tx.quantity_delta ELSE 0 END), 0) AS DECIMAL(12,3)) AS opening_qty,
                CAST(COALESCE(SUM(CASE WHEN tx.created_at >= ? AND tx.created_at < ? AND tx.quantity_delta > 0 THEN tx.quantity_delta ELSE 0 END), 0) AS DECIMAL(12,3)) AS stock_in_qty,
                CAST(COALESCE(SUM(CASE WHEN tx.created_at >= ? AND tx.created_at < ? AND tx.quantity_delta < 0 THEN -tx.quantity_delta ELSE 0 END), 0) AS DECIMAL(12,3)) AS stock_out_qty,
                CAST(COALESCE(SUM(CASE WHEN tx.created_at >= ? AND tx.created_at < ? THEN tx.quantity_delta ELSE 0 END), 0) AS DECIMAL(12,3)) AS net_change_qty,
                CAST(COALESCE(SUM(CASE WHEN tx.created_at < ? THEN tx.quantity_delta ELSE 0 END), 0) AS DECIMAL(12,3)) AS closing_qty,
                SUM(CASE WHEN tx.created_at >= ? AND tx.created_at < ? THEN 1 ELSE 0 END) AS movement_count
            FROM branch_inventory bi
            JOIN branches b ON b.branch_id = bi.branch_id
            JOIN parts p ON p.part_id = bi.part_id
            LEFT JOIN inventory_transactions tx
              ON tx.branch_id = bi.branch_id
             AND tx.part_id = bi.part_id
            WHERE $where
            GROUP BY b.branch_id, b.branch_code, b.branch_name, p.part_id, p.sku, p.part_name, bi.quantity_on_hand
            ORDER BY movement_count DESC, b.branch_code ASC, p.sku ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $totalMovements = 0;
    $inMillis = 0;
    $outMillis = 0;
    foreach ($rows as &$row) {
        $row['movement_count'] = (int) $row['movement_count'];
        $totalMovements += $row['movement_count'];
        $inMillis += (int) round(((float) $row['stock_in_qty']) * 1000);
        $outMillis += (int) round(((float) $row['stock_out_qty']) * 1000);
    }
    unset($row);

    return [
        'rows' => $rows,
        'skuCount' => count($rows),
        'totalMovements' => $totalMovements,
        'totalIn' => number_format($inMillis / 1000, 3, '.', ''),
        'totalOut' => number_format($outMillis / 1000, 3, '.', ''),
    ];
}

function staffReportInventoryPage(array $rows, array $input): array
{
    $pages = max(1, (int) ceil(count($rows) / 10));
    $requested = requestText($input, 'inv_page', '1');
    $number = ctype_digit($requested) ? min($pages, max(1, (int) $requested)) : 1;
    $offset = ($number - 1) * 10;
    return [
        'number' => $number,
        'pages' => $pages,
        'rows' => array_slice($rows, $offset, 10),
    ];
}

/** Neutralize spreadsheet formula triggers on untrusted text cells while leaving signed numbers intact. */
function staffReportCsvCell(string $value, bool $isNumeric = false): string
{
    $clean = str_replace("\0", '', $value);
    if (!$isNumeric && $clean !== '' && preg_match('/^(?:[\s\x00-\x1F]*[=+\-@]|[\t\r])/', $clean) === 1) {
        return "'" . $clean;
    }
    return $clean;
}

function staffReportCsvLine(array $cells, array $numericIndexes = []): string
{
    $fh = fopen('php://temp', 'r+');
    if ($fh === false) {
        throw new RuntimeException('Unable to open temporary CSV buffer.');
    }
    $safe = [];
    foreach (array_values($cells) as $index => $cell) {
        $safe[] = staffReportCsvCell((string) $cell, in_array($index, $numericIndexes, true));
    }
    fputcsv($fh, $safe, ',', '"', '\\');
    rewind($fh);
    $line = (string) stream_get_contents($fh);
    fclose($fh);
    return $line;
}

function staffReportBuildDailyCsv(
    array $definition,
    array $report,
    array $period,
    string $shopName,
    string $branchLabel
): string {
    $metrics = $definition['metrics'];
    $out = "\xEF\xBB\xBF";
    $out .= staffReportCsvLine(['Shop', $shopName]);
    $out .= staffReportCsvLine(['Report', $definition['title']]);
    $out .= staffReportCsvLine(['Branch scope', $branchLabel]);
    $out .= staffReportCsvLine([
        'Period (Asia/Manila)',
        $period['start']->format('Y-m-d') . ' to ' . $period['today']->format('Y-m-d'),
    ]);
    $out .= staffReportCsvLine(['Generated (UTC)', gmdate('Y-m-d H:i:s')]);
    if (($report['averageHours'] ?? null) !== null) {
        $out .= staffReportCsvLine([
            'Average intake to return (hours)',
            number_format((float) $report['averageHours'], 2, '.', ''),
        ], [1]);
    }
    if (($report['activeRepairHours'] ?? null) !== null) {
        $out .= staffReportCsvLine([
            'Average repair start to ready (hours)',
            number_format((float) $report['activeRepairHours'], 2, '.', ''),
        ], [1]);
    }
    $out .= "\r\n";

    $header = ['Date (Asia/Manila)'];
    $numericCols = [];
    $colIndex = 1;
    foreach ($metrics as $key => [$label]) {
        $header[] = $key === 'cash_cents' ? $label . ' (PHP)' : $label;
        $numericCols[] = $colIndex++;
    }
    $out .= staffReportCsvLine($header);

    foreach (array_reverse($report['daily'], true) as $day => $values) {
        $row = [$day];
        foreach ($values as $key => $amount) {
            $row[] = $key === 'cash_cents'
                ? number_format(((int) $amount) / 100, 2, '.', '')
                : (string) ((int) $amount);
        }
        $out .= staffReportCsvLine($row, $numericCols);
    }

    $totalsRow = ['TOTAL'];
    foreach ($report['totals'] as $key => $amount) {
        $totalsRow[] = $key === 'cash_cents'
            ? number_format(((int) $amount) / 100, 2, '.', '')
            : (string) ((int) $amount);
    }
    $out .= staffReportCsvLine($totalsRow, $numericCols);
    return $out;
}

function staffReportBuildInventoryCsv(
    array $inventory,
    array $period,
    string $shopName,
    string $branchLabel
): string {
    $out = "\xEF\xBB\xBF";
    $out .= staffReportCsvLine(['Shop', $shopName]);
    $out .= staffReportCsvLine(['Report', 'Consolidated inventory movement ledger']);
    $out .= staffReportCsvLine(['Branch scope', $branchLabel]);
    $out .= staffReportCsvLine([
        'Period (Asia/Manila)',
        $period['start']->format('Y-m-d') . ' to ' . $period['today']->format('Y-m-d'),
    ]);
    $out .= staffReportCsvLine(['Generated (UTC)', gmdate('Y-m-d H:i:s')]);
    $out .= "\r\n";

    $out .= staffReportCsvLine([
        'Branch code',
        'Branch name',
        'SKU',
        'Part name',
        'Opening balance',
        'Stock in (+)',
        'Stock out (-)',
        'Net change',
        'Closing balance',
        'Current on hand',
        'Movements in period',
    ]);
    $numericCols = [4, 5, 6, 7, 8, 9, 10];
    foreach ($inventory['rows'] as $row) {
        $out .= staffReportCsvLine([
            $row['branch_code'],
            $row['branch_name'],
            $row['sku'],
            $row['part_name'],
            $row['opening_qty'],
            $row['stock_in_qty'],
            $row['stock_out_qty'],
            $row['net_change_qty'],
            $row['closing_qty'],
            $row['current_on_hand'],
            (string) $row['movement_count'],
        ], $numericCols);
    }
    return $out;
}

// Callers below supply fixed SQL columns and expressions. User choices are bound as values.
function staffReportDailyRows(
    PDO $pdo,
    string $source,
    string $timestamp,
    string $measures,
    array $parameters,
    array $period,
): array {
    $query = $pdo->prepare(
        "SELECT DATE(CONVERT_TZ($timestamp, '+00:00', '+08:00')) AS day, $measures
         $source AND $timestamp >= ? AND $timestamp < ? GROUP BY day",
    );
    $query->execute([...$parameters, $period['fromUtc'], $period['untilUtc']]);
    return $query->fetchAll();
}

function staffReportOpenBalances(PDO $pdo, string $scope, array $parameters): array
{
    // Each bill contributes its outstanding balance once, including bills with no payments.
    $query = $pdo->prepare(
        "SELECT COUNT(*) AS bills, COALESCE(SUM(balance_cents), 0) AS cents
         FROM (
             SELECT CAST(100 * (
                 COALESCE((
                     SELECT c.amount FROM repair_bill_changes c
                     WHERE c.bill_id = rb.bill_id AND c.change_type = 'CORRECTION'
                     ORDER BY c.bill_change_id DESC LIMIT 1
                 ), rb.total_amount)
                 - COALESCE((
                     SELECT SUM(p.amount) FROM repair_bill_payments p WHERE p.bill_id = rb.bill_id
                 ), 0)
                 + COALESCE((
                     SELECT SUM(c.amount) FROM repair_bill_changes c
                     WHERE c.bill_id = rb.bill_id AND c.change_type = 'REFUND'
                 ), 0)
             ) AS SIGNED) AS balance_cents
             FROM repair_bills rb JOIN repair_tickets t ON t.ticket_id = rb.ticket_id
             WHERE $scope AND t.case_state = 'OPEN' AND rb.bill_status = 'ISSUED' AND rb.currency = 'PHP'
         ) balances WHERE balance_cents > 0",
    );
    $query->execute($parameters);
    $row = $query->fetch();
    return ['bills' => (int) $row['bills'], 'cents' => (int) $row['cents']];
}

function staffReportSelectedChoices(string $summary, array $choices): array
{
    $summary = str_replace(["\r\n", "\r"], "\n", $summary);
    if (!str_starts_with($summary, 'Selected: ')) {
        return [];
    }
    $parts = explode("\nDetails: ", substr($summary, 10), 2);
    $selected = explode('; ', $parts[0]);
    if (array_diff($selected, $choices)) {
        return [];
    }
    return array_values(array_unique($selected));
}

/** Only manager/admin reports include demand analysis; old free-text is never guessed. */
function staffReportDemandBreakdown(PDO $pdo, string $scope, array $parameters, array $period): array
{
    $query = $pdo->prepare(
        "SELECT d.reported_symptoms, d.condition_notes
         FROM ticket_devices d JOIN repair_tickets t ON t.ticket_id = d.ticket_id
         WHERE $scope AND t.issued_at >= ? AND t.issued_at < ?",
    );
    $query->execute([...$parameters, $period['fromUtc'], $period['untilUtc']]);
    $problems = [];
    $damage = [];
    foreach ($query->fetchAll() as $device) {
        foreach (staffReportSelectedChoices((string) $device['reported_symptoms'], intakeProblemChoices()) as $choice) {
            if ($choice !== 'Other') {
                $problems[$choice] = ($problems[$choice] ?? 0) + 1;
            }
        }
        foreach (staffReportSelectedChoices((string) $device['condition_notes'], intakeConditionChoices()) as $choice) {
            if (!in_array($choice, ['Other', 'No visible damage'], true)) {
                $damage[$choice] = ($damage[$choice] ?? 0) + 1;
            }
        }
    }
    arsort($problems);
    arsort($damage);

    $categoryQuery = $pdo->prepare(
        "SELECT th.request_category, COUNT(*) AS total
         FROM customer_interaction_threads th
         JOIN ticket_devices d ON d.ticket_device_id = th.ticket_device_id
         JOIN repair_tickets t ON t.ticket_id = d.ticket_id
         WHERE $scope AND th.thread_type IN ('UPGRADE', 'CUSTOMIZATION')
           AND th.request_category IS NOT NULL
           AND th.created_at >= ? AND th.created_at < ?
         GROUP BY th.request_category
         ORDER BY total DESC, MIN(th.thread_id) ASC",
    );
    $categoryQuery->execute([...$parameters, $period['fromUtc'], $period['untilUtc']]);
    $requestCategories = [];
    foreach ($categoryQuery->fetchAll() as $row) {
        $requestCategories[$row['request_category']] = (int) $row['total'];
    }

    $requests = $pdo->prepare(
        "SELECT th.thread_type, COUNT(*) AS total
         FROM customer_interaction_threads th
         JOIN ticket_devices d ON d.ticket_device_id = th.ticket_device_id
         JOIN repair_tickets t ON t.ticket_id = d.ticket_id
         WHERE $scope AND th.thread_type IN ('UPGRADE', 'CUSTOMIZATION')
           AND th.created_at >= ? AND th.created_at < ?
         GROUP BY th.thread_type",
    );
    $requests->execute([...$parameters, $period['fromUtc'], $period['untilUtc']]);
    $requestCounts = ['UPGRADE' => 0, 'CUSTOMIZATION' => 0];
    foreach ($requests->fetchAll() as $row) {
        $requestCounts[$row['thread_type']] = (int) $row['total'];
    }
    return ['problems' => $problems, 'damage' => $damage, 'upgradeRequests' => $requestCounts,
        'requestCategories' => $requestCategories];
}

function loadStaffReport(PDO $pdo, array $user, array $period, ?int $branchId): array
{
    if (!consoleCanViewReports($user)) {
        throw new DomainException('Reports are unavailable for this role.');
    }
    $role = (string) $user['role'];
    $canonicalRole = rtCanonicalRole($role);
    $definition = staffReportDefinition($role);
    if ($canonicalRole === RT_ROLE_SUPER_ADMIN) {
        // Platform reports are aggregate/read-only; they do not grant repair-record access.
        $scope = "t.record_stage = 'ISSUED' AND t.accountable_branch_id IN (
            SELECT branch_id FROM branches WHERE is_active = 1
        )";
        $parameters = [];
    } else {
        [$scope, $parameters] = consoleScope($user);
    }
    if ($branchId !== null) {
        $scope .= ' AND t.accountable_branch_id = ?';
        $parameters[] = $branchId;
    }
    $devices = "FROM ticket_devices d JOIN repair_tickets t ON t.ticket_id = d.ticket_id WHERE $scope";
    $groups = [];
    $statusCounts = [];
    $balance = null;
    $returnSeconds = 0;
    $timedReturns = 0;

    if ($canonicalRole === RT_ROLE_FRONT_DESK) {
        // The payment record owns the money. Joining it to the devices would multiply a multi-device bill.
        $payments = "FROM repair_bill_payments p
            JOIN repair_bills rb ON rb.bill_id = p.bill_id
            JOIN repair_tickets t ON t.ticket_id = rb.ticket_id
            WHERE $scope AND rb.currency = 'PHP' AND rb.bill_status IN ('ISSUED', 'VOIDED')
            AND p.payment_method = 'COUNTER_CASH'";
        $groups[] = staffReportDailyRows($pdo, $payments, 'p.received_at',
            'CAST(100 * SUM(p.amount) AS SIGNED) AS cash_cents, COUNT(*) AS payments', $parameters, $period);
        $balance = staffReportOpenBalances($pdo, $scope, $parameters);
    } else {
        $groups[] = consoleStartsByDay($pdo, $scope, $parameters, $period['fromUtc'], $period['untilUtc']);
        $statusSource = $devices;
        if ($canonicalRole === RT_ROLE_TECHNICIAN) {
            $statusSource .= ' AND ' . consoleActiveSql();
        }
        $query = $pdo->prepare("SELECT d.repair_status, COUNT(*) AS total $statusSource
            GROUP BY d.repair_status ORDER BY d.repair_status");
        $query->execute($parameters);
        $statusCounts = $query->fetchAll();
    }

    if ($canonicalRole === RT_ROLE_TECHNICIAN) {
        // Same-stage notes leave the stage unchanged. Re-entering testing starts a new test run.
        $events = "FROM ticket_status_events e
            JOIN ticket_devices d ON d.ticket_device_id = e.ticket_device_id
            JOIN repair_tickets t ON t.ticket_id = d.ticket_id
            WHERE $scope AND e.to_status IN ('TESTING', 'READY_FOR_PICKUP')
            AND (e.from_status IS NULL OR e.from_status <> e.to_status)";
        $groups[] = staffReportDailyRows($pdo, $events, 'e.created_at',
            "SUM(e.to_status = 'TESTING') AS tested, SUM(e.to_status = 'READY_FOR_PICKUP') AS ready",
            $parameters, $period);
    } else {
        $handoverMeasures = 'COUNT(*) AS returned';
        if ($canonicalRole !== RT_ROLE_FRONT_DESK) {
            $groups[] = staffReportDailyRows($pdo, $devices, 't.issued_at', 'COUNT(*) AS received', $parameters, $period);
            // Average over devices with both valid timestamps, even when intake was before this period.
            $handoverMeasures .= ', SUM(d.return_handover_at >= t.issued_at) AS timed_returns,
                SUM(GREATEST(0, TIMESTAMPDIFF(SECOND, t.issued_at, d.return_handover_at))) AS return_seconds';
        }
        $groups[] = staffReportDailyRows($pdo, $devices, 'd.return_handover_at', $handoverMeasures, $parameters, $period);
    }

    // Fill every calendar day first so quiet dates stay visible in both the chart and the table.
    $totals = array_fill_keys(array_keys($definition['metrics']), 0);
    $daily = [];
    for ($date = $period['start']; $date <= $period['today']; $date = $date->modify('+1 day')) {
        $daily[$date->format('Y-m-d')] = $totals;
    }
    foreach ($groups as $rows) {
        foreach ($rows as $row) {
            foreach ($totals as $metric => $unused) {
                if (isset($row[$metric])) {
                    $value = (int) $row[$metric];
                    $daily[$row['day']][$metric] = $value;
                    $totals[$metric] += $value;
                }
            }
            $returnSeconds += (int) ($row['return_seconds'] ?? 0);
            $timedReturns += (int) ($row['timed_returns'] ?? 0);
        }
    }
    $repairDuration = $canonicalRole !== RT_ROLE_FRONT_DESK
        ? staffReportActiveRepairDuration($pdo, $scope, $parameters, $period)
        : ['timedRepairs' => 0, 'activeRepairHours' => null];
    $inventoryMovements = staffReportCanViewInventory($user)
        ? staffReportInventoryMovements($pdo, $user, $period, $branchId)
        : null;
    return [
        'daily' => $daily,
        'totals' => $totals,
        'statusCounts' => $statusCounts,
        'balance' => $balance,
        'timedReturns' => $timedReturns,
        'averageHours' => $timedReturns ? $returnSeconds / $timedReturns / 3600 : null,
        'timedRepairs' => $repairDuration['timedRepairs'],
        'activeRepairHours' => $repairDuration['activeRepairHours'],
        'inventory' => $inventoryMovements,
        'demand' => in_array($canonicalRole, [RT_ROLE_SUPER_ADMIN, RT_ROLE_BRANCH_MANAGER], true)
            ? staffReportDemandBreakdown($pdo, $scope, $parameters, $period)
            : null,
    ];
}

function staffReportValue(string $metric, int $amount): string
{
    if ($metric === 'cash_cents') {
        return '₱' . number_format(intdiv($amount, 100)) . '.' . str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
    return number_format($amount);
}

function staffReportChart(array $daily, string $metric): array
{
    // At most seven selectable bars, even on the 90-day view.
    $daysPerBar = match (count($daily)) {
        30 => 5,
        90 => 15,
        default => 1,
    };
    $bars = [];
    foreach (array_chunk($daily, $daysPerBar, true) as $days) {
        $first = new DateTimeImmutable(array_key_first($days));
        $last = new DateTimeImmutable(array_key_last($days));
        $label = $first->format('M j');
        $date = $first->format('M j, Y');
        if ($first != $last) {
            $label .= '–' . $last->format($first->format('Y-m') === $last->format('Y-m') ? 'j' : 'M j');
            $date .= ' – ' . $last->format('M j, Y');
        }
        $bars[] = ['label' => $label, 'date' => $date, 'total' => array_sum(array_column($days, $metric))];
    }
    return $bars;
}

function staffReportPage(array $daily, array $input): array
{
    $pages = (int) ceil(count($daily) / 10);
    $requested = requestText($input, 'page', '1');
    $number = ctype_digit($requested) ? min($pages, max(1, (int) $requested)) : 1;
    $offset = ($number - 1) * 10;
    return [
        'number' => $number,
        'pages' => $pages,
        'rows' => array_slice(array_reverse($daily, true), $offset, 10, true),
    ];
}
