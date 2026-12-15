<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Helpers;
use App\Core\View;
use App\Models\BranchModel;
use App\Models\InvoiceModel;
use App\Models\QuoteModel;
use App\Models\TicketModel;
use App\Models\UserModel;
use App\Services\AuditLogger;
use App\Services\ContactValidator;
use App\Services\DashboardLayout;
use App\Services\PasswordResetService;
use App\Services\QuoteExpiryService;

class AdminController
{
    private TicketModel $tickets;
    private QuoteModel $quotes;
    private InvoiceModel $invoices;
    private BranchModel $branches;
    private UserModel $users;

    public function __construct()
    {
        $this->tickets = new TicketModel();
        $this->quotes = new QuoteModel();
        $this->invoices = new InvoiceModel();
        $this->branches = new BranchModel();
        $this->users = new UserModel();
    }

    private function resolveBranchFilter(): array
    {
        $raw = $_GET['branch_id'] ?? '';
        if ($raw === '' || !ctype_digit((string) $raw) || (int) $raw <= 0) {
            return [null, null];
        }
        $bid = (int) $raw;
        foreach ($this->branches->all(true) as $b) {
            if ((int) $b['id'] === $bid) {
                return [$bid, $b];
            }
        }
        return [null, null];
    }

    /**
     * Account-customized dashboard using the existing branch-scoped statistics.
     */
    public function dashboard(): void
    {
        $user = Auth::requireRole(['admin']);
        $pdo = Database::getConnection();
        [$branchId, $activeBranch] = $this->resolveBranchFilter();

        // Read on every request: another browser may have saved this account's layout.
        // Only statistics belong in the short-lived session cache below.
        $storedLayout = null;
        try {
            $preferencesQuery = $pdo->prepare('SELECT preferences_json FROM users WHERE id = :id');
            $preferencesQuery->execute(['id' => (int) $user['id']]);
            $storedPreferences = json_decode($preferencesQuery->fetchColumn() ?: '{}', true);
            $storedLayout = is_array($storedPreferences) ? ($storedPreferences['dashboard_layout'] ?? null) : null;
        } catch (\PDOException $e) {
            if ($e->getCode() !== '42S22') {
                throw $e;
            }
        }

        $key = [$branchId, date('Y-m-d')];
        $cached = $_SESSION['dashboard_summary'] ?? [];
        if (($cached['key'] ?? null) !== $key || ($cached['until'] ?? 0) <= time()
            || isset($_GET['refresh'])) {
            $cached = [
                'key' => $key, 'until' => time() + 15,
                'data' => $this->dashboardSummary($pdo, $branchId),
            ];
            $_SESSION['dashboard_summary'] = $cached;
        }
        View::render('admin/dashboard', [
            'title' => 'Admin Dashboard',
            'activeBranch' => $activeBranch,
            'dashboardLayout' => DashboardLayout::normalize($storedLayout),
            'dashboardCatalog' => DashboardLayout::catalog(),
        ] + $cached['data']);
    }

    private function dashboardSummary(\PDO $pdo, ?int $branchId): array
    {
        $runScalar = function (string $sql, array $params = []) use ($pdo) {
            $st = $pdo->prepare($sql);
            $st->execute($params);
            return $st->fetchColumn();
        };
        $runAll = function (string $sql, array $params = []) use ($pdo): array {
            $st = $pdo->prepare($sql);
            $st->execute($params);
            return $st->fetchAll();
        };

        $bParams = $branchId !== null ? ['bid' => $branchId] : [];
        $bWhereTicket = $branchId !== null ? ' AND branch_id = :bid' : '';
        $bWhereJoinedT = $branchId !== null ? ' AND t.branch_id = :bid' : '';

        // KPI 1: Open tickets (anything not Released)
        $openTickets = (int) $runScalar(
            "SELECT COUNT(*) FROM tickets WHERE status != 'Released'{$bWhereTicket}",
            $bParams
        );

        // KPI 2: Repaired this month
        $repairedMonth = (int) $runScalar(
            "SELECT COUNT(*) FROM tickets
             WHERE repair_completed_at IS NOT NULL
               AND YEAR(repair_completed_at) = YEAR(CURDATE())
               AND MONTH(repair_completed_at) = MONTH(CURDATE()){$bWhereTicket}",
            $bParams
        );

        // KPI 3: Total Revenue (sum of payments)
        $totalRevenue = (float) $runScalar(
            'SELECT COALESCE(SUM(p.amount), 0)
             FROM payments p
             INNER JOIN tickets t ON t.id = p.ticket_id
             WHERE 1=1' . $bWhereJoinedT,
            $bParams
        );

        // KPI 4: Average repair time (hours between repair_started_at and repair_completed_at)
        $avgRepairHours = (float) $runScalar(
            'SELECT COALESCE(AVG(TIMESTAMPDIFF(MINUTE, repair_started_at, repair_completed_at)) / 60, 0)
             FROM tickets
             WHERE repair_started_at IS NOT NULL AND repair_completed_at IS NOT NULL' . $bWhereTicket,
            $bParams
        );

        // Chart 1: Revenue over time (grouped by date)
        $revRows = $runAll(
            'SELECT DATE(p.paid_at) AS pay_date, SUM(p.amount) AS daily_total
             FROM payments p
             INNER JOIN tickets t ON t.id = p.ticket_id
             WHERE 1=1' . $bWhereJoinedT . '
             GROUP BY DATE(p.paid_at)
             ORDER BY pay_date ASC',
            $bParams
        );

        // Chart 2: Tickets by status
        $statusRows = $runAll(
            'SELECT status, COUNT(*) AS cnt FROM tickets WHERE 1=1' . $bWhereTicket . ' GROUP BY status ORDER BY cnt DESC',
            $bParams
        );

        // Chart 3: Tickets per branch
        $branchRows = $runAll(
            'SELECT b.name AS label, COUNT(t.id) AS cnt
             FROM branches b
             LEFT JOIN tickets t ON t.branch_id = b.id
             WHERE 1=1' . ($branchId !== null ? ' AND b.id = :bid' : '') . '
             GROUP BY b.id, b.name
             ORDER BY cnt DESC',
            $bParams
        );

        // Count the selected branch's tickets even if their technician later moved.
        // Keep current branch technicians with zero tickets, without counting their
        // assignments in a different branch. Native PDO requires distinct placeholders.
        $techParams = $branchId !== null
            ? ['ticket_branch_id' => $branchId, 'staff_branch_id' => $branchId]
            : [];
        $techRows = $runAll(
            "SELECT u.full_name AS label, COUNT(t.id) AS cnt
             FROM users u
             LEFT JOIN tickets t ON t.technician_id = u.id"
                . ($branchId !== null ? ' AND t.branch_id = :ticket_branch_id' : '') . "
             WHERE u.role = 'technician'"
                . ($branchId !== null ? ' AND (u.branch_id = :staff_branch_id OR t.id IS NOT NULL)' : '') . '
             GROUP BY u.id, u.full_name
             ORDER BY cnt DESC, u.full_name ASC',
            $techParams
        );

        $pendingQuotesCount = count($this->quotes->listPendingAdminValidation($branchId));

        return [
            'kpi' => [
                'open_tickets' => $openTickets,
                'repaired_month' => $repairedMonth,
                'total_revenue' => $totalRevenue,
                'avg_repair_hours' => $avgRepairHours,
                'pending_quotes' => $pendingQuotesCount,
            ],
            'charts' => [
                'revenue' => $revRows,
                'status' => $statusRows,
                'branch' => $branchRows,
                'technician' => $techRows,
            ],
        ];
    }

    /**
     * Manual trigger for Quote Expiry Check (demo button).
     */
    public function runExpiryCheck(): void
    {
        Auth::requireRole(['admin']);
        $summary = (new QuoteExpiryService())->run();
        $msg = sprintf(
            'Expiry check completed: %d reminder(s) sent, %d quote(s) expired%s.',
            $summary['reminders_sent'],
            $summary['quotes_expired'],
            !empty($summary['expired_codes']) ? ' (' . implode(', ', $summary['expired_codes']) . ')' : ''
        );
        if (!empty($summary['unclaimed_over_30_days'])) {
            $msg .= ' Unclaimed >30 days: ' . (int) $summary['unclaimed_over_30_days'] . ' ticket(s).';
        }
        Helpers::flash('info', $msg);
        Helpers::redirect('/admin');
    }

    /**
     * Pending Quotes Validation Queue.
     */
    public function quotes(): void
    {
        Auth::requireRole(['admin']);
        [$branchId, $activeBranch] = $this->resolveBranchFilter();
        $pending = $this->quotes->listPendingAdminValidation($branchId);
        $quoteIds = array_map(static fn(array $q): int => (int) $q['id'], $pending);
        $revisedTicketIds = array_map(
            static fn(array $q): int => (int) $q['ticket_id'],
            array_filter($pending, static fn(array $q): bool => (int) $q['version'] > 1)
        );
        $itemsByQuote = $this->quotes->getItemsForQuotes($quoteIds);
        $versionsByTicket = $this->quotes->listVersionsForTickets($revisedTicketIds, true);

        foreach ($pending as &$q) {
            $q['items'] = $itemsByQuote[(int) $q['id']] ?? [];
            $q['previous_versions'] = $versionsByTicket[(int) $q['ticket_id']] ?? [];
        }
        unset($q);

        View::render('admin/quotes', [
            'title' => 'Quote Validation',
            'quotes' => $pending,
            'activeBranch' => $activeBranch,
        ]);
    }

    public function approveQuote(array $params): void
    {
        $user = Auth::requireRole(['admin']);
        $quoteId = (int) ($params['id'] ?? 0);
        $quote = $this->quotes->findById($quoteId);
        if (!$quote) {
            Helpers::redirect('/admin/quotes');
        }
        if ($quote['status'] !== 'Pending Admin Validation') {
            Helpers::flash('warning', 'Quote #' . $quoteId . ' has already been processed (' . $quote['status'] . ').');
            Helpers::redirect('/admin/quotes');
        }
        $ticket = $this->tickets->findFullById((int) $quote['ticket_id']);
        if (!$ticket || $ticket['status'] !== 'Awaiting Admin Validation') {
            Helpers::flash('warning', 'Associated ticket is no longer awaiting admin quote validation.');
            Helpers::redirect('/admin/quotes');
        }
        $remarks = trim($_POST['admin_remarks'] ?? 'Approved by Admin.');
        $this->quotes->adminApprove($quoteId, (int) $user['id'], $remarks);
        AuditLogger::log('QUOTE_APPROVED', 'quote', $quoteId, (int) $quote['ticket_id'], 'Admin approved quote #' . $quoteId);
        $this->tickets->changeStatus((int) $quote['ticket_id'], 'Awaiting Customer Approval', 'Quote approved by Admin; sent to customer for approval.');

        Helpers::flash('success', 'Quote approved and customer notified!');
        Helpers::redirect('/admin/quotes');
    }

    public function returnQuote(array $params): void
    {
        $user = Auth::requireRole(['admin']);
        $quoteId = (int) ($params['id'] ?? 0);
        $quote = $this->quotes->findById($quoteId);
        if (!$quote) {
            Helpers::redirect('/admin/quotes');
        }
        if ($quote['status'] !== 'Pending Admin Validation') {
            Helpers::flash('warning', 'Quote #' . $quoteId . ' has already been processed (' . $quote['status'] . ').');
            Helpers::redirect('/admin/quotes');
        }
        $ticket = $this->tickets->findFullById((int) $quote['ticket_id']);
        if (!$ticket || $ticket['status'] !== 'Awaiting Admin Validation') {
            Helpers::flash('warning', 'Associated ticket is no longer awaiting admin quote validation.');
            Helpers::redirect('/admin/quotes');
        }
        $remarks = trim($_POST['admin_remarks'] ?? '');
        if ($remarks === '') {
            Helpers::flash('danger', 'Please provide remarks explaining why the quote is returned.');
            Helpers::redirect('/admin/quotes');
        }
        $this->quotes->adminReturn($quoteId, (int) $user['id'], $remarks);
        AuditLogger::log('QUOTE_RETURNED', 'quote', $quoteId, (int) $quote['ticket_id'], 'Admin returned quote #' . $quoteId . ': ' . $remarks);
        $this->tickets->changeStatus((int) $quote['ticket_id'], 'Diagnosing', 'Quote returned by Admin for revision: ' . $remarks);

        $tech = $this->users->find((int) $quote['technician_id']);
        $tInfo = $this->tickets->findFullById((int) $quote['ticket_id']);
        if ($tech && $tInfo) {
            (new \App\Services\NotificationService())->notifyStaff(
                $tech,
                'Quote Returned for Revision: ' . $tInfo['ticket_code'],
                'Admin remarks: ' . $remarks,
                'staff_quote_returned',
                (int) $quote['ticket_id'],
                '/technician/ticket/' . $quote['ticket_id']
            );
        }

        Helpers::flash('warning', 'Quote returned to technician for revision.');
        Helpers::redirect('/admin/quotes');
    }

    /**
     * Release Handler Assignment (Admin can assign a branch cashier OR themselves).
     */
    public function releases(): void
    {
        Auth::requireRole(['admin']);
        [$branchId, $activeBranch] = $this->resolveBranchFilter();
        $filters = [
            'statuses' => [
                'Repaired - For Validation',
                'Unrepairable - Ready for Return',
                'Denied - Ready for Return',
                'Quote Expired',
                'Ready for Pickup',
                'Out for Delivery',
            ],
        ];
        if ($branchId !== null) {
            $filters['branch_id'] = $branchId;
        }
        $pagination = $this->tickets->ticketPage($filters, (int)($_GET['page'] ?? 1));
        $tickets = $pagination['rows'];

        $handlersByBranch = [];
        foreach ($tickets as $t) {
            $bid = (int) $t['branch_id'];
            if (!isset($handlersByBranch[$bid])) {
                $handlersByBranch[$bid] = $this->users->releaseHandlersForBranch($bid);
            }
        }

        View::render('admin/releases', [
            'title' => 'Release Handler Assignment',
            'tickets' => $tickets,
            'handlersByBranch' => $handlersByBranch,
            'pagination' => $pagination,
            'activeBranch' => $activeBranch,
        ]);
    }

    public function assignReleaseHandler(array $params): void
    {
        Auth::requireRole(['admin']);
        $ticketId = (int) ($params['id'] ?? 0);
        $handlerId = (int) ($_POST['release_handler_id'] ?? 0);
        if ($handlerId <= 0) {
            Helpers::flash('danger', 'Please select a release handler.');
            Helpers::redirect('/admin/releases');
        }
        $ticket = $this->tickets->findFullById($ticketId);
        if (!$ticket) {
            Helpers::flash('danger', 'Ticket not found.');
            Helpers::redirect('/admin/releases');
        }
        $handler = $this->users->find($handlerId);
        if (!$handler || !(int) $handler['is_active']) {
            Helpers::flash('danger', 'Selected release handler does not exist or is inactive.');
            Helpers::redirect('/admin/releases');
        }
        $isAdminHandler = ($handler['role'] === 'admin');
        $isSameBranchCashier = ($handler['role'] === 'cashier' && (int) $handler['branch_id'] === (int) $ticket['branch_id']);
        if (!$isAdminHandler && !$isSameBranchCashier) {
            Helpers::flash('danger', 'Release handler must be an active Admin or a Cashier assigned to the same branch.');
            Helpers::redirect('/admin/releases');
        }

        $this->tickets->assignReleaseHandler($ticketId, $handlerId);
        AuditLogger::log(
            'RELEASE_HANDLER_ASSIGNED',
            'ticket',
            $ticketId,
            $ticketId,
            sprintf('Assigned release handler %s (%s) to %s', $handler['full_name'], $handler['role'], $ticket['ticket_code'])
        );
        Helpers::flash('success', 'Release handler assigned: ' . $handler['full_name']);
        Helpers::redirect('/admin/releases');
    }

    /**
     * Invoices & Finances with Date Range + Branch filters + CSV Export.
     */
    public function invoices(): void
    {
        Auth::requireRole(['admin']);
        $filters = [
            'branch_id' => $_GET['branch_id'] ?? '',
            'from_date' => $_GET['from_date'] ?? '',
            'to_date' => $_GET['to_date'] ?? '',
        ];
        $rows = $this->invoices->listFiltered($filters);
        $branches = $this->branches->all();

        View::render('admin/invoices', [
            'title' => 'Finances & Invoices',
            'invoices' => $rows,
            'branches' => $branches,
            'filters' => $filters,
        ]);
    }

    public function exportInvoicesCsv(): void
    {
        Auth::requireRole(['admin']);
        $filters = [
            'branch_id' => $_GET['branch_id'] ?? '',
            'from_date' => $_GET['from_date'] ?? '',
            'to_date' => $_GET['to_date'] ?? '',
        ];
        $rows = $this->invoices->listFiltered($filters);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="repairtrack_invoices_' . date('Ymd_His') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Invoice No', 'Date', 'Ticket Code', 'Branch', 'Customer', 'Device', 'Cashier', 'Subtotal', 'Diagnostic Fee', 'Total Amount', 'Amount Paid', 'Payment Status']);
        foreach ($rows as $r) {
            fputcsv($out, array_map([Helpers::class, 'csvCell'], [
                $r['invoice_number'],
                $r['created_at'],
                $r['ticket_code'],
                $r['branch_name'],
                $r['customer_name'],
                $r['brand'] . ' ' . $r['model'],
                $r['cashier_name'],
                $r['subtotal'],
                $r['diagnostic_fee'],
                $r['total_amount'],
                $r['amount_paid'],
                $r['payment_status'],
            ]));
        }
        fclose($out);
        exit;
    }

    /**
     * Branch CRUD
     */
    public function branches(): void
    {
        Auth::requireRole(['admin']);
        View::render('admin/branches', [
            'title' => 'Branch Management',
            'branches' => $this->branches->all(),
        ]);
    }

    public function saveBranch(): void
    {
        Auth::requireRole(['admin']);
        $id = (int) ($_POST['id'] ?? 0);
        $data = [
            'name' => $_POST['name'] ?? '',
            'code' => $_POST['code'] ?? '',
            'address' => $_POST['address'] ?? '',
            'contact_number' => $_POST['contact_number'] ?? '',
            'email' => $_POST['email'] ?? '',
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];

        if ($id > 0) {
            $this->branches->update($id, $data);
            AuditLogger::log('BRANCH_UPDATED', 'branch', $id, null, 'Updated branch ' . $data['name']);
            Helpers::flash('success', 'Branch updated.');
        } else {
            $newId = $this->branches->create($data);
            AuditLogger::log('BRANCH_CREATED', 'branch', $newId, null, 'Created branch ' . $data['name']);
            Helpers::flash('success', 'Branch created.');
        }
        Helpers::redirect('/admin/branches');
    }

    /**
     * Staff CRUD
     */
    public function staff(): void
    {
        Auth::requireRole(['admin']);
        View::render('admin/staff', [
            'title' => 'Staff Management',
            'staffList' => $this->users->all(),
            'branches' => $this->branches->all(),
        ]);
    }

    public function saveStaff(): void
    {
        $admin = Auth::requireRole(['admin']);
        $id = (int) ($_POST['id'] ?? 0);
        $role = $_POST['role'] ?? 'cashier';
        if (!in_array($role, ['admin', 'cashier', 'technician'], true)) {
            $role = 'cashier';
        }
        $emailCheck = ContactValidator::validateEmail((string) ($_POST['email'] ?? ''));
        if (!$emailCheck['valid']) {
            Helpers::flash('danger', $emailCheck['error']);
            Helpers::redirect('/admin/staff');
        }

        $rawPhone = trim((string) ($_POST['contact_number'] ?? ''));
        $normalizedPhone = null;
        if ($rawPhone !== '') {
            $phoneCheck = ContactValidator::validatePhone($rawPhone);
            if (!$phoneCheck['valid']) {
                Helpers::flash('danger', $phoneCheck['error']);
                Helpers::redirect('/admin/staff');
            }
            $normalizedPhone = $phoneCheck['normalized'];
        }

        $rawBranchId = $_POST['branch_id'] ?? null;
        $branchId = ($role === 'admin')
            ? null
            : (ctype_digit((string) $rawBranchId) && (int) $rawBranchId > 0 ? (int) $rawBranchId : 0);

        if ($role !== 'admin') {
            $validBranch = false;
            foreach ($this->branches->all(true) as $b) {
                if ((int) $b['id'] === $branchId) {
                    $validBranch = true;
                    break;
                }
            }
            if (!$validBranch) {
                Helpers::flash('danger', 'Cashier and Technician accounts must be assigned to an active branch.');
                Helpers::redirect('/admin/staff');
            }
        }

        $password = (string) ($_POST['password'] ?? '');
        if ($id === 0 && (strlen($password) < 8 || strlen($password) > 72)) {
            Helpers::flash('danger', 'New staff password must be between 8 and 72 characters.');
            Helpers::redirect('/admin/staff');
        }
        if ($id > 0 && $password !== '' && (strlen($password) < 8 || strlen($password) > 72)) {
            Helpers::flash('danger', 'Updated password must be between 8 and 72 characters (or leave blank to keep current).');
            Helpers::redirect('/admin/staff');
        }

        $isActive = !empty($_POST['is_active']) ? 1 : 0;
        if ($id > 0) {
            if ($id === (int) $admin['id'] && ($isActive === 0 || $role !== 'admin')) {
                Helpers::flash('danger', 'You cannot disable or demote your own active Admin account.');
                Helpers::redirect('/admin/staff');
            }
            $existingTarget = $this->users->find($id);
            if ($existingTarget && $existingTarget['role'] === 'admin' && ($isActive === 0 || $role !== 'admin')) {
                $otherAdmins = (int) Database::getConnection()->query(
                    'SELECT COUNT(*) FROM users WHERE role = \'admin\' AND is_active = 1 AND id != ' . $id
                )->fetchColumn();
                if ($otherAdmins === 0) {
                    Helpers::flash('danger', 'Cannot disable or demote the last active Admin account.');
                    Helpers::redirect('/admin/staff');
                }
            }
        }

        $data = [
            'full_name' => $_POST['full_name'] ?? '',
            'email' => $emailCheck['normalized'],
            'contact_number' => $normalizedPhone,
            'password' => $password,
            'role' => $role,
            'branch_id' => $branchId,
            'is_active' => $isActive,
        ];

        try {
            if ($id > 0) {
                $this->users->update($id, $data);
                AuditLogger::log('STAFF_UPDATED', 'user', $id, null, 'Updated staff ' . $data['email'] . ' (' . $role . ')');
                Helpers::flash('success', 'Staff account updated.');
            } else {
                $newId = $this->users->create($data);
                AuditLogger::log('STAFF_CREATED', 'user', $newId, null, 'Created staff ' . $data['email'] . ' (' . $role . ')');
                Helpers::flash('success', 'Staff account created.');
            }
        } catch (\PDOException $e) {
            Helpers::flash('danger', 'Could not save staff account (email may already exist).');
        }
        Helpers::redirect('/admin/staff');
    }

    /**
     * Admin-run Password Reset: sends a 30-minute one-time reset link to the staff member's email
     * and passes a fallback one-time link to Admin flash session if email is in log mode.
     */
    public function resetStaffPassword(array $params): void
    {
        $admin = Auth::requireRole(['admin']);
        $targetId = (int) ($params['id'] ?? 0);

        try {
            $res = (new PasswordResetService())->adminIssueReset($targetId, (int) $admin['id'], true);
            $email = $res['user']['email'];
            if ($res['email_sent']) {
                Helpers::flash('success', "Password reset link emailed to {$email} (expires in 30 minutes).");
            } else {
                $_SESSION['admin_generated_reset'] = [
                    'name' => $res['user']['full_name'],
                    'email' => $email,
                    'url' => $res['reset_url'],
                ];
                Helpers::flash('warning', "Reset link generated for {$email}. Copy the one-time link from the popup.");
            }
        } catch (\Throwable $e) {
            Helpers::flash('danger', $e->getMessage());
        }
        Helpers::redirect('/admin/staff');
    }

    /**
     * Audit Log + Email/SMS Notification Logs Viewer.
     */
    public function audit(): void
    {
        Auth::requireRole(['admin']);
        $pdo = Database::getConnection();

        $auditLogs = $pdo->query(
            'SELECT a.*, t.ticket_code
             FROM audit_logs a
             LEFT JOIN tickets t ON t.id = a.ticket_id
             ORDER BY a.id DESC LIMIT 150'
        )->fetchAll();

        $emailLogs = $pdo->query(
            'SELECT n.*, t.ticket_code
             FROM rt_notifications_log n
             LEFT JOIN tickets t ON t.id = n.ticket_id
             ORDER BY n.id DESC LIMIT 100'
        )->fetchAll();

        $smsLogs = $pdo->query(
            'SELECT s.*, t.ticket_code
             FROM rt_sms_logs s
             LEFT JOIN tickets t ON t.id = s.ticket_id
             ORDER BY s.id DESC LIMIT 100'
        )->fetchAll();

        $qrLogs = [];
        try {
            $qrLogs = $pdo->query(
                'SELECT q.*, t.ticket_code, u.full_name AS actor_name
                 FROM rt_qr_scan_logs q
                 LEFT JOIN tickets t ON t.id = q.ticket_id
                 LEFT JOIN users u ON u.id = q.actor_user_id
                 ORDER BY q.id DESC LIMIT 150'
            )->fetchAll();
        } catch (\Throwable $e) {
            $qrLogs = [];
        }

        View::render('admin/audit', [
            'title' => 'Audit & Notification Logs',
            'auditLogs' => $auditLogs,
            'emailLogs' => $emailLogs,
            'smsLogs' => $smsLogs,
            'qrLogs' => $qrLogs,
        ]);
    }
}
