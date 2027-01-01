import 'dart:convert';

import 'package:danusgo_mobile/core/danus_core.dart';
import 'package:danusgo_mobile/features/auth/login_screen.dart';
import 'package:danusgo_mobile/features/auth/register_screen.dart';
import 'package:danusgo_mobile/features/katalog/product_detail_screen.dart';
import 'package:danusgo_mobile/features/katalog/product_model.dart';
import 'package:danusgo_mobile/main.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:material_ui/material_ui.dart';

void main() {
  setUpAll(() {
    AppTypography.useGoogleFonts = false;
  });

  tearDownAll(() {
    AppTypography.useGoogleFonts = true;
  });

  Map<String, dynamic> sampleProduct({
    int id = 1,
    String nama = 'Risol Mayo Keju',
    String kategori = 'Camilan',
    String status = 'Ready',
    String lokasi = 'Gedung TI Lt. 2',
    int harga = 5000,
    String deskripsi = 'Risol isi mayo, telur, dan smoked beef.',
  }) {
    return <String, dynamic>{
      'id': id,
      'seller_id': 1,
      'nama_organisasi_penjual': 'HMTI PNC',
      'nama_produk': nama,
      'kategori': kategori,
      'harga': harga,
      'lokasi_gedung': lokasi,
      'foto_path': '',
      'status_ketersediaan': status,
      'deskripsi': deskripsi,
    };
  }

  group('LoginScreen (Tahap M-4)', () {
    testWidgets('menangani 401 generik, 403 penjual, 429 lockout, dan login 200', (
      WidgetTester tester,
    ) async {
      addTearDown(() {
        tester.view.resetPhysicalSize();
        tester.view.resetDevicePixelRatio();
      });
      tester.view.physicalSize = const Size(412, 1100);
      tester.view.devicePixelRatio = 1.0;

      final tokenStorage = TokenStorage(store: InMemorySecureKeyValueStore());
      var mode = '401';

      final mockHttp = MockClient((request) async {
        expect(request.url.path, endsWith('/pembeli_login.php'));
        return switch (mode) {
          '401' => http.Response(
            jsonEncode(<String, dynamic>{
              'status': 'error',
              'message': 'Email atau kata sandi salah.',
            }),
            401,
          ),
          '403' => http.Response(
            jsonEncode(<String, dynamic>{
              'status': 'error',
              'message':
                  'Akses ditolak. Akun penjual hanya dapat masuk melalui Web Dashboard Penjual.',
            }),
            403,
          ),
          '429' => http.Response(
            jsonEncode(<String, dynamic>{
              'status': 'error',
              'message': 'Akun dikunci sementara.',
              'retry_after_seconds': 900,
            }),
            429,
          ),
          _ => http.Response(
            jsonEncode(<String, dynamic>{
              'status': 'success',
              'message': 'Login berhasil.',
              'data': <String, dynamic>{
                'token_type': 'Bearer',
                'access_token': 'c' * 64,
                'expires_at': '2099-12-31 23:59:59',
                'user': <String, dynamic>{
                  'id': 3,
                  'nama_lengkap': 'Uji Pembeli 1',
                  'email': 'uji_pembeli1@danusgo.ac.id',
                  'no_wa': '081234560003',
                  'role': 'pembeli',
                },
              },
            }),
            200,
          ),
        };
      });

      final apiClient = ApiClient(
        baseUrl: 'http://10.0.2.2/Sistem-Danus/api',
        httpClient: mockHttp,
        tokenStorage: tokenStorage,
      );

      BuyerSessionUser? loggedUser;
      await tester.pumpWidget(
        MaterialApp(
          theme: AppTheme.lightTheme,
          home: LoginScreen(
            apiClient: apiClient,
            onLoginSuccess: (user) async {
              loggedUser = user;
            },
          ),
        ),
      );

      await tester.enterText(
        find.widgetWithText(TextFormField, 'Email'),
        'uji_pembeli1@danusgo.ac.id',
      );
      await tester.enterText(
        find.widgetWithText(TextFormField, 'Kata Sandi'),
        'Salah1234',
      );

      await tester.tap(find.widgetWithText(FilledButton, 'Masuk'));
      await tester.pumpAndSettle();
      expect(find.text('Email atau kata sandi salah.'), findsOneWidget);

      mode = '403';
      await tester.tap(find.widgetWithText(FilledButton, 'Masuk'));
      await tester.pumpAndSettle();
      expect(find.textContaining('Akun penjual hanya dapat masuk'), findsOneWidget);

      mode = '429';
      await tester.tap(find.widgetWithText(FilledButton, 'Masuk'));
      await tester.pumpAndSettle();
      expect(find.textContaining('15 menit'), findsWidgets);

      mode = '200';
      await tester.tap(find.widgetWithText(FilledButton, 'Masuk'));
      await tester.pumpAndSettle();
      expect(await tokenStorage.hasSession(), isTrue);
      expect(loggedUser?.namaLengkap, 'Uji Pembeli 1');
    });
  });

  group('RegisterScreen (Tahap M-4)', () {
    testWidgets('memvalidasi kata sandi >= 8 karakter dan berhasil 201', (
      WidgetTester tester,
    ) async {
      addTearDown(() {
        tester.view.resetPhysicalSize();
        tester.view.resetDevicePixelRatio();
      });
      tester.view.physicalSize = const Size(412, 1200);
      tester.view.devicePixelRatio = 1.0;

      final tokenStorage = TokenStorage(store: InMemorySecureKeyValueStore());
      final mockHttp = MockClient((request) async {
        expect(request.url.path, endsWith('/pembeli_register.php'));
        final body = jsonDecode(request.body) as Map<String, dynamic>;
        expect(body['email'], 'budi@danusgo.ac.id');
        expect(body['no_wa'], '081234567890');
        return http.Response(
          jsonEncode(<String, dynamic>{
            'status': 'success',
            'message': 'Registrasi akun pembeli berhasil.',
            'data': <String, dynamic>{
              'user': <String, dynamic>{
                'id': 9,
                'nama_lengkap': 'Budi Mahasiswa',
                'email': 'budi@danusgo.ac.id',
                'no_wa': '081234567890',
                'role': 'pembeli',
              },
            },
          }),
          201,
        );
      });

      final apiClient = ApiClient(
        baseUrl: 'http://10.0.2.2/Sistem-Danus/api',
        httpClient: mockHttp,
        tokenStorage: tokenStorage,
      );

      String? registeredEmail;
      await tester.pumpWidget(
        MaterialApp(
          theme: AppTheme.lightTheme,
          home: RegisterScreen(
            apiClient: apiClient,
            onRegisterSuccess: (email, _) {
              registeredEmail = email;
            },
          ),
        ),
      );

      await tester.enterText(
        find.widgetWithText(TextFormField, 'Nama Lengkap'),
        'Budi Mahasiswa',
      );
      await tester.enterText(
        find.widgetWithText(TextFormField, 'Email'),
        'budi@danusgo.ac.id',
      );
      await tester.enterText(
        find.widgetWithText(TextFormField, 'Nomor WhatsApp COD'),
        '0812-3456-7890',
      );
      await tester.enterText(
        find.widgetWithText(TextFormField, 'Kata Sandi'),
        'Danus26',
      );
      await tester.enterText(
        find.widgetWithText(TextFormField, 'Konfirmasi Kata Sandi'),
        'Beda1234',
      );

      await tester.ensureVisible(
        find.widgetWithText(FilledButton, 'Daftar Akun Baru'),
      );
      await tester.tap(find.widgetWithText(FilledButton, 'Daftar Akun Baru'));
      await tester.pumpAndSettle();

      expect(find.text('Kata sandi minimal harus 8 karakter.'), findsOneWidget);
      expect(find.text('Konfirmasi kata sandi tidak cocok.'), findsOneWidget);
      expect(registeredEmail, isNull);

      await tester.enterText(
        find.widgetWithText(TextFormField, 'Kata Sandi'),
        'Danus#2026',
      );
      await tester.enterText(
        find.widgetWithText(TextFormField, 'Konfirmasi Kata Sandi'),
        'Danus#2026',
      );

      await tester.ensureVisible(
        find.widgetWithText(FilledButton, 'Daftar Akun Baru'),
      );
      await tester.tap(find.widgetWithText(FilledButton, 'Daftar Akun Baru'));
      await tester.pumpAndSettle();

      expect(registeredEmail, 'budi@danusgo.ac.id');
    });
  });

  group('KatalogTab & ProductDetailScreen (Tahap M-4)', () {
    testWidgets(
      'mendukung search, filter kategori/status, empty state reset, dan buka detail produk',
      (WidgetTester tester) async {
        addTearDown(() {
          tester.view.resetPhysicalSize();
          tester.view.resetDevicePixelRatio();
        });
        tester.view.physicalSize = const Size(412, 1200);
        tester.view.devicePixelRatio = 1.0;

        final requests = <Uri>[];
        final tokenStorage = TokenStorage(store: InMemorySecureKeyValueStore());
        final mockHttp = MockClient((request) async {
          requests.add(request.url);
          final q = request.url.queryParameters['q'] ?? '';
          final kategori = request.url.queryParameters['kategori'] ?? '';
          final status = request.url.queryParameters['status'] ?? '';

          final all = <Map<String, dynamic>>[
            sampleProduct(
              id: 1,
              nama: 'Risol Mayo Keju',
              kategori: 'Camilan',
              status: 'Ready',
              lokasi: 'Gedung TI Lt. 2',
              harga: 5000,
              deskripsi: 'Risol renyah isi mayo dan smoked beef.',
            ),
            sampleProduct(
              id: 2,
              nama: 'Es Kopi Susu Gula Aren',
              kategori: 'Minuman',
              status: 'PO',
              lokasi: 'Gedung GKB',
              harga: 10000,
              deskripsi: 'Kopi susu arabika segar siap PO.',
            ),
          ];

          final filtered = all.where((item) {
            final matchQ = q.isEmpty ||
                item['nama_produk'].toString().toLowerCase().contains(
                  q.toLowerCase(),
                ) ||
                item['lokasi_gedung'].toString().toLowerCase().contains(
                  q.toLowerCase(),
                );
            final matchCat =
                kategori.isEmpty || item['kategori'] == kategori;
            final matchStatus =
                status.isEmpty || item['status_ketersediaan'] == status;
            return matchQ && matchCat && matchStatus;
          }).toList();

          return http.Response(
            jsonEncode(<String, dynamic>{
              'status': 'success',
              'total': filtered.length,
              'data': filtered,
            }),
            200,
          );
        });

        final apiClient = ApiClient(
          baseUrl: 'http://10.0.2.2/Sistem-Danus/api',
          httpClient: mockHttp,
          tokenStorage: tokenStorage,
        );

        await tester.pumpWidget(
          DanusGoApp(apiClient: apiClient, tokenStorage: tokenStorage),
        );
        await tester.pumpAndSettle();

        await tester.tap(find.text('Jelajahi Katalog Publik'));
        await tester.pumpAndSettle();

        expect(find.text('Risol Mayo Keju'), findsOneWidget);
        expect(find.text('Es Kopi Susu Gula Aren'), findsOneWidget);

        // Filter kategori Camilan
        await tester.tap(find.widgetWithText(ChoiceChip, 'Camilan'));
        await tester.pumpAndSettle();
        expect(find.text('Risol Mayo Keju'), findsOneWidget);
        expect(find.text('Es Kopi Susu Gula Aren'), findsNothing);
        expect(requests.last.queryParameters['kategori'], 'Camilan');

        // Filter status PO -> hasil kosong, tampil Reset Filter
        await tester.tap(find.widgetWithText(ChoiceChip, 'PO').first);
        await tester.pumpAndSettle();
        expect(find.text('Produk Tidak Ditemukan'), findsOneWidget);

        await tester.tap(find.widgetWithText(FilledButton, 'Reset Filter'));
        await tester.pumpAndSettle();
        expect(find.text('Risol Mayo Keju'), findsOneWidget);
        expect(find.text('Es Kopi Susu Gula Aren'), findsOneWidget);

        // Buka detail produk
        await tester.ensureVisible(find.text('Risol Mayo Keju'));
        await tester.tap(find.text('Risol Mayo Keju'));
        await tester.pumpAndSettle();

        expect(find.text('Detail Produk'), findsOneWidget);
        expect(
          find.text('Risol renyah isi mayo dan smoked beef.'),
          findsOneWidget,
        );
        expect(find.text('Tambah'), findsOneWidget);
      },
    );

    testWidgets(
      'bebas overflow pada layar 320x568 dan 412x915 untuk Detail Produk',
      (WidgetTester tester) async {
        addTearDown(() {
          tester.view.resetPhysicalSize();
          tester.view.resetDevicePixelRatio();
        });

        final product = CatalogProduct.fromJson(
          sampleProduct(
            nama: 'Paket Nasi Ayam Geprek Komplit Sambal Matah',
            deskripsi: 'Lengkap nasi hangat, lalapan, dan es teh manis.',
          ),
        );

        for (final size in <Size>[const Size(320, 568), const Size(412, 915)]) {
          tester.view.physicalSize = size;
          tester.view.devicePixelRatio = 1.0;

          await tester.pumpWidget(
            MaterialApp(
              theme: AppTheme.lightTheme,
              home: ProductDetailScreen(
                product: product,
                apiBaseUrl: 'http://10.0.2.2/Sistem-Danus/api',
                isAuthenticated: true,
              ),
            ),
          );
          await tester.pumpAndSettle();
          expect(tester.takeException(), isNull);
        }
      },
    );
  });
}
