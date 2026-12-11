<?php
/**
 * Reusable TopBar Component (composed of NavLinks, MoreMenu, BranchSwitcher, UserMenu, MobileDrawer)
 * Reads current user, role, and branch from existing Auth session context.
 */

use App\Controllers\SettingsController;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Helpers;
use App\Models\BranchModel;

$staff = Auth::user();
$customer = Auth::customerTicket();

// Active route path detection
$reqPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base = Helpers::basePath();
if ($base !== '' && str_starts_with($reqPath, $base)) {
    $reqPath = substr($reqPath, strlen($base));
}
$reqPath = '/' . ltrim($reqPath, '/');
if ($reqPath !== '/') {
    $reqPath = rtrim($reqPath, '/');
}

// Config-driven Role-Based Navigation (respecting per-user hidden_tabs & tab_order from /settings)
$allNavConfig = SettingsController::allNavConfig();

$userPrefs = ['hidden_tabs' => [], 'tab_order' => []];
if ($staff) {
    try {
        $pSt = Database::getConnection()->prepare('SELECT preferences_json FROM users WHERE id = :id LIMIT 1');
        $pSt->execute(['id' => (int) $staff['id']]);
        $userPrefs = SettingsController::decodePreferences($pSt->fetchColumn() ?: null);
    } catch (\Throwable $e) {
        // Fallback silently if preferences_json migration hasn't run yet
    }
}
$hiddenSet = array_flip($userPrefs['hidden_tabs'] ?? []);

$roleNavItems = [];
if ($staff) {
    foreach ($allNavConfig as $item) {
        if (in_array($staff['role'], $item['roles'], true)) {
            if (isset($hiddenSet[$item['href']])) {
                continue;
            }
            $isCurrent = !empty($item['exact'])
                ? ($reqPath === $item['href'])
                : ($reqPath === $item['href'] || str_starts_with($reqPath, $item['href'] . '/'));
            $item['active'] = $isCurrent;
            $roleNavItems[] = $item;
        }
    }
    if (!empty($userPrefs['tab_order']) && is_array($userPrefs['tab_order'])) {
        $orderPos = array_flip($userPrefs['tab_order']);
        usort($roleNavItems, static function (array $a, array $b) use ($orderPos): int {
            return ($orderPos[$a['href']] ?? 999) <=> ($orderPos[$b['href']] ?? 999);
        });
    }
} else {
    $roleNavItems[] = [
        'label' => 'Track Repair',
        'href' => '/',
        'icon' => 'bi-search',
        'active' => ($reqPath === '/' || $reqPath === '/track' || str_starts_with($reqPath, '/portal')),
    ];
}

// Clean user display values (strip redundant "(Admin)" suffix if present so role appears ONCE)
$cleanFullName = '';
$firstName = '';
$initials = 'U';
$unreadCount = 0;
$availableBranches = [];
$canSwitchBranch = false;
$pendingQuotesBell = 0;
$pendingSupplyBell = 0;
$notifTitle = 'Notifications';

if ($staff) {
    $cleanFullName = trim((string) preg_replace('/\s*\((admin|cashier|technician|manager)\)\s*$/i', '', $staff['full_name']));
    $parts = preg_split('/\s+/', $cleanFullName);
    $firstName = $parts[0] ?? $cleanFullName;
    $initials = strtoupper(substr($parts[0] ?? 'U', 0, 1) . substr($parts[1] ?? '', 0, 1));

    // Lightweight unread action badge count + branch list for multi-branch users
    try {
        $pdo = Database::getConnection();
        if ($staff['role'] === 'admin') {
            $availableBranches = (new BranchModel())->all(true);
            $canSwitchBranch = count($availableBranches) > 1;
            $pendingQuotesBell = (int) $pdo->query("SELECT COUNT(*) FROM quotes WHERE status = 'Pending Admin Validation'")->fetchColumn();
            try {
                $pendingSupplyBell = (int) $pdo->query("SELECT COUNT(*) FROM supply_requests WHERE status = 'Pending'")->fetchColumn();
            } catch (\Throwable $e) {
                $pendingSupplyBell = 0;
            }
            $unreadCount = $pendingQuotesBell + $pendingSupplyBell;
            if ($unreadCount > 0) {
                $partsTxt = [];
                if ($pendingQuotesBell > 0) {
                    $partsTxt[] = $pendingQuotesBell . ' pending quote' . ($pendingQuotesBell === 1 ? '' : 's');
                }
                if ($pendingSupplyBell > 0) {
                    $partsTxt[] = $pendingSupplyBell . ' part request' . ($pendingSupplyBell === 1 ? '' : 's');
                }
                $notifTitle = implode(', ', $partsTxt);
            }
        } elseif ($staff['role'] === 'cashier') {
            $st = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE branch_id = :b AND status IN ('Repaired - For Validation','Ready for Pickup')");
            $st->execute(['b' => (int) $staff['branch_id']]);
            $unreadCount = (int) $st->fetchColumn();
            if ($unreadCount > 0) {
                $notifTitle = $unreadCount . ' ticket(s) needing validation or pickup';
            }
        } elseif ($staff['role'] === 'technician') {
            $st = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE technician_id = :u AND status IN ('Received','Diagnosing','In Repair')");
            $st->execute(['u' => (int) $staff['id']]);
            $unreadCount = (int) $st->fetchColumn();
            if ($unreadCount > 0) {
                $notifTitle = $unreadCount . ' assigned ticket(s) active';
            }
        }
    } catch (\Throwable $e) {
        $unreadCount = 0;
    }
}

$homeUrl = $staff ? Auth::dashboardPathForRole($staff['role']) : '/';
$notifUrl = match ($staff['role'] ?? '') {
    'admin' => ($pendingQuotesBell === 0 && $pendingSupplyBell > 0) ? '/supplies?tab=requests' : '/admin/quotes',
    'cashier' => '/cashier?tab=validation',
    'technician' => '/technician',
    default => '/',
};
?>
<header class="rt-topbar no-print" id="rtTopBar">
    <div class="rt-topbar-inner">
        <!-- Brand (Icon + Wordmark, No Heavy Bordered Box) -->
        <a class="rt-tb-brand" href="<?= Helpers::e(Helpers::url($homeUrl)) ?>">
            <span class="rt-tb-brand-icon" aria-hidden="true"><i class="bi bi-wrench-adjustable"></i></span>
            <span>RepairTrack</span>
        </a>

        <!-- Primary Navigation (Role-Filtered + Priority+ MoreMenu) -->
        <?php require __DIR__ . '/NavLinks.php'; ?>

        <!-- Right Controls Cluster -->
        <div class="rt-tb-actions">
            <?php if ($staff): ?>
                <!-- Global Search Trigger -->
                <button type="button"
                        class="rt-tb-icon-btn rt-tb-search-btn"
                        id="rtTbSearchBtn"
                        data-search-url="<?= Helpers::e(Helpers::url('/board')) ?>"
                        aria-label="Global search (Ctrl+K)"
                        title="Search tickets (Ctrl+K)">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <span class="rt-tb-search-label">Search</span>
                    <kbd>⌘K</kbd>
                </button>

                <!-- Staff QR Scanner Trigger -->
                <button type="button"
                        class="rt-tb-icon-btn"
                        data-open-qr-scanner
                        aria-label="Scan ticket QR code"
                        title="Scan ticket QR code">
                    <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                </button>

                <!-- Notifications Bell -->
                <a href="<?= Helpers::e(Helpers::url($notifUrl)) ?>"
                   class="rt-tb-icon-btn"
                   aria-label="Notifications<?= $unreadCount > 0 ? ' (' . Helpers::e($notifTitle) . ')' : '' ?>"
                   title="<?= Helpers::e($notifTitle) ?>">
                    <i class="bi bi-bell" aria-hidden="true"></i>
                    <?php if ($unreadCount > 0): ?>
                        <span class="rt-tb-badge-dot" aria-hidden="true"><?= $unreadCount > 99 ? '99+' : $unreadCount ?></span>
                    <?php endif; ?>
                </a>

                <!-- Branch Switcher (Interactive for Multi-Branch, Static Badge Otherwise) -->
                <?php require __DIR__ . '/BranchSwitcher.php'; ?>

                <!-- User Menu (Avatar + First Name + Chevron; Logout lives inside) -->
                <?php require __DIR__ . '/UserMenu.php'; ?>

                <!-- Mobile Hamburger -->
                <button type="button"
                        class="rt-tb-icon-btn rt-tb-hamburger"
                        id="rtTbHamburger"
                        aria-label="Open navigation menu"
                        aria-controls="rtMobileDrawer"
                        aria-expanded="false">
                    <i class="bi bi-list fs-4" aria-hidden="true"></i>
                </button>
            <?php else: ?>
                <?php if ($customer): ?>
                    <span class="rt-tb-branch-btn rt-tb-branch-static">
                        <i class="bi bi-ticket-perforated" aria-hidden="true"></i>
                        <span class="font-monospace"><?= Helpers::e($customer['ticket_code']) ?></span>
                    </span>
                    <form method="POST" action="<?= Helpers::e(Helpers::url('/portal/logout')) ?>" class="d-inline">
                        <?= Csrf::field() ?>
                        <button type="submit" class="rt-tb-icon-btn" aria-label="Exit customer portal">Exit</button>
                    </form>
                <?php endif; ?>
                <a class="rt-tb-branch-btn" style="text-decoration:none;" href="<?= Helpers::e(Helpers::url('/staff/login')) ?>">
                    <i class="bi bi-person-lock" aria-hidden="true"></i>
                    <span>Staff Login</span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</header>

<?php if ($staff): ?>
    <?php require __DIR__ . '/MobileDrawer.php'; ?>
    <?php require __DIR__ . '/SettingsModal.php'; ?>
    <?php require __DIR__ . '/QrScannerModal.php'; ?>
<?php endif; ?>
