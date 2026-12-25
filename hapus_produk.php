<?php
// hapus_produk.php
// Modul Konfirmasi & Hapus Produk Aman dengan Transaksi PDO (F-WEB-06: SR-03, SR-06, AR-03, AC-05, AC-08)

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/audit_logger.php';
require_once __DIR__ . '/includes/auth_guard.php';
require_once __DIR__ . '/includes/product_helper.php';

require_seller_auth();

$sellerId  = (int) $_SESSION['user_id'];
$rawId     = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['id'] ?? $_GET['id'] ?? '') : ($_GET['id'] ?? '');
$idValid   = filter_var($rawId, FILTER_VALIDATE_INT);
$productId = ($idValid !== false && (int) $idValid > 0) ? (int) $idValid : 0;

$product      = null;
$accessDenied = false;
$errorMessage = '';

if ($productId <= 0) {
    $accessDenied = true;
    catatLogAktivitas(
        $pdo,
        $sellerId,
        'penjual',
        'ACCESS_DENIED',
        'products',
        null,
        null,
        ['page' => 'hapus_produk.php', 'reason' => 'invalid_product_id'],
        'DENIED'
    );
} else {
    try {
        // Ownership check: hanya boleh menghapus produk milik penjual yang sedang login
        $stmtProduct = $pdo->prepare(
            'SELECT id, seller_id, nama_produk, kategori, harga, lokasi_gedung,
                    foto_path, status_ketersediaan, deskripsi
             FROM products
             WHERE id = :id AND seller_id = :seller_id
             LIMIT 1'
        );
        $stmtProduct->execute([
            ':id'        => $productId,
            ':seller_id' => $sellerId,
        ]);
        $product = $stmtProduct->fetch();

        if (!$product) {
            $accessDenied = true;
            catatLogAktivitas(
                $pdo,
                $sellerId,
                'penjual',
                'ACCESS_DENIED',
                'products',
                $productId,
                null,
                ['page' => 'hapus_produk.php', 'reason' => 'not_found_or_not_owner'],
                'DENIED'
            );
        }
    } catch (PDOException $e) {
        error_log('Fetch product for delete failed: ' . $e->getMessage());
        $accessDenied = true;
    }
}

if (!$accessDenied && $product && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? null;

    if (!verify_csrf_token(is_string($csrfToken) ? $csrfToken : null)) {
        $errorMessage = 'Permintaan tidak valid atau token keamanan kedaluwarsa. Silakan muat ulang halaman.';
        catatLogAktivitas(
            $pdo,
            $sellerId,
            'penjual',
            'ACCESS_DENIED',
            'products',
            $productId,
            null,
            ['page' => 'hapus_produk.php', 'reason' => 'invalid_csrf'],
            'DENIED'
        );
    } else {
        try {
            $pdo->beginTransaction();

            $stmtLockRow = $pdo->prepare(
                'SELECT id, seller_id, nama_produk, kategori, harga, lokasi_gedung,
                        foto_path, status_ketersediaan, deskripsi
                 FROM products
                 WHERE id = :id AND seller_id = :seller_id
                 LIMIT 1
                 FOR UPDATE'
            );
            $stmtLockRow->execute([
                ':id'        => $productId,
                ':seller_id' => $sellerId,
            ]);
            $lockedProduct = $stmtLockRow->fetch();

            if (!$lockedProduct) {
                $pdo->rollBack();
                $accessDenied = true;
                catatLogAktivitas(
                    $pdo,
                    $sellerId,
                    'penjual',
                    'ACCESS_DENIED',
                    'products',
                    $productId,
                    null,
                    ['page' => 'hapus_produk.php', 'reason' => 'not_found_on_delete'],
                    'DENIED'
                );
            } else {
                $oldSnapshot = build_product_audit_snapshot($lockedProduct);
                $fotoToDelete = (string) $lockedProduct['foto_path'];

                $stmtDelete = $pdo->prepare(
                    'DELETE FROM products WHERE id = :id AND seller_id = :seller_id'
                );
                $stmtDelete->execute([
                    ':id'        => $productId,
                    ':seller_id' => $sellerId,
                ]);

                if ($stmtDelete->rowCount() !== 1) {
                    $pdo->rollBack();
                    $errorMessage = 'Produk gagal dihapus karena data tidak ditemukan.';
                } else {
                    catatLogAktivitas(
                        $pdo,
                        $sellerId,
                        'penjual',
                        'DELETE_PRODUCT',
                        'products',
                        $productId,
                        $oldSnapshot,
                        null,
                        'ALLOWED',
                        true
                    );

                    $pdo->commit();

                    // Hapus file fisik foto setelah transaksi DB benar-benar commit
                    delete_product_photo($fotoToDelete);

                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    set_flash_message('success', 'Produk "' . $lockedProduct['nama_produk'] . '" berhasil dihapus dari katalog.');
                    header('Location: katalog.php');
                    exit;
                }
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ((string) $e->getCode() === '23000') {
                $errorMessage = 'Produk tidak dapat dihapus karena sudah memiliki riwayat pesanan COD.';
            } else {
                error_log('Delete product transaction failed: ' . $e->getMessage());
                $errorMessage = 'Terjadi kesalahan saat menghapus produk. Silakan coba lagi.';
            }
        }
    }
}

if ($accessDenied) {
    http_response_code(403);
}

$csrfToken   = generate_csrf_token();
$pageTitle   = 'Hapus Produk — DanusGo';
$activeMenu  = 'katalog';
$headerTitle = 'Konfirmasi Hapus Produk';

require_once __DIR__ . '/includes/header.php';
?>
<div class="form-page-container confirm-card">
    <div class="form-page-head">
        <a href="katalog.php" class="back-link">&larr; Kembali ke Katalog Produk</a>
        <div class="form-title-row">
            <h2 class="form-page-title">Konfirmasi Hapus Produk</h2>
        </div>
        <p class="form-page-subtitle">Tindakan ini akan menghapus produk dari E-Katalog dan mencatatnya ke log audit.</p>
    </div>

    <?php if ($accessDenied): ?>
        <div class="alert alert--error" role="alert">
            <p>Data tidak ditemukan atau Anda tidak memiliki akses untuk menghapus produk ini.</p>
        </div>
        <div>
            <a href="katalog.php" class="btn btn--secondary">Kembali ke Katalog</a>
        </div>
    <?php else: ?>
        <?php if ($errorMessage !== ''): ?>
            <div class="alert alert--error" role="alert">
                <p><?php echo danusEscape($errorMessage); ?></p>
            </div>
        <?php endif; ?>

        <section class="form-card" aria-labelledby="deleteConfirmHeading">
            <div class="panel-card-body">
                <h3 id="deleteConfirmHeading" class="panel-card-title">Apakah Anda yakin ingin menghapus produk ini?</h3>
                <p class="page-subtitle">Produk yang sudah dihapus tidak dapat dikembalikan.</p>

                <div class="product-cell confirm-product-preview">
                    <img
                        src="<?php echo danusEscape($product['foto_path']); ?>"
                        alt="<?php echo danusEscape('Foto ' . $product['nama_produk']); ?>"
                        class="product-thumb"
                    >
                    <div>
                        <div class="product-name"><?php echo danusEscape($product['nama_produk']); ?></div>
                        <div class="product-meta">
                            <?php echo danusEscape($product['kategori']); ?> &bull;
                            <?php echo danusEscape(danus_format_rupiah((int) $product['harga'])); ?> &bull;
                            <?php echo danusEscape($product['status_ketersediaan']); ?>
                        </div>
                    </div>
                </div>
            </div>

            <form method="POST" action="hapus_produk.php?id=<?php echo danusEscape($productId); ?>" class="form-card-footer">
                <input type="hidden" name="csrf_token" value="<?php echo danusEscape($csrfToken); ?>">
                <input type="hidden" name="id" value="<?php echo danusEscape($productId); ?>">
                <a href="katalog.php" class="btn btn--secondary">Batal</a>
                <button type="submit" class="btn btn--danger">Ya, Hapus</button>
            </form>
        </section>
    <?php endif; ?>
</div>
<?php
require_once __DIR__ . '/includes/footer.php';
