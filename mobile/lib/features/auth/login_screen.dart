import 'package:material_ui/material_ui.dart';

import '../../core/danus_core.dart';
import '../../shared/widgets/danus_brand_logo.dart';

/// Layar **Login Akun Pembeli** DanusGo (`POST /api/pembeli_login.php`).
///
/// Kepatuhan Keamanan (`SR-01`, `SR-02`, `DD-06`):
/// - Menampilkan pesan gagal generik (`401`) tanpa membocorkan eksistensi akun.
/// - Menolak akun penjual (`403`) yang mencoba masuk di Mobile App Pembeli.
/// - Menangani penguncian sementara (`429`) beserta informasi sisa waktu tunggu.
/// - Menyimpan *Bearer Token* secara terenkripsi melalui [TokenStorage].
class LoginScreen extends StatefulWidget {
  const LoginScreen({
    super.key,
    required this.apiClient,
    required this.onLoginSuccess,
    this.onNavigateToRegister,
    this.onBrowseAsGuest,
    this.initialEmail,
    this.infoMessage,
  });

  final ApiClient apiClient;
  final Future<void> Function(BuyerSessionUser? user) onLoginSuccess;
  final VoidCallback? onNavigateToRegister;
  final VoidCallback? onBrowseAsGuest;
  final String? initialEmail;
  final String? infoMessage;

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _emailController;
  final _passwordController = TextEditingController();

  bool _obscurePassword = true;
  bool _isSubmitting = false;
  bool _isRateLimited = false;
  String? _bannerError;
  Map<String, String> _serverFieldErrors = const <String, String>{};

  static final RegExp _emailPattern = RegExp(r'^[^\s@]+@[^\s@]+\.[^\s@]+$');

  @override
  void initState() {
    super.initState();
    _emailController = TextEditingController(text: widget.initialEmail ?? '');
  }

  @override
  void dispose() {
    _emailController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  String _formatRetryDuration(int seconds) {
    if (seconds <= 0) {
      return '';
    }
    final minutes = seconds ~/ 60;
    final remSeconds = seconds % 60;
    if (minutes > 0 && remSeconds > 0) {
      return '$minutes menit $remSeconds detik';
    }
    if (minutes > 0) {
      return '$minutes menit';
    }
    return '$remSeconds detik';
  }

  Future<void> _submit() async {
    FocusScope.of(context).unfocus();
    setState(() {
      _bannerError = null;
      _isRateLimited = false;
      _serverFieldErrors = const <String, String>{};
    });

    if (!(_formKey.currentState?.validate() ?? false)) {
      return;
    }

    setState(() => _isSubmitting = true);

    try {
      final response = await widget.apiClient.post(
        ApiConfig.pembeliLoginEndpoint,
        body: <String, Object?>{
          'email': _emailController.text.trim().toLowerCase(),
          'password': _passwordController.text,
          'device_name': 'Android Pembeli',
        },
      );

      final data = response.dataAsMap;
      await widget.apiClient.tokenStorage.saveSessionFromLoginData(data);
      final savedUser = await widget.apiClient.tokenStorage.getSavedUser();

      if (!mounted) {
        return;
      }
      setState(() => _isSubmitting = false);
      await widget.onLoginSuccess(savedUser);
    } on ApiException catch (e) {
      if (!mounted) {
        return;
      }
      var displayMessage = e.message;
      if (e.isRateLimited &&
          e.retryAfterSeconds != null &&
          e.retryAfterSeconds! > 0) {
        final waitLabel = _formatRetryDuration(e.retryAfterSeconds!);
        displayMessage = '${e.message} (Coba lagi dalam $waitLabel.)';
      }

      setState(() {
        _bannerError = displayMessage;
        _isRateLimited = e.isRateLimited;
        _serverFieldErrors = e.fieldErrors;
        _isSubmitting = false;
      });
    }
  }

  String? _validateEmail(String? value) {
    final serverErr = _serverFieldErrors['email'];
    if (serverErr != null && serverErr.isNotEmpty) {
      return serverErr;
    }
    final trimmed = (value ?? '').trim();
    if (trimmed.isEmpty) {
      return 'Email wajib diisi.';
    }
    if (!_emailPattern.hasMatch(trimmed)) {
      return 'Format alamat email tidak valid.';
    }
    return null;
  }

  String? _validatePassword(String? value) {
    final serverErr = _serverFieldErrors['password'];
    if (serverErr != null && serverErr.isNotEmpty) {
      return serverErr;
    }
    if ((value ?? '').isEmpty) {
      return 'Kata sandi wajib diisi.';
    }
    return null;
  }

  @override
  Widget build(BuildContext context) {
    final textTheme = Theme.of(context).textTheme;

    return Scaffold(
      backgroundColor: AppColors.canvas,
      appBar: AppBar(
        title: const Text('Masuk Akun Pembeli'),
      ),
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(AppSpacing.lg),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 420),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: <Widget>[
                  const Center(child: DanusBrandIcon(size: 52)),
                  const SizedBox(height: AppSpacing.md),
                  const Center(child: DanusBrandLogo(height: 24)),
                  const SizedBox(height: AppSpacing.xl),
                  Card(
                    child: Padding(
                      padding: const EdgeInsets.all(AppSpacing.xl),
                      child: Form(
                        key: _formKey,
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.stretch,
                          children: <Widget>[
                            Text(
                              'Selamat Datang Kembali',
                              style: textTheme.headlineSmall,
                            ),
                            const SizedBox(height: AppSpacing.xs),
                            Text(
                              'Masuk menggunakan akun pembeli untuk memesan Danus COD dan melacak status pesananmu.',
                              style: textTheme.bodyMedium,
                            ),
                            if (widget.infoMessage != null &&
                                widget.infoMessage!.trim().isNotEmpty &&
                                _bannerError == null) ...<Widget>[
                              const SizedBox(height: AppSpacing.lg),
                              _StatusBanner(
                                icon: Icons.check_circle_outline_rounded,
                                message: widget.infoMessage!,
                                foregroundColor: AppColors.success,
                                backgroundColor: AppColors.successBg,
                                borderColor: AppColors.successBorder,
                              ),
                            ],
                            if (_bannerError != null) ...<Widget>[
                              const SizedBox(height: AppSpacing.lg),
                              _StatusBanner(
                                icon: _isRateLimited
                                    ? Icons.lock_clock_outlined
                                    : Icons.error_outline_rounded,
                                message: _bannerError!,
                                foregroundColor: _isRateLimited
                                    ? AppColors.warning
                                    : AppColors.danger,
                                backgroundColor: _isRateLimited
                                    ? AppColors.warningBg
                                    : AppColors.dangerBg,
                                borderColor: _isRateLimited
                                    ? AppColors.warningBorder
                                    : AppColors.dangerBorder,
                              ),
                            ],
                            const SizedBox(height: AppSpacing.xl),
                            TextFormField(
                              controller: _emailController,
                              keyboardType: TextInputType.emailAddress,
                              textInputAction: TextInputAction.next,
                              autocorrect: false,
                              enabled: !_isSubmitting,
                              validator: _validateEmail,
                              onChanged: (_) {
                                if (_serverFieldErrors.containsKey('email')) {
                                  setState(() {
                                    _serverFieldErrors =
                                        Map<String, String>.from(
                                          _serverFieldErrors,
                                        )..remove('email');
                                  });
                                }
                              },
                              decoration: const InputDecoration(
                                labelText: 'Email',
                                hintText: 'nama@danusgo.ac.id',
                                prefixIcon: Icon(Icons.email_outlined),
                              ),
                            ),
                            const SizedBox(height: AppSpacing.lg),
                            TextFormField(
                              controller: _passwordController,
                              obscureText: _obscurePassword,
                              textInputAction: TextInputAction.done,
                              enabled: !_isSubmitting,
                              validator: _validatePassword,
                              onFieldSubmitted: (_) => _submit(),
                              onChanged: (_) {
                                if (_serverFieldErrors.containsKey(
                                  'password',
                                )) {
                                  setState(() {
                                    _serverFieldErrors =
                                        Map<String, String>.from(
                                          _serverFieldErrors,
                                        )..remove('password');
                                  });
                                }
                              },
                              decoration: InputDecoration(
                                labelText: 'Kata Sandi',
                                hintText: 'Masukkan kata sandi',
                                prefixIcon: const Icon(
                                  Icons.lock_outline_rounded,
                                ),
                                suffixIcon: IconButton(
                                  onPressed: () {
                                    setState(() {
                                      _obscurePassword = !_obscurePassword;
                                    });
                                  },
                                  tooltip: _obscurePassword
                                      ? 'Tampilkan kata sandi'
                                      : 'Sembunyikan kata sandi',
                                  icon: Icon(
                                    _obscurePassword
                                        ? Icons.visibility_outlined
                                        : Icons.visibility_off_outlined,
                                  ),
                                ),
                              ),
                            ),
                            const SizedBox(height: AppSpacing.xl),
                            FilledButton(
                              onPressed: _isSubmitting ? null : _submit,
                              child: _isSubmitting
                                  ? const SizedBox(
                                      width: 20,
                                      height: 20,
                                      child: CircularProgressIndicator(
                                        strokeWidth: 2.2,
                                        color: Colors.white,
                                      ),
                                    )
                                  : const Text('Masuk'),
                            ),
                            const SizedBox(height: AppSpacing.md),
                            Wrap(
                              alignment: WrapAlignment.center,
                              crossAxisAlignment: WrapCrossAlignment.center,
                              children: <Widget>[
                                Text(
                                  'Belum punya akun? ',
                                  style: textTheme.bodySmall,
                                ),
                                TextButton(
                                  onPressed: _isSubmitting
                                      ? null
                                      : widget.onNavigateToRegister,
                                  style: TextButton.styleFrom(
                                    padding: const EdgeInsets.symmetric(
                                      horizontal: 6,
                                      vertical: 4,
                                    ),
                                    minimumSize: Size.zero,
                                    tapTargetSize:
                                        MaterialTapTargetSize.shrinkWrap,
                                  ),
                                  child: const Text('Daftar di sini'),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                  if (widget.onBrowseAsGuest != null) ...<Widget>[
                    const SizedBox(height: AppSpacing.md),
                    TextButton.icon(
                      onPressed: _isSubmitting ? null : widget.onBrowseAsGuest,
                      icon: const Icon(Icons.storefront_outlined, size: 18),
                      label: const Text('Jelajahi Katalog Publik'),
                    ),
                  ],
                  const SizedBox(height: AppSpacing.md),
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: <Widget>[
                      const Padding(
                        padding: EdgeInsets.only(top: 2),
                        child: Icon(
                          Icons.shield_outlined,
                          size: 16,
                          color: AppColors.textMuted,
                        ),
                      ),
                      const SizedBox(width: AppSpacing.sm),
                      Expanded(
                        child: Text(
                          'Akun dikunci sementara 15 menit setelah 5x gagal login. Token sesi disimpan terenkripsi (DD-06).',
                          style: textTheme.bodySmall,
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class _StatusBanner extends StatelessWidget {
  const _StatusBanner({
    required this.icon,
    required this.message,
    required this.foregroundColor,
    required this.backgroundColor,
    required this.borderColor,
  });

  final IconData icon;
  final String message;
  final Color foregroundColor;
  final Color backgroundColor;
  final Color borderColor;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(AppSpacing.md),
      decoration: BoxDecoration(
        color: backgroundColor,
        borderRadius: AppRadii.mdAll,
        border: Border.all(color: borderColor),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Icon(icon, size: 18, color: foregroundColor),
          const SizedBox(width: AppSpacing.sm),
          Expanded(
            child: Text(
              message,
              style: Theme.of(context).textTheme.bodySmall?.copyWith(
                color: foregroundColor,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
