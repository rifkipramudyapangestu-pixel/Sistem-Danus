import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;

import '../config/api_config.dart';
import '../storage/token_storage.dart';
import 'api_exception.dart';
import 'api_response.dart';

/// Callback yang dipanggil otomatis ketika sesi Bearer Token ditolak server (`HTTP 401`),
/// sehingga layer navigasi (Tahap M-3 Fase 2 / Tahap M-4) dapat mengarahkan user ke layar Login.
typedef UnauthorizedCallback = FutureOr<void> Function(ApiException exception);

/// HTTP Client terpusat Mobile App Pembeli DanusGo (`WP 1.4.2`, `R-10`, `DD-06`, `SR-08`).
///
/// Fitur utama:
/// - Mengirim & menerima JSON UTF-8 sesuai kontrak backend PHP Native DanusGo.
/// - Menyisipkan header `Authorization: Bearer <token>` otomatis dari [TokenStorage]
///   ketika `requiresAuth: true`.
/// - Menangani *auto-logout* (menghapus token lokal + memicu [onUnauthorized]) saat
///   menerima `HTTP 401`.
/// - Mengekstrak sisa durasi kunci akun (`retry_after_seconds` / header `Retry-After`)
///   saat menerima `HTTP 429` (*brute-force lockout* `SR-02`).
/// - Menyembunyikan detail teknis jaringan/stack trace di balik pesan aman berbahasa
///   Indonesia (`SR-08`).
class ApiClient {
  ApiClient({
    String? baseUrl,
    http.Client? httpClient,
    TokenStorage? tokenStorage,
    this.timeout = const Duration(seconds: 15),
    this.onUnauthorized,
  }) : baseUrl = ApiConfig.normalizeBaseUrl(baseUrl ?? ApiConfig.baseUrl),
       _httpClient = httpClient ?? http.Client(),
       _ownsHttpClient = httpClient == null,
       _tokenStorage = tokenStorage ?? TokenStorage();

  final String baseUrl;
  final http.Client _httpClient;
  final bool _ownsHttpClient;
  final TokenStorage _tokenStorage;
  final Duration timeout;
  final UnauthorizedCallback? onUnauthorized;

  TokenStorage get tokenStorage => _tokenStorage;

  /// Mengirim request `GET` ke [endpoint] relatif terhadap [baseUrl].
  Future<ApiResponse> get(
    String endpoint, {
    Map<String, Object?>? queryParameters,
    bool requiresAuth = false,
    Map<String, String>? extraHeaders,
  }) async {
    final uri = ApiConfig.buildUri(
      endpoint,
      overrideBaseUrl: baseUrl,
      queryParameters: queryParameters,
    );
    final headers = await _buildHeaders(
      requiresAuth: requiresAuth,
      includeJsonContentType: false,
      extraHeaders: extraHeaders,
    );

    return _sendRequest(
      requiresAuth: requiresAuth,
      execute: () => _httpClient.get(uri, headers: headers),
    );
  }

  /// Mengirim request `POST` berbody JSON ke [endpoint] relatif terhadap [baseUrl].
  Future<ApiResponse> post(
    String endpoint, {
    Map<String, Object?>? body,
    Map<String, Object?>? queryParameters,
    bool requiresAuth = false,
    Map<String, String>? extraHeaders,
  }) async {
    final uri = ApiConfig.buildUri(
      endpoint,
      overrideBaseUrl: baseUrl,
      queryParameters: queryParameters,
    );
    final headers = await _buildHeaders(
      requiresAuth: requiresAuth,
      includeJsonContentType: true,
      extraHeaders: extraHeaders,
    );
    final encodedBody = jsonEncode(body ?? const <String, Object?>{});

    return _sendRequest(
      requiresAuth: requiresAuth,
      execute: () =>
          _httpClient.post(uri, headers: headers, body: encodedBody),
    );
  }

  /// Helper siap pakai untuk mengambil daftar produk aktif dari `GET /api/produk.php`
  /// (dipakai pada uji koneksi Tahap M-3 Fase 1 dan modul E-Katalog Tahap M-4).
  Future<ApiResponse> fetchPublicCatalog({
    String? kategori,
    String? lokasiGedung,
    String? status,
    int? sellerId,
    String? query,
  }) {
    return get(
      ApiConfig.produkEndpoint,
      queryParameters: <String, Object?>{
        'kategori': kategori,
        'lokasi_gedung': lokasiGedung,
        'status': status,
        'seller_id': sellerId,
        'q': query,
      },
    );
  }

  /// Menutup koneksi internal `http.Client` apabila dibuat sendiri oleh instance ini.
  void close() {
    if (_ownsHttpClient) {
      _httpClient.close();
    }
  }

  Future<Map<String, String>> _buildHeaders({
    required bool requiresAuth,
    required bool includeJsonContentType,
    Map<String, String>? extraHeaders,
  }) async {
    final headers = <String, String>{
      'Accept': 'application/json',
      if (includeJsonContentType)
        'Content-Type': 'application/json; charset=utf-8',
      ...?extraHeaders,
    };

    if (requiresAuth) {
      final token = await _tokenStorage.getAccessToken();
      if (token == null) {
        const missingSessionError = ApiException(
          statusCode: 401,
          kind: ApiErrorKind.unauthorized,
          message:
              'Sesi login tidak ditemukan atau telah berakhir. Silakan masuk kembali.',
        );
        await _tokenStorage.clearSession();
        await onUnauthorized?.call(missingSessionError);
        throw missingSessionError;
      }
      headers['Authorization'] = 'Bearer $token';
    }

    return headers;
  }

  Future<ApiResponse> _sendRequest({
    required bool requiresAuth,
    required Future<http.Response> Function() execute,
  }) async {
    late final http.Response rawResponse;
    try {
      rawResponse = await execute().timeout(timeout);
    } on TimeoutException {
      throw const ApiException(
        kind: ApiErrorKind.timeout,
        message:
            'Waktu koneksi ke server habis. Periksa jaringan Wi-Fi/data Anda lalu coba lagi.',
      );
    } on http.ClientException {
      throw const ApiException(
        kind: ApiErrorKind.network,
        message:
            'Tidak dapat terhubung ke server DanusGo. Pastikan koneksi jaringan aktif.',
      );
    } on Exception {
      // Tangkap SocketException dan exception IO lainnya tanpa mengekspos detail teknis (SR-08).
      throw const ApiException(
        kind: ApiErrorKind.network,
        message:
            'Tidak dapat terhubung ke server DanusGo. Pastikan server aktif dan perangkat terhubung ke jaringan.',
      );
    }

    final decodedMap = _decodeJsonObject(rawResponse);
    final apiResponse = ApiResponse.fromJson(
      statusCode: rawResponse.statusCode,
      json: decodedMap,
    );

    if (apiResponse.isSuccess) {
      return apiResponse;
    }

    final exception = _buildApiException(rawResponse, decodedMap);

    if (rawResponse.statusCode == 401) {
      final hadSession = await _tokenStorage.hasSession();
      await _tokenStorage.clearSession();
      if (requiresAuth || hadSession) {
        await onUnauthorized?.call(exception);
      }
    }

    throw exception;
  }

  Map<String, dynamic> _decodeJsonObject(http.Response response) {
    final bodyText = utf8.decode(response.bodyBytes, allowMalformed: true).trim();
    if (bodyText.isEmpty) {
      throw ApiException(
        statusCode: response.statusCode,
        kind: ApiErrorKind.invalidResponse,
        message: 'Server mengembalikan respons kosong.',
      );
    }

    try {
      final decoded = jsonDecode(bodyText);
      if (decoded is Map<String, dynamic>) {
        return decoded;
      }
      if (decoded is Map) {
        return Map<String, dynamic>.from(decoded);
      }
    } on FormatException {
      // Ditangani di bawah sebagai invalidResponse dengan pesan aman (SR-08).
    }

    throw ApiException(
      statusCode: response.statusCode,
      kind: ApiErrorKind.invalidResponse,
      message:
          'Format respons server tidak dikenali. Pastikan URL API mengarah ke folder /Sistem-Danus/api.',
    );
  }

  ApiException _buildApiException(
    http.Response response,
    Map<String, dynamic> json,
  ) {
    final statusCode = response.statusCode;
    final kind = _mapStatusToKind(statusCode);

    final fieldErrors = <String, String>{};
    final rawErrors = json['errors'];
    if (rawErrors is Map) {
      rawErrors.forEach((key, value) {
        if (value == null) {
          return;
        }
        if (value is List && value.isNotEmpty) {
          fieldErrors[key.toString()] = value.first.toString();
        } else {
          fieldErrors[key.toString()] = value.toString();
        }
      });
    }

    int? retryAfterSeconds;
    final rawRetryBody = json['retry_after_seconds'];
    if (rawRetryBody is int) {
      retryAfterSeconds = rawRetryBody;
    } else if (rawRetryBody is num) {
      retryAfterSeconds = rawRetryBody.toInt();
    } else if (rawRetryBody is String) {
      retryAfterSeconds = int.tryParse(rawRetryBody);
    }

    if (retryAfterSeconds == null) {
      final retryHeader = _findHeaderCaseInsensitive(
        response.headers,
        'retry-after',
      );
      if (retryHeader != null) {
        retryAfterSeconds = int.tryParse(retryHeader.trim());
      }
    }

    final rawMessage = json['message']?.toString().trim();
    final safeMessage = (statusCode >= 500)
        ? (rawMessage != null && rawMessage.isNotEmpty
              ? rawMessage
              : 'Terjadi kesalahan pada server. Silakan coba lagi nanti.')
        : (rawMessage != null && rawMessage.isNotEmpty
              ? rawMessage
              : _defaultMessageForStatus(statusCode));

    return ApiException(
      statusCode: statusCode,
      kind: kind,
      message: safeMessage,
      fieldErrors: Map<String, String>.unmodifiable(fieldErrors),
      retryAfterSeconds: retryAfterSeconds,
    );
  }

  static String? _findHeaderCaseInsensitive(
    Map<String, String> headers,
    String lowerName,
  ) {
    for (final entry in headers.entries) {
      if (entry.key.toLowerCase() == lowerName) {
        return entry.value;
      }
    }
    return null;
  }

  static ApiErrorKind _mapStatusToKind(int statusCode) {
    return switch (statusCode) {
      400 || 422 => ApiErrorKind.validation,
      401 => ApiErrorKind.unauthorized,
      403 => ApiErrorKind.forbidden,
      404 => ApiErrorKind.notFound,
      405 => ApiErrorKind.methodNotAllowed,
      409 => ApiErrorKind.conflict,
      429 => ApiErrorKind.rateLimited,
      >= 500 => ApiErrorKind.server,
      _ => ApiErrorKind.unknown,
    };
  }

  static String _defaultMessageForStatus(int statusCode) {
    return switch (statusCode) {
      400 || 422 => 'Data yang dikirim tidak valid.',
      401 => 'Sesi autentikasi berakhir. Silakan login kembali.',
      403 => 'Akses ditolak.',
      404 => 'Data yang diminta tidak ditemukan.',
      405 => 'Metode permintaan tidak diizinkan.',
      409 => 'Data yang dikirim bentrok dengan data yang sudah terdaftar.',
      429 =>
        'Terlalu banyak percobaan gagal. Akun dikunci sementara, silakan coba lagi nanti.',
      >= 500 => 'Terjadi kesalahan pada server. Silakan coba lagi nanti.',
      _ => 'Permintaan tidak dapat diproses saat ini.',
    };
  }
}
