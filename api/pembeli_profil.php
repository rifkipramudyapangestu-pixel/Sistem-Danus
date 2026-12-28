<?php
// api/pembeli_profil.php
// Endpoint GET & POST Terproteksi Profil Pembeli, Anti-IDOR, & Ganti Sandi (Tahap M-1: AR-03, SR-03, SR-05, SR-06)

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/api_token.php';

$method = danus_api_require_methods(['GET', 'POST']);

require_once dirname(__DIR__) . '/config/database.php';

$auth   = danus_api_authenticate_buyer($pdo, 'api/pembeli_profil.php');
$userId = $auth['user']['id'];
$body   = ($method === 'POST') ? danus_api_read_json_body() : [];

// Aturan Keras Anti-IDOR: tolak jika query ?id=/?user_id= atau body id/user_id tidak sama dengan pemilik token
$idorSources = [
    ['source' => $_GET, 'keys' => ['id', 'user_id']],
    ['source' => $body, 'keys' => ['id', 'user_id']],
];

foreach ($idorSources as $entry) {
    foreach ($entry['keys'] as $key) {
        if (!array_key_exists($key, $entry['source'])) {
            continue;
        }

        $rawVal    = $entry['source'][$key];
        $validated = (is_int($rawVal) || is_string($rawVal))
            ? filter_var($rawVal, FILTER_VALIDATE_INT)
            : false;

        if ($validated === false || (int) $validated !== $userId) {
            $requestedIdIntOrNull = ($validated !== false && (int) $validated > 0) ? (int) $validated : null;

            catatLogAktivitas(
                $pdo,
                $userId,
                'pembeli',
                'ACCESS_DENIED',
                'users',
                $requestedIdIntOrNull,
                null,
                [
                    'endpoint'     => 'api/pembeli_profil.php',
                    'reason'       => 'idor_attempt',
                    'requested_id' => is_scalar($rawVal) ? $rawVal : 'non_scalar',
                ],
                'DENIED'
            );

            danus_api_send_json(403, [
                'status'  => 'error',
                'message' => 'Akses ditolak. Anda hanya diizinkan mengakses profil akun milik Anda sendiri.',
            ]);
        }
    }
}

if ($method === 'GET') {
    try {
        $stmt = $pdo->prepare(
            "SELECT id, nama_lengkap, email, no_wa, role, created_at
             FROM users
             WHERE id = :id AND role = 'pembeli'
             LIMIT 1"
        );
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();

        if (!$user) {
            danus_api_send_json(401, [
                'status'  => 'error',
                'message' => 'Token autentikasi tidak valid atau telah berakhir.',
            ]);
        }

        danus_api_send_json(200, [
            'status' => 'success',
            'data'   => [
                'user' => [
                    'id'           => (int) $user['id'],
                    'nama_lengkap' => (string) $user['nama_lengkap'],
                    'email'        => (string) $user['email'],
                    'no_wa'        => (string) $user['no_wa'],
                    'role'         => (string) $user['role'],
                    'created_at'   => (string) $user['created_at'],
                ],
            ],
        ]);
    } catch (PDOException $e) {
        error_log('Buyer profile GET failed: ' . $e->getMessage());
        danus_api_send_json(500, [
            'status'  => 'error',
            'message' => 'Terjadi kesalahan saat mengambil profil pembeli.',
        ]);
    }
}

// POST: perbarui profil dan/atau kata sandi pembeli
if (array_key_exists('role', $body) && $body['role'] !== 'pembeli') {
    catatLogAktivitas(
        $pdo,
        $userId,
        'pembeli',
        'ACCESS_DENIED',
        'users',
        $userId,
        null,
        [
            'endpoint' => 'api/pembeli_profil.php',
            'reason'   => 'role_escalation_attempt',
        ],
        'DENIED'
    );

    danus_api_send_json(403, [
        'status'  => 'error',
        'message' => 'Akses ditolak. Peran akun tidak dapat diubah.',
    ]);
}

try {
    $stmtCurrent = $pdo->prepare(
        "SELECT id, nama_lengkap, email, no_wa, password_hash, role
         FROM users
         WHERE id = :id AND role = 'pembeli'
         LIMIT 1"
    );
    $stmtCurrent->execute([':id' => $userId]);
    $currentUser = $stmtCurrent->fetch();

    if (!$currentUser) {
        danus_api_send_json(401, [
            'status'  => 'error',
            'message' => 'Token autentikasi tidak valid atau telah berakhir.',
        ]);
    }
} catch (PDOException $e) {
    error_log('Buyer profile lookup failed: ' . $e->getMessage());
    danus_api_send_json(500, [
        'status'  => 'error',
        'message' => 'Terjadi kesalahan saat memproses profil pembeli.',
    ]);
}

$strLen = static function (string $value): int {
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
};

$hasNamaField = array_key_exists('nama_lengkap', $body);
$hasNoWaField = array_key_exists('no_wa', $body);

$namaLengkap = $hasNamaField
    ? (is_string($body['nama_lengkap']) ? trim($body['nama_lengkap']) : '')
    : (string) $currentUser['nama_lengkap'];

$noWaRaw = $hasNoWaField
    ? (is_string($body['no_wa']) ? trim($body['no_wa']) : '')
    : (string) $currentUser['no_wa'];
$noWa = preg_replace('/[\s\-]+/', '', $noWaRaw) ?? '';

$currentPassword    = is_string($body['current_password'] ?? null) ? $body['current_password'] : '';
$newPassword        = is_string($body['new_password'] ?? null) ? $body['new_password'] : '';
$confirmNewPassword = is_string($body['confirm_new_password'] ?? null) ? $body['confirm_new_password'] : '';

$wantsPasswordChange = ($currentPassword !== '' || $newPassword !== '' || $confirmNewPassword !== '');

$fieldErrors = [];

if ($hasNamaField) {
    if ($namaLengkap === '') {
        $fieldErrors['nama_lengkap'] = 'Nama lengkap wajib diisi.';
    } elseif ($strLen($namaLengkap) < 3 || $strLen($namaLengkap) > 100) {
        $fieldErrors['nama_lengkap'] = 'Nama lengkap harus antara 3 sampai 100 karakter.';
    }
}

if ($hasNoWaField) {
    if ($noWa === '' || preg_match('/^[0-9]{10,15}$/', $noWa) !== 1) {
        $fieldErrors['no_wa'] = 'Nomor WhatsApp wajib diisi dan terdiri dari 10 sampai 15 digit angka.';
    }
}

if ($wantsPasswordChange) {
    if ($currentPassword === '' || !password_verify($currentPassword, (string) $currentUser['password_hash'])) {
        $fieldErrors['current_password'] = 'Kata sandi saat ini tidak sesuai.';
    }

    if ($newPassword === '') {
        $fieldErrors['new_password'] = 'Kata sandi baru wajib diisi.';
    } elseif ($strLen($newPassword) < 8) {
        $fieldErrors['new_password'] = 'Kata sandi baru minimal harus 8 karakter.';
    }

    if ($confirmNewPassword === '') {
        $fieldErrors['confirm_new_password'] = 'Konfirmasi kata sandi baru wajib diisi.';
    } elseif (!hash_equals($newPassword, $confirmNewPassword)) {
        $fieldErrors['confirm_new_password'] = 'Konfirmasi kata sandi baru tidak cocok.';
    }
}

if (!empty($fieldErrors)) {
    danus_api_send_json(400, [
        'status'  => 'error',
        'message' => 'Data yang dikirim tidak valid.',
        'errors'  => $fieldErrors,
    ]);
}

$oldProfile = [
    'nama_lengkap' => (string) $currentUser['nama_lengkap'],
    'no_wa'        => (string) $currentUser['no_wa'],
];
$newProfile = [
    'nama_lengkap' => $namaLengkap,
    'no_wa'        => $noWa,
];
$profileSubmitted = ($hasNamaField || $hasNoWaField);
$profileChanged   = ($oldProfile !== $newProfile);

try {
    $pdo->beginTransaction();

    if ($wantsPasswordChange) {
        $newHash    = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmtUpdate = $pdo->prepare(
            "UPDATE users
             SET nama_lengkap = :nama_lengkap,
                 no_wa = :no_wa,
                 password_hash = :password_hash
             WHERE id = :id AND role = 'pembeli'"
        );
        $stmtUpdate->execute([
            ':nama_lengkap'  => $namaLengkap,
            ':no_wa'         => $noWa,
            ':password_hash' => $newHash,
            ':id'            => $userId,
        ]);

        $revokedOtherTokens = danus_api_revoke_all_user_tokens($pdo, $userId, $auth['raw_token']);
    } else {
        $stmtUpdate = $pdo->prepare(
            "UPDATE users
             SET nama_lengkap = :nama_lengkap,
                 no_wa = :no_wa
             WHERE id = :id AND role = 'pembeli'"
        );
        $stmtUpdate->execute([
            ':nama_lengkap' => $namaLengkap,
            ':no_wa'        => $noWa,
            ':id'           => $userId,
        ]);
        $revokedOtherTokens = 0;
    }

    if ($profileChanged || ($profileSubmitted && !$wantsPasswordChange)) {
        catatLogAktivitas(
            $pdo,
            $userId,
            'pembeli',
            'UPDATE_BUYER_PROFILE',
            'users',
            $userId,
            $oldProfile,
            $newProfile,
            'ALLOWED',
            true
        );
    }

    if ($wantsPasswordChange) {
        catatLogAktivitas(
            $pdo,
            $userId,
            'pembeli',
            'CHANGE_PASSWORD',
            'users',
            $userId,
            null,
            [
                'password_changed'     => true,
                'other_tokens_revoked' => $revokedOtherTokens,
            ],
            'ALLOWED',
            true
        );
    }

    $pdo->commit();

    danus_api_send_json(200, [
        'status'  => 'success',
        'message' => 'Profil berhasil diperbarui.',
        'data'    => [
            'password_changed' => $wantsPasswordChange,
            'user'             => [
                'id'           => $userId,
                'nama_lengkap' => $namaLengkap,
                'email'        => (string) $currentUser['email'],
                'no_wa'        => $noWa,
                'role'         => (string) $currentUser['role'],
            ],
        ],
    ]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Buyer profile POST failed: ' . $e->getMessage());
    danus_api_send_json(500, [
        'status'  => 'error',
        'message' => 'Terjadi kesalahan saat memperbarui profil pembeli.',
    ]);
}
