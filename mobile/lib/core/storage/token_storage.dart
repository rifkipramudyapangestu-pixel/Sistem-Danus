import 'dart:convert';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';

/// Abstraksi penyimpanan kunci-nilai terenkripsi agar [TokenStorage] dapat
/// memakai Keystore/Encrypted Storage di perangkat Android maupun mock di unit test.
abstract class SecureKeyValueStore {
  const SecureKeyValueStore();

  Future<void> write({required String key, required String value});
  Future<String?> read({required String key});
  Future<void> delete({required String key});
}

/// Implementasi produksi berbasis [FlutterSecureStorage] (AES-GCM + Android KeyStore)
/// sesuai ketentuan keamanan `DD-06` (KI Praktikum 7).
class FlutterSecureKeyValueStore extends SecureKeyValueStore {
  const FlutterSecureKeyValueStore({
    FlutterSecureStorage? storage,
  }) : _storage = storage ?? _defaultStorage;

  static const FlutterSecureStorage _defaultStorage = FlutterSecureStorage(
    aOptions: AndroidOptions(
      resetOnError: true,
      storageNamespace: 'danusgo_buyer_auth',
    ),
  );

  final FlutterSecureStorage _storage;

  @override
  Future<void> write({required String key, required String value}) {
    return _storage.write(key: key, value: value);
  }

  @override
  Future<String?> read({required String key}) {
    return _storage.read(key: key);
  }

  @override
  Future<void> delete({required String key}) {
    return _storage.delete(key: key);
  }
}

/// Implementasi di memori khusus pengujian otomatis (unit/widget/smoke test).
class InMemorySecureKeyValueStore extends SecureKeyValueStore {
  InMemorySecureKeyValueStore([Map<String, String>? initialValues])
      : _data = Map<String, String>.from(initialValues ?? const {});

  final Map<String, String> _data;

  @override
  Future<void> write({required String key, required String value}) async {
    _data[key] = value;
  }

  @override
  Future<String?> read({required String key}) async {
    return _data[key];
  }

  @override
  Future<void> delete({required String key}) async {
    _data.remove(key);
  }
}

/// Representasi metadata profil pembeli non-sensitif dari sesi login aktif.
/// Tidak pernah menyimpan kata sandi atau hash kata sandi (`DD-06`, `SR-03`).
class BuyerSessionUser {
  const BuyerSessionUser({
    required this.id,
    required this.namaLengkap,
    required this.email,
    required this.noWa,
    required this.role,
    this.createdAt,
  });

  factory BuyerSessionUser.fromJson(Map<String, dynamic> json) {
    final rawId = json['id'];
    final parsedId = switch (rawId) {
      final int value => value,
      final num value => value.toInt(),
      final String value => int.tryParse(value) ?? 0,
      _ => 0,
    };

    return BuyerSessionUser(
      id: parsedId,
      namaLengkap: (json['nama_lengkap'] ?? '').toString(),
      email: (json['email'] ?? '').toString(),
      noWa: (json['no_wa'] ?? '').toString(),
      role: (json['role'] ?? 'pembeli').toString(),
      createdAt: json['created_at']?.toString(),
    );
  }

  final int id;
  final String namaLengkap;
  final String email;
  final String noWa;
  final String role;
  final String? createdAt;

  Map<String, dynamic> toJson() {
    return <String, dynamic>{
      'id': id,
      'nama_lengkap': namaLengkap,
      'email': email,
      'no_wa': noWa,
      'role': role,
      if (createdAt != null) 'created_at': createdAt,
    };
  }
}

/// Pengelola sesi Bearer Token Pembeli berbasis penyimpanan terenkripsi (`DD-06` KI P7).
///
/// Aturan keamanan:
/// - Hanya menyimpan Bearer Token 64 karakter heksadesimal dari `api/pembeli_login.php`.
/// - Tidak pernah menyimpan plaintext password ataupun mencatat nilai token ke log/exception.
/// - Menyediakan [clearSession] untuk pencabutan sesi lokal saat logout atau saat server
///   merespons `HTTP 401 Unauthorized`.
class TokenStorage {
  TokenStorage({
    SecureKeyValueStore? store,
  }) : _store = store ?? const FlutterSecureKeyValueStore();

  static const String accessTokenKey = 'danusgo_access_token';
  static const String expiresAtKey = 'danusgo_token_expires_at';
  static const String userJsonKey = 'danusgo_buyer_user_json';

  static final RegExp _hex64Pattern = RegExp(r'^[a-fA-F0-9]{64}$');

  final SecureKeyValueStore _store;

  /// Memeriksa apakah format string merupakan Bearer Token 64 karakter heksadesimal.
  static bool isValidTokenFormat(String token) {
    return _hex64Pattern.hasMatch(token.trim());
  }

  /// Menyimpan sesi login pembeli secara terenkripsi.
  Future<void> saveSession({
    required String accessToken,
    String? expiresAt,
    BuyerSessionUser? user,
  }) async {
    final normalizedToken = accessToken.trim();
    if (!isValidTokenFormat(normalizedToken)) {
      throw ArgumentError(
        'Format Bearer Token tidak valid (wajib 64 karakter heksadesimal).',
      );
    }

    await _store.write(key: accessTokenKey, value: normalizedToken);

    final normalizedExpiry = expiresAt?.trim();
    if (normalizedExpiry != null && normalizedExpiry.isNotEmpty) {
      await _store.write(key: expiresAtKey, value: normalizedExpiry);
    } else {
      await _store.delete(key: expiresAtKey);
    }

    if (user != null) {
      await _store.write(
        key: userJsonKey,
        value: jsonEncode(user.toJson()),
      );
    } else {
      await _store.delete(key: userJsonKey);
    }
  }

  /// Helper praktis bagi layar Login (Tahap M-4) untuk langsung menyimpan
  /// objek `data` dari respons `POST /api/pembeli_login.php`.
  Future<void> saveSessionFromLoginData(Map<String, dynamic> loginData) async {
    final rawToken = (loginData['access_token'] ?? '').toString();
    final rawExpiresAt = loginData['expires_at']?.toString();
    final rawUser = loginData['user'];

    BuyerSessionUser? parsedUser;
    if (rawUser is Map<String, dynamic>) {
      parsedUser = BuyerSessionUser.fromJson(rawUser);
    } else if (rawUser is Map) {
      parsedUser = BuyerSessionUser.fromJson(
        Map<String, dynamic>.from(rawUser),
      );
    }

    await saveSession(
      accessToken: rawToken,
      expiresAt: rawExpiresAt,
      user: parsedUser,
    );
  }

  /// Memperbarui metadata profil pembeli non-sensitif (misal seusai `POST /api/pembeli_profil.php`).
  Future<void> updateSavedUser(BuyerSessionUser user) async {
    await _store.write(
      key: userJsonKey,
      value: jsonEncode(user.toJson()),
    );
  }

  /// Membaca Bearer Token aktif. Jika data korup/tidak sesuai format 64-hex,
  /// sesi lokal dibersihkan otomatis dan mengembalikan `null`.
  Future<String?> getAccessToken() async {
    final rawToken = await _store.read(key: accessTokenKey);
    if (rawToken == null) {
      return null;
    }

    final normalized = rawToken.trim();
    if (!isValidTokenFormat(normalized)) {
      await clearSession();
      return null;
    }
    return normalized;
  }

  /// Membaca string waktu kedaluwarsa (`YYYY-MM-DD HH:MM:SS`) jika tersedia.
  Future<String?> getExpiresAt() {
    return _store.read(key: expiresAtKey);
  }

  /// Memeriksa apakah timestamp `expires_at` lokal sudah terlewati terhadap [now].
  /// Mengembalikan `false` jika `expires_at` belum tersimpan atau tidak dapat di-parse
  /// (validasi otoritatif tetap berada di server PHP `includes/api_token.php`).
  Future<bool> isTokenExpired({DateTime? now}) async {
    final rawExpiry = await getExpiresAt();
    if (rawExpiry == null || rawExpiry.trim().isEmpty) {
      return false;
    }

    final isoCandidate = rawExpiry.trim().replaceFirst(' ', 'T');
    final parsedExpiry = DateTime.tryParse(isoCandidate);
    if (parsedExpiry == null) {
      return false;
    }

    final reference = now ?? DateTime.now();
    return !reference.isBefore(parsedExpiry);
  }

  /// Membaca profil ringkas pembeli yang tersimpan pada sesi aktif.
  Future<BuyerSessionUser?> getSavedUser() async {
    final rawJson = await _store.read(key: userJsonKey);
    if (rawJson == null || rawJson.trim().isEmpty) {
      return null;
    }

    try {
      final decoded = jsonDecode(rawJson);
      if (decoded is Map<String, dynamic>) {
        return BuyerSessionUser.fromJson(decoded);
      }
      if (decoded is Map) {
        return BuyerSessionUser.fromJson(Map<String, dynamic>.from(decoded));
      }
    } on FormatException {
      // Abaikan dan hapus cache profil yang korup tanpa memutus eksekusi aplikasi.
    }

    await _store.delete(key: userJsonKey);
    return null;
  }

  /// Mengembalikan `true` apabila terdapat Bearer Token berformat valid di perangkat.
  Future<bool> hasSession() async {
    final token = await getAccessToken();
    return token != null;
  }

  /// Menghapus seluruh atribut sesi pembeli dari penyimpanan terenkripsi.
  Future<void> clearSession() async {
    await Future.wait<void>(<Future<void>>[
      _store.delete(key: accessTokenKey),
      _store.delete(key: expiresAtKey),
      _store.delete(key: userJsonKey),
    ]);
  }
}
