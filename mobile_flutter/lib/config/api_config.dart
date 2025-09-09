class ApiConfig {
  // Base URL for the Laravel backend
  static const String baseUrl = 'http://192.168.0.27:8080/api';
  
  // API endpoints
  static const String loginEndpoint = '/v1/auth/login';
  static const String registerEndpoint = '/v1/auth/register';
  static const String logoutEndpoint = '/v1/auth/logout';
  static const String userEndpoint = '/v1/auth/user';
  static const String updateProfileEndpoint = '/v1/auth/profile';
  static const String resetPasswordEndpoint = '/v1/auth/reset-password';
  static const String changePasswordEndpoint = '/v1/auth/change-password';
  static const String dreamsEndpoint = '/v1/dreams';
  static const String communityEndpoint = '/v1/community';
  static const String insightsEndpoint = '/v1/insights';
  
  // Request headers
  static const Map<String, String> defaultHeaders = {
    'Accept': 'application/json',
    'Content-Type': 'application/json',
  };
  
  // Timeout configurations
  static const int connectTimeout = 30000; // 30 seconds
  static const int receiveTimeout = 30000; // 30 seconds
  static const int sendTimeout = 30000; // 30 seconds
}