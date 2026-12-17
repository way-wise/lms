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

Then open http://localhost:8000. There is no public sign-up: admins add **learners** from
Admin → Learners → Add learner, and each learner gets an email with a link to set their password. The seeder creates the
initial **admin** account and the 30-day "AaaS 101 - Fundamentals of Agent as a Service" course.

## Seeding

`php artisan db:seed` is safe to run on every deploy:

- `AdminUserSeeder` creates the admin from `LMS_ADMIN_EMAIL` / `LMS_ADMIN_PASSWORD` / `LMS_ADMIN_NAME`
  (defaults in `config/lms.php`). The password is only set when the account is first created.
- `AaasCourseSeeder` creates the AaaS 101 course (content in `database/seeders/data/aaas-101.php`)
  and skips it if it already exists, so admin edits are never overwritten.

## Email (Gmail)

Invitations are sent by email. To send through Gmail, create an
[App password](https://myaccount.google.com/apppasswords) (2-Step Verification must be on) and set:

```
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-account@gmail.com
MAIL_PASSWORD="your 16-character app password"
MAIL_FROM_ADDRESS=your-account@gmail.com
```

Locally, the default `MAIL_MAILER=log` writes emails to `storage/logs/laravel.log` instead.

## Laravel Cloud

- Set the Gmail variables above in the environment's settings, and make sure `APP_URL` is the
  site's real address.
- Deploy command: `php artisan migrate --force && php artisan db:seed --force`
- PDF resources are stored on the default filesystem disk. Attach a **private** Cloud Object Storage
  bucket as the environment's default disk so uploads survive deployments.

For development with hot reloading, run `composer run dev`.

## Tests

```bash
php artisan test
```
