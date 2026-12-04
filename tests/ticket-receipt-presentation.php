<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/status_labels.php';

$expected = [
    'RECEIVED' => 'Received',
    'DIAGNOSING' => 'Diagnosing',
    'AWAITING_CUSTOMER_APPROVAL' => 'Awaiting customer approval',
    'AWAITING_PARTS' => 'Awaiting parts',
    'IN_PROGRESS' => 'In repair',
    'TESTING' => 'Testing',
    'READY_FOR_PICKUP' => 'Ready for pickup',
    'COMPLETED' => 'Completed',
    'CANCELLED' => 'Cancelled',
    'DRAFT' => 'Draft',
    'UNRECOGNIZED_STATE' => 'Unrecognized State',
];

foreach ($expected as $status => $label) {
    if (repairStatusLabel($status) !== $label) {
        throw new RuntimeException("Unexpected label for {$status}.");
    }
}

$ticketSource = file_get_contents(__DIR__ . '/../admin/ticket.php');
if (!is_string($ticketSource)) {
    throw new RuntimeException('Could not read the ticket receipt source.');
}
$required = [
    'repairStatusLabel((string) $device[$key])',
    'condition_photo_records',
    'No condition photo was recorded for this device.',
    'A condition photo record exists, but its private file is unavailable.',
    'No signed intake form file is recorded for this ticket.',
    'A signed intake form is recorded, but its private file is unavailable.',
];
foreach ($required as $contract) {
    if (!str_contains($ticketSource, $contract)) {
        throw new RuntimeException('Missing ticket receipt presentation contract: ' . $contract);
    }
}

echo "PASS ticket receipt: readable repair statuses and distinct missing/unavailable evidence states.\\n";
