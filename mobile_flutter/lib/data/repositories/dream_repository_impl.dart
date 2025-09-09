import '../../domain/entities/dream.dart';
import '../../domain/repositories/dream_repository.dart';
import '../datasources/dream_service.dart';
import '../datasources/auth_service.dart';

class DreamRepositoryImpl implements DreamRepository {
  final DreamService _dreamService;

  DreamRepositoryImpl(this._dreamService);

  @override
  Future<Dream> createDream(Dream dream) async {
    try {
      return await _dreamService.createDream(
        title: dream.title,
        content: dream.content,
        mood: dream.mood,
        tags: dream.tags,
        isPublic: dream.isPublic,
        dreamDate: dream.dreamDate,
      );
    } catch (e) {
      throw Exception('Failed to create dream: $e');
    }
  }

  @override
  Future<Dream> updateDream(Dream dream) async {
    try {
      return await _dreamService.updateDream(
        id: dream.id,
        title: dream.title,
        content: dream.content,
        mood: dream.mood,
        tags: dream.tags,
        isPublic: dream.isPublic,
        dreamDate: dream.dreamDate,
      );
    } catch (e) {
      throw Exception('Failed to update dream: $e');
    }
  }

  @override
  Future<void> deleteDream(int id) async {
    try {
      await _dreamService.deleteDream(id);
    } catch (e) {
      throw Exception('Failed to delete dream: $e');
    }
  }

  @override
  Future<Dream?> getDreamById(int id) async {
    try {
      return await _dreamService.getDream(id);
    } catch (e) {
      if (e is ApiException && e.statusCode == 404) {
        return null;
      }
      throw Exception('Failed to get dream: $e');
    }
  }

  @override
  Future<List<Dream>> getAllDreams() async {
    try {
      return await _dreamService.getDreams();
    } catch (e) {
      throw Exception('Failed to get dreams: $e');
    }
  }

  @override
  Future<List<Dream>> getDreamsByDateRange(DateTime start, DateTime end) async {
    try {
      // For now, get all dreams and filter by date
      // TODO: Implement proper API endpoint for date range filtering
      final dreams = await _dreamService.getDreams();
      return dreams.where((dream) => 
        dream.dreamDate.isAfter(start) && dream.dreamDate.isBefore(end)
      ).toList();
    } catch (e) {
      throw Exception('Failed to get dreams by date range: $e');
    }
  }

  @override
  Future<List<Dream>> getDreamsByTag(String tag) async {
    try {
      // For now, get all dreams and filter by tag
      // TODO: Implement proper API endpoint for tag filtering
      final dreams = await _dreamService.getDreams();
      return dreams.where((dream) => 
        dream.tags.contains(tag)
      ).toList();
    } catch (e) {
      throw Exception('Failed to get dreams by tag: $e');
    }
  }

  @override
  Future<List<Dream>> searchDreams(String query) async {
    try {
      return await _dreamService.getDreams(search: query);
    } catch (e) {
      throw Exception('Failed to search dreams: $e');
    }
  }

  @override
  Future<List<String>> getAllTags() async {
    try {
      // TODO: Implement proper API call
      return ['lucid', 'nightmare', 'recurring', 'vivid', 'peaceful'];
    } catch (e) {
      throw Exception('Failed to get tags: $e');
    }
  }

  @override
  Future<Map<String, dynamic>> getDreamStatistics() async {
    try {
      // TODO: Implement proper API call
      return {
        'total': 0,
        'lucid': 0,
        'nightmare': 0,
        'recurring': 0,
        'average_clarity': 0.0,
      };
    } catch (e) {
      throw Exception('Failed to get statistics: $e');
    }
  }
}