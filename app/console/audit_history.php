<?php
declare(strict_types=1);

require_once __DIR__ . '/../dashboard_data.php';

/**
 * Return only audit records whose owning branch can be resolved safely.
 * Unknown entity types are intentionally omitted instead of guessing ownership.
 */
function auditHistoryPage(PDO $pdo, array $user, array $input): array
{
    if ($user['role'] !== 'ADMIN') {
        throw new DomainException('Audit history is available to administrators only.');
    }

    $category = requestText($input, 'category');
    if (!in_array($category, ['', 'repairs', 'estimates', 'branches'], true)) {
        $category = '';
    }
    $search = mb_substr(trim(requestText($input, 'q')), 0, 100, 'UTF-8');
    $pattern = likePattern($search);

    $source = "
        SELECT e.audit_event_id, e.created_at AS event_at, e.action,
            'Repair ticket' AS entity_label, t.ticket_code AS reference,
            b.branch_name, COALESCE(actor.full_name,
                CASE e.actor_type WHEN 'SYSTEM' THEN 'System' WHEN 'CUSTOMER' THEN 'Customer'
                ELSE 'Staff account unavailable' END) AS actor_name,
            'repairs' AS category
        FROM audit_events e
        JOIN repair_tickets t ON e.entity_type = 'repair_ticket'
            AND e.entity_id = t.ticket_id AND t.record_stage = 'ISSUED'
        JOIN branches b ON b.branch_id = t.accountable_branch_id AND b.is_active = 1
        LEFT JOIN users actor ON actor.user_id = e.actor_user_id

        UNION ALL

        SELECT e.audit_event_id, e.created_at AS event_at, e.action,
            'Device' AS entity_label, d.item_code AS reference,
            b.branch_name, COALESCE(actor.full_name,
                CASE e.actor_type WHEN 'SYSTEM' THEN 'System' WHEN 'CUSTOMER' THEN 'Customer'
                ELSE 'Staff account unavailable' END) AS actor_name,
            'repairs' AS category
        FROM audit_events e
        JOIN ticket_devices d ON e.entity_type = 'ticket_device'
            AND e.entity_id = d.ticket_device_id
        JOIN repair_tickets t ON t.ticket_id = d.ticket_id AND t.record_stage = 'ISSUED'
        JOIN branches b ON b.branch_id = t.accountable_branch_id AND b.is_active = 1
        LEFT JOIN users actor ON actor.user_id = e.actor_user_id

        UNION ALL

        SELECT e.audit_event_id, e.created_at AS event_at, e.action,
            'Estimate' AS entity_label, CONCAT('Quote #', q.quote_id) AS reference,
            b.branch_name, COALESCE(actor.full_name,
                CASE e.actor_type WHEN 'SYSTEM' THEN 'System' WHEN 'CUSTOMER' THEN 'Customer'
                ELSE 'Staff account unavailable' END) AS actor_name,
            'estimates' AS category
        FROM audit_events e
        JOIN repair_quotes q ON e.entity_type = 'repair_quote'
            AND e.entity_id = q.quote_id
        JOIN ticket_devices d ON d.ticket_device_id = q.ticket_device_id
        JOIN repair_tickets t ON t.ticket_id = d.ticket_id AND t.record_stage = 'ISSUED'
        JOIN branches b ON b.branch_id = t.accountable_branch_id AND b.is_active = 1
        LEFT JOIN users actor ON actor.user_id = e.actor_user_id

        UNION ALL

        SELECT e.audit_event_id, e.created_at AS event_at, e.action,
            'Branch' AS entity_label, b.branch_code AS reference,
            b.branch_name, COALESCE(actor.full_name,
                CASE e.actor_type WHEN 'SYSTEM' THEN 'System' WHEN 'CUSTOMER' THEN 'Customer'
                ELSE 'Staff account unavailable' END) AS actor_name,
            'branches' AS category
        FROM audit_events e
        JOIN branches b ON e.entity_type = 'branch' AND e.entity_id = b.branch_id
            AND b.is_active = 1
        LEFT JOIN users actor ON actor.user_id = e.actor_user_id
    ";

    $sql = "SELECT history.* FROM ($source) history
        WHERE history.branch_name IS NOT NULL
        AND EXISTS (
            SELECT 1 FROM user_branch_assignments access
            JOIN branches allowed ON allowed.branch_id = access.branch_id AND allowed.is_active = 1
            WHERE access.user_id = ? AND access.branch_id = (
                SELECT branch_id FROM branches owned
                WHERE owned.branch_name = history.branch_name
                LIMIT 1
            )
        )
        AND (history.reference LIKE ? ESCAPE '!' OR history.action LIKE ? ESCAPE '!'
            OR history.actor_name LIKE ? ESCAPE '!' OR history.branch_name LIKE ? ESCAPE '!')";

    $parameters = [(int) $user['user_id'], $pattern, $pattern, $pattern, $pattern];
    if ($category !== '') {
        $sql .= ' AND history.category = ?';
        $parameters[] = $category;
    }

    return dashboardPage(
        $pdo,
        $sql,
        $parameters,
        'history.event_at DESC, history.audit_event_id DESC',
        requestText($input, 'page', '1'),
    );
}
