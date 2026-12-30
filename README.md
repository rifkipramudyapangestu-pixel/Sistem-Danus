# DanusGo — Platform Digital Sentralisasi Pemasaran Danus Kemahasiswaan

Repositori terpadu (*Monorepo*) untuk **Web Dashboard Penjual**, **REST API Terpusat**, dan **Mobile App Pembeli (Android)** pada proyek **DanusGo** (Kelompok 4 — D4 TRPL Politeknik Negeri Cilacap).

## Peta Struktur Modul Repositori (Web vs API vs Mobile)

| Area / Direktori | Platform | Keterangan Fungsi Utama |
| :--- | :--- | :--- |
| Root `*.php`, `includes/`, `assets/`, `uploads/` | **Web Dashboard Penjual** | Portal manajemen E-Katalog (CRUD), pemantauan pesanan COD, rekap otomatis harian, & log aktivitas khusus `role: penjual`. |
| `api/` & `includes/api_token.php` | **Backend REST API Bersama** | Endpoint JSON terpusat yang melayani sinkronisasi `fetch()` Web Dashboard sekaligus autentikasi Bearer Token, katalog, checkout COD (`SR-08`), & riwayat pesanan Mobile App Pembeli. |
| `mobile/` | **Mobile App Pembeli (Android)** | Proyek aplikasi Android (**Flutter / Dart**) khusus mahasiswa pembeli (`role: pembeli`). Dilindungi `mobile/.htaccess` agar kode sumber tidak dapat diakses melalui browser web server. Lihat `mobile/README.md`. |
| `danusgo_db.sql` & `docs/migrations/` | **Basis Data Terpusat** | Skema MySQL `danusgo_db` (6 tabel: `users`, `products`, `orders`, `order_items`, `activity_logs`, `api_tokens`) + 3 akun *seed* uji. |
| `docs/` | **Dokumentasi & Pengujian** | Dokumen spesifikasi **PRD v2.2**, kontrak REST API M-1 & M-2, koleksi uji otomatis Postman, dan dokumen penerimaan aktual Tahap 6. |

## Tech Stack
- **Web Penjual:** Semantic HTML5, CSS3 (Flexbox & Grid, gaya *Cococart*), Vanilla JavaScript (`fetch()`, DOM API)
- **Backend & API:** PHP Native 8.x (PDO Prepared Statements & Transactions, SHA-256 Bearer Token, Audit Logger)
- **Mobile Pembeli (`mobile/`):** Flutter 3.x (Dart, Android `.apk`, `http`, `flutter_secure_storage` untuk `DD-06`)
- **Database:** MySQL / MariaDB (`danusgo_db` via Laragon / XAMPP)

## Setup Lokal untuk Anggota Tim
1. Clone repositori ke folder web root (`C:\laragon\www\` atau `C:\xampp\htdocs\`).
2. Impor file `danusgo_db.sql` ke phpMyAdmin (nama database: `danusgo_db`, sudah termasuk 5 tabel + data *seed* akun uji).
3. Salin `config/database.example.php` menjadi `config/database.php`, lalu sesuaikan kredensial MySQL lokal Anda.
4. Pastikan ekstensi PHP `pdo_mysql` dan `fileinfo` aktif di `php.ini`.
5. Akses aplikasi melalui `http://localhost/Sistem-Danus/` atau `http://sistem-danus.test/`.

## Akun Uji Default (`danusgo_db.sql`)
Seluruh akun uji menggunakan kata sandi `Danus#2026`:
- `uji_penjual1@danusgo.ac.id` (`role: penjual`)
- `uji_penjual2@danusgo.ac.id` (`role: penjual`, tanpa produk untuk uji *empty state*)
- `uji_pembeli1@danusgo.ac.id` (`role: pembeli`, untuk uji penolakan akses Web Dashboard)

## Aset Brand & Logo Resmi DanusGo (Konsep 3 — `dG` Smile Monogram)
Tersedia dalam format vektor SVG tajam di `assets/img/` untuk Web Dashboard maupun Mobile App:
- `assets/img/logo-danusgo.svg` & `assets/img/logo-danusgo-light.svg` (Logo horizontal Web/Header)
- `assets/img/icon-danusgo-dark.svg` & `assets/img/icon-danusgo-light.svg` (Favicon & Launcher Icon Mobile App)
- Tipografi resmi: **DM Sans** (judul & isi) + **DM Mono** (kode pesanan & angka), dimuat dari Google Fonts.

## Dokumentasi
- Spesifikasi lengkap **PRD v2.2** (Web Dashboard Penjual, Kontrak API & Roadmap Mobile App Pembeli, serta SOP Pengujian Tahap 6) tersedia di `docs/PRD_Web_Dashboard_Penjual_Danus.md`.
