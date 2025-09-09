import 'package:flutter/foundation.dart';
import 'package:mobile_flutter/domain/entities/dream.dart';
import 'package:mobile_flutter/providers/dream_provider_with_pagination.dart';

class MockDreamProviderWithPagination extends DreamProviderWithPagination {
  bool _testIsLoading = false;
  bool _testIsLoadingMore = false;
  bool _testHasMoreData = true;
  int _testCurrentPage = 1;
  
  @override
  bool get isLoading => _testIsLoading;
  
  @override
  bool get isLoadingMore => _testIsLoadingMore;
  
  @override
  bool get hasMoreData => _testHasMoreData;
  
  @override
  int get currentPage => _testCurrentPage;
  
  set isLoading(bool value) {
    _testIsLoading = value;
    notifyListeners();
  }
  
  set isLoadingMore(bool value) {
    _testIsLoadingMore = value;
    notifyListeners();
  }
  
  set hasMoreData(bool value) {
    _testHasMoreData = value;
    notifyListeners();
  }
  
  set currentPage(int value) {
    _testCurrentPage = value;
    notifyListeners();
  }
  
  @override
  Future<void> loadDreams({String? search, String? mood, List<String>? tags}) async {
    // Mock implementation - do nothing for tests
  }
  
  @override
  Future<void> loadMoreDreams() async {
    // Mock implementation - do nothing for tests
  }
  
  @override
  Future<void> refreshDreams() async {
    // Mock implementation - do nothing for tests
  }
}