import 'package:flutter/material.dart';

class DreamStatisticsCard extends StatelessWidget {
  final int totalDreams;
  final int lucidDreams;
  final int recurringDreams;
  final double averageClarity;

  const DreamStatisticsCard({
    super.key,
    required this.totalDreams,
    required this.lucidDreams,
    required this.recurringDreams,
    required this.averageClarity,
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
                  Icons.analytics,
                  color: Color(0xFF8B7FDF),
                ),
                SizedBox(width: 8),
                Text(
                  'İstatistikler',
                  style: TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.bold,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 16),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceAround,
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
                  icon: Icons.brightness_7,
                  label: 'Netlik',
                  value: averageClarity.toStringAsFixed(1),
                  color: Colors.purple,
                ),
              ],
            ),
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
  }) {
    return Column(
      children: [
        Container(
          padding: const EdgeInsets.all(8),
          decoration: BoxDecoration(
            color: color.withAlpha(51),
            shape: BoxShape.circle,
          ),
          child: Icon(
            icon,
            size: 24,
            color: color,
          ),
        ),
        const SizedBox(height: 8),
        Text(
          value,
          style: const TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.bold,
          ),
        ),
        Text(
          label,
          style: const TextStyle(
            fontSize: 12,
            color: Colors.white60,
          ),
        ),
      ],
    );
  }
}