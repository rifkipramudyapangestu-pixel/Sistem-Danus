import 'package:material_ui/material_ui.dart';

import 'app/auth_wrapper.dart';
import 'core/danus_core.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  runApp(const DanusGoApp());
}

/// Aplikasi utama Mobile App Pembeli **DanusGo** (Android).
///
/// Menggunakan **Design System Cococart** ([AppTheme.lightTheme]) serta
/// [AuthWrapper] yang membaca sesi Bearer Token terenkripsi (`DD-06`)
/// dan menavigasi ke 4 tab utama (`Katalog`, `Keranjang`, `Pesanan Saya`, `Profil`).
class DanusGoApp extends StatelessWidget {
  const DanusGoApp({
    super.key,
    this.apiClient,
    this.tokenStorage,
    this.autoFetchOnInit = true,
  });

  final ApiClient? apiClient;
  final TokenStorage? tokenStorage;
  final bool autoFetchOnInit;

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'DanusGo',
      debugShowCheckedModeBanner: false,
      theme: AppTheme.lightTheme,
      home: AuthWrapper(
        apiClient: apiClient,
        tokenStorage: tokenStorage,
        autoFetchCatalog: autoFetchOnInit,
      ),
    );
  }
}
