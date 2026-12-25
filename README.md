# 1now Sync Desk

A small Laravel and SQLite demo for a Turo calendar sync clash. It gives a small rental operator one place to spot overlapping reservations, work a replacement plan, keep a case history, and verify the result with a simulated fresh sync.

## Run locally

Requirements: PHP 8.3+ with PDO SQLite enabled, Composer, and a recent Node.js/npm installation if you want to rebuild frontend assets.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
```

Set `DB_CONNECTION=sqlite` in `.env`. If your PHP setup needs a file path, set `DB_DATABASE=/absolute/path/to/database/database.sqlite`.

```bash
php artisan migrate:fresh --seed
php artisan serve --port=8005
```

Open `http://127.0.0.1:8005`. The app is designed to work without a frontend build; the demo screens use small inline styles.

## Demo paths

- **Urgent, replacement available:** the first two reservations overlap on the same Toyota, with pickup less than two hours away. Open the case, save or copy the draft into the normal renter conversation, record acceptance, assign a free replacement, and run a fresh simulated sync. The case closes only when those checks pass.
- **No replacement available:** another pair overlaps on a Honda while the remaining fleet cars have reservations covering that window. Escalate the case. A decline or no reply also leaves it open for follow-up.
- **Availability changes:** replacement availability is checked again during assignment. If the selected car has since become booked, the action is rejected and the case remains open.
- **Sync still conflicted:** the fresh sync records the result and timestamp; a detected clash leaves the case open.

## Scope and assumptions

- All records are fictional and created by `DatabaseSeeder`.
- Turo sync, renter communication, and support escalation are simulated. No external connection or message is sent.
- Time ranges overlap when one booking starts before the other ends and ends after the other starts. A replacement must be free for the whole reservation.
- A case closes only after the affected booking is moved, renter acceptance is recorded, and a fresh sync finds no overlapping confirmed booking.
- The app has no login, payments, real messaging, or deployment setup.

## Stack

Laravel 13, PHP 8.5, SQLite, and Blade.
