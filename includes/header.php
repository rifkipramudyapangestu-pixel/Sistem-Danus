<?php
// includes/header.php
// Template semantik HTML5 bergaya Cococart + Logo Konsep 3 (dG Smile Monogram) untuk DanusGo (sesuai PRD v2.0)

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
     * Ambil maksimal 2 huruf inisial nama penjual untuk avatar.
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

if (!function_exists('danusLogoMark')) {
    /**
     * Kembalikan SVG inline Logo DanusGo Konsep 3 (Modern dG Smile Monogram).
     *
     * @param string $variant 'dark' (tinta #111111) | 'light' (tinta #FFFFFF)
     */
    function danusLogoMark(string $variant = 'dark'): string
    {
        $stroke = ($variant === 'light') ? '#FFFFFF' : '#111111';

        return '<svg class="dg-monogram" viewBox="0 0 54 48" fill="none" aria-hidden="true">'
            . '<g stroke-linecap="round" stroke-linejoin="round">'
            . '<circle cx="14.5" cy="22" r="6.8" stroke="' . $stroke . '" stroke-width="3.6"></circle>'
            . '<path d="M21.3 7.5V28.8" stroke="' . $stroke . '" stroke-width="3.6"></path>'
            . '<path d="M42.2 13.2A9.8 9.8 0 1 0 43.2 25.6H35.6" stroke="' . $stroke . '" stroke-width="3.6"></path>'
            . '<circle cx="43.5" cy="18.4" r="2.8" fill="#F59E0B"></circle>'
            . '<path d="M12.5 34.2C17.8 41.8 34.4 41.8 41.2 32.4" stroke="' . $stroke . '" stroke-width="3.6"></path>'
            . '</g>'
            . '</svg>';
    }
}

if (!function_exists('danusNavIcon')) {
    /**
     * Kembalikan ikon SVG inline untuk item navigasi sidebar.
     */
    function danusNavIcon(string $key): string
    {
        $icons = [
            'dashboard' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9.5L12 3l9 6.5V20a1 1 0 0 1-1 1h-5.5v-6.5h-5V21H4a1 1 0 0 1-1-1V9.5z"></path></svg>',
            'katalog' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>',
            'tambah_produk' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><line x1="12" y1="8" x2="12" y2="16"></line><line x1="8" y1="12" x2="16" y2="12"></line></svg>',
            'pesanan' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>',
            'log_aktivitas' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><polyline points="12 7 12 12 15.5 14"></polyline></svg>',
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

// Identitas penjual dari sesi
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

$bulanIndonesia = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$todayLabel     = date('j') . ' ' . $bulanIndonesia[(int) date('n')] . ' ' . date('Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo danusEscape($pageTitle); ?></title>
    <link rel="icon" type="image/svg+xml" href="assets/img/icon-danusgo-dark.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700;9..40,800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="<?php echo $isAuthPage ? 'page-auth' : 'page-dashboard'; ?>">
    <a class="skip-link" href="#main-content">Lewati ke konten utama</a>

<?php if ($isAuthPage && $authLayoutMode === 'centered'): ?>
    <div class="auth-layout">
        <main id="main-content" class="auth-card" tabindex="-1">
            <header class="auth-header">
                <div class="auth-logo" aria-hidden="true">
                    <?php echo danusLogoMark('dark'); ?>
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
                        <?php echo danusLogoMark('light'); ?>
                    </div>
                    <div>
                        <div class="auth-brand-title">DanusGo</div>
                        <div class="auth-brand-portal">Portal Penjual Dana Usaha Kampus</div>
                    </div>
                </div>

                <h1 class="auth-tagline">Kelola Katalog &amp; Rekap Pesanan Danus Kampus dalam Satu Ruang Kerja</h1>

                <ul class="auth-feature-list">
                    <li class="auth-feature-item">
                        <span class="auth-feature-icon" aria-hidden="true">
                            <?php echo danusNavIcon('katalog'); ?>
                        </span>
                        <div>
                            <div class="auth-feature-title">Etalase Ready &amp; Pre-Order</div>
                            <p class="auth-feature-desc">Atur menu makanan, camilan, minuman, dan merchandise ORMAWA/UKM tanpa spam grup chat.</p>
                        </div>
                    </li>
                    <li class="auth-feature-item">
                        <span class="auth-feature-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                <circle cx="12" cy="10" r="3"></circle>
                            </svg>
                        </span>
                        <div>
                            <div class="auth-feature-title">Antrean Pesanan COD Gedung</div>
                            <p class="auth-feature-desc">Pantau titik pengantaran kampus, hubungi WhatsApp pembeli, dan perbarui status pesanan.</p>
                        </div>
                    </li>
                    <li class="auth-feature-item">
                        <span class="auth-feature-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                            </svg>
                        </span>
                        <div>
                            <div class="auth-feature-title">Rekap Otomatis &amp; Jejak Audit</div>
                            <p class="auth-feature-desc">Ringkasan porsi terjual, omzet harian, serta catatan audit aktivitas tersimpan aman.</p>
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
                    <?php echo danusLogoMark('dark'); ?>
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
                <div class="sidebar-seller-card">
                    <span class="seller-avatar" aria-hidden="true"><?php echo danusEscape($sellerInitials); ?></span>
                    <div class="sidebar-seller-meta">
                        <span class="sidebar-seller-org"><?php echo danusEscape($sellerOrg); ?></span>
                        <span class="sidebar-seller-status">
                            <span class="live-dot" aria-hidden="true"></span>
                            <?php echo danusEscape($sellerName); ?>
                        </span>
                    </div>
                </div>

                <a href="logout.php" class="nav-link nav-link--logout">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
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
                    <span class="date-pill" aria-label="Tanggal hari ini">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                        <span><?php echo danusEscape($todayLabel); ?></span>
                    </span>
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
