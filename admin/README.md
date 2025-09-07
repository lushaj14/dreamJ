# DreamJournal Admin Dashboard

A comprehensive admin panel for managing DreamJournal's operations including users, community content, ads configuration, growth tools, and analytics.

## Features

### 🔐 Role-Based Access Control (RBAC)
- **Super Administrator**: Full system access including user management and system configuration
- **Administrator**: Standard admin access for daily operations
- **Community Moderator**: Community content moderation only  
- **Data Analyst**: Analytics and reporting access only

### 👥 User & Role Management
- CRUD operations for users with role assignment
- User ban/unban functionality with reason tracking
- GDPR/KVKV compliant data export and deletion
- User activity monitoring and statistics
- Admin role assignment and permission management

### 🛡️ Community Moderation
- Automated flagged post detection based on reports/toxicity
- Moderation queue for pending and flagged content
- Bulk moderation actions (approve/reject/delete)
- Community user activity tracking
- Moderation action audit logging

### 📱 Ads Configuration Management
- Real-time ad placement configuration (banner, native, interstitial, rewarded)
- Frequency cap management per placement type
- A/B testing for ad configurations
- Ad revenue analytics and performance metrics
- Remote config updates for mobile/web clients

### 📈 Growth Tools Configuration
- Referral system settings (reward days, minimum referrals)
- Gamification settings (streak thresholds, badge system)
- A/B testing framework for growth experiments
- Retention campaign configuration
- Feature flag management

### 📊 Analytics Dashboards
- **User Metrics**: DAU/WAU/MAU, user acquisition, retention curves
- **Engagement Metrics**: Session analytics, feature usage, content creation
- **Revenue Metrics**: Subscription revenue, ad revenue, ARPU/ARPPU, conversion funnels
- **Cohort Analysis**: User retention by registration cohorts
- **Real-time Monitoring**: System health, performance metrics

### 🔍 Audit Logging & Compliance
- Complete audit trail for all admin actions
- GDPR/KVKV compliant data export and deletion
- Automated anonymization for deleted users
- Compliance reporting and data retention management

## Installation & Setup

### 1. Install Dependencies
```bash
composer require filament/filament:"^3.2"
```

### 2. Run Migrations
```bash
php artisan migrate
```

### 3. Seed Admin System
```bash
php artisan db:seed AdminSeeder
```

### 4. Access Admin Panel
Navigate to `/admin` and login with:
- **Email**: admin@dreamjournal.com
- **Password**: SecurePassword123!

## API Endpoints

### Admin Dashboard
```
GET  /api/admin/dashboard              - Admin dashboard overview
GET  /api/admin/system/status          - System health check
POST /api/admin/system/maintenance     - Toggle maintenance mode
POST /api/admin/system/cache/clear     - Clear application caches
```

### User Management
```
GET    /api/admin/users                - List users (paginated)
POST   /api/admin/users                - Create user
GET    /api/admin/users/{id}           - Get user details
PUT    /api/admin/users/{id}           - Update user
DELETE /api/admin/users/{id}           - Delete user (soft delete)
POST   /api/admin/users/{id}/ban       - Ban user
POST   /api/admin/users/{id}/unban     - Unban user
GET    /api/admin/users/{id}/export-data - Export user data (GDPR)
POST   /api/admin/users/{id}/purge-data  - Permanently delete user data
```

### Community Moderation
```
GET  /api/admin/moderation/queue       - Get moderation queue
GET  /api/admin/moderation/posts       - Get all posts with moderation info
POST /api/admin/moderation/posts/{id}/approve - Approve post
POST /api/admin/moderation/posts/{id}/reject  - Reject post
POST /api/admin/moderation/bulk-moderate      - Bulk moderate posts
GET  /api/admin/moderation/statistics         - Moderation statistics
```

### Ads Configuration
```
GET  /api/admin/ads                    - Get ads configuration
PUT  /api/admin/ads                    - Update ads configuration
GET  /api/admin/ads/analytics          - Get ads analytics
GET  /api/admin/ads/trends             - Get ads performance trends
POST /api/admin/ads/test-config        - Test ad configuration
```

### Growth Configuration
```
GET  /api/admin/growth                 - Get growth configuration
PUT  /api/admin/growth                 - Update growth configuration
GET  /api/admin/growth/referral-stats  - Get referral statistics
GET  /api/admin/growth/gamification-stats - Get gamification statistics
POST /api/admin/growth/ab-tests        - Create A/B test
GET  /api/admin/growth/ab-tests/{id}/results - Get A/B test results
```

### Analytics
```
GET  /api/admin/analytics/dashboard    - Analytics dashboard
GET  /api/admin/analytics/users        - User analytics (DAU/WAU/MAU)
GET  /api/admin/analytics/engagement   - Engagement analytics
GET  /api/admin/analytics/revenue      - Revenue analytics
GET  /api/admin/analytics/retention    - Retention & cohort analysis
POST /api/admin/analytics/export       - Export analytics data
```

### Public Configuration
```
GET  /api/config/public                - Get public configuration
GET  /api/ads/config                   - Get ads configuration for mobile/web
```

## Permission System

### Available Permissions
- `users.*` - User management (view, create, edit, delete, ban, impersonate)
- `roles.*` - Role management (view, create, edit, delete, assign)
- `community.*` - Community moderation (moderate, view_reports, ban_users, delete_posts)
- `ads.*` - Ads management (configure, view_analytics, manage_providers)
- `growth.*` - Growth configuration (configure)
- `analytics.*` - Analytics access (view, export)
- `system.*` - System management (settings, maintenance, feature_flags)
- `audit.*` - Audit logs (view, export)
- `compliance.*` - GDPR/KVKV compliance (export_data, delete_data)

### Permission Checks
All admin endpoints are protected by middleware that checks:
1. User is authenticated (`auth:sanctum`)
2. User has admin role (`admin` middleware)
3. User has specific permission for the action

### Super Admin Bypass
Super administrators with `*` permission bypass all permission checks.

## Security Features

### Authentication & Authorization
- Laravel Sanctum for API authentication
- Role-based access control with granular permissions
- Middleware protection on all admin routes
- Session timeout configuration

### Audit Logging
- All admin actions are logged with context
- IP address and user agent tracking
- Severity levels (low, medium, high, critical)
- Automated anonymization for deleted users

### Input Validation
- Form Request validation for all endpoints
- XSS protection via Laravel's built-in mechanisms
- CSRF token validation for state-changing operations
- Rate limiting on sensitive endpoints

### Data Protection
- Sensitive configuration values can be encrypted
- User data export/deletion for GDPR compliance
- Audit log retention policies
- Principle of least privilege enforced

## Configuration

### Admin Settings (`config/admin.php`)
```php
// Role definitions
'roles' => [
    'super_admin' => [
        'name' => 'Super Administrator',
        'permissions' => ['*'],
    ],
    // ...
],

// Feature flags
'feature_flags' => [
    'community_enabled' => true,
    'ads_enabled' => true,
    // ...
],

// Security settings
'security' => [
    'max_failed_logins' => 5,
    'lockout_duration' => 900,
    'require_2fa' => false,
    // ...
],
```

### Environment Variables
```env
# Admin Panel
ADMIN_SESSION_TIMEOUT=60
ADMIN_MAINTENANCE_MODE=false
ADMIN_MAX_FAILED_LOGINS=5
ADMIN_LOCKOUT_DURATION=900

# Feature Flags
FEATURE_COMMUNITY_ENABLED=true
FEATURE_ADS_ENABLED=true
FEATURE_AI_ANALYSIS_ENABLED=true
FEATURE_PREMIUM_ENABLED=true

# Growth Settings
REFERRAL_REWARD_DAYS=7
GAMIFICATION_ENABLED=true

# Compliance
DATA_RETENTION_DAYS=2555
AUDIT_LOG_RETENTION_DAYS=365
```

## Testing

### Run Admin Tests
```bash
# Run all admin tests
php artisan test --group=admin

# Run specific test suites
php artisan test tests/Feature/Admin/AdminAccessTest.php
php artisan test tests/Feature/Admin/UserManagementTest.php
```

### Test Coverage
- Admin authentication and authorization
- Permission-based access control
- User management operations
- Community moderation actions
- Audit logging functionality
- GDPR compliance features

## Deployment

### Production Setup
1. Set up environment variables
2. Run migrations: `php artisan migrate --force`
3. Seed admin data: `php artisan db:seed AdminSeeder --force`
4. Clear caches: `php artisan optimize`
5. Set up supervisor for queue workers
6. Configure web server for `/admin` routes

### Performance Considerations
- Use Redis for session storage and caching
- Enable query caching for analytics dashboards
- Set up database indexes for audit logs
- Configure CDN for static assets

### Monitoring
- Set up alerts for failed admin logins
- Monitor admin action frequency
- Track system resource usage during bulk operations
- Set up log aggregation for audit trails

## Troubleshooting

### Common Issues

#### 403 Forbidden Error
- Check user has admin role assigned
- Verify specific permissions for the action
- Check middleware configuration

#### Slow Analytics Queries
- Ensure database indexes are created
- Consider query optimization for large datasets
- Use caching for frequently accessed metrics

#### Audit Logs Growing Too Large
- Configure automatic cleanup job
- Adjust retention periods in configuration
- Archive old logs to separate storage

### Debug Mode
Enable debug logging for admin actions:
```env
LOG_LEVEL=debug
```

## Support

### Getting Help
- Check the troubleshooting section above
- Review audit logs for error context
- Check Laravel logs in `storage/logs/`
- Ensure all migrations have been run

### Contributing
- Follow PSR-12 coding standards
- Add tests for new admin features
- Update documentation for new endpoints
- Follow security best practices for admin operations

---

**Important**: Always test admin functionality in a staging environment before deploying to production. Admin operations can have significant impact on user data and system behavior.