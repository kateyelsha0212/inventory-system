<?php
header('Content-Type: application/json');
require_once '../config/bootstrap.php';
Session::requireAuth();

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ── Upload profile picture ────────────────────────────────────────────────────
if ($action === 'upload_avatar') {

    if (empty($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
        jsonResponse(['success' => false, 'message' => 'No file uploaded or upload error.']);
    }

    $file     = $_FILES['avatar'];
    $allowed  = ['image/jpeg','image/png','image/gif','image/webp'];
    $maxSize  = 2 * 1024 * 1024; // 2 MB

    if (!in_array($file['type'], $allowed, true)) {
        jsonResponse(['success' => false, 'message' => 'Only JPG, PNG, GIF, or WEBP images are allowed.']);
    }

    if ($file['size'] > $maxSize) {
        jsonResponse(['success' => false, 'message' => 'Image must be under 2 MB.']);
    }

    $uploadDir = ROOT_PATH . '/assets/avatars/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'avatar_' . Session::get('user_id') . '_' . time() . '.' . strtolower($ext);
    $dest     = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        jsonResponse(['success' => false, 'message' => 'Failed to save image.']);
    }

    // Save path to DB
    $relativePath = 'assets/avatars/' . $filename;
    $db = Database::getInstance();
    $stmt = $db->prepare("UPDATE users SET avatar = ? WHERE id = ?");
    $stmt->execute([$relativePath, Session::get('user_id')]);

    // Update session so topbar reflects immediately
    Session::set('user_avatar', $relativePath);

    jsonResponse(['success' => true, 'avatar' => '/inventory-system/' . $relativePath]);
}

jsonResponse(['success' => false, 'message' => 'Unknown action']);