import 'package:material_ui/material_ui.dart';

import '../../core/danus_core.dart';
import '../../shared/widgets/danus_brand_logo.dart';

/// Layar **Registrasi Akun Pembeli** DanusGo (`POST /api/pembeli_register.php`).
///
/// Validasi sisi klien diselaraskan dengan kontrak backend M-1 (`API_Kontrak_Pembeli_M1.md`):
/// - `nama_lengkap`: 3–100 karakter
/// - `email`: format valid, maks 100 karakter
/// - `no_wa`: 10–15 digit angka (spasi/tanda hubung dibersihkan otomatis)
/// - `password`: minimal 8 karakter
/// - `confirm_password`: wajib cocok dengan `password`
class RegisterScreen extends StatefulWidget {
  const RegisterScreen({
    super.key,
    required this.apiClient,
    required this.onRegisterSuccess,
    this.onNavigateToLogin,
  });

  final ApiClient apiClient;
  final void Function(String registeredEmail, String message) onRegisterSuccess;
  final VoidCallback? onNavigateToLogin;

  @override
  State<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends State<RegisterScreen> {
  final _formKey = GlobalKey<FormState>();
  final _namaController = TextEditingController();
  final _emailController = TextEditingController();
  final _noWaController = TextEditingController();
  final _passwordController = TextEditingController();
  final _confirmPasswordController = TextEditingController();

  bool _obscurePassword = true;
  bool _obscureConfirmPassword = true;
  bool _isSubmitting = false;
  String? _bannerError;
  Map<String, String> _serverFieldErrors = const <String, String>{};

  static final RegExp _emailPattern = RegExp(r'^[^\s@]+@[^\s@]+\.[^\s@]+$');
  static final RegExp _digitsOnly10To15 = RegExp(r'^[0-9]{10,15}$');

  @override
  void dispose() {
    _namaController.dispose();
    _emailController.dispose();
    _noWaController.dispose();
    _passwordController.dispose();
    _confirmPasswordController.dispose();
    super.dispose();
  }

  void _clearServerError(String field) {
    if (_serverFieldErrors.containsKey(field)) {
      setState(() {
        _serverFieldErrors = Map<String, String>.from(_serverFieldErrors)
          ..remove(field);
      });
    }
  }

  String? _validateNama(String? value) {
    final serverErr = _serverFieldErrors['nama_lengkap'];
    if (serverErr != null && serverErr.isNotEmpty) {
      return serverErr;
    }
    final trimmed = (value ?? '').trim();
    if (trimmed.isEmpty) {
      return 'Nama lengkap wajib diisi.';
    }
    if (trimmed.length < 3 || trimmed.length > 100) {
      return 'Nama lengkap harus antara 3 sampai 100 karakter.';
    }
    return null;
  }

  String? _validateEmail(String? value) {
    final serverErr = _serverFieldErrors['email'];
    if (serverErr != null && serverErr.isNotEmpty) {
      return serverErr;
    }
    final trimmed = (value ?? '').trim();
    if (trimmed.isEmpty || !_emailPattern.hasMatch(trimmed)) {
      return 'Format alamat email tidak valid.';
    }
    if (trimmed.length > 100) {
      return 'Alamat email maksimal 100 karakter.';
    }
    return null;
  }

  String? _validateNoWa(String? value) {
    final serverErr = _serverFieldErrors['no_wa'];
    if (serverErr != null && serverErr.isNotEmpty) {
      return serverErr;
    }
    final cleaned = (value ?? '').trim().replaceAll(RegExp(r'[\s\-]+'), '');
    if (!_digitsOnly10To15.hasMatch(cleaned)) {
      return 'Nomor WhatsApp harus 10–15 digit angka.';
    }
    return null;
  }

  String? _validatePassword(String? value) {
    final serverErr = _serverFieldErrors['password'];
    if (serverErr != null && serverErr.isNotEmpty) {
      return serverErr;
    }
    final password = value ?? '';
    if (password.isEmpty) {
      return 'Kata sandi wajib diisi.';
    }
    if (password.length < 8) {
      return 'Kata sandi minimal harus 8 karakter.';
    }
    return null;
  }

  String? _validateConfirmPassword(String? value) {
    final serverErr = _serverFieldErrors['confirm_password'];
    if (serverErr != null && serverErr.isNotEmpty) {
      return serverErr;
    }
    final confirm = value ?? '';
    if (confirm.isEmpty) {
      return 'Konfirmasi kata sandi wajib diisi.';
    }
    if (confirm != _passwordController.text) {
      return 'Konfirmasi kata sandi tidak cocok.';
    }
    return null;
  }

  Future<void> _submit() async {
    FocusScope.of(context).unfocus();
    setState(() {
      _bannerError = null;
      _serverFieldErrors = const <String, String>{};
    });

    if (!(_formKey.currentState?.validate() ?? false)) {
      return;
    }

    final email = _emailController.text.trim().toLowerCase();
    final noWa = _noWaController.text.trim().replaceAll(RegExp(r'[\s\-]+'), '');

    setState(() => _isSubmitting = true);

    try {
      final response = await widget.apiClient.post(
        ApiConfig.pembeliRegisterEndpoint,
        body: <String, Object?>{
          'nama_lengkap': _namaController.text.trim(),
          'email': email,
          'no_wa': noWa,
          'password': _passwordController.text,
          'confirm_password': _confirmPasswordController.text,
        },
      );

      if (!mounted) {
        return;
      }

      final rawMessage = response.message?.trim();
      final successMessage = (rawMessage != null && rawMessage.isNotEmpty)
          ? rawMessage
          : 'Registrasi berhasil! Silakan masuk menggunakan akun baru Anda.';
      setState(() => _isSubmitting = false);
      widget.onRegisterSuccess(email, successMessage);
    } on ApiException catch (e) {
      if (!mounted) {
        return;
      }
      setState(() {
        _bannerError = e.message;
        _serverFieldErrors = e.fieldErrors;
        _isSubmitting = false;
      });
      if (e.fieldErrors.isNotEmpty) {
        _formKey.currentState?.validate();
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final textTheme = Theme.of(context).textTheme;

    return Scaffold(
      backgroundColor: AppColors.canvas,
      appBar: AppBar(
        title: const Text('Daftar Akun Pembeli'),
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
                  const Center(child: DanusBrandLogo(height: 24)),
                  const SizedBox(height: AppSpacing.lg),
                  Card(
                    child: Padding(
                      padding: const EdgeInsets.all(AppSpacing.xl),
                      child: Form(
                        key: _formKey,
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.stretch,
                          children: <Widget>[
                            Text(
                              'Buat Akun Mahasiswa',
                              style: textTheme.headlineSmall,
                            ),
                            const SizedBox(height: AppSpacing.xs),
                            Text(
                              'Daftar untuk memesan produk Danus COD dan memantau status pesananmu.',
                              style: textTheme.bodyMedium,
                            ),
                            if (_bannerError != null) ...<Widget>[
                              const SizedBox(height: AppSpacing.lg),
                              Container(
                                padding: const EdgeInsets.all(AppSpacing.md),
                                decoration: BoxDecoration(
                                  color: AppColors.dangerBg,
                                  borderRadius: AppRadii.mdAll,
                                  border: Border.all(
                                    color: AppColors.dangerBorder,
                                  ),
                                ),
                                child: Row(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: <Widget>[
                                    const Icon(
                                      Icons.error_outline_rounded,
                                      size: 18,
                                      color: AppColors.danger,
                                    ),
                                    const SizedBox(width: AppSpacing.sm),
                                    Expanded(
                                      child: Text(
                                        _bannerError!,
                                        style: textTheme.bodySmall?.copyWith(
                                          color: AppColors.danger,
                                          fontWeight: FontWeight.w600,
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ],
                            const SizedBox(height: AppSpacing.xl),
                            TextFormField(
                              controller: _namaController,
                              textCapitalization: TextCapitalization.words,
                              textInputAction: TextInputAction.next,
                              enabled: !_isSubmitting,
                              validator: _validateNama,
                              onChanged: (_) =>
                                  _clearServerError('nama_lengkap'),
                              decoration: const InputDecoration(
                                labelText: 'Nama Lengkap',
                                hintText: 'Contoh: Budi Mahasiswa',
                                prefixIcon: Icon(Icons.person_outline_rounded),
                              ),
                            ),
                            const SizedBox(height: AppSpacing.md),
                            TextFormField(
                              controller: _emailController,
                              keyboardType: TextInputType.emailAddress,
                              textInputAction: TextInputAction.next,
                              autocorrect: false,
                              enabled: !_isSubmitting,
                              validator: _validateEmail,
                              onChanged: (_) => _clearServerError('email'),
                              decoration: const InputDecoration(
                                labelText: 'Email',
                                hintText: 'nama@danusgo.ac.id',
                                prefixIcon: Icon(Icons.email_outlined),
                              ),
                            ),
                            const SizedBox(height: AppSpacing.md),
                            TextFormField(
                              controller: _noWaController,
                              keyboardType: TextInputType.phone,
                              textInputAction: TextInputAction.next,
                              enabled: !_isSubmitting,
                              validator: _validateNoWa,
                              onChanged: (_) => _clearServerError('no_wa'),
                              decoration: const InputDecoration(
                                labelText: 'Nomor WhatsApp COD',
                                hintText: '081234567890',
                                helperText: '10–15 digit angka untuk koordinasi COD.',
                                prefixIcon: Icon(Icons.phone_outlined),
                              ),
                            ),
                            const SizedBox(height: AppSpacing.md),
                            TextFormField(
                              controller: _passwordController,
                              obscureText: _obscurePassword,
                              textInputAction: TextInputAction.next,
                              enabled: !_isSubmitting,
                              validator: _validatePassword,
                              onChanged: (_) => _clearServerError('password'),
                              decoration: InputDecoration(
                                labelText: 'Kata Sandi',
                                hintText: 'Minimal 8 karakter',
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
                            const SizedBox(height: AppSpacing.md),
                            TextFormField(
                              controller: _confirmPasswordController,
                              obscureText: _obscureConfirmPassword,
                              textInputAction: TextInputAction.done,
                              enabled: !_isSubmitting,
                              validator: _validateConfirmPassword,
                              onFieldSubmitted: (_) => _submit(),
                              onChanged: (_) =>
                                  _clearServerError('confirm_password'),
                              decoration: InputDecoration(
                                labelText: 'Konfirmasi Kata Sandi',
                                hintText: 'Ulangi kata sandi',
                                prefixIcon: const Icon(
                                  Icons.lock_reset_outlined,
                                ),
                                suffixIcon: IconButton(
                                  onPressed: () {
                                    setState(() {
                                      _obscureConfirmPassword =
                                          !_obscureConfirmPassword;
                                    });
                                  },
                                  tooltip: _obscureConfirmPassword
                                      ? 'Tampilkan konfirmasi sandi'
                                      : 'Sembunyikan konfirmasi sandi',
                                  icon: Icon(
                                    _obscureConfirmPassword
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
                                  : const Text('Daftar Akun Baru'),
                            ),
                            const SizedBox(height: AppSpacing.md),
                            Wrap(
                              alignment: WrapAlignment.center,
                              crossAxisAlignment: WrapCrossAlignment.center,
                              children: <Widget>[
                                Text(
                                  'Sudah punya akun? ',
                                  style: textTheme.bodySmall,
                                ),
                                TextButton(
                                  onPressed: _isSubmitting
                                      ? null
                                      : widget.onNavigateToLogin,
                                  style: TextButton.styleFrom(
                                    padding: const EdgeInsets.symmetric(
                                      horizontal: 6,
                                      vertical: 4,
                                    ),
                                    minimumSize: Size.zero,
                                    tapTargetSize:
                                        MaterialTapTargetSize.shrinkWrap,
                                  ),
                                  child: const Text('Masuk di sini'),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(height: AppSpacing.md),
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: <Widget>[
                      const Padding(
                        padding: EdgeInsets.only(top: 2),
                        child: Icon(
                          Icons.verified_user_outlined,
                          size: 16,
                          color: AppColors.textMuted,
                        ),
                      ),
                      const SizedBox(width: AppSpacing.sm),
                      Expanded(
                        child: Text(
                          'Akun didaftarkan khusus sebagai Pembeli dan kata sandi diamankan dengan hash di server.',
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
