<?php
require_once __DIR__ . '/config/bootstrap.php';
Session::destroy();
header('Location: /inventory-system/login.php');
exit;