<?php
require_once __DIR__ . '/config/bootstrap.php';
Session::requireAuth();

$stockModel = new StockModel();

$filters = [
    'date_from' => $_GET['date_from'] ?? date('Y-m-01'),
    'date_to'   => $_GET['date_to']   ?? date('Y-m-d'),
];

$stockIn  = $stockModel->getStockInList($filters)  ?: [];
$stockOut = $stockModel->getStockOutList($filters) ?: [];

include VIEWS_PATH . '/inventory/history.php';