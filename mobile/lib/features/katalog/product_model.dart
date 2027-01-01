import '../../core/config/api_config.dart';

/// Konstanta kategori dan status resmi E-Katalog DanusGo
/// (selaras `includes/product_helper.php` dan `api/produk.php`).
abstract final class CatalogConstants {
  static const List<String> categories = <String>[
    'Makanan Berat',
    'Camilan',
    'Minuman',
    'Merchandise',
  ];

  static const List<String> statuses = <String>[
    'Ready',
    'PO',
  ];
}

/// Model data produk publik hasil `GET /api/produk.php` (Tahap M-4).
class CatalogProduct {
  const CatalogProduct({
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
    this.createdAt,
    this.updatedAt,
  });

  factory CatalogProduct.fromJson(Map<String, dynamic> json) {
    final int parsedId = _parseInt(json['id']);
    final int parsedSellerId = _parseInt(json['seller_id']);
    final int parsedHarga = _parseInt(json['harga']);
    final String rawDeskripsi = (json['deskripsi'] ?? '').toString().trim();

    return CatalogProduct(
      id: parsedId,
      sellerId: parsedSellerId,
      namaOrganisasiPenjual:
          (json['nama_organisasi_penjual'] ?? 'ORMAWA / UKM').toString().trim(),
      namaProduk: (json['nama_produk'] ?? 'Produk Danus').toString().trim(),
      kategori: (json['kategori'] ?? 'Danus').toString().trim(),
      harga: parsedHarga,
      lokasiGedung:
          (json['lokasi_gedung'] ?? 'Area Kampus').toString().trim(),
      fotoPath: (json['foto_path'] ?? '').toString().trim(),
      statusKetersediaan:
          (json['status_ketersediaan'] ?? 'Ready').toString().trim(),
      deskripsi: rawDeskripsi.isEmpty ? null : rawDeskripsi,
      createdAt: json['created_at']?.toString(),
      updatedAt: json['updated_at']?.toString(),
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
  final String? createdAt;
  final String? updatedAt;

  /// Menghasilkan URL lengkap foto produk menggunakan [ApiConfig.resolveAssetUrl].
  String resolvedPhotoUrl({String? apiBaseUrl}) {
    if (fotoPath.isEmpty) {
      return '';
    }
    return ApiConfig.resolveAssetUrl(fotoPath, apiBaseUrl: apiBaseUrl);
  }

  static int _parseInt(Object? raw) {
    return switch (raw) {
      final int value => value,
      final num value => value.toInt(),
      final String value => int.tryParse(value) ?? 0,
      _ => 0,
    };
  }
}
