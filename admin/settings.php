<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/settings/repository.php';

startAppSession();
$admin = requireAdmin();
if (!rtRoleHasCapability((string) $admin['role'], 'platform.settings.manage')) {
    unavailablePage('Your role cannot manage platform shop settings.', 403);
}
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');

$pdo = getPDO();
$actorId = (int) $admin['user_id'];
$allowedTabs = ['shop', 'terms', 'catalog'];
$tab = requestText($_GET, 'tab', 'shop');
if (!in_array($tab, $allowedTabs, true)) {
    $tab = 'shop';
}

$catalogSearch = trim(requestText($_GET, 'q'));
$catalogType = trim(requestText($_GET, 'type'));
$catalogState = requestText($_GET, 'state', 'all');
if (!in_array($catalogState, ['all', 'active', 'inactive'], true)) {
    $catalogState = 'all';
}
$rawPage = requestText($_GET, 'page', '1');
$catalogPage = ctype_digit($rawPage) && (int) $rawPage > 0 ? (int) $rawPage : 1;

$notice = $_SESSION['settings_notice'] ?? '';
unset($_SESSION['settings_notice']);
$errors = [];

$shopValues = shopSettingsLoad($pdo);
$termsDraft = [
    'version_code' => '',
    'title' => '',
    'body_text' => '',
    'make_active' => '1',
];
$catalogDraft = [
    'device_type' => '',
    'device_other' => '',
    'make' => '',
    'model' => '',
];

$catalogRedirectUrl = static function (string $search, string $type, string $state, int $page): string {
    $params = ['tab' => 'catalog'];
    if ($search !== '') {
        $params['q'] = $search;
    }
    if ($type !== '') {
        $params['type'] = $type;
    }
    if ($state !== 'all') {
        $params['state'] = $state;
    }
    if ($page > 1) {
        $params['page'] = (string) $page;
    }
    return 'settings.php?' . http_build_query($params);
};

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfIsValid(requestText($_POST, 'csrf_token'))) {
            unavailablePage('This form expired. Reload shop settings.', 403);
        }
        $intent = requestText($_POST, 'intent');
        if ($intent === 'save_shop_settings') {
            $tab = 'shop';
            [$validated, $fieldErrors] = shopSettingsValidate($_POST);
            $shopValues = array_merge($shopValues, $validated);
            if ($fieldErrors !== []) {
                $errors = $fieldErrors;
            } else {
                shopSettingsSave($pdo, $actorId, $validated);
                $_SESSION['settings_notice'] = 'Shop branding and operational defaults saved.';
                header('Location: settings.php?tab=shop', true, 303);
                exit();
            }
        } elseif ($intent === 'publish_terms') {
            $tab = 'terms';
            $termsDraft = [
                'version_code' => trim(requestText($_POST, 'version_code')),
                'title' => trim(requestText($_POST, 'title')),
                'body_text' => trim(requestText($_POST, 'body_text')),
                'make_active' => requestText($_POST, 'make_active') === '1' ? '1' : '0',
            ];
            termsPublish($pdo, $actorId, $termsDraft);
            $_SESSION['settings_notice'] = 'Published intake terms version "' . $termsDraft['version_code'] . '".';
            header('Location: settings.php?tab=terms', true, 303);
            exit();
        } elseif ($intent === 'activate_terms') {
            $tab = 'terms';
            $rawTermsId = requestText($_POST, 'terms_version_id');
            if (!ctype_digit($rawTermsId)) {
                throw new DomainException('Select a valid terms version to activate.');
            }
            termsActivate($pdo, $actorId, (int) $rawTermsId);
            $_SESSION['settings_notice'] = 'Active intake terms version updated.';
            header('Location: settings.php?tab=terms', true, 303);
            exit();
        } elseif ($intent === 'add_catalog') {
            $tab = 'catalog';
            $catalogDraft = [
                'device_type' => trim(requestText($_POST, 'device_type')),
                'device_other' => trim(requestText($_POST, 'device_other')),
                'make' => trim(requestText($_POST, 'make')),
                'model' => trim(requestText($_POST, 'model')),
            ];
            deviceCatalogAdd($pdo, $actorId, $catalogDraft);
            $_SESSION['settings_notice'] = 'Added "' . $catalogDraft['make'] . ' ' . $catalogDraft['model'] . '" to the device catalog.';
            header('Location: settings.php?tab=catalog', true, 303);
            exit();
        } elseif ($intent === 'toggle_catalog') {
            $tab = 'catalog';
            $rawCatalogId = requestText($_POST, 'catalog_id');
            $targetActive = requestText($_POST, 'active');
            $returnSearch = trim(requestText($_POST, 'return_q'));
            $returnType = trim(requestText($_POST, 'return_type'));
            $returnState = requestText($_POST, 'return_state', 'all');
            $returnPage = ctype_digit(requestText($_POST, 'return_page', '1'))
                ? (int) requestText($_POST, 'return_page', '1')
                : 1;
            if (!ctype_digit($rawCatalogId) || !in_array($targetActive, ['0', '1'], true)) {
                throw new DomainException('Invalid catalog status request.');
            }
            deviceCatalogSetActive($pdo, $actorId, (int) $rawCatalogId, $targetActive === '1');
            $_SESSION['settings_notice'] = $targetActive === '1'
                ? 'Device catalog entry reactivated.'
                : 'Device catalog entry deactivated.';
            header('Location: ' . $catalogRedirectUrl($returnSearch, $returnType, $returnState, $returnPage), true, 303);
            exit();
        } else {
            throw new DomainException('Unsupported settings action.');
        }
    }
} catch (DomainException $error) {
    $errors['general'] = $error->getMessage();
} catch (Throwable $error) {
    error_log('RepairTrack shop settings: ' . $error->getMessage());
    $errors['general'] = 'Shop settings are temporarily unavailable. No changes were saved.';
}

$settingDefs = shopSettingDefinitions();
$termsVersions = termsList($pdo);
$activeTermsCount = count(array_filter($termsVersions, static fn(array $r): bool => (int) $r['is_active'] === 1));
$catalogData = deviceCatalogList($pdo, $catalogSearch, $catalogType, $catalogState, $catalogPage, 15);
$catalogTotalAll = (int) $pdo->query('SELECT COUNT(*) FROM device_catalog WHERE is_active = 1')->fetchColumn();
$commonTimezones = [
    'Asia/Manila',
    'Asia/Singapore',
    'Asia/Tokyo',
    'UTC',
    'America/New_York',
    'America/Chicago',
    'America/Los_Angeles',
    'Europe/London',
    'Australia/Sydney',
];

require __DIR__ . '/../views/staff/settings.php';
