import 'package:material_ui/material_ui.dart';

import '../../../core/theme/app_theme.dart';
import '../../../shared/widgets/status_pill.dart';
import '../models/product_model.dart';

/// Kartu item E-Katalog DanusGo bergaya *marketplace grid* 2 kolom
/// (tanpa badge diskon/promo): foto rasio 1:1 di bagian atas, diikuti nama produk,
/// harga `DM Mono`, label `Bisa COD`, nama organisasi penjual, dan lokasi gedung.
class ProductCard extends StatelessWidget {
  const ProductCard({
    super.key,
    required this.product,
    this.apiBaseUrl,
    this.onTap,
  });

  final ProductModel product;
  final String? apiBaseUrl;
  final VoidCallback? onTap;

  IconData _placeholderIconForCategory(String kategori) {
    return switch (kategori.trim().toLowerCase()) {
      'makanan berat' => Icons.lunch_dining_outlined,
      'camilan' => Icons.bakery_dining_outlined,
      'minuman' => Icons.local_cafe_outlined,
      'merchandise' => Icons.checkroom_outlined,
      _ => Icons.storefront_outlined,
    };
  }

  @override
  Widget build(BuildContext context) {
    final textTheme = Theme.of(context).textTheme;
    final photoUrl = product.resolvePhotoUrl(apiBaseUrl: apiBaseUrl);

    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          mainAxisSize: MainAxisSize.max,
          children: <Widget>[
            AspectRatio(
              aspectRatio: 1,
              child: Stack(
                fit: StackFit.expand,
                children: <Widget>[
                  _buildProductImage(photoUrl),
                  Positioned(
                    top: AppSpacing.sm,
                    left: AppSpacing.sm,
                    child: StatusPill.fromStatus(product.statusKetersediaan),
                  ),
                ],
              ),
            ),
            Expanded(
              child: Padding(
                padding: const EdgeInsets.all(10),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: <Widget>[
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      mainAxisSize: MainAxisSize.min,
                      children: <Widget>[
                        Text(
                          product.namaProduk,
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: textTheme.bodyMedium?.copyWith(
                            color: AppColors.textPrimary,
                            fontSize: 13,
                            fontWeight: FontWeight.w500,
                            height: 1.28,
                          ),
                        ),
                        const SizedBox(height: 5),
                        Text(
                          product.formattedPrice,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: AppTypography.mono(
                            fontSize: 15,
                            fontWeight: FontWeight.w700,
                            color: AppColors.primary,
                          ),
                        ),
                        const SizedBox(height: 3),
                        Text(
                          'Bisa COD',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: textTheme.labelSmall?.copyWith(
                            color: AppColors.warning,
                            fontSize: 11,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ],
                    ),
                    Padding(
                      padding: const EdgeInsets.only(top: 6),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        mainAxisSize: MainAxisSize.min,
                        children: <Widget>[
                          Row(
                            children: <Widget>[
                              const Icon(
                                Icons.storefront_outlined,
                                size: 13,
                                color: AppColors.success,
                              ),
                              const SizedBox(width: 4),
                              Expanded(
                                child: Text(
                                  product.namaOrganisasiPenjual,
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: textTheme.bodySmall?.copyWith(
                                    color: AppColors.textSecondary,
                                    fontSize: 11.5,
                                    height: 1.2,
                                  ),
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 3),
                          Row(
                            children: <Widget>[
                              const Icon(
                                Icons.location_on_outlined,
                                size: 13,
                                color: AppColors.textMuted,
                              ),
                              const SizedBox(width: 4),
                              Expanded(
                                child: Text(
                                  product.lokasiGedung,
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: textTheme.bodySmall?.copyWith(
                                    color: AppColors.textMuted,
                                    fontSize: 11,
                                    height: 1.2,
                                  ),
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
          ],
        ),
      ),
    );
  }

  Widget _buildProductImage(String photoUrl) {
    if (photoUrl.isEmpty) {
      return _buildPlaceholder();
    }

    return Image.network(
      photoUrl,
      fit: BoxFit.cover,
      loadingBuilder: (context, child, loadingProgress) {
        if (loadingProgress == null) {
          return child;
        }
        return Container(
          color: AppColors.surfaceSubtle,
          alignment: Alignment.center,
          child: const SizedBox(
            width: 20,
            height: 20,
            child: CircularProgressIndicator(
              strokeWidth: 2,
              color: AppColors.textMuted,
            ),
          ),
        );
      },
      errorBuilder: (context, error, stackTrace) => _buildPlaceholder(),
    );
  }

  Widget _buildPlaceholder() {
    return Container(
      color: AppColors.surfaceSubtle,
      alignment: Alignment.center,
      child: Icon(
        _placeholderIconForCategory(product.kategori),
        size: 38,
        color: AppColors.textMuted,
      ),
    );
  }
}
