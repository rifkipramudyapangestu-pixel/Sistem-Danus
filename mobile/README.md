# DanusGo Mobile — Aplikasi Android Pembeli (`mobile/`)

Subfolder ini berisi kode sumber **Mobile App Pembeli DanusGo (Android)** berbasis **Flutter** di dalam *monorepo* `Sistem-Danus` (Kelompok 4 — D4 TRPL Politeknik Negeri Cilacap).

> **Keamanan Web Root (`SR-08`)**: Subfolder `mobile/` dilindungi oleh berkas `.htaccess` (`Require all denied`) sehingga kode sumber Dart/Gradle tidak dapat diakses melalui browser meskipun repositori di-*clone* langsung di dalam *web root* (`C:\laragon\www\Sistem-Danus` atau `C:\xampp\htdocs\Sistem-Danus`).

---

## Struktur Modul Tahap M-3 (Fase 1 Rifki & Fase 2 Tatag)

```text
mobile/
├── .htaccess                              # Blokir akses HTTP langsung ke subfolder mobile/
├── pubspec.yaml                           # Dependensi: http, flutter_secure_storage, flutter_svg, google_fonts
├── assets/brand/                          # 4 aset SVG resmi DanusGo (Konsep 3 — dG Smile Monogram)
├── android/app/src/
│   ├── main/AndroidManifest.xml           # Izin INTERNET + usesCleartextTraffic="false" (wajib HTTPS di Release)
│   ├── main/res/                          # Adaptive Launcher Icon dG Smile Monogram + 5 mipmap PNG + splash #F7F7F5
│   ├── debug/AndroidManifest.xml          # Override usesCleartextTraffic="true" khusus pengujian HTTP lokal Laragon/XAMPP
│   └── profile/AndroidManifest.xml        # Override HTTP lokal khusus mode profile
├── lib/
│   ├── main.dart                          # Entry point DanusGoApp dengan AppTheme.lightTheme & AuthWrapper
│   ├── app/
│   │   ├── auth_wrapper.dart              # Pemeriksaan sesi TokenStorage, auto-logout 401, splash screen, & Auth Gate
│   │   └── main_shell.dart                # Kerangka navigasi utama 4 tab (Katalog, Keranjang, Pesanan Saya, Profil)
│   ├── shared/widgets/
│   │   ├── danus_brand_logo.dart          # Widget reusable logo & ikon SVG dG Smile Monogram
│   │   └── status_pill.dart               # Lencana status pill (Ready, PO, Menunggu, Diproses, Selesai)
│   └── core/
│       ├── danus_core.dart                # Barrel export seluruh modul core & theme
│       ├── config/
│       │   └── api_config.dart            # Base URL (--dart-define), konstanta 7 endpoint API, & resolveAssetUrl()
│       ├── network/
│       │   ├── api_client.dart            # HTTP JSON client, auto Bearer Token, auto-logout 401, & lockout 429
│       │   ├── api_exception.dart         # Exception aman berbahasa Indonesia (fieldErrors 400 & retryAfterSeconds 429)
│       │   └── api_response.dart          # Parser envelope JSON standar DanusGo (status, message, data, total, filters)
│       ├── storage/
│       │   └── token_storage.dart         # Penyimpanan Bearer Token terenkripsi AES-GCM/KeyStore (DD-06 KI P7)
│       └── theme/
│           ├── app_assets.dart            # Konstanta path 4 aset SVG brand DanusGo
│           └── app_theme.dart             # Design System Cococart (#F7F7F5, #111111, #F59E0B) + DM Sans & DM Mono
└── test/                                  # Unit & widget test TokenStorage, ApiClient, AppTheme, AuthWrapper, & R-06
```

---

## Prasyarat & Cara Menjalankan

1. Pastikan **Flutter SDK** (`>= 3.47.x` / Dart `^3.13.0`; widget Material memakai `package:material_ui/material_ui.dart`) serta **Apache + MySQL (`danusgo_db`)** di Laragon atau XAMPP sudah aktif.
2. Masuk ke folder `mobile/` lalu unduh paket:
   ```powershell
   cd C:\laragon\www\Sistem-Danus\mobile
   # (atau sesuaikan lokasi folder clone Anda, mis. D:\Sistem-Danus\mobile)
   flutter pub get
   ```
3. Jalankan aplikasi sesuai target perangkat:
   - **Android Emulator** (otomatis mengarah ke `http://10.0.2.2/Sistem-Danus/api`):
     ```powershell
     flutter run
     ```
   - **HP Android Fisik** (pastikan HP & laptop berada di jaringan Wi-Fi yang sama, ganti `192.168.1.10` dengan IPv4 Wi-Fi laptop Anda dari `ipconfig`):
     ```powershell
     flutter run --dart-define=DANUS_API_BASE_URL=http://192.168.1.10/Sistem-Danus/api
     ```
   - **Build Release APK Produksi** (wajib domain `https://` sesuai `SR-08`):
     ```powershell
     flutter build apk --release --dart-define=DANUS_API_BASE_URL=https://domain-kampus.ac.id/Sistem-Danus/api
     ```

---

## Cara Memakai `ApiClient`, `TokenStorage`, & `AppTheme` (Untuk Tahap M-4 & M-5)

Cukup impor satu *barrel file*:

```dart
import 'package:danusgo_mobile/core/danus_core.dart';
```

### 1. Login & Simpan Token Terenkripsi (`DD-06`)
```dart
final res = await apiClient.post(
  ApiConfig.pembeliLoginEndpoint,
  body: {
    'email': emailController.text.trim(),
    'password': passwordController.text,
    'device_name': 'Android Pembeli',
  },
);
await tokenStorage.saveSessionFromLoginData(res.dataAsMap);
```

### 2. Request Terproteksi Bearer Token (`pembeli_profil.php`, `pesanan_checkout.php`, `pesanan_riwayat.php`)
```dart
final profilRes = await apiClient.get(
  ApiConfig.pembeliProfilEndpoint,
  requiresAuth: true, // Otomatis menyisipkan header Authorization: Bearer <token>
);
```

### 3. Menampilkan Foto Produk & Format Rupiah `DM Mono`
```dart
final imageUrl = ApiConfig.resolveAssetUrl(produk['foto_path'] as String);
final labelHarga = AppTypography.formatRupiah(produk['harga'] as num);
```

---

## Status Tahap M-3 & Panduan Lanjutan Tahap M-4 (Hazel & Tatag)

- [x] **Fase 1 (Rifki):** Inisialisasi Flutter Android `mobile/`, proteksi `mobile/.htaccess` & `.gitignore`, `ApiConfig`, `ApiClient` (auto Bearer Token, auto-logout `401`, lockout `429`), dan `TokenStorage` terenkripsi (`DD-06`).
- [x] **Fase 2 (Tatag):** Pemasangan 4 SVG resmi `dG` Smile Monogram & Android Adaptive Launcher Icon, `AppTheme` bergaya **Cococart** (`#F7F7F5`, `#111111`, `#F59E0B`) + font **DM Sans** & **DM Mono**, `AuthWrapper`, serta kerangka `MainShell` 4 tab (`Katalog`, `Keranjang`, `Pesanan Saya`, `Profil`).
- [x] **Fase 3 (Rifki):** Audit keamanan repo, perbaikan responsivitas multi-resolusi layar HP (`Mitigasi Risiko R-06`), verifikasi koneksi langsung ke `GET /api/produk.php`, dan integrasi ke branch `dev`.

**Langkah Selanjutnya — Tahap M-4 (Hazel & Tatag):**
Hubungkan tombol pada `AuthWrapper` ke layar **Login** (`api/pembeli_login.php`) & **Registrasi** (`api/pembeli_register.php`), serta perluas tab **Katalog** pada `MainShell` dengan foto produk (`ApiConfig.resolveAssetUrl`), *Search Bar*, *Filter Chips* (`Kategori`, `Lokasi Gedung`, `Status Ready/PO`), dan halaman **Detail Produk**.
