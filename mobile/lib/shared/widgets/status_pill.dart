import 'package:material_ui/material_ui.dart';

import '../../core/theme/app_theme.dart';

/// Lencana status berbentuk *pill* ala Take App / Cococart untuk status produk
/// (`Ready`, `PO`) maupun status pesanan COD (`Menunggu`, `Diproses`, `Selesai`).
class StatusPill extends StatelessWidget {
  const StatusPill({
    super.key,
    required this.label,
    required this.foregroundColor,
    required this.backgroundColor,
    required this.borderColor,
  });

  factory StatusPill.fromStatus(String status, {Key? key}) {
    final normalized = status.trim().toLowerCase();
    return switch (normalized) {
      'ready' || 'selesai' => StatusPill(
        key: key,
        label: status,
        foregroundColor: AppColors.success,
        backgroundColor: AppColors.successBg,
        borderColor: AppColors.successBorder,
      ),
      'po' || 'menunggu' => StatusPill(
        key: key,
        label: status,
        foregroundColor: AppColors.warning,
        backgroundColor: AppColors.warningBg,
        borderColor: AppColors.warningBorder,
      ),
      'diproses' => StatusPill(
        key: key,
        label: status,
        foregroundColor: AppColors.info,
        backgroundColor: AppColors.infoBg,
        borderColor: AppColors.infoBorder,
      ),
      _ => StatusPill(
        key: key,
        label: status,
        foregroundColor: AppColors.textSecondary,
        backgroundColor: AppColors.surfaceSubtle,
        borderColor: AppColors.border,
      ),
    };
  }

  final String label;
  final Color foregroundColor;
  final Color backgroundColor;
  final Color borderColor;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(
        color: backgroundColor,
        borderRadius: AppRadii.pill,
        border: Border.all(color: borderColor, width: 1),
      ),
      child: Text(
        label,
        style: Theme.of(context).textTheme.labelSmall?.copyWith(
          color: foregroundColor,
          fontWeight: FontWeight.w700,
          letterSpacing: 0.1,
        ),
      ),
    );
  }
}
