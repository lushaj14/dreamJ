import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../../../providers/dream_provider.dart';
import '../../../dreams/dreams.dart';
import '../widgets/quick_entry_card.dart';
import '../widgets/recent_dreams_list.dart';
import '../widgets/dream_statistics_card.dart';

class JournalScreen extends StatefulWidget {
  const JournalScreen({super.key});

  @override
  State<JournalScreen> createState() => _JournalScreenState();
}

class _JournalScreenState extends State<JournalScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      context.read<DreamProvider>().loadDreams();
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: _buildAppBar(),
      body: Consumer<DreamProvider>(
        builder: (context, dreamProvider, child) {
          return RefreshIndicator(
            onRefresh: () => dreamProvider.loadDreams(),
            child: SingleChildScrollView(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  _buildWelcomeSection(),
                  const SizedBox(height: 24),
                  QuickEntryCard(
                    onQuickSave: _handleQuickSave,
                    onFullEntry: _navigateToCreateDream,
                  ),
                  const SizedBox(height: 24),
                  DreamStatisticsCard(
                    totalDreams: dreamProvider.dreams.length,
                    lucidDreams: dreamProvider.dreams
                        .where((d) => d.isLucid)
                        .length,
                    recurringDreams: dreamProvider.dreams
                        .where((d) => d.isRecurring)
                        .length,
                    averageClarity: _calculateAverageClarity(dreamProvider),
                  ),
                  const SizedBox(height: 24),
                  _buildSectionTitle('Son Rüyalar'),
                  const SizedBox(height: 12),
                  RecentDreamsList(
                    dreams: dreamProvider.dreams.take(5).toList(),
                    onDreamTap: _navigateToDreamDetail,
                    onViewAll: _navigateToDreamsList,
                  ),
                ],
              ),
            ),
          );
        },
      ),
      floatingActionButton: FloatingActionButton.extended(
        heroTag: 'journal_fab',
        onPressed: _navigateToCreateDream,
        icon: const Icon(Icons.add),
        label: const Text('Yeni Rüya'),
        backgroundColor: const Color(0xFF8B7FDF),
      ),
    );
  }

  AppBar _buildAppBar() {
    return AppBar(
      title: const Text('Rüya Günlüğüm'),
      actions: [
        IconButton(
          icon: const Icon(Icons.calendar_today),
          onPressed: _showCalendarView,
          tooltip: 'Takvim Görünümü',
        ),
        IconButton(
          icon: const Icon(Icons.analytics),
          onPressed: _navigateToInsights,
          tooltip: 'Analizler',
        ),
      ],
    );
  }

  Widget _buildWelcomeSection() {
    final hour = DateTime.now().hour;
    String greeting;
    IconData icon;
    
    if (hour < 6) {
      greeting = 'İyi geceler';
      icon = Icons.nights_stay;
    } else if (hour < 12) {
      greeting = 'Günaydın';
      icon = Icons.wb_sunny;
    } else if (hour < 18) {
      greeting = 'İyi günler';
      icon = Icons.wb_sunny;
    } else {
      greeting = 'İyi akşamlar';
      icon = Icons.nightlight_round;
    }

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Row(
          children: [
            Icon(icon, size: 40, color: const Color(0xFF8B7FDF)),
            const SizedBox(width: 16),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    greeting,
                    style: const TextStyle(
                      fontSize: 24,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                  const SizedBox(height: 4),
                  const Text(
                    'Bugün nasıl bir rüya gördünüz?',
                    style: TextStyle(
                      fontSize: 16,
                      color: Colors.white70,
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildSectionTitle(String title) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(
          title,
          style: const TextStyle(
            fontSize: 20,
            fontWeight: FontWeight.bold,
          ),
        ),
        TextButton(
          onPressed: _navigateToDreamsList,
          child: const Text('Tümünü Gör'),
        ),
      ],
    );
  }

  double _calculateAverageClarity(DreamProvider provider) {
    if (provider.dreams.isEmpty) return 0;
    final total = provider.dreams.fold<int>(
      0,
      (sum, dream) => sum + dream.clarity,
    );
    return total / provider.dreams.length;
  }

  void _handleQuickSave(String content) async {
    final dreamProvider = context.read<DreamProvider>();
    await dreamProvider.createDream(
      title: 'Hızlı Kayıt ${DateTime.now().day}/${DateTime.now().month}',
      content: content,
      mood: 'Nötr',
      tags: ['hızlı-kayıt'],
      isPublic: false,
      dreamDate: DateTime.now(),
    );
  }

  void _navigateToCreateDream() async {
    final result = await Navigator.push(
      context,
      MaterialPageRoute(
        builder: (context) => const CreateDreamScreen(),
      ),
    );

    if (result != null && mounted) {
      context.read<DreamProvider>().loadDreams();
    }
  }

  void _navigateToDreamDetail(dynamic dream) {
    // TODO: Navigate to dream detail screen
  }

  void _navigateToDreamsList() {
    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (context) => const DreamsScreen(),
      ),
    );
  }

  void _showCalendarView() {
    // TODO: Show calendar view
  }

  void _navigateToInsights() {
    // TODO: Navigate to insights screen
  }
}