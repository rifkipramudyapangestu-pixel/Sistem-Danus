<?php
// includes/header.php
// Template semantik HTML5 bergaya Stitch untuk DanusGo (sesuai PRD v2.0)

declare(strict_types=1);

if (!function_exists('danusEscape')) {
    /**
     * Amankan output HTML dari potensi XSS (SR-05).
     */
    function danusEscape(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('danusInitials')) {
    /**
     * Ambil maksimal 2 huruf inisial nama penjual untuk avatar topbar.
     */
    function danusInitials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $initials = '';
        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }
            $initials .= function_exists('mb_substr')
                ? mb_substr($part, 0, 1, 'UTF-8')
                : substr($part, 0, 1);
            if (strlen($initials) >= 2) {
                break;
            }
        }
        $initials = function_exists('mb_strtoupper')
            ? mb_strtoupper($initials, 'UTF-8')
            : strtoupper($initials);

        return $initials !== '' ? $initials : 'DG';
    }
}

if (!function_exists('danusNavIcon')) {
    /**
     * Kembalikan ikon SVG inline untuk item navigasi sidebar.
     */
    function danusNavIcon(string $key): string
    {
        $icons = [
            'dashboard' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1"></rect><rect x="14" y="3" width="7" height="5" rx="1"></rect><rect x="14" y="12" width="7" height="9" rx="1"></rect><rect x="3" y="16" width="7" height="5" rx="1"></rect></svg>',
            'katalog' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>',
            'tambah_produk' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><line x1="12" y1="8" x2="12" y2="16"></line><line x1="8" y1="12" x2="16" y2="12"></line></svg>',
            'pesanan' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>',
            'log_aktivitas' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>',
        ];

        return $icons[$key] ?? '';
    }
}

$pageTitle      = $pageTitle ?? 'DanusGo — Dashboard Penjual';
$isAuthPage     = isset($isAuthPage) && (bool) $isAuthPage;
$authLayoutMode = $authLayoutMode ?? 'split';

$currentScript = basename((string) ($_SERVER['SCRIPT_NAME'] ?? $_SERVER['PHP_SELF'] ?? 'dashboard.php'));

// Deteksi menu aktif otomatis dari nama file jika tidak disetel oleh halaman
if (!isset($activeMenu) || !is_string($activeMenu) || $activeMenu === '') {
    $menuMap = [
        'dashboard.php'     => 'dashboard',
        'katalog.php'       => 'katalog',
        'tambah_produk.php' => 'tambah_produk',
        'edit_produk.php'   => 'katalog',
        'hapus_produk.php'  => 'katalog',
        'pesanan.php'       => 'pesanan',
        'log_aktivitas.php' => 'log_aktivitas',
    ];
    $activeMenu = $menuMap[$currentScript] ?? '';
}

$defaultHeaderTitles = [
    'dashboard.php'     => 'Ringkasan Penjualan Danus',
    'katalog.php'       => 'Katalog Produk Danus',
    'tambah_produk.php' => 'Tambah Produk Baru',
    'edit_produk.php'   => 'Ubah Produk Danus',
    'hapus_produk.php'  => 'Konfirmasi Hapus Produk',
    'pesanan.php'       => 'Pesanan Masuk & Rekap COD',
    'log_aktivitas.php' => 'Log Aktivitas & Audit Sistem',
];

$headerTitle = $headerTitle ?? ($defaultHeaderTitles[$currentScript] ?? 'Dashboard Penjual');

// Identitas penjual dari sesi (fallback aman untuk pratinjau UI maupun nilai kosong)
$sellerName     = trim((string) ($_SESSION['nama_lengkap'] ?? '')) ?: 'Penjual Danus';
$sellerOrg      = trim((string) ($_SESSION['nama_organisasi'] ?? '')) ?: 'ORMAWA / UKM';
$sellerInitials = danusInitials($sellerName);

// R-08: Hitung lencana jumlah pesanan berstatus 'Menunggu' milik penjual yang login
if (!$isAuthPage && !isset($pendingOrdersCount)) {
    $pendingOrdersCount = 0;
    if (isset($pdo, $_SESSION['user_id']) && $pdo instanceof PDO) {
        try {
            $stmtPending = $pdo->prepare(
                "SELECT COUNT(*) FROM orders WHERE seller_id = :seller_id AND status_pesanan = 'Menunggu'"
            );
            $stmtPending->execute([':seller_id' => (int) $_SESSION['user_id']]);
            $pendingOrdersCount = (int) $stmtPending->fetchColumn();
        } catch (Throwable $e) {
            error_log('Pending orders badge query failed: ' . $e->getMessage());
            $pendingOrdersCount = 0;
        }
    }
}

$pendingOrdersCount = isset($pendingOrdersCount) ? max(0, (int) $pendingOrdersCount) : 0;

$navItems = [
    ['key' => 'dashboard',     'href' => 'dashboard.php',     'label' => 'Dasbor Ringkasan'],
    ['key' => 'katalog',       'href' => 'katalog.php',       'label' => 'Katalog Produk'],
    ['key' => 'tambah_produk', 'href' => 'tambah_produk.php', 'label' => 'Tambah Produk'],
    ['key' => 'pesanan',       'href' => 'pesanan.php',       'label' => 'Pesanan COD', 'badge' => $pendingOrdersCount],
    ['key' => 'log_aktivitas', 'href' => 'log_aktivitas.php', 'label' => 'Log Aktivitas'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo danusEscape($pageTitle); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="<?php echo $isAuthPage ? 'page-auth' : 'page-dashboard'; ?>">
    <a class="skip-link" href="#main-content">Lewati ke konten utama</a>

<?php if ($isAuthPage && $authLayoutMode === 'centered'): ?>
    <div class="auth-layout">
        <main id="main-content" class="auth-card" tabindex="-1">
            <header class="auth-header">
                <div class="auth-logo" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <path d="M16 10a4 4 0 0 1-8 0"></path>
                    </svg>
                </div>
                <strong class="auth-brand">DanusGo</strong>
                <p class="auth-subtitle">Portal Penjual Dana Usaha Kemahasiswaan</p>
            </header>
<?php elseif ($isAuthPage): ?>
    <main id="main-content" class="auth-split" tabindex="-1">
        <aside class="auth-brand-panel" aria-label="Informasi DanusGo">
            <div class="auth-brand-top">
                <div class="auth-brand-lockup">
                    <div class="auth-brand-mark" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                            <line x1="3" y1="6" x2="21" y2="6"></line>
                            <path d="M16 10a4 4 0 0 1-8 0"></path>
                        </svg>
                    </div>
                    <div>
                        <div class="auth-brand-title">DanusGo</div>
                        <div class="auth-brand-portal">Portal Penjual Dana Usaha Kampus</div>
                    </div>
                </div>

                <h1 class="auth-tagline">Kelola Katalog &amp; Rekap Pesanan Danus Kampus dalam Satu Dasbor</h1>

                <ul class="auth-feature-list">
                    <li class="auth-feature-item">
                        <span class="auth-feature-icon" aria-hidden="true">
                            <?php echo danusNavIcon('katalog'); ?>
                        </span>
                        <div>
                            <div class="auth-feature-title">Katalog Terpusat</div>
                            <p class="auth-feature-desc">Atur menu Ready dan Pre-Order ORMAWA/UKM secara terstruktur.</p>
                        </div>
                    </li>
                    <li class="auth-feature-item">
                        <span class="auth-feature-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                <circle cx="12" cy="10" r="3"></circle>
                            </svg>
                        </span>
                        <div>
                            <div class="auth-feature-title">Pemantauan Pesanan COD</div>
                            <p class="auth-feature-desc">Pantau titik pengantaran gedung kampus dan perbarui status pesanan.</p>
                        </div>
                    </li>
                    <li class="auth-feature-item">
                        <span class="auth-feature-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="18" y1="20" x2="18" y2="10"></line>
                                <line x1="12" y1="20" x2="12" y2="4"></line>
                                <line x1="6" y1="20" x2="6" y2="14"></line>
                            </svg>
                        </span>
                        <div>
                            <div class="auth-feature-title">Rekap Otomatis &amp; Audit Aman</div>
                            <p class="auth-feature-desc">Ringkasan omzet harian dan jejak audit aktivitas tercatat otomatis.</p>
                        </div>
                    </li>
                </ul>
            </div>

            <p class="auth-brand-foot">Politeknik Negeri Cilacap &middot; Sistem Dana Usaha Mahasiswa Terintegrasi</p>
        </aside>

        <section class="auth-form-panel" aria-label="Autentikasi Penjual">
            <div class="auth-split-card">
<?php else: ?>
    <div class="dashboard-shell">
        <aside class="sidebar" id="sidebarNav" aria-label="Navigasi Utama">
            <a class="sidebar-brand" href="<?php echo is_file(dirname(__DIR__) . '/dashboard.php') ? 'dashboard.php' : 'index.php'; ?>">
                <div class="brand-mark" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <path d="M16 10a4 4 0 0 1-8 0"></path>
                    </svg>
                </div>
                <div class="brand-text">
                    <span class="brand-name">DanusGo</span>
                    <span class="brand-sub">Portal Penjual</span>
                </div>
            </a>

            <nav class="sidebar-nav" aria-label="Menu Utama Penjual">
                <?php foreach ($navItems as $item): ?>
                    <?php
                    $isActive   = ($activeMenu === $item['key']);
                    $badgeCount = $item['badge'] ?? 0;
                    ?>
                    <a
                        href="<?php echo danusEscape($item['href']); ?>"
                        class="nav-link<?php echo $isActive ? ' is-active' : ''; ?>"
                        <?php echo $isActive ? 'aria-current="page"' : ''; ?>
                    >
                        <?php echo danusNavIcon($item['key']); ?>
                        <span><?php echo danusEscape($item['label']); ?></span>
                        <?php if ($badgeCount > 0): ?>
                            <span
                                class="nav-badge"
                                title="<?php echo danusEscape($badgeCount . ' pesanan menunggu diproses'); ?>"
                                aria-label="<?php echo danusEscape($badgeCount . ' pesanan menunggu'); ?>"
                            >
                                <?php echo danusEscape($badgeCount); ?>
                            </span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="sidebar-footer">
                <a href="logout.php" class="nav-link nav-link--logout">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                        <polyline points="16 17 21 12 16 7"></polyline>
                        <line x1="21" y1="12" x2="9" y2="12"></line>
                    </svg>
                    <span>Keluar</span>
                </a>
                <p class="sidebar-note">Idle timeout 30 menit</p>
            </div>
        </aside>

        <div id="sidebarBackdrop" class="sidebar-backdrop" hidden></div>

        <div class="workspace-area">
            <header class="topbar">
                <div class="topbar-left">
                    <button
                        type="button"
                        class="menu-toggle"
                        id="sidebarToggle"
                        aria-controls="sidebarNav"
                        aria-expanded="false"
                        aria-label="Buka atau tutup menu navigasi"
                    >
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="3" y1="12" x2="21" y2="12"></line>
                            <line x1="3" y1="6" x2="21" y2="6"></line>
                            <line x1="3" y1="18" x2="21" y2="18"></line>
                        </svg>
                    </button>
                    <h1 class="page-title"><?php echo danusEscape($headerTitle); ?></h1>
                </div>

                <div class="topbar-right">
                    <span class="org-badge"><?php echo danusEscape($sellerOrg); ?></span>
                    <div class="seller-pill">
                        <span class="seller-avatar" aria-hidden="true"><?php echo danusEscape($sellerInitials); ?></span>
                        <div class="seller-meta">
                            <span class="seller-name"><?php echo danusEscape($sellerName); ?></span>
                            <span class="seller-role">Penjual</span>
                        </div>
                    </div>
                </div>
            </header>

            <main id="main-content" class="main-content" tabindex="-1">
<?php endif; ?>
