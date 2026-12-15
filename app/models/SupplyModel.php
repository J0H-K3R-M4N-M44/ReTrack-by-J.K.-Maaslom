<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Auth;
use App\Services\AuditLogger;
use App\Services\InvoiceAmounts;
use App\Services\SupplyInput;
use PDO;

/**
 * SupplyModel — Branch Parts Inventory, Technician Part Requests,
 * Admin Supplier Stock-In Invoices, and Stock Movement Ledger.
 */
class SupplyModel
{
    public const CATEGORIES = [
        'Screen',
        'Battery',
        'Charging Port',
        'Board/IC',
        'Keyboard/Trackpad',
        'Storage/RAM',
        'Cooling/Fan',
        'Housing/Glass',
        'Accessory',
        'Other',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Strip wholesale cost data for non-admin roles (cashier / technician).
     */
    public static function sanitizeForRole(array $rows, string $role): array
    {
        if ($role === 'admin') {
            return $rows;
        }
        return array_map(static function (array $r): array {
            unset($r['cost_price'], $r['supplier_name']);
            return $r;
        }, $rows);
    }

    public function find(int $id): ?array
    {
        $st = $this->db->prepare(
            "SELECT s.*, b.name AS branch_name, b.code AS branch_code,
                    GREATEST(0, CAST(s.stock_qty AS SIGNED) - CAST(s.reserved_qty AS SIGNED)) AS available_qty
             FROM supplies s
             JOIN branches b ON b.id = s.branch_id
             WHERE s.id = :id LIMIT 1"
        );
        $st->execute(['id' => $id]);
        $row = $st->fetch();
        return $row ?: null;
    }

    /**
     * List supplies with optional branch, category, stock status, and search filters.
     */
    public function listSupplies(?int $branchId, array $filters = [], bool $includeInactive = false): array
    {
        $sql = "SELECT s.*, b.name AS branch_name, b.code AS branch_code,
                       GREATEST(0, CAST(s.stock_qty AS SIGNED) - CAST(s.reserved_qty AS SIGNED)) AS available_qty
                FROM supplies s
                JOIN branches b ON b.id = s.branch_id
                WHERE 1=1";
        $params = [];

        if ($branchId !== null) {
            $sql .= " AND s.branch_id = :branch_id";
            $params['branch_id'] = $branchId;
        }
        if (!$includeInactive) {
            $sql .= " AND s.is_active = 1";
        }
        if (!empty($filters['category'])) {
            $sql .= " AND s.category = :category";
            $params['category'] = $filters['category'];
        }
        if (!empty($filters['q'])) {
            $sql .= " AND (s.sku LIKE :q1 OR s.name LIKE :q2 OR s.compatible_device LIKE :q3)";
            $like = '%' . trim((string) $filters['q']) . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
        }
        if (!empty($filters['stock_state'])) {
            if ($filters['stock_state'] === 'out') {
                $sql .= " AND (CAST(s.stock_qty AS SIGNED) - CAST(s.reserved_qty AS SIGNED)) <= 0";
            } elseif ($filters['stock_state'] === 'low') {
                $sql .= " AND (CAST(s.stock_qty AS SIGNED) - CAST(s.reserved_qty AS SIGNED)) > 0
                          AND (CAST(s.stock_qty AS SIGNED) - CAST(s.reserved_qty AS SIGNED)) <= s.reorder_level";
            } elseif ($filters['stock_state'] === 'attention') {
                $sql .= " AND s.is_active = 1 AND (CAST(s.stock_qty AS SIGNED) - CAST(s.reserved_qty AS SIGNED)) <= s.reorder_level";
            } elseif ($filters['stock_state'] === 'in') {
                $sql .= " AND (CAST(s.stock_qty AS SIGNED) - CAST(s.reserved_qty AS SIGNED)) > 0";
            }
        }

        $sql .= " ORDER BY s.is_active DESC, s.name ASC";
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    /**
     * Compact list of active supplies for a branch (used in Technician Quote/Receipt Picker).
     */
    public function activeForBranchPicker(int $branchId): array
    {
        $st = $this->db->prepare(
            "SELECT id, sku, name, category, compatible_device, selling_price, stock_qty, reserved_qty, reorder_level,
                    GREATEST(0, CAST(stock_qty AS SIGNED) - CAST(reserved_qty AS SIGNED)) AS available_qty
             FROM supplies
             WHERE branch_id = :branch_id AND is_active = 1
             ORDER BY available_qty DESC, name ASC"
        );
        $st->execute(['branch_id' => $branchId]);
        return $st->fetchAll();
    }

    /**
     * Strict normalized compatibility check between a supply item and a ticket's device.
     * Prevents substring false matches (e.g. iPhone 14 vs iPhone 14 Pro Max).
     */
    public static function isCompatibleWithTicket(array $supply, array $ticket): bool
    {
        $compatRaw = trim((string) ($supply['compatible_device'] ?? ''));
        if ($compatRaw === '') {
            return false;
        }

        $norm = static function (string $s): string {
            $s = strtolower($s);
            $s = str_replace(['"', "'", '”', '“', '’'], '', $s);
            $s = (string) preg_replace('/[^a-z0-9\s]+/', ' ', $s);
            return trim((string) preg_replace('/\s+/', ' ', $s));
        };

        $tBrand = $norm((string) ($ticket['brand'] ?? ''));
        $tModel = $norm((string) ($ticket['model'] ?? ''));
        $tType  = $norm((string) ($ticket['device_type'] ?? ''));
        $tFull  = trim($tBrand . ' ' . $tModel);

        // Handle duplicated brand inside model (e.g. "OnePlus" + "OnePlus 11 5G")
        $tModelStripped = $tModel;
        if ($tBrand !== '' && str_starts_with($tModel, $tBrand . ' ')) {
            $tModelStripped = trim(substr($tModel, strlen($tBrand) + 1));
        }

        $ticketSignatures = array_values(array_unique(array_filter([
            $tFull,
            $tModel,
            $tModelStripped,
            $tBrand !== '' && $tModelStripped !== '' ? trim($tBrand . ' ' . $tModelStripped) : '',
        ])));

        // Determine normalized ticket device category for "Universal: <Category>" parts
        $ticketCategory = 'smartphone';
        if (str_contains($tModel, 'ipad') || str_contains($tType, 'tablet')) {
            $ticketCategory = 'tablet';
        } elseif (str_contains($tType, 'console') || str_contains($tModel, 'playstation') || str_contains($tModel, 'xbox') || str_contains($tModel, 'switch')) {
            $ticketCategory = 'gaming console';
        } elseif (str_contains($tType, 'desktop') || str_contains($tModel, 'workstation') || str_contains($tModel, 'optiplex') || str_contains($tModel, 'gaming pc')) {
            $ticketCategory = 'desktop';
        } elseif (str_contains($tType, 'macbook') || str_contains($tType, 'laptop') || str_contains($tModel, 'macbook') || str_contains($tModel, 'thinkpad') || str_contains($tModel, 'pavilion') || str_contains($tModel, 'xps') || str_contains($tModel, 'inspiron') || str_contains($tModel, 'zephyrus') || str_contains($tModel, 'zenbook') || str_contains($tModel, 'nitro') || str_contains($tModel, 'victus') || str_contains($tModel, 'ideapad') || str_contains($tModel, 'legion') || str_contains($tModel, 'swift') || str_contains($tModel, 'tuf')) {
            $ticketCategory = 'laptop';
        }

        $segments = explode(',', $compatRaw);
        foreach ($segments as $rawSeg) {
            $segTrim = trim($rawSeg);
            if ($segTrim === '') {
                continue;
            }
            if (stripos($segTrim, 'universal:') === 0) {
                $uTarget = $norm(substr($segTrim, 10));
                if ($uTarget === 'all' || $uTarget === $ticketCategory) {
                    return true;
                }
                continue;
            }

            $segNorm = $norm($segTrim);
            if ($segNorm !== '' && in_array($segNorm, $ticketSignatures, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Partition branch supplies compatible with a specific ticket into in_stock vs out_of_stock.
     */
    public function compatibleForBranchTicket(int $branchId, array $ticket): array
    {
        $allBranch = $this->activeForBranchPicker($branchId);
        $inStock = [];
        $outOfStock = [];
        foreach ($allBranch as $s) {
            if (!self::isCompatibleWithTicket($s, $ticket)) {
                continue;
            }
            if ((int) $s['available_qty'] > 0) {
                $inStock[] = $s;
            } else {
                $outOfStock[] = $s;
            }
        }
        return [
            'in_stock'     => $inStock,
            'out_of_stock' => $outOfStock,
            'all'          => array_merge($inStock, $outOfStock),
        ];
    }

    /**
     * Save (create or update) a supply record (Admin only).
     */
    public function saveSupply(array $data): int
    {
        $id = SupplyInput::optionalId($data['id'] ?? null, 'Supply item') ?? 0;
        $postedBranch = SupplyInput::optionalId($data['branch_id'] ?? null, 'Branch');
        $sku = strtoupper(SupplyInput::text($data['sku'] ?? '', 'SKU', 40, true));
        $name = SupplyInput::text($data['name'] ?? '', 'Part name', 150, true);
        $category = $data['category'] ?? 'Other';
        if (!in_array($category, self::CATEGORIES, true)) {
            throw new \InvalidArgumentException('Select a valid part category.');
        }
        $values = [
            'sku' => $sku, 'name' => $name, 'category' => $category,
            'compat' => SupplyInput::text($data['compatible_device'] ?? '', 'Compatible device', 150),
            'supplier' => SupplyInput::text($data['supplier_name'] ?? '', 'Supplier name', 120) ?: null,
            'cost' => InvoiceAmounts::cents($data['cost_price'] ?? 0, 'Cost price') / 100,
            'selling' => InvoiceAmounts::cents($data['selling_price'] ?? 0, 'Selling price') / 100,
            'reorder' => SupplyInput::integer($data['reorder_level'] ?? 3, 'Reorder level'),
            'active' => SupplyInput::integer($data['is_active'] ?? 1, 'Active selection', 0, 1),
        ];
        $initialQty = $id === 0 ? SupplyInput::integer($data['stock_qty'] ?? 0, 'Opening stock') : 0;
        $owned = !$this->db->inTransaction();
        if ($owned) $this->db->beginTransaction();
        try {
            $actor = Auth::user();
            $checkActor = $this->db->prepare("SELECT id FROM users WHERE id = :id AND role = 'admin' AND is_active = 1");
            $checkActor->execute(['id' => (int) ($actor['id'] ?? 0)]);
            if (!$checkActor->fetch()) throw new \DomainException('Only an active admin can manage the catalog.');
            $branchId = $postedBranch;
            if ($id > 0) {
                $existing = $this->db->prepare('SELECT branch_id FROM supplies WHERE id = :id FOR UPDATE');
                $existing->execute(['id' => $id]);
                $row = $existing->fetch();
                if (!$row) throw new \DomainException('Supply item not found.');
                $branchId = (int) $row['branch_id'];
                if ($postedBranch !== null && $postedBranch !== $branchId) {
                    throw new \DomainException('A catalog item cannot be moved to another branch.');
                }
            }
            $branch = $this->db->prepare('SELECT id FROM branches WHERE id = :id AND is_active = 1');
            $branch->execute(['id' => $branchId ?? 0]);
            if (!$branch->fetch()) throw new \DomainException('Select an active branch for this supply item.');
            $dup = $this->db->prepare('SELECT id FROM supplies WHERE branch_id = :b AND sku = :sku AND id <> :id LIMIT 1');
            $dup->execute(['b' => $branchId, 'sku' => $sku, 'id' => $id]);
            if ($dup->fetch()) throw new \DomainException("SKU '{$sku}' already exists in this branch.");

            if ($id > 0) {
                $this->db->prepare(
                    'UPDATE supplies SET sku = :sku, name = :name, category = :category, compatible_device = :compat,
                     supplier_name = :supplier, cost_price = :cost, selling_price = :selling,
                     reorder_level = :reorder, is_active = :active WHERE id = :id'
                )->execute($values + ['id' => $id]);
                $savedId = $id;
            } else {
                $this->db->prepare(
                    'INSERT INTO supplies
                     (branch_id, sku, name, category, compatible_device, supplier_name, cost_price, selling_price, stock_qty, reserved_qty, reorder_level, is_active)
                     VALUES (:branch_id, :sku, :name, :category, :compat, :supplier, :cost, :selling, :stock_qty, 0, :reorder, :active)'
                )->execute($values + ['branch_id' => $branchId, 'stock_qty' => $initialQty]);
                $savedId = (int) $this->db->lastInsertId();
                if ($initialQty > 0) {
                    $this->db->prepare(
                        "INSERT INTO supply_movements
                         (supply_id, branch_id, movement_type, qty_change, stock_before, stock_after, reference_type, reference_id, user_id, remarks)
                         VALUES (:sid, :bid, 'ADJUST_IN', :qty, 0, :after, 'catalog_opening', :ref, :uid, 'Opening stock on catalog creation.')"
                    )->execute(['sid' => $savedId, 'bid' => $branchId, 'qty' => $initialQty, 'after' => $initialQty,
                        'ref' => $savedId, 'uid' => (int) $actor['id']]);
                }
            }
            AuditLogger::log($id > 0 ? 'SUPPLY_UPDATED' : 'SUPPLY_CREATED', 'supply', $savedId, null,
                ($id > 0 ? 'Updated' : 'Created') . " supply {$sku} — {$name}");
            if ($owned) $this->db->commit();
            return $savedId;
        } catch (\Throwable $error) {
            if ($owned && $this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    /**
     * KPI summary metrics for the Supplies workspace.
     */
    public function getKpis(?int $branchId, string $role): array
    {
        $where = 's.is_active = 1';
        $params = [];
        if ($branchId !== null) {
            $where .= ' AND s.branch_id = :b';
            $params['b'] = $branchId;
        }

        $st = $this->db->prepare(
            "SELECT
                COUNT(*) AS active_parts,
                COALESCE(SUM(GREATEST(0, CAST(s.stock_qty AS SIGNED) - CAST(s.reserved_qty AS SIGNED))), 0) AS total_available_units,
                SUM(CASE WHEN (CAST(s.stock_qty AS SIGNED) - CAST(s.reserved_qty AS SIGNED)) <= s.reorder_level THEN 1 ELSE 0 END) AS low_stock_count,
                COALESCE(SUM(s.stock_qty * s.cost_price), 0) AS total_cost_value
             FROM supplies s
             WHERE {$where}"
        );
        $st->execute($params);
        $row = $st->fetch() ?: [];

        $reqWhere = "status IN ('Pending', 'Approved', 'Ordered')";
        $reqParams = [];
        if ($branchId !== null) {
            $reqWhere .= ' AND branch_id = :b';
            $reqParams['b'] = $branchId;
        }
        $rq = $this->db->prepare("SELECT COUNT(*) FROM supply_requests WHERE {$reqWhere}");
        $rq->execute($reqParams);
        $openRequests = (int) $rq->fetchColumn();

        $pendingRq = $this->db->prepare(
            "SELECT COUNT(*) FROM supply_requests WHERE status = 'Pending'" . ($branchId !== null ? ' AND branch_id = :b' : '')
        );
        $pendingRq->execute($reqParams);

        return [
            'active_parts'          => (int) ($row['active_parts'] ?? 0),
            'total_available_units' => (int) ($row['total_available_units'] ?? 0),
            'low_stock_count'       => (int) ($row['low_stock_count'] ?? 0),
            'open_requests'         => $openRequests,
            'pending_requests'      => (int) $pendingRq->fetchColumn(),
            'total_cost_value'      => $role === 'admin' ? (float) ($row['total_cost_value'] ?? 0) : null,
        ];
    }

    /**
     * List part order requests.
     */
    public function listRequests(?int $branchId, ?string $status = null, ?int $ticketId = null): array
    {
        $sql = "SELECT r.*, b.name AS branch_name, b.code AS branch_code,
                       u.full_name AS requester_name,
                       a.full_name AS admin_name,
                       t.ticket_code,
                       s.sku AS supply_sku,
                       si.invoice_number AS fulfilled_invoice_number
                FROM supply_requests r
                JOIN branches b ON b.id = r.branch_id
                JOIN users u ON u.id = r.requested_by
                LEFT JOIN users a ON a.id = r.admin_id
                LEFT JOIN tickets t ON t.id = r.ticket_id
                LEFT JOIN supplies s ON s.id = r.supply_id
                LEFT JOIN supply_invoices si ON si.id = r.fulfilled_invoice_id
                WHERE 1=1";
        $params = [];
        if ($branchId !== null) {
            $sql .= " AND r.branch_id = :b";
            $params['b'] = $branchId;
        }
        if ($status !== null && $status !== '') {
            $sql .= " AND r.status = :st";
            $params['st'] = $status;
        }
        if ($ticketId !== null && $ticketId > 0) {
            $sql .= " AND r.ticket_id = :tid";
            $params['tid'] = $ticketId;
        }
        $sql .= " ORDER BY FIELD(r.status,'Pending','Approved','Ordered','Received','Rejected','Cancelled'), r.urgency DESC, r.created_at DESC";
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public function findRequest(int $id): ?array
    {
        $st = $this->db->prepare(
            "SELECT r.*, b.name AS branch_name, b.code AS branch_code,
                    u.full_name AS requester_name, t.ticket_code
             FROM supply_requests r
             JOIN branches b ON b.id = r.branch_id
             JOIN users u ON u.id = r.requested_by
             LEFT JOIN tickets t ON t.id = r.ticket_id
             WHERE r.id = :id LIMIT 1"
        );
        $st->execute(['id' => $id]);
        $row = $st->fetch();
        return $row ?: null;
    }

    public function createRequest(array $data): int
    {
        $partName = SupplyInput::text($data['part_name'] ?? '', 'Part name', 150, true);
        $qty = SupplyInput::integer($data['qty'] ?? 0, 'Requested quantity', 1);
        $branchId = SupplyInput::integer($data['branch_id'] ?? 0, 'Branch', 1, SupplyInput::MAX_STOCK);
        $ticketId = SupplyInput::optionalId($data['ticket_id'] ?? null, 'Ticket');
        $supplyId = SupplyInput::optionalId($data['supply_id'] ?? null, 'Supply item');
        $requestedBy = SupplyInput::integer($data['requested_by'] ?? 0, 'Requester', 1, SupplyInput::MAX_STOCK);
        $category = $data['category'] ?? 'Other';
        $urgency = $data['urgency'] ?? 'Normal';
        if (!in_array($category, self::CATEGORIES, true) || !in_array($urgency, ['Normal', 'Urgent'], true)) {
            throw new \InvalidArgumentException('Select a valid category and urgency.');
        }
        $values = [
            'branch_id' => $branchId, 'ticket_id' => $ticketId, 'supply_id' => $supplyId,
            'requested_by' => $requestedBy, 'part_name' => $partName, 'category' => $category,
            'compat' => SupplyInput::text($data['compatible_device'] ?? '', 'Compatible device', 150),
            'qty' => $qty, 'est_cost' => InvoiceAmounts::cents($data['estimated_unit_cost'] ?? 0, 'Estimated cost') / 100,
            'supplier_hint' => SupplyInput::text($data['supplier_hint'] ?? '', 'Suggested supplier', 150) ?: null,
            'urgency' => $urgency, 'notes' => SupplyInput::text($data['notes'] ?? '', 'Request notes', 5000) ?: null,
        ];
        $owned = !$this->db->inTransaction();
        if ($owned) $this->db->beginTransaction();
        try {
            $actor = $this->db->prepare('SELECT role, branch_id, is_active FROM users WHERE id = :id');
            $actor->execute(['id' => $requestedBy]);
            $requester = $actor->fetch();
            if (!$requester || !(int) $requester['is_active'] || !in_array($requester['role'], ['admin', 'technician'], true)
                || ($requester['role'] !== 'admin' && (int) $requester['branch_id'] !== $branchId)) {
                throw new \DomainException('Only an active technician in this branch or an admin can request parts.');
            }
            $branch = $this->db->prepare('SELECT id FROM branches WHERE id = :id AND is_active = 1');
            $branch->execute(['id' => $branchId]);
            if (!$branch->fetch()) throw new \DomainException('Select an active branch for the part request.');
            $ticket = null;
            if ($ticketId !== null) {
                $lock = $this->db->prepare('SELECT id, branch_id, status FROM tickets WHERE id = :id FOR UPDATE');
                $lock->execute(['id' => $ticketId]);
                $ticket = $lock->fetch();
                if (!$ticket || (int) $ticket['branch_id'] !== $branchId) {
                    throw new \DomainException('The linked ticket must belong to the request branch.');
                }
            }
            if ($supplyId !== null) {
                $supply = $this->db->prepare('SELECT branch_id, is_active FROM supplies WHERE id = :id FOR UPDATE');
                $supply->execute(['id' => $supplyId]);
                $row = $supply->fetch();
                if (!$row || (int) $row['branch_id'] !== $branchId || !(int) $row['is_active']) {
                    throw new \DomainException('Select an active supply item from the request branch.');
                }
            }
            if (!empty($data['set_waiting_parts']) && (!$ticket || $ticket['status'] !== 'In Repair')) {
                throw new \DomainException('The ticket is no longer In Repair. Refresh it before requesting a parts hold.');
            }
            $this->db->prepare(
                "INSERT INTO supply_requests
                 (branch_id, ticket_id, supply_id, requested_by, part_name, category, compatible_device,
                  qty, estimated_unit_cost, supplier_hint, urgency, notes, status)
                 VALUES (:branch_id, :ticket_id, :supply_id, :requested_by, :part_name, :category, :compat,
                         :qty, :est_cost, :supplier_hint, :urgency, :notes, 'Pending')"
            )->execute($values);
            $requestId = (int) $this->db->lastInsertId();
            if (!empty($data['set_waiting_parts'])) {
                (new TicketModel())->changeStatus($ticketId, 'Waiting for Parts', 'Requested part order: ' . $partName, null, false);
            }
            AuditLogger::log('SUPPLY_REQUEST_CREATED', 'supply_request', $requestId, $ticketId,
                "Part order request: {$partName} (Qty: {$qty})");
            if ($owned) $this->db->commit();
            return $requestId;
        } catch (\Throwable $error) {
            if ($owned && $this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    /**
     * List Admin Supplier Stock-In Invoices.
     */
    public function listInvoices(?int $branchId = null): array
    {
        $sql = "SELECT si.*, b.name AS branch_name, b.code AS branch_code,
                       u.full_name AS received_by_name,
                       (SELECT COUNT(*) FROM supply_invoice_items WHERE supply_invoice_id = si.id) AS item_count,
                       (SELECT COALESCE(SUM(qty), 0) FROM supply_invoice_items WHERE supply_invoice_id = si.id) AS total_units
                FROM supply_invoices si
                JOIN branches b ON b.id = si.branch_id
                JOIN users u ON u.id = si.received_by
                WHERE 1=1";
        $params = [];
        if ($branchId !== null) {
            $sql .= " AND si.branch_id = :b";
            $params['b'] = $branchId;
        }
        $sql .= " ORDER BY si.invoice_date DESC, si.id DESC";
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public function findInvoiceWithItems(int $invoiceId): ?array
    {
        $st = $this->db->prepare(
            "SELECT si.*, b.name AS branch_name, b.code AS branch_code, b.address AS branch_address,
                    b.contact_number AS branch_contact, b.email AS branch_email,
                    u.full_name AS received_by_name
             FROM supply_invoices si
             JOIN branches b ON b.id = si.branch_id
             JOIN users u ON u.id = si.received_by
             WHERE si.id = :id LIMIT 1"
        );
        $st->execute(['id' => $invoiceId]);
        $inv = $st->fetch();
        if (!$inv) {
            return null;
        }
        $itemsSt = $this->db->prepare(
            "SELECT ii.*, s.sku, s.name AS supply_name, s.selling_price,
                    r.part_name AS request_part_name, t.ticket_code
             FROM supply_invoice_items ii
             JOIN supplies s ON s.id = ii.supply_id
             LEFT JOIN supply_requests r ON r.id = ii.supply_request_id
             LEFT JOIN tickets t ON t.id = r.ticket_id
             WHERE ii.supply_invoice_id = :id
             ORDER BY ii.id ASC"
        );
        $itemsSt->execute(['id' => $invoiceId]);
        $inv['items'] = $itemsSt->fetchAll();
        return $inv;
    }

    /**
     * Immutable Stock Movement Ledger (Admin).
     */
    public function listMovements(?int $branchId = null, int $limit = 150): array
    {
        $sql = "SELECT m.*, s.sku, s.name AS supply_name, b.code AS branch_code, u.full_name AS actor_name
                FROM supply_movements m
                JOIN supplies s ON s.id = m.supply_id
                JOIN branches b ON b.id = m.branch_id
                LEFT JOIN users u ON u.id = m.user_id
                WHERE 1=1";
        $params = [];
        if ($branchId !== null) {
            $sql .= " AND m.branch_id = :b";
            $params['b'] = $branchId;
        }
        $sql .= " ORDER BY m.id DESC LIMIT " . max(1, min(500, $limit));
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    /**
     * Ticket part allocations for display on technician/cashier ticket screens.
     */
    public function getTicketAllocations(int $ticketId): array
    {
        $st = $this->db->prepare(
            "SELECT a.*, s.sku, s.name AS supply_name, s.selling_price
             FROM ticket_part_allocations a
             JOIN supplies s ON s.id = a.supply_id
             WHERE a.ticket_id = :tid
             ORDER BY a.id ASC"
        );
        $st->execute(['tid' => $ticketId]);
        return $st->fetchAll();
    }
}
