import 'dart:convert';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import '../../domain/entities/user.dart';
import '../../config/api_config.dart';
import 'api_service.dart';

class AuthService {
  static final AuthService _instance = AuthService._internal();
  factory AuthService() => _instance;
  
  final ApiService _apiService = ApiService();
  final FlutterSecureStorage _storage = const FlutterSecureStorage();
  
  AuthService._internal();
  
  // Login
  Future<User> login(String email, String password) async {
    try {
      final response = await _apiService.post(
        ApiConfig.loginEndpoint,
        data: {
          'email': email,
          'password': password,
        },
      );
      
      if (response.statusCode == 200) {
        final token = response.data['data']['access_token'];
        final userData = response.data['data']['user'];
        
        // Save token and user data
        await _apiService.saveToken(token);
        await _saveUserData(userData);
        
        return User.fromJson(userData);
      } else {
        throw ApiException(
          response.data['message'] ?? 'Giriş başarısız',
          response.statusCode,
        );
      }
    } catch (e) {
      if (e is ApiException) {
        rethrow;
      }
      throw ApiException('Giriş sırasında bir hata oluştu', null);
    }
  }
  
  // Register
  Future<User> register({
    required String name,
    required String email,
    required String password,
    required String passwordConfirmation,
    bool privacyConsents = true,
    bool marketingConsents = false,
  }) async {
    try {
      final response = await _apiService.post(
        ApiConfig.registerEndpoint,
        data: {
          'name': name,
          'email': email,
          'password': password,
          'password_confirmation': passwordConfirmation,
          'privacy_consents_given': privacyConsents,
          'marketing_consents_given': marketingConsents,
        },
      );
      
      if (response.statusCode == 201) {
        final token = response.data['data']['access_token'];
        final userData = response.data['data']['user'];
        
        // Save token and user data
        await _apiService.saveToken(token);
        await _saveUserData(userData);
        
        return User.fromJson(userData);
      } else {
        throw ApiException(
          response.data['message'] ?? 'Kayıt başarısız',
          response.statusCode,
        );
      }
    } catch (e) {
      if (e is ApiException) {
        rethrow;
      }
      throw ApiException('Kayıt sırasında bir hata oluştu', null);
    }
  }
  
  // Logout
  Future<void> logout() async {
    try {
      await _apiService.post(ApiConfig.logoutEndpoint);
    } catch (e) {
      // Even if logout fails on server, clear local data
    } finally {
      await _clearAuthData();
    }
  }
  
  // Get current user
  Future<User?> getCurrentUser() async {
    try {
      final token = await _apiService.getToken();
      if (token == null) return null;
      
      // Try to get user from local storage first
      final userJson = await _storage.read(key: 'user');
      if (userJson != null) {
        return User.fromJson(jsonDecode(userJson));
      }
      
      // If not found locally, fetch from API
      final response = await _apiService.get(ApiConfig.userEndpoint);
      if (response.statusCode == 200) {
        final userData = response.data['data'];
        await _saveUserData(userData);
        return User.fromJson(userData);
      }
      
      return null;
    } catch (e) {
      return null;
    }
  }
  
  // Check if user is logged in
  Future<bool> isLoggedIn() async {
    final token = await _apiService.getToken();
    return token != null;
  }
  
  // Save user data to secure storage
  Future<void> _saveUserData(Map<String, dynamic> userData) async {
    await _storage.write(key: 'user', value: jsonEncode(userData));
  }
  
  // Clear all auth data
  Future<void> _clearAuthData() async {
    await _apiService.removeToken();
    await _storage.delete(key: 'user');
  }
  
  // Refresh token (if your backend supports it)
  Future<void> refreshToken() async {
    try {
      // Implement token refresh logic here if needed
      // This would depend on your Laravel backend implementation
    } catch (e) {
      throw ApiException('Token refresh failed', null);
    }
  }

  // Get access token
  Future<String?> getAccessToken() async {
    return await _apiService.getToken();
  }

  // Update profile
  Future<void> updateProfile(Map<String, dynamic> userData) async {
    try {
      final response = await _apiService.put(
        ApiConfig.updateProfileEndpoint,
        data: userData,
      );
      
      if (response.statusCode == 200) {
        // Update local user data
        final updatedUserData = response.data['data'];
        await _saveUserData(updatedUserData);
      } else {
        throw ApiException(
          response.data['message'] ?? 'Profil güncellemesi başarısız',
          response.statusCode,
        );
      }
    } catch (e) {
      if (e is ApiException) {
        rethrow;
      }
      throw ApiException('Profil güncellemesi sırasında bir hata oluştu', null);
    }
  }

  // Reset password
  Future<void> resetPassword(String email) async {
    try {
      final response = await _apiService.post(
        ApiConfig.resetPasswordEndpoint,
        data: {'email': email},
      );
      
      if (response.statusCode != 200) {
        throw ApiException(
          response.data['message'] ?? 'Şifre sıfırlama başarısız',
          response.statusCode,
        );
      }
    } catch (e) {
      if (e is ApiException) {
        rethrow;
      }
      throw ApiException('Şifre sıfırlama sırasında bir hata oluştu', null);
    }
  }

  // Change password
  Future<void> changePassword(String oldPassword, String newPassword) async {
    try {
      final response = await _apiService.post(
        ApiConfig.changePasswordEndpoint,
        data: {
          'current_password': oldPassword,
          'password': newPassword,
          'password_confirmation': newPassword,
        },
      );
      
      if (response.statusCode != 200) {
        throw ApiException(
          response.data['message'] ?? 'Şifre değiştirme başarısız',
          response.statusCode,
        );
      }
    } catch (e) {
      if (e is ApiException) {
        rethrow;
      }
      throw ApiException('Şifre değiştirme sırasında bir hata oluştu', null);
    }
  }
}

// API Exception class for error handling
class ApiException implements Exception {
  final String message;
  final int? statusCode;
  
  ApiException(this.message, this.statusCode);
  
  @override
  String toString() => 'ApiException: $message';
}