<?php
// edit_produk.php
// Modul Ubah Produk & Status Ready/PO dengan Ownership Check & Audit Old/New (F-WEB-05: SR-03, SR-05, SR-06, AR-03, AC-04, AC-08)

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/audit_logger.php';
require_once __DIR__ . '/includes/auth_guard.php';
require_once __DIR__ . '/includes/product_helper.php';

require_seller_auth();

$sellerId = (int) $_SESSION['user_id'];
$rawId    = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['id'] ?? $_GET['id'] ?? '') : ($_GET['id'] ?? '');
$idValid  = filter_var($rawId, FILTER_VALIDATE_INT);
$productId = ($idValid !== false && (int) $idValid > 0) ? (int) $idValid : 0;

$product     = null;
$accessDenied = false;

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
        ['page' => 'edit_produk.php', 'reason' => 'invalid_product_id'],
        'DENIED'
    );
} else {
    try {
        // Ownership check: hanya boleh mengambil produk milik penjual yang sedang login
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
                ['page' => 'edit_produk.php', 'reason' => 'not_found_or_not_owner'],
                'DENIED'
            );
        }
    } catch (PDOException $e) {
        error_log('Fetch product for edit failed: ' . $e->getMessage());
        $accessDenied = true;
    }
}

$errors      = [];
$fieldErrors = [];
$formData    = [
    'nama_produk'         => $product ? (string) $product['nama_produk'] : '',
    'kategori'            => $product ? (string) $product['kategori'] : '',
    'harga'               => $product ? (string) $product['harga'] : '',
    'lokasi_gedung'       => $product ? (string) $product['lokasi_gedung'] : '',
    'status_ketersediaan' => $product ? (string) $product['status_ketersediaan'] : 'Ready',
    'deskripsi'           => $product ? (string) ($product['deskripsi'] ?? '') : '',
];

if (!$accessDenied && $product && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (is_post_size_exceeded()) {
        $fieldErrors['foto'] = 'Ukuran foto produk maksimal 2 MB.';
        $errors[]            = $fieldErrors['foto'];
    } else {
        $csrfToken = $_POST['csrf_token'] ?? null;

        if (!verify_csrf_token(is_string($csrfToken) ? $csrfToken : null)) {
            $errors[] = 'Permintaan tidak valid atau token keamanan kedaluwarsa. Silakan muat ulang halaman.';
            catatLogAktivitas(
                $pdo,
                $sellerId,
                'penjual',
                'ACCESS_DENIED',
                'products',
                $productId,
                null,
                ['page' => 'edit_produk.php', 'reason' => 'invalid_csrf'],
                'DENIED'
            );
        } else {
            $validation  = validate_product_input($_POST);
            $cleanData   = $validation['data'];
            $fieldErrors = $validation['fieldErrors'];

            $formData = [
                'nama_produk'         => (string) $cleanData['nama_produk'],
                'kategori'            => (string) $cleanData['kategori'],
                'harga'               => (string) ($_POST['harga'] ?? ''),
                'lokasi_gedung'       => (string) $cleanData['lokasi_gedung'],
                'status_ketersediaan' => (string) ($cleanData['status_ketersediaan'] !== '' ? $cleanData['status_ketersediaan'] : 'Ready'),
                'deskripsi'           => (string) ($cleanData['deskripsi'] ?? ''),
            ];

            $uploadResult = process_product_photo_upload($_FILES['foto'] ?? null, false, !empty($fieldErrors));
            if (!$uploadResult['ok']) {
                $fieldErrors['foto'] = (string) $uploadResult['error'];
            }

            $errors = array_values($fieldErrors);

            if (empty($errors)) {
                $oldFotoPath = (string) $product['foto_path'];
                $newFotoPath = ($uploadResult['uploaded'] && is_string($uploadResult['path']))
                    ? $uploadResult['path']
                    : $oldFotoPath;

                $oldSnapshot = build_product_audit_snapshot($product);

                try {
                    $stmtUpdate = $pdo->prepare(
                        'UPDATE products
                         SET nama_produk         = :nama_produk,
                             kategori            = :kategori,
                             harga               = :harga,
                             lokasi_gedung       = :lokasi_gedung,
                             foto_path           = :foto_path,
                             status_ketersediaan = :status_ketersediaan,
                             deskripsi           = :deskripsi
                         WHERE id = :id AND seller_id = :seller_id'
                    );
                    $stmtUpdate->execute([
                        ':nama_produk'         => $cleanData['nama_produk'],
                        ':kategori'            => $cleanData['kategori'],
                        ':harga'               => (int) $cleanData['harga'],
                        ':lokasi_gedung'       => $cleanData['lokasi_gedung'],
                        ':foto_path'           => $newFotoPath,
                        ':status_ketersediaan' => $cleanData['status_ketersediaan'],
                        ':deskripsi'           => $cleanData['deskripsi'],
                        ':id'                  => $productId,
                        ':seller_id'           => $sellerId,
                    ]);

                    if ($uploadResult['uploaded'] && $newFotoPath !== $oldFotoPath) {
                        delete_product_photo($oldFotoPath);
                    }

                    $newSnapshot = build_product_audit_snapshot([
                        'nama_produk'         => $cleanData['nama_produk'],
                        'kategori'            => $cleanData['kategori'],
                        'harga'               => (int) $cleanData['harga'],
                        'lokasi_gedung'       => $cleanData['lokasi_gedung'],
                        'status_ketersediaan' => $cleanData['status_ketersediaan'],
                        'foto_path'           => $newFotoPath,
                        'deskripsi'           => $cleanData['deskripsi'],
                    ]);

                    catatLogAktivitas(
                        $pdo,
                        $sellerId,
                        'penjual',
                        'UPDATE_PRODUCT',
                        'products',
                        $productId,
                        $oldSnapshot,
                        $newSnapshot,
                        'ALLOWED'
                    );

                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    set_flash_message('success', 'Perubahan produk "' . $cleanData['nama_produk'] . '" berhasil disimpan.');
                    header('Location: katalog.php');
                    exit;
                } catch (PDOException $e) {
                    if ($uploadResult['uploaded'] && is_string($uploadResult['path'])) {
                        delete_product_photo($uploadResult['path']);
                    }
                    error_log('Update product failed: ' . $e->getMessage());
                    $errors[] = 'Terjadi kesalahan saat memperbarui produk. Silakan coba lagi.';
                }
            }
        }
    }
}

if ($accessDenied) {
    http_response_code(403);
}

$csrfToken    = generate_csrf_token();
$pageTitle    = 'Ubah Produk — DanusGo';
$activeMenu   = 'katalog';
$headerTitle  = 'Ubah Produk Danus';
$extraScripts = ['assets/js/validasi.js'];

require_once __DIR__ . '/includes/header.php';
?>
<div class="form-page-container">
    <div class="form-page-head">
        <a href="katalog.php" class="back-link">&larr; Kembali ke Katalog Produk</a>
        <div class="form-title-row">
            <h2 class="form-page-title">Ubah Produk Danus</h2>
            <span class="mode-badge">Edit Produk</span>
        </div>
        <p class="form-page-subtitle">Perbarui harga, status Ready/PO, lokasi gedung, atau unggah foto baru jika diperlukan.</p>
    </div>

    <?php if ($accessDenied): ?>
        <div class="alert alert--error" role="alert">
            <p>Data tidak ditemukan atau Anda tidak memiliki akses untuk mengubah produk ini.</p>
        </div>
        <div>
            <a href="katalog.php" class="btn btn--secondary">Kembali ke Katalog</a>
        </div>
    <?php else: ?>
        <?php if (!empty($errors)): ?>
            <div class="alert alert--error" role="alert">
                <?php if (count($errors) === 1): ?>
                    <p><?php echo danusEscape($errors[0]); ?></p>
                <?php else: ?>
                    <ul class="alert-list">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo danusEscape($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <form
            method="POST"
            action="edit_produk.php?id=<?php echo danusEscape($productId); ?>"
            enctype="multipart/form-data"
            class="form-card<?php echo !empty($fieldErrors) ? ' was-validated' : ''; ?>"
            data-product-form
        >
            <input type="hidden" name="csrf_token" value="<?php echo danusEscape($csrfToken); ?>">
            <input type="hidden" name="id" value="<?php echo danusEscape($productId); ?>">

            <div class="form-grid-2">
                <div class="form-group col-span-full">
                    <label for="nama_produk" class="form-label">Nama Produk</label>
                    <input
                        type="text"
                        id="nama_produk"
                        name="nama_produk"
                        class="form-input"
                        value="<?php echo danusEscape($formData['nama_produk']); ?>"
                        minlength="2"
                        maxlength="120"
                        required
                    >
                    <span class="field-error" data-error-for="nama_produk"<?php echo empty($fieldErrors['nama_produk']) ? ' hidden' : ''; ?>>
                        <?php echo danusEscape($fieldErrors['nama_produk'] ?? ''); ?>
                    </span>
                </div>

                <div class="form-group">
                    <label for="kategori" class="form-label">Kategori</label>
                    <select id="kategori" name="kategori" class="filter-select" required>
                        <option value="">-- Pilih Kategori --</option>
                        <?php foreach (DANUS_PRODUCT_CATEGORIES as $kategoriOption): ?>
                            <option
                                value="<?php echo danusEscape($kategoriOption); ?>"
                                <?php echo $formData['kategori'] === $kategoriOption ? 'selected' : ''; ?>
                            >
                                <?php echo danusEscape($kategoriOption); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="field-error" data-error-for="kategori"<?php echo empty($fieldErrors['kategori']) ? ' hidden' : ''; ?>>
                        <?php echo danusEscape($fieldErrors['kategori'] ?? ''); ?>
                    </span>
                </div>

                <div class="form-group">
                    <label for="harga" class="form-label">Harga Satuan (Rupiah)</label>
                    <div class="input-prefix-group">
                        <span class="input-prefix">Rp</span>
                        <input
                            type="number"
                            id="harga"
                            name="harga"
                            class="form-input"
                            value="<?php echo danusEscape($formData['harga']); ?>"
                            min="1"
                            step="1"
                            required
                        >
                    </div>
                    <span class="field-error" data-error-for="harga"<?php echo empty($fieldErrors['harga']) ? ' hidden' : ''; ?>>
                        <?php echo danusEscape($fieldErrors['harga'] ?? ''); ?>
                    </span>
                </div>

                <div class="form-group">
                    <label for="lokasi_gedung" class="form-label">Lokasi Gedung Kampus</label>
                    <input
                        type="text"
                        id="lokasi_gedung"
                        name="lokasi_gedung"
                        class="form-input"
                        value="<?php echo danusEscape($formData['lokasi_gedung']); ?>"
                        maxlength="80"
                        required
                    >
                    <span class="field-error" data-error-for="lokasi_gedung"<?php echo empty($fieldErrors['lokasi_gedung']) ? ' hidden' : ''; ?>>
                        <?php echo danusEscape($fieldErrors['lokasi_gedung'] ?? ''); ?>
                    </span>
                </div>

                <div class="form-group">
                    <span class="form-label">Status Ketersediaan</span>
                    <div class="segmented-radio-grid">
                        <label class="segmented-radio-card">
                            <input
                                type="radio"
                                name="status_ketersediaan"
                                value="Ready"
                                <?php echo $formData['status_ketersediaan'] === 'Ready' ? 'checked' : ''; ?>
                                required
                            >
                            <span class="status-dot status-dot--ready" aria-hidden="true"></span>
                            <span>Ready</span>
                        </label>
                        <label class="segmented-radio-card">
                            <input
                                type="radio"
                                name="status_ketersediaan"
                                value="PO"
                                <?php echo $formData['status_ketersediaan'] === 'PO' ? 'checked' : ''; ?>
                                required
                            >
                            <span class="status-dot status-dot--po" aria-hidden="true"></span>
                            <span>Pre-Order (PO)</span>
                        </label>
                    </div>
                    <span class="field-error" data-error-for="status_ketersediaan"<?php echo empty($fieldErrors['status_ketersediaan']) ? ' hidden' : ''; ?>>
                        <?php echo danusEscape($fieldErrors['status_ketersediaan'] ?? ''); ?>
                    </span>
                </div>

                <div class="form-group col-span-full">
                    <label for="foto" class="form-label">Foto Produk (Opsional saat ubah)</label>
                    <?php if (!empty($product['foto_path'])): ?>
                        <div class="product-cell">
                            <img
                                src="<?php echo danusEscape($product['foto_path']); ?>"
                                alt="<?php echo danusEscape('Foto saat ini ' . $product['nama_produk']); ?>"
                                class="product-thumb"
                            >
                            <span class="form-hint">Foto saat ini dipertahankan jika tidak mengunggah foto baru.</span>
                        </div>
                    <?php endif; ?>
                    <input
                        type="file"
                        id="foto"
                        name="foto"
                        class="form-input"
                        accept=".jpg,.jpeg,.png"
                    >
                    <span class="form-hint">Format JPG, JPEG, atau PNG maksimal 2 MB.</span>
                    <span class="field-error" data-error-for="foto"<?php echo empty($fieldErrors['foto']) ? ' hidden' : ''; ?>>
                        <?php echo danusEscape($fieldErrors['foto'] ?? ''); ?>
                    </span>
                </div>

                <div class="form-group col-span-full">
                    <label for="deskripsi" class="form-label">Deskripsi Produk (Opsional)</label>
                    <textarea
                        id="deskripsi"
                        name="deskripsi"
                        class="form-textarea"
                        maxlength="2000"
                        placeholder="Tambahkan keterangan varian rasa, isi per kemasan, atau jadwal pengambilan pesanan..."
                    ><?php echo danusEscape($formData['deskripsi']); ?></textarea>
                    <span class="field-error" data-error-for="deskripsi"<?php echo empty($fieldErrors['deskripsi']) ? ' hidden' : ''; ?>>
                        <?php echo danusEscape($fieldErrors['deskripsi'] ?? ''); ?>
                    </span>
                </div>
            </div>

            <div class="form-card-footer">
                <a href="katalog.php" class="btn btn--secondary">Batal</a>
                <button type="submit" class="btn btn--primary">Simpan Perubahan</button>
            </div>
        </form>
    <?php endif; ?>
</div>
<?php
require_once __DIR__ . '/includes/footer.php';
