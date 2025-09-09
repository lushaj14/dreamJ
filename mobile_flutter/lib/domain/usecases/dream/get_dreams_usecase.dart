import '../../entities/dream.dart';
import '../../repositories/dream_repository.dart';

class GetDreamsUseCase {
  final DreamRepository _repository;

  GetDreamsUseCase(this._repository);

  Future<List<Dream>> execute({
    String? searchQuery,
    DateTime? startDate,
    DateTime? endDate,
    String? tag,
    bool? onlyLucid,
    bool? onlyNightmares,
    bool? onlyRecurring,
  }) async {
    try {
      // If search query is provided
      if (searchQuery != null && searchQuery.isNotEmpty) {
        return await _repository.searchDreams(searchQuery);
      }

      // If date range is provided
      if (startDate != null && endDate != null) {
        if (startDate.isAfter(endDate)) {
          throw Exception('Start date must be before end date');
        }
        return await _repository.getDreamsByDateRange(startDate, endDate);
      }

      // If tag filter is provided
      if (tag != null && tag.isNotEmpty) {
        return await _repository.getDreamsByTag(tag);
      }

      // Get all dreams and apply local filters if needed
      List<Dream> dreams = await _repository.getAllDreams();

      // Apply filters
      if (onlyLucid == true) {
        dreams = dreams.where((dream) => dream.isLucid).toList();
      }

      if (onlyNightmares == true) {
        dreams = dreams.where((dream) => dream.isNightmare).toList();
      }

      if (onlyRecurring == true) {
        dreams = dreams.where((dream) => dream.isRecurring).toList();
      }

      // Sort by date (most recent first)
      dreams.sort((a, b) => b.date.compareTo(a.date));

      return dreams;
    } catch (e) {
      throw Exception('Failed to get dreams: $e');
    }
  }
}