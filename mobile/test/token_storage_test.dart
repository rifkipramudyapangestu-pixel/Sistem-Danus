import 'package:danusgo_mobile/core/danus_core.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  const validToken =
      'a1b2c3d4e5f60718293a4b5c6d7e8f90a1b2c3d4e5f60718293a4b5c6d7e8f90';

  group('TokenStorage (DD-06 KI P7)', () {
    test(
      'menyimpan dan membaca sesi login melalui FlutterSecureKeyValueStore',
      () async {
        FlutterSecureStorage.setMockInitialValues(<String, String>{});
        final storage = TokenStorage();

        expect(await storage.hasSession(), isFalse);

        await storage.saveSessionFromLoginData(<String, dynamic>{
          'token_type': 'Bearer',
          'access_token': validToken,
          'expires_at': '2027-01-07 12:00:00',
          'user': <String, dynamic>{
            'id': 3,
            'nama_lengkap': 'Mahasiswa Pembeli Uji',
            'email': 'uji_pembeli1@danusgo.ac.id',
            'no_wa': '081234567890',
            'role': 'pembeli',
          },
        });

        expect(await storage.hasSession(), isTrue);
        expect(await storage.getAccessToken(), equals(validToken));
        expect(await storage.getExpiresAt(), equals('2027-01-07 12:00:00'));

        final savedUser = await storage.getSavedUser();
        expect(savedUser, isNotNull);
        expect(savedUser!.id, equals(3));
        expect(savedUser.namaLengkap, equals('Mahasiswa Pembeli Uji'));
        expect(savedUser.email, equals('uji_pembeli1@danusgo.ac.id'));
        expect(savedUser.noWa, equals('081234567890'));
        expect(savedUser.role, equals('pembeli'));

        await storage.clearSession();
        expect(await storage.hasSession(), isFalse);
        expect(await storage.getAccessToken(), isNull);
        expect(await storage.getExpiresAt(), isNull);
        expect(await storage.getSavedUser(), isNull);
      },
    );

    test(
      'menolak format token tidak valid tanpa membocorkan nilai token di pesan error',
      () async {
        final storage = TokenStorage(store: InMemorySecureKeyValueStore());
        const malformedSecret = 'token-rahasia-pendek-123';

        await expectLater(
          () => storage.saveSession(accessToken: malformedSecret),
          throwsA(
            isA<ArgumentError>().having(
              (err) => err.toString().contains(malformedSecret),
              'tidak membocorkan nilai token mentah',
              isFalse,
            ),
          ),
        );
      },
    );

    test(
      'membersihkan sesi otomatis apabila nilai token di storage korup',
      () async {
        final rawStore = InMemorySecureKeyValueStore(<String, String>{
          TokenStorage.accessTokenKey: 'bukan-hex-64-karakter',
          TokenStorage.expiresAtKey: '2027-01-07 12:00:00',
        });
        final storage = TokenStorage(store: rawStore);

        expect(await storage.getAccessToken(), isNull);
        expect(await storage.getExpiresAt(), isNull);
      },
    );

    test('mengevaluasi isTokenExpired dari format DATETIME MySQL', () async {
      final storage = TokenStorage(store: InMemorySecureKeyValueStore());
      await storage.saveSession(
        accessToken: validToken,
        expiresAt: '2026-12-31 15:30:00',
      );

      expect(
        await storage.isTokenExpired(now: DateTime(2026, 12, 31, 15, 0, 0)),
        isFalse,
      );
      expect(
        await storage.isTokenExpired(now: DateTime(2026, 12, 31, 15, 30, 0)),
        isTrue,
      );
    });

    test('memperbarui profil pembeli dan tahan terhadap JSON profil korup', () async {
      final rawStore = InMemorySecureKeyValueStore();
      final storage = TokenStorage(store: rawStore);

      await storage.updateSavedUser(
        const BuyerSessionUser(
          id: 9,
          namaLengkap: 'Rifki Uji',
          email: 'rifki@danusgo.ac.id',
          noWa: '085700112233',
          role: 'pembeli',
        ),
      );
      expect((await storage.getSavedUser())?.namaLengkap, equals('Rifki Uji'));

      await rawStore.write(
        key: TokenStorage.userJsonKey,
        value: '{json-rusak',
      );
      expect(await storage.getSavedUser(), isNull);
      expect(await rawStore.read(key: TokenStorage.userJsonKey), isNull);
    });
  });
}
