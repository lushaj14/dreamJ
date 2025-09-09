import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
// import 'package:integration_test/integration_test.dart';
import 'package:mobile_flutter/main.dart' as app;
import 'package:mobile_flutter/features/dreams/presentation/screens/dreams_screen_with_pagination.dart';
import 'package:mobile_flutter/screens/dreams/create_dream_screen.dart';

void main() {
  // IntegrationTestWidgetsFlutterBinding.ensureInitialized();

  group('Dream Flow Integration Tests', () {
    testWidgets('Complete dream flow: Create → List → Paginate → Delete', (tester) async {
      // Start the app
      app.main();
      await tester.pumpAndSettle();

      // Wait for initial load
      await tester.pump(const Duration(seconds: 2));

      // Navigate to login if needed
      final loginEmailField = find.byType(TextFormField).first;
      if (loginEmailField.evaluate().isNotEmpty) {
        // Login with test credentials
        await tester.enterText(loginEmailField, 'test@example.com');
        await tester.enterText(find.byType(TextFormField).last, 'password123');
        await tester.tap(find.text('Giriş Yap'));
        await tester.pumpAndSettle();
      }

      // Navigate to dreams screen
      final dreamsTab = find.byIcon(Icons.auto_stories);
      if (dreamsTab.evaluate().isNotEmpty) {
        await tester.tap(dreamsTab);
        await tester.pumpAndSettle();
      }

      // Test 1: Create a new dream
      await _testCreateDream(tester);

      // Test 2: Verify dream appears in list
      await _testDreamInList(tester);

      // Test 3: Test pagination
      await _testPagination(tester);

      // Test 4: Delete a dream
      await _testDeleteDream(tester);
    });

    testWidgets('Empty state to populated state flow', (tester) async {
      app.main();
      await tester.pumpAndSettle();

      // Navigate to dreams screen
      final dreamsTab = find.byIcon(Icons.auto_stories);
      if (dreamsTab.evaluate().isNotEmpty) {
        await tester.tap(dreamsTab);
        await tester.pumpAndSettle();
      }

      // Check empty state
      final emptyStateText = find.text('Henüz rüya eklenmemiş');
      if (emptyStateText.evaluate().isNotEmpty) {
        expect(emptyStateText, findsOneWidget);
        
        // Tap add button in empty state
        await tester.tap(find.widgetWithText(ElevatedButton, 'Rüya Ekle'));
        await tester.pumpAndSettle();

        // Fill and create dream
        await _fillDreamForm(tester, 'First Dream', 'My first dream content');
        await tester.tap(find.text('Kaydet'));
        await tester.pumpAndSettle();

        // Verify empty state is gone
        expect(find.text('Henüz rüya eklenmemiş'), findsNothing);
        expect(find.text('First Dream'), findsOneWidget);
      }
    });

    testWidgets('Search and filter dreams', (tester) async {
      app.main();
      await tester.pumpAndSettle();

      // Navigate to dreams screen
      final dreamsTab = find.byIcon(Icons.auto_stories);
      if (dreamsTab.evaluate().isNotEmpty) {
        await tester.tap(dreamsTab);
        await tester.pumpAndSettle();
      }

      // Create multiple dreams for searching
      for (int i = 0; i < 3; i++) {
        await tester.tap(find.byType(FloatingActionButton));
        await tester.pumpAndSettle();

        await _fillDreamForm(
          tester,
          i == 0 ? 'Lucid Dream' : 'Normal Dream $i',
          'Dream content $i',
        );

        // Add tags
        if (i == 0) {
          final tagField = find.byKey(const Key('tag_input'));
          if (tagField.evaluate().isNotEmpty) {
            await tester.enterText(tagField, 'lucid');
            await tester.testTextInput.receiveAction(TextInputAction.done);
          }
        }

        await tester.tap(find.text('Kaydet'));
        await tester.pumpAndSettle();
      }

      // Test search
      await tester.tap(find.byIcon(Icons.search));
      await tester.pumpAndSettle();

      final searchField = find.byType(TextField).last;
      await tester.enterText(searchField, 'Lucid');
      await tester.testTextInput.receiveAction(TextInputAction.done);
      await tester.pumpAndSettle();

      // Verify search results
      expect(find.text('Lucid Dream'), findsOneWidget);
      expect(find.text('Normal Dream 1'), findsNothing);
    });

    testWidgets('Pull to refresh functionality', (tester) async {
      app.main();
      await tester.pumpAndSettle();

      // Navigate to dreams screen
      final dreamsTab = find.byIcon(Icons.auto_stories);
      if (dreamsTab.evaluate().isNotEmpty) {
        await tester.tap(dreamsTab);
        await tester.pumpAndSettle();
      }

      // Pull to refresh
      await tester.drag(
        find.byType(CustomScrollView),
        const Offset(0, 300),
      );
      await tester.pump();

      // Check for refresh indicator
      expect(find.byType(RefreshIndicator), findsOneWidget);

      await tester.pumpAndSettle();
    });

    testWidgets('Dream detail navigation', (tester) async {
      app.main();
      await tester.pumpAndSettle();

      // Navigate to dreams screen
      final dreamsTab = find.byIcon(Icons.auto_stories);
      if (dreamsTab.evaluate().isNotEmpty) {
        await tester.tap(dreamsTab);
        await tester.pumpAndSettle();
      }

      // Create a dream first
      await tester.tap(find.byType(FloatingActionButton));
      await tester.pumpAndSettle();

      await _fillDreamForm(tester, 'Detail Test Dream', 'This is a detailed dream');
      await tester.tap(find.text('Kaydet'));
      await tester.pumpAndSettle();

      // Tap on dream card
      await tester.tap(find.text('Detail Test Dream'));
      await tester.pumpAndSettle();

      // Verify navigation or detail view
      // This depends on implementation - currently shows SnackBar
      expect(find.byType(SnackBar), findsOneWidget);
    });
  });

  group('Performance Tests', () {
    testWidgets('Load time for pagination', (tester) async {
      app.main();
      await tester.pumpAndSettle();

      final stopwatch = Stopwatch()..start();

      // Navigate to dreams screen
      final dreamsTab = find.byIcon(Icons.auto_stories);
      if (dreamsTab.evaluate().isNotEmpty) {
        await tester.tap(dreamsTab);
        await tester.pumpAndSettle();
      }

      stopwatch.stop();
      
      // Performance assertion - should load within 2 seconds
      expect(stopwatch.elapsedMilliseconds, lessThan(2000),
        reason: 'Dreams screen should load within 2 seconds');
    });

    testWidgets('Smooth scrolling with 50+ items', (tester) async {
      app.main();
      await tester.pumpAndSettle();

      // Navigate to dreams screen
      final dreamsTab = find.byIcon(Icons.auto_stories);
      if (dreamsTab.evaluate().isNotEmpty) {
        await tester.tap(dreamsTab);
        await tester.pumpAndSettle();
      }

      // Assuming we have many dreams loaded
      // Test smooth scrolling
      for (int i = 0; i < 5; i++) {
        await tester.drag(
          find.byType(CustomScrollView),
          const Offset(0, -300),
        );
        await tester.pump();
      }

      // Scroll back up
      for (int i = 0; i < 5; i++) {
        await tester.drag(
          find.byType(CustomScrollView),
          const Offset(0, 300),
        );
        await tester.pump();
      }

      // Test passes if no errors occur during scrolling
      expect(tester.takeException(), isNull);
    });
  });

  group('Error Handling Tests', () {
    testWidgets('Network error handling', (tester) async {
      app.main();
      await tester.pumpAndSettle();

      // Navigate to dreams screen
      final dreamsTab = find.byIcon(Icons.auto_stories);
      if (dreamsTab.evaluate().isNotEmpty) {
        await tester.tap(dreamsTab);
        await tester.pumpAndSettle();
      }

      // Simulate network error by turning off wifi/data
      // This would need actual network manipulation in real tests
      
      // Pull to refresh should show error
      await tester.drag(
        find.byType(CustomScrollView),
        const Offset(0, 300),
      );
      await tester.pump(const Duration(seconds: 3));

      // Check for error handling UI
      // Specific to implementation
    });

    testWidgets('Form validation errors', (tester) async {
      app.main();
      await tester.pumpAndSettle();

      // Navigate to create dream
      final dreamsTab = find.byIcon(Icons.auto_stories);
      if (dreamsTab.evaluate().isNotEmpty) {
        await tester.tap(dreamsTab);
        await tester.pumpAndSettle();
      }

      await tester.tap(find.byType(FloatingActionButton));
      await tester.pumpAndSettle();

      // Try to save without filling required fields
      await tester.tap(find.text('Kaydet'));
      await tester.pump();

      // Check for validation error messages
      expect(find.text('Başlık gerekli'), findsOneWidget);
      expect(find.text('İçerik gerekli'), findsOneWidget);
    });
  });
}

// Helper functions
Future<void> _testCreateDream(WidgetTester tester) async {
  // Tap FAB to create new dream
  await tester.tap(find.byType(FloatingActionButton));
  await tester.pumpAndSettle();

  // Fill the form
  await _fillDreamForm(tester, 'Test Dream', 'This is a test dream content');

  // Save the dream
  await tester.tap(find.text('Kaydet'));
  await tester.pumpAndSettle();

  // Verify we're back on dreams list
  expect(find.byType(DreamsScreenWithPagination), findsOneWidget);
}

Future<void> _testDreamInList(WidgetTester tester) async {
  // Check if the created dream appears in the list
  expect(find.text('Test Dream'), findsOneWidget);
  expect(find.textContaining('This is a test dream'), findsOneWidget);
}

Future<void> _testPagination(WidgetTester tester) async {
  // Scroll to bottom to trigger pagination
  final scrollable = find.byType(CustomScrollView);
  
  // Scroll down multiple times
  for (int i = 0; i < 10; i++) {
    await tester.drag(scrollable, const Offset(0, -500));
    await tester.pump();
  }

  // Check for loading indicator or end of list message
  final loadingIndicator = find.byType(CircularProgressIndicator);
  final endOfList = find.text('Tüm rüyalar yüklendi');
  
  expect(
    loadingIndicator.evaluate().isNotEmpty || endOfList.evaluate().isNotEmpty,
    true,
    reason: 'Should show either loading or end of list',
  );
}

Future<void> _testDeleteDream(WidgetTester tester) async {
  // Long press on a dream card to show delete option
  final dreamCard = find.byType(Card).first;
  
  if (dreamCard.evaluate().isNotEmpty) {
    await tester.longPress(dreamCard);
    await tester.pumpAndSettle();

    // Look for delete option
    final deleteButton = find.text('Sil');
    if (deleteButton.evaluate().isNotEmpty) {
      await tester.tap(deleteButton);
      await tester.pumpAndSettle();

      // Confirm deletion
      final confirmButton = find.text('Evet');
      if (confirmButton.evaluate().isNotEmpty) {
        await tester.tap(confirmButton);
        await tester.pumpAndSettle();
      }
    }
  }
}

Future<void> _fillDreamForm(
  WidgetTester tester,
  String title,
  String content,
) async {
  // Fill title
  final titleField = find.byType(TextFormField).first;
  await tester.enterText(titleField, title);

  // Fill content
  final contentField = find.byType(TextFormField).at(1);
  await tester.enterText(contentField, content);

  // Select mood if available
  final moodDropdown = find.byType(DropdownButtonFormField<String>);
  if (moodDropdown.evaluate().isNotEmpty) {
    await tester.tap(moodDropdown);
    await tester.pumpAndSettle();
    
    final happyOption = find.text('Mutlu').last;
    if (happyOption.evaluate().isNotEmpty) {
      await tester.tap(happyOption);
      await tester.pumpAndSettle();
    }
  }
}