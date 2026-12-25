<?php
// includes/product_helper.php
// Helper validasi input produk, upload foto aman (<= 2 MB), dan snapshot audit (SR-03, SR-05, SR-06)

declare(strict_types=1);

const DANUS_PRODUCT_CATEGORIES = [
    'Makanan Berat',
    'Camilan',
    'Minuman',
    'Merchandise',
];

const DANUS_PRODUCT_STATUSES = [
    'Ready',
    'PO',
];

const DANUS_MAX_UPLOAD_BYTES = 2 * 1024 * 1024; // 2 MB
const DANUS_UPLOAD_DIR_REL   = 'uploads/products';

/**
 * Hitung panjang string UTF-8 dengan fallback jika ekstensi mbstring tidak aktif.
 */
function danus_strlen(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

/**
 * Potong teks panjang dengan aman tanpa bergantung penuh pada ekstensi mbstring.
 */
function danus_truncate(string $text, int $limit = 72): string
{
    if ($limit <= 3 || danus_strlen($text) <= $limit) {
        return $text;
    }

    if (function_exists('mb_substr')) {
        return rtrim(mb_substr($text, 0, $limit - 3, 'UTF-8')) . '...';
    }

    return rtrim(substr($text, 0, $limit - 3)) . '...';
}

/**
 * Format angka harga ke format Rupiah (contoh: Rp 15.000).
 */
function danus_format_rupiah(int $amount): string
{
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

/**
 * Validasi dan normalisasi input teks/numerik produk di sisi server.
 *
 * @return array{data: array<string, mixed>, fieldErrors: array<string, string>}
 */
function validate_product_input(array $post): array
{
    $namaProduk         = trim((string) ($post['nama_produk'] ?? ''));
    $kategori           = trim((string) ($post['kategori'] ?? ''));
    $hargaRaw           = trim((string) ($post['harga'] ?? ''));
    $lokasiGedung       = trim((string) ($post['lokasi_gedung'] ?? ''));
    $statusKetersediaan = trim((string) ($post['status_ketersediaan'] ?? ''));
    $deskripsi          = trim((string) ($post['deskripsi'] ?? ''));

    $fieldErrors = [];

    if ($namaProduk === '') {
        $fieldErrors['nama_produk'] = 'Nama produk wajib diisi.';
    } elseif (danus_strlen($namaProduk) < 2 || danus_strlen($namaProduk) > 120) {
        $fieldErrors['nama_produk'] = 'Nama produk harus antara 2 sampai 120 karakter.';
    }

    if (!in_array($kategori, DANUS_PRODUCT_CATEGORIES, true)) {
        $fieldErrors['kategori'] = 'Kategori produk tidak valid.';
    }

    $hargaInt = filter_var($hargaRaw, FILTER_VALIDATE_INT);
    if ($hargaRaw === '' || $hargaInt === false || (int) $hargaInt <= 0) {
        $fieldErrors['harga'] = 'Harga harus berupa bilangan bulat lebih dari 0.';
    } elseif ((int) $hargaInt > 100000000) {
        $fieldErrors['harga'] = 'Harga melebihi batas maksimum yang diizinkan.';
    }

    if ($lokasiGedung === '') {
        $fieldErrors['lokasi_gedung'] = 'Lokasi gedung wajib diisi.';
    } elseif (danus_strlen($lokasiGedung) > 80) {
        $fieldErrors['lokasi_gedung'] = 'Lokasi gedung maksimal 80 karakter.';
    }

    if (!in_array($statusKetersediaan, DANUS_PRODUCT_STATUSES, true)) {
        $fieldErrors['status_ketersediaan'] = 'Status ketersediaan hanya boleh Ready atau PO.';
    }

    if (danus_strlen($deskripsi) > 2000) {
        $fieldErrors['deskripsi'] = 'Deskripsi produk maksimal 2000 karakter.';
    }

    return [
        'data' => [
            'nama_produk'         => $namaProduk,
            'kategori'            => $kategori,
            'harga'               => $hargaInt !== false ? (int) $hargaInt : $hargaRaw,
            'lokasi_gedung'       => $lokasiGedung,
            'status_ketersediaan' => $statusKetersediaan,
            'deskripsi'           => $deskripsi !== '' ? $deskripsi : null,
        ],
        'fieldErrors' => $fieldErrors,
    ];
}

/**
 * Deteksi apakah payload POST melebihi batas post_max_size PHP sehingga $_POST dan $_FILES dikosongkan.
 */
function is_post_size_exceeded(): bool
{
    return (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST')
        && empty($_POST)
        && empty($_FILES)
        && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
}

/**
 * Validasi file foto produk (jpg/jpeg/png, MIME valid, <= 2 MB) dan simpan dengan nama acak aman.
 * Jika $dryRun = true, hanya melakukan validasi tanpa memindahkan file ke disk.
 *
 * @return array{ok: bool, path: ?string, error: ?string, uploaded: bool}
 */
function process_product_photo_upload(?array $file, bool $isRequired, bool $dryRun = false): array
{
    if ($file === null || !isset($file['error']) || (int) $file['error'] === UPLOAD_ERR_NO_FILE) {
        if ($isRequired) {
            return [
                'ok'       => false,
                'path'     => null,
                'error'    => 'Foto produk wajib diunggah (JPG, JPEG, atau PNG maksimal 2 MB).',
                'uploaded' => false,
            ];
        }

        return [
            'ok'       => true,
            'path'     => null,
            'error'    => null,
            'uploaded' => false,
        ];
    }

    $uploadError = (int) $file['error'];
    if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
        return [
            'ok'       => false,
            'path'     => null,
            'error'    => 'Ukuran foto melebihi batas maksimum 2 MB.',
            'uploaded' => false,
        ];
    }

    if ($uploadError !== UPLOAD_ERR_OK) {
        return [
            'ok'       => false,
            'path'     => null,
            'error'    => 'Gagal mengunggah foto produk. Silakan coba lagi.',
            'uploaded' => false,
        ];
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return [
            'ok'       => false,
            'path'     => null,
            'error'    => 'Berkas unggahan tidak valid.',
            'uploaded' => false,
        ];
    }

    $fileSize = (int) ($file['size'] ?? 0);
    if ($fileSize <= 0 || $fileSize > DANUS_MAX_UPLOAD_BYTES) {
        return [
            'ok'       => false,
            'path'     => null,
            'error'    => 'Ukuran foto produk maksimal 2 MB.',
            'uploaded' => false,
        ];
    }

    $originalName = (string) ($file['name'] ?? '');
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowedExtensions = ['jpg', 'jpeg', 'png'];
    if (!in_array($ext, $allowedExtensions, true)) {
        return [
            'ok'       => false,
            'path'     => null,
            'error'    => 'Format foto hanya mendukung JPG, JPEG, atau PNG.',
            'uploaded' => false,
        ];
    }

    $allowedMimeMap = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
    ];

    $hasFinfo     = function_exists('finfo_open');
    $detectedMime = null;
    if ($hasFinfo) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $mime = finfo_file($finfo, $tmpPath);
            finfo_close($finfo);
            if (is_string($mime)) {
                $detectedMime = $mime;
            }
        }
    }

    $imageInfo = @getimagesize($tmpPath);
    $imageMime = is_array($imageInfo) && isset($imageInfo['mime']) ? (string) $imageInfo['mime'] : null;

    if ($imageMime === null || !isset($allowedMimeMap[$imageMime])) {
        return [
            'ok'       => false,
            'path'     => null,
            'error'    => 'Isi file bukan gambar JPG/PNG yang valid.',
            'uploaded' => false,
        ];
    }

    if ($hasFinfo) {
        if ($detectedMime === null || !isset($allowedMimeMap[$detectedMime]) || $detectedMime !== $imageMime) {
            return [
                'ok'       => false,
                'path'     => null,
                'error'    => 'Isi file bukan gambar JPG/PNG yang valid.',
                'uploaded' => false,
            ];
        }
    } elseif (function_exists('exif_imagetype')) {
        $exifType = @exif_imagetype($tmpPath);
        $validExif = ($imageMime === 'image/jpeg' && $exifType === IMAGETYPE_JPEG)
            || ($imageMime === 'image/png' && $exifType === IMAGETYPE_PNG);
        if (!$validExif) {
            return [
                'ok'       => false,
                'path'     => null,
                'error'    => 'Isi file bukan gambar JPG/PNG yang valid.',
                'uploaded' => false,
            ];
        }
    }

    $verifiedMime = $detectedMime ?? $imageMime;

    if ($dryRun) {
        return [
            'ok'       => true,
            'path'     => null,
            'error'    => null,
            'uploaded' => false,
        ];
    }

    // Pastikan ekstensi file sesuai MIME sebenarnya
    $safeExt = ($allowedMimeMap[$verifiedMime] === 'jpg' && $ext === 'jpeg')
        ? 'jpeg'
        : $allowedMimeMap[$verifiedMime];

    $uploadDirAbs = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, DANUS_UPLOAD_DIR_REL);
    if (!is_dir($uploadDirAbs) && !mkdir($uploadDirAbs, 0755, true) && !is_dir($uploadDirAbs)) {
        return [
            'ok'       => false,
            'path'     => null,
            'error'    => 'Direktori penyimpanan foto tidak tersedia.',
            'uploaded' => false,
        ];
    }

    $randomName  = 'prd_' . bin2hex(random_bytes(16)) . '.' . $safeExt;
    $destAbsPath = $uploadDirAbs . DIRECTORY_SEPARATOR . $randomName;
    $destRelPath = DANUS_UPLOAD_DIR_REL . '/' . $randomName;

    if (!move_uploaded_file($tmpPath, $destAbsPath)) {
        return [
            'ok'       => false,
            'path'     => null,
            'error'    => 'Gagal menyimpan file foto produk ke server.',
            'uploaded' => false,
        ];
    }

    return [
        'ok'       => true,
        'path'     => $destRelPath,
        'error'    => null,
        'uploaded' => true,
    ];
}

/**
 * Hapus file foto produk secara aman jika berada di dalam folder uploads/products/.
 */
function delete_product_photo(?string $relativePath): void
{
    if (!is_string($relativePath) || $relativePath === '') {
        return;
    }

    $normalized = str_replace('\\', '/', $relativePath);
    if (strpos($normalized, DANUS_UPLOAD_DIR_REL . '/') !== 0) {
        return;
    }

    $baseDirAbs = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, DANUS_UPLOAD_DIR_REL));
    $targetAbs  = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized));

    if ($baseDirAbs === false || $targetAbs === false) {
        return;
    }

    if (strpos($targetAbs, $baseDirAbs . DIRECTORY_SEPARATOR) === 0 && is_file($targetAbs)) {
        @unlink($targetAbs);
    }
}

/**
 * Buat ringkasan snapshot produk untuk activity_logs.
 */
function build_product_audit_snapshot(array $product): array
{
    $deskripsi = isset($product['deskripsi']) && $product['deskripsi'] !== null
        ? trim((string) $product['deskripsi'])
        : '';

    return [
        'nama_produk'         => (string) ($product['nama_produk'] ?? ''),
        'kategori'            => (string) ($product['kategori'] ?? ''),
        'harga'               => (int) ($product['harga'] ?? 0),
        'lokasi_gedung'       => (string) ($product['lokasi_gedung'] ?? ''),
        'status_ketersediaan' => (string) ($product['status_ketersediaan'] ?? ''),
        'foto_path'           => (string) ($product['foto_path'] ?? ''),
        'deskripsi'           => $deskripsi !== '' ? danus_truncate($deskripsi, 255) : null,
    ];
}

/**
 * Simpan pesan flash ke sesi untuk ditampilkan setelah redirect PRG.
 */
function set_flash_message(string $type, string $message): void
{
    $_SESSION['danus_flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Ambil dan hapus pesan flash dari sesi.
 *
 * @return array{type: string, message: string}|null
 */
function pull_flash_message(): ?array
{
    if (empty($_SESSION['danus_flash']) || !is_array($_SESSION['danus_flash'])) {
        return null;
    }

    $flash = $_SESSION['danus_flash'];
    unset($_SESSION['danus_flash']);

    return [
        'type'    => (string) ($flash['type'] ?? 'info'),
        'message' => (string) ($flash['message'] ?? ''),
    ];
}
