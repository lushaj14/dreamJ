import '../../domain/entities/user.dart';
import '../../domain/repositories/auth_repository.dart';
import '../datasources/auth_service.dart';

class AuthRepositoryImpl implements AuthRepository {
  final AuthService _authService;

  AuthRepositoryImpl(this._authService);

  @override
  Future<User?> login(String email, String password) async {
    try {
      final response = await _authService.login(email, password);
      if (response != null && response['user'] != null) {
        return User.fromJson(response['user']);
      }
      return null;
    } catch (e) {
      throw Exception('Login failed: $e');
    }
  }

  @override
  Future<User?> register(String name, String email, String password) async {
    try {
      final response = await _authService.register(name, email, password);
      if (response != null && response['user'] != null) {
        return User.fromJson(response['user']);
      }
      return null;
    } catch (e) {
      throw Exception('Registration failed: $e');
    }
  }

  @override
  Future<void> logout() async {
    try {
      await _authService.logout();
    } catch (e) {
      throw Exception('Logout failed: $e');
    }
  }

  @override
  Future<User?> getCurrentUser() async {
    try {
      final userData = await _authService.getCurrentUser();
      if (userData != null) {
        return User.fromJson(userData);
      }
      return null;
    } catch (e) {
      return null;
    }
  }

  @override
  Future<bool> isAuthenticated() async {
    try {
      final token = await _authService.getAccessToken();
      return token != null && token.isNotEmpty;
    } catch (e) {
      return false;
    }
  }

  @override
  Future<void> updateProfile(User user) async {
    try {
      await _authService.updateProfile(user.toJson());
    } catch (e) {
      throw Exception('Profile update failed: $e');
    }
  }

  @override
  Future<void> resetPassword(String email) async {
    try {
      await _authService.resetPassword(email);
    } catch (e) {
      throw Exception('Password reset failed: $e');
    }
  }

  @override
  Future<void> changePassword(String oldPassword, String newPassword) async {
    try {
      await _authService.changePassword(oldPassword, newPassword);
    } catch (e) {
      throw Exception('Password change failed: $e');
    }
  }

  @override
  Future<String?> getAccessToken() async {
    try {
      return await _authService.getAccessToken();
    } catch (e) {
      return null;
    }
  }

  @override
  Future<void> refreshToken() async {
    try {
      await _authService.refreshToken();
    } catch (e) {
      throw Exception('Token refresh failed: $e');
    }
  }
}