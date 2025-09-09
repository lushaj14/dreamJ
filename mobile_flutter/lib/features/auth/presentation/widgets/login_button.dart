import 'package:flutter/material.dart';

class LoginButton extends StatelessWidget {
  final bool isLoading;
  final bool isLocked;
  final Duration? lockoutDuration;
  final VoidCallback onPressed;
  
  const LoginButton({
    super.key,
    required this.isLoading,
    required this.isLocked,
    this.lockoutDuration,
    required this.onPressed,
  });

  @override
  Widget build(BuildContext context) {
    return ElevatedButton(
      onPressed: isLoading || isLocked ? null : onPressed,
      style: ElevatedButton.styleFrom(
        backgroundColor: const Color(0xFF8B7FDF),
        padding: const EdgeInsets.symmetric(vertical: 16),
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(12),
        ),
      ),
      child: isLoading
          ? const SizedBox(
              height: 20,
              width: 20,
              child: CircularProgressIndicator(
                strokeWidth: 2,
                valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
              ),
            )
          : isLocked
              ? Text(
                  'Kilitli (${_formatDuration(lockoutDuration)})',
                  style: const TextStyle(fontSize: 16, color: Colors.white),
                )
              : const Text(
                  'Giriş Yap',
                  style: TextStyle(fontSize: 16, color: Colors.white),
                ),
    );
  }
  
  String _formatDuration(Duration? duration) {
    if (duration == null) return '';
    final minutes = duration.inMinutes;
    final seconds = duration.inSeconds % 60;
    return '$minutes:${seconds.toString().padLeft(2, '0')}';
  }
}