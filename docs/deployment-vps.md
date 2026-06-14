# Deployment Guide (VPS)

Recommended stack for OneAuthor production deployment.

## Requirements

- PHP 8.2+
- PostgreSQL 15+ (with pgvector extension)
- Redis (for queues and caching)
- Nginx
- Supervisor (for queue workers and scheduler)

## Server Setup

### 1. Install Dependencies
```bash
apt update && apt install php8.3 php8.3-fpm php8.3-pgsql php8.3-redis php8.3-curl php8.3-mbstring php8.3-xml postgresql redis nginx supervisor
```

### 2. Clone and Install
```bash
git clone <repo> /var/www/oneauthor
cd /var/www/oneauthor
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

### 3. Configure Environment
```env
APP_ENV=production
APP_DEBUG=false
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_DATABASE=oneauthor
DB_USERNAME=oneauthor
DB_PASSWORD=<secure-password>
REDIS_HOST=127.0.0.1
QUEUE_CONNECTION=redis
MAIL_MAILER=smtp
MAIL_HOST=<smtp-host>
MAIL_PORT=587
MAIL_USERNAME=<username>
MAIL_PASSWORD=<password>
AI_DEFAULT_PROVIDER=deepseek
DEEPSEEK_API_KEY=<api-key>
```

### 4. Database Setup
```bash
sudo -u postgres createuser oneauthor -P
sudo -u postgres createdb oneauthor -O oneauthor
sudo -u postgres psql -c "CREATE EXTENSION IF NOT EXISTS vector" oneauthor
php artisan migrate --force
php artisan ai:seed homenestguide
```

### 5. Nginx Config
```nginx
server {
    listen 80;
    server_name homenestguide.com www.homenestguide.com;
    root /var/www/oneauthor/public;
    index index.php;
    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

### 6. Supervisor for Queue
```ini
[program:oneauthor-queue]
command=php /var/www/oneauthor/artisan queue:work --queue=default --sleep=3 --tries=3
user=www-data
numprocs=1
autostart=true
autorestart=true
```

### 7. Scheduler
```bash
# Add to crontab:
* * * * * cd /var/www/oneauthor && php artisan schedule:run >> /dev/null 2>&1
```

## Production Checklist
- [ ] APP_DEBUG=false
- [ ] APP_KEY set
- [ ] PostgreSQL with pgvector
- [ ] Redis running
- [ ] Queue worker via Supervisor
- [ ] Scheduler via cron
- [ ] Nginx configured
- [ ] SSL/TLS via Certbot
- [ ] DEEPSEEK_API_KEY set
- [ ] Mail configured
- [ ] Backups configured
