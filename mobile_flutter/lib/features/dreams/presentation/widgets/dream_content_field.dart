import 'package:flutter/material.dart';

class DreamContentField extends StatelessWidget {
  final TextEditingController controller;
  final String? Function(String?)? validator;

  const DreamContentField({
    super.key,
    required this.controller,
    this.validator,
  });

  @override
  Widget build(BuildContext context) {
    final screenHeight = MediaQuery.of(context).size.height;
    
    return TextFormField(
      controller: controller,
      decoration: const InputDecoration(
        labelText: 'Rüya İçeriği',
        hintText: 'Rüyanızı detaylı bir şekilde anlatın...',
        prefixIcon: Icon(Icons.notes),
        border: OutlineInputBorder(),
        alignLabelWithHint: true,
      ),
      maxLines: screenHeight > 800 ? 10 : 8,
      minLines: screenHeight > 800 ? 6 : 5,
      validator: validator ??
          (value) {
            if (value == null || value.isEmpty) {
              return 'Lütfen rüyanızı yazın';
            }
            if (value.length < 20) {
              return 'Rüya içeriği en az 20 karakter olmalıdır';
            }
            return null;
          },
    );
  }
}