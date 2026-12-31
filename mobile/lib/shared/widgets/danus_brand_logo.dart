import 'package:flutter_svg/flutter_svg.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/theme/app_assets.dart';

/// Widget logo horizontal resmi DanusGo (Konsep 3 — `dG` Smile Monogram).
class DanusBrandLogo extends StatelessWidget {
  const DanusBrandLogo({
    super.key,
    this.height = 30,
    this.light = false,
  });

  final double height;
  final bool light;

  @override
  Widget build(BuildContext context) {
    return SvgPicture.asset(
      light ? AppAssets.logoLight : AppAssets.logoDark,
      height: height,
      semanticsLabel: 'Logo DanusGo',
    );
  }
}

/// Widget ikon persegi monogram `dG` Smile Monogram untuk splash, header, atau avatar.
class DanusBrandIcon extends StatelessWidget {
  const DanusBrandIcon({
    super.key,
    this.size = 44,
    this.light = false,
  });

  final double size;
  final bool light;

  @override
  Widget build(BuildContext context) {
    return SvgPicture.asset(
      light ? AppAssets.iconLight : AppAssets.iconDark,
      width: size,
      height: size,
      semanticsLabel: 'Ikon DanusGo',
    );
  }
}
