import 'package:flutter/material.dart';

class DreamDateSelector extends StatelessWidget {
  final DateTime dreamDate;
  final VoidCallback onDateTap;
  
  const DreamDateSelector({
    super.key,
    required this.dreamDate,
    required this.onDateTap,
  });
  
  @override
  Widget build(BuildContext context) {
    return Card(
      child: ListTile(
        leading: const Icon(Icons.calendar_today, color: Color(0xFF8B7FDF)),
        title: const Text('Rüya Tarihi'),
        subtitle: Text(
          _formatDate(dreamDate),
          style: const TextStyle(fontSize: 14),
        ),
        trailing: const Icon(Icons.edit, size: 20),
        onTap: onDateTap,
      ),
    );
  }
  
  String _formatDate(DateTime date) {
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    final yesterday = today.subtract(const Duration(days: 1));
    final dateOnly = DateTime(date.year, date.month, date.day);
    
    if (dateOnly == today) {
      return 'Bugün';
    } else if (dateOnly == yesterday) {
      return 'Dün';
    } else {
      return '${date.day}/${date.month}/${date.year}';
    }
  }
}