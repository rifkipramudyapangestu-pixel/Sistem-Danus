<?php
// api/pesanan_riwayat.php
// Endpoint GET Terproteksi Riwayat & Detail Pesanan COD Pembeli dengan Anti-IDOR (Tahap M-2: SR-04, AR-03, DD-02, DD-04)

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/api_token.php';

danus_api_require_methods(['GET']);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/rekap_helper.php';

$auth    = danus_api_authenticate_buyer($pdo, 'api/pesanan_riwayat.php');
$buyerId = $auth['user']['id'];

// 1. Aturan Keras Anti-IDOR: tolak parameter ?buyer_id= / ?user_id= yang tidak sama dengan pemilik token
foreach (['buyer_id', 'user_id'] as $identityParam) {
    if (!array_key_exists($identityParam, $_GET)) {
        continue;
    }

    $rawVal    = $_GET[$identityParam];
    $validated = is_string($rawVal) ? filter_var($rawVal, FILTER_VALIDATE_INT) : false;

    if ($validated === false || (int) $validated !== $buyerId) {
        catatLogAktivitas(
            $pdo,
            $buyerId,
            'pembeli',
            'ACCESS_DENIED',
            'orders',
            null,
            null,
            [
                'endpoint'           => 'api/pesanan_riwayat.php',
                'reason'             => 'idor_attempt',
                'requested_buyer_id' => is_scalar($rawVal) ? $rawVal : 'non_scalar',
            ],
            'DENIED'
        );

        danus_api_send_json(403, [
            'status'  => 'error',
            'message' => 'Akses ditolak. Anda hanya diizinkan melihat riwayat pesanan milik akun Anda sendiri.',
        ]);
    }
}

// 2. Validasi parameter filter opsional: status, order_id (alias id), kode_pesanan
if (array_key_exists('status', $_GET) && !is_string($_GET['status'])) {
    danus_api_send_json(400, [
        'status'  => 'error',
        'message' => 'Parameter status hanya boleh Menunggu, Diproses, atau Selesai.',
    ]);
}
$statusFilter = trim((string) ($_GET['status'] ?? ''));
if ($statusFilter !== '' && !in_array($statusFilter, DANUS_ORDER_STATUSES, true)) {
    danus_api_send_json(400, [
        'status'  => 'error',
        'message' => 'Parameter status hanya boleh Menunggu, Diproses, atau Selesai.',
    ]);
}

$orderIdFilter = null;
$rawOrderId    = null;
if (array_key_exists('order_id', $_GET)) {
    $rawOrderId = $_GET['order_id'];
} elseif (array_key_exists('id', $_GET)) {
    $rawOrderId = $_GET['id'];
}

if ($rawOrderId !== null && (!is_string($rawOrderId) || trim($rawOrderId) !== '')) {
    $validatedOrderId = is_string($rawOrderId) ? filter_var(trim($rawOrderId), FILTER_VALIDATE_INT) : false;
    if ($validatedOrderId === false || (int) $validatedOrderId <= 0) {
        danus_api_send_json(400, [
            'status'  => 'error',
            'message' => 'Parameter order_id harus berupa bilangan bulat positif.',
        ]);
    }
    $orderIdFilter = (int) $validatedOrderId;
}

if (array_key_exists('kode_pesanan', $_GET) && !is_string($_GET['kode_pesanan'])) {
    danus_api_send_json(400, [
        'status'  => 'error',
        'message' => 'Parameter kode_pesanan tidak valid.',
    ]);
}
$kodePesananFilter = trim((string) ($_GET['kode_pesanan'] ?? ''));
if ($kodePesananFilter !== '' && strlen($kodePesananFilter) > 30) {
    danus_api_send_json(400, [
        'status'  => 'error',
        'message' => 'Parameter kode_pesanan maksimal 30 karakter.',
    ]);
}

try {
    // 3. Pemeriksaan Anti-IDOR untuk akses detail order_id / kode_pesanan spesifik
    if ($orderIdFilter !== null) {
        $stmtCheckId = $pdo->prepare('SELECT id, buyer_id FROM orders WHERE id = :id LIMIT 1');
        $stmtCheckId->execute([':id' => $orderIdFilter]);
        $targetOrder = $stmtCheckId->fetch();

        if (!$targetOrder) {
            danus_api_send_json(404, [
                'status'  => 'error',
                'message' => 'Data pesanan tidak ditemukan.',
            ]);
        }

        if ((int) $targetOrder['buyer_id'] !== $buyerId) {
            catatLogAktivitas(
                $pdo,
                $buyerId,
                'pembeli',
                'ACCESS_DENIED',
                'orders',
                (int) $targetOrder['id'],
                null,
                [
                    'endpoint' => 'api/pesanan_riwayat.php',
                    'reason'   => 'idor_order_access',
                ],
                'DENIED'
            );

            danus_api_send_json(403, [
                'status'  => 'error',
                'message' => 'Akses ditolak. Anda tidak memiliki izin untuk melihat pesanan pengguna lain.',
            ]);
        }
    }

    if ($kodePesananFilter !== '') {
        $stmtCheckKode = $pdo->prepare('SELECT id, buyer_id FROM orders WHERE kode_pesanan = :kode LIMIT 1');
        $stmtCheckKode->execute([':kode' => $kodePesananFilter]);
        $targetOrderByKode = $stmtCheckKode->fetch();

        if (!$targetOrderByKode) {
            danus_api_send_json(404, [
                'status'  => 'error',
                'message' => 'Data pesanan tidak ditemukan.',
            ]);
        }

        if ((int) $targetOrderByKode['buyer_id'] !== $buyerId) {
            catatLogAktivitas(
                $pdo,
                $buyerId,
                'pembeli',
                'ACCESS_DENIED',
                'orders',
                (int) $targetOrderByKode['id'],
                null,
                [
                    'endpoint' => 'api/pesanan_riwayat.php',
                    'reason'   => 'idor_order_access',
                ],
                'DENIED'
            );

            danus_api_send_json(403, [
                'status'  => 'error',
                'message' => 'Akses ditolak. Anda tidak memiliki izin untuk melihat pesanan pengguna lain.',
            ]);
        }
    }

    // 4. Hitung total pesanan per status khusus milik $buyerId (tidak terpengaruh filter ?status=)
    $stmtCounts = $pdo->prepare(
        "SELECT
            COUNT(*) AS semua,
            COALESCE(SUM(CASE WHEN status_pesanan = 'Menunggu' THEN 1 ELSE 0 END), 0) AS menunggu,
            COALESCE(SUM(CASE WHEN status_pesanan = 'Diproses' THEN 1 ELSE 0 END), 0) AS diproses,
            COALESCE(SUM(CASE WHEN status_pesanan = 'Selesai' THEN 1 ELSE 0 END), 0) AS selesai
         FROM orders o
         WHERE o.buyer_id = :buyer_id"
    );
    $stmtCounts->execute([':buyer_id' => $buyerId]);
    $countRow = $stmtCounts->fetch() ?: [];

    $counts = [
        'semua'    => (int) ($countRow['semua'] ?? 0),
        'menunggu' => (int) ($countRow['menunggu'] ?? 0),
        'diproses' => (int) ($countRow['diproses'] ?? 0),
        'selesai'  => (int) ($countRow['selesai'] ?? 0),
    ];

    // 5. Ambil daftar pesanan milik $buyerId (terkunci WHERE o.buyer_id = :buyer_id)
    $sqlOrders = "SELECT
                    o.id,
                    o.kode_pesanan,
                    o.buyer_id,
                    o.seller_id,
                    o.total_harga,
                    o.metode_bayar,
                    o.titik_cod,
                    o.status_pesanan,
                    o.created_at,
                    COALESCE(u.nama_organisasi, 'ORMAWA / UKM') AS nama_organisasi_penjual,
                    u.nama_lengkap AS nama_penjual,
                    u.no_wa AS no_wa_penjual
                  FROM orders o
                  INNER JOIN users u ON u.id = o.seller_id
                  WHERE o.buyer_id = :buyer_id";
    $params = [':buyer_id' => $buyerId];

    if ($statusFilter !== '') {
        $sqlOrders .= ' AND o.status_pesanan = :status_pesanan';
        $params[':status_pesanan'] = $statusFilter;
    }

    if ($orderIdFilter !== null) {
        $sqlOrders .= ' AND o.id = :order_id';
        $params[':order_id'] = $orderIdFilter;
    }

    if ($kodePesananFilter !== '') {
        $sqlOrders .= ' AND o.kode_pesanan = :kode_pesanan';
        $params[':kode_pesanan'] = $kodePesananFilter;
    }

    $sqlOrders .= ' ORDER BY o.created_at DESC, o.id DESC';

    $stmtOrders = $pdo->prepare($sqlOrders);
    $stmtOrders->execute($params);
    $orderRows = $stmtOrders->fetchAll();

    // 6. Ambil seluruh order_items dalam 1 kueri batch (Anti-N+1)
    $itemsByOrderId = [];
    if (!empty($orderRows)) {
        $orderIds     = array_map(static fn (array $r): int => (int) $r['id'], $orderRows);
        $placeholders = implode(', ', array_fill(0, count($orderIds), '?'));

        $stmtItems = $pdo->prepare(
            "SELECT
                oi.id,
                oi.order_id,
                oi.product_id,
                oi.qty,
                oi.harga_satuan,
                oi.subtotal,
                p.nama_produk,
                p.kategori,
                p.foto_path
             FROM order_items oi
             INNER JOIN products p ON p.id = oi.product_id
             WHERE oi.order_id IN ({$placeholders})
             ORDER BY oi.id ASC"
        );
        $stmtItems->execute($orderIds);

        foreach ($stmtItems->fetchAll() as $itemRow) {
            $oid = (int) $itemRow['order_id'];
            $itemsByOrderId[$oid][] = [
                'id'           => (int) $itemRow['id'],
                'product_id'   => (int) $itemRow['product_id'],
                'nama_produk'  => (string) $itemRow['nama_produk'],
                'kategori'     => (string) $itemRow['kategori'],
                'foto_path'    => (string) $itemRow['foto_path'],
                'qty'          => (int) $itemRow['qty'],
                'harga_satuan' => (int) $itemRow['harga_satuan'],
                'subtotal'     => (int) $itemRow['subtotal'],
            ];
        }
    }

    $orders = [];
    foreach ($orderRows as $row) {
        $oid        = (int) $row['id'];
        $orderItems = $itemsByOrderId[$oid] ?? [];
        $totalPorsi = 0;
        foreach ($orderItems as $it) {
            $totalPorsi += (int) $it['qty'];
        }

        $noWaPenjual = (string) $row['no_wa_penjual'];
        $orders[] = [
            'id'           => $oid,
            'kode_pesanan' => (string) $row['kode_pesanan'],
            'buyer_id'     => (int) $row['buyer_id'],
            'seller'       => [
                'id'              => (int) $row['seller_id'],
                'nama_organisasi' => (string) $row['nama_organisasi_penjual'],
                'nama_lengkap'    => (string) $row['nama_penjual'],
                'no_wa'           => $noWaPenjual,
                'wa_url'          => danus_format_whatsapp_url($noWaPenjual),
            ],
            'total_harga'    => (int) $row['total_harga'],
            'metode_bayar'   => (string) $row['metode_bayar'],
            'titik_cod'      => (string) $row['titik_cod'],
            'status_pesanan' => (string) $row['status_pesanan'],
            'jumlah_item'    => count($orderItems),
            'total_porsi'    => $totalPorsi,
            'created_at'     => (string) $row['created_at'],
            'items'          => $orderItems,
        ];
    }

    danus_api_send_json(200, [
        'status' => 'success',
        'data'   => [
            'counts'  => $counts,
            'filters' => [
                'status'       => $statusFilter !== '' ? $statusFilter : null,
                'order_id'     => $orderIdFilter,
                'kode_pesanan' => $kodePesananFilter !== '' ? $kodePesananFilter : null,
            ],
            'total'  => count($orders),
            'orders' => $orders,
        ],
    ]);
} catch (PDOException $e) {
    error_log('Buyer order history query failed: ' . $e->getMessage());
    danus_api_send_json(500, [
        'status'  => 'error',
        'message' => 'Terjadi kesalahan saat memuat riwayat pesanan.',
    ]);
}
