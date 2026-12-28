<?php
// api/pembeli_login.php
// Endpoint POST Publik Autentikasi Pembeli, Lockout 5x/15 Menit, & Penerbitan Bearer Token (Tahap M-1: SR-01, SR-02, DD-06)

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/api_token.php';

danus_api_require_methods(['POST']);

require_once dirname(__DIR__) . '/config/database.php';

$body = danus_api_read_json_body();

$email      = is_string($body['email'] ?? null) ? strtolower(trim($body['email'])) : '';
$password   = is_string($body['password'] ?? null) ? $body['password'] : '';
$deviceName = null;
if (is_string($body['device_name'] ?? null)) {
    $trimmedDevice = trim($body['device_name']);
    if ($trimmedDevice !== '') {
        $deviceName = function_exists('mb_substr')
            ? mb_substr($trimmedDevice, 0, 100, 'UTF-8')
            : substr($trimmedDevice, 0, 100);
    }
}

$fieldErrors = [];
if ($email === '') {
    $fieldErrors['email'] = 'Email wajib diisi.';
}
if ($password === '') {
    $fieldErrors['password'] = 'Kata sandi wajib diisi.';
}

if (!empty($fieldErrors)) {
    danus_api_send_json(400, [
        'status'  => 'error',
        'message' => 'Data yang dikirim tidak valid.',
        'errors'  => $fieldErrors,
    ]);
}

try {
    $stmtUser = $pdo->prepare(
        'SELECT id, nama_lengkap, email, password_hash, no_wa, role,
                failed_login_attempts, locked_until,
                CASE
                    WHEN locked_until IS NOT NULL AND locked_until > NOW()
                    THEN TIMESTAMPDIFF(SECOND, NOW(), locked_until)
                    ELSE 0
                END AS lock_remaining_seconds
         FROM users
         WHERE email = :email
         LIMIT 1'
    );
    $stmtUser->execute([':email' => $email]);
    $user = $stmtUser->fetch();

    if (!$user) {
        catatLogAktivitas(
            $pdo,
            null,
            'guest',
            'LOGIN_FAILED',
            'users',
            null,
            null,
            [
                'email'    => $email,
                'endpoint' => 'api/pembeli_login.php',
                'reason'   => 'invalid_credentials',
            ],
            'DENIED'
        );

        danus_api_send_json(401, [
            'status'  => 'error',
            'message' => 'Email atau kata sandi salah.',
        ]);
    }

    $userId               = (int) $user['id'];
    $userRole             = (string) $user['role'];
    $lockRemainingSeconds = (int) $user['lock_remaining_seconds'];

    if ($lockRemainingSeconds > 0) {
        catatLogAktivitas(
            $pdo,
            $userId,
            $userRole,
            'LOGIN_FAILED',
            'users',
            $userId,
            null,
            [
                'email'             => $email,
                'endpoint'          => 'api/pembeli_login.php',
                'reason'            => 'account_locked',
                'remaining_seconds' => $lockRemainingSeconds,
            ],
            'DENIED'
        );

        danus_api_send_json(
            429,
            [
                'status'              => 'error',
                'message'             => 'Akun dikunci sementara karena terlalu banyak percobaan gagal. Silakan coba lagi nanti.',
                'retry_after_seconds' => $lockRemainingSeconds,
            ],
            ['Retry-After' => (string) $lockRemainingSeconds]
        );
    }

    if (!password_verify($password, (string) $user['password_hash'])) {
        $hasExpiredLock = ($user['locked_until'] !== null && $lockRemainingSeconds === 0);
        $attempts       = $hasExpiredLock ? 1 : ((int) $user['failed_login_attempts'] + 1);

        if ($attempts >= 5) {
            $stmtLock = $pdo->prepare(
                'UPDATE users
                 SET failed_login_attempts = :attempts,
                     locked_until = DATE_ADD(NOW(), INTERVAL 15 MINUTE)
                 WHERE id = :id'
            );
            $stmtLock->execute([
                ':attempts' => $attempts,
                ':id'       => $userId,
            ]);

            catatLogAktivitas(
                $pdo,
                $userId,
                $userRole,
                'LOGIN_FAILED',
                'users',
                $userId,
                null,
                [
                    'email'                 => $email,
                    'endpoint'              => 'api/pembeli_login.php',
                    'failed_login_attempts' => $attempts,
                    'locked_minutes'        => 15,
                ],
                'DENIED'
            );

            danus_api_send_json(
                429,
                [
                    'status'              => 'error',
                    'message'             => 'Terlalu banyak percobaan login gagal. Akun Anda dikunci sementara selama 15 menit.',
                    'retry_after_seconds' => 900,
                ],
                ['Retry-After' => '900']
            );
        }

        $stmtFail = $pdo->prepare(
            'UPDATE users
             SET failed_login_attempts = :attempts,
                 locked_until = NULL
             WHERE id = :id'
        );
        $stmtFail->execute([
            ':attempts' => $attempts,
            ':id'       => $userId,
        ]);

        catatLogAktivitas(
            $pdo,
            $userId,
            $userRole,
            'LOGIN_FAILED',
            'users',
            $userId,
            null,
            [
                'email'                 => $email,
                'endpoint'              => 'api/pembeli_login.php',
                'failed_login_attempts' => $attempts,
            ],
            'DENIED'
        );

        danus_api_send_json(401, [
            'status'  => 'error',
            'message' => 'Email atau kata sandi salah.',
        ]);
    }

    if ($userRole !== 'pembeli') {
        catatLogAktivitas(
            $pdo,
            $userId,
            $userRole,
            'ACCESS_DENIED',
            'users',
            $userId,
            null,
            [
                'email'    => $email,
                'endpoint' => 'api/pembeli_login.php',
                'reason'   => 'role_not_pembeli',
            ],
            'DENIED'
        );

        danus_api_send_json(403, [
            'status'  => 'error',
            'message' => 'Akses ditolak. Akun penjual hanya dapat masuk melalui Web Dashboard Penjual.',
        ]);
    }

    // Login valid untuk role 'pembeli': reset lockout dan terbitkan Bearer Token
    $stmtReset = $pdo->prepare(
        'UPDATE users
         SET failed_login_attempts = 0,
             locked_until = NULL
         WHERE id = :id'
    );
    $stmtReset->execute([':id' => $userId]);

    $tokenData = danus_api_create_token($pdo, $userId, $deviceName);

    catatLogAktivitas(
        $pdo,
        $userId,
        'pembeli',
        'LOGIN_SUCCESS',
        'users',
        $userId,
        null,
        [
            'email'       => $email,
            'channel'     => 'mobile_api',
            'device_name' => $deviceName,
        ],
        'ALLOWED'
    );

    danus_api_send_json(200, [
        'status'  => 'success',
        'message' => 'Login berhasil.',
        'data'    => [
            'token_type'   => $tokenData['token_type'],
            'access_token' => $tokenData['access_token'],
            'expires_at'   => $tokenData['expires_at'],
            'user'         => [
                'id'           => $userId,
                'nama_lengkap' => (string) $user['nama_lengkap'],
                'email'        => (string) $user['email'],
                'no_wa'        => (string) $user['no_wa'],
                'role'         => $userRole,
            ],
        ],
    ]);
} catch (PDOException $e) {
    error_log('Buyer API login failed: ' . $e->getMessage());
    danus_api_send_json(500, [
        'status'  => 'error',
        'message' => 'Terjadi kesalahan pada server. Silakan coba lagi nanti.',
    ]);
}
