<?php
/**
 * Item Model (Vaccines & Supplies)
 */
class ItemModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function getAll(array $filters = []): array
    {
        $where  = ['i.is_active = 1'];
        $params = [];

        if (!empty($filters['search'])) {
            $where[]  = "(i.name LIKE ? OR i.barcode LIKE ? OR i.brand LIKE ?)";
            $s = '%' . Security::sanitizeString($filters['search']) . '%';
            array_push($params, $s, $s, $s);
        }

        if (!empty($filters['category_id'])) {
            $where[]  = "i.category_id = ?";
            $params[] = Security::sanitizeInt($filters['category_id']);
        }

        if (!empty($filters['stock_status'])) {
            match ($filters['stock_status']) {
                'low'  => ($where[] = "i.current_stock <= i.reorder_level AND i.current_stock > 0"),
                'out'  => ($where[] = "i.current_stock = 0"),
                'ok'   => ($where[] = "i.current_stock > i.reorder_level"),
                default => null,
            };
        }

        $sql = "SELECT v.* FROM vw_inventory_summary v
                JOIN items i ON i.id = v.id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY i.name";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById(int $id): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT v.* FROM vw_inventory_summary v WHERE v.id = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function findByBarcode(string $barcode): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT v.* FROM vw_inventory_summary v WHERE v.barcode = ? LIMIT 1"
        );
        $stmt->execute([$barcode]);
        return $stmt->fetch();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO items
               (category_id, barcode, name, brand, unit, description, storage_temp,
                reorder_level, unit_cost, created_by)
             VALUES (?,?,?,?,?,?,?,?,?,?)"
        );
        $stmt->execute([
            Security::sanitizeInt($data['category_id']),
            Security::sanitizeString($data['barcode'])   ?: null,
            Security::sanitizeString($data['name']),
            Security::sanitizeString($data['brand'])     ?: null,
            Security::sanitizeString($data['unit']),
            Security::sanitizeString($data['description']) ?: null,
            Security::sanitizeString($data['storage_temp']) ?: null,
            Security::sanitizeInt($data['reorder_level']),
            Security::sanitizeFloat($data['unit_cost']),
            Session::get('user_id'),
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE items SET
               category_id   = ?,
               barcode       = ?,
               name          = ?,
               brand         = ?,
               unit          = ?,
               description   = ?,
               storage_temp  = ?,
               reorder_level = ?,
               unit_cost     = ?
             WHERE id = ?"
        );
        return $stmt->execute([
            Security::sanitizeInt($data['category_id']),
            Security::sanitizeString($data['barcode'])   ?: null,
            Security::sanitizeString($data['name']),
            Security::sanitizeString($data['brand'])     ?: null,
            Security::sanitizeString($data['unit']),
            Security::sanitizeString($data['description']) ?: null,
            Security::sanitizeString($data['storage_temp']) ?: null,
            Security::sanitizeInt($data['reorder_level']),
            Security::sanitizeFloat($data['unit_cost']),
            $id,
        ]);
    }

    public function softDelete(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE items SET is_active = 0 WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function getCategories(): array
    {
        return $this->db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
    }

    public function getLowStockItems(): array
    {
        return $this->db->query(
            "SELECT * FROM vw_inventory_summary
             WHERE stock_status IN ('low_stock','out_of_stock')
             ORDER BY current_stock ASC"
        )->fetchAll();
    }

    public function getDashboardStats(): array
    {
        $stmt = $this->db->query("CALL sp_dashboard_summary()");
        return $stmt->fetch() ?: [];
    }
}
