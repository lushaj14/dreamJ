import 'package:flutter/material.dart';

class EmailField extends StatelessWidget {
  final TextEditingController controller;
  final String? lastEmail;
  final String? emailSuggestion;
  final VoidCallback? onSuggestionTap;
  
  const EmailField({
    super.key,
    required this.controller,
    this.lastEmail,
    this.emailSuggestion,
    this.onSuggestionTap,
  });

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        TextFormField(
          controller: controller,
          keyboardType: TextInputType.emailAddress,
          autofillHints: const [AutofillHints.email],
          decoration: InputDecoration(
            labelText: 'E-posta',
            prefixIcon: const Icon(Icons.email),
            suffixIcon: lastEmail != null 
              ? IconButton(
                  icon: const Icon(Icons.history, size: 20),
                  onPressed: () {
                    controller.text = lastEmail!;
                  },
                  tooltip: 'Son kullanılan: $lastEmail',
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
        if (emailSuggestion != null && emailSuggestion!.isNotEmpty)
          Padding(
            padding: const EdgeInsets.only(top: 4),
            child: InkWell(
              onTap: onSuggestionTap,
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                decoration: BoxDecoration(
                  color: const Color(0xFF8B7FDF).withAlpha(26),
                  borderRadius: BorderRadius.circular(16),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(
                      Icons.lightbulb_outline,
                      size: 14,
                      color: Color(0xFF8B7FDF),
                    ),
                    const SizedBox(width: 4),
                    Text(
                      'Öneri: $emailSuggestion',
                      style: const TextStyle(
                        fontSize: 12,
                        color: Color(0xFF8B7FDF),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
      ],
    );
  }
}