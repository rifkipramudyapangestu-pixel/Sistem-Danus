import 'dart:convert';

import 'package:danusgo_mobile/core/danus_core.dart';
import 'package:danusgo_mobile/features/auth/login_screen.dart';
import 'package:danusgo_mobile/features/auth/register_screen.dart';
import 'package:danusgo_mobile/main.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:material_ui/material_ui.dart';

void main() {
  const validToken =
      'c0ffee1234567890abcdef1234567890c0ffee1234567890abcdef1234567890';

  setUpAll(() {
    AppTypography.useGoogleFonts = false;
  });

  tearDownAll(() {
    AppTypography.useGoogleFonts = true;
  });

  group('LoginScreen & AuthWrapper Integration', () {
    testWidgets(
      'berhasil login uji_pembeli1, menyimpan token, dan masuk ke MainShell',
      (WidgetTester tester) async {
        final tokenStorage = TokenStorage(store: InMemorySecureKeyValueStore());
        final mockHttp = MockClient((request) async {
          if (request.url.path.endsWith('/pembeli_login.php')) {
            final body = jsonDecode(request.body) as Map<String, dynamic>;
            expect(body['email'], 'uji_pembeli1@danusgo.ac.id');
            expect(body['password'], 'Danus#2026');

            return http.Response(
              jsonEncode(<String, dynamic>{
                'status': 'success',
                'message': 'Login berhasil.',
                'data': <String, dynamic>{
                  'token_type': 'Bearer',
                  'access_token': validToken,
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
            );
          }

          return http.Response(
            jsonEncode(<String, dynamic>{
              'status': 'success',
              'total': 0,
              'data': const <Map<String, dynamic>>[],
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

        await tester.tap(find.text('Masuk Akun Pembeli'));
        await tester.pumpAndSettle();

        final fields = find.byType(TextFormField);
        await tester.enterText(fields.at(0), 'uji_pembeli1@danusgo.ac.id');
        await tester.enterText(fields.at(1), 'Danus#2026');

        // Toggle visibility icon
        await tester.tap(find.byTooltip('Tampilkan kata sandi'));
        await tester.pump();
        expect(find.byTooltip('Sembunyikan kata sandi'), findsOneWidget);

        await tester.tap(find.widgetWithText(FilledButton, 'Masuk'));
        await tester.pumpAndSettle();

        expect(await tokenStorage.getAccessToken(), validToken);
        expect(find.text('Halo, Uji Pembeli 1'), findsOneWidget);
      },
    );

    testWidgets(
      'menampilkan penolakan 401, 403 penjual, dan info sisa menit lockout 429',
      (WidgetTester tester) async {
        var nextStatusCode = 401;
        final tokenStorage = TokenStorage(store: InMemorySecureKeyValueStore());
        final mockHttp = MockClient((_) async {
          if (nextStatusCode == 401) {
            return http.Response(
              jsonEncode(<String, dynamic>{
                'status': 'error',
                'message': 'Email atau kata sandi salah.',
              }),
              401,
            );
          }
          if (nextStatusCode == 403) {
            return http.Response(
              jsonEncode(<String, dynamic>{
                'status': 'error',
                'message':
                    'Akses ditolak. Akun penjual hanya dapat masuk melalui Web Dashboard Penjual.',
              }),
              403,
            );
          }
          return http.Response(
            jsonEncode(<String, dynamic>{
              'status': 'error',
              'message':
                  'Akun dikunci sementara karena terlalu banyak percobaan gagal. Silakan coba lagi nanti.',
              'retry_after_seconds': 845,
            }),
            429,
            headers: const <String, String>{'Retry-After': '845'},
          );
        });

        final apiClient = ApiClient(
          baseUrl: 'http://10.0.2.2/Sistem-Danus/api',
          httpClient: mockHttp,
          tokenStorage: tokenStorage,
        );

        await tester.pumpWidget(
          MaterialApp(
            theme: AppTheme.lightTheme,
            home: LoginScreen(
              apiClient: apiClient,
              tokenStorage: tokenStorage,
            ),
          ),
        );

        final fields = find.byType(TextFormField);
        await tester.enterText(fields.at(0), 'uji_penjual1@danusgo.ac.id');
        await tester.enterText(fields.at(1), 'Danus#2026');

        final masukButton = find.widgetWithText(FilledButton, 'Masuk');

        // 401
        await tester.ensureVisible(masukButton);
        await tester.tap(masukButton);
        await tester.pumpAndSettle();
        expect(find.text('Email atau kata sandi salah.'), findsOneWidget);

        // 403
        nextStatusCode = 403;
        await tester.ensureVisible(masukButton);
        await tester.tap(masukButton);
        await tester.pumpAndSettle();
        expect(find.text('Akses Akun Ditolak'), findsOneWidget);
        expect(
          find.textContaining('Akun penjual hanya dapat masuk melalui Web'),
          findsOneWidget,
        );

        // 429 (ceil(845 / 60) = 15 menit)
        nextStatusCode = 429;
        await tester.ensureVisible(masukButton);
        await tester.tap(masukButton);
        await tester.pumpAndSettle();
        expect(find.text('Akun Dikunci Sementara'), findsOneWidget);
        expect(
          find.textContaining('15 menit'),
          findsOneWidget,
        );
      },
    );
  });

  group('RegisterScreen', () {
    testWidgets(
      'memvalidasi input wajib di sisi klien sebelum mengirim request',
      (WidgetTester tester) async {
        var requestCount = 0;
        final mockHttp = MockClient((_) async {
          requestCount++;
          return http.Response('{}', 200);
        });

        final apiClient = ApiClient(
          baseUrl: 'http://10.0.2.2/Sistem-Danus/api',
          httpClient: mockHttp,
          tokenStorage: TokenStorage(store: InMemorySecureKeyValueStore()),
        );

        await tester.pumpWidget(
          MaterialApp(
            theme: AppTheme.lightTheme,
            home: RegisterScreen(apiClient: apiClient),
          ),
        );

        final fields = find.byType(TextFormField);
        await tester.enterText(fields.at(0), 'Ab');
        await tester.enterText(fields.at(1), 'bukan-email');
        await tester.enterText(fields.at(2), '12345');
        await tester.enterText(fields.at(3), 'Danus26');
        await tester.enterText(fields.at(4), 'Beda#2026');

        await tester.ensureVisible(
          find.widgetWithText(FilledButton, 'Daftar Akun'),
        );
        await tester.tap(find.widgetWithText(FilledButton, 'Daftar Akun'));
        await tester.pumpAndSettle();

        expect(requestCount, 0);
        expect(find.text('Nama lengkap minimal 3 karakter.'), findsOneWidget);
        expect(find.text('Format alamat email tidak valid.'), findsOneWidget);
        expect(
          find.text(
            'Nomor WhatsApp harus terdiri dari 10 sampai 15 digit angka.',
          ),
          findsOneWidget,
        );
        expect(
          find.text('Kata sandi minimal harus 8 karakter.'),
          findsOneWidget,
        );
        expect(find.text('Konfirmasi kata sandi tidak cocok.'), findsOneWidget);
      },
    );

    testWidgets(
      'menampilkan error per-field HTTP 400 dan email duplikat HTTP 409',
      (WidgetTester tester) async {
        var nextStatusCode = 400;
        final mockHttp = MockClient((_) async {
          if (nextStatusCode == 400) {
            return http.Response(
              jsonEncode(<String, dynamic>{
                'status': 'error',
                'message': 'Data yang dikirim tidak valid.',
                'errors': <String, String>{
                  'no_wa': 'Nomor WhatsApp sudah dipakai.',
                  'password': 'Kata sandi terlalu lemah.',
                },
              }),
              400,
            );
          }
          return http.Response(
            jsonEncode(<String, dynamic>{
              'status': 'error',
              'message':
                  'Email sudah terdaftar. Silakan gunakan email lain atau masuk ke akun Anda.',
            }),
            409,
          );
        });

        final apiClient = ApiClient(
          baseUrl: 'http://10.0.2.2/Sistem-Danus/api',
          httpClient: mockHttp,
          tokenStorage: TokenStorage(store: InMemorySecureKeyValueStore()),
        );

        await tester.pumpWidget(
          MaterialApp(
            theme: AppTheme.lightTheme,
            home: RegisterScreen(apiClient: apiClient),
          ),
        );

        final fields = find.byType(TextFormField);
        await tester.enterText(fields.at(0), 'Budi Mahasiswa');
        await tester.enterText(fields.at(1), 'uji_pembeli1@danusgo.ac.id');
        await tester.enterText(fields.at(2), '081234567890');
        await tester.enterText(fields.at(3), 'Danus#2026');
        await tester.enterText(fields.at(4), 'Danus#2026');

        // 400
        await tester.ensureVisible(
          find.widgetWithText(FilledButton, 'Daftar Akun'),
        );
        await tester.tap(find.widgetWithText(FilledButton, 'Daftar Akun'));
        await tester.pumpAndSettle();
        expect(find.text('Nomor WhatsApp sudah dipakai.'), findsOneWidget);
        expect(find.text('Kata sandi terlalu lemah.'), findsOneWidget);

        // 409
        nextStatusCode = 409;
        await tester.ensureVisible(
          find.widgetWithText(FilledButton, 'Daftar Akun'),
        );
        await tester.tap(find.widgetWithText(FilledButton, 'Daftar Akun'));
        await tester.pumpAndSettle();
        expect(find.text('Email Sudah Terdaftar'), findsOneWidget);
        expect(
          find.textContaining('Email sudah terdaftar.'),
          findsNWidgets(2),
        );
      },
    );

    testWidgets(
      'registrasi 201 dari AuthWrapper mengarahkan ke Login dengan email terisi',
      (WidgetTester tester) async {
        final tokenStorage = TokenStorage(store: InMemorySecureKeyValueStore());
        final mockHttp = MockClient((request) async {
          expect(request.url.path, endsWith('/pembeli_register.php'));
          final body = jsonDecode(request.body) as Map<String, dynamic>;
          expect(body['no_wa'], '081234567890');

          return http.Response(
            jsonEncode(<String, dynamic>{
              'status': 'success',
              'message': 'Registrasi akun pembeli berhasil.',
              'data': <String, dynamic>{
                'user': <String, dynamic>{
                  'id': 10,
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

        await tester.pumpWidget(
          DanusGoApp(apiClient: apiClient, tokenStorage: tokenStorage),
        );
        await tester.pumpAndSettle();

        await tester.tap(find.text('Daftar Akun Baru'));
        await tester.pumpAndSettle();

        final fields = find.byType(TextFormField);
        await tester.enterText(fields.at(0), 'Budi Mahasiswa');
        await tester.enterText(fields.at(1), 'Budi@DanusGo.ac.id');
        await tester.enterText(fields.at(2), '0812-3456-7890');
        await tester.enterText(fields.at(3), 'Danus#2026');
        await tester.enterText(fields.at(4), 'Danus#2026');

        await tester.ensureVisible(
          find.widgetWithText(FilledButton, 'Daftar Akun'),
        );
        await tester.tap(find.widgetWithText(FilledButton, 'Daftar Akun'));
        await tester.pumpAndSettle();

        expect(find.text('Masuk Akun Pembeli'), findsOneWidget);
        expect(find.text('budi@danusgo.ac.id'), findsOneWidget);
        expect(find.text('Registrasi akun pembeli berhasil.'), findsOneWidget);
      },
    );

    testWidgets(
      'Mitigasi Risiko R-06: layar Login & Register bebas overflow pada 320x568 dan 412x915',
      (WidgetTester tester) async {
        addTearDown(() {
          tester.view.resetPhysicalSize();
          tester.view.resetDevicePixelRatio();
        });

        final tokenStorage = TokenStorage(store: InMemorySecureKeyValueStore());
        final apiClient = ApiClient(
          baseUrl: 'http://10.0.2.2/Sistem-Danus/api',
          httpClient: MockClient((_) async => http.Response('{}', 200)),
          tokenStorage: tokenStorage,
        );

        for (final size in const <Size>[Size(320, 568), Size(412, 915)]) {
          tester.view.physicalSize = size;
          tester.view.devicePixelRatio = 1.0;

          await tester.pumpWidget(
            MaterialApp(
              theme: AppTheme.lightTheme,
              home: LoginScreen(
                apiClient: apiClient,
                tokenStorage: tokenStorage,
              ),
            ),
          );
          await tester.pumpAndSettle();
          expect(tester.takeException(), isNull);

          await tester.pumpWidget(
            MaterialApp(
              theme: AppTheme.lightTheme,
              home: RegisterScreen(apiClient: apiClient),
            ),
          );
          await tester.pumpAndSettle();
          expect(tester.takeException(), isNull);
        }
      },
    );
  });
}
