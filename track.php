<?php
declare(strict_types=1);
require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/public/tracking.php';
require_once __DIR__ . '/app/customer/interactions.php';
startAppSession();
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');
$modalRequest = requestText($_GET, 'modal') === '1';
$repair = null;
$error = '';
$errorField = '';
$enteredCode = '';
$notice = (string) ($_SESSION['public_tracking_notice'] ?? '');
unset($_SESSION['public_tracking_notice']);
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfIsValid(requestText($_POST, 'csrf_token'))) {
            http_response_code(403);
            $error = 'This form expired. Please enter your tracking code again.';
        } elseif (($action = requestText($_POST, 'action')) === 'close') {
            unset($_SESSION['public_tracking']);
            if (!$modalRequest) { header('Location: track.php', true, 303); exit(); }
        } elseif (in_array($action, ['approve_quote', 'decline_quote'], true)) {
            $access = $_SESSION['public_tracking'] ?? null;
            if (!is_array($access) || (int) ($access['expires'] ?? 0) <= time()) {
                unset($_SESSION['public_tracking']);
                http_response_code(403);
                $error = 'Your tracking session expired. Re-enter your current code and PIN.';
            } else {
                try {
                    $deviceIdText = requestText($_POST, 'device_id');
                    $revisionText = requestText($_POST, 'quote_version');
                    if (!ctype_digit($deviceIdText) || !ctype_digit($revisionText)) {
                        throw new DomainException('Refresh tracking and review the current estimate before responding.');
                    }
                    $decision = $action === 'approve_quote' ? 'APPROVED' : 'DECLINED';
                    publicDecideQuote(
                        getPDO(),
                        (string) $access['token'],
                        (string) ($access['pin'] ?? ''),
                        (int) $deviceIdText,
                        (int) $revisionText,
                        $decision,
                        requestText($_POST, 'comment'),
                    );
                    $_SESSION['public_tracking_notice'] = $decision === 'APPROVED'
                        ? 'Your approval was saved for this estimate. The branch can arrange the next repair step.'
                        : 'Your decline was saved for this estimate. Contact the branch to discuss next steps.';
                    if ($modalRequest) { $notice = (string) ($_SESSION['public_tracking_notice'] ?? ''); unset($_SESSION['public_tracking_notice']); }
                    else { header('Location: track.php', true, 303); exit(); }
                } catch (DomainException $problem) {
                    $error = $problem->getMessage();
                }
                $repair = publicRepair(
                    getPDO(),
                    (string) $access['token'],
                    (string) ($access['pin'] ?? ''),
                );
                if (!$repair) {
                    unset($_SESSION['public_tracking']);
                    $error = 'Tracking access expired or was replaced. Enter your current private code.';
                }
            }
        } elseif (in_array($action, ['create_interaction', 'reply_interaction', 'withdraw_interaction'], true)) {
            $access = $_SESSION['public_tracking'] ?? null;
            if (!is_array($access) || (int) ($access['expires'] ?? 0) <= time()) {
                unset($_SESSION['public_tracking']);
                http_response_code(403);
                $error = 'Your tracking session expired. Re-enter your current code and PIN.';
            } else {
                if (!reserveLoginAttempt(
                    'portal-write:' . hash('sha256', (string) ($access['token'] ?? '')),
                    'tracking:' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'),
                )) {
                    http_response_code(429);
                    header('Retry-After: 900');
                    $error = 'Too many messages or service requests. Please try again in 15 minutes.';
                    $repair = publicRepair(
                        getPDO(),
                        (string) $access['token'],
                        (string) ($access['pin'] ?? ''),
                    );
                } else {
                try {
                    $deviceText = requestText($_POST, 'device_id');
                    if (!ctype_digit($deviceText)) {
                        throw new DomainException('Refresh tracking and choose the device again.');
                    }
                    $deviceId = (int) $deviceText;
                    if ($action === 'create_interaction') {
                        customerInteractionCreate(
                            getPDO(),
                            (string) $access['token'],
                            (string) ($access['pin'] ?? ''),
                            $deviceId,
                            requestText($_POST, 'interaction_type'),
                            requestText($_POST, 'subject'),
                            requestText($_POST, 'message'),
                            requestText($_POST, 'request_category'),
                        );
                        $_SESSION['public_tracking_notice'] = 'Your message or request was sent to the service team.';
                    } else {
                        $threadText = requestText($_POST, 'thread_id');
                        if (!ctype_digit($threadText)) {
                            throw new DomainException('Refresh tracking and open the conversation again.');
                        }
                        if ($action === 'reply_interaction') {
                            customerInteractionReply(
                                getPDO(),
                                (string) $access['token'],
                                (string) ($access['pin'] ?? ''),
                                $deviceId,
                                (int) $threadText,
                                requestText($_POST, 'message'),
                            );
                            $_SESSION['public_tracking_notice'] = 'Your reply was sent to the service team.';
                        } else {
                            customerInteractionWithdraw(
                                getPDO(),
                                (string) $access['token'],
                                (string) ($access['pin'] ?? ''),
                                $deviceId,
                                (int) $threadText,
                            );
                            $_SESSION['public_tracking_notice'] = 'Your request was withdrawn. This did not cancel the repair ticket.';
                        }
                    }
                    if (!$modalRequest) { header('Location: track.php', true, 303); exit(); }
                } catch (DomainException $problem) {
                    $error = $problem->getMessage();
                    $repair = publicRepair(
                        getPDO(),
                        (string) $access['token'],
                        (string) ($access['pin'] ?? ''),
                    );
                }
                if ($modalRequest && $error === '') {
                    $notice = (string) ($_SESSION['public_tracking_notice'] ?? '');
                    unset($_SESSION['public_tracking_notice']);
                    $repair = publicRepair(getPDO(), (string) $access['token'], (string) ($access['pin'] ?? ''));
                }
                }
            }
        } else {
            $enteredCode = substr(trim(requestText($_POST, 'tracking_code')), 0, 65);
            $token = strtolower($enteredCode);
            $pin = trim(requestText($_POST, 'portal_pin'));
            $shortCode = preg_match('/^[a-f0-9]{5}$/D', $token);
            $address = 'tracking:' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
            unset($_SESSION['public_tracking']);

            // Format errors can be corrected before spending a verification attempt.
            if (!$shortCode && !preg_match('/^[a-f0-9]{64}$/D', $token)) {
                $errorField = 'tracking-code';
                $error = 'Enter the five-character tracking code from your branch, using 0–9 and A–F.';
            } elseif ($shortCode && !preg_match('/^[0-9]{4}$/D', $pin)) {
                $errorField = 'portal-pin';
                $error = 'Enter the four-digit PIN for this tracking code.';
            } elseif (!reserveLoginAttempt('portal-code:' . hash('sha256', strtoupper($token)), $address)) {
                http_response_code(429);
                $error = 'Too many attempts. Please try again in 15 minutes.';
            } else {
                $repair = publicRepair(getPDO(), $token, $pin);
                if ($repair) {
                    $_SESSION['public_tracking'] = [
                        'token' => $token,
                        'pin' => $pin,
                        'expires' => time() + 1800,
                    ];
                    if (!$modalRequest) { header('Location: track.php', true, 303); exit(); }
                } else {
                    $error =
                        'Tracking access could not be verified. Check your code and PIN or ask the branch for a new one.';
                }
            }
        }
    } elseif (isset($_SESSION['public_tracking'])) {
        $access = $_SESSION['public_tracking'];
        if ($access['expires'] > time()) {
            // Revalidate every request: replacing a code also revokes open sessions.
            $repair = publicRepair(
                getPDO(),
                $access['token'],
                $access['pin'] ?? '',
                requestText($_GET, 'history_page', '1'),
            );
        }
        if (!$repair) {
            unset($_SESSION['public_tracking']);
            $error = 'Tracking access expired or was replaced. Enter your current private code.';
        }
    }
} catch (Throwable $problem) {
    error_log('RepairTrack public tracking unavailable: ' . get_class($problem));
    http_response_code(503);
    $error = 'Repair updates are temporarily unavailable. Please try again or contact your branch.';
}
$googleMapsApiKey = '';
if ($repair) {
    try {
        $googleMapsApiKey = trim((string) (databaseConfig()['google_maps_api_key'] ?? ''));
    } catch (Throwable $problem) {
        // Customer tracking remains usable when Maps is not configured.
        $googleMapsApiKey = '';
    }
}
$interactionStorageReady = true;
if ($repair) {
    try {
        foreach ($repair['devices'] as &$device) {
            $device['interactions'] = customerInteractionPortalData(
                getPDO(),
                (int) $device['ticket_device_id'],
            );
        }
        unset($device);
    } catch (Throwable $problem) {
        // Older databases remain usable for tracking until the additive migration is applied.
        error_log('RepairTrack customer interaction storage unavailable: ' . get_class($problem));
        $interactionStorageReady = false;
        foreach ($repair['devices'] as &$device) {
            $device['interactions'] = [];
        }
        unset($device);
    }
}
require __DIR__ . '/views/public/tracking.php';
