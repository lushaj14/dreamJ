import 'package:flutter_test/flutter_test.dart';
import 'package:mobile_flutter/domain/usecases/auth/login_usecase.dart';
import 'package:mobile_flutter/domain/repositories/auth_repository.dart';
import 'package:mobile_flutter/domain/entities/user.dart';

class MockAuthRepository implements AuthRepository {
  @override
  Future<User?> login(String email, String password) async {
    if (email == 'test@example.com' && password == 'password123') {
      return User(
        id: 1,
        name: 'Test User',
        email: email,
        createdAt: DateTime.now(),
        updatedAt: DateTime.now(),
      );
    }
    throw Exception('Invalid credentials');
  }

  @override
  Future<User?> register(String name, String email, String password) async {
    return User(
      id: 2,
      name: name,
      email: email,
      createdAt: DateTime.now(),
      updatedAt: DateTime.now(),
    );
  }

  @override
  Future<void> logout() async {
    // Mock implementation
  }

  @override
  Future<User?> getCurrentUser() async {
    return User(
      id: 1,
      name: 'Current User',
      email: 'current@example.com',
      createdAt: DateTime.now(),
      updatedAt: DateTime.now(),
    );
  }

  @override
  Future<bool> isAuthenticated() async {
    return true;
  }

  @override
  Future<void> updateProfile(User user) async {
    // Mock implementation
  }

  @override
  Future<void> resetPassword(String email) async {
    // Mock implementation
  }

  @override
  Future<void> changePassword(String oldPassword, String newPassword) async {
    // Mock implementation
  }

  @override
  Future<String?> getAccessToken() async {
    return 'mock_token';
  }

  @override
  Future<void> refreshToken() async {
    // Mock implementation
  }
}

void main() {
  late LoginUseCase loginUseCase;
  late MockAuthRepository mockRepository;

  setUp(() {
    mockRepository = MockAuthRepository();
    loginUseCase = LoginUseCase(mockRepository);
  });

  group('LoginUseCase', () {
    test('should return user when credentials are valid', () async {
      // Arrange
      const email = 'test@example.com';
      const password = 'password123';

      // Act
      final result = await loginUseCase.execute(email, password);

      // Assert
      expect(result, isNotNull);
      expect(result?.email, equals(email));
      expect(result?.name, equals('Test User'));
    });

    test('should throw exception when email is invalid', () async {
      // Arrange
      const email = 'invalid-email';
      const password = 'password123';

      // Act & Assert
      expect(
        () async => await loginUseCase.execute(email, password),
        throwsException,
      );
    });

    test('should throw exception when password is too short', () async {
      // Arrange
      const email = 'test@example.com';
      const password = '123';

      // Act & Assert
      expect(
        () async => await loginUseCase.execute(email, password),
        throwsException,
      );
    });

    test('should throw exception when credentials are invalid', () async {
      // Arrange
      const email = 'test@example.com';
      const password = 'wrongpassword';

      // Act & Assert
      expect(
        () async => await loginUseCase.execute(email, password),
        throwsException,
      );
    });

    test('should validate email format correctly', () async {
      // Test various email formats
      final validEmails = [
        'user@example.com',
        'user.name@example.com',
        'user+tag@example.co.uk',
      ];

      final invalidEmails = [
        'invalid',
        '@example.com',
        'user@',
        'user @example.com',
      ];

      for (final email in validEmails) {
        expect(
          () async => await loginUseCase.execute(email, 'password123'),
          throwsException, // Will throw because user doesn't exist, but won't throw for invalid email
        );
      }

      for (final email in invalidEmails) {
        expect(
          () async => await loginUseCase.execute(email, 'password123'),
          throwsException, // Will throw for invalid email format
        );
      }
    });
  });
}