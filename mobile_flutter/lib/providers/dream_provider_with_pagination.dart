import '../data/datasources/dream_service.dart';
import 'dream_provider.dart';

class DreamProviderWithPagination extends DreamProvider {
  // Pagination specific state
  int _currentPage = 1;
  bool _hasMoreData = true;
  bool _isLoadingMore = false;
  static const int _pageSize = 20;
  
  // Search/Filter State
  String? _searchQuery;
  
  // Additional getters for pagination
  bool get isLoadingMore => _isLoadingMore;
  bool get hasMoreData => _hasMoreData;
  int get currentPage => _currentPage;
  
  // Override loadDreams to add pagination support
  @override
  Future<void> loadDreams({
    int? page,
    int? limit,
    String? search,
  }) async {
    try {
      setLoading(true);
      clearError();
      
      // Reset pagination
      _currentPage = 1;
      _hasMoreData = true;
      _searchQuery = search;
      
      final dreamService = DreamService();
      final fetchedDreams = await dreamService.getDreams(
        page: _currentPage,
        limit: _pageSize,
        search: search,
      );
      
      dreams.clear();
      dreams.addAll(fetchedDreams);
      
      // Check if there's more data
      _hasMoreData = fetchedDreams.length >= _pageSize;
      
      notifyListeners();
    } catch (e) {
      setError(e.toString());
    } finally {
      setLoading(false);
    }
  }
  
  // Load more (pagination)
  Future<void> loadMoreDreams() async {
    // Prevent multiple simultaneous loads
    if (_isLoadingMore || !_hasMoreData) return;
    
    try {
      _isLoadingMore = true;
      notifyListeners();
      
      _currentPage++;
      
      final dreamService = DreamService();
      final newDreams = await dreamService.getDreams(
        page: _currentPage,
        limit: _pageSize,
        search: _searchQuery,
      );
      
      if (newDreams.isEmpty || newDreams.length < _pageSize) {
        _hasMoreData = false;
      }
      
      dreams.addAll(newDreams);
      notifyListeners();
    } catch (e) {
      _currentPage--; // Revert page on error
      setError(e.toString());
    } finally {
      _isLoadingMore = false;
      notifyListeners();
    }
  }
  
  // Refresh all data
  Future<void> refreshDreams() async {
    await loadDreams(
      search: _searchQuery,
    );
  }
  
  // Load single dream is inherited from parent class
  
  // Create new dream is inherited from parent class
  
  // Update dream is inherited from parent class
  
  // Delete dream is inherited from parent class
  
  // Analyze dream is inherited from parent class
  
  // All helper methods are inherited from parent class
}