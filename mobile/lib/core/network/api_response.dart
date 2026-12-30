/// Pembungkus respons JSON standar backend DanusGo (`status`, `message`, `data`, `total`, `filters`).
class ApiResponse {
  const ApiResponse({
    required this.statusCode,
    required this.status,
    required this.rawBody,
    this.message,
    this.data,
    this.total,
    this.filters,
  });

  factory ApiResponse.fromJson({
    required int statusCode,
    required Map<String, dynamic> json,
  }) {
    final rawTotal = json['total'];
    final parsedTotal = switch (rawTotal) {
      final int value => value,
      final num value => value.toInt(),
      final String value => int.tryParse(value),
      _ => null,
    };

    final rawFilters = json['filters'];
    Map<String, dynamic>? parsedFilters;
    if (rawFilters is Map<String, dynamic>) {
      parsedFilters = rawFilters;
    } else if (rawFilters is Map) {
      parsedFilters = Map<String, dynamic>.from(rawFilters);
    }

    return ApiResponse(
      statusCode: statusCode,
      status: (json['status'] ?? '').toString(),
      message: json['message']?.toString(),
      data: json['data'],
      total: parsedTotal,
      filters: parsedFilters,
      rawBody: json,
    );
  }

  final int statusCode;
  final String status;
  final String? message;
  final Object? data;
  final int? total;
  final Map<String, dynamic>? filters;
  final Map<String, dynamic> rawBody;

  bool get isSuccess =>
      status == 'success' && statusCode >= 200 && statusCode < 300;

  /// Mengambil `data` sebagai `Map<String, dynamic>` (aman untuk endpoint Auth, Profil, & Pesanan).
  Map<String, dynamic> get dataAsMap {
    final current = data;
    if (current is Map<String, dynamic>) {
      return current;
    }
    if (current is Map) {
      return Map<String, dynamic>.from(current);
    }
    return const <String, dynamic>{};
  }

  /// Mengambil `data` sebagai `List<Map<String, dynamic>>` (aman untuk `GET /api/produk.php`).
  List<Map<String, dynamic>> get dataAsMapList {
    final current = data;
    if (current is! List) {
      return const <Map<String, dynamic>>[];
    }

    return current
        .whereType<Map>()
        .map((item) => Map<String, dynamic>.from(item))
        .toList(growable: false);
  }
}
