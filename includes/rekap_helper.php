<?php
// includes/rekap_helper.php
// Helper agregasi dashboard, status pesanan COD, dan format kontak aman (F-WEB-07, F-WEB-08, SR-04)

declare(strict_types=1);

const DANUS_ORDER_STATUSES = [
    'Menunggu',
    'Diproses',
    'Selesai',
];

/**
 * Ambil seluruh data ringkasan KPI, rekap porsi per produk hari ini,
 * dan pesanan terbaru milik penjual yang sedang login (terkunci pada $sellerId).
 *
 * @return array<string, mixed>
 */
function get_seller_dashboard_rekap(PDO $pdo, int $sellerId): array
{
    // 1. Ringkasan produk milik penjual
    $stmtProd = $pdo->prepare(
        "SELECT
            COUNT(*) AS total_produk_aktif,
            COALESCE(SUM(CASE WHEN status_ketersediaan = 'Ready' THEN 1 ELSE 0 END), 0) AS produk_ready,
            COALESCE(SUM(CASE WHEN status_ketersediaan = 'PO' THEN 1 ELSE 0 END), 0) AS produk_po
         FROM products
         WHERE seller_id = :seller_id"
    );
    $stmtProd->execute([':seller_id' => $sellerId]);
    $prodRow = $stmtProd->fetch() ?: [];

    // 2. Ringkasan pesanan & omzet COD milik penjual
    $stmtOrd = $pdo->prepare(
        "SELECT
            COALESCE(SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END), 0) AS pesanan_hari_ini,
            COALESCE(SUM(CASE WHEN status_pesanan = 'Menunggu' THEN 1 ELSE 0 END), 0) AS pesanan_menunggu,
            COALESCE(SUM(CASE WHEN status_pesanan = 'Diproses' THEN 1 ELSE 0 END), 0) AS pesanan_diproses,
            COALESCE(SUM(CASE WHEN status_pesanan = 'Selesai' THEN 1 ELSE 0 END), 0) AS pesanan_selesai,
            COALESCE(SUM(CASE WHEN DATE(created_at) = CURDATE() THEN total_harga ELSE 0 END), 0) AS omzet_hari_ini,
            COUNT(*) AS total_pesanan
         FROM orders
         WHERE seller_id = :seller_id"
    );
    $stmtOrd->execute([':seller_id' => $sellerId]);
    $ordRow = $stmtOrd->fetch() ?: [];

    // 3. Rekapitulasi otomatis porsi terjual per produk hari ini (GROUP BY product_id)
    $stmtRekap = $pdo->prepare(
        "SELECT
            p.id AS product_id,
            p.nama_produk,
            p.kategori,
            p.foto_path,
            p.status_ketersediaan,
            COALESCE(SUM(oi.qty), 0) AS total_porsi,
            COUNT(DISTINCT o.id) AS jumlah_pesanan,
            COALESCE(SUM(oi.subtotal), 0) AS total_omzet
         FROM order_items oi
         INNER JOIN orders o ON o.id = oi.order_id
         INNER JOIN products p ON p.id = oi.product_id
         WHERE o.seller_id = :seller_id
           AND DATE(o.created_at) = CURDATE()
         GROUP BY p.id, p.nama_produk, p.kategori, p.foto_path, p.status_ketersediaan
         ORDER BY total_porsi DESC, total_omzet DESC, p.nama_produk ASC"
    );
    $stmtRekap->execute([':seller_id' => $sellerId]);
    $rekapRows = [];
    foreach ($stmtRekap->fetchAll() as $row) {
        $rekapRows[] = [
            'product_id'          => (int) $row['product_id'],
            'nama_produk'         => (string) $row['nama_produk'],
            'kategori'            => (string) $row['kategori'],
            'foto_path'           => (string) ($row['foto_path'] ?? ''),
            'status_ketersediaan' => (string) $row['status_ketersediaan'],
            'total_porsi'         => (int) $row['total_porsi'],
            'jumlah_pesanan'      => (int) $row['jumlah_pesanan'],
            'total_omzet'         => (int) $row['total_omzet'],
        ];
    }

    // 4. Daftar 5 pesanan COD terbaru milik penjual
    $stmtRecent = $pdo->prepare(
        "SELECT
            o.id,
            o.kode_pesanan,
            o.total_harga,
            o.titik_cod,
            o.status_pesanan,
            o.created_at,
            u.nama_lengkap AS nama_pembeli
         FROM orders o
         INNER JOIN users u ON u.id = o.buyer_id
         WHERE o.seller_id = :seller_id
         ORDER BY o.created_at DESC, o.id DESC
         LIMIT 5"
    );
    $stmtRecent->execute([':seller_id' => $sellerId]);
    $recentRows = [];
    foreach ($stmtRecent->fetchAll() as $row) {
        $recentRows[] = [
            'id'             => (int) $row['id'],
            'kode_pesanan'   => (string) $row['kode_pesanan'],
            'nama_pembeli'   => (string) $row['nama_pembeli'],
            'total_harga'    => (int) $row['total_harga'],
            'titik_cod'      => (string) $row['titik_cod'],
            'status_pesanan' => (string) $row['status_pesanan'],
            'created_at'     => (string) $row['created_at'],
        ];
    }

    return [
        'summary' => [
            'total_produk_aktif' => (int) ($prodRow['total_produk_aktif'] ?? 0),
            'produk_ready'       => (int) ($prodRow['produk_ready'] ?? 0),
            'produk_po'          => (int) ($prodRow['produk_po'] ?? 0),
            'pesanan_hari_ini'   => (int) ($ordRow['pesanan_hari_ini'] ?? 0),
            'pesanan_menunggu'   => (int) ($ordRow['pesanan_menunggu'] ?? 0),
            'pesanan_diproses'   => (int) ($ordRow['pesanan_diproses'] ?? 0),
            'pesanan_selesai'    => (int) ($ordRow['pesanan_selesai'] ?? 0),
            'total_pesanan'      => (int) ($ordRow['total_pesanan'] ?? 0),
            'omzet_hari_ini'     => (int) ($ordRow['omzet_hari_ini'] ?? 0),
        ],
        'rekap_produk_hari_ini' => $rekapRows,
        'pesanan_terbaru'       => $recentRows,
        'tanggal'               => date('Y-m-d'),
        'updated_at'            => date('Y-m-d H:i:s'),
    ];
}

/**
 * Kembalikan kelas CSS badge & select untuk status pesanan COD.
 *
 * @return array{badge: string, select: string}
 */
function danus_order_status_classes(string $status): array
{
    return match ($status) {
        'Diproses' => [
            'badge'  => 'status-badge--process',
            'select' => 'status-select--process',
        ],
        'Selesai' => [
            'badge'  => 'status-badge--done',
            'select' => 'status-select--done',
        ],
        default => [
            'badge'  => 'status-badge--waiting',
            'select' => 'status-select--waiting',
        ],
    };
}

/**
 * Bangun tautan WhatsApp aman (hanya digit, konversi awalan 0 menjadi 62).
 */
function danus_format_whatsapp_url(string $noWa): string
{
    $digits = preg_replace('/[^0-9]/', '', $noWa) ?? '';
    if ($digits === '') {
        return '';
    }

    if (str_starts_with($digits, '0')) {
        $digits = '62' . substr($digits, 1);
    }

    return 'https://wa.me/' . $digits;
}
