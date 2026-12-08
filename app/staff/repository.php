<?php
declare(strict_types=1);
require_once __DIR__ . '/../web.php';
require_once __DIR__ . '/../intake/repository.php';
require_once __DIR__ . '/../authorization/policy.php';

function staffRoles(): array
{
    return [
        'BRANCH_MANAGER' => 'Branch Manager (Single branch)',
        'FRONT_DESK' => 'Front Desk (Intake & Cashier)',
        'TECHNICIAN' => 'Technician',
        'COURIER' => 'Courier',
        'VIEWER' => 'Viewer',
    ];
}

function staffActorRole(PDO $pdo, int $actorId): string
{
    $query = $pdo->prepare('SELECT role FROM users WHERE user_id = ? AND is_active = 1 LIMIT 1');
    $query->execute([$actorId]);
    $role = $query->fetchColumn();
    if (!$role || (!rtRoleHasCapability((string) $role, 'platform.staff.oversee') &&
        !rtRoleHasCapability((string) $role, 'branch.staff.manage'))) {
        throw new DomainException('An active Super Admin or Branch Manager must manage staff accounts.');
    }
    return (string) $role;
}

function staffBranches(PDO $pdo, int $actorId): array
{
    $role = staffActorRole($pdo, $actorId);
    if (rtRoleHasCapability($role, 'platform.staff.oversee')) {
        $query = $pdo->prepare(
            'SELECT b.branch_id, b.branch_code, b.branch_name, COALESCE(a.is_default, 0) AS is_default
             FROM branches b
             LEFT JOIN user_branch_assignments a ON a.branch_id = b.branch_id AND a.user_id = ?
             WHERE b.is_active = 1 ORDER BY b.branch_code',
        );
        $query->execute([$actorId]);
        return $query->fetchAll();
    }
    $branches = intakeBranches($pdo, $actorId);
    if (count($branches) !== 1) {
        throw new DomainException('Branch Manager staff access requires exactly one active assigned branch.');
    }
    return $branches;
}

function staffAllowedRoles(PDO $pdo, int $actorId): array
{
    $role = staffActorRole($pdo, $actorId);
    $roles = staffRoles();
    if (!rtRoleHasCapability($role, 'platform.staff.oversee')) {
        unset($roles['BRANCH_MANAGER']);
    }
    return $roles;
}

function staffReadValues(array $input): array
{
    $branches = is_array($input['branches'] ?? null) ? $input['branches'] : [];
    $branches = array_filter(
        $branches,
        static fn($id) => is_string($id) && ctype_digit($id) && (int) $id > 0,
    );
    $branches = array_values(array_unique(array_map('intval', $branches)));
    sort($branches);
    $defaultBranch = requestText($input, 'default_branch');
    if ($defaultBranch === '' && count($branches) === 1) {
        $defaultBranch = (string) $branches[0];
    }
    return [
        'full_name' => trim(requestText($input, 'full_name')),
        'email' => strtolower(trim(requestText($input, 'email'))),
        'role' => requestText($input, 'role'),
        'branches' => $branches,
        'default_branch' => $defaultBranch,
    ];
}

function staffValidate(PDO $pdo, array $values, int $adminId, int $editingId = 0): array
{
    $errors = [];
    if (
        $values['full_name'] === '' ||
        !mb_check_encoding($values['full_name'], 'UTF-8') ||
        mb_strlen($values['full_name']) > 160
    ) {
        $errors['full_name'] = 'Enter a name of up to 160 characters.';
    }
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 190) {
        $errors['email'] = 'Enter a valid email address of up to 190 characters.';
    }
    $actorRole = staffActorRole($pdo, $adminId);
    if (!isset(staffAllowedRoles($pdo, $adminId)[$values['role']])) {
        $errors['role'] = rtRoleHasCapability($actorRole, 'branch.staff.manage')
            ? (in_array($values['role'], ['MANAGER', 'BRANCH_MANAGER'], true)
                ? 'Branch Managers cannot create or promote another Branch Manager.'
                : 'Branch Managers cannot grant platform-level roles.')
            : 'Choose an approved staff role. Super Admin access cannot be granted here.';
    }
    $allowed = array_map('intval', array_column(staffBranches($pdo, $adminId), 'branch_id'));
    if (!$values['branches'] || array_diff($values['branches'], $allowed)) {
        $errors['branches'] =
            'Choose at least one active branch assigned to your account.';
    } elseif (rtCanonicalRole((string) $values['role']) === RT_ROLE_BRANCH_MANAGER &&
        count($values['branches']) !== 1) {
        $errors['branches'] =
            'A Branch Manager can only manage one assigned branch.';
    }
    if (
        !ctype_digit($values['default_branch']) ||
        !in_array((int) $values['default_branch'], $values['branches'], true)
    ) {
        $errors['default_branch'] = 'Choose a home branch from the selected branches.';
    }
    $query = $pdo->prepare('SELECT user_id FROM users WHERE email = ? AND user_id <> ? LIMIT 1');
    $query->execute([$values['email'], $editingId]);
    if ($query->fetchColumn()) {
        $errors['email'] =
            'That email is already in use. Use a different email or find the existing staff account.';
    }
    return $errors;
}

// Super Admin sees all non-platform staff; Branch Managers see only non-manager staff wholly assigned to their branch.
function staffScopeSql(): string
{
    return "u.role NOT IN ('ADMIN','SUPER_ADMIN')
        AND EXISTS (
            SELECT 1 FROM users staff_actor
            WHERE staff_actor.user_id = ? AND staff_actor.is_active = 1
            AND (
                staff_actor.role IN ('ADMIN','SUPER_ADMIN')
                OR (
                    staff_actor.role IN ('MANAGER','BRANCH_MANAGER')
                    AND u.role NOT IN ('MANAGER','BRANCH_MANAGER')
                    AND (
                        SELECT COUNT(*) FROM user_branch_assignments actor_a
                        JOIN branches actor_b ON actor_b.branch_id = actor_a.branch_id
                        WHERE actor_a.user_id = staff_actor.user_id AND actor_b.is_active = 1
                    ) = 1
                    AND EXISTS (
                        SELECT 1 FROM user_branch_assignments target_a
                        WHERE target_a.user_id = u.user_id
                    )
                    AND NOT EXISTS (
                        SELECT 1 FROM user_branch_assignments target_a
                        WHERE target_a.user_id = u.user_id
                        AND NOT EXISTS (
                            SELECT 1 FROM user_branch_assignments actor_a
                            JOIN branches actor_b ON actor_b.branch_id = actor_a.branch_id
                            WHERE actor_a.user_id = staff_actor.user_id
                                AND actor_a.branch_id = target_a.branch_id
                                AND actor_b.is_active = 1
                        )
                    )
                )
            )
        )";
}

function staffLoad(PDO $pdo, int $userId, int $adminId, bool $lock = false): array
{
    $query = $pdo->prepare(
        'SELECT u.user_id, u.full_name, u.email, u.role, u.is_active, u.updated_at FROM users u WHERE u.user_id = ? AND ' .
            staffScopeSql() .
            ($lock ? ' FOR UPDATE' : ''),
    );
    $query->execute([$userId, $adminId]);
    $user = $query->fetch();
    if (!$user) {
        throw new DomainException(
            'This staff account is unavailable or includes branches you do not manage.',
        );
    }
    $assignments = $pdo->prepare(
        'SELECT branch_id, is_default FROM user_branch_assignments WHERE user_id = ? ORDER BY branch_id' .
            ($lock ? ' FOR UPDATE' : ''),
    );
    $assignments->execute([$userId]);
    $user['assignments'] = $assignments->fetchAll();
    return $user;
}

function staffVersion(array $user): string
{
    return hash('sha256', json_encode($user, JSON_THROW_ON_ERROR));
}

function staffList(PDO $pdo, int $adminId, array $input): array
{
    $term = mb_substr(trim(requestText($input, 'q')), 0, 190);
    $role = requestText($input, 'role');
    $status = requestText($input, 'status');
    $where = staffScopeSql() . " AND (u.full_name LIKE ? ESCAPE '!' OR u.email LIKE ? ESCAPE '!')";
    $params = [$adminId, likePattern($term), likePattern($term)];
    $canonicalFilter = rtCanonicalRole($role);
    if ($canonicalFilter !== null && isset(staffRoles()[$canonicalFilter])) {
        if ($canonicalFilter === RT_ROLE_BRANCH_MANAGER) {
            $where .= " AND u.role IN ('BRANCH_MANAGER','MANAGER')";
        } elseif ($canonicalFilter === RT_ROLE_FRONT_DESK) {
            $where .= " AND u.role IN ('FRONT_DESK','INTAKE_AGENT','CASHIER')";
        } else {
            $where .= ' AND u.role = ?';
            $params[] = $canonicalFilter;
        }
    }
    if (in_array($status, ['active', 'inactive'], true)) {
        $where .= ' AND u.is_active = ?';
        $params[] = $status === 'active' ? 1 : 0;
    }
    $count = $pdo->prepare('SELECT COUNT(*) FROM users u WHERE ' . $where);
    $count->execute($params);
    $total = (int) $count->fetchColumn();
    $pages = max(1, (int) ceil($total / 10));
    $rawPage = requestText($input, 'page', '1');
    $page = ctype_digit($rawPage) ? min($pages, max(1, (int) $rawPage)) : 1;
    $offset = ($page - 1) * 10;
    // Fetch branch labels together. Do not run a separate query for every row.
    $query = $pdo->prepare(
        "SELECT u.user_id, u.full_name, u.email, u.role, u.is_active, u.last_login_at,
        (SELECT GROUP_CONCAT(b.branch_code ORDER BY b.branch_code SEPARATOR ', ')
         FROM user_branch_assignments a JOIN branches b ON b.branch_id = a.branch_id WHERE a.user_id = u.user_id) AS branch_codes,
        EXISTS (SELECT 1 FROM password_reset_tokens p WHERE p.user_id = u.user_id AND p.used_at IS NULL AND p.expires_at > UTC_TIMESTAMP()) AS has_pending_link
        FROM users u WHERE " .
            $where .
            ' ORDER BY u.full_name, u.user_id LIMIT 10 OFFSET ' .
            $offset,
    );
    $query->execute($params);
    return [
        'rows' => $query->fetchAll(),
        'total' => $total,
        'page' => $page,
        'pages' => $pages,
        'from' => $total ? $offset + 1 : 0,
        'to' => min($offset + 10, $total),
    ];
}

function staffLockActor(PDO $pdo, int $actorId): void
{
    $query = $pdo->prepare(
        'SELECT role FROM users WHERE user_id = ? AND is_active = 1 FOR UPDATE',
    );
    $query->execute([$actorId]);
    $role = (string) ($query->fetchColumn() ?: '');
    if (!rtRoleHasCapability($role, 'platform.staff.oversee') &&
        !rtRoleHasCapability($role, 'branch.staff.manage')) {
        throw new DomainException('An active Super Admin or Branch Manager must manage staff accounts.');
    }
    // Keep the actor's branch scope stable throughout the write.
    $query = $pdo->prepare(
        'SELECT a.branch_id FROM user_branch_assignments a
         JOIN branches b ON b.branch_id = a.branch_id
         WHERE a.user_id = ? AND b.is_active = 1 FOR UPDATE',
    );
    $query->execute([$actorId]);
    $branches = $query->fetchAll(PDO::FETCH_COLUMN);
    if (rtRoleHasCapability($role, 'branch.staff.manage') && count($branches) !== 1) {
        throw new DomainException('Branch Manager staff access requires exactly one active assigned branch.');
    }
}

function staffWriteBranches(PDO $pdo, int $userId, array $values): void
{
    // Enforce assignment shape even if a future caller skips the form validator.
    $branches = array_values(array_unique(array_map('intval', $values['branches'] ?? [])));
    sort($branches);
    $defaultBranch = (int) ($values['default_branch'] ?? 0);
    if (!$branches || min($branches) < 1 ||
        !in_array($defaultBranch, $branches, true)) {
        throw new DomainException('Choose at least one valid branch and exactly one home branch.');
    }
    if (rtCanonicalRole((string) ($values['role'] ?? '')) === RT_ROLE_BRANCH_MANAGER &&
        count($branches) !== 1) {
        throw new DomainException('A Branch Manager can only be assigned to one branch.');
    }

    $pdo->prepare('DELETE FROM user_branch_assignments WHERE user_id = ?')->execute([$userId]);
    $insert = $pdo->prepare(
        'INSERT INTO user_branch_assignments (user_id, branch_id, is_default) VALUES (?, ?, ?)',
    );
    foreach ($branches as $branchId) {
        $insert->execute([
            $userId,
            $branchId,
            $branchId === $defaultBranch ? 1 : 0,
        ]);
    }
}

function staffAudit(PDO $pdo, int $adminId, int $userId, string $action, array $details): void
{
    $query = $pdo->prepare(
        "INSERT INTO audit_events (actor_type, actor_user_id, entity_type, entity_id, action, after_data, created_at) VALUES ('USER', ?, 'user', ?, ?, ?, UTC_TIMESTAMP())",
    );
    $query->execute([$adminId, $userId, $action, json_encode($details, JSON_THROW_ON_ERROR)]);
}

// Activation tokens have a distinct prefix; the password-reset endpoint accepts
// only 64 hexadecimal characters, so the two token purposes cannot be exchanged.
function staffIssueActivation(PDO $pdo, int $userId): string
{
    $token = 'staff_' . bin2hex(random_bytes(32));
    $pdo->prepare(
        'DELETE FROM password_reset_tokens WHERE user_id = ? AND used_at IS NULL',
    )->execute([$userId]);
    $insert = $pdo->prepare(
        'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at, created_at) VALUES (?, ?, UTC_TIMESTAMP() + INTERVAL 24 HOUR, UTC_TIMESTAMP())',
    );
    $insert->execute([$userId, hash('sha256', $token)]);
    return $token;
}

function staffCreate(PDO $pdo, int $adminId, array $values): array
{
    if (rtRoleHasCapability(staffActorRole($pdo, $adminId), 'platform.staff.oversee')) {
        throw new DomainException('Super Admin cannot create ordinary staff accounts. Appoint a Branch Manager during branch setup.');
    }
    $pdo->beginTransaction();
    try {
        staffLockActor($pdo, $adminId);
        $errors = staffValidate($pdo, $values, $adminId);
        if ($errors) {
            throw new DomainException(implode(' ', $errors));
        }
        // No usable password exists until the staff member activates the account.
        $insert = $pdo->prepare(
            'INSERT INTO users (full_name, email, password_hash, role, is_active) VALUES (?, ?, ?, ?, 0)',
        );
        $insert->execute([
            $values['full_name'],
            $values['email'],
            password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT),
            $values['role'],
        ]);
        $userId = (int) $pdo->lastInsertId();
        staffWriteBranches($pdo, $userId, $values);
        $token = staffIssueActivation($pdo, $userId);
        staffAudit($pdo, $adminId, $userId, 'STAFF_CREATED', $values);
        $pdo->commit();
        return ['user_id' => $userId, 'token' => $token];
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function staffUpdate(PDO $pdo, int $adminId, int $userId, string $version, array $values): void
{
    if (rtRoleHasCapability(staffActorRole($pdo, $adminId), 'platform.staff.oversee')) {
        throw new DomainException('Super Admin has read-only staff oversight. Branch Managers administer their own branch staff.');
    }
    $pdo->beginTransaction();
    try {
        staffLockActor($pdo, $adminId);
        $before = staffLoad($pdo, $userId, $adminId, true);
        if (!hash_equals($version, staffVersion($before))) {
            throw new DomainException('This account changed. Reload it before editing.');
        }
        $errors = staffValidate($pdo, $values, $adminId, $userId);
        if ($errors) {
            throw new DomainException(implode(' ', $errors));
        }
        $query = $pdo->prepare(
            'UPDATE users SET full_name = ?, email = ?, role = ? WHERE user_id = ?',
        );
        $query->execute([$values['full_name'], $values['email'], $values['role'], $userId]);
        staffWriteBranches($pdo, $userId, $values);
        // Revoke outstanding links if the account's identity or permissions change.
        if (
            $before['email'] !== $values['email'] ||
            $before['role'] !== $values['role'] ||
            array_map('intval', array_column($before['assignments'], 'branch_id')) !==
                $values['branches']
        ) {
            $pdo->prepare(
                'DELETE FROM password_reset_tokens WHERE user_id = ? AND used_at IS NULL',
            )->execute([$userId]);
        }
        staffAudit($pdo, $adminId, $userId, 'STAFF_UPDATED', $values);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function staffChangeAccess(
    PDO $pdo,
    int $adminId,
    int $userId,
    string $version,
    string $action,
 ): ?string {
    if (rtRoleHasCapability(staffActorRole($pdo, $adminId), 'platform.staff.oversee')) {
        throw new DomainException('Super Admin cannot change ordinary staff access. Branch Managers administer their own branch staff.');
    }
    $pdo->beginTransaction();
    try {
        staffLockActor($pdo, $adminId);
        $user = staffLoad($pdo, $userId, $adminId, true);
        if (!hash_equals($version, staffVersion($user))) {
            throw new DomainException('This account changed. Reload it before continuing.');
        }
        $token = null;
        if ($action === 'deactivate') {
            $pdo->prepare('UPDATE users SET is_active = 0 WHERE user_id = ?')->execute([$userId]);
            $pdo->prepare(
                'DELETE FROM password_reset_tokens WHERE user_id = ? AND used_at IS NULL',
            )->execute([$userId]);
        } elseif ($action === 'invite' && !(int) $user['is_active']) {
            $token = staffIssueActivation($pdo, $userId);
        } else {
            throw new DomainException('Only inactive staff can receive an activation link.');
        }
        staffAudit(
            $pdo,
            $adminId,
            $userId,
            $action === 'invite' ? 'STAFF_ACTIVATION_REISSUED' : 'STAFF_DEACTIVATED',
            ['role' => $user['role']],
        );
        $pdo->commit();
        return $token;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function staffActivate(PDO $pdo, string $token, string $password): bool
{
    if (!preg_match('/^staff_[a-f0-9]{64}$/', $token) || !passwordIsAcceptable($password)) {
        return false;
    }
    $pdo->beginTransaction();
    try {
        // Lock user before token, matching management's lock order.
        $find = $pdo->prepare("SELECT u.user_id FROM users u WHERE u.is_active = 0 AND u.role NOT IN ('ADMIN','SUPER_ADMIN')
            AND EXISTS (SELECT 1 FROM password_reset_tokens p WHERE p.user_id = u.user_id AND p.token_hash = ? AND p.used_at IS NULL AND p.expires_at > UTC_TIMESTAMP()) FOR UPDATE");
        $find->execute([hash('sha256', $token)]);
        $userId = $find->fetchColumn();
        if (!$userId) {
            $pdo->rollBack();
            return false;
        }
        $check = $pdo->prepare(
            'SELECT reset_token_id FROM password_reset_tokens WHERE user_id = ? AND token_hash = ? AND used_at IS NULL AND expires_at > UTC_TIMESTAMP() FOR UPDATE',
        );
        $check->execute([$userId, hash('sha256', $token)]);
        if (!$check->fetchColumn()) {
            $pdo->rollBack();
            return false;
        }
        $branches = $pdo->prepare(
            'SELECT a.branch_id FROM user_branch_assignments a JOIN branches b ON b.branch_id = a.branch_id WHERE a.user_id = ? AND b.is_active = 1 FOR UPDATE',
        );
        $branches->execute([$userId]);
        if (!$branches->fetchColumn()) {
            $pdo->rollBack();
            return false;
        }
        $pdo->prepare(
            'UPDATE users SET password_hash = ?, is_active = 1 WHERE user_id = ?',
        )->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
        $pdo->prepare(
            'UPDATE password_reset_tokens SET used_at = UTC_TIMESTAMP() WHERE user_id = ? AND used_at IS NULL',
        )->execute([$userId]);
        staffAudit($pdo, (int) $userId, (int) $userId, 'STAFF_ACTIVATED', []);
        $pdo->commit();
        return true;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}
