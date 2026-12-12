<?php
/**
 * RepairTrack Front Controller (/public/index.php)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\BoardController;
use App\Controllers\CashierController;
use App\Controllers\CatalogController;
use App\Controllers\ChatController;
use App\Controllers\CustomerController;
use App\Controllers\GuideController;
use App\Controllers\NotificationApiController;
use App\Controllers\QrApiController;
use App\Controllers\SettingsController;
use App\Controllers\SupplyController;
use App\Controllers\TechnicianController;
use App\Core\Auth;
use App\Core\Helpers;
use App\Core\Router;

// Auto-ensure runtime writable directories exist (uploads, QR cache, logs)
foreach ([
    dirname(__DIR__) . '/storage/logs',
    dirname(__DIR__) . '/storage/qrcodes',
    __DIR__ . '/uploads',
    __DIR__ . '/qrcodes',
] as $rtDir) {
    if (!is_dir($rtDir)) {
        @mkdir($rtDir, 0775, true);
    }
}

// Environment runtime hardening (strict offline vs online separation)
if (!Helpers::isDebug()) {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', dirname(__DIR__) . '/storage/logs/app.log');
} else {
    ini_set('display_errors', '1');
}

if (PHP_SAPI !== 'cli') {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');

    $reqUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);

    if (Helpers::isOnline() && $isHttps) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }

    if (
        Helpers::isOnline()
        && Helpers::config('app.force_https', true)
        && !$isHttps
        && !str_ends_with(rtrim($reqUri, '/'), '/health')
    ) {
        $configuredHost = (string) parse_url((string) Helpers::config('app.url', ''), PHP_URL_HOST);
        $rawHost = trim((string) ($_SERVER['HTTP_HOST'] ?? ''));
        $safeHost = ($configuredHost !== '')
            ? $configuredHost
            : (preg_match('/^[a-z0-9.\-]+(?::\d{1,5})?$/i', $rawHost) === 1 ? $rawHost : '');
        if ($safeHost !== '') {
            $target = 'https://' . $safeHost . ($_SERVER['REQUEST_URI'] ?? '/');
            header('Location: ' . str_replace(["\r", "\n"], '', $target), true, 308);
            exit;
        }
    }
}

date_default_timezone_set((string) Helpers::config('app.timezone', 'Asia/Manila'));
Auth::startSession();

$router = new Router();

// --- Online Deployment Health Check ---
$router->get('/health', [SettingsController::class, 'health']);

// --- Public Customer Portal ---
$router->get('/', [CustomerController::class, 'home']);
$router->get('/guide', [GuideController::class, 'index']);
$router->get('/track', [CustomerController::class, 'home']);
$router->post('/track', [CustomerController::class, 'verifyPortal']);
$router->get('/portal/ticket', [CustomerController::class, 'showTicket']);
$router->post('/portal/quote/respond', [CustomerController::class, 'respondQuote']);
$router->post('/portal/release-method', [CustomerController::class, 'selectReleaseMethod']);
$router->post('/portal/logout', [CustomerController::class, 'logoutPortal']);

// --- QR Code API v1 & Public Opaque Redirect ---
$router->get('/q/{token}', [QrApiController::class, 'publicRedirect']);
$router->get('/api/v1/public/qr/{token}', [QrApiController::class, 'publicRedirect']);
$router->get('/api/v1/tickets/{code}/qr', [QrApiController::class, 'show']);
$router->post('/api/v1/tickets/{id}/qr/regenerate', [QrApiController::class, 'regenerate']);
$router->post('/api/v1/qr/resolve', [QrApiController::class, 'resolve']);
$router->get('/api/v1/qr/scan-log', [QrApiController::class, 'scanLog']);

// --- Notifications & Contact Verification API v1 ---
$router->post('/api/v1/validate/contact', [NotificationApiController::class, 'validateContact']);
$router->post('/api/v1/verify/send', [NotificationApiController::class, 'sendVerification']);
$router->post('/api/v1/verify/confirm', [NotificationApiController::class, 'confirmVerification']);
$router->post('/api/v1/notifications/send', [NotificationApiController::class, 'sendNotification']);
$router->get('/api/v1/notifications/logs', [NotificationApiController::class, 'logs']);

// --- Live Chat AJAX API (Customer + Staff) ---
$router->get('/api/chat/{id}', [ChatController::class, 'poll']);
$router->post('/api/chat/{id}', [ChatController::class, 'send']);

// --- Staff Authentication, Password Recovery & Account Settings ---
$router->get('/staff/login', [AuthController::class, 'showLogin']);
$router->post('/staff/login', [AuthController::class, 'login']);
$router->post('/staff/logout', [AuthController::class, 'logout']);
$router->get('/staff/forgot-password', [AuthController::class, 'showForgotPassword']);
$router->post('/staff/forgot-password', [AuthController::class, 'sendResetLink']);
$router->get('/staff/reset-password', [AuthController::class, 'showResetPassword']);
$router->post('/staff/reset-password', [AuthController::class, 'completeReset']);
$router->get('/settings', [SettingsController::class, 'index']);
$router->post('/settings/profile', [SettingsController::class, 'updateProfile']);
$router->post('/settings/password', [SettingsController::class, 'updatePassword']);
$router->post('/settings/preferences', [SettingsController::class, 'updatePreferences']);

// --- Shared Status Board & Interactive Board API ---
$router->get('/board', [BoardController::class, 'index']);
$router->get('/api/board/tickets', [BoardController::class, 'apiTickets']);
$router->get('/api/board/ticket/{id}', [BoardController::class, 'apiTicketDetail']);
$router->post('/api/board/ticket/{id}/status', [BoardController::class, 'apiTransitionStatus']);
$router->post('/api/board/ticket/{id}/note', [BoardController::class, 'apiAddNote']);
$router->post('/api/board/ticket/{id}/assign', [BoardController::class, 'apiAssignTech']);

// --- Device & Issue Catalog (All Staff) ---
$router->get('/catalog', [CatalogController::class, 'index']);
$router->get('/api/catalog', [CatalogController::class, 'apiCatalog']);
$router->post('/catalog/type/save', [CatalogController::class, 'saveType']);
$router->post('/catalog/brand/save', [CatalogController::class, 'saveBrand']);
$router->post('/catalog/model/save', [CatalogController::class, 'saveModel']);
$router->post('/catalog/issue/save', [CatalogController::class, 'saveIssue']);
$router->post('/catalog/toggle', [CatalogController::class, 'toggle']);

// --- Supplies, Parts Inventory & Procurement (All Staff, Role-Adaptive) ---
$router->get('/supplies', [SupplyController::class, 'index']);
$router->get('/api/v1/supplies', [SupplyController::class, 'apiList']);
$router->post('/supplies/save', [SupplyController::class, 'saveSupply']);
$router->post('/supplies/{id}/adjust', [SupplyController::class, 'adjustStock']);
$router->post('/supplies/requests/create', [SupplyController::class, 'createRequest']);
$router->post('/supplies/requests/{id}/transition', [SupplyController::class, 'transitionRequest']);
$router->post('/supplies/invoices/receive', [SupplyController::class, 'receiveInvoice']);
$router->get('/supplies/invoices/{id}/print', [SupplyController::class, 'printInvoice']);
$router->get('/supplies/invoices/csv', [SupplyController::class, 'exportInvoicesCsv']);

// --- Returning Customer Lookup API v1 ---
$router->get('/api/v1/customers/lookup', [CashierController::class, 'apiCustomerLookup']);

// --- Cashier Cash Desk ---
$router->get('/cashier', [CashierController::class, 'dashboard']);
$router->get('/cashier/intake', [CashierController::class, 'showIntake']);
$router->post('/cashier/intake', [CashierController::class, 'storeIntake']);
$router->get('/cashier/slip/{id}', [CashierController::class, 'showSlip']);
$router->get('/cashier/invoice/{id}/print', [CashierController::class, 'showInvoicePrint']);
$router->get('/cashier/ticket/{id}', [CashierController::class, 'showTicket']);
$router->post('/cashier/ticket/{id}/assign-tech', [CashierController::class, 'assignTechnician']);
$router->post('/cashier/ticket/{id}/validate-receipt', [CashierController::class, 'validateReceipt']);
$router->post('/cashier/ticket/{id}/payment', [CashierController::class, 'recordPayment']);
$router->post('/cashier/ticket/{id}/dispatch', [CashierController::class, 'dispatchDelivery']);
$router->post('/cashier/ticket/{id}/release', [CashierController::class, 'releaseDevice']);

// --- Technician Bench ---
$router->get('/technician', [TechnicianController::class, 'dashboard']);
$router->get('/technician/ticket/{id}', [TechnicianController::class, 'showTicket']);
$router->post('/technician/ticket/{id}/diagnose', [TechnicianController::class, 'startDiagnosis']);
$router->post('/technician/ticket/{id}/quote', [TechnicianController::class, 'submitQuote']);
$router->post('/technician/ticket/{id}/start-repair', [TechnicianController::class, 'startRepair']);
$router->post('/technician/ticket/{id}/toggle-parts', [TechnicianController::class, 'toggleParts']);
$router->post('/technician/ticket/{id}/note', [TechnicianController::class, 'addProgressNote']);
$router->post('/technician/ticket/{id}/finish', [TechnicianController::class, 'finishRepaired']);
$router->post('/technician/ticket/{id}/unrepairable', [TechnicianController::class, 'markUnrepairable']);

// --- Admin Dashboard & Management ---
$router->get('/admin', [AdminController::class, 'dashboard']);
$router->post('/admin/run-expiry-check', [AdminController::class, 'runExpiryCheck']);
$router->get('/admin/quotes', [AdminController::class, 'quotes']);
$router->post('/admin/quotes/{id}/approve', [AdminController::class, 'approveQuote']);
$router->post('/admin/quotes/{id}/return', [AdminController::class, 'returnQuote']);
$router->get('/admin/releases', [AdminController::class, 'releases']);
$router->post('/admin/releases/{id}/assign', [AdminController::class, 'assignReleaseHandler']);
$router->get('/admin/invoices', [AdminController::class, 'invoices']);
$router->get('/admin/invoices/csv', [AdminController::class, 'exportInvoicesCsv']);
$router->get('/admin/branches', [AdminController::class, 'branches']);
$router->post('/admin/branches/save', [AdminController::class, 'saveBranch']);
$router->get('/admin/staff', [AdminController::class, 'staff']);
$router->post('/admin/staff/save', [AdminController::class, 'saveStaff']);
$router->post('/admin/staff/{id}/reset-password', [AdminController::class, 'resetStaffPassword']);
$router->get('/admin/audit', [AdminController::class, 'audit']);

// Dispatch current request
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $requestPath);
