-- ============================================================
-- DATABASE: danusgo_db
-- Deskripsi: Skema basis data relasional untuk platform DanusGo
-- ============================================================
CREATE DATABASE IF NOT EXISTS danusgo_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE danusgo_db;
-- ============================================================
-- 8.1 TABEL users
-- Diperluas untuk Lockout Keamanan (SR-02)
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_lengkap VARCHAR(100) NOT NULL,
  nama_organisasi VARCHAR(100) NULL,
  email VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  no_wa VARCHAR(20) NOT NULL,
  role ENUM('penjual', 'pembeli') NOT NULL DEFAULT 'pembeli',
  failed_login_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
-- ============================================================
-- 8.2 TABEL products
-- ============================================================
CREATE TABLE IF NOT EXISTS products (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  seller_id INT UNSIGNED NOT NULL,
  nama_produk VARCHAR(120) NOT NULL,
  kategori ENUM(
    'Makanan Berat',
    'Camilan',
    'Minuman',
    'Merchandise'
  ) NOT NULL,
  harga INT UNSIGNED NOT NULL,
  lokasi_gedung VARCHAR(80) NOT NULL,
  foto_path VARCHAR(255) NOT NULL,
  status_ketersediaan ENUM('Ready', 'PO') NOT NULL DEFAULT 'Ready',
  deskripsi TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_products_seller (seller_id),
  CONSTRAINT fk_products_seller FOREIGN KEY (seller_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
-- ============================================================
-- 8.3 TABEL orders
-- ============================================================
CREATE TABLE IF NOT EXISTS orders (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode_pesanan VARCHAR(30) NOT NULL,
  buyer_id INT UNSIGNED NOT NULL,
  seller_id INT UNSIGNED NOT NULL,
  total_harga INT UNSIGNED NOT NULL,
  metode_bayar ENUM('COD') NOT NULL DEFAULT 'COD',
  titik_cod VARCHAR(100) NOT NULL,
  status_pesanan ENUM('Menunggu', 'Diproses', 'Selesai') NOT NULL DEFAULT 'Menunggu',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_orders_kode (kode_pesanan),
  KEY idx_orders_buyer (buyer_id),
  KEY idx_orders_seller (seller_id),
  KEY idx_orders_status (status_pesanan),
  CONSTRAINT fk_orders_buyer FOREIGN KEY (buyer_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_orders_seller FOREIGN KEY (seller_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
-- ============================================================
-- 8.3 TABEL order_items
-- ============================================================
CREATE TABLE IF NOT EXISTS order_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  qty INT UNSIGNED NOT NULL,
  harga_satuan INT UNSIGNED NOT NULL,
  subtotal INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY idx_order_items_order (order_id),
  KEY idx_order_items_product (product_id),
  CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
-- ============================================================
-- 8.4 TABEL activity_logs
-- Mendukung Accountability (SR-06)
-- ============================================================
CREATE TABLE IF NOT EXISTS activity_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NULL,
  user_role VARCHAR(20) NOT NULL,
  action_type VARCHAR(50) NOT NULL,
  target_table VARCHAR(50) NULL,
  target_id INT UNSIGNED NULL,
  old_value TEXT NULL,
  new_value TEXT NULL,
  result_status ENUM('ALLOWED', 'DENIED') NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_logs_user (user_id),
  KEY idx_logs_action (action_type),
  KEY idx_logs_created (created_at),
  CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE
  SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
-- ============================================================
-- 8.5 TABEL api_tokens (Tahap M-1 Mobile App Pembeli)
-- Penyimpanan Bearer Token ter-hash SHA-256, berbatas waktu,
-- dan mendukung pencabutan di server saat logout (DD-06, BARU-1, BARU-2)
-- ============================================================
CREATE TABLE IF NOT EXISTS api_tokens (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  device_name VARCHAR(100) NULL,
  expires_at DATETIME NOT NULL,
  last_used_at DATETIME NULL,
  revoked_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_api_tokens_hash (token_hash),
  KEY idx_api_tokens_user (user_id),
  KEY idx_api_tokens_active (user_id, revoked_at, expires_at),
  KEY idx_api_tokens_expires (expires_at),
  CONSTRAINT fk_api_tokens_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
-- ============================================================
-- DATA SEED AKUN UJI (PRD Bab 10 & Roadmap Tahap 1)
-- Kata sandi seluruh akun uji: Danus#2026 (bcrypt salted hash)
-- Catatan:
--   - uji_penjual1@danusgo.ac.id : Akun penjual uji utama (TC-04, TC-07, TC-08, TC-09)
--   - uji_penjual2@danusgo.ac.id : Akun penjual uji tanpa produk untuk uji Empty State (TC-06) & IDOR (TC-09)
--   - uji_pembeli1@danusgo.ac.id : Akun pembeli uji untuk uji penolakan role Web Dashboard (TC-03)
-- ============================================================
INSERT IGNORE INTO users (
    nama_lengkap,
    nama_organisasi,
    email,
    password_hash,
    no_wa,
    role
  )
VALUES (
    'Uji Penjual 1',
    'HMTI Politeknik Negeri Cilacap',
    'uji_penjual1@danusgo.ac.id',
    '$2y$10$y2g8dQRe3HFalGzVVIkK0eokaUQPNGO7Bk98xpWmOC4BZAT3ofOqy',
    '081234560001',
    'penjual'
  ),
  (
    'Uji Penjual 2',
    'BEM Politeknik Negeri Cilacap',
    'uji_penjual2@danusgo.ac.id',
    '$2y$10$9sn1bCb6FAtrLdyqM1ljWutCS.F9EwZ2c7mT31v7kYc8Y0LbIm.Ky',
    '081234560002',
    'penjual'
  ),
  (
    'Uji Pembeli 1',
    NULL,
    'uji_pembeli1@danusgo.ac.id',
    '$2y$10$Wj1GthPW1loBirJ2gFFdL.gp71YINCzBpb0r1E4J/SeLFC3tRfmSW',
    '081234560003',
    'pembeli'
  );