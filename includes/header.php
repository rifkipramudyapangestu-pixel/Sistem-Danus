<?php
// includes/header.php
// Template semantik HTML5 (<header> + <aside> navigasi) untuk DanusHub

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

$pageTitle  = $pageTitle ?? 'Dashboard Penjual — DanusHub';
$isAuthPage = isset($isAuthPage) && (bool) $isAuthPage;

// Deteksi menu aktif otomatis dari nama file jika tidak disetel oleh halaman
if (!isset($activeMenu) || !is_string($activeMenu) || $activeMenu === '') {
    $currentScript = basename((string) ($_SERVER['SCRIPT_NAME'] ?? $_SERVER['PHP_SELF'] ?? 'dashboard.php'));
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

// Ambil identitas penjual dari sesi (fallback aman jika sedang pratinjau UI tanpa login)
$sellerName = $_SESSION['nama_lengkap'] ?? 'Penjual Danus';
$sellerOrg  = $_SESSION['nama_organisasi'] ?? 'ORMAWA / UKM';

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
    ['key' => 'dashboard',     'href' => 'dashboard.php',     'label' => 'Dashboard'],
    ['key' => 'katalog',       'href' => 'katalog.php',       'label' => 'E-Katalog Produk'],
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
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="<?php echo $isAuthPage ? 'page-auth' : 'page-dashboard'; ?>">
    <a class="skip-link" href="#main-content">Lewati ke konten utama</a>

<?php if ($isAuthPage): ?>
    <div class="auth-layout">
        <header class="auth-header">
            <a class="brand" href="login.php">
                <span class="brand-mark" aria-hidden="true">DH</span>
                <span class="brand-text">
                    <strong class="brand-title">DanusHub</strong>
                    <span class="brand-subtitle">Portal Penjual ORMAWA &amp; UKM</span>
                </span>
            </a>
        </header>
        <main id="main-content" class="auth-main" tabindex="-1">
<?php else: ?>
    <div class="app-layout">
        <header class="topbar">
            <div class="topbar-left">
                <button
                    type="button"
                    id="sidebarToggle"
                    class="sidebar-toggle"
                    aria-controls="sidebarNav"
                    aria-expanded="false"
                    aria-label="Buka atau tutup menu navigasi"
                >
                    <span class="hamburger-icon" aria-hidden="true"></span>
                </button>
                <a class="brand" href="dashboard.php">
                    <span class="brand-mark" aria-hidden="true">DH</span>
                    <span class="brand-text">
                        <strong class="brand-title">DanusHub</strong>
                        <span class="brand-subtitle">Web Dashboard Penjual</span>
                    </span>
                </a>
            </div>

            <div class="topbar-right">
                <div class="seller-profile">
                    <span class="seller-name"><?php echo danusEscape($sellerName); ?></span>
                    <span class="seller-org"><?php echo danusEscape($sellerOrg); ?></span>
                </div>
                <a class="btn btn-outline btn-sm" href="logout.php">Keluar</a>
            </div>
        </header>

        <div class="app-body">
            <aside id="sidebarNav" class="sidebar" aria-label="Menu Navigasi Penjual">
                <nav class="sidebar-nav" aria-label="Menu Utama">
                    <ul class="nav-list">
                        <?php foreach ($navItems as $item): ?>
                            <?php
                            $isActive   = ($activeMenu === $item['key']);
                            $badgeCount = $item['badge'] ?? 0;
                            ?>
                            <li class="nav-item">
                                <a
                                    class="nav-link<?php echo $isActive ? ' is-active' : ''; ?>"
                                    href="<?php echo danusEscape($item['href']); ?>"
                                    <?php echo $isActive ? 'aria-current="page"' : ''; ?>
                                >
                                    <span class="nav-label"><?php echo danusEscape($item['label']); ?></span>
                                    <?php if ($badgeCount > 0): ?>
                                        <span
                                            class="nav-badge"
                                            title="<?php echo danusEscape($badgeCount . ' pesanan menunggu diproses'); ?>"
                                        >
                                            <?php echo danusEscape($badgeCount); ?>
                                        </span>
                                    <?php endif; ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </nav>

                <div class="sidebar-footer">
                    <p class="sidebar-note">Sesi aktif dilindungi &bull; Idle timeout 30 menit</p>
                </div>
            </aside>

            <div id="sidebarBackdrop" class="sidebar-backdrop" hidden></div>

            <div class="content-shell">
                <main id="main-content" class="main-content" tabindex="-1">
<?php endif; ?>