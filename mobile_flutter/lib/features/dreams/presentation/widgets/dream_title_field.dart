import 'package:flutter/material.dart';

class DreamTitleField extends StatelessWidget {
  final TextEditingController controller;
  final String? Function(String?)? validator;

  const DreamTitleField({
    super.key,
    required this.controller,
    this.validator,
  });

  @override
  Widget build(BuildContext context) {
    return TextFormField(
      controller: controller,
      decoration: const InputDecoration(
        labelText: 'Rüya Başlığı',
        hintText: 'Rüyanıza kısa bir başlık verin',
        prefixIcon: Icon(Icons.title),
        border: OutlineInputBorder(),
      ),
      validator: validator ??
          (value) {
            if (value == null || value.isEmpty) {
              return 'Lütfen bir başlık girin';
            }
            if (value.length < 3) {
              return 'Başlık en az 3 karakter olmalıdır';
            }
            return null;
          },
    );
  }
}