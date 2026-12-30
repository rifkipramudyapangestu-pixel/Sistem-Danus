import 'dart:convert';

import 'package:danusgo_mobile/core/danus_core.dart';
import 'package:danusgo_mobile/main.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

void main() {
  testWidgets(
    'Halaman diagnostik Fase 1 menampilkan hasil uji panggil GET /api/produk.php',
    (WidgetTester tester) async {
      final mockHttp = MockClient((_) async {
        return http.Response(
          jsonEncode(<String, dynamic>{
            'status': 'success',
            'total': 1,
            'data': <Map<String, dynamic>>[
              <String, dynamic>{
                'id': 1,
                'nama_produk': 'Nasi Ayam Geprek Danus',
                'nama_organisasi_penjual': 'BEM PNC',
                'harga': 12000,
                'lokasi_gedung': 'Gedung Kuliah Bersama',
                'status_ketersediaan': 'Ready',
              },
            ],
          }),
          200,
        );
      });

      final apiClient = ApiClient(
        baseUrl: 'http://10.0.2.2/Sistem-Danus/api',
        httpClient: mockHttp,
        tokenStorage: TokenStorage(store: InMemorySecureKeyValueStore()),
      );

      await tester.pumpWidget(
        DanusGoApp(apiClient: apiClient),
      );
      await tester.pumpAndSettle();

      expect(find.text('DanusGo Mobile — Fondasi M-3'), findsOneWidget);
      expect(find.text('Nasi Ayam Geprek Danus'), findsOneWidget);
      expect(
        find.text('BEM PNC • Gedung Kuliah Bersama'),
        findsOneWidget,
      );
      expect(find.text('Rp 12000 (Ready)'), findsOneWidget);
    },
  );
}
