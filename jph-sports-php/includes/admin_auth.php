<?php
// admin/includes/admin_auth.php
// Admin session helpers
// Updated: added verify_admin_password() helper

require_once __DIR__ . '/../../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

function is_admin_logged_in(): bool {
    return isset($_SESSION['jph_admin_id']) && !empty($_SESSION['jph_admin_id']);
}

function current_admin(): ?array {
    if (!is_admin_logged_in()) return null;
    return [
        'id'         => $_SESSION['jph_admin_id'],
        'username'   => $_SESSION['jph_admin_username'] ?? '',
        'full_name'  => $_SESSION['jph_admin_fullname']  ?? '',
        'role'       => $_SESSION['jph_admin_role']      ?? 'admin',
        'avatar'     => strtoupper(substr($_SESSION['jph_admin_fullname'] ?? 'A', 0, 1)),
    ];
}

function require_admin(string $redirect = '../login.php'): void {
    if (!is_admin_logged_in()) {
        header('Location: ' . $redirect);
        exit;
    }
}

function require_super_admin(): void {
    require_admin();
    if (($_SESSION['jph_admin_role'] ?? '') !== 'super_admin') {
        header('Location: dashboard.php?error=access_denied');
        exit;
    }
}

function login_admin(array $admin): void {
    session_regenerate_id(true);
    $_SESSION['jph_admin_id']       = $admin['id'];
    $_SESSION['jph_admin_username'] = $admin['username'];
    $_SESSION['jph_admin_fullname'] = $admin['full_name'];
    $_SESSION['jph_admin_role']     = $admin['role'];
}

function logout_admin(): void {
    unset(
        $_SESSION['jph_admin_id'],
        $_SESSION['jph_admin_username'],
        $_SESSION['jph_admin_fullname'],
        $_SESSION['jph_admin_role']
    );
    session_destroy();
}

function admin_avatar_initials(string $name): string {
    $parts = explode(' ', trim($name));
    $init  = strtoupper(substr($parts[0], 0, 1));
    if (count($parts) > 1) $init .= strtoupper(substr(end($parts), 0, 1));
    return $init;
}

/**
 * Verify a plain-text password against an admin's stored hash.
 * Wraps PHP's password_verify for consistency.
 */
function verify_admin_password(string $plain, string $hash): bool {
    return password_verify($plain, $hash);
}
