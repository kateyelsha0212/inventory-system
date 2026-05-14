<?php
/**
 * Supplier Model
 */
class SupplierModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function getAll(bool $activeOnly = true): array
    {
        $where = $activeOnly ? 'WHERE is_active = 1' : '';
        return $this->db->query(
            "SELECT * FROM suppliers {$where} ORDER BY name"
        )->fetchAll();
    }

    public function findById(int $id): array|false
    {
        $stmt = $this->db->prepare("SELECT * FROM suppliers WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO suppliers (name, contact, phone, email, address)
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            Security::sanitizeString($data['name']),
            Security::sanitizeString($data['contact'] ?? ''),
            Security::sanitizeString($data['phone']   ?? ''),
            Security::sanitizeString($data['email']   ?? ''),
            Security::sanitizeString($data['address'] ?? ''),
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE suppliers SET name=?, contact=?, phone=?, email=?, address=?
             WHERE id = ?"
        );
        return $stmt->execute([
            Security::sanitizeString($data['name']),
            Security::sanitizeString($data['contact'] ?? ''),
            Security::sanitizeString($data['phone']   ?? ''),
            Security::sanitizeString($data['email']   ?? ''),
            Security::sanitizeString($data['address'] ?? ''),
            $id,
        ]);
    }

    public function softDelete(int $id): bool
    {
        return $this->db->prepare(
            "UPDATE suppliers SET is_active = 0 WHERE id = ?"
        )->execute([$id]);
    }

    /** Items linked to this supplier (for safety check before delete) */
    public function getLinkedItemCount(int $id): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM stock_in WHERE supplier_id = ?"
        );
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn();
    }
}
