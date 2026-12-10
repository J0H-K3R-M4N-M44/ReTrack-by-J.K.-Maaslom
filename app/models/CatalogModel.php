<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class CatalogModel
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function getTypes(bool $onlyActive = false): array
    {
        $sql = 'SELECT * FROM device_types' . ($onlyActive ? ' WHERE is_active = 1' : '') . ' ORDER BY name ASC';
        return $this->pdo->query($sql)->fetchAll();
    }

    public function getBrands(bool $onlyActive = false): array
    {
        $sql = 'SELECT b.*, t.name AS type_name
                FROM device_brands b
                INNER JOIN device_types t ON t.id = b.device_type_id'
            . ($onlyActive ? ' WHERE b.is_active = 1 AND t.is_active = 1' : '')
            . ' ORDER BY t.name ASC, b.name ASC';
        return $this->pdo->query($sql)->fetchAll();
    }

    public function getModels(bool $onlyActive = false): array
    {
        $sql = 'SELECT m.*, b.name AS brand_name, b.device_type_id, t.name AS type_name
                FROM device_models m
                INNER JOIN device_brands b ON b.id = m.brand_id
                INNER JOIN device_types t ON t.id = b.device_type_id'
            . ($onlyActive ? ' WHERE m.is_active = 1 AND b.is_active = 1 AND t.is_active = 1' : '')
            . ' ORDER BY t.name ASC, b.name ASC, m.name ASC';
        return $this->pdo->query($sql)->fetchAll();
    }

    public function getIssues(bool $onlyActive = false): array
    {
        $sql = 'SELECT i.*, t.name AS type_name
                FROM common_issues i
                LEFT JOIN device_types t ON t.id = i.device_type_id'
            . ($onlyActive ? ' WHERE i.is_active = 1' : '')
            . ' ORDER BY i.category ASC, i.title ASC';
        return $this->pdo->query($sql)->fetchAll();
    }

    public function getIntakeCatalogPayload(): array
    {
        return [
            'types' => $this->getTypes(true),
            'brands' => $this->getBrands(true),
            'models' => $this->getModels(true),
            'issues' => $this->getIssues(true),
        ];
    }

    public function addType(string $name): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO device_types (name, is_active, created_at) VALUES (:name, 1, NOW())');
        $stmt->execute(['name' => trim($name)]);
        return (int) $this->pdo->lastInsertId();
    }

    public function addBrand(int $typeId, string $name): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO device_brands (device_type_id, name, is_active, created_at) VALUES (:tid, :name, 1, NOW())');
        $stmt->execute(['tid' => $typeId, 'name' => trim($name)]);
        return (int) $this->pdo->lastInsertId();
    }

    public function addModel(int $brandId, string $name): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO device_models (brand_id, name, is_active, created_at) VALUES (:bid, :name, 1, NOW())');
        $stmt->execute(['bid' => $brandId, 'name' => trim($name)]);
        return (int) $this->pdo->lastInsertId();
    }

    public function addIssue(?int $typeId, string $title, string $category): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO common_issues (device_type_id, title, category, is_active, created_at)
             VALUES (:tid, :title, :cat, 1, NOW())'
        );
        $stmt->execute([
            'tid' => $typeId ?: null,
            'title' => trim($title),
            'cat' => trim($category) ?: 'Hardware',
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function toggleActive(string $table, int $id): void
    {
        $allowed = ['device_types', 'device_brands', 'device_models', 'common_issues'];
        if (!in_array($table, $allowed, true)) {
            throw new \InvalidArgumentException('Invalid catalog table.');
        }
        $stmt = $this->pdo->prepare("UPDATE `{$table}` SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id");
        $stmt->execute(['id' => $id]);
    }
}
