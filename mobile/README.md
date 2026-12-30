# DanusGo Mobile — Aplikasi Android Pembeli (`mobile/`)

Subfolder ini berisi kode sumber **Mobile App Pembeli DanusGo (Android)** berbasis **Flutter** di dalam *monorepo* `Sistem-Danus` (Kelompok 4 — D4 TRPL Politeknik Negeri Cilacap).

> **Keamanan Web Root (`SR-08`)**: Subfolder `mobile/` dilindungi oleh berkas `.htaccess` (`Require all denied`) sehingga kode sumber Dart/Gradle tidak dapat diakses melalui browser meskipun repositori di-*clone* langsung di dalam `C:\laragon\www\Sistem-Danus`.

---

## Struktur Modul Tahap M-3 (Fase 1 Rifki & Fase 2 Tatag)

```text
mobile/
├── .htaccess                              # Blokir akses HTTP langsung ke subfolder mobile/
├── pubspec.yaml                           # Dependensi inti: http, flutter_secure_storage, flutter_svg, google_fonts
├── assets/brand/                          # 4 aset SVG resmi DanusGo (Konsep 3 — dG Smile Monogram)
├── android/app/src/
│   ├── main/AndroidManifest.xml           # Izin INTERNET + usesCleartextTraffic="false" (wajib HTTPS di Release)
│   ├── main/res/                          # Adaptive Launcher Icon dG Smile Monogram + 5 mipmap PNG + splash #F7F7F5
│   ├── debug/AndroidManifest.xml          # Override usesCleartextTraffic="true" khusus pengujian HTTP lokal XAMPP/Laragon
│   └── profile/AndroidManifest.xml        # Override HTTP lokal khusus mode profile
├── lib/
│   ├── main.dart                          # Entry point DanusGoApp dengan AppTheme.lightTheme & AuthWrapper
│   ├── app/
│   │   ├── auth_wrapper.dart              # Cek sesi TokenStorage, auto-logout 401, splash screen, & Auth Gate
│   │   └── main_shell.dart                # Kerangka navigasi utama 4 tab (Katalog, Keranjang, Pesanan Saya, Profil)
│   ├── shared/widgets/
│   │   ├── danus_brand_logo.dart          # Widget reusable logo & ikon SVG dG Smile Monogram
│   │   └── status_pill.dart               # Badge status pill (Ready, PO, Menunggu, Diproses, Selesai)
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
└── test/                                  # Unit & widget test TokenStorage, ApiClient, AppTheme, & AuthWrapper (16 tests)
```

---

## Prasyarat & Panduan Menjalankan Flutter Mobile

1. Pastikan **Flutter SDK** (`>= 3.47.x` / Dart `^3.13.0`; widget Material memakai `package:material_ui/material_ui.dart`) serta **Apache + MySQL (`danusgo_db`)** di XAMPP / Laragon sudah aktif.
2. Masuk ke folder `mobile/` lalu unduh paket (cukup 1x setelah `git pull` / `git clone`):
   ```powershell
   cd D:\xampp\htdocs\Sistem-Danus\mobile
   flutter pub get
   ```
3. Jalankan aplikasi sesuai target perangkat:
   - **Cara 1 — Android Emulator (Direkomendasikan untuk Uji API & Demo):**
     1. Cek daftar emulator lalu nyalakan (mis. `My_Phone`):
        ```powershell
        flutter emulators
        flutter emulators --launch My_Phone
        ```
     2. Tunggu emulator menyala, pastikan terdeteksi lewat `flutter devices` (mis. `emulator-5554`), lalu jalankan (otomatis mengarah ke `http://10.0.2.2/Sistem-Danus/api`):
        ```powershell
        flutter run
        ```
   - **Cara 2 — HP Android Fisik (USB Debugging & 1 Jaringan Wi-Fi dengan Laptop):**
     Cek IPv4 Wi-Fi laptop lewat `ipconfig` (ganti `192.168.1.10` dengan IP laptop Anda):
     ```powershell
     flutter run --dart-define=DANUS_API_BASE_URL=http://192.168.1.10/Sistem-Danus/api
     ```
   - **Cara 3 — Preview UI Cepat di Browser Chrome / Brave *(Opsional Lokal)*:**
     *(Jika folder lokal belum punya target `web/`, jalankan `flutter create . --platforms=web` tanpa men-commit folder `web/` ke Git.)*
     ```powershell
     # Khusus Brave di Windows:
     $env:CHROME_EXECUTABLE = 'C:\Program Files\BraveSoftware\Brave-Browser\Application\brave.exe'
     flutter run -d chrome --dart-define=DANUS_API_BASE_URL=http://localhost/Sistem-Danus/api
     ```
     Tekan `F12` → `Ctrl + Shift + M` di browser untuk menampilkan rasio layar HP Android.
   - **Build Release APK Produksi** (wajib domain `https://` sesuai `SR-08`):
     ```powershell
     flutter build apk --release --dart-define=DANUS_API_BASE_URL=https://domain-kampus.ac.id/Sistem-Danus/api
     ```
4. **Pintasan & Verifikasi Sebelum Push:**
   - Saat `flutter run` aktif: tekan **`r`** (*Hot Reload*), **`R`** (*Hot Restart*), atau **`q`** (*Quit*).
   - Jalankan pemeriksaan statis & seluruh unit/widget test sebelum commit:
     ```powershell
     flutter analyze
     flutter test
     ```

---

## Cara Memakai `ApiClient` & `TokenStorage` (Untuk Tahap M-3 Fase 2, M-4, & M-5)

Cukup impor satu *barrel file*:

```dart
import 'package:danusgo_mobile/core/danus_core.dart';
```

### 1. Inisialisasi `ApiClient` dengan Hook *Auto-Logout* `401`
```dart
final tokenStorage = TokenStorage();
final apiClient = ApiClient(
  tokenStorage: tokenStorage,
  onUnauthorized: (exception) {
    // Arahkan navigator kembali ke halaman Login saat token dicabut / kedaluwarsa
  },
);
```

### 2. Contoh Login & Simpan Token Terenkripsi (`DD-06`)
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

### 3. Contoh Request Terproteksi Bearer Token (`pembeli_profil.php`, `pesanan_checkout.php`, `pesanan_riwayat.php`)
```dart
final profilRes = await apiClient.get(
  ApiConfig.pembeliProfilEndpoint,
  requiresAuth: true, // Otomatis menyisipkan header Authorization: Bearer <token>
);
```

### 4. Contoh Menampilkan Foto Produk dari `foto_path`
```dart
final imageUrl = ApiConfig.resolveAssetUrl(produk['foto_path'] as String);
```

---

## Status Serah Terima Fase 2 (Tugas Tatag pada Tahap M-3 — Selesai)

Seluruh butir Tahap M-3 Fase 2 pada branch `feature/mobile-setup-m3` telah diselesaikan:

- [x] **Aset Brand & Launcher Icon:** 4 SVG resmi disalin ke `mobile/assets/brand/`, didaftarkan di `pubspec.yaml` (`flutter_svg` & `google_fonts`), dan dipasang sebagai Android Adaptive Launcher Icon + 5 mipmap PNG (`dG` Smile Monogram).
- [x] **Design System Bergaya Cococart (`lib/core/theme/app_theme.dart`):** Token warna selaras `../assets/css/style.css` & PRD Bab 11 (`#F7F7F5`, `#111111`, `#F59E0B`, `#FFFFFF`, `#E7E5E0`, `#047857`, `#DC2626`) serta tipografi **DM Sans** & **DM Mono** tabular.
- [x] **Kerangka Navigasi Utama & `AuthWrapper`:** `Fase1ApiDiagnosticPage` di `lib/main.dart` diganti dengan `AuthWrapper` (`TokenStorage.hasSession()`, `isTokenExpired()`, auto-logout `401`) dan `MainShell` 4 tab (`Katalog`, `Keranjang`, `Pesanan Saya`, `Profil`).
- [x] **Verifikasi:** `flutter analyze` (0 issues) & `flutter test` (16/16 pass). Siap dilanjutkan ke **Tahap M-4** (Form Login/Register, Search & Filter Hyper-Local, dan Detail Produk).
