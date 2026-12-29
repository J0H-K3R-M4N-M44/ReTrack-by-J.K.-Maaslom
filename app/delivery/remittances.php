<?php
declare(strict_types=1);

require_once __DIR__ . '/../payments/repository.php';
require_once __DIR__ . '/../authorization/policy.php';

/**
 * Courier cash-on-delivery remittance receipt, independent manager review,
 * remittance queue lookup, and shortage/overage discrepancy resolution.
 *
 * Extracted from app/delivery/repository.php (WP-10) and automatically re-exported
 * by app/delivery/repository.php so existing callers retain full compatibility.
 */

function deliveryReceiveRemittance(
    PDO $pdo,
    int $actorId,
    int $runId,
    string $countedText,
    string $varianceReason,
): void {
    $counted = cashAmountCents($countedText);
    $reason = trim($varianceReason);
    if ($counted < 0 || mb_strlen($reason) > 500) {
        throw new DomainException('Enter a valid counted amount and a short variance reason.');
    }
    $pdo->beginTransaction();
    try {
        $actor = cashLockActor($pdo, $actorId);
        if (!rtRoleHasCapability((string) $actor['role'], 'delivery.remittance.receive')) {
            throw new DomainException('Only Front Desk can receive courier remittances.');
        }
        $query = $pdo->prepare(
            "SELECT r.*, b.branch_name FROM delivery_runs r
            JOIN branches b ON b.branch_id = r.branch_id
            JOIN user_branch_assignments a ON a.branch_id = r.branch_id AND a.user_id = ?
            WHERE r.delivery_run_id = ? AND b.is_active = 1 FOR UPDATE"
        );
        $query->execute([$actorId, $runId]);
        $run = $query->fetch();
        if (!$run || $run['run_status'] !== 'COMPLETED') {
            throw new DomainException('Only a completed delivery assigned to your branch can be reconciled.');
        }
        $remittanceQuery = $pdo->prepare(
            'SELECT * FROM delivery_cash_remittances WHERE delivery_run_id = ? FOR UPDATE'
        );
        $remittanceQuery->execute([$runId]);
        $remittance = $remittanceQuery->fetch();
        if (!$remittance || $remittance['remittance_status'] !== 'PENDING' ||
            (int) $remittance['courier_user_id'] === $actorId) {
            throw new DomainException('This remittance is unavailable or must be received by someone other than the courier.');
        }
        $expected = cashAmountCents((string) $remittance['expected_amount']);
        if ($counted !== $expected && $reason === '') {
            throw new DomainException('Explain any difference between the courier collection and the counted cash.');
        }
        $pdo->prepare(
            "UPDATE delivery_cash_remittances SET counted_amount = ?, variance_reason = ?,
                remittance_status = 'RECEIVED', received_by_user_id = ?, received_at = UTC_TIMESTAMP()
            WHERE remittance_id = ? AND remittance_status = 'PENDING'"
        )->execute([cashAmountText($counted), $reason !== '' ? $reason : null, $actorId,
            (int) $remittance['remittance_id']]);
        cashAudit($pdo, $actorId, 'delivery_remittance', (int) $remittance['remittance_id'],
            'COURIER_CASH_RECEIVED', [
                'expected_amount' => cashAmountText($expected),
                'counted_amount' => cashAmountText($counted),
                'variance' => cashAmountText($counted - $expected),
            ]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function deliveryReviewRemittance(
    PDO $pdo,
    int $actorId,
    int $runId,
    string $decisionNote,
): void {
    $note = trim($decisionNote);
    if ($note === '' || mb_strlen($note) > 500) {
        throw new DomainException('Enter a short independent remittance review note.');
    }
    $pdo->beginTransaction();
    try {
        $actor = cashLockActor($pdo, $actorId);
        if (!rtRoleHasCapability((string) $actor['role'], 'delivery.remittance.review')) {
            throw new DomainException('Only a Branch Manager can review a courier remittance.');
        }
        $query = $pdo->prepare(
            "SELECT r.remittance_id, r.courier_user_id, r.received_by_user_id,
                r.expected_amount, r.counted_amount, r.variance_reason, r.remittance_status,
                b.branch_id
            FROM delivery_cash_remittances r
            JOIN delivery_runs d ON d.delivery_run_id = r.delivery_run_id
            JOIN branches b ON b.branch_id = d.branch_id
            JOIN user_branch_assignments a ON a.branch_id = b.branch_id AND a.user_id = ?
            WHERE r.delivery_run_id = ? AND b.is_active = 1 FOR UPDATE"
        );
        $query->execute([$actorId, $runId]);
        $remittance = $query->fetch();
        if (!$remittance || $remittance['remittance_status'] !== 'RECEIVED' ||
            (int) $remittance['courier_user_id'] === $actorId ||
            (int) $remittance['received_by_user_id'] === $actorId) {
            throw new DomainException('A different assigned manager must review a cashier-received remittance.');
        }
        $expected = cashAmountCents((string) $remittance['expected_amount']);
        $counted = cashAmountCents((string) $remittance['counted_amount']);
        if ($expected !== $counted && !$remittance['variance_reason']) {
            throw new DomainException('A cash variance must retain its reason before review.');
        }
        $pdo->prepare(
            "UPDATE delivery_cash_remittances SET remittance_status = 'REVIEWED',
                reviewed_by_user_id = ?, reviewed_at = UTC_TIMESTAMP()
            WHERE remittance_id = ? AND remittance_status = 'RECEIVED'"
        )->execute([$actorId, (int) $remittance['remittance_id']]);
        cashAudit($pdo, $actorId, 'delivery_remittance', (int) $remittance['remittance_id'],
            'COURIER_CASH_REVIEWED', [
                'expected_amount' => cashAmountText($expected),
                'counted_amount' => cashAmountText($counted),
                'review_note' => $note,
            ]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function deliveryRemittanceQueue(PDO $pdo, array $user): array
{
    $role = (string) ($user['role'] ?? '');
    if (!rtRoleHasCapability($role, 'delivery.remittance.review') &&
        !rtRoleHasCapability($role, 'delivery.remittance.receive')) {
        throw new DomainException('Your role cannot access courier cash remittances.');
    }
    $query = $pdo->prepare(
        "SELECT r.remittance_id, r.delivery_run_id, r.expected_amount, r.counted_amount,
            r.variance_reason, r.remittance_status, r.created_at, d.run_code, t.ticket_code,
            courier.full_name AS courier_name, receiver.full_name AS receiver_name,
            resolution.decision AS resolution_decision, resolution.decision_note AS resolution_note
        FROM delivery_cash_remittances r
        JOIN delivery_runs d ON d.delivery_run_id = r.delivery_run_id
        JOIN repair_tickets t ON t.ticket_id = d.ticket_id
        JOIN users courier ON courier.user_id = r.courier_user_id
        LEFT JOIN users receiver ON receiver.user_id = r.received_by_user_id
        LEFT JOIN delivery_remittance_resolutions resolution ON resolution.remittance_id = r.remittance_id
        JOIN user_branch_assignments a ON a.branch_id = d.branch_id AND a.user_id = ?
        JOIN branches b ON b.branch_id = a.branch_id AND b.is_active = 1
        ORDER BY r.created_at DESC, r.remittance_id DESC LIMIT 100"
    );
    $query->execute([(int) $user['user_id']]);
    return $query->fetchAll();
}

function deliveryResolveRemittance(
    PDO $pdo,
    int $actorId,
    int $runId,
    string $decision,
    string $note,
): void {
    // Only final, evidence-backed decisions are recorded. An unresolved shortage stays open.
    $decisions = ['VARIANCE_ACCEPTED', 'REPAYMENT_CONFIRMED'];
    $note = trim($note);
    if (!in_array($decision, $decisions, true) || $note === '' || mb_strlen($note) > 500) {
        throw new DomainException('Choose a valid discrepancy decision and enter a note of 1–500 characters.');
    }

    $pdo->beginTransaction();
    try {
        $actor = cashLockActor($pdo, $actorId);
        if (!rtRoleHasCapability((string) $actor['role'], 'delivery.remittance.review')) {
            throw new DomainException('Only a Branch Manager can resolve a remittance discrepancy.');
        }
        $query = $pdo->prepare(
            "SELECT r.remittance_id, r.courier_user_id, r.received_by_user_id,
                r.expected_amount, r.counted_amount, r.remittance_status
             FROM delivery_cash_remittances r
             JOIN delivery_runs d ON d.delivery_run_id = r.delivery_run_id
             JOIN user_branch_assignments a ON a.branch_id = d.branch_id AND a.user_id = ?
             JOIN branches b ON b.branch_id = d.branch_id AND b.is_active = 1
             WHERE r.delivery_run_id = ? FOR UPDATE"
        );
        $query->execute([$actorId, $runId]);
        $remittance = $query->fetch();
        if (!$remittance || $remittance['remittance_status'] !== 'REVIEWED' ||
            (int) $remittance['courier_user_id'] === $actorId ||
            (int) $remittance['received_by_user_id'] === $actorId) {
            throw new DomainException('A different assigned manager must resolve an independently reviewed remittance.');
        }
        $expected = cashAmountCents((string) $remittance['expected_amount']);
        $counted = cashAmountCents((string) $remittance['counted_amount']);
        if ($expected === $counted) {
            throw new DomainException('This remittance has no cash discrepancy to resolve.');
        }
        $existing = $pdo->prepare(
            'SELECT resolution_id FROM delivery_remittance_resolutions WHERE remittance_id = ? FOR UPDATE'
        );
        $existing->execute([(int) $remittance['remittance_id']]);
        if ($existing->fetchColumn()) {
            throw new DomainException('A discrepancy decision has already been recorded for this remittance.');
        }
        if ($decision === 'REPAYMENT_CONFIRMED' && $counted >= $expected) {
            throw new DomainException('Repayment confirmation is only valid for a cash shortage.');
        }
        if ($decision === 'VARIANCE_ACCEPTED' && $counted < $expected) {
            throw new DomainException('A shortage stays unresolved until the returned cash is physically verified.');
        }
        $insert = $pdo->prepare(
            "INSERT INTO delivery_remittance_resolutions
                (remittance_id, decision, decision_note, decided_by_user_id, decided_at)
             VALUES (?, ?, ?, ?, UTC_TIMESTAMP())"
        );
        $insert->execute([(int) $remittance['remittance_id'], $decision, $note, $actorId]);
        cashAudit($pdo, $actorId, 'delivery_remittance', (int) $remittance['remittance_id'],
            'COURIER_CASH_DISCREPANCY_DECIDED', [
                'decision' => $decision,
                'expected_amount' => cashAmountText($expected),
                'counted_amount' => cashAmountText($counted),
                'decision_note' => $note,
            ]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}
