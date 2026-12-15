<?php
namespace App\Models;

use App\Core\Database;
use PDO;

class CatalogModel
{
    private PDO $pdo;
    private const KINDS = [
        'device_types'=>'type', 'device_brands'=>'brand',
        'device_models'=>'model', 'common_issues'=>'issue',
    ];

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function getTypes(bool $onlyActive = false): array
    {
        $sql = "SELECT id,name,is_active,created_at FROM catalog_entries WHERE kind='type'";
        return $this->pdo->query($sql . ($onlyActive ? ' AND is_active=1' : '') . ' ORDER BY name')->fetchAll();
    }

    public function getBrands(bool $onlyActive = false): array
    {
        $sql = "SELECT b.id,b.name,b.is_active,b.created_at,t.id AS device_type_id,t.name AS type_name
                FROM catalog_entries b JOIN catalog_entries t ON b.parent_id=t.id WHERE b.kind='brand'";
        return $this->pdo->query($sql . ($onlyActive ? ' AND b.is_active=1 AND t.is_active=1' : '')
            . ' ORDER BY t.name,b.name')->fetchAll();
    }

    public function getModels(bool $onlyActive = false): array
    {
        $sql = "SELECT m.id,m.name,m.is_active,m.created_at,b.id AS brand_id,b.name AS brand_name,
                    t.id AS device_type_id,t.name AS type_name
                FROM catalog_entries m JOIN catalog_entries b ON m.parent_id=b.id
                JOIN catalog_entries t ON b.parent_id=t.id WHERE m.kind='model'";
        return $this->pdo->query($sql . ($onlyActive ? ' AND m.is_active=1 AND b.is_active=1 AND t.is_active=1' : '')
            . ' ORDER BY t.name,b.name,m.name')->fetchAll();
    }

    public function getIssues(bool $onlyActive = false): array
    {
        $sql = "SELECT i.id,i.name AS title,i.category,i.created_at,i.is_active,i.parent_id AS device_type_id,t.name AS type_name
                FROM catalog_entries i LEFT JOIN catalog_entries t ON i.parent_id=t.id WHERE i.kind='issue'";
        return $this->pdo->query($sql . ($onlyActive ? ' AND i.is_active=1' : '') . ' ORDER BY i.category,i.name')->fetchAll();
    }

    private function cachePath(): string
    {
        $key = $this->pdo->query('SELECT DATABASE()')->fetchColumn();
        return dirname(__DIR__, 2) . '/storage/catalog-' . sha1($key) . '.json';
    }

    public function getIntakeCatalogPayload(): array
    {
        $path = $this->cachePath();
        clearstatcache(true, $path);
        if (!$this->pdo->inTransaction() && @filemtime($path) > time() - 60) {
            $cached = json_decode((string)@file_get_contents($path), true);
            if (isset($cached['types'],$cached['brands'],$cached['models'],$cached['issues'])) {
                return $cached;
            }
        }
        $data = [
            'types'=>$this->getTypes(true), 'brands'=>$this->getBrands(true),
            'models'=>$this->getModels(true), 'issues'=>$this->getIssues(true),
        ];
        $json = json_encode($data);
        if (!$this->pdo->inTransaction() && $json !== false && is_writable(dirname($path))) {
            $tmp = tempnam(dirname($path), 'catalog');
            if ($tmp && (@file_put_contents($tmp, $json) !== strlen($json) || !@rename($tmp, $path))) {
                @unlink($tmp);
            }
        }
        return $data;
    }

    private function add(string $kind, string $name, ?int $parent=null, ?string $category=null): int
    {
        $parentKind = $parent === null ? null : ($kind === 'model' ? 'brand' : 'type');
        $stmt = $this->pdo->prepare('INSERT INTO catalog_entries (kind,name,parent_id,parent_kind,category) VALUES (?,?,?,?,?)');
        $stmt->execute([$kind,trim($name),$parent,$parentKind,$category]);
        $id = (int)$this->pdo->lastInsertId();
        @unlink($this->cachePath());
        return $id;
    }

    public function addType(string $name): int
    {
        return $this->add('type', $name);
    }

    public function addBrand(int $typeId, string $name): int
    {
        return $this->add('brand', $name, $typeId);
    }

    public function addModel(int $brandId, string $name): int
    {
        return $this->add('model', $name, $brandId);
    }

    public function addIssue(?int $typeId, string $title, string $category): int
    {
        return $this->add('issue', $title, $typeId ?: null, trim($category) ?: 'Hardware');
    }

    public function toggleActive(string $table, int $id): void
    {
        $kind = self::KINDS[$table] ?? throw new \InvalidArgumentException('Invalid catalog type.');
        $this->pdo->prepare('UPDATE catalog_entries SET is_active=1-is_active WHERE id=? AND kind=?')
            ->execute([$id,$kind]);
        @unlink($this->cachePath());
    }
}
