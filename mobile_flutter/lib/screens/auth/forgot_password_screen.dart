import 'package:flutter/material.dart';
import 'package:fluttertoast/fluttertoast.dart';

class ForgotPasswordScreen extends StatefulWidget {
  const ForgotPasswordScreen({super.key});

  @override
  State<ForgotPasswordScreen> createState() => _ForgotPasswordScreenState();
}

class _ForgotPasswordScreenState extends State<ForgotPasswordScreen> {
  final _formKey = GlobalKey<FormState>();
  final _emailController = TextEditingController();
  bool _isLoading = false;
  bool _emailSent = false;

  @override
  void dispose() {
    _emailController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final screenWidth = MediaQuery.of(context).size.width;
    final screenHeight = MediaQuery.of(context).size.height;
    final isTablet = screenWidth > 600;
    final isLandscape = screenWidth > screenHeight;
    
    return Scaffold(
      appBar: AppBar(
        title: const Text('Şifremi Unuttum'),
        backgroundColor: Colors.transparent,
        elevation: 0,
      ),
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: EdgeInsets.symmetric(
              horizontal: isTablet 
                ? (isLandscape ? screenWidth * 0.3 : screenWidth * 0.2)
                : 24.0,
              vertical: 24.0,
            ),
            child: ConstrainedBox(
              constraints: BoxConstraints(
                maxWidth: isTablet ? 500 : double.infinity,
              ),
              child: Form(
                key: _formKey,
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    // Icon
                    Icon(
                      _emailSent ? Icons.mark_email_read : Icons.lock_reset,
                      size: isTablet ? 100 : 80,
                      color: const Color(0xFF8B7FDF),
                    ),
                    SizedBox(height: isTablet ? 32 : 24),
                    
                    // Title
                    Text(
                      _emailSent ? 'E-posta Gönderildi!' : 'Şifre Sıfırlama',
                      style: TextStyle(
                        fontSize: isTablet ? 28 : 24,
                        fontWeight: FontWeight.bold,
                        color: Theme.of(context).colorScheme.onSurface,
                      ),
                      textAlign: TextAlign.center,
                    ),
                    const SizedBox(height: 16),
                    
                    // Description
                    Text(
                      _emailSent 
                        ? 'Şifre sıfırlama bağlantısı e-posta adresinize gönderildi. Lütfen gelen kutunuzu kontrol edin.'
                        : 'Kayıtlı e-posta adresinizi girin. Size şifre sıfırlama bağlantısı göndereceğiz.',
                      style: TextStyle(
                        fontSize: isTablet ? 16 : 14,
                        color: Theme.of(context).colorScheme.onSurface.withAlpha(153),
                      ),
                      textAlign: TextAlign.center,
                    ),
                    SizedBox(height: isTablet ? 48 : 32),
                    
                    if (!_emailSent) ...[
                      // Email Field
                      TextFormField(
                        controller: _emailController,
                        keyboardType: TextInputType.emailAddress,
                        decoration: InputDecoration(
                          labelText: 'E-posta Adresi',
                          prefixIcon: const Icon(Icons.email),
                          border: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                          filled: true,
                          fillColor: Colors.white.withAlpha(13),
                        ),
                        style: TextStyle(fontSize: isTablet ? 16 : 14),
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
                      SizedBox(height: isTablet ? 32 : 24),
                      
                      // Send Button
                      SizedBox(
                        height: isTablet ? 56 : 48,
                        child: ElevatedButton.icon(
                          onPressed: _isLoading ? null : _handleResetPassword,
                          icon: _isLoading 
                            ? SizedBox(
                                width: 20,
                                height: 20,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                  valueColor: AlwaysStoppedAnimation<Color>(
                                    Colors.white.withAlpha(179),
                                  ),
                                ),
                              )
                            : const Icon(Icons.send),
                          label: Text(
                            _isLoading ? 'Gönderiliyor...' : 'Sıfırlama Bağlantısı Gönder',
                            style: TextStyle(fontSize: isTablet ? 16 : 14),
                          ),
                          style: ElevatedButton.styleFrom(
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12),
                            ),
                          ),
                        ),
                      ),
                    ] else ...[
                      // Success Actions
                      SizedBox(
                        height: isTablet ? 56 : 48,
                        child: OutlinedButton.icon(
                          onPressed: () {
                            setState(() {
                              _emailSent = false;
                              _emailController.clear();
                            });
                          },
                          icon: const Icon(Icons.refresh),
                          label: Text(
                            'Tekrar Gönder',
                            style: TextStyle(fontSize: isTablet ? 16 : 14),
                          ),
                          style: OutlinedButton.styleFrom(
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12),
                            ),
                          ),
                        ),
                      ),
                      const SizedBox(height: 16),
                      SizedBox(
                        height: isTablet ? 56 : 48,
                        child: ElevatedButton.icon(
                          onPressed: () {
                            Navigator.pop(context);
                          },
                          icon: const Icon(Icons.login),
                          label: Text(
                            'Giriş Sayfasına Dön',
                            style: TextStyle(fontSize: isTablet ? 16 : 14),
                          ),
                          style: ElevatedButton.styleFrom(
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12),
                            ),
                          ),
                        ),
                      ),
                    ],
                    
                    SizedBox(height: isTablet ? 32 : 24),
                    
                    // Help Text
                    if (!_emailSent)
                      TextButton.icon(
                        onPressed: () {
                          Navigator.pop(context);
                        },
                        icon: const Icon(Icons.arrow_back, size: 18),
                        label: Text(
                          'Giriş sayfasına geri dön',
                          style: TextStyle(fontSize: isTablet ? 14 : 12),
                        ),
                      ),
                    
                    // Additional Info
                    if (_emailSent) ...[
                      const Divider(color: Colors.white24),
                      const SizedBox(height: 16),
                      Container(
                        padding: EdgeInsets.all(isTablet ? 16 : 12),
                        decoration: BoxDecoration(
                          color: Colors.blue.withAlpha(26),
                          borderRadius: BorderRadius.circular(8),
                          border: Border.all(
                            color: Colors.blue.withAlpha(77),
                          ),
                        ),
                        child: Row(
                          children: [
                            Icon(
                              Icons.info_outline,
                              color: Colors.blue,
                              size: isTablet ? 24 : 20,
                            ),
                            const SizedBox(width: 12),
                            Expanded(
                              child: Text(
                                'E-posta gelmedi mi? Spam klasörünü kontrol edin veya tekrar gönderin.',
                                style: TextStyle(
                                  color: Colors.blue,
                                  fontSize: isTablet ? 14 : 12,
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }

  Future<void> _handleResetPassword() async {
    if (_formKey.currentState!.validate()) {
      setState(() {
        _isLoading = true;
      });

      // Simulate API call
      await Future.delayed(const Duration(seconds: 2));

      setState(() {
        _isLoading = false;
        _emailSent = true;
      });

      Fluttertoast.showToast(
        msg: "Şifre sıfırlama bağlantısı gönderildi",
        toastLength: Toast.LENGTH_LONG,
        gravity: ToastGravity.BOTTOM,
        backgroundColor: Colors.green,
      );
    }
  }
}