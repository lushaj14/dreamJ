import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';

void setupTestEnvironment() {
  TestWidgetsFlutterBinding.ensureInitialized();
  
  // Mock the secure storage plugin
  const MethodChannel channel = MethodChannel('plugins.it_nomads.com/flutter_secure_storage');
  
  TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger.setMockMethodCallHandler(
    channel,
    (MethodCall methodCall) async {
      switch (methodCall.method) {
        case 'read':
          return null; // Return null for all read operations in tests
        case 'write':
          return null;
        case 'delete':
          return null;
        case 'deleteAll':
          return null;
        case 'readAll':
          return <String, String>{};
        default:
          return null;
      }
    },
  );
}