import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../../../providers/dream_provider.dart';
import '../../../../domain/entities/dream.dart';
import 'create_dream_screen.dart';

class DreamsScreen extends StatefulWidget {
  const DreamsScreen({super.key});

  @override
  State<DreamsScreen> createState() => _DreamsScreenState();
}

class _DreamsScreenState extends State<DreamsScreen> {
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
      appBar: AppBar(
        title: const Text('Rüya Günlüğü'),
        actions: [
          IconButton(
            icon: const Icon(Icons.search),
            onPressed: _showSearchDialog,
          ),
          IconButton(
            icon: const Icon(Icons.filter_list),
            onPressed: _showFilterDialog,
          ),
        ],
      ),
      body: Consumer<DreamProvider>(
        builder: (context, dreamProvider, child) {
          if (dreamProvider.isLoading && dreamProvider.dreams.isEmpty) {
            return const Center(child: CircularProgressIndicator());
          }

          if (dreamProvider.dreams.isEmpty) {
            return _buildEmptyState();
          }

          return RefreshIndicator(
            onRefresh: () => dreamProvider.loadDreams(),
            child: ListView.builder(
              padding: const EdgeInsets.all(16),
              itemCount: dreamProvider.dreams.length,
              itemBuilder: (context, index) {
                final dream = dreamProvider.dreams[index];
                return _buildDreamCard(dream);
              },
            ),
          );
        },
      ),
      floatingActionButton: FloatingActionButton.extended(
        heroTag: 'dreams_fab',
        onPressed: _navigateToCreateDream,
        icon: const Icon(Icons.add),
        label: const Text('Yeni Rüya'),
        backgroundColor: const Color(0xFF8B7FDF),
      ),
    );
  }

  Widget _buildEmptyState() {
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          const Icon(
            Icons.auto_stories,
            size: 80,
            color: Colors.white54,
          ),
          const SizedBox(height: 16),
          const Text(
            'Henüz rüya eklenmemiş',
            style: TextStyle(
              fontSize: 20,
              fontWeight: FontWeight.bold,
            ),
          ),
          const SizedBox(height: 8),
          const Text(
            'İlk rüyanızı ekleyerek başlayın',
            style: TextStyle(
              fontSize: 16,
              color: Colors.white60,
            ),
          ),
          const SizedBox(height: 24),
          ElevatedButton.icon(
            onPressed: _navigateToCreateDream,
            icon: const Icon(Icons.add),
            label: const Text('Rüya Ekle'),
          ),
        ],
      ),
    );
  }

  Widget _buildDreamCard(Dream dream) {
    return Card(
      margin: const EdgeInsets.only(bottom: 12),
      child: ListTile(
        contentPadding: const EdgeInsets.all(16),
        title: Text(
          dream.title,
          style: const TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.bold,
          ),
        ),
        subtitle: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const SizedBox(height: 8),
            Text(
              dream.content.length > 100
                  ? '${dream.content.substring(0, 100)}...'
                  : dream.content,
              style: const TextStyle(fontSize: 14),
            ),
            const SizedBox(height: 8),
            Row(
              children: [
                Icon(
                  Icons.calendar_today,
                  size: 16,
                  color: Colors.white60,
                ),
                const SizedBox(width: 4),
                Text(
                  '${dream.date.day}/${dream.date.month}/${dream.date.year}',
                  style: const TextStyle(
                    fontSize: 12,
                    color: Colors.white60,
                  ),
                ),
                if (dream.mood?.isNotEmpty == true) ...[
                  const SizedBox(width: 16),
                  Icon(
                    Icons.mood,
                    size: 16,
                    color: Colors.white60,
                  ),
                  const SizedBox(width: 4),
                  Text(
                    dream.mood ?? '',
                    style: const TextStyle(
                      fontSize: 12,
                      color: Colors.white60,
                    ),
                  ),
                ],
              ],
            ),
            if (dream.tags.isNotEmpty) ...[
              const SizedBox(height: 8),
              Wrap(
                spacing: 6,
                runSpacing: 4,
                children: dream.tags.take(3).map((tag) {
                  return Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 8,
                      vertical: 2,
                    ),
                    decoration: BoxDecoration(
                      color: const Color(0xFF8B7FDF).withAlpha(51),
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Text(
                      tag,
                      style: const TextStyle(
                        fontSize: 11,
                        color: Color(0xFF8B7FDF),
                      ),
                    ),
                  );
                }).toList(),
              ),
            ],
          ],
        ),
        trailing: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            if (dream.isLucid)
              const Icon(Icons.visibility, size: 20, color: Colors.amber),
            if (dream.isNightmare)
              const Icon(Icons.warning, size: 20, color: Colors.red),
            if (dream.isRecurring)
              const Icon(Icons.repeat, size: 20, color: Colors.blue),
          ],
        ),
        onTap: () => _navigateToDreamDetail(dream),
      ),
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

  void _navigateToDreamDetail(Dream dream) {
    // TODO: Navigate to dream detail screen
  }

  void _showSearchDialog() {
    // TODO: Implement search dialog
  }

  void _showFilterDialog() {
    // TODO: Implement filter dialog
  }
}