<?php
/**
 * Security Class
 * Handles CSRF tokens, XSS prevention, input sanitization
 */
class Security
{
    // ----------------------------------------------------------------
    // CSRF
    // ----------------------------------------------------------------
    public static function generateCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token']      = bin2hex(random_bytes(32));
            $_SESSION['csrf_token_time'] = time();
        }
        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrfToken(string $token): bool
    {
        $expiry = (int) Env::get('CSRF_TOKEN_EXPIRY', 3600);

        if (
            empty($_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $token) ||
            (time() - ($_SESSION['csrf_token_time'] ?? 0)) > $expiry
        ) {
            return false;
        }

        return true;
    }

    public static function csrfField(): string
    {
        $token = self::generateCsrfToken();
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function requireCsrf(): void
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!self::verifyCsrfToken($token)) {
            http_response_code(403);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['success' => false, 'message' => 'Security token expired. Please refresh the page and try again.']);
            exit;
        }
    }

    // ----------------------------------------------------------------
    // XSS
    // ----------------------------------------------------------------
    public static function escape(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    // ----------------------------------------------------------------
    // Input sanitization
    // ----------------------------------------------------------------
    public static function sanitizeString(mixed $val): string
    {
        return trim(strip_tags((string) $val));
    }

    public static function sanitizeInt(mixed $val): int
    {
        return (int) filter_var($val, FILTER_SANITIZE_NUMBER_INT);
    }

    public static function sanitizeFloat(mixed $val): float
    {
        return (float) filter_var($val, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    }

    public static function sanitizeEmail(mixed $val): string|false
    {
        return filter_var(trim((string) $val), FILTER_SANITIZE_EMAIL);
    }

    public static function validateEmail(string $email): bool
    {
        return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
    }

    // ----------------------------------------------------------------
    // Password
    // ----------------------------------------------------------------
    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost'   => 4,
            'threads'     => 1,
        ]);
    }

    public static function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    // ----------------------------------------------------------------
    // IP Address
    // ----------------------------------------------------------------
    public static function getClientIp(): string
    {
        $keys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
        foreach ($keys as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = trim(explode(',', $_SERVER[$key])[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
            }
        }
        return '0.0.0.0';
    }
}