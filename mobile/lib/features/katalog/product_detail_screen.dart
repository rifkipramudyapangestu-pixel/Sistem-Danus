import 'package:material_ui/material_ui.dart';

import '../../core/danus_core.dart';
import '../../shared/widgets/status_pill.dart';
import 'product_model.dart';

/// Halaman **Detail Produk E-Katalog** DanusGo (Tahap M-4: `WP 1.3.3`, `R-03`, `R-04`).
///
/// Menampilkan foto penuh, status `Ready`/`PO`, harga **DM Mono**, informasi penjual
/// (`nama_organisasi_penjual`), lokasi gedung kampus, deskripsi produk, serta tombol
/// aksi **Tambah ke Keranjang** yang siap dihubungkan ke state keranjang COD di **Tahap M-5**.
class ProductDetailScreen extends StatelessWidget {
  const ProductDetailScreen({
    super.key,
    required this.product,
    required this.apiBaseUrl,
    required this.isAuthenticated,
    this.onRequestLogin,
    this.onAddToCart,
  });

  final CatalogProduct product;
  final String apiBaseUrl;
  final bool isAuthenticated;
  final VoidCallback? onRequestLogin;
  final void Function(CatalogProduct product)? onAddToCart;

  void _handleCartAction(BuildContext context) {
    if (!isAuthenticated) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: const Text(
            'Silakan masuk akun pembeli untuk menambahkan produk ke keranjang COD.',
          ),
          action: onRequestLogin == null
              ? null
              : SnackBarAction(
                  label: 'Masuk',
                  textColor: AppColors.accent,
                  onPressed: () {
                    Navigator.of(context).pop();
                    onRequestLogin!.call();
                  },
                ),
        ),
      );
      return;
    }

    if (onAddToCart != null) {
      onAddToCart!(product);
      return;
    }

    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(
        content: Text(
          'Keranjang belanja & Checkout COD akan aktif pada Tahap M-5.',
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final textTheme = Theme.of(context).textTheme;
    final photoUrl = product.resolvedPhotoUrl(apiBaseUrl: apiBaseUrl);

    return Scaffold(
      backgroundColor: AppColors.canvas,
      appBar: AppBar(
        title: const Text('Detail Produk'),
      ),
      body: ListView(
        padding: const EdgeInsets.only(bottom: AppSpacing.section),
        children: <Widget>[
          AspectRatio(
            aspectRatio: 16 / 10,
            child: _ProductHeroImage(
              photoUrl: photoUrl,
              productName: product.namaProduk,
            ),
          ),
          Padding(
            padding: const EdgeInsets.all(AppSpacing.lg),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: <Widget>[
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(AppSpacing.lg),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: <Widget>[
                        Wrap(
                          spacing: AppSpacing.sm,
                          runSpacing: AppSpacing.xs,
                          crossAxisAlignment: WrapCrossAlignment.center,
                          children: <Widget>[
                            StatusPill.fromStatus(product.statusKetersediaan),
                            Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 10,
                                vertical: 4,
                              ),
                              decoration: BoxDecoration(
                                color: AppColors.surfaceSubtle,
                                borderRadius: AppRadii.pill,
                                border: Border.all(color: AppColors.border),
                              ),
                              child: Text(
                                product.kategori,
                                style: textTheme.labelSmall?.copyWith(
                                  color: AppColors.textSecondary,
                                ),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: AppSpacing.md),
                        Text(
                          product.namaProduk,
                          style: textTheme.headlineSmall,
                        ),
                        const SizedBox(height: AppSpacing.sm),
                        Text(
                          AppTypography.formatRupiah(product.harga),
                          style: AppTypography.mono(
                            fontSize: 22,
                            fontWeight: FontWeight.w700,
                            color: AppColors.primary,
                          ),
                        ),
                        const SizedBox(height: AppSpacing.lg),
                        const Divider(),
                        const SizedBox(height: AppSpacing.md),
                        _DetailInfoRow(
                          icon: Icons.groups_outlined,
                          label: 'Organisasi Penjual',
                          value: product.namaOrganisasiPenjual,
                        ),
                        const SizedBox(height: AppSpacing.md),
                        _DetailInfoRow(
                          icon: Icons.location_on_outlined,
                          label: 'Lokasi Gedung / Pengambilan',
                          value: product.lokasiGedung,
                        ),
                        const SizedBox(height: AppSpacing.md),
                        const _DetailInfoRow(
                          icon: Icons.payments_outlined,
                          label: 'Metode Pembayaran',
                          value: 'Cash on Delivery (COD) di lingkungan kampus',
                        ),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: AppSpacing.md),
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(AppSpacing.lg),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: <Widget>[
                        Text(
                          'Deskripsi Produk',
                          style: textTheme.titleMedium,
                        ),
                        const SizedBox(height: AppSpacing.sm),
                        Text(
                          product.deskripsi ??
                              'Belum ada deskripsi tambahan dari penjual untuk produk ini.',
                          style: textTheme.bodyMedium?.copyWith(
                            color: product.deskripsi != null
                                ? AppColors.textSecondary
                                : AppColors.textMuted,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
      bottomNavigationBar: Container(
        decoration: const BoxDecoration(
          color: AppColors.surface,
          border: Border(top: BorderSide(color: AppColors.border)),
        ),
        child: SafeArea(
          top: false,
          child: Padding(
            padding: const EdgeInsets.fromLTRB(
              AppSpacing.lg,
              AppSpacing.md,
              AppSpacing.lg,
              AppSpacing.md,
            ),
            child: Row(
              children: <Widget>[
                Expanded(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: <Widget>[
                      Text(
                        'Harga Satuan',
                        style: textTheme.labelSmall?.copyWith(
                          color: AppColors.textMuted,
                        ),
                      ),
                      Text(
                        AppTypography.formatRupiah(product.harga),
                        style: AppTypography.mono(
                          fontSize: 16,
                          fontWeight: FontWeight.w700,
                          color: AppColors.primary,
                        ),
                        overflow: TextOverflow.ellipsis,
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: AppSpacing.md),
                FilledButton.icon(
                  onPressed: () => _handleCartAction(context),
                  icon: const Icon(Icons.add_shopping_cart_rounded, size: 18),
                  label: const Text('Tambah'),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class _ProductHeroImage extends StatelessWidget {
  const _ProductHeroImage({
    required this.photoUrl,
    required this.productName,
  });

  final String photoUrl;
  final String productName;

  @override
  Widget build(BuildContext context) {
    if (photoUrl.isEmpty) {
      return const _ImageFallback();
    }

    return Container(
      color: AppColors.surfaceSubtle,
      child: Image.network(
        photoUrl,
        fit: BoxFit.cover,
        semanticLabel: 'Foto $productName',
        loadingBuilder: (context, child, progress) {
          if (progress == null) {
            return child;
          }
          return const Center(
            child: CircularProgressIndicator(
              strokeWidth: 2.2,
              color: AppColors.primary,
            ),
          );
        },
        errorBuilder: (context, error, stackTrace) => const _ImageFallback(),
      ),
    );
  }
}

class _ImageFallback extends StatelessWidget {
  const _ImageFallback();

  @override
  Widget build(BuildContext context) {
    return Container(
      color: AppColors.surfaceSubtle,
      child: const Center(
        child: Icon(
          Icons.fastfood_outlined,
          size: 52,
          color: AppColors.textMuted,
        ),
      ),
    );
  }
}

class _DetailInfoRow extends StatelessWidget {
  const _DetailInfoRow({
    required this.icon,
    required this.label,
    required this.value,
  });

  final IconData icon;
  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    final textTheme = Theme.of(context).textTheme;

    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: <Widget>[
        Container(
          width: 34,
          height: 34,
          decoration: BoxDecoration(
            color: AppColors.surfaceSubtle,
            borderRadius: AppRadii.smAll,
            border: Border.all(color: AppColors.border),
          ),
          child: Icon(icon, size: 17, color: AppColors.textSecondary),
        ),
        const SizedBox(width: AppSpacing.md),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: <Widget>[
              Text(
                label,
                style: textTheme.labelSmall?.copyWith(
                  color: AppColors.textMuted,
                ),
              ),
              const SizedBox(height: 2),
              Text(
                value,
                style: textTheme.bodyMedium?.copyWith(
                  color: AppColors.textPrimary,
                  fontWeight: FontWeight.w500,
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }
}
