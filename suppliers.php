<?php
require_once __DIR__ . '/config/bootstrap.php';
Session::requireAuth();

$supplierModel = new SupplierModel();
$suppliers     = $supplierModel->getAll(false);

include VIEWS_PATH . '/inventory/suppliers.php';
