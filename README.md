# LMS

A Learning Management System built with Laravel 13 and Laravel Breeze (Blade + Tailwind).

## Requirements

- PHP 8.3+
- Composer
- Node.js 20+ and npm

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm install && npm run build
php artisan serve
```

Then open http://localhost:8000, register an account, and you'll land on the dashboard.

For development with hot reloading, run `composer run dev`.

## Tests

```bash
php artisan test
```
