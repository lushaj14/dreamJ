🌙 DreamJournal – Rüya Günlüğü & Analiz Uygulaması (SÜPER PROMPT v3 - UPDATED 2025-01-09)

## 📊 EXECUTIVE SUMMARY - CURRENT STATE
**Project Health Score: 7/10**
- ✅ Clean Architecture: Successfully implemented
- ✅ Core Features: 75% complete (auth, dreams, profile)
- ✅ Performance: Optimized with pagination & const widgets
- ⚠️ Testing: 50% coverage with compilation issues
- ⚠️ Technical Debt: 4 login screens, provider interface issues
- ❌ Advanced Features: 10% (panels scaffolded, AI not started)

**Immediate Actions Required:**
1. Clean up multiple login implementations
2. Fix test compilation errors
3. Complete panel system implementation

---

Amaç: iOS + Android için Flutter mobil uygulaması + Laravel (PHP) backend + PostgreSQL.
Değer Önerisi: Rüyaları metin/ses ile kaydet; AI ile temalar/semboller/duygular çıkar; olasılık haritaları üret; yıllık bilinçaltı raporları ver; toplulukta anonim paylaş; benzer rüya gruplarıyla eşleş; paylaşılabilir görseller üret.

0) Genel Üretim Talimatı
Tüm çıktıları modüler, temiz kod, test edilebilir ve ölçeklenebilir tasarla.
NOT: Mevcut refactored architecture üzerine inşa edilecek. Test coverage: %50 (widget tests geçiyor, provider tests mock sorunlu) → %70 (hedef).
Mobil: Flutter (Dart 3.x, SDK: ^3.9.2), go_router, Provider (DreamProviderWithPagination aktif, Riverpod geçişi ertelendi) + freezed, json_serializable.
Backend: Laravel 11 (PHP 8.3), PostgreSQL 15 (JSONB), Redis, Horizon, Octane (ops.).
AI: Sağlayıcı-agnostik "AI Provider Adapter" (OpenAI/Anthropic/Vertex vb.), metin analizi + görsel üretim.
Ödeme/Abonelik: Stripe (web).
Not: Mobilde dijital içerik için App Store / Google Play Billing zorunlu; Stripe yalnız web.
Çapraz Ekran Uyumu: iOS/Android, küçük/büyük cihazlar; a11y ve RTL desteği.
Gizlilik/KVKK: Varsayılan gizlilik, PII minimizasyonu, dışa aktar/sil, şifreleme.

1) Kullanıcı Deneyimi (UX/UI) & Navigasyon
Tasarım: Minimal, sezgisel, düşük bilişsel yük, tek iş/ekran, net CTA.
Sekmeler:

Kaydet (Home): Rüya metni/ses → "Analiz Et" → özet, temalar, olasılıklar.
Günlük (Journal): Kronolojik liste, arama/filtre, etiketler; detay ekranı.
Topluluk (Community): Anonim akış; benzer rüya grupları; yorum/tepki (moderasyonlu).
İçgörüler (Insights): Yıllık/aylık rapor, kelime bulutu, grafikler, "tekrar eden motifler".
Profil (Profile): Ayarlar, gizlilik, abonelik, bildirimler, veri dışa aktar/sil.
Paylaşılabilir içerik:

Ücretsiz: Watermark'lı rüya görseli/"kliplik kart".
Premium: Şablon seçimi, watermark'sız, zengin kompozitler.
Erişilebilirlik: ≥ 4.5:1 kontrast, dinamik font, TalkBack/VoiceOver etiketleri, haptics.

2) Özellikler (MVP + Genişleme)
Rüya Kaydı: Metin + opsiyonel ses (on-device STT veya cloud STT adapter).
AI Analiz: Sembol/tema/duygu çıkarımı, özet, "olasılık haritası" (makul, olasılık olarak etiketle).
Benzerlik: Yeni rüyayı geçmiş rüyalarla embedding üzerinden eşleştir; "8 kişi daha benzer gördü" bildirimi (anonim).
Yıllık Bilinçaltı Raporu: En çok tema/sembol, dönemsel grafik, tekrar eden motifler. PDF dışa aktar (premium).
Kişilik Kartları & Bilinçaltı Koleksiyonu: Otorite/korku/özgürlük vb. roller; kişisel koleksiyon.
Topluluk: Anonim paylaşım, moderasyon filtresi, raporla/engelle; etik uyarılar.
Paylaşım: Instagram/TikTok/Twitter paylaş; deep-link; OG meta görselleri.
Bildirimler: Günlük hatırlatma, "benzer rüyayı X kişi gördü", rapor hazır.
Çoklu Dil: tr-TR başlangıç, i18n (flutter_localizations); tarih/saat (Europe/Istanbul).
Offline-First: Cihazda güvenli cache (Isar/Hive), senkronizasyon.
3) Gelir Modeli
Ücretsiz: Günlük + temel analiz + topluluk + watermark'lı paylaşım.
Premium (aylık/yıllık, 7 gün deneme): Derin analiz + yıllık rapor + rüyalar arası bağlantı + gelişmiş görsel şablonlar + premium topluluk odaları + PDF export.
Not (Mağaza Politikaları): Mobil premium IAP/StoreKit/Billing ile; Stripe web. Backend'de entitlement tekilleştir; webhooks ile güncelle.

4) Mimari İlkeler (Temiz Kod & Modülerlik)
Mobil (Flutter, Dart 3.x) – Feature-first:

lib/
├── core/
│   ├── di/injection_container.dart ✅
│   ├── theme/app_theme.dart ✅
│   └── network/ ✅
├── features/
│   ├── auth/ ✅ (modülerleştirildi - TEMİZLİK GEREKLİ ⚠️)
│   │   └── presentation/
│   │       ├── screens/
│   │       │   ├── login_screen.dart (784 satır - SİLİNECEK)
│   │       │   ├── login_screen_modular.dart (460 satır - KULLANILACAK)
│   │       │   ├── login_screen_refactored.dart (209 satır - PLACEHOLDER)
│   │       │   └── widgets/ (7 modüler widget)
│   ├── dreams/ ✅ (pagination eklendi)
│   │   └── presentation/
│   │       ├── screens/
│   │       │   ├── dreams_screen_with_pagination.dart
│   │       │   └── create_dream_screen_refactored.dart (266 satır)
│   │       └── widgets/
│   │           ├── dream_form_widget.dart
│   │           ├── tag_selector_widget.dart
│   │           └── dream_date_selector.dart
│   └── journal/ ✅
├── providers/
│   └── dream_provider_with_pagination.dart ✅ (20 item/sayfa)
├── screens/ (eski yapı - kademeli taşınacak)
└── shared/


PANEL SİSTEMİ DURUMU (Phase 2 - %10 Implementation):

lib/
├── core/ [MEVCUT]
├── shared/ [MEVCUT]
├── features/
│   ├── common/ (tüm paneller için ortak)
│   │   ├── auth/ [MEVCUT - role eklenecek]
│   │   ├── dreams/ [MEVCUT - taşınacak]
│   │   └── notifications/ [YENİ]
│   ├── user_panel/ [SCAFFOLD - BOŞ]
│   │   ├── journal/
│   │   ├── community/
│   │   └── insights/
│   ├── influencer_panel/ [SCAFFOLD - BOŞ]
│   │   ├── content/
│   │   ├── followers/
│   │   └── analytics/
│   ├── analyst_panel/ [SCAFFOLD - BOŞ]
│   │   ├── clients/
│   │   ├── reports/
│   │   └── sessions/
│   └── admin_panel/ [SCAFFOLD - BOŞ]
│       ├── moderation/
│       ├── users/
│       └── analytics/


TEKNİK DURUM:
- State: DreamProviderWithPagination aktif (Provider → Riverpod geçişi ertelendi)
- Test Coverage: %50 ⚠️ (widget tests: 10/10 ✅, provider tests: compilation errors ❌)
- Performance: const widgets ✅, pagination ✅, lazy loading ✅
- Modülerlik: 300+ satır dosyalar parçalandı ✅ (4 login dosyası sorunu var ⚠️)
- Silinen: /lib/services/ klasörü (duplicate) ✅
- API Config: baseUrl: 'http://192.168.1.52:8080/api' (physical device)
- Android Emulator: 10.0.2.2:8080


State Management: Riverpod (hooks_riverpod) + freezed + json_serializable
API: dio + OpenAPI generator (dart-dio)
Navigation: go_router (deep links, guarded routes)
Storage: Isar (preferred) veya Hive
Validation: json_serializable + custom validators
Error Handling: ErrorBoundary + Sentry
Theme: Design Tokens (light/dark), Material 3
Backend (Laravel) – Katmanlı:
Domain(Service) → Repository → HTTP(Controller/Resource) → Jobs → Policies
Outbox pattern, idempotency, DLQ, retry (exponential + jitter).
AI Orchestrator job'ları (analiz/görsel üretim) kuyrukta.
OpenAPI (/docs), Redis cache, rate limit (per-user/IP; provider başına).

5) Veritabanı (PostgreSQL)
Tablolar (özet):
users, subscriptions, dreams, dream_analyses(JSONB + VECTOR), dream_links, share_cards, community_posts, reactions, notifications, ai_providers, audit_logs
İndeksler: dreams(user_id, recorded_at), JSONB için GIN, embeddings için pgvector.
Gizlilik: Hassas alanlar KMS ile şifreli.
Arama: TSVektör + eş anlamlı sözlük.

6) API Sözleşmesi (OpenAPI ana hatlar)
Auth: POST /auth/register, /auth/login, OAuth (Apple/Google) ops.
Dreams: POST /dreams, GET /dreams, GET /dreams/{id}, POST /dreams/{id}/analyze (enqueue + stream status)
Analiz: GET /dreams/{id}/analysis, GET /dreams/{id}/links
Share: POST /share-cards, GET /share/{slug}
Insights: GET /insights/yearly, GET /insights/trends
Community: POST /community/posts, GET /community/feed, POST /community/posts/{id}/react
Billing: POST /billing/stripe/session, POST /iap/ios/verify, POST /iap/android/verify, webhooks: /webhooks/stripe|appstore|play
Privacy: POST /privacy/export, POST /privacy/delete
(Yeni) Ads & Consent: POST /privacy/consent, GET /ads/config (remote-config), POST /ads/event (ad telemetry)
Tüm input/output şemaları: json_serializable (mobil) + Laravel Form Request + OpenAPI.

7) AI İletişimi
Adapter: AiProvider: analyzeDream(text, profile), generateCard(prompt), embed(text); sürücüler: OpenAI, Anthropic, VertexAI (env ile).
Prompt Mimarisi:

System: Yorumlar olasılık dilinde; bilimsel/psikolojik makuliyet; teşhis/terapi yok.
Çıktı şeması: { summary, emotions[], symbols[], themes[], probability_map{…}, cautions[] }
User: Rüya metni + opsiyonel kısa profil + tarih bağlamı + dil.
RAG (ops.): Sembol sözlüğü & literatür notları → vektör arama ile bağlama.
Güvenlik: PII scrub/masking; rate limit, circuit breaker, retry; şifreli kısa süreli log.
Görsel Üretim: Metinden görsel; preset şablonlar; ücretsizte watermark zorunlu.
Kalite: 10–20 örneklik eval set; consistency/coverage/toxicity kontrolleri.

8) Otomasyon Pipeline (Event-Driven)
Events: dream.created, dream.analysis.requested, analysis.completed, insight.periodic.build, sharecard.requested, subscription.changed, ads.config.updated
Queue/Jobs: Redis + Horizon; gecikmeli işler; exponential backoff + jitter; DLQ & replay.
Akış (dream.created): Outbox → Queue → (ops.) Transcribe → AI Analyze → Persist → Embedding → Benzerlik → Bildirim ("Analiz hazır", "3 benzer rüya").
Scheduler: Günlük mini rapor, haftalık özet, aylık/yıllık içgörü.

9) Güvenlik, Gizlilik, Uyumluluk
Auth: JWT + rotasyonlu refresh; Apple/Google OAuth ops.
RBAC: user, moderator, admin.
Veri Koruma: At-rest AES-256; transit TLS; KMS.
Gizlilik: KVKK/GDPR: export/delete; veri minimizasyonu; saklama süreleri.
Moderasyon: Topluluk içerikleri için toksisite filtresi; bayraklama akışı.
10) Performans & Gözlemlenebilirlik
Bütçeler:

Soğuk açılış < 2.5s (orta cihaz)
Etkileşim gecikmesi < 100ms
Analiz kuyruğu p95 < 30s
Telemetry: OpenTelemetry + Sentry + Prometheus/Grafana.
Metrikler: DAU/WAU/MAU, analiz başarı oranı, p95 job süresi, DLQ hacmi, ad fill rate, eCPM, ARPU/ARPPU, ad latency.
Analytics: Amplitude/Mixpanel; funnel: kayıt → ilk rüya → ilk paylaşım → premium deneme → abonelik → ilk reklam gösterimi.

11) Test & CI/CD
Mobil:

flutter_test (unit/widget)
integration_test (e2e)
golden_toolkit (snapshot testing)
TestIDs
Backend: PHPUnit/Pest; Feature + Contract (OpenAPI'ye karşı).
Postman/Insomnia koleksiyonu.
CI: GitHub Actions → flutter analyze, dart test, build.
CD: Codemagic/Fastlane; TestFlight/Internal Testing; otomatik sürüm notu.
Kalite: very_good_analysis, dart format, conventional commits.

12) Klasör Yapıları (özet)
Flutter

lib/
├── app.dart
├── main_dev.dart
├── main_stg.dart
├── main_prod.dart
├── core/
│   ├── router/
│   │   └── app_router.dart
│   ├── theme/
│   │   ├── app_theme.dart
│   │   └── tokens.dart
│   ├── network/
│   │   ├── dio_client.dart
│   │   └── auth_interceptor.dart
│   ├── storage/
│   │   └── isar_client.dart
│   └── analytics/
├── features/
│   ├── auth/
│   │   ├── data/
│   │   │   ├── models/
│   │   │   ├── repositories/
│   │   │   └── datasources/
│   │   ├── domain/
│   │   │   ├── models/
│   │   │   ├── repositories/
│   │   │   └── usecases/
│   │   └── presentation/
│   │       ├── providers/
│   │       ├── screens/
│   │       └── widgets/
│   ├── journal/
│   ├── analyze/
│   ├── community/
│   ├── insights/
│   ├── profile/
│   └── ads/
│       ├── data/
│       ├── domain/
│       └── presentation/
├── shared/
│   ├── widgets/
│   ├── utils/
│   └── constants/
└── l10n/
    ├── app_en.arb
    └── app_tr.arb
Laravel

app/
├── Domain/{Dreams,Analysis,Community,Billing,Insights,Ads}/
│   ├── Actions/
│   ├── DTOs/
│   ├── Models/
│   ├── Policies/
│   └── Repositories/
├── Http/
│   ├── Controllers/{Feature}
│   ├── Resources/
│   └── Middleware/
├── Jobs/
├── Events/
├── Listeners/
├── Rules/
├── Providers/
└── Console/
database/
├── migrations/
├── seeders/
└── factories/
routes/
├── api.php # /api/v1
└── web.php
config/
├── ai.php
├── billing.php
├── privacy.php
└── ads.php
13) Stripe & IAP Entegrasyonu
Stripe (web): Checkout + müşteri portalı; webhook invoice.payment_succeeded|failed → subscriptions güncelle.
IAP (mobil): iOS StoreKit / Android Billing; sunucu doğrulama; entitlement tek yerde; plan eşitleme (web ↔ mağaza).
Deneme: 7 gün; iptal/yenileme; grace period.
14) Kabul Kriterleri (Definition of Done – MVP)
Kayıt/Giriş; rüya metni kaydı; temel AI analizi (özet + sembol + olasılık).
Günlük listesi + detay; paylaşılabilir görsel (watermark'lı).
Anonim topluluk paylaşımı + moderasyon filtresi.
Bildirim: "Analiz hazır".
Yıllık rapor iskeleti (grafik API'si, dummy veri).
OpenAPI yayında; Postman koleksiyonu var.
CI pipeline yeşil; Sentry bağlı.
Ads remote-config çekiliyor; kullanıcı rızası ekranı çalışıyor.

15) Genişleme Yol Haritası (Phase System)

PHASE 0 (TAMAMLANDI ✅ - SORUNLAR VAR ⚠️):
- Code refactoring (784→460 satır login) ✅ AMA 4 login dosyası var!
- Pagination implementasyonu (20 item/sayfa) ✅
- Modüler widget yapısı ✅
- Test altyapısı (%50 coverage) ⚠️ Compilation hataları var
- Performance optimizasyonları (const widgets) ✅
- Duplicate service temizliği ✅ AMA provider interface sorunları var

PHASE 1 (ŞİMDİ 🔄):
- Laravel backend kurulumu
- PostgreSQL + role sistemi (user/influencer/analyst/admin)
- Following sistem API'leri
- Community endpoints
- AI provider adapter altyapısı

PHASE 2 (YAKINDA):
- Panel routing (go_router guards)
- Role-based authentication
- Panel-specific features
- WebSocket entegrasyonu (real-time follow)

PHASE 3 (GELECEK):
- AI entegrasyonu (analiz + görsel)
- Monetization (ads + premium)
- Advanced analytics
- Web client (Next.js)

16) Reklam (Ads) Yapısı – Detaylı
16.1 Ad Ağları & Mediation
Birincil: Google AdMob (banner, native, interstitial, rewarded).
Mediation/Auction: AdMob Mediation veya ironSource (Meta Audience Network, Unity Ads, AppLovin eklenebilir).
Remote Config: /ads/config ile yerleşim, frekans, zemin (dark/light), minimum eCPM, gösterim kapama vb. anlık yönetilsin.
16.2 Yerleşimler (Placements) & Kurallar
Banner (Alt şerit):
Ekranlar: Journal list, Community feed, Insights (liste görünümleri).
Frekans: Sürekli; ama scroll 1 ekran sonra görünür; sticky değil → kullanıcıyı boğma.
Native Ad (Feed içi kart):
Community & Journal'da her 8–12 kartta 1 native.
UI, organik kartla tutarlı; "sponsorlu" etiketi net.
Interstitial (Tam ekran):
Asla rüya girme/okuma akışının ortasında değil.
Zamanlar: "Analiz sonucu ekranından çıkış" ya da "paylaşım sonrası geri dönüş" gibi doğal geçiş noktalarında en fazla günde 2.
Frekans sınırı: User/day cap = 2 (Remote-config'den ayarlanabilir).
Rewarded (Ödüllü video):
Kilitli premium içeriğin tek seferlik kısmi açılması (ör. tek rüya için "derin analiz ön izleme" veya "watermark'sız tek kart").
Günlük limit: 1–2.
House Ads (iç tanıtım): Premium'u/denemeyi tanıtan hafif yerleşimler; paywall ile karıştırma.
16.3 Kullanıcı Deneyimi & Politika
Gizlilik/Rıza: İlk açılışta CMP (Consent Management Platform) akışı: GDPR/CCPA.
iOS ATT: App Tracking Transparency prompt yalnızca değeri anlatan pre-screen sonrası.
Yaş Sınırı: 13+ (COPPA uyumu; çocuk kategorisi değilse işaretleme).
Hassas İçerik: Rüya metni asla reklama gönderilmez; ad-targeting kontekst üzerinden değil genel.
Yoğunluk Kontrolü: Frequency capping, session capping, burnout önleme.
16.4 Teknik Detaylar
Ön Yükleme (Prefetch): Interstitial/rewarded reklamları geçişten 10–15 sn önce preload et; gösterim öncesi "isLoaded" kontrolü.
Hata/Fallback: Fill rate düşerse alt ağlara düş; banner yoksa layout çökmesin (görünmez alan yok).
A/B Test:
Native-ad aralığı (8, 10, 12)
Interstitial frekansı (günlük 1 vs 2)
Rewarded karşılığında verilen ödül (feature açma türleri)
Metrikler (event isimleri): ad_impression, ad_click, ad_dismiss, ad_error, ad_reward_earned, ad_latency, ad_fill_miss
Gelir: ad_revenue (AdMob/mediation SDK callback'lerinden).
Kohort bazlı analiz: ARPU/ARPDAU, eCPM, fill rate, impression per session.
Attribution: SKAdNetwork (iOS), Google Play Referrer; üçüncü parti (Adjust/Appsflyer) opsiyonel.
Uzak Yönetim: ads.php (backend config) + Remote Config JSON; feature flags ile kapat/aç.

16.5 Premium ile İlişki
Premium kullanıcı reklamsız deneyim.
Ücretsiz kullanıcı: paylaşılabilir görseller watermark'lı; premium'da watermark kalkar + şablon seçenekleri artar.
Rewarded → Premium Dönüşü: Rewarded içerik sonrası yumuşak paywall (ör. "sürekli watermark'sız istiyorsan Premium'u dene").

17) Migration Notes (Refactoring → Production)

TAMAMLANAN İYİLEŞTİRMELER:
- DreamProvider → DreamProviderWithPagination migration ✅
- login_screen.dart: 784 → 460 satır + 7 widget ✅
- create_dream_screen.dart: 370 → 266 satır + 3 widget ✅
- /lib/services/ duplicate klasör silindi ✅
- const optimization kontrolü ✅
- Scroll-based pagination (infinite scroll) ✅

DEPLOYMENT CHECKLIST:
□ Backend API pagination desteği
□ Error tracking (Sentry/Crashlytics)
□ Analytics events
□ Database migrations
□ Feature flags
□ A/B test setup

MIGRATION STRATEJİSİ:
1. ✅ Alias strategy ile backward compatibility (TAMAMLANDI)
2. 🔄 Gradual rollout (%10 → %50 → %100)
3. ✅ Rollback planı hazır
4. ⚠️ Test coverage %50 (compilation errors mevcut) → %70 hedefi
5. 🔄 Login screen cleanup gerekli (4 dosya → 1)
6. ❌ Provider → Riverpod migration ertelendi

18) Known Issues & Technical Debt

### 🔴 Kritik Sorunlar:
1. **Multiple Login Implementations**: 4 farklı login_screen dosyası
   - login_screen.dart (784 satır - KULLANILMIYOR)
   - login_screen_modular.dart (460 satır - AKTİF)
   - login_screen_refactored.dart (209 satır - PLACEHOLDER)
   - login_form.dart (widget)
2. **Test Compilation Errors**: Provider interface uyumsuzlukları
3. **DreamProviderWithPagination**: Parent class private method erişim sorunu

### 🟡 Orta Öncelikli:
1. **Mock Service Injection**: Test için proper DI eksik
2. **Provider Memory Leaks**: Dispose metodları eksik olabilir
3. **Inconsistent Naming**: Türkçe/İngilizce karışık commentler

### 🟢 Düşük Öncelikli:
1. **Unused Scaffolds**: Panel klasörleri boş
2. **Migration Artifacts**: Eski yapıdan kalan dosyalar

19) Feature Implementation Matrix

| Feature | Design | Implementation | Testing | Status |
|---------|--------|---------------|---------|--------|
| Auth | ✅ | ✅ | ⚠️ | 80% |
| Dreams | ✅ | ✅ | ⚠️ | 75% |
| Pagination | ✅ | ✅ | ⚠️ | 90% |
| Community | ✅ | 🔄 | ❌ | 20% |
| Insights | ✅ | 🔄 | ❌ | 15% |
| AI Integration | ✅ | ❌ | ❌ | 0% |
| Panels (User) | ✅ | 🔄 | ❌ | 10% |
| Panels (Influencer) | ✅ | ❌ | ❌ | 5% |
| Panels (Analyst) | ✅ | ❌ | ❌ | 5% |
| Panels (Admin) | ✅ | ❌ | ❌ | 5% |
| Ads | ✅ | ❌ | ❌ | 0% |
| Monetization | ✅ | ❌ | ❌ | 0% |

20) Son İstek (Cloud Code/CLI için)
Yukarıdaki şartnameye ve mevcut refactored architecture'a uygun şekilde:
- Backend API'leri oluştur (Laravel + PostgreSQL)
- Panel sistemi için role-based routing ekle
- Mevcut test coverage'ı %70'e çıkar
- CI/CD pipeline'ı güncelle
- Migration scriptleri hazırla