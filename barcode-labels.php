<?php
require_once __DIR__ . '/config/bootstrap.php';
Session::requireAuth();

// Admin-only page
$user = currentUser();
$role = $user['role'] ?? '';
if ($role !== 'admin') {
    http_response_code(403);
    include VIEWS_PATH . '/403.php';
    exit;
}

$pageTitle = 'Barcode Labels';
$extraHead = '<meta name="csrf-token" content="' . Security::generateCsrfToken() . '">';

// Load all items that have a barcode (auto-synced from DB)
$itemModel  = new ItemModel();
$items      = $itemModel->getAll([]);   // all items, no filter

include VIEWS_PATH . '/partials/head.php';
include VIEWS_PATH . '/inventory/barcode_labels.php';
include VIEWS_PATH . '/partials/footer.php';
