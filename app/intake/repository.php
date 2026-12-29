<?php
declare(strict_types=1);
require_once __DIR__ . '/../web.php';
require_once __DIR__ . '/../authorization/policy.php';

// SQL lives here. Change table mappings here when the data model changes.
function intakeBranches(PDO $pdo, int $userId): array
{
    $roleQuery = $pdo->prepare('SELECT role, is_active FROM users WHERE user_id = ? LIMIT 1');
    $roleQuery->execute([$userId]);
    $actor = $roleQuery->fetch();
    if (!$actor || !(int) $actor['is_active']) {
        throw new DomainException('An active account is required to access intake branches.');
    }
    if (rtRoleHasCapability((string) $actor['role'], 'platform.branches.manage')) {
        return $pdo->query(
            'SELECT branch_id, branch_code, branch_name, 1 AS is_default
             FROM branches
             WHERE is_active = 1
             ORDER BY branch_code',
        )->fetchAll();
    }
    $branchQuery = $pdo->prepare(
        'SELECT b.branch_id, b.branch_code, b.branch_name, a.is_default
         FROM user_branch_assignments a
         JOIN branches b ON b.branch_id = a.branch_id
         WHERE a.user_id = ? AND b.is_active = 1
         ORDER BY b.branch_code',
    );
    $branchQuery->execute([$userId]);
    return $branchQuery->fetchAll();
}

function intakeSearchCustomers(PDO $pdo, string $term): array
{
    if (mb_strlen($term) < 2) {
        return [];
    }
    $searchTerm = likePattern($term);
    $digits = preg_replace('/[^0-9]/', '', $term);
    $phoneTerm =
        preg_match('/^[+0-9() -]+$/', $term) && strlen($digits) >= 3 ? '%' . $digits . '%' : null;
    $customerQuery = $pdo->prepare(
        "SELECT c.customer_id, c.full_name,
                MAX(CASE WHEN cc.is_primary = 1 THEN cc.contact_value END) AS primary_contact
         FROM customers c
         LEFT JOIN customer_contacts cc ON cc.customer_id = c.customer_id
         WHERE c.normalized_name LIKE ? ESCAPE '!'
            OR LOWER(cc.contact_value) LIKE ? ESCAPE '!'
            OR LOWER(cc.normalized_value) LIKE ? ESCAPE '!'
            OR (cc.contact_type = 'PHONE' AND REPLACE(cc.normalized_value, '+', '') LIKE ?)
         GROUP BY c.customer_id, c.full_name, c.updated_at
         ORDER BY c.updated_at DESC
         LIMIT 10",
    );
    $customerQuery->execute([$searchTerm, $searchTerm, $searchTerm, $phoneTerm]);
    return $customerQuery->fetchAll();
}

// Return only currently open repairs for a selected customer within the actor's active branch scope.
// These are existing repairs to continue, not candidates for silently creating duplicate tickets.
function intakeActiveCustomerDevices(PDO $pdo, int $userId, int $customerId): array
{
    if ($customerId < 1 || $userId < 1) {
        return [];
    }
    $query = $pdo->prepare("SELECT d.ticket_device_id, t.ticket_id, t.ticket_code,
        d.item_code, d.device_type_snapshot, d.make_snapshot, d.model_snapshot,
        d.serial_number_snapshot, d.repair_status, b.branch_name
        FROM ticket_devices d
        JOIN repair_tickets t ON t.ticket_id = d.ticket_id
        JOIN branches b ON b.branch_id = t.accountable_branch_id AND b.is_active = 1
        JOIN user_branch_assignments a ON a.branch_id = b.branch_id AND a.user_id = ?
        WHERE t.customer_id = ? AND t.record_stage = 'ISSUED' AND t.case_state = 'OPEN'
          AND d.repair_status NOT IN ('DRAFT', 'COMPLETED', 'CANCELLED')
        ORDER BY d.updated_at DESC, d.ticket_device_id DESC
        LIMIT 20");
    $query->execute([$userId, $customerId]);
    return $query->fetchAll();
}

// Return registered customer devices ordered by most recent visit (INT-10).
function intakeCustomerKnownDevices(PDO $pdo, int $customerId): array
{
    if ($customerId < 1) {
        return [];
    }
    $query = $pdo->prepare(
        'SELECT cd.customer_device_id, cd.device_type, cd.make, cd.model, cd.serial_number,
                COUNT(td.ticket_device_id) AS repair_count,
                MAX(cd.updated_at) AS last_seen_at
         FROM customer_devices cd
         LEFT JOIN ticket_devices td ON td.customer_device_id = cd.customer_device_id
         WHERE cd.customer_id = ?
         GROUP BY cd.customer_device_id, cd.device_type, cd.make, cd.model, cd.serial_number
         ORDER BY last_seen_at DESC, cd.customer_device_id DESC
         LIMIT 20',
    );
    $query->execute([$customerId]);
    return $query->fetchAll();
}

// Suggestions combine normalized active device_catalog entries with branch-scoped historical values.
// Sargable prefix predicates use idx_device_catalog_make_model and idx_ticket_device_make_model.
function intakeDeviceSuggestions(PDO $pdo, array $branchIds, string $kind, string $term, string $make = ''): array
{
    $branchIds = array_values(array_unique(array_filter(array_map('intval', $branchIds), static fn(int $id): bool => $id > 0)));
    $term = trim($term);
    $make = trim($make);
    if ($branchIds === [] || !in_array($kind, ['make', 'model'], true) ||
        mb_strlen($term) < 2 || mb_strlen($term) > 80 || ($kind === 'model' && $make === '')) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($branchIds), '?'));
    $prefix = strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    if ($kind === 'make') {
        $sql = "SELECT MIN(candidate) AS suggestion
            FROM (
                SELECT d.make_snapshot AS candidate
                FROM ticket_devices d
                INNER JOIN repair_tickets t ON t.ticket_id = d.ticket_id
                WHERE d.make_snapshot LIKE ? ESCAPE '!'
                  AND t.record_stage = 'ISSUED'
                  AND t.accountable_branch_id IN ($placeholders)
                UNION ALL
                SELECT c.make AS candidate
                FROM device_catalog c
                WHERE c.is_active = 1
                  AND c.make LIKE ? ESCAPE '!'
            ) combined
            GROUP BY candidate
            ORDER BY suggestion ASC
            LIMIT 10";
        $params = [$prefix, ...$branchIds, $prefix];
    } else {
        $sql = "SELECT MIN(candidate) AS suggestion
            FROM (
                SELECT d.model_snapshot AS candidate
                FROM ticket_devices d
                INNER JOIN repair_tickets t ON t.ticket_id = d.ticket_id
                WHERE d.make_snapshot = ?
                  AND d.model_snapshot LIKE ? ESCAPE '!'
                  AND t.record_stage = 'ISSUED'
                  AND t.accountable_branch_id IN ($placeholders)
                UNION ALL
                SELECT c.model AS candidate
                FROM device_catalog c
                WHERE c.is_active = 1
                  AND c.make = ?
                  AND c.model LIKE ? ESCAPE '!'
            ) combined
            GROUP BY candidate
            ORDER BY suggestion ASC
            LIMIT 10";
        $params = [$make, $prefix, ...$branchIds, $make, $prefix];
    }
    $query = $pdo->prepare($sql);
    $query->execute($params);
    return array_values(array_filter(array_map(
        static fn(array $row): string => trim((string) $row['suggestion']),
        $query->fetchAll(PDO::FETCH_ASSOC),
    ), static fn(string $value): bool => $value !== ''));
}

// The controller validates first. Keep customer, ticket, device and audit atomic.
function intakeSaveDraft(PDO $pdo, array $values, int $userId): int
{
    $branchId = (int) $values['intake_branch_id'];
    try {
        // Keep the related inserts together; a failure rolls the whole draft back.
        $pdo->beginTransaction();
        intakeLockActor($pdo, $userId);

        $errors = intakeValidateDevices($pdo, $values, intakeBranches($pdo, $userId));
        if ($errors !== []) {
            throw new DomainException(implode(' ', $errors));
        }
        $customerId = intakeFindOrCreateCustomer($pdo, $values);

        // This remains a draft; tracking codes are assigned by a later issuance step.
        $ticketInsert = $pdo->prepare(
            "INSERT INTO repair_tickets
                (record_stage, customer_id, intake_branch_id, accepted_by_user_id, arrival_method)
             VALUES ('DRAFT', ?, ?, ?, ?)",
        );
        $ticketInsert->execute([$customerId, $branchId, $userId, $values['arrival_method']]);
        $ticketId = (int) $pdo->lastInsertId();

        foreach ([intakeDeviceFields($values), ...($values['extra_devices'] ?? [])] as $index => $device) {
            intakeInsertDevice($pdo, $ticketId, $index + 1, $device);
        }

        $audit = $pdo->prepare(
            "INSERT INTO audit_events
                (actor_type, actor_user_id, entity_type, entity_id, action, after_data, created_at)
             VALUES ('USER', ?, 'repair_ticket', ?, 'DRAFT_CREATED', ?, UTC_TIMESTAMP())",
        );
        $audit->execute([
            $userId,
            $ticketId,
            json_encode(
                [
                    'intake_branch_id' => $branchId,
                    'arrival_method' => $values['arrival_method'],
                ],
                JSON_THROW_ON_ERROR,
            ),
        ]);

        $pdo->commit();

        return $ticketId;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error; // The controller displays a safe message, not database details.
    }
}

// Restore a selected customer if it falls outside the current search results.
function intakeSelectedCustomer(PDO $pdo, int $customerId): ?array
{
    $query = $pdo->prepare(
        'SELECT customer_id, full_name, NULL AS primary_contact FROM customers WHERE customer_id = ?',
    );
    $query->execute([$customerId]);
    return $query->fetch() ?: null;
}

// Call only inside the ticket transaction; existing customer details stay unchanged.
function intakeFindOrCreateCustomer(PDO $pdo, array $values): int
{
    $existingCustomerId = (int) $values['customer_id'];
    // Reuse a selected customer, or create a customer and contact together.
    if ($existingCustomerId > 0) {
        $customerId = $existingCustomerId;
    } else {
        $name = preg_replace('/\s+/', ' ', $values['customer_name']);
        $normalizedName = mb_strtolower((string) $name, 'UTF-8');

        $customerInsert = $pdo->prepare(
            'INSERT INTO customers (full_name, normalized_name) VALUES (?, ?)',
        );
        $customerInsert->execute([$name, $normalizedName]);
        $customerId = (int) $pdo->lastInsertId();

        $contact = $values['contact_value'];
        $normalizedContact =
            $values['contact_type'] === 'EMAIL'
                ? strtolower($contact)
                : preg_replace('/[^0-9+]/', '', $contact);

        $contactInsert = $pdo->prepare(
            'INSERT INTO customer_contacts
            (customer_id, contact_type, contact_value, normalized_value, is_primary, preferred_for_notifications)
         VALUES (?, ?, ?, ?, 1, 1)',
        );
        $contactInsert->execute([
            $customerId,
            $values['contact_type'],
            $contact,
            $normalizedContact,
        ]);
    }

    return $customerId;
}

function intakeLockActor(PDO $pdo, int $userId): void
{
    $query = $pdo->prepare(
        'SELECT role FROM users WHERE user_id = ? AND is_active = 1 FOR UPDATE',
    );
    $query->execute([$userId]);
    $role = $query->fetchColumn();
    if (!$role || !rtRoleHasCapability((string) $role, 'intake.register')) {
        throw new DomainException('An active, authorized intake staff member must save this draft.');
    }
}

function intakeInsertDevice(PDO $pdo, int $ticketId, int $sequence, array $device): void
{
    $query = $pdo->prepare("INSERT INTO ticket_devices
        (ticket_id, child_sequence, device_type_snapshot, make_snapshot, model_snapshot,
         serial_number_snapshot, reported_symptoms, condition_notes, repair_status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'DRAFT')");
    $query->execute([$ticketId, $sequence, $device['device_type'], $device['make'], $device['model'],
        $device['serial_number'] ?: null, $device['reported_symptoms'], $device['condition_notes']]);
}
