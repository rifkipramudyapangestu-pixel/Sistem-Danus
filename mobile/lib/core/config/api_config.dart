/// Konfigurasi terpusat Base URL dan daftar endpoint REST API DanusGo (`WP 1.4.2`, `R-10`).
///
/// Cara mengubah Base URL tanpa menyentuh kode sumber:
/// - **Android Emulator (default Laragon lokal)**:
///   `flutter run`
///   (otomatis memakai `http://10.0.2.2/Sistem-Danus/api`)
/// - **HP Android Fisik (1 jaringan Wi-Fi dengan laptop Laragon)**:
///   `flutter run --dart-define=DANUS_API_BASE_URL=http://192.168.1.10/Sistem-Danus/api`
/// - **Server Produksi / Staging (Wajib HTTPS sesuai `SR-08`)**:
///   `flutter build apk --release --dart-define=DANUS_API_BASE_URL=https://danusgo.ac.id/api`
class ApiConfig {
  const ApiConfig._();

  /// Base URL default untuk Android Emulator yang mengakses Apache/Laragon di host laptop.
  static const String defaultEmulatorBaseUrl =
      'http://10.0.2.2/Sistem-Danus/api';

  /// Base URL aktif dari `--dart-define=DANUS_API_BASE_URL=...` (fallback ke emulator).
  static const String baseUrl = String.fromEnvironment(
    'DANUS_API_BASE_URL',
    defaultValue: defaultEmulatorBaseUrl,
  );

  // ---------------------------------------------------------------------------
  // Daftar Endpoint Resmi Backend PHP Native (Tahap 4, M-1, & M-2)
  // ---------------------------------------------------------------------------

  /// `GET` Publik — Daftar & filter e-katalog produk aktif (`api/produk.php`).
  static const String produkEndpoint = 'produk.php';

  /// `POST` Publik — Registrasi akun pembeli baru (`api/pembeli_register.php`).
  static const String pembeliRegisterEndpoint = 'pembeli_register.php';

  /// `POST` Publik — Login pembeli & penerbitan Bearer Token (`api/pembeli_login.php`).
  static const String pembeliLoginEndpoint = 'pembeli_login.php';

  /// `POST` Bearer Token — Logout & pencabutan token sesi aktif (`api/pembeli_logout.php`).
  static const String pembeliLogoutEndpoint = 'pembeli_logout.php';

  /// `GET` / `POST` Bearer Token — Lihat & perbarui profil/sandi pembeli (`api/pembeli_profil.php`).
  static const String pembeliProfilEndpoint = 'pembeli_profil.php';

  /// `POST` Bearer Token — Checkout pesanan COD anti-manipulasi harga (`api/pesanan_checkout.php`).
  static const String pesananCheckoutEndpoint = 'pesanan_checkout.php';

  /// `GET` Bearer Token — Riwayat & detail status pesanan milik pembeli (`api/pesanan_riwayat.php`).
  static const String pesananRiwayatEndpoint = 'pesanan_riwayat.php';

  /// Merapikan Base URL agar tidak memiliki garis miring ganda di bagian akhir.
  static String normalizeBaseUrl(String rawBaseUrl) {
    var trimmed = rawBaseUrl.trim();
    while (trimmed.endsWith('/')) {
      trimmed = trimmed.substring(0, trimmed.length - 1);
    }
    return trimmed;
  }

  /// Menghasilkan root URL proyek (tanpa akhiran `/api`) untuk memuat aset foto produk.
  static String projectRootUrl({String? apiBaseUrl}) {
    final normalized = normalizeBaseUrl(apiBaseUrl ?? baseUrl);
    if (normalized.toLowerCase().endsWith('/api')) {
      return normalized.substring(0, normalized.length - 4);
    }
    return normalized;
  }

  /// Mengubah path relatif foto produk dari database (misal `uploads/products/abc.jpg`)
  /// menjadi URL lengkap yang siap dipakai widget `Image.network`.
  static String resolveAssetUrl(String relativeOrFullPath, {String? apiBaseUrl}) {
    final trimmed = relativeOrFullPath.trim();
    if (trimmed.isEmpty) {
      return '';
    }
    if (trimmed.startsWith('http://') || trimmed.startsWith('https://')) {
      return trimmed;
    }

    final root = projectRootUrl(apiBaseUrl: apiBaseUrl);
    final cleanPath =
        trimmed.startsWith('/') ? trimmed.substring(1) : trimmed;
    return '$root/$cleanPath';
  }

  /// Menyusun [Uri] lengkap beserta query parameter non-kosong.
  static Uri buildUri(
    String endpoint, {
    String? overrideBaseUrl,
    Map<String, Object?>? queryParameters,
  }) {
    final cleanBase = normalizeBaseUrl(overrideBaseUrl ?? baseUrl);
    final cleanEndpoint =
        endpoint.startsWith('/') ? endpoint.substring(1) : endpoint;
    final baseUri = Uri.parse('$cleanBase/$cleanEndpoint');

    if (queryParameters == null || queryParameters.isEmpty) {
      return baseUri;
    }

    final filteredQuery = <String, String>{};
    queryParameters.forEach((key, value) {
      if (value == null) {
        return;
      }
      final text = value.toString().trim();
      if (text.isNotEmpty) {
        filteredQuery[key] = text;
      }
    });

    if (filteredQuery.isEmpty) {
      return baseUri;
    }

    return baseUri.replace(queryParameters: filteredQuery);
  }
}
