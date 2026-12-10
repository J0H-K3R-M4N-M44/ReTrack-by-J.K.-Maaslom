<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\ApiResponse;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Helpers;
use App\Core\View;
use App\Services\AuditLogger;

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

    /**
     * Decode user preferences JSON safely with sensible defaults.
     */
    public static function decodePreferences(?string $raw): array
    {
        $defaults = [
            'hidden_tabs'    => [],
            'tab_order'      => [],
            'theme'          => 'system',
            'accent'         => '',
            'density'        => 'comfortable',
            'board_view'     => 'kanban',
            'board_sort'     => 'urgency',
            'page_size'      => 8,
            'mine_default'   => false,
            'tour_completed' => false,
        ];
        if (!$raw) {
            return $defaults;
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return $defaults;
        }
        return array_merge($defaults, $decoded);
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

        $pdo = Database::getConnection();
        $curRaw = $pdo->prepare('SELECT preferences_json FROM users WHERE id = :id LIMIT 1');
        $curRaw->execute(['id' => $uid]);
        $prefs = self::decodePreferences($curRaw->fetchColumn() ?: null);

        if (!empty($_POST['reset_tabs'])) {
            $prefs['hidden_tabs'] = [];
            $prefs['tab_order'] = $permittedHrefs;
        } else {
            // Visible tabs submitted as visible_tabs[]; any permitted tab not checked is hidden (including Primary Home Tab)
            $visiblePosted = $_POST['visible_tabs'] ?? null;
            if (is_array($visiblePosted)) {
                $visibleClean = array_values(array_intersect($permittedHrefs, array_map('strval', $visiblePosted)));
                $prefs['hidden_tabs'] = array_values(array_diff($permittedHrefs, $visibleClean));
            }

            $orderPosted = $_POST['tab_order'] ?? null;
            if (is_array($orderPosted)) {
                $orderClean = array_values(array_intersect(array_map('strval', $orderPosted), $permittedHrefs));
                // Append any newly added system tabs not present in POST
                foreach ($permittedHrefs as $href) {
                    if (!in_array($href, $orderClean, true)) {
                        $orderClean[] = $href;
                    }
                }
                $prefs['tab_order'] = $orderClean;
            }
        }

        // Workspace preferences (synced with localStorage rt_user_settings_v1)
        $allowedThemes = ['system', 'slate', 'linen', 'tide', 'ember', 'forest'];
        $allowedViews = ['kanban', 'table', 'list'];
        $allowedSorts = ['urgency', 'oldest', 'newest'];

        if (isset($_POST['theme']) && in_array($_POST['theme'], $allowedThemes, true)) {
            $prefs['theme'] = $_POST['theme'];
        }
        if (isset($_POST['accent'])) {
            $acc = trim((string) $_POST['accent']);
            $prefs['accent'] = ($acc === '' || preg_match('/^#[0-9a-f]{6}$/i', $acc)) ? $acc : '';
        }
        if (isset($_POST['density']) && in_array($_POST['density'], ['comfortable', 'compact'], true)) {
            $prefs['density'] = $_POST['density'];
        }
        if (isset($_POST['board_view']) && in_array($_POST['board_view'], $allowedViews, true)) {
            $prefs['board_view'] = $_POST['board_view'];
        }
        if (isset($_POST['board_sort']) && in_array($_POST['board_sort'], $allowedSorts, true)) {
            $prefs['board_sort'] = $_POST['board_sort'];
        }
        if (isset($_POST['page_size'])) {
            $ps = (int) $_POST['page_size'];
            $prefs['page_size'] = in_array($ps, [8, 10, 25, 50], true) ? $ps : 8;
        }
        $prefs['mine_default'] = !empty($_POST['mine_default']);

        $json = json_encode($prefs, JSON_UNESCAPED_SLASHES);
        $pdo->prepare('UPDATE users SET preferences_json = :p WHERE id = :id')
            ->execute(['p' => $json, 'id' => $uid]);

        $_SESSION['staff_user']['preferences'] = $prefs;
        AuditLogger::log('STAFF_PREFERENCES_UPDATED', 'user', $uid, null, 'Customized navigation tabs and workspace preferences.');
        Helpers::flash('success', !empty($_POST['reset_tabs']) ? 'Navigation tabs reset to defaults.' : 'Tab customization and workspace settings saved.');
        Helpers::redirect('/settings?tab=tabs');
    }

    public function markTourComplete(): void
    {
        $sessionUser = Auth::requireRole(['admin', 'cashier', 'technician']);
        Csrf::verifyOrFail();

        $uid = (int) $sessionUser['id'];
        $pdo = Database::getConnection();
        $st = $pdo->prepare('SELECT preferences_json FROM users WHERE id = :id LIMIT 1');
        $st->execute(['id' => $uid]);
        $prefs = self::decodePreferences($st->fetchColumn() ?: null);
        $prefs['tour_completed'] = true;

        $pdo->prepare('UPDATE users SET preferences_json = :p WHERE id = :id')
            ->execute(['p' => json_encode($prefs, JSON_UNESCAPED_SLASHES), 'id' => $uid]);

        $_SESSION['staff_user']['preferences'] = $prefs;
        ApiResponse::ok(['tour_completed' => true]);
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
