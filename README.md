# DanusGo — Web Dashboard Penjual Sistem Danus Kemahasiswaan

Platform Digital Sentralisasi Pemasaran Dana Usaha (Danus) Kemahasiswaan (Kelompok 4 — D4 TRPL Politeknik Negeri Cilacap).

## Tech Stack
- **Frontend:** Semantic HTML5, CSS3 (Flexbox & Grid), Vanilla JavaScript (DOM, Constraint Validation API, Fetch API)
- **Backend:** PHP Native 8.x (PDO Prepared Statements, ekstensi `pdo_mysql` & `fileinfo`)
- **Database:** MySQL (via Laragon / XAMPP)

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
