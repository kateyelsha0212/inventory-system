<?php
/**
 * api/users.php — DEBUG VERSION
 * Upload this temporarily to see the exact error
 */
ob_start();
require_once '../config/bootstrap.php';
ob_end_clean();

header('Content-Type: application/json; charset=UTF-8');

// Manual role check - returns JSON (not HTML)
if (!Session::isLoggedIn()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Not logged in.']);
    exit;
}

$role = $_SESSION['user_role'] ?? ($_SESSION['user']['role'] ?? null);
if ($role !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied. Role is: ' . $role]);
    exit;
}

$action = $_POST['action'] ?? $_POST['form_action'] ?? $_GET['action'] ?? '';
$token  = $_POST['csrf_token'] ?? '';
$sessionToken = $_SESSION['csrf_token'] ?? '';

if (in_array($action, ['create', 'update', 'delete'])) {
    if (!Security::verifyCsrfToken($token)) {
        http_response_code(403);
        echo json_encode([
            'success'       => false,
            'message'       => 'CSRF token mismatch.',
            'token_sent'    => substr($token, 0, 10) . '...',
            'token_session' => substr($sessionToken, 0, 10) . '...',
            'token_time'    => $_SESSION['csrf_token_time'] ?? 'not set',
            'time_now'      => time(),
        ]);
        exit;
    }
}

$userModel = new UserModel();

try {

    if ($action === 'get') {
        $id   = (int) ($_GET['id'] ?? 0);
        $user = $userModel->findById($id);
        if (!$user) jsonResponse(['success' => false, 'message' => 'User not found.']);
        jsonResponse(['success' => true, 'user' => [
            'id'         => $user['id'],
            'first_name' => $user['first_name'],
            'last_name'  => $user['last_name'],
            'email'      => $user['email'],
            'role_id'    => $user['role_id'],
            'is_active'  => $user['is_active'],
        ]]);
    }

    if ($action === 'create') {
        $firstName = Security::sanitizeString($_POST['first_name'] ?? '');
        $lastName  = Security::sanitizeString($_POST['last_name']  ?? '');
        $email     = Security::sanitizeEmail($_POST['email']       ?? '');
        $roleId    = Security::sanitizeInt($_POST['role_id']       ?? 0);
        $password  = $_POST['password']         ?? '';
        $confirm   = $_POST['password_confirm'] ?? '';

        if (!$firstName || !$lastName) jsonResponse(['success' => false, 'message' => 'First and last name are required.']);
        if (!$email || !Security::validateEmail($email)) jsonResponse(['success' => false, 'message' => 'A valid email address is required.']);
        if (!$roleId) jsonResponse(['success' => false, 'message' => 'Please select a role.']);
        if (strlen($password) < 8) jsonResponse(['success' => false, 'message' => 'Password must be at least 8 characters.']);
        if ($password !== $confirm) jsonResponse(['success' => false, 'message' => 'Passwords do not match.']);

        $db   = Database::getInstance();
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        if ($stmt->fetch()) jsonResponse(['success' => false, 'message' => 'That email address is already in use.']);

        $id = $userModel->create([
            'role_id'    => $roleId,
            'first_name' => $firstName,
            'last_name'  => $lastName,
            'email'      => $email,
            'password'   => $password,
        ]);

        logAudit('CREATE', 'users', $id, null, ['first_name' => $firstName, 'last_name' => $lastName, 'email' => $email]);
        jsonResponse(['success' => true, 'message' => 'User created successfully.']);
    }

    if ($action === 'update') {
        $id        = Security::sanitizeInt($_POST['id']            ?? 0);
        $firstName = Security::sanitizeString($_POST['first_name'] ?? '');
        $lastName  = Security::sanitizeString($_POST['last_name']  ?? '');
        $email     = Security::sanitizeEmail($_POST['email']       ?? '');
        $roleId    = Security::sanitizeInt($_POST['role_id']       ?? 0);
        $isActive  = Security::sanitizeInt($_POST['is_active']     ?? 1);
        $password  = $_POST['password'] ?? '';

        if (!$id)                  jsonResponse(['success' => false, 'message' => 'Invalid user ID.']);
        if (!$firstName || !$lastName) jsonResponse(['success' => false, 'message' => 'First and last name are required.']);
        if (!$email || !Security::validateEmail($email)) jsonResponse(['success' => false, 'message' => 'A valid email address is required.']);
        if ($password && strlen($password) < 8) jsonResponse(['success' => false, 'message' => 'New password must be at least 8 characters.']);

        $old  = $userModel->findById($id);
        $data = ['first_name' => $firstName, 'last_name' => $lastName, 'email' => $email, 'role_id' => $roleId, 'is_active' => $isActive];
        if ($password) $data['password'] = $password;

        $userModel->update($id, $data);
        logAudit('UPDATE', 'users', $id, $old, $data);
        jsonResponse(['success' => true, 'message' => 'User updated successfully.']);
    }

    if ($action === 'delete') {
        $id = Security::sanitizeInt($_POST['id'] ?? 0);
        if (!$id) jsonResponse(['success' => false, 'message' => 'Invalid user ID.']);
        if ($id === (int) Session::get('user_id')) jsonResponse(['success' => false, 'message' => 'You cannot delete your own account.']);

        $db   = Database::getInstance();
        $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);
        logAudit('DELETE', 'users', $id);
        jsonResponse(['success' => true, 'message' => 'User deleted.']);
    }

    jsonResponse(['success' => false, 'message' => 'Unknown action: ' . htmlspecialchars($action)]);

} catch (Throwable $e) {
    jsonResponse(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}