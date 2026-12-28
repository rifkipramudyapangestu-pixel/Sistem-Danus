<?php
// api/pembeli_register.php
// Endpoint POST Publik Registrasi Akun Pembeli Mobile App (Tahap M-1: WP 1.3.2, R-01, SR-02, SR-07)

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/api_token.php';

danus_api_require_methods(['POST']);

require_once dirname(__DIR__) . '/config/database.php';

$body = danus_api_read_json_body();

$strLen = static function (string $value): int {
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
};

$namaLengkap     = is_string($body['nama_lengkap'] ?? null) ? trim($body['nama_lengkap']) : '';
$email           = is_string($body['email'] ?? null) ? strtolower(trim($body['email'])) : '';
$noWaRaw         = is_string($body['no_wa'] ?? null) ? trim($body['no_wa']) : '';
$noWa            = preg_replace('/[\s\-]+/', '', $noWaRaw) ?? '';
$password        = is_string($body['password'] ?? null) ? $body['password'] : '';
$confirmPassword = is_string($body['confirm_password'] ?? null) ? $body['confirm_password'] : '';

$fieldErrors = [];

if ($namaLengkap === '') {
    $fieldErrors['nama_lengkap'] = 'Nama lengkap wajib diisi.';
} elseif ($strLen($namaLengkap) < 3 || $strLen($namaLengkap) > 100) {
    $fieldErrors['nama_lengkap'] = 'Nama lengkap harus antara 3 sampai 100 karakter.';
}

if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    $fieldErrors['email'] = 'Format alamat email tidak valid.';
} elseif (strlen($email) > 100) {
    $fieldErrors['email'] = 'Alamat email maksimal 100 karakter.';
}

if ($noWa === '' || preg_match('/^[0-9]{10,15}$/', $noWa) !== 1) {
    $fieldErrors['no_wa'] = 'Nomor WhatsApp wajib diisi dan terdiri dari 10 sampai 15 digit angka.';
}

if ($password === '') {
    $fieldErrors['password'] = 'Kata sandi wajib diisi.';
} elseif ($strLen($password) < 8) {
    $fieldErrors['password'] = 'Kata sandi minimal harus 8 karakter.';
}

if ($confirmPassword === '') {
    $fieldErrors['confirm_password'] = 'Konfirmasi kata sandi wajib diisi.';
} elseif (!hash_equals($password, $confirmPassword)) {
    $fieldErrors['confirm_password'] = 'Konfirmasi kata sandi tidak cocok.';
}

if (!empty($fieldErrors)) {
    danus_api_send_json(400, [
        'status'  => 'error',
        'message' => 'Data yang dikirim tidak valid.',
        'errors'  => $fieldErrors,
    ]);
}

try {
    $stmtCheck = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $stmtCheck->execute([':email' => $email]);

    if ($stmtCheck->fetch()) {
        danus_api_send_json(409, [
            'status'  => 'error',
            'message' => 'Email sudah terdaftar. Silakan gunakan email lain atau masuk ke akun Anda.',
        ]);
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    // Secure Defaults: paksa role = 'pembeli' dan nama_organisasi = NULL di server
    $stmtInsert = $pdo->prepare(
        'INSERT INTO users
            (nama_lengkap, nama_organisasi, email, password_hash, no_wa, role)
         VALUES
            (:nama_lengkap, NULL, :email, :password_hash, :no_wa, :role)'
    );
    $stmtInsert->execute([
        ':nama_lengkap'  => $namaLengkap,
        ':email'         => $email,
        ':password_hash' => $passwordHash,
        ':no_wa'         => $noWa,
        ':role'          => 'pembeli',
    ]);

    $newUserId = (int) $pdo->lastInsertId();

    catatLogAktivitas(
        $pdo,
        $newUserId,
        'pembeli',
        'REGISTER_BUYER',
        'users',
        $newUserId,
        null,
        [
            'nama_lengkap' => $namaLengkap,
            'email'        => $email,
            'no_wa'        => $noWa,
            'role'         => 'pembeli',
        ],
        'ALLOWED'
    );

    danus_api_send_json(201, [
        'status'  => 'success',
        'message' => 'Registrasi akun pembeli berhasil. Silakan masuk menggunakan email dan kata sandi Anda.',
        'data'    => [
            'user' => [
                'id'           => $newUserId,
                'nama_lengkap' => $namaLengkap,
                'email'        => $email,
                'no_wa'        => $noWa,
                'role'         => 'pembeli',
            ],
        ],
    ]);
} catch (PDOException $e) {
    if ((string) $e->getCode() === '23000') {
        danus_api_send_json(409, [
            'status'  => 'error',
            'message' => 'Email sudah terdaftar. Silakan gunakan email lain atau masuk ke akun Anda.',
        ]);
    }

    error_log('Buyer API registration failed: ' . $e->getMessage());
    danus_api_send_json(500, [
        'status'  => 'error',
        'message' => 'Terjadi kesalahan saat memproses pendaftaran. Silakan coba lagi.',
    ]);
}
