<?php
/**
 * Stock Model — handles stock_in, stock_out, stock_logs
 */
class StockModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // ----------------------------------------------------------------
    // STOCK IN
    // ----------------------------------------------------------------
    public function addStockIn(array $data): array
    {
        $stmt = $this->db->prepare(
            "CALL sp_stock_in(?,?,?,?,?,?,?,?,?,@new_id,@new_stock,@err)"
        );
        $stmt->execute([
            Security::sanitizeInt($data['item_id']),
            !empty($data['supplier_id']) ? Security::sanitizeInt($data['supplier_id']) : null,
            Security::sanitizeInt($data['quantity']),
            Security::sanitizeFloat($data['unit_cost'] ?? 0),
            Security::sanitizeString($data['lot_number'] ?? ''),
            !empty($data['expiry_date']) ? $data['expiry_date'] : null,
            Session::get('user_id'),
            Security::sanitizeString($data['remarks'] ?? ''),
            Security::sanitizeString($data['reference_no'] ?? ''),
        ]);
        $stmt->closeCursor();

        $result = $this->db->query("SELECT @new_id AS new_id, @new_stock AS new_stock, @err AS err")->fetch();
        return [
            'success'    => empty($result['err']),
            'new_id'     => (int) $result['new_id'],
            'new_stock'  => (int) $result['new_stock'],
            'error'      => $result['err'] ?? '',
        ];
    }

    public function getStockInList(array $filters = []): array
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filters['item_id'])) {
            $where[]  = "si.item_id = ?";
            $params[] = Security::sanitizeInt($filters['item_id']);
        }
        if (!empty($filters['date_from'])) {
            $where[]  = "DATE(si.transaction_date) >= ?";
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[]  = "DATE(si.transaction_date) <= ?";
            $params[] = $filters['date_to'];
        }

        $limit  = Security::sanitizeInt($filters['limit'] ?? 50);
        $offset = Security::sanitizeInt($filters['offset'] ?? 0);

        $sql = "SELECT si.*, i.name AS item_name, i.barcode, i.unit,
                       s.name AS supplier_name,
                       CONCAT(u.first_name,' ',u.last_name) AS received_by_name
                FROM stock_in si
                JOIN items i ON i.id = si.item_id
                LEFT JOIN suppliers s ON s.id = si.supplier_id
                LEFT JOIN users u ON u.id = si.received_by
                WHERE " . implode(' AND ', $where) . "
                ORDER BY si.transaction_date DESC
                LIMIT {$limit} OFFSET {$offset}";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // ----------------------------------------------------------------
    // STOCK OUT
    // ----------------------------------------------------------------
    public function addStockOut(array $data): array
    {
        $stmt = $this->db->prepare(
            "CALL sp_stock_out(?,?,?,?,?,?,?,@new_id,@new_stock,@err)"
        );
        $stmt->execute([
            Security::sanitizeInt($data['item_id']),
            Security::sanitizeInt($data['quantity']),
            Security::sanitizeString($data['patient_name'] ?? ''),
            Security::sanitizeString($data['patient_id_no'] ?? ''),
            Session::get('user_id'),
            Security::sanitizeString($data['purpose'] ?? 'patient_use'),
            Security::sanitizeString($data['remarks'] ?? ''),
        ]);
        $stmt->closeCursor();

        $result = $this->db->query("SELECT @new_id AS new_id, @new_stock AS new_stock, @err AS err")->fetch();
        return [
            'success'   => empty($result['err']),
            'new_id'    => (int) $result['new_id'],
            'new_stock' => (int) $result['new_stock'],
            'error'     => $result['err'] ?? '',
        ];
    }

    public function getStockOutList(array $filters = []): array
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filters['item_id'])) {
            $where[]  = "so.item_id = ?";
            $params[] = Security::sanitizeInt($filters['item_id']);
        }
        if (!empty($filters['date_from'])) {
            $where[]  = "DATE(so.transaction_date) >= ?";
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[]  = "DATE(so.transaction_date) <= ?";
            $params[] = $filters['date_to'];
        }

        $limit  = Security::sanitizeInt($filters['limit'] ?? 50);
        $offset = Security::sanitizeInt($filters['offset'] ?? 0);

        $sql = "SELECT so.*, i.name AS item_name, i.barcode, i.unit,
                       CONCAT(u.first_name,' ',u.last_name) AS dispensed_by_name
                FROM stock_out so
                JOIN items i ON i.id = so.item_id
                LEFT JOIN users u ON u.id = so.dispensed_by
                WHERE " . implode(' AND ', $where) . "
                ORDER BY so.transaction_date DESC
                LIMIT {$limit} OFFSET {$offset}";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // ----------------------------------------------------------------
    // STOCK LOGS
    // ----------------------------------------------------------------
    public function getStockLogs(array $filters = []): array
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filters['item_id'])) {
            $where[]  = "sl.item_id = ?";
            $params[] = Security::sanitizeInt($filters['item_id']);
        }

        $limit  = Security::sanitizeInt($filters['limit'] ?? 100);
        $offset = Security::sanitizeInt($filters['offset'] ?? 0);

        $sql = "SELECT sl.*, i.name AS item_name, i.barcode,
                       CONCAT(u.first_name,' ',u.last_name) AS performed_by_name
                FROM stock_logs sl
                JOIN items i ON i.id = sl.item_id
                LEFT JOIN users u ON u.id = sl.performed_by
                WHERE " . implode(' AND ', $where) . "
                ORDER BY sl.created_at DESC
                LIMIT {$limit} OFFSET {$offset}";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // ----------------------------------------------------------------
    // RECENT TRANSACTIONS (dashboard feed)
    // ----------------------------------------------------------------
    public function getRecentTransactions(int $limit = 15): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM vw_recent_transactions
             ORDER BY transaction_date DESC
             LIMIT ?"
        );
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    // ----------------------------------------------------------------
    // SUPPLIERS
    // ----------------------------------------------------------------
    public function getSuppliers(): array
    {
        return $this->db->query(
            "SELECT * FROM suppliers WHERE is_active = 1 ORDER BY name"
        )->fetchAll();
    }

    // ----------------------------------------------------------------
    // LOW STOCK ALERTS
    // ----------------------------------------------------------------
    public function getUnresolvedAlerts(): array
    {
        return $this->db->query(
            "SELECT lsa.*, i.name AS item_name, i.barcode, i.unit
             FROM low_stock_alerts lsa
             JOIN items i ON i.id = lsa.item_id
             WHERE lsa.is_resolved = 0
             ORDER BY lsa.created_at DESC"
        )->fetchAll();
    }

    // ----------------------------------------------------------------
    // CHART DATA
    // ----------------------------------------------------------------
    public function getWeeklyMovement(): array
    {
        $in = $this->db->query(
            "SELECT DATE(transaction_date) AS day, SUM(quantity) AS total
             FROM stock_in
             WHERE transaction_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
             GROUP BY DATE(transaction_date)"
        )->fetchAll(PDO::FETCH_KEY_PAIR);

        $out = $this->db->query(
            "SELECT DATE(transaction_date) AS day, SUM(quantity) AS total
             FROM stock_out
             WHERE transaction_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
             GROUP BY DATE(transaction_date)"
        )->fetchAll(PDO::FETCH_KEY_PAIR);

        $days   = [];
        $inArr  = [];
        $outArr = [];

        for ($i = 6; $i >= 0; $i--) {
            $d       = date('Y-m-d', strtotime("-{$i} days"));
            $label   = date('D', strtotime($d));
            $days[]  = $label;
            $inArr[] = (int) ($in[$d]  ?? 0);
            $outArr[]= (int) ($out[$d] ?? 0);
        }

        return ['labels' => $days, 'stock_in' => $inArr, 'stock_out' => $outArr];
    }

    public function getCategoryDistribution(): array
    {
        return $this->db->query(
            "SELECT c.name AS category, SUM(i.current_stock) AS total
             FROM items i
             JOIN categories c ON c.id = i.category_id
             WHERE i.is_active = 1
             GROUP BY c.name
             ORDER BY total DESC"
        )->fetchAll();
    }
}
