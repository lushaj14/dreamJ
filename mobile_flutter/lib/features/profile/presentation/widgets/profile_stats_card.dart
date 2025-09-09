import 'package:flutter/material.dart';

class ProfileStatsCard extends StatelessWidget {
  final int totalDreams;
  final int lucidDreams;
  final int recurringDreams;
  final int nightmares;
  final double averageClarity;
  final String mostCommonMood;

  const ProfileStatsCard({
    super.key,
    required this.totalDreams,
    required this.lucidDreams,
    required this.recurringDreams,
    required this.nightmares,
    required this.averageClarity,
    required this.mostCommonMood,
  });

  @override
  Widget build(BuildContext context) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Row(
              children: [
                Icon(
                  Icons.bar_chart,
                  color: Color(0xFF8B7FDF),
                ),
                SizedBox(width: 8),
                Text(
                  'Rüya İstatistikleri',
                  style: TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.bold,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 20),
            
            // Stats Grid
            GridView.count(
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              crossAxisCount: 3,
              childAspectRatio: 1.2,
              mainAxisSpacing: 16,
              crossAxisSpacing: 16,
              children: [
                _buildStatItem(
                  icon: Icons.auto_stories,
                  label: 'Toplam',
                  value: totalDreams.toString(),
                  color: Colors.blue,
                ),
                _buildStatItem(
                  icon: Icons.visibility,
                  label: 'Lucid',
                  value: lucidDreams.toString(),
                  color: Colors.amber,
                ),
                _buildStatItem(
                  icon: Icons.repeat,
                  label: 'Tekrarlayan',
                  value: recurringDreams.toString(),
                  color: Colors.green,
                ),
                _buildStatItem(
                  icon: Icons.warning,
                  label: 'Kabus',
                  value: nightmares.toString(),
                  color: Colors.red,
                ),
                _buildStatItem(
                  icon: Icons.brightness_7,
                  label: 'Netlik',
                  value: averageClarity.toStringAsFixed(1),
                  color: Colors.purple,
                ),
                _buildStatItem(
                  icon: Icons.mood,
                  label: 'Mood',
                  value: _formatMood(mostCommonMood),
                  color: Colors.teal,
                  isSmallText: true,
                ),
              ],
            ),
            
            const SizedBox(height: 20),
            const Divider(),
            const SizedBox(height: 12),
            
            // Achievement Section
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Text(
                  '🏆 Başarımlar',
                  style: TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.bold,
                  ),
                ),
                TextButton(
                  onPressed: () {
                    // TODO: Navigate to achievements
                  },
                  child: const Text('Tümünü Gör'),
                ),
              ],
            ),
            const SizedBox(height: 8),
            _buildAchievements(),
          ],
        ),
      ),
    );
  }

  Widget _buildStatItem({
    required IconData icon,
    required String label,
    required String value,
    required Color color,
    bool isSmallText = false,
  }) {
    return Column(
      mainAxisAlignment: MainAxisAlignment.center,
      children: [
        Icon(
          icon,
          size: 28,
          color: color,
        ),
        const SizedBox(height: 4),
        Text(
          value,
          style: TextStyle(
            fontSize: isSmallText ? 14 : 20,
            fontWeight: FontWeight.bold,
          ),
        ),
        Text(
          label,
          style: const TextStyle(
            fontSize: 11,
            color: Colors.white60,
          ),
        ),
      ],
    );
  }

  Widget _buildAchievements() {
    final achievements = _getAchievements();
    
    return SizedBox(
      height: 80,
      child: ListView.builder(
        scrollDirection: Axis.horizontal,
        itemCount: achievements.length,
        itemBuilder: (context, index) {
          final achievement = achievements[index];
          return Container(
            width: 80,
            margin: const EdgeInsets.only(right: 12),
            child: Column(
              children: [
                Container(
                  width: 50,
                  height: 50,
                  decoration: BoxDecoration(
                    color: achievement['unlocked']
                        ? achievement['color'].withAlpha(51)
                        : Colors.grey.withAlpha(51),
                    shape: BoxShape.circle,
                  ),
                  child: Icon(
                    achievement['icon'],
                    color: achievement['unlocked']
                        ? achievement['color']
                        : Colors.grey,
                    size: 24,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  achievement['name'],
                  style: const TextStyle(
                    fontSize: 10,
                  ),
                  textAlign: TextAlign.center,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                ),
              ],
            ),
          );
        },
      ),
    );
  }

  List<Map<String, dynamic>> _getAchievements() {
    return [
      {
        'name': 'İlk Rüya',
        'icon': Icons.celebration,
        'color': Colors.blue,
        'unlocked': totalDreams >= 1,
      },
      {
        'name': '10 Rüya',
        'icon': Icons.star,
        'color': Colors.amber,
        'unlocked': totalDreams >= 10,
      },
      {
        'name': 'Lucid Master',
        'icon': Icons.visibility,
        'color': Colors.purple,
        'unlocked': lucidDreams >= 5,
      },
      {
        'name': 'Haftalık',
        'icon': Icons.calendar_today,
        'color': Colors.green,
        'unlocked': totalDreams >= 7,
      },
      {
        'name': 'Net Görüş',
        'icon': Icons.brightness_7,
        'color': Colors.orange,
        'unlocked': averageClarity >= 7,
      },
    ];
  }

  String _formatMood(String mood) {
    if (mood.length > 8) {
      return mood.substring(0, 8);
    }
    return mood;
  }
}