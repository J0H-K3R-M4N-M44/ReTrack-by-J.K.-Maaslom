<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class UserModel
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function all(): array
    {
        return $this->pdo->query(
            'SELECT u.*, b.name AS branch_name, b.code AS branch_code
             FROM users u
             LEFT JOIN branches b ON b.id = u.branch_id
             ORDER BY u.role ASC, u.full_name ASC'
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function techniciansByBranch(int $branchId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT id, full_name, email FROM users
             WHERE role = 'technician' AND branch_id = :bid AND is_active = 1
             ORDER BY full_name ASC"
        );
        $stmt->execute(['bid' => $branchId]);
        return $stmt->fetchAll();
    }

    /**
     * Eligible release handlers for a ticket's branch: active cashiers in that branch + all active admins.
     */
    public function releaseHandlersForBranch(int $branchId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT id, full_name, role, branch_id FROM users
             WHERE is_active = 1 AND (role = 'admin' OR (role = 'cashier' AND branch_id = :bid))
             ORDER BY role ASC, full_name ASC"
        );
        $stmt->execute(['bid' => $branchId]);
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (branch_id, full_name, email, contact_number, password_hash, role, is_active, created_at)
             VALUES (:branch_id, :full_name, :email, :contact_number, :password_hash, :role, :is_active, NOW())'
        );
        $branchId = ($data['role'] === 'admin' || empty($data['branch_id'])) ? null : (int) $data['branch_id'];
        $stmt->execute([
            'branch_id' => $branchId,
            'full_name' => trim($data['full_name']),
            'email' => strtolower(trim($data['email'])),
            'contact_number' => $data['contact_number'] ?? null,
            'password_hash' => password_hash($data['password'], PASSWORD_BCRYPT),
            'role' => $data['role'],
            'is_active' => !empty($data['is_active']) ? 1 : 0,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $branchId = ($data['role'] === 'admin' || empty($data['branch_id'])) ? null : (int) $data['branch_id'];
        if (!empty($data['password'])) {
            $stmt = $this->pdo->prepare(
                'UPDATE users SET branch_id = :branch_id, full_name = :full_name, email = :email, contact_number = :contact_number, password_hash = :hash, role = :role, is_active = :active WHERE id = :id'
            );
            $stmt->execute([
                'branch_id' => $branchId,
                'full_name' => trim($data['full_name']),
                'email' => strtolower(trim($data['email'])),
                'contact_number' => $data['contact_number'] ?? null,
                'hash' => password_hash($data['password'], PASSWORD_BCRYPT),
                'role' => $data['role'],
                'active' => !empty($data['is_active']) ? 1 : 0,
                'id' => $id,
            ]);
        } else {
            $stmt = $this->pdo->prepare(
                'UPDATE users SET branch_id = :branch_id, full_name = :full_name, email = :email, contact_number = :contact_number, role = :role, is_active = :active WHERE id = :id'
            );
            $stmt->execute([
                'branch_id' => $branchId,
                'full_name' => trim($data['full_name']),
                'email' => strtolower(trim($data['email'])),
                'contact_number' => $data['contact_number'] ?? null,
                'role' => $data['role'],
                'active' => !empty($data['is_active']) ? 1 : 0,
                'id' => $id,
            ]);
        }
    }
}
