# DreamJournal Flutter - Clean Architecture

## 🏗️ Mimari Yapı

Bu proje, Clean Architecture prensiplerine uygun olarak geliştirilmiş bir Flutter uygulamasıdır. SaaS platform gereksinimlerine uygun, ölçeklenebilir ve sürdürülebilir bir yapı sunmaktadır.

## 📁 Proje Yapısı

```
lib/
├── core/                       # Temel yapılandırmalar
│   ├── config/                # Uygulama konfigürasyonları
│   │   └── theme_config.dart  # Tema ayarları
│   └── di/                    # Dependency Injection
│       └── injection_container.dart
│
├── domain/                    # İş Mantığı Katmanı
│   ├── entities/             # İş varlıkları
│   │   ├── user.dart
│   │   └── dream.dart
│   ├── repositories/         # Repository arayüzleri
│   │   ├── auth_repository.dart
│   │   └── dream_repository.dart
│   └── usecases/            # İş mantığı kullanım senaryoları
│       ├── auth/
│       │   ├── login_usecase.dart
│       │   ├── register_usecase.dart
│       │   └── logout_usecase.dart
│       └── dream/
│           ├── create_dream_usecase.dart
│           └── get_dreams_usecase.dart
│
├── data/                     # Veri Katmanı
│   ├── datasources/         # Veri kaynakları
│   │   ├── api_service.dart
│   │   ├── auth_service.dart
│   │   └── dream_service.dart
│   └── repositories/        # Repository implementasyonları
│       ├── auth_repository_impl.dart
│       └── dream_repository_impl.dart
│
├── features/                # Özellik Modülleri (SaaS-Ready)
│   ├── auth/               # Kimlik Doğrulama
│   │   ├── domain/        # Business logic
│   │   ├── data/          # Data layer
│   │   ├── presentation/  # UI layer
│   │   └── auth.dart      # Barrel export
│   │
│   ├── dreams/            # Rüya Yönetimi
│   │   ├── presentation/
│   │   │   ├── screens/
│   │   │   └── widgets/
│   │   └── dreams.dart
│   │
│   ├── journal/          # Günlük Özellikleri
│   │   ├── presentation/
│   │   │   ├── screens/
│   │   │   └── widgets/
│   │   └── journal.dart
│   │
│   ├── profile/          # Profil Yönetimi
│   │   ├── presentation/
│   │   │   ├── screens/
│   │   │   └── widgets/
│   │   └── profile.dart
│   │
│   ├── admin/            # Admin Panel (SaaS)
│   │   ├── domain/
│   │   ├── data/
│   │   └── presentation/
│   │
│   ├── analyst/          # Analyst Dashboard (SaaS)
│   │   ├── domain/
│   │   ├── data/
│   │   └── presentation/
│   │
│   ├── influencer/       # Influencer System (SaaS)
│   │   ├── domain/
│   │   ├── data/
│   │   └── presentation/
│   │
│   ├── subscription/     # Subscription Management (SaaS)
│   │   ├── domain/
│   │   ├── data/
│   │   └── presentation/
│   │
│   ├── notifications/    # Push Notifications
│   │   ├── domain/
│   │   ├── data/
│   │   └── presentation/
│   │
│   ├── community/        # Topluluk Özellikleri
│   │   ├── domain/
│   │   ├── data/
│   │   └── presentation/
│   │
│   └── user/            # User Management
│       ├── domain/
│       ├── data/
│       └── presentation/
│
└── providers/              # State Management
    ├── auth_provider.dart
    ├── dream_provider.dart
    └── theme_provider.dart
```

## 🎯 Mimari Prensipler

### 1. Clean Architecture Katmanları

#### Domain Layer (İş Mantığı)
- **Entities**: Saf iş varlıkları (User, Dream)
- **Repositories**: Veri erişim arayüzleri
- **Use Cases**: İş mantığı kuralları ve validasyonlar

#### Data Layer (Veri Katmanı)
- **Data Sources**: API servisleri ve veri kaynakları
- **Repository Implementations**: Repository arayüzlerinin implementasyonları
- **Models**: Veri transfer objeleri

#### Presentation Layer (Sunum Katmanı)
- **Screens**: Ana ekran widget'ları
- **Widgets**: Yeniden kullanılabilir UI bileşenleri
- **Providers**: State yönetimi

### 2. SOLID Prensipleri

- **Single Responsibility**: Her sınıf tek bir sorumluluğa sahip
- **Open/Closed**: Genişlemeye açık, değişime kapalı
- **Liskov Substitution**: Alt sınıflar üst sınıfların yerine kullanılabilir
- **Interface Segregation**: Arayüzler küçük ve özelleşmiş
- **Dependency Inversion**: Bağımlılıklar soyutlamalara yönelik

### 3. Clean Code Standartları

- **Dosya Boyutu**: Maksimum 300 satır
- **Fonksiyon Boyutu**: Maksimum 50 satır
- **Component Props**: Maksimum 5 prop
- **Modülerlik**: Küçük, tekrar kullanılabilir bileşenler

## 🚀 Özellikler

### Tamamlanan Özellikler

#### ✅ Authentication (Kimlik Doğrulama)
- Login/Register ekranları
- Token bazlı kimlik doğrulama
- Remember me özelliği
- Şifre sıfırlama

#### ✅ Dream Management (Rüya Yönetimi)
- Rüya oluşturma ve düzenleme
- Mood tracking
- Etiketleme sistemi
- Lucid/Nightmare/Recurring kategorileri
- Netlik (clarity) değerlendirmesi

#### ✅ Journal (Günlük)
- Hızlı kayıt özelliği
- Son rüyalar listesi
- İstatistik kartları
- Hoş geldin mesajları (sabah/akşam)

#### ✅ Profile (Profil)
- Kullanıcı bilgileri
- Rüya istatistikleri
- Başarım sistemi
- Ayarlar yönetimi
- Tema değiştirme

## 🛠️ Teknolojiler

- **Flutter**: UI Framework
- **Provider**: State Management
- **GetIt**: Dependency Injection
- **Dio**: HTTP Client
- **SharedPreferences**: Local Storage
- **Flutter Secure Storage**: Güvenli veri saklama

## 📈 Performans Optimizasyonları

1. **Lazy Loading**: Ekranlar ihtiyaç duyulduğunda yüklenir
2. **Memoization**: Gereksiz rebuild'leri önlemek için
3. **Barrel Exports**: Temiz import yapısı
4. **Widget Composition**: Küçük, optimize edilmiş widget'lar

## 🔐 Güvenlik

- Token bazlı kimlik doğrulama
- Secure storage kullanımı
- Input validation
- Sanitization

## 🧪 Test Stratejisi

### Unit Tests
- Use Case testleri
- Repository testleri
- Provider testleri

### Widget Tests
- Component render testleri
- User interaction testleri

### Integration Tests
- End-to-end senaryolar
- API entegrasyon testleri

## 🚦 Sonraki Adımlar

1. **Community Features**: Topluluk özellikleri
2. **Insights & Analytics**: Gelişmiş analiz özellikleri
3. **Push Notifications**: Bildirim sistemi
4. **Offline Support**: Çevrimdışı destek
5. **Multi-language Support**: Çoklu dil desteği

## 📝 Notlar

- Tüm feature'lar modüler yapıda ve bağımsız
- Her feature kendi barrel export'una sahip
- Clean Architecture sayesinde kolayca test edilebilir
- SaaS gereksinimleri için ölçeklenebilir yapı

## 🤝 Katkıda Bulunma

1. Feature branch oluştur
2. Clean Code prensiplerini takip et
3. Test yaz
4. PR aç

## 📄 Lisans

Bu proje özel lisans altındadır.