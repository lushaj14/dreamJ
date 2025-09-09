import 'dart:io' show Platform;
import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:fluttertoast/fluttertoast.dart';
import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../../../../providers/auth_provider.dart';
import '../../../../providers/theme_provider.dart';
import '../widgets/login_header.dart';
import '../widgets/email_field.dart';
import '../widgets/password_field.dart';
import '../widgets/remember_me_section.dart';
import '../widgets/login_button.dart';
import '../widgets/social_login_buttons.dart';
import '../widgets/register_prompt.dart';
import '../widgets/offline_banner.dart';
import 'register_screen.dart';
import 'forgot_password_screen.dart';

class LoginScreenModular extends StatefulWidget {
  const LoginScreenModular({super.key});

  @override
  State<LoginScreenModular> createState() => _LoginScreenModularState();
}

class _LoginScreenModularState extends State<LoginScreenModular> 
    with TickerProviderStateMixin {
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
    
    Connectivity().onConnectivityChanged.listen((result) {
      if (mounted) {
        setState(() {
          _isOffline = result.contains(ConnectivityResult.none);
        });
      }
    });
  }
  
  Future<void> _loadLastEmail() async {
    final prefs = await SharedPreferences.getInstance();
    setState(() {
      _lastEmail = prefs.getString('last_email');
      if (_rememberMe && _lastEmail != null) {
        _emailController.text = _lastEmail!;
      }
    });
  }
  
  Future<void> _checkLockout() async {
    final prefs = await SharedPreferences.getInstance();
    final lockoutTimeStr = prefs.getString('lockout_time');
    if (lockoutTimeStr != null) {
      final lockoutTime = DateTime.parse(lockoutTimeStr);
      if (lockoutTime.isAfter(DateTime.now())) {
        setState(() {
          _lockoutTime = lockoutTime;
        });
        _startLockoutTimer();
      } else {
        await prefs.remove('lockout_time');
        await prefs.remove('login_attempts');
      }
    }
    _loginAttempts = prefs.getInt('login_attempts') ?? 0;
  }
  
  void _startLockoutTimer() {
    Future.delayed(const Duration(seconds: 1), () {
      if (mounted && _lockoutTime != null) {
        if (_lockoutTime!.isAfter(DateTime.now())) {
          setState(() {});
          _startLockoutTimer();
        } else {
          setState(() {
            _lockoutTime = null;
            _loginAttempts = 0;
          });
          _clearLockout();
        }
      }
    });
  }
  
  Future<void> _clearLockout() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove('lockout_time');
    await prefs.remove('login_attempts');
  }
  
  void _onEmailChanged() {
    final email = _emailController.text;
    if (email.contains('@') && !email.endsWith('@')) {
      final parts = email.split('@');
      if (parts.length == 2 && parts[1].isNotEmpty) {
        final domain = parts[1].toLowerCase();
        String? suggestion;
        
        for (final emailDomain in _emailDomains) {
          if (emailDomain.startsWith(domain) && emailDomain != domain) {
            suggestion = '${parts[0]}@$emailDomain';
            break;
          }
        }
        
        if (suggestion != _emailSuggestion) {
          setState(() {
            _emailSuggestion = suggestion;
          });
        }
      }
    } else {
      if (_emailSuggestion != null) {
        setState(() {
          _emailSuggestion = null;
        });
      }
    }
  }
  
  Future<void> _handleLogin() async {
    if (_lockoutTime != null && _lockoutTime!.isAfter(DateTime.now())) {
      Fluttertoast.showToast(
        msg: 'Çok fazla başarısız deneme. Lütfen bekleyin.',
        backgroundColor: Colors.red,
      );
      return;
    }
    
    if (_isOffline) {
      Fluttertoast.showToast(
        msg: 'İnternet bağlantısı yok. Lütfen bağlantınızı kontrol edin.',
        backgroundColor: Colors.orange,
      );
      return;
    }
    
    if (_formKey.currentState!.validate()) {
      final authProvider = Provider.of<AuthProvider>(context, listen: false);
      
      final success = await authProvider.login(
        _emailController.text.trim(),
        _passwordController.text,
      );
      
      if (success) {
        if (_rememberMe) {
          final prefs = await SharedPreferences.getInstance();
          await prefs.setString('last_email', _emailController.text.trim());
        }
        
        _successAnimationController.forward();
        await Future.delayed(const Duration(milliseconds: 500));
        
        if (mounted) {
          Navigator.pushReplacementNamed(context, '/home');
        }
      } else {
        _loginAttempts++;
        
        if (_loginAttempts >= 5) {
          final lockoutTime = DateTime.now().add(const Duration(minutes: 5));
          setState(() {
            _lockoutTime = lockoutTime;
          });
          
          final prefs = await SharedPreferences.getInstance();
          await prefs.setString('lockout_time', lockoutTime.toIso8601String());
          await prefs.setInt('login_attempts', _loginAttempts);
          
          _startLockoutTimer();
          
          Fluttertoast.showToast(
            msg: 'Çok fazla başarısız deneme. 5 dakika bekleyin.',
            backgroundColor: Colors.red,
            toastLength: Toast.LENGTH_LONG,
          );
        } else {
          final prefs = await SharedPreferences.getInstance();
          await prefs.setInt('login_attempts', _loginAttempts);
          
          Fluttertoast.showToast(
            msg: authProvider.errorMessage ?? 'Giriş başarısız',
            backgroundColor: Colors.red,
          );
        }
      }
    }
  }
  
  void _navigateToRegister() {
    Navigator.push(
      context,
      MaterialPageRoute(builder: (_) => const RegisterScreen()),
    );
  }
  
  void _navigateToForgotPassword() {
    Navigator.push(
      context,
      MaterialPageRoute(builder: (_) => const ForgotPasswordScreen()),
    );
  }
  
  void _handleSocialLogin(String provider) async {
    if (_isOffline) {
      Fluttertoast.showToast(
        msg: 'İnternet bağlantısı yok',
        backgroundColor: Colors.orange,
      );
      return;
    }
    
    final authProvider = Provider.of<AuthProvider>(context, listen: false);
    bool success = false;
    
    switch (provider) {
      case 'google':
        success = await authProvider.signInWithGoogle();
        break;
      case 'apple':
        if (!kIsWeb && Platform.isIOS) {
          success = await authProvider.signInWithApple();
        }
        break;
      case 'facebook':
        // Facebook login implementation
        Fluttertoast.showToast(msg: 'Facebook login yakında eklenecek');
        break;
    }
    
    if (success && mounted) {
      Navigator.pushReplacementNamed(context, '/home');
    }
  }
  
  @override
  void dispose() {
    _logoAnimationController.dispose();
    _successAnimationController.dispose();
    _emailController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final screenWidth = MediaQuery.of(context).size.width;
    final isTablet = screenWidth > 600;
    final isDarkMode = Provider.of<ThemeProvider>(context).isDarkMode;
    
    return Scaffold(
      body: Stack(
        children: [
          // Background gradient
          Container(
            decoration: BoxDecoration(
              gradient: LinearGradient(
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
                colors: isDarkMode
                    ? [const Color(0xFF1A1A2E), const Color(0xFF0F0F1E)]
                    : [const Color(0xFFF5F5F5), const Color(0xFFE8E8E8)],
              ),
            ),
          ),
          
          // Offline banner
          Positioned(
            top: 0,
            left: 0,
            right: 0,
            child: OfflineBanner(isOffline: _isOffline),
          ),
          
          // Main content
          SafeArea(
            child: Consumer<AuthProvider>(
              builder: (context, authProvider, child) {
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
                            // Header
                            LoginHeader(logoAnimation: _logoAnimation),
                            const SizedBox(height: 48),
                            
                            // Email field
                            EmailField(
                              controller: _emailController,
                              lastEmail: _lastEmail,
                              emailSuggestion: _emailSuggestion,
                              onSuggestionTap: () {
                                if (_emailSuggestion != null) {
                                  _emailController.text = _emailSuggestion!;
                                  setState(() {
                                    _emailSuggestion = null;
                                  });
                                }
                              },
                            ),
                            const SizedBox(height: 16),
                            
                            // Password field
                            PasswordField(
                              controller: _passwordController,
                              isPasswordVisible: _isPasswordVisible,
                              onToggleVisibility: () {
                                setState(() {
                                  _isPasswordVisible = !_isPasswordVisible;
                                });
                              },
                              onForgotPassword: _navigateToForgotPassword,
                            ),
                            const SizedBox(height: 16),
                            
                            // Remember me
                            RememberMeSection(
                              rememberMe: _rememberMe,
                              onChanged: (value) {
                                setState(() {
                                  _rememberMe = value ?? false;
                                });
                              },
                            ),
                            const SizedBox(height: 24),
                            
                            // Login button
                            LoginButton(
                              isLoading: authProvider.isLoading,
                              isLocked: _lockoutTime != null && 
                                       _lockoutTime!.isAfter(DateTime.now()),
                              lockoutDuration: _lockoutTime != null
                                  ? _lockoutTime!.difference(DateTime.now())
                                  : null,
                              onPressed: _handleLogin,
                            ),
                            const SizedBox(height: 24),
                            
                            // Divider
                            Row(
                              children: [
                                const Expanded(child: Divider()),
                                Padding(
                                  padding: const EdgeInsets.symmetric(horizontal: 16),
                                  child: Text(
                                    'veya',
                                    style: TextStyle(
                                      color: Theme.of(context)
                                          .colorScheme
                                          .onSurface
                                          .withAlpha(153),
                                    ),
                                  ),
                                ),
                                const Expanded(child: Divider()),
                              ],
                            ),
                            const SizedBox(height: 24),
                            
                            // Social login
                            SocialLoginButtons(
                              onGooglePressed: () => _handleSocialLogin('google'),
                              onApplePressed: !kIsWeb && Platform.isIOS
                                  ? () => _handleSocialLogin('apple')
                                  : null,
                              onFacebookPressed: () => _handleSocialLogin('facebook'),
                            ),
                            const SizedBox(height: 32),
                            
                            // Register prompt
                            RegisterPrompt(onRegisterTap: _navigateToRegister),
                          ],
                        ),
                      ),
                    ),
                  ),
                );
              },
            ),
          ),
        ],
      ),
    );
  }
}