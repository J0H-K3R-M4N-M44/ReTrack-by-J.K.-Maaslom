<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/console/repository.php';
require_once __DIR__ . '/../app/customer/interactions.php';

startAppSession();
$user = requireAccount();
if (!rtRoleHasCapability((string) $user['role'], 'repair.queue.manage') &&
    !rtRoleHasCapability((string) $user['role'], 'repair.assigned.view')) {
    unavailablePage('Your role cannot manage customer conversations and requests.', 403);
}
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');

$idText = requestText($_GET, 'id', requestText($_POST, 'device_id'));
if (!ctype_digit($idText) || (int) $idText < 1) {
    unavailablePage('Choose a device.', 400);
}
$id = (int) $idText;
$error = '';

try {
    $pdo = getPDO();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfIsValid(requestText($_POST, 'csrf_token'))) {
            unavailablePage('The form expired. Reload customer interactions.', 403);
        }
        $threadText = requestText($_POST, 'thread_id');
        if (!ctype_digit($threadText) || (int) $threadText < 1) {
            throw new DomainException('Choose a valid conversation or request.');
        }
        if (requestText($_POST, 'action') === 'mark_read') {
            customerInteractionMarkRead($pdo, $user, $id, (int) $threadText);
            header('Location: customer-interactions.php?id=' . $id . '&read=1', true, 303);
            exit();
        }
        customerInteractionStaffSave(
            $pdo,
            $user,
            $id,
            (int) $threadText,
            requestText($_POST, 'message'),
            requestText($_POST, 'status'),
            requestText($_POST, 'response_state') !== '' ? requestText($_POST, 'response_state') : null,
            requestText($_POST, 'visibility') !== '' ? requestText($_POST, 'visibility') : 'CUSTOMER',
        );
        header('Location: customer-interactions.php?id=' . $id . '&saved=1', true, 303);
        exit();
    }
    $data = customerInteractionStaffData($pdo, $user, $id);
} catch (DomainException $problem) {
    $error = $problem->getMessage();
    try {
        $data = customerInteractionStaffData($pdo, $user, $id);
    } catch (DomainException $scopeProblem) {
        unavailablePage($scopeProblem->getMessage(), 404);
    }
} catch (Throwable $problem) {
    error_log('RepairTrack customer interactions: ' . get_class($problem));
    unavailablePage('Customer interactions are temporarily unavailable.');
}

if (!isset($data)) {
    $data = customerInteractionStaffData($pdo, $user, $id);
}
$saved = requestText($_GET, 'saved') === '1';
$markedRead = requestText($_GET, 'read') === '1';
$conversationRevision = hash('sha256', json_encode(array_map(static function (array $thread): array {
    $messageIds = array_column($thread['messages'], 'message_id');
    return [(int) $thread['thread_id'], (string) $thread['response_state'], $messageIds ? (int) max($messageIds) : 0];
}, $data['threads']), JSON_THROW_ON_ERROR));
require __DIR__ . '/../views/console/customer-interactions.php';
