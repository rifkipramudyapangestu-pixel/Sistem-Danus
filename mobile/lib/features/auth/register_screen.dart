import 'package:material_ui/material_ui.dart';

import '../../core/danus_core.dart';
import '../../shared/widgets/danus_brand_logo.dart';
import 'widgets/auth_feedback_banner.dart';

/// Layar Registrasi Akun Pembeli DanusGo (`WP 1.3.2`, `R-01`, `SR-02`, `SR-07`).
///
/// Mengirim pendaftaran ke `POST /api/pembeli_register.php` dengan validasi wajib:
/// - `nama_lengkap`: minimal 3 karakter (maks. 100 karakter).
/// - `email`: format email valid (maks. 100 karakter).
/// - `no_wa`: 10–15 digit angka (spasi/tanda hubung dibersihkan otomatis).
/// - `password`: minimal 8 karakter.
/// - `confirm_password`: wajib cocok dengan `password`.
///
/// Menangani respons galat per-*field* (`400`) serta email duplikat (`409`).
class RegisterScreen extends StatefulWidget {
  const RegisterScreen({
    super.key,
    required this.apiClient,
    this.onRegisterSuccess,
    this.onNavigateToLogin,
  });

  final ApiClient apiClient;
  final void Function(String registeredEmail, String? message)?
      onRegisterSuccess;
  final VoidCallback? onNavigateToLogin;

  @override
  State<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends State<RegisterScreen> {
  static final RegExp _emailPattern = RegExp(
    r'^[^\s@]+@[^\s@]+\.[^\s@]+$',
  );
  static final RegExp _waDigitsPattern = RegExp(r'^[0-9]{10,15}$');
  static final RegExp _waStripPattern = RegExp(r'[\s\-]+');

  final GlobalKey<FormState> _formKey = GlobalKey<FormState>();
  final TextEditingController _namaController = TextEditingController();
  final TextEditingController _emailController = TextEditingController();
  final TextEditingController _noWaController = TextEditingController();
  final TextEditingController _passwordController = TextEditingController();
  final TextEditingController _confirmPasswordController =
      TextEditingController();

  bool _obscurePassword = true;
  bool _obscureConfirmPassword = true;
  bool _isSubmitting = false;

  String? _bannerTitle;
  String? _bannerMessage;
  AuthBannerTone _bannerTone = AuthBannerTone.error;
  IconData? _bannerIcon;

  Map<String, String> _serverFieldErrors = const <String, String>{};

  @override
  void dispose() {
    _namaController.dispose();
    _emailController.dispose();
    _noWaController.dispose();
    _passwordController.dispose();
    _confirmPasswordController.dispose();
    super.dispose();
  }

  String _normalizeWa(String raw) {
    return raw.trim().replaceAll(_waStripPattern, '');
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

  String? _validateNamaLengkap(String? value) {
    final serverError = _serverFieldErrors['nama_lengkap'];
    if (serverError != null && serverError.isNotEmpty) {
      return serverError;
    }

    final trimmed = value?.trim() ?? '';
    if (trimmed.isEmpty) {
      return 'Nama lengkap wajib diisi.';
    }
    if (trimmed.length < 3) {
      return 'Nama lengkap minimal 3 karakter.';
    }
    if (trimmed.length > 100) {
      return 'Nama lengkap maksimal 100 karakter.';
    }
    return null;
  }

  String? _validateEmail(String? value) {
    final serverError = _serverFieldErrors['email'];
    if (serverError != null && serverError.isNotEmpty) {
      return serverError;
    }

    final trimmed = value?.trim().toLowerCase() ?? '';
    if (trimmed.isEmpty) {
      return 'Email wajib diisi.';
    }
    if (!_emailPattern.hasMatch(trimmed)) {
      return 'Format alamat email tidak valid.';
    }
    if (trimmed.length > 100) {
      return 'Alamat email maksimal 100 karakter.';
    }
    return null;
  }

  String? _validateNoWa(String? value) {
    final serverError = _serverFieldErrors['no_wa'];
    if (serverError != null && serverError.isNotEmpty) {
      return serverError;
    }

    final normalized = _normalizeWa(value ?? '');
    if (normalized.isEmpty) {
      return 'Nomor WhatsApp wajib diisi.';
    }
    if (!_waDigitsPattern.hasMatch(normalized)) {
      return 'Nomor WhatsApp harus terdiri dari 10 sampai 15 digit angka.';
    }
    return null;
  }

  String? _validatePassword(String? value) {
    final serverError = _serverFieldErrors['password'];
    if (serverError != null && serverError.isNotEmpty) {
      return serverError;
    }

    final raw = value ?? '';
    if (raw.isEmpty) {
      return 'Kata sandi wajib diisi.';
    }
    if (raw.length < 8) {
      return 'Kata sandi minimal harus 8 karakter.';
    }
    return null;
  }

  String? _validateConfirmPassword(String? value) {
    final serverError = _serverFieldErrors['confirm_password'];
    if (serverError != null && serverError.isNotEmpty) {
      return serverError;
    }

    final raw = value ?? '';
    if (raw.isEmpty) {
      return 'Konfirmasi kata sandi wajib diisi.';
    }
    if (raw != _passwordController.text) {
      return 'Konfirmasi kata sandi tidak cocok.';
    }
    return null;
  }

  Future<void> _submitRegister() async {
    if (_isSubmitting) {
      return;
    }

    FocusScope.of(context).unfocus();

    setState(() {
      _serverFieldErrors = const <String, String>{};
      _bannerTitle = null;
      _bannerMessage = null;
      _bannerIcon = null;
    });

    if (!(_formKey.currentState?.validate() ?? false)) {
      return;
    }

    final normalizedEmail = _emailController.text.trim().toLowerCase();
    final normalizedWa = _normalizeWa(_noWaController.text);

    setState(() {
      _isSubmitting = true;
    });

    try {
      final response = await widget.apiClient.post(
        ApiConfig.pembeliRegisterEndpoint,
        body: <String, Object?>{
          'nama_lengkap': _namaController.text.trim(),
          'email': normalizedEmail,
          'no_wa': normalizedWa,
          'password': _passwordController.text,
          'confirm_password': _confirmPasswordController.text,
        },
      );

      if (!mounted) {
        return;
      }

      final successMessage = response.message ??
          'Registrasi akun pembeli berhasil. Silakan masuk menggunakan email dan kata sandi Anda.';

      if (widget.onRegisterSuccess != null) {
        widget.onRegisterSuccess!(normalizedEmail, successMessage);
      } else {
        Navigator.of(context).pop(normalizedEmail);
      }
    } on ApiException catch (e) {
      if (!mounted) {
        return;
      }
      _applyApiError(e);
    } finally {
      if (mounted) {
        setState(() {
          _isSubmitting = false;
        });
      }
    }
  }

  void _applyApiError(ApiException exception) {
    if (exception.statusCode == 409) {
      setState(() {
        _serverFieldErrors = <String, String>{
          'email': exception.message,
        };
        _bannerTone = AuthBannerTone.error;
        _bannerTitle = 'Email Sudah Terdaftar';
        _bannerMessage = exception.message;
        _bannerIcon = Icons.alternate_email_rounded;
      });
      _formKey.currentState?.validate();
      return;
    }

    if (exception.isValidationError && exception.fieldErrors.isNotEmpty) {
      setState(() {
        _serverFieldErrors = exception.fieldErrors;
        _bannerTone = AuthBannerTone.error;
        _bannerTitle = 'Periksa Data Pendaftaran';
        _bannerMessage = exception.message;
        _bannerIcon = Icons.error_outline_rounded;
      });
      _formKey.currentState?.validate();
      return;
    }

    setState(() {
      _bannerTone = AuthBannerTone.error;
      _bannerTitle = exception.isNetworkError
          ? 'Koneksi Bermasalah'
          : 'Pendaftaran Gagal';
      _bannerMessage = exception.message;
      _bannerIcon = exception.isNetworkError
          ? Icons.wifi_off_rounded
          : Icons.error_outline_rounded;
    });
  }

  void _goToLogin() {
    if (widget.onNavigateToLogin != null) {
      widget.onNavigateToLogin!();
      return;
    }
    Navigator.of(context).pop();
  }

  @override
  Widget build(BuildContext context) {
    final textTheme = Theme.of(context).textTheme;

    return Scaffold(
      backgroundColor: AppColors.canvas,
      appBar: AppBar(
        title: const Text('Daftar Pembeli'),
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
                  const Center(child: DanusBrandIcon(size: 48)),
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
                              'Daftar Akun Baru',
                              style: textTheme.headlineSmall,
                            ),
                            const SizedBox(height: AppSpacing.xs),
                            Text(
                              'Lengkapi data diri Anda untuk membuat akun pembeli danus kampus.',
                              style: textTheme.bodyMedium,
                            ),
                            if (_bannerMessage != null) ...<Widget>[
                              const SizedBox(height: AppSpacing.lg),
                              AuthFeedbackBanner(
                                title: _bannerTitle,
                                message: _bannerMessage!,
                                tone: _bannerTone,
                                icon: _bannerIcon,
                              ),
                            ],
                            const SizedBox(height: AppSpacing.xl),
                            Text(
                              'Nama Lengkap',
                              style: textTheme.labelLarge?.copyWith(fontSize: 13),
                            ),
                            const SizedBox(height: AppSpacing.xs),
                            TextFormField(
                              controller: _namaController,
                              enabled: !_isSubmitting,
                              textCapitalization: TextCapitalization.words,
                              textInputAction: TextInputAction.next,
                              autofillHints: const <String>[AutofillHints.name],
                              decoration: const InputDecoration(
                                hintText: 'Contoh: Budi Mahasiswa',
                                prefixIcon: Icon(Icons.person_outline, size: 20),
                              ),
                              validator: _validateNamaLengkap,
                              onChanged: (_) => _clearFieldError('nama_lengkap'),
                            ),
                            const SizedBox(height: AppSpacing.md),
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
                            const SizedBox(height: AppSpacing.md),
                            Text(
                              'Nomor WhatsApp',
                              style: textTheme.labelLarge?.copyWith(fontSize: 13),
                            ),
                            const SizedBox(height: AppSpacing.xs),
                            TextFormField(
                              controller: _noWaController,
                              enabled: !_isSubmitting,
                              keyboardType: TextInputType.phone,
                              textInputAction: TextInputAction.next,
                              autofillHints: const <String>[
                                AutofillHints.telephoneNumber,
                              ],
                              decoration: const InputDecoration(
                                hintText: '081234567890 (10–15 digit)',
                                prefixIcon: Icon(Icons.phone_outlined, size: 20),
                              ),
                              validator: _validateNoWa,
                              onChanged: (_) => _clearFieldError('no_wa'),
                            ),
                            const SizedBox(height: AppSpacing.md),
                            Text(
                              'Kata Sandi',
                              style: textTheme.labelLarge?.copyWith(fontSize: 13),
                            ),
                            const SizedBox(height: AppSpacing.xs),
                            TextFormField(
                              controller: _passwordController,
                              enabled: !_isSubmitting,
                              obscureText: _obscurePassword,
                              textInputAction: TextInputAction.next,
                              autofillHints: const <String>[
                                AutofillHints.newPassword,
                              ],
                              decoration: InputDecoration(
                                hintText: 'Minimal 8 karakter',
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
                            ),
                            const SizedBox(height: AppSpacing.md),
                            Text(
                              'Konfirmasi Kata Sandi',
                              style: textTheme.labelLarge?.copyWith(fontSize: 13),
                            ),
                            const SizedBox(height: AppSpacing.xs),
                            TextFormField(
                              controller: _confirmPasswordController,
                              enabled: !_isSubmitting,
                              obscureText: _obscureConfirmPassword,
                              textInputAction: TextInputAction.done,
                              autofillHints: const <String>[
                                AutofillHints.newPassword,
                              ],
                              decoration: InputDecoration(
                                hintText: 'Ulangi kata sandi',
                                prefixIcon: const Icon(
                                  Icons.lock_reset_outlined,
                                  size: 20,
                                ),
                                suffixIcon: IconButton(
                                  tooltip: _obscureConfirmPassword
                                      ? 'Tampilkan konfirmasi kata sandi'
                                      : 'Sembunyikan konfirmasi kata sandi',
                                  onPressed: () {
                                    setState(() {
                                      _obscureConfirmPassword =
                                          !_obscureConfirmPassword;
                                    });
                                  },
                                  icon: Icon(
                                    _obscureConfirmPassword
                                        ? Icons.visibility_outlined
                                        : Icons.visibility_off_outlined,
                                    size: 20,
                                  ),
                                ),
                              ),
                              validator: _validateConfirmPassword,
                              onChanged: (_) =>
                                  _clearFieldError('confirm_password'),
                              onFieldSubmitted: (_) => _submitRegister(),
                            ),
                            const SizedBox(height: AppSpacing.xl),
                            FilledButton(
                              onPressed: _isSubmitting ? null : _submitRegister,
                              child: _isSubmitting
                                  ? const SizedBox(
                                      width: 20,
                                      height: 20,
                                      child: CircularProgressIndicator(
                                        strokeWidth: 2.2,
                                        color: Colors.white,
                                      ),
                                    )
                                  : const Text('Daftar Akun'),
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
                                  'Sudah punya akun?',
                                  style: textTheme.bodyMedium,
                                ),
                                TextButton(
                                  onPressed: _isSubmitting ? null : _goToLogin,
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
                                    'Masuk',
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
