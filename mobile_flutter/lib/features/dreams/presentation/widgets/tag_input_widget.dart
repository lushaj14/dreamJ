import 'package:flutter/material.dart';

class TagInputWidget extends StatelessWidget {
  final TextEditingController controller;
  final List<String> tags;
  final Function(String) onAddTag;
  final Function(String) onRemoveTag;

  const TagInputWidget({
    super.key,
    required this.controller,
    required this.tags,
    required this.onAddTag,
    required this.onRemoveTag,
  });

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Expanded(
              child: TextFormField(
                controller: controller,
                decoration: const InputDecoration(
                  labelText: 'Etiketler',
                  hintText: 'Etiket ekle (Enter ile)',
                  prefixIcon: Icon(Icons.tag),
                  border: OutlineInputBorder(),
                ),
                onFieldSubmitted: (value) {
                  if (value.trim().isNotEmpty) {
                    onAddTag(value.trim());
                    controller.clear();
                  }
                },
              ),
            ),
            const SizedBox(width: 8),
            IconButton(
              icon: const Icon(Icons.add_circle),
              color: const Color(0xFF8B7FDF),
              onPressed: () {
                if (controller.text.trim().isNotEmpty) {
                  onAddTag(controller.text.trim());
                  controller.clear();
                }
              },
            ),
          ],
        ),
        if (tags.isNotEmpty) ...[
          const SizedBox(height: 8),
          Wrap(
            spacing: 8,
            runSpacing: 4,
            children: tags.map((tag) {
              return Chip(
                label: Text(tag),
                deleteIcon: const Icon(Icons.close, size: 18),
                onDeleted: () => onRemoveTag(tag),
              );
            }).toList(),
          ),
        ],
      ],
    );
  }
}