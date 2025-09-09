import 'package:flutter/material.dart';
import 'package:flutter/foundation.dart' show kIsWeb;
import 'dart:io' show Platform;

class SocialLoginButtons extends StatelessWidget {
  final VoidCallback? onGooglePressed;
  final VoidCallback? onApplePressed;
  final VoidCallback? onFacebookPressed;
  final bool isLoading;

  const SocialLoginButtons({
    super.key,
    this.onGooglePressed,
    this.onApplePressed,
    this.onFacebookPressed,
    this.isLoading = false,
  });

  @override
  Widget build(BuildContext context) {
    final bool showAppleSignIn = !kIsWeb && (Platform.isIOS || Platform.isMacOS);
    
    return Column(
      children: [
        // Divider with text
        const Row(
          children: [
            Expanded(
              child: Divider(
                color: Colors.white24,
                thickness: 1,
              ),
            ),
            Padding(
              padding: EdgeInsets.symmetric(horizontal: 12),
              child: Text(
                'veya',
                style: TextStyle(
                  color: Colors.white54,
                  fontSize: 14,
                ),
              ),
            ),
            Expanded(
              child: Divider(
                color: Colors.white24,
                thickness: 1,
              ),
            ),
          ],
        ),
        const SizedBox(height: 20),
        // Social login buttons
        Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            _SocialButton(
              icon: Icons.g_mobiledata,
              onPressed: isLoading ? null : onGooglePressed,
              backgroundColor: Colors.white,
              iconColor: Colors.black87,
            ),
            if (showAppleSignIn) ...[
              const SizedBox(width: 16),
              _SocialButton(
                icon: Icons.apple,
                onPressed: isLoading ? null : onApplePressed,
                backgroundColor: Colors.black,
                iconColor: Colors.white,
              ),
            ],
            const SizedBox(width: 16),
            _SocialButton(
              icon: Icons.facebook,
              onPressed: isLoading ? null : onFacebookPressed,
              backgroundColor: const Color(0xFF1877F2),
              iconColor: Colors.white,
            ),
          ],
        ),
      ],
    );
  }
}

class _SocialButton extends StatelessWidget {
  final IconData icon;
  final VoidCallback? onPressed;
  final Color backgroundColor;
  final Color iconColor;

  const _SocialButton({
    required this.icon,
    this.onPressed,
    required this.backgroundColor,
    required this.iconColor,
  });

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onPressed,
      borderRadius: BorderRadius.circular(12),
      child: Container(
        width: 56,
        height: 56,
        decoration: BoxDecoration(
          color: backgroundColor.withValues(alpha: onPressed == null ? 0.5 : 0.9),
          borderRadius: BorderRadius.circular(12),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.1),
              blurRadius: 8,
              offset: const Offset(0, 4),
            ),
          ],
        ),
        child: Icon(
          icon,
          color: iconColor.withValues(alpha: onPressed == null ? 0.5 : 1.0),
          size: 28,
        ),
      ),
    );
  }
}