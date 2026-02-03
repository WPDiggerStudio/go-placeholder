<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

# CompressorForge Pro & KyNet Image Optimizer

A production-grade image optimization platform featuring a Laravel/Inertia web app and a WordPress plugin.

## Dev Commands

- **Start Dev Server**: `npm run dev` (frontend) and `php artisan serve` (backend)
- **Run Queue Worker**: `php artisan queue:work`
- **Run Tests**: `php artisan test`
- **Lint/Format**: `npm run lint` (if configured) or standard Laravel Pint `vendor/bin/pint`

## Setup

1. `composer install`
2. `npm install`
3. `cp .env.example .env`
4. `php artisan key:generate`
5. `php artisan migrate`

## Architecture

- **Web App**: Laravel 11 + Inertia.js + Vue 3
- **Plugin**: WordPress plugin in `wp-plugin/` directory
- **Engine**: Intervention Image v3 driven optimization
