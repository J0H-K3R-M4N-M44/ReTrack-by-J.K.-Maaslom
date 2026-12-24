<?php
declare(strict_types=1);

require_once __DIR__ . '/../console/repository.php';
require_once __DIR__ . '/interactions.php';

/**
 * Return a branch/assignment-scoped inbox. Message bodies are included only for
 * the customer-visible conversation channel; private staff notes are not queried.
 */
function customerInteractionInbox(PDO $pdo, array $user, array $filters = []): array
{
    $role = (string) ($user['role'] ?? '');
    if (!rtRoleHasCapability($role, 'repair.queue.manage') &&
        !rtRoleHasCapability($role, 'repair.assigned.view')) {
        throw new DomainException('Your role cannot access the customer communication inbox.');
    }

    [$scope, $scopeParams] = consoleScope($user);
    $status = strtoupper(trim(requestText($filters, 'status')));
    $allowedStatuses = ['OPEN', 'IN_REVIEW', 'APPROVED', 'DECLINED', 'RESOLVED', 'WITHDRAWN'];
    if ($status !== '' && !in_array($status, $allowedStatuses, true)) {
        $status = '';
    }
    $viewerId = (int) ($user['user_id'] ?? 0);
    $responseState = strtoupper(trim(requestText($filters, 'response_state')));
    $allowedResponseStates = ['NEW', 'IN_REVIEW', 'WAITING_CUSTOMER', 'WAITING_INTERNAL', 'RESOLVED'];
    if ($responseState !== '' && !in_array($responseState, $allowedResponseStates, true)) {
        $responseState = '';
    }
    $term = likePattern(mb_substr(trim(requestText($filters, 'q')), 0, 100));

    $sql = "SELECT th.thread_id, th.thread_type, th.subject, th.status, th.response_state, th.updated_at,
        d.ticket_device_id, d.item_code, d.device_type_snapshot, d.make_snapshot, d.model_snapshot,
        t.ticket_code, b.branch_name, c.full_name AS customer_name, tech.full_name AS assigned_technician,
        lm.message_id AS last_message_id, lm.sender_type AS last_sender_type, lm.visibility AS last_visibility, lm.message_body AS last_message,
        lm.created_at AS last_message_at,
        EXISTS (
            SELECT 1 FROM customer_interaction_messages unread
            WHERE unread.thread_id = th.thread_id
              AND unread.message_id > COALESCE(cr.last_read_message_id, 0)
              AND (unread.sender_type = 'CUSTOMER' OR
                   (unread.sender_type = 'STAFF' AND COALESCE(unread.sender_user_id, 0) <> {$viewerId}))
        ) AS is_unread,
        EXISTS (
            SELECT 1 FROM customer_interaction_messages customer_msg
            WHERE th.response_state <> 'RESOLVED'
              AND customer_msg.thread_id = th.thread_id
              AND customer_msg.sender_type = 'CUSTOMER'
              AND customer_msg.visibility = 'CUSTOMER'
              AND NOT EXISTS (
                  SELECT 1 FROM customer_interaction_messages staff_reply
                  WHERE staff_reply.thread_id = customer_msg.thread_id
                    AND staff_reply.sender_type = 'STAFF'
                    AND staff_reply.visibility = 'CUSTOMER'
                    AND staff_reply.message_id > customer_msg.message_id
              )
        ) AS needs_customer_response
        FROM customer_interaction_threads th
        JOIN ticket_devices d ON d.ticket_device_id = th.ticket_device_id
        JOIN repair_tickets t ON t.ticket_id = d.ticket_id
        JOIN branches b ON b.branch_id = t.accountable_branch_id
        LEFT JOIN customers c ON c.customer_id = t.customer_id
        LEFT JOIN users tech ON tech.user_id = d.assigned_technician_id
        LEFT JOIN customer_interaction_messages lm ON lm.message_id = (
            SELECT MAX(m.message_id) FROM customer_interaction_messages m
            WHERE m.thread_id = th.thread_id
        )
        LEFT JOIN customer_interaction_reads cr ON cr.thread_id = th.thread_id AND cr.user_id = ?
        WHERE $scope
          AND (th.subject LIKE ? ESCAPE '!' OR t.ticket_code LIKE ? ESCAPE '!'
               OR d.item_code LIKE ? ESCAPE '!' OR c.full_name LIKE ? ESCAPE '!'
               OR EXISTS (SELECT 1 FROM customer_interaction_messages sm
                   WHERE sm.thread_id = th.thread_id AND sm.message_body LIKE ? ESCAPE '!'))
        ";
    $params = [(int) $user['user_id'], ...$scopeParams, $term, $term, $term, $term, $term];
    if ($status !== '') {
        $sql .= ' AND th.status = ?';
        $params[] = $status;
    }
    if ($responseState !== '') {
        $sql .= ' AND th.response_state = ?';
        $params[] = $responseState;
    }

    return dashboardPage(
        $pdo,
        $sql,
        $params,
        'needs_customer_response DESC, is_unread DESC, th.updated_at DESC, th.thread_id DESC',
        requestText($filters, 'page', '1'),
    );
}
