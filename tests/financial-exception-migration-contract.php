<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

function financialMigrationAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$root = dirname(__DIR__);
$schema = file_get_contents($root . '/database/schema.sql');
$migration = file_get_contents($root . '/database/migrations/financial_exception_approvals.sql');
$support = file_get_contents($root . '/tools/migration_support.php');
$design = file_get_contents($root . '/docs/financial-exception-approval-design.md');

foreach ([$schema, $migration] as $source) {
    financialMigrationAssert(
        str_contains((string) $source, 'CREATE TABLE IF NOT EXISTS repair_bill_exception_requests'),
        'Fresh schema and additive migration must define the exception request table',
    );
    foreach ([
        'bill_id', 'branch_id', 'action_type', 'requested_amount', 'reason',
        'bill_version_hash', 'request_key', 'status', 'requested_by_user_id',
        'decided_by_user_id', 'decision_reason', 'requested_at', 'decided_at',
        'executed_at', 'result_bill_change_id',
    ] as $column) {
        financialMigrationAssert(
            preg_match('/\b' . preg_quote($column, '/') . '\b/i', (string) $source) === 1,
            'Exception request schema is missing: ' . $column,
        );
    }
    foreach ([
        'VOID', 'CORRECTION', 'REFUND', 'PENDING', 'APPROVED', 'REJECTED', 'STALE',
        'uq_bill_exception_request_key', 'idx_bill_exception_pending',
        'fk_bill_exception_bill', 'fk_bill_exception_branch',
        'fk_bill_exception_requester', 'fk_bill_exception_decider',
        'fk_bill_exception_result_change', 'chk_bill_exception_amount',
        'chk_bill_exception_decision', 'chk_bill_exception_execution',
    ] as $contract) {
        financialMigrationAssert(
            str_contains((string) $source, $contract),
            'Exception request schema is missing contract: ' . $contract,
        );
    }
}

financialMigrationAssert(
    str_contains((string) $support, "'financial_exception_approvals.sql'") &&
    str_contains((string) $support, "'repair_bill_exception_requests'"),
    'Migration runner must detect and list the financial exception migration',
);
financialMigrationAssert(
    str_contains((string) $design, 'independent') &&
    str_contains((string) $design, 'same-branch') &&
    str_contains((string) $design, 'one database transaction'),
    'Financial exception schema must remain tied to the approved maker/checker design',
);
financialMigrationAssert(
    preg_match('/\b(UPDATE|INSERT|DELETE|REPLACE)\b/i', (string) $migration) !== 1,
    'Schema migration must not rewrite existing bill, payment, or audit records',
);


$payments = file_get_contents($root . '/app/payments/repository.php');
foreach ([
    'function cashRequestBillException(',
    'function cashDecideBillException(',
    "'BRANCH_MANAGER'",
    "'FRONT_DESK'",
    'BILL_EXCEPTION_REQUESTED',
    'BILL_EXCEPTION_REJECTED',
    'BILL_EXCEPTION_STALE',
    'BILL_EXCEPTION_APPROVED',
    'cashActiveDeliveryExists',
    "SET status = 'STALE'",
    "SET status = 'APPROVED'",
    '=== $approverId',
] as $contract) {
    financialMigrationAssert(
        str_contains((string) $payments, $contract),
        'Financial exception service is missing contract: ' . $contract,
    );
}


$cashController = file_get_contents($root . '/admin/cash.php');
$reviewController = file_get_contents($root . '/admin/cash-exceptions.php');
$cashView = file_get_contents($root . '/views/payments/desk.php');
$reviewView = file_get_contents($root . '/views/payments/exceptions.php');
foreach ([
    'cashPendingBillExceptions',
    'cashBillExceptionForReview',
    'cashLoadBillExceptionHistory',
    'cashCanCollect',
] as $contract) {
    financialMigrationAssert(
        str_contains((string) $payments, $contract),
        'Financial exception review service is missing: ' . $contract,
    );
}
financialMigrationAssert(
    !str_contains((string) $cashController, 'cashVoidUnpaidBill(') &&
    !str_contains((string) $cashController, 'cashRecordBillChange(') &&
    str_contains((string) $cashController, 'cashRequestBillException('),
    'Cash controller must submit exception requests and must not call direct mutators',
);
financialMigrationAssert(
    str_contains((string) $reviewController, 'cashDecideBillException(') &&
    str_contains((string) $reviewController, 'csrfIsValid') &&
    str_contains((string) $reviewController, 'cashBillExceptionForReview'),
    'Branch review controller must enforce CSRF and service-level scoped decisions',
);
financialMigrationAssert(
    str_contains((string) $cashView, 'Financial exception request history') &&
    str_contains((string) $reviewView, 'Approve and execute') &&
    str_contains((string) $reviewView, 'Reject request'),
    'Cash and Branch Manager interfaces must expose request status and decision actions',
);
financialMigrationAssert(
    substr_count((string) $payments, 'Direct financial mutation is disabled') === 2,
    'Legacy direct void and bill-change mutators must fail closed',
);


$workspaceRoles = file_get_contents($root . '/app/console/workspace.php');
financialMigrationAssert(
    str_contains((string) $workspaceRoles, "['BRANCH_MANAGER', 'FRONT_DESK', 'MANAGER', 'INTAKE_AGENT', 'CASHIER']") &&
    str_contains((string) $workspaceRoles, "'BRANCH_MANAGER', 'MANAGER' => ['overview', 'queue', 'board', 'history', 'cash']") &&
    str_contains((string) $workspaceRoles, "'CASHIER', 'FRONT_DESK', 'INTAKE_AGENT' => ['overview', 'cash', 'drafts']"),
    'Cash workspace must expose only the approved Branch Manager and Front Desk capabilities',
);


$stocktakeService = file_get_contents($root . '/app/inventory/stocktaking.php');
$stocktakeController = file_get_contents($root . '/admin/stocktaking.php');
financialMigrationAssert(
    str_contains((string) $stocktakeService, "in_array(\$role,['BRANCH_MANAGER','MANAGER'],true)") &&
    str_contains((string) $stocktakeService, 'stocktakeAccess($pdo,$actor,$branch);') &&
    !str_contains((string) $stocktakeService, 'stockAuthorizeManager(') &&
    !str_contains((string) $stocktakeService, "if (\$role!=='ADMIN')") &&
    str_contains((string) $stocktakeController, "requireRoles(['BRANCH_MANAGER','MANAGER'])") &&
    str_contains((string) $stocktakeController, "'BRANCH_MANAGER','MANAGER'"),
    'Stocktaking must use assigned Branch Manager authorization and independent Branch Manager sign-off',
);

echo "PASS: financial exception schema and service contracts are present.\n";
