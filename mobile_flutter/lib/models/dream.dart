import 'user.dart';

class Dream {
  final int id;
  final int userId;
  final String title;
  final String content;
  final String? mood;
  final List<String> tags;
  final List<String> images;
  final bool isPublic;
  final DateTime dreamDate;
  final DateTime createdAt;
  final DateTime updatedAt;
  final User? user; // Optional user details
  
  Dream({
    required this.id,
    required this.userId,
    required this.title,
    required this.content,
    this.mood,
    required this.tags,
    required this.images,
    required this.isPublic,
    required this.dreamDate,
    required this.createdAt,
    required this.updatedAt,
    this.user,
  });
  
  factory Dream.fromJson(Map<String, dynamic> json) {
    return Dream(
      id: json['id'] ?? 0,
      userId: json['user_id'] ?? 0,
      title: json['title'] ?? '',
      content: json['content'] ?? '',
      mood: json['mood'],
      tags: json['tags'] != null 
          ? List<String>.from(json['tags']) 
          : [],
      images: json['images'] != null 
          ? List<String>.from(json['images']) 
          : [],
      isPublic: json['is_public'] ?? false,
      dreamDate: DateTime.parse(json['dream_date'] ?? DateTime.now().toIso8601String()),
      createdAt: DateTime.parse(json['created_at'] ?? DateTime.now().toIso8601String()),
      updatedAt: DateTime.parse(json['updated_at'] ?? DateTime.now().toIso8601String()),
      user: json['user'] != null ? User.fromJson(json['user']) : null,
    );
  }
  
  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'user_id': userId,
      'title': title,
      'content': content,
      'mood': mood,
      'tags': tags,
      'images': images,
      'is_public': isPublic,
      'dream_date': dreamDate.toIso8601String(),
      'created_at': createdAt.toIso8601String(),
      'updated_at': updatedAt.toIso8601String(),
      if (user != null) 'user': user!.toJson(),
    };
  }
  
  Dream copyWith({
    int? id,
    int? userId,
    String? title,
    String? content,
    String? mood,
    List<String>? tags,
    List<String>? images,
    bool? isPublic,
    DateTime? dreamDate,
    DateTime? createdAt,
    DateTime? updatedAt,
    User? user,
  }) {
    return Dream(
      id: id ?? this.id,
      userId: userId ?? this.userId,
      title: title ?? this.title,
      content: content ?? this.content,
      mood: mood ?? this.mood,
      tags: tags ?? this.tags,
      images: images ?? this.images,
      isPublic: isPublic ?? this.isPublic,
      dreamDate: dreamDate ?? this.dreamDate,
      createdAt: createdAt ?? this.createdAt,
      updatedAt: updatedAt ?? this.updatedAt,
      user: user ?? this.user,
    );
  }
  
  @override
  bool operator ==(Object other) {
    if (identical(this, other)) return true;
    return other is Dream && other.id == id;
  }
  
  @override
  int get hashCode => id.hashCode;
  
  @override
  String toString() {
    return 'Dream(id: $id, title: $title, dreamDate: $dreamDate)';
  }
}