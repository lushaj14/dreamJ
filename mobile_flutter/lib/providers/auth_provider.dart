import 'package:flutter/foundation.dart';
import '../models/user.dart';
import '../services/auth_service.dart';

enum AuthState {
  initial,
  loading,
  authenticated,
  unauthenticated,
}

class AuthProvider extends ChangeNotifier {
  final AuthService _authService = AuthService();
  
  AuthState _state = AuthState.initial;
  User? _user;
  String? _errorMessage;
  
  // Getters
  AuthState get state => _state;
  User? get user => _user;
  String? get errorMessage => _errorMessage;
  bool get isAuthenticated => _state == AuthState.authenticated && _user != null;
  bool get isLoading => _state == AuthState.loading;
  
  // Initialize auth state on app start
  Future<void> initializeAuth() async {
    try {
      _setState(AuthState.loading);
      final user = await _authService.getCurrentUser();
      
      if (user != null) {
        _user = user;
        _setState(AuthState.authenticated);
      } else {
        _setState(AuthState.unauthenticated);
      }
    } catch (e) {
      _setState(AuthState.unauthenticated);
    }
  }
  
  // Login
  Future<bool> login(String email, String password) async {
    try {
      _setState(AuthState.loading);
      _clearError();
      
      final user = await _authService.login(email, password);
      _user = user;
      _setState(AuthState.authenticated);
      
      return true;
    } catch (e) {
      _setError(e.toString());
      _setState(AuthState.unauthenticated);
      return false;
    }
  }
  
  // Register
  Future<bool> register({
    required String name,
    required String email,
    required String password,
    required String passwordConfirmation,
    bool privacyConsents = true,
    bool marketingConsents = false,
  }) async {
    try {
      _setState(AuthState.loading);
      _clearError();
      
      final user = await _authService.register(
        name: name,
        email: email,
        password: password,
        passwordConfirmation: passwordConfirmation,
        privacyConsents: privacyConsents,
        marketingConsents: marketingConsents,
      );
      
      _user = user;
      _setState(AuthState.authenticated);
      
      return true;
    } catch (e) {
      _setError(e.toString());
      _setState(AuthState.unauthenticated);
      return false;
    }
  }
  
  // Logout
  Future<void> logout() async {
    try {
      _setState(AuthState.loading);
      await _authService.logout();
    } catch (e) {
      // Log error but still clear local data
      if (kDebugMode) {
        print('Logout error: $e');
      }
    } finally {
      _user = null;
      _setState(AuthState.unauthenticated);
    }
  }
  
  // Update user profile
  Future<bool> updateProfile(User updatedUser) async {
    try {
      _user = updatedUser;
      notifyListeners();
      return true;
    } catch (e) {
      _setError(e.toString());
      return false;
    }
  }
  
  // Refresh user data
  Future<void> refreshUser() async {
    if (_state != AuthState.authenticated) return;
    
    try {
      final user = await _authService.getCurrentUser();
      if (user != null) {
        _user = user;
        notifyListeners();
      } else {
        // User session expired
        await logout();
      }
    } catch (e) {
      if (kDebugMode) {
        print('Refresh user error: $e');
      }
      // If refresh fails, logout user
      await logout();
    }
  }
  
  // Clear error message
  void clearError() {
    _clearError();
  }
  
  // Private methods
  void _setState(AuthState newState) {
    _state = newState;
    notifyListeners();
  }
  
  void _setError(String message) {
    _errorMessage = message;
    notifyListeners();
  }
  
  void _clearError() {
    _errorMessage = null;
    notifyListeners();
  }
  
  @override
  void dispose() {
    super.dispose();
  }
}