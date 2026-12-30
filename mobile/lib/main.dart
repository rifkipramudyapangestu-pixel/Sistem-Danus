import 'package:material_ui/material_ui.dart';

import 'core/danus_core.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  runApp(const DanusGoApp());
}

/// Shell awal Mobile App Pembeli DanusGo — **Tahap M-3 (Fase 1: Fondasi API & Secure Storage)**.
///
/// Catatan Serah Terima untuk **Tatag (Tahap M-3 Fase 2)**:
/// - Silakan terapkan `AppTheme` bergaya Cococart selaras `assets/css/style.css` & PRD Bab 11
///   (Warm Stone `#F7F7F5`, Pitch Black `#111111`, Amber `#F59E0B`, Surface `#FFFFFF`,
///   Border `#E7E5E0`, Success `#047857`), font Google Fonts (`DM Sans` + `DM Mono`),
///   logo SVG `dG` Smile Monogram, serta struktur `BottomNavigationBar` / `AuthWrapper`
///   menggantikan halaman diagnostik Fase 1 ini.
/// - Gunakan [ApiClient] dan [TokenStorage] dari `lib/core/danus_core.dart` untuk seluruh komunikasi API.
class DanusGoApp extends StatelessWidget {
  const DanusGoApp({
    super.key,
    this.apiClient,
    this.autoFetchOnInit = true,
  });

  final ApiClient? apiClient;
  final bool autoFetchOnInit;

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'DanusGo',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        colorScheme: ColorScheme.fromSeed(
          seedColor: const Color(0xFF111111),
        ),
      ),
      home: Fase1ApiDiagnosticPage(
        apiClient: apiClient,
        autoFetchOnInit: autoFetchOnInit,
      ),
    );
  }
}

/// Halaman diagnostik ringkas Fase 1 untuk memverifikasi panggilan `GET /api/produk.php`
/// dan kesiapan `TokenStorage` terenkripsi sebelum UI utama dibangun pada Fase 2.
class Fase1ApiDiagnosticPage extends StatefulWidget {
  const Fase1ApiDiagnosticPage({
    super.key,
    this.apiClient,
    this.autoFetchOnInit = true,
  });

  final ApiClient? apiClient;
  final bool autoFetchOnInit;

  @override
  State<Fase1ApiDiagnosticPage> createState() => _Fase1ApiDiagnosticPageState();
}

class _Fase1ApiDiagnosticPageState extends State<Fase1ApiDiagnosticPage> {
  late final ApiClient _client;
  late final bool _ownsClient;

  bool _isLoading = false;
  bool _hasActiveSession = false;
  String? _errorMessage;
  List<Map<String, dynamic>> _products = const <Map<String, dynamic>>[];

  @override
  void initState() {
    super.initState();
    _ownsClient = widget.apiClient == null;
    _client = widget.apiClient ?? ApiClient();
    if (widget.autoFetchOnInit) {
      _runCatalogSmokeTest();
    }
  }

  @override
  void dispose() {
    if (_ownsClient) {
      _client.close();
    }
    super.dispose();
  }

  Future<void> _runCatalogSmokeTest() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final hasSession = await _client.tokenStorage.hasSession();
      final response = await _client.fetchPublicCatalog();
      if (!mounted) {
        return;
      }
      setState(() {
        _hasActiveSession = hasSession;
        _products = response.dataAsMapList;
        _isLoading = false;
      });
    } on ApiException catch (e) {
      if (!mounted) {
        return;
      }
      setState(() {
        _errorMessage = e.message;
        _isLoading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('DanusGo Mobile — Fondasi M-3'),
      ),
      body: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: <Widget>[
            Card(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: <Widget>[
                    const Text(
                      'Status Fondasi Tahap M-3 (Fase 1)',
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    const SizedBox(height: 8),
                    Text('Base URL API: ${_client.baseUrl}'),
                    Text(
                      'Sesi Bearer Token (DD-06): '
                      '${_hasActiveSession ? "Tersimpan Terenkripsi" : "Belum Login"}',
                    ),
                    const SizedBox(height: 12),
                    FilledButton.icon(
                      onPressed: _isLoading ? null : _runCatalogSmokeTest,
                      icon: const Icon(Icons.sync),
                      label: Text(
                        _isLoading
                            ? 'Menghubungi API...'
                            : 'Uji Panggil GET /api/produk.php',
                      ),
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 12),
            Expanded(
              child: _buildResultArea(),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildResultArea() {
    if (_isLoading) {
      return const Center(child: CircularProgressIndicator());
    }

    if (_errorMessage != null) {
      return Center(
        child: Text(
          _errorMessage!,
          textAlign: TextAlign.center,
          style: const TextStyle(color: Color(0xFFDC2626)),
        ),
      );
    }

    if (_products.isEmpty) {
      return const Center(
        child: Text(
          'Koneksi API siap. Belum ada produk aktif atau tekan tombol uji di atas.',
          textAlign: TextAlign.center,
        ),
      );
    }

    return ListView.separated(
      itemCount: _products.length,
      separatorBuilder: (_, _) => const Divider(height: 1),
      itemBuilder: (context, index) {
        final item = _products[index];
        final namaProduk = (item['nama_produk'] ?? '-').toString();
        final organisasi = (item['nama_organisasi_penjual'] ?? '-').toString();
        final harga = item['harga'] ?? 0;
        final lokasi = (item['lokasi_gedung'] ?? '-').toString();
        final status = (item['status_ketersediaan'] ?? '-').toString();

        return ListTile(
          title: Text(namaProduk),
          subtitle: Text('$organisasi • $lokasi'),
          trailing: Text('Rp $harga ($status)'),
        );
      },
    );
  }
}
