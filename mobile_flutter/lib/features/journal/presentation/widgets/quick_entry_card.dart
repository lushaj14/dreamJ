import 'package:flutter/material.dart';

class QuickEntryCard extends StatefulWidget {
  final Function(String) onQuickSave;
  final VoidCallback onFullEntry;

  const QuickEntryCard({
    super.key,
    required this.onQuickSave,
    required this.onFullEntry,
  });

  @override
  State<QuickEntryCard> createState() => _QuickEntryCardState();
}

class _QuickEntryCardState extends State<QuickEntryCard> {
  final _controller = TextEditingController();
  bool _isExpanded = false;

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Card(
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 300),
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Icon(
                  Icons.flash_on,
                  color: Color(0xFF8B7FDF),
                ),
                const SizedBox(width: 8),
                const Text(
                  'Hızlı Kayıt',
                  style: TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.bold,
                  ),
                ),
                const Spacer(),
                IconButton(
                  icon: Icon(
                    _isExpanded ? Icons.expand_less : Icons.expand_more,
                  ),
                  onPressed: () {
                    setState(() {
                      _isExpanded = !_isExpanded;
                    });
                  },
                ),
              ],
            ),
            if (_isExpanded) ...[
              const SizedBox(height: 12),
              TextField(
                controller: _controller,
                maxLines: 3,
                decoration: const InputDecoration(
                  hintText: 'Rüyanızı kısaca anlatın...',
                  border: OutlineInputBorder(),
                ),
              ),
              const SizedBox(height: 12),
              Row(
                mainAxisAlignment: MainAxisAlignment.end,
                children: [
                  TextButton(
                    onPressed: widget.onFullEntry,
                    child: const Text('Detaylı Kayıt'),
                  ),
                  const SizedBox(width: 8),
                  ElevatedButton.icon(
                    onPressed: _controller.text.trim().isEmpty
                        ? null
                        : () {
                            widget.onQuickSave(_controller.text.trim());
                            _controller.clear();
                            setState(() {
                              _isExpanded = false;
                            });
                          },
                    icon: const Icon(Icons.save, size: 20),
                    label: const Text('Kaydet'),
                  ),
                ],
              ),
            ] else ...[
              const SizedBox(height: 8),
              const Text(
                'Rüyanızı hızlıca kaydetmek için tıklayın',
                style: TextStyle(
                  fontSize: 14,
                  color: Colors.white60,
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}