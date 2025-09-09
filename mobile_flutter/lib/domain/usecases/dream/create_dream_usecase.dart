import '../../entities/dream.dart';
import '../../repositories/dream_repository.dart';

class CreateDreamUseCase {
  final DreamRepository _repository;

  CreateDreamUseCase(this._repository);

  Future<Dream> execute({
    required String title,
    required String content,
    required DateTime date,
    required String mood,
    List<String>? tags,
    int? clarity,
    bool? isLucid,
    bool? isRecurring,
    bool? isNightmare,
  }) async {
    // Business logic validations
    if (title.isEmpty) {
      throw Exception('Dream title is required');
    }

    if (content.isEmpty) {
      throw Exception('Dream content is required');
    }

    if (content.length < 10) {
      throw Exception('Dream description must be at least 10 characters');
    }

    if (clarity != null && (clarity < 1 || clarity > 10)) {
      throw Exception('Clarity must be between 1 and 10');
    }

    // Create dream entity
    final dream = Dream(
      id: 0, // Will be assigned by backend
      userId: 0, // Will be set by backend based on auth
      title: title,
      content: content,
      mood: mood,
      tags: tags ?? [],
      images: [], // Empty images array
      isPublic: false, // Default to private
      dreamDate: date,
      clarity: clarity ?? 5,
      isLucid: isLucid ?? false,
      isRecurring: isRecurring ?? false,
      isNightmare: isNightmare ?? false,
      createdAt: DateTime.now(),
      updatedAt: DateTime.now(),
      user: null, // No user object for creation
    );

    try {
      return await _repository.createDream(dream);
    } catch (e) {
      throw Exception('Failed to create dream: $e');
    }
  }
}