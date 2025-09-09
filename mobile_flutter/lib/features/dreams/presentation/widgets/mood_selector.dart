import 'package:flutter/material.dart';

class MoodSelector extends StatelessWidget {
  final String? selectedMood;
  final Function(String?) onChanged;
  
  static const List<String> moods = [
    'Mutlu 😊',
    'Üzgün 😢',
    'Korkmuş 😨',
    'Şaşkın 😲',
    'Huzurlu 😌',
    'Endişeli 😟',
    'Heyecanlı 🤩',
    'Karışık 🤔',
  ];

  const MoodSelector({
    super.key,
    this.selectedMood,
    required this.onChanged,
  });

  @override
  Widget build(BuildContext context) {
    return DropdownButtonFormField<String>(
      value: selectedMood,
      decoration: const InputDecoration(
        labelText: 'Rüya Hissi',
        prefixIcon: Icon(Icons.mood),
        border: OutlineInputBorder(),
      ),
      items: moods.map((mood) {
        return DropdownMenuItem(
          value: mood,
          child: Text(mood),
        );
      }).toList(),
      onChanged: onChanged,
      hint: const Text('Rüyanız nasıl hissettirdi?'),
    );
  }
}