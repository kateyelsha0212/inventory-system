<?php
require_once __DIR__ . '/config/bootstrap.php';
Session::requireAuth();

$itemModel  = new ItemModel();
$stockModel = new StockModel();

$filters = [
    'search'       => $_GET['search']      ?? '',
    'category_id'  => $_GET['category_id'] ?? '',
    'stock_status' => $_GET['stock_status'] ?? '',
];

$items      = $itemModel->getAll($filters);
$categories = $itemModel->getCategories();
$lowStock   = $itemModel->getLowStockItems();

include VIEWS_PATH . '/inventory/list.php';