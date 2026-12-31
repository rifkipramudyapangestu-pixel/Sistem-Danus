import '../../../core/network/api_client.dart';
import '../models/product_model.dart';

/// Repository pemanggil endpoint publik E-Katalog `GET /api/produk.php`
/// dengan dukungan query filter hyper-local (`?q=&kategori=&lokasi_gedung=&status=`).
class ProductRepository {
  const ProductRepository({required this.apiClient});

  final ApiClient apiClient;

  /// Mengambil daftar produk beserta metadata `total` dan `filters` dari server.
  Future<ProductCatalogResult> fetchCatalog({ProductFilter? filter}) async {
    final activeFilter = filter ?? const ProductFilter();
    final response = await apiClient.fetchPublicCatalog(
      query: activeFilter.query,
      kategori: activeFilter.kategori,
      lokasiGedung: activeFilter.lokasiGedung,
      status: activeFilter.status,
      sellerId: activeFilter.sellerId,
    );

    final products = response.dataAsMapList
        .map(ProductModel.fromJson)
        .toList(growable: false);

    return ProductCatalogResult(
      products: products,
      total: response.total ?? products.length,
      filters: response.filters ?? const <String, dynamic>{},
    );
  }

  /// Helper praktis untuk langsung mengambil `List<ProductModel>` dengan parameter filter opsional.
  Future<List<ProductModel>> fetchProducts({
    String? query,
    String? kategori,
    String? lokasiGedung,
    String? status,
    int? sellerId,
  }) async {
    final result = await fetchCatalog(
      filter: ProductFilter(
        query: query,
        kategori: kategori,
        lokasiGedung: lokasiGedung,
        status: status,
        sellerId: sellerId,
      ),
    );
    return result.products;
  }
}
