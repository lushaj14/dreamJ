import 'dart:io' show Platform;
import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import 'package:fluttertoast/fluttertoast.dart';
import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../../providers/auth_provider.dart';
import '../../providers/theme_provider.dart';
import '../../config/theme_config.dart';
import 'register_screen.dart';
import 'forgot_password_screen.dart';

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> with TickerProviderStateMixin {
  final _formKey = GlobalKey<FormState>();
  final _emailController = TextEditingController();
  final _passwordController = TextEditingController();
  bool _isPasswordVisible = false;
  bool _rememberMe = false;
  bool _isOffline = false;
  int _loginAttempts = 0;
  DateTime? _lockoutTime;
  String? _lastEmail;
  
  // Animation controllers
  late AnimationController _logoAnimationController;
  late AnimationController _successAnimationController;
  late Animation<double> _logoAnimation;
  late Animation<double> _successAnimation;
  
  // Email suggestions
  final List<String> _emailDomains = [
    'gmail.com',
    'hotmail.com',
    'outlook.com',
    'yahoo.com',
    'icloud.com',
  ];
  String? _emailSuggestion;

  @override
  void initState() {
    super.initState();
    _initAnimations();
    _checkConnectivity();
    _loadLastEmail();
    _checkLockout();
    
    // Email auto-complete listener
    _emailController.addListener(_onEmailChanged);
  }
  
  void _initAnimations() {
    _logoAnimationController = AnimationController(
      duration: const Duration(milliseconds: 1500),
      vsync: this,
    );
    
    _successAnimationController = AnimationController(
      duration: const Duration(milliseconds: 800),
      vsync: this,
    );
    
    _logoAnimation = CurvedAnimation(
      parent: _logoAnimationController,
      curve: Curves.elasticOut,
    );
    
    _successAnimation = CurvedAnimation(
      parent: _successAnimationController,
      curve: Curves.easeInOut,
    );
    
    _logoAnimationController.forward();
  }
  
  Future<void> _checkConnectivity() async {
    final connectivityResult = await Connectivity().checkConnectivity();
    setState(() {
      _isOffline = connectivityResult.contains(ConnectivityResult.none);
    });
    
    // Listen for connectivity changes
    Connectivity().onConnectivityChanged.listen((result) {
      setState(() {
        _isOffline = result.contains(ConnectivityResult.none);
      });
    });
  }
  
  Future<void> _loadLastEmail() async {
    final prefs = await SharedPreferences.getInstance();
    setState(() {
      _lastEmail = prefs.getString('last_email');
      if (_lastEmail != null) {
        _emailController.text = _lastEmail!;
      }
    });
  }
  
  Future<void> _checkLockout() async {
    final prefs = await SharedPreferences.getInstance();
    final lockoutTimeStr = prefs.getString('lockout_time');
    if (lockoutTimeStr != null) {
      _lockoutTime = DateTime.parse(lockoutTimeStr);
      if (_lockoutTime!.isAfter(DateTime.now())) {
        _loginAttempts = 5;
      } else {
        await prefs.remove('lockout_time');
        _lockoutTime = null;
        _loginAttempts = 0;
      }
    }
  }
  
  void _onEmailChanged() {
    final email = _emailController.text;
    if (email.contains('@') && !email.endsWith('@')) {
      final domain = email.split('@').last;
      if (domain.isNotEmpty && domain.length < 10) {
        for (final suggestedDomain in _emailDomains) {
          if (suggestedDomain.startsWith(domain)) {
            setState(() {
              _emailSuggestion = '${email.split('@').first}@$suggestedDomain';
            });
            return;
          }
        }
      }
    }
    setState(() {
      _emailSuggestion = null;
    });
  }
  
  @override
  void dispose() {
    _emailController.dispose();
    _passwordController.dispose();
    _logoAnimationController.dispose();
    _successAnimationController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final bool isLocked = _lockoutTime != null && _lockoutTime!.isAfter(DateTime.now());
    
    return Scaffold(
      body: Consumer<ThemeProvider>(
        builder: (context, themeProvider, child) {
          return Container(
            decoration: themeProvider.isDarkMode 
              ? ThemeConfig.getDarkGradientDecoration()
              : ThemeConfig.getLightGradientDecoration(),
            child: Stack(
              children: [
                // Status Bar Gradient Overlay for icon contrast
                Positioned(
                  top: 0,
                  left: 0,
                  right: 0,
                  child: Container(
                    height: MediaQuery.of(context).padding.top + 10,
                    decoration: BoxDecoration(
                      gradient: LinearGradient(
                        begin: Alignment.topCenter,
                        end: Alignment.bottomCenter,
                        colors: themeProvider.isDarkMode
                          ? [
                              Colors.black.withValues(alpha: 0.6),
                              Colors.black.withValues(alpha: 0.2),
                              Colors.transparent,
                            ]
                          : [
                              Colors.white.withValues(alpha: 0.8),
                              Colors.white.withValues(alpha: 0.4),
                              Colors.transparent,
                            ],
                      ),
                    ),
                  ),
                ),
                // Theme Toggle Button (Optimized)
                Positioned(
                  top: 50,
                  right: 20,
                  child: SafeArea(
                    child: Consumer<ThemeProvider>(
                      builder: (context, themeProvider, _) {
                        return Material(
                          color: Colors.transparent,
                          child: InkWell(
                            onTap: () {
                              // Add haptic feedback for better UX
                              HapticFeedback.lightImpact();
                              themeProvider.toggleTheme();
                            },
                            borderRadius: BorderRadius.circular(25),
                            child: AnimatedContainer(
                              duration: const Duration(milliseconds: 200),
                              padding: const EdgeInsets.all(12),
                              decoration: BoxDecoration(
                                shape: BoxShape.circle,
                                color: Theme.of(context).colorScheme.surface.withAlpha(128),
                                border: Border.all(
                                  color: Theme.of(context).colorScheme.outline.withAlpha(77),
                                ),
                              ),
                              child: AnimatedSwitcher(
                                duration: const Duration(milliseconds: 200),
                                child: Icon(
                                  themeProvider.isDarkMode 
                                    ? Icons.light_mode 
                                    : Icons.dark_mode,
                                  key: ValueKey(themeProvider.isDarkMode),
                                  color: Theme.of(context).colorScheme.primary,
                                  size: 20,
                                ),
                              ),
                            ),
                          ),
                        );
                      },
                    ),
                  ),
                ),
                
                // Offline Warning
                if (_isOffline)
              Positioned(
                top: 0,
                left: 0,
                right: 0,
                child: Container(
                  padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 16),
                  color: Colors.orange,
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      const Icon(Icons.wifi_off, color: Colors.white, size: 16),
                      const SizedBox(width: 8),
                      const Text(
                        'İnternet bağlantısı yok',
                        style: TextStyle(color: Colors.white, fontSize: 12),
                      ),
                    ],
                  ),
                ),
              ),
              
            SafeArea(
              child: Consumer<AuthProvider>(
                builder: (context, authProvider, child) {
                  final screenWidth = MediaQuery.of(context).size.width;
                  final isTablet = screenWidth > 600;
                  
                  return Center(
                    child: SingleChildScrollView(
                      padding: EdgeInsets.symmetric(
                        horizontal: isTablet ? screenWidth * 0.2 : 24.0,
                        vertical: 24.0,
                      ),
                      child: ConstrainedBox(
                        constraints: const BoxConstraints(maxWidth: 500),
                        child: Form(
                          key: _formKey,
                          child: Column(
                            mainAxisAlignment: MainAxisAlignment.center,
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            children: [
                              // Animated Logo
                              AnimatedBuilder(
                                animation: _logoAnimation,
                                builder: (context, child) {
                                  return Transform.scale(
                                    scale: _logoAnimation.value,
                                    child: const Icon(
                                      Icons.auto_stories,
                                      size: 80,
                                      color: Color(0xFF8B7FDF),
                                    ),
                                  );
                                },
                              ),
                              const SizedBox(height: 16),
                              Text(
                                'Dream Journal',
                                style: TextStyle(
                                  fontSize: 32,
                                  fontWeight: FontWeight.bold,
                                  color: Theme.of(context).colorScheme.onSurface,
                                ),
                                textAlign: TextAlign.center,
                              ),
                              const SizedBox(height: 8),
                              Text(
                                'Rüyalarınızı kaydedin ve analiz edin',
                                style: TextStyle(
                                  fontSize: 16,
                                  color: Theme.of(context).colorScheme.onSurface.withAlpha(153),
                                ),
                                textAlign: TextAlign.center,
                              ),
                              const SizedBox(height: 48),

                              // Email Field with Auto-complete
                              Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  TextFormField(
                                    controller: _emailController,
                                    keyboardType: TextInputType.emailAddress,
                                    autofillHints: const [AutofillHints.email],
                                    decoration: InputDecoration(
                                      labelText: 'E-posta',
                                      prefixIcon: const Icon(Icons.email),
                                      suffixIcon: _lastEmail != null 
                                        ? IconButton(
                                            icon: const Icon(Icons.history, size: 20),
                                            onPressed: () {
                                              _emailController.text = _lastEmail!;
                                            },
                                            tooltip: 'Son kullanılan: $_lastEmail',
                                          )
                                        : null,
                                    ),
                                    validator: (value) {
                                      if (value == null || value.isEmpty) {
                                        return 'E-posta adresinizi girin';
                                      }
                                      if (!RegExp(r'^[^@]+@[^@]+\.[^@]+').hasMatch(value)) {
                                        return 'Geçerli bir e-posta adresi girin';
                                      }
                                      return null;
                                    },
                                  ),
                                  
                                  // Email Suggestion
                                  if (_emailSuggestion != null)
                                    GestureDetector(
                                      onTap: () {
                                        _emailController.text = _emailSuggestion!;
                                        setState(() {
                                          _emailSuggestion = null;
                                        });
                                      },
                                      child: Container(
                                        margin: const EdgeInsets.only(top: 4),
                                        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                                        decoration: BoxDecoration(
                                          color: Colors.blue.withAlpha(26),
                                          borderRadius: BorderRadius.circular(4),
                                          border: Border.all(color: Colors.blue.withAlpha(77)),
                                        ),
                                        child: Row(
                                          children: [
                                            const Icon(Icons.lightbulb_outline, size: 16, color: Colors.blue),
                                            const SizedBox(width: 8),
                                            Text(
                                              'Şunu mu demek istediniz: $_emailSuggestion',
                                              style: const TextStyle(fontSize: 12, color: Colors.blue),
                                            ),
                                          ],
                                        ),
                                      ),
                                    ),
                                ],
                              ),
                              const SizedBox(height: 16),

                              // Password Field
                              TextFormField(
                                controller: _passwordController,
                                obscureText: !_isPasswordVisible,
                                autofillHints: const [AutofillHints.password],
                                decoration: InputDecoration(
                                  labelText: 'Şifre',
                                  prefixIcon: const Icon(Icons.lock),
                                  suffixIcon: IconButton(
                                    icon: Icon(
                                      _isPasswordVisible
                                          ? Icons.visibility
                                          : Icons.visibility_off,
                                    ),
                                    onPressed: () {
                                      setState(() {
                                        _isPasswordVisible = !_isPasswordVisible;
                                      });
                                    },
                                  ),
                                ),
                                validator: (value) {
                                  if (value == null || value.isEmpty) {
                                    return 'Şifrenizi girin';
                                  }
                                  if (value.length < 6) {
                                    return 'Şifre en az 6 karakter olmalıdır';
                                  }
                                  return null;
                                },
                              ),
                              const SizedBox(height: 16),
                              
                              // Remember Me and Forgot Password Row
                              Row(
                                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                children: [
                                  // Remember Me
                                  Flexible(
                                    child: Row(
                                      children: [
                                        SizedBox(
                                          height: 24,
                                          width: 24,
                                          child: Checkbox(
                                            value: _rememberMe,
                                            onChanged: (value) {
                                              setState(() {
                                                _rememberMe = value ?? false;
                                              });
                                            },
                                            materialTapTargetSize: MaterialTapTargetSize.shrinkWrap,
                                          ),
                                        ),
                                        const SizedBox(width: 8),
                                        const Flexible(
                                          child: Text(
                                            'Beni Hatırla',
                                            style: TextStyle(fontSize: 14),
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                  // Forgot Password
                                  TextButton(
                                    onPressed: () {
                                      Navigator.push(
                                        context,
                                        MaterialPageRoute(
                                          builder: (context) => const ForgotPasswordScreen(),
                                        ),
                                      );
                                    },
                                    style: TextButton.styleFrom(
                                      padding: const EdgeInsets.symmetric(horizontal: 8),
                                    ),
                                    child: const Text(
                                      'Şifremi Unuttum',
                                      style: TextStyle(fontSize: 14),
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 24),

                              // Lockout Message
                              if (isLocked)
                                Container(
                                  padding: const EdgeInsets.all(12),
                                  decoration: BoxDecoration(
                                    color: Colors.red.shade100.withAlpha(25),
                                    borderRadius: BorderRadius.circular(8),
                                    border: Border.all(color: Colors.red.shade300.withAlpha(77)),
                                  ),
                                  child: Column(
                                    children: [
                                      Row(
                                        children: [
                                          const Icon(Icons.lock_clock, color: Colors.red),
                                          const SizedBox(width: 8),
                                          const Expanded(
                                            child: Text(
                                              'Çok fazla başarısız deneme yapıldı',
                                              style: TextStyle(color: Colors.red, fontWeight: FontWeight.bold),
                                            ),
                                          ),
                                        ],
                                      ),
                                      const SizedBox(height: 4),
                                      Text(
                                        'Tekrar deneyebilmek için ${_lockoutTime!.difference(DateTime.now()).inMinutes + 1} dakika bekleyin',
                                        style: const TextStyle(color: Colors.red, fontSize: 12),
                                      ),
                                    ],
                                  ),
                                ),
                              if (isLocked) const SizedBox(height: 16),
                              
                              // Error Message
                              if (authProvider.errorMessage != null)
                                Container(
                                  padding: const EdgeInsets.all(12),
                                  decoration: BoxDecoration(
                                    color: Colors.red.shade100.withAlpha(25),
                                    borderRadius: BorderRadius.circular(8),
                                    border: Border.all(color: Colors.red.shade300.withAlpha(77)),
                                  ),
                                  child: Row(
                                    children: [
                                      const Icon(Icons.error_outline, color: Colors.red),
                                      const SizedBox(width: 8),
                                      Expanded(
                                        child: Text(
                                          authProvider.errorMessage!,
                                          style: const TextStyle(color: Colors.red),
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                              if (authProvider.errorMessage != null)
                                const SizedBox(height: 16),

                              // Login Button
                              ElevatedButton(
                                onPressed: (authProvider.isLoading || isLocked || _isOffline) ? null : _handleLogin,
                                child: authProvider.isLoading
                                    ? const SizedBox(
                                        height: 20,
                                        width: 20,
                                        child: CircularProgressIndicator(
                                          strokeWidth: 2,
                                          valueColor: AlwaysStoppedAnimation<Color>(
                                            Colors.white,
                                          ),
                                        ),
                                      )
                                    : const Text('Giriş Yap'),
                              ),
                              const SizedBox(height: 16),
                              
                              // Divider with OR text
                              Row(
                                children: [
                                  const Expanded(
                                    child: Divider(
                                      color: Colors.white24,
                                      thickness: 1,
                                    ),
                                  ),
                                  Padding(
                                    padding: const EdgeInsets.symmetric(horizontal: 12),
                                    child: Text(
                                      'veya',
                                      style: TextStyle(
                                        color: Colors.white.withAlpha(128),
                                        fontSize: 12,
                                      ),
                                    ),
                                  ),
                                  const Expanded(
                                    child: Divider(
                                      color: Colors.white24,
                                      thickness: 1,
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 16),
                              
                              // Social Login Buttons
                              _buildSocialLoginButtons(context),
                              const SizedBox(height: 20),

                              // Register Link
                              TextButton(
                                onPressed: () {
                                  Navigator.push(
                                    context,
                                    MaterialPageRoute(
                                      builder: (context) => const RegisterScreen(),
                                    ),
                                  );
                                },
                                child: const Text('Hesabınız yok mu? Kayıt olun'),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ),
                  );
                },
              ),
            ),
            
            // Loading Overlay
            Consumer<AuthProvider>(
              builder: (context, authProvider, _) {
                if (!authProvider.isLoading) return const SizedBox.shrink();
                
                return Container(
                  color: Colors.black.withAlpha(77),
                  child: Center(
                    child: Container(
                      padding: const EdgeInsets.all(24),
                      decoration: BoxDecoration(
                        color: Theme.of(context).colorScheme.surface,
                        borderRadius: BorderRadius.circular(16),
                        boxShadow: [
                          BoxShadow(
                            color: Colors.black.withAlpha(26),
                            blurRadius: 10,
                            offset: const Offset(0, 5),
                          ),
                        ],
                      ),
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          CircularProgressIndicator(
                            valueColor: AlwaysStoppedAnimation<Color>(
                              Theme.of(context).colorScheme.primary,
                            ),
                          ),
                          const SizedBox(height: 16),
                          AnimatedBuilder(
                            animation: _successAnimation,
                            builder: (context, _) {
                              return Text(
                                'Giriş yapılıyor...',
                                style: TextStyle(
                                  fontSize: 16,
                                  color: Theme.of(context).colorScheme.onSurface,
                                  fontWeight: FontWeight.w500,
                                ),
                              );
                            },
                          ),
                        ],
                      ),
                    ),
                  ),
                );
              },
            ),
              ],
            ),
          );
        },
      ),
    );
  }

  Widget _buildSocialLoginButtons(BuildContext context) {
    final isIOS = !kIsWeb && Platform.isIOS;
    final screenWidth = MediaQuery.of(context).size.width;
    final isTablet = screenWidth > 600;
    final buttonSize = isTablet ? 56.0 : 48.0;
    
    return Row(
      mainAxisAlignment: MainAxisAlignment.center,
      children: [
        // Google Login
        _buildCircularSocialButton(
          onPressed: () => _handleSocialLogin('Google'),
          icon: Icons.g_mobiledata,
          backgroundColor: Colors.white,
          foregroundColor: Colors.black87,
          size: buttonSize,
        ),
        const SizedBox(width: 16),
        
        // Facebook Login
        _buildCircularSocialButton(
          onPressed: () => _handleSocialLogin('Facebook'),
          icon: Icons.facebook,
          backgroundColor: const Color(0xFF1877F2),
          foregroundColor: Colors.white,
          size: buttonSize,
        ),
        const SizedBox(width: 16),
        
        // Twitter Login
        _buildCircularSocialButton(
          onPressed: () => _handleSocialLogin('X'),
          icon: Icons.alternate_email,
          backgroundColor: Colors.black,
          foregroundColor: Colors.white,
          size: buttonSize,
        ),
        
        // Apple Login (iOS only)
        if (isIOS) ...[
          const SizedBox(width: 16),
          _buildCircularSocialButton(
            onPressed: () => _handleSocialLogin('Apple'),
            icon: Icons.apple,
            backgroundColor: Colors.black,
            foregroundColor: Colors.white,
            size: buttonSize,
          ),
        ],
      ],
    );
  }
  
  Widget _buildCircularSocialButton({
    required VoidCallback onPressed,
    required IconData icon,
    required Color backgroundColor,
    required Color foregroundColor,
    required double size,
  }) {
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        boxShadow: [
          BoxShadow(
            color: Colors.black.withAlpha(26),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Material(
        color: backgroundColor,
        shape: const CircleBorder(),
        child: InkWell(
          onTap: onPressed,
          customBorder: const CircleBorder(),
          child: Center(
            child: Icon(
              icon,
              color: foregroundColor,
              size: size * 0.5,
            ),
          ),
        ),
      ),
    );
  }
  
  void _handleSocialLogin(String provider) {
    Fluttertoast.showToast(
      msg: "$provider ile giriş yakında eklenecek",
      toastLength: Toast.LENGTH_SHORT,
      gravity: ToastGravity.BOTTOM,
    );
  }
  
  void _handleLogin() async {
    // Check offline
    if (_isOffline) {
      Fluttertoast.showToast(
        msg: "İnternet bağlantısı gerekli",
        toastLength: Toast.LENGTH_SHORT,
        gravity: ToastGravity.BOTTOM,
        backgroundColor: Colors.orange,
      );
      return;
    }
    
    // Check lockout
    if (_lockoutTime != null && _lockoutTime!.isAfter(DateTime.now())) {
      return;
    }
    
    if (_formKey.currentState!.validate()) {
      final authProvider = context.read<AuthProvider>();
      authProvider.clearError();
      
      final success = await authProvider.login(
        _emailController.text.trim(),
        _passwordController.text,
      );

      if (success) {
        // Save email for future use
        final prefs = await SharedPreferences.getInstance();
        if (_rememberMe) {
          await prefs.setString('last_email', _emailController.text.trim());
        }
        
        // Reset login attempts
        _loginAttempts = 0;
        await prefs.remove('lockout_time');
        
        // Success animation - check if still mounted
        if (mounted) {
          await _successAnimationController.forward();
        }
        
        Fluttertoast.showToast(
          msg: "Başarıyla giriş yapıldı",
          toastLength: Toast.LENGTH_SHORT,
          gravity: ToastGravity.BOTTOM,
          backgroundColor: Colors.green,
        );
      } else {
        // Handle failed login attempt
        _loginAttempts++;
        final prefs = await SharedPreferences.getInstance();
        
        if (_loginAttempts >= 5) {
          // Lock for 15 minutes
          _lockoutTime = DateTime.now().add(const Duration(minutes: 15));
          await prefs.setString('lockout_time', _lockoutTime!.toIso8601String());
          
          setState(() {});
          
          Fluttertoast.showToast(
            msg: "Çok fazla başarısız deneme. 15 dakika bekleyin.",
            toastLength: Toast.LENGTH_LONG,
            gravity: ToastGravity.BOTTOM,
            backgroundColor: Colors.red,
          );
        } else {
          Fluttertoast.showToast(
            msg: "Başarısız deneme $_loginAttempts/5",
            toastLength: Toast.LENGTH_SHORT,
            gravity: ToastGravity.BOTTOM,
            backgroundColor: Colors.orange,
          );
        }
      }
    }
  }
}