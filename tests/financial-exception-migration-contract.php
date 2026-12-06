<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit(); }
function exceptionContractAssert(bool $ok, string $message): void {
    if (!$ok) { throw new RuntimeException($message); }
}
$root = dirname(__DIR__);
$schema = file_get_contents($root . '/database/schema.sql');
$migration = file_get_contents($root . '/database/migrations/financial_exception_approvals.sql');
$support = file_get_contents($root . '/tools/migration_support.php');
$payments = file_get_contents($root . '/app/payments/repository.php');
$cash = file_get_contents($root . '/admin/cash.php');
$review = file_get_contents($root . '/admin/cash-exceptions.php');
$desk = file_get_contents($root . '/views/payments/desk.php');
$reviewView = file_get_contents($root . '/views/payments/exceptions.php');
foreach ([$schema, $migration] as $source) {
    exceptionContractAssert(str_contains((string)$source, 'CREATE TABLE IF NOT EXISTS repair_bill_exception_requests'), 'Fresh schema and migration must define exception requests.');
    foreach (['bill_id','branch_id','action_type','requested_amount','reason','bill_version_hash','request_key','status','requested_by_user_id','decided_by_user_id','decision_reason','requested_at','decided_at','executed_at','result_bill_change_id'] as $column) {
        exceptionContractAssert(preg_match('/\\b'.preg_quote($column,'/').'\\b/i',(string)$source)===1, 'Missing exception field: '.$column);
    }
    foreach (['VOID','CORRECTION','REFUND','PENDING','APPROVED','REJECTED','STALE','uq_bill_exception_request_key','idx_bill_exception_pending','fk_bill_exception_bill','fk_bill_exception_branch','fk_bill_exception_requester','fk_bill_exception_decider','fk_bill_exception_result_change','chk_bill_exception_amount','chk_bill_exception_decision','chk_bill_exception_execution'] as $token) {
        exceptionContractAssert(str_contains((string)$source,$token), 'Missing schema contract: '.$token);
    }
}
exceptionContractAssert(str_contains((string)$support, "'financial_exception_approvals.sql'") && str_contains((string)$support, "'repair_bill_exception_requests'"), 'Migration runner must discover and report this migration.');
foreach (['function cashRequestBillException(','function cashDecideBillException(','function cashPendingBillExceptions(','function cashBillExceptionForReview(','function cashLoadBillExceptionHistory(','BILL_EXCEPTION_REQUESTED','BILL_EXCEPTION_APPROVED','BILL_EXCEPTION_REJECTED','BILL_EXCEPTION_STALE','Direct financial mutation is disabled'] as $token) {
    exceptionContractAssert(str_contains((string)$payments,$token), 'Missing service contract: '.$token);
}
exceptionContractAssert(substr_count((string)$payments,'Direct financial mutation is disabled')===2, 'Legacy direct mutators must fail closed.');
exceptionContractAssert(str_contains((string)$cash,'cashRequestBillException(') && !str_contains((string)$cash,'cashVoidUnpaidBill(') && !str_contains((string)$cash,'cashRecordBillChange('), 'Cash desk must submit requests, not directly mutate bills.');
exceptionContractAssert(str_contains((string)$review,'cashDecideBillException(') && str_contains((string)$review,'csrfIsValid') && str_contains((string)$review,'cashBillExceptionForReview('), 'Review controller must use scoped service decisions and CSRF.');
exceptionContractAssert(str_contains((string)$payments, 'cashLoadBillExceptionHistory($pdo, $bill)'), 'Bill detail must load persisted exception history.');
exceptionContractAssert(str_contains((string)$desk,'Financial exception request history') && str_contains((string)$reviewView,'Approve and execute') && str_contains((string)$reviewView,'Reject request'), 'Cash and reviewer screens must expose request history and decisions.');
exceptionContractAssert(str_contains((string)$payments, "'finance.exception.request'") && str_contains((string)$payments, "'finance.exception.approve'"), 'Service authorization must use the canonical financial exception capabilities.');
exceptionContractAssert(str_contains((string)$payments,'=== $approverId') && str_contains((string)$payments,'cashActiveDeliveryExists'), 'Approval must enforce maker/checker separation and active-delivery revalidation.');
echo "PASS: financial exception schema, migration, service, and controller contracts.\n";
