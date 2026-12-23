<?php
// katalog.php
// Daftar E-Katalog Produk Milik Penjual, Filter/Pencarian, & Empty State AC-06 (F-WEB-03: SR-03, SR-05, AC-06, AC-07)

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth_guard.php';
require_once __DIR__ . '/includes/product_helper.php';

require_seller_auth();

$sellerId = (int) $_SESSION['user_id'];
$flash    = pull_flash_message();

// Ambil & sanitasi parameter filter GET
$searchQuery    = trim((string) ($_GET['q'] ?? ''));
$filterKategori = trim((string) ($_GET['kategori'] ?? ''));
$filterStatus   = trim((string) ($_GET['status'] ?? ''));

if ($filterKategori !== '' && !in_array($filterKategori, DANUS_PRODUCT_CATEGORIES, true)) {
    $filterKategori = '';
}

if ($filterStatus !== '' && !in_array($filterStatus, DANUS_PRODUCT_STATUSES, true)) {
    $filterStatus = '';
}

$totalSellerProducts = 0;
$products            = [];
$loadError           = '';

try {
    $stmtCount = $pdo->prepare('SELECT COUNT(*) FROM products WHERE seller_id = :seller_id');
    $stmtCount->execute([':seller_id' => $sellerId]);
    $totalSellerProducts = (int) $stmtCount->fetchColumn();

    $sql = 'SELECT id, seller_id, nama_produk, kategori, harga, lokasi_gedung,
                   foto_path, status_ketersediaan, deskripsi, created_at, updated_at
            FROM products
            WHERE seller_id = :seller_id';
    $params = [':seller_id' => $sellerId];

    if ($searchQuery !== '') {
        $sql .= ' AND (nama_produk LIKE :search_nama OR lokasi_gedung LIKE :search_lokasi)';
        $likeValue = '%' . $searchQuery . '%';
        $params[':search_nama']   = $likeValue;
        $params[':search_lokasi'] = $likeValue;
    }

    if ($filterKategori !== '') {
        $sql .= ' AND kategori = :kategori';
        $params[':kategori'] = $filterKategori;
    }

    if ($filterStatus !== '') {
        $sql .= ' AND status_ketersediaan = :status';
        $params[':status'] = $filterStatus;
    }

    $sql .= ' ORDER BY created_at DESC, id DESC';

    $stmtProducts = $pdo->prepare($sql);
    $stmtProducts->execute($params);
    $products = $stmtProducts->fetchAll();
} catch (PDOException $e) {
    error_log('Catalog query failed: ' . $e->getMessage());
    $loadError = 'Gagal memuat data katalog produk. Silakan muat ulang halaman.';
}

$hasActiveFilter = ($searchQuery !== '' || $filterKategori !== '' || $filterStatus !== '');

$pageTitle   = 'Katalog Produk — DanusHub';
$activeMenu  = 'katalog';
$headerTitle = 'Katalog Produk Danus';

require_once __DIR__ . '/includes/header.php';
?>
<section class="page-header" aria-label="Ringkasan Katalog">
    <div>
        <p class="page-subtitle">
            Kelola produk Danus milik <?php echo danusEscape($_SESSION['nama_organisasi'] ?: 'akun Anda'); ?>.
            Total terdaftar: <strong><?php echo danusEscape($totalSellerProducts); ?></strong> produk.
        </p>
    </div>
    <a href="tambah_produk.php" class="btn btn--primary">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
        </svg>
        <span>+ Tambah Produk</span>
    </a>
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

<section class="table-card" aria-labelledby="catalogTableTitle">
    <div class="catalog-toolbar">
        <div>
            <h2 id="catalogTableTitle" class="table-card-title">Daftar Produk E-Katalog</h2>
            <p class="table-card-subtitle">Hanya produk milik akun penjual Anda yang ditampilkan.</p>
        </div>

        <form method="GET" action="katalog.php" class="table-toolbar" role="search" aria-label="Filter Katalog Produk">
            <div class="filter-controls">
                <input
                    type="search"
                    name="q"
                    class="search-input"
                    value="<?php echo danusEscape($searchQuery); ?>"
                    placeholder="Cari nama produk atau gedung..."
                    aria-label="Cari nama produk atau lokasi gedung"
                >

                <select name="kategori" class="filter-select" aria-label="Filter kategori produk">
                    <option value="">Semua Kategori</option>
                    <?php foreach (DANUS_PRODUCT_CATEGORIES as $kategoriOption): ?>
                        <option
                            value="<?php echo danusEscape($kategoriOption); ?>"
                            <?php echo $filterKategori === $kategoriOption ? 'selected' : ''; ?>
                        >
                            <?php echo danusEscape($kategoriOption); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="status" class="filter-select" aria-label="Filter status ketersediaan">
                    <option value="">Semua Status</option>
                    <?php foreach (DANUS_PRODUCT_STATUSES as $statusOption): ?>
                        <option
                            value="<?php echo danusEscape($statusOption); ?>"
                            <?php echo $filterStatus === $statusOption ? 'selected' : ''; ?>
                        >
                            <?php echo danusEscape($statusOption); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" class="btn btn--secondary">Terapkan</button>
                <?php if ($hasActiveFilter): ?>
                    <a href="katalog.php" class="btn btn--secondary">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <?php if ($totalSellerProducts === 0 && $loadError === ''): ?>
        <div class="empty-state" role="status">
            <div class="empty-state-icon" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                    <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                    <line x1="12" y1="22.08" x2="12" y2="12"></line>
                </svg>
            </div>
            <h3 class="empty-state-title">Katalog Masih Kosong</h3>
            <p class="empty-state-desc">
                Belum ada produk Danus di katalog Anda. Yuk, tambahkan produk pertama agar mahasiswa dapat mulai memesan!
            </p>
            <a href="tambah_produk.php" class="btn btn--primary">Tambah Produk Pertama</a>
        </div>
    <?php elseif (empty($products) && $loadError === ''): ?>
        <div class="empty-state" role="status">
            <h3 class="empty-state-title">Produk Tidak Ditemukan</h3>
            <p class="empty-state-desc">
                Tidak ada produk yang sesuai dengan kata kunci atau filter yang dipilih.
            </p>
            <a href="katalog.php" class="btn btn--secondary">Tampilkan Semua Produk</a>
        </div>
    <?php elseif (!empty($products)): ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Foto</th>
                        <th>Nama Produk</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Lokasi Gedung</th>
                        <th>Status</th>
                        <th class="col-actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                        <?php
                        $productId   = (int) $product['id'];
                        $isReady     = ($product['status_ketersediaan'] === 'Ready');
                        $statusClass = $isReady ? 'status-badge--ready' : 'status-badge--po';
                        ?>
                        <tr>
                            <td>
                                <img
                                    src="<?php echo danusEscape($product['foto_path']); ?>"
                                    alt="<?php echo danusEscape('Foto ' . $product['nama_produk']); ?>"
                                    class="product-thumb"
                                    loading="lazy"
                                >
                            </td>
                            <td>
                                <div class="product-name"><?php echo danusEscape($product['nama_produk']); ?></div>
                                <?php if (!empty($product['deskripsi'])): ?>
                                    <div class="product-meta"><?php echo danusEscape(danus_truncate((string) $product['deskripsi'], 72)); ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="category-badge"><?php echo danusEscape($product['kategori']); ?></span>
                            </td>
                            <td class="price-cell"><?php echo danusEscape(danus_format_rupiah((int) $product['harga'])); ?></td>
                            <td><?php echo danusEscape($product['lokasi_gedung']); ?></td>
                            <td>
                                <span class="status-badge <?php echo danusEscape($statusClass); ?>">
                                    <?php echo danusEscape($product['status_ketersediaan']); ?>
                                </span>
                            </td>
                            <td class="col-actions">
                                <div class="action-group">
                                    <a
                                        href="edit_produk.php?id=<?php echo danusEscape($productId); ?>"
                                        class="btn btn--secondary btn--sm"
                                        aria-label="<?php echo danusEscape('Edit ' . $product['nama_produk']); ?>"
                                    >
                                        Edit
                                    </a>
                                    <a
                                        href="hapus_produk.php?id=<?php echo danusEscape($productId); ?>"
                                        class="btn btn--danger-outline btn--sm"
                                        aria-label="<?php echo danusEscape('Hapus ' . $product['nama_produk']); ?>"
                                    >
                                        Hapus
                                    </a>
                                </div>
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
