<?php
declare(strict_types=1);

require_once __DIR__ . '/../dashboard_data.php';
require_once __DIR__ . '/../authorization/policy.php';

/**
 * Return only audit records whose owning branch can be resolved safely.
 * Unknown entity types are intentionally omitted instead of guessing ownership.
 */
function auditHistoryPage(PDO $pdo, array $user, array $input): array
{
    $actorId = (int) ($user['user_id'] ?? 0);
    $actorQuery = $pdo->prepare('SELECT role, is_active FROM users WHERE user_id = ? LIMIT 1');
    $actorQuery->execute([$actorId]);
    $actor = $actorQuery->fetch();
    if (!$actor || !(int) $actor['is_active']) {
        throw new DomainException('Audit history is unavailable.');
    }
    $canViewPlatform = rtRoleHasCapability((string) $actor['role'], 'platform.audit.view');
    $canViewBranch = rtRoleHasCapability((string) $actor['role'], 'branch.audit.view');
    if (!$canViewPlatform && !$canViewBranch) {
        throw new DomainException('Audit history is unavailable.');
    }
    $platformScope = $canViewPlatform ? 1 : 0;

    $category = requestText($input, 'category');
    if (!in_array($category, ['', 'repairs', 'estimates', 'billing', 'requests', 'inventory', 'staff', 'branches'], true)) {
        $category = '';
    }
    $search = mb_substr(trim(requestText($input, 'q')), 0, 100, 'UTF-8');
    $pattern = likePattern($search);

    $source = "
        SELECT e.audit_event_id, e.created_at AS event_at, e.action,
            'Repair ticket' AS entity_label, t.ticket_code AS reference,
            b.branch_name, b.branch_id, NULL AS related_branch_id, COALESCE(actor.full_name,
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
            b.branch_name, b.branch_id, NULL AS related_branch_id, COALESCE(actor.full_name,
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
            b.branch_name, b.branch_id, NULL AS related_branch_id, COALESCE(actor.full_name,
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
            'Bill' AS entity_label, COALESCE(rb.bill_number, CONCAT('Bill #', rb.bill_id)) AS reference,
            b.branch_name, b.branch_id, NULL AS related_branch_id,
            COALESCE(actor.full_name,
                CASE e.actor_type WHEN 'SYSTEM' THEN 'System' WHEN 'CUSTOMER' THEN 'Customer'
                ELSE 'Staff account unavailable' END) AS actor_name,
            'billing' AS category
        FROM audit_events e
        JOIN repair_bills rb ON e.entity_type = 'repair_bill'
            AND e.entity_id = rb.bill_id
            AND e.action IN (
                'BILL_ISSUED', 'COUNTER_CASH_RECEIVED', 'BILL_VOIDED',
                'CORRECTION_RECORDED', 'REFUND_RECORDED'
            )
        JOIN repair_tickets t ON t.ticket_id = rb.ticket_id AND t.record_stage = 'ISSUED'
        JOIN branches b ON b.branch_id = t.accountable_branch_id AND b.is_active = 1
        LEFT JOIN users actor ON actor.user_id = e.actor_user_id

        UNION ALL

        SELECT e.audit_event_id, e.created_at AS event_at, e.action,
            'Part stock' AS entity_label, p.sku AS reference,
            b.branch_name, b.branch_id, NULL AS related_branch_id, COALESCE(actor.full_name,
                CASE e.actor_type WHEN 'SYSTEM' THEN 'System' WHEN 'CUSTOMER' THEN 'Customer'
                ELSE 'Staff account unavailable' END) AS actor_name,
            'inventory' AS category
        FROM audit_events e
        JOIN parts p ON e.entity_type = 'branch_inventory' AND e.entity_id = p.part_id
        JOIN branches b ON b.branch_id = COALESCE(
            CAST(JSON_UNQUOTE(JSON_EXTRACT(e.after_data, '$.branch_id')) AS UNSIGNED),
            CAST(JSON_UNQUOTE(JSON_EXTRACT(e.before_data, '$.branch_id')) AS UNSIGNED)
        ) AND b.is_active = 1
        LEFT JOIN users actor ON actor.user_id = e.actor_user_id

        UNION ALL

        SELECT e.audit_event_id, e.created_at AS event_at, e.action,
            'Part record' AS entity_label, p.sku AS reference,
            b.branch_name, b.branch_id, NULL AS related_branch_id, COALESCE(actor.full_name,
                CASE e.actor_type WHEN 'SYSTEM' THEN 'System' WHEN 'CUSTOMER' THEN 'Customer'
                ELSE 'Staff account unavailable' END) AS actor_name,
            'inventory' AS category
        FROM audit_events e
        JOIN parts p ON e.entity_type = 'part' AND e.entity_id = p.part_id
        JOIN branches b ON b.branch_id = COALESCE(
            CAST(JSON_UNQUOTE(JSON_EXTRACT(e.after_data, '$.branch_id')) AS UNSIGNED),
            CAST(JSON_UNQUOTE(JSON_EXTRACT(e.before_data, '$.branch_id')) AS UNSIGNED)
        ) AND b.is_active = 1
        LEFT JOIN users actor ON actor.user_id = e.actor_user_id

        UNION ALL

        SELECT e.audit_event_id, e.created_at AS event_at, e.action,
            'Repair part stock action' AS entity_label, CONCAT('Quote item #', qi.quote_item_id) AS reference,
            b.branch_name, b.branch_id, NULL AS related_branch_id, COALESCE(actor.full_name,
                CASE e.actor_type WHEN 'SYSTEM' THEN 'System' WHEN 'CUSTOMER' THEN 'Customer'
                ELSE 'Staff account unavailable' END) AS actor_name,
            'inventory' AS category
        FROM audit_events e
        JOIN repair_quote_items qi ON e.entity_type = 'quote_item'
            AND e.entity_id = qi.quote_item_id
        JOIN branches b ON b.branch_id = COALESCE(
            CAST(JSON_UNQUOTE(JSON_EXTRACT(e.after_data, '$.branch_id')) AS UNSIGNED),
            CAST(JSON_UNQUOTE(JSON_EXTRACT(e.before_data, '$.branch_id')) AS UNSIGNED)
        ) AND b.is_active = 1
        LEFT JOIN users actor ON actor.user_id = e.actor_user_id

        UNION ALL

        SELECT e.audit_event_id, e.created_at AS event_at, e.action,
            'Parts transfer' AS entity_label, t.transfer_code AS reference,
            CONCAT(origin.branch_name, ' → ', destination.branch_name) AS branch_name,
            origin.branch_id, destination.branch_id AS related_branch_id,
            COALESCE(actor.full_name,
                CASE e.actor_type WHEN 'SYSTEM' THEN 'System' WHEN 'CUSTOMER' THEN 'Customer'
                ELSE 'Staff account unavailable' END) AS actor_name,
            'inventory' AS category
        FROM audit_events e
        JOIN inventory_transfers t ON e.entity_type = 'inventory_transfer'
            AND e.entity_id = t.inventory_transfer_id
        JOIN branches origin ON origin.branch_id = t.from_branch_id AND origin.is_active = 1
        JOIN branches destination ON destination.branch_id = t.to_branch_id AND destination.is_active = 1
        LEFT JOIN users actor ON actor.user_id = e.actor_user_id

        UNION ALL

        SELECT e.audit_event_id, e.created_at AS event_at, e.action,
            'Transferred part' AS entity_label, t.transfer_code AS reference,
            CONCAT(origin.branch_name, ' → ', destination.branch_name) AS branch_name,
            origin.branch_id, destination.branch_id AS related_branch_id,
            COALESCE(actor.full_name,
                CASE e.actor_type WHEN 'SYSTEM' THEN 'System' WHEN 'CUSTOMER' THEN 'Customer'
                ELSE 'Staff account unavailable' END) AS actor_name,
            'inventory' AS category
        FROM audit_events e
        JOIN inventory_transfer_items ti ON e.entity_type = 'inventory_transfer_item'
            AND e.entity_id = ti.inventory_transfer_item_id
        JOIN inventory_transfers t ON t.inventory_transfer_id = ti.inventory_transfer_id
        JOIN branches origin ON origin.branch_id = t.from_branch_id AND origin.is_active = 1
        JOIN branches destination ON destination.branch_id = t.to_branch_id AND destination.is_active = 1
        LEFT JOIN users actor ON actor.user_id = e.actor_user_id

        UNION ALL

        SELECT e.audit_event_id, e.created_at AS event_at, e.action,
            'Inventory evidence access' AS entity_label, t.transfer_code AS reference,
            CONCAT(origin.branch_name, ' → ', destination.branch_name) AS branch_name,
            origin.branch_id, destination.branch_id AS related_branch_id,
            COALESCE(actor.full_name,
                CASE e.actor_type WHEN 'SYSTEM' THEN 'System' WHEN 'CUSTOMER' THEN 'Customer'
                ELSE 'Staff account unavailable' END) AS actor_name,
            'inventory' AS category
        FROM audit_events e
        JOIN stock_transfer_evidence evidence ON e.entity_type = 'stock_transfer_evidence'
            AND e.entity_id = evidence.evidence_id
        LEFT JOIN stock_transfer_recoveries recovery ON recovery.recovery_id = evidence.recovery_id
        JOIN stock_transfer_loss_cases loss ON loss.loss_case_id =
            COALESCE(evidence.loss_case_id, recovery.loss_case_id)
        JOIN inventory_transfer_items ti
            ON ti.inventory_transfer_item_id = loss.inventory_transfer_item_id
        JOIN inventory_transfers t ON t.inventory_transfer_id = ti.inventory_transfer_id
        JOIN branches origin ON origin.branch_id = t.from_branch_id AND origin.is_active = 1
        JOIN branches destination ON destination.branch_id = t.to_branch_id AND destination.is_active = 1
        LEFT JOIN users actor ON actor.user_id = e.actor_user_id

        UNION ALL

        SELECT e.audit_event_id, e.created_at AS event_at, e.action,
            'Physical stocktake' AS entity_label,
            CONCAT('Stocktake #', JSON_UNQUOTE(JSON_EXTRACT(e.after_data, '$.stocktake_id'))) AS reference,
            b.branch_name, b.branch_id, NULL AS related_branch_id,
            COALESCE(actor.full_name,
                CASE e.actor_type WHEN 'SYSTEM' THEN 'System' WHEN 'CUSTOMER' THEN 'Customer'
                ELSE 'Staff account unavailable' END) AS actor_name,
            'inventory' AS category
        FROM audit_events e
        JOIN branches b ON e.entity_type = 'branch' AND e.entity_id = b.branch_id
            AND e.action IN (
                'STOCKTAKE_OPENED', 'STOCKTAKE_COUNT_RECORDED', 'STOCKTAKE_SUBMITTED',
                'STOCKTAKE_SIGNED_OFF', 'STOCKTAKE_RETURNED', 'STOCKTAKE_CANCELLED'
            ) AND b.is_active = 1
        LEFT JOIN users actor ON actor.user_id = e.actor_user_id

        UNION ALL

        SELECT e.audit_event_id, e.created_at AS event_at, e.action,
            CASE customer_thread.thread_type WHEN 'CONVERSATION' THEN 'Customer conversation'
                ELSE 'Customer service request' END AS entity_label,
            CONCAT(t.ticket_code, ' / ', d.item_code) AS reference,
            b.branch_name, b.branch_id, NULL AS related_branch_id,
            COALESCE(actor.full_name,
                CASE e.actor_type WHEN 'SYSTEM' THEN 'System' WHEN 'CUSTOMER' THEN 'Customer'
                ELSE 'Staff account unavailable' END) AS actor_name,
            'requests' AS category
        FROM audit_events e
        JOIN customer_interaction_threads customer_thread ON e.entity_type = 'customer_interaction'
            AND e.entity_id = customer_thread.thread_id
            AND e.action IN ('CUSTOMER_THREAD_CREATED', 'STAFF_THREAD_UPDATED')
        JOIN ticket_devices d ON d.ticket_device_id = customer_thread.ticket_device_id
        JOIN repair_tickets t ON t.ticket_id = d.ticket_id AND t.record_stage = 'ISSUED'
        JOIN branches b ON b.branch_id = t.accountable_branch_id AND b.is_active = 1
        LEFT JOIN users actor ON actor.user_id = e.actor_user_id

        UNION ALL

        SELECT e.audit_event_id, e.created_at AS event_at, e.action,
            'Technician part request' AS entity_label,
            CONCAT(t.ticket_code, ' / ', d.item_code, ' / Request #', r.part_request_id) AS reference,
            b.branch_name, b.branch_id, NULL AS related_branch_id,
            COALESCE(actor.full_name,
                CASE e.actor_type WHEN 'SYSTEM' THEN 'System' WHEN 'CUSTOMER' THEN 'Customer'
                ELSE 'Staff account unavailable' END) AS actor_name,
            'requests' AS category
        FROM audit_events e
        JOIN repair_part_requests r ON e.entity_type = 'repair_part_request'
            AND e.entity_id = r.part_request_id
            AND e.action IN (
                'PART_REQUEST_CREATED', 'PART_REQUEST_ACKNOWLEDGE',
                'PART_REQUEST_DECLINE', 'PART_REQUEST_RESOLVE'
            )
        JOIN ticket_devices d ON d.ticket_device_id = r.ticket_device_id
        JOIN repair_tickets t ON t.ticket_id = d.ticket_id AND t.record_stage = 'ISSUED'
            AND t.accountable_branch_id = r.branch_id
        JOIN branches b ON b.branch_id = r.branch_id AND b.is_active = 1
        LEFT JOIN users actor ON actor.user_id = e.actor_user_id

        UNION ALL

        SELECT e.audit_event_id, e.created_at AS event_at, e.action,
            'Staff account' AS entity_label,
            CONCAT(target.full_name, ' · ', target.email) AS reference,
            GROUP_CONCAT(DISTINCT b.branch_name ORDER BY b.branch_name SEPARATOR ', ') AS branch_name,
            MIN(b.branch_id) AS branch_id, NULL AS related_branch_id,
            COALESCE(actor.full_name,
                CASE e.actor_type WHEN 'SYSTEM' THEN 'System' WHEN 'CUSTOMER' THEN 'Customer'
                ELSE 'Staff account unavailable' END) AS actor_name,
            'staff' AS category
        FROM audit_events e
        JOIN users target ON e.entity_type = 'user' AND e.entity_id = target.user_id
        JOIN user_branch_assignments target_assignment
            ON target_assignment.user_id = target.user_id
        JOIN branches b ON b.branch_id = target_assignment.branch_id AND b.is_active = 1
        LEFT JOIN user_branch_assignments admin_assignment
            ON admin_assignment.branch_id = b.branch_id AND admin_assignment.user_id = ?
        LEFT JOIN users actor ON actor.user_id = e.actor_user_id
        WHERE ? = 1 OR admin_assignment.user_id IS NOT NULL
        GROUP BY e.audit_event_id, e.created_at, e.action, target.full_name,
            target.email, actor.full_name, e.actor_type

        UNION ALL

        SELECT e.audit_event_id, e.created_at AS event_at, e.action,
            'Branch' AS entity_label, b.branch_code AS reference,
            b.branch_name, b.branch_id, NULL AS related_branch_id, COALESCE(actor.full_name,
                CASE e.actor_type WHEN 'SYSTEM' THEN 'System' WHEN 'CUSTOMER' THEN 'Customer'
                ELSE 'Staff account unavailable' END) AS actor_name,
            'branches' AS category
        FROM audit_events e
        JOIN branches b ON e.entity_type = 'branch' AND e.entity_id = b.branch_id
            AND b.is_active = 1
            AND e.action NOT IN (
                'STOCKTAKE_OPENED', 'STOCKTAKE_COUNT_RECORDED', 'STOCKTAKE_SUBMITTED',
                'STOCKTAKE_SIGNED_OFF', 'STOCKTAKE_RETURNED', 'STOCKTAKE_CANCELLED'
            )
        LEFT JOIN users actor ON actor.user_id = e.actor_user_id
    ";

    $sql = "SELECT history.* FROM ($source) history
        WHERE history.branch_name IS NOT NULL
        AND (? = 1 OR EXISTS (
            SELECT 1 FROM user_branch_assignments access
            JOIN branches allowed ON allowed.branch_id = access.branch_id AND allowed.is_active = 1
            WHERE access.user_id = ? AND access.branch_id IN (history.branch_id, COALESCE(history.related_branch_id, history.branch_id))
        ))
        AND (history.reference LIKE ? ESCAPE '!' OR history.action LIKE ? ESCAPE '!'
            OR history.actor_name LIKE ? ESCAPE '!' OR history.branch_name LIKE ? ESCAPE '!')";

    $parameters = [$actorId, $platformScope, $platformScope, $actorId, $pattern, $pattern, $pattern, $pattern];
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
