# TAR UMT Facility Booking (frontend)

The screens for our BMIT3173 facility booking system, built from the Figma "Night Court v2" design.

Most screens are still Blade + Bootstrap 5.3 previews with dummy data. Registration, email-code verification, member login, admin login and logout now use the database. Booking, facility and payment actions are still previews.

## Run it

You need PHP 8.3+, Composer and Node 22+.

```bash
cd TARUMT_FBS
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed    # after starting MySQL and creating tarumt_fbs (or load database/sql/fbs.sql instead, see below)
npm ci
npm run build        # or keep `npm run dev` running in a second terminal while you edit
php artisan serve
```

Then open http://localhost:8000.

`.env.example` has the team MySQL settings (`DB_CONNECTION=mysql`, database `tarumt_fbs`, user `root`, empty password). Start MySQL and create that database before running registration or login. The default `MAIL_MAILER=log` writes registration codes to `storage/logs/laravel.log` for local development. Public signup never creates admin accounts; an existing admin record is required for admin login.

Two `.env` lines must stay set (both are already in `.env.example`):

- `MODULE_API_KEY=local-dev-key` (any non-empty value): the modules call each other's web services on the same app, and the payment status service rejects calls without this key.
- `PHP_CLI_SERVER_WORKERS=4`: the app calls its own `/api` routes, so a single-worker `php artisan serve` waits on itself and the page hangs.

The seed creates demo logins `demo@student.tarc.edu.my` (member) and `admin@tarc.edu.my` (admin), both with password `password`.

### Load the database from the SQL script

`database/sql/fbs.sql` creates the `tarumt_fbs` database, all tables and the same seed data as `php artisan migrate --seed`. Load it with `mysql -u root < database/sql/fbs.sql` (it drops and recreates each table, so only run it on a database you can wipe).

### Send verification codes with Resend

The project includes Laravel's Resend mail transport. To receive real verification emails:

1. Create a [Resend account](https://resend.com/) and a [sending API key](https://resend.com/api-keys). Keep the key out of Git and chat.
2. For an initial test, use `onboarding@resend.dev` as the sender and register with the email address on your Resend account. Resend's test sender can deliver only to that address. To email other people, [add and verify a domain](https://resend.com/domains) in Resend, then use an address on that domain as the sender.
3. Stop the running `php artisan serve` process. In a new PowerShell terminal in `TARUMT_FBS`, run the following. Replace the sender address with your verified-domain address when you have one. These settings apply only to this terminal and do not change `.env`.

```powershell
$env:MAIL_MAILER = 'resend'
$env:RESEND_API_KEY = [System.Net.NetworkCredential]::new('', (Read-Host 'Resend API key' -AsSecureString)).Password
$env:MAIL_FROM_ADDRESS = 'onboarding@resend.dev'
$env:MAIL_FROM_NAME = 'TAR UMT Facility Booking'
php artisan config:clear
php artisan serve
```

Open http://localhost:8000/register and request a new code. For the first test, choose **Public** if your Resend account email is not a TAR UMT campus address. If sending fails, check the error shown by Laravel and the [Resend email logs](https://resend.com/emails). Each teammate needs their own local Resend settings if they want inbox delivery; the default log mailer remains available without a Resend account.

### No PHP on your laptop? Use Docker

The commands below preview the public screens only. Registration and login also need a reachable MySQL database.

Run these from the folder that contains `TARUMT_FBS/`:

```bash
docker run --rm -v "$PWD/TARUMT_FBS":/app -w /app composer:2 composer install
docker run --rm -v "$PWD/TARUMT_FBS":/app -w /app php:8.3-cli sh -c "cp -n .env.example .env; php artisan key:generate"
docker run --rm -v "$PWD/TARUMT_FBS":/app -w /app node:22 sh -c "npm install && npm run build"
docker run --rm -p 8000:8000 -v "$PWD/TARUMT_FBS":/app -w /app php:8.3-cli php artisan serve --host=0.0.0.0 --port=8000
```

Run the tests the same way: `docker run --rm -v "$PWD/TARUMT_FBS":/app -w /app php:8.3-cli php artisan test`. `ScreensTest` checks that every route returns 200.

Payment reminders (M4): run `CACHE_STORE=file php artisan schedule:work` to send them automatically every hour (the scheduler needs a cache, and we have no cache table).
Or send them once by hand with `php artisan payments:remind`.

## Where things are

Views are split into one folder per module, so each person mostly works in their own folder:

| Folder (`resources/views/`) | Module | Owner |
| --- | --- | --- |
| `shared/` | Landing, login, register, home (S.01-S.08) | whole team |
| `member/` | M1 Member & Access (admin screens in `member/admin/`) | Pee Yong Qin |
| `facility/` | M2 Facility & Schedule (`facility/admin/`) | Ching Yong Le |
| `booking/` | M3 Booking & Queue (`booking/admin/`) | Low Jwen Siong |
| `payment/` | M4 Payment & Reporting (`payment/admin/`) | Koh Kai Minn |

Other shared files:

- `resources/views/layouts/`: `member` (icon rail with Home, Facilities, Bookings, Matches and Payments, bottom nav on phones; there is no Events tab, event requests start on a facility page and their status sits under Bookings), `admin` (sidebar, offcanvas under 992px), `guest` (split login pages).
- `resources/scss/theme.scss`: the whole theme. Figma colours as Sass variables, Bootstrap overrides, then short custom classes for what Bootstrap can't do (ticket, slot grid, rail, chips, dropdown, card stack, money rows). Module-only CSS sits at the end in a `// ===== M<n> ... =====` block.
- `resources/js/app.js`: Bootstrap JS, the countdown chip, the `<x-dropdown>` picker and the slot picker (put `data-slot-grid` on the box around a slot grid). Page-only JS goes in a small `@push('scripts')` block.
- `routes/web.php`: one `Route::view()` per screen. Route name = view name.

Every file we wrote starts with an author comment naming the owner and module, for example `{{-- Author: Low Jwen Siong (M3 Booking & Queue) --}}` in Blade or `/** Author: Koh Kai Minn (M4 Payment & Reporting) */` after `<?php`. Shared files (layouts, components, routes, theme) say `TAR UMT FBS team (M1-M4)`. Untouched Laravel defaults (most of `config/`, `public/index.php`) have no header.

### Components (`resources/views/components/`)

- `<x-status-badge type="confirmed" label="optional" />`: type is a booking status (`confirmed`, `pending`, `checked-in`, `no-show`, `cancelled`, `on-hold`), a payment status (`paid`, `partly-paid`, `unpaid`, `refunded`, `failed`), a role (`student`, `staff`, `alumni`, `public`), a mode (`unit-based`, `shared`, `peak`), or a plain colour with your own label (`success`, `warning`, `danger`, `info`, `neutral`). Use it instead of writing `<span class="pill ...">` by hand.
- `<x-slot-cell state="free" time="19:00" label="optional" />`: state is `free`, `selected`, `booked`, `closed`, `unreleased` or `shared`.
- `<x-ticket facility venue start end court check-in-by code status />`, plus optional `players`, `paid`, `date` and `layout="vertical"` (big QR block, used on 3.07 and the phone My Bookings).
- `<x-dropdown label="Month" name="month" :options="$months" selected="..." id="..." />`: use it instead of a native `<select>` (a Bootstrap dropdown with a hidden input that carries the value).

CSS helpers in `theme.scss` that the pages share:

- `.card-stack`: a column of cards. Put it on a column next to another column and the last card grows, so both columns end on one line.
- `.money-row` with `.money-row-amount` (and `.money-row-3` for a badge column): label on the left, amount right-aligned, so amounts line up down a list.
- Side-by-side cards use `h-100`. Main two-column splits are `col-lg-*` on member pages and `col-xl-*` on admin pages (the sidebar takes 256px).

The member layout shows the signed-in user's name and initials. Guests see no avatar.

## Add a screen

1. Add a route in `routes/web.php`, for example `Route::view('/bookings/history', 'booking.history')->name('booking.history');`
2. Create `resources/views/booking/history.blade.php`:

```blade
{{-- Author: Low Jwen Siong (M3 Booking & Queue) --}}
@extends('layouts.member')

@section('title', 'Booking history')

@php
    // Dummy data until the backend exists
    $bookings = [['Badminton Court 2', 'Mon 23 Nov', '19:00']];
@endphp

@section('content')
    <h1 class="mb-4">Booking history</h1>
@endsection
```

3. `ScreensTest` picks up new `Route::view()` routes by itself.
4. Use Bootstrap classes first. Only add CSS to `theme.scss` when Bootstrap can't do it, and no inline `style=""` except background image URLs.

## Next: backend

- Replace the remaining `Route::view()` previews with controller actions that load real data. The `@php` dummy arrays at the top of each view show what data the view needs.
- Connect booking, facility, payment and profile screens to their Eloquent models.
- Web services between modules: every request carries `requestID` and `timeStamp`, every response returns `status` and `timeStamp`.
- Look for `TODO backend` comments in the views (QR images, CSV export, form posts with `@csrf`).

---

The rest of this file is Laravel's default README.

<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
