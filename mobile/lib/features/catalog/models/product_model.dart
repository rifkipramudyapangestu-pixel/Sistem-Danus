import '../../../core/config/api_config.dart';
import '../../../core/theme/app_theme.dart';

/// Filter query untuk endpoint publik `GET /api/produk.php` (`R-03`, `R-04`, `R-10`).
class ProductFilter {
  const ProductFilter({
    this.query,
    this.kategori,
    this.lokasiGedung,
    this.status,
    this.sellerId,
  });

  final String? query;
  final String? kategori;
  final String? lokasiGedung;
  final String? status;
  final int? sellerId;

  bool get isEmpty =>
      _isBlank(query) &&
      _isBlank(kategori) &&
      _isBlank(lokasiGedung) &&
      _isBlank(status) &&
      sellerId == null;

  ProductFilter copyWith({
    String? query,
    String? kategori,
    String? lokasiGedung,
    String? status,
    int? sellerId,
    bool clearQuery = false,
    bool clearKategori = false,
    bool clearLokasiGedung = false,
    bool clearStatus = false,
    bool clearSellerId = false,
  }) {
    return ProductFilter(
      query: clearQuery ? null : (query ?? this.query),
      kategori: clearKategori ? null : (kategori ?? this.kategori),
      lokasiGedung:
          clearLokasiGedung ? null : (lokasiGedung ?? this.lokasiGedung),
      status: clearStatus ? null : (status ?? this.status),
      sellerId: clearSellerId ? null : (sellerId ?? this.sellerId),
    );
  }

  /// Menyusun peta query parameter non-kosong untuk `GET /api/produk.php`.
  Map<String, Object?> toQueryParameters() {
    return <String, Object?>{
      if (!_isBlank(query)) 'q': query!.trim(),
      if (!_isBlank(kategori)) 'kategori': kategori!.trim(),
      if (!_isBlank(lokasiGedung)) 'lokasi_gedung': lokasiGedung!.trim(),
      if (!_isBlank(status)) 'status': status!.trim(),
      if (sellerId != null) 'seller_id': sellerId,
    };
  }

  static bool _isBlank(String? value) => value == null || value.trim().isEmpty;
}

/// Hasil lengkap dari endpoint `GET /api/produk.php`.
class ProductCatalogResult {
  const ProductCatalogResult({
    required this.products,
    required this.total,
    this.filters = const <String, dynamic>{},
  });

  final List<ProductModel> products;
  final int total;
  final Map<String, dynamic> filters;
}

/// Model data produk e-katalog DanusGo yang memetakan respons JSON
/// dari `GET /api/produk.php` (`WP 1.3.3`, `R-03`, `R-04`, `R-10`).
class ProductModel {
  const ProductModel({
    required this.id,
    required this.sellerId,
    required this.namaOrganisasiPenjual,
    required this.namaProduk,
    required this.kategori,
    required this.harga,
    required this.lokasiGedung,
    required this.fotoPath,
    required this.statusKetersediaan,
    this.deskripsi,
    required this.createdAt,
    required this.updatedAt,
  });

  /// Daftar kategori resmi selaras dengan `DANUS_PRODUCT_CATEGORIES` di backend PHP.
  static const List<String> allowedCategories = <String>[
    'Makanan Berat',
    'Camilan',
    'Minuman',
    'Merchandise',
  ];

  /// Daftar status ketersediaan resmi selaras dengan `DANUS_PRODUCT_STATUSES` di backend PHP.
  static const List<String> allowedStatuses = <String>[
    'Ready',
    'PO',
  ];

  factory ProductModel.fromJson(Map<String, dynamic> json) {
    final rawDeskripsi = json['deskripsi']?.toString().trim();

    return ProductModel(
      id: _parseInt(json['id']),
      sellerId: _parseInt(json['seller_id']),
      namaOrganisasiPenjual: _parseNonEmptyString(
        json['nama_organisasi_penjual'],
        fallback: 'ORMAWA / UKM',
      ),
      namaProduk: _parseNonEmptyString(
        json['nama_produk'],
        fallback: 'Produk Danus',
      ),
      kategori: _parseNonEmptyString(
        json['kategori'],
        fallback: 'Camilan',
      ),
      harga: _parseInt(json['harga']),
      lokasiGedung: _parseNonEmptyString(
        json['lokasi_gedung'],
        fallback: 'Area Kampus',
      ),
      fotoPath: (json['foto_path'] ?? '').toString().trim(),
      statusKetersediaan: _parseNonEmptyString(
        json['status_ketersediaan'],
        fallback: 'Ready',
      ),
      deskripsi:
          (rawDeskripsi != null && rawDeskripsi.isNotEmpty) ? rawDeskripsi : null,
      createdAt: (json['created_at'] ?? '').toString(),
      updatedAt: (json['updated_at'] ?? '').toString(),
    );
  }

  final int id;
  final int sellerId;
  final String namaOrganisasiPenjual;
  final String namaProduk;
  final String kategori;
  final int harga;
  final String lokasiGedung;
  final String fotoPath;
  final String statusKetersediaan;
  final String? deskripsi;
  final String createdAt;
  final String updatedAt;

  /// URL foto absolut siap pakai untuk widget `Image.network` melalui [ApiConfig.resolveAssetUrl].
  String get photoUrl => resolvePhotoUrl();

  /// Resolusi URL foto dengan dukungan override Base URL (berguna saat pengujian / staging).
  String resolvePhotoUrl({String? apiBaseUrl}) {
    return ApiConfig.resolveAssetUrl(fotoPath, apiBaseUrl: apiBaseUrl);
  }

  /// Nominal harga terformat Rupiah Indonesia (contoh: `Rp 12.000`).
  String get formattedPrice => AppTypography.formatRupiah(harga);

  bool get isReady => statusKetersediaan.trim().toLowerCase() == 'ready';
  bool get isPreOrder => statusKetersediaan.trim().toLowerCase() == 'po';

  Map<String, dynamic> toJson() {
    return <String, dynamic>{
      'id': id,
      'seller_id': sellerId,
      'nama_organisasi_penjual': namaOrganisasiPenjual,
      'nama_produk': namaProduk,
      'kategori': kategori,
      'harga': harga,
      'lokasi_gedung': lokasiGedung,
      'foto_path': fotoPath,
      'status_ketersediaan': statusKetersediaan,
      'deskripsi': deskripsi,
      'created_at': createdAt,
      'updated_at': updatedAt,
    };
  }

  static int _parseInt(Object? raw) {
    return switch (raw) {
      final int value => value,
      final num value => value.toInt(),
      final String value => int.tryParse(value.trim()) ?? 0,
      _ => 0,
    };
  }

  static String _parseNonEmptyString(Object? raw, {required String fallback}) {
    final text = raw?.toString().trim() ?? '';
    return text.isNotEmpty ? text : fallback;
  }
}
