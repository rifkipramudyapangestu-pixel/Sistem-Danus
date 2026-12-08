<?php
// includes/auth_guard.php
// Inisialisasi sesi aman, proteksi CSRF, autentikasi penjual, dan idle timeout (SR-01, SR-02)

declare(strict_types=1);

const DANUS_SESSION_IDLE_TIMEOUT = 1800; // 30 menit (detik)

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');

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
 * Buat atau ambil CSRF token acak 64 karakter hex pada sesi aktif.
 */
function generate_csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Verifikasi CSRF token secara constant-time menggunakan hash_equals().
 */
function verify_csrf_token(?string $token): bool
{
    if (
        !is_string($token)
        || $token === ''
        || empty($_SESSION['csrf_token'])
        || !is_string($_SESSION['csrf_token'])
    ) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Hancurkan seluruh data sesi dan hapus cookie sesi dari browser.
 */
function destroy_user_session(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            [
                'expires'  => time() - 42000,
                'path'     => $params['path'] ?: '/',
                'domain'   => $params['domain'] ?: '',
                'secure'   => (bool) $params['secure'],
                'httponly' => (bool) $params['httponly'],
                'samesite' => $params['samesite'] ?: 'Lax',
            ]
        );
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/**
 * Wajibkan pengguna terautentikasi ber-role 'penjual' dengan idle timeout 30 menit.
 */
function require_seller_auth(): void
{
    if (!isset($_SESSION['user_id']) || (($_SESSION['role'] ?? '') !== 'penjual')) {
        header('Location: login.php');
        exit;
    }

    $lastActivity = $_SESSION['last_activity'] ?? null;
    if ($lastActivity === null || (time() - (int) $lastActivity) > DANUS_SESSION_IDLE_TIMEOUT) {
        destroy_user_session();
        header('Location: login.php?timeout=1');
        exit;
    }

    $_SESSION['last_activity'] = time();
}
