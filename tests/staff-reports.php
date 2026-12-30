<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/console/reports.php';
require_once __DIR__ . '/../app/dashboard_data.php';

function checkReport(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

function reportFixtureInsert(PDO $pdo, string $sql, array $values): int
{
    $pdo->prepare($sql)->execute($values);
    return (int) $pdo->lastInsertId();
}

$pdo = getPDO();
checkReport(str_starts_with($pdo->query('SELECT DATABASE()')->fetchColumn(), 'repairtrack_test_'),
    'Use a disposable repairtrack_test_ database.');
$forBrowser = in_array('--browser-fixture', $argv, true);
$run = bin2hex(random_bytes(4));
$password = bin2hex(random_bytes(16));
$hash = password_hash($password, PASSWORD_DEFAULT);
checkReport(staffReportSelectedChoices("Selected: Cracked screen; Damaged port\nDetails: rear port loose", intakeConditionChoices()) ===
    ['Cracked screen', 'Damaged port'], 'Structured damage selections are parsed without free-text details');
checkReport(staffReportSelectedChoices('Customer says the screen is cracked', intakeConditionChoices()) === [],
    'Legacy free-text is not guessed into a damage category');
checkReport(staffReportSelectedChoices('Selected: Not a valid category', intakeProblemChoices()) === [],
    'Unknown or tampered categories are excluded from demand totals');
$period = staffReportPeriod([]);
$midnight = new DateTimeImmutable($period['fromUtc'], new DateTimeZone('UTC'));
$at = static fn(string $offset): string => $midnight->modify($offset)->format('Y-m-d H:i:s');
$pdo->beginTransaction();

try {
    $branches = [];
    foreach (['market' => 'Sogod Market', 'station' => 'Town Center', 'quiet' => 'Service Annex',
        'outside' => 'External Branch', 'inactive' => 'Closed Branch'] as $key => $name) {
        $branches[$key] = reportFixtureInsert($pdo,
            'INSERT INTO branches (branch_code, branch_name, is_active) VALUES (?, ?, ?)',
            [$run . $key, $name, (int) ($key !== 'inactive')]);
    }
    $staff = [];
    $emails = [];
    foreach (['admin' => 'ADMIN', 'manager' => 'MANAGER', 'tech' => 'TECHNICIAN', 'peer' => 'TECHNICIAN',
        'cash' => 'CASHIER', 'detached' => 'CASHIER', 'viewer' => 'VIEWER',
        'courier' => 'COURIER', 'intake' => 'INTAKE_AGENT'] as $key => $role) {
        $emails[$key] = "$run-$key@example.test";
        $id = reportFixtureInsert($pdo,
            'INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, ?)',
            ['Report ' . $key, $emails[$key], $hash, $role]);
        $staff[$key] = ['user_id' => $id, 'role' => $role];
        if ($key !== 'detached') {
            foreach (['market', 'station', 'quiet', 'inactive'] as $branch) {
                $pdo->prepare('INSERT INTO user_branch_assignments (user_id, branch_id) VALUES (?, ?)')
                    ->execute([$id, $branches[$branch]]);
            }
        }
    }
    $customer = reportFixtureInsert($pdo, 'INSERT INTO customers (full_name, normalized_name) VALUES (?, ?)',
        ['Report fixture', 'report fixture']);
    $ticket = static function (string $branch, string $offset, string $state = 'OPEN')
        use ($pdo, $at, $run, $branches, $customer, $staff): int {
        $issued = $at($offset);
        $localDate = (new DateTimeImmutable($issued, new DateTimeZone('UTC')))
            ->setTimezone(new DateTimeZone('Asia/Manila'))->format('Y-m-d');
        return reportFixtureInsert($pdo,
            "INSERT INTO repair_tickets (ticket_code, record_stage, case_state, customer_id, intake_branch_id,
             accountable_branch_id, accepted_by_user_id, arrival_method, intake_date, issued_at, terms_accepted,
             terms_signature_path, terms_signed_at) VALUES (?, 'ISSUED', ?, ?, ?, ?, ?, 'WALK_IN', ?, ?, 1, 'fixture', ?)",
            [$run . bin2hex(random_bytes(3)), $state, $customer, $branches[$branch], $branches[$branch],
                $staff['manager']['user_id'], $localDate, $issued, $issued]);
    };
    $device = static function (int $id, int $seq, string $owner, ?string $start, ?string $end, string $status)
        use ($pdo, $at, $staff): int {
        return reportFixtureInsert($pdo,
            "INSERT INTO ticket_devices (ticket_id, child_sequence, item_code, device_type_snapshot,
             serial_number_snapshot, reported_symptoms, condition_notes, accessory_checklist_completed,
             repair_status, assigned_technician_id, repair_started_at, return_handover_at, custody_state)
             VALUES (?, ?, ?, 'Laptop', ?, 'No power', 'Intake checked', 1, ?, ?, ?, ?, ?)",
            [$id, $seq, "R-$id-$seq", "R-$id-$seq", $status, $staff[$owner]['user_id'],
                $start === null ? null : $at($start), $end === null ? null : $at($end),
                $end === null ? 'AT_LOCATION' : 'WITH_CUSTOMER']);
    };
    $bill = static function (int $ticketId, string $amount, string $currency = 'PHP', string $status = 'ISSUED')
        use ($pdo, $at, $staff): int {
        return reportFixtureInsert($pdo,
            'INSERT INTO repair_bills (ticket_id, bill_number, bill_status, currency, total_amount,
             prepared_by_user_id, issued_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$ticketId, 'B-' . $ticketId, $status, $currency, $amount, $staff['manager']['user_id'], $at('+0 seconds')]);
    };
    $pay = static function (int $billId, string $amount, string $offset) use ($pdo, $at, $staff): void {
        $pdo->prepare('INSERT INTO repair_bill_payments (bill_id, amount, request_key, received_by_user_id,
            received_at) VALUES (?, ?, ?, ?, ?)')->execute([$billId, $amount, bin2hex(random_bytes(32)),
                $staff['cash']['user_id'], $at($offset)]);
    };

    $multi = $ticket('market', '+0 seconds', 'CLOSED');
    $first = $device($multi, 1, 'tech', '+1 day', '+3 days', 'COMPLETED');
    $second = $device($multi, 2, 'peer', '+1 day', '+3 days', 'COMPLETED');
    $pdo->prepare('UPDATE ticket_devices SET reported_symptoms = ?, condition_notes = ? WHERE ticket_device_id = ?')
        ->execute(["Selected: Will not charge; Overheating\nDetails: intermittent after startup",
            'Selected: Cracked screen; Damaged port', $first]);
    $pdo->prepare("INSERT INTO customer_interaction_threads
        (ticket_device_id, thread_type, subject, request_category, opened_by) VALUES (?, 'UPGRADE', 'Larger SSD', 'STORAGE', 'CUSTOMER')")
        ->execute([$first]);
    foreach ([[$first, 'IN_PROGRESS', 'TESTING'], [$first, 'TESTING', 'TESTING'],
        [$first, 'TESTING', 'IN_PROGRESS'], [$first, 'IN_PROGRESS', 'TESTING'],
        [$first, 'TESTING', 'READY_FOR_PICKUP'], [$first, 'READY_FOR_PICKUP', 'READY_FOR_PICKUP'],
        [$second, 'IN_PROGRESS', 'TESTING']] as [$deviceId, $from, $to]) {
        $pdo->prepare('INSERT INTO ticket_status_events (ticket_device_id, from_status, to_status, created_at)
            VALUES (?, ?, ?, ?)')->execute([$deviceId, $from, $to, $at('+2 days')]);
    }
    $multiBill = $bill($multi, '1000.10');
    $pay($multiBill, '420.05', '+1 day -1 second');
    $pay($multiBill, '580.05', '+1 day');
    $working = $ticket('market', '+4 days');
    $device($working, 1, 'tech', '+6 days', null, 'IN_PROGRESS');
    $older = $ticket('market', '-1 second');
    $device($older, 1, 'tech', '-1 second', null, 'READY_FOR_PICKUP');
    $pay($bill($older, '100.00'), '12.37', '-1 second');
    $otherOpen = $ticket('market', '-17 days');
    $device($otherOpen, 1, 'peer', null, null, 'RECEIVED');
    $bill($otherOpen, '2.37');

    // Open balance must use the latest approved correction and add back recorded refunds.
    $adjustedTicket = $ticket('market', '-3 days');
    $adjustedBill = $bill($adjustedTicket, '100.00');
    $pay($adjustedBill, '60.00', '+1 day');
    $pdo->prepare("INSERT INTO repair_bill_changes
        (bill_id, change_type, amount, reason, actor_user_id, created_at)
        VALUES (?, 'CORRECTION', '90.00', 'First approved correction.', ?, ?),
               (?, 'CORRECTION', '80.00', 'Latest approved correction.', ?, ?),
               (?, 'REFUND', '10.00', 'Approved partial refund.', ?, ?)")
        ->execute([
            $adjustedBill, $staff['manager']['user_id'], $at('+1 day'),
            $adjustedBill, $staff['manager']['user_id'], $at('+1 day'),
            $adjustedBill, $staff['manager']['user_id'], $at('+1 day'),
        ]);

    $voided = $bill($ticket('market', '-15 days'), '2.00', 'PHP', 'VOIDED');
    $pay($voided, '0.10', '+5 days');
    $pay($voided, '1.90', '+7 days'); // Exactly midnight of the next reporting period.
    $pay($bill($ticket('market', '-4 days'), '300.00', 'USD'), '1.50', '+4 days');
    $bill($ticket('market', '-4 days'), '800.00', 'PHP', 'DRAFT');
    $station = $ticket('station', '+2 days');
    $stationDevice = $device($station, 1, 'tech', '+4 days', null, 'READY_FOR_PICKUP');
    $pdo->prepare('UPDATE ticket_devices SET reported_symptoms = ?, condition_notes = ? WHERE ticket_device_id = ?')
        ->execute(['Selected: Will not turn on', 'Selected: Scratched casing', $stationDevice]);
    $pdo->prepare("INSERT INTO customer_interaction_threads
        (ticket_device_id, thread_type, subject, request_category, opened_by)
        VALUES (?, 'CUSTOMIZATION', 'More memory', 'MEMORY', 'CUSTOMER')")
        ->execute([$stationDevice]);
    $pay($bill($station, '40.00'), '9.99', '+6 days');
    foreach (['inactive', 'outside'] as $key) {
        $hidden = $ticket($key, '+1 day', 'CLOSED');
        $device($hidden, 1, 'tech', '+2 days', '+4 days', 'COMPLETED');
        $pay($bill($hidden, '999.00'), '999.00', '+3 days');
    }
    $draft = reportFixtureInsert($pdo, "INSERT INTO repair_tickets (intake_branch_id, accountable_branch_id,
        accepted_by_user_id, arrival_method) VALUES (?, ?, ?, 'WALK_IN')",
        [$branches['market'], $branches['market'], $staff['manager']['user_id']]);
    $device($draft, 1, 'tech', '+2 days', null, 'DRAFT');

    $market = $branches['market'];
    $ops = loadStaffReport($pdo, $staff['admin'], $period, $market);
    checkReport($ops['totals'] === ['received' => 3, 'started' => 3, 'returned' => 2],
        'Multi-device operations totals: ' . json_encode($ops['totals'], JSON_THROW_ON_ERROR));
    checkReport($ops['averageHours'] == 72.0 && $ops['timedReturns'] === 2, 'Turnaround uses valid device returns');
    checkReport($ops['activeRepairHours'] == 36.0 && $ops['timedRepairs'] === 2,
        'Active repair duration averages repair_started_at to first ready/completed event (24h + 48h = 36h).');
    checkReport($ops['demand']['problems'] === ['Will not charge' => 1, 'Overheating' => 1],
        'Demand report counts only selected controlled problem categories');
    checkReport($ops['demand']['damage'] === ['Cracked screen' => 1, 'Damaged port' => 1],
        'Demand report counts selected visible damage categories');
    checkReport($ops['demand']['upgradeRequests'] === ['UPGRADE' => 1, 'CUSTOMIZATION' => 0],
        'Demand report counts upgrade request types within branch scope');
    checkReport($ops['demand']['requestCategories'] === ['STORAGE' => 1],
        'Demand report counts only explicit request categories within branch scope');
    checkReport(!isset($ops['demand']['problems']['Will not turn on']) &&
        !isset($ops['demand']['damage']['Scratched casing']),
        'Selected branch excludes structured demand from another assigned branch');
    checkReport(!isset($ops['demand']['requestCategories']['MEMORY']),
        'Selected branch excludes upgrade categories from another assigned branch');
    $pdo->exec('SAVEPOINT more_returns');
    $device($ticket('market', '-1 day', 'CLOSED'), 1, 'tech', null, '+0 seconds', 'COMPLETED');
    $device($ticket('market', '+3 days', 'CLOSED'), 1, 'tech', null, '+2 days', 'COMPLETED');
    $times = loadStaffReport($pdo, $staff['admin'], $period, $market);
    checkReport($times['averageHours'] == 56.0 && $times['timedReturns'] === 3 && $times['totals']['returned'] === 4,
        'Average weights devices, includes older intakes and excludes reversed date pairs');
    $pdo->exec('ROLLBACK TO SAVEPOINT more_returns');
    checkReport(loadStaffReport($pdo, $staff['manager'], $period, $market) === $ops, 'Manager and admin use the same branch rules');
    $allAssigned = loadStaffReport($pdo, $staff['manager'], $period, null);
    checkReport($allAssigned['totals'] ===
        ['received' => 4, 'started' => 4, 'returned' => 2], 'Only active assigned branches contribute');
    checkReport($allAssigned['demand']['problems'] ===
        ['Will not charge' => 1, 'Overheating' => 1, 'Will not turn on' => 1],
        'All-branch demand includes structured problems from assigned active branches');
    checkReport($allAssigned['demand']['damage'] ===
        ['Cracked screen' => 1, 'Damaged port' => 1, 'Scratched casing' => 1],
        'All-branch demand includes visible damage from assigned active branches');
    checkReport($allAssigned['demand']['requestCategories'] === ['STORAGE' => 1, 'MEMORY' => 1],
        'All-branch demand includes explicit customer request categories across assigned active branches');
    $tech = loadStaffReport($pdo, $staff['tech'], $period, $market);
    checkReport($tech['totals'] === ['started' => 2, 'tested' => 2, 'ready' => 1], 'Current technician scope, re-tests and notes');
    checkReport($tech['activeRepairHours'] == 24.0 && $tech['timedRepairs'] === 1,
        'Technician active repair duration includes only their assigned completed repair.');
    checkReport($tech['inventory'] === null && !staffReportCanViewInventory($staff['tech']),
        'Technician report excludes consolidated inventory movement ledger.');
    checkReport(array_sum(array_column($tech['statusCounts'], 'total')) === 2, 'Only active assigned workload');
    $pdo->prepare('UPDATE ticket_devices SET assigned_technician_id = ? WHERE ticket_device_id = ?')
        ->execute([$staff['peer']['user_id'], $first]);
    checkReport(loadStaffReport($pdo, $staff['tech'], $period, $market)['totals'] ===
        ['started' => 1, 'tested' => 0, 'ready' => 0], 'Reassignment immediately removes the previous device history');
    $pdo->prepare('UPDATE ticket_devices SET assigned_technician_id = ? WHERE ticket_device_id = ?')
        ->execute([$staff['tech']['user_id'], $first]);
    $cash = loadStaffReport($pdo, $staff['cash'], $period, $market);
    // Independently reconcile the displayed gross counter receipts against source payment
    // rows. Bill corrections and refunds affect balances, not the historical receipt total.
    $sourceCash = $pdo->prepare("SELECT CAST(ROUND(COALESCE(SUM(p.amount),0)*100) AS SIGNED), COUNT(*)
        FROM repair_bill_payments p
        JOIN repair_bills rb ON rb.bill_id=p.bill_id
        JOIN repair_tickets t ON t.ticket_id=rb.ticket_id
        WHERE t.accountable_branch_id=? AND rb.currency='PHP'
          AND rb.bill_status IN ('ISSUED','VOIDED') AND p.payment_method='COUNTER_CASH'
          AND p.received_at>=? AND p.received_at<?");
    $sourceCash->execute([$market,$period['fromUtc'],$period['untilUtc']]);
    [$sourceCashCents,$sourcePaymentCount] = $sourceCash->fetch(PDO::FETCH_NUM);
    checkReport((int)$sourceCashCents === $cash['totals']['cash_cents'] &&
        (int)$sourcePaymentCount === $cash['totals']['payments'],
        'Gross counter report totals reconcile independently to the underlying payment ledger.');
    $adjustedBalance = $pdo->prepare("SELECT CAST(ROUND(100 * (
        (SELECT c.amount FROM repair_bill_changes c WHERE c.bill_id=?
            AND c.change_type='CORRECTION' ORDER BY c.bill_change_id DESC LIMIT 1)
        - (SELECT COALESCE(SUM(p.amount),0) FROM repair_bill_payments p WHERE p.bill_id=?)
        + (SELECT COALESCE(SUM(c.amount),0) FROM repair_bill_changes c
            WHERE c.bill_id=? AND c.change_type='REFUND')
    )) AS SIGNED)");
    $adjustedBalance->execute([$adjustedBill,$adjustedBill,$adjustedBill]);
    checkReport((int)$adjustedBalance->fetchColumn() === 3000,
        'The corrected PHP 80.00 bill, PHP 60.00 receipts and PHP 10.00 refund leave PHP 30.00 due.');
    checkReport($cash['balance']['cents'] === 12000,
        'Report balance aggregate reconciles to the independently calculated outstanding bill balances.');
    checkReport(consoleCanViewReports($staff['intake']), 'Merged Intake Agent identity retains Front Desk cash reporting');
    checkReport(loadStaffReport($pdo, $staff['intake'], $period, $market)['totals'] === $cash['totals'],
        'Front Desk legacy aliases receive the same branch-scoped cash report');
    checkReport($cash['totals'] === ['cash_cents' => 106020, 'payments' => 4, 'returned' => 2], 'Exact gross receipts without joining devices or currencies');
    checkReport($cash['balance'] === ['bills' => 3, 'cents' => 12000], 'Current balances include old partial payments and unpaid bills');
    checkReport($cash['inventory'] === null && !staffReportCanViewInventory($staff['cash']),
        'Front Desk cash report excludes consolidated inventory movement ledger.');
    checkReport($cash['activeRepairHours'] === null && $cash['timedRepairs'] === 0,
        'Front Desk cash report omits technician/operations repair duration.');

    // Consolidated inventory movement reconciliation (opening + in - out = closing) and branch isolation.
    $invPartId = reportFixtureInsert(
        $pdo,
        'INSERT INTO parts (sku, part_name) VALUES (?, ?)',
        ['RPT-SKU-' . $run, '=FormulaSafe Thermal Paste'],
    );
    $pdo->prepare('INSERT INTO branch_inventory (branch_id, part_id, quantity_on_hand) VALUES (?, ?, 13.000), (?, ?, 4.000)')
        ->execute([$branches['market'], $invPartId, $branches['outside'], $invPartId]);
    $txInsert = $pdo->prepare(
        'INSERT INTO inventory_transactions (branch_id, part_id, transaction_type, quantity_delta, reference_code, reason, performed_by_user_id, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
    );
    $txInsert->execute([$branches['market'], $invPartId, 'INITIAL_STOCK', '10.000', 'OPEN-' . $run, 'Opening stock', $staff['manager']['user_id'], $at('-2 days')]);
    $txInsert->execute([$branches['market'], $invPartId, 'RECEIPT', '5.000', 'IN-' . $run, 'Restock delivery', $staff['manager']['user_id'], $at('+1 day')]);
    $txInsert->execute([$branches['market'], $invPartId, 'TICKET_USE', '-2.000', 'OUT-' . $run, 'Repair install', $staff['tech']['user_id'], $at('+2 days')]);
    $txInsert->execute([$branches['outside'], $invPartId, 'INITIAL_STOCK', '4.000', 'EXT-' . $run, 'External branch stock', $staff['admin']['user_id'], $at('+1 day')]);

    $mgrInvReport = loadStaffReport($pdo, $staff['manager'], $period, null);
    $mgrMarketRow = null;
    foreach ($mgrInvReport['inventory']['rows'] as $invRow) {
        checkReport((int) $invRow['branch_id'] !== $branches['outside'], 'Manager inventory report leaked unassigned branch.');
        if ((int) $invRow['part_id'] === $invPartId && (int) $invRow['branch_id'] === $branches['market']) {
            $mgrMarketRow = $invRow;
        }
    }
    checkReport(
        $mgrMarketRow !== null &&
        $mgrMarketRow['opening_qty'] === '10.000' &&
        $mgrMarketRow['stock_in_qty'] === '5.000' &&
        $mgrMarketRow['stock_out_qty'] === '2.000' &&
        $mgrMarketRow['net_change_qty'] === '3.000' &&
        $mgrMarketRow['closing_qty'] === '13.000' &&
        $mgrMarketRow['current_on_hand'] === '13.000' &&
        $mgrMarketRow['movement_count'] === 2,
        'Inventory movement ledger did not reconcile opening + in - out = closing: ' . json_encode($mgrMarketRow),
    );
    $adminInvReport = loadStaffReport($pdo, $staff['admin'], $period, null);
    $adminSawOutside = false;
    foreach ($adminInvReport['inventory']['rows'] as $invRow) {
        if ((int) $invRow['part_id'] === $invPartId && (int) $invRow['branch_id'] === $branches['outside']) {
            $adminSawOutside = true;
        }
    }
    checkReport($adminSawOutside, 'Super Admin inventory report must aggregate all active branches.');

    // CSV formula-injection neutralization and export content reconciliation.
    checkReport(staffReportCsvCell('=CMD("calc")') === "'=CMD(\"calc\")", 'CSV formula injection (=) not neutralized.');
    checkReport(staffReportCsvCell('+SUM(A1:A2)') === "'+SUM(A1:A2)", 'CSV formula injection (+) not neutralized.');
    checkReport(staffReportCsvCell('-2.000', true) === '-2.000', 'Signed numeric CSV cell must remain unquoted.');
    $dailyCsv = staffReportBuildDailyCsv(staffReportDefinition($staff['cash']['role']), $cash, $period, 'Apex Shop', 'Sogod Market');
    checkReport(str_starts_with($dailyCsv, "\xEF\xBB\xBF") && str_contains($dailyCsv, '1060.20') && str_contains($dailyCsv, 'TOTAL'),
        'Daily CSV export missing UTF-8 BOM, reconciled total, or TOTAL row.');
    $invCsv = staffReportBuildInventoryCsv($mgrInvReport['inventory'], $period, 'Apex Shop', 'All assigned branches');
    checkReport(
        str_starts_with($invCsv, "\xEF\xBB\xBF") &&
        str_contains($invCsv, "'=FormulaSafe Thermal Paste") &&
        str_contains($invCsv, '10.000,5.000,2.000,3.000,13.000,13.000,2'),
        'Inventory CSV export missing formula neutralization or reconciled opening/in/out/closing quantities.',
    );
    $firstDay = $period['start']->format('Y-m-d');
    $nextDay = $period['start']->modify('+1 day')->format('Y-m-d');
    checkReport($cash['daily'][$firstDay]['cash_cents'] === 42005 && $cash['daily'][$nextDay]['cash_cents'] === 64005,
        'Payments one second apart straddle Philippine midnight; daily totals: ' . json_encode([
            $cash['daily'][$firstDay]['cash_cents'], $cash['daily'][$nextDay]['cash_cents'],
        ], JSON_THROW_ON_ERROR));
    checkReport(staffReportValue('cash_cents', 100020) === '₱1,000.20', 'Peso formatting preserves centavos');
    foreach (['7' => 7, '30' => 6, '90' => 6] as $days => $bars) {
        $range = staffReportPeriod(['days' => (string) $days]);
        $result = loadStaffReport($pdo, $staff['cash'], $range, $market);
        $series = staffReportChart($result['daily'], 'cash_cents');
        $lastPage = staffReportPage($result['daily'], ['page' => '999']);
        checkReport(count($result['daily']) === $days && count($series) === $bars, 'Range and chart bucket sizes');
        checkReport(array_sum(array_column($series, 'total')) === $result['totals']['cash_cents'], 'Chart reconciles to total');
        checkReport($lastPage['number'] === (int) ceil($days / 10) && count($lastPage['rows']) <= 10, 'Pagination clamps');
        checkReport(staffReportPage($result['daily'], ['page' => 'bad'])['number'] === 1, 'Invalid page fallback');
    }
    $year = staffReportPeriod(['days' => '7'], new DateTimeImmutable('2026-12-31 16:00:00+00:00'));
    checkReport($year['today']->format('Y-m-d') === '2027-01-01' && $year['untilUtc'] === '2027-01-01 16:00:00', 'Philippine year boundary');
    checkReport(staffReportPeriod(['days' => ['30']])['days'] === 7, 'Malformed period falls back safely');
    $grants = intakeBranches($pdo, $staff['tech']['user_id']);
    checkReport(staffReportBranch(['branch' => (string) $market], $grants) === $market, 'Assigned branch selection');
    foreach ([(string) $branches['outside'], (string) $branches['inactive'], ['1']] as $invalid) {
        try {
            staffReportBranch(['branch' => $invalid], $grants);
            throw new RuntimeException('Invalid branch selection accepted');
        } catch (DomainException $expected) {
            // Also check the underlying query in case a caller forgets to validate the selector.
        }
    }
    foreach (['outside', 'inactive', 'quiet'] as $key) {
        $empty = loadStaffReport($pdo, $staff['cash'], $period, $branches[$key]);
        checkReport(max($empty['totals']) === 0 && $empty['balance']['cents'] === 0, 'Empty or inaccessible scope');
    }
    foreach (['viewer', 'courier'] as $key) {
        checkReport(!consoleCanViewReports($staff[$key]), 'Role has no report navigation');
        try {
            loadStaffReport($pdo, $staff[$key], $period, null);
            throw new RuntimeException('Unsupported role read report data');
        } catch (DomainException $expected) {
            // The repository refuses the same roles as the page.
        }
    }
    checkReport(array_column(consoleStartTrend($pdo, $staff['tech']), 'total') ===
        array_column(loadStaffReport($pdo, $staff['tech'], $period, null)['daily'], 'started'),
        'Queue and report agree on repair starts');

    // Reconcile platform dashboard KPIs and paged lists independently to source rows.
    $dashboardUserId = (int) $staff['manager']['user_id'];
    $dashboard = loadDashboardData($pdo, [], $dashboardUserId);
    $overviewOnly = loadDashboardData($pdo, [], $dashboardUserId, 'overview');
    checkReport(isset($overviewOnly['pages']['queue']) &&
        !isset($overviewOnly['pages']['customers']) && !isset($overviewOnly['pages']['drafts']) &&
        $overviewOnly['status_counts'] !== [],
        'Overview loads its queue and status data without querying customer or draft lists.');
    $workbenchOnly = loadDashboardData($pdo, [], $dashboardUserId, 'workbench');
    checkReport(isset($workbenchOnly['pages']['queue']) && isset($workbenchOnly['pages']['drafts']) &&
        !isset($workbenchOnly['pages']['customers']) && $workbenchOnly['status_counts'] === [],
        'Workbench loads queue and drafts without overview metrics or customer roster data.');
    $customersOnly = loadDashboardData($pdo, [], $dashboardUserId, 'customers');
    checkReport(isset($customersOnly['pages']['customers']) &&
        !isset($customersOnly['pages']['queue']) && !isset($customersOnly['pages']['drafts']) &&
        $customersOnly['status_counts'] === [],
        'Customer tab loads only the customer roster dataset.');
    $expectedActive = $pdo->prepare("SELECT COUNT(*) FROM ticket_devices d
        JOIN repair_tickets t ON t.ticket_id=d.ticket_id
        WHERE t.record_stage='ISSUED' AND d.repair_status NOT IN ('DRAFT','COMPLETED','CANCELLED')
          AND EXISTS (SELECT 1 FROM user_branch_assignments a JOIN branches b ON b.branch_id=a.branch_id
            WHERE a.user_id=? AND b.is_active=1
              AND a.branch_id=COALESCE(t.accountable_branch_id,t.intake_branch_id))");
    $expectedActive->execute([$dashboardUserId]);
    checkReport($dashboard['metrics']['activeRepairs'] === (int) $expectedActive->fetchColumn(),
        'Dashboard active-repair KPI independently reconciles to active issued device rows.');
    $expectedTechs = $pdo->prepare("SELECT COUNT(DISTINCT u.user_id) FROM users u
        WHERE u.role='TECHNICIAN' AND u.is_active=1 AND EXISTS (
          SELECT 1 FROM user_branch_assignments ta
          JOIN user_branch_assignments ma ON ma.branch_id=ta.branch_id AND ma.user_id=?
          JOIN branches b ON b.branch_id=ta.branch_id AND b.is_active=1
          WHERE ta.user_id=u.user_id)");
    $expectedTechs->execute([$dashboardUserId]);
    checkReport($dashboard['metrics']['technicians'] === (int) $expectedTechs->fetchColumn(),
        'Dashboard technician KPI counts only active technicians sharing an active assigned branch.');
    $expectedDrafts = $pdo->prepare("SELECT COUNT(*) FROM repair_tickets t
        WHERE t.record_stage='DRAFT' AND EXISTS (
          SELECT 1 FROM user_branch_assignments a JOIN branches b ON b.branch_id=a.branch_id
          WHERE a.user_id=? AND b.is_active=1
            AND a.branch_id=COALESCE(t.accountable_branch_id,t.intake_branch_id))");
    $expectedDrafts->execute([$dashboardUserId]);
    $draftCount = (int) $expectedDrafts->fetchColumn();
    checkReport($dashboard['metrics']['pendingIntake'] === $draftCount
        && $dashboard['pages']['drafts']['total'] === $draftCount,
        'Dashboard pending-intake KPI and draft list reconcile to the same branch-scoped draft records.');
    $manilaToday = (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))->setTime(0, 0);
    $todayStart = $manilaToday->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $todayEnd = $manilaToday->modify('+1 day')->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $expectedIssuedToday = $pdo->prepare("SELECT COUNT(*) FROM repair_tickets t
        WHERE t.record_stage='ISSUED' AND t.issued_at>=? AND t.issued_at<?
          AND EXISTS (SELECT 1 FROM user_branch_assignments a JOIN branches b ON b.branch_id=a.branch_id
            WHERE a.user_id=? AND b.is_active=1
              AND a.branch_id=COALESCE(t.accountable_branch_id,t.intake_branch_id))");
    $expectedIssuedToday->execute([$todayStart, $todayEnd, $dashboardUserId]);
    checkReport($dashboard['metrics']['ticketsIssuedToday'] === (int) $expectedIssuedToday->fetchColumn(),
        'Dashboard issued-today KPI uses Philippine calendar-day boundaries and assigned active branches.');
    $expectedQueue = $pdo->prepare("SELECT COUNT(*) FROM ticket_devices d
        JOIN repair_tickets t ON t.ticket_id=d.ticket_id
        WHERE t.record_stage='ISSUED' AND EXISTS (
          SELECT 1 FROM user_branch_assignments a JOIN branches b ON b.branch_id=a.branch_id
          WHERE a.user_id=? AND b.is_active=1
            AND a.branch_id=COALESCE(t.accountable_branch_id,t.intake_branch_id))");
    $expectedQueue->execute([$dashboardUserId]);
    checkReport($dashboard['pages']['queue']['total'] === (int) $expectedQueue->fetchColumn(),
        'Dashboard workbench queue count reconciles to branch-scoped issued-device rows.');
    $expectedCustomers = $pdo->prepare("SELECT COUNT(DISTINCT c.customer_id) FROM customers c
        JOIN repair_tickets t ON t.customer_id=c.customer_id
        WHERE EXISTS (SELECT 1 FROM user_branch_assignments a JOIN branches b ON b.branch_id=a.branch_id
          WHERE a.user_id=? AND b.is_active=1
            AND a.branch_id=COALESCE(t.accountable_branch_id,t.intake_branch_id))");
    $expectedCustomers->execute([$dashboardUserId]);
    checkReport($dashboard['pages']['customers']['total'] === (int) $expectedCustomers->fetchColumn(),
        'Dashboard customer roster count reconciles to customers with branch-scoped ticket records.');
    $searchedDashboard = loadDashboardData($pdo, ['q' => 'Report', 'queue_page' => '999',
        'customers_page' => '999', 'drafts_page' => '999'], $dashboardUserId);
    checkReport($searchedDashboard['pages']['queue']['page'] === $searchedDashboard['pages']['queue']['pages']
        && $searchedDashboard['pages']['customers']['page'] === $searchedDashboard['pages']['customers']['pages']
        && $searchedDashboard['pages']['drafts']['page'] === $searchedDashboard['pages']['drafts']['pages'],
        'Dashboard search pagination clamps requested pages to the final result page.');

    if ($forBrowser) {
        $pdo->commit();
        echo json_encode(['emails' => $emails, 'password' => $password, 'branches' => $branches], JSON_THROW_ON_ERROR);
    } else {
        echo "PASS staff reports: roles, branches, milestones, gross cash, balances, date boundaries, trends and pagination.\n";
    }
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}
