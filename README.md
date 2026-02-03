<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

# CompressorForge Pro & KyNet Image Optimizer

A production-grade image optimization platform featuring a Laravel/Inertia web app and a WordPress plugin.

## Features

### Web App
- **Professional Optimization**: Support for JPEG, PNG, WebP, AVIF, and GIF.
- **Advanced Control**:
  - Resize (Fit, Cover, Stretch, Pad)
  - Color Profile Management (sRGB conversion)
  - Metadata Stripping (Privacy by default)
- **Comparison UI**: Interactive "Before/After" slider to verify quality.
- **Smart Queue**: Deduplication ensures identical files aren't processed twice.
- **History & Session Management**: Track your work with Guest and User support.
- **ZIP Download**: Download all optimized assets in one click.

### WordPress Plugin (KyNet)
- **Seamless Integration**: Connects to the platform via secure API.
- **Auto-Optimize**: Optimizes images on upload.
- **Bulk Optimizer**: Scan and process your existing Media Library.
- **Safety First**: "Restore Original" functionality keeps backups safe.
- **Background Processing**: Uses WP Cron for non-blocking performance.

## Dev Commands

- **Start Dev Server**: `npm run dev` (frontend) and `php artisan serve` (backend)
- **Run Queue Worker**: `php artisan queue:work`
- **Run Tests**: `php artisan test`
- **Lint/Format**: `vendor/bin/pint`

## Setup

1. `composer install`
2. `npm install`
3. `cp .env.example .env`
4. `php artisan key:generate`
5. `php artisan migrate`
6. `php artisan storage:link`

## Architecture

- **Web App**: Laravel 11 + Inertia.js + Vue 3 + Tailwind CSS
- **Plugin**: WordPress plugin in `wp-plugin/` directory
- **Engine**: Intervention Image v3 driven optimization
