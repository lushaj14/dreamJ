import 'package:flutter/material.dart';

class RememberMeSection extends StatelessWidget {
  final bool rememberMe;
  final ValueChanged<bool?> onChanged;
  
  const RememberMeSection({
    super.key,
    required this.rememberMe,
    required this.onChanged,
  });

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Checkbox(
          value: rememberMe,
          onChanged: onChanged,
          activeColor: const Color(0xFF8B7FDF),
        ),
        const Text('Beni Hatırla'),
      ],
    );
  }
}