<?php
header('Content-Type: application/json');
require_once '../config/bootstrap.php';
Session::requireAuth();

try {
    $db   = Database::getInstance();
    $rows = $db->query(
        "SELECT id, name AS item_name, current_stock AS stock_at_alert,
                reorder_level, stock_status
         FROM vw_inventory_summary
         WHERE stock_status IN ('low_stock','out_of_stock')
         ORDER BY current_stock ASC
         LIMIT 20"
    )->fetchAll();

    jsonResponse(['success' => true, 'alerts' => $rows]);

} catch (Throwable $e) {
    jsonResponse(['success' => false, 'message' => $e->getMessage(), 'alerts' => []]);
}