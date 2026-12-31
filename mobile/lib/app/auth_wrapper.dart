import 'package:material_ui/material_ui.dart';

import '../core/danus_core.dart';
import '../features/auth/login_screen.dart';
import '../features/auth/register_screen.dart';
import '../shared/widgets/danus_brand_logo.dart';
import 'main_shell.dart';

/// Pembungkus autentikasi awal (`AuthWrapper`) yang memeriksa sesi Bearer Token
/// terenkripsi di [TokenStorage] (`DD-06`) serta mengikat *auto-logout* `HTTP 401`.
class AuthWrapper extends StatefulWidget {
  const AuthWrapper({
    super.key,
    this.apiClient,
    this.tokenStorage,
    this.autoFetchCatalog = true,
  });

  final ApiClient? apiClient;
  final TokenStorage? tokenStorage;
  final bool autoFetchCatalog;

  @override
  State<AuthWrapper> createState() => _AuthWrapperState();
}

class _AuthWrapperState extends State<AuthWrapper> {
  late final TokenStorage _tokenStorage;
  late final ApiClient _apiClient;
  late final bool _ownsApiClient;

  bool _isCheckingSession = true;
  bool _isAuthenticated = false;
  bool _browseAsGuest = false;
  BuyerSessionUser? _currentUser;

  @override
  void initState() {
    super.initState();
    _tokenStorage =
        widget.tokenStorage ?? widget.apiClient?.tokenStorage ?? TokenStorage();
    _ownsApiClient = widget.apiClient == null;
    _apiClient =
        widget.apiClient ??
        ApiClient(
          tokenStorage: _tokenStorage,
          onUnauthorized: _handleUnauthorized,
        );
    _restoreSession();
  }

  @override
  void dispose() {
    if (_ownsApiClient) {
      _apiClient.close();
    }
    super.dispose();
  }

  Future<void> _restoreSession() async {
    bool hasSession = await _tokenStorage.hasSession();
    if (hasSession && await _tokenStorage.isTokenExpired()) {
      await _tokenStorage.clearSession();
      hasSession = false;
    }

    final savedUser = hasSession ? await _tokenStorage.getSavedUser() : null;
    if (!mounted) {
      return;
    }

    setState(() {
      _isAuthenticated = hasSession;
      _currentUser = savedUser;
      _isCheckingSession = false;
    });
  }

  Future<void> _handleUnauthorized(ApiException exception) async {
    await _tokenStorage.clearSession();
    if (!mounted) {
      return;
    }

    setState(() {
      _isAuthenticated = false;
      _browseAsGuest = false;
      _currentUser = null;
    });

    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(exception.message)),
    );
  }

  Future<void> _handleLoggedOut() async {
    await _tokenStorage.clearSession();
    if (!mounted) {
      return;
    }

    setState(() {
      _isAuthenticated = false;
      _browseAsGuest = false;
      _currentUser = null;
    });
  }

  void _openAuthGate() {
    setState(() {
      _browseAsGuest = false;
    });
  }

  void _continueAsGuest() {
    setState(() {
      _browseAsGuest = true;
    });
  }

  Future<void> _handleLoginSuccess(BuyerSessionUser? user) async {
    if (!mounted) {
      return;
    }

    setState(() {
      _isAuthenticated = true;
      _browseAsGuest = false;
      _currentUser = user;
    });

    Navigator.of(context).popUntil((route) => route.isFirst);
  }

  void _openLoginScreen({String? initialEmail, bool replace = false}) {
    final route = MaterialPageRoute<void>(
      builder: (_) => LoginScreen(
        apiClient: _apiClient,
        tokenStorage: _tokenStorage,
        initialEmail: initialEmail,
        onLoginSuccess: _handleLoginSuccess,
        onNavigateToRegister: () => _openRegisterScreen(replace: true),
      ),
    );

    if (replace) {
      Navigator.of(context).pushReplacement(route);
    } else {
      Navigator.of(context).push(route);
    }
  }

  void _openRegisterScreen({bool replace = false}) {
    final route = MaterialPageRoute<void>(
      builder: (_) => RegisterScreen(
        apiClient: _apiClient,
        onNavigateToLogin: () => _openLoginScreen(replace: true),
        onRegisterSuccess: (registeredEmail, message) {
          final messenger = ScaffoldMessenger.of(context);
          _openLoginScreen(initialEmail: registeredEmail, replace: true);
          messenger.showSnackBar(
            SnackBar(
              content: Text(
                message ??
                    'Registrasi akun pembeli berhasil. Silakan masuk.',
              ),
            ),
          );
        },
      ),
    );

    if (replace) {
      Navigator.of(context).pushReplacement(route);
    } else {
      Navigator.of(context).push(route);
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_isCheckingSession) {
      return const _DanusSplashScreen();
    }

    if (_isAuthenticated || _browseAsGuest) {
      return MainShell(
        apiClient: _apiClient,
        isAuthenticated: _isAuthenticated,
        currentUser: _currentUser,
        onRequestLogin: _openAuthGate,
        onLoggedOut: _handleLoggedOut,
        autoFetchCatalog: widget.autoFetchCatalog,
      );
    }

    return _AuthGateScreen(
      onLoginPressed: _openLoginScreen,
      onRegisterPressed: _openRegisterScreen,
      onBrowseCatalogPressed: _continueAsGuest,
    );
  }
}

class _DanusSplashScreen extends StatelessWidget {
  const _DanusSplashScreen();

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.canvas,
      body: Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: <Widget>[
            const DanusBrandIcon(size: 64),
            const SizedBox(height: AppSpacing.lg),
            const DanusBrandLogo(height: 28),
            const SizedBox(height: AppSpacing.xl),
            const SizedBox(
              width: 24,
              height: 24,
              child: CircularProgressIndicator(
                strokeWidth: 2.5,
                color: AppColors.primary,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _AuthGateScreen extends StatelessWidget {
  const _AuthGateScreen({
    required this.onLoginPressed,
    required this.onRegisterPressed,
    required this.onBrowseCatalogPressed,
  });

  final VoidCallback onLoginPressed;
  final VoidCallback onRegisterPressed;
  final VoidCallback onBrowseCatalogPressed;

  @override
  Widget build(BuildContext context) {
    final textTheme = Theme.of(context).textTheme;

    return Scaffold(
      backgroundColor: AppColors.canvas,
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(AppSpacing.xxl),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 420),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: <Widget>[
                  const Center(child: DanusBrandIcon(size: 64)),
                  const SizedBox(height: AppSpacing.lg),
                  const Center(child: DanusBrandLogo(height: 30)),
                  const SizedBox(height: AppSpacing.xxl),
                  Card(
                    child: Padding(
                      padding: const EdgeInsets.all(AppSpacing.xxl),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: <Widget>[
                          Text(
                            'Belanja Danus Kampus Lebih Cepat',
                            textAlign: TextAlign.center,
                            style: textTheme.headlineSmall,
                          ),
                          const SizedBox(height: AppSpacing.sm),
                          Text(
                            'Temukan produk danus favorit di lingkungan kampus—pilih produknya, tentukan titik temu, lalu bayar saat COD.',
                            textAlign: TextAlign.center,
                            style: textTheme.bodyMedium,
                          ),
                          const SizedBox(height: AppSpacing.xxl),
                          FilledButton(
                            onPressed: onLoginPressed,
                            child: const Text('Masuk Akun Pembeli'),
                          ),
                          const SizedBox(height: AppSpacing.md),
                          OutlinedButton(
                            onPressed: onRegisterPressed,
                            child: const Text('Daftar Akun Baru'),
                          ),
                          const SizedBox(height: AppSpacing.lg),
                          const Divider(),
                          const SizedBox(height: AppSpacing.sm),
                          TextButton.icon(
                            onPressed: onBrowseCatalogPressed,
                            icon: const Icon(Icons.storefront_outlined),
                            label: const Text('Jelajahi Katalog Publik'),
                          ),
                        ],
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
