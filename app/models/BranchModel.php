<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class BranchModel
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function all(bool $onlyActive = false): array
    {
        $sql = 'SELECT * FROM branches' . ($onlyActive ? ' WHERE is_active = 1' : '') . ' ORDER BY id ASC';
        return $this->pdo->query($sql)->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM branches WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO branches (name, code, address, contact_number, email, is_active, created_at)
             VALUES (:name, :code, :address, :contact, :email, :active, NOW())'
        );
        $stmt->execute([
            'name' => trim($data['name']),
            'code' => strtoupper(trim($data['code'])),
            'address' => trim($data['address']),
            'contact' => trim($data['contact_number']),
            'email' => trim($data['email']),
            'active' => !empty($data['is_active']) ? 1 : 0,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE branches
             SET name = :name, code = :code, address = :address, contact_number = :contact, email = :email, is_active = :active
             WHERE id = :id'
        );
        $stmt->execute([
            'name' => trim($data['name']),
            'code' => strtoupper(trim($data['code'])),
            'address' => trim($data['address']),
            'contact' => trim($data['contact_number']),
            'email' => trim($data['email']),
            'active' => !empty($data['is_active']) ? 1 : 0,
            'id' => $id,
        ]);
    }
}
