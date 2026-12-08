<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/staff/branches.php';
startAppSession();
$admin = requireAdmin();
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
$pdo = getPDO();
$googleMapsApiKey = trim((string)(databaseConfig()['google_maps_api_key'] ?? ''));
$errors = [];
$review = false;
$branchId = 0;
$version = '';
$values = branchReadValues([]);
$managerValues = ['full_name' => '', 'email' => ''];
$notice = $_SESSION['branch_notice'] ?? '';
unset($_SESSION['branch_notice']);
foreach ($_SESSION['branch_forms'] ?? [] as $key => $state) {
    if ($state['expires'] < time()) {
        unset($_SESSION['branch_forms'][$key]);
    }
}
try {
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfIsValid(requestText($_POST, 'csrf_token'))) {
        unavailablePage('This form expired. Reload branch management.', 403);
    }
    $key = requestText($_POST, 'form_key');
    $state = $_SESSION['branch_forms'][$key] ?? null;
    if (!$state) {
        unavailablePage('This form was already used or expired. Reload branch management.', 409);
    }
    $branchId = (int)$state['branch_id'];
    $version = (string)$state['version'];
    $intent = requestText($_POST, 'intent');
    if ($intent === 'review') {
        $values = branchReadValues($_POST);
        $managerValues = [
            'full_name' => trim(requestText($_POST, 'manager_full_name')),
            'email' => strtolower(trim(requestText($_POST, 'manager_email'))),
        ];
        $errors = branchValidate($pdo, $values, $branchId);
        if (!$branchId) {
            if ($managerValues['full_name'] === '' || mb_strlen($managerValues['full_name']) > 160) {
                $errors['manager_full_name'] = 'Enter the initial Branch Manager name (up to 160 characters).';
            }
            if (!filter_var($managerValues['email'], FILTER_VALIDATE_EMAIL) || strlen($managerValues['email']) > 190) {
                $errors['manager_email'] = 'Enter a valid initial Branch Manager email address.';
            }
        }
        if (!$errors) {
            $_SESSION['branch_forms'][$key]['values'] = $values;
            $_SESSION['branch_forms'][$key]['manager'] = $managerValues;
            $_SESSION['branch_forms'][$key]['action'] = 'save';
            $review = true;
        }
    } elseif ($intent === 'edit') {
        $values = $state['values'] ?? $values;
        $managerValues = $state['manager'] ?? $managerValues;
        unset($_SESSION['branch_forms'][$key]['values'], $_SESSION['branch_forms'][$key]['manager'], $_SESSION['branch_forms'][$key]['action']);
    } elseif ($intent === 'confirm' && ($state['action'] ?? '') === 'save' && isset($state['values'])) {
        if ($branchId) {
            branchSave($pdo, (int)$admin['user_id'], $branchId, $version, $state['values']);
            $_SESSION['branch_notice'] = 'Branch profile updated.';
        } else {
            $created = branchCreateWithManager($pdo, (int) $admin['user_id'], $state['values'], $state['manager'] ?? []);
            $_SESSION['branch_manager_invitation'] = [
                'user_id' => $created['manager_user_id'],
                'token' => $created['token'],
            ];
            $_SESSION['branch_notice'] = 'Branch created and initial Branch Manager appointed.';
        }
        unset($_SESSION['branch_forms'][$key]);
        header('Location: branches.php', true, 303);
        exit();
    } elseif ($intent === 'toggle' && in_array(requestText($_POST, 'active'), ['0','1'], true)) {
        branchSetActive($pdo, (int)$admin['user_id'], $branchId, $version, requestText($_POST, 'active') === '1');
        unset($_SESSION['branch_forms'][$key]);
        $_SESSION['branch_notice'] = 'Branch status updated.';
        header('Location: branches.php', true, 303);
        exit();
    } else {
        throw new DomainException('Review the branch details before saving.');
    }
} else {
    $rawId = requestText($_GET, 'id', '0');
    if (!ctype_digit($rawId)) {
        unavailablePage('Invalid branch reference.', 400);
    }
    $branchId = (int)$rawId;
    if ($branchId) {
        $branch = branchLoad($pdo, $branchId, (int) $admin['user_id']);
        $version = branchVersion($branch);
        $values = branchReadValues($branch);
    }
    $key = bin2hex(random_bytes(24));
    $_SESSION['branch_forms'][$key] = [
        'branch_id' => $branchId,
        'version' => $version,
        'expires' => time() + 1200,
    ];
    if (count($_SESSION['branch_forms']) > 12) {
        array_shift($_SESSION['branch_forms']);
    }
}
} catch (DomainException $error) {
    $errors['general'] = $error->getMessage();
    $review = false;
} catch (Throwable $error) {
    error_log('RepairTrack branch management: ' . $error->getMessage());
    $errors['general'] = 'Branch management is temporarily unavailable. No partial branch setup was saved.';
    $review = false;
}
$list = branchList($pdo, (int) $admin['user_id']);
$actionKeys = [];
foreach ($list as $row) {
    $actionKeys[(int)$row['branch_id']] = bin2hex(random_bytes(24));
    $_SESSION['branch_forms'][$actionKeys[(int)$row['branch_id']]] = [
        'branch_id' => (int)$row['branch_id'],
        'version' => branchVersion($row),
        'expires' => time() + 1200,
    ];
}
$managerInvitation = $_SESSION['branch_manager_invitation'] ?? null;
unset($_SESSION['branch_manager_invitation']);
$managerActivationLink = '';
if ($managerInvitation) {
    $config = require __DIR__ . '/../config/config.php';
    $baseUrl = rtrim((string) ($config['app_url'] ?? ''), '/');
    $managerActivationLink = ($baseUrl && filter_var($baseUrl, FILTER_VALIDATE_URL) &&
        in_array(parse_url($baseUrl, PHP_URL_SCHEME), ['http', 'https'], true)
            ? $baseUrl . '/admin/' : '') . 'activate.php?token=' . rawurlencode($managerInvitation['token']);
}
require __DIR__ . '/../views/staff/branches.php';
