<?php
// api/rekap_pesanan.php
// Endpoint GET JSON Terproteksi Rekapitulasi Pesanan Harian Penjual DanusGo (F-WEB-08: SR-04, AR-01, AR-02, TC-12)

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode([
        'status'  => 'error',
        'message' => 'Metode tidak diizinkan. Gunakan metode GET.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/audit_logger.php';
require_once dirname(__DIR__) . '/includes/auth_guard.php';
require_once dirname(__DIR__) . '/includes/rekap_helper.php';

send_no_cache_headers();

// AR-01: Wajib sesi terautentikasi (kembalikan HTTP 401 JSON jika belum login)
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Autentikasi diperlukan.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// SR-02 / AR-01: Cek idle session timeout 30 menit
$lastActivity = $_SESSION['last_activity'] ?? null;
if ($lastActivity === null || (time() - (int) $lastActivity) > DANUS_SESSION_IDLE_TIMEOUT) {
    destroy_user_session();
    http_response_code(401);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Autentikasi diperlukan.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// AR-02: Hanya pengguna ber-role 'penjual' yang diizinkan
$currentRole = (string) ($_SESSION['role'] ?? 'guest');
if ($currentRole !== 'penjual') {
    catatLogAktivitas(
        $pdo,
        (int) $_SESSION['user_id'],
        $currentRole,
        'ACCESS_DENIED',
        'orders',
        null,
        null,
        [
            'endpoint' => 'api/rekap_pesanan.php',
            'reason'   => 'role_not_penjual',
        ],
        'DENIED'
    );

    http_response_code(403);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Akses tidak diizinkan untuk peran Anda.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Perbarui timestamp aktivitas sesi
$_SESSION['last_activity'] = time();

$sellerId = (int) $_SESSION['user_id'];

try {
    $rekap = get_seller_dashboard_rekap($pdo, $sellerId);

    http_response_code(200);
    echo json_encode([
        'status' => 'success',
        'seller' => [
            'id'              => $sellerId,
            'nama_lengkap'    => (string) ($_SESSION['nama_lengkap'] ?? ''),
            'nama_organisasi' => (string) ($_SESSION['nama_organisasi'] ?? ''),
        ],
        'data'   => $rekap,
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    error_log('API rekap_pesanan query failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Terjadi kesalahan saat memuat rekapitulasi pesanan.',
    ], JSON_UNESCAPED_UNICODE);
}
