import '../entities/dream.dart';

abstract class DreamRepository {
  Future<List<Dream>> getAllDreams();
  Future<Dream?> getDreamById(int id);
  Future<Dream> createDream(Dream dream);
  Future<Dream> updateDream(Dream dream);
  Future<void> deleteDream(int id);
  Future<List<Dream>> searchDreams(String query);
  Future<List<Dream>> getDreamsByDateRange(DateTime start, DateTime end);
  Future<List<Dream>> getDreamsByTag(String tag);
  Future<List<String>> getAllTags();
  Future<Map<String, dynamic>> getDreamStatistics();
}