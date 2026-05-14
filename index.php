<?php
require_once 'config/bootstrap.php';

if (Session::isLoggedIn()) {
    header('Location: dashboard.php');
} else {
    header('Location: login.php');
}
exit;