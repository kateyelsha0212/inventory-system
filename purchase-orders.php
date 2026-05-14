<?php
require_once __DIR__ . '/config/bootstrap.php';
Session::requireAuth();

$poModel       = new PurchaseOrderModel();
$supplierModel = new SupplierModel();
$itemModel     = new ItemModel();

$filters = [
    'status'      => $_GET['status']      ?? '',
    'supplier_id' => $_GET['supplier_id'] ?? '',
];

$orders    = $poModel->getAll($filters);
$suppliers = $supplierModel->getAll();
$items     = $itemModel->getAll();

include VIEWS_PATH . '/inventory/purchase_orders.php';
