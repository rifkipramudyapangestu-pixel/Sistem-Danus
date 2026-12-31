import 'dart:convert';

import 'package:danusgo_mobile/core/danus_core.dart';
import 'package:danusgo_mobile/features/catalog/models/product_model.dart';
import 'package:danusgo_mobile/features/catalog/services/product_repository.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

void main() {
  group('ProductModel', () {
    test('mem-parse JSON GET /api/produk.php dan menyelesaikan URL foto', () {
      final product = ProductModel.fromJson(<String, dynamic>{
        'id': 12,
        'seller_id': 2,
        'nama_organisasi_penjual': 'HIMATIK PNC',
        'nama_produk': 'Risol Mayo Pedas',
        'kategori': 'Camilan',
        'harga': 5000,
        'lokasi_gedung': 'Gedung Kuliah Bersama',
        'foto_path': 'uploads/products/prd_abc123.jpg',
        'status_ketersediaan': 'Ready',
        'deskripsi': 'Risol isi smoked beef dan mayo pedas.',
        'created_at': '2026-12-28 08:00:00',
        'updated_at': '2026-12-28 09:00:00',
      });

      expect(product.id, 12);
      expect(product.sellerId, 2);
      expect(product.namaOrganisasiPenjual, 'HIMATIK PNC');
      expect(product.namaProduk, 'Risol Mayo Pedas');
      expect(product.kategori, 'Camilan');
      expect(product.harga, 5000);
      expect(product.formattedPrice, 'Rp 5.000');
      expect(product.lokasiGedung, 'Gedung Kuliah Bersama');
      expect(product.isReady, isTrue);
      expect(product.isPreOrder, isFalse);
      expect(
        product.resolvePhotoUrl(apiBaseUrl: 'http://10.0.2.2/Sistem-Danus/api'),
        'http://10.0.2.2/Sistem-Danus/uploads/products/prd_abc123.jpg',
      );
      expect(product.toJson()['id'], 12);
    });

    test('aman terhadap nilai string numerik dan deskripsi null', () {
      final product = ProductModel.fromJson(<String, dynamic>{
        'id': '99',
        'seller_id': '4',
        'harga': '15000',
        'status_ketersediaan': 'PO',
        'foto_path': '',
        'deskripsi': null,
      });

      expect(product.id, 99);
      expect(product.sellerId, 4);
      expect(product.harga, 15000);
      expect(product.isPreOrder, isTrue);
      expect(product.photoUrl, isEmpty);
      expect(product.deskripsi, isNull);
    });
  });

  group('ProductFilter & ProductRepository', () {
    test('mengirim query filter non-kosong ke GET /api/produk.php', () async {
      final mockHttp = MockClient((request) async {
        expect(request.method, 'GET');
        expect(request.url.path, endsWith('/Sistem-Danus/api/produk.php'));
        expect(
          request.url.queryParameters,
          equals(<String, String>{
            'q': 'risol',
            'kategori': 'Camilan',
            'lokasi_gedung': 'GKB',
            'status': 'Ready',
          }),
        );

        return http.Response.bytes(
          utf8.encode(
            jsonEncode(<String, dynamic>{
              'status': 'success',
              'total': 1,
              'filters': <String, dynamic>{
                'q': 'risol',
                'kategori': 'Camilan',
                'lokasi_gedung': 'GKB',
                'status': 'Ready',
                'seller_id': null,
              },
              'data': <Map<String, dynamic>>[
                <String, dynamic>{
                  'id': 1,
                  'seller_id': 2,
                  'nama_organisasi_penjual': 'BEM PNC',
                  'nama_produk': 'Risol Sayur',
                  'kategori': 'Camilan',
                  'harga': 3500,
                  'lokasi_gedung': 'GKB Lt. 1',
                  'foto_path': 'uploads/products/risol_sayur.jpg',
                  'status_ketersediaan': 'Ready',
                  'deskripsi': null,
                  'created_at': '2026-12-28 08:00:00',
                  'updated_at': '2026-12-28 08:00:00',
                },
              ],
            }),
          ),
          200,
          headers: <String, String>{
            'content-type': 'application/json; charset=utf-8',
          },
        );
      });

      final apiClient = ApiClient(
        baseUrl: 'http://10.0.2.2/Sistem-Danus/api',
        httpClient: mockHttp,
        tokenStorage: TokenStorage(store: InMemorySecureKeyValueStore()),
      );
      final repository = ProductRepository(apiClient: apiClient);

      final result = await repository.fetchCatalog(
        filter: const ProductFilter(
          query: '  risol  ',
          kategori: 'Camilan',
          lokasiGedung: 'GKB',
          status: 'Ready',
        ),
      );

      expect(result.total, 1);
      expect(result.products, hasLength(1));
      expect(result.products.first.namaProduk, 'Risol Sayur');
      expect(
        result.products.first.photoUrl,
        'http://10.0.2.2/Sistem-Danus/uploads/products/risol_sayur.jpg',
      );
    });
  });
}
