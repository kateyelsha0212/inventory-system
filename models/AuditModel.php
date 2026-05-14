<?php
/**
 * Audit Log Model
 */
class AuditModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function getAll(array $filters = []): array
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filters['user_id'])) {
            $where[]  = "al.user_id = ?";
            $params[] = Security::sanitizeInt($filters['user_id']);
        }
        if (!empty($filters['module'])) {
            $where[]  = "al.module = ?";
            $params[] = Security::sanitizeString($filters['module']);
        }
        if (!empty($filters['date_from'])) {
            $where[]  = "DATE(al.created_at) >= ?";
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[]  = "DATE(al.created_at) <= ?";
            $params[] = $filters['date_to'];
        }

        $limit  = Security::sanitizeInt($filters['limit'] ?? 100);
        $offset = Security::sanitizeInt($filters['offset'] ?? 0);

        $sql = "SELECT al.*, CONCAT(u.first_name,' ',u.last_name) AS user_name, u.email
                FROM audit_logs al
                LEFT JOIN users u ON u.id = al.user_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY al.created_at DESC
                LIMIT {$limit} OFFSET {$offset}";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function countAll(array $filters = []): int
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filters['module'])) {
            $where[]  = "module = ?";
            $params[] = Security::sanitizeString($filters['module']);
        }

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM audit_logs WHERE " . implode(' AND ', $where)
        );
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }
}
