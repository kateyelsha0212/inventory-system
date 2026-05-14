<?php
/**
 * Session Manager
 */
class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) return;

        $lifetime = (int) Env::get('SESSION_LIFETIME', 7200);

        session_set_cookie_params([
            'lifetime' => $lifetime,
            'path'     => '/',
            'domain'   => '',
            'secure'   => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Strict',
        ]);

        session_name(Env::get('SESSION_NAME', 'abtc_session'));
        session_start();

        if (!isset($_SESSION['_initiated'])) {
            session_regenerate_id(true);
            $_SESSION['_initiated'] = true;
        }
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function destroy(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }

        session_destroy();
    }

    public static function flash(string $key, mixed $value = null): mixed
    {
        if ($value !== null) {
            $_SESSION['_flash'][$key] = $value;
            return null;
        }
        $val = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);
        return $val;
    }

    public static function isLoggedIn(): bool
    {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }

    public static function requireAuth(): void
    {
        if (!self::isLoggedIn()) {
            header('Location: /inventory-system/login.php');
            exit;
        }
    }

    /**
     * Checks user_role (set by auth.php via Session::set) — not the legacy $_SESSION['user'] key
     */
    public static function requireRole(string ...$roles): void
    {
        self::requireAuth();

        // Support both storage locations for role
        $role = $_SESSION['user_role']           // set by fixed auth.php
             ?? ($_SESSION['user']['role'] ?? null); // legacy fallback

        if (!in_array($role, $roles, true)) {
            http_response_code(403);
            echo '<h1>403 — Access Denied</h1><p>You do not have permission to view this page.</p>';
            exit;
        }
    }
}