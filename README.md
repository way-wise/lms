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
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

Then open http://localhost:8000. Registered users are **learners**. The seeder creates the
initial **admin** account and the 30-day "AaaS 101 - Fundamentals of Agent as a Service" course.

## Seeding

`php artisan db:seed` is safe to run on every deploy:

- `AdminUserSeeder` creates the admin from `LMS_ADMIN_EMAIL` / `LMS_ADMIN_PASSWORD` / `LMS_ADMIN_NAME`
  (defaults in `config/lms.php`). The password is only set when the account is first created.
- `AaasCourseSeeder` creates the AaaS 101 course (content in `database/seeders/data/aaas-101.php`)
  and skips it if it already exists, so admin edits are never overwritten.

## Laravel Cloud

- Deploy command: `php artisan migrate --force && php artisan db:seed --force`
- PDF resources are stored on the default filesystem disk. Attach a **private** Cloud Object Storage
  bucket as the environment's default disk so uploads survive deployments.

For development with hot reloading, run `composer run dev`.

## Tests

```bash
php artisan test
```
