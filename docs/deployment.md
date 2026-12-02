# Deployment

## Production Checklist

Before deploying Panelume to production:

```bash
# Optimize Laravel
php artisan optimize
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Build frontend assets
npm ci --production
npm run build

# Run Panelume install
php artisan panelume:install --no-interaction

# Production-optimized autoload
composer install --no-dev --optimize-autoloader
```

## Environment Variables

```dotenv
APP_ENV=production
APP_DEBUG=false

# Cache driver for schema caching (Redis recommended)
CACHE_STORE=redis

# Queue driver for async actions
QUEUE_CONNECTION=redis

# Session driver
SESSION_DRIVER=redis

# Panelume specific
FASTPANEL_PREFIX=admin
FASTPANEL_MODE=full
```

## Web Server Configuration

### Nginx

```nginx
server {
    listen 80;
    server_name admin.example.com;
    root /var/www/my-app/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

### Apache

```apache
<VirtualHost *:80>
    ServerName admin.example.com
    DocumentRoot /var/www/my-app/public

    <Directory /var/www/my-app/public>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/error.log
    CustomLog ${APACHE_LOG_DIR}/access.log combined
</VirtualHost>
```

### Caddy

```caddy
admin.example.com {
    root * /var/www/my-app/public
    php_fastcgi unix//var/run/php/php8.3-fpm.sock
    file_server
}
```

## Deployment Platforms

### Laravel Forge

1. Create a server on Forge (DigitalOcean, AWS, etc.)
2. Install PHP 8.3+, Composer, Node.js 20+, Redis
3. Add the site with your repository
4. Set up the deployment script:

```bash
cd /home/forge/admin.example.com
git pull origin main
composer install --no-dev --optimize-autoloader
npm ci --production && npm run build
php artisan panelume:install --no-interaction
php artisan optimize
```

### Laravel Vapor

Add to `vapor.yml`:

```yaml
id: project-id
name: my-admin
environments:
    production:
        memory: 1024
        cli-memory: 512
        storage: my-admin-storage
        build:
            - 'composer install --no-dev --classmap-authoritative'
            - 'npm ci --production && npm run build'
            - 'php artisan panelume:install --no-interaction'
```

### Docker

```dockerfile
FROM php:8.3-fpm

RUN apt-get update && apt-get install -y \
    libpq-dev libzip-dev unzip curl nodejs npm \
    && docker-php-ext-install pdo pdo_pgsql pdo_mysql zip bcmath

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY . .

RUN composer install --no-dev --optimize-autoloader
RUN npm ci --production && npm run build
RUN php artisan panelume:install --no-interaction
```

```yaml
# docker-compose.yml
services:
  app:
    build: .
    ports:
      - "8000:8000"
    environment:
      APP_ENV: production
      APP_DEBUG: false
      DB_CONNECTION: pgsql
      DB_HOST: db
      DB_DATABASE: fastpanel
      DB_USERNAME: fastpanel
      DB_PASSWORD: secret
      CACHE_STORE: redis
      REDIS_HOST: redis
    depends_on:
      - db
      - redis

  queue:
    build: .
    command: php artisan queue:work --sleep=3 --tries=3
    environment:
      APP_ENV: production
      DB_CONNECTION: pgsql
      DB_HOST: db
      CACHE_STORE: redis
      REDIS_HOST: redis
    depends_on:
      - db
      - redis

  db:
    image: postgres:16
    environment:
      POSTGRES_DB: fastpanel
      POSTGRES_USER: fastpanel
      POSTGRES_PASSWORD: secret

  redis:
    image: redis:7-alpine
```

### Shared Hosting (cPanel / CloudPanel)

1. Upload your Laravel app via Git or FTP
2. Run Composer in the hosting terminal:
   ```bash
   composer install --no-dev --optimize-autoloader
   ```
3. Build frontend assets locally, then upload the `public/build/` directory:
   ```bash
   npm ci --production && npm run build
   ```
4. Run the installer:
   ```bash
   php artisan panelume:install --no-interaction
   ```
5. Point your domain to `public/` directory
6. Set up a cron job for the scheduler:
   ```
   * * * * * php /path-to-app/artisan schedule:run >> /dev/null 2>&1
   ```
7. If using queue workers, set up a persistent job via Hostinger/CloudPanel task manager, or use a第三方 service like Laravel Forge.

## Background Workers

Panelume uses Laravel queues for async actions and exports.

```bash
# Start a queue worker (production)
php artisan queue:work --sleep=3 --tries=3

# Using Supervisor
```

```ini
; /etc/supervisor/conf.d/fastpanel-worker.conf
[program:fastpanel-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/my-app/artisan queue:work --sleep=3 --tries=3
autostart=true
autorestart=true
numprocs=2
user=forge
redirect_stderr=true
stdout_logfile=/var/log/fastpanel-worker.log
```

## Schema Caching

Enable for production:

```bash
php artisan panelume:cache:clear --schema
```

See [caching.md](caching.md) for details.

## Monitoring

- **Laravel Pulse** — monitor queue, cache, and request metrics
- **Horizon** — Redis queue monitoring dashboard
- **Sentry / Flare** — error tracking
- **Oh Dear / Uptime Robot** — uptime monitoring

## Real-Time Notifications (SSE)

SSE requires persistent PHP processes. See [sse-deployment.md](sse-deployment.md) for detailed configuration of FPM, Octane, and Reverb modes.

## Readiness Check

```bash
# Verify the panel responds
curl -s -o /dev/null -w "%{http_code}" http://localhost:8000/admin/login

# Should return 200
```
