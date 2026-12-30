# Product Requirements Document (PRD)

## Platform Digital Sentralisasi Pemasaran Dana Usaha (Danus) Kemahasiswaan — Modul Web Dashboard Penjual, Integrasi Mobile App Pembeli, & SOP Pengujian Tahap 6

## 1. Informasi Dokumen & Konteks Proyek

| Komponen                           | Keterangan                                                                                                                                                                                                                                                                                                                                                                             |
| ---------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Nama Produk**              | **DanusGo** — Platform Digital Sentralisasi Pemasaran Dana Usaha (Danus) Kemahasiswaan                                                                                                                                                                                                                                                                                          |
| **Fokus Modul PRD**          | **Web Dashboard Penjual** (`WBS 1.2` sebagai MVP Utama, terintegrasi dengan `WBS 1.1`, `WBS 1.4`, `WBS 2`, dan lapisan *Security by Design*), diperluas dengan **Kontrak REST API & Roadmap Mobile App Pembeli** (`WBS 1.3`, `WBS 3.2`) serta **Panduan Eksekusi Pengujian Tahap 6, UAT, & SUS** (`WBS 4`, `WBS 5`)                                                    |
| **Versi Dokumen**            | `v2.2` (Integrasi Kontrak REST API & Roadmap Mobile App Pembeli `Tahap M-1`–`M-6` serta SOP Langkah-Langkah Tahap 6 untuk Dea & Afdila; melanjutkan `v2.1` Rebrand **DanusGo** & Redesign UI Cococart + DM Sans)                                                                                                                                                            |
| **Tanggal Penyusunan**       | 25 November 2026                                                                                                                                                                                                                                                                                                                                                                       |
| **Tim Pengembang**           | Kelompok Empat (4) — D4 Teknologi Rekayasa Perangkat Lunak, Politeknik Negeri Cilacap                                                                                                                                                                                                                                                                                                 |
| **Dosen Pengampu / Sponsor** | Joko Purwanto, S.T., M.Kom. (MPPL & Keamanan Informasi)                                                                                                                                                                                                                                                                                                                                |
| **Dokumen Baseline Acuan**   | **MPPL:** P1–P12 (*Charter, Scope, WBS, Schedule, Cost/Risk, Resource, Monitoring, Acceptance*)  **Pemrograman Web:** Modul P2–P13 (HTML5 Semantik, CSS Flexbox/Grid, JS DOM/Fetch, PHP PDO CRUD & JSON API)  **Keamanan Informasi:** Modul P1–P10 (*Security Property Map, SRS, Threat Model, Secure Design, Auth/Authz, Data Protection, Security Testing*) |

### 1.1 Latar Belakang & Pernyataan Masalah

Kegiatan pemasaran Dana Usaha (Danus) oleh Organisasi Mahasiswa (ORMAWA) dan Unit Kegiatan Mahasiswa (UKM) di lingkungan kampus masih mengandalkan pesan promosi di grup WhatsApp akademik serta media sosial. Pola ini menimbulkan tiga masalah utama:

1. Informasi produk Danus tersebar tidak terstruktur dan mengganggu komunikasi akademik (*spam*).
2. Pembeli (mahasiswa) kesulitan mencari produk berdasarkan kategori, lokasi gedung, dan status ketersediaan secara cepat.
3. Penjual (panitia Danus) membutuhkan waktu $30\text{–}60$ menit untuk merekapitulasi pesanan secara manual yang rawan *human error*, serta belum memiliki perlindungan akses, integritas data, dan jejak audit atas pengelolaan katalog maupun transaksi.

### 1.2 Tujuan Produk (Modul Web Dashboard Penjual)

Membangun aplikasi web yang **fungsional sekaligus aman (*Security by Design*)** bagi Panitia Danus ORMAWA/UKM untuk mengelola akun penjual secara aman berbasis peran (*role-based*), mengelola E-Katalog produk Danus (CRUD beserta status `Ready`/`PO`), mencatat jejak audit aktivitas sensitif (*Accountability*), serta mengotomatisasi rekapitulasi pesanan *Cash on Delivery* (COD) pada basis data relasional terpusat.

## 2. Pemangku Kepentingan, Aktor & Struktur Tim

| Aktor / Peran Sistem                        | Kategori                                                | Tanggung Jawab & Hak Akses Konseptual                                                                                                                                                                                                                                     |
| ------------------------------------------- | ------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Penjual** (`role: penjual`)       | Pengguna Utama Web Dashboard (Panitia Danus ORMAWA/UKM) | Mendaftar dan masuk ke Web Dashboard, mengelola (lihat, tambah, ubah, hapus) **hanya data produk E-Katalog miliknya sendiri**, memantau & memperbarui status pesanan COD miliknya, melihat rekapitulasi otomatis, serta meninjau riwayat aktivitas akunnya sendiri. |
| **Pembeli** (`role: pembeli`)       | Pengguna Mobile App / Konsumen API (Mahasiswa Umum)     | Hanya berhak melihat data katalog produk publik melalui *endpoint* JSON API (`/api/produk.php`) dan melakukan transaksi dari sisi Pembeli. **Dilarang mutlak** masuk atau memodifikasi data pada Web Dashboard Penjual.                                         |
| **Pengunjung / Anonim** (Belum Login) | Publik                                                  | Hanya dapat mengakses halaman `login.php`, `register.php`, dan data katalog publik (`GET /api/produk.php`). Seluruh halaman operasional Web Dashboard tertutup secara *default*.                                                                                  |
| **Dosen Pembimbing / Project Owner**  | Pengesah Formal (*Sponsor & Evaluator*)               | Memverifikasi kelulusan 8 *Acceptance Criteria* MPPL (`AC-01`–`AC-08`), standar implementasi Pemrograman Web, serta kepatuhan rancangan & pengujian Keamanan Informasi.                                                                                            |

### 2.1 Struktur Tim Pelaksana (Sesuai P10 MPPL)

| No | Nama Anggota            | NIM       | Peran dalam Pembangunan & Pengujian Web                                                                             |
| -- | ----------------------- | --------- | ------------------------------------------------------------------------------------------------------------------- |
| 1  | Rifki Pramudya Pangestu | 250215028 | Project Manager & System Analyst (Arsitektur DB, Kontrak API, Kueri Agregasi, Desain Otorisasi & Audit)             |
| 2  | Tatag Wildan Baihaqy    | 250215031 | UI/UX Designer & Frontend Web Developer (Semantic HTML5, CSS Grid/Flexbox, Antarmuka Web)                           |
| 3  | Hazel Ransy Krishna     | 250215018 | Backend Developer (Autentikasi PHP PDO, *Lockout & Session Timeout*, Logika CRUD, Upload File, API JSON) & Mobile App Developer (Android) |
| 4  | Dea Ameliana Saputri    | 250215011 | Business Analyst & QA Tester (Uji Fungsional `AC-01`–`AC-08`, *Security Testing Positive/Negative/Boundary*) |
| 5  | Afdila Dwiyani          | 250215001 | Researcher & Documentation Officer (Dokumentasi Pengujian, Laporan *Security Testing*, Kuesioner SUS)             |

## 3. Metrik Keberhasilan (Success Criteria)

| Indikator Keberhasilan                                | Target Terukur                                                                                                                                         | Sumber Acuan                      |
| ----------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------ | --------------------------------- |
| **Acceptance Criteria Modul Web (`WBS 1.2`)** | $100\%$ ($8$ dari $8$ kriteria `AC-01` s.d. `AC-08` berstatus *Terpenuhi*)                                                                 | LK 12.3–12.5 MPPL                |
| **Efisiensi Waktu Rekapitulasi Pesanan**        | Waktu rekap otomatis $< 5$ menit (efisiensi $\ge 80\%$ dari $30\text{–}60$ menit manual)                                                        | Project Charter P4 MPPL           |
| **Target Adopsi & Uji Coba Lapangan (UAT)**     | Minimal $\ge 5$ akun penjual aktif dan $\ge 30$ transaksi COD tercatat di database                                                                 | Project Charter P4, WBS `4.2.1` |
| **Kualitas Pengalaman Pengguna (UX)**           | Skor evaluasi *System Usability Scale* (SUS) $\ge 70\%$                                                                                            | Requirement `R-09` P5 MPPL      |
| **Kepatuhan Keamanan Informasi**                | $100\%$ *Security Requirement* (`SR-01`–`SR-08`) terakomodasi dan lulus *Security Testing* (*Positive, Negative, Boundary*)               | Modul Keamanan Informasi P3–P10  |
| **Standar Kode Pemrograman Web**                | $100\%$ kueri memakai PDO *Prepared Statement*, $100\%$ *output* terproteksi `htmlspecialchars()` / `textContent`, validasi ganda JS + PHP | Modul Pemrograman Web P7–P13     |

## 4. Ruang Lingkup Produk (Scope Boundary)

### 4.1 In-Scope — Fase 1 (MVP Inti & Keamanan Dasar / Target Milestone M1: 27 November 2026)

Mencakup `WBS 1.1` (Basis Data Terpusat), `WBS 1.2` (Modul Inti Web Dashboard Penjual), dan fondasi *Security by Design*:

1. Skema database relasional MySQL terpusat (**5 tabel**: `users`, `products`, `orders`, `order_items`, dan **`activity_logs`**) serta koneksi PDO (`config/database.php`).
2. Sistem Registrasi, Login, Logout, pembatasan 5 kali gagal login (*lockout* 15 menit), *idle session timeout* 30 menit, pesan galat login generik, dan proteksi sesi khusus peran `penjual` (`R-01` / `WP 1.2.2`).
3. Manajemen CRUD E-Katalog lengkap milik penjual sendiri (*ownership check*): tampil daftar + pencarian/filter + *empty state* (`AC-06`), tambah produk + unggah foto maks. $2\text{ MB}$ (`AC-03`), ubah produk & status `Ready`/`PO` (`AC-04`), dan hapus produk dengan konfirmasi & transaksi PDO (`AC-05`).
4. Tata letak antarmuka Web Dashboard responsif (Semantic HTML5, CSS Flexbox & Grid) bebas *wrapping* tombol aksi pada layar $1366 \times 768\text{ px}$ (`R-09` / `AC-07`).
5. Pencatatan otomatis aktivitas sensitif (`REGISTER_SELLER`, `LOGIN_SUCCESS`, `LOGIN_FAILED`, `LOGOUT`, `ACCESS_DENIED`, `CREATE_PRODUCT`, `UPDATE_PRODUCT`, `DELETE_PRODUCT`, `UPDATE_ORDER_STATUS`) ke tabel `activity_logs` tanpa pernah mencatat kata sandi.

### 4.2 In-Scope — Fase 2 (Rekapitulasi Otomatis & API JSON / Target Milestone M2: 18 Desember 2026)

Mencakup `WBS 1.4` (API & Integrasi) dan `WBS 2` (Modul Dashboard Rekapitulasi Pesanan Otomatis):

1. Halaman `dashboard.php` dengan 4 *Stat Cards* (Omzet COD Hari Ini, Pesanan Hari Ini, Perlu Disiapkan/Menunggu, Menu Aktif), rekap menu & porsi terjual harian otomatis dalam bentuk kartu visual bergambar (`R-07` / `WP 2.1.1`–`2.2.1`), serta daftar 5 kartu antrean pesanan COD terbaru.
2. Halaman `pesanan.php` bagi penjual untuk melihat daftar pesanan masuk COD miliknya dan memperbarui status (`Menunggu` $\to$ `Diproses` $\to$ `Selesai`).
3. Endpoint REST API JSON (`/api/produk.php` dan `/api/rekap_pesanan.php`) yang dikonsumsi via `fetch()` JavaScript sekaligus siap dipakai Mobile App (`R-10` / `WP 1.4.1`–`1.4.2`).
4. Indikator/lencana jumlah pesanan berstatus `Menunggu` sebagai notifikasi sederhana (`R-08`, prioritas *Could Have*) serta halaman `log_aktivitas.php` (*read-only*) untuk peninjauan riwayat aktivitas akun penjual sendiri.

### 4.3 Out-of-Scope (Dilarang Masuk Kode v1.0)

Mengacu pada *Scope Boundary* P5 MPPL:

* **`R-11`:** Integrasi *Payment Gateway* perbankan atau *e-wallet* otomatis pihak ketiga (fokus COD).
* **`R-12`:** Sistem *GPS Live Tracking* atau layanan kurir eksternal.
* **`R-13`:** Modul akuntansi keuangan dan laporan neraca laba-rugi kompleks.
* **Di luar lingkup Keamanan Informasi P10:** Tidak mencakup *penetration testing*, eksploitasi sistem, maupun implementasi algoritma kriptografi buatan sendiri (wajib menggunakan fungsi standar PHP seperti `password_hash()`).

## 5. Arsitektur Sistem & Keputusan Stack Teknologi

| Lapisan                          | Teknologi                                                                                                                                          | Justifikasi Penyelarasan 3 Mata Kuliah                                                                                                    |
| -------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------- |
| **Struktur Halaman**       | HTML5 Semantik (`<header>`, `<nav>`, `<aside>`, `<main>`, `<section>`, `<footer>`, `<table>`, `<form>`)                            | Memenuhi Modul Pemrograman Web P2–P3 & aksesibilitas UI (`R-09`).                                                                      |
| **Tata Letak & Styling**   | CSS3 Eksternal (`assets/css/style.css`): Box Model, **Flexbox**, **Grid**, pseudo-class `:valid`/`:invalid`                      | Memenuhi Modul Pemrograman Web P4–P5 & resolusi `AC-07` P12 MPPL.                                                                      |
| **Interaktivitas Klien**   | Vanilla JavaScript ES6+ (`DOM API`, `addEventListener`, *Constraint Validation API*, `Event Delegation`, `fetch()`)                      | Memenuhi Modul Pemrograman Web P6, P7, & P13 (konsumsi JSON API tanpa `innerHTML` berbahaya).                                           |
| **Server-Side & Keamanan** | PHP Native 8.x (`$_POST`, `$_GET`, `$_FILES`, `$_SESSION`, `password_hash()`, `password_verify()`, `htmlspecialchars()`, CSRF Token) | Memenuhi Modul Pemrograman Web P8–P10 & kontrol keamanan Keamanan Informasi P5–P7.                                                      |
| **Basis Data & Akses**     | MySQL / MariaDB (5 tabel terpusat) via **PHP PDO** (*Prepared Statements* & *Transactions*)                                              | Memenuhi Modul Pemrograman Web P12 & baseline `R-10` / `WP 1.1.2` MPPL (siap *deploy* dari Laragon/XAMPP ke Hosting/VPS `N1` P9). |

### 5.1 Standar Identitas Visual, Logo, & Tipografi (**DanusGo**)

| Elemen Desain                 | Keputusan Implementasi                                                                                                 | Keterangan                                                                                                                                                                          |
| ----------------------------- | ---------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Gaya Antarmuka (UI)** | *Warm Minimalist* terinspirasi **Cococart** + sentuhan *pill* status & `WA Pembeli` ala **Take App** | Kanvas `#F7F7F5`, sidebar terang `#F2F1ED`, menu aktif & tombol aksi utama *Pitch Black* `#111111`, kartu menu bergambar & kartu pesanan COD mengambang.                    |
| **Logo Resmi**          | **Konsep 3 — *Modern `dG` Smile Monogram***                                                                 | Monogram `dG` dengan lengkung senyum & aksen titik *Golden Amber* `#F59E0B`; tersedia 4 varian vektor SVG di `assets/img/` untuk Web (sidebar & favicon) maupun Mobile App. |
| **Tipografi Resmi**     | **DM Sans** (judul & isi) + **DM Mono** (kode pesanan & data teknis)                                       | Dimuat melalui Google Fonts; judul menggunakan ketebalan `700` agar konsisten dan angka nominal menggunakan `font-variant-numeric: tabular-nums`.                               |

## 6. Arsitektur Keamanan Informasi (Security by Design — P1 s.d. P9 Keamanan Informasi)

### 6.1 Inventaris Aset, Klasifikasi Data & Pemetaan 5 Security Properties (P1, P2, P7)

| ID Data | Aset / Data Aplikasi | Keadaan Data | Klasifikasi Data | Kepentingan Aset | C | I | A | Auth | Acc | Alasan & Dampak Jika Gagal |
| -------------- | --------------------------------------------------------------------------------- | --------------------------- | ------------------ | ---------------- | -- | -- | -- | ---- | --- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **D-01** | **Kredensial Akun (`password_hash`) & Sesi Login** | Diproses, Disimpan, Dikirim | **Sensitif** | Tinggi | ✓ | ✓ | ✓ | ✓ | ✓ | Jika bocor atau ditebak, akun penjual dapat dikuasai (*Account Compromise*) untuk memanipulasi seluruh katalog dan pesanan. |
| **D-02** | **Data Pribadi & Kontak Pengguna (`email`, `no_wa`, `nama_lengkap`)** | Disimpan, Diproses, Dikirim | **Sensitif** | Tinggi | ✓ | ✓ | \- | ✓ | \- | Data pribadi pengguna; jika terbuka ke pihak tidak berhak (*Data Disclosure*) mengganggu privasi dan rawan disalahgunakan. Perlu dibaca kembali untuk koordinasi COD. |
| **D-03** | **Data E-Katalog & Harga Produk (`products`, foto)** | Disimpan, Diproses, Dikirim | **Publik** | Tinggi | \- | ✓ | ✓ | ✓ | ✓ | Ditampilkan untuk umum, namun perubahan harga/status tanpa hak (*Unauthorized Modification*) atau penghapusan (*Data Loss*) merusak kepercayaan pembeli dan transaksi. |
| **D-04** | **Data Transaksi & Rekap Pesanan COD (`orders`, `order_items`)** | Disimpan, Diproses, Dikirim | **Internal** | Tinggi | ✓ | ✓ | ✓ | ✓ | ✓ | Hanya milik penjual dan pembeli terkait; kebocoran atau manipulasi nominal/status menyebabkan kesalahan rekapitulasi keuangan panitia Danus. |
| **D-05** | **Catatan Aktivitas / Audit Trail (`activity_logs`)** | Disimpan, Diproses | **Internal** | Tinggi | ✓ | ✓ | \- | \- | ✓ | Bukti penelusuran pelaku atas perubahan harga, penghapusan produk, atau percobaan login gagal; jika dapat diubah pelaku, jejak pelanggaran hilang. |

*Keterangan Properti: **C** = Confidentiality, **I** = Integrity, **A** = Availability, **Auth** = Authenticity, **Acc** = Accountability.*

### 6.2 Spesifikasi Kebutuhan Keamanan (*Security Requirements* — P3)

| ID SR | Aset Terkait | Properti | Pernyataan Security Requirement (Dapat Diuji) | Jenis | Prioritas |
| --------------- | -------------------------------------------------- | --------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------- | ---------------- |
| **SR-01** | `D-01` (Akun & Sesi) | `Auth` | Sistem harus memverifikasi identitas penjual dengan email dan kata sandi valid sebelum memberikan akses ke halaman terproteksi, menolak akses tanpa sesi aktif (termasuk pasca-*logout*), dan menampilkan pesan kegagalan login yang generik tanpa menyebut komponen mana yang salah. | Functional | **High** |
| **SR-02** | `D-01` (Akun & Sesi) | `Auth`, `A` | Sistem harus menolak pendaftaran dengan kata sandi kurang dari $8$ karakter, mengunci sementara percobaan login akun selama $15$ menit setelah $5$ kali gagal login berturut-turut, serta mengakhiri sesi secara otomatis setelah $30$ menit tidak ada aktivitas (*idle timeout*). | Functional | **High** |
| **SR-03** | `D-03` (E-Katalog) | `I`, `Auth` | Sistem harus membatasi operasi tambah, ubah, dan hapus data produk E-Katalog hanya bagi pengguna terautentikasi ber-role `penjual` dan hanya pada data produk yang dimiliki akun penjual tersebut (*ownership check* `seller_id`). | Functional | **High** |
| **SR-04** | `D-02`, `D-04` (Kontak & Pesanan) | `C`, `I` | Sistem harus membatasi akses lihat data pesanan COD, kontak pembeli terkait pesanan, dan perubahan status pesanan hanya kepada penjual pemilik transaksi terkait; permintaan lintas akun penjual wajib ditolak. | Functional | **High** |
| **SR-05** | `D-03` (Input Produk & File) | `I`, `A` | Sistem harus memvalidasi seluruh masukan di sisi server (harga wajib bilangan bulat $> 0$, status hanya `Ready`/`PO`, ekstensi foto hanya `jpg`/`jpeg`/`png`, ukuran foto $\le 2\text{ MB}$) dan menetralkan keluaran teks agar skrip berbahaya tidak dieksekusi di peramban. | Functional | **High** |
| **SR-06** | `D-05` (Audit Trail) | `Acc`, `I` | Sistem harus mencatat setiap aktivitas penting (`CREATE_PRODUCT`, `UPDATE_PRODUCT`, `DELETE_PRODUCT`, `UPDATE_ORDER_STATUS`, `LOGIN_FAILED`, `ACCESS_DENIED`) beserta identitas pelaku, waktu, target data, nilai sebelum/sesudah (untuk perubahan), dan hasilnya tanpa pernah mencatat kata sandi, serta bersifat *append-only* (tidak dapat diubah/dihapus melalui aplikasi). | Functional | **High** |
| **SR-07** | `D-01` (Kata Sandi) | `C` | Kata sandi pengguna tidak boleh disimpan dalam bentuk teks biasa (*plaintext*), melainkan wajib disimpan menggunakan algoritma *salted password hashing* standar (`password_hash()` PHP). | Non-Functional | **High** |
| **SR-08** | `D-01`, `D-02`, `D-04` (Data Kirim & Simpan) | `C`, `I` | Data kredensial login dan data pribadi sensitif wajib dikirim melalui kanal komunikasi terenkripsi (HTTPS/TLS pada lingkungan produksi/hosting), dan pesan kesalahan sistem tidak boleh membocorkan detail struktur basis data atau *stack trace* internal. | Non-Functional | **Medium** |

### 6.3 Prinsip Secure Design & Pemetaan Ancaman ke Kontrol (P4 & P5)

Empat prinsip *Secure Software Design* diterapkan secara konsisten di seluruh kode Web Dashboard:

1. **Least Privilege:** Setiap peran hanya mendapat izin minimum sesuai tugasnya. `Pembeli` dan `Pengunjung` hanya dapat membaca katalog publik; `Penjual` hanya mengelola produk dan pesanan miliknya sendiri (*ownership*), dan tidak diberi hak mengubah/menghapus `activity_logs` maupun akun orang lain.
2. **Defense in Depth:** Pengamanan berlapis pada setiap fitur kritis (Autentikasi sesi + Otorisasi peran & kepemilikan + Validasi sisi klien & server + PDO *Prepared Statement* + `htmlspecialchars()` + Audit *Logging*). Menyembunyikan tombol/menu di UI **tidak pernah** dijadikan satu-satunya kontrol akses.
3. **Secure Defaults:** Seluruh rute halaman dan *endpoint* bersifat **tolak secara *default*** (*deny by default*) kecuali secara eksplisit diizinkan; pada `register.php`, penetapan `role = 'penjual'` dikunci di sisi server dan tidak membaca input `role` dari formulir klien.
4. **Fail Secure:** Apabila pemeriksaan sesi, validasi ID, atau transaksi database PDO mengalami kegagalan/pengecualian, akses segera ditolak dan transaksi di-*rollback* sehingga sistem tetap berada pada kondisi tertutup dan konsisten.

#### Matriks Keterlacakan Ancaman ke Desain (*Threat-to-Design Traceability Matrix*)

| ID Threat | Aset | ID SR | Threat (P4) | Vulnerability yang Ditutup | Design Response & Prinsip (P5) | Security Control |
| -------------- | ------------------ | -------------------- | ------------------------------------------------------ | ----------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------- |
| **T-01** | `D-01` | `SR-01`, `SR-02` | *Account Compromise* & *Masquerading* | Tidak ada pembatasan percobaan gagal login; pesan error membedakan email/sandi salah; sesi tidak pernah kedaluwarsa. | Terapkan pesan gagal generik, *lockout* 15 menit setelah 5x gagal, *idle timeout* 30 menit, dan `session_regenerate_id(true)` (*Defense in Depth, Fail Secure*). | Authentication + Rate Limit/Lockout + Session Mgmt + Logging |
| **T-02** | `D-03` | `SR-03` | *Unauthorized Modification* & *Data Loss* | Otorisasi peran/kepemilikan hanya menyembunyikan tombol UI tanpa verifikasi server pada `edit_produk.php` & `hapus_produk.php`. | Terapkan `auth_guard.php` (cek role `penjual`) dan klausa wajib `AND seller_id = $_SESSION['user_id']` pada setiap kueri server + konfirmasi `POST` & CSRF token (*Least Privilege, Defense in Depth*). | Authorization (RBAC + Ownership) + CSRF + Logging |
| **T-03** | `D-02`, `D-04` | `SR-04` | *Unauthorized Access* & *Data Disclosure* | Parameter URL `?id=` pada pesanan atau API dapat diakses lintas akun penjual (IDOR). | Kunci seluruh kueri `SELECT`/`UPDATE` pesanan dan `api/rekap_pesanan.php` dengan identitas sesi `$_SESSION['user_id']`; tolak dengan `HTTP 403` jika tidak cocok (*Least Privilege, Fail Secure*). | Access Control (Ownership) + Logging (`ACCESS_DENIED`) |
| **T-04** | `D-03` | `SR-05` | *Unauthorized Modification* & *Service Disruption* | Input tidak divalidasi di sisi server (harga negatif/0, unggah skrip `.php` atau file besar, injeksi SQL/XSS). | Validasi ketat tipe data, rentang harga $> 0$, *whitelist* ekstensi `jpg/jpeg/png` $\le 2\text{ MB}$, PDO *Prepared Statement*, dan *output encoding* `htmlspecialchars()` (*Defense in Depth*). | Server-Side Validation + Parameterized Query + Output Encoding |
| **T-05** | `D-01` | `SR-07`, `SR-08` | *Data Disclosure* | Kata sandi tersimpan *plaintext* di database atau dikirim tanpa perlindungan kanal saat *deploy online*. | Simpan kata sandi hanya via *salted hashing* (`password_hash()`); wajibkan HTTPS/TLS saat *deployment* (*Defense in Depth*). | Salted Password Hashing + Secure Transport (TLS) |
| **T-06** | `D-05` | `SR-06` | *Unauthorized Modification* (Penghapusan Jejak) | Tidak ada pencatatan aktivitas perubahan data atau pengguna dapat menghapus log. | Buat tabel `activity_logs` *append-only* yang merekam pelaku, waktu, aksi, target, dan *snapshot* lama/baru tanpa antarmuka ubah/hapus log (*Accountability, Least Privilege*). | Audit Logging (*Append-Only*) |

### 6.4 Rancangan Autentikasi & Otorisasi — Role-Permission Matrix & Aturan Akses (P6)

#### A. Role-Permission Matrix (RBAC + Ownership)

| Fitur / Tindakan | Pengunjung (Belum Login) | Pembeli (`role: pembeli`) | Penjual (`role: penjual`) | Perlu Login? |
| --------------------------------------------------------------------------------- | ------------------------ | -------------------------------------------------------- | --------------------------------------- | ------------ |
| Registrasi & Login Akun Penjual (`register.php`, `login.php`) | Ya | Ya (dibatasi: login pembeli ditolak masuk Web Dashboard) | Ya | Tidak |
| Melihat Katalog Produk Publik (`GET /api/produk.php`) | Ya | Ya | Ya | Tidak |
| Membuka Dashboard & Rekap Otomatis (`dashboard.php`, `api/rekap_pesanan.php`) | Tidak | Tidak | **Ya (Sesuai Kepemilikan)** | **Ya** |
| Melihat Daftar E-Katalog Web (`katalog.php`) | Tidak | Tidak | **Ya (Sesuai Kepemilikan)** | **Ya** |
| Menambah Produk E-Katalog (`tambah_produk.php`) | Tidak | Tidak | **Ya** | **Ya** |
| Mengubah Produk & Status `Ready`/`PO` (`edit_produk.php`) | Tidak | Tidak | **Ya (Sesuai Kepemilikan)** | **Ya** |
| Menghapus Produk (`hapus_produk.php`) | Tidak | Tidak | **Ya (Sesuai Kepemilikan)** | **Ya** |
| Melihat & Mengubah Status Pesanan COD (`pesanan.php`) | Tidak | Tidak | **Ya (Sesuai Kepemilikan)** | **Ya** |
| Melihat Log Aktivitas Sendiri (`log_aktivitas.php`) | Tidak | Tidak | **Ya (Baca Saja, Milik Sendiri)** | **Ya** |
| Mengubah / Menghapus Log Aktivitas (`activity_logs`) | Tidak | Tidak | **Tidak** | N/A |

#### B. Aturan Akses Eksplisit & Respons Penolakan (`AR-01` s.d. `AR-05`)

| ID | Aturan Akses (Tingkat Fitur & Tingkat Data) | Alasan Keamanan | Respons Sistem Jika Dilanggar |
| --------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **AR-01** | Hanya pengguna yang telah terautentikasi dengan sesi valid (belum kedaluwarsa $< 30$ menit) yang dapat mengakses halaman Web Dashboard dan endpoint rekapitulasi. | *Authenticity* pelaku dan *Fail Secure*. | Tindakan tidak dijalankan; pengguna diarahkan (*redirect*) ke `login.php` (atau `HTTP 401` pada JSON API). |
| **AR-02** | Hanya pengguna ber-role `penjual` yang dapat mengakses halaman operasional Web Dashboard (`dashboard.php`, `katalog.php`, CRUD produk, `pesanan.php`). | *Least Privilege* dan pemisahan ruang kerja `R-01`. | Permintaan ditolak (`HTTP 403` / pesan *"Akses tidak diizinkan untuk peran Anda"*), data tidak berubah, kejadian dicatat ke `activity_logs` (`ACCESS_DENIED`). |
| **AR-03** | Penjual hanya dapat melihat, mengubah, atau menghapus data produk (`products`) dan pesanan (`orders`) yang memiliki `seller_id` sama dengan `$_SESSION['user_id']`. | *Integrity* & *Confidentiality* data lintas penjual (mencegah IDOR). | Permintaan ditolak, data tidak berubah sedikit pun, tampil pesan *"Data tidak ditemukan atau Anda tidak memiliki akses"*, kejadian dicatat (`ACCESS_DENIED`). |
| **AR-04** | Pada proses login gagal, sistem menampilkan pesan generik (*"Email atau kata sandi salah"*) dan mengunci akun selama $15$ menit setelah $5$ kali percobaan gagal beruntun. | Mencegah *account enumeration* dan *brute-force*. | Akses tetap tertutup (walau sandi benar saat masa kunci aktif); percobaan gagal dicatat di `activity_logs` (`LOGIN_FAILED`) **tanpa mencatat kata sandi**. |
| **AR-05** | Tidak ada peran pengguna di dalam aplikasi Web Dashboard yang diizinkan mengubah atau menghapus baris pada tabel `activity_logs`. | Menjaga *Integrity* & *Accountability* jejak audit. | Tidak disediakan fitur/endpoint ubah maupun hapus log; kueri aplikasi hanya melakukan `INSERT` dan `SELECT`. |

### 6.5 Rancangan Perlindungan Data — Data at Rest vs. Data in Transit (P7 / File P9)

| ID Keputusan | Data & Klasifikasi | Perlu Dibaca Kembali? | Mekanisme Perlindungan | Lokasi Perlindungan (*At Rest / In Transit*) | Alasan & Batasan Rancangan |
| --------------- | ------------------------------------------------------------------ | --------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------ | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **DD-01** | `D-01` Kata Sandi Penjual (**Sensitif**) | **Tidak** (hanya diverifikasi) | **Salted Password Hashing** (`password_hash($pw, PASSWORD_DEFAULT)` / bcrypt-Argon2) + verifikasi `password_verify()` | **At Rest:** Tersimpan sebagai hash + salt otomatis.  **In Transit:** Wajib HTTPS/TLS saat *deployment online*. | Sistem tidak pernah perlu membaca sandi asli; hashing satu arah mencegah pembacaan jika database bocor. *Batasan:* Tidak mencegah sandi lemah, sehingga dilapis minimal 8 karakter & *lockout* 5x gagal (`SR-02`). |
| **DD-02** | `D-02` Data Kontak (`email`, `no_wa`) (**Sensitif**) | **Ya** (untuk login & koordinasi COD) | **Kontrol Akses Ketat (RBAC + Ownership)** + perlindungan kanal kirim. **Dilarang di-hash** karena wajib dapat dibaca kembali. | **At Rest:** Dibatasi akses baca per pemilik & transaksi terkait (enkripsi *at rest* dipertimbangkan jika *deploy* produksi dengan kunci terpisah dari DB/kode).  **In Transit:** HTTPS/TLS pada produksi. | Hashing tidak sesuai karena data kontak harus ditampilkan untuk transaksi COD. *Batasan:* Pada pengujian lokal XAMPP (`http://localhost`), enkripsi transport TLS belum aktif dan dicatat sebagai keterbatasan lingkungan pengembangan. |
| **DD-03** | `D-03` Data E-Katalog & Harga (**Publik**) | **Ya** (ditampilkan ke seluruh pembeli) | **Kontrol Akses (RBAC + Ownership)** + Validasi Server + Audit Log (`activity_logs`). **Tidak dienkripsi/di-hash**. | **At Rest:** Teks terstruktur biasa dengan kontrol integritas.  **In Transit:** HTTPS/TLS pada produksi untuk mencegah modifikasi di jalur. | Data memang bersifat publik sehingga enkripsi kerahasiaan tidak menyelesaikan masalah utama (integritas harga). *Batasan:* Penjual sah yang salah input tetap bisa mengubah harga, sehingga dimitigasi validasi harga $> 0$ dan pencatatan nilai lama/baru di audit log. |
| **DD-04** | `D-04` & `D-05` Transaksi COD & Audit Log (**Internal**) | **Ya** (untuk rekap & penelusuran) | **Kontrol Akses Kepemilikan** + *Append-only* pada `activity_logs` + PDO *Prepared Statement*. | **At Rest:** Isolasi akses `seller_id`, tanpa fungsi edit/hapus log.  **In Transit:** HTTPS/TLS pada produksi. | Menjaga keakuratan omzet harian dan keutuhan bukti audit. *Batasan:* Tidak melindungi dari akses langsung administrator server/phpMyAdmin secara fisik (*out of app scope*). |

*Catatan Pengelolaan Kunci:* Pada versi MVP v1.0, enkripsi simetris kolom database belum diaktifkan karena data sensitif utama (`password`) menggunakan *salted hashing* satu arah (`DD-01`), sedangkan data kontak (`DD-02`) dan data publik/internal (`DD-03`, `DD-04`) mengutamakan kontrol akses dan kanal TLS. Jika enkripsi kolom diterapkan pada pengembangan lanjutan, kunci rahasia **wajib disimpan di *environment variable* (`.env`) di luar repositori Git dan terpisah dari basis data** agar kebocoran database tidak serta-merta membocorkan kunci dekripsi.

## 7. Spesifikasi Kebutuhan Fungsional & Keterlacakan (MPPL + Web + Keamanan)

### 7.1 F-WEB-01 — Registrasi Akun Penjual (`register.php`)

* **Traceability:** `R-01` (`WP 1.2.2`) | `AC-01`, `AC-08` | `SR-02`, `SR-07`
* **Input (`POST`):** `nama_lengkap` (wajib, min 3 karakter), `nama_organisasi` (wajib), `email` (wajib, format valid, unik), `no_wa` (wajib, 10–15 digit angka), `password` (wajib, **minimal 8 karakter**), `confirm_password` (cocok *real-time* via JS).
* **Logika Server:** `trim()` semua teks, validasi ulang semua aturan di PHP, cek duplikasi email via PDO, hash kata sandi via `password_hash($password, PASSWORD_DEFAULT)`, paksa `role = 'penjual'` di kode server (bukan dari `$_POST`), simpan via PDO `INSERT`, dan tampilkan konfirmasi sukses.

### 7.2 F-WEB-02 — Login, Lockout, Session Timeout & Logout (`login.php`, `logout.php`, `includes/auth_guard.php`)

* **Traceability:** `R-01` (`WP 1.2.2`) | `AC-02` | `SR-01`, `SR-02`, `SR-06`, `AR-01`, `AR-02`, `AR-04`
* **Aturan Login:**

  1. Periksa kolom `locked_until` pada tabel `users`: jika masih di masa depan (`locked_until > NOW()`), tolak login dengan pesan *"Akun dikunci sementara karena terlalu banyak percobaan gagal. Silakan coba lagi setelah 15 menit."* (meski sandi benar).
  2. Verifikasi kredensial via `password_verify()`. Jika email tidak ditemukan **atau** sandi salah, tampilkan **pesan generik** (*"Email atau kata sandi salah."*), naikkan `failed_login_attempts`, jika mencapai $5$ set `locked_until = NOW() + 15 menit`, dan catat kejadian `LOGIN_FAILED` ke `activity_logs` **tanpa menyimpan nilai password**. Percobaan login saat masa kunci aktif juga dicatat sebagai `LOGIN_FAILED` dengan metadata `reason: account_locked`.
  3. Jika kredensial benar namun `role !== 'penjual'`, tolak akses ke Web Dashboard, tampilkan pesan penolakan peran, dan catat `ACCESS_DENIED`.
  4. Jika valid dan `role === 'penjual'`, reset `failed_login_attempts = 0`, `locked_until = NULL`, jalankan `session_regenerate_id(true)`, simpan `user_id`, `nama_lengkap`, `nama_organisasi`, `role`, `last_activity = time()`, dan buat `csrf_token`.
* **Penjaga Sesi (`includes/auth_guard.php`):** Dipasang di baris pertama setiap halaman terproteksi. Mengirimkan header anti-cache (`Cache-Control: no-store, no-cache, must-revalidate, max-age=0`, `Pragma: no-cache`, `Expires: 0`) agar halaman terproteksi tidak tampil kembali lewat tombol *Back* pasca-*logout* (`TC-05`). Memisahkan pengecekan belum login (`AR-01` $\to$ *redirect* ke `login.php`) dengan sesi aktif non-`penjual` (`AR-02` $\to$ `HTTP 403` + catat `ACCESS_DENIED`). Memeriksa **idle timeout** (`time() - $_SESSION['last_activity'] > 1800` detik / $30$ menit $\to$ hancurkan sesi & *redirect* ke `login.php?timeout=1`) dan memperbarui `last_activity` pada setiap permintaan sah.

### 7.3 F-WEB-03 — Tampilan Daftar E-Katalog, Pencarian & Empty State (`katalog.php`)

* **Traceability:** `R-02`, `R-09` (`WP 1.2.3`) | `AC-06`, `AC-07` | `SR-03`, `SR-05`
* **Spesifikasi:** Menampilkan produk dengan `WHERE seller_id = :seller_id ORDER BY created_at DESC`. Menyediakan filter pencarian `GET` (nama/lokasi gedung, kategori, status `Ready`/`PO`), dan tabel semantik 7 kolom (Foto, Nama, Kategori, Harga, Lokasi Gedung, Status *Badge*, dan Aksi). Halaman `katalog.php` **tidak memuat tombol tambah produk** karena penambahan produk sudah tersedia pada menu sidebar **Tambah Produk** (serta pintasan di `dashboard.php`) agar navigasi konsisten dan bebas duplikasi.
* **Resolusi Remarks P12:**

  * **`AC-06` (*Empty State*):** Jika data $= 0$, tampilkan kartu *empty state* dengan keterangan ringkas **"Katalog Masih Kosong"** (tanpa tombol tambah produk ganda).
  * **`AC-07` (*Layout Tabel*):** Kolom **Aksi** menggunakan `white-space: nowrap; display: flex; gap: 8px;` agar tombol **Edit** dan **Hapus** tetap sejajar horizontal tanpa *wrapping* pada layar $1366 \times 768\text{ px}$.

### 7.4 F-WEB-04 — Tambah Produk E-Katalog (`tambah_produk.php`)

* **Traceability:** `R-02`, `R-10` (`WP 1.2.3`) | `AC-03`, `AC-08` | `SR-03`, `SR-05`, `SR-06`
* **Input (`POST`, `enctype="multipart/form-data"` + `csrf_token`):** `nama_produk`, `kategori` (`Makanan Berat`, `Camilan`, `Minuman`, `Merchandise`), `harga` (bilangan bulat $> 0$), `lokasi_gedung`, `status_ketersediaan` (`Ready` / `PO`), `foto` (`accept=".jpg,.jpeg,.png"`), `deskripsi` (opsional).
* **Validasi Server & Keamanan (`includes/product_helper.php`):** Deteksi payload `POST` melebihi `post_max_size` sebelum verifikasi CSRF (agar unggahan terlalu besar memberi pesan batas ukuran $2\text{ MB}$, bukan galat CSRF); verifikasi CSRF token; validasi semua kolom wajib tidak kosong; `harga > 0`; cek `$_FILES['foto']['error'] === UPLOAD_ERR_OK`; validasi *whitelist* ekstensi (`jpg`, `jpeg`, `png`) + cek MIME (`finfo_file` + `getimagesize`, dengan *fallback* aman `exif_imagetype` jika `fileinfo` tidak aktif) + ukuran $\le 2\text{ MB}$ ($2 \times 1024 \times 1024$ byte); mode *dry-run* bila field teks masih gagal validasi agar file sementara tidak ditulis ke disk; simpan file dengan nama acak unik ke `uploads/products/` (dilindungi `.htaccess`); eksekusi PDO `INSERT` dengan `seller_id = $_SESSION['user_id']`; catat `CREATE_PRODUCT` ke `activity_logs`.

### 7.5 F-WEB-05 — Ubah Produk & Status Ready/PO (`edit_produk.php`)

* **Traceability:** `R-02`, `R-10` (`WP 1.2.3`) | `AC-04`, `AC-08` | `SR-03`, `SR-05`, `SR-06`, `AR-03`
* **Logika Server:** Validasi `$_GET['id']` (`FILTER_VALIDATE_INT`); ambil data lama via `SELECT * FROM products WHERE id = :id AND seller_id = :seller_id`. Jika kosong (tidak ada atau milik penjual lain), catat `ACCESS_DENIED` dan tampilkan pesan penolakan aman. Isi formulir dengan nilai lama terbungkus `htmlspecialchars()`. Foto baru bersifat opsional (jika kosong, pertahankan `foto_path` lama). Saat `POST`, validasi CSRF & input, jalankan `UPDATE ... WHERE id = :id AND seller_id = :seller_id`, lalu catat `UPDATE_PRODUCT` ke `activity_logs` beserta `old_value` dan `new_value` (`nama_produk`, `kategori`, `harga`, `lokasi_gedung`, `status_ketersediaan`, `foto_path`, dan `deskripsi` sebelum/sesudah).

### 7.6 F-WEB-06 — Hapus Produk (`hapus_produk.php`)

* **Traceability:** `R-02`, `R-10` (`WP 1.2.3`) | `AC-05`, `AC-08` | `SR-03`, `SR-06`, `AR-03`
* **Logika Server:** Validasi `$_GET['id']` dan kepemilikan `seller_id`. Tampilkan halaman konfirmasi ringkas dengan tombol **"Ya, Hapus"** (form `POST` membawa `csrf_token` + `id`) dan **"Batal"**. Saat dikonfirmasi `POST`, jalankan transaksi PDO atomik (`beginTransaction()`, kunci baris `FOR UPDATE`, `DELETE`, catat `DELETE_PRODUCT` + `old_value` ke `activity_logs` dengan `$throwOnError = true`, `commit()`, atau `rollBack()` jika penghapusan maupun pencatatan audit gagal). File foto fisik baru dihapus setelah transaksi `commit()` berhasil.

### 7.7 F-WEB-07 — Dashboard Rekapitulasi Otomatis, Pesanan COD & Log Aktivitas *(Fase 2)*

* **Traceability:** `R-07`, `R-08`, `R-10` (`WP 1.4.1`–`1.4.2`, `WP 2.1.1`–`2.2.1`) | `SR-04`, `SR-06`
* **`dashboard.php`:** Menampilkan 4 *Stat Cards* minimalis gaya Cococart (Omzet COD Hari Ini, Pesanan Hari Ini, Perlu Disiapkan/Menunggu, Menu Aktif), daftar rekap porsi terjual per produk hari ini (`GROUP BY product_id`) dalam bentuk **kartu menu visual bergambar** (`foto_path`), serta daftar 5 pesanan COD terbaru dalam bentuk **kartu antrean horizontal mengambang** berikon pin lokasi gedung. Dilengkapi tombol **Muat Ulang Rekap** dan sinkronisasi dinamis via `fetch("api/rekap_pesanan.php")` (seluruh pembaruan DOM memakai `createElement`/`textContent`, tanpa `innerHTML`).
* **`pesanan.php`:** Menampilkan daftar pesanan masuk COD khusus `WHERE seller_id = :seller_id` dengan form `POST` (+ CSRF) untuk mengubah `status_pesanan` (`Menunggu` $\to$ `Diproses` $\to$ `Selesai`) dan mencatat `UPDATE_ORDER_STATUS` ke `activity_logs`.
* **`log_aktivitas.php`:** Menampilkan tabel *read-only* riwayat aktivitas akun penjual yang sedang login (`WHERE user_id = :user_id ORDER BY created_at DESC LIMIT 50`) sebagai bukti visual *Accountability*.

### 7.8 F-WEB-08 — Endpoint JSON API (`api/produk.php` & `api/rekap_pesanan.php`) *(Fase 2)*

* Header wajib: `Content-Type: application/json; charset=utf-8`.
* **`GET api/produk.php`:** Akses publik (*read-only*), mendukung filter query `?kategori=&lokasi_gedung=&status=&seller_id=&q=`, hanya mengekspos kolom publik produk & nama organisasi penjual (tidak pernah mengekspos `password_hash` atau data privat akun).
* **`GET api/rekap_pesanan.php`:** Wajib sesi `penjual` aktif (jika tidak, kembalikan `HTTP 401` JSON `{"status":"error","message":"Autentikasi diperlukan."}`), mengembalikan ringkasan agregasi khusus `$_SESSION['user_id']`.

## 8. Rancangan Basis Data Relasional (`danusgo_db` — 5 Tabel)

### 8.1 Tabel `users` (Diperluas untuk Lockout Keamanan)

| Kolom | Tipe Data | Constraint | Keterangan |
| ------------------------- | ----------------------------- | ------------------------------- | ----------------------------------------------------- |
| `id` | `INT UNSIGNED` | `PRIMARY KEY, AUTO_INCREMENT` | ID unik pengguna |
| `nama_lengkap` | `VARCHAR(100)` | `NOT NULL` | Nama lengkap pengguna |
| `nama_organisasi` | `VARCHAR(100)` | `NULL` | Nama ORMAWA/UKM (wajib untuk `penjual`) |
| `email` | `VARCHAR(100)` | `NOT NULL, UNIQUE` | Identitas login unik |
| `password_hash` | `VARCHAR(255)` | `NOT NULL` | *Salted hash* via `password_hash()` (`DD-01`) |
| `no_wa` | `VARCHAR(20)` | `NOT NULL` | Nomor WhatsApp koordinasi COD (`DD-02`) |
| `role` | `ENUM('penjual','pembeli')` | `NOT NULL, DEFAULT 'pembeli'` | Pemisahan hak akses RBAC (`R-01`) |
| `failed_login_attempts` | `TINYINT UNSIGNED` | `NOT NULL, DEFAULT 0` | Penghitung gagal login beruntun (`SR-02`) |
| `locked_until` | `DATETIME` | `NULL` | Batas waktu penguncian sementara 15 menit (`SR-02`) |
| `created_at` | `TIMESTAMP` | `DEFAULT CURRENT_TIMESTAMP` | Waktu pendaftaran akun |

### 8.2 Tabel `products`

| Kolom                   | Tipe Data                                                   | Constraint                                                | Keterangan                               |
| ----------------------- | ----------------------------------------------------------- | --------------------------------------------------------- | ---------------------------------------- |
| `id`                  | `INT UNSIGNED`                                            | `PRIMARY KEY, AUTO_INCREMENT`                           | ID unik produk                           |
| `seller_id`           | `INT UNSIGNED`                                            | `NOT NULL, FK -> users(id)`                             | Pemilik produk (*ownership* `AR-03`) |
| `nama_produk`         | `VARCHAR(120)`                                            | `NOT NULL`                                              | Nama produk Danus                        |
| `kategori`            | `ENUM('Makanan Berat','Camilan','Minuman','Merchandise')` | `NOT NULL`                                              | Kategori produk                          |
| `harga`               | `INT UNSIGNED`                                            | `NOT NULL`                                              | Harga satuan dalam Rupiah ($> 0$)      |
| `lokasi_gedung`       | `VARCHAR(80)`                                             | `NOT NULL`                                              | Lokasi gedung kampus                     |
| `foto_path`           | `VARCHAR(255)`                                            | `NOT NULL`                                              | Path relatif di `uploads/products/`    |
| `status_ketersediaan` | `ENUM('Ready','PO')`                                      | `NOT NULL, DEFAULT 'Ready'`                             | Status ketersediaan (`R-02`)           |
| `deskripsi`           | `TEXT`                                                    | `NULL`                                                  | Keterangan tambahan produk               |
| `created_at`          | `TIMESTAMP`                                               | `DEFAULT CURRENT_TIMESTAMP`                             | Waktu penambahan                         |
| `updated_at`          | `TIMESTAMP`                                               | `DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | Waktu perubahan terakhir                 |

### 8.3 Tabel `orders` & `order_items`

* **`orders`:** `id` (PK), `kode_pesanan` (VARCHAR 30 UNIQUE), `buyer_id` (FK $\to$ `users.id`), `seller_id` (FK $\to$ `users.id`), `total_harga` (INT UNSIGNED), `metode_bayar` (ENUM `'COD'`), `titik_cod` (VARCHAR 100), `status_pesanan` (ENUM `'Menunggu'`, `'Diproses'`, `'Selesai'`), `created_at` (TIMESTAMP).
* **`order_items`:** `id` (PK), `order_id` (FK $\to$ `orders.id` `ON DELETE CASCADE`), `product_id` (FK $\to$ `products.id`), `qty` (INT UNSIGNED), `harga_satuan` (INT UNSIGNED), `subtotal` (INT UNSIGNED).

### 8.4 Tabel `activity_logs` *(Baru — Mendukung Accountability `SR-06`)*

| Kolom             | Tipe Data                    | Constraint                                   | Keterangan                                                                                                                                                                   |
| ----------------- | ---------------------------- | -------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `id`            | `BIGINT UNSIGNED`          | `PRIMARY KEY, AUTO_INCREMENT`              | ID unik catatan audit                                                                                                                                                        |
| `user_id`       | `INT UNSIGNED`             | `NULL, FK -> users(id) ON DELETE SET NULL` | ID pelaku (`NULL` jika email tak terdaftar saat `LOGIN_FAILED`)                                                                                                          |
| `user_role`     | `VARCHAR(20)`              | `NOT NULL`                                 | Peran saat kejadian (`penjual`, `pembeli`, `guest`)                                                                                                                    |
| `action_type`   | `VARCHAR(50)`              | `NOT NULL`                                 | `REGISTER_SELLER`, `LOGIN_SUCCESS`, `LOGIN_FAILED`, `LOGOUT`, `ACCESS_DENIED`, `CREATE_PRODUCT`, `UPDATE_PRODUCT`, `DELETE_PRODUCT`, `UPDATE_ORDER_STATUS` |
| `target_table`  | `VARCHAR(50)`              | `NULL`                                     | Nama tabel terdampak (`users`, `products`, `orders`)                                                                                                                   |
| `target_id`     | `INT UNSIGNED`             | `NULL`                                     | ID baris data terdampak                                                                                                                                                      |
| `old_value`     | `TEXT`                     | `NULL`                                     | Ringkasan JSON nilai sebelum perubahan (tidak pernah memuat password)                                                                                                        |
| `new_value`     | `TEXT`                     | `NULL`                                     | Ringkasan JSON nilai sesudah perubahan (tidak pernah memuat password)                                                                                                        |
| `result_status` | `ENUM('ALLOWED','DENIED')` | `NOT NULL`                                 | Hasil keputusan kontrol akses                                                                                                                                                |
| `created_at`    | `TIMESTAMP`                | `DEFAULT CURRENT_TIMESTAMP`                | Waktu kejadian tercatat                                                                                                                                                      |

*Catatan Data Seed Akun Uji (`danusgo_db.sql`):* Berkas SQL menyertakan 3 akun uji default dengan kata sandi **`Danus#2026`** (*salted bcrypt hash*): `uji_penjual1@danusgo.ac.id` (`role: penjual`), `uji_penjual2@danusgo.ac.id` (`role: penjual`, tanpa produk untuk uji `TC-06` & `TC-09`), dan `uji_pembeli1@danusgo.ac.id` (`role: pembeli`, untuk uji penolakan akses Web Dashboard `TC-03`).

## 9. Arsitektur Direktori Proyek

```
Sistem-Danus/
├── .gitignore                # Abaikan config/database.php, .env, log, & file unggahan uji
├── README.md                 # Panduan setup lokal, daftar akun uji, & aset brand DanusGo
├── config/
│   ├── database.example.php  # Template koneksi PDO ($pdo) ke danusgo_db (terlacak Git)
│   └── database.php          # Konfigurasi koneksi PDO lokal (diabaikan Git)
├── includes/
│   ├── auth_guard.php        # Session aman, anti-cache, idle timeout 30 menit, AR-01/AR-02, & CSRF helper
│   ├── audit_logger.php      # Helper append-only catatLogAktivitas($pdo, ...) (mendukung throwOnError)
│   ├── product_helper.php    # Validasi input produk, upload foto aman (<= 2 MB), snapshot audit, & flash
│   ├── rekap_helper.php      # Helper agregasi KPI dashboard, rekap harian, status pesanan, & tautan WA
│   ├── header.php            # Template semantik <header> + <aside> gaya Cococart & SVG logo Konsep 3
│   └── footer.php            # Template semantik <footer> & skrip sidebar responsif
├── assets/
│   ├── css/
│   │   └── style.css         # Stylesheet gaya Cococart (DM Sans & DM Mono, Grid/Flexbox, AC-07)
│   ├── img/
│   │   ├── logo-danusgo.svg       # Logo horizontal Web teks gelap (Konsep 3 dG Smile Monogram)
│   │   ├── logo-danusgo-light.svg # Logo horizontal teks putih untuk latar gelap
│   │   ├── icon-danusgo-dark.svg  # Favicon Web & Launcher Icon Mobile (gelap)
│   │   └── icon-danusgo-light.svg # Launcher Icon Mobile (terang)
│   └── js/
│       ├── validasi.js       # Client-side validation (auth + produk, Constraint Validation API)
│       └── dashboard.js      # Fetch API pembaruan rekap dashboard (createElement & textContent)
├── uploads/
│   └── products/             # Penyimpanan fisik foto produk (maks. 2 MB; .htaccess blokir eksekusi PHP)
│       └── .htaccess         # Blokir eksekusi skrip PHP/CGI & header X-Content-Type-Options: nosniff
├── api/
│   ├── produk.php            # Endpoint GET JSON publik daftar produk E-Katalog (+ filter ?q=)
│   └── rekap_pesanan.php     # Endpoint GET JSON terproteksi rekapitulasi pesanan harian
├── docs/
│   └── PRD_Web_Dashboard_Penjual_Danus.md # Dokumen PRD v2.2 (Web Penjual + Roadmap Mobile + SOP Tahap 6)
├── danusgo_db.sql            # Skema DDL 5 tabel + data seed 3 akun uji (danusgo_db)
├── index.php                 # Pengarah awal ke dashboard.php atau login.php
├── register.php              # F-WEB-01: Registrasi akun penjual
├── login.php                 # F-WEB-02: Login penjual + lockout 5x gagal
├── logout.php                # F-WEB-02: Catat LOGOUT, hancurkan sesi & redirect ke login.php
├── dashboard.php             # F-WEB-07: 4 Stat Cards, Rekap Menu Visual, & Kartu Pesanan COD
├── katalog.php               # F-WEB-03: Daftar E-Katalog + Filter + Empty State ringkas
├── tambah_produk.php         # F-WEB-04: Tambah produk baru + upload foto
├── edit_produk.php           # F-WEB-05: Edit produk & status Ready/PO (ownership check)
├── hapus_produk.php          # F-WEB-06: Konfirmasi & hapus produk (transaksi PDO atomik)
├── pesanan.php               # F-WEB-07: Daftar pesanan masuk COD, tautan WA, & ubah status
└── log_aktivitas.php         # F-WEB-07: Riwayat audit aktivitas akun (read-only)
```

## 10. Rencana Pengujian Terpadu (Acceptance Testing P12 + Security Testing P10)

Matriks pengujian ini menyatukan **Acceptance Criteria MPPL (`AC-01`–`AC-08`)** dan **Security Testing Keamanan Informasi (`SR-01`–`SR-08`)** dengan cakupan skenario **Positive, Negative, dan Boundary** menggunakan akun uji fiktif (`uji_penjual1`, `uji_penjual2`, `uji_pembeli1`):

| ID TC | Ref. AC / SR | Tipe Uji | Precondition & Skenario Uji | Expected Result (Dapat Diamati) | Bukti Uji |
| --------------- | ------------------------------------------ | ----------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------- |
| **TC-01** | `AC-01`, `AC-08`, `SR-07` | *Positive* | Registrasi akun penjual baru (mis. `uji_penjual_baru@danusgo.ac.id`, karena `uji_penjual1@danusgo.ac.id` sudah tersedia sebagai *seed*) dengan sandi 8+ karakter (`Danus#2026`), lalu periksa tabel `users` di phpMyAdmin. | Registrasi sukses; baris tersimpan dengan `role = 'penjual'`; kolom `password_hash` berisi string hash (bukan `Danus#2026`). | Tangkapan layar UI & baris tabel `users` (disamarkan) |
| **TC-02** | `SR-02` | *Boundary* | Registrasi dengan kata sandi $7$ karakter (di bawah batas $8$) lalu coba $8$ karakter. | Input $7$ karakter ditolak dengan pesan validasi; input $8$ karakter diterima. | Tangkapan layar pesan validasi |
| **TC-03** | `AC-02`, `SR-01` | *Negative* | (a) Buka `katalog.php` tanpa login; (b) Login memakai `uji_pembeli1`; (c) Login dengan sandi salah. | (a) Dialihkan ke `login.php`; (b) Ditolak dengan pesan peran tidak berwenang & tercatat `ACCESS_DENIED`; (c) Muncul pesan generik (*"Email atau kata sandi salah."*), tercatat `LOGIN_FAILED` tanpa kata sandi. | Tangkapan layar penolakan & baris `activity_logs` |
| **TC-04** | `SR-02` | *Boundary* | Pada `uji_penjual1`, masukkan sandi salah $5$ kali berturut-turut, lalu pada percobaan ke-$6$ masukkan sandi yang **benar**. | Percobaan ke-$5$ memicu penguncian 15 menit; percobaan ke-$6$ tetap ditolak dengan pesan akun dikunci sementara meski sandi benar. | Tangkapan layar pesan kunci & kolom `locked_until` |
| **TC-05** | `AC-02`, `SR-02` | *Negative / Boundary* | Login `uji_penjual1`, biarkan sesi melewati batas *idle* ($> 30$ menit) atau klik Logout lalu tekan *Back* dan akses `katalog.php`. | Sesi berakhir; halaman terproteksi tidak dapat dibuka dan langsung dialihkan ke `login.php`. | Tangkapan layar redirect |
| **TC-06** | `AC-06` | *Positive* | Login sebagai `uji_penjual2` (belum memiliki produk), lalu buka `katalog.php`. | Tampil kartu *empty state* dengan keterangan ringkas **"Katalog Masih Kosong"** (tanpa tombol tambah produk ganda di dalam halaman katalog). | Tangkapan layar *empty state* |
| **TC-07** | `AC-03`, `AC-08`, `SR-05`, `SR-06` | *Positive* | Login `uji_penjual1`, tambah 1 produk baru lengkap 6 atribut + foto JPG $\le 2\text{ MB}$. | Produk tampil di `katalog.php`, file tersimpan di `uploads/products/`, baris ada di tabel `products`, dan `CREATE_PRODUCT` tercatat di `activity_logs`. | Tangkapan layar katalog, tabel `products`, & `activity_logs` |
| **TC-08** | `AC-04`, `AC-05`, `AC-08`, `SR-06` | *Positive* | Ubah harga & status produk `uji_penjual1` (`Ready` $\to$ `PO`), lalu uji Hapus (klik Batal lalu Ya, Hapus). | Perubahan tampil & tercatat (`old_value`/`new_value`) di `activity_logs`; setelah Ya, Hapus data hilang dari katalog & database serta tercatat `DELETE_PRODUCT`. | Tangkapan layar UI, DB, & `activity_logs` |
| **TC-09** | `SR-03`, `SR-04`, `AR-03` | *Negative* (IDOR) | Login sebagai `uji_penjual2`, akses langsung URL `edit_produk.php?id={id_milik_uji_penjual1}` atau `hapus_produk.php?id={id_milik_uji_penjual1}`. | Akses ditolak dengan pesan tidak berwenang; data produk `uji_penjual1` **tetap tidak berubah**; kejadian `ACCESS_DENIED` tercatat di `activity_logs`. | Tangkapan layar penolakan, bukti DB utuh, & log |
| **TC-10** | `SR-05` | *Negative / Boundary* | (a) Masukkan harga `0` atau `-5000`; (b) Unggah file `.docx`/`.php` atau gambar $3\text{ MB}$; (c) Masukkan `<script>alert('XSS')</script>` pada nama produk. | (a) Ditolak validasi server; (b) Ditolak pesan format/ukuran maks. $2\text{ MB}$ & layanan tetap jalan; (c) Tampil sebagai teks murni tanpa eksekusi JavaScript. | Tangkapan layar penolakan & tampilan teks aman |
| **TC-11** | `AC-07` | *Positive* | Periksa `login.php`, `dashboard.php`, dan `katalog.php` pada resolusi layar laptop $1366 \times 768\text{ px}$. | Navigasi, *Stat Cards*, tabel produk, dan tombol aksi **Edit / Hapus** sejajar horizontal tanpa terpotong atau *wrapping*. | Tangkapan layar DevTools $1366 \times 768$ |
| **TC-12** | `R-07`, `R-10`, `SR-06` | *Positive / Negative* | Isi data pesanan COD *dummy* untuk `uji_penjual1`, buka `dashboard.php`, panggil `api/rekap_pesanan.php` (dengan & tanpa sesi), dan cek `log_aktivitas.php`. | Stat cards & rekap per produk akurat; API mengembalikan `200 OK` JSON saat login dan `401` saat tanpa login; `log_aktivitas.php` tampil *read-only* tanpa kata sandi. | Tangkapan layar dashboard, Network DevTools, & log |

## 11. Roadmap Eksekusi & Pembagian Kerja Tim (Web Dashboard & Mobile App)

### 11.1 Strategi Eksekusi Paralel (Sesuai Tailoring Plan Agile & RACI P10 MPPL)

Mengacu pada *Tailoring Plan* Agile/Hybrid (`Sprint 1–3`), jadwal jalur kritis CPM (`Lembar Praktikum 7`), serta keputusan *Cross-Functional Reassign* (`LK 10.8 Praktikum 10 MPPL`), penyelesaian proyek pasca-Tahap 5 dijalankan secara **paralel dalam dua jalur kerja**:

1. **Jalur Developer (Hazel, Tatag, Rifki):** Membangun *endpoint* REST API Pembeli dan aplikasi **Mobile App Pembeli (`Android .apk`)** melalui `Tahap M-1` s.d. `Tahap M-5` (dengan dukungan Dea pada `Tahap M-5` sesuai *Reassign* P10).
2. **Jalur QA & Dokumentasi (Dea & Afdila):** Langsung mengeksekusi **Tahap 6 Gelombang 1** secara bersamaan (pengujian aktual Web Dashboard `TC-01` s.d. `TC-11`, pembaruan dokumen `LK 12.5 MPPL` tanpa menunggu Mobile App selesai, serta penyiapan instrumen UAT & kuesioner SUS).
3. **Titik Temu Integrasi (`Tahap M-6` & `Tahap 6 Gelombang 2`):** Begitu APK Mobile App rampung, kedua jalur menyatu untuk uji integrasi nyata Mobile $\leftrightarrow$ Web (`TC-12` aktual), uji keamanan *checkout* anti-manipulasi harga (`SR-08` / `TC-10` KI P10), pelaksanaan UAT lapangan ($\ge 5$ penjual aktif & $\ge 30$ transaksi COD), dan evaluasi skor SUS ($\ge 70\%$).

```mermaid
flowchart LR
    subgraph Paralel["Fase Eksekusi Paralel Pasca-Tahap 5"]
        Dev["Hazel, Tatag, Rifki: API Pembeli & Mobile App Android (Tahap M-1 s.d. M-5)"]
        QA1["Dea & Afdila: Tahap 6 Gelombang 1 (Uji Web TC-01..TC-11 + LK 12.5 + Form SUS)"]
    end
    subgraph Penutup["Fase Integrasi & Penutupan (Tahap M-6 & Gelombang 2)"]
        Int["Uji Integrasi Web-Mobile (TC-12 Nyata + Uji Keamanan Checkout SR-08)"]
        UAT["UAT Lapangan (>= 5 Penjual, >= 30 Transaksi COD) & Laporan Akhir + Skor SUS"]
    end
    Dev --> Int
    QA1 --> Int
    Int --> UAT
```

### 11.2 Roadmap Modul Web Dashboard Penjual (`Tahap 1` s.d. `Tahap 6`)

| Tahap | Estimasi | Fokus Pekerjaan & Deliverables Teknis | Status | PIC Utama & Pendamping |
| :---: | :---: | :--- | :---: | :--- |
| **1** | Hari 1 | Inisialisasi repositori Git (`main`, `dev`, *feature branches*), bangun `danusgo_db.sql` (**5 tabel** termasuk `activity_logs` + data *seed* 3 akun uji), impor ke phpMyAdmin, buat `config/database.example.php` (`config/database.php` lokal diabaikan Git) & `includes/audit_logger.php`. | Selesai | **Rifki** & **Hazel** |
| **2** | Hari 1–2 | Bangun `includes/header.php`, `footer.php`, dan `assets/css/style.css` (CSS Grid *dashboard*, Flexbox autentikasi, gaya *Cococart*, logo Konsep 3 `dG`, font *DM Sans* + *DM Mono*, tombol aksi sejajar anti-*wrapping* `AC-07`). | Selesai | **Tatag** |
| **3** | Hari 2–3 | Implementasi `register.php` (sandi $\ge 8$ karakter, `password_hash()`), `login.php` (pesan generik, *lockout* 5x gagal / 15 menit), `logout.php`, `includes/auth_guard.php` (*idle timeout* 30 menit + CSRF), dan `assets/js/validasi.js`. | Selesai | **Hazel** & **Tatag** |
| **4** | Hari 3–4 | Implementasi CRUD E-Katalog aman: `katalog.php` (+ *empty state* `AC-06` ringkas `"Katalog Masih Kosong"`), `tambah_produk.php` (+ validasi upload $\le 2\text{ MB}$), `edit_produk.php` (+ *ownership check* & log nilai lama/baru), `hapus_produk.php` (+ transaksi PDO). | Selesai | **Tatag** & **Hazel** |
| **5** | Hari 5–7 | Implementasi Fase 2: `api/produk.php`, `api/rekap_pesanan.php`, `pesanan.php`, `dashboard.php` + `assets/js/dashboard.js` (`fetch()`), serta `log_aktivitas.php` (*read-only*). | Selesai | **Rifki**, **Tatag**, & **Hazel** |
| **6** | Hari 8+ | Eksekusi pengujian aktual `TC-01` s.d. `TC-12` dalam **2 Gelombang** (mengganti bukti `SIMULASI` LK 12.5 MPPL menjadi bukti aktual, melengkapi *Security Testing Report* P10 Keamanan Informasi, UAT $\ge 30$ transaksi, & evaluasi SUS — lihat rincian operasional pada **Bab 12**). | Berjalan | **Dea** & **Afdila** |

### 11.3 Kontrak Endpoint REST API & Spesifikasi Teknis Mobile App Pembeli (`WBS 1.3`, `WBS 1.4`, `WBS 3.2`)

#### A. Keputusan Baseline Platform & Ekosistem Mobile App (Acuan MPPL P4, P9, P10 & KI P7, P10, P12)

| Komponen Teknis Mobile | Ketetapan pada Dokumen Baseline MPPL & KI | Rujukan Dokumen |
| :--- | :--- | :--- |
| **Target Sistem Operasi & Paket** | **Android OS** dengan luaran paket instalasi **`.apk`** (*Smartphone BYOD* untuk pengujian). | `MPPL P4` (WS 4.4), `MPPL P9` (`N5`), `MPPL P10` (`LK 10.2`–`10.5`) |
| **Layanan Notifikasi & Distribusi** | **Firebase Cloud Messaging (FCM)** untuk *push notification* status pesanan (`R-08`) dan **Firebase App Distribution** untuk distribusi APK ke 30 penguji UAT (*free tier* `Rp0`). | `MPPL P9` (`N4`, `N5`), `MPPL P10` (`RBS 2.2`, `RBS 2.3`) |
| **IDE & Framework UI Mobile** | IDE utama dikunci pada **VS Code** (`RBS 2.1`); pemilihan *framework/library* UI Mobile menjadi kewenangan teknis *Mobile App Developer* (**Hazel**, `LK 10.5 P10`) — direkomendasikan **Flutter (Dart)** atau **React Native (Expo)** di VS Code, wajib menerapkan identitas visual **DanusGo** (tema **Cococart** `#F7F7F5` / `#111111` / `#F59E0B`, aset SVG logo Konsep 3 `dG` dari `assets/img/`, serta font **DM Sans** + **DM Mono**). | `MPPL P9` (`N6`), `MPPL P10` (`RBS 2.1`, `LK 10.5`), PRD Bab 5.1 |
| **Arsitektur Sesi & Keamanan API** | Komunikasi JSON REST API melalui HTTPS/TLS ke database terpusat `danusgo_db`; sesi Mobile memakai *Signed / Expiration-bound Bearer Token* yang disimpan di *Secure Storage* perangkat (`DD-06`), dicabut di server saat *logout* (`BARU-2`), anti-IDOR profil (`SR-03`), serta wajib hitung ulang harga di server saat *checkout* COD (`SR-08`). | `KI P7` (`DD-06`), `KI P10` (`TC-04`, `TC-10`, `BARU-1/2`), `KI P12` (Butir 27) |

#### B. Kontrak Endpoint REST API Baru pada Folder `api/` & `includes/`

Saat ini backend telah menyediakan `GET api/produk.php` (katalog publik + filter `?kategori=&lokasi_gedung=&status=&seller_id=&q=`) dan `GET api/rekap_pesanan.php` (rekap khusus penjual). Untuk melayani siklus penuh Mobile App Pembeli, tambahkan 7 berkas berikut:

| Berkas / Endpoint Baru | Metode & Akses | Fungsi Utama & Aturan Keamanan Wajib | Ref. WBS & Keamanan |
| :--- | :--- | :--- | :--- |
| `includes/api_token.php` | Helper Internal | Pembuatan, verifikasi tanda tangan/hash, masa berlaku (*expiry*), dan pencabutan *Bearer Token* (`Authorization: Bearer <token>`) untuk autentikasi sesi Mobile App. | `DD-06`, `BARU-1`, `BARU-2` (`KI P7` & `P10`) |
| `api/pembeli_register.php` | `POST` (Publik) | Registrasi akun mahasiswa (`nama_lengkap`, `email`, `no_wa`, `password` $\ge 8$ karakter); kunci `role = 'pembeli'` secara mutlak di server; simpan dengan `password_hash()`; catat ke `activity_logs`. | `WP 1.3.2`, `R-01`, `SR-02`, `SR-07` (`SR-05` KI P6) |
| `api/pembeli_login.php` | `POST` (Publik) | Verifikasi `password_verify()`, tolak jika `role !== 'pembeli'`, pesan gagal generik, *lockout* 5x gagal selama 15 menit, kembalikan JSON profil ringkas + *Bearer Token* berbatas waktu. | `WP 1.3.2`, `R-01`, `SR-01`, `SR-02` |
| `api/pembeli_logout.php` | `POST` (Token Pembeli) | Cabut/hapus *Bearer Token* aktif di sisi server agar token lama tidak dapat digunakan ulang pasca-*logout*, lalu catat `LOGOUT` ke `activity_logs`. | `BARU-2` (`KI P10`), `SR-06` |
| `api/pembeli_profil.php` | `GET`, `POST` (Token Pembeli) | Baca & perbarui nama, nomor WhatsApp, atau kata sandi **hanya untuk `user_id` milik token aktif** (menolak manipulasi parameter `?id=` / proteksi anti-IDOR lintas akun). | `AR-03` (`KI P6`), `SR-03` (`TC-04` KI P10) |
| `api/pesanan_checkout.php` | `POST` (Token Pembeli) | Terima `titik_cod` & daftar `items: [{product_id, qty}]`. **Wajib mengambil `harga` satuan resmi langsung dari tabel `products` di server** (mengabaikan nominal harga kiriman klien), memvalidasi `qty > 0`, menghitung `subtotal` & `total_harga`, menyimpan ke `orders` & `order_items` via transaksi PDO atomik (otomatis dikelompokkan per `seller_id`), menghasilkan `kode_pesanan` unik, serta mencatat `activity_logs`. | `WP 1.3.4`, `R-05`, **`SR-08` (`TC-10` KI P10)** |
| `api/pesanan_riwayat.php` | `GET` (Token Pembeli) | Mengambil daftar pesanan + rincian item khusus `WHERE o.buyer_id = :auth_user_id` beserta `status_pesanan` terbaru (`Menunggu`, `Diproses`, `Selesai`) dan kontak WhatsApp penjual terkait untuk koordinasi COD. | `WP 1.3.5`, `R-06`, `R-08`, `SR-04` |

### 11.4 Roadmap Eksekusi Pembuatan Mobile App Pembeli (`Tahap M-1` s.d. `Tahap M-6`)

| Tahap | Estimasi | Fokus Pekerjaan & Deliverables Teknis | Ref. WBS & Keamanan | PIC Utama & Pendamping |
| :---: | :---: | :--- | :---: | :--- |
| **M-1** | Hari 1 | **Backend REST API Pembeli & Manajemen Token:** Siapkan skema penyimpanan token sesi API ter-hash/berbatas waktu, bangun `includes/api_token.php`, `api/pembeli_register.php`, `api/pembeli_login.php`, `api/pembeli_logout.php`, dan `api/pembeli_profil.php`. Uji seluruh kode status JSON (`200`, `400`, `401`, `403`, `429`/lockout) menggunakan Postman/cURL. | `WP 1.4.1`, `R-01`, `DD-06`, `SR-01`, `SR-03`, `BARU-2` | **Hazel** & **Rifki** |
| **M-2** | Hari 2 | **Endpoint Checkout COD Anti-Manipulasi & Riwayat Pesanan:** Bangun `api/pesanan_checkout.php` (transaksi PDO + kalkulasi ulang harga dari DB resmi sesuai `SR-08` KI P10) dan `api/pesanan_riwayat.php` (`WHERE buyer_id = token_user_id`). Verifikasi pesanan dari API langsung masuk ke `pesanan.php` & `dashboard.php` Web Penjual. | `WP 1.3.4`, `WP 1.4.1`, `R-05`, `R-06`, `R-10`, **`SR-08` KI P10** | **Hazel** & **Rifki** |
| **M-3** | Hari 2–3 | **Inisialisasi Project Mobile Android & Sistem Desain DanusGo:** Setup project Mobile App di VS Code, pasang aset resmi dari `assets/img/` (`icon-danusgo-dark.svg` sebagai Launcher Icon & `logo-danusgo.svg`), terapkan palet **Cococart** (`#F7F7F5`, `#111111`, `#F59E0B`) dan font **DM Sans** + **DM Mono**, serta konfigurasi HTTP client & *Secure Storage* token. | `WP 1.3.1`, `R-09`, Mitigasi Risiko `R-06` (layar responsif) | **Tatag** & **Rifki** |
| **M-4** | Hari 3–4 | **Layar Autentikasi, Beranda E-Katalog, & Filter Hyper-Local:** Implementasi layar *Login*, *Register* (validasi sandi $\ge 8$ karakter & nomor WA 10–15 digit), *Beranda Daftar Katalog* (`GET /api/produk.php`), *Detail Produk*, serta komponen *Search Bar* + *Chips/Dropdown Filter* (`Kategori`, `Lokasi Gedung`, `Status Ready/PO`) dengan target waktu cari produk $< 1$ menit. | `WP 1.3.2`, `WP 1.3.3`, `WP 3.2.1`, `R-01`, `R-03`, `R-04` | **Hazel** & **Tatag** |
| **M-5** | Hari 5–6 | **Keranjang Belanja, Checkout COD, Riwayat, Notifikasi & Profil:** Implementasi state *Keranjang Belanja* (tambah/kurang porsi), formulir *Checkout COD* (input titik temu gedung kampus + ringkasan pesanan $\to$ `POST /api/pesanan_checkout.php`), layar *Riwayat & Lacak Status Pesanan* (badge `Menunggu` / `Diproses` / `Selesai` + tombol *Hubungi WA Penjual* + notifikasi status `R-08` / FCM), dan layar *Profil Pembeli*. | `WP 1.3.4`, `WP 1.3.5`, `WP 1.4.2`, `R-05`, `R-06`, `R-08` | **Hazel**, **Dea** *(Reassign P10)*, & **Tatag** |
| **M-6** | Hari 7 | **Integrasi Penuh Web $\leftrightarrow$ Mobile, Uji Lintas Layar, & Build APK:** Uji alur *end-to-end* pada jaringan lokal/hosting (perangkat Android akses API server `danusgo_db`), uji tata letak pada minimal 2 resolusi layar HP berbeda (mitigasi Risiko `R-06`), *build* installer `.apk`, dan distribusikan via *Firebase App Distribution* ke tim QA untuk Gelombang 2 Tahap 6. | `WP 1.4.2`, `R-09`, `R-10`, Milestone `M3` | **Hazel**, **Tatag**, & **Rifki** |

### 11.5 Aturan Pengendalian Versi & Perubahan (MPPL P12 + Keamanan Informasi)

1. **Workflow Git:** Setiap fitur dikerjakan di *branch* terpisah (`feature/db-audit`, `feature/ui-layout`, `feature/auth-hardening`, `feature/crud-katalog`, `feature/rekap-api`, `feature/api-pembeli`, `feature/mobile-app`), dilakukan *code review* keamanan (cek PDO, `htmlspecialchars`, `seller_id`/`buyer_id`, CSRF/Bearer Token, kalkulasi harga server), lalu di-*merge* ke `dev` sebelum `main`.
2. **Keamanan Repositori:** Dilarang melakukan *commit* kredensial produksi, kunci Firebase/server rahasia, atau berkas `.env` ke GitHub; gunakan `.gitignore` untuk melindungi berkas konfigurasi sensitif dan foto unggahan uji.
3. **Pengendalian Ruang Lingkup:** Perubahan di luar PRD `v2.2` wajib melalui persetujuan Project Manager & Project Owner sebelum dikodekan.

---

## 12. Panduan Operasional & Langkah-Langkah Eksekusi Tahap 6 (Khusus Dea & Afdila)

### 12.1 Pembagian Tanggung Jawab Spesifik Dea vs Afdila

| Nama Anggota | Peran Resmi (MPPL P10 & PRD) | Tugas Konkret pada Tahap 6 |
| :--- | :--- | :--- |
| **Dea Ameliana Saputri** | *Business Analyst & QA Tester* | Menyiapkan data uji, mengeksekusi langkah demi langkah skenario uji di peramban, DevTools, phpMyAdmin, Postman, dan Mobile App, menetapkan status *Pass / Fail* tiap kriteria (`AC-01`–`AC-08` & `SR-01`–`SR-08`), memandu sesi UAT lapangan (`R/A` pada `Aktivitas G` & `H`), serta melaporkan temuan *bug* kepada developer jika ada penyimpangan. |
| **Afdila Dwiyani** | *Researcher (UX/Data) & Documentation Officer* | Mengambil, menata, dan menyensor *screenshot* bukti uji, memperbarui dokumen aktual **LK 12.5 MPPL** (menghapus label `SIMULASI`), menyusun **Laporan Security Testing KI P10**, mengekspor CSV log 30 transaksi UAT (`WP 4.2.2`), menyebarkan serta menghitung skor **Kuesioner SUS** (`R/A` pada `Aktivitas I`), dan merampungkan Laporan Akhir UAT & UX. |

> [!CAUTION]
> **Aturan Etika & Penyensoran Bukti Screenshot (Sesuai Pedoman KI P10 & P13):**  
> Saat memotret tabel `users` di phpMyAdmin atau tab *Application / Network* di DevTools/Postman, **dilarang keras menampilkan kata sandi asli (*plaintext*), string `password_hash` utuh 60 karakter, maupun nilai penuh cookie `PHPSESSID` / `Bearer Token`**. Samarkan bagian tengahnya atau gunakan kueri proyeksi aman seperti pada Praktikum 13 Keamanan Informasi:  
> `SELECT id, email, role, LEFT(password_hash, 7) AS awalan_hash, LENGTH(password_hash) AS panjang_hash FROM users;`

### 12.2 Tahap 6 Gelombang 1 — Pengujian Aktual Web Dashboard & Penyiapan Instrumen *(Dikerjakan Paralel Saat Mobile App Dibangun)*

#### Langkah 1: Persiapan Lingkungan Uji Web (15 Menit)

1. Jalankan **Apache & MySQL di Laragon** (wajib menggunakan Apache Laragon, bukan `php -S`, agar aturan pemblokiran eksekusi skrip `.php` pada `uploads/products/.htaccess` ikut teruji secara nyata).
2. Buka phpMyAdmin dan pastikan basis data `danusgo_db` berisi 5 tabel bersih beserta 3 akun *seed* bawaan `danusgo_db.sql` (`uji_penjual1@danusgo.ac.id`, `uji_penjual2@danusgo.ac.id`, dan `uji_pembeli1@danusgo.ac.id` dengan kata sandi uji `Danus#2026`).
3. Buat struktur folder bukti uji di Google Drive tim (`Bukti_Uji_Tahap6/TC-01` s.d. `TC-12`) dengan penamaan berkas konsisten (mis. `TC01_registrasi_sukses.png`, `TC01_db_users_hash.png`).

#### Langkah 2: Eksekusi Uji Autentikasi, Lockout, & Sesi (`TC-01` s.d. `TC-05`)

1. **`TC-01` (`AC-01`, `AC-08`, `SR-07` — *Positive Registrasi & Hashing*):**
   * Buka `register.php`, daftarkan akun penjual baru `uji_penjual_baru@danusgo.ac.id` dengan kata sandi `Danus#2026`.
   * **Bukti yang dipotret:** (1) Banner hijau konfirmasi sukses registrasi di `login.php`; (2) hasil kueri `LEFT(password_hash, 7)` & `LENGTH(password_hash)` di phpMyAdmin yang menunjukkan `role = 'penjual'`, awalan `$2y$10$`, dan panjang `60`.
2. **`TC-02` (`SR-02` — *Boundary Panjang Kata Sandi*):**
   * Pada `register.php`, masukkan kata sandi **7 karakter** (`Danus26`) lalu kirim $\to$ pastikan ditolak. Ubah menjadi **8 karakter** (`Danus#26`) $\to$ pastikan diterima.
   * **Bukti yang dipotret:** Tangkapan layar pesan penolakan validasi kata sandi $< 8$ karakter.
3. **`TC-03` (`AC-02`, `SR-01` — *Negative Akses & Pesan Generik*):**
   * *(a)* Buka jendela *Incognito* (belum login), akses langsung URL `katalog.php` $\to$ pastikan langsung dialihkan (*redirect*) ke `login.php`.
   * *(b)* Login menggunakan akun pembeli `uji_pembeli1@danusgo.ac.id` (`Danus#2026`) $\to$ pastikan ditolak masuk ke Web Dashboard dengan pesan penolakan peran.
   * *(c)* Login menggunakan `uji_penjual1@danusgo.ac.id` dengan sandi salah (`Salah1234`) $\to$ pastikan muncul pesan generik *"Email atau kata sandi salah."*
   * **Bukti yang dipotret:** Tangkapan layar penolakan *(b)* & *(c)*, serta baris `ACCESS_DENIED` dan `LOGIN_FAILED` pada tabel `activity_logs` di phpMyAdmin (pastikan kolom JSON tidak memuat kata sandi).
4. **`TC-04` (`SR-02` — *Boundary Lockout 5x Gagal*):**
   * Pada akun `uji_penjual1@danusgo.ac.id`, masukkan kata sandi salah sampai **5 kali berturut-turut** hingga muncul pesan penguncian sementara 15 menit.
   * Pada **percobaan ke-6**, masukkan kata sandi yang **benar** (`Danus#2026`) $\to$ pastikan **tetap ditolak** selama masa kunci aktif.
   * **Bukti yang dipotret:** (1) Pesan akun dikunci 15 menit di `login.php`; (2) tampilan phpMyAdmin yang memperlihatkan `failed_login_attempts = 5` dan `locked_until` terisi waktu masa depan.
   * *Tips Efisiensi QA:* Setelah bukti `TC-04` selesai dipotret, jalankan kueri `UPDATE users SET failed_login_attempts = 0, locked_until = NULL WHERE email = 'uji_penjual1@danusgo.ac.id';` di phpMyAdmin agar pengujian dapat langsung berlanjut ke `TC-05` tanpa menunggu 15 menit.
5. **`TC-05` (`AC-02`, `SR-02` — *Negative / Boundary Sesi & Anti-Cache*):**
   * Login sebagai `uji_penjual1@danusgo.ac.id`, buka `katalog.php`, klik tombol **Keluar** di sidebar, lalu tekan tombol **Back** pada peramban dan akses `katalog.php` $\to$ pastikan halaman terproteksi tidak terbuka dari *cache* dan langsung kembali ke `login.php`.
   * Untuk bukti *idle timeout* 30 menit, biarkan sesi melewati batas diam $> 30$ menit (atau uji dengan penyesuaian konstanta `DANUS_SESSION_IDLE_TIMEOUT` sementara di lingkungan lokal) hingga dialihkan ke `login.php?timeout=1`.
   * **Bukti yang dipotret:** Tangkapan layar pengalihan kembali / banner sesi kedaluwarsa di `login.php`.

#### Langkah 3: Eksekusi Uji CRUD E-Katalog, Anti-IDOR, & Validasi Input (`TC-06` s.d. `TC-10`)

1. **`TC-06` (`AC-06` — *Positive Empty State*):**
   * Login sebagai `uji_penjual2@danusgo.ac.id` (akun penjual tanpa produk), lalu buka menu **Katalog Produk** (`katalog.php`).
   * **Bukti yang dipotret:** Kartu *empty state* bersih bertuliskan **"Katalog Masih Kosong"** tanpa tombol tambah produk ganda di area konten katalog.
2. **`TC-07` (`AC-03`, `AC-08`, `SR-05`, `SR-06` — *Positive Tambah Produk*):**
   * Login sebagai `uji_penjual1@danusgo.ac.id`, buka menu **Tambah Produk** (`tambah_produk.php`), tambahkan 2 produk contoh (1 produk dipertahankan untuk uji lintas akun `TC-09`, 1 produk lagi digunakan untuk uji ubah & hapus `TC-08`) lengkap dengan foto JPG/PNG $\le 2\text{ MB}$.
   * **Bukti yang dipotret:** Tampilan produk di `katalog.php`, berkas foto bernama acak `prd_*.jpg` di `uploads/products/`, baris data di tabel `products`, dan baris `CREATE_PRODUCT` di `activity_logs`.
3. **`TC-08` (`AC-04`, `AC-05`, `AC-08`, `SR-06` — *Positive Ubah & Hapus Produk*):**
   * Klik **Edit** pada produk uji ke-2 milik `uji_penjual1`, ubah harga (mis. `10000` $\to$ `12000`) dan status (`Ready` $\to$ `PO`), lalu simpan.
   * Klik **Hapus** pada produk tersebut $\to$ pada halaman konfirmasi klik **Batal** terlebih dahulu (pastikan produk tetap utuh), kemudian klik **Hapus** kembali lalu tekan **Ya, Hapus** (pastikan produk terhapus dari katalog dan database).
   * **Bukti yang dipotret:** Tampilan katalog pasca-edit, halaman konfirmasi hapus, serta catatan `UPDATE_PRODUCT` (memuat `old_value` & `new_value`) dan `DELETE_PRODUCT` pada `activity_logs` / `log_aktivitas.php`.
4. **`TC-09` (`SR-03`, `SR-04`, `AR-03` — *Negative IDOR Lintas Penjual*):**
   * Catat `id` produk ke-1 milik `uji_penjual1` (mis. `id=1`), lalu *logout* dan login sebagai **`uji_penjual2@danusgo.ac.id`**.
   * Ketik langsung di bilah alamat peramban: `edit_produk.php?id=1` dan `hapus_produk.php?id=1`.
   * **Bukti yang dipotret:** (1) Halaman penolakan akses (`HTTP 403`: *"Data tidak ditemukan atau Anda tidak memiliki akses"*); (2) tabel `products` di phpMyAdmin yang membuktikan data produk `id=1` milik `uji_penjual1` **tetap utuh tanpa perubahan**; (3) baris `ACCESS_DENIED` pada `activity_logs`.
5. **`TC-10` (`SR-05` — *Negative & Boundary Validasi Input / XSS*):**
   * Login kembali sebagai `uji_penjual1`, buka `tambah_produk.php`, lalu uji tiga skenario:
     * *(a)* Masukkan harga `0` atau `-5000` $\to$ potret pesan penolakan harga tidak valid.
     * *(b)* Unggah berkas `.php` / `.docx` serta gambar berukuran $> 2\text{ MB}$ (mis. $3\text{ MB}$) $\to$ potret pesan penolakan format/ukuran maksimal $2\text{ MB}$.
     * *(c)* Simpan produk uji dengan nama `<script>alert('XSS')</script>` (beserta foto valid) $\to$ pastikan saat `katalog.php` dimuat **tidak muncul kotak dialog alert** dan string tampil sebagai teks biasa berkat `htmlspecialchars()` (potret hasilnya, lalu hapus produk uji XSS tersebut).

#### Langkah 4: Inspeksi Responsivitas `1366 × 768 px` (`TC-11`) & Verifikasi API Tanpa Sesi

1. **`TC-11` (`AC-07` — *Positive Tata Letak Laptop Standar*):**
   * Buka Chrome/Edge DevTools (`F12`) $\to$ aktifkan *Device Toolbar* (`Ctrl + Shift + M`) $\to$ atur resolusi tepat pada **`1366 × 768`**.
   * Potret 3 halaman utama: `login.php`, `dashboard.php`, dan `katalog.php` (pastikan tombol **Edit** dan **Hapus** sejajar horizontal satu baris tanpa terpotong atau turun baris/*wrapping*).
2. **Cicilan Skenario Negatif `TC-12` (Akses API Tanpa Sesi):**
   * Pada jendela *Incognito* tanpa sesi login, buka tab **Network** di DevTools lalu akses `api/rekap_pesanan.php` $\to$ potret status **`401 Unauthorized`** beserta respons JSON `{"status":"error","message":"Autentikasi diperlukan."}`.

#### Langkah 5: Pembaruan Dokumen LK 12.5 MPPL (`WBS 1.2`) & Penyiapan Instrumen UAT/SUS (`Aktivitas G`)

1. **Afdila** memperbarui dokumen **Acceptance Document (`LK 12.5 MPPL` — khusus deliverable `WBS 1.2` Modul Inti Web Dashboard Penjual)** dengan menghapus label `SIMULASI` dan melampirkan bukti tangkapan layar aktual dari Langkah 2–4 karena ke-8 kriteria `AC-01` s.d. `AC-08` seluruhnya berfokus pada modul Web Dashboard.
2. **Dea & Afdila** menyiapkan Google Form **Kuesioner SUS (*System Usability Scale*)** berisi 10 pernyataan baku skala Likert 1–5 (`WP 5.1.1`) serta lembar panduan skenario tugas UAT (`WP 4.1.1`) agar siap dijalankan begitu Mobile App selesai di `Tahap M-6`.

### 12.3 Tahap 6 Gelombang 2 — Uji Integrasi Web–Mobile, UAT Lapangan, & Skor SUS *(Dikerjakan Setelah Mobile App Selesai di `Tahap M-6`)*

#### Langkah 6: Uji Integrasi Nyata Mobile $\leftrightarrow$ Web (`TC-12` Aktual & Security Testing Pembeli `KI P10`)

1. **Alur End-to-End Pesanan COD (`TC-12` Aktual):**
   * Login pada **Mobile App Pembeli** menggunakan `uji_pembeli1@danusgo.ac.id` $\to$ cari produk milik `uji_penjual1` memakai filter lokasi gedung (`R-04`) $\to$ masukkan ke keranjang dan kirim pesanan melalui **Checkout COD** (`R-05`).
   * Buka **Web Dashboard Penjual** sebagai `uji_penjual1`:
     * Potret `dashboard.php` (4 *Stat Cards*, kartu rekap porsi harian bergambar, dan daftar pesanan COD terbaru terbarui akurat) beserta tab **Network DevTools** yang menampilkan `GET api/rekap_pesanan.php` berstatus **`200 OK`**.
     * Buka `pesanan.php`, perbarui status pesanan secara bertahap (`Menunggu` $\to$ `Diproses` $\to$ `Selesai`), lalu potret perubahan status di Web, sinkronisasi status pada layar *Riwayat Pesanan* di Mobile App, serta halaman `log_aktivitas.php` (*read-only* memuat `UPDATE_ORDER_STATUS` tanpa kebocoran kredensial).
2. **Eksekusi Uji Keamanan Sisi Pembeli & Checkout (`TC-04` & `TC-10` pada `LK P10 Keamanan Informasi`):**
   * **`TC-04` KI P10 (`SR-03` — Anti-IDOR Profil Pembeli):** Menggunakan *Bearer Token* milik `uji_pembeli1`, kirim permintaan ke `api/pembeli_profil.php?id={id_pengguna_lain}` via Postman/cURL $\to$ pastikan permintaan lintas ID ditolak atau dikunci hanya pada profil pemilik token aktif (potret bukti request & response).
   * **`TC-10` KI P10 (`SR-08` — Anti-Manipulasi Harga Checkout):** Kirim permintaan `POST api/pesanan_checkout.php` via Postman dengan menyisipkan atribut palsu `"harga": 1000` atau `"total_harga": 1000` untuk produk yang harga resminya `Rp 10.000` dengan `qty: 2` $\to$ pastikan server mengabaikan harga kiriman klien dan tetap menyimpan `total_harga = 20000` di tabel `orders` sesuai harga resmi katalog `products` (potret bukti payload Postman vs baris tabel `orders`).

#### Langkah 7: Pelaksanaan UAT Lapangan (`WP 4.2.1`–`4.3.1`) & Evaluasi Skor SUS (`WP 5.2.1`–`5.2.2`)

1. **Uji Coba Lapangan Terpandu (`Aktivitas H` — Target `Milestone M4`):** Pandu minimal **$\ge 5$ akun penjual aktif** (perwakilan panitia Danus ORMAWA/UKM di Web Dashboard) dan mahasiswa pembeli di Mobile App hingga tercatat minimal **$\ge 30$ transaksi COD nyata** pada basis data `danusgo_db`.
2. **Pengukuran Efisiensi Waktu Charter P4:** Catat waktu rata-rata pencarian produk hingga *checkout* di Mobile App (target $< 1$ menit) serta waktu peninjauan rekapitulasi pesanan harian oleh panitia di Web Dashboard (target $< 5$ menit, efisiensi $\ge 80\%$ dibanding rekap manual $30\text{–}60$ menit).
3. **Ekstraksi Bukti Log Transaksi (`WP 4.2.2`):** **Afdila** mengekspor data tabel `orders` dan `activity_logs` dari phpMyAdmin ke format **CSV / Excel** (dengan penyensoran data sensitif sesuai aturan Bagian 12.1) sebagai lampiran bukti teknis laporan akhir.
4. **Survei & Tabulasi Skor SUS (`Aktivitas I` — Target `Milestone M5`):** Sebarkan Google Form **Kuesioner SUS** kepada responden penjual dan pembeli pasca-UAT, hitung skor akhir menggunakan formula standar SUS (kontribusi item ganjil $= x - 1$, item genap $= 5 - x$, $\text{Skor SUS} = \sum \text{kontribusi} \times 2{,}5$ dengan target kelulusan **$\ge 70\%$** sesuai `R-09`), lalu susun **Laporan Akhir UAT, Security Testing, & Evaluasi UX**.
