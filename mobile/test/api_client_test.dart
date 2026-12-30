import 'dart:convert';

import 'package:danusgo_mobile/core/danus_core.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

void main() {
  const validToken =
      'f0e1d2c3b4a5968778695a4b3c2d1e0ff0e1d2c3b4a5968778695a4b3c2d1e0f';

  group('ApiConfig', () {
    test('menyusun URI filter tanpa menyertakan parameter null atau kosong', () {
      final uri = ApiConfig.buildUri(
        ApiConfig.produkEndpoint,
        overrideBaseUrl: 'http://10.0.2.2/Sistem-Danus/api/',
        queryParameters: <String, Object?>{
          'kategori': 'Makanan Berat',
          'status': 'Ready',
          'q': '   ',
          'seller_id': null,
        },
      );

      expect(
        uri.toString(),
        equals(
          'http://10.0.2.2/Sistem-Danus/api/produk.php'
          '?kategori=Makanan+Berat&status=Ready',
        ),
      );
    });

    test('resolveAssetUrl mengubah foto_path relatif menjadi URL publik', () {
      expect(
        ApiConfig.resolveAssetUrl(
          'uploads/products/prod_01.jpg',
          apiBaseUrl: 'http://10.0.2.2/Sistem-Danus/api',
        ),
        equals('http://10.0.2.2/Sistem-Danus/uploads/products/prod_01.jpg'),
      );

      expect(
        ApiConfig.resolveAssetUrl('https://cdn.danusgo.ac.id/img/a.webp'),
        equals('https://cdn.danusgo.ac.id/img/a.webp'),
      );
    });
  });

  group('ApiClient (WP 1.4.2, R-10, DD-06, SR-08)', () {
    test('fetchPublicCatalog mem-parse daftar produk GET /api/produk.php', () async {
      final mockHttp = MockClient((request) async {
        expect(request.method, equals('GET'));
        expect(request.url.path, endsWith('/Sistem-Danus/api/produk.php'));
        expect(request.url.queryParameters['status'], equals('Ready'));
        expect(request.headers.containsKey('Authorization'), isFalse);

        final payload = jsonEncode(<String, dynamic>{
          'status': 'success',
          'total': 1,
          'filters': <String, dynamic>{'status': 'Ready'},
          'data': <Map<String, dynamic>>[
            <String, dynamic>{
              'id': 11,
              'seller_id': 1,
              'nama_organisasi_penjual': 'HIMATIK PNC',
              'nama_produk': 'Risol Mayo Pedas',
              'kategori': 'Camilan',
              'harga': 3500,
              'lokasi_gedung': 'Gedung Kuliah Bersama (GKB)',
              'foto_path': 'uploads/products/risol.jpg',
              'status_ketersediaan': 'Ready',
            },
          ],
        });

        return http.Response.bytes(
          utf8.encode(payload),
          200,
          headers: <String, String>{
            'content-type': 'application/json; charset=utf-8',
          },
        );
      });

      final client = ApiClient(
        baseUrl: 'http://10.0.2.2/Sistem-Danus/api',
        httpClient: mockHttp,
        tokenStorage: TokenStorage(store: InMemorySecureKeyValueStore()),
      );

      final response = await client.fetchPublicCatalog(status: 'Ready');
      expect(response.isSuccess, isTrue);
      expect(response.total, equals(1));
      expect(response.dataAsMapList, hasLength(1));
      expect(
        response.dataAsMapList.first['nama_produk'],
        equals('Risol Mayo Pedas'),
      );
    });

    test('menyisipkan header Authorization Bearer otomatis saat requiresAuth true', () async {
      final tokenStorage = TokenStorage(store: InMemorySecureKeyValueStore());
      await tokenStorage.saveSession(accessToken: validToken);

      final mockHttp = MockClient((request) async {
        expect(
          request.headers['Authorization'],
          equals('Bearer $validToken'),
        );
        expect(
          request.headers['Content-Type'],
          contains('application/json'),
        );

        final sentBody = jsonDecode(request.body) as Map<String, dynamic>;
        expect(sentBody['titik_cod'], equals('Lobby GKB Lt. 1'));

        return http.Response(
          jsonEncode(<String, dynamic>{
            'status': 'success',
            'message': 'Pesanan COD berhasil dibuat.',
            'data': <String, dynamic>{'total_orders_created': 1},
          }),
          201,
        );
      });

      final client = ApiClient(
        httpClient: mockHttp,
        tokenStorage: tokenStorage,
      );

      final res = await client.post(
        ApiConfig.pesananCheckoutEndpoint,
        requiresAuth: true,
        body: <String, Object?>{
          'titik_cod': 'Lobby GKB Lt. 1',
          'items': <Map<String, int>>[
            <String, int>{'product_id': 1, 'qty': 2},
          ],
        },
      );

      expect(res.statusCode, equals(201));
      expect(res.dataAsMap['total_orders_created'], equals(1));
    });

    test('menangani auto-logout (clearSession + onUnauthorized) saat server merespons 401', () async {
      final tokenStorage = TokenStorage(store: InMemorySecureKeyValueStore());
      await tokenStorage.saveSession(accessToken: validToken);

      var unauthorizedCallbackCount = 0;

      final mockHttp = MockClient((_) async {
        return http.Response(
          jsonEncode(<String, dynamic>{
            'status': 'error',
            'message': 'Token autentikasi tidak valid atau telah berakhir.',
          }),
          401,
        );
      });

      final client = ApiClient(
        httpClient: mockHttp,
        tokenStorage: tokenStorage,
        onUnauthorized: (_) {
          unauthorizedCallbackCount++;
        },
      );

      await expectLater(
        () => client.get(
          ApiConfig.pembeliProfilEndpoint,
          requiresAuth: true,
        ),
        throwsA(
          isA<ApiException>()
              .having((e) => e.isUnauthorized, 'isUnauthorized', isTrue)
              .having((e) => e.statusCode, 'statusCode', 401),
        ),
      );

      expect(await tokenStorage.hasSession(), isFalse);
      expect(unauthorizedCallbackCount, equals(1));
    });

    test('401 saat login gagal (tanpa sesi aktif) tidak memicu redirect auto-logout palsu', () async {
      final tokenStorage = TokenStorage(store: InMemorySecureKeyValueStore());
      var unauthorizedTriggered = false;

      final mockHttp = MockClient((_) async {
        return http.Response(
          jsonEncode(<String, dynamic>{
            'status': 'error',
            'message': 'Email atau kata sandi salah.',
          }),
          401,
        );
      });

      final client = ApiClient(
        httpClient: mockHttp,
        tokenStorage: tokenStorage,
        onUnauthorized: (_) {
          unauthorizedTriggered = true;
        },
      );

      await expectLater(
        () => client.post(
          ApiConfig.pembeliLoginEndpoint,
          body: <String, Object?>{
            'email': 'uji_pembeli1@danusgo.ac.id',
            'password': 'SalahPassword',
          },
        ),
        throwsA(
          isA<ApiException>().having(
            (e) => e.message,
            'pesan generik anti-enumerasi',
            'Email atau kata sandi salah.',
          ),
        ),
      );

      expect(unauthorizedTriggered, isFalse);
    });

    test('mem-parse fieldErrors HTTP 400 dan durasi lockout HTTP 429', () async {
      final mock400 = MockClient((_) async {
        return http.Response(
          jsonEncode(<String, dynamic>{
            'status': 'error',
            'message': 'Data yang dikirim tidak valid.',
            'errors': <String, String>{
              'email': 'Email wajib diisi.',
              'password': 'Kata sandi wajib diisi.',
            },
          }),
          400,
        );
      });

      final client400 = ApiClient(
        httpClient: mock400,
        tokenStorage: TokenStorage(store: InMemorySecureKeyValueStore()),
      );

      await expectLater(
        () => client400.post(ApiConfig.pembeliLoginEndpoint),
        throwsA(
          isA<ApiException>()
              .having((e) => e.isValidationError, 'isValidationError', isTrue)
              .having(
                (e) => e.fieldErrors['email'],
                'error email',
                'Email wajib diisi.',
              ),
        ),
      );

      final mock429 = MockClient((_) async {
        return http.Response(
          jsonEncode(<String, dynamic>{
            'status': 'error',
            'message':
                'Terlalu banyak percobaan login gagal. Akun Anda dikunci sementara selama 15 menit.',
            'retry_after_seconds': 895,
          }),
          429,
          headers: <String, String>{'Retry-After': '895'},
        );
      });

      final client429 = ApiClient(
        httpClient: mock429,
        tokenStorage: TokenStorage(store: InMemorySecureKeyValueStore()),
      );

      await expectLater(
        () => client429.post(ApiConfig.pembeliLoginEndpoint),
        throwsA(
          isA<ApiException>()
              .having((e) => e.isRateLimited, 'isRateLimited', isTrue)
              .having((e) => e.retryAfterSeconds, 'retryAfterSeconds', 895)
              .having(
                (e) => e.retryAfterMinutesRounded,
                'retryAfterMinutesRounded',
                15,
              ),
        ),
      );
    });

    test('menyembunyikan exception jaringan mentah di balik pesan aman SR-08', () async {
      final mockOffline = MockClient((_) async {
        throw http.ClientException('Connection refused 10.0.2.2:80');
      });

      final client = ApiClient(
        httpClient: mockOffline,
        tokenStorage: TokenStorage(store: InMemorySecureKeyValueStore()),
      );

      await expectLater(
        () => client.fetchPublicCatalog(),
        throwsA(
          isA<ApiException>()
              .having((e) => e.isNetworkError, 'isNetworkError', isTrue)
              .having(
                (e) => e.message.contains('10.0.2.2'),
                'tidak membocorkan IP/detail soket internal',
                isFalse,
              ),
        ),
      );
    });
  });
}
