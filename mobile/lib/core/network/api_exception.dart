/// Klasifikasi kesalahan komunikasi REST API DanusGo untuk penanganan di layer UI.
enum ApiErrorKind {
  validation,
  unauthorized,
  forbidden,
  notFound,
  methodNotAllowed,
  conflict,
  rateLimited,
  server,
  network,
  timeout,
  invalidResponse,
  unknown,
}

/// Representasi error terstandar REST API DanusGo (`SR-01`, `SR-02`, `SR-08`).
///
/// Menyimpan pesan aman berbahasa Indonesia untuk ditampilkan ke pengguna,
/// peta `errors` per-field saat validasi gagal (`HTTP 400`), serta durasi
/// penguncian akun `retryAfterSeconds` saat terkena *lockout* (`HTTP 429`).
class ApiException implements Exception {
  const ApiException({
    required this.message,
    required this.kind,
    this.statusCode,
    this.fieldErrors = const <String, String>{},
    this.retryAfterSeconds,
  });

  final int? statusCode;
  final String message;
  final ApiErrorKind kind;
  final Map<String, String> fieldErrors;
  final int? retryAfterSeconds;

  bool get isValidationError =>
      kind == ApiErrorKind.validation || statusCode == 400;

  bool get isUnauthorized =>
      kind == ApiErrorKind.unauthorized || statusCode == 401;

  bool get isForbidden => kind == ApiErrorKind.forbidden || statusCode == 403;

  bool get isRateLimited =>
      kind == ApiErrorKind.rateLimited || statusCode == 429;

  bool get isNetworkError =>
      kind == ApiErrorKind.network || kind == ApiErrorKind.timeout;

  /// Estimasi sisa waktu kunci akun dalam satuan menit (dibulatkan ke atas) untuk pesan UI `429`.
  int? get retryAfterMinutesRounded {
    final seconds = retryAfterSeconds;
    if (seconds == null || seconds <= 0) {
      return null;
    }
    return (seconds / 60).ceil();
  }

  @override
  String toString() {
    final codeLabel = statusCode != null ? 'HTTP $statusCode' : kind.name;
    return 'ApiException($codeLabel): $message';
  }
}
