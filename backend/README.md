# DreamJournal API

A comprehensive Laravel-based backend API for dream analysis and community platform with AI-powered insights.

## 🚀 Features

- **Dream Management**: Create, edit, and organize dreams with detailed metadata
- **AI-Powered Analysis**: Automatic dream analysis using multiple AI providers (OpenAI, Anthropic, Vertex AI)
- **Semantic Search**: Find similar dreams using vector embeddings
- **User Analytics**: Comprehensive insights and trends about dream patterns
- **Community Features**: Share dreams and interact with other users
- **Premium Subscriptions**: Stripe, Apple App Store, and Google Play billing integration
- **Privacy Compliance**: GDPR/KVKK compliant data handling and export
- **Real-time Processing**: Queue-based background processing with Laravel Horizon

## 🏗️ Architecture

### Tech Stack
- **Framework**: Laravel 11 with PHP 8.3
- **Database**: PostgreSQL 15 with pgvector extension
- **Caching**: Redis with Laravel Horizon for queues
- **Authentication**: Laravel Sanctum (API tokens)
- **AI Integration**: Provider-agnostic adapters (OpenAI, Anthropic, Vertex AI)
- **Payments**: Stripe, Apple App Store, Google Play integrations
- **Search**: PostgreSQL full-text search + vector similarity

### Domain-Driven Design
```
app/Domain/
├── Auth/           # User authentication and management
├── Dreams/         # Dream creation and management
├── Analysis/       # AI-powered dream analysis
├── Community/      # Social features and interactions
├── Billing/        # Payment processing and subscriptions
├── Insights/       # User analytics and trends
├── Ads/           # Advertising configuration
└── Privacy/       # Data export and deletion
```

### Clean Architecture Layers
- **Controllers**: HTTP request handling (≤100 lines)
- **Services**: Business logic implementation (≤200 lines)
- **Repositories**: Data access abstraction
- **Models**: Eloquent relationships and scopes

## 📋 Prerequisites

- Docker & Docker Compose
- PHP 8.3+ (if running without Docker)
- Composer
- Node.js 20+ (for asset compilation)

## 🛠️ Setup Instructions

### 1. Clone and Setup
```bash
git clone <repository-url>
cd DreamJournal
cp .env.example .env
```

### 2. Configure Environment
Edit `.env` file with your settings:
```env
# Database
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=dreamjournal
DB_USERNAME=dreamjournal
DB_PASSWORD=password

# AI Services (Use "stub_key" for development)
AI_PROVIDER=openai
AI_OPENAI_API_KEY=stub_key
AI_ANTHROPIC_API_KEY=stub_key

# Payment Providers (Use stub values for development)
STRIPE_KEY=pk_test_stub
STRIPE_SECRET=sk_test_stub
```

### 3. Docker Setup (Recommended)
```bash
# Start all services
docker-compose up -d

# The API will be available at http://localhost:8080
```

### 4. Manual Setup (Alternative)
```bash
# Install dependencies
composer install

# Generate application key
php artisan key:generate

# Setup PostgreSQL with pgvector extension
createdb dreamjournal
psql dreamjournal -c "CREATE EXTENSION IF NOT EXISTS vector;"

# Run migrations and seeders
php artisan migrate --seed

# Start Redis (required for queues)
redis-server

# Start Laravel Horizon (in separate terminal)
php artisan horizon

# Start development server
php artisan serve --host=0.0.0.0 --port=8080
```

## 🗄️ Database Setup

### PostgreSQL with pgvector
The application requires PostgreSQL with the pgvector extension for similarity search:

```sql
-- Enable extensions
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";
CREATE EXTENSION IF NOT EXISTS "vector";

-- Verify installation
SELECT * FROM pg_available_extensions WHERE name = 'vector';
```

### Migrations
```bash
# Run all migrations
php artisan migrate

# With sample data
php artisan migrate --seed

# Reset database (development only)
php artisan migrate:fresh --seed
```

## 🔧 Development Commands

### Queue Processing
```bash
# Start Horizon dashboard
php artisan horizon

# Process specific queue
php artisan queue:work --queue=analysis

# Monitor queue status
php artisan horizon:status
```

### Testing
```bash
# Run all tests
php artisan test

# Run with coverage
php artisan test --coverage

# Run specific test suite
php artisan test tests/Feature/DreamManagementTest.php

# Static analysis
./vendor/bin/phpstan analyse
```

### Code Quality
```bash
# Format code
./vendor/bin/pint

# Fix code style issues
./vendor/bin/pint --repair
```

## 📚 API Documentation

### Interactive Documentation
- **OpenAPI Spec**: `/openapi.yaml`
- **Swagger UI**: Set up Swagger UI to view the interactive documentation

### Key Endpoints

#### Authentication
```http
POST /api/v1/auth/register    # Register new user
POST /api/v1/auth/login       # Login user
POST /api/v1/auth/logout      # Logout user
GET  /api/v1/auth/user        # Get current user
```

#### Dreams
```http
GET    /api/v1/dreams         # List user's dreams
POST   /api/v1/dreams         # Create new dream
GET    /api/v1/dreams/{id}    # Get specific dream
PUT    /api/v1/dreams/{id}    # Update dream
DELETE /api/v1/dreams/{id}    # Delete dream
POST   /api/v1/dreams/{id}/analyze  # Request AI analysis
```

#### Search & Analytics
```http
GET /api/v1/dreams/search     # Search dreams
GET /api/v1/dreams/stats      # Get dream statistics
GET /api/v1/insights/yearly   # Get yearly insights
GET /api/v1/insights/trends   # Get trend analysis
```

### Rate Limiting
- **Standard API**: 60 requests/minute per user
- **AI Analysis**: 10 requests/minute per user
- **Billing Operations**: 10 requests/minute per user

## 🤖 AI Integration

### Supported Providers
1. **OpenAI** (GPT-4, text-embedding-ada-002)
2. **Anthropic** (Claude-3)
3. **Google Vertex AI** (Gemini Pro)

### Development Mode
Set AI keys to `stub_key` in `.env` to use mock responses for development.

### AI Analysis Flow
1. User requests analysis → Event dispatched
2. `AnalyzeDreamJob` processes request
3. AI provider analyzes dream content
4. Results saved with confidence scores
5. `FindSimilarDreamsJob` finds related dreams
6. `GenerateInsightsJob` updates user analytics

## 💳 Payment Integration

### Supported Providers
- **Stripe**: Web payments and subscriptions
- **Apple App Store**: In-app purchases
- **Google Play**: In-app purchases

### Webhook Endpoints
```http
POST /api/v1/webhooks/stripe     # Stripe webhook handler
POST /api/v1/webhooks/appstore   # Apple webhook handler  
POST /api/v1/webhooks/play       # Google Play webhook handler
```

### Development Setup
Use sandbox/test credentials for all payment providers during development.

## 🔒 Security Features

### Authentication
- **Laravel Sanctum**: API token authentication
- **Rate Limiting**: Configurable per-endpoint limits
- **CORS**: Properly configured for SPA integration

### Data Protection
- **Password Hashing**: Bcrypt with proper salts
- **PII Masking**: Sensitive data masked in logs
- **SQL Injection Prevention**: Eloquent ORM usage
- **XSS Protection**: Input validation and sanitization

### Privacy Compliance
- **GDPR/KVKK Ready**: Data export and deletion endpoints
- **Audit Logging**: Complete activity logging
- **Consent Management**: Privacy and marketing consent tracking

## 📊 Monitoring & Observability

### Health Checks
```http
GET /api/v1/health    # System health status
```

### Logging
- **Structured Logging**: JSON format with correlation IDs
- **Error Tracking**: Sentry integration support
- **Performance Monitoring**: Query logging and analysis

### Queue Monitoring
- **Horizon Dashboard**: Real-time queue monitoring
- **Failed Job Handling**: Automatic retry with exponential backoff
- **Dead Letter Queue**: Failed job inspection and replay

## 🚀 Deployment

### Production Checklist
- [ ] Set `APP_ENV=production` and `APP_DEBUG=false`
- [ ] Configure real AI API keys
- [ ] Set up SSL certificates (HTTPS required)
- [ ] Configure real payment provider credentials
- [ ] Set up database backups
- [ ] Configure Redis persistence
- [ ] Set up monitoring and alerting
- [ ] Configure proper CORS origins
- [ ] Set up log rotation

### Environment Variables
```env
# Production essentials
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.yourapp.com

# Security
SESSION_SECURE_COOKIE=true
SANCTUM_STATEFUL_DOMAINS=yourapp.com

# Performance
CACHE_DRIVER=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis

# Monitoring
SENTRY_LARAVEL_DSN=your-sentry-dsn
```

## 🧪 Testing Strategy

### Test Categories
- **Unit Tests**: Service layer business logic
- **Feature Tests**: HTTP endpoint integration
- **Contract Tests**: OpenAPI specification compliance

### Coverage Goals
- **Critical Paths**: >80% coverage (auth, dreams, analysis, billing)
- **Business Logic**: >90% coverage (services)
- **API Endpoints**: 100% coverage (controllers)

### Test Database
Uses SQLite in-memory for fast test execution:
```php
// phpunit.xml
<env name="DB_CONNECTION" value="sqlite"/>
<env name="DB_DATABASE" value=":memory:"/>
```

## 🤝 Contributing

### Code Standards
- **PSR-12**: PHP coding standards
- **Architecture**: Strict layering enforcement
- **Documentation**: All public methods documented
- **Testing**: New features require tests

### Pre-commit Checks
- Code formatting (Laravel Pint)
- Static analysis (PHPStan)
- Tests passing
- API documentation updated

## 📄 License

This project is licensed under the MIT License - see the LICENSE file for details.

## 🆘 Support

### Development Issues
- Check Docker container logs: `docker-compose logs -f app`
- Verify database connection: `php artisan tinker` → `DB::connection()->getPdo()`
- Monitor queues: `php artisan horizon:status`

### Common Issues

#### pgvector Extension
```bash
# If pgvector is not available
docker-compose down
docker-compose up --build
```

#### Queue Not Processing
```bash
# Restart Horizon
php artisan horizon:terminate
php artisan horizon
```

#### API Rate Limiting
```bash
# Clear rate limit cache
php artisan cache:clear
```

For additional support, refer to the OpenAPI specification and inline code documentation.