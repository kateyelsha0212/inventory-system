<?php
/**
 * Purchase Order Model
 */
class PurchaseOrderModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // ----------------------------------------------------------------
    // PO Header
    // ----------------------------------------------------------------
    public function getAll(array $filters = []): array
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filters['status'])) {
            $where[]  = "po.status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['supplier_id'])) {
            $where[]  = "po.supplier_id = ?";
            $params[] = Security::sanitizeInt($filters['supplier_id']);
        }

        $sql = "SELECT po.*,
                       s.name AS supplier_name,
                       CONCAT(u.first_name,' ',u.last_name) AS created_by_name,
                       CONCAT(a.first_name,' ',a.last_name) AS approved_by_name,
                       COUNT(poi.id)             AS item_count,
                       SUM(poi.quantity_ordered * poi.unit_cost) AS total_cost
                FROM purchase_orders po
                JOIN suppliers s  ON s.id  = po.supplier_id
                LEFT JOIN users u ON u.id  = po.created_by
                LEFT JOIN users a ON a.id  = po.approved_by
                LEFT JOIN purchase_order_items poi ON poi.purchase_order_id = po.id
                WHERE " . implode(' AND ', $where) . "
                GROUP BY po.id
                ORDER BY po.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById(int $id): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT po.*,
                    s.name AS supplier_name,
                    CONCAT(u.first_name,' ',u.last_name) AS created_by_name
             FROM purchase_orders po
             JOIN suppliers s ON s.id = po.supplier_id
             LEFT JOIN users u ON u.id = po.created_by
             WHERE po.id = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getItems(int $poId): array
    {
        $stmt = $this->db->prepare(
            "SELECT poi.*, i.name AS item_name, i.unit, i.barcode
             FROM purchase_order_items poi
             JOIN items i ON i.id = poi.item_id
             WHERE poi.purchase_order_id = ?
             ORDER BY i.name"
        );
        $stmt->execute([$poId]);
        return $stmt->fetchAll();
    }

    public function updateItemLotExpiry(int $poId, int $itemId, string $lotNumber, ?string $expiryDate): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE purchase_order_items
             SET lot_number = ?, expiry_date = ?
             WHERE purchase_order_id = ? AND item_id = ?"
        );
        return $stmt->execute([
            Security::sanitizeString($lotNumber),
            !empty($expiryDate) ? $expiryDate : null,
            $poId,
            $itemId,
        ]);
    }

    // ----------------------------------------------------------------
    // Create PO
    // ----------------------------------------------------------------
    public function create(array $header, array $lines): int
    {
        $this->db->beginTransaction();
        try {
            $poNumber = $this->generatePoNumber();

            $stmt = $this->db->prepare(
                "INSERT INTO purchase_orders (po_number, supplier_id, notes, created_by)
                 VALUES (?, ?, ?, ?)"
            );
            $stmt->execute([
                $poNumber,
                Security::sanitizeInt($header['supplier_id']),
                Security::sanitizeString($header['notes'] ?? ''),
                Session::get('user_id'),
            ]);
            $poId = (int) $this->db->lastInsertId();

            $lineStmt = $this->db->prepare(
                "INSERT INTO purchase_order_items (purchase_order_id, item_id, quantity_ordered, unit_cost, lot_number, expiry_date)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            foreach ($lines as $line) {
                $lineStmt->execute([
                    $poId,
                    Security::sanitizeInt($line['item_id']),
                    Security::sanitizeInt($line['quantity']),
                    Security::sanitizeFloat($line['unit_cost'] ?? 0),
                    Security::sanitizeString($line['lot_number'] ?? ''),
                    !empty($line['expiry_date']) ? $line['expiry_date'] : null,
                ]);
            }

            $this->db->commit();
            return $poId;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    // ----------------------------------------------------------------
    // Status transitions
    // ----------------------------------------------------------------
    public function approve(int $poId): bool
    {
        return $this->db->prepare(
            "UPDATE purchase_orders SET status='approved', approved_by=? WHERE id=? AND status='pending'"
        )->execute([Session::get('user_id'), $poId]);
    }

    public function cancel(int $poId): bool
    {
        return $this->db->prepare(
            "UPDATE purchase_orders SET status='cancelled' WHERE id=? AND status IN ('pending','approved')"
        )->execute([$poId]);
    }

    /**
     * Mark PO as delivered and auto-generate stock_in records for each line item.
     * Uses lot_number and expiry_date stored on each PO line.
     */
    public function markDelivered(int $poId): array
    {
        $po = $this->findById($poId);
        if (!$po || !in_array($po['status'], ['pending','approved'], true)) {
            return ['success' => false, 'error' => 'PO cannot be marked as delivered.'];
        }

        // Note: we do NOT wrap in a manual transaction here because sp_stock_in
        // uses OUT params which causes an implicit commit in MySQL, making any
        // subsequent rollBack() throw "There is no active transaction".
        // Instead, we update the PO status first, then process stock-ins.
        try {
            $this->db->prepare(
                "UPDATE purchase_orders SET status='delivered', delivered_at=NOW() WHERE id=?"
            )->execute([$poId]);

            $lines      = $this->getItems($poId);
            $stockModel = new StockModel();

            foreach ($lines as $line) {
                $result = $stockModel->addStockIn([
                    'item_id'      => $line['item_id'],
                    'supplier_id'  => $po['supplier_id'],
                    'quantity'     => $line['quantity_ordered'],
                    'unit_cost'    => $line['unit_cost'],
                    'lot_number'   => $line['lot_number']  ?? '',
                    'expiry_date'  => $line['expiry_date'] ?? null,
                    'remarks'      => 'Auto-generated from PO ' . $po['po_number'],
                    'reference_no' => $po['po_number'],
                ]);
                if (!$result['success']) {
                    // Revert PO status since stock-in failed
                    $this->db->prepare(
                        "UPDATE purchase_orders SET status='approved', delivered_at=NULL WHERE id=?"
                    )->execute([$poId]);
                    return ['success' => false, 'error' => 'Stock-in failed for item #' . $line['item_id'] . ': ' . $result['error']];
                }
            }

            return ['success' => true];
        } catch (Throwable $e) {
            // Attempt to revert PO status
            try {
                $this->db->prepare(
                    "UPDATE purchase_orders SET status='approved', delivered_at=NULL WHERE id=?"
                )->execute([$poId]);
            } catch (Throwable) {}
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    // ----------------------------------------------------------------
    // Helpers
    // ----------------------------------------------------------------
    private function generatePoNumber(): string
    {
        $prefix = 'PO-' . date('Ymd') . '-';
        $stmt   = $this->db->prepare(
            "SELECT COUNT(*) FROM purchase_orders WHERE po_number LIKE ?"
        );
        $stmt->execute([$prefix . '%']);
        $count = (int) $stmt->fetchColumn();
        return $prefix . str_pad($count + 1, 4, '0', STR_PAD_LEFT);
    }
}
