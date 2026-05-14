<?php
/**
 * Global helper functions
 */

function e(mixed $val): string
{
    return Security::escape($val);
}

function redirect(string $url): never
{
    header("Location: {$url}");
    exit;
}

function jsonResponse(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function formatNumber(float $n, int $dec = 0): string
{
    return number_format($n, $dec);
}

function formatMoney(float $amount): string
{
    return '&#8369; ' . number_format($amount, 2);
}

function timeAgo(string $datetime): string
{
    $diff = time() - strtotime($datetime);
    return match (true) {
        $diff < 60     => 'just now',
        $diff < 3600   => floor($diff / 60) . 'm ago',
        $diff < 86400  => floor($diff / 3600) . 'h ago',
        $diff < 604800 => floor($diff / 86400) . 'd ago',
        default        => date('M j, Y', strtotime($datetime)),
    };
}

function stockStatusBadge(string $status): string
{
    return match ($status) {
        'out_of_stock' => '<span class="badge badge-danger">Out of Stock</span>',
        'low_stock'    => '<span class="badge badge-warning">Low Stock</span>',
        default        => '<span class="badge badge-success">Adequate</span>',
    };
}

function isAjax(): bool
{
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Returns the current logged-in user from session.
 * Includes 'avatar' so topbar/sidebar can show profile pictures.
 */
function currentUser(): array
{
    return [
        'id'         => Session::get('user_id'),
        'name'       => Session::get('user_name'),
        'email'      => Session::get('user_email'),
        'role'       => Session::get('user_role'),
        'role_label' => Session::get('user_role_label'),
        'avatar'     => Session::get('user_avatar'),   // null if no photo uploaded
    ];
}

function logAudit(string $action, string $module, ?int $targetId = null, ?array $old = null, ?array $new = null): void
{
    try {
        $db   = Database::getInstance();
        $stmt = $db->prepare(
            "INSERT INTO audit_logs (user_id, action, module, target_id, old_values, new_values, ip_address, user_agent)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            Session::get('user_id'),
            $action,
            $module,
            $targetId,
            $old  ? json_encode($old)  : null,
            $new  ? json_encode($new)  : null,
            Security::getClientIp(),
            $_SERVER['HTTP_USER_AGENT'] ?? '',
        ]);
    } catch (Throwable) {
        // Never let audit logging crash the app
    }
}

// ── Shorthand aliases ─────────────────────────────────────────────────────────

function fmtNum(float $n, int $dec = 0): string
{
    return formatNumber($n, $dec);
}

function fmtMoney(float $amount): string
{
    return formatMoney($amount);
}