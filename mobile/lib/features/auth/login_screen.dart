import 'package:material_ui/material_ui.dart';

import '../../core/danus_core.dart';
import '../../shared/widgets/danus_brand_logo.dart';
import 'register_screen.dart';
import 'widgets/auth_feedback_banner.dart';

/// Layar Login Akun Pembeli DanusGo (`WP 1.3.2`, `R-01`, `SR-01`, `SR-02`, `DD-06`).
///
/// Mengirim kredensial ke `POST /api/pembeli_login.php`, menyimpan Bearer Token
/// terenkripsi via [TokenStorage.saveSessionFromLoginData], serta menangani:
/// - `401` Unauthorized: pesan galat generik anti-enumerasi akun.
/// - `403` Forbidden: penolakan login untuk akun ber-role `penjual`.
/// - `429` Too Many Requests: info sisa menit penguncian akun (*lockout* 15 menit).
/// - `400` Bad Request: tampilan pesan validasi per-*field*.
class LoginScreen extends StatefulWidget {
  const LoginScreen({
    super.key,
    required this.apiClient,
    required this.tokenStorage,
    this.initialEmail,
    this.onLoginSuccess,
    this.onNavigateToRegister,
    this.deviceName = 'Android Smartphone',
  });

  final ApiClient apiClient;
  final TokenStorage tokenStorage;
  final String? initialEmail;
  final Future<void> Function(BuyerSessionUser? user)? onLoginSuccess;
  final VoidCallback? onNavigateToRegister;
  final String deviceName;

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  static final RegExp _emailPattern = RegExp(
    r'^[^\s@]+@[^\s@]+\.[^\s@]+$',
  );

  final GlobalKey<FormState> _formKey = GlobalKey<FormState>();
  late final TextEditingController _emailController;
  final TextEditingController _passwordController = TextEditingController();

  bool _obscurePassword = true;
  bool _isSubmitting = false;

  String? _bannerTitle;
  String? _bannerMessage;
  String? _bannerSubtitle;
  AuthBannerTone _bannerTone = AuthBannerTone.error;
  IconData? _bannerIcon;

  Map<String, String> _serverFieldErrors = const <String, String>{};

  @override
  void initState() {
    super.initState();
    _emailController = TextEditingController(
      text: widget.initialEmail?.trim() ?? '',
    );
  }

  @override
  void dispose() {
    _emailController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  void _clearFieldError(String fieldName) {
    if (_serverFieldErrors.containsKey(fieldName)) {
      final updated = Map<String, String>.from(_serverFieldErrors)
        ..remove(fieldName);
      setState(() {
        _serverFieldErrors = updated;
      });
    }
  }

  String? _validateEmail(String? value) {
    final serverError = _serverFieldErrors['email'];
    if (serverError != null && serverError.isNotEmpty) {
      return serverError;
    }

    final trimmed = value?.trim() ?? '';
    if (trimmed.isEmpty) {
      return 'Email wajib diisi.';
    }
    if (!_emailPattern.hasMatch(trimmed)) {
      return 'Format alamat email tidak valid.';
    }
    return null;
  }

  String? _validatePassword(String? value) {
    final serverError = _serverFieldErrors['password'];
    if (serverError != null && serverError.isNotEmpty) {
      return serverError;
    }

    if (value == null || value.isEmpty) {
      return 'Kata sandi wajib diisi.';
    }
    return null;
  }

  Future<void> _submitLogin() async {
    if (_isSubmitting) {
      return;
    }

    FocusScope.of(context).unfocus();

    setState(() {
      _serverFieldErrors = const <String, String>{};
      _bannerTitle = null;
      _bannerMessage = null;
      _bannerSubtitle = null;
      _bannerIcon = null;
    });

    if (!(_formKey.currentState?.validate() ?? false)) {
      return;
    }

    setState(() {
      _isSubmitting = true;
    });

    try {
      final response = await widget.apiClient.post(
        ApiConfig.pembeliLoginEndpoint,
        body: <String, Object?>{
          'email': _emailController.text.trim().toLowerCase(),
          'password': _passwordController.text,
          'device_name': widget.deviceName,
        },
      );

      final loginData = response.dataAsMap;
      await widget.tokenStorage.saveSessionFromLoginData(loginData);
      final savedUser = await widget.tokenStorage.getSavedUser();

      if (!mounted) {
        return;
      }

      if (widget.onLoginSuccess != null) {
        await widget.onLoginSuccess!(savedUser);
      } else {
        Navigator.of(context).pop(savedUser);
      }
    } on ApiException catch (e) {
      if (!mounted) {
        return;
      }
      _applyApiError(e);
    } on ArgumentError {
      if (!mounted) {
        return;
      }
      setState(() {
        _bannerTone = AuthBannerTone.error;
        _bannerTitle = 'Sesi Tidak Valid';
        _bannerMessage =
            'Respons autentikasi dari server tidak valid. Silakan coba masuk kembali.';
        _bannerSubtitle = null;
        _bannerIcon = Icons.error_outline_rounded;
      });
    } finally {
      if (mounted) {
        setState(() {
          _isSubmitting = false;
        });
      }
    }
  }

  void _applyApiError(ApiException exception) {
    if (exception.isRateLimited) {
      final remainingMinutes = exception.retryAfterMinutesRounded;
      final durationHint = remainingMinutes != null
          ? 'Sisa waktu penguncian sekitar $remainingMinutes menit.'
          : 'Silakan tunggu beberapa menit sebelum mencoba kembali.';

      setState(() {
        _bannerTone = AuthBannerTone.warning;
        _bannerTitle = 'Akun Dikunci Sementara';
        _bannerMessage = exception.message;
        _bannerSubtitle = durationHint;
        _bannerIcon = Icons.lock_clock_outlined;
      });
      return;
    }

    if (exception.isForbidden) {
      setState(() {
        _bannerTone = AuthBannerTone.error;
        _bannerTitle = 'Akses Akun Ditolak';
        _bannerMessage = exception.message;
        _bannerSubtitle =
            'Gunakan akun mahasiswa pembeli untuk masuk ke aplikasi mobile.';
        _bannerIcon = Icons.block_rounded;
      });
      return;
    }

    if (exception.isUnauthorized) {
      setState(() {
        _bannerTone = AuthBannerTone.error;
        _bannerTitle = 'Gagal Masuk';
        _bannerMessage = exception.message;
        _bannerSubtitle = null;
        _bannerIcon = Icons.lock_outline_rounded;
      });
      return;
    }

    if (exception.isValidationError && exception.fieldErrors.isNotEmpty) {
      setState(() {
        _serverFieldErrors = exception.fieldErrors;
        _bannerTone = AuthBannerTone.error;
        _bannerTitle = 'Periksa Data Login';
        _bannerMessage = exception.message;
        _bannerSubtitle = null;
        _bannerIcon = Icons.error_outline_rounded;
      });
      _formKey.currentState?.validate();
      return;
    }

    setState(() {
      _bannerTone = AuthBannerTone.error;
      _bannerTitle = exception.isNetworkError ? 'Koneksi Bermasalah' : 'Gagal Masuk';
      _bannerMessage = exception.message;
      _bannerSubtitle = null;
      _bannerIcon = exception.isNetworkError
          ? Icons.wifi_off_rounded
          : Icons.error_outline_rounded;
    });
  }

  void _openRegisterScreen() {
    if (widget.onNavigateToRegister != null) {
      widget.onNavigateToRegister!();
      return;
    }

    Navigator.of(context).pushReplacement(
      MaterialPageRoute<void>(
        builder: (_) => RegisterScreen(
          apiClient: widget.apiClient,
          onRegisterSuccess: (registeredEmail, message) {
            final messenger = ScaffoldMessenger.of(context);
            Navigator.of(context).pushReplacement(
              MaterialPageRoute<void>(
                builder: (_) => LoginScreen(
                  apiClient: widget.apiClient,
                  tokenStorage: widget.tokenStorage,
                  initialEmail: registeredEmail,
                  onLoginSuccess: widget.onLoginSuccess,
                  deviceName: widget.deviceName,
                ),
              ),
            );
            if (message != null && message.isNotEmpty) {
              messenger.showSnackBar(SnackBar(content: Text(message)));
            }
          },
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final textTheme = Theme.of(context).textTheme;

    return Scaffold(
      backgroundColor: AppColors.canvas,
      appBar: AppBar(
        title: const Text('Masuk Pembeli'),
      ),
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(AppSpacing.xxl),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 420),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: <Widget>[
                  const Center(child: DanusBrandIcon(size: 52)),
                  const SizedBox(height: AppSpacing.md),
                  const Center(child: DanusBrandLogo(height: 26)),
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
                              'Masuk Akun Pembeli',
                              style: textTheme.headlineSmall,
                            ),
                            const SizedBox(height: AppSpacing.xs),
                            Text(
                              'Masuk menggunakan akun mahasiswa untuk memesan produk danus COD di lingkungan kampus.',
                              style: textTheme.bodyMedium,
                            ),
                            if (_bannerMessage != null) ...<Widget>[
                              const SizedBox(height: AppSpacing.lg),
                              AuthFeedbackBanner(
                                title: _bannerTitle,
                                message: _bannerMessage!,
                                subtitle: _bannerSubtitle,
                                tone: _bannerTone,
                                icon: _bannerIcon,
                              ),
                            ],
                            const SizedBox(height: AppSpacing.xl),
                            Text(
                              'Email',
                              style: textTheme.labelLarge?.copyWith(fontSize: 13),
                            ),
                            const SizedBox(height: AppSpacing.xs),
                            TextFormField(
                              controller: _emailController,
                              enabled: !_isSubmitting,
                              keyboardType: TextInputType.emailAddress,
                              textInputAction: TextInputAction.next,
                              autocorrect: false,
                              autofillHints: const <String>[AutofillHints.email],
                              decoration: const InputDecoration(
                                hintText: 'contoh@danusgo.ac.id',
                                prefixIcon: Icon(Icons.email_outlined, size: 20),
                              ),
                              validator: _validateEmail,
                              onChanged: (_) => _clearFieldError('email'),
                            ),
                            const SizedBox(height: AppSpacing.lg),
                            Text(
                              'Kata Sandi',
                              style: textTheme.labelLarge?.copyWith(fontSize: 13),
                            ),
                            const SizedBox(height: AppSpacing.xs),
                            TextFormField(
                              controller: _passwordController,
                              enabled: !_isSubmitting,
                              obscureText: _obscurePassword,
                              textInputAction: TextInputAction.done,
                              autofillHints: const <String>[
                                AutofillHints.password,
                              ],
                              decoration: InputDecoration(
                                hintText: 'Masukkan kata sandi',
                                prefixIcon: const Icon(
                                  Icons.lock_outline_rounded,
                                  size: 20,
                                ),
                                suffixIcon: IconButton(
                                  tooltip: _obscurePassword
                                      ? 'Tampilkan kata sandi'
                                      : 'Sembunyikan kata sandi',
                                  onPressed: () {
                                    setState(() {
                                      _obscurePassword = !_obscurePassword;
                                    });
                                  },
                                  icon: Icon(
                                    _obscurePassword
                                        ? Icons.visibility_outlined
                                        : Icons.visibility_off_outlined,
                                    size: 20,
                                  ),
                                ),
                              ),
                              validator: _validatePassword,
                              onChanged: (_) => _clearFieldError('password'),
                              onFieldSubmitted: (_) => _submitLogin(),
                            ),
                            const SizedBox(height: AppSpacing.xl),
                            FilledButton(
                              onPressed: _isSubmitting ? null : _submitLogin,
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
                            const SizedBox(height: AppSpacing.lg),
                            const Divider(),
                            const SizedBox(height: AppSpacing.md),
                            Wrap(
                              alignment: WrapAlignment.center,
                              crossAxisAlignment: WrapCrossAlignment.center,
                              spacing: AppSpacing.xs,
                              children: <Widget>[
                                Text(
                                  'Belum punya akun?',
                                  style: textTheme.bodyMedium,
                                ),
                                TextButton(
                                  onPressed:
                                      _isSubmitting ? null : _openRegisterScreen,
                                  style: TextButton.styleFrom(
                                    padding: const EdgeInsets.symmetric(
                                      horizontal: 6,
                                      vertical: 4,
                                    ),
                                    minimumSize: Size.zero,
                                    tapTargetSize:
                                        MaterialTapTargetSize.shrinkWrap,
                                  ),
                                  child: const Text(
                                    'Daftar Akun Baru',
                                    style: TextStyle(
                                      fontWeight: FontWeight.w700,
                                      decoration: TextDecoration.underline,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),
                    ),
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
