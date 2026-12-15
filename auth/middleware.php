<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id'], $_SESSION['role']);
}

function current_user_id(): int
{
    return (int) ($_SESSION['user_id'] ?? 0);
}

function current_role(): string
{
    return (string) ($_SESSION['role'] ?? '');
}

function require_login(): void
{
    global $pdo;
    if (!is_logged_in()) {
        redirect(BASE_URL . '/auth/login.php');
    }
    $stmt = $pdo->prepare('SELECT status_akun, role FROM users WHERE id = :id');
    $stmt->execute([':id' => current_user_id()]);
    $user = $stmt->fetch();
    if (!$user || $user['status_akun'] !== 'aktif') {
        $_SESSION = [];
        session_destroy();
        session_start();
        flash_set('danger', 'Akun Anda tidak aktif atau tidak ditemukan.');
        redirect(BASE_URL . '/auth/login.php');
    }
    $_SESSION['role'] = $user['role'];
}

function require_role($roles): void
{
    require_login();
    $roles = (array) $roles;
    if (!in_array(current_role(), $roles, true)) {
        http_response_code(403);
        $pageTitle = 'Akses ditolak';
        require __DIR__ . '/../includes/header.php';
        echo '<div class="alert alert-danger mt-4"><h4 class="alert-heading">403 Akses ditolak</h4>'
           . '<p class="mb-0">Anda tidak memiliki hak akses ke halaman ini.</p></div>';
        require __DIR__ . '/../includes/footer.php';
        exit;
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}
