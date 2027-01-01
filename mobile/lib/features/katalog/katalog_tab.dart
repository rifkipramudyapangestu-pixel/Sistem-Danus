import 'dart:async';

import 'package:material_ui/material_ui.dart';

import '../../core/danus_core.dart';
import '../../shared/widgets/status_pill.dart';
import 'product_detail_screen.dart';
import 'product_model.dart';

/// Tab **Beranda E-Katalog & Filter Hyper-Local** DanusGo (Tahap M-4:
/// `WP 1.3.3`, `WP 3.2.1`, `R-03`, `R-04`, target cari produk `< 1` menit).
///
/// Fitur utama:
/// - *Search Bar* (`q`) untuk nama produk atau gedung dengan debounce 350ms.
/// - *Filter Chips* **Kategori** (`Makanan Berat`, `Camilan`, `Minuman`, `Merchandise`).
/// - *Filter Chips* **Status Ketersediaan** (`Ready`, `PO`).
/// - *Dropdown* **Lokasi Gedung** (dikumpulkan dinamis dari daftar katalog publik).
/// - Kartu produk bergaya **Cococart** dengan thumbnail foto (`ApiConfig.resolveAssetUrl`).
/// - Klik kartu membuka [ProductDetailScreen].
class KatalogTab extends StatefulWidget {
  const KatalogTab({
    super.key,
    required this.apiClient,
    required this.isAuthenticated,
    this.currentUser,
    this.onRequestLogin,
    this.autoFetchOnInit = true,
  });

  final ApiClient apiClient;
  final bool isAuthenticated;
  final BuyerSessionUser? currentUser;
  final VoidCallback? onRequestLogin;
  final bool autoFetchOnInit;

  @override
  State<KatalogTab> createState() => _KatalogTabState();
}

class _KatalogTabState extends State<KatalogTab> {
  final _searchController = TextEditingController();
  Timer? _searchDebounce;

  bool _isLoading = false;
  String? _errorMessage;
  List<CatalogProduct> _products = const <CatalogProduct>[];
  Set<String> _knownLocations = const <String>{};

  String _searchQuery = '';
  String? _selectedCategory;
  String? _selectedStatus;
  String? _selectedLocation;

  bool get _hasActiveFilter =>
      _searchQuery.isNotEmpty ||
      _selectedCategory != null ||
      _selectedStatus != null ||
      _selectedLocation != null;

  @override
  void initState() {
    super.initState();
    if (widget.autoFetchOnInit) {
      _loadCatalog();
    }
  }

  @override
  void dispose() {
    _searchDebounce?.cancel();
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _loadCatalog() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final response = await widget.apiClient.fetchPublicCatalog(
        kategori: _selectedCategory,
        lokasiGedung: _selectedLocation,
        status: _selectedStatus,
        query: _searchQuery.isEmpty ? null : _searchQuery,
      );

      final parsed = response.dataAsMapList
          .map(CatalogProduct.fromJson)
          .toList(growable: false);

      final updatedLocations = Set<String>.from(_knownLocations);
      for (final product in parsed) {
        final loc = product.lokasiGedung.trim();
        if (loc.isNotEmpty) {
          updatedLocations.add(loc);
        }
      }

      if (!mounted) {
        return;
      }

      setState(() {
        _products = parsed;
        _knownLocations = updatedLocations;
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

  void _onSearchChanged(String value) {
    setState(() {});
    _searchDebounce?.cancel();
    _searchDebounce = Timer(const Duration(milliseconds: 350), () {
      final trimmed = value.trim();
      if (trimmed != _searchQuery) {
        _searchQuery = trimmed;
        _loadCatalog();
      }
    });
  }

  void _onSearchSubmitted(String value) {
    _searchDebounce?.cancel();
    final trimmed = value.trim();
    _searchQuery = trimmed;
    _loadCatalog();
  }

  void _clearSearch() {
    _searchDebounce?.cancel();
    _searchController.clear();
    if (_searchQuery.isNotEmpty) {
      setState(() => _searchQuery = '');
      _loadCatalog();
    } else {
      setState(() {});
    }
  }

  void _resetFilters() {
    _searchDebounce?.cancel();
    _searchController.clear();
    setState(() {
      _searchQuery = '';
      _selectedCategory = null;
      _selectedStatus = null;
      _selectedLocation = null;
    });
    _loadCatalog();
  }

  void _openProductDetail(CatalogProduct product) {
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => ProductDetailScreen(
          product: product,
          apiBaseUrl: widget.apiClient.baseUrl,
          isAuthenticated: widget.isAuthenticated,
          onRequestLogin: widget.onRequestLogin,
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final locationOptions = _knownLocations.toList()..sort();
    if (_selectedLocation != null &&
        !locationOptions.contains(_selectedLocation)) {
      locationOptions.add(_selectedLocation!);
      locationOptions.sort();
    }

    return RefreshIndicator(
      color: AppColors.primary,
      onRefresh: _loadCatalog,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(AppSpacing.lg),
        children: <Widget>[
          _buildHeaderCard(),
          const SizedBox(height: AppSpacing.md),
          _buildSearchAndFilters(locationOptions),
          const SizedBox(height: AppSpacing.md),
          _buildResultSummary(),
          const SizedBox(height: AppSpacing.md),
          if (_isLoading)
            const Padding(
              padding: EdgeInsets.symmetric(vertical: 48),
              child: Center(
                child: CircularProgressIndicator(color: AppColors.primary),
              ),
            )
          else if (_errorMessage != null)
            _buildFeedbackCard(
              icon: Icons.wifi_off_rounded,
              iconColor: AppColors.danger,
              title: 'Gagal Memuat Katalog',
              description: _errorMessage!,
              actionLabel: 'Coba Lagi',
              onAction: _loadCatalog,
            )
          else if (_products.isEmpty && _hasActiveFilter)
            _buildFeedbackCard(
              icon: Icons.search_off_rounded,
              iconColor: AppColors.textMuted,
              title: 'Produk Tidak Ditemukan',
              description:
                  'Tidak ada produk yang cocok dengan kata kunci atau filter saat ini.',
              actionLabel: 'Reset Filter',
              onAction: _resetFilters,
            )
          else if (_products.isEmpty)
            _buildFeedbackCard(
              icon: Icons.storefront_outlined,
              iconColor: AppColors.textMuted,
              title: 'Katalog Masih Kosong',
              description:
                  'Belum ada produk danus aktif yang tersedia saat ini. Tarik ke bawah untuk memuat ulang.',
              actionLabel: 'Muat Ulang',
              onAction: _loadCatalog,
            )
          else
            ..._products.map(_buildProductCard),
        ],
      ),
    );
  }

  Widget _buildHeaderCard() {
    final userName = widget.currentUser?.namaLengkap.trim();
    final greeting =
        (widget.isAuthenticated && userName != null && userName.isNotEmpty)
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
                    overflow: TextOverflow.ellipsis,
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
              'Temukan makanan, camilan, minuman, dan merchandise ORMAWA/UKM berdasarkan gedung & status Ready/PO.',
              style: Theme.of(context).textTheme.bodyMedium,
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildSearchAndFilters(List<String> locationOptions) {
    final textTheme = Theme.of(context).textTheme;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: <Widget>[
        TextField(
          controller: _searchController,
          textInputAction: TextInputAction.search,
          onChanged: _onSearchChanged,
          onSubmitted: _onSearchSubmitted,
          decoration: InputDecoration(
            hintText: 'Cari nama produk atau gedung...',
            prefixIcon: const Icon(Icons.search_rounded),
            suffixIcon: _searchController.text.isEmpty
                ? null
                : IconButton(
                    onPressed: _clearSearch,
                    tooltip: 'Hapus pencarian',
                    icon: const Icon(Icons.close_rounded, size: 18),
                  ),
          ),
        ),
        const SizedBox(height: AppSpacing.md),
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          child: Row(
            children: <Widget>[
              _buildFilterChip(
                label: 'Semua',
                selected: _selectedCategory == null,
                onTap: () {
                  if (_selectedCategory != null) {
                    setState(() => _selectedCategory = null);
                    _loadCatalog();
                  }
                },
              ),
              ...CatalogConstants.categories.map(
                (category) => Padding(
                  padding: const EdgeInsets.only(left: AppSpacing.sm),
                  child: _buildFilterChip(
                    label: category,
                    selected: _selectedCategory == category,
                    onTap: () {
                      setState(() {
                        _selectedCategory = (_selectedCategory == category)
                            ? null
                            : category;
                      });
                      _loadCatalog();
                    },
                  ),
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: AppSpacing.sm),
        Row(
          children: <Widget>[
            Expanded(
              child: SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                child: Row(
                  children: <Widget>[
                    _buildStatusChip(
                      label: 'Semua',
                      selected: _selectedStatus == null,
                      onTap: () {
                        if (_selectedStatus != null) {
                          setState(() => _selectedStatus = null);
                          _loadCatalog();
                        }
                      },
                    ),
                    ...CatalogConstants.statuses.map(
                      (status) => Padding(
                        padding: const EdgeInsets.only(left: AppSpacing.xs),
                        child: _buildStatusChip(
                          label: status,
                          selected: _selectedStatus == status,
                          onTap: () {
                            setState(() {
                              _selectedStatus = (_selectedStatus == status)
                                  ? null
                                  : status;
                            });
                            _loadCatalog();
                          },
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
        const SizedBox(height: AppSpacing.sm),
        DropdownButtonFormField<String>(
          initialValue: _selectedLocation ?? '',
          isExpanded: true,
          decoration: InputDecoration(
            labelText: 'Lokasi Gedung',
            prefixIcon: const Icon(Icons.location_on_outlined, size: 19),
            contentPadding: const EdgeInsets.symmetric(
              horizontal: 12,
              vertical: 10,
            ),
            labelStyle: textTheme.bodySmall?.copyWith(
              color: AppColors.textSecondary,
              fontWeight: FontWeight.w600,
            ),
          ),
          items: <DropdownMenuItem<String>>[
            const DropdownMenuItem<String>(
              value: '',
              child: Text(
                'Semua Gedung Kampus',
                overflow: TextOverflow.ellipsis,
              ),
            ),
            ...locationOptions.map(
              (location) => DropdownMenuItem<String>(
                value: location,
                child: Text(
                  location,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
            ),
          ],
          onChanged: (value) {
            final normalized = (value == null || value.isEmpty) ? null : value;
            if (normalized != _selectedLocation) {
              setState(() => _selectedLocation = normalized);
              _loadCatalog();
            }
          },
        ),
      ],
    );
  }

  Widget _buildFilterChip({
    required String label,
    required bool selected,
    required VoidCallback onTap,
  }) {
    return ChoiceChip(
      label: Text(label),
      selected: selected,
      showCheckmark: false,
      onSelected: (_) => onTap(),
      labelStyle: Theme.of(context).textTheme.labelMedium?.copyWith(
        color: selected ? Colors.white : AppColors.textPrimary,
        fontWeight: FontWeight.w600,
      ),
      selectedColor: AppColors.primary,
      backgroundColor: AppColors.surface,
      side: BorderSide(
        color: selected ? AppColors.primary : AppColors.border,
      ),
    );
  }

  Widget _buildStatusChip({
    required String label,
    required bool selected,
    required VoidCallback onTap,
  }) {
    final (Color activeBg, Color activeFg, Color activeBorder) =
        switch (label) {
          'Ready' => (
            AppColors.success,
            Colors.white,
            AppColors.success,
          ),
          'PO' => (
            AppColors.warning,
            Colors.white,
            AppColors.warning,
          ),
          _ => (
            AppColors.primary,
            Colors.white,
            AppColors.primary,
          ),
        };

    return ChoiceChip(
      label: Text(label),
      selected: selected,
      showCheckmark: false,
      onSelected: (_) => onTap(),
      labelStyle: Theme.of(context).textTheme.labelSmall?.copyWith(
        color: selected ? activeFg : AppColors.textSecondary,
        fontWeight: FontWeight.w700,
      ),
      selectedColor: activeBg,
      backgroundColor: AppColors.surface,
      side: BorderSide(color: selected ? activeBorder : AppColors.border),
      visualDensity: VisualDensity.compact,
    );
  }

  Widget _buildResultSummary() {
    return Row(
      children: <Widget>[
        Expanded(
          child: Text(
            _isLoading
                ? 'Memuat daftar produk...'
                : '${_products.length} produk ditemukan',
            style: Theme.of(context).textTheme.bodySmall?.copyWith(
              color: AppColors.textSecondary,
              fontWeight: FontWeight.w600,
            ),
            overflow: TextOverflow.ellipsis,
          ),
        ),
        if (_hasActiveFilter)
          TextButton.icon(
            onPressed: _resetFilters,
            style: TextButton.styleFrom(
              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
              minimumSize: Size.zero,
              tapTargetSize: MaterialTapTargetSize.shrinkWrap,
            ),
            icon: const Icon(Icons.filter_alt_off_outlined, size: 16),
            label: const Text('Reset Filter'),
          ),
      ],
    );
  }

  Widget _buildProductCard(CatalogProduct product) {
    final textTheme = Theme.of(context).textTheme;
    final photoUrl = product.resolvedPhotoUrl(
      apiBaseUrl: widget.apiClient.baseUrl,
    );

    return Padding(
      padding: const EdgeInsets.only(bottom: AppSpacing.md),
      child: Card(
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: () => _openProductDetail(product),
          child: Padding(
            padding: const EdgeInsets.all(AppSpacing.md),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                _ProductThumbnail(
                  photoUrl: photoUrl,
                  productName: product.namaProduk,
                ),
                const SizedBox(width: AppSpacing.md),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: <Widget>[
                      Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: <Widget>[
                          Expanded(
                            child: Text(
                              product.namaProduk,
                              style: textTheme.titleMedium,
                              maxLines: 2,
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                          const SizedBox(width: AppSpacing.sm),
                          StatusPill.fromStatus(product.statusKetersediaan),
                        ],
                      ),
                      const SizedBox(height: AppSpacing.xs),
                      Text(
                        '${product.namaOrganisasiPenjual} • ${product.kategori}',
                        style: textTheme.bodySmall,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                      const SizedBox(height: AppSpacing.xs),
                      Row(
                        children: <Widget>[
                          const Icon(
                            Icons.location_on_outlined,
                            size: 14,
                            color: AppColors.textMuted,
                          ),
                          const SizedBox(width: 4),
                          Expanded(
                            child: Text(
                              product.lokasiGedung,
                              style: textTheme.bodySmall?.copyWith(
                                color: AppColors.textSecondary,
                              ),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: AppSpacing.sm),
                      Row(
                        children: <Widget>[
                          Expanded(
                            child: Text(
                              AppTypography.formatRupiah(product.harga),
                              style: AppTypography.mono(
                                fontSize: 15,
                                fontWeight: FontWeight.w700,
                                color: AppColors.primary,
                              ),
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                          Text(
                            'Detail →',
                            style: textTheme.labelSmall?.copyWith(
                              color: AppColors.textMuted,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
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

class _ProductThumbnail extends StatelessWidget {
  const _ProductThumbnail({
    required this.photoUrl,
    required this.productName,
  });

  final String photoUrl;
  final String productName;

  @override
  Widget build(BuildContext context) {
    return ClipRRect(
      borderRadius: AppRadii.mdAll,
      child: Container(
        width: 76,
        height: 76,
        decoration: BoxDecoration(
          color: AppColors.surfaceSubtle,
          borderRadius: AppRadii.mdAll,
          border: Border.all(color: AppColors.border),
        ),
        child: photoUrl.isEmpty
            ? const _ThumbnailFallback()
            : Image.network(
                photoUrl,
                fit: BoxFit.cover,
                semanticLabel: 'Foto $productName',
                errorBuilder: (context, error, stackTrace) =>
                    const _ThumbnailFallback(),
                loadingBuilder: (context, child, progress) {
                  if (progress == null) {
                    return child;
                  }
                  return const Center(
                    child: SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(
                        strokeWidth: 2,
                        color: AppColors.textMuted,
                      ),
                    ),
                  );
                },
              ),
      ),
    );
  }
}

class _ThumbnailFallback extends StatelessWidget {
  const _ThumbnailFallback();

  @override
  Widget build(BuildContext context) {
    return const Center(
      child: Icon(
        Icons.fastfood_outlined,
        size: 28,
        color: AppColors.textMuted,
      ),
    );
  }
}
