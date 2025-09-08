import 'dart:convert';
import '../models/dream.dart';
import '../config/api_config.dart';
import 'api_service.dart';

class DreamService {
  static final DreamService _instance = DreamService._internal();
  factory DreamService() => _instance;
  
  final ApiService _apiService = ApiService();
  
  DreamService._internal();
  
  // Get all dreams for current user
  Future<List<Dream>> getDreams({
    int? page,
    int? limit,
    String? search,
  }) async {
    try {
      final queryParams = <String, dynamic>{};
      if (page != null) queryParams['page'] = page.toString();
      if (limit != null) queryParams['limit'] = limit.toString();
      if (search != null && search.isNotEmpty) queryParams['search'] = search;
      
      final response = await _apiService.get(
        ApiConfig.dreamsEndpoint,
        queryParameters: queryParams,
      );
      
      if (response.statusCode == 200) {
        final List<dynamic> data = response.data['data'] ?? [];
        return data.map((json) => Dream.fromJson(json)).toList();
      } else {
        throw ApiException(
          response.data['message'] ?? 'Rüyalar yüklenemedi',
          response.statusCode,
        );
      }
    } catch (e) {
      if (e is ApiException) {
        rethrow;
      }
      throw ApiException('Rüyalar yüklenirken bir hata oluştu', null);
    }
  }
  
  // Get single dream
  Future<Dream> getDream(int id) async {
    try {
      final response = await _apiService.get('${ApiConfig.dreamsEndpoint}/$id');
      
      if (response.statusCode == 200) {
        return Dream.fromJson(response.data['data']);
      } else {
        throw ApiException(
          response.data['message'] ?? 'Rüya bulunamadı',
          response.statusCode,
        );
      }
    } catch (e) {
      if (e is ApiException) {
        rethrow;
      }
      throw ApiException('Rüya yüklenirken bir hata oluştu', null);
    }
  }
  
  // Create new dream
  Future<Dream> createDream({
    required String title,
    required String content,
    String? mood,
    List<String>? tags,
    bool isPublic = false,
    DateTime? dreamDate,
  }) async {
    try {
      final data = {
        'title': title,
        'content': content,
        if (mood != null) 'mood': mood,
        if (tags != null && tags.isNotEmpty) 'tags': tags,
        'is_public': isPublic,
        'dream_date': (dreamDate ?? DateTime.now()).toIso8601String(),
      };
      
      final response = await _apiService.post(
        ApiConfig.dreamsEndpoint,
        data: data,
      );
      
      if (response.statusCode == 201) {
        return Dream.fromJson(response.data['data']);
      } else {
        throw ApiException(
          response.data['message'] ?? 'Rüya kaydedilemedi',
          response.statusCode,
        );
      }
    } catch (e) {
      if (e is ApiException) {
        rethrow;
      }
      throw ApiException('Rüya kaydedilirken bir hata oluştu', null);
    }
  }
  
  // Update dream
  Future<Dream> updateDream({
    required int id,
    String? title,
    String? content,
    String? mood,
    List<String>? tags,
    bool? isPublic,
    DateTime? dreamDate,
  }) async {
    try {
      final data = <String, dynamic>{};
      if (title != null) data['title'] = title;
      if (content != null) data['content'] = content;
      if (mood != null) data['mood'] = mood;
      if (tags != null) data['tags'] = tags;
      if (isPublic != null) data['is_public'] = isPublic;
      if (dreamDate != null) data['dream_date'] = dreamDate.toIso8601String();
      
      final response = await _apiService.put(
        '${ApiConfig.dreamsEndpoint}/$id',
        data: data,
      );
      
      if (response.statusCode == 200) {
        return Dream.fromJson(response.data['data']);
      } else {
        throw ApiException(
          response.data['message'] ?? 'Rüya güncellenemedi',
          response.statusCode,
        );
      }
    } catch (e) {
      if (e is ApiException) {
        rethrow;
      }
      throw ApiException('Rüya güncellenirken bir hata oluştu', null);
    }
  }
  
  // Delete dream
  Future<bool> deleteDream(int id) async {
    try {
      final response = await _apiService.delete('${ApiConfig.dreamsEndpoint}/$id');
      
      if (response.statusCode == 200 || response.statusCode == 204) {
        return true;
      } else {
        throw ApiException(
          response.data['message'] ?? 'Rüya silinemedi',
          response.statusCode,
        );
      }
    } catch (e) {
      if (e is ApiException) {
        rethrow;
      }
      throw ApiException('Rüya silinirken bir hata oluştu', null);
    }
  }
  
  // Analyze dream
  Future<Map<String, dynamic>> analyzeDream(int id) async {
    try {
      final response = await _apiService.post(
        '${ApiConfig.dreamsEndpoint}/$id/analyze',
      );
      
      if (response.statusCode == 200 || response.statusCode == 202) {
        return response.data['data'] ?? {};
      } else {
        throw ApiException(
          response.data['message'] ?? 'Analiz başlatılamadı',
          response.statusCode,
        );
      }
    } catch (e) {
      if (e is ApiException) {
        rethrow;
      }
      throw ApiException('Analiz başlatılırken bir hata oluştu', null);
    }
  }
  
  // Get dream analysis
  Future<Map<String, dynamic>> getDreamAnalysis(int id) async {
    try {
      final response = await _apiService.get(
        '${ApiConfig.dreamsEndpoint}/$id/analysis',
      );
      
      if (response.statusCode == 200) {
        return response.data['data'] ?? {};
      } else {
        throw ApiException(
          response.data['message'] ?? 'Analiz bulunamadı',
          response.statusCode,
        );
      }
    } catch (e) {
      if (e is ApiException) {
        rethrow;
      }
      throw ApiException('Analiz yüklenirken bir hata oluştu', null);
    }
  }
}