# Deployment Guide

---

## Stack (Production)

| Layer | Technology |
|-------|-----------|
| Server | DigitalOcean Droplet (Ubuntu 24.04) |
| Web server | Nginx |
| PHP | PHP 8.2-FPM |
| Database | MySQL 8 |
| Cache / Queue | Redis |
| SSL | Let's Encrypt (Certbot) |
| Process manager | Supervisor (queue worker) |
| CI/CD | GitHub Actions |

---

## Environment Variables (Production)

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=booking
DB_USERNAME=booking_user
DB_PASSWORD=

CACHE_DRIVER=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis

REDIS_HOST=127.0.0.1
REDIS_PORT=6379

MAIL_MAILER=smtp
MAIL_HOST=
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=noreply@yourdomain.com
MAIL_FROM_NAME="Schedula"

SANCTUM_STATEFUL_DOMAINS=yourdomain.com
```

---

## GitHub Actions CI

`.github/workflows/ci.yml` (to be created in Phase 3):

```yaml
name: CI
on: [push, pull_request]
jobs:
  test:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: shivammathur/setup-php@v2
        with: { php-version: '8.2' }
      - run: composer install
      - run: cp .env.example .env && php artisan key:generate
      - run: touch database/database.sqlite
      - run: php artisan migrate
      - run: php artisan test
```

---

## GitHub Actions CD

`.github/workflows/deploy.yml` (to be created in Phase 3):

```yaml
name: Deploy
on:
  push:
    branches: [main]
jobs:
  deploy:
    runs-on: ubuntu-latest
    steps:
      - uses: appleboy/ssh-action@master
        with:
          host: ${{ secrets.DROPLET_HOST }}
          username: ${{ secrets.DROPLET_USER }}
          key: ${{ secrets.DROPLET_SSH_KEY }}
          script: |
            cd /var/www/schedula-backend
            git pull origin main
            composer install --no-dev --optimize-autoloader
            php artisan migrate --force
            php artisan config:cache
            php artisan route:cache
            php artisan view:cache
            sudo systemctl reload php8.2-fpm
            sudo supervisorctl restart schedula-worker
```

---

## Nginx Config

```nginx
server {
    listen 80;
    server_name yourdomain.com;
    root /var/www/schedula-backend/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

---

## Supervisor (Queue Worker)

```ini
[program:schedula-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/schedula-backend/artisan queue:work redis --sleep=3 --tries=3
autostart=true
autorestart=true
numprocs=1
redirect_stderr=true
stdout_logfile=/var/www/schedula-backend/storage/logs/worker.log
```

---

## First Deploy Checklist

- [ ] Provision Ubuntu 24.04 droplet
- [ ] Install PHP 8.2, MySQL, Redis, Nginx, Supervisor
- [ ] Clone repo to `/var/www/schedula-backend`
- [ ] Set `.env` with production values
- [ ] Run `composer install --no-dev --optimize-autoloader`
- [ ] Run `php artisan key:generate`
- [ ] Run `php artisan migrate --seed`
- [ ] Set up Nginx config + SSL (Certbot)
- [ ] Set up Supervisor for queue worker
- [ ] Add GitHub secrets: `DROPLET_HOST`, `DROPLET_USER`, `DROPLET_SSH_KEY`
- [ ] Push to `main` — verify CI passes and CD deploys
