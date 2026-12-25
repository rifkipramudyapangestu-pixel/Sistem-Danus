<?php
// api/produk.php
// Endpoint GET JSON Publik Daftar Produk E-Katalog DanusGo (F-WEB-08: R-10, DD-03, SR-05, SR-08)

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
require_once dirname(__DIR__) . '/includes/product_helper.php';

$kategori     = trim((string) ($_GET['kategori'] ?? ''));
$lokasiGedung = trim((string) ($_GET['lokasi_gedung'] ?? ''));
$status       = trim((string) ($_GET['status'] ?? ''));
$sellerIdRaw  = trim((string) ($_GET['seller_id'] ?? ''));
$searchQuery  = trim((string) ($_GET['q'] ?? ''));

$sellerId = null;

if ($kategori !== '' && !in_array($kategori, DANUS_PRODUCT_CATEGORIES, true)) {
    http_response_code(400);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Parameter kategori tidak valid.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($status !== '' && !in_array($status, DANUS_PRODUCT_STATUSES, true)) {
    http_response_code(400);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Parameter status hanya boleh Ready atau PO.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($sellerIdRaw !== '') {
    $validatedSellerId = filter_var($sellerIdRaw, FILTER_VALIDATE_INT);
    if ($validatedSellerId === false || (int) $validatedSellerId <= 0) {
        http_response_code(400);
        echo json_encode([
            'status'  => 'error',
            'message' => 'Parameter seller_id harus berupa bilangan bulat positif.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $sellerId = (int) $validatedSellerId;
}

try {
    // Hanya ekspos kolom publik produk dan nama organisasi penjual (tanpa password_hash/email/no_wa)
    $sql = "SELECT
                p.id,
                p.seller_id,
                p.nama_produk,
                p.kategori,
                p.harga,
                p.lokasi_gedung,
                p.foto_path,
                p.status_ketersediaan,
                p.deskripsi,
                p.created_at,
                p.updated_at,
                COALESCE(u.nama_organisasi, 'ORMAWA / UKM') AS nama_organisasi_penjual
            FROM products p
            INNER JOIN users u ON u.id = p.seller_id AND u.role = 'penjual'
            WHERE 1 = 1";

    $params = [];

    if ($kategori !== '') {
        $sql .= ' AND p.kategori = :kategori';
        $params[':kategori'] = $kategori;
    }

    if ($lokasiGedung !== '') {
        $sql .= ' AND p.lokasi_gedung LIKE :lokasi_gedung';
        $params[':lokasi_gedung'] = '%' . $lokasiGedung . '%';
    }

    if ($status !== '') {
        $sql .= ' AND p.status_ketersediaan = :status';
        $params[':status'] = $status;
    }

    if ($sellerId !== null) {
        $sql .= ' AND p.seller_id = :seller_id';
        $params[':seller_id'] = $sellerId;
    }

    if ($searchQuery !== '') {
        $sql .= ' AND (p.nama_produk LIKE :search_nama OR p.lokasi_gedung LIKE :search_lokasi)';
        $likeVal = '%' . $searchQuery . '%';
        $params[':search_nama']   = $likeVal;
        $params[':search_lokasi'] = $likeVal;
    }

    $sql .= ' ORDER BY p.created_at DESC, p.id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $products = [];
    foreach ($rows as $row) {
        $products[] = [
            'id'                      => (int) $row['id'],
            'seller_id'               => (int) $row['seller_id'],
            'nama_organisasi_penjual' => (string) $row['nama_organisasi_penjual'],
            'nama_produk'             => (string) $row['nama_produk'],
            'kategori'                => (string) $row['kategori'],
            'harga'                   => (int) $row['harga'],
            'lokasi_gedung'           => (string) $row['lokasi_gedung'],
            'foto_path'               => (string) $row['foto_path'],
            'status_ketersediaan'     => (string) $row['status_ketersediaan'],
            'deskripsi'               => $row['deskripsi'] !== null ? (string) $row['deskripsi'] : null,
            'created_at'              => (string) $row['created_at'],
            'updated_at'              => (string) $row['updated_at'],
        ];
    }

    http_response_code(200);
    echo json_encode([
        'status'  => 'success',
        'total'   => count($products),
        'filters' => [
            'kategori'      => $kategori !== '' ? $kategori : null,
            'lokasi_gedung' => $lokasiGedung !== '' ? $lokasiGedung : null,
            'status'        => $status !== '' ? $status : null,
            'seller_id'     => $sellerId,
            'q'             => $searchQuery !== '' ? $searchQuery : null,
        ],
        'data'    => $products,
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    error_log('API produk query failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Terjadi kesalahan saat mengambil data katalog produk.',
    ], JSON_UNESCAPED_UNICODE);
}
