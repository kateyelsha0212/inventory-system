<?php
ob_start();
require_once '../config/bootstrap.php';
ob_end_clean();

header('Content-Type: application/json; charset=UTF-8');

if (!Session::isLoggedIn()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Not logged in.']);
    exit;
}

$action = $_POST['action'] ?? $_POST['form_action'] ?? $_GET['action'] ?? '';

try {
    $controller = new InventoryController();

    if ($action === 'stock_in') {
    $controller->processStockIn();
} elseif ($action === 'stock_out') {
    $controller->processStockOut();
} elseif ($action === 'recent_out') {
    $controller->getRecentStockOut();
} elseif ($action === 'recent_in') {
    $controller->getRecentStockIn();
} else {
        jsonResponse(['success' => false, 'message' => 'Unknown action: ' . htmlspecialchars($action)]);
    }
} catch (Throwable $e) {
    jsonResponse(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}