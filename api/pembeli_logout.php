<?php
// api/pembeli_logout.php
// Endpoint POST Terproteksi Logout Pembeli & Pencabutan Bearer Token (Tahap M-1: BARU-2, SR-01, SR-06)

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/api_token.php';

danus_api_require_methods(['POST']);

require_once dirname(__DIR__) . '/config/database.php';

$auth = danus_api_authenticate_buyer($pdo, 'api/pembeli_logout.php');

try {
    danus_api_revoke_token($pdo, $auth['raw_token']);

    catatLogAktivitas(
        $pdo,
        $auth['user']['id'],
        'pembeli',
        'LOGOUT',
        'api_tokens',
        $auth['token_id'],
        null,
        ['endpoint' => 'api/pembeli_logout.php'],
        'ALLOWED'
    );

    danus_api_send_json(200, [
        'status'  => 'success',
        'message' => 'Logout berhasil. Token sesi telah dicabut.',
    ]);
} catch (PDOException $e) {
    error_log('Buyer API logout failed: ' . $e->getMessage());
    danus_api_send_json(500, [
        'status'  => 'error',
        'message' => 'Terjadi kesalahan saat memproses logout. Silakan coba lagi.',
    ]);
}
