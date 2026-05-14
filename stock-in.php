<?php
require_once __DIR__ . '/config/bootstrap.php';
Session::requireAuth();

$itemModel  = new ItemModel();
$stockModel = new StockModel();

$preselect = Security::sanitizeInt($_GET['item_id'] ?? 0);
$items     = $itemModel->getAll() ?: [];
$suppliers = $stockModel->getSuppliers() ?: [];
$recent    = $stockModel->getStockInList(['limit' => 20]) ?: [];

include VIEWS_PATH . '/inventory/stock_in.php';