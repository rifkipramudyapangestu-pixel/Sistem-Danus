import 'dart:convert';

import 'package:danusgo_mobile/core/danus_core.dart';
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

  MockClient createCatalogMockClient() {
    return MockClient((_) async {
      return http.Response(
        jsonEncode(<String, dynamic>{
          'status': 'success',
          'total': 3,
          'data': <Map<String, dynamic>>[
            <String, dynamic>{
              'id': 1,
              'seller_id': 1,
              'nama_produk': 'Nasi Ayam Geprek Danus',
              'nama_organisasi_penjual': 'BEM PNC',
              'kategori': 'Makanan Berat',
              'harga': 12000,
              'lokasi_gedung': 'Gedung Kuliah Bersama',
              'foto_path': '',
              'status_ketersediaan': 'Ready',
            },
            <String, dynamic>{
              'id': 2,
              'seller_id': 2,
              'nama_produk': 'Es Kopi Susu Aren Kekinian Super Segar',
              'nama_organisasi_penjual': 'HIMATIK PNC',
              'kategori': 'Minuman',
              'harga': 10000,
              'lokasi_gedung': 'Gedung TI Lantai 1',
              'foto_path': '',
              'status_ketersediaan': 'Ready',
            },
            <String, dynamic>{
              'id': 3,
              'seller_id': 2,
              'nama_produk': 'Stiker Pack Kampus',
              'nama_organisasi_penjual': 'UKM Desain',
              'kategori': 'Merchandise',
              'harga': 8000,
              'lokasi_gedung': 'Gedung Utama Lantai 1',
              'foto_path': '',
              'status_ketersediaan': 'PO',
            },
          ],
        }),
        200,
      );
    });
  }

  test('AppTheme menerapkan token warna Cococart & format Rupiah DM Mono', () {
    final theme = AppTheme.lightTheme;

    expect(theme.scaffoldBackgroundColor, AppColors.canvas);
    expect(theme.colorScheme.primary, AppColors.primary);
    expect(theme.colorScheme.secondary, AppColors.accent);
    expect(theme.colorScheme.tertiary, AppColors.success);
    expect(theme.colorScheme.error, AppColors.danger);
    expect(AppTypography.formatRupiah(12000), 'Rp 12.000');
    expect(AppTypography.formatRupiah(1500000), 'Rp 1.500.000');
  });

  testWidgets(
    'AuthWrapper menampilkan Auth Gate saat belum login dan dapat menjelajahi katalog publik',
    (WidgetTester tester) async {
      final tokenStorage = TokenStorage(store: InMemorySecureKeyValueStore());
      final apiClient = ApiClient(
        baseUrl: 'http://10.0.2.2/Sistem-Danus/api',
        httpClient: createCatalogMockClient(),
        tokenStorage: tokenStorage,
      );

      await tester.pumpWidget(
        DanusGoApp(
          apiClient: apiClient,
          tokenStorage: tokenStorage,
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('Belanja Danus Kampus Lebih Cepat'), findsOneWidget);
      expect(find.text('Masuk Akun Pembeli'), findsOneWidget);
      expect(find.text('Jelajahi Katalog Publik'), findsOneWidget);

      await tester.tap(find.text('Jelajahi Katalog Publik'));
      await tester.pumpAndSettle();

      expect(find.text('Katalog'), findsOneWidget);
      expect(find.text('Keranjang'), findsOneWidget);
      expect(find.text('Pesanan Saya'), findsOneWidget);
      expect(find.text('Profil'), findsOneWidget);
      expect(find.text('Nasi Ayam Geprek Danus'), findsOneWidget);
      expect(find.text('Rp 12.000'), findsOneWidget);
      expect(find.text('Ready'), findsNWidgets(2));
      expect(find.text('PO'), findsOneWidget);
      expect(find.text('Bisa COD'), findsNWidgets(3));
    },
  );

  testWidgets(
    'AuthWrapper langsung membuka MainShell saat sesi Bearer Token aktif tersedia',
    (WidgetTester tester) async {
      final tokenStorage = TokenStorage(store: InMemorySecureKeyValueStore());
      await tokenStorage.saveSession(
        accessToken: 'a' * 64,
        expiresAt: '2099-12-31 23:59:59',
        user: const BuyerSessionUser(
          id: 7,
          namaLengkap: 'Tatag Wildan',
          email: 'tatag@danusgo.ac.id',
          noWa: '081234567890',
          role: 'pembeli',
        ),
      );

      final apiClient = ApiClient(
        baseUrl: 'http://10.0.2.2/Sistem-Danus/api',
        httpClient: createCatalogMockClient(),
        tokenStorage: tokenStorage,
      );

      await tester.pumpWidget(
        DanusGoApp(
          apiClient: apiClient,
          tokenStorage: tokenStorage,
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('Halo, Tatag Wildan'), findsOneWidget);
      expect(find.text('Nasi Ayam Geprek Danus'), findsOneWidget);

      await tester.tap(find.text('Profil'));
      await tester.pumpAndSettle();

      expect(find.text('Tatag Wildan'), findsOneWidget);
      expect(find.text('tatag@danusgo.ac.id'), findsOneWidget);
      expect(find.text('081234567890'), findsOneWidget);
      expect(find.text('Keluar dari Akun'), findsOneWidget);
    },
  );

  testWidgets(
    'Mitigasi Risiko R-06: tata letak bebas overflow pada layar HP ringkas (320x568) dan lebar (412x915)',
    (WidgetTester tester) async {
      addTearDown(() {
        tester.view.resetPhysicalSize();
        tester.view.resetDevicePixelRatio();
      });

      final resolutions = <Size>[
        const Size(320, 568),
        const Size(412, 915),
      ];

      for (final size in resolutions) {
        tester.view.physicalSize = size;
        tester.view.devicePixelRatio = 1.0;

        final tokenStorage = TokenStorage(store: InMemorySecureKeyValueStore());
        await tokenStorage.saveSession(
          accessToken: 'b' * 64,
          expiresAt: '2099-12-31 23:59:59',
          user: const BuyerSessionUser(
            id: 3,
            namaLengkap: 'Mahasiswa Pembeli Nama Panjang Sekali',
            email: 'uji_pembeli_panjang@danusgo.ac.id',
            noWa: '081234567890123',
            role: 'pembeli',
          ),
        );

        final apiClient = ApiClient(
          baseUrl: 'http://10.0.2.2/Sistem-Danus/api',
          httpClient: createCatalogMockClient(),
          tokenStorage: tokenStorage,
        );

        await tester.pumpWidget(
          DanusGoApp(
            apiClient: apiClient,
            tokenStorage: tokenStorage,
          ),
        );
        await tester.pumpAndSettle();

        for (final tabLabel in <String>[
          'Keranjang',
          'Pesanan Saya',
          'Profil',
          'Katalog',
        ]) {
          await tester.tap(find.text(tabLabel));
          await tester.pumpAndSettle();
          expect(tester.takeException(), isNull);
        }
      }
    },
  );
}
