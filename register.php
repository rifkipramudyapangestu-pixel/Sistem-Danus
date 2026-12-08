<?php
// register.php
// Modul Registrasi Penjual DanusHub (F-WEB-01: SR-02, SR-07, AC-01, AC-08)

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/audit_logger.php';
require_once __DIR__ . '/includes/auth_guard.php';

// Jika penjual sudah memiliki sesi aktif yang sah, arahkan ke index.php
if (
    isset($_SESSION['user_id'], $_SESSION['last_activity'])
    && (($_SESSION['role'] ?? '') === 'penjual')
    && (time() - (int) $_SESSION['last_activity']) <= DANUS_SESSION_IDLE_TIMEOUT
) {
    $_SESSION['last_activity'] = time();
    header('Location: index.php');
    exit;
}

$errors      = [];
$fieldErrors = [];
$formData    = [
    'nama_lengkap'    => '',
    'nama_organisasi' => '',
    'email'           => '',
    'no_wa'           => '',
];

$strLen = static function (string $value): int {
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? null;

    if (!verify_csrf_token(is_string($csrfToken) ? $csrfToken : null)) {
        $errors[] = 'Permintaan tidak valid atau token keamanan kedaluwarsa. Silakan muat ulang halaman.';
        catatLogAktivitas(
            $pdo,
            null,
            'guest',
            'ACCESS_DENIED',
            'users',
            null,
            null,
            ['page' => 'register.php', 'reason' => 'invalid_csrf'],
            'DENIED'
        );
    } else {
        $namaLengkap     = trim((string) ($_POST['nama_lengkap'] ?? ''));
        $namaOrganisasi  = trim((string) ($_POST['nama_organisasi'] ?? ''));
        $email           = strtolower(trim((string) ($_POST['email'] ?? '')));
        $noWaRaw         = trim((string) ($_POST['no_wa'] ?? ''));
        $noWa            = preg_replace('/[\s\-]+/', '', $noWaRaw) ?? '';
        $password        = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        $formData = [
            'nama_lengkap'    => $namaLengkap,
            'nama_organisasi' => $namaOrganisasi,
            'email'           => $email,
            'no_wa'           => $noWa,
        ];

        // Validasi input wajib di sisi server (Defense in Depth)
        if ($namaLengkap === '') {
            $fieldErrors['nama_lengkap'] = 'Nama lengkap wajib diisi.';
        } elseif ($strLen($namaLengkap) < 3 || $strLen($namaLengkap) > 100) {
            $fieldErrors['nama_lengkap'] = 'Nama lengkap harus antara 3 sampai 100 karakter.';
        }

        if ($namaOrganisasi === '') {
            $fieldErrors['nama_organisasi'] = 'Nama organisasi (ORMAWA / UKM) wajib diisi.';
        } elseif ($strLen($namaOrganisasi) > 100) {
            $fieldErrors['nama_organisasi'] = 'Nama organisasi maksimal 100 karakter.';
        }

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $fieldErrors['email'] = 'Format alamat email tidak valid.';
        } elseif (strlen($email) > 100) {
            $fieldErrors['email'] = 'Alamat email maksimal 100 karakter.';
        }

        if ($noWa === '' || preg_match('/^[0-9]{10,15}$/', $noWa) !== 1) {
            $fieldErrors['no_wa'] = 'Nomor WhatsApp wajib diisi dan terdiri dari 10 sampai 15 digit angka.';
        }

        if ($password === '') {
            $fieldErrors['password'] = 'Kata sandi wajib diisi.';
        } elseif ($strLen($password) < 8) {
            $fieldErrors['password'] = 'Kata sandi minimal harus 8 karakter.';
        }

        if ($confirmPassword === '') {
            $fieldErrors['confirm_password'] = 'Konfirmasi kata sandi wajib diisi.';
        } elseif (!hash_equals($password, $confirmPassword)) {
            $fieldErrors['confirm_password'] = 'Konfirmasi kata sandi tidak cocok.';
        }

        $errors = array_values($fieldErrors);

        // Cek keunikan email jika seluruh validasi dasar lolos
        if (empty($errors)) {
            try {
                $stmtCheck = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
                $stmtCheck->execute([':email' => $email]);

                if ($stmtCheck->fetch()) {
                    $fieldErrors['email'] = 'Email sudah terdaftar. Silakan gunakan email lain atau masuk ke akun Anda.';
                    $errors[]             = $fieldErrors['email'];
                } else {
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                    // Kunci role = 'penjual' di server (Secure Defaults)
                    $stmtInsert = $pdo->prepare(
                        'INSERT INTO users
                            (nama_lengkap, nama_organisasi, email, password_hash, no_wa, role)
                         VALUES
                            (:nama_lengkap, :nama_organisasi, :email, :password_hash, :no_wa, :role)'
                    );
                    $stmtInsert->execute([
                        ':nama_lengkap'    => $namaLengkap,
                        ':nama_organisasi' => $namaOrganisasi,
                        ':email'           => $email,
                        ':password_hash'   => $passwordHash,
                        ':no_wa'           => $noWa,
                        ':role'            => 'penjual',
                    ]);

                    $newUserId = (int) $pdo->lastInsertId();

                    catatLogAktivitas(
                        $pdo,
                        $newUserId,
                        'penjual',
                        'REGISTER_SELLER',
                        'users',
                        $newUserId,
                        null,
                        [
                            'nama_lengkap'    => $namaLengkap,
                            'nama_organisasi' => $namaOrganisasi,
                            'email'           => $email,
                            'no_wa'           => $noWa,
                            'role'            => 'penjual',
                        ],
                        'ALLOWED'
                    );

                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    header('Location: login.php?registered=1');
                    exit;
                }
            } catch (PDOException $e) {
                if ((string) $e->getCode() === '23000') {
                    $fieldErrors['email'] = 'Email sudah terdaftar. Silakan gunakan email lain atau masuk ke akun Anda.';
                    $errors[]             = $fieldErrors['email'];
                } else {
                    error_log('Seller registration failed: ' . $e->getMessage());
                    $errors[] = 'Terjadi kesalahan saat memproses pendaftaran. Silakan coba lagi.';
                }
            }
        }
    }
}

$csrfToken      = generate_csrf_token();
$pageTitle      = 'Daftar Penjual — DanusHub';
$isAuthPage     = true;
$authLayoutMode = 'split';
$extraScripts   = ['assets/js/validasi.js'];

$eyeIconSvg = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>';

require_once __DIR__ . '/includes/header.php';
?>
            <nav class="auth-tabs" aria-label="Navigasi Autentikasi">
                <a href="login.php" class="auth-tab">Masuk Penjual</a>
                <a href="register.php" class="auth-tab is-active" aria-current="page">Daftar Penjual</a>
            </nav>

            <div class="auth-panel-head">
                <h2 class="auth-panel-title">Buat Akun Penjual Danus</h2>
                <p class="auth-panel-desc">Daftarkan akun panitia ORMAWA/UKM untuk mengelola katalog dan pesanan COD.</p>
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
                action="register.php"
                class="auth-form<?php echo !empty($fieldErrors) ? ' was-validated' : ''; ?>"
                data-validate-form
            >
                <input type="hidden" name="csrf_token" value="<?php echo danusEscape($csrfToken); ?>">

                <div class="form-group">
                    <label for="nama_lengkap" class="form-label">Nama Lengkap</label>
                    <input
                        type="text"
                        id="nama_lengkap"
                        name="nama_lengkap"
                        class="form-input"
                        value="<?php echo danusEscape($formData['nama_lengkap']); ?>"
                        placeholder="Contoh: Tatag Wildan Baihaqy"
                        minlength="3"
                        maxlength="100"
                        required
                        autocomplete="name"
                    >
                    <span class="field-error" data-error-for="nama_lengkap"<?php echo empty($fieldErrors['nama_lengkap']) ? ' hidden' : ''; ?>>
                        <?php echo danusEscape($fieldErrors['nama_lengkap'] ?? ''); ?>
                    </span>
                </div>

                <div class="form-group">
                    <label for="nama_organisasi" class="form-label">Nama Organisasi (ORMAWA / UKM)</label>
                    <input
                        type="text"
                        id="nama_organisasi"
                        name="nama_organisasi"
                        class="form-input"
                        value="<?php echo danusEscape($formData['nama_organisasi']); ?>"
                        placeholder="Contoh: HMTI Politeknik Negeri Cilacap"
                        maxlength="100"
                        required
                        autocomplete="organization"
                    >
                    <span class="field-error" data-error-for="nama_organisasi"<?php echo empty($fieldErrors['nama_organisasi']) ? ' hidden' : ''; ?>>
                        <?php echo danusEscape($fieldErrors['nama_organisasi'] ?? ''); ?>
                    </span>
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">Email Kampus / Organisasi</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-input"
                        value="<?php echo danusEscape($formData['email']); ?>"
                        placeholder="nama@danushub.ac.id"
                        maxlength="100"
                        required
                        autocomplete="email"
                    >
                    <span class="field-error" data-error-for="email"<?php echo empty($fieldErrors['email']) ? ' hidden' : ''; ?>>
                        <?php echo danusEscape($fieldErrors['email'] ?? ''); ?>
                    </span>
                </div>

                <div class="form-group">
                    <label for="no_wa" class="form-label">Nomor WhatsApp Koordinasi COD</label>
                    <input
                        type="tel"
                        id="no_wa"
                        name="no_wa"
                        class="form-input"
                        value="<?php echo danusEscape($formData['no_wa']); ?>"
                        placeholder="081234567890"
                        pattern="[0-9]{10,15}"
                        minlength="10"
                        maxlength="15"
                        inputmode="numeric"
                        required
                        autocomplete="tel"
                    >
                    <span class="form-hint">Masukkan 10–15 digit angka tanpa spasi atau tanda hubung.</span>
                    <span class="field-error" data-error-for="no_wa"<?php echo empty($fieldErrors['no_wa']) ? ' hidden' : ''; ?>>
                        <?php echo danusEscape($fieldErrors['no_wa'] ?? ''); ?>
                    </span>
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Kata Sandi</label>
                    <div class="password-field">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-input"
                            placeholder="Minimal 8 karakter"
                            minlength="8"
                            required
                            autocomplete="new-password"
                            data-password-main
                        >
                        <button
                            type="button"
                            class="password-toggle"
                            data-toggle-password="password"
                            aria-label="Tampilkan kata sandi"
                            aria-pressed="false"
                        >
                            <?php echo $eyeIconSvg; ?>
                        </button>
                    </div>
                    <span class="form-hint">Minimal 8 karakter dengan kombinasi huruf dan angka.</span>
                    <span class="field-error" data-error-for="password"<?php echo empty($fieldErrors['password']) ? ' hidden' : ''; ?>>
                        <?php echo danusEscape($fieldErrors['password'] ?? ''); ?>
                    </span>
                </div>

                <div class="form-group">
                    <label for="confirm_password" class="form-label">Konfirmasi Kata Sandi</label>
                    <div class="password-field">
                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            class="form-input"
                            placeholder="Ulangi kata sandi"
                            minlength="8"
                            required
                            autocomplete="new-password"
                            data-password-confirm
                        >
                        <button
                            type="button"
                            class="password-toggle"
                            data-toggle-password="confirm_password"
                            aria-label="Tampilkan kata sandi"
                            aria-pressed="false"
                        >
                            <?php echo $eyeIconSvg; ?>
                        </button>
                    </div>
                    <span class="field-error" id="confirmPasswordError" data-error-for="confirm_password"<?php echo empty($fieldErrors['confirm_password']) ? ' hidden' : ''; ?>>
                        <?php echo danusEscape($fieldErrors['confirm_password'] ?? ''); ?>
                    </span>
                </div>

                <button type="submit" class="btn btn--primary btn--full">Daftar Akun Penjual</button>
            </form>

            <div class="security-notice">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                </svg>
                <span>Kata sandi dilindungi enkripsi hash aman dan peran akun dikunci khusus sebagai Penjual.</span>
            </div>
<?php
require_once __DIR__ . '/includes/footer.php';
