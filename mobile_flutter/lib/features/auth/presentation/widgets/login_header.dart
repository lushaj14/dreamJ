import 'package:flutter/material.dart';

class LoginHeader extends StatelessWidget {
  final Animation<double> logoAnimation;
  
  const LoginHeader({
    super.key,
    required this.logoAnimation,
  });

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        // Animated Logo
        AnimatedBuilder(
          animation: logoAnimation,
          builder: (context, child) {
            return Transform.scale(
              scale: logoAnimation.value,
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
      ],
    );
  }
}