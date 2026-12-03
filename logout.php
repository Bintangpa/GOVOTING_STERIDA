<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';

$role = $_GET['role'] ?? '';

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        (bool) $params['secure'],
        (bool) $params['httponly']
    );
}
session_destroy();

session_start();
set_flash('success', 'Anda telah keluar dari sistem.');

if ($role === 'admin') {
    redirect('login_admin.php');
} elseif ($role === 'pemilih') {
    redirect('login_pemilih.php');
}

redirect('index.php');
