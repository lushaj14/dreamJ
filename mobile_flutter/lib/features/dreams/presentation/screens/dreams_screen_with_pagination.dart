import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../../../providers/dream_provider_with_pagination.dart';
import '../../../../domain/entities/dream.dart';
import 'create_dream_screen.dart';

class DreamsScreenWithPagination extends StatefulWidget {
  const DreamsScreenWithPagination({super.key});

  @override
  State<DreamsScreenWithPagination> createState() => _DreamsScreenWithPaginationState();
}

class _DreamsScreenWithPaginationState extends State<DreamsScreenWithPagination> {
  late ScrollController _scrollController;
  
  @override
  void initState() {
    super.initState();
    _scrollController = ScrollController();
    _scrollController.addListener(_onScroll);
    
    // Initial load
    WidgetsBinding.instance.addPostFrameCallback((_) {
      context.read<DreamProviderWithPagination>().loadDreams();
    });
  }
  
  @override
  void dispose() {
    _scrollController.dispose();
    super.dispose();
  }
  
  void _onScroll() {
    // Detect when scrolled to bottom
    if (_scrollController.position.pixels >= 
        _scrollController.position.maxScrollExtent - 200) {
      // Load more when 200 pixels from bottom
      context.read<DreamProviderWithPagination>().loadMoreDreams();
    }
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
      body: Consumer<DreamProviderWithPagination>(
        builder: (context, dreamProvider, child) {
          // Initial loading state
          if (dreamProvider.isLoading && dreamProvider.dreams.isEmpty) {
            return const Center(
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  CircularProgressIndicator(
                    color: Color(0xFF8B7FDF),
                  ),
                  SizedBox(height: 16),
                  Text('Rüyalar yükleniyor...'),
                ],
              ),
            );
          }

          // Empty state
          if (dreamProvider.dreams.isEmpty && !dreamProvider.isLoading) {
            return _buildEmptyState();
          }

          // Dreams list with pagination
          return RefreshIndicator(
            onRefresh: () => dreamProvider.refreshDreams(),
            color: const Color(0xFF8B7FDF),
            child: CustomScrollView(
              controller: _scrollController,
              physics: const AlwaysScrollableScrollPhysics(),
              slivers: [
                // Dreams count header
                SliverToBoxAdapter(
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text(
                          '${dreamProvider.dreams.length} rüya',
                          style: const TextStyle(
                            fontSize: 14,
                            color: Colors.white60,
                          ),
                        ),
                        if (dreamProvider.currentPage > 1)
                          Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 8,
                              vertical: 4,
                            ),
                            decoration: BoxDecoration(
                              color: const Color(0xFF8B7FDF).withAlpha(51),
                              borderRadius: BorderRadius.circular(12),
                            ),
                            child: Text(
                              'Sayfa ${dreamProvider.currentPage}',
                              style: const TextStyle(
                                fontSize: 12,
                                color: Color(0xFF8B7FDF),
                              ),
                            ),
                          ),
                      ],
                    ),
                  ),
                ),
                
                // Dreams list
                SliverPadding(
                  padding: const EdgeInsets.symmetric(horizontal: 16),
                  sliver: SliverList(
                    delegate: SliverChildBuilderDelegate(
                      (context, index) {
                        final dream = dreamProvider.dreams[index];
                        return _buildDreamCard(dream);
                      },
                      childCount: dreamProvider.dreams.length,
                    ),
                  ),
                ),
                
                // Loading more indicator
                if (dreamProvider.isLoadingMore)
                  const SliverToBoxAdapter(
                    child: Padding(
                      padding: EdgeInsets.all(16),
                      child: Center(
                        child: CircularProgressIndicator(
                          color: Color(0xFF8B7FDF),
                        ),
                      ),
                    ),
                  ),
                
                // End of list indicator
                if (!dreamProvider.hasMoreData && dreamProvider.dreams.isNotEmpty)
                  const SliverToBoxAdapter(
                    child: Padding(
                      padding: EdgeInsets.all(32),
                      child: Center(
                        child: Column(
                          children: [
                            Icon(
                              Icons.check_circle_outline,
                              color: Colors.white30,
                              size: 32,
                            ),
                            SizedBox(height: 8),
                            Text(
                              'Tüm rüyalar yüklendi',
                              style: TextStyle(
                                color: Colors.white30,
                                fontSize: 14,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                
                // Bottom padding for FAB
                const SliverToBoxAdapter(
                  child: SizedBox(height: 80),
                ),
              ],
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
            style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFF8B7FDF),
              padding: const EdgeInsets.symmetric(
                horizontal: 24,
                vertical: 12,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildDreamCard(Dream dream) {
    return Card(
      margin: const EdgeInsets.only(bottom: 12),
      elevation: 2,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(12),
      ),
      child: InkWell(
        onTap: () => _navigateToDreamDetail(dream),
        borderRadius: BorderRadius.circular(12),
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Title and icons row
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: Text(
                      dream.title,
                      style: const TextStyle(
                        fontSize: 18,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ),
                  // Dream type icons
                  Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      if (dream.isLucid)
                        const Tooltip(
                          message: 'Lucid Rüya',
                          child: Icon(
                            Icons.visibility,
                            size: 20,
                            color: Colors.amber,
                          ),
                        ),
                      if (dream.isNightmare)
                        const Tooltip(
                          message: 'Kabus',
                          child: Padding(
                            padding: EdgeInsets.only(left: 4),
                            child: Icon(
                              Icons.warning,
                              size: 20,
                              color: Colors.red,
                            ),
                          ),
                        ),
                      if (dream.isRecurring)
                        const Tooltip(
                          message: 'Tekrarlayan',
                          child: Padding(
                            padding: EdgeInsets.only(left: 4),
                            child: Icon(
                              Icons.repeat,
                              size: 20,
                              color: Colors.blue,
                            ),
                          ),
                        ),
                    ],
                  ),
                ],
              ),
              const SizedBox(height: 8),
              
              // Content preview
              Text(
                dream.content.length > 150
                    ? '${dream.content.substring(0, 150)}...'
                    : dream.content,
                style: const TextStyle(
                  fontSize: 14,
                  color: Colors.white70,
                  height: 1.4,
                ),
                maxLines: 3,
                overflow: TextOverflow.ellipsis,
              ),
              const SizedBox(height: 12),
              
              // Date and mood row
              Row(
                children: [
                  // Date
                  Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      const Icon(
                        Icons.calendar_today,
                        size: 14,
                        color: Colors.white54,
                      ),
                      const SizedBox(width: 4),
                      Text(
                        _formatDate(dream.date),
                        style: const TextStyle(
                          fontSize: 12,
                          color: Colors.white54,
                        ),
                      ),
                    ],
                  ),
                  
                  // Mood
                  if (dream.mood?.isNotEmpty == true) ...[
                    const SizedBox(width: 16),
                    Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        const Icon(
                          Icons.mood,
                          size: 14,
                          color: Colors.white54,
                        ),
                        const SizedBox(width: 4),
                        Text(
                          dream.mood ?? '',
                          style: const TextStyle(
                            fontSize: 12,
                            color: Colors.white54,
                          ),
                        ),
                      ],
                    ),
                  ],
                ],
              ),
              
              // Tags
              if (dream.tags.isNotEmpty) ...[
                const SizedBox(height: 8),
                Wrap(
                  spacing: 6,
                  runSpacing: 4,
                  children: dream.tags.take(5).map((tag) {
                    return Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 8,
                        vertical: 2,
                      ),
                      decoration: BoxDecoration(
                        color: const Color(0xFF8B7FDF).withAlpha(26),
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(
                          color: const Color(0xFF8B7FDF).withAlpha(77),
                        ),
                      ),
                      child: Text(
                        '#$tag',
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
        ),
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
    } else if (now.difference(date).inDays < 7) {
      const days = ['Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt', 'Paz'];
      return days[date.weekday - 1];
    } else {
      return '${date.day}/${date.month}/${date.year}';
    }
  }

  void _navigateToCreateDream() async {
    final result = await Navigator.push(
      context,
      MaterialPageRoute(
        builder: (context) => const CreateDreamScreen(),
      ),
    );

    if (result != null && mounted) {
      context.read<DreamProviderWithPagination>().refreshDreams();
    }
  }

  void _navigateToDreamDetail(Dream dream) {
    // TODO: Navigate to dream detail screen
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text('Rüya detayı: ${dream.title}'),
        duration: const Duration(seconds: 1),
      ),
    );
  }

  void _showSearchDialog() {
    // TODO: Implement search dialog
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Rüya Ara'),
        content: TextField(
          decoration: const InputDecoration(
            hintText: 'Arama terimi girin...',
            prefixIcon: Icon(Icons.search),
          ),
          onSubmitted: (query) {
            Navigator.pop(context);
            context.read<DreamProviderWithPagination>().loadDreams(search: query);
          },
        ),
      ),
    );
  }

  void _showFilterDialog() {
    // TODO: Implement filter dialog  
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(
        content: Text('Filtreler yakında eklenecek'),
        duration: Duration(seconds: 1),
      ),
    );
  }
}