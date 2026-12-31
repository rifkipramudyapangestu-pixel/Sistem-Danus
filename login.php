<?php
// login.php
// Modul Autentikasi Penjual & Brute-Force Lockout DanusGo (F-WEB-02: SR-01, SR-02, AC-02)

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

$errorMessage  = '';
$statusBanner  = null;
$emailValue    = '';

if (isset($_GET['timeout']) && $_GET['timeout'] === '1') {
    $statusBanner = [
        'type'    => 'warning',
        'message' => 'Sesi Anda telah berakhir karena tidak ada aktivitas selama 30 menit. Silakan masuk kembali.',
    ];
} elseif (isset($_GET['logout']) && $_GET['logout'] === '1') {
    $statusBanner = [
        'type'    => 'info',
        'message' => 'Anda telah keluar dari Portal Penjual dengan aman.',
    ];
} elseif (isset($_GET['registered']) && $_GET['registered'] === '1') {
    $statusBanner = [
        'type'    => 'success',
        'message' => 'Registrasi akun penjual berhasil! Silakan masuk menggunakan email dan kata sandi Anda.',
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? null;

    if (!verify_csrf_token(is_string($csrfToken) ? $csrfToken : null)) {
        $errorMessage = 'Permintaan tidak valid atau token keamanan kedaluwarsa. Silakan muat ulang halaman.';
        catatLogAktivitas(
            $pdo,
            null,
            'guest',
            'ACCESS_DENIED',
            'users',
            null,
            null,
            ['page' => 'login.php', 'reason' => 'invalid_csrf'],
            'DENIED'
        );
    } else {
        $emailValue = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password   = (string) ($_POST['password'] ?? '');

        if ($emailValue === '' || $password === '') {
            $errorMessage = 'Email dan kata sandi wajib diisi.';
        } else {
            try {
                $stmtUser = $pdo->prepare(
                    'SELECT id, nama_lengkap, nama_organisasi, email, password_hash, role,
                            failed_login_attempts, locked_until,
                            CASE
                                WHEN locked_until IS NOT NULL AND locked_until > NOW()
                                THEN TIMESTAMPDIFF(SECOND, NOW(), locked_until)
                                ELSE 0
                            END AS lock_remaining_seconds
                     FROM users
                     WHERE email = :email
                     LIMIT 1'
                );
                $stmtUser->execute([':email' => $emailValue]);
                $user = $stmtUser->fetch();

                if (!$user) {
                    // Email tidak ditemukan: tampilkan pesan generik agar tidak membocorkan eksistensi akun
                    $errorMessage = 'Email atau kata sandi salah.';
                    catatLogAktivitas(
                        $pdo,
                        null,
                        'guest',
                        'LOGIN_FAILED',
                        'users',
                        null,
                        null,
                        ['email' => $emailValue, 'reason' => 'invalid_credentials'],
                        'DENIED'
                    );
                } elseif ((int) $user['lock_remaining_seconds'] > 0) {
                    // Akun sedang terkunci sementara (locked_until > NOW())
                    $remainingSeconds = (int) $user['lock_remaining_seconds'];
                    $minutes = intdiv($remainingSeconds, 60);
                    $seconds = $remainingSeconds % 60;

                    $waitLabel = $minutes > 0
                        ? sprintf('%d menit %d detik', $minutes, $seconds)
                        : sprintf('%d detik', $seconds);

                    $errorMessage = "Akun dikunci sementara karena terlalu banyak percobaan gagal. Silakan coba lagi dalam {$waitLabel}.";

                    catatLogAktivitas(
                        $pdo,
                        (int) $user['id'],
                        (string) $user['role'],
                        'LOGIN_FAILED',
                        'users',
                        (int) $user['id'],
                        null,
                        [
                            'email'             => $emailValue,
                            'reason'            => 'account_locked',
                            'remaining_seconds' => $remainingSeconds,
                        ],
                        'DENIED'
                    );
                } elseif (!password_verify($password, (string) $user['password_hash'])) {
                    // Sandi salah: naikkan failed_login_attempts dan kunci 15 menit jika >= 5
                    $hasExpiredLock = ($user['locked_until'] !== null && (int) $user['lock_remaining_seconds'] === 0);
                    $attempts       = $hasExpiredLock ? 1 : ((int) $user['failed_login_attempts'] + 1);

                    if ($attempts >= 5) {
                        $stmtLock = $pdo->prepare(
                            'UPDATE users
                             SET failed_login_attempts = :attempts,
                                 locked_until = DATE_ADD(NOW(), INTERVAL 15 MINUTE)
                             WHERE id = :id'
                        );
                        $stmtLock->execute([
                            ':attempts' => $attempts,
                            ':id'       => (int) $user['id'],
                        ]);

                        $errorMessage = 'Terlalu banyak percobaan login gagal. Akun Anda dikunci sementara selama 15 menit.';

                        catatLogAktivitas(
                            $pdo,
                            (int) $user['id'],
                            (string) $user['role'],
                            'LOGIN_FAILED',
                            'users',
                            (int) $user['id'],
                            null,
                            [
                                'email'                 => $emailValue,
                                'failed_login_attempts' => $attempts,
                                'locked_minutes'        => 15,
                            ],
                            'DENIED'
                        );
                    } else {
                        $stmtFail = $pdo->prepare(
                            'UPDATE users
                             SET failed_login_attempts = :attempts,
                                 locked_until = NULL
                             WHERE id = :id'
                        );
                        $stmtFail->execute([
                            ':attempts' => $attempts,
                            ':id'       => (int) $user['id'],
                        ]);

                        $errorMessage = 'Email atau kata sandi salah.';

                        catatLogAktivitas(
                            $pdo,
                            (int) $user['id'],
                            (string) $user['role'],
                            'LOGIN_FAILED',
                            'users',
                            (int) $user['id'],
                            null,
                            [
                                'email'                 => $emailValue,
                                'failed_login_attempts' => $attempts,
                            ],
                            'DENIED'
                        );
                    }
                } elseif ((string) $user['role'] !== 'penjual') {
                    // Pembatasan Role: sandi benar tetapi bukan 'penjual' (misal 'pembeli')
                    $errorMessage = 'Akses ditolak. Akun pembeli hanya dapat mengakses aplikasi mobile, bukan Portal Penjual.';

                    catatLogAktivitas(
                        $pdo,
                        (int) $user['id'],
                        (string) $user['role'],
                        'ACCESS_DENIED',
                        'users',
                        (int) $user['id'],
                        null,
                        ['email' => $emailValue, 'reason' => 'role_not_penjual'],
                        'DENIED'
                    );
                } else {
                    // Autentikasi valid dan role === 'penjual'
                    $stmtReset = $pdo->prepare(
                        'UPDATE users
                         SET failed_login_attempts = 0,
                             locked_until = NULL
                         WHERE id = :id'
                    );
                    $stmtReset->execute([':id' => (int) $user['id']]);

                    session_regenerate_id(true);

                    $_SESSION['user_id']         = (int) $user['id'];
                    $_SESSION['nama_lengkap']    = (string) $user['nama_lengkap'];
                    $_SESSION['nama_organisasi'] = (string) ($user['nama_organisasi'] ?? '');
                    $_SESSION['role']            = (string) $user['role'];
                    $_SESSION['last_activity']   = time();
                    $_SESSION['csrf_token']      = bin2hex(random_bytes(32));

                    catatLogAktivitas(
                        $pdo,
                        (int) $user['id'],
                        'penjual',
                        'LOGIN_SUCCESS',
                        'users',
                        (int) $user['id'],
                        null,
                        ['email' => $emailValue],
                        'ALLOWED'
                    );

                    header('Location: index.php');
                    exit;
                }
            } catch (PDOException $e) {
                error_log('Login query failed: ' . $e->getMessage());
                $errorMessage = 'Terjadi kesalahan pada server. Silakan coba lagi nanti.';
            }
        }
    }
}

$csrfToken      = generate_csrf_token();
$pageTitle      = 'Masuk Penjual — DanusGo';
$isAuthPage     = true;
$authLayoutMode = 'split';
$extraScripts   = ['assets/js/validasi.js'];

require_once __DIR__ . '/includes/header.php';
?>
            <nav class="auth-tabs" aria-label="Navigasi Autentikasi">
                <a href="login.php" class="auth-tab is-active" aria-current="page">Masuk Penjual</a>
                <a href="register.php" class="auth-tab">Daftar Penjual</a>
            </nav>

            <div class="auth-panel-head">
                <h2 class="auth-panel-title">Masuk ke Portal Penjual</h2>
                <p class="auth-panel-desc">Gunakan akun penjual ORMAWA/UKM untuk mengelola katalog dan pesanan masuk.</p>
            </div>

            <?php if ($statusBanner !== null): ?>
                <div class="alert alert--<?php echo danusEscape($statusBanner['type']); ?>" role="status">
                    <p><?php echo danusEscape($statusBanner['message']); ?></p>
                </div>
            <?php endif; ?>

            <?php if ($errorMessage !== ''): ?>
                <div class="alert alert--error" role="alert">
                    <p><?php echo danusEscape($errorMessage); ?></p>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php" class="auth-form" data-validate-form>
                <input type="hidden" name="csrf_token" value="<?php echo danusEscape($csrfToken); ?>">

                <div class="form-group">
                    <label for="email" class="form-label">Email Terdaftar</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-input"
                        value="<?php echo danusEscape($emailValue); ?>"
                        placeholder="nama@danusgo.ac.id"
                        maxlength="100"
                        required
                        autocomplete="email"
                    >
                    <span class="field-error" data-error-for="email" hidden></span>
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Kata Sandi</label>
                    <div class="password-field">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-input"
                            placeholder="Masukkan kata sandi"
                            required
                            autocomplete="current-password"
                        >
                        <button
                            type="button"
                            class="password-toggle"
                            data-toggle-password="password"
                            aria-label="Tampilkan kata sandi"
                            aria-pressed="false"
                        >
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                    <span class="field-error" data-error-for="password" hidden></span>
                </div>

                <button type="submit" class="btn btn--primary btn--full">Masuk ke Dashboard</button>
            </form>

            <div class="security-notice">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
                <span>Akun dikunci otomatis 15 menit setelah 5 kali gagal login dan sesi berakhir setelah 30 menit idle.</span>
            </div>
<?php
require_once __DIR__ . '/includes/footer.php';
