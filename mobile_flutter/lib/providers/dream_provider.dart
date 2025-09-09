import 'package:flutter/foundation.dart';
import '../domain/entities/dream.dart';
import '../data/datasources/dream_service.dart';

class DreamProvider extends ChangeNotifier {
  final DreamService _dreamService = DreamService();
  
  // State
  List<Dream> _dreams = [];
  Dream? _selectedDream;
  bool _isLoading = false;
  String? _errorMessage;
  Map<String, dynamic>? _currentAnalysis;
  
  // Getters
  List<Dream> get dreams => _dreams;
  Dream? get selectedDream => _selectedDream;
  bool get isLoading => _isLoading;
  String? get errorMessage => _errorMessage;
  Map<String, dynamic>? get currentAnalysis => _currentAnalysis;
  
  // Load all dreams
  Future<void> loadDreams({
    int? page,
    int? limit,
    String? search,
  }) async {
    try {
      _setLoading(true);
      _clearError();
      
      final dreams = await _dreamService.getDreams(
        page: page,
        limit: limit,
        search: search,
      );
      
      _dreams = dreams;
      notifyListeners();
    } catch (e) {
      _setError(e.toString());
    } finally {
      _setLoading(false);
    }
  }
  
  // Load single dream
  Future<void> loadDream(int id) async {
    try {
      _setLoading(true);
      _clearError();
      
      final dream = await _dreamService.getDream(id);
      _selectedDream = dream;
      
      // Update in list if exists
      final index = _dreams.indexWhere((d) => d.id == id);
      if (index != -1) {
        _dreams[index] = dream;
      }
      
      notifyListeners();
    } catch (e) {
      _setError(e.toString());
    } finally {
      _setLoading(false);
    }
  }
  
  // Create new dream
  Future<Dream?> createDream({
    required String title,
    required String content,
    String? mood,
    List<String>? tags,
    bool isPublic = false,
    DateTime? dreamDate,
  }) async {
    try {
      _setLoading(true);
      _clearError();
      
      final dream = await _dreamService.createDream(
        title: title,
        content: content,
        mood: mood,
        tags: tags,
        isPublic: isPublic,
        dreamDate: dreamDate,
      );
      
      // Add to beginning of list
      _dreams.insert(0, dream);
      _selectedDream = dream;
      notifyListeners();
      
      return dream;
    } catch (e) {
      _setError(e.toString());
      return null;
    } finally {
      _setLoading(false);
    }
  }
  
  // Update dream
  Future<bool> updateDream({
    required int id,
    String? title,
    String? content,
    String? mood,
    List<String>? tags,
    bool? isPublic,
    DateTime? dreamDate,
  }) async {
    try {
      _setLoading(true);
      _clearError();
      
      final dream = await _dreamService.updateDream(
        id: id,
        title: title,
        content: content,
        mood: mood,
        tags: tags,
        isPublic: isPublic,
        dreamDate: dreamDate,
      );
      
      // Update in list
      final index = _dreams.indexWhere((d) => d.id == id);
      if (index != -1) {
        _dreams[index] = dream;
      }
      
      if (_selectedDream?.id == id) {
        _selectedDream = dream;
      }
      
      notifyListeners();
      return true;
    } catch (e) {
      _setError(e.toString());
      return false;
    } finally {
      _setLoading(false);
    }
  }
  
  // Delete dream
  Future<bool> deleteDream(int id) async {
    try {
      _setLoading(true);
      _clearError();
      
      final success = await _dreamService.deleteDream(id);
      
      if (success) {
        _dreams.removeWhere((d) => d.id == id);
        if (_selectedDream?.id == id) {
          _selectedDream = null;
        }
        notifyListeners();
      }
      
      return success;
    } catch (e) {
      _setError(e.toString());
      return false;
    } finally {
      _setLoading(false);
    }
  }
  
  // Analyze dream
  Future<bool> analyzeDream(int id) async {
    try {
      _setLoading(true);
      _clearError();
      _currentAnalysis = null;
      
      final analysis = await _dreamService.analyzeDream(id);
      _currentAnalysis = analysis;
      notifyListeners();
      
      return true;
    } catch (e) {
      _setError(e.toString());
      return false;
    } finally {
      _setLoading(false);
    }
  }
  
  // Get dream analysis
  Future<void> loadDreamAnalysis(int id) async {
    try {
      _setLoading(true);
      _clearError();
      
      final analysis = await _dreamService.getDreamAnalysis(id);
      _currentAnalysis = analysis;
      notifyListeners();
    } catch (e) {
      _setError(e.toString());
    } finally {
      _setLoading(false);
    }
  }
  
  // Clear selected dream
  void clearSelectedDream() {
    _selectedDream = null;
    _currentAnalysis = null;
    notifyListeners();
  }
  
  // Clear all dreams
  void clearDreams() {
    _dreams = [];
    _selectedDream = null;
    _currentAnalysis = null;
    _errorMessage = null;
    notifyListeners();
  }
  
  // Clear error
  void clearError() {
    _clearError();
  }
  
  // Protected methods (for subclasses)
  @protected
  void setLoading(bool loading) {
    _isLoading = loading;
    notifyListeners();
  }
  
  @protected
  void setError(String message) {
    _errorMessage = message;
    notifyListeners();
  }
  
  // Private methods for internal use
  void _setLoading(bool loading) => setLoading(loading);
  void _setError(String message) => setError(message);
  void _clearError() => clearError();
}