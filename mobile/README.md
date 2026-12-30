# DanusGo Mobile — Aplikasi Android Pembeli (`mobile/`)

Subfolder ini berisi kode sumber **Mobile App Pembeli DanusGo (Android)** berbasis **Flutter** di dalam *monorepo* `Sistem-Danus` (Kelompok 4 — D4 TRPL Politeknik Negeri Cilacap).

> **Keamanan Web Root (`SR-08`)**: Subfolder `mobile/` dilindungi oleh berkas `.htaccess` (`Require all denied`) sehingga kode sumber Dart/Gradle tidak dapat diakses melalui browser meskipun repositori di-*clone* langsung di dalam `C:\laragon\www\Sistem-Danus`.

---

## Struktur Fondasi Tahap M-3 (Fase 1 — Rifki)

```text
mobile/
├── .htaccess                              # Blokir akses HTTP langsung ke subfolder mobile/
├── pubspec.yaml                           # Dependensi inti: http & flutter_secure_storage
├── android/app/src/
│   ├── main/AndroidManifest.xml           # Izin INTERNET + usesCleartextTraffic="false" (wajib HTTPS di Release)
│   ├── debug/AndroidManifest.xml          # Override usesCleartextTraffic="true" khusus pengujian HTTP lokal Laragon
│   └── profile/AndroidManifest.xml        # Override HTTP lokal khusus mode profile
├── lib/
│   ├── main.dart                          # Halaman diagnostik uji panggil GET /api/produk.php (siap diganti UI Fase 2)
│   └── core/
│       ├── danus_core.dart                # Barrel export seluruh modul core
│       ├── config/
│       │   └── api_config.dart            # Base URL (--dart-define), konstanta 7 endpoint API, & resolveAssetUrl()
│       ├── network/
│       │   ├── api_client.dart            # HTTP JSON client, auto Bearer Token, auto-logout 401, & lockout 429
│       │   ├── api_exception.dart         # Exception aman berbahasa Indonesia (fieldErrors 400 & retryAfterSeconds 429)
│       │   └── api_response.dart          # Parser envelope JSON standar DanusGo (status, message, data, total, filters)
│       └── storage/
│           └── token_storage.dart         # Penyimpanan Bearer Token terenkripsi AES-GCM/KeyStore (DD-06 KI P7)
└── test/                                  # Unit test TokenStorage, ApiClient, & widget test
```

---

## Prasyarat & Cara Menjalankan

1. Pastikan **Flutter SDK** (disiapkan pada Flutter `3.50.x` / Dart `3.14.x`; widget Material memakai `package:material_ui/material_ui.dart`) serta **Laragon (Apache + MySQL `danusgo_db`)** sudah aktif.
2. Masuk ke folder `mobile/` lalu unduh paket:
   ```powershell
   cd D:\Sistem-Danus\mobile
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

## Checklist Serah Terima Fase 2 (Tugas Tatag pada Tahap M-3)

Setelah menarik branch `feature/mobile-setup-m3`:

1. **Aset Brand & Launcher Icon**:
   - Salin logo vektor resmi dari `../assets/img/logo-danusgo.svg`, `logo-danusgo-light.svg`, `icon-danusgo-dark.svg`, dan `icon-danusgo-light.svg` ke `mobile/assets/brand/` lalu daftarkan di `pubspec.yaml` (tambahkan `flutter_svg` & `google_fonts`).
   - Pasang *launcher icon* Android menggunakan monogram `dG` Smile Monogram.
2. **Design System Bergaya Cococart (`lib/core/theme/app_theme.dart`)**:
   - Selaraskan token warna dengan `../assets/css/style.css` & PRD Bab 11: Warm Stone Canvas `#F7F7F5`, Pitch Black Primary `#111111`, Amber Accent `#F59E0B`, Surface `#FFFFFF`, Border `#E7E5E0`, Success/Ready `#047857`, Danger/Lockout `#DC2626`.
   - Tipografi: **DM Sans** untuk teks UI & **DM Mono** untuk nominal Rupiah / `kode_pesanan`.
3. **Kerangka Navigasi Utama & Auth Guard**:
   - Ganti `Fase1ApiDiagnosticPage` di `lib/main.dart` dengan kerangka navigasi utama (`Katalog`, `Keranjang`, `Pesanan Saya`, `Profil`) dan `AuthWrapper` yang membaca `TokenStorage.hasSession()`.
4. Pastikan `flutter analyze` & `flutter test` tetap hijau sebelum *push* ke `feature/mobile-setup-m3`.
