import 'package:flutter_test/flutter_test.dart';
import 'package:mobile_flutter/domain/usecases/dream/create_dream_usecase.dart';
import 'package:mobile_flutter/domain/repositories/dream_repository.dart';
import 'package:mobile_flutter/domain/entities/dream.dart';

class MockDreamRepository implements DreamRepository {
  @override
  Future<Dream> createDream(Dream dream) async {
    return dream.copyWith(
      id: 1,
      createdAt: DateTime.now(),
      updatedAt: DateTime.now(),
    );
  }

  @override
  Future<Dream> updateDream(Dream dream) async {
    throw UnimplementedError();
  }

  @override
  Future<void> deleteDream(int id) async {
    throw UnimplementedError();
  }

  @override
  Future<Dream?> getDreamById(int id) async {
    throw UnimplementedError();
  }

  @override
  Future<List<Dream>> getAllDreams() async {
    throw UnimplementedError();
  }

  @override
  Future<List<Dream>> getDreamsByDateRange(DateTime start, DateTime end) async {
    throw UnimplementedError();
  }

  @override
  Future<List<Dream>> getDreamsByTag(String tag) async {
    throw UnimplementedError();
  }

  @override
  Future<List<Dream>> searchDreams(String query) async {
    throw UnimplementedError();
  }

  @override
  Future<List<String>> getAllTags() async {
    throw UnimplementedError();
  }

  @override
  Future<Map<String, dynamic>> getDreamStatistics() async {
    throw UnimplementedError();
  }
}

void main() {
  late CreateDreamUseCase createDreamUseCase;
  late MockDreamRepository mockRepository;

  setUp(() {
    mockRepository = MockDreamRepository();
    createDreamUseCase = CreateDreamUseCase(mockRepository);
  });

  group('CreateDreamUseCase', () {
    test('should create dream with valid data', () async {
      // Arrange
      final title = 'Test Dream';
      final content = 'This is a test dream content with sufficient length';
      final date = DateTime.now();
      final mood = 'Happy';
      final tags = ['test', 'dream'];

      // Act
      final result = await createDreamUseCase.execute(
        title: title,
        content: content,
        date: date,
        mood: mood,
        tags: tags,
      );

      // Assert
      expect(result, isNotNull);
      expect(result.title, equals(title));
      expect(result.content, equals(content));
      expect(result.mood, equals(mood));
      expect(result.tags, equals(tags));
    });

    test('should throw exception when title is empty', () async {
      // Arrange
      final content = 'This is a test dream content';
      final date = DateTime.now();
      final mood = 'Happy';

      // Act & Assert
      expect(
        () async => await createDreamUseCase.execute(
          title: '',
          content: content,
          date: date,
          mood: mood,
        ),
        throwsException,
      );
    });

    test('should throw exception when content is empty', () async {
      // Arrange
      final title = 'Test Dream';
      final date = DateTime.now();
      final mood = 'Happy';

      // Act & Assert
      expect(
        () async => await createDreamUseCase.execute(
          title: title,
          content: '',
          date: date,
          mood: mood,
        ),
        throwsException,
      );
    });

    test('should throw exception when content is too short', () async {
      // Arrange
      final title = 'Test Dream';
      final content = 'Too short';
      final date = DateTime.now();
      final mood = 'Happy';

      // Act & Assert
      expect(
        () async => await createDreamUseCase.execute(
          title: title,
          content: content,
          date: date,
          mood: mood,
        ),
        throwsException,
      );
    });

    test('should set default values for optional parameters', () async {
      // Arrange
      final title = 'Test Dream';
      final content = 'This is a test dream content with sufficient length';
      final date = DateTime.now();
      final mood = 'Happy';

      // Act
      final result = await createDreamUseCase.execute(
        title: title,
        content: content,
        date: date,
        mood: mood,
      );

      // Assert
      expect(result.clarity, equals(5)); // Default clarity
      expect(result.isLucid, equals(false));
      expect(result.isRecurring, equals(false));
      expect(result.isNightmare, equals(false));
      expect(result.tags, isEmpty);
    });

    test('should validate clarity range', () async {
      // Test invalid clarity values
      final invalidClarityValues = [-1, 0, 11, 100];
      
      for (final clarity in invalidClarityValues) {
        expect(
          () async => await createDreamUseCase.execute(
            title: 'Test Dream',
            content: 'This is a test dream content with sufficient length',
            date: DateTime.now(),
            mood: 'Happy',
            clarity: clarity,
          ),
          throwsException,
        );
      }

      // Test valid clarity values
      final validClarityValues = [1, 5, 10];
      
      for (final clarity in validClarityValues) {
        final result = await createDreamUseCase.execute(
          title: 'Test Dream',
          content: 'This is a test dream content with sufficient length',
          date: DateTime.now(),
          mood: 'Happy',
          clarity: clarity,
        );
        expect(result.clarity, equals(clarity));
      }
    });
  });
}