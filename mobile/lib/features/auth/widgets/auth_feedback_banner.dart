import 'package:material_ui/material_ui.dart';

import '../../../core/theme/app_theme.dart';

/// Jenis tampilan banner umpan balik pada layar autentikasi pembeli.
enum AuthBannerTone {
  error,
  warning,
  info,
}

/// Banner ringkas untuk menampilkan pesan galat/status API (`401`, `403`, `429`, `409`, `400`)
/// tanpa mengekspos detail teknis server (`SR-01`, `SR-02`, `SR-08`).
class AuthFeedbackBanner extends StatelessWidget {
  const AuthFeedbackBanner({
    super.key,
    required this.message,
    this.tone = AuthBannerTone.error,
    this.title,
    this.subtitle,
    this.icon,
  });

  final String message;
  final AuthBannerTone tone;
  final String? title;
  final String? subtitle;
  final IconData? icon;

  @override
  Widget build(BuildContext context) {
    final (Color fg, Color bg, Color border, IconData defaultIcon) =
        switch (tone) {
      AuthBannerTone.error => (
          AppColors.danger,
          AppColors.dangerBg,
          AppColors.dangerBorder,
          Icons.error_outline_rounded,
        ),
      AuthBannerTone.warning => (
          AppColors.warning,
          AppColors.warningBg,
          AppColors.warningBorder,
          Icons.lock_clock_outlined,
        ),
      AuthBannerTone.info => (
          AppColors.info,
          AppColors.infoBg,
          AppColors.infoBorder,
          Icons.info_outline_rounded,
        ),
    };

    final textTheme = Theme.of(context).textTheme;

    return Semantics(
      liveRegion: true,
      child: Container(
        padding: const EdgeInsets.all(AppSpacing.md),
        decoration: BoxDecoration(
          color: bg,
          borderRadius: AppRadii.mdAll,
          border: Border.all(color: border, width: 1),
        ),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: <Widget>[
            Icon(icon ?? defaultIcon, size: 20, color: fg),
            const SizedBox(width: AppSpacing.sm),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisSize: MainAxisSize.min,
                children: <Widget>[
                  if (title != null && title!.trim().isNotEmpty) ...<Widget>[
                    Text(
                      title!,
                      style: textTheme.labelLarge?.copyWith(
                        color: fg,
                        fontSize: 13,
                      ),
                    ),
                    const SizedBox(height: 2),
                  ],
                  Text(
                    message,
                    style: textTheme.bodySmall?.copyWith(
                      color: AppColors.textPrimary,
                      fontSize: 12.5,
                      height: 1.4,
                    ),
                  ),
                  if (subtitle != null &&
                      subtitle!.trim().isNotEmpty) ...<Widget>[
                    const SizedBox(height: AppSpacing.xs),
                    Text(
                      subtitle!,
                      style: textTheme.labelMedium?.copyWith(
                        color: fg,
                        fontSize: 12,
                      ),
                    ),
                  ],
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
