<?php

header('Content-Type: application/json');
require_once '../config/bootstrap.php';   // bootstrap calls Session::start() — no second session_start() needed

try {

    $action = $_GET['action'] ?? '';

    if ($action !== 'login') {
        jsonResponse(['success' => false, 'message' => 'Invalid request']);
    }

    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');

    $userModel = new UserModel();
    $user      = $userModel->findByEmail($email);

    if (!$user || !Security::verifyPassword($password, $user['password_hash'])) {
        jsonResponse(['success' => false, 'message' => 'Invalid email or password']);
    }

    // ── Regenerate session to prevent fixation ──────────────────────────────
    session_regenerate_id(true);

    // ── Store everything currentUser() needs ────────────────────────────────
    Session::set('logged_in',      true);
    Session::set('user_id',        (int) $user['id']);
    Session::set('user_name',      $user['first_name'] . ' ' . $user['last_name']);
    Session::set('user_email',     $user['email']);
    Session::set('user_role',      $user['role_name']);
    Session::set('user_role_label',$user['role_label']);

    // ── Also store the legacy $_SESSION['user'] key requireRole() checks ────
    $_SESSION['user'] = [
        'id'    => (int) $user['id'],
        'email' => $user['email'],
        'role'  => $user['role_name'],
    ];

    // Update last login timestamp
    $userModel->updateLastLogin((int) $user['id']);

    jsonResponse([
        'success'  => true,
        'message'  => 'Login successful',
        'redirect' => '/inventory-system/dashboard.php',
    ]);

} catch (Throwable $e) {
    http_response_code(500);
    jsonResponse(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}