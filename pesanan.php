<?php
// pesanan.php
// Modul Manajemen Pesanan COD Masuk & Pembaruan Status (F-WEB-07: R-07, R-08, SR-04, SR-06, AR-03, AC-07)

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/audit_logger.php';
require_once __DIR__ . '/includes/auth_guard.php';
require_once __DIR__ . '/includes/product_helper.php';
require_once __DIR__ . '/includes/rekap_helper.php';

require_seller_auth();

$sellerId = (int) $_SESSION['user_id'];

// Ambil parameter filter GET saat ini (untuk tampilan & mempertahankan filter setelah POST)
$filterStatus = trim((string) ($_GET['status'] ?? ''));
if ($filterStatus !== '' && !in_array($filterStatus, DANUS_ORDER_STATUSES, true)) {
    $filterStatus = '';
}
$searchQuery = trim((string) ($_GET['q'] ?? ''));

// Bangun query string pengalihan yang aman
$buildRedirectUrl = static function (string $status, string $q): string {
    $qs = [];
    if ($status !== '') {
        $qs['status'] = $status;
    }
    if ($q !== '') {
        $qs['q'] = $q;
    }
    return 'pesanan.php' . (!empty($qs) ? '?' . http_build_query($qs) : '');
};

// Tangani pembaruan status pesanan (POST + CSRF + Ownership Check + Transaksi PDO + Audit Log)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $returnStatus = trim((string) ($_POST['return_status'] ?? ''));
    if ($returnStatus !== '' && !in_array($returnStatus, DANUS_ORDER_STATUSES, true)) {
        $returnStatus = '';
    }
    $returnQuery = trim((string) ($_POST['return_q'] ?? ''));
    $redirectUrl = $buildRedirectUrl($returnStatus, $returnQuery);

    $csrfToken = $_POST['csrf_token'] ?? null;
    if (!verify_csrf_token(is_string($csrfToken) ? $csrfToken : null)) {
        catatLogAktivitas(
            $pdo,
            $sellerId,
            'penjual',
            'ACCESS_DENIED',
            'orders',
            null,
            null,
            ['page' => 'pesanan.php', 'reason' => 'invalid_csrf'],
            'DENIED'
        );
        set_flash_message('error', 'Permintaan tidak valid atau token keamanan kedaluwarsa. Silakan muat ulang halaman.');
        header('Location: ' . $redirectUrl);
        exit;
    }

    $rawOrderId = $_POST['order_id'] ?? '';
    $validId    = filter_var($rawOrderId, FILTER_VALIDATE_INT);
    $orderId    = ($validId !== false && (int) $validId > 0) ? (int) $validId : 0;
    $newStatus  = trim((string) ($_POST['status_pesanan'] ?? ''));

    if ($orderId <= 0 || !in_array($newStatus, DANUS_ORDER_STATUSES, true)) {
        set_flash_message('error', 'Data pesanan atau status tujuan tidak valid.');
        header('Location: ' . $redirectUrl);
        exit;
    }

    try {
        $pdo->beginTransaction();

        // Ownership check ketat: hanya pesanan dengan seller_id milik penjual yang sedang login (SR-04, AR-03)
        $stmtOrder = $pdo->prepare(
            'SELECT id, kode_pesanan, seller_id, status_pesanan, total_harga
             FROM orders
             WHERE id = :id AND seller_id = :seller_id
             LIMIT 1
             FOR UPDATE'
        );
        $stmtOrder->execute([
            ':id'        => $orderId,
            ':seller_id' => $sellerId,
        ]);
        $order = $stmtOrder->fetch();

        if (!$order) {
            $pdo->rollBack();
            catatLogAktivitas(
                $pdo,
                $sellerId,
                'penjual',
                'ACCESS_DENIED',
                'orders',
                $orderId,
                null,
                ['page' => 'pesanan.php', 'reason' => 'not_found_or_not_owner'],
                'DENIED'
            );
            set_flash_message('error', 'Pesanan tidak ditemukan atau Anda tidak memiliki akses untuk mengubahnya.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        $oldStatus = (string) $order['status_pesanan'];
        if ($oldStatus === $newStatus) {
            $pdo->rollBack();
            set_flash_message('info', 'Status pesanan ' . $order['kode_pesanan'] . ' sudah berada pada status "' . $newStatus . '".');
            header('Location: ' . $redirectUrl);
            exit;
        }

        $stmtUpdate = $pdo->prepare(
            'UPDATE orders
             SET status_pesanan = :status_pesanan
             WHERE id = :id AND seller_id = :seller_id'
        );
        $stmtUpdate->execute([
            ':status_pesanan' => $newStatus,
            ':id'             => $orderId,
            ':seller_id'      => $sellerId,
        ]);

        catatLogAktivitas(
            $pdo,
            $sellerId,
            'penjual',
            'UPDATE_ORDER_STATUS',
            'orders',
            $orderId,
            [
                'kode_pesanan'   => (string) $order['kode_pesanan'],
                'status_pesanan' => $oldStatus,
            ],
            [
                'kode_pesanan'   => (string) $order['kode_pesanan'],
                'status_pesanan' => $newStatus,
            ],
            'ALLOWED',
            true
        );

        $pdo->commit();

        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        set_flash_message(
            'success',
            'Status pesanan ' . $order['kode_pesanan'] . ' berhasil diperbarui dari "' . $oldStatus . '" menjadi "' . $newStatus . '".'
        );
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Update order status failed: ' . $e->getMessage());
        set_flash_message('error', 'Terjadi kesalahan saat memperbarui status pesanan. Silakan coba lagi.');
    }

    header('Location: ' . $redirectUrl);
    exit;
}

$flash     = pull_flash_message();
$loadError = '';
$orders    = [];
$itemsByOrder = [];
$statusCounts = [
    'Semua'    => 0,
    'Menunggu' => 0,
    'Diproses' => 0,
    'Selesai'  => 0,
];

try {
    // Hitung jumlah pesanan per status khusus milik penjual
    $stmtCounts = $pdo->prepare(
        'SELECT status_pesanan, COUNT(*) AS jumlah
         FROM orders
         WHERE seller_id = :seller_id
         GROUP BY status_pesanan'
    );
    $stmtCounts->execute([':seller_id' => $sellerId]);
    foreach ($stmtCounts->fetchAll() as $row) {
        $st = (string) $row['status_pesanan'];
        $cnt = (int) $row['jumlah'];
        if (isset($statusCounts[$st])) {
            $statusCounts[$st] = $cnt;
        }
        $statusCounts['Semua'] += $cnt;
    }

    // Ambil daftar pesanan COD milik penjual + kontak pembeli terkait pesanan (SR-04, DD-02)
    $sql = 'SELECT
                o.id,
                o.kode_pesanan,
                o.total_harga,
                o.metode_bayar,
                o.titik_cod,
                o.status_pesanan,
                o.created_at,
                u.nama_lengkap AS nama_pembeli,
                u.no_wa AS no_wa_pembeli
            FROM orders o
            INNER JOIN users u ON u.id = o.buyer_id
            WHERE o.seller_id = :seller_id';
    $params = [':seller_id' => $sellerId];

    if ($filterStatus !== '') {
        $sql .= ' AND o.status_pesanan = :status_pesanan';
        $params[':status_pesanan'] = $filterStatus;
    }

    if ($searchQuery !== '') {
        $sql .= ' AND (o.kode_pesanan LIKE :q_kode OR u.nama_lengkap LIKE :q_nama OR o.titik_cod LIKE :q_cod)';
        $likeVal = '%' . $searchQuery . '%';
        $params[':q_kode'] = $likeVal;
        $params[':q_nama'] = $likeVal;
        $params[':q_cod']  = $likeVal;
    }

    $sql .= ' ORDER BY o.created_at DESC, o.id DESC';

    $stmtOrders = $pdo->prepare($sql);
    $stmtOrders->execute($params);
    $orders = $stmtOrders->fetchAll();

    // Ambil rincian item pesanan dalam 1 kueri batch (mencegah N+1)
    if (!empty($orders)) {
        $orderIds = array_map(static fn(array $o): int => (int) $o['id'], $orders);
        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
        $stmtItems = $pdo->prepare(
            "SELECT oi.order_id, oi.qty, oi.harga_satuan, oi.subtotal, p.nama_produk
             FROM order_items oi
             INNER JOIN products p ON p.id = oi.product_id
             WHERE oi.order_id IN ($placeholders)
             ORDER BY oi.id ASC"
        );
        $stmtItems->execute($orderIds);
        foreach ($stmtItems->fetchAll() as $itemRow) {
            $oid = (int) $itemRow['order_id'];
            $itemsByOrder[$oid][] = $itemRow;
        }
    }
} catch (PDOException $e) {
    error_log('Fetch orders failed: ' . $e->getMessage());
    $loadError = 'Gagal memuat daftar pesanan COD. Silakan muat ulang halaman.';
}

$hasActiveFilter    = ($filterStatus !== '' || $searchQuery !== '');
$pendingOrdersCount = $statusCounts['Menunggu'];
$csrfToken          = generate_csrf_token();

$pageTitle   = 'Pesanan COD — DanusGo';
$activeMenu  = 'pesanan';
$headerTitle = 'Pesanan Masuk & Rekap COD';

require_once __DIR__ . '/includes/header.php';
?>
<section class="page-header" aria-label="Ringkasan Pesanan COD">
    <div>
        <p class="page-subtitle">
            Kelola pesanan masuk COD milik <strong><?php echo danusEscape($_SESSION['nama_organisasi'] ?: 'toko Anda'); ?></strong>.
            Total pesanan: <strong><?php echo danusEscape($statusCounts['Semua']); ?></strong>
            (<?php echo danusEscape($statusCounts['Menunggu']); ?> Menunggu).
        </p>
    </div>
    <a href="dashboard.php" class="btn btn--secondary">Lihat Rekap Dashboard</a>
</section>

<?php if ($flash !== null && $flash['message'] !== ''): ?>
    <div class="alert alert--<?php echo danusEscape($flash['type']); ?>" role="status">
        <p><?php echo danusEscape($flash['message']); ?></p>
    </div>
<?php endif; ?>

<?php if ($loadError !== ''): ?>
    <div class="alert alert--error" role="alert">
        <p><?php echo danusEscape($loadError); ?></p>
    </div>
<?php endif; ?>

<section class="table-card" aria-labelledby="ordersTableTitle">
    <div class="orders-filter-bar">
        <div class="orders-filter-top">
            <div>
                <h2 id="ordersTableTitle" class="table-card-title">Daftar Pesanan Masuk COD</h2>
                <p class="table-card-subtitle">Hanya transaksi dan kontak pembeli yang terkait pesanan Anda yang ditampilkan (SR-04).</p>
            </div>

            <nav class="status-tabs" aria-label="Filter Status Pesanan">
                <?php
                $tabs = [
                    ''         => 'Semua (' . $statusCounts['Semua'] . ')',
                    'Menunggu' => 'Menunggu (' . $statusCounts['Menunggu'] . ')',
                    'Diproses' => 'Diproses (' . $statusCounts['Diproses'] . ')',
                    'Selesai'  => 'Selesai (' . $statusCounts['Selesai'] . ')',
                ];
                ?>
                <?php foreach ($tabs as $tabVal => $tabLabel): ?>
                    <?php $isTabActive = ($filterStatus === $tabVal); ?>
                    <a
                        href="<?php echo danusEscape($buildRedirectUrl($tabVal, $searchQuery)); ?>"
                        class="status-tab<?php echo $isTabActive ? ' is-active' : ''; ?>"
                        <?php echo $isTabActive ? 'aria-current="page"' : ''; ?>
                    >
                        <?php echo danusEscape($tabLabel); ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>

        <form method="GET" action="pesanan.php" class="orders-filter-controls" role="search" aria-label="Pencarian Pesanan COD">
            <?php if ($filterStatus !== ''): ?>
                <input type="hidden" name="status" value="<?php echo danusEscape($filterStatus); ?>">
            <?php endif; ?>
            <div class="filter-controls">
                <input
                    type="search"
                    name="q"
                    class="search-input"
                    value="<?php echo danusEscape($searchQuery); ?>"
                    placeholder="Cari kode, pembeli, atau titik COD..."
                    aria-label="Cari kode pesanan, nama pembeli, atau titik COD"
                >
                <button type="submit" class="btn btn--secondary">Cari</button>
                <?php if ($hasActiveFilter): ?>
                    <a href="pesanan.php" class="btn btn--secondary">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <?php if ($statusCounts['Semua'] === 0 && $loadError === ''): ?>
        <div class="empty-state" role="status">
            <h3 class="empty-state-title">Belum Ada Pesanan COD Masuk</h3>
            <p class="empty-state-desc">
                Pesanan COD dari mahasiswa untuk produk Anda akan muncul di halaman ini agar Anda dapat memproses dan memperbarui statusnya.
            </p>
            <a href="katalog.php" class="btn btn--primary">Periksa Katalog Produk</a>
        </div>
    <?php elseif (empty($orders) && $loadError === ''): ?>
        <div class="empty-state" role="status">
            <h3 class="empty-state-title">Pesanan Tidak Ditemukan</h3>
            <p class="empty-state-desc">
                Tidak ada pesanan COD yang cocok dengan filter status atau kata kunci pencarian saat ini.
            </p>
            <a href="pesanan.php" class="btn btn--secondary">Tampilkan Semua Pesanan</a>
        </div>
    <?php elseif (!empty($orders)): ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode &amp; Waktu</th>
                        <th>Pembeli &amp; WhatsApp</th>
                        <th>Rincian Item</th>
                        <th>Titik COD</th>
                        <th>Total COD</th>
                        <th>Status</th>
                        <th class="col-actions">Perbarui Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <?php
                        $orderId     = (int) $order['id'];
                        $status      = (string) $order['status_pesanan'];
                        $classes     = danus_order_status_classes($status);
                        $waUrl       = danus_format_whatsapp_url((string) $order['no_wa_pembeli']);
                        $orderItems  = $itemsByOrder[$orderId] ?? [];
                        ?>
                        <tr>
                            <td>
                                <span class="order-code-badge"><?php echo danusEscape($order['kode_pesanan']); ?></span>
                                <div class="product-meta"><?php echo danusEscape($order['created_at']); ?></div>
                            </td>
                            <td>
                                <div class="buyer-cell">
                                    <span class="buyer-name"><?php echo danusEscape($order['nama_pembeli']); ?></span>
                                    <?php if ($waUrl !== ''): ?>
                                        <a
                                            href="<?php echo danusEscape($waUrl); ?>"
                                            class="wa-link"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            WA Pembeli &middot; <?php echo danusEscape($order['no_wa_pembeli']); ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="product-meta"><?php echo danusEscape($order['no_wa_pembeli']); ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <?php if (!empty($orderItems)): ?>
                                    <?php foreach ($orderItems as $item): ?>
                                        <div class="product-meta">
                                            <strong><?php echo danusEscape((int) $item['qty'] . 'x'); ?></strong>
                                            <?php echo danusEscape($item['nama_produk']); ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <span class="diff-empty">-</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo danusEscape($order['titik_cod']); ?></td>
                            <td class="total-cod-cell">
                                <span class="total-cod-amount"><?php echo danusEscape(danus_format_rupiah((int) $order['total_harga'])); ?></span>
                                <div class="product-meta"><?php echo danusEscape($order['metode_bayar']); ?></div>
                            </td>
                            <td>
                                <span class="status-badge <?php echo danusEscape($classes['badge']); ?>">
                                    <?php echo danusEscape($status); ?>
                                </span>
                            </td>
                            <td class="col-actions">
                                <form method="POST" action="pesanan.php" class="action-group">
                                    <input type="hidden" name="csrf_token" value="<?php echo danusEscape($csrfToken); ?>">
                                    <input type="hidden" name="order_id" value="<?php echo danusEscape($orderId); ?>">
                                    <input type="hidden" name="return_status" value="<?php echo danusEscape($filterStatus); ?>">
                                    <input type="hidden" name="return_q" value="<?php echo danusEscape($searchQuery); ?>">
                                    <select
                                        name="status_pesanan"
                                        class="status-select <?php echo danusEscape($classes['select']); ?>"
                                        aria-label="<?php echo danusEscape('Ubah status pesanan ' . $order['kode_pesanan']); ?>"
                                    >
                                        <?php foreach (DANUS_ORDER_STATUSES as $statusOpt): ?>
                                            <option
                                                value="<?php echo danusEscape($statusOpt); ?>"
                                                <?php echo $status === $statusOpt ? 'selected' : ''; ?>
                                            >
                                                <?php echo danusEscape($statusOpt); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn--primary btn--sm">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php
require_once __DIR__ . '/includes/footer.php';
