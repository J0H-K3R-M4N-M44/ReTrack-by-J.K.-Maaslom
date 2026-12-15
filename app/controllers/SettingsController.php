<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Helpers;
use App\Core\View;
use App\Services\AuditLogger;
use App\Services\DashboardLayout;

/**
 * SettingsController — Dedicated Staff Account, Security & Tab Customization Workspace.
 * Allows staff (Admin, Cashier, Technician) to rename their display name, update contact details,
 * change their password securely, customize/hide/reorder TopBar tabs (including primary Home tab),
 * and persist workspace preferences across sessions.
 */
class SettingsController
{
    /**
     * Canonical TopBar navigation config (shared with TopBar.php).
     */
    public static function allNavConfig(): array
    {
        return [
            ['label' => 'Overview',   'href' => '/admin',          'icon' => 'bi-grid',          'roles' => ['admin'],                           'exact' => true],
            ['label' => 'Cash Desk',  'href' => '/cashier',        'icon' => 'bi-inboxes',       'roles' => ['cashier'],                         'exact' => true],
            ['label' => 'New Intake', 'href' => '/cashier/intake', 'icon' => 'bi-plus-circle',   'roles' => ['cashier'],                         'exact' => false],
            ['label' => 'My Bench',   'href' => '/technician',     'icon' => 'bi-tools',         'roles' => ['technician'],                      'exact' => false],
            ['label' => 'Board',      'href' => '/board',          'icon' => 'bi-kanban',        'roles' => ['admin', 'cashier', 'technician'],  'exact' => false],
            ['label' => 'Supplies',   'href' => '/supplies',       'icon' => 'bi-box2-seam',     'roles' => ['admin', 'cashier', 'technician'],  'exact' => false],
            ['label' => 'Catalog',    'href' => '/catalog',        'icon' => 'bi-collection',    'roles' => ['admin', 'cashier', 'technician'],  'exact' => false],
            ['label' => 'Quotes',     'href' => '/admin/quotes',   'icon' => 'bi-check2-square', 'roles' => ['admin'],                           'exact' => false],
            ['label' => 'Releases',   'href' => '/admin/releases', 'icon' => 'bi-box-seam',      'roles' => ['admin'],                           'exact' => false],
            ['label' => 'Finances',   'href' => '/admin/invoices', 'icon' => 'bi-receipt',       'roles' => ['admin'],                           'exact' => false],
            ['label' => 'Branches',   'href' => '/admin/branches', 'icon' => 'bi-building',      'roles' => ['admin'],                           'exact' => false],
            ['label' => 'Staff',      'href' => '/admin/staff',    'icon' => 'bi-people',        'roles' => ['admin'],                           'exact' => false],
            ['label' => 'Audit',      'href' => '/admin/audit',    'icon' => 'bi-shield-check',  'roles' => ['admin'],                           'exact' => false],
        ];
    }

    public static function permittedTabsForRole(string $role): array
    {
        $items = [];
        foreach (self::allNavConfig() as $item) {
            if (in_array($role, $item['roles'], true)) {
                $items[] = $item;
            }
        }
        return $items;
    }

    private const PREFERENCE_OPTIONS = [
        'theme' => ['system', 'slate', 'linen', 'tide', 'ember', 'forest'],
        'density' => ['comfortable', 'compact'],
        'typography' => ['default', 'system', 'jakarta'],
        'sidebar' => ['expanded', 'compact'],
        'board_view' => ['kanban', 'table', 'list'],
        'board_sort' => ['urgency', 'oldest', 'newest'],
        'page_size' => [8, 10, 25, 50],
    ];

    private static function workspacePatch(array $input): array
    {
        $patch = [];
        foreach (self::PREFERENCE_OPTIONS as $key => $options) {
            $value = $input[$key] ?? null;
            if ($key === 'page_size' && is_string($value) && ctype_digit($value)) {
                $value = (int) $value;
            }
            if (in_array($value, $options, true)) {
                $patch[$key] = $value;
            }
        }
        $accent = $input['accent'] ?? null;
        if (is_string($accent) && ($accent === '' || preg_match('/^#[0-9a-f]{6}$/iD', $accent))) {
            $patch['accent'] = strtolower($accent);
        }
        $mine = $input['mine_default'] ?? null;
        if (in_array($mine, [true, false, 1, 0, '1', '0'], true)) {
            $patch['mine_default'] = (bool) $mine;
        }
        return $patch;
    }

    public static function decodePreferences(?string $raw): array
    {
        $decoded = json_decode($raw ?? '', true);
        $stored = is_array($decoded) ? $decoded : [];
        $defaults = array_map(static fn(array $options) => $options[0], self::PREFERENCE_OPTIONS);
        $defaults += ['accent' => '', 'mine_default' => false];
        return self::workspacePatch($stored) + $defaults + [
            'hidden_tabs' => self::tabValues($stored['hidden_tabs'] ?? null),
            'tab_order' => self::tabValues($stored['tab_order'] ?? null),
            'dashboard_layout' => DashboardLayout::normalize($stored['dashboard_layout'] ?? null),
        ];
    }

    private static function tabValues($values): array
    {
        return is_array($values) ? array_values(array_unique(array_filter($values, 'is_string'))) : [];
    }

    public function index(): void
    {
        $sessionUser = Auth::requireRole(['admin', 'cashier', 'technician']);
        $pdo = Database::getConnection();
        $st = $pdo->prepare(
            'SELECT u.id, u.full_name, u.email, u.contact_number, u.email_verified_at, u.phone_verified_at,
                    u.role, u.branch_id, u.preferences_json, b.name AS branch_name, b.code AS branch_code
             FROM users u
             LEFT JOIN branches b ON b.id = u.branch_id
             WHERE u.id = :id LIMIT 1'
        );
        $st->execute(['id' => (int) $sessionUser['id']]);
        $userRow = $st->fetch();
        if (!$userRow) {
            Auth::logoutStaff();
            Helpers::redirect('/staff/login');
        }

        $prefs = self::decodePreferences($userRow['preferences_json'] ?? null);
        $permittedTabs = self::permittedTabsForRole((string) $userRow['role']);

        // Order tabs by saved tab_order while keeping any new system tabs appended
        if (!empty($prefs['tab_order']) && is_array($prefs['tab_order'])) {
            $orderPos = array_flip($prefs['tab_order']);
            usort($permittedTabs, static function (array $a, array $b) use ($orderPos): int {
                $pa = $orderPos[$a['href']] ?? 999;
                $pb = $orderPos[$b['href']] ?? 999;
                return $pa <=> $pb;
            });
        }

        $tab = trim((string) ($_GET['tab'] ?? 'profile'));
        if (!in_array($tab, ['profile', 'security', 'tabs'], true)) {
            $tab = 'profile';
        }

        View::render('shared/settings', [
            'title'         => 'Account & Tab Settings',
            'currentUser'   => $userRow,
            'prefs'         => $prefs,
            'permittedTabs' => $permittedTabs,
            'activeTab'     => $tab,
        ]);
    }

    public function updateProfile(): void
    {
        $sessionUser = Auth::requireRole(['admin', 'cashier', 'technician']);
        Csrf::verifyOrFail();

        $uid = (int) $sessionUser['id'];
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email = trim(strtolower((string) ($_POST['email'] ?? '')));
        $contact = trim((string) ($_POST['contact_number'] ?? ''));

        if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 120) {
            Helpers::flash('danger', 'Display name must be between 2 and 120 characters.');
            Helpers::redirect('/settings?tab=profile');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Helpers::flash('danger', 'Please enter a valid email address.');
            Helpers::redirect('/settings?tab=profile');
        }

        $pdo = Database::getConnection();
        $dup = $pdo->prepare('SELECT id FROM users WHERE email = :email AND id <> :id LIMIT 1');
        $dup->execute(['email' => $email, 'id' => $uid]);
        if ($dup->fetch()) {
            Helpers::flash('danger', 'That email address is already used by another staff account.');
            Helpers::redirect('/settings?tab=profile');
        }

        $curSt = $pdo->prepare('SELECT full_name, email, contact_number, email_verified_at, phone_verified_at FROM users WHERE id = :id LIMIT 1');
        $curSt->execute(['id' => $uid]);
        $current = $curSt->fetch();
        if (!$current) {
            Helpers::redirect('/staff/login');
        }

        $emailChanged = strcasecmp((string) $current['email'], $email) !== 0;
        $phoneChanged = trim((string) ($current['contact_number'] ?? '')) !== $contact;

        $pdo->prepare(
            'UPDATE users
             SET full_name = :name,
                 email = :email,
                 contact_number = :phone,
                 email_verified_at = :ev,
                 phone_verified_at = :pv
             WHERE id = :id'
        )->execute([
            'name'  => $fullName,
            'email' => $email,
            'phone' => $contact !== '' ? $contact : null,
            'ev'    => $emailChanged ? null : ($current['email_verified_at'] ?? null),
            'pv'    => $phoneChanged ? null : ($current['phone_verified_at'] ?? null),
            'id'    => $uid,
        ]);

        // Refresh active session immediately so TopBar name & email update without re-login
        $_SESSION['staff_user']['full_name'] = $fullName;
        $_SESSION['staff_user']['email'] = $email;

        AuditLogger::log('STAFF_PROFILE_UPDATED', 'user', $uid, null, "Updated profile ({$fullName}, {$email})");
        Helpers::flash('success', 'Profile details updated.');
        Helpers::redirect('/settings?tab=profile');
    }

    public function updatePassword(): void
    {
        $sessionUser = Auth::requireRole(['admin', 'cashier', 'technician']);
        Csrf::verifyOrFail();

        $uid = (int) $sessionUser['id'];
        $currentPw = (string) ($_POST['current_password'] ?? '');
        $newPw = (string) ($_POST['new_password'] ?? '');
        $confirmPw = (string) ($_POST['confirm_password'] ?? '');

        if (strlen($newPw) < 8) {
            Helpers::flash('danger', 'New password must be at least 8 characters long.');
            Helpers::redirect('/settings?tab=security');
        }
        if (!hash_equals($newPw, $confirmPw)) {
            Helpers::flash('danger', 'New password and confirmation do not match.');
            Helpers::redirect('/settings?tab=security');
        }

        $pdo = Database::getConnection();
        $st = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
        $st->execute(['id' => $uid]);
        $hash = (string) $st->fetchColumn();

        if ($hash === '' || !password_verify($currentPw, $hash)) {
            Helpers::flash('danger', 'Current password is incorrect.');
            Helpers::redirect('/settings?tab=security');
        }

        $newHash = password_hash($newPw, PASSWORD_DEFAULT);
        $pdo->prepare('UPDATE users SET password_hash = :h WHERE id = :id')
            ->execute(['h' => $newHash, 'id' => $uid]);

        session_regenerate_id(true);
        AuditLogger::log('STAFF_PASSWORD_CHANGED', 'user', $uid, null, 'Staff member changed own password.');
        Helpers::flash('success', 'Password changed successfully.');
        Helpers::redirect('/settings?tab=security');
    }

    public function updatePreferences(): void
    {
        $sessionUser = Auth::requireRole(['admin', 'cashier', 'technician']);
        Csrf::verifyOrFail();

        $uid = (int) $sessionUser['id'];
        $role = (string) $sessionUser['role'];
        $permittedHrefs = array_column(self::permittedTabsForRole($role), 'href');

        $wantsJson = !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
            || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
        $hasDashboardLayout = array_key_exists('dashboard_layout', $_POST);
        $redirect = $hasDashboardLayout && $role === 'admin' ? '/admin' : '/settings?tab=tabs';
        $dashboardBranch = $_POST['dashboard_branch_id'] ?? null;
        if ($hasDashboardLayout && $role === 'admin' && (is_string($dashboardBranch) || is_int($dashboardBranch))) {
            $branchValue = (string) $dashboardBranch;
            if (strlen($branchValue) <= 10 && ctype_digit($branchValue)
                && (int) $branchValue > 0 && (int) $branchValue <= 4294967295) {
                $redirect .= '?branch_id=' . (int) $branchValue;
            }
        }
        $dashboardLayout = null;
        if ($hasDashboardLayout) {
            if ($role !== 'admin') {
                $message = 'Only administrators can customize the admin dashboard.';
                if ($wantsJson) {
                    Helpers::json(['ok' => false, 'message' => $message], 403);
                }
                Helpers::flash('danger', $message);
                Helpers::redirect($redirect);
            }
            try {
                $dashboardLayout = DashboardLayout::fromInput($_POST['dashboard_layout']);
            } catch (\InvalidArgumentException $e) {
                if ($wantsJson) {
                    Helpers::json(['ok' => false, 'message' => $e->getMessage()], 422);
                }
                Helpers::flash('danger', $e->getMessage());
                Helpers::redirect($redirect);
            }
        }

        $patch = self::workspacePatch($_POST);
        if (!empty($_POST['reset_tabs'])) {
            $patch = ['hidden_tabs' => [], 'tab_order' => $permittedHrefs];
        } else {
            if (is_array($_POST['visible_tabs'] ?? null) || !empty($_POST['tabs_panel_present'])) {
                $patch['hidden_tabs'] = array_values(array_diff(
                    $permittedHrefs,
                    self::tabValues($_POST['visible_tabs'] ?? null)
                ));
            }
            if (is_array($_POST['tab_order'] ?? null)) {
                $order = array_values(array_intersect(self::tabValues($_POST['tab_order']), $permittedHrefs));
                $patch['tab_order'] = array_values(array_unique(array_merge($order, $permittedHrefs)));
            }
        }

        if ($hasDashboardLayout) {
            $patch['dashboard_layout'] = $dashboardLayout;
        }

        $pdo = Database::getConnection();
        try {
            $pdo->beginTransaction();
            $current = $pdo->prepare('SELECT preferences_json FROM users WHERE id = :id FOR UPDATE');
            $current->execute(['id' => $uid]);
            $row = $current->fetch();
            if (!$row) {
                throw new \RuntimeException('Staff account no longer exists.');
            }
            $decoded = json_decode($row['preferences_json'] ?? '', true);
            $stored = is_array($decoded) ? $decoded : [];
            $json = json_encode((object) ($patch + $stored), JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            if ($patch) {
                $pdo->prepare('UPDATE users SET preferences_json = :p WHERE id = :id')
                    ->execute(['p' => $json, 'id' => $uid]);
                AuditLogger::log('STAFF_PREFERENCES_UPDATED', 'user', $uid, null, 'Updated staff workspace preferences.');
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Workspace preference save failed: ' . $e->getMessage());
            if ($wantsJson) {
                Helpers::json(['ok' => false, 'message' => 'Could not save workspace settings. Please try again.'], 500);
            }
            Helpers::flash('danger', 'Could not save workspace settings. Please try again.');
            Helpers::redirect($redirect);
        }

        $prefs = self::decodePreferences($json);
        $_SESSION['staff_user']['preferences'] = $prefs;
        if ($wantsJson) {
            Helpers::json(['ok' => true, 'preferences' => $prefs]);
        }
        Helpers::flash('success', !empty($_POST['reset_tabs']) ? 'Navigation tabs reset to defaults.' : 'Settings saved.');
        Helpers::redirect($redirect);
    }

    public function health(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $dbOk = false;
        try {
            Database::getConnection()->query('SELECT 1');
            $dbOk = true;
        } catch (\Throwable $e) {
            $dbOk = false;
        }
        http_response_code($dbOk ? 200 : 503);
        echo json_encode([
            'status'    => $dbOk ? 'ok' : 'degraded',
            'env'       => Helpers::appEnv(),
            'demo_mode' => Helpers::isDemoMode(),
            'db'        => $dbOk ? 'ok' : 'error',
            'php'       => PHP_VERSION,
        ]);
    }
}
