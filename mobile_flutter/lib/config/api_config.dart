class ApiConfig {
  // Base URL for the Laravel backend
  static const String baseUrl = 'http://192.168.1.44:8080/api';
  
  // API endpoints
  static const String loginEndpoint = '/auth/login';
  static const String registerEndpoint = '/auth/register';
  static const String logoutEndpoint = '/auth/logout';
  static const String userEndpoint = '/auth/user';
  static const String dreamsEndpoint = '/dreams';
  static const String communityEndpoint = '/community';
  static const String insightsEndpoint = '/insights';
  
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