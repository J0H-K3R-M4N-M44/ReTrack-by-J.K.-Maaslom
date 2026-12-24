<?php
declare(strict_types=1);

require_once __DIR__ . '/../authorization/policy.php';
require_once __DIR__ . '/../dashboard_data.php';
require_once __DIR__ . '/../intake/evidence.php';
require_once __DIR__ . '/../inventory/evidence.php';

function consoleCanViewEvidence(array $user): bool
{
    $role = (string) ($user['role'] ?? '');
    return rtRoleHasCapability($role, 'intake.issue') ||
        rtRoleHasCapability($role, 'inventory.view');
}

function consoleEvidenceCategory(array $input): string
{
    $category = requestText($input, 'category');
    return in_array($category, ['CONDITION_PHOTO', 'SIGNED_FORM', 'STOCK_EVIDENCE'], true)
        ? $category
        : '';
}

function consoleEvidenceCategoryLabel(string $category): string
{
    return match ($category) {
        'CONDITION_PHOTO' => 'Condition photo',
        'SIGNED_FORM' => 'Signed intake form',
        'STOCK_EVIDENCE' => 'Stock loss / recovery',
        default => 'Evidence file',
    };
}

function consoleInspectStockEvidenceFile(
    string $storedName,
    string $expectedHash,
    int $expectedBytes,
    string $expectedMime,
): ?array {
    try {
        $path = stockEvidencePath($storedName);
        if (is_link($path) || !is_file($path) || !is_readable($path)) {
            return null;
        }
        $actual = stockEvidenceInspect($path);
        if (
            $actual['mime'] !== $expectedMime ||
            $actual['bytes'] !== $expectedBytes ||
            !hash_equals($expectedHash, $actual['sha256'])
        ) {
            return null;
        }
        return $actual;
    } catch (Throwable) {
        return null;
    }
}

function consoleEvidenceRegistry(PDO $pdo, array $user, array $input): array
{
    if (!consoleCanViewEvidence($user)) {
        throw new DomainException('Your role cannot access private evidence files.');
    }

    $role = (string) ($user['role'] ?? '');
    $userId = (int) $user['user_id'];
    $canIntake = rtRoleHasCapability($role, 'intake.issue');
    $canStock = rtRoleHasCapability($role, 'inventory.view');
    $category = consoleEvidenceCategory($input);
    $term = likePattern(mb_substr(trim(requestText($input, 'q')), 0, 100));

    $branches = [];
    $params = [];

    if ($canIntake && ($category === '' || $category === 'CONDITION_PHOTO')) {
        $branches[] = "SELECT 'CONDITION_PHOTO' AS evidence_category,
                p.photo_id AS sort_id,
                t.ticket_id AS ticket_id,
                d.ticket_device_id AS ticket_device_id,
                d.child_sequence AS child_sequence,
                0 AS stock_evidence_id,
                t.accountable_branch_id AS branch_id,
                b.branch_name AS branch_name,
                t.ticket_code AS primary_ref,
                d.item_code AS secondary_ref,
                c.full_name AS subject_name,
                COALESCE(p.original_filename, CONCAT('Device ', d.child_sequence, ' condition photo')) AS file_label,
                p.stored_path AS stored_name,
                p.mime_type AS mime_type,
                p.byte_size AS file_bytes,
                p.sha256_hash AS expected_sha256,
                p.captured_at AS recorded_at
            FROM ticket_device_photos p
            JOIN ticket_devices d ON d.ticket_device_id = p.ticket_device_id
            JOIN repair_tickets t ON t.ticket_id = d.ticket_id
            JOIN customers c ON c.customer_id = t.customer_id
            JOIN branches b ON b.branch_id = t.accountable_branch_id AND b.is_active = 1
            JOIN user_branch_assignments a ON a.branch_id = b.branch_id AND a.user_id = ?
            WHERE t.record_stage = 'ISSUED' AND p.photo_category = 'OVERALL_CONDITION'";
        $params[] = $userId;
    }

    if ($canIntake && ($category === '' || $category === 'SIGNED_FORM')) {
        $branches[] = "SELECT 'SIGNED_FORM' AS evidence_category,
                t.ticket_id AS sort_id,
                t.ticket_id AS ticket_id,
                0 AS ticket_device_id,
                0 AS child_sequence,
                0 AS stock_evidence_id,
                t.accountable_branch_id AS branch_id,
                b.branch_name AS branch_name,
                t.ticket_code AS primary_ref,
                COALESCE(t.terms_version, 'Signed terms') AS secondary_ref,
                c.full_name AS subject_name,
                CONCAT('Signed intake form (', COALESCE(t.terms_version, 'terms'), ')') AS file_label,
                t.terms_signature_path AS stored_name,
                '' AS mime_type,
                0 AS file_bytes,
                '' AS expected_sha256,
                COALESCE(t.terms_signed_at, t.issued_at) AS recorded_at
            FROM repair_tickets t
            JOIN customers c ON c.customer_id = t.customer_id
            JOIN branches b ON b.branch_id = t.accountable_branch_id AND b.is_active = 1
            JOIN user_branch_assignments a ON a.branch_id = b.branch_id AND a.user_id = ?
            WHERE t.record_stage = 'ISSUED'
              AND t.terms_signature_path IS NOT NULL
              AND t.terms_signature_path <> ''";
        $params[] = $userId;
    }

    if ($canStock && ($category === '' || $category === 'STOCK_EVIDENCE')) {
        $branches[] = "SELECT 'STOCK_EVIDENCE' AS evidence_category,
                e.evidence_id AS sort_id,
                0 AS ticket_id,
                0 AS ticket_device_id,
                0 AS child_sequence,
                e.evidence_id AS stock_evidence_id,
                CASE
                    WHEN EXISTS (
                        SELECT 1 FROM user_branch_assignments af
                        JOIN branches bf ON bf.branch_id = af.branch_id AND bf.is_active = 1
                        WHERE af.user_id = ? AND af.branch_id = tr.from_branch_id
                    ) THEN tr.from_branch_id
                    ELSE tr.to_branch_id
                END AS branch_id,
                CONCAT(fb.branch_name, ' -> ', tb.branch_name) AS branch_name,
                tr.transfer_code AS primary_ref,
                CASE
                    WHEN e.loss_case_id IS NOT NULL THEN CONCAT('Loss case #', e.loss_case_id)
                    ELSE CONCAT('Recovery #', e.recovery_id)
                END AS secondary_ref,
                COALESCE(lc.evidence_reference, rc.evidence_reference, '') AS subject_name,
                e.original_filename AS file_label,
                e.stored_name AS stored_name,
                e.mime_type AS mime_type,
                e.file_bytes AS file_bytes,
                e.sha256 AS expected_sha256,
                e.uploaded_at AS recorded_at
            FROM stock_transfer_evidence e
            LEFT JOIN stock_transfer_loss_cases lc ON lc.loss_case_id = e.loss_case_id
            LEFT JOIN stock_transfer_recoveries rc ON rc.recovery_id = e.recovery_id
            LEFT JOIN stock_transfer_loss_cases rlc ON rlc.loss_case_id = rc.loss_case_id
            JOIN inventory_transfer_items ti
                ON ti.inventory_transfer_item_id = COALESCE(lc.inventory_transfer_item_id, rlc.inventory_transfer_item_id)
            JOIN inventory_transfers tr ON tr.inventory_transfer_id = ti.inventory_transfer_id
            JOIN branches fb ON fb.branch_id = tr.from_branch_id
            JOIN branches tb ON tb.branch_id = tr.to_branch_id
            WHERE EXISTS (
                SELECT 1 FROM user_branch_assignments a
                JOIN branches ab ON ab.branch_id = a.branch_id AND ab.is_active = 1
                WHERE a.user_id = ? AND a.branch_id IN (tr.from_branch_id, tr.to_branch_id)
            )";
        $params[] = $userId;
        $params[] = $userId;
    }

    if (!$branches) {
        return [
            'rows' => [],
            'total' => 0,
            'page' => 1,
            'pages' => 1,
            'from' => 0,
            'to' => 0,
            'allowed_categories' => [],
        ];
    }

    $sql = 'SELECT * FROM (' . implode(' UNION ALL ', $branches) . ") AS evidence_items
        WHERE (
            primary_ref LIKE ? ESCAPE '!'
            OR secondary_ref LIKE ? ESCAPE '!'
            OR subject_name LIKE ? ESCAPE '!'
            OR file_label LIKE ? ESCAPE '!'
            OR branch_name LIKE ? ESCAPE '!'
        )";
    $params = [...$params, $term, $term, $term, $term, $term];

    $page = dashboardPage(
        $pdo,
        $sql,
        $params,
        'recorded_at DESC, sort_id DESC',
        requestText($input, 'page', '1'),
    );

    foreach ($page['rows'] as &$row) {
        $cat = (string) $row['evidence_category'];
        $row['category_label'] = consoleEvidenceCategoryLabel($cat);
        if ($cat === 'CONDITION_PHOTO') {
            $meta = intakeEvidenceInspectStored(
                (string) $row['stored_name'],
                (string) $row['expected_sha256'],
                (int) $row['file_bytes'],
                (string) $row['mime_type'],
            );
            $kind = 'photo_' . max(1, (int) $row['child_sequence']);
            $row['file_verified'] = $meta !== null;
            $row['file_state_label'] = $meta !== null
                ? 'Verified (' . ($meta['mime'] === 'image/png' ? 'PNG' : 'JPEG') . ' · ' . intakeFormatBytes((int) $meta['bytes']) . ')'
                : 'File missing or checksum mismatch';
            $row['view_url'] = $meta !== null
                ? 'intake_evidence.php?ticket=' . (int) $row['ticket_id'] . '&kind=' . $kind
                : '';
            $row['download_url'] = $meta !== null
                ? 'intake_evidence.php?ticket=' . (int) $row['ticket_id'] . '&kind=' . $kind . '&download=1'
                : '';
            $row['parent_url'] = 'ticket.php?id=' . (int) $row['ticket_id'];
            $row['parent_label'] = 'Open receipt';
        } elseif ($cat === 'SIGNED_FORM') {
            $meta = intakeEvidenceInspectStored((string) $row['stored_name']);
            $row['file_verified'] = $meta !== null;
            $row['file_state_label'] = $meta !== null
                ? 'Verified (' . ($meta['mime'] === 'image/png' ? 'PNG' : 'JPEG') . ' · ' . intakeFormatBytes((int) $meta['bytes']) . ')'
                : 'File missing or unreadable';
            $row['view_url'] = $meta !== null
                ? 'intake_evidence.php?ticket=' . (int) $row['ticket_id'] . '&kind=signed_form'
                : '';
            $row['download_url'] = $meta !== null
                ? 'intake_evidence.php?ticket=' . (int) $row['ticket_id'] . '&kind=signed_form&download=1'
                : '';
            $row['parent_url'] = 'ticket.php?id=' . (int) $row['ticket_id'];
            $row['parent_label'] = 'Open receipt';
        } else {
            $meta = consoleInspectStockEvidenceFile(
                (string) $row['stored_name'],
                (string) $row['expected_sha256'],
                (int) $row['file_bytes'],
                (string) $row['mime_type'],
            );
            $typeTag = match ((string) $row['mime_type']) {
                'application/pdf' => 'PDF',
                'image/png' => 'PNG',
                default => 'JPEG',
            };
            $row['file_verified'] = $meta !== null;
            $row['file_state_label'] = $meta !== null
                ? 'Verified (' . $typeTag . ' · ' . intakeFormatBytes((int) $meta['bytes']) . ')'
                : 'File missing or checksum mismatch';
            $row['view_url'] = '';
            $row['download_url'] = $meta !== null
                ? 'stock_evidence.php?id=' . (int) $row['stock_evidence_id']
                : '';
            $row['parent_url'] = 'parts_transfers.php?branch=' . (int) $row['branch_id'];
            $row['parent_label'] = 'Open transfer';
        }
    }
    unset($row);

    $allowedCategories = [];
    if ($canIntake) {
        $allowedCategories['CONDITION_PHOTO'] = 'Condition photo';
        $allowedCategories['SIGNED_FORM'] = 'Signed intake form';
    }
    if ($canStock) {
        $allowedCategories['STOCK_EVIDENCE'] = 'Stock loss / recovery';
    }
    $page['allowed_categories'] = $allowedCategories;

    return $page;
}
