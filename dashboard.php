<?php
// dashboard.php
// Modul Dashboard Rekapitulasi Otomatis bergaya Cococart & 4 Stat Cards DanusGo (F-WEB-07: R-07, R-08, SR-04, AC-07, TC-11, TC-12)

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth_guard.php';
require_once __DIR__ . '/includes/product_helper.php';
require_once __DIR__ . '/includes/rekap_helper.php';

require_seller_auth();

$sellerId  = (int) $_SESSION['user_id'];
$loadError = '';
$rekap     = [
    'summary' => [
        'total_produk_aktif' => 0,
        'produk_ready'       => 0,
        'produk_po'          => 0,
        'pesanan_hari_ini'   => 0,
        'pesanan_menunggu'   => 0,
        'pesanan_diproses'   => 0,
        'pesanan_selesai'    => 0,
        'total_pesanan'      => 0,
        'omzet_hari_ini'     => 0,
    ],
    'rekap_produk_hari_ini' => [],
    'pesanan_terbaru'       => [],
    'tanggal'               => date('Y-m-d'),
    'updated_at'            => date('Y-m-d H:i:s'),
];

try {
    $rekap = get_seller_dashboard_rekap($pdo, $sellerId);
} catch (PDOException $e) {
    error_log('Dashboard rekap query failed: ' . $e->getMessage());
    $loadError = 'Gagal memuat data ringkasan penjualan. Silakan coba muat ulang.';
}

$summary            = $rekap['summary'];
$rekapProdukHariIni = $rekap['rekap_produk_hari_ini'];
$pesananTerbaru     = $rekap['pesanan_terbaru'];

// Bagikan jumlah pesanan menunggu ke header.php agar tidak query dua kali (R-08)
$pendingOrdersCount = (int) $summary['pesanan_menunggu'];

$pageTitle    = 'Dasbor Ringkasan — DanusGo';
$activeMenu   = 'dashboard';
$headerTitle  = 'Ringkasan Penjualan Danus';
$extraScripts = ['assets/js/dashboard.js'];

require_once __DIR__ . '/includes/header.php';
?>
<section class="page-header" aria-label="Header Ringkasan Dashboard">
    <div>
        <p class="page-subtitle">
            Kelola pesanan COD dan rekap menu <strong><?php echo danusEscape($_SESSION['nama_organisasi'] ?: 'ORMAWA / UKM'); ?></strong>.
            Diperbarui: <span id="rekapLastUpdated"><?php echo danusEscape($rekap['updated_at']); ?></span>
        </p>
    </div>
    <div class="action-group">
        <button type="button" id="btnRefreshRekap" class="btn btn--secondary">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="23 4 23 10 17 10"></polyline>
                <polyline points="1 20 1 14 7 14"></polyline>
                <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>
            </svg>
            <span>Muat Ulang Rekap</span>
        </button>
        <a href="tambah_produk.php" class="btn btn--primary">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            <span>Tambah Produk</span>
        </a>
    </div>
</section>

<?php if ($loadError !== ''): ?>
    <div class="alert alert--error" role="alert">
        <p><?php echo danusEscape($loadError); ?></p>
    </div>
<?php endif; ?>

<div id="dashboardAlert" class="alert alert--info" role="status" hidden></div>

<!-- 4 Stat Cards Minimalis Gaya Cococart (Tanpa Kotak Ikon AI Klise) -->
<section class="kpi-grid" aria-label="Statistik Penjualan Harian">
    <article class="kpi-card kpi-card--hero">
        <span class="kpi-label">Omzet COD Hari Ini</span>
        <div class="kpi-value kpi-value--mono" id="statOmzetHariIni"><?php echo danusEscape(danus_format_rupiah((int) $summary['omzet_hari_ini'])); ?></div>
        <p class="kpi-caption" id="statOmzetCaption">
            <span class="kpi-pill">COD Kampus</span>
            <span>Akumulasi hari ini</span>
        </p>
    </article>

    <article class="kpi-card">
        <span class="kpi-label">Pesanan Hari Ini</span>
        <div class="kpi-value" id="statPesananHariIni"><?php echo danusEscape($summary['pesanan_hari_ini']); ?></div>
        <p class="kpi-caption" id="statPesananHariIniCaption">
            Tanggal <?php echo danusEscape($rekap['tanggal']); ?>
        </p>
    </article>

    <article class="kpi-card">
        <span class="kpi-label">Perlu Disiapkan</span>
        <div class="kpi-value" id="statPesananMenunggu"><?php echo danusEscape($summary['pesanan_menunggu']); ?></div>
        <p class="kpi-caption">
            <span class="kpi-dot kpi-dot--amber" aria-hidden="true"></span>
            <span id="statPesananMenungguCaption"><?php echo danusEscape($summary['pesanan_diproses'] . ' Diproses · ' . $summary['pesanan_selesai'] . ' Selesai'); ?></span>
        </p>
    </article>

    <article class="kpi-card">
        <span class="kpi-label">Menu Aktif</span>
        <div class="kpi-value" id="statTotalProduk"><?php echo danusEscape($summary['total_produk_aktif']); ?></div>
        <p class="kpi-caption">
            <span class="kpi-dot kpi-dot--emerald" aria-hidden="true"></span>
            <span id="statProdukCaption"><?php echo danusEscape($summary['produk_ready'] . ' Ready · ' . $summary['produk_po'] . ' PO'); ?></span>
        </p>
    </article>
</section>

<!-- Panel Split Gaya Cococart: Rekap Menu Visual (58%) + Floating COD Order Cards (42%) -->
<section class="dashboard-split" aria-label="Rekapitulasi Menu dan Pesanan COD Terbaru">
    <div class="dashboard-section">
        <div class="section-head">
            <div>
                <h2 class="section-title">Rekap Menu &amp; Porsi Hari Ini</h2>
                <p class="section-subtitle">Agregasi otomatis per produk berdasarkan pesanan COD hari ini.</p>
            </div>
            <a href="katalog.php" class="text-link">Lihat Katalog &rarr;</a>
        </div>

        <div id="rekapMenuList" class="rekap-menu-list"<?php echo empty($rekapProdukHariIni) ? ' hidden' : ''; ?>>
            <?php foreach ($rekapProdukHariIni as $item): ?>
                <?php
                $statusBadge = ($item['status_ketersediaan'] === 'Ready')
                    ? 'status-badge--ready'
                    : 'status-badge--po';
                $fotoPath = trim((string) ($item['foto_path'] ?? ''));
                ?>
                <article class="rekap-menu-card">
                    <div class="rekap-menu-thumb-wrap">
                        <?php if ($fotoPath !== ''): ?>
                            <img
                                src="<?php echo danusEscape($fotoPath); ?>"
                                alt="<?php echo danusEscape('Foto ' . $item['nama_produk']); ?>"
                                class="rekap-menu-thumb"
                                loading="lazy"
                            >
                        <?php else: ?>
                            <span>Menu</span>
                        <?php endif; ?>
                    </div>
                    <div class="rekap-menu-info">
                        <div class="rekap-menu-name"><?php echo danusEscape($item['nama_produk']); ?></div>
                        <div class="rekap-menu-tags">
                            <span class="status-badge <?php echo danusEscape($statusBadge); ?>">
                                <?php echo danusEscape($item['status_ketersediaan']); ?>
                            </span>
                            <span class="rekap-menu-cat">
                                <?php echo danusEscape($item['kategori'] . ' · ' . $item['jumlah_pesanan'] . ' order'); ?>
                            </span>
                        </div>
                    </div>
                    <div class="rekap-menu-metrics">
                        <span class="rekap-menu-qty"><?php echo danusEscape($item['total_porsi'] . ' porsi'); ?></span>
                        <span class="rekap-menu-omzet"><?php echo danusEscape(danus_format_rupiah((int) $item['total_omzet'])); ?></span>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <div id="rekapEmptyState" class="empty-state empty-state--bordered" role="status"<?php echo !empty($rekapProdukHariIni) ? ' hidden' : ''; ?>>
            <h3 class="empty-state-title">Belum Ada Rekap Penjualan Hari Ini</h3>
            <p class="empty-state-desc">
                Pesanan COD yang masuk hari ini akan otomatis direkap berdasarkan jumlah porsi dan omzet tiap produk.
            </p>
            <a href="pesanan.php" class="btn btn--secondary btn--sm">Periksa Daftar Pesanan</a>
        </div>
    </div>

    <div class="dashboard-section">
        <div class="section-head">
            <div>
                <h2 class="section-title">Pesanan COD Terbaru</h2>
                <p class="section-subtitle">5 transaksi terakhir untuk organisasi Anda.</p>
            </div>
            <a href="pesanan.php" class="text-link">Kelola Semua &rarr;</a>
        </div>

        <ul id="recentOrdersList" class="cococart-order-list"<?php echo empty($pesananTerbaru) ? ' hidden' : ''; ?>>
            <?php foreach ($pesananTerbaru as $order): ?>
                <?php
                $classes  = danus_order_status_classes($order['status_pesanan']);
                $timePart = strlen((string) $order['created_at']) >= 16
                    ? substr((string) $order['created_at'], 11, 5) . ' WIB'
                    : '';
                ?>
                <li class="cococart-order-card">
                    <span class="order-pin-badge" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                            <circle cx="12" cy="10" r="3"></circle>
                        </svg>
                    </span>
                    <div class="order-card-mid">
                        <div class="order-card-headline">
                            <span class="order-card-code"><?php echo danusEscape($order['kode_pesanan']); ?></span>
                            <?php if ($timePart !== ''): ?>
                                <span> &middot; <?php echo danusEscape($timePart); ?></span>
                            <?php endif; ?>
                            <span> &middot; <?php echo danusEscape($order['titik_cod']); ?></span>
                        </div>
                        <div class="order-card-buyer"><?php echo danusEscape($order['nama_pembeli']); ?></div>
                    </div>
                    <div class="order-card-right">
                        <span class="order-card-price"><?php echo danusEscape(danus_format_rupiah((int) $order['total_harga'])); ?></span>
                        <span class="status-badge <?php echo danusEscape($classes['badge']); ?>">
                            <?php echo danusEscape($order['status_pesanan']); ?>
                        </span>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>

        <div id="recentOrdersEmpty" class="empty-state empty-state--bordered" role="status"<?php echo !empty($pesananTerbaru) ? ' hidden' : ''; ?>>
            <h3 class="empty-state-title">Belum Ada Pesanan Masuk</h3>
            <p class="empty-state-desc">Pesanan COD dari pembeli akan tampil sebagai kartu antrean di sini.</p>
        </div>

        <div>
            <a href="log_aktivitas.php" class="text-link">Tinjau Riwayat Log Aktivitas &rarr;</a>
        </div>
    </div>
</section>
<?php
require_once __DIR__ . '/includes/footer.php';
