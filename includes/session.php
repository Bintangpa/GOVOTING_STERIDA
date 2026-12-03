<?php
declare(strict_types=1);

/**
 * Manajemen session, CSRF protection, flash message, dan helper URL/output.
 */
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Menghitung base URL aplikasi relatif terhadap DocumentRoot Apache/XAMPP.
 */
function base_url(string $path = ''): string
{
    static $base = null;

    if ($base === null) {
        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: '') : '';
        $appRoot = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: '');

        if ($docRoot !== '' && str_starts_with(strtolower($appRoot), strtolower($docRoot))) {
            $relative = substr($appRoot, strlen($docRoot));
            $base = '/' . trim($relative, '/');
            if ($base === '/') {
                $base = '';
            }
        } else {
            $base = '';
        }
    }

    $cleanPath = ltrim($path, '/');
    return $cleanPath === '' ? ($base === '' ? '/' : $base . '/') : $base . '/' . $cleanPath;
}

/**
 * Escape HTML untuk mencegah XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect ke URL relatif dari root aplikasi.
 */
function redirect(string $path): never
{
    $target = str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')
        ? $path
        : base_url($path);
    header('Location: ' . $target);
    exit;
}

/**
 * Menyimpan pesan notifikasi sementara di session.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Mengambil lalu menghapus pesan flash dari session.
 */
function get_flash(): ?array
{
    if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Menghasilkan atau mengembalikan CSRF token aktif di session.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Input hidden HTML untuk form CSRF.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Memvalidasi CSRF token dari request POST.
 */
function verify_csrf(?string $token): bool
{
    if (!is_string($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Mengembalikan error dan menghentikan eksekusi bila CSRF tidak valid.
 */
function require_valid_csrf(string $redirectPath = 'index.php'): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf(is_string($token) ? $token : null)) {
        set_flash('error', 'Sesi formulir tidak valid atau kedaluwarsa. Silakan coba lagi.');
        redirect($redirectPath);
    }
}
