# Deployment Guide

1. Install PHP dependencies:
   - `composer install --no-interaction --prefer-dist`
2. Install frontend deps:
   - `npm install`
3. Configure environment:
   - `cp .env.example .env`
   - `php artisan key:generate`
   - Set `APP_ENV`, `APP_URL`, `DB_*`, `QUEUE_CONNECTION`, and cache/session drivers.
4. Run migrations:
   - `php artisan migrate --force`
5. Build assets:
   - `npm run build`
6. Start services:
   - App server (nginx/php-fpm or `php artisan serve` for non-prod)
   - Queue worker: `php artisan queue:work --tries=3`
7. Enable monitoring/log shipping using `config/logging.php` channels.

## WordPress Plugin packaging
From repo root:
- `cd wp-plugin && zip -r kynet-image-optimizer.zip kynet-image-optimizer`
Upload ZIP through WP Admin > Plugins.
