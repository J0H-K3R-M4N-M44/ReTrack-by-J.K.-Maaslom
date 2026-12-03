<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/payments/repository.php';
require_once __DIR__ . '/../app/console/workspace.php';
startAppSession();
$user = requireRoles(['BRANCH_MANAGER', 'MANAGER']);
header('Cache-Control: no-store, private');

$pdo = getPDO();
$error = '';
$notice = $_SESSION['cash_exception_saved'] ?? '';
unset($_SESSION['cash_exception_saved']);
$request = null;
$requests = [];
$formKey = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfIsValid(requestText($_POST, 'csrf_token'))) {
        unavailablePage('The decision form expired. Reopen the request.', 403);
    }
    $formKey = requestText($_POST, 'form_key');
    $form = $_SESSION['cash_exception_forms'][$formKey] ?? null;
    if (!$form || ($form['expires'] ?? 0) < time()) {
        unavailablePage('This decision form expired or was already used.', 409);
    }
    $requestId = (int) ($form['request_id'] ?? 0);
    try {
        $request = cashBillExceptionForReview($pdo, $user, $requestId);
        $decision = requestText($_POST, 'decision');
        if (!in_array($decision, ['approve', 'reject'], true)) {
            throw new DomainException('Choose approve or reject.');
        }
        $decisionReason = trim(requestText($_POST, 'decision_reason'));
        $status = cashDecideBillException(
            $pdo,
            (int) $user['user_id'],
            $requestId,
            $decision === 'approve',
            $decisionReason,
        );
        unset($_SESSION['cash_exception_forms'][$formKey]);
        $_SESSION['cash_exception_saved'] = match ($status) {
            'APPROVED' => 'Exception request approved and executed.',
            'REJECTED' => 'Exception request rejected. No financial change was made.',
            'STALE' => 'Exception request closed as stale. The bill was not changed.',
            default => 'Exception request updated.',
        };
        header('Location: cash-exceptions.php', true, 303);
        exit();
    } catch (DomainException $problem) {
        $error = $problem->getMessage();
    } catch (Throwable $problem) {
        error_log('RepairTrack exception decision: ' . $problem->getMessage());
        $error = 'The decision could not be completed. No partial financial change was recorded.';
    }
}

try {
    $requestId = isset($_GET['request_id']) && ctype_digit(requestText($_GET, 'request_id'))
        ? (int) requestText($_GET, 'request_id')
        : 0;
    if ($requestId > 0) {
        $request = cashBillExceptionForReview($pdo, $user, $requestId);
        $formKey = bin2hex(random_bytes(24));
        $_SESSION['cash_exception_forms'][$formKey] = [
            'request_id' => $requestId,
            'expires' => time() + 900,
        ];
    } else {
        $requests = cashPendingBillExceptions($pdo, $user);
    }
} catch (DomainException $problem) {
    unavailablePage($problem->getMessage(), 404);
} catch (Throwable $problem) {
    error_log('RepairTrack exception queue: ' . $problem->getMessage());
    unavailablePage('The financial exception queue is unavailable.', 503);
}

require __DIR__ . '/../views/payments/exceptions.php';
