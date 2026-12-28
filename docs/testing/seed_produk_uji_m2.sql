-- ============================================================
-- FIXTURE UJI TAHAP M-2: Seed Produk Lintas Penjual (Idempotent)
-- Tujuan: Menyiapkan minimal 3 produk uji dari 2 penjual berbeda agar
--         koleksi Postman DanusGo_M2_API_Pesanan.postman_collection.json
--         dapat langsung menguji checkout 1 penjual, SR-08 manipulasi harga,
--         dan multi-seller cart splitting secara otomatis.
-- Catatan: Akun uji_penjual2@danusgo.ac.id SENGAJA TIDAK diisi produk
--          agar skenario Empty State TC-06 ("Katalog Masih Kosong") tetap bersih!
-- ============================================================
USE danusgo_db;

-- 1. Pastikan akun penjual ke-3 khusus uji multi-seller tersedia (sandi: Danus#2026)
INSERT IGNORE INTO users (
    nama_lengkap,
    nama_organisasi,
    email,
    password_hash,
    no_wa,
    role
) VALUES (
    'Uji Penjual 3 (UKM Musik)',
    'UKM Musik Politeknik Negeri Cilacap',
    'uji_penjual3_m2@danusgo.ac.id',
    '$2y$10$y2g8dQRe3HFalGzVVIkK0eokaUQPNGO7Bk98xpWmOC4BZAT3ofOqy',
    '081234560004',
    'penjual'
);

-- 2. Tambahkan 2 produk uji untuk uji_penjual1@danusgo.ac.id jika belum ada
INSERT INTO products (
    seller_id,
    nama_produk,
    kategori,
    harga,
    lokasi_gedung,
    foto_path,
    status_ketersediaan,
    deskripsi
)
SELECT
    u.id,
    'Risol Mayo Lumer M2',
    'Camilan',
    5000,
    'Gedung TI Lantai 2',
    'uploads/products/seed_risol_m2.jpg',
    'Ready',
    'Produk fixture uji otomatis REST API Tahap M-2 (HMTI).'
FROM users u
WHERE u.email = 'uji_penjual1@danusgo.ac.id'
  AND NOT EXISTS (
      SELECT 1 FROM products p
      WHERE p.seller_id = u.id AND p.nama_produk = 'Risol Mayo Lumer M2'
  );

INSERT INTO products (
    seller_id,
    nama_produk,
    kategori,
    harga,
    lokasi_gedung,
    foto_path,
    status_ketersediaan,
    deskripsi
)
SELECT
    u.id,
    'Es Kopi Susu Danus M2',
    'Minuman',
    10000,
    'Gedung TI Lantai 1',
    'uploads/products/seed_kopi_m2.jpg',
    'Ready',
    'Produk fixture uji otomatis kalkulasi ulang harga SR-08 Tahap M-2 (HMTI).'
FROM users u
WHERE u.email = 'uji_penjual1@danusgo.ac.id'
  AND NOT EXISTS (
      SELECT 1 FROM products p
      WHERE p.seller_id = u.id AND p.nama_produk = 'Es Kopi Susu Danus M2'
  );

-- 3. Tambahkan 1 produk uji untuk uji_penjual3_m2@danusgo.ac.id (uji multi-seller split)
INSERT INTO products (
    seller_id,
    nama_produk,
    kategori,
    harga,
    lokasi_gedung,
    foto_path,
    status_ketersediaan,
    deskripsi
)
SELECT
    u.id,
    'Stiker Pack Kampus M2',
    'Merchandise',
    8000,
    'Gedung Utama Lantai 1',
    'uploads/products/seed_stiker_m2.jpg',
    'PO',
    'Produk fixture uji multi-seller split checkout Tahap M-2 (UKM Musik).'
FROM users u
WHERE u.email = 'uji_penjual3_m2@danusgo.ac.id'
  AND NOT EXISTS (
      SELECT 1 FROM products p
      WHERE p.seller_id = u.id AND p.nama_produk = 'Stiker Pack Kampus M2'
  );
