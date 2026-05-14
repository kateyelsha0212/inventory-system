<?php
require_once __DIR__ . '/config/bootstrap.php';
Session::requireRole('admin', 'inventory_officer');

$auditModel = new AuditModel();
$filters    = [
    'date_from' => $_GET['date_from'] ?? date('Y-m-01'),
    'date_to'   => $_GET['date_to']   ?? date('Y-m-d'),
    'module'    => $_GET['module']    ?? '',
];
$logs = $auditModel->getAll($filters) ?: [];

include VIEWS_PATH . '/reports/audit_logs.php';