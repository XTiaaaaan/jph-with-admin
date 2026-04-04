<?php
// ============================================================
//  includes/auth.php  –  Session / Auth helpers
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ---- Helpers -----------------------------------------------

function is_logged_in(): bool {
    return isset($_SESSION['jph_user_id']) && !empty($_SESSION['jph_user_id']);
}

function current_user(): ?array {
    if (!is_logged_in()) return null;
    return [
        'id'         => $_SESSION['jph_user_id'],
        'first_name' => $_SESSION['jph_first_name'] ?? '',
        'last_name'  => $_SESSION['jph_last_name']  ?? '',
        'email'      => $_SESSION['jph_email']       ?? '',
        'full_name'  => ($_SESSION['jph_first_name'] ?? '') . ' ' . ($_SESSION['jph_last_name'] ?? ''),
    ];
}

function require_login(string $redirect = 'login.php'): void {
    if (!is_logged_in()) {
        header('Location: ' . $redirect);
        exit;
    }
}

function login_user(array $user): void {
    session_regenerate_id(true);
    $_SESSION['jph_user_id']   = $user['id'];
    $_SESSION['jph_first_name'] = $user['first_name'];
    $_SESSION['jph_last_name']  = $user['last_name'];
    $_SESSION['jph_email']      = $user['email'];
}

function logout_user(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// ---- Password helpers --------------------------------------

function hash_password(string $plain): string {
    return password_hash($plain, PASSWORD_BCRYPT);
}

function verify_password(string $plain, string $hash): bool {
    return password_verify($plain, $hash);
}
