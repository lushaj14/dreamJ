import 'package:flutter/material.dart';

class TagSelectorWidget extends StatelessWidget {
  final TextEditingController tagController;
  final List<String> tags;
  final Function(String) onAddTag;
  final Function(String) onRemoveTag;
  
  const TagSelectorWidget({
    super.key,
    required this.tagController,
    required this.tags,
    required this.onAddTag,
    required this.onRemoveTag,
  });
  
  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // Tag Input Field
        Row(
          children: [
            Expanded(
              child: TextField(
                controller: tagController,
                decoration: const InputDecoration(
                  labelText: 'Etiket Ekle',
                  hintText: 'Örnek: kabus, uçmak, deniz',
                  prefixIcon: Icon(Icons.label),
                  border: OutlineInputBorder(),
                ),
                onSubmitted: (value) {
                  if (value.isNotEmpty) {
                    onAddTag(value);
                    tagController.clear();
                  }
                },
              ),
            ),
            const SizedBox(width: 8),
            IconButton(
              icon: const Icon(Icons.add_circle),
              color: const Color(0xFF8B7FDF),
              iconSize: 32,
              onPressed: () {
                if (tagController.text.isNotEmpty) {
                  onAddTag(tagController.text);
                  tagController.clear();
                }
              },
            ),
          ],
        ),
        
        // Tags Display
        if (tags.isNotEmpty) ...[
          const SizedBox(height: 8),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: tags.map((tag) {
              return Chip(
                label: Text(tag),
                deleteIcon: const Icon(Icons.close, size: 18),
                onDeleted: () => onRemoveTag(tag),
                backgroundColor: const Color(0xFF8B7FDF).withAlpha(51),
                labelStyle: const TextStyle(color: Colors.white),
              );
            }).toList(),
          ),
        ],
        
        // Suggested Tags
        const SizedBox(height: 16),
        const Text(
          'Önerilen Etiketler',
          style: TextStyle(
            fontSize: 14,
            fontWeight: FontWeight.bold,
            color: Colors.white70,
          ),
        ),
        const SizedBox(height: 8),
        Wrap(
          spacing: 8,
          runSpacing: 8,
          children: [
            _buildSuggestedTag('kabus', context),
            _buildSuggestedTag('lucid', context),
            _buildSuggestedTag('uçmak', context),
            _buildSuggestedTag('deniz', context),
            _buildSuggestedTag('aile', context),
            _buildSuggestedTag('korku', context),
          ],
        ),
      ],
    );
  }
  
  Widget _buildSuggestedTag(String tag, BuildContext context) {
    return ActionChip(
      label: Text(tag),
      onPressed: () {
        if (!tags.contains(tag)) {
          onAddTag(tag);
        }
      },
      backgroundColor: Colors.white12,
      labelStyle: const TextStyle(color: Colors.white70, fontSize: 12),
    );
  }
}