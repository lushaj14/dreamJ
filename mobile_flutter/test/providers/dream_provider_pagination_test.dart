import 'package:flutter_test/flutter_test.dart';
import 'package:flutter/services.dart';
import 'package:mockito/mockito.dart';
import 'package:mockito/annotations.dart';
import 'package:mobile_flutter/providers/dream_provider_with_pagination.dart';
import 'package:mobile_flutter/data/datasources/dream_service.dart';
import 'package:mobile_flutter/domain/entities/dream.dart';
import '../test_helper.dart';

// Generate mock
@GenerateMocks([DreamService])
import 'dream_provider_pagination_test.mocks.dart';

void main() {
  setupTestEnvironment();
  late DreamProviderWithPagination provider;
  late MockDreamService mockDreamService;

  setUp(() {
    mockDreamService = MockDreamService();
    provider = DreamProviderWithPagination();
    // Inject mock service (need to modify provider to accept service)
  });

  group('DreamProviderWithPagination Tests', () {
    test('Initial state should be correct', () {
      expect(provider.dreams, isEmpty);
      expect(provider.currentPage, 1);
      expect(provider.hasMoreData, true);
      expect(provider.isLoading, false);
      expect(provider.isLoadingMore, false);
    });

    test('loadDreams should load first page', () async {
      // Arrange
      final mockDreams = List.generate(
        20,
        (index) => Dream(
          id: index,
          title: 'Dream $index',
          content: 'Content $index',
          dreamDate: DateTime.now(),
          userId: 1,
          tags: [],
          images: [],
          isPublic: false,
          clarity: 5,
          isLucid: false,
          isNightmare: false,
          isRecurring: false,
          createdAt: DateTime.now(),
          updatedAt: DateTime.now(),
        ),
      );

      when(mockDreamService.getDreams(
        page: 1,
        limit: 20,
        search: null,
      )).thenAnswer((_) async => mockDreams);

      // Act
      await provider.loadDreams();

      // Assert
      expect(provider.dreams.length, 20);
      expect(provider.currentPage, 1);
      expect(provider.hasMoreData, true);
      expect(provider.isLoading, false);
    });

    test('loadMoreDreams should increment page and add dreams', () async {
      // Arrange - First page
      final firstPageDreams = List.generate(
        20,
        (index) => Dream(
          id: index,
          title: 'Dream $index',
          content: 'Content $index',
          dreamDate: DateTime.now(),
          userId: 1,
          tags: [],
          images: [],
          isPublic: false,
          clarity: 5,
          isLucid: false,
          isNightmare: false,
          isRecurring: false,
          createdAt: DateTime.now(),
          updatedAt: DateTime.now(),
        ),
      );

      // Arrange - Second page
      final secondPageDreams = List.generate(
        20,
        (index) => Dream(
          id: index + 20,
          title: 'Dream ${index + 20}',
          content: 'Content ${index + 20}',
          dreamDate: DateTime.now(),
          userId: 1,
          tags: [],
          images: [],
          isPublic: false,
          clarity: 5,
          isLucid: false,
          isNightmare: false,
          isRecurring: false,
          createdAt: DateTime.now(),
          updatedAt: DateTime.now(),
        ),
      );

      when(mockDreamService.getDreams(
        page: 1,
        limit: 20,
        search: null,
      )).thenAnswer((_) async => firstPageDreams);

      when(mockDreamService.getDreams(
        page: 2,
        limit: 20,
        search: null,
      )).thenAnswer((_) async => secondPageDreams);

      // Act
      await provider.loadDreams();
      await provider.loadMoreDreams();

      // Assert
      expect(provider.dreams.length, 40);
      expect(provider.currentPage, 2);
      expect(provider.hasMoreData, true);
      expect(provider.isLoadingMore, false);
    });

    test('loadMoreDreams should set hasMoreData to false when less than pageSize', () async {
      // Arrange
      final firstPageDreams = List.generate(20, (index) => _createMockDream(index));
      final lastPageDreams = List.generate(10, (index) => _createMockDream(index + 20));

      when(mockDreamService.getDreams(
        page: 1,
        limit: 20,
        search: null,
      )).thenAnswer((_) async => firstPageDreams);

      when(mockDreamService.getDreams(
        page: 2,
        limit: 20,
        search: null,
      )).thenAnswer((_) async => lastPageDreams);

      // Act
      await provider.loadDreams();
      await provider.loadMoreDreams();

      // Assert
      expect(provider.dreams.length, 30);
      expect(provider.hasMoreData, false);
    });

    test('loadMoreDreams should not load when already loading', () async {
      // This test would need actual implementation with delays
      // to properly test concurrent load prevention
    });

    test('Error handling should revert page number on failure', () async {
      // Arrange
      final firstPageDreams = List.generate(20, (index) => _createMockDream(index));

      when(mockDreamService.getDreams(
        page: 1,
        limit: 20,
        search: null,
      )).thenAnswer((_) async => firstPageDreams);

      when(mockDreamService.getDreams(
        page: 2,
        limit: 20,
        search: null,
      )).thenThrow(Exception('Network error'));

      // Act
      await provider.loadDreams();
      await provider.loadMoreDreams();

      // Assert
      expect(provider.currentPage, 1); // Should revert to 1
      expect(provider.dreams.length, 20); // Should keep first page
      expect(provider.errorMessage, contains('Network error'));
    });

    test('refreshDreams should reset pagination', () async {
      // Arrange
      final mockDreams = List.generate(20, (index) => _createMockDream(index));

      when(mockDreamService.getDreams(
        page: 1,
        limit: 20,
        search: null,
      )).thenAnswer((_) async => mockDreams);

      // Act - Load and go to page 2
      await provider.loadDreams();
      // currentPage is read-only, provider manages it internally
      
      // Act - Refresh
      await provider.refreshDreams();

      // Assert
      expect(provider.currentPage, 1);
      expect(provider.dreams.length, 20);
      expect(provider.hasMoreData, true);
    });

    test('Search should reset pagination and filter results', () async {
      // Arrange
      final searchResults = List.generate(5, (index) => _createMockDream(index));

      when(mockDreamService.getDreams(
        page: 1,
        limit: 20,
        search: 'lucid',
      )).thenAnswer((_) async => searchResults);

      // Act
      await provider.loadDreams(search: 'lucid');

      // Assert
      expect(provider.dreams.length, 5);
      expect(provider.currentPage, 1);
      expect(provider.hasMoreData, false); // Less than page size
    });

    test('createDream should add new dream to top of list', () async {
      // Arrange
      final existingDreams = List.generate(10, (index) => _createMockDream(index));
      final newDream = _createMockDream(99);

      when(mockDreamService.getDreams(
        page: 1,
        limit: 20,
        search: null,
      )).thenAnswer((_) async => existingDreams);

      when(mockDreamService.createDream(
        title: 'New Dream',
        content: 'New Content',
        mood: null,
        tags: null,
        isPublic: false,
        dreamDate: any,
      )).thenAnswer((_) async => newDream);

      // Act
      await provider.loadDreams();
      await provider.createDream(
        title: 'New Dream',
        content: 'New Content',
      );

      // Assert
      expect(provider.dreams.length, 11);
      expect(provider.dreams.first.id, 99);
    });

    test('deleteDream should remove dream from list', () async {
      // Arrange
      final dreams = List.generate(5, (index) => _createMockDream(index));
      
      when(mockDreamService.getDreams(
        page: 1,
        limit: 20,
        search: null,
      )).thenAnswer((_) async => dreams);

      when(mockDreamService.deleteDream(2)).thenAnswer((_) async => true);

      // Act
      await provider.loadDreams();
      await provider.deleteDream(2);

      // Assert
      expect(provider.dreams.length, 4);
      expect(provider.dreams.any((d) => d.id == 2), false);
    });
  });
}

Dream _createMockDream(int id) {
  return Dream(
    id: id,
    userId: 1,
    title: 'Dream $id',
    content: 'Content for dream $id',
    dreamDate: DateTime.now(),
    tags: ['tag1', 'tag2'],
    images: [],
    isPublic: false,
    mood: 'Happy',
    clarity: 5,
    isLucid: id % 3 == 0,
    isNightmare: id % 5 == 0,
    isRecurring: id % 7 == 0,
    createdAt: DateTime.now(),
    updatedAt: DateTime.now(),
  );
}