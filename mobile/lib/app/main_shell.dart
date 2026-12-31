import 'package:material_ui/material_ui.dart';

import '../core/danus_core.dart';
import '../features/catalog/models/product_model.dart';
import '../features/catalog/services/product_repository.dart';
import '../features/catalog/widgets/product_card.dart';
import '../shared/widgets/danus_brand_logo.dart';
import '../shared/widgets/status_pill.dart';

/// Kerangka navigasi utama Mobile App Pembeli DanusGo dengan 4 tab inti:
/// `Katalog`, `Keranjang`, `Pesanan Saya`, dan `Profil`.
class MainShell extends StatefulWidget {
  const MainShell({
    super.key,
    required this.apiClient,
    required this.isAuthenticated,
    this.currentUser,
    required this.onRequestLogin,
    required this.onLoggedOut,
    this.autoFetchCatalog = true,
  });

  final ApiClient apiClient;
  final bool isAuthenticated;
  final BuyerSessionUser? currentUser;
  final VoidCallback onRequestLogin;
  final Future<void> Function() onLoggedOut;
  final bool autoFetchCatalog;

  @override
  State<MainShell> createState() => _MainShellState();
}

class _MainShellState extends State<MainShell> {
  int _selectedIndex = 0;
  bool _isLoadingCatalog = false;
  bool _isLoggingOut = false;
  String? _catalogError;
  List<ProductModel> _products = const <ProductModel>[];
  late final ProductRepository _productRepository;

  @override
  void initState() {
    super.initState();
    _productRepository = ProductRepository(apiClient: widget.apiClient);
    if (widget.autoFetchCatalog) {
      _loadPublicCatalog();
    }
  }

  Future<void> _loadPublicCatalog() async {
    setState(() {
      _isLoadingCatalog = true;
      _catalogError = null;
    });

    try {
      final result = await _productRepository.fetchCatalog();
      if (!mounted) {
        return;
      }
      setState(() {
        _products = result.products;
        _isLoadingCatalog = false;
      });
    } on ApiException catch (e) {
      if (!mounted) {
        return;
      }
      setState(() {
        _catalogError = e.message;
        _isLoadingCatalog = false;
      });
    }
  }

  Future<void> _handleLogout() async {
    if (_isLoggingOut) {
      return;
    }
    setState(() {
      _isLoggingOut = true;
    });

    try {
      await widget.apiClient.post(
        ApiConfig.pembeliLogoutEndpoint,
        requiresAuth: true,
      );
    } on ApiException {
      // Tetap lanjut bersihkan sesi lokal meskipun server mengembalikan 401/network error.
    } finally {
      await widget.onLoggedOut();
      if (mounted) {
        setState(() {
          _isLoggingOut = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final destinations = const <NavigationDestination>[
      NavigationDestination(
        icon: Icon(Icons.storefront_outlined),
        selectedIcon: Icon(Icons.storefront),
        label: 'Katalog',
      ),
      NavigationDestination(
        icon: Icon(Icons.shopping_bag_outlined),
        selectedIcon: Icon(Icons.shopping_bag),
        label: 'Keranjang',
      ),
      NavigationDestination(
        icon: Icon(Icons.receipt_long_outlined),
        selectedIcon: Icon(Icons.receipt_long),
        label: 'Pesanan Saya',
      ),
      NavigationDestination(
        icon: Icon(Icons.person_outline),
        selectedIcon: Icon(Icons.person),
        label: 'Profil',
      ),
    ];

    return Scaffold(
      appBar: _buildAppBar(),
      body: IndexedStack(
        index: _selectedIndex,
        children: <Widget>[
          _buildKatalogTab(),
          _buildKeranjangTab(),
          _buildPesananTab(),
          _buildProfilTab(),
        ],
      ),
      bottomNavigationBar: Container(
        decoration: const BoxDecoration(
          color: AppColors.surface,
          border: Border(
            top: BorderSide(color: AppColors.border, width: 1),
          ),
        ),
        child: NavigationBar(
          selectedIndex: _selectedIndex,
          onDestinationSelected: (index) {
            setState(() {
              _selectedIndex = index;
            });
          },
          destinations: destinations,
        ),
      ),
    );
  }

  PreferredSizeWidget _buildAppBar() {
    if (_selectedIndex == 0) {
      return AppBar(
        title: const DanusBrandLogo(height: 26),
        actions: <Widget>[
          if (!widget.isAuthenticated)
            Padding(
              padding: const EdgeInsets.only(right: AppSpacing.md),
              child: TextButton(
                onPressed: widget.onRequestLogin,
                child: const Text('Masuk'),
              ),
            )
          else
            Padding(
              padding: const EdgeInsets.only(right: AppSpacing.md),
              child: StatusPill(
                label: 'Pembeli',
                foregroundColor: AppColors.success,
                backgroundColor: AppColors.successBg,
                borderColor: AppColors.successBorder,
              ),
            ),
        ],
      );
    }

    final title = switch (_selectedIndex) {
      1 => 'Keranjang',
      2 => 'Pesanan Saya',
      _ => 'Profil Pembeli',
    };

    return AppBar(title: Text(title));
  }

  Widget _buildKatalogTab() {
    return RefreshIndicator(
      color: AppColors.primary,
      onRefresh: _loadPublicCatalog,
      child: ListView(
        padding: const EdgeInsets.all(AppSpacing.lg),
        children: <Widget>[
          _buildCatalogHeaderCard(),
          const SizedBox(height: AppSpacing.lg),
          if (_isLoadingCatalog)
            const Padding(
              padding: EdgeInsets.symmetric(vertical: 48),
              child: Center(
                child: CircularProgressIndicator(color: AppColors.primary),
              ),
            )
          else if (_catalogError != null)
            _buildFeedbackCard(
              icon: Icons.wifi_off_rounded,
              iconColor: AppColors.danger,
              title: 'Gagal Memuat Katalog',
              description: _catalogError!,
              actionLabel: 'Coba Lagi',
              onAction: _loadPublicCatalog,
            )
          else if (_products.isEmpty)
            _buildFeedbackCard(
              icon: Icons.storefront_outlined,
              iconColor: AppColors.textMuted,
              title: 'Katalog Masih Kosong',
              description:
                  'Belum ada produk danus aktif yang tersedia saat ini. Tarik ke bawah untuk memuat ulang.',
              actionLabel: 'Muat Ulang',
              onAction: _loadPublicCatalog,
            )
          else
            _buildResponsiveProductGrid(),
        ],
      ),
    );
  }

  Widget _buildResponsiveProductGrid() {
    return LayoutBuilder(
      builder: (context, constraints) {
        final width = constraints.maxWidth;
        final crossAxisCount = width >= 720
            ? 4
            : width >= 500
                ? 3
                : 2;
        const spacing = 10.0;
        final rows = <Widget>[];

        for (var i = 0; i < _products.length; i += crossAxisCount) {
          rows.add(
            Padding(
              padding: const EdgeInsets.only(bottom: spacing),
              child: IntrinsicHeight(
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: <Widget>[
                    for (var col = 0; col < crossAxisCount; col++) ...<Widget>[
                      if (col > 0) const SizedBox(width: spacing),
                      Expanded(
                        child: (i + col < _products.length)
                            ? ProductCard(
                                product: _products[i + col],
                                apiBaseUrl: widget.apiClient.baseUrl,
                              )
                            : const SizedBox.shrink(),
                      ),
                    ],
                  ],
                ),
              ),
            ),
          );
        }

        return Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: rows,
        );
      },
    );
  }

  Widget _buildCatalogHeaderCard() {
    final userName = widget.currentUser?.namaLengkap.trim();
    final greeting = (widget.isAuthenticated &&
            userName != null &&
            userName.isNotEmpty)
        ? 'Halo, $userName'
        : 'Jelajahi Danus Kampus';

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(AppSpacing.lg),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: <Widget>[
            Row(
              children: <Widget>[
                Expanded(
                  child: Text(
                    greeting,
                    style: Theme.of(context).textTheme.titleLarge,
                  ),
                ),
                const SizedBox(width: AppSpacing.sm),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    color: AppColors.accentSoft,
                    borderRadius: AppRadii.pill,
                  ),
                  child: Text(
                    'COD Kampus',
                    style: Theme.of(context).textTheme.labelSmall?.copyWith(
                      color: AppColors.warning,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: AppSpacing.xs),
            Text(
              'Temukan makanan, camilan, minuman, dan merchandise dari ORMAWA & UKM Politeknik Negeri Cilacap.',
              style: Theme.of(context).textTheme.bodyMedium,
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildKeranjangTab() {
    return Center(
      child: SingleChildScrollView(
        padding: const EdgeInsets.all(AppSpacing.lg),
        child: _buildFeedbackCard(
          icon: Icons.shopping_bag_outlined,
          iconColor: AppColors.textMuted,
          title: 'Keranjang Masih Kosong',
          description:
              'Produk yang kamu pilih dari E-Katalog akan muncul di sini sebelum checkout COD.',
          actionLabel: 'Lihat Katalog',
          onAction: () {
            setState(() {
              _selectedIndex = 0;
            });
          },
        ),
      ),
    );
  }

  Widget _buildPesananTab() {
    if (!widget.isAuthenticated) {
      return Center(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(AppSpacing.lg),
          child: _buildFeedbackCard(
            icon: Icons.lock_outline_rounded,
            iconColor: AppColors.primary,
            title: 'Masuk untuk Melacak Pesanan',
            description:
                'Riwayat pesanan COD dan status persiapan penjual hanya dapat diakses dengan akun pembeli aktif.',
            actionLabel: 'Masuk / Daftar',
            onAction: widget.onRequestLogin,
          ),
        ),
      );
    }

    return Center(
      child: SingleChildScrollView(
        padding: const EdgeInsets.all(AppSpacing.lg),
        child: _buildFeedbackCard(
          icon: Icons.receipt_long_outlined,
          iconColor: AppColors.textMuted,
          title: 'Belum Ada Pesanan COD',
          description:
              'Daftar pesanan dan status terbaru (Menunggu, Diproses, Selesai) akan tampil di halaman ini.',
          actionLabel: 'Mulai Belanja',
          onAction: () {
            setState(() {
              _selectedIndex = 0;
            });
          },
        ),
      ),
    );
  }

  Widget _buildProfilTab() {
    if (!widget.isAuthenticated) {
      return Center(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(AppSpacing.lg),
          child: _buildFeedbackCard(
            icon: Icons.person_outline_rounded,
            iconColor: AppColors.primary,
            title: 'Belum Masuk Akun',
            description:
                'Masuk dengan akun mahasiswa pembeli untuk menyimpan data kontak COD dan memantau pesananmu.',
            actionLabel: 'Masuk / Daftar',
            onAction: widget.onRequestLogin,
          ),
        ),
      );
    }

    final user = widget.currentUser;
    return ListView(
      padding: const EdgeInsets.all(AppSpacing.lg),
      children: <Widget>[
        Card(
          child: Padding(
            padding: const EdgeInsets.all(AppSpacing.lg),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Row(
                  children: <Widget>[
                    const DanusBrandIcon(size: 48),
                    const SizedBox(width: AppSpacing.md),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: <Widget>[
                          Text(
                            user?.namaLengkap.isNotEmpty == true
                                ? user!.namaLengkap
                                : 'Pembeli DanusGo',
                            style: Theme.of(context).textTheme.titleMedium,
                          ),
                          const SizedBox(height: 2),
                          Text(
                            user?.email.isNotEmpty == true
                                ? user!.email
                                : 'Sesi aktif terenkripsi (DD-06)',
                            style: Theme.of(context).textTheme.bodySmall,
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                if (user?.noWa.isNotEmpty == true) ...<Widget>[
                  const SizedBox(height: AppSpacing.md),
                  const Divider(),
                  const SizedBox(height: AppSpacing.md),
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: <Widget>[
                      const Padding(
                        padding: EdgeInsets.only(top: 2),
                        child: Icon(
                          Icons.phone_outlined,
                          size: 16,
                          color: AppColors.textMuted,
                        ),
                      ),
                      const SizedBox(width: AppSpacing.sm),
                      Expanded(
                        child: Wrap(
                          crossAxisAlignment: WrapCrossAlignment.center,
                          children: <Widget>[
                            Text(
                              'WhatsApp COD: ',
                              style: Theme.of(context).textTheme.bodySmall,
                            ),
                            Text(
                              user!.noWa,
                              style: AppTypography.mono(
                                fontSize: 13,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ],
              ],
            ),
          ),
        ),
        const SizedBox(height: AppSpacing.lg),
        OutlinedButton.icon(
          onPressed: _isLoggingOut ? null : _handleLogout,
          icon: const Icon(Icons.logout_rounded, color: AppColors.danger),
          label: Text(
            _isLoggingOut ? 'Mengakhiri Sesi...' : 'Keluar dari Akun',
            style: const TextStyle(color: AppColors.danger),
          ),
        ),
      ],
    );
  }

  Widget _buildFeedbackCard({
    required IconData icon,
    required Color iconColor,
    required String title,
    required String description,
    String? actionLabel,
    VoidCallback? onAction,
  }) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(AppSpacing.xxl),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: <Widget>[
            Container(
              width: 56,
              height: 56,
              decoration: BoxDecoration(
                color: AppColors.surfaceSubtle,
                borderRadius: AppRadii.lgAll,
                border: Border.all(color: AppColors.border),
              ),
              child: Icon(icon, size: 28, color: iconColor),
            ),
            const SizedBox(height: AppSpacing.lg),
            Text(
              title,
              textAlign: TextAlign.center,
              style: Theme.of(context).textTheme.titleMedium,
            ),
            const SizedBox(height: AppSpacing.sm),
            Text(
              description,
              textAlign: TextAlign.center,
              style: Theme.of(context).textTheme.bodyMedium,
            ),
            if (actionLabel != null && onAction != null) ...<Widget>[
              const SizedBox(height: AppSpacing.lg),
              FilledButton(
                onPressed: onAction,
                child: Text(actionLabel),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
