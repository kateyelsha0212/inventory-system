<?php
/**
 * User Management Controller (Admin only)
 */
class UserController
{
    private UserModel $users;

    public function __construct()
    {
        $this->users = new UserModel();
    }

    public function listUsers(): void
    {
        Session::requireRole('admin');
        $users = $this->users->getAll();
        $roles = $this->users->getRoles();
        include VIEWS_PATH . '/users/list.php';
    }

    public function createUser(): void
    {
        Session::requireRole('admin');
        Security::requireCsrf();

        $email = Security::sanitizeEmail($_POST['email'] ?? '');
        if (!Security::validateEmail($email)) {
            jsonResponse(['success' => false, 'message' => 'Invalid email address.'], 422);
        }
        if (strlen($_POST['password'] ?? '') < 8) {
            jsonResponse(['success' => false, 'message' => 'Password must be at least 8 characters.'], 422);
        }

        try {
            $id = $this->users->create($_POST);
            logAudit('CREATE', 'users', $id, null, [
                'email'   => $email,
                'role_id' => $_POST['role_id'] ?? '',
            ]);
            jsonResponse(['success' => true, 'message' => 'User created successfully.', 'id' => $id]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                jsonResponse(['success' => false, 'message' => 'Email address already in use.'], 409);
            }
            throw $e;
        }
    }

    public function updateUser(): void
    {
        Session::requireRole('admin');
        Security::requireCsrf();

        $id   = Security::sanitizeInt($_POST['id'] ?? 0);
        $old  = $this->users->findById($id);
        if (!$old) {
            jsonResponse(['success' => false, 'message' => 'User not found.'], 404);
        }

        // Prevent de-activating your own account
        if ($id === (int) Session::get('user_id') && isset($_POST['is_active']) && $_POST['is_active'] == 0) {
            jsonResponse(['success' => false, 'message' => 'You cannot deactivate your own account.'], 403);
        }

        $this->users->update($id, $_POST);
        logAudit('UPDATE', 'users', $id, $old, $_POST);
        jsonResponse(['success' => true, 'message' => 'User updated successfully.']);
    }

    public function getUserJson(): void
    {
        Session::requireRole('admin');
        $id   = Security::sanitizeInt($_GET['id'] ?? 0);
        $user = $this->users->findById($id);
        if (!$user) {
            jsonResponse(['success' => false, 'message' => 'User not found.'], 404);
        }
        unset($user['password_hash']);
        jsonResponse(['success' => true, 'user' => $user]);
    }
}
