<?php
// index.php
// Pengarah awal menuju dashboard.php (jika terautentikasi) atau login.php

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth_guard.php';

require_seller_auth();

if (is_file(__DIR__ . '/dashboard.php')) {
    header('Location: dashboard.php');
    exit;
}

$pageTitle   = 'Beranda Penjual — DanusGo';
$activeMenu  = 'dashboard';
$headerTitle = 'Ringkasan Penjualan Danus';

require_once __DIR__ . '/includes/header.php';
?>
<section class="panel-card" aria-labelledby="welcomeSellerTitle">
    <div class="panel-card-header">
        <div>
            <h2 id="welcomeSellerTitle" class="panel-card-title">Sesi Penjual Aktif</h2>
            <p class="panel-card-subtitle">
                Selamat datang, <?php echo danusEscape($_SESSION['nama_lengkap'] ?? 'Penjual'); ?>
                (<?php echo danusEscape($_SESSION['nama_organisasi'] ?? 'ORMAWA / UKM'); ?>).
            </p>
        </div>
        <div class="action-group">
            <a href="katalog.php" class="btn btn--primary btn--sm">Kelola Katalog Produk</a>
            <a href="logout.php" class="btn btn--secondary btn--sm">Keluar</a>
        </div>
    </div>
    <div class="panel-card-body">
        <div class="alert alert--info" role="status">
            <p>Autentikasi dan proteksi sesi penjual aktif (idle timeout 30 menit). Halaman ringkasan <code>dashboard.php</code> akan dilengkapi pada tahap berikutnya.</p>
        </div>
    </div>
</section>
<?php
require_once __DIR__ . '/includes/footer.php';
