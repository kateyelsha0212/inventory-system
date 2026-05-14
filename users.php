<?php
require_once __DIR__ . '/config/bootstrap.php';
Session::requireRole('admin');

$userModel = new UserModel();
$users     = $userModel->getAll() ?: [];
$roles     = $userModel->getRoles() ?: [];

include VIEWS_PATH . '/users/list.php';