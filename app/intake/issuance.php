<?php
declare(strict_types=1);
require_once __DIR__ . '/../web.php';
require_once __DIR__ . '/rules.php';
require_once __DIR__ . '/repository.php';
require_once __DIR__ . '/drafts.php';
require_once __DIR__ . '/evidence.php';
require_once __DIR__ . '/../authorization/policy.php';

function intakeIssueDraft(PDO $pdo, int $ticketId, int $userId, bool $lock = false): array
{
    $draft = intakeLoadDraft($pdo, $ticketId, $userId, $lock);
    $customer = $pdo->prepare(
        'SELECT full_name, normalized_name, updated_at FROM customers WHERE customer_id = ?' .
            ($lock ? ' FOR UPDATE' : ''),
    );
    $customer->execute([$draft['customer_id']]);
    $person = $customer->fetch();
    if (!$person) {
        throw new DomainException('Select a customer before issuing this draft.');
    }
    return $draft + [
        'customer_name' => $person['full_name'],
        'normalized_name' => $person['normalized_name'],
        'customer_updated_at' => $person['updated_at'],
    ];
}

function intakeLocations(PDO $pdo, int $branchId): array
{
    $query = $pdo->prepare("SELECT location_id, location_name FROM storage_locations
        WHERE branch_id = ? AND is_active = 1 AND location_type IN ('BRANCH_BIN', 'WORKBENCH') ORDER BY location_name");
    $query->execute([$branchId]);
    return $query->fetchAll();
}

function intakeIssueValues(array $input): array
{
    $values = [];
    foreach (
        [
            'location_id',
            'alternative_identifiers',
            'terms_version',
            'signer_name',
            'other_accessories',
            'checklist_confirmed',
            'signature_confirmed',
            'duplicate_confirmed',
        ]
        as $field
    ) {
        $values[$field] = trim(requestText($input, $field));
    }
    foreach (['charger', 'bag', 'cable'] as $accessory) {
        $values[$accessory] = requestText($input, $accessory) === '1' ? '1' : '0';
    }
    return $values;
}

function intakeValidateIssue(PDO $pdo, array $draft, array $values, int $userId): array
{
    $errors = [];
    $draftValues = intakeDefaults(intakeBranches($pdo, $userId));
    foreach ($draftValues as $key => $value) {
        if (array_key_exists($key, $draft)) {
            $draftValues[$key] = (string) ($draft[$key] ?? '');
        }
    }
    $errors = intakeValidate($pdo, $draftValues, intakeBranches($pdo, $userId));
    $locations = array_map(
        'strval',
        array_column(intakeLocations($pdo, (int) $draft['intake_branch_id']), 'location_id'),
    );
    if (!in_array($values['location_id'], $locations, true)) {
        $errors[] = 'Choose an active storage location at the intake branch.';
    }
    if (
        trim((string) $draft['serial_number']) === '' &&
        $values['alternative_identifiers'] === ''
    ) {
        $errors[] =
            'Describe identifying marks or specifications when no serial number is available.';
    }
    if (mb_strlen($values['alternative_identifiers']) > 1000) {
        $errors[] = 'Keep identifying details within 1000 characters.';
    }
    if ($values['signer_name'] === '' || mb_strlen($values['signer_name']) > 160) {
        $errors[] = 'Enter the full name of the customer or authorized signer.';
    }
    if ($values['terms_version'] === '' || mb_strlen($values['terms_version']) > 40) {
        $errors[] = 'Enter the terms version printed on the signed form (up to 40 characters).';
    }
    if (mb_strlen($values['other_accessories']) > 500) {
        $errors[] = 'Keep other accessory details within 500 characters.';
    }
    if ($values['checklist_confirmed'] !== '1') {
        $errors[] = 'Confirm the accessory checklist, including when nothing was received.';
    }
    if ($values['signature_confirmed'] !== '1') {
        $errors[] = 'Obtain the customer\'s acknowledgement of the intake details and stated terms.';
    }
    if ($values['duplicate_confirmed'] !== '1') {
        $errors[] = 'Check that this is not another copy of an existing intake.';
    }
    return $errors;
}

function intakeIssueEntries(array $draft, array $values): array
{
    $entries = [];
    foreach ($draft['devices'] as $index => $device) {
        $details = $index === 0 ? $values : intakeIssueValues(
            [
                'terms_version' => $values['terms_version'],
                'signer_name' => $values['signer_name'],
                'signature_confirmed' => $values['signature_confirmed'],
                'duplicate_confirmed' => $values['duplicate_confirmed'],
            ] + ($values['extra_devices'][$index - 1] ?? []),
        );
        $entries[] = [$device + $draft, $details];
    }
    return $entries;
}

function intakeValidateIssueEntries(PDO $pdo, array $draft, array $values, int $userId): array
{
    $errors = [];
    foreach (intakeIssueEntries($draft, $values) as $index => [$device, $details]) {
        foreach (intakeValidateIssue($pdo, $device, $details, $userId) as $error) {
            $errors[] = 'Device ' . ($index + 1) . ': ' . $error;
        }
    }
    return $errors;
}

function intakeDuplicateFingerprint(array $draft, array $values, string $date): string
{
    $config = require __DIR__ . '/../../config/config.php';
    $key = $config['intake_hmac_key'] ?? '';
    if (!is_string($key) || !preg_match('/^[a-f0-9]{64}$/i', $key)) {
        throw new RuntimeException('Configure a stable random intake_hmac_key.');
    }
    $serial = preg_replace(
        '/[^\\p{L}\\p{N}]/u',
        '',
        mb_strtolower((string) $draft['serial_number'], 'UTF-8'),
    );
    $identity =
        $serial !== ''
            ? 'serial:' . $serial
            : 'description:' .
                $draft['make'] .
                ' ' .
                $draft['model'] .
                ' ' .
                $values['alternative_identifiers'];
    $identity = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $identity)), 'UTF-8');
    return hash_hmac(
        'sha256',
        json_encode([$draft['normalized_name'], $identity, $date], JSON_THROW_ON_ERROR),
        hex2bin($key),
    );
}

function intakeActiveTermsVersion(PDO $pdo): ?array
{
    $row = $pdo->query(
        'SELECT terms_version_id, version_code, title, body_text, body_sha256, published_at
         FROM intake_terms_versions
         WHERE is_active = 1
         ORDER BY published_at DESC, terms_version_id DESC
         LIMIT 1',
    )->fetch();
    return $row ?: null;
}

function intakeFindTermsVersionId(PDO $pdo, string $versionCode): ?int
{
    $code = trim($versionCode);
    if ($code === '') {
        return null;
    }
    $stmt = $pdo->prepare(
        'SELECT terms_version_id FROM intake_terms_versions WHERE version_code = ? LIMIT 1',
    );
    $stmt->execute([$code]);
    $id = $stmt->fetchColumn();
    return $id === false ? null : (int) $id;
}

// Conservative customer-scoped device lookup/registration (INT-10).
// Only reuses an existing customer_devices row when the same customer has an exact
// normalized serial number + device type match; never auto-merges serial-less devices.
function intakeResolveCustomerDevice(PDO $pdo, int $customerId, array $entry): int
{
    $deviceType = trim((string) ($entry['device_type'] ?? ''));
    $make = trim((string) ($entry['make'] ?? ''));
    $model = trim((string) ($entry['model'] ?? ''));
    $serial = trim((string) ($entry['serial_number'] ?? ''));

    if ($serial !== '') {
        $lookup = $pdo->prepare(
            'SELECT customer_device_id
             FROM customer_devices
             WHERE customer_id = ?
               AND device_type = ?
               AND serial_number IS NOT NULL
               AND LOWER(TRIM(serial_number)) = LOWER(?)
             ORDER BY customer_device_id ASC
             LIMIT 1
             FOR UPDATE',
        );
        $lookup->execute([$customerId, $deviceType, $serial]);
        $existingId = $lookup->fetchColumn();
        if ($existingId !== false) {
            $touch = $pdo->prepare(
                'UPDATE customer_devices SET updated_at = UTC_TIMESTAMP() WHERE customer_device_id = ?',
            );
            $touch->execute([(int) $existingId]);
            return (int) $existingId;
        }
    }

    $insert = $pdo->prepare(
        'INSERT INTO customer_devices (customer_id, device_type, make, model, serial_number)
         VALUES (?, ?, ?, ?, ?)',
    );
    $insert->execute([
        $customerId,
        $deviceType !== '' ? $deviceType : 'Other',
        $make !== '' ? $make : null,
        $model !== '' ? $model : null,
        $serial !== '' ? $serial : null,
    ]);
    return (int) $pdo->lastInsertId();
}

// Issue everything together. Files already exist privately; the controller removes
// those temporary uploads if this transaction fails or the review is discarded.
function intakeIssueTicket(
    PDO $pdo,
    int $ticketId,
    int $userId,
    string $version,
    array $values,
    array $evidence,
): string {
    intakeVerifyEvidence($evidence);
    $pdo->beginTransaction();
    try {
        $account = $pdo->prepare(
            'SELECT role FROM users WHERE user_id = ? AND is_active = 1 FOR UPDATE',
        );
        $account->execute([$userId]);
        $role = $account->fetchColumn();
        if (!$role || !rtRoleHasCapability((string) $role, 'intake.issue')) {
            throw new DomainException('An active, authorized intake staff member must issue the ticket.');
        }
        $draft = intakeIssueDraft($pdo, $ticketId, $userId, true);
        intakeVerifyEvidence($evidence, count($draft['devices']));
        if (!hash_equals($version, intakeDraftVersion($draft))) {
            throw new DomainException(
                'This draft or customer changed. Reopen issuance and review it again.',
            );
        }
        $errors = intakeValidateIssueEntries($pdo, $draft, $values, $userId);
        if ($errors) {
            throw new DomainException(implode(' ', $errors));
        }
        $date = (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))->format('Y-m-d');
        $ticketCode = 'RT-' . strtoupper(bin2hex(random_bytes(6)));
        $termsVersionId = intakeFindTermsVersionId($pdo, $values['terms_version']);
        $ticket = $pdo->prepare("UPDATE repair_tickets SET ticket_code = ?, record_stage = 'ISSUED', case_state = 'OPEN', accountable_branch_id = intake_branch_id,
            intake_date = ?, tracking_token_hash = ?, terms_version = ?, terms_version_id = ?, terms_accepted = 1, terms_signature_path = ?, terms_signed_at = UTC_TIMESTAMP(), issued_at = UTC_TIMESTAMP() WHERE ticket_id = ?");
        $ticket->execute([
            $ticketCode,
            $date,
            hash('sha256', random_bytes(32)),
            $values['terms_version'],
            $termsVersionId,
            $evidence['signed_form']['name'],
            $ticketId,
        ]);
        $customerId = (int) $draft['customer_id'];
        foreach (intakeIssueEntries($draft, $values) as $index => [$entry, $details]) {
            $deviceId = (int) $entry['ticket_device_id'];
            $photoKey = $index === 0 ? 'photo' : 'photo_' . ($index + 1);
            intakeVerifyEvidence(['photo' => $evidence[$photoKey] ?? [], 'signed_form' => $evidence['signed_form']]);
            // Lock the chosen physical location so it cannot be deactivated mid-issue.
            $location = $pdo->prepare(
                "SELECT location_id FROM storage_locations WHERE location_id = ? AND branch_id = ? AND is_active = 1 AND location_type IN ('BRANCH_BIN','WORKBENCH') FOR UPDATE",
            );
            $location->execute([$details['location_id'], $draft['intake_branch_id']]);
            if (!$location->fetchColumn()) {
                throw new DomainException('The selected storage location is no longer available.');
            }
            $fingerprint = intakeDuplicateFingerprint($entry, $details, $date);
            $duplicate = $pdo->prepare(
                'SELECT ticket_device_id FROM ticket_devices WHERE duplicate_fingerprint = ? LIMIT 1',
            );
            $duplicate->execute([$fingerprint]);
            if ($duplicate->fetchColumn()) {
                throw new DomainException(
                    'This customer and device already have an issued intake today. Open the existing ticket.',
                );
            }
            $customerDeviceId = intakeResolveCustomerDevice($pdo, $customerId, $entry);
            $device = $pdo->prepare("UPDATE ticket_devices SET customer_device_id = ?, item_code = ?, alternative_identifiers = ?, accessory_checklist_completed = 1,
                repair_status = 'RECEIVED', physical_location_id = ?, custody_state = 'AT_LOCATION', duplicate_fingerprint = ?, public_summary = 'Received for assessment.' WHERE ticket_device_id = ?");
            $device->execute([
                $customerDeviceId,
                $ticketCode . '-' . str_pad((string) $entry['child_sequence'], 2, '0', STR_PAD_LEFT),
                $details['alternative_identifiers'] ?: null,
                $details['location_id'],
                $fingerprint,
                $deviceId,
            ]);
            // Reject pre-existing evidence rather than changing an earlier signed record.
            foreach (
                ['ticket_accessory_items', 'ticket_device_photos', 'ticket_device_acknowledgments']
                as $table
            ) {
                $check = $pdo->prepare(
                    'SELECT COUNT(*) FROM ' . $table . ' WHERE ticket_device_id = ?',
                );
                $check->execute([$deviceId]);
                if ((int) $check->fetchColumn() > 0) {
                    throw new DomainException(
                        'This draft already has intake evidence. It needs manual review before issuance.',
                    );
                }
            }
            $accessory = $pdo->prepare(
                'INSERT INTO ticket_accessory_items (ticket_device_id, accessory_name, received, notes, recorded_by_user_id) VALUES (?, ?, ?, ?, ?)',
            );
            foreach (
                [
                    'charger' => 'Charger / power adapter',
                    'bag' => 'Bag / case',
                    'cable' => 'Other cable',
                ]
                as $key => $name
            ) {
                $accessory->execute([$deviceId, $name, (int) $details[$key], null, $userId]);
            }
            $accessory->execute([
                $deviceId,
                'Other accessories',
                $details['other_accessories'] !== '' ? 1 : 0,
                $details['other_accessories'] ?: 'None received',
                $userId,
            ]);
            $photo = $pdo->prepare(
                "INSERT INTO ticket_device_photos (ticket_device_id, photo_category, stored_path, mime_type, byte_size, sha256_hash, uploaded_by_user_id, captured_at) VALUES (?, 'OVERALL_CONDITION', ?, ?, ?, ?, ?, UTC_TIMESTAMP())",
            );
            $photo->execute([
                $deviceId,
                $evidence[$photoKey]['name'],
                $evidence[$photoKey]['mime'],
                $evidence[$photoKey]['bytes'],
                $evidence[$photoKey]['hash'],
                $userId,
            ]);
            $ack = $pdo->prepare(
                "INSERT INTO ticket_device_acknowledgments (ticket_device_id, customer_name_at_signing, signature_path, policy_version, accepted, signature_source, signed_at, recorded_at) VALUES (?, ?, ?, ?, 1, 'COUNTER_CAPTURE', UTC_TIMESTAMP(), UTC_TIMESTAMP())",
            );
            $ack->execute([
                $deviceId,
                $values['signer_name'],
                $evidence['signed_form']['name'],
                $details['terms_version'],
            ]);
            $gate = $pdo->prepare(
                "INSERT INTO ticket_events (ticket_id, ticket_device_id, event_category, event_code, passed, details, is_customer_visible, actor_user_id, occurred_at) VALUES (?, ?, 'INTAKE_GATE', ?, 1, ?, 0, ?, UTC_TIMESTAMP())",
            );
            foreach (
                [
                    'CUSTOMER_MATCH',
                    'DEVICE_IDENTITY',
                    'SYMPTOMS',
                    'CONDITION_NOTES',
                    'ACCESSORY_CHECKLIST',
                    'REQUIRED_PHOTOS',
                    'CONDITION_SIGNOFF',
                    'TERMS_ACCEPTANCE',
                    'DUPLICATE_CHECK',
                ]
                as $code
            ) {
                $gate->execute([
                    $ticketId,
                    $deviceId,
                    $code,
                    'Validated at issuance; signed form and condition image retained.',
                    $userId,
                ]);
            }
            $event = $pdo->prepare(
                "INSERT INTO ticket_status_events (ticket_device_id, from_status, to_status, actor_type, actor_user_id, reason_code, public_summary, is_customer_visible, created_at) VALUES (?, 'DRAFT', 'RECEIVED', 'USER', ?, 'INTAKE_ISSUED', 'Received for assessment.', 1, UTC_TIMESTAMP())",
            );
            $event->execute([$deviceId, $userId]);
        }
        $audit = $pdo->prepare(
            "INSERT INTO audit_events (actor_type, actor_user_id, entity_type, entity_id, action, after_data, created_at) VALUES ('USER', ?, 'repair_ticket', ?, 'TICKET_ISSUED', ?, UTC_TIMESTAMP())",
        );
        $audit->execute([
            $userId,
            $ticketId,
            json_encode(
                [
                    'ticket_code' => $ticketCode,
                    'location_id' => $values['location_id'],
                    'terms_version' => $values['terms_version'],
                    'signed_form_sha256' => $evidence['signed_form']['hash'],
                    'signer_name' => $values['signer_name'],
                    'signature_evidence_type' => 'COUNTER_CAPTURE_OR_PAPER_UPLOAD',
                ],
                JSON_THROW_ON_ERROR,
            ),
        ]);
        $pdo->commit();
        require_once __DIR__ . '/../notify.php';
        notifyCustomer(
            $pdo,
            $ticketId,
            "Repair ticket {$ticketCode} issued",
            "Your repair ticket {$ticketCode} has been issued",
            '<p>Your device check-in is complete. Use your private tracking code and 4-digit PIN (last 4 digits of your phone number) to follow progress online.</p>',
            "RepairTrack: Ticket {$ticketCode} issued. Track your repair online using your private code and 4-digit phone PIN.",
        );
        return $ticketCode;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}
