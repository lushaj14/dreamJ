// Dream Journal app widget tests.

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:mobile_flutter/main.dart';

void main() {
  testWidgets('Dream Journal app loads with correct title', (WidgetTester tester) async {
    // Build our app and trigger a frame.
    await tester.pumpWidget(const DreamJournalApp());

    // Wait for the app to initialize
    await tester.pumpAndSettle();

    // Verify that Dream Journal title appears in loading screen
    expect(find.text('Dream Journal'), findsOneWidget);
    
    // Verify loading indicator appears
    expect(find.byType(CircularProgressIndicator), findsOneWidget);
  });

  testWidgets('App shows loading screen initially', (WidgetTester tester) async {
    // Build our app and trigger a frame.
    await tester.pumpWidget(const DreamJournalApp());

    // Verify loading screen components
    expect(find.byIcon(Icons.auto_stories), findsOneWidget);
    expect(find.text('Yükleniyor...'), findsOneWidget);
  });
}
