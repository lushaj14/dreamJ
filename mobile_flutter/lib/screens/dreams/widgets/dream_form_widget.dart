import 'package:flutter/material.dart';

class DreamFormWidget extends StatelessWidget {
  final GlobalKey<FormState> formKey;
  final TextEditingController titleController;
  final TextEditingController contentController;
  final String? selectedMood;
  final List<String> moods;
  final Function(String?) onMoodChanged;
  final bool isPublic;
  final Function(bool?) onPublicChanged;
  
  const DreamFormWidget({
    super.key,
    required this.formKey,
    required this.titleController,
    required this.contentController,
    required this.selectedMood,
    required this.moods,
    required this.onMoodChanged,
    required this.isPublic,
    required this.onPublicChanged,
  });
  
  @override
  Widget build(BuildContext context) {
    return Form(
      key: formKey,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // Title Field
          TextFormField(
            controller: titleController,
            decoration: const InputDecoration(
              labelText: 'Rüya Başlığı',
              hintText: 'Rüyanıza kısa bir başlık verin',
              prefixIcon: Icon(Icons.title),
              border: OutlineInputBorder(),
            ),
            validator: (value) {
              if (value == null || value.isEmpty) {
                return 'Lütfen bir başlık girin';
              }
              if (value.length > 100) {
                return 'Başlık 100 karakterden uzun olamaz';
              }
              return null;
            },
          ),
          const SizedBox(height: 16),
          
          // Content Field
          TextFormField(
            controller: contentController,
            maxLines: 8,
            decoration: const InputDecoration(
              labelText: 'Rüya İçeriği',
              hintText: 'Rüyanızı detaylıca anlatın...',
              prefixIcon: Icon(Icons.description),
              border: OutlineInputBorder(),
              alignLabelWithHint: true,
            ),
            validator: (value) {
              if (value == null || value.isEmpty) {
                return 'Lütfen rüyanızı yazın';
              }
              if (value.length < 20) {
                return 'Rüya en az 20 karakter olmalıdır';
              }
              return null;
            },
          ),
          const SizedBox(height: 16),
          
          // Mood Selector
          DropdownButtonFormField<String>(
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
            onChanged: onMoodChanged,
            validator: (value) {
              if (value == null || value.isEmpty) {
                return 'Lütfen bir his seçin';
              }
              return null;
            },
          ),
          const SizedBox(height: 16),
          
          // Public/Private Switch
          Card(
            child: SwitchListTile(
              title: const Text('Herkese Açık'),
              subtitle: const Text('Rüyanızı diğer kullanıcılar görebilir'),
              value: isPublic,
              onChanged: onPublicChanged,
              secondary: Icon(
                isPublic ? Icons.public : Icons.lock,
                color: isPublic ? Colors.green : Colors.grey,
              ),
            ),
          ),
        ],
      ),
    );
  }
}