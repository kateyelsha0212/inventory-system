<?php
require_once __DIR__ . '/config/bootstrap.php';
Session::requireAuth();

$db = Database::getInstance();

// Status filter
$statusFilter = $_GET['status'] ?? '';
$whereExtra   = '';
$params       = [];

if ($statusFilter === 'expired') {
    $whereExtra = "AND expiry_date < CURDATE()";
} elseif ($statusFilter === 'expiring_soon') {
    $whereExtra = "AND expiry_date >= CURDATE() AND DATEDIFF(expiry_date, CURDATE()) <= 30";
} elseif ($statusFilter === 'expiring_3months') {
    $whereExtra = "AND expiry_date >= CURDATE() AND DATEDIFF(expiry_date, CURDATE()) BETWEEN 31 AND 90";
} elseif ($statusFilter === 'ok') {
    $whereExtra = "AND DATEDIFF(expiry_date, CURDATE()) > 90";
}

$batches = $db->prepare(
    "SELECT
       si.id,
       si.item_id,
       i.name           AS item_name,
       i.barcode,
       i.unit,
       c.name           AS category,
       s.name           AS supplier_name,
       si.lot_number,
       si.expiry_date,
       si.quantity,
       DATEDIFF(si.expiry_date, CURDATE()) AS days_until_expiry,
       CASE
         WHEN si.expiry_date < CURDATE()                              THEN 'expired'
         WHEN DATEDIFF(si.expiry_date, CURDATE()) <= 30               THEN 'expiring_soon'
         WHEN DATEDIFF(si.expiry_date, CURDATE()) BETWEEN 31 AND 90  THEN 'expiring_3months'
         ELSE 'ok'
       END AS expiry_status
     FROM stock_in si
     JOIN items i ON i.id = si.item_id
     JOIN categories c ON c.id = i.category_id
     LEFT JOIN suppliers s ON s.id = si.supplier_id
     WHERE si.expiry_date IS NOT NULL {$whereExtra}
     ORDER BY si.expiry_date ASC"
);
$params ? $batches->execute($params) : $batches->execute();
$batches = $batches->fetchAll();

// Summary counts
$counts = $db->query(
    "SELECT
       SUM(expiry_date < CURDATE())                                            AS expired,
       SUM(expiry_date >= CURDATE() AND DATEDIFF(expiry_date,CURDATE()) <= 30) AS expiring_soon,
       SUM(DATEDIFF(expiry_date,CURDATE()) BETWEEN 31 AND 90)                 AS expiring_3months,
       SUM(DATEDIFF(expiry_date,CURDATE()) > 90)                              AS ok
     FROM stock_in WHERE expiry_date IS NOT NULL"
)->fetch();

include VIEWS_PATH . '/inventory/expiry.php';