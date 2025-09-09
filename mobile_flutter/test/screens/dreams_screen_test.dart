import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:mobile_flutter/features/dreams/presentation/screens/dreams_screen_with_pagination.dart';
import 'package:mobile_flutter/providers/dream_provider_with_pagination.dart';
import 'package:mobile_flutter/domain/entities/dream.dart';
import '../providers/mock_dream_provider.dart';
import '../test_helper.dart';

void main() {
  setupTestEnvironment();
  
  group('DreamsScreenWithPagination Widget Tests', () {
    late MockDreamProviderWithPagination mockProvider;

    setUp(() {
      mockProvider = MockDreamProviderWithPagination();
    });

    Widget createTestWidget() {
      return MaterialApp(
        home: ChangeNotifierProvider<DreamProviderWithPagination>.value(
          value: mockProvider,
          child: const DreamsScreenWithPagination(),
        ),
      );
    }

    testWidgets('Should show loading indicator on initial load', (tester) async {
      // Arrange
      mockProvider.isLoading = true;

      // Act
      await tester.pumpWidget(createTestWidget());

      // Assert
      expect(find.byType(CircularProgressIndicator), findsOneWidget);
      expect(find.text('Rüyalar yükleniyor...'), findsOneWidget);
    });

    testWidgets('Should show empty state when no dreams', (tester) async {
      // Arrange
      mockProvider.isLoading = false;
      // dreams list is empty by default

      // Act
      await tester.pumpWidget(createTestWidget());
      await tester.pump();

      // Assert
      expect(find.text('Henüz rüya eklenmemiş'), findsOneWidget);
      expect(find.text('İlk rüyanızı ekleyerek başlayın'), findsOneWidget);
      expect(find.widgetWithText(ElevatedButton, 'Rüya Ekle'), findsOneWidget);
    });

    testWidgets('Should display dream cards when dreams exist', (tester) async {
      // Arrange
      final testDreams = [
        Dream(
          id: 1,
          userId: 1,
          title: 'Test Dream 1',
          content: 'This is a test dream content',
          dreamDate: DateTime.now(),
          tags: ['test', 'dream'],
          images: [],
          isPublic: false,
          mood: 'Happy',
          clarity: 5,
          isLucid: true,
          isNightmare: false,
          isRecurring: false,
          createdAt: DateTime.now(),
          updatedAt: DateTime.now(),
        ),
        Dream(
          id: 2,
          userId: 1,
          title: 'Test Dream 2',
          content: 'Another test dream',
          dreamDate: DateTime.now().subtract(const Duration(days: 1)),
          tags: ['nightmare'],
          images: [],
          isPublic: false,
          mood: 'Scared',
          clarity: 5,
          isLucid: false,
          isNightmare: true,
          isRecurring: false,
          createdAt: DateTime.now(),
          updatedAt: DateTime.now(),
        ),
      ];

      // Manually set dreams
      mockProvider.dreams.addAll(testDreams);

      // Act
      await tester.pumpWidget(createTestWidget());
      await tester.pump();

      // Assert
      expect(find.text('Test Dream 1'), findsOneWidget);
      expect(find.text('Test Dream 2'), findsOneWidget);
      expect(find.byIcon(Icons.visibility), findsOneWidget); // Lucid icon
      expect(find.byIcon(Icons.warning), findsOneWidget); // Nightmare icon
    });

    testWidgets('Should show loading more indicator when loading next page', (tester) async {
      // Arrange
      final testDreams = List.generate(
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

      mockProvider.dreams.addAll(testDreams);
      mockProvider.isLoadingMore = true;

      // Act
      await tester.pumpWidget(createTestWidget());
      await tester.pump();

      // Scroll to bottom to see loading indicator
      await tester.drag(find.byType(CustomScrollView), const Offset(0, -500));
      await tester.pump();

      // Assert
      expect(find.byType(CircularProgressIndicator), findsWidgets);
    });

    testWidgets('Should show end of list message when no more data', (tester) async {
      // Arrange
      final testDreams = List.generate(
        10,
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

      mockProvider.dreams.addAll(testDreams);
      mockProvider.hasMoreData = false;

      // Act
      await tester.pumpWidget(createTestWidget());
      await tester.pump();

      // Scroll to bottom
      await tester.drag(find.byType(CustomScrollView), const Offset(0, -1000));
      await tester.pump();

      // Assert
      expect(find.text('Tüm rüyalar yüklendi'), findsOneWidget);
      expect(find.byIcon(Icons.check_circle_outline), findsOneWidget);
    });

    testWidgets('Should show page number when on page > 1', (tester) async {
      // Arrange
      final testDreams = List.generate(25, (index) => _createMockDream(index));
      mockProvider.dreams.addAll(testDreams);
      mockProvider.currentPage = 2;

      // Act
      await tester.pumpWidget(createTestWidget());
      await tester.pump();

      // Assert
      expect(find.text('25 rüya'), findsOneWidget);
      expect(find.text('Sayfa 2'), findsOneWidget);
    });

    testWidgets('Should trigger refresh on pull down', (tester) async {
      // Arrange
      final testDreams = List.generate(5, (index) => _createMockDream(index));
      mockProvider.dreams.addAll(testDreams);

      // Act
      await tester.pumpWidget(createTestWidget());
      await tester.pump();

      // Pull to refresh
      await tester.drag(find.byType(CustomScrollView), const Offset(0, 300));
      await tester.pump();

      // Assert
      expect(find.byType(RefreshIndicator), findsOneWidget);
    });

    testWidgets('Should format dates correctly', (tester) async {
      // Arrange
      final today = DateTime.now();
      final yesterday = today.subtract(const Duration(days: 1));
      final lastWeek = today.subtract(const Duration(days: 10));

      final testDreams = [
        Dream(
          id: 1,
          title: 'Today Dream',
          content: 'Dream from today',
          dreamDate: today,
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
        Dream(
          id: 2,
          title: 'Yesterday Dream',
          content: 'Dream from yesterday',
          dreamDate: yesterday,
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
        Dream(
          id: 3,
          title: 'Old Dream',
          content: 'Dream from last week',
          dreamDate: lastWeek,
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
      ];

      mockProvider.dreams.addAll(testDreams);

      // Act
      await tester.pumpWidget(createTestWidget());
      await tester.pump();

      // Assert
      expect(find.text('Bugün'), findsOneWidget);
      expect(find.text('Dün'), findsOneWidget);
      // The exact date format for older dates
      expect(find.textContaining('${lastWeek.day}/${lastWeek.month}/${lastWeek.year}'), findsOneWidget);
    });

    testWidgets('Should show FAB with correct text', (tester) async {
      // Act
      await tester.pumpWidget(createTestWidget());
      await tester.pump();

      // Assert
      expect(find.byType(FloatingActionButton), findsOneWidget);
      expect(find.text('Yeni Rüya'), findsOneWidget);
      expect(find.byIcon(Icons.add), findsNWidgets(2)); // FAB icon + empty state button
    });

    testWidgets('Should display tags with hashtag format', (tester) async {
      // Arrange
      final dreamWithTags = Dream(
        id: 1,
        userId: 1,
        title: 'Tagged Dream',
        content: 'A dream with tags',
        dreamDate: DateTime.now(),
        tags: ['lucid', 'flying', 'ocean'],
        images: [],
        isPublic: false,
        clarity: 5,
        isLucid: false,
        isNightmare: false,
        isRecurring: false,
        createdAt: DateTime.now(),
        updatedAt: DateTime.now(),
      );

      mockProvider.dreams.add(dreamWithTags);

      // Act
      await tester.pumpWidget(createTestWidget());
      await tester.pump();

      // Assert
      expect(find.text('#lucid'), findsOneWidget);
      expect(find.text('#flying'), findsOneWidget);
      expect(find.text('#ocean'), findsOneWidget);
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
    tags: ['tag$id'],
    images: [],
    isPublic: false,
    mood: 'Happy',
    clarity: 5,
    isLucid: false,
    isNightmare: false,
    isRecurring: false,
    createdAt: DateTime.now(),
    updatedAt: DateTime.now(),
  );
}