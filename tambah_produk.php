<?php
// tambah_produk.php
// Modul Tambah Produk E-Katalog & Validasi Upload <= 2 MB (F-WEB-04: SR-03, SR-05, SR-06, AC-03, AC-08)

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/audit_logger.php';
require_once __DIR__ . '/includes/auth_guard.php';
require_once __DIR__ . '/includes/product_helper.php';

require_seller_auth();

$sellerId    = (int) $_SESSION['user_id'];
$errors      = [];
$fieldErrors = [];
$formData    = [
    'nama_produk'         => '',
    'kategori'            => '',
    'harga'               => '',
    'lokasi_gedung'       => '',
    'status_ketersediaan' => 'Ready',
    'deskripsi'           => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
                null,
                null,
                ['page' => 'tambah_produk.php', 'reason' => 'invalid_csrf'],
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

            $uploadResult = ['ok' => false, 'path' => null, 'error' => null, 'uploaded' => false];
            if (empty($fieldErrors)) {
                $uploadResult = process_product_photo_upload($_FILES['foto'] ?? null, true, false);
                if (!$uploadResult['ok']) {
                    $fieldErrors['foto'] = (string) $uploadResult['error'];
                }
            } else {
                // Validasi foto saja (dry-run) tanpa menyentuh disk agar semua pesan galat tampil sekaligus
                $uploadCheck = process_product_photo_upload($_FILES['foto'] ?? null, true, true);
                if (!$uploadCheck['ok']) {
                    $fieldErrors['foto'] = (string) $uploadCheck['error'];
                }
            }

            $errors = array_values($fieldErrors);

            if (empty($errors) && $uploadResult['ok'] && is_string($uploadResult['path'])) {
                $uploadedPath = $uploadResult['path'];

                try {
                    $stmtInsert = $pdo->prepare(
                        'INSERT INTO products
                            (seller_id, nama_produk, kategori, harga, lokasi_gedung, foto_path, status_ketersediaan, deskripsi)
                         VALUES
                            (:seller_id, :nama_produk, :kategori, :harga, :lokasi_gedung, :foto_path, :status_ketersediaan, :deskripsi)'
                    );
                    $stmtInsert->execute([
                        ':seller_id'           => $sellerId,
                        ':nama_produk'         => $cleanData['nama_produk'],
                        ':kategori'            => $cleanData['kategori'],
                        ':harga'               => (int) $cleanData['harga'],
                        ':lokasi_gedung'       => $cleanData['lokasi_gedung'],
                        ':foto_path'           => $uploadedPath,
                        ':status_ketersediaan' => $cleanData['status_ketersediaan'],
                        ':deskripsi'           => $cleanData['deskripsi'],
                    ]);

                    $newProductId = (int) $pdo->lastInsertId();

                    $newSnapshot = build_product_audit_snapshot([
                        'nama_produk'         => $cleanData['nama_produk'],
                        'kategori'            => $cleanData['kategori'],
                        'harga'               => (int) $cleanData['harga'],
                        'lokasi_gedung'       => $cleanData['lokasi_gedung'],
                        'status_ketersediaan' => $cleanData['status_ketersediaan'],
                        'foto_path'           => $uploadedPath,
                        'deskripsi'           => $cleanData['deskripsi'],
                    ]);

                    catatLogAktivitas(
                        $pdo,
                        $sellerId,
                        'penjual',
                        'CREATE_PRODUCT',
                        'products',
                        $newProductId,
                        null,
                        $newSnapshot,
                        'ALLOWED'
                    );

                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    set_flash_message('success', 'Produk "' . $cleanData['nama_produk'] . '" berhasil ditambahkan ke katalog.');
                    header('Location: katalog.php');
                    exit;
                } catch (PDOException $e) {
                    delete_product_photo($uploadedPath);
                    error_log('Create product failed: ' . $e->getMessage());
                    $errors[] = 'Terjadi kesalahan saat menyimpan produk. Silakan coba lagi.';
                }
            }
        }
    }
}

$csrfToken    = generate_csrf_token();
$pageTitle    = 'Tambah Produk — DanusGo';
$activeMenu   = 'tambah_produk';
$headerTitle  = 'Tambah Produk Baru';
$extraScripts = ['assets/js/validasi.js'];

require_once __DIR__ . '/includes/header.php';
?>
<div class="form-page-container">
    <div class="form-page-head">
        <a href="katalog.php" class="back-link">&larr; Kembali ke Katalog Produk</a>
        <div class="form-title-row">
            <h2 class="form-page-title">Tambah Produk Danus</h2>
            <span class="mode-badge">Produk Baru</span>
        </div>
        <p class="form-page-subtitle">Lengkapi detail produk dan unggah foto berformat JPG/JPEG/PNG (maksimal 2 MB).</p>
    </div>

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
        action="tambah_produk.php"
        enctype="multipart/form-data"
        class="form-card<?php echo !empty($fieldErrors) ? ' was-validated' : ''; ?>"
        data-product-form
    >
        <input type="hidden" name="csrf_token" value="<?php echo danusEscape($csrfToken); ?>">

        <div class="form-grid-2">
            <div class="form-group col-span-full">
                <label for="nama_produk" class="form-label">Nama Produk</label>
                <input
                    type="text"
                    id="nama_produk"
                    name="nama_produk"
                    class="form-input"
                    value="<?php echo danusEscape($formData['nama_produk']); ?>"
                    placeholder="Contoh: Risol Mayo Keju Lumer"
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
                        placeholder="5000"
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
                    placeholder="Contoh: Gedung TI Lantai 2"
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
                <label for="foto" class="form-label">Foto Produk</label>
                <input
                    type="file"
                    id="foto"
                    name="foto"
                    class="form-input"
                    accept=".jpg,.jpeg,.png"
                    required
                >
                <span class="form-hint">Format wajib JPG, JPEG, atau PNG dengan ukuran maksimal 2 MB.</span>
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
            <button type="submit" class="btn btn--primary">Simpan Produk</button>
        </div>
    </form>
</div>
<?php
require_once __DIR__ . '/includes/footer.php';
