<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/helpers.php';

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('aureum_sid');
    session_start();
}

start_secure_session();

const ROLE_PERMISSIONS = [
    'Super Admin' => [
        'view_dashboard', 'view_transactions', 'create_transaction', 'edit_transaction', 'delete_transaction',
        'manage_budgets', 'delete_budget', 'manage_categories', 'manage_accounts', 'manage_invoices',
        'export_reports', 'manage_users', 'manage_organization',
    ],
    'Administrator' => [
        'view_dashboard', 'view_transactions', 'create_transaction', 'edit_transaction', 'delete_transaction',
        'manage_budgets', 'delete_budget', 'manage_categories', 'manage_accounts', 'manage_invoices',
        'export_reports', 'manage_users', 'manage_organization',
    ],
    'Finance Manager' => [
        'view_dashboard', 'view_transactions', 'create_transaction', 'edit_transaction', 'delete_transaction',
        'manage_budgets', 'delete_budget', 'manage_categories', 'manage_accounts', 'manage_invoices',
        'export_reports',
    ],
    'Accountant' => [
        'view_dashboard', 'view_transactions', 'create_transaction', 'edit_transaction',
        'manage_budgets', 'manage_invoices', 'export_reports',
    ],
    'Regular User' => [
        'view_dashboard', 'view_transactions', 'create_transaction', 'export_reports',
    ],
];

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $cached = null;
    if ($cached !== null && (int) $cached['id'] === (int) $_SESSION['user_id']) {
        return $cached;
    }
    $stmt = db()->prepare(
        'SELECT u.id, u.organization_id, u.full_name, u.email, u.role, u.avatar_initials, u.is_active,
                o.name AS organization_name, o.currency, o.kra_pin
         FROM users u
         INNER JOIN organizations o ON o.id = u.organization_id
         WHERE u.id = ? AND u.is_active = 1
         LIMIT 1'
    );
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        $_SESSION = [];
        return null;
    }
    $cached = $user;
    return $cached;
}

function has_permission(string $permission): bool
{
    $user = current_user();
    if (!$user) {
        return false;
    }
    $role = $user['role'] ?? 'Regular User';
    return in_array($permission, ROLE_PERMISSIONS[$role] ?? [], true);
}

function require_auth(): array
{
    $user = current_user();
    if (!$user) {
        if (is_api_request()) {
            json_error('Authentication required.', 401);
        }
        header('Location: ' . base_url('login.php'));
        exit;
    }
    return $user;
}

function require_permission(string $permission): array
{
    $user = require_auth();
    if (!has_permission($permission)) {
        if (is_api_request()) {
            json_error('You do not have permission to perform this action (' . $permission . ').', 403);
        }
        http_response_code(403);
        exit('Access denied: insufficient role permissions.');
    }
    return $user;
}

function login_user_session(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['organization_id'] = (int) $user['organization_id'];
    $_SESSION['role'] = $user['role'];
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$user['id']]);
}

function make_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $initials .= mb_strtoupper(mb_substr($p, 0, 1));
    }
    return $initials !== '' ? $initials : 'AU';
}
