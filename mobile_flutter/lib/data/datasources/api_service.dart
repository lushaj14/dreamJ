import 'package:dio/dio.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import '../../config/api_config.dart';

class ApiService {
  static final ApiService _instance = ApiService._internal();
  factory ApiService() => _instance;
  
  late Dio _dio;
  final FlutterSecureStorage _storage = const FlutterSecureStorage();
  
  ApiService._internal() {
    _dio = Dio(BaseOptions(
      baseUrl: ApiConfig.baseUrl,
      headers: ApiConfig.defaultHeaders,
      connectTimeout: Duration(milliseconds: ApiConfig.connectTimeout),
      receiveTimeout: Duration(milliseconds: ApiConfig.receiveTimeout),
      sendTimeout: Duration(milliseconds: ApiConfig.sendTimeout),
    ));
    
    _initializeInterceptors();
  }
  
  void _initializeInterceptors() {
    // Request interceptor for adding auth token
    _dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) async {
          final token = await _storage.read(key: 'auth_token');
          if (token != null) {
            options.headers['Authorization'] = 'Bearer $token';
          }
          handler.next(options);
        },
        onError: (error, handler) async {
          // Handle 401 unauthorized errors
          if (error.response?.statusCode == 401) {
            await _storage.delete(key: 'auth_token');
            await _storage.delete(key: 'user');
          }
          handler.next(error);
        },
      ),
    );
    
    // Logging interceptor (only in debug mode)
    _dio.interceptors.add(
      LogInterceptor(
        requestBody: true,
        responseBody: true,
      ),
    );
  }
  
  // GET request
  Future<Response> get(String path, {Map<String, dynamic>? queryParameters}) async {
    try {
      return await _dio.get(path, queryParameters: queryParameters);
    } on DioException catch (e) {
      throw _handleError(e);
    }
  }
  
  // POST request
  Future<Response> post(String path, {dynamic data}) async {
    try {
      return await _dio.post(path, data: data);
    } on DioException catch (e) {
      throw _handleError(e);
    }
  }
  
  // PUT request
  Future<Response> put(String path, {dynamic data}) async {
    try {
      return await _dio.put(path, data: data);
    } on DioException catch (e) {
      throw _handleError(e);
    }
  }
  
  // DELETE request
  Future<Response> delete(String path) async {
    try {
      return await _dio.delete(path);
    } on DioException catch (e) {
      throw _handleError(e);
    }
  }
  
  // Handle errors
  ApiException _handleError(DioException error) {
    String message = 'Bir hata oluştu';
    int? statusCode = error.response?.statusCode;
    
    switch (error.type) {
      case DioExceptionType.connectionTimeout:
        message = 'Bağlantı zaman aşımı';
        break;
      case DioExceptionType.sendTimeout:
        message = 'Gönderme zaman aşımı';
        break;
      case DioExceptionType.receiveTimeout:
        message = 'Alma zaman aşımı';
        break;
      case DioExceptionType.badResponse:
        if (error.response?.data is Map) {
          message = error.response?.data['message'] ?? 'Sunucu hatası';
        } else {
          message = 'HTTP $statusCode: Sunucu hatası';
        }
        break;
      case DioExceptionType.cancel:
        message = 'İstek iptal edildi';
        break;
      case DioExceptionType.connectionError:
        message = 'İnternet bağlantısını kontrol edin';
        break;
      case DioExceptionType.unknown:
        message = 'Bilinmeyen hata oluştu';
        break;
      default:
        message = 'Beklenmeyen bir hata oluştu';
    }
    
    return ApiException(message, statusCode);
  }
  
  // Save auth token
  Future<void> saveToken(String token) async {
    await _storage.write(key: 'auth_token', value: token);
  }
  
  // Get auth token
  Future<String?> getToken() async {
    return await _storage.read(key: 'auth_token');
  }
  
  // Remove auth token
  Future<void> removeToken() async {
    await _storage.delete(key: 'auth_token');
  }
}

// Custom exception class for API errors
class ApiException implements Exception {
  final String message;
  final int? statusCode;
  
  const ApiException(this.message, this.statusCode);
  
  @override
  String toString() => message;
}