<?php
// api/pesanan_checkout.php
// Endpoint POST Terproteksi Checkout COD Pembeli (Tahap M-2: SR-04, SR-06, SR-08 / TC-10 KI P10)

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/api_token.php';

danus_api_require_methods(['POST']);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/rekap_helper.php';

$auth    = danus_api_authenticate_buyer($pdo, 'api/pesanan_checkout.php');
$buyerId = $auth['user']['id'];
$body    = danus_api_read_json_body();

// 1. Proteksi Anti-Spoofing Identitas Pembeli (403 Forbidden)
foreach (['buyer_id', 'user_id'] as $identityKey) {
    if (!array_key_exists($identityKey, $body)) {
        continue;
    }

    $rawVal    = $body[$identityKey];
    $validated = (is_int($rawVal) || is_string($rawVal))
        ? filter_var($rawVal, FILTER_VALIDATE_INT)
        : false;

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
                'endpoint'           => 'api/pesanan_checkout.php',
                'reason'             => 'idor_attempt',
                'requested_buyer_id' => is_scalar($rawVal) ? $rawVal : 'non_scalar',
            ],
            'DENIED'
        );

        danus_api_send_json(403, [
            'status'  => 'error',
            'message' => 'Akses ditolak. Anda tidak dapat membuat pesanan atas nama pengguna lain.',
        ]);
    }
}

$strLen = static function (string $value): int {
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
};

// 2. Validasi input titik_cod dan items (abaikan field manipulatif seperti harga/subtotal/total_harga/status_pesanan)
$fieldErrors = [];

$titikCod = is_string($body['titik_cod'] ?? null) ? trim($body['titik_cod']) : '';
if ($titikCod === '' || $strLen($titikCod) < 3 || $strLen($titikCod) > 100) {
    $fieldErrors['titik_cod'] = 'Titik temu COD wajib diisi antara 3 sampai 100 karakter.';
}

$itemsRaw  = $body['items'] ?? null;
$mergedQty = [];

if (!is_array($itemsRaw) || !array_is_list($itemsRaw) || count($itemsRaw) < 1 || count($itemsRaw) > 50) {
    $fieldErrors['items'] = 'Daftar item pesanan wajib berisi minimal 1 produk (maksimal 50 item).';
} else {
    foreach ($itemsRaw as $idx => $item) {
        if (!is_array($item)) {
            $fieldErrors["items.{$idx}"] = 'Setiap item pesanan harus berupa objek berisi product_id dan qty.';
            continue;
        }

        $pidRaw = $item['product_id'] ?? null;
        $qtyRaw = $item['qty'] ?? null;

        $pidVal = (is_int($pidRaw) || is_string($pidRaw))
            ? filter_var($pidRaw, FILTER_VALIDATE_INT)
            : false;
        $qtyVal = (is_int($qtyRaw) || is_string($qtyRaw))
            ? filter_var($qtyRaw, FILTER_VALIDATE_INT)
            : false;

        if ($pidVal === false || (int) $pidVal <= 0) {
            $fieldErrors["items.{$idx}.product_id"] = 'product_id harus berupa bilangan bulat positif.';
            continue;
        }

        if ($qtyVal === false || (int) $qtyVal < 1 || (int) $qtyVal > 999) {
            $fieldErrors["items.{$idx}.qty"] = 'qty harus berupa bilangan bulat antara 1 sampai 999.';
            continue;
        }

        $pid = (int) $pidVal;
        $qty = (int) $qtyVal;

        $newQty = ($mergedQty[$pid] ?? 0) + $qty;
        if ($newQty > 999) {
            $fieldErrors["items.{$idx}.qty"] = 'Akumulasi qty untuk satu produk maksimal 999.';
            continue;
        }

        $mergedQty[$pid] = $newQty;
    }
}

if (!empty($fieldErrors)) {
    danus_api_send_json(400, [
        'status'  => 'error',
        'message' => 'Data yang dikirim tidak valid.',
        'errors'  => $fieldErrors,
    ]);
}

// 3. Ambil data resmi produk & penjual dari database dalam 1 query PDO
$uniqueProductIds = array_keys($mergedQty);
$placeholders     = implode(', ', array_fill(0, count($uniqueProductIds), '?'));

try {
    $stmtProducts = $pdo->prepare(
        "SELECT
            p.id,
            p.seller_id,
            p.nama_produk,
            p.kategori,
            p.harga,
            p.foto_path,
            p.status_ketersediaan,
            COALESCE(u.nama_organisasi, 'ORMAWA / UKM') AS nama_organisasi_penjual,
            u.nama_lengkap AS nama_penjual,
            u.no_wa AS no_wa_penjual
         FROM products p
         INNER JOIN users u ON u.id = p.seller_id AND u.role = 'penjual'
         WHERE p.id IN ({$placeholders})"
    );
    $stmtProducts->execute($uniqueProductIds);
    $productRows = $stmtProducts->fetchAll();
} catch (PDOException $e) {
    error_log('Checkout product lookup failed: ' . $e->getMessage());
    danus_api_send_json(500, [
        'status'  => 'error',
        'message' => 'Terjadi kesalahan saat memverifikasi data produk.',
    ]);
}

$productsById = [];
foreach ($productRows as $row) {
    $productsById[(int) $row['id']] = $row;
}

foreach ($uniqueProductIds as $pid) {
    if (!isset($productsById[$pid])) {
        danus_api_send_json(404, [
            'status'  => 'error',
            'message' => "Produk dengan ID {$pid} tidak ditemukan atau sudah tidak tersedia.",
        ]);
    }
}

// 4. Kalkulasi ulang harga murni dari DB & kelompokkan item berdasarkan seller_id
$sellerGroups    = [];
$grandTotalHarga = 0;
$grandTotalItem  = 0;
$grandTotalPorsi = 0;

foreach ($mergedQty as $pid => $qty) {
    $product     = $productsById[$pid];
    $sellerId    = (int) $product['seller_id'];
    $hargaSatuan = (int) $product['harga'];
    $subtotal    = $hargaSatuan * $qty;

    if ($hargaSatuan <= 0 || $subtotal <= 0 || $subtotal > 2000000000) {
        danus_api_send_json(400, [
            'status'  => 'error',
            'message' => 'Nominal pesanan melebihi batas yang diizinkan.',
        ]);
    }

    if (!isset($sellerGroups[$sellerId])) {
        $sellerGroups[$sellerId] = [
            'seller' => [
                'id'              => $sellerId,
                'nama_organisasi' => (string) $product['nama_organisasi_penjual'],
                'nama_lengkap'    => (string) $product['nama_penjual'],
                'no_wa'           => (string) $product['no_wa_penjual'],
                'wa_url'          => danus_format_whatsapp_url((string) $product['no_wa_penjual']),
            ],
            'total_harga' => 0,
            'total_porsi' => 0,
            'items'       => [],
        ];
    }

    $newGroupTotal = $sellerGroups[$sellerId]['total_harga'] + $subtotal;
    if ($newGroupTotal <= 0 || $newGroupTotal > 2000000000) {
        danus_api_send_json(400, [
            'status'  => 'error',
            'message' => 'Total harga pesanan melebihi batas yang diizinkan.',
        ]);
    }

    $sellerGroups[$sellerId]['total_harga'] = $newGroupTotal;
    $sellerGroups[$sellerId]['total_porsi'] += $qty;
    $sellerGroups[$sellerId]['items'][] = [
        'product_id'          => $pid,
        'nama_produk'         => (string) $product['nama_produk'],
        'kategori'            => (string) $product['kategori'],
        'foto_path'           => (string) $product['foto_path'],
        'status_ketersediaan' => (string) $product['status_ketersediaan'],
        'qty'                 => $qty,
        'harga_satuan'        => $hargaSatuan,
        'subtotal'            => $subtotal,
    ];

    $grandTotalHarga += $subtotal;
    $grandTotalItem++;
    $grandTotalPorsi += $qty;
}

// 5. Simpan seluruh grup pesanan dalam 1 transaksi PDO atomik
$createdOrders = [];
$usedCodes     = [];

try {
    $pdo->beginTransaction();

    $stmtCheckCode = $pdo->prepare('SELECT id FROM orders WHERE kode_pesanan = :kode LIMIT 1');
    $stmtInsertOrder = $pdo->prepare(
        "INSERT INTO orders
            (kode_pesanan, buyer_id, seller_id, total_harga, metode_bayar, titik_cod, status_pesanan)
         VALUES
            (:kode_pesanan, :buyer_id, :seller_id, :total_harga, 'COD', :titik_cod, 'Menunggu')"
    );
    $stmtFetchOrderTime = $pdo->prepare('SELECT created_at FROM orders WHERE id = :id LIMIT 1');
    $stmtInsertItem = $pdo->prepare(
        'INSERT INTO order_items
            (order_id, product_id, qty, harga_satuan, subtotal)
         VALUES
            (:order_id, :product_id, :qty, :harga_satuan, :subtotal)'
    );

    foreach ($sellerGroups as $sellerId => $group) {
        $kodePesanan = null;
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $candidate = 'DNG-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            if (isset($usedCodes[$candidate])) {
                continue;
            }
            $stmtCheckCode->execute([':kode' => $candidate]);
            if (!$stmtCheckCode->fetch()) {
                $kodePesanan = $candidate;
                $usedCodes[$candidate] = true;
                break;
            }
        }

        if ($kodePesanan === null) {
            throw new RuntimeException('Gagal menghasilkan kode pesanan unik.');
        }

        $orderTotalHarga = (int) $group['total_harga'];

        $stmtInsertOrder->execute([
            ':kode_pesanan' => $kodePesanan,
            ':buyer_id'     => $buyerId,
            ':seller_id'    => $sellerId,
            ':total_harga'  => $orderTotalHarga,
            ':titik_cod'    => $titikCod,
        ]);

        $orderId = (int) $pdo->lastInsertId();

        $stmtFetchOrderTime->execute([':id' => $orderId]);
        $createdAt = (string) ($stmtFetchOrderTime->fetchColumn() ?: date('Y-m-d H:i:s'));

        foreach ($group['items'] as $item) {
            $stmtInsertItem->execute([
                ':order_id'     => $orderId,
                ':product_id'   => (int) $item['product_id'],
                ':qty'          => (int) $item['qty'],
                ':harga_satuan' => (int) $item['harga_satuan'],
                ':subtotal'     => (int) $item['subtotal'],
            ]);
        }

        catatLogAktivitas(
            $pdo,
            $buyerId,
            'pembeli',
            'CREATE_ORDER',
            'orders',
            $orderId,
            null,
            [
                'kode_pesanan'   => $kodePesanan,
                'seller_id'      => $sellerId,
                'total_harga'    => $orderTotalHarga,
                'jumlah_item'    => count($group['items']),
                'total_porsi'    => (int) $group['total_porsi'],
                'metode_bayar'   => 'COD',
                'titik_cod'      => $titikCod,
                'status_pesanan' => 'Menunggu',
            ],
            'ALLOWED',
            true
        );

        $createdOrders[] = [
            'id'             => $orderId,
            'kode_pesanan'   => $kodePesanan,
            'buyer_id'       => $buyerId,
            'seller'         => $group['seller'],
            'total_harga'    => $orderTotalHarga,
            'metode_bayar'   => 'COD',
            'titik_cod'      => $titikCod,
            'status_pesanan' => 'Menunggu',
            'created_at'     => $createdAt,
            'items'          => $group['items'],
        ];
    }

    $pdo->commit();

    danus_api_send_json(201, [
        'status'  => 'success',
        'message' => 'Pesanan COD berhasil dibuat.',
        'data'    => [
            'summary' => [
                'jumlah_pesanan'    => count($createdOrders),
                'total_item'        => $grandTotalItem,
                'total_porsi'       => $grandTotalPorsi,
                'grand_total_harga' => $grandTotalHarga,
                'metode_bayar'      => 'COD',
                'titik_cod'         => $titikCod,
            ],
            'orders' => $createdOrders,
        ],
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Buyer checkout transaction failed: ' . $e->getMessage());
    danus_api_send_json(500, [
        'status'  => 'error',
        'message' => 'Terjadi kesalahan saat menyimpan pesanan. Silakan coba lagi.',
    ]);
}
