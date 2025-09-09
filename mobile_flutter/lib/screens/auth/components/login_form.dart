import 'package:flutter/material.dart';
import '../widgets/email_field_widget.dart';
import '../widgets/password_field_widget.dart';

class LoginForm extends StatefulWidget {
  final Function(String email, String password) onSubmit;
  final VoidCallback onForgotPassword;
  final bool isLoading;
  final bool rememberMe;
  final Function(bool?) onRememberMeChanged;

  const LoginForm({
    super.key,
    required this.onSubmit,
    required this.onForgotPassword,
    required this.isLoading,
    required this.rememberMe,
    required this.onRememberMeChanged,
  });

  @override
  State<LoginForm> createState() => _LoginFormState();
}

class _LoginFormState extends State<LoginForm> {
  final _emailController = TextEditingController();
  final _passwordController = TextEditingController();
  
  bool _obscurePassword = true;
  String? _emailError;
  String? _passwordError;
  List<String> _emailSuggestions = [];

  @override
  void dispose() {
    _emailController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  void _validateEmail(String value) {
    setState(() {
      _emailSuggestions = [];
      if (value.isEmpty) {
        _emailError = null;
      } else if (!value.contains('@')) {
        _emailError = 'Geçerli bir e-posta adresi girin';
        // Show email suggestions
        if (value.isNotEmpty && !value.contains('@')) {
          _emailSuggestions = [
            '$value@gmail.com',
            '$value@hotmail.com',
            '$value@outlook.com',
          ];
        }
      } else if (!RegExp(r'^[\w-\.]+@([\w-]+\.)+[\w-]{2,4}$').hasMatch(value)) {
        _emailError = 'Geçersiz e-posta formatı';
      } else {
        _emailError = null;
      }
    });
  }

  void _validatePassword(String value) {
    setState(() {
      if (value.isEmpty) {
        _passwordError = null;
      } else if (value.length < 6) {
        _passwordError = 'Şifre en az 6 karakter olmalıdır';
      } else {
        _passwordError = null;
      }
    });
  }

  void _handleSubmit() {
    // Validate all fields
    _validateEmail(_emailController.text);
    _validatePassword(_passwordController.text);

    if (_emailError == null && 
        _passwordError == null &&
        _emailController.text.isNotEmpty &&
        _passwordController.text.isNotEmpty) {
      widget.onSubmit(_emailController.text, _passwordController.text);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // Email field
        EmailFieldWidget(
          controller: _emailController,
          errorText: _emailError,
          onChanged: _validateEmail,
          emailSuggestions: _emailSuggestions,
          onSuggestionTap: (suggestion) {
            setState(() {
              _emailController.text = suggestion;
              _emailSuggestions = [];
              _emailError = null;
            });
          },
        ),
        const SizedBox(height: 16),
        
        // Password field
        PasswordFieldWidget(
          controller: _passwordController,
          errorText: _passwordError,
          obscureText: _obscurePassword,
          onToggleVisibility: () {
            setState(() {
              _obscurePassword = !_obscurePassword;
            });
          },
          onChanged: _validatePassword,
          onEditingComplete: _handleSubmit,
        ),
        const SizedBox(height: 12),
        
        // Remember me and forgot password row
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Row(
              children: [
                SizedBox(
                  height: 24,
                  width: 24,
                  child: Checkbox(
                    value: widget.rememberMe,
                    onChanged: widget.onRememberMeChanged,
                    fillColor: WidgetStateProperty.resolveWith((states) {
                      if (states.contains(WidgetState.selected)) {
                        return const Color(0xFF8B7FDF);
                      }
                      return Colors.transparent;
                    }),
                    side: const BorderSide(color: Colors.white54),
                  ),
                ),
                const SizedBox(width: 8),
                const Text(
                  'Beni hatırla',
                  style: TextStyle(
                    color: Colors.white70,
                    fontSize: 14,
                  ),
                ),
              ],
            ),
            TextButton(
              onPressed: widget.onForgotPassword,
              child: const Text(
                'Şifremi unuttum',
                style: TextStyle(
                  color: Color(0xFF8B7FDF),
                  fontSize: 14,
                ),
              ),
            ),
          ],
        ),
        const SizedBox(height: 20),
        
        // Login button
        ElevatedButton(
          onPressed: widget.isLoading ? null : _handleSubmit,
          style: ElevatedButton.styleFrom(
            backgroundColor: const Color(0xFF8B7FDF),
            foregroundColor: Colors.white,
            padding: const EdgeInsets.symmetric(vertical: 16),
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(12),
            ),
            elevation: 4,
            disabledBackgroundColor: const Color(0xFF8B7FDF).withValues(alpha: 0.5),
          ),
          child: widget.isLoading
              ? const SizedBox(
                  height: 20,
                  width: 20,
                  child: CircularProgressIndicator(
                    strokeWidth: 2,
                    valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                  ),
                )
              : const Text(
                  'Giriş Yap',
                  style: TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.w600,
                  ),
                ),
        ),
      ],
    );
  }
}