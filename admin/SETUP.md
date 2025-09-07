# DreamJournal Admin Setup Guide

This guide will help you set up and configure the DreamJournal admin dashboard system.

## Prerequisites

- Laravel 11+ application
- PostgreSQL 15+ database
- Redis for caching and sessions
- PHP 8.3+
- Node.js 18+ (for frontend assets)

## Step 1: Install Dependencies

### Backend Dependencies
```bash
cd backend
composer install
composer require filament/filament:"^3.2"
```

### Frontend Dependencies (if needed)
```bash
cd mobile
npm install
```

## Step 2: Environment Configuration

### Update `.env` file
```bash
cp .env.example .env
```

Add/update the following environment variables:

```env
# Database
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=dreamjournal
DB_USERNAME=your_db_user
DB_PASSWORD=your_db_password

# Cache & Sessions
CACHE_DRIVER=redis
SESSION_DRIVER=redis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379

# Admin Panel Configuration
ADMIN_SESSION_TIMEOUT=60
ADMIN_MAINTENANCE_MODE=false
ADMIN_MAX_FAILED_LOGINS=5
ADMIN_LOCKOUT_DURATION=900
ADMIN_REQUIRE_2FA=false

# Feature Flags
FEATURE_COMMUNITY_ENABLED=true
FEATURE_ADS_ENABLED=true
FEATURE_AI_ANALYSIS_ENABLED=true
FEATURE_PREMIUM_ENABLED=true
FEATURE_REFERRAL_ENABLED=false
FEATURE_PUSH_NOTIFICATIONS_ENABLED=true

# Growth & Gamification
REFERRAL_REWARD_DAYS=7
GAMIFICATION_ENABLED=true
BADGE_SYSTEM_ENABLED=true

# Moderation Settings
AUTO_FLAG_THRESHOLD=3
TOXICITY_THRESHOLD=0.8
REQUIRE_POST_APPROVAL=false

# Ads Configuration
AD_INTERSTITIAL_DAILY_CAP=2
AD_REWARDED_DAILY_CAP=3
AD_MINIMUM_ECPM=0.5

# Compliance & Privacy
DATA_RETENTION_DAYS=2555
ANONYMIZATION_DELAY_DAYS=30
AUDIT_LOG_RETENTION_DAYS=365
AUTO_DELETE_ENABLED=false
```

## Step 3: Database Setup

### Run Migrations
```bash
php artisan migrate
```

This will create the following admin tables:
- `admin_roles` - Admin role definitions
- `user_admin_roles` - User-role assignments (pivot table)
- `admin_configs` - Dynamic configuration storage
- Updated `audit_logs` - Enhanced audit logging
- Updated `users` - Added admin role support

### Seed Admin Data
```bash
php artisan db:seed AdminSeeder
```

This creates:
- Default admin roles (super_admin, admin, moderator, analyst)
- Super admin user (admin@dreamjournal.com)
- Sample moderator and analyst users
- Default configuration values

## Step 4: Generate Application Key
```bash
php artisan key:generate
```

## Step 5: Storage & Permissions

### Create Storage Links
```bash
php artisan storage:link
```

### Set Directory Permissions
```bash
chmod -R 755 storage
chmod -R 755 bootstrap/cache
```

## Step 6: Cache & Optimization

### Clear and Optimize
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan optimize
```

## Step 7: Queue Setup (Production)

### Install Supervisor (Ubuntu/Debian)
```bash
sudo apt-get install supervisor
```

### Create Queue Worker Configuration
Create `/etc/supervisor/conf.d/dreamjournal-worker.conf`:
```ini
[program:dreamjournal-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/dreamjournal/backend/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/path/to/dreamjournal/backend/storage/logs/worker.log
stopwaitsecs=3600
```

### Start Supervisor
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start dreamjournal-worker:*
```

## Step 8: Web Server Configuration

### Nginx Configuration
```nginx
server {
    listen 80;
    server_name admin.dreamjournal.com;
    root /path/to/dreamjournal/backend/public;
    
    index index.php;
    
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }
    
    location ~ /\.(?!well-known).* {
        deny all;
    }
    
    # Admin panel specific settings
    location /admin {
        try_files $uri $uri/ /index.php?$query_string;
        
        # Additional security headers for admin
        add_header X-Frame-Options DENY;
        add_header X-Content-Type-Options nosniff;
        add_header X-XSS-Protection "1; mode=block";
    }
}
```

### Apache Configuration (.htaccess)
```apache
<IfModule mod_rewrite.c>
    <IfModule mod_negotiation.c>
        Options -MultiViews
    </IfModule>

    RewriteEngine On

    # Handle Angular and Vue.js client-side routing
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [L]
</IfModule>

# Security headers for admin
<LocationMatch "^/admin">
    Header always set X-Frame-Options DENY
    Header always set X-Content-Type-Options nosniff
    Header always set X-XSS-Protection "1; mode=block"
</LocationMatch>
```

## Step 9: SSL Configuration (Production)

### Let's Encrypt with Certbot
```bash
sudo apt-get install certbot python3-certbot-nginx
sudo certbot --nginx -d admin.dreamjournal.com
```

### Update Nginx for HTTPS
```nginx
server {
    listen 443 ssl http2;
    server_name admin.dreamjournal.com;
    
    ssl_certificate /etc/letsencrypt/live/admin.dreamjournal.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/admin.dreamjournal.com/privkey.pem;
    
    # Rest of configuration...
}

# Redirect HTTP to HTTPS
server {
    listen 80;
    server_name admin.dreamjournal.com;
    return 301 https://$server_name$request_uri;
}
```

## Step 10: Testing

### Run Tests
```bash
# Run all tests
php artisan test

# Run admin-specific tests
php artisan test --group=admin

# Run with coverage
php artisan test --coverage
```

### Manual Testing Checklist
- [ ] Can access `/admin` panel
- [ ] Can login with super admin credentials
- [ ] User management functions work
- [ ] Community moderation features work
- [ ] Ads configuration saves correctly
- [ ] Analytics dashboard loads
- [ ] Audit logging is working
- [ ] Export functions work
- [ ] GDPR data export/delete works

## Step 11: Security Hardening

### File Permissions
```bash
# Set ownership
sudo chown -R www-data:www-data /path/to/dreamjournal/backend

# Set permissions
find /path/to/dreamjournal/backend -type f -exec chmod 644 {} \;
find /path/to/dreamjournal/backend -type d -exec chmod 755 {} \;
chmod -R ug+rwx storage bootstrap/cache
```

### Environment Security
```bash
# Protect .env file
chmod 600 .env
chown www-data:www-data .env

# Remove example files in production
rm .env.example
```

### Database Security
```sql
-- Create dedicated database user
CREATE USER dreamjournal_admin WITH PASSWORD 'secure_password';
GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO dreamjournal_admin;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO dreamjournal_admin;
```

## Step 12: Monitoring Setup

### Log Monitoring
```bash
# Install log rotation
sudo logrotate -d /etc/logrotate.d/dreamjournal

# Create logrotate config
cat > /etc/logrotate.d/dreamjournal << EOF
/path/to/dreamjournal/backend/storage/logs/*.log {
    daily
    missingok
    rotate 52
    compress
    notifempty
    create 644 www-data www-data
    postrotate
        /usr/bin/systemctl reload php8.3-fpm
    endscript
}
EOF
```

### Cron Jobs
```bash
# Edit crontab
crontab -e

# Add Laravel scheduler
* * * * * cd /path/to/dreamjournal/backend && php artisan schedule:run >> /dev/null 2>&1

# Add admin-specific cleanup jobs
0 2 * * * cd /path/to/dreamjournal/backend && php artisan admin:cleanup-audit-logs
0 3 * * * cd /path/to/dreamjournal/backend && php artisan cache:clear
```

## Step 13: Backup Configuration

### Database Backup Script
```bash
#!/bin/bash
# /usr/local/bin/backup-dreamjournal.sh

DATE=$(date +%Y%m%d_%H%M%S)
BACKUP_DIR="/backups/dreamjournal"
DB_NAME="dreamjournal"

mkdir -p $BACKUP_DIR

# Database backup
pg_dump $DB_NAME | gzip > $BACKUP_DIR/db_backup_$DATE.sql.gz

# Files backup
tar -czf $BACKUP_DIR/files_backup_$DATE.tar.gz /path/to/dreamjournal/backend/storage

# Cleanup old backups (keep 30 days)
find $BACKUP_DIR -name "*.gz" -mtime +30 -delete
```

### Schedule Backups
```bash
# Daily backups at 1 AM
0 1 * * * /usr/local/bin/backup-dreamjournal.sh
```

## Step 14: Post-Installation Verification

### Check System Status
```bash
# Check services
systemctl status nginx
systemctl status php8.3-fpm
systemctl status postgresql
systemctl status redis
systemctl status supervisor

# Check logs
tail -f storage/logs/laravel.log
tail -f /var/log/nginx/error.log
```

### Admin Panel Health Check
```bash
# Test admin endpoints
curl -H "Accept: application/json" http://localhost/api/admin/system/status
curl -H "Accept: application/json" http://localhost/api/config/public
```

## Troubleshooting

### Common Issues

#### 500 Internal Server Error
```bash
# Check Laravel logs
tail -f storage/logs/laravel.log

# Check web server logs
tail -f /var/log/nginx/error.log

# Check file permissions
ls -la bootstrap/cache/
ls -la storage/logs/
```

#### Admin Panel Not Loading
```bash
# Clear caches
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Regenerate autoloader
composer dump-autoload
```

#### Database Connection Issues
```bash
# Test database connection
php artisan tinker
>>> DB::connection()->getPdo();

# Check database user permissions
psql -U dreamjournal_admin -d dreamjournal -c "\dt"
```

#### Queue Jobs Not Processing
```bash
# Check supervisor status
sudo supervisorctl status

# Restart workers
sudo supervisorctl restart dreamjournal-worker:*

# Check failed jobs
php artisan queue:failed
```

#### Redis Connection Issues
```bash
# Test Redis connection
redis-cli ping

# Check Redis configuration
cat /etc/redis/redis.conf | grep bind
```

## Production Deployment Checklist

### Pre-Deployment
- [ ] All tests pass
- [ ] Database migrations reviewed
- [ ] Environment configuration updated
- [ ] SSL certificates installed
- [ ] Backup systems configured
- [ ] Monitoring systems setup

### Deployment
- [ ] Deploy code to production
- [ ] Run migrations: `php artisan migrate --force`
- [ ] Seed admin data: `php artisan db:seed AdminSeeder --force`
- [ ] Clear and cache configs: `php artisan optimize`
- [ ] Restart queue workers
- [ ] Restart web server

### Post-Deployment
- [ ] Test admin panel access
- [ ] Verify all major features work
- [ ] Check error logs
- [ ] Monitor system performance
- [ ] Notify team of successful deployment

## Support

For issues not covered in this guide:

1. Check the main README.md for detailed feature documentation
2. Review Laravel logs in `storage/logs/`
3. Check system logs for web server and database errors
4. Verify all environment variables are set correctly
5. Ensure all required services are running

---

**Note**: Always test the setup process in a staging environment before deploying to production.