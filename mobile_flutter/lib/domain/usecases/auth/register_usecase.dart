import '../../entities/user.dart';
import '../../repositories/auth_repository.dart';

class RegisterUseCase {
  final AuthRepository _repository;

  RegisterUseCase(this._repository);

  Future<User?> execute({
    required String name,
    required String email,
    required String password,
    required String passwordConfirmation,
  }) async {
    // Business logic validations
    if (name.isEmpty) {
      throw Exception('Name is required');
    }

    if (name.length < 2) {
      throw Exception('Name must be at least 2 characters');
    }

    if (email.isEmpty) {
      throw Exception('Email is required');
    }

    if (!_isValidEmail(email)) {
      throw Exception('Invalid email format');
    }

    if (password.isEmpty) {
      throw Exception('Password is required');
    }

    if (password.length < 6) {
      throw Exception('Password must be at least 6 characters');
    }

    if (password != passwordConfirmation) {
      throw Exception('Passwords do not match');
    }

    try {
      return await _repository.register(name, email, password);
    } catch (e) {
      throw Exception('Registration failed: $e');
    }
  }

  bool _isValidEmail(String email) {
    return RegExp(r'^[^@]+@[^@]+\.[^@]+').hasMatch(email);
  }
}