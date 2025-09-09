import 'package:flutter/material.dart';

class RegisterPrompt extends StatelessWidget {
  final VoidCallback onRegisterTap;
  
  const RegisterPrompt({
    super.key,
    required this.onRegisterTap,
  });

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.center,
      children: [
        Text(
          'Hesabınız yok mu? ',
          style: TextStyle(
            color: Theme.of(context).colorScheme.onSurface.withAlpha(153),
          ),
        ),
        GestureDetector(
          onTap: onRegisterTap,
          child: const Text(
            'Kayıt Olun',
            style: TextStyle(
              color: Color(0xFF8B7FDF),
              fontWeight: FontWeight.bold,
            ),
          ),
        ),
      ],
    );
  }
}