<?php
declare(strict_types=1);

/** Convert persisted repair status codes into customer/staff-readable labels. */
function repairStatusLabel(string $status): string
{
    $labels = [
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
    ];

    return $labels[$status] ?? ucwords(strtolower(str_replace('_', ' ', $status)));
}
