<?php
declare(strict_types=1);

require_once __DIR__ . '/../web.php';
require_once __DIR__ . '/../authorization/policy.php';
require_once __DIR__ . '/../intake/rules.php';

/**
 * Commercial foundations service: shop_settings, intake_terms_versions, and device_catalog.
 * All mutations require an active Super Admin holding platform.settings.manage.
 */
function shopSettingDefinitions(): array
{
    return [
        'shop_name' => [
            'label' => 'Shop display name',
            'default' => 'RepairTrack',
            'max' => 120,
            'help' => 'Shown on printable customer receipts and shop references.',
        ],
        'shop_tagline' => [
            'label' => 'Shop tagline (optional)',
            'default' => '',
            'max' => 160,
            'help' => 'Short subtitle printed under your shop name on receipts.',
        ],
        'support_email' => [
            'label' => 'Support email (optional)',
            'default' => '',
            'max' => 190,
            'help' => 'Public customer support email printed on receipts.',
        ],
        'support_phone' => [
            'label' => 'Support phone (optional)',
            'default' => '',
            'max' => 40,
            'help' => 'Public customer support hotline printed on receipts.',
        ],
        'currency_code' => [
            'label' => 'Default currency',
            'default' => 'PHP',
            'options' => ['PHP', 'USD', 'EUR', 'GBP', 'SGD', 'AUD', 'JPY', 'CAD'],
            'help' => 'Standard billing and estimate currency label.',
        ],
        'display_timezone' => [
            'label' => 'Display timezone',
            'default' => 'Asia/Manila',
            'help' => 'IANA timezone identifier used for shop reporting and receipts.',
        ],
        'quote_expiry_days' => [
            'label' => 'Default estimate validity (days)',
            'default' => '7',
            'min' => 1,
            'max' => 90,
            'help' => 'Number of days a shared customer estimate remains valid (1–90).',
        ],
        'receipt_footer' => [
            'label' => 'Printable receipt footer note (optional)',
            'default' => '',
            'max' => 500,
            'help' => 'Displayed at the bottom of printed customer intake receipts.',
        ],
    ];
}

function settingsRequireManager(PDO $pdo, int $actorUserId): array
{
    if ($actorUserId < 1) {
        throw new DomainException('An active Super Admin account is required to manage shop settings.');
    }
    $query = $pdo->prepare('SELECT user_id, full_name, role, is_active FROM users WHERE user_id = ? LIMIT 1');
    $query->execute([$actorUserId]);
    $actor = $query->fetch();
    if (
        !$actor ||
        !(int) $actor['is_active'] ||
        !rtRoleHasCapability((string) $actor['role'], 'platform.settings.manage')
    ) {
        throw new DomainException('Only an active Super Admin can modify platform shop settings.');
    }
    return $actor;
}

function settingsRecordAudit(
    PDO $pdo,
    int $actorUserId,
    string $entityType,
    int $entityId,
    string $action,
    ?array $before,
    ?array $after
): void {
    $stmt = $pdo->prepare(
        "INSERT INTO audit_events
            (actor_type, actor_user_id, entity_type, entity_id, action, before_data, after_data, created_at)
         VALUES ('USER', ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())",
    );
    $stmt->execute([
        $actorUserId,
        $entityType,
        $entityId,
        $action,
        $before !== null ? json_encode($before, JSON_THROW_ON_ERROR) : null,
        $after !== null ? json_encode($after, JSON_THROW_ON_ERROR) : null,
    ]);
}

function shopSettingsLoad(PDO $pdo): array
{
    $values = [];
    foreach (shopSettingDefinitions() as $key => $meta) {
        $values[$key] = (string) $meta['default'];
    }
    try {
        $rows = $pdo->query('SELECT setting_key, setting_value FROM shop_settings')->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $key = (string) ($row['setting_key'] ?? '');
            if (array_key_exists($key, $values)) {
                $values[$key] = (string) ($row['setting_value'] ?? '');
            }
        }
    } catch (PDOException) {
        // Fall back cleanly to defaults if queried during pre-migration bootstrap.
    }
    return $values;
}

function shopSettingValue(PDO $pdo, string $key, string $fallback = ''): string
{
    $settings = shopSettingsLoad($pdo);
    $value = trim((string) ($settings[$key] ?? ''));
    return $value !== '' ? $value : $fallback;
}

function shopQuoteExpiryDays(PDO $pdo): int
{
    $raw = shopSettingValue($pdo, 'quote_expiry_days', '7');
    if (!ctype_digit($raw)) {
        return 7;
    }
    $days = (int) $raw;
    return ($days >= 1 && $days <= 90) ? $days : 7;
}

function shopSettingsValidate(array $input): array
{
    $defs = shopSettingDefinitions();
    $clean = [];
    $errors = [];

    $shopName = trim((string) ($input['shop_name'] ?? ''));
    if (mb_strlen($shopName) < 2 || mb_strlen($shopName) > 120) {
        $errors['shop_name'] = 'Enter a shop display name between 2 and 120 characters.';
    }
    $clean['shop_name'] = $shopName;

    $tagline = trim((string) ($input['shop_tagline'] ?? ''));
    if (mb_strlen($tagline) > 160) {
        $errors['shop_tagline'] = 'Shop tagline must be 160 characters or fewer.';
    }
    $clean['shop_tagline'] = $tagline;

    $supportEmail = strtolower(trim((string) ($input['support_email'] ?? '')));
    if ($supportEmail !== '' && (!filter_var($supportEmail, FILTER_VALIDATE_EMAIL) || strlen($supportEmail) > 190)) {
        $errors['support_email'] = 'Enter a valid support email address, or leave it blank.';
    }
    $clean['support_email'] = $supportEmail;

    $supportPhone = trim((string) ($input['support_phone'] ?? ''));
    if (mb_strlen($supportPhone) > 40 || ($supportPhone !== '' && !preg_match('/^[+0-9() .-]{5,40}$/', $supportPhone))) {
        $errors['support_phone'] = 'Enter a valid phone number (digits, spaces, +, -, parentheses), or leave it blank.';
    }
    $clean['support_phone'] = $supportPhone;

    $currency = strtoupper(trim((string) ($input['currency_code'] ?? 'PHP')));
    if (!in_array($currency, $defs['currency_code']['options'], true)) {
        $errors['currency_code'] = 'Choose a supported currency code.';
    }
    $clean['currency_code'] = $currency;

    $tz = trim((string) ($input['display_timezone'] ?? 'Asia/Manila'));
    if ($tz === '' || !in_array($tz, DateTimeZone::listIdentifiers(), true)) {
        $errors['display_timezone'] = 'Enter a valid IANA timezone (for example: Asia/Manila or UTC).';
    }
    $clean['display_timezone'] = $tz;

    $expiryRaw = trim((string) ($input['quote_expiry_days'] ?? '7'));
    if (!ctype_digit($expiryRaw) || (int) $expiryRaw < 1 || (int) $expiryRaw > 90) {
        $errors['quote_expiry_days'] = 'Estimate validity must be a whole number between 1 and 90 days.';
    }
    $clean['quote_expiry_days'] = $expiryRaw;

    $footer = trim(str_replace(["\r\n", "\r"], "\n", (string) ($input['receipt_footer'] ?? '')));
    if (mb_strlen($footer) > 500) {
        $errors['receipt_footer'] = 'Receipt footer note must be 500 characters or fewer.';
    }
    $clean['receipt_footer'] = $footer;

    return [$clean, $errors];
}

function shopSettingsSave(PDO $pdo, int $actorUserId, array $input): array
{
    settingsRequireManager($pdo, $actorUserId);
    [$clean, $errors] = shopSettingsValidate($input);
    if ($errors !== []) {
        throw new DomainException(reset($errors));
    }

    $before = shopSettingsLoad($pdo);
    $changedKeys = [];
    foreach ($clean as $key => $val) {
        if (($before[$key] ?? '') !== $val) {
            $changedKeys[] = $key;
        }
    }

    $startedTx = !$pdo->inTransaction();
    if ($startedTx) {
        $pdo->beginTransaction();
    }
    try {
        $upsert = $pdo->prepare(
            'INSERT INTO shop_settings (setting_key, setting_value, updated_by_user_id, updated_at)
             VALUES (?, ?, ?, UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE
               setting_value = VALUES(setting_value),
               updated_by_user_id = VALUES(updated_by_user_id),
               updated_at = UTC_TIMESTAMP()',
        );
        foreach ($clean as $key => $val) {
            $upsert->execute([$key, $val, $actorUserId]);
        }
        if ($changedKeys !== []) {
            settingsRecordAudit(
                $pdo,
                $actorUserId,
                'shop_settings',
                1,
                'SHOP_SETTINGS_UPDATED',
                ['changed_keys' => $changedKeys],
                ['changed_keys' => $changedKeys, 'currency_code' => $clean['currency_code'], 'quote_expiry_days' => (int) $clean['quote_expiry_days']],
            );
        }
        if ($startedTx) {
            $pdo->commit();
        }
    } catch (Throwable $error) {
        if ($startedTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }

    return $clean;
}

function termsList(PDO $pdo): array
{
    $sql = 'SELECT v.terms_version_id, v.version_code, v.title, v.body_text, v.body_sha256,
                   v.is_active, v.published_at, u.full_name AS publisher_name,
                   (SELECT COUNT(*) FROM repair_tickets t WHERE t.terms_version_id = v.terms_version_id) AS ticket_count
            FROM intake_terms_versions v
            LEFT JOIN users u ON u.user_id = v.published_by_user_id
            ORDER BY v.is_active DESC, v.published_at DESC, v.terms_version_id DESC';
    return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

function termsPublish(PDO $pdo, int $actorUserId, array $input): int
{
    settingsRequireManager($pdo, $actorUserId);

    $code = trim((string) ($input['version_code'] ?? ''));
    $title = trim((string) ($input['title'] ?? ''));
    $body = trim(str_replace(["\r\n", "\r"], "\n", (string) ($input['body_text'] ?? '')));
    $makeActive = ((string) ($input['make_active'] ?? '1')) === '1';

    if ($code === '' || !preg_match('/^[A-Za-z0-9][A-Za-z0-9._ -]{1,39}$/', $code)) {
        throw new DomainException('Enter a terms version code (2–40 characters using letters, digits, dots, spaces, or dashes).');
    }
    if (mb_strlen($title) < 3 || mb_strlen($title) > 160) {
        throw new DomainException('Enter a descriptive terms title between 3 and 160 characters.');
    }
    if (mb_strlen($body) < 20 || mb_strlen($body) > 20000) {
        throw new DomainException('Terms body text must be between 20 and 20,000 characters.');
    }

    $sha256 = hash('sha256', $body);
    $startedTx = !$pdo->inTransaction();
    if ($startedTx) {
        $pdo->beginTransaction();
    }
    try {
        $dup = $pdo->prepare('SELECT terms_version_id FROM intake_terms_versions WHERE version_code = ? LIMIT 1');
        $dup->execute([$code]);
        if ($dup->fetchColumn() !== false) {
            throw new DomainException('A terms version with that code already exists. Publish a new version code instead of editing published legal text.');
        }

        $hasActive = (int) $pdo->query('SELECT COUNT(*) FROM intake_terms_versions WHERE is_active = 1')->fetchColumn() > 0;
        $activateNow = $makeActive || !$hasActive;
        if ($activateNow) {
            $pdo->exec('UPDATE intake_terms_versions SET is_active = 0 WHERE is_active = 1');
        }

        $insert = $pdo->prepare(
            'INSERT INTO intake_terms_versions
                (version_code, title, body_text, body_sha256, is_active, published_by_user_id, published_at)
             VALUES (?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())',
        );
        $insert->execute([$code, $title, $body, $sha256, $activateNow ? 1 : 0, $actorUserId]);
        $versionId = (int) $pdo->lastInsertId();

        settingsRecordAudit(
            $pdo,
            $actorUserId,
            'intake_terms_version',
            $versionId,
            'INTAKE_TERMS_PUBLISHED',
            null,
            ['version_code' => $code, 'title' => $title, 'body_sha256' => $sha256, 'is_active' => $activateNow],
        );

        if ($startedTx) {
            $pdo->commit();
        }
        return $versionId;
    } catch (Throwable $error) {
        if ($startedTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function termsActivate(PDO $pdo, int $actorUserId, int $termsVersionId): void
{
    settingsRequireManager($pdo, $actorUserId);
    if ($termsVersionId < 1) {
        throw new DomainException('Select a valid terms version.');
    }

    $startedTx = !$pdo->inTransaction();
    if ($startedTx) {
        $pdo->beginTransaction();
    }
    try {
        $find = $pdo->prepare(
            'SELECT terms_version_id, version_code, is_active
             FROM intake_terms_versions
             WHERE terms_version_id = ?
             FOR UPDATE',
        );
        $find->execute([$termsVersionId]);
        $row = $find->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new DomainException('Selected terms version could not be found.');
        }
        if ((int) $row['is_active'] === 1) {
            if ($startedTx) {
                $pdo->commit();
            }
            return;
        }
        $pdo->exec('UPDATE intake_terms_versions SET is_active = 0 WHERE is_active = 1');
        $pdo->prepare('UPDATE intake_terms_versions SET is_active = 1 WHERE terms_version_id = ?')
            ->execute([$termsVersionId]);

        settingsRecordAudit(
            $pdo,
            $actorUserId,
            'intake_terms_version',
            $termsVersionId,
            'INTAKE_TERMS_ACTIVATED',
            ['is_active' => false],
            ['version_code' => (string) $row['version_code'], 'is_active' => true],
        );

        if ($startedTx) {
            $pdo->commit();
        }
    } catch (Throwable $error) {
        if ($startedTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function deviceCatalogList(
    PDO $pdo,
    string $search = '',
    string $typeFilter = '',
    string $stateFilter = 'all',
    int $page = 1,
    int $perPage = 15
): array {
    $search = trim($search);
    $typeFilter = trim($typeFilter);
    $stateFilter = in_array($stateFilter, ['all', 'active', 'inactive'], true) ? $stateFilter : 'all';
    $perPage = max(5, min(50, $perPage));

    $where = [];
    $params = [];
    if ($search !== '') {
        $like = likePattern($search);
        $where[] = "(LOWER(device_type) LIKE ? ESCAPE '!' OR LOWER(make) LIKE ? ESCAPE '!' OR LOWER(model) LIKE ? ESCAPE '!')";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
    if ($typeFilter !== '') {
        $where[] = 'device_type = ?';
        $params[] = $typeFilter;
    }
    if ($stateFilter === 'active') {
        $where[] = 'is_active = 1';
    } elseif ($stateFilter === 'inactive') {
        $where[] = 'is_active = 0';
    }
    $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM device_catalog' . $whereSql);
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();
    $pages = max(1, (int) ceil($total / $perPage));
    $page = max(1, min($page, $pages));
    $offset = ($page - 1) * $perPage;

    $listStmt = $pdo->prepare(
        'SELECT catalog_id, device_type, make, model, is_active, updated_at
         FROM device_catalog' . $whereSql . '
         ORDER BY is_active DESC, device_type ASC, make ASC, model ASC
         LIMIT ' . $perPage . ' OFFSET ' . $offset,
    );
    $listStmt->execute($params);
    $rows = $listStmt->fetchAll(PDO::FETCH_ASSOC);

    $types = $pdo->query(
        'SELECT DISTINCT device_type FROM device_catalog ORDER BY device_type ASC',
    )->fetchAll(PDO::FETCH_COLUMN);

    return [
        'rows' => $rows,
        'total' => $total,
        'page' => $page,
        'pages' => $pages,
        'types' => $types,
    ];
}

function deviceCatalogAdd(PDO $pdo, int $actorUserId, array $input): int
{
    settingsRequireManager($pdo, $actorUserId);

    $deviceType = trim((string) ($input['device_type'] ?? ''));
    if ($deviceType === 'Other') {
        $deviceType = trim((string) ($input['device_other'] ?? ''));
    }
    $make = trim((string) ($input['make'] ?? ''));
    $model = trim((string) ($input['model'] ?? ''));

    if (mb_strlen($deviceType) < 2 || mb_strlen($deviceType) > 80) {
        throw new DomainException('Choose a device type (or enter a custom type between 2 and 80 characters).');
    }
    if (mb_strlen($make) < 1 || mb_strlen($make) > 100) {
        throw new DomainException('Enter a device brand / make (1–100 characters).');
    }
    if (mb_strlen($model) < 1 || mb_strlen($model) > 160) {
        throw new DomainException('Enter a device model (1–160 characters).');
    }

    $startedTx = !$pdo->inTransaction();
    if ($startedTx) {
        $pdo->beginTransaction();
    }
    try {
        $dup = $pdo->prepare(
            'SELECT catalog_id, is_active
             FROM device_catalog
             WHERE LOWER(device_type) = LOWER(?)
               AND LOWER(make) = LOWER(?)
               AND LOWER(model) = LOWER(?)
             LIMIT 1',
        );
        $dup->execute([$deviceType, $make, $model]);
        $existing = $dup->fetch(PDO::FETCH_ASSOC);
        if ($existing) {
            throw new DomainException(
                (int) $existing['is_active'] === 1
                    ? 'That device catalog entry already exists and is active.'
                    : 'That device catalog entry already exists (currently inactive). Reactivate it in the list below.',
            );
        }

        $insert = $pdo->prepare(
            'INSERT INTO device_catalog (device_type, make, model, is_active)
             VALUES (?, ?, ?, 1)',
        );
        $insert->execute([$deviceType, $make, $model]);
        $catalogId = (int) $pdo->lastInsertId();

        settingsRecordAudit(
            $pdo,
            $actorUserId,
            'device_catalog',
            $catalogId,
            'DEVICE_CATALOG_ADDED',
            null,
            ['device_type' => $deviceType, 'make' => $make, 'model' => $model],
        );

        if ($startedTx) {
            $pdo->commit();
        }
        return $catalogId;
    } catch (Throwable $error) {
        if ($startedTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function deviceCatalogSetActive(PDO $pdo, int $actorUserId, int $catalogId, bool $active): void
{
    settingsRequireManager($pdo, $actorUserId);
    if ($catalogId < 1) {
        throw new DomainException('Select a valid catalog entry.');
    }

    $startedTx = !$pdo->inTransaction();
    if ($startedTx) {
        $pdo->beginTransaction();
    }
    try {
        $find = $pdo->prepare(
            'SELECT catalog_id, device_type, make, model, is_active
             FROM device_catalog
             WHERE catalog_id = ?
             FOR UPDATE',
        );
        $find->execute([$catalogId]);
        $row = $find->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new DomainException('Device catalog entry could not be found.');
        }
        $target = $active ? 1 : 0;
        if ((int) $row['is_active'] === $target) {
            if ($startedTx) {
                $pdo->commit();
            }
            return;
        }
        $pdo->prepare('UPDATE device_catalog SET is_active = ? WHERE catalog_id = ?')
            ->execute([$target, $catalogId]);

        settingsRecordAudit(
            $pdo,
            $actorUserId,
            'device_catalog',
            $catalogId,
            'DEVICE_CATALOG_STATUS_CHANGED',
            ['is_active' => (int) $row['is_active'] === 1],
            ['device_type' => $row['device_type'], 'make' => $row['make'], 'model' => $row['model'], 'is_active' => $active],
        );

        if ($startedTx) {
            $pdo->commit();
        }
    } catch (Throwable $error) {
        if ($startedTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}
