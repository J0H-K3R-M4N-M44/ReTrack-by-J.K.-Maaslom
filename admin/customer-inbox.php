<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/customer/inbox.php';

startAppSession();
$user = requireAccount();
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');

try {
    $page = customerInteractionInbox(getPDO(), $user, $_GET);
} catch (DomainException $error) {
    unavailablePage($error->getMessage(), 403);
} catch (Throwable $error) {
    error_log('RepairTrack customer inbox: ' . get_class($error));
    unavailablePage('The customer communication inbox is temporarily unavailable.');
}

$workspaceUser = $user;
$currentSection = 'communications';
$queryText = requestText($_GET, 'q');
$statusFilter = requestText($_GET, 'status');
$responseStateFilter = requestText($_GET, 'response_state');
require __DIR__ . '/../views/console/customer-inbox.php';
