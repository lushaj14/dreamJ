import 'package:flutter/material.dart';
import '../../../../domain/entities/dream.dart';

class RecentDreamsList extends StatelessWidget {
  final List<Dream> dreams;
  final Function(Dream) onDreamTap;
  final VoidCallback onViewAll;

  const RecentDreamsList({
    super.key,
    required this.dreams,
    required this.onDreamTap,
    required this.onViewAll,
  });

  @override
  Widget build(BuildContext context) {
    if (dreams.isEmpty) {
      return _buildEmptyState();
    }

    return Column(
      children: [
        ...dreams.map((dream) => _buildDreamTile(context, dream)),
        if (dreams.length >= 5)
          Padding(
            padding: const EdgeInsets.only(top: 8),
            child: TextButton.icon(
              onPressed: onViewAll,
              icon: const Icon(Icons.arrow_forward),
              label: const Text('Tüm Rüyaları Görüntüle'),
            ),
          ),
      ],
    );
  }

  Widget _buildEmptyState() {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Column(
          children: [
            Icon(
              Icons.bedtime,
              size: 48,
              color: Colors.white.withAlpha(77),
            ),
            const SizedBox(height: 16),
            const Text(
              'Henüz rüya kaydı yok',
              style: TextStyle(
                fontSize: 16,
                color: Colors.white60,
              ),
            ),
            const SizedBox(height: 8),
            const Text(
              'İlk rüyanızı kaydetmek için yukarıdaki\nbutonu kullanabilirsiniz',
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 14,
                color: Colors.white54,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildDreamTile(BuildContext context, Dream dream) {
    return Card(
      margin: const EdgeInsets.only(bottom: 8),
      child: ListTile(
        onTap: () => onDreamTap(dream),
        leading: CircleAvatar(
          backgroundColor: _getMoodColor(dream.mood),
          child: Icon(
            _getMoodIcon(dream.mood),
            color: Colors.white,
            size: 20,
          ),
        ),
        title: Text(
          dream.title,
          style: const TextStyle(fontWeight: FontWeight.bold),
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
        ),
        subtitle: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const SizedBox(height: 4),
            Text(
              dream.content.length > 60
                  ? '${dream.content.substring(0, 60)}...'
                  : dream.content,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(fontSize: 13),
            ),
            const SizedBox(height: 4),
            Row(
              children: [
                Icon(
                  Icons.calendar_today,
                  size: 12,
                  color: Colors.white54,
                ),
                const SizedBox(width: 4),
                Text(
                  _formatDate(dream.dreamDate),
                  style: const TextStyle(
                    fontSize: 11,
                    color: Colors.white54,
                  ),
                ),
                if (dream.tags.isNotEmpty) ...[
                  const SizedBox(width: 12),
                  Icon(
                    Icons.tag,
                    size: 12,
                    color: Colors.white54,
                  ),
                  const SizedBox(width: 4),
                  Text(
                    dream.tags.take(2).join(', '),
                    style: const TextStyle(
                      fontSize: 11,
                      color: Colors.white54,
                    ),
                  ),
                ],
              ],
            ),
          ],
        ),
        trailing: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            if (dream.isLucid)
              const Icon(Icons.visibility, size: 16, color: Colors.amber),
            if (dream.isNightmare)
              const Icon(Icons.warning, size: 16, color: Colors.red),
            if (dream.isRecurring)
              const Icon(Icons.repeat, size: 16, color: Colors.blue),
          ],
        ),
      ),
    );
  }

  Color _getMoodColor(String? mood) {
    if (mood == null) return Colors.grey;
    switch (mood.toLowerCase()) {
      case 'mutlu':
      case 'happy':
        return Colors.green;
      case 'üzgün':
      case 'sad':
        return Colors.blue;
      case 'korkmuş':
      case 'scared':
        return Colors.red;
      case 'şaşkın':
      case 'confused':
        return Colors.orange;
      case 'huzurlu':
      case 'peaceful':
        return Colors.teal;
      case 'endişeli':
      case 'anxious':
        return Colors.purple;
      case 'heyecanlı':
      case 'excited':
        return Colors.amber;
      default:
        return Colors.grey;
    }
  }

  IconData _getMoodIcon(String? mood) {
    if (mood == null) return Icons.help_outline;
    switch (mood.toLowerCase()) {
      case 'mutlu':
      case 'happy':
        return Icons.sentiment_very_satisfied;
      case 'üzgün':
      case 'sad':
        return Icons.sentiment_dissatisfied;
      case 'korkmuş':
      case 'scared':
        return Icons.sentiment_very_dissatisfied;
      case 'şaşkın':
      case 'confused':
        return Icons.sentiment_neutral;
      case 'huzurlu':
      case 'peaceful':
        return Icons.spa;
      case 'endişeli':
      case 'anxious':
        return Icons.psychology;
      case 'heyecanlı':
      case 'excited':
        return Icons.celebration;
      default:
        return Icons.help_outline;
    }
  }

  String _formatDate(DateTime date) {
    final now = DateTime.now();
    final difference = now.difference(date);

    if (difference.inDays == 0) {
      return 'Bugün';
    } else if (difference.inDays == 1) {
      return 'Dün';
    } else if (difference.inDays < 7) {
      return '${difference.inDays} gün önce';
    } else {
      return '${date.day}/${date.month}/${date.year}';
    }
  }
}