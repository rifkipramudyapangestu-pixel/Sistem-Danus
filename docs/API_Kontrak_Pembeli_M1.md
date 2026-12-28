# Kontrak REST API Pembeli, Desain Otorisasi, & Audit Logging (Tahap M-1)

| Atribut Dokumen | Keterangan |
| :--- | :--- |
| **Proyek** | **DanusGo** — Platform Sentralisasi Danus Kemahasiswaan (Kelompok 4, D4 TRPL PNC) |
| **Tahap Roadmap** | **Tahap M-1** — *Backend REST API Pembeli & Manajemen Token* (`PRD v2.2` Bab 11.3 & 11.4) |
| **Branch Git** | `feature/api-pembeli` (dibuat dari `dev`) |
| **Penyusun Kontrak** | Rifki Pramudya Pangestu *(Project Manager & System Analyst — Arsitektur DB, Kontrak API, Desain Otorisasi & Audit)* |
| **Implementor Utama** | Hazel Ransy Krishna *(Backend Developer & Mobile App Developer)* |
| **Acuan WBS & Keamanan** | `WP 1.4.1`, `WP 1.3.2`, `R-01`, `DD-06`, `SR-01`, `SR-02`, `SR-03`, `SR-06`, `SR-07`, `AR-03`, `BARU-1`, `BARU-2` |

---

## 1. Arsitektur Basis Data Token Sesi API (`api_tokens`)

Untuk memenuhi prinsip *Security by Design* (`DD-06`, `BARU-1`, `BARU-2`), Bearer Token Mobile App **tidak boleh** disimpan dalam bentuk *plaintext* di database, wajib memiliki batas masa berlaku (`expires_at`), dan wajib dapat dicabut secara instan di server saat pengguna melakukan *logout* atau mengganti kata sandi.

### 1.1 Skema Tabel `api_tokens` (Sudah Ditambahkan di `danusgo_db.sql` & `docs/migrations/001_add_api_tokens.sql`)

| Kolom | Tipe Data | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PRIMARY KEY, AUTO_INCREMENT` | ID unik baris token |
| `user_id` | `INT UNSIGNED` | `NOT NULL, FK -> users(id) ON DELETE CASCADE` | Pemilik token aktif |
| `token_hash` | `CHAR(64)` | `NOT NULL, UNIQUE` | Digest `hash('sha256', $rawToken)` — token asli **tidak pernah disimpan** di DB |
| `device_name` | `VARCHAR(100)` | `NULL` | Nama perangkat opsional (mis. `"Android Emulator"`, `"Postman"`) untuk audit |
| `expires_at` | `DATETIME` | `NOT NULL` | Batas waktu kedaluwarsa token (default **+7 hari** / `604800` detik) |
| `last_used_at` | `DATETIME` | `NULL` | Timestamp terakhir kali token digunakan pada endpoint terproteksi |
| `revoked_at` | `DATETIME` | `NULL` | Diisi `NOW()` saat *logout* atau pencabutan sesi (`NULL` = belum dicabut) |
| `created_at` | `TIMESTAMP` | `DEFAULT CURRENT_TIMESTAMP` | Waktu penerbitan token |

**Indeks:** `uq_api_tokens_hash (token_hash)`, `idx_api_tokens_user (user_id)`, `idx_api_tokens_active (user_id, revoked_at, expires_at)`, `idx_api_tokens_expires (expires_at)`.

### 1.2 Cara Menerapkan Migrasi bagi Anggota Tim
* **Database baru (belum ada `danusgo_db`):** Impor ulang berkas root `danusgo_db.sql` via phpMyAdmin.
* **Database lokal yang sudah ada (tanpa menghapus data uji):** Jalankan berkas idempotent `docs/migrations/001_add_api_tokens.sql` via tab SQL di phpMyAdmin atau MySQL CLI.

---

## 2. Standar Global REST API Pembeli

Agar konsisten dengan endpoint existing (`api/produk.php` dan `api/rekap_pesanan.php`), seluruh endpoint pada Tahap M-1 **wajib** mengikuti standar berikut:

### 2.1 Base URL & Header Wajib
* **Base URL Lokal:** `http://localhost/Sistem-Danus/api/` (atau `http://sistem-danus.test/api/`)
* **Header Request (POST):**
  * `Content-Type: application/json` (endpoint juga disarankan tetap aman bila payload JSON kosong/tidak valid $\to$ kembalikan `400 Bad Request`)
  * `Authorization: Bearer <64-char-hex-token>` *(wajib untuk endpoint terproteksi)*
* **Header Response Wajib pada Semua Endpoint M-1:**
  ```php
  header('Content-Type: application/json; charset=utf-8');
  header('X-Content-Type-Options: nosniff');
  header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
  header('Pragma: no-cache');
  ```

### 2.2 Format Envelope JSON Standar
* **Sukses (`200 OK` / `201 Created`):**
  ```json
  {
    "status": "success",
    "message": "Pesan ringkas yang ramah pengguna.",
    "data": {}
  }
  ```
* **Gagal Validasi Input (`400 Bad Request`):**
  ```json
  {
    "status": "error",
    "message": "Data yang dikirim tidak valid.",
    "errors": {
      "password": "Kata sandi minimal harus 8 karakter."
    }
  }
  ```
* **Gagal Umum / Keamanan (`401`, `403`, `405`, `409`, `429`, `500`):**
  ```json
  {
    "status": "error",
    "message": "Pesan galat aman tanpa membocorkan detail SQL/stack trace."
  }
  ```

### 2.3 Pemetaan Kode Status HTTP Wajib

| Kode HTTP | Makna pada API Pembeli | Contoh Kasus |
| :---: | :--- | :--- |
| **`200`** | OK | Login sukses, logout sukses, baca/ubah profil sukses |
| **`201`** | Created | Registrasi akun pembeli baru berhasil dibuat |
| **`400`** | Bad Request | JSON rusak, field wajib kosong, email tidak valid, sandi $< 8$ karakter, `no_wa` bukan 10–15 digit, sandi lama salah saat ubah sandi |
| **`401`** | Unauthorized | Email/sandi salah (pesan generik), Header `Authorization` kosong/salah format, token tidak ditemukan, token kedaluwarsa, atau token sudah dicabut (*logout*) |
| **`403`** | Forbidden | Akun ber-`role: penjual` mencoba login/akses API pembeli; atau percobaan **IDOR** mengakses/mengubah profil dengan `?id=` / `user_id` milik akun lain |
| **`405`** | Method Not Allowed | Memanggil endpoint dengan metode HTTP di luar kontrak (wajib kirim header `Allow: ...`) |
| **`409`** | Conflict | Registrasi menggunakan email yang sudah terdaftar di tabel `users` |
| **`429`** | Too Many Requests | Akun sedang terkunci 15 menit akibat 5x gagal login beruntun (*lockout* `SR-02`, sertakan `retry_after_seconds` dan header `Retry-After`) |
| **`500`** | Internal Server Error | Kegagalan tak terduga server/PDO (detail hanya dicatat ke `error_log()`, tidak dikirim ke klien — `SR-08`) |

---

## 3. Spesifikasi Teknis Helper Token (`includes/api_token.php`)

Berkas ini diimplementasikan oleh **Hazel** berdasarkan desain kontrak berikut (`DD-06`, `BARU-1`, `BARU-2`):

### 3.1 Konstanta & Prinsip Kriptografi
* `const DANUS_API_TOKEN_TTL_SECONDS = 604800;` *(7 hari / 168 jam)*
* **Generasi Token Mentah:** `$rawToken = bin2hex(random_bytes(32));` *(64 karakter heksadesimal, entropi 256-bit)*
* **Hashing di Server:** `$tokenHash = hash('sha256', $rawToken);` *(disimpan ke `api_tokens.token_hash`)*
* **Validasi Format Sebelum Query:** Tolak langsung (`401`) jika token bukan 64 karakter hex (`preg_match('/^[a-f0-9]{64}$/i', $rawToken) !== 1`).
* **Ekstraksi Header di Apache/Laragon:** Wajib mengecek berurutan:
  1. `$_SERVER['HTTP_AUTHORIZATION']`
  2. `$_SERVER['REDIRECT_HTTP_AUTHORIZATION']`
  3. `apache_request_headers()` / `getallheaders()` (pencarian *case-insensitive* pada kunci `Authorization`)
  4. Pastikan diawali `Bearer ` (*case-insensitive*) lalu `trim()` nilai token.

### 3.2 Kontrak Fungsi Wajib di `includes/api_token.php`

| Nama Fungsi | Signature & Return | Aturan Perilaku Wajib |
| :--- | :--- | :--- |
| `danus_api_send_json` | `(int $statusCode, array $payload, array $extraHeaders = []): never` | Set `http_response_code`, header keamanan & anti-cache, kirim `json_encode($payload, JSON_UNESCAPED_UNICODE)`, lalu `exit`. |
| `danus_api_require_methods` | `(array $allowedMethods): string` | Cek `$_SERVER['REQUEST_METHOD']`. Jika tidak cocok, kirim `405` + header `Allow: ...`. Mengembalikan metode aktif. |
| `danus_api_read_json_body` | `(): array` | Baca `php://input`. Jika kosong kembalikan `[]`; jika tidak valid JSON (bukan array), langsung kembalikan `400 Bad Request` (`"Format body JSON tidak valid."`). |
| `danus_api_get_bearer_token` | `(): ?string` | Ekstrak token mentah dari header `Authorization: Bearer <token>`. Kembalikan `null` jika tidak ada atau format salah. |
| `danus_api_create_token` | `(PDO $pdo, int $userId, ?string $deviceName = null): array` | Buat `$rawToken`, hitung `$tokenHash`, simpan ke `api_tokens` dengan `expires_at = DATE_ADD(NOW(), INTERVAL 7 DAY)`, lalu kembalikan `['token_id' => int, 'access_token' => string, 'token_type' => 'Bearer', 'expires_at' => string]`. |
| `danus_api_authenticate_buyer` | `(PDO $pdo, string $endpointName): array` | 1. Ambil Bearer Token $\to$ jika kosong/format tidak valid, kirim `401`.<br>2. Query `JOIN api_tokens t INNER JOIN users u ON u.id = t.user_id WHERE t.token_hash = :hash LIMIT 1`.<br>3. Jika tidak ditemukan, `revoked_at !== null`, atau `expires_at <= NOW()`, kirim `401` (`"Token autentikasi tidak valid atau telah berakhir."`).<br>4. Jika `u.role !== 'pembeli'`, catat `ACCESS_DENIED` ke `activity_logs` dan kirim `403` (`"Akses tidak diizinkan untuk peran Anda."`).<br>5. Perbarui `api_tokens.last_used_at = NOW()`.<br>6. Kembalikan array konteks terautentikasi: `['token_id', 'raw_token', 'user' => ['id', 'nama_lengkap', 'email', 'no_wa', 'role', 'created_at']]`. |
| `danus_api_revoke_token` | `(PDO $pdo, string $rawToken): bool` | Jalankan `UPDATE api_tokens SET revoked_at = NOW() WHERE token_hash = :hash AND revoked_at IS NULL`. |
| `danus_api_revoke_all_user_tokens` | `(PDO $pdo, int $userId, ?string $exceptRawToken = null): int` | Cabut seluruh token aktif milik `$userId` (opsional mengecualikan token sesi saat ini), digunakan ketika pengguna mengubah kata sandi di `api/pembeli_profil.php`. |

---

## 4. Kontrak Detail 4 Endpoint Tahap M-1

### 4.1 `POST api/pembeli_register.php` *(Publik — Registrasi Akun Pembeli)*
* **Ref:** `WP 1.3.2`, `R-01`, `SR-02`, `SR-07`
* **Metode:** `POST` *(lainnya $\to$ `405`, `Allow: POST`)*
* **Request Body (JSON):**
  ```json
  {
    "nama_lengkap": "Budi Mahasiswa",
    "email": "budi.mhs@danusgo.ac.id",
    "no_wa": "081234567890",
    "password": "Password#123",
    "confirm_password": "Password#123"
  }
  ```
* **Aturan Validasi & Keamanan Server:**
  1. `nama_lengkap`: wajib, `trim()`, panjang `3`–`100` karakter.
  2. `email`: wajib, `strtolower(trim())`, lolos `FILTER_VALIDATE_EMAIL`, maks `100` karakter, belum terdaftar di `users` (jika duplikat $\to$ **`409 Conflict`**).
  3. `no_wa`: wajib, hapus spasi/tanda hubung (`preg_replace('/[\s\-]+/', '', ...)`), cocok `^[0-9]{10,15}$`.
  4. `password`: wajib, minimal **8 karakter** (`mb_strlen >= 8`).
  5. `confirm_password`: jika dikirim (atau dijadikan wajib untuk konsistensi form mobile), wajib cocok dengan `password` via `hash_equals()`. *(Rekomendasi: wajibkan `confirm_password` agar selaras dengan validasi layar Register M-4).*
  6. **Secure Defaults (`SR-07`):** Kunci mutlak `role = 'pembeli'` dan `nama_organisasi = NULL` di kode PHP — **abaikan total** jika klien menyisipkan `"role": "penjual"` pada payload JSON!
  7. Hash sandi dengan `password_hash($password, PASSWORD_DEFAULT)`.
  8. Catat audit `REGISTER_BUYER` (`target_table: 'users'`, `result_status: 'ALLOWED'`) via `catatLogAktivitas()`.
* **Response `201 Created`:**
  ```json
  {
    "status": "success",
    "message": "Registrasi akun pembeli berhasil. Silakan masuk menggunakan email dan kata sandi Anda.",
    "data": {
      "user": {
        "id": 4,
        "nama_lengkap": "Budi Mahasiswa",
        "email": "budi.mhs@danusgo.ac.id",
        "no_wa": "081234567890",
        "role": "pembeli"
      }
    }
  }
  ```
* **Response Error:** `400` (validasi field gagal + objek `errors`), `409` (`"Email sudah terdaftar. Silakan gunakan email lain atau masuk ke akun Anda."`).

---

### 4.2 `POST api/pembeli_login.php` *(Publik — Login & Penerbitan Bearer Token)*
* **Ref:** `WP 1.3.2`, `R-01`, `SR-01`, `SR-02`, `DD-06`
* **Metode:** `POST` *(lainnya $\to$ `405`, `Allow: POST`)*
* **Request Body (JSON):**
  ```json
  {
    "email": "uji_pembeli1@danusgo.ac.id",
    "password": "Danus#2026",
    "device_name": "Android Smartphone"
  }
  ```
  *(Kolom `device_name` bersifat opsional, dipotong maks. 100 karakter).*
* **Alur Logika & Aturan Keamanan Wajib (Selaras dengan `login.php`):**
  1. Validasi `email` dan `password` tidak kosong (jika kosong $\to$ `400`).
  2. Ambil baris `users` berdasarkan `email` (beserta `TIMESTAMPDIFF(SECOND, NOW(), locked_until)` seperti pada `login.php`).
  3. **Email tidak ditemukan:** Kembalikan **`401 Unauthorized`** dengan pesan generik `"Email atau kata sandi salah."` dan catat `LOGIN_FAILED` (`user_role: 'guest'`, `result_status: 'DENIED'`).
  4. **Akun sedang terkunci (`lock_remaining_seconds > 0`):** Kembalikan **`429 Too Many Requests`** + header `Retry-After: <detik>` + field `retry_after_seconds`, pesan `"Akun dikunci sementara karena terlalu banyak percobaan gagal. Silakan coba lagi nanti."`, dan catat `LOGIN_FAILED` (`reason: 'account_locked'`).
  5. **Sandi salah (`!password_verify(...)`):**
     * Hitung `attempts` (reset ke `1` jika kunci lama sudah habis, selain itu `+ 1`).
     * Jika `attempts >= 5`: set `locked_until = DATE_ADD(NOW(), INTERVAL 15 MINUTE)`, catat `LOGIN_FAILED` (`locked_minutes: 15`), kembalikan **`429 Too Many Requests`** + `Retry-After: 900` + `retry_after_seconds: 900`.
     * Jika `attempts < 5`: perbarui `failed_login_attempts`, catat `LOGIN_FAILED`, kembalikan **`401 Unauthorized`** dengan pesan generik `"Email atau kata sandi salah."`.
  6. **Pembatasan Role (`role !== 'pembeli'`):** Jika sandi benar tetapi akun adalah `penjual`, **jangan terbitkan token**, catat `ACCESS_DENIED` (`reason: 'role_not_pembeli'`, `endpoint: 'api/pembeli_login.php'`), dan kembalikan **`403 Forbidden`** (`"Akses ditolak. Akun penjual hanya dapat masuk melalui Web Dashboard Penjual."`).
  7. **Sukses (`role === 'pembeli'`):**
     * Reset `failed_login_attempts = 0, locked_until = NULL`.
     * Terbitkan token via `danus_api_create_token($pdo, $userId, $deviceName)`.
     * Catat `LOGIN_SUCCESS` (`user_role: 'pembeli'`, `target_table: 'users'`, `target_id: $userId`, `new_value: ['channel' => 'mobile_api', 'device_name' => $deviceName]`).
* **Response `200 OK`:**
  ```json
  {
    "status": "success",
    "message": "Login berhasil.",
    "data": {
      "token_type": "Bearer",
      "access_token": "<64-char-hex-token>",
      "expires_at": "2027-01-04 07:30:00",
      "user": {
        "id": 3,
        "nama_lengkap": "Uji Pembeli 1",
        "email": "uji_pembeli1@danusgo.ac.id",
        "no_wa": "081234560003",
        "role": "pembeli"
      }
    }
  }
  ```
  *(Dilarang keras menyertakan `password_hash`, `failed_login_attempts`, atau `locked_until` pada response).*

---

### 4.3 `POST api/pembeli_logout.php` *(Terproteksi Token Pembeli — Pencabutan Token)*
* **Ref:** `BARU-2` (`KI P10`), `SR-01`, `SR-06`
* **Metode:** `POST` *(lainnya $\to$ `405`, `Allow: POST`)*
* **Header Wajib:** `Authorization: Bearer <access_token>`
* **Alur Logika Server:**
  1. Verifikasi sesi via `$auth = danus_api_authenticate_buyer($pdo, 'api/pembeli_logout.php');`.
  2. Cabut token aktif di server via `danus_api_revoke_token($pdo, $auth['raw_token'])` (`SET revoked_at = NOW()`).
  3. Catat `LOGOUT` ke `activity_logs` (`user_id: $auth['user']['id']`, `user_role: 'pembeli'`, `target_table: 'api_tokens'`, `target_id: $auth['token_id']`, `result_status: 'ALLOWED'`).
* **Response `200 OK`:**
  ```json
  {
    "status": "success",
    "message": "Logout berhasil. Token sesi telah dicabut."
  }
  ```
* **Verifikasi Wajib (`BARU-2`):** Jika `access_token` yang sama digunakan kembali pada `GET api/pembeli_profil.php` atau `POST api/pembeli_logout.php` setelah ini, server **wajib menolak dengan `401 Unauthorized`**.

---

### 4.4 `GET` & `POST api/pembeli_profil.php` *(Terproteksi Token Pembeli — Profil & Anti-IDOR)*
* **Ref:** `AR-03` (`KI P6`), `SR-03` (`TC-04` KI P10), `SR-05`, `SR-06`
* **Metode:** `GET`, `POST` *(lainnya $\to$ `405`, `Allow: GET, POST`)*
* **Header Wajib:** `Authorization: Bearer <access_token>`

#### A. Aturan Keras Anti-IDOR (`SR-03` / `TC-04` KI P10)
* Sebelum memproses `GET` maupun `POST`, periksa apakah klien menyisipkan parameter `?id=` / `?user_id=` di query string **atau** kunci `"id"` / `"user_id"` di body JSON:
  * Jika parameter tersebut ada dan nilainya **tidak sama** dengan `$auth['user']['id']` (atau bukan bilangan bulat valid), **TOLAK segera dengan `403 Forbidden`**!
  * Catat `ACCESS_DENIED` ke `activity_logs` (`target_table: 'users'`, `target_id: $requestedIdIntOrNull`, `new_value: ['endpoint' => 'api/pembeli_profil.php', 'reason' => 'idor_attempt', 'requested_id' => $requestedRaw]`, `result_status: 'DENIED'`).
  * Pesan response `403`: `"Akses ditolak. Anda hanya diizinkan mengakses profil akun milik Anda sendiri."`

#### B. `GET api/pembeli_profil.php` (Baca Profil Sendiri)
* Mengambil data `users` berdasarkan `WHERE id = :auth_user_id AND role = 'pembeli'`.
* **Response `200 OK`:**
  ```json
  {
    "status": "success",
    "data": {
      "user": {
        "id": 3,
        "nama_lengkap": "Uji Pembeli 1",
        "email": "uji_pembeli1@danusgo.ac.id",
        "no_wa": "081234560003",
        "role": "pembeli",
        "created_at": "2026-12-28 07:00:00"
      }
    }
  }
  ```

#### C. `POST api/pembeli_profil.php` (Perbarui Profil & Opsional Ubah Kata Sandi)
* **Request Body (JSON):**
  ```json
  {
    "nama_lengkap": "Uji Pembeli Satu",
    "no_wa": "081234560099",
    "current_password": "Danus#2026",
    "new_password": "PasswordBaru#2026",
    "confirm_new_password": "PasswordBaru#2026"
  }
  ```
  *(Field `current_password`, `new_password`, `confirm_new_password` bersifat **opsional** — hanya diproses jika pengguna mengisi salah satu dari ketiganya untuk mengganti kata sandi).*
* **Aturan Validasi & Keamanan Server:**
  1. **Larangan Eskalasi Hak Akses:** Abaikan atau tolak (`403`) jika klien mencoba mengirim `"role"` yang bukan `"pembeli"`. Field `email` bersifat tetap (*read-only*) pada v1.0 agar tidak mengganggu integritas identitas login.
  2. Validasi `nama_lengkap` (`3`–`100` karakter) dan `no_wa` (`10`–`15` digit angka setelah strip spasi/tanda hubung) $\to$ jika gagal kembalikan `400` + `errors`.
  3. **Jika pengguna mengganti kata sandi:**
     * Wajib menyertakan `current_password` yang cocok dengan `password_hash` saat ini (`password_verify()`). Jika tidak cocok $\to$ kembalikan `400 Bad Request` (`"Kata sandi saat ini tidak sesuai."`).
     * `new_password` wajib $\ge 8$ karakter dan `confirm_new_password` wajib cocok via `hash_equals()`.
     * Hash `new_password` dengan `password_hash($newPassword, PASSWORD_DEFAULT)`.
     * Cabut seluruh token perangkat lain milik pengguna via `danus_api_revoke_all_user_tokens($pdo, $userId, $auth['raw_token'])` agar sesi perangkat lama langsung tidak berlaku.
  4. Jalankan `UPDATE users SET ... WHERE id = :auth_user_id AND role = 'pembeli'`.
  5. Catat audit ke `activity_logs`:
     * Perubahan nama/`no_wa`: `action_type = 'UPDATE_BUYER_PROFILE'`, sertakan `old_value` (`nama_lengkap`, `no_wa`) & `new_value` (`nama_lengkap`, `no_wa`).
     * Perubahan kata sandi: `action_type = 'CHANGE_PASSWORD'`, `new_value = ['password_changed' => true, 'other_tokens_revoked' => $revokedCount]` (**dilarang** menaruh nilai sandi lama/baru!).
* **Response `200 OK`:**
  ```json
  {
    "status": "success",
    "message": "Profil berhasil diperbarui.",
    "data": {
      "password_changed": false,
      "user": {
        "id": 3,
        "nama_lengkap": "Uji Pembeli Satu",
        "email": "uji_pembeli1@danusgo.ac.id",
        "no_wa": "081234560099",
        "role": "pembeli"
      }
    }
  }
  ```

---

## 5. Matriks Audit Logging (`activity_logs`) Tahap M-1

Berkas `includes/audit_logger.php` telah diperkuat agar secara otomatis menyaring kunci sensitif (`password`, `password_hash`, `confirm_password`, `current_password`, `old_password`, `new_password`, `confirm_new_password`, `csrf_token`, `token`, `access_token`, `bearer_token`, `refresh_token`, `token_hash`, `authorization`).

| Kejadian di API Pembeli | `action_type` | `user_role` | `target_table` | `result_status` | Data yang Dicatat (`old_value` / `new_value`) |
| :--- | :--- | :--- | :--- | :---: | :--- |
| Registrasi pembeli sukses | `REGISTER_BUYER` | `pembeli` | `users` | `ALLOWED` | `new_value`: `nama_lengkap`, `email`, `no_wa`, `role` |
| Login pembeli sukses | `LOGIN_SUCCESS` | `pembeli` | `users` | `ALLOWED` | `new_value`: `email`, `channel: "mobile_api"`, `device_name` |
| Login gagal (salah sandi / email / terkunci) | `LOGIN_FAILED` | `guest` / `pembeli` / `penjual` | `users` | `DENIED` | `new_value`: `email`, `reason` / `failed_login_attempts` / `locked_minutes` |
| Akun `penjual` mencoba login/akses API pembeli | `ACCESS_DENIED` | `penjual` | `users` | `DENIED` | `new_value`: `endpoint`, `reason: "role_not_pembeli"` |
| Percobaan IDOR di `pembeli_profil.php` | `ACCESS_DENIED` | `pembeli` | `users` | `DENIED` | `new_value`: `endpoint`, `reason: "idor_attempt"`, `requested_id` |
| Logout pembeli (cabut token) | `LOGOUT` | `pembeli` | `api_tokens` | `ALLOWED` | `new_value`: `endpoint: "api/pembeli_logout.php"` |
| Update nama / nomor WA pembeli | `UPDATE_BUYER_PROFILE` | `pembeli` | `users` | `ALLOWED` | `old_value` & `new_value`: `nama_lengkap`, `no_wa` |
| Ubah kata sandi pembeli | `CHANGE_PASSWORD` | `pembeli` | `users` | `ALLOWED` | `new_value`: `password_changed: true`, `other_tokens_revoked` |

---

## 6. Rencana Uji Kontrak Postman/cURL & Security Code Review Gate

Rifki telah menyiapkan koleksi uji siap impor di `docs/testing/DanusGo_M1_API_Pembeli.postman_collection.json`. Setelah Hazel selesai mengimplementasikan ke-5 berkas PHP di branch `feature/api-pembeli`, Rifki akan mengeksekusi matriks verifikasi berikut sebelum melakukan *merge* ke `dev`:

| ID Uji | Endpoint & Metode | Skenario | Target HTTP | Kriteria Lulus |
| :---: | :--- | :--- | :---: | :--- |
| **M1-01** | `POST /pembeli_register.php` | Data valid + sisipkan `"role": "penjual"` | `201` | Akun tersimpan dengan `role = 'pembeli'`, sandi ter-hash bcrypt, tercatat `REGISTER_BUYER` |
| **M1-02** | `POST /pembeli_register.php` | Sandi 7 karakter (*boundary*) / `no_wa` huruf | `400` | Ditolak dengan objek `errors` per field |
| **M1-03** | `POST /pembeli_register.php` | Email sudah terdaftar (`uji_pembeli1@danusgo.ac.id`) | `409` | Ditolak tanpa menimpa akun lama |
| **M1-04** | `POST /pembeli_login.php` | Login akun penjual (`uji_penjual1@danusgo.ac.id`) | `403` | Ditolak, tanpa token, tercatat `ACCESS_DENIED` |
| **M1-05** | `POST /pembeli_login.php` | Sandi salah / email tidak terdaftar | `401` | Pesan generik `"Email atau kata sandi salah."`, tercatat `LOGIN_FAILED` tanpa sandi |
| **M1-06** | `POST /pembeli_login.php` | Kredensial pembeli valid (`uji_pembeli1@danusgo.ac.id`) | `200` | Dapat `access_token` 64 hex, DB `api_tokens` hanya menyimpan `token_hash` SHA-256 |
| **M1-07** | `GET /pembeli_profil.php` | Tanpa header `Authorization` | `401` | Ditolak `"Token autentikasi tidak valid atau telah berakhir."` |
| **M1-08** | `GET /pembeli_profil.php` | Dengan Bearer Token valid | `200` | Kembalikan profil pemilik token tanpa `password_hash` |
| **M1-09** | `GET /pembeli_profil.php?id=1` | Percobaan IDOR lintas akun (`TC-04` KI P10) | `403` | Ditolak + tercatat `ACCESS_DENIED` (`idor_attempt`) |
| **M1-10** | `POST /pembeli_profil.php` | Ubah `nama_lengkap` & `no_wa` valid | `200` | Data berubah di DB + tercatat `UPDATE_BUYER_PROFILE` (`old_value`/`new_value`) |
| **M1-11** | `POST /pembeli_profil.php` | Kirim `no_wa` tidak valid (`"abc"`) | `400` | Ditolak validasi server, data DB tidak berubah |
| **M1-12** | `POST /pembeli_logout.php` | Logout dengan Bearer Token valid | `200` | Kolom `revoked_at` di `api_tokens` terisi + tercatat `LOGOUT` |
| **M1-13** | `GET /pembeli_profil.php` | Gunakan kembali token yang baru saja di-*logout* (`BARU-2`) | `401` | Ditolak karena token sudah dicabut di server |
| **M1-14** | `POST /pembeli_login.php` | Gagal login 5x beruntun pada 1 akun uji | `429` | Percobaan ke-5 memicu lockout 15 menit (`retry_after_seconds` > 0); percobaan ke-6 dengan sandi benar tetap `429` |
| **M1-15** | `GET /pembeli_login.php` | Metode HTTP tidak sesuai | `405` | Mengembalikan `405` + header `Allow: POST` |

### Checklist Security Code Review Gate (Sebelum Merge `feature/api-pembeli` $\to$ `dev`)
- [ ] 100% kueri SQL memakai **PDO Prepared Statement** (`$pdo->prepare()` + `execute()`).
- [ ] Token mentah **tidak pernah** disimpan ke `api_tokens` maupun `activity_logs` (hanya `hash('sha256', $rawToken)` di `api_tokens`).
- [ ] `password_hash()` dan `password_verify()` dipakai secara konsisten; `password_hash` tidak pernah muncul di response JSON.
- [ ] `role = 'pembeli'` dikunci di server saat registrasi; akun `penjual` ditolak (`403`) di login dan seluruh endpoint pembeli.
- [ ] Anti-IDOR aktif di `api/pembeli_profil.php` (`403` + `ACCESS_DENIED`).
- [ ] Seluruh 15 skenario koleksi Postman `DanusGo_M1_API_Pembeli.postman_collection.json` berstatus **PASS**.

---

## 7. Checklist Pengerjaan Selanjutnya untuk Hazel (Implementasi Backend M-1)

Branch **`feature/api-pembeli`** dan skema database **`api_tokens`** sudah siap. Urutan pengerjaan yang disarankan untuk Hazel:

1. **Sinkronisasi Lingkungan Lokal:**
   * `git checkout feature/api-pembeli` dan `git pull origin feature/api-pembeli` (setelah di-push).
   * Jalankan `docs/migrations/001_add_api_tokens.sql` di phpMyAdmin agar tabel `api_tokens` tersedia di `danusgo_db` lokal.
2. **Bangun `includes/api_token.php` terlebih dahulu** mengikuti kontrak Bagian 3 (pastikan ekstraksi header `Authorization` mendukung Apache/Laragon via `HTTP_AUTHORIZATION`, `REDIRECT_HTTP_AUTHORIZATION`, dan `apache_request_headers()`).
3. **Bangun `api/pembeli_register.php`** mengikuti kontrak Bagian 4.1 (gunakan pola validasi yang sama dengan `register.php`, kunci `role = 'pembeli'`, `nama_organisasi = NULL`).
4. **Bangun `api/pembeli_login.php`** mengikuti kontrak Bagian 4.2 (gunakan pola lockout 5x/15 menit yang sama dengan `login.php`, kembalikan `429` saat terkunci dan `403` jika `role !== 'pembeli'`).
5. **Bangun `api/pembeli_logout.php`** mengikuti kontrak Bagian 4.3 (cabut token di `api_tokens` dan catat `LOGOUT`).
6. **Bangun `api/pembeli_profil.php`** mengikuti kontrak Bagian 4.4 (`GET` & `POST`, proteksi anti-IDOR `403`, opsional ubah sandi + cabut token perangkat lain).
7. **Uji Mandiri & Serahkan untuk Review:** Jalankan koleksi `docs/testing/DanusGo_M1_API_Pembeli.postman_collection.json` di Postman terhadap server Laragon, lalu *push* ke `feature/api-pembeli` agar Rifki melakukan verifikasi akhir & *merge* ke `dev`.
