<?php

namespace App\Core;

use PDO;

/**
 * Authentication, Role Middleware, Branch Scoping, and Customer Portal Lockout
 */
class Auth
{
    public const MAX_PORTAL_ATTEMPTS = 5;
    public const LOCKOUT_MINUTES = 15;

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
                || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'httponly' => true,
                'secure' => $isHttps,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    public static function user(): ?array
    {
        return $_SESSION['staff_user'] ?? null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function role(): ?string
    {
        return $_SESSION['staff_user']['role'] ?? null;
    }

    public static function branchId(): ?int
    {
        $id = $_SESSION['staff_user']['branch_id'] ?? null;
        return $id !== null ? (int) $id : null;
    }

    /**
     * Attempt staff login with password_verify() and session_regenerate_id(true).
     */
    public static function attemptStaffLogin(string $email, string $password): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT u.*, b.name AS branch_name, b.code AS branch_code
             FROM users u
             LEFT JOIN branches b ON b.id = u.branch_id
             WHERE u.email = :email LIMIT 1'
        );
        $stmt->execute(['email' => trim(strtolower($email))]);
        $user = $stmt->fetch();

        if (!$user || !(int) $user['is_active']) {
            return null;
        }
        if (!password_verify($password, $user['password_hash'])) {
            return null;
        }

        session_regenerate_id(true);
        $_SESSION['staff_user'] = [
            'id' => (int) $user['id'],
            'branch_id' => $user['branch_id'] !== null ? (int) $user['branch_id'] : null,
            'branch_name' => $user['branch_name'] ?? 'All Branches',
            'branch_code' => $user['branch_code'] ?? 'HQ',
            'full_name' => $user['full_name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];

        return $_SESSION['staff_user'];
    }

    public static function logoutStaff(): void
    {
        unset($_SESSION['staff_user']);
        session_regenerate_id(true);
    }

    /**
     * Middleware: require staff authentication and optionally specific role(s).
     */
    public static function requireRole(array $roles = []): array
    {
        $user = self::user();
        if (!$user) {
            Helpers::flash('warning', 'Please sign in to access the staff workspace.');
            Helpers::redirect('/staff/login');
        }
        if (!empty($roles) && !in_array($user['role'], $roles, true)) {
            http_response_code(403);
            Helpers::flash('danger', 'You do not have permission to access that page.');
            Helpers::redirect(self::dashboardPathForRole($user['role']));
        }
        return $user;
    }

    public static function dashboardPathForRole(string $role): string
    {
        return match ($role) {
            'admin' => '/admin',
            'cashier' => '/cashier',
            'technician' => '/technician',
            default => '/',
        };
    }

    /**
     * Enforce branch scoping for Cashier and Technician (Admin has access to all branches).
     */
    public static function assertBranchAccess(int $ticketBranchId): void
    {
        $user = self::user();
        if (!$user) {
            http_response_code(403);
            die('Forbidden');
        }
        if ($user['role'] === 'admin') {
            return;
        }
        if ((int) $user['branch_id'] !== $ticketBranchId) {
            http_response_code(403);
            Helpers::flash('danger', 'Access denied: that ticket belongs to another branch.');
            Helpers::redirect(self::dashboardPathForRole($user['role']));
        }
    }

    /**
     * Customer portal session: stores only the authenticated ticket_id and ticket_code.
     */
    public static function customerTicketId(): ?int
    {
        return isset($_SESSION['customer_ticket']['id']) ? (int) $_SESSION['customer_ticket']['id'] : null;
    }

    public static function customerTicket(): ?array
    {
        return $_SESSION['customer_ticket'] ?? null;
    }

    public static function loginCustomerTicket(array $ticket): void
    {
        session_regenerate_id(true);
        unset($_SESSION['portal_quote_review']);
        $_SESSION['customer_ticket'] = [
            'id' => (int) $ticket['id'],
            'ticket_code' => $ticket['ticket_code'],
            'customer_name' => $ticket['customer_name'],
        ];
    }

    public static function logoutCustomer(): void
    {
        unset($_SESSION['customer_ticket'], $_SESSION['portal_quote_review']);
    }

    /**
     * Check if ticket_code + IP is currently locked out (15 mins after 5 failed attempts).
     * Returns remaining seconds if locked, or 0 if not locked.
     */
    public static function checkPortalLockout(string $ticketCode, string $ip): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT failed_attempts, locked_until FROM login_attempts WHERE ticket_code = :code AND ip_address = :ip LIMIT 1'
        );
        $stmt->execute(['code' => strtoupper(trim($ticketCode)), 'ip' => $ip]);
        $row = $stmt->fetch();

        if (!$row || empty($row['locked_until'])) {
            return 0;
        }

        $remaining = strtotime($row['locked_until']) - time();
        return $remaining > 0 ? $remaining : 0;
    }

    public static function recordPortalFailure(string $ticketCode, string $ip): array
    {
        $pdo = Database::getConnection();
        $code = strtoupper(trim($ticketCode));

        $stmt = $pdo->prepare(
            'SELECT id, failed_attempts, locked_until FROM login_attempts WHERE ticket_code = :code AND ip_address = :ip LIMIT 1'
        );
        $stmt->execute(['code' => $code, 'ip' => $ip]);
        $row = $stmt->fetch();

        if (!$row) {
            $attempts = 1;
            $pdo->prepare(
                'INSERT INTO login_attempts (ticket_code, ip_address, failed_attempts, locked_until, last_attempt_at)
                 VALUES (:code, :ip, 1, NULL, NOW())'
            )->execute(['code' => $code, 'ip' => $ip]);
            return ['attempts' => $attempts, 'locked' => false];
        }

        // If previous lockout already expired, reset counter
        $attempts = (!empty($row['locked_until']) && strtotime($row['locked_until']) <= time())
            ? 1
            : ((int) $row['failed_attempts'] + 1);

        $lockedUntil = null;
        $locked = false;
        if ($attempts >= self::MAX_PORTAL_ATTEMPTS) {
            $lockedUntil = date('Y-m-d H:i:s', time() + (self::LOCKOUT_MINUTES * 60));
            $locked = true;
        }

        $pdo->prepare(
            'UPDATE login_attempts
             SET failed_attempts = :attempts, locked_until = :locked_until, last_attempt_at = NOW()
             WHERE id = :id'
        )->execute([
            'attempts' => $attempts,
            'locked_until' => $lockedUntil,
            'id' => $row['id'],
        ]);

        return ['attempts' => $attempts, 'locked' => $locked];
    }

    public static function clearPortalFailures(string $ticketCode, string $ip): void
    {
        $pdo = Database::getConnection();
        $pdo->prepare('DELETE FROM login_attempts WHERE ticket_code = :code AND ip_address = :ip')
            ->execute(['code' => strtoupper(trim($ticketCode)), 'ip' => $ip]);
    }
}
