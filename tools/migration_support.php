<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

function migrationHasTable(PDO $pdo, string $table): bool
{
    $query = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
    );
    $query->execute([$table]);
    return (int) $query->fetchColumn() === 1;
}
function migrationHasColumn(PDO $pdo, string $table, string $column): bool
{
    $query = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
    );
    $query->execute([$table, $column]);
    return (int) $query->fetchColumn() === 1;
}
function migrationColumnType(PDO $pdo, string $table, string $column): ?string
{
    $query = $pdo->prepare(
        'SELECT COLUMN_TYPE FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
    );
    $query->execute([$table, $column]);
    $value = $query->fetchColumn();
    return $value === false ? null : (string) $value;
}
function migrationPreflight(PDO $pdo): void
{
    foreach (
        ['users', 'branches', 'repair_tickets', 'ticket_devices', 'ticket_status_events', 'repair_bills']
        as $table
    ) {
        if (!migrationHasTable($pdo, $table)) {
            throw new RuntimeException(
                "Missing $table. Select an existing RepairTrack database in config/config.php. This runner does not install a fresh database.",
            );
        }
    }
}
function migrationPending(PDO $pdo): array
{
    $pending = [];
    if (!migrationHasTable($pdo, 'password_reset_tokens')) {
        $pending[] = 'password_reset.sql';
    }
    $missing =
        !migrationHasColumn($pdo, 'ticket_devices', 'repair_started_at') ||
        !migrationHasColumn($pdo, 'repair_tickets', 'portal_code') ||
        !migrationHasColumn($pdo, 'repair_tickets', 'portal_pin_hash');
    $role = $pdo
        ->query(
            "SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'role'",
        )
        ->fetchColumn();
    $missing = $missing || !str_contains((string) $role, "'CASHIER'");
    $canonicalRolesMissing = false;
    foreach (['SUPER_ADMIN', 'BRANCH_MANAGER', 'FRONT_DESK'] as $canonicalRole) {
        if (!str_contains((string) $role, "'" . $canonicalRole . "'")) {
            $canonicalRolesMissing = true;
            break;
        }
    }
    if ($canonicalRolesMissing) {
        $pending[] = 'role_model_compatibility.sql';
    }
    $unique = $pdo
        ->query(
            "SELECT COUNT(*) FROM (SELECT INDEX_NAME FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'repair_tickets'
        GROUP BY INDEX_NAME HAVING MAX(NON_UNIQUE) = 0 AND COUNT(*) = 1 AND MAX(COLUMN_NAME) = 'portal_code' AND MAX(SUB_PART) IS NULL) indexes_found",
        )
        ->fetchColumn();
    $missing = $missing || (int) $unique === 0;
    if (!$missing) {
        // Also recover an interrupted historical backfill, without changing known dates.
        $missing = (bool) $pdo
            ->query(
                "SELECT EXISTS(SELECT 1 FROM ticket_devices d JOIN ticket_status_events e ON e.ticket_device_id = d.ticket_device_id
            WHERE d.repair_started_at IS NULL AND e.to_status = 'IN_PROGRESS' AND (e.from_status IS NULL OR e.from_status <> 'IN_PROGRESS'))",
            )
            ->fetchColumn();
    }
    if ($missing) {
        $pending[] = 'staff_workspace.sql';
    }
    if (!migrationHasTable($pdo, 'repair_bill_payments')) {
        $pending[] = 'payment_handover.sql';
    }
    if (!migrationHasTable($pdo, 'staff_activity_reads')) {
        $pending[] = 'staff_activity.sql';
    }
    $auditGuards = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TRIGGERS
         WHERE TRIGGER_SCHEMA = DATABASE()
           AND TRIGGER_NAME IN (?, ?)',
    );
    $auditGuards->execute(['trg_audit_events_no_update', 'trg_audit_events_no_delete']);
    if ((int) $auditGuards->fetchColumn() !== 2) {
        $pending[] = 'audit_events_append_only.sql';
    }
    if (!migrationHasTable($pdo, 'repair_qa_reviews')) {
        $pending[] = 'repair_qa.sql';
    }
    if (!migrationHasTable($pdo, 'repair_bill_changes')) {
        $pending[] = 'bill_corrections.sql';
    }
    if (!migrationHasTable($pdo, 'repair_bill_exception_requests')) {
        $pending[] = 'financial_exception_approvals.sql';
    }
    if (!migrationHasTable($pdo, 'stock_reservations') ||
        !migrationHasColumn($pdo, 'repair_quote_items', 'tracks_branch_stock')) {
        $pending[] = 'stock_reservations.sql';
    }
    if (!migrationHasTable($pdo, 'stock_quarantines')) {
        $pending[] = 'stock_quarantine.sql';
    }
    if (
        (!migrationHasTable($pdo, 'stock_quarantine_dispositions') &&
            !migrationHasColumn($pdo, 'stock_quarantines', 'disposition_decision')) ||
        !migrationHasTable($pdo, 'stock_count_reviews')
    ) {
        $pending[] = 'stock_approvals.sql';
    }
    $lossItemType = $pdo->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='inventory_transfer_items'
        AND COLUMN_NAME='item_status'")->fetchColumn();
    $lossTransferType = $pdo->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='inventory_transfers'
        AND COLUMN_NAME='status'")->fetchColumn();
    if ((!migrationHasTable($pdo,'stock_transfer_loss_cases') && !migrationHasTable($pdo,'stock_transfer_incidents')) ||
        !str_contains((string)$lossItemType,"'LOSS_CLOSED'") ||
        !str_contains((string)$lossTransferType,"'LOSS_CLOSED'")) {
        $pending[]='stock_transfer_losses.sql';
    }
    if (!migrationHasTable($pdo, 'stock_transfer_recoveries') && !migrationHasTable($pdo, 'stock_transfer_incidents')) {
        $pending[] = 'stock_transfer_recoveries.sql';
    }
    if (!migrationHasTable($pdo, 'stock_transfer_evidence') && !migrationHasTable($pdo, 'evidence_files')) {
        $pending[] = 'stock_transfer_evidence.sql';
    }
    if (!migrationHasTable($pdo, 'stock_transfer_loss_valuations')) {
        $pending[] = 'stock_transfer_loss_valuations.sql';
    }
    if (!migrationHasTable($pdo, 'part_acquisition_cost_records') ||
        !migrationHasColumn($pdo, 'stock_transfer_loss_valuations', 'part_acquisition_cost_id')) {
        $pending[] = 'part_acquisition_cost_records.sql';
    }
    if (!migrationHasTable($pdo, 'repair_part_requests')) {
        $pending[] = 'repair_part_requests.sql';
    }
    if (!migrationHasTable($pdo, 'inventory_stocktakes') ||
        !migrationHasTable($pdo, 'inventory_stocktake_lines')) {
        $pending[] = 'inventory_stocktaking.sql';
    }
    if (!migrationHasTable($pdo, 'customer_interaction_threads') ||
        !migrationHasTable($pdo, 'customer_interaction_messages') ||
        !migrationHasTable($pdo, 'customer_interaction_reads')) {
        $pending[] = 'customer_interactions.sql';
    }
    if (!migrationHasTable($pdo, 'mail_delivery_queue')) {
        $pending[] = 'mail_delivery_queue.sql';
    }
    $mailTemplateType = migrationColumnType($pdo, 'mail_delivery_queue', 'template_key');
    if ($mailTemplateType !== null && !str_contains($mailTemplateType, "'BRANCH_STAFF_MESSAGE'")) {
        $pending[] = 'mail_delivery_queue_branch_staff_template.sql';
    }
    if (migrationHasTable($pdo, 'customer_interaction_threads') &&
        !migrationHasColumn($pdo, 'customer_interaction_threads', 'request_category')) {
        $pending[] = 'customer_request_categories.sql';
    }
    if (migrationHasTable($pdo, 'customer_interaction_threads') &&
        !migrationHasColumn($pdo, 'customer_interaction_threads', 'response_state')) {
        $pending[] = 'customer_interaction_response_state.sql';
    }
    if (migrationHasTable($pdo, 'customer_interaction_messages') &&
        !migrationHasColumn($pdo, 'customer_interaction_messages', 'visibility')) {
        $pending[] = 'customer_interaction_message_visibility.sql';
    }
    $responseStateType = migrationColumnType($pdo, 'customer_interaction_threads', 'response_state');
    if ($responseStateType !== null && !str_contains($responseStateType, "'WAITING_INTERNAL'")) {
        $pending[] = 'customer_interaction_waiting_internal_state.sql';
    }
    $paymentMethod = $pdo->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'repair_bill_payments'
        AND COLUMN_NAME = 'payment_method'")->fetchColumn();
    if (!migrationHasTable($pdo, 'delivery_runs') ||
        !migrationHasTable($pdo, 'delivery_run_items') ||
        !migrationHasTable($pdo, 'delivery_attempts') ||
        !migrationHasTable($pdo, 'delivery_cash_remittances') ||
        !migrationHasColumn($pdo, 'repair_bill_payments', 'delivery_attempt_id') ||
        !str_contains((string) $paymentMethod, "'CASH_ON_DELIVERY'")) {
        $pending[] = 'cod_delivery.sql';
    }
    if (!migrationHasColumn($pdo, 'branches', 'latitude') ||
        !migrationHasColumn($pdo, 'branches', 'longitude')) {
        $pending[] = 'branch_coordinates.sql';
    }
    if (!migrationHasTable($pdo, 'courier_locations')) {
        $pending[] = 'courier_locations.sql';
    }
    $suggestionIdx = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'ticket_devices'
           AND INDEX_NAME = 'idx_ticket_device_make_model'",
    );
    $suggestionIdx->execute();
    if ((int) $suggestionIdx->fetchColumn() === 0) {
        $pending[] = 'intake_device_suggestion_index.sql';
    }
    if (
        !migrationHasTable($pdo, 'device_catalog') ||
        !migrationHasTable($pdo, 'shop_settings') ||
        !migrationHasTable($pdo, 'intake_terms_versions') ||
        !migrationHasColumn($pdo, 'repair_tickets', 'terms_version_id')
    ) {
        $pending[] = 'commercial_foundations_v2.sql';
    }
    if (
        !migrationHasTable($pdo, 'ticket_events') ||
        migrationHasTable($pdo, 'ticket_intake_gate_events') ||
        migrationHasTable($pdo, 'ticket_operational_events') ||
        !migrationHasColumn($pdo, 'stock_quarantines', 'disposition_decision') ||
        migrationHasTable($pdo, 'stock_quarantine_dispositions') ||
        !migrationHasColumn($pdo, 'delivery_cash_remittances', 'resolution_decision') ||
        migrationHasTable($pdo, 'delivery_remittance_resolutions')
    ) {
        $pending[] = 'consolidate_events_quarantine_remittance_v2.sql';
    }
    if (
        !migrationHasTable($pdo, 'evidence_files') ||
        migrationHasTable($pdo, 'ticket_device_photos') ||
        migrationHasTable($pdo, 'stock_transfer_evidence')
    ) {
        $pending[] = 'consolidate_evidence_files_v2.sql';
    }
    if (
        !migrationHasColumn($pdo, 'repair_quotes', 'decision') ||
        migrationHasTable($pdo, 'repair_quote_decisions') ||
        !migrationHasTable($pdo, 'stock_transfer_incidents') ||
        migrationHasTable($pdo, 'stock_transfer_loss_cases') ||
        migrationHasTable($pdo, 'stock_transfer_recoveries') ||
        !migrationHasColumn($pdo, 'evidence_files', 'transfer_incident_id')
    ) {
        $pending[] = 'consolidate_quotes_incidents_v2.sql';
    }
    $hasLegacyTimestamp = (int) $pdo->query(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND DATA_TYPE = 'timestamp'",
    )->fetchColumn() > 0;
    $hasImplicitFkIndex = (int) $pdo->query(
        "SELECT COUNT(*) FROM (
           SELECT DISTINCT s.TABLE_NAME, s.INDEX_NAME
           FROM information_schema.STATISTICS s
           JOIN information_schema.TABLE_CONSTRAINTS tc
             ON tc.CONSTRAINT_SCHEMA = s.TABLE_SCHEMA
            AND tc.TABLE_NAME = s.TABLE_NAME
            AND tc.CONSTRAINT_NAME = s.INDEX_NAME
            AND tc.CONSTRAINT_TYPE = 'FOREIGN KEY'
           WHERE s.TABLE_SCHEMA = DATABASE()
         ) implicit_fk_idx",
    )->fetchColumn() > 0;
    if (
        !migrationHasTable($pdo, 'schema_migrations') ||
        migrationHasTable($pdo, 'mock_notification_log') ||
        migrationHasTable($pdo, 'ticket_correction_notes') ||
        $hasLegacyTimestamp ||
        $hasImplicitFkIndex
    ) {
        $pending[] = 'schema_hardening_v2.sql';
    }
    return $pending;
}
function migrationRecordApplied(PDO $pdo, string $filename, string $path): void
{
    if (!migrationHasTable($pdo, 'schema_migrations')) {
        return;
    }
    $checksum = hash_file('sha256', $path);
    if ($checksum === false) {
        return;
    }
    $actor = trim((string) (get_current_user() ?: 'cli'));
    $actor = substr($actor !== '' ? $actor : 'cli', 0, 120);
    $stmt = $pdo->prepare(
        'INSERT INTO schema_migrations (migration_name, checksum_sha256, applied_at, applied_by)
         VALUES (?, ?, UTC_TIMESTAMP(), ?)
         ON DUPLICATE KEY UPDATE
           checksum_sha256 = VALUES(checksum_sha256),
           applied_at = UTC_TIMESTAMP(),
           applied_by = VALUES(applied_by)',
    );
    $stmt->execute([$filename, $checksum, $actor]);
}
function migrationPrintStatus(array $pending): void
{
    foreach (
        ['role_model_compatibility.sql', 'password_reset.sql', 'staff_workspace.sql', 'payment_handover.sql', 'staff_activity.sql', 'audit_events_append_only.sql', 'repair_qa.sql', 'bill_corrections.sql', 'stock_reservations.sql', 'stock_quarantine.sql', 'stock_approvals.sql', 'stock_transfer_losses.sql', 'stock_transfer_recoveries.sql', 'stock_transfer_evidence.sql', 'stock_transfer_loss_valuations.sql', 'part_acquisition_cost_records.sql', 'inventory_stocktaking.sql', 'repair_part_requests.sql', 'customer_interactions.sql', 'customer_request_categories.sql', 'customer_interaction_response_state.sql', 'customer_interaction_waiting_internal_state.sql', 'customer_interaction_message_visibility.sql', 'mail_delivery_queue.sql', 'mail_delivery_queue_branch_staff_template.sql', 'cod_delivery.sql', 'branch_coordinates.sql', 'courier_locations.sql', 'intake_device_suggestion_index.sql', 'commercial_foundations_v2.sql', 'consolidate_events_quarantine_remittance_v2.sql', 'consolidate_evidence_files_v2.sql', 'consolidate_quotes_incidents_v2.sql', 'schema_hardening_v2.sql']
        as $filename
    ) {
        echo (in_array($filename, $pending, true) ? '[pending] ' : '[ready]   ') . $filename . "\n";
    }
}

// These are the trusted, line-delimited project migrations, not arbitrary uploads.
// DELIMITER is a Workbench command, so strip it and send each SQL statement to PDO.
function migrationRunFile(PDO $pdo, string $path): void
{
    $lines = file($path);
    if ($lines === false) {
        throw new RuntimeException('Cannot read migration: ' . basename($path));
    }
    $delimiter = ';';
    $statement = '';
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '--')) {
            continue;
        }
        if (preg_match('/^DELIMITER\s+(\S+)$/i', $trimmed, $match)) {
            if (trim($statement) !== '') {
                throw new RuntimeException('Unexpected DELIMITER inside a statement.');
            }
            $delimiter = $match[1];
            continue;
        }
        $statement .= $line;
        if (str_ends_with(rtrim($statement), $delimiter)) {
            $sql = substr(rtrim($statement), 0, -strlen($delimiter));
            $query = $pdo->query($sql);
            // CALL may return several empty result sets; drain them before the next query.
            if ($query) {
                while ($query->nextRowset()) {
                }
                $query->closeCursor();
            }
            $statement = '';
        }
    }
    if (trim($statement) !== '') {
        throw new RuntimeException('Unterminated SQL in ' . basename($path));
    }
}
