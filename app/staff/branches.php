<?php
declare(strict_types=1);
require_once __DIR__ . '/../web.php';
require_once __DIR__ . '/../authorization/policy.php';
require_once __DIR__ . '/repository.php';

function branchRequireGovernance(PDO $pdo, int $actorId, bool $lock = false): void
{
    $query = $pdo->prepare(
        'SELECT role FROM users WHERE user_id=? AND is_active=1' . ($lock ? ' FOR UPDATE' : ''),
    );
    $query->execute([$actorId]);
    $role = (string) ($query->fetchColumn() ?: '');
    if (!rtRoleHasCapability($role, 'platform.branches.manage')) {
        throw new DomainException('An active Super Admin is required for global branch governance.');
    }
}

function branchReadValues(array $input): array
{
    return [
        'branch_code' => strtoupper(trim(requestText($input, 'branch_code'))),
        'branch_name' => trim(requestText($input, 'branch_name')),
        'address' => trim(requestText($input, 'address')),
        'phone' => trim(requestText($input, 'phone')),
        'email' => strtolower(trim(requestText($input, 'email'))),
        'latitude' => trim(requestText($input, 'latitude')),
        'longitude' => trim(requestText($input, 'longitude')),
    ];
}

function branchValidate(PDO $pdo, array $values, int $editingId = 0): array
{
    $errors = [];
    if (!preg_match('/^[A-Z0-9][A-Z0-9-]{1,19}$/D', $values['branch_code'])) {
        $errors['branch_code'] = 'Use 2–20 letters, numbers or hyphens for the branch code.';
    }
    if (
        $values['branch_name'] === '' ||
        !mb_check_encoding($values['branch_name'], 'UTF-8') ||
        mb_strlen($values['branch_name']) > 120 ||
        preg_match('/[\x00-\x1F\x7F]/', $values['branch_name'])
    ) {
        $errors['branch_name'] = 'Enter a branch name of up to 120 readable characters.';
    }
    foreach (['address' => 1000, 'phone' => 40] as $field => $limit) {
        if (mb_strlen($values[$field]) > $limit || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $values[$field])) {
            $errors[$field] = 'This field is too long or contains unsupported characters.';
        }
    }
    if ($values['email'] !== '' && (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 190)) {
        $errors['email'] = 'Enter a valid branch email address or leave it blank.';
    }
    $hasLatitude = $values['latitude'] !== '';
    $hasLongitude = $values['longitude'] !== '';
    if ($hasLatitude !== $hasLongitude) {
        $errors['coordinates'] = 'Enter both latitude and longitude, or leave both blank.';
    } elseif ($hasLatitude) {
        if (!is_numeric($values['latitude']) || !is_numeric($values['longitude'])) {
            $errors['coordinates'] = 'Coordinates must be valid decimal numbers.';
        } else {
            $latitude = (float)$values['latitude'];
            $longitude = (float)$values['longitude'];
            if (!is_finite($latitude) || !is_finite($longitude) || $latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
                $errors['coordinates'] = 'Latitude must be -90 to 90 and longitude -180 to 180.';
            } else {
                $values['latitude'] = number_format($latitude, 7, '.', '');
                $values['longitude'] = number_format($longitude, 7, '.', '');
            }
        }
    }
    $query = $pdo->prepare('SELECT branch_id FROM branches WHERE branch_code=? AND branch_id<>? LIMIT 1');
    $query->execute([$values['branch_code'], $editingId]);
    if ($query->fetchColumn()) {
        $errors['branch_code'] = 'That branch code is already in use.';
    }
    return $errors;
}

function branchList(PDO $pdo, int $actorId): array
{
    branchRequireGovernance($pdo, $actorId);
    return $pdo->query(
        'SELECT b.branch_id,b.branch_code,b.branch_name,b.address,b.phone,b.email,b.latitude,b.longitude,b.is_active,b.updated_at,
         (SELECT COUNT(*) FROM user_branch_assignments a JOIN users u ON u.user_id=a.user_id
          WHERE a.branch_id=b.branch_id AND u.is_active=1) AS active_staff,
         (SELECT COUNT(*) FROM repair_tickets t WHERE t.accountable_branch_id=b.branch_id
          AND t.record_stage=\'ISSUED\' AND t.case_state=\'OPEN\') AS open_tickets
         FROM branches b ORDER BY b.branch_name,b.branch_id'
    )->fetchAll();
}

function branchLoad(PDO $pdo, int $branchId, int $actorId): array
{
    branchRequireGovernance($pdo, $actorId);
    $query = $pdo->prepare('SELECT branch_id,branch_code,branch_name,address,phone,email,latitude,longitude,is_active,updated_at FROM branches WHERE branch_id=?');
    $query->execute([$branchId]);
    $branch = $query->fetch();
    if (!$branch) {
        throw new DomainException('That branch no longer exists.');
    }
    return $branch;
}

function branchVersion(array $branch): string
{
    return hash('sha256', json_encode([
        $branch['branch_code'],
        $branch['branch_name'],
        $branch['address'],
        $branch['phone'],
        $branch['email'],
        $branch['latitude'],
        $branch['longitude'],
        (int)$branch['is_active'],
    ], JSON_THROW_ON_ERROR));
}

function branchSave(PDO $pdo, int $adminId, int $branchId, string $version, array $values): void
{
    if ($branchId <= 0) {
        throw new DomainException('New branches must be created together with an initial Branch Manager.');
    }
    $pdo->beginTransaction();
    try {
        branchRequireGovernance($pdo, $adminId, true);
        $errors = branchValidate($pdo, $values, $branchId);
        if ($errors) {
            throw new DomainException(implode(' ', $errors));
        }
        if ($branchId) {
            $lock = $pdo->prepare('SELECT branch_code,branch_name,address,phone,email,latitude,longitude,is_active,updated_at FROM branches WHERE branch_id=? FOR UPDATE');
            $lock->execute([$branchId]);
            $current = $lock->fetch();
            if (!$current || !hash_equals(branchVersion($current), $version)) {
                throw new DomainException('This branch changed after you opened it. Reload before saving.');
            }
            $save = $pdo->prepare('UPDATE branches SET branch_code=?,branch_name=?,address=?,phone=?,email=?,latitude=?,longitude=? WHERE branch_id=?');
            $save->execute([$values['branch_code'],$values['branch_name'],$values['address'] ?: null,$values['phone'] ?: null,$values['email'] ?: null,$values['latitude'] !== '' ? $values['latitude'] : null,$values['longitude'] !== '' ? $values['longitude'] : null,$branchId]);
            $action = 'BRANCH_UPDATED';
        } else {
            $save = $pdo->prepare('INSERT INTO branches (branch_code,branch_name,address,phone,email,latitude,longitude) VALUES (?,?,?,?,?,?,?)');
            $save->execute([$values['branch_code'],$values['branch_name'],$values['address'] ?: null,$values['phone'] ?: null,$values['email'] ?: null,$values['latitude'] !== '' ? $values['latitude'] : null,$values['longitude'] !== '' ? $values['longitude'] : null]);
            $branchId = (int) $pdo->lastInsertId();
            $action = 'BRANCH_CREATED';
        }
        $audit = $pdo->prepare(
            "INSERT INTO audit_events (actor_type,actor_user_id,entity_type,entity_id,action,after_data,created_at)
             VALUES ('USER',?,'branch',?,?,?,UTC_TIMESTAMP())"
        );
        $audit->execute([$adminId,$branchId,$action,json_encode($values,JSON_THROW_ON_ERROR)]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($error instanceof PDOException && (int)($error->errorInfo[1] ?? 0) === 1062) {
            throw new DomainException('That branch code is already in use.');
        }
        throw $error;
    }
}

function branchCreateWithManager(PDO $pdo, int $adminId, array $values, array $manager): array
{
    $pdo->beginTransaction();
    try {
        branchRequireGovernance($pdo, $adminId, true);
        $errors = branchValidate($pdo, $values);
        if ($errors) {
            throw new DomainException(implode(' ', $errors));
        }
        $branchInsert = $pdo->prepare(
            'INSERT INTO branches (branch_code,branch_name,address,phone,email,latitude,longitude) VALUES (?,?,?,?,?,?,?)'
        );
        $branchInsert->execute([
            $values['branch_code'], $values['branch_name'],
            $values['address'] ?: null, $values['phone'] ?: null,
            $values['email'] ?: null,
            $values['latitude'] !== '' ? $values['latitude'] : null,
            $values['longitude'] !== '' ? $values['longitude'] : null,
        ]);
        $branchId = (int) $pdo->lastInsertId();
        $managerValues = [
            'full_name' => trim((string) ($manager['full_name'] ?? '')),
            'email' => strtolower(trim((string) ($manager['email'] ?? ''))),
            'role' => 'BRANCH_MANAGER',
            'branches' => [$branchId],
            'default_branch' => (string) $branchId,
        ];
        $managerErrors = staffValidate($pdo, $managerValues, $adminId);
        if ($managerErrors) {
            throw new DomainException('Branch Manager: ' . implode(' ', $managerErrors));
        }
        $insert = $pdo->prepare(
            'INSERT INTO users (full_name,email,password_hash,role,is_active) VALUES (?,?,?,?,0)'
        );
        $insert->execute([
            $managerValues['full_name'],
            $managerValues['email'],
            password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT),
            'BRANCH_MANAGER',
        ]);
        $managerId = (int) $pdo->lastInsertId();
        staffWriteBranches($pdo, $managerId, $managerValues);
        $token = staffIssueActivation($pdo, $managerId);
        staffAudit($pdo, $adminId, $managerId, 'BRANCH_MANAGER_APPOINTED', [
            'branch_id' => $branchId,
            'role' => 'BRANCH_MANAGER',
        ]);
        $audit = $pdo->prepare(
            "INSERT INTO audit_events (actor_type,actor_user_id,entity_type,entity_id,action,after_data,created_at)
             VALUES ('USER',?,'branch',?,'BRANCH_CREATED',?,UTC_TIMESTAMP())"
        );
        $audit->execute([
            $adminId,
            $branchId,
            json_encode([
                'branch' => $values,
                'initial_manager_user_id' => $managerId,
                'initial_manager_email' => $managerValues['email'],
            ], JSON_THROW_ON_ERROR),
        ]);
        $pdo->commit();
        return ['branch_id' => $branchId, 'manager_user_id' => $managerId, 'token' => $token];
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($error instanceof PDOException && (int) ($error->errorInfo[1] ?? 0) === 1062) {
            throw new DomainException('The branch code or manager email is already in use.');
        }
        throw $error;
    }
}

function branchSetActive(PDO $pdo, int $adminId, int $branchId, string $version, bool $active): void
{
    $pdo->beginTransaction();
    try {
        branchRequireGovernance($pdo, $adminId, true);
        $lock = $pdo->prepare('SELECT branch_code,branch_name,address,phone,email,latitude,longitude,is_active,updated_at FROM branches WHERE branch_id=? FOR UPDATE');
        $lock->execute([$branchId]);
        $current = $lock->fetch();
        if (!$current || !hash_equals(branchVersion($current), $version)) {
            throw new DomainException('This branch changed after you opened it. Reload before saving.');
        }
        if (!$active) {
            $open = $pdo->prepare("SELECT COUNT(*) FROM repair_tickets WHERE accountable_branch_id=? AND record_stage='ISSUED' AND case_state='OPEN'");
            $open->execute([$branchId]);
            if ((int)$open->fetchColumn() > 0) {
                throw new DomainException('This branch still has open repair tickets. Complete or transfer them before deactivation.');
            }
            $staff = $pdo->prepare(
                "SELECT COUNT(*) FROM user_branch_assignments a
                 JOIN users u ON u.user_id=a.user_id
                 WHERE a.branch_id=? AND u.is_active=1 AND u.role NOT IN ('ADMIN','SUPER_ADMIN')",
            );
            $staff->execute([$branchId]);
            if ((int)$staff->fetchColumn() > 0) {
                throw new DomainException('This branch still has active staff assignments. Reassign or deactivate those accounts first.');
            }
        }
        $pdo->prepare('UPDATE branches SET is_active=? WHERE branch_id=?')->execute([$active ? 1 : 0,$branchId]);
        $audit = $pdo->prepare(
            "INSERT INTO audit_events (actor_type,actor_user_id,entity_type,entity_id,action,after_data,created_at)
             VALUES ('USER',?,'branch',?,?,?,UTC_TIMESTAMP())"
        );
        $audit->execute([$adminId,$branchId,$active ? 'BRANCH_REACTIVATED' : 'BRANCH_DEACTIVATED',json_encode(['is_active'=>$active],JSON_THROW_ON_ERROR)]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}
