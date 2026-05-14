<?php
/**
 * Auth Controller — Login / Logout
 */
class AuthController
{
    private UserModel $users;
    private int $maxAttempts;
    private int $lockoutDuration;

    public function __construct()
    {
        $this->users           = new UserModel();
        $this->maxAttempts     = (int) Env::get('MAX_LOGIN_ATTEMPTS', 5);
        $this->lockoutDuration = (int) Env::get('LOCKOUT_DURATION', 900);
    }

    public function showLogin(): void
    {
        if (Session::isLoggedIn()) redirect('/inventory-system/dashboard.php');
        include VIEWS_PATH . '/auth/login.php';
    }

    public function handleLogin(): void
    {
        Security::requireCsrf();

        $email    = Security::sanitizeEmail($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        // Brute-force check
        $attemptKey  = 'login_attempts_' . md5($email);
        $lockoutKey  = 'login_lockout_'  . md5($email);
        $lockoutTime = Session::get($lockoutKey, 0);

        if ($lockoutTime && time() < $lockoutTime) {
            $remaining = ceil(($lockoutTime - time()) / 60);
            jsonResponse([
                'success' => false,
                'message' => "Too many failed attempts. Please wait {$remaining} minute(s).",
            ], 429);
        }

        if (!Security::validateEmail($email)) {
            jsonResponse(['success' => false, 'message' => 'Invalid email address.'], 422);
        }

        $user = $this->users->findByEmail($email);

        if (!$user || !Security::verifyPassword($password, $user['password_hash'])) {
            $attempts = (int) Session::get($attemptKey, 0) + 1;
            Session::set($attemptKey, $attempts);

            if ($attempts >= $this->maxAttempts) {
                Session::set($lockoutKey, time() + $this->lockoutDuration);
                Session::set($attemptKey, 0);
            }

            $left = max(0, $this->maxAttempts - $attempts);
            logAudit('LOGIN_FAILED', 'auth', null, ['email' => $email]);
            jsonResponse([
                'success' => false,
                'message' => "Invalid credentials. {$left} attempt(s) remaining.",
            ], 401);
        }

        // Successful login
        Session::remove($attemptKey);
        Session::remove($lockoutKey);
        session_regenerate_id(true);

        Session::set('logged_in', true);  
        Session::set('user_id',         (int) $user['id']);
        Session::set('user_name',       $user['first_name'] . ' ' . $user['last_name']);
        Session::set('user_email',      $user['email']);
        Session::set('user_role',       $user['role_name']);
        Session::set('user_role_label', $user['role_label']);

        $this->users->updateLastLogin((int) $user['id']);
        logAudit('LOGIN', 'auth');

        jsonResponse(['success' => true, 'redirect' => '/dashboard.php']);
    }

    public function handleLogout(): void
    {
        logAudit('LOGOUT', 'auth');
        Session::destroy();
        redirect('/inventory-system/login.php');
    }
}