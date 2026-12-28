# Kontrak REST API Checkout COD & Riwayat Pesanan Pembeli (Tahap M-2)

| Atribut Dokumen | Keterangan |
| :--- | :--- |
| **Proyek** | **DanusGo** — Platform Sentralisasi Danus Kemahasiswaan (Kelompok 4, D4 TRPL PNC) |
| **Tahap Roadmap** | **Tahap M-2** — *Endpoint Checkout COD Anti-Manipulasi & Riwayat Pesanan* (`PRD v2.2` Bab 11.3 & 11.4) |
| **Branch Git** | `feature/api-pesanan` (dibuat dari `dev` pasca-merge Tahap M-1) |
| **Penyusun Kontrak** | Rifki Pramudya Pangestu *(Project Manager & System Analyst — Kontrak API, Arsitektur Transaksi DB, Otorisasi & Audit)* |
| **Implementor Utama** | Tatag Wildan Baihaqy *(Developer Implementor Tahap M-2 — menggantikan Hazel sesuai pembaruan PRD `v2.2`)* |
| **Acuan WBS & Keamanan** | `WP 1.3.4`, `WP 1.3.5`, `WP 1.4.1`, `R-05`, `R-06`, `R-08`, `R-10`, **`SR-08` (`TC-10` KI P10)**, `SR-04`, `SR-06`, `AR-03`, `DD-02`, `DD-04` |

---

## 1. Tujuan & Cakupan Tahap M-2

Tahap M-2 menghubungkan transaksi keranjang belanja **Mobile App Pembeli** secara langsung ke tabel `orders` dan `order_items` pada basis data terpusat `danusgo_db` sehingga setiap pesanan COD yang dibuat pembeli **langsung tampil secara *real-time*** pada halaman Web Dashboard Penjual (`pesanan.php`, `dashboard.php`, dan `api/rekap_pesanan.php`), serta perubahan status pesanan oleh penjual di Web (`Menunggu` $\to$ `Diproses` $\to$ `Selesai`) **langsung terbaca** oleh pembeli melalui API riwayat pesanan.

> [!NOTE]
> **Tidak Ada Perubahan Skema DDL pada Tahap M-2:**  
> Tabel `orders`, `order_items`, `products`, `users`, `activity_logs`, dan `api_tokens` yang ada di `danusgo_db.sql` sudah 100% mengakomodasi kebutuhan Tahap M-2. Untuk keperluan pengujian Postman lokal jika tabel `products` masih kosong, tersedia fixture opsional idempotent di `docs/testing/seed_produk_uji_m2.sql` (yang sengaja **tidak** mengisi produk ke `uji_penjual2` agar skenario *Empty State* `TC-06` tetap terjaga).

### Berkas yang Dibangun oleh Tatag pada Tahap M-2
1. `api/pesanan_checkout.php` — Endpoint `POST` terproteksi Bearer Token Pembeli untuk membuat pesanan COD baru secara atomik dengan kalkulasi ulang harga resmi dari database (`SR-08` / `TC-10` KI P10) dan pengelompokan otomatis per `seller_id`.
2. `api/pesanan_riwayat.php` — Endpoint `GET` terproteksi Bearer Token Pembeli untuk membaca daftar & detail riwayat pesanan khusus milik pemilik token aktif (`WHERE o.buyer_id = :auth_user_id`, anti-IDOR `SR-04`) beserta kontak WhatsApp penjual untuk koordinasi COD.

---

## 2. Standar Global, Reuse Helper, & Pemetaan Kode HTTP

Seluruh endpoint Tahap M-2 **wajib menggunakan kembali (*reuse*)** helper yang sudah tersedia di repositori:

* `includes/api_token.php`:
  * `danus_api_require_methods(['POST'])` / `danus_api_require_methods(['GET'])`
  * `danus_api_authenticate_buyer($pdo, 'api/pesanan_checkout.php')` *(otomatis memvalidasi Bearer Token SHA-256, masa berlaku, status revoke, mengunci hanya `role === 'pembeli'`, dan memperbarui `last_used_at`)*
  * `danus_api_read_json_body()` & `danus_api_send_json($statusCode, $payload, $extraHeaders)`
* `includes/rekap_helper.php`:
  * Konstanta `DANUS_ORDER_STATUSES` (`['Menunggu', 'Diproses', 'Selesai']`)
  * Fungsi `danus_format_whatsapp_url(string $noWa): string` *(untuk membangun `wa_url` penjual pada response checkout & riwayat pesanan)*
* `includes/audit_logger.php`:
  * `catatLogAktivitas($pdo, ..., $throwOnError = true)` *(saat dipanggil di dalam transaksi PDO atomik)*

### Pemetaan Kode Status HTTP Wajib pada Tahap M-2

| Kode HTTP | Makna pada API Pesanan M-2 | Contoh Kasus |
| :---: | :--- | :--- |
| **`200`** | OK | Berhasil mengambil daftar atau detail riwayat pesanan milik pembeli sendiri (`GET api/pesanan_riwayat.php`) |
| **`201`** | Created | Berhasil membuat pesanan COD baru (`POST api/pesanan_checkout.php`) |
| **`400`** | Bad Request | Body JSON rusak, `titik_cod` kosong / $< 3$ / $> 100$ karakter, `items` kosong / bukan array / $> 50$ item, `product_id` atau `qty` bukan bilangan bulat positif ($1\text{–}999$), atau parameter filter `?status=` / `?order_id=` tidak valid |
| **`401`** | Unauthorized | Header `Authorization: Bearer <token>` kosong, salah format, kedaluwarsa, atau sudah di-*logout* |
| **`403`** | Forbidden | Token milik akun `role: penjual`; percobaan *spoofing* `buyer_id`/`user_id` di checkout; atau percobaan **IDOR** mengakses `?buyer_id=`, `?user_id=`, `?order_id=`, `?id=`, atau `?kode_pesanan=` milik pembeli lain |
| **`404`** | Not Found | Salah satu `product_id` pada `items` checkout tidak ditemukan di tabel `products`; atau `?order_id=` / `?kode_pesanan=` pada riwayat benar-benar tidak ada di tabel `orders` |
| **`405`** | Method Not Allowed | Metode HTTP di luar kontrak (wajib menyertakan header `Allow: POST` atau `Allow: GET`) |
| **`500`** | Internal Server Error | Kegagalan transaksi PDO / database (wajib `rollBack()`, catat detail ke `error_log()`, kirim pesan aman tanpa *stack trace* — `SR-08`) |

---

## 3. Kontrak Detail Endpoint 1: `POST api/pesanan_checkout.php`

* **Traceability:** `WP 1.3.4`, `WP 1.4.1`, `R-05`, `R-10`, **`SR-08` (`TC-10` KI P10)**, `SR-04`, `SR-06`
* **Metode:** `POST` *(metode lain $\to$ `405` + header `Allow: POST`)*
* **Header Wajib:**
  * `Authorization: Bearer <64-char-hex-token>`
  * `Content-Type: application/json`

### 3.1 Format Request Body JSON
```json
{
  "titik_cod": "Gedung TI Lantai 2 - Lobby Utama",
  "items": [
    { "product_id": 1, "qty": 2 },
    { "product_id": 2, "qty": 1 }
  ]
}
```

> [!IMPORTANT]
> **Aturan Emas `SR-08` (`TC-10` Praktikum 10 Keamanan Informasi — Anti-Manipulasi Harga & Status):**  
> Apabila klien (atau penguji *Security Testing* via Postman) menyisipkan field tambahan seperti `"harga": 100`, `"harga_satuan": 100`, `"subtotal": 100`, `"total_harga": 100`, `"seller_id": 99`, `"metode_bayar": "TRANSFER"`, atau `"status_pesanan": "Selesai"`, server **DILARANG mengembalikan `400`** dan **DILARANG mempercayai nilai tersebut**.  
> Server **wajib mengabaikan seluruh field palsu tersebut**, mengambil `harga` dan `seller_id` asli dari tabel `products` di database, mengunci `metode_bayar = 'COD'` serta `status_pesanan = 'Menunggu'`, menghitung ulang `subtotal = products.harga * qty` dan `total_harga` di server, lalu tetap menyimpan pesanan dengan harga resmi katalog (`201 Created`).

### 3.2 Urutan Validasi & Aturan Keamanan Server

1. **Autentikasi Pembeli:**
   ```php
   $auth = danus_api_authenticate_buyer($pdo, 'api/pesanan_checkout.php');
   $buyerId = $auth['user']['id'];
   ```
2. **Proteksi Anti-Spoofing Identitas Pembeli (`403 Forbidden`):**
   * Periksa apakah `$body` memuat kunci `buyer_id` atau `user_id`. Jika ada dan nilainya tidak valid atau `(int) $val !== $buyerId`, catat `ACCESS_DENIED` (`target_table: 'orders'`, `reason: 'idor_attempt'`, `requested_buyer_id`) ke `activity_logs` dan tolak dengan **`403 Forbidden`** (`"Akses ditolak. Anda tidak dapat membuat pesanan atas nama pengguna lain."`).
3. **Validasi Input `titik_cod` dan `items` (`400 Bad Request`):**
   * `titik_cod`: wajib string, `trim()`, panjang antara **`3` sampai `100` karakter** (`mb_strlen`). Jika gagal $\to$ `$fieldErrors['titik_cod'] = 'Titik temu COD wajib diisi antara 3 sampai 100 karakter.';`.
   * `items`: wajib berupa array (`is_array`), tidak boleh kosong (`count >= 1`), dan maksimal **`50` baris item** per permintaan checkout. Jika gagal $\to$ `$fieldErrors['items'] = 'Daftar item pesanan wajib berisi minimal 1 produk (maksimal 50 item).';`.
   * Iterasi setiap elemen di `items`:
     * Pastikan elemen berupa array asosiatif.
     * `product_id`: wajib bilangan bulat positif (`> 0` via `FILTER_VALIDATE_INT`, tolak boolean/float/string non-angka).
     * `qty`: wajib bilangan bulat antara **`1` sampai `999`** (`FILTER_VALIDATE_INT`).
     * Jika ada item tidak valid, isi `$fieldErrors['items']` (atau `$fieldErrors["items.{$idx}"]`) lalu kembalikan `400 Bad Request` dengan objek `errors`.
4. **Normalisasi / Penggabungan Duplikat `product_id` dalam Satu Keranjang:**
   * Jika pembeli mengirim `product_id` yang sama lebih dari sekali dalam array `items` (mis. `[{product_id: 5, qty: 2}, {product_id: 5, qty: 1}]`), gabungkan menjadi satu entri teragregasi (`$mergedQty[5] = 3`) sambil tetap memastikan hasil penjumlahan `qty <= 999` (jika $> 999$ $\to$ `400 Bad Request`).
5. **Pengambilan Data Resmi Produk & Penjual dari Database (`SR-08`):**
   * Ambil seluruh `product_id` unik dalam **1 kueri PDO Prepared Statement**:
     ```sql
     SELECT
         p.id,
         p.seller_id,
         p.nama_produk,
         p.kategori,
         p.harga,
         p.foto_path,
         p.status_ketersediaan,
         COALESCE(u.nama_organisasi, 'ORMAWA / UKM') AS nama_organisasi_penjual,
         u.nama_lengkap AS nama_penjual,
         u.no_wa AS no_wa_penjual
     FROM products p
     INNER JOIN users u ON u.id = p.seller_id AND u.role = 'penjual'
     WHERE p.id IN (?, ?, ...)
     ```
   * Jika ada `product_id` yang diminta tetapi **tidak ditemukan** pada hasil kueri tersebut, kembalikan **`404 Not Found`** (`"Produk dengan ID {id} tidak ditemukan atau sudah tidak tersedia."`) dan batalkan seluruh proses tanpa menyimpan data apa pun.
6. **Kalkulasi Harga Server & Pengelompokan Otomatis per `seller_id`:**
   * Untuk setiap produk resmi dari DB:
     * `$hargaSatuan = (int) $product['harga'];` *(murni dari DB!)*
     * `$subtotal = $hargaSatuan * $qty;`
   * Kelompokkan item berdasarkan `$sellerId = (int) $product['seller_id']` (pertahankan urutan kemunculan pertama di keranjang). Untuk tiap `$sellerId`, jumlahkan seluruh `$subtotal` itemnya menjadi `$orderTotalHarga`.
   * Pastikan `$orderTotalHarga > 0` dan `<= 2000000000` (batas aman integer 32-bit/MySQL `INT UNSIGNED`).
7. **Format Generator `kode_pesanan` Unik (`VARCHAR(30) UNIQUE`):**
   * Gunakan format standar **19 karakter** (ramah tampilan font `DM Mono` di `pesanan.php` & Mobile App):
     ```
     DNG-YYYYMMDD-XXXXXX
     ```
     Contoh: `DNG-20261228-4F9A2C` (`'DNG-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)))`).
   * Sebelum `INSERT`, cek keunikan terhadap `SELECT id FROM orders WHERE kode_pesanan = :kode LIMIT 1` (dengan *retry loop* hingga 5 kali) agar bebas benturan `uq_orders_kode`.
8. **Transaksi PDO Atomik & Audit Logging (`CREATE_ORDER`):**
   * Bungkus seluruh pembuatan pesanan dalam **satu** `$pdo->beginTransaction()`:
     1. Untuk setiap grup `$sellerId`:
        * `INSERT INTO orders (kode_pesanan, buyer_id, seller_id, total_harga, metode_bayar, titik_cod, status_pesanan) VALUES (:kode_pesanan, :buyer_id, :seller_id, :total_harga, 'COD', :titik_cod, 'Menunggu')`
        * Ambil `$orderId = (int) $pdo->lastInsertId();`
        * Untuk setiap item di grup `$sellerId`:
          * `INSERT INTO order_items (order_id, product_id, qty, harga_satuan, subtotal) VALUES (:order_id, :product_id, :qty, :harga_satuan, :subtotal)`
        * Panggil `catatLogAktivitas()` dengan **`$throwOnError = true`**:
          * `user_id`: `$buyerId`
          * `user_role`: `'pembeli'`
          * `action_type`: `'CREATE_ORDER'`
          * `target_table`: `'orders'`
          * `target_id`: `$orderId`
          * `old_value`: `null`
          * `new_value`:
            ```php
            [
                'kode_pesanan'   => $kodePesanan,
                'seller_id'      => $sellerId,
                'total_harga'    => $orderTotalHarga,
                'jumlah_item'    => count($groupItems),
                'total_porsi'    => $groupTotalQty,
                'metode_bayar'   => 'COD',
                'titik_cod'      => $titikCod,
                'status_pesanan' => 'Menunggu',
            ]
            ```
          * `result_status`: `'ALLOWED'`
     2. Jalankan `$pdo->commit();`.
     3. Jika terjadi `PDOException` atau kegagalan apa pun, jalankan `if ($pdo->inTransaction()) { $pdo->rollBack(); }`, catat ke `error_log()`, dan kirim `500`.

### 3.3 Format Response Sukses `201 Created`
```json
{
  "status": "success",
  "message": "Pesanan COD berhasil dibuat.",
  "data": {
    "summary": {
      "jumlah_pesanan": 1,
      "total_item": 2,
      "total_porsi": 3,
      "grand_total_harga": 20000,
      "metode_bayar": "COD",
      "titik_cod": "Gedung TI Lantai 2 - Lobby Utama"
    },
    "orders": [
      {
        "id": 10,
        "kode_pesanan": "DNG-20261228-4F9A2C",
        "buyer_id": 3,
        "seller": {
          "id": 1,
          "nama_organisasi": "HMTI Politeknik Negeri Cilacap",
          "nama_lengkap": "Uji Penjual 1",
          "no_wa": "081234560001",
          "wa_url": "https://wa.me/6281234560001"
        },
        "total_harga": 20000,
        "metode_bayar": "COD",
        "titik_cod": "Gedung TI Lantai 2 - Lobby Utama",
        "status_pesanan": "Menunggu",
        "created_at": "2026-12-28 21:30:00",
        "items": [
          {
            "product_id": 1,
            "nama_produk": "Risol Mayo Lumer M2",
            "kategori": "Camilan",
            "foto_path": "uploads/products/sample_risol.jpg",
            "status_ketersediaan": "Ready",
            "qty": 2,
            "harga_satuan": 5000,
            "subtotal": 10000
          },
          {
            "product_id": 2,
            "nama_produk": "Es Kopi Susu Danus M2",
            "kategori": "Minuman",
            "foto_path": "uploads/products/sample_kopi.jpg",
            "status_ketersediaan": "Ready",
            "qty": 1,
            "harga_satuan": 10000,
            "subtotal": 10000
          }
        ]
      }
    ]
  }
}
```
*(Catatan: Ambil nilai `created_at` aktual baris `orders` dari database atau `date('Y-m-d H:i:s')` server; pastikan tidak ada data sensitif penjual seperti `email`, `password_hash`, `failed_login_attempts`, atau `locked_until`).*

---

## 4. Kontrak Detail Endpoint 2: `GET api/pesanan_riwayat.php`

* **Traceability:** `WP 1.3.5`, `R-06`, `R-08`, `SR-04`, `AR-03`, `DD-02`, `DD-04`
* **Metode:** `GET` *(metode lain $\to$ `405` + header `Allow: GET`)*
* **Header Wajib:** `Authorization: Bearer <64-char-hex-token>`

### 4.1 Parameter Query URL Opsional (`$_GET`)

| Parameter | Tipe | Aturan Validasi & Perilaku |
| :--- | :--- | :--- |
| `status` | `string` (opsional) | Filter `status_pesanan`. Hanya boleh kosong atau salah satu dari `'Menunggu'`, `'Diproses'`, `'Selesai'` (`DANUS_ORDER_STATUSES`). Nilai lain $\to$ **`400 Bad Request`** (`"Parameter status hanya boleh Menunggu, Diproses, atau Selesai."`). |
| `order_id` *(atau alias `id`)* | `int` (opsional) | Filter 1 pesanan spesifik berdasarkan `orders.id`. Wajib bilangan bulat positif (`> 0`); jika bukan integer positif $\to$ **`400 Bad Request`**. Jika ID ada di DB tetapi milik pembeli lain $\to$ **`403 Forbidden` (Anti-IDOR)**! Jika tidak ada di DB sama sekali $\to$ **`404 Not Found`**. |
| `kode_pesanan` | `string` (opsional) | Filter 1 pesanan spesifik berdasarkan `orders.kode_pesanan` (maks. 30 karakter). Jika kode ada di DB tetapi milik pembeli lain $\to$ **`403 Forbidden` (Anti-IDOR)**! Jika tidak ada di DB $\to$ **`404 Not Found`**. |

### 4.2 Aturan Keras Anti-IDOR (`SR-04`)

1. **Penolakan Parameter `?buyer_id=` / `?user_id=` Lintas Akun:**
   * Jika query URL menyertakan `buyer_id` atau `user_id` yang tidak valid atau `(int) $val !== $buyerId`, langsung catat `ACCESS_DENIED` (`target_table: 'orders'`, `reason: 'idor_attempt'`, `requested_buyer_id`) ke `activity_logs` dan kembalikan **`403 Forbidden`** (`"Akses ditolak. Anda hanya diizinkan melihat riwayat pesanan milik akun Anda sendiri."`).
2. **Penolakan Akses Detail Pesanan Milik Pembeli Lain (`?order_id=` / `?id=` / `?kode_pesanan=`):**
   * Apabila klien meminta `?order_id=12` (atau `?id=12` / `?kode_pesanan=DNG-...`), periksa baris `orders` tersebut terlebih dahulu:
     * Jika baris **ditemukan** di tabel `orders` tetapi `(int) $row['buyer_id'] !== $buyerId`:
       * Catat `ACCESS_DENIED` ke `activity_logs` (`user_id: $buyerId`, `user_role: 'pembeli'`, `target_table: 'orders'`, `target_id: (int) $row['id']`, `new_value: ['endpoint' => 'api/pesanan_riwayat.php', 'reason' => 'idor_order_access']`, `result_status: 'DENIED'`).
       * Kembalikan **`403 Forbidden`** (`"Akses ditolak. Anda tidak memiliki izin untuk melihat pesanan pengguna lain."`).
     * Jika baris **tidak ditemukan** sama sekali di tabel `orders`:
       * Kembalikan **`404 Not Found`** (`"Data pesanan tidak ditemukan."`).
3. **Klausa Wajib Kueri Utama:**
   * Seluruh kueri pengambilan daftar riwayat pesanan dan penghitung status **wajib** memuat klausa `WHERE o.buyer_id = :buyer_id` dengan `:buyer_id => $auth['user']['id']`.
4. **Pola Pengambilan Item Anti-N+1:**
   * Ambil daftar `orders` terlebih dahulu (`ORDER BY o.created_at DESC, o.id DESC`), lalu ambil seluruh `order_items` (`INNER JOIN products p ON p.id = oi.product_id`) dalam **1 kueri batch** `WHERE oi.order_id IN (?, ?, ...) ORDER BY oi.id ASC` (sama seperti pola di `pesanan.php`).

### 4.3 Format Response Sukses `200 OK`
```json
{
  "status": "success",
  "data": {
    "counts": {
      "semua": 2,
      "menunggu": 1,
      "diproses": 1,
      "selesai": 0
    },
    "filters": {
      "status": null,
      "order_id": null,
      "kode_pesanan": null
    },
    "total": 2,
    "orders": [
      {
        "id": 10,
        "kode_pesanan": "DNG-20261228-4F9A2C",
        "buyer_id": 3,
        "seller": {
          "id": 1,
          "nama_organisasi": "HMTI Politeknik Negeri Cilacap",
          "nama_lengkap": "Uji Penjual 1",
          "no_wa": "081234560001",
          "wa_url": "https://wa.me/6281234560001"
        },
        "total_harga": 20000,
        "metode_bayar": "COD",
        "titik_cod": "Gedung TI Lantai 2 - Lobby Utama",
        "status_pesanan": "Menunggu",
        "jumlah_item": 2,
        "total_porsi": 3,
        "created_at": "2026-12-28 21:30:00",
        "items": [
          {
            "id": 18,
            "product_id": 1,
            "nama_produk": "Risol Mayo Lumer M2",
            "kategori": "Camilan",
            "foto_path": "uploads/products/sample_risol.jpg",
            "qty": 2,
            "harga_satuan": 5000,
            "subtotal": 10000
          },
          {
            "id": 19,
            "product_id": 2,
            "nama_produk": "Es Kopi Susu Danus M2",
            "kategori": "Minuman",
            "foto_path": "uploads/products/sample_kopi.jpg",
            "qty": 1,
            "harga_satuan": 10000,
            "subtotal": 10000
          }
        ]
      }
    ]
  }
}
```
*(Catatan: Objek `counts` selalu menghitung total pesanan milik `$buyerId` per status — `semua`, `menunggu`, `diproses`, `selesai` — tidak terpengaruh filter `?status=`, sehingga tab lencana status di Mobile App tetap menampilkan angka yang akurat seperti pada tab filter di `pesanan.php`).*

---

## 5. Matriks Audit Logging (`activity_logs`) & Sinkronisasi Web Dashboard

### 5.1 Matriks Pencatatan `activity_logs` Tahap M-2

| Kejadian di API Pesanan | `action_type` | `user_role` | `target_table` | `target_id` | `result_status` | Data yang Dicatat (`new_value`) |
| :--- | :--- | :--- | :--- | :--- | :---: | :--- |
| Checkout pesanan COD berhasil (dicatat 1 baris log per pesanan `orders` di dalam transaksi PDO, `$throwOnError = true`) | `CREATE_ORDER` | `pembeli` | `orders` | `$orderId` | `ALLOWED` | `kode_pesanan`, `seller_id`, `total_harga`, `jumlah_item`, `total_porsi`, `metode_bayar: "COD"`, `titik_cod`, `status_pesanan: "Menunggu"` |
| Akun `penjual` mencoba memanggil `pesanan_checkout.php` / `pesanan_riwayat.php` | `ACCESS_DENIED` | `penjual` | `users` | `$userId` | `DENIED` | Ditangani otomatis oleh `danus_api_authenticate_buyer()` (`reason: "role_not_pembeli"`) |
| Percobaan *spoofing* `buyer_id`/`user_id` di checkout atau `?buyer_id=` di riwayat | `ACCESS_DENIED` | `pembeli` | `orders` | `null` | `DENIED` | `endpoint`, `reason: "idor_attempt"`, `requested_buyer_id` |
| Percobaan IDOR mengakses `?order_id=` / `?id=` / `?kode_pesanan=` milik pembeli lain | `ACCESS_DENIED` | `pembeli` | `orders` | `$targetOrderId` | `DENIED` | `endpoint: "api/pesanan_riwayat.php"`, `reason: "idor_order_access"` |

### 5.2 Jaminan Sinkronisasi dengan Web Dashboard Penjual (`pesanan.php` & `dashboard.php`)

Karena `api/pesanan_checkout.php` menulis langsung ke tabel `orders` dan `order_items` dengan `seller_id = products.seller_id`, `status_pesanan = 'Menunggu'`, dan `created_at = CURRENT_TIMESTAMP`, maka tanpa perlu mengubah satu baris pun kode Web Dashboard:
1. **`pesanan.php`:** Pesanan baru otomatis muncul di daftar **Pesanan Masuk COD** milik penjual terkait beserta lencana kuning `Menunggu`, rincian item, titik COD, dan tombol WhatsApp pembeli. Saat penjual mengubah status ke `Diproses` atau `Selesai`, `GET api/pesanan_riwayat.php` langsung mengembalikan `status_pesanan` terbaru tersebut.
2. **`dashboard.php` & `api/rekap_pesanan.php`:** Keempat *Stat Cards* (`Omzet COD Hari Ini`, `Pesanan Hari Ini`, `Perlu Disiapkan / Menunggu`), kartu visual **Rekap Porsi Terjual Hari Ini** (`GROUP BY product_id`), serta **5 Pesanan COD Terbaru** otomatis terakumulasi secara instan.

---

## 6. Rencana Uji Kontrak Postman & Security Code Review Gate (16 Skenario)

Rifki telah menyiapkan fixture produk uji idempotent di `docs/testing/seed_produk_uji_m2.sql` dan koleksi uji otomatis di `docs/testing/DanusGo_M2_API_Pesanan.postman_collection.json`:

| ID Uji | Endpoint & Metode | Skenario Uji | Target HTTP | Kriteria Lulus |
| :---: | :--- | :--- | :---: | :--- |
| **M2-01** | `GET /produk.php` | Ambil produk katalog aktif lintas penjual (auto-discovery ID & harga resmi) | `200` | Minimal 2 produk dari 2 penjual ditemukan; variabel `prod1_*` & `other_seller_prod_*` tersimpan |
| **M2-02** | `POST /pembeli_login.php` & `/pembeli_register.php` | Siapkan Bearer Token Pembeli 1 (`uji_pembeli1`) & Pembeli 2 baru (untuk uji IDOR) | `200` / `201` | `buyer1_token`, `buyer1_id`, `buyer2_token`, `buyer2_id` siap digunakan |
| **M2-03** | `POST /pesanan_checkout.php` | Checkout tanpa Bearer Token | `401` | Ditolak `"Token autentikasi tidak valid atau telah berakhir."` |
| **M2-04** | `POST /pesanan_checkout.php` | Checkout valid 1 penjual + penggabungan `product_id` duplikat dalam 1 request | `201` | `kode_pesanan` `^DNG-\d{8}-[A-F0-9]{6}$`, item duplikat tergabung rapi, `total_harga` akurat, tercatat `CREATE_ORDER` |
| **M2-05** | `POST /pesanan_checkout.php` | **Uji `SR-08` (`TC-10` KI P10):** Injeksi `"harga": 100`, `"total_harga": 100`, `"status_pesanan": "Selesai"` pada `qty: 2` | `201` | Harga palsu & status palsu diabaikan; `total_harga === prod1_harga * 2` dan `status_pesanan === "Menunggu"` |
| **M2-06** | `POST /pesanan_checkout.php` | Checkout keranjang lintas 2 penjual (*Multi-Seller Split*) | `201` | Otomatis memecah jadi 2 pesanan (`orders.length === 2`) dengan `kode_pesanan` unik per penjual dalam 1 transaksi |
| **M2-07** | `POST /pesanan_checkout.php` | Validasi boundary gagal (`titik_cod` 2 huruf, `qty: 0`, `items` tidak valid) | `400` | Ditolak dengan objek `errors`, tidak ada baris masuk ke `orders` |
| **M2-08** | `POST /pesanan_checkout.php` | Produk tidak terdaftar (`product_id: 999999`) dicampur produk valid | `404` | Ditolak seluruhnya (*Fail Secure*), 0 pesanan parsial tersimpan |
| **M2-09** | `POST /pesanan_checkout.php` | Percobaan *spoofing* `"buyer_id": 1` di body JSON | `403` | Ditolak + tercatat `ACCESS_DENIED` (`idor_attempt`) |
| **M2-10** | `GET /pesanan_checkout.php` | Metode HTTP salah pada endpoint checkout | `405` | Mengembalikan `405` + header `Allow: POST` |
| **M2-11** | `GET /pesanan_riwayat.php` | Akses riwayat pesanan tanpa Bearer Token | `401` | Ditolak `401 Unauthorized` |
| **M2-12** | `GET /pesanan_riwayat.php` | Baca daftar riwayat pesanan milik Pembeli 1 | `200` | Memuat `counts`, daftar `orders`, rincian `items`, `seller.wa_url`, hanya `buyer_id === buyer1_id`, tanpa `password_hash` |
| **M2-13** | `GET /pesanan_riwayat.php?status=...` | Filter `?status=Menunggu` (`200`) & `?status=BatalPalsu` (`400`) | `200` & `400` | Filter valid mengembalikan hanya pesanan `Menunggu`; status di luar ENUM ditolak `400` |
| **M2-14** | `GET /pesanan_riwayat.php?order_id=...` | **Uji Anti-IDOR `SR-04`:** Pembeli 2 mengakses `?order_id={milik_pembeli_1}` & `?buyer_id={id_pembeli_1}` | `403` | Keduanya wajib ditolak `403 Forbidden` + tercatat `ACCESS_DENIED` di `activity_logs` |
| **M2-15** | `GET /pesanan_riwayat.php?order_id=999999` | Detail pesanan yang benar-benar tidak ada di DB | `404` | Mengembalikan `404 Not Found` |
| **M2-16** | `POST /pesanan_riwayat.php` | Metode HTTP salah pada endpoint riwayat | `405` | Mengembalikan `405` + header `Allow: GET` |

### Checklist Security Code Review Gate (Sebelum Merge `feature/api-pesanan` $\to$ `dev`)
- [ ] 100% kueri SQL memakai **PDO Prepared Statement** (`$pdo->prepare()` + `execute()`).
- [ ] **Kalkulasi harga 100% di sisi server (`SR-08` / `TC-10` KI P10):** `harga_satuan` selalu diambil dari `products.harga`, bukan dari payload request klien.
- [ ] **Transaksi PDO atomik:** `orders`, `order_items`, dan `catatLogAktivitas(..., 'CREATE_ORDER', ..., true)` berada dalam satu `beginTransaction()` / `commit()` dengan `rollBack()` saat gagal.
- [ ] **Anti-IDOR ketat (`SR-04`):** `buyer_id` selalu berasal dari `$auth['user']['id']`; percobaan akses `?order_id=` / `?id=` / `?kode_pesanan=` / `?buyer_id=` milik pengguna lain ditolak `403` + `ACCESS_DENIED`.
- [ ] **Sinkronisasi Web Dashboard terverifikasi:** Pesanan hasil checkout API tampil akurat di `pesanan.php`, `dashboard.php`, dan `api/rekap_pesanan.php`.
- [ ] Seluruh 16 skenario koleksi Postman `DanusGo_M2_API_Pesanan.postman_collection.json` berstatus **PASS**.

---

## 7. Panduan Langkah-Langkah Pengerjaan untuk Tatag (Implementor Tahap M-2)

1. **Sinkronisasi Branch Ruang Kerja M-2:**
   ```powershell
   git fetch origin
   git checkout feature/api-pesanan
   git pull origin feature/api-pesanan
   ```
2. **Siapkan Tabel Token & Data Produk Uji di Laragon Lokal:**
   * Pastikan `docs/migrations/001_add_api_tokens.sql` sudah pernah dijalankan di `danusgo_db`.
   * Jalankan `docs/testing/seed_produk_uji_m2.sql` di tab **SQL** phpMyAdmin agar tersedia produk uji lintas penjual untuk koleksi Postman M-2 (skrip ini aman/idempotent dan tidak menyentuh `uji_penjual2`).
3. **Bangun `api/pesanan_checkout.php` mengikuti Kontrak Bagian 3:**
   * Gunakan `includes/api_token.php` dan `includes/rekap_helper.php`.
   * Pastikan penggabungan duplikat `product_id`, pengelompokan otomatis per `seller_id`, pembuatan `kode_pesanan` `DNG-YYYYMMDD-XXXXXX`, perhitungan ulang `products.harga` (`SR-08`), dan transaksi PDO atomik + `CREATE_ORDER` (`$throwOnError = true`).
4. **Bangun `api/pesanan_riwayat.php` mengikuti Kontrak Bagian 4:**
   * Terapkan pemeriksaan Anti-IDOR terlebih dahulu (`?buyer_id=`, `?user_id=`, `?order_id=`, `?id=`, `?kode_pesanan=`), hitung `counts` per status untuk `$buyerId`, ambil daftar `orders` + `order_items` secara batch (anti-N+1), dan sertakan `seller.wa_url` melalui `danus_format_whatsapp_url()`.
5. **Uji Mandiri di Postman & Push:**
   * Impor `docs/testing/DanusGo_M2_API_Pesanan.postman_collection.json` ke Postman, jalankan **Run Collection** hingga ke-16 skenario hijau (**PASS**), cek pesanan masuk di halaman Web `pesanan.php` & `dashboard.php`, lalu *push* ke branch `feature/api-pesanan` untuk fase verifikasi penutup oleh **Rifki**.
