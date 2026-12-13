# CampusEvent Backend

Laravel 12 REST API for CampusEvent: authentication, organizations, events,
registration/reservation, simulated payment, e-tickets, check-in, dashboards, and
reports. The SPA frontend lives in [`../frontend`](../frontend).

## Stack

- PHP 8.2+ (verified on PHP 8.5.5; Laravel 12, Sanctum 4, PHPUnit 11, and
  Symfony 7.4 all require PHP 8.2 or newer)
- Laravel 12, Laravel Sanctum 4 (cookie-based SPA auth)
- MySQL 8.x with InnoDB
- Composer 2.x
- PHPUnit 11

## Requirements

- PHP 8.2+ with `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`,
  `json`, `bcmath`, `curl`, and `fileinfo`
- Composer 2.x
- MySQL 8.x (InnoDB)

Do not claim support for a PHP version that has not been run through
`php artisan test` in this repository.

## Local setup

```sh
cd backend
composer install
```

Create the environment file and application key:

```sh
# Windows PowerShell
Copy-Item .env.example .env

# macOS/Linux
cp .env.example .env

php artisan key:generate
```

Configure `backend/.env` for your machine. The important values are:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8001
FRONTEND_URL=http://localhost:5173

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=campusevent
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=false
SESSION_SAME_SITE=lax

SANCTUM_STATEFUL_DOMAINS=localhost:5173,localhost:8000,localhost:8001,127.0.0.1:5173,127.0.0.1:8000,127.0.0.1:8001
```

`FRONTEND_URL` is used by CORS. The Vite dev server in
[`../frontend/vite.config.js`](../frontend/vite.config.js) proxies `/api` and
`/sanctum` to `http://localhost:8001`, so run the backend on port 8001 unless you
change both places together.

Create the databases:

```sql
CREATE DATABASE campusevent CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE campusevent_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Run migrations and the seeder:

```sh
php artisan migrate
php artisan db:seed
```

The database seeder creates or updates the environment-based `SUPER_ADMIN`
account and runs `DemoAccountsSeeder` for the explicitly named development
accounts. Demo accounts are not a production provisioning mechanism.

```dotenv
SEED_SUPER_ADMIN_NAME="Super Admin CampusEvent"
SEED_SUPER_ADMIN_EMAIL=
SEED_SUPER_ADMIN_PASSWORD=
```

Keep those values in `backend/.env` only. Never commit real credentials.

Start the API:

```sh
php artisan serve --host=127.0.0.1 --port=8001
```

Health check:

```sh
curl http://127.0.0.1:8001/api/v1/health
```

## Email OTP

Student self-registration sends a six-digit OTP. For local development you can
use a log or array mailer, or Gmail SMTP with a Google App Password (never the
normal account password):

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-account@gmail.com
MAIL_PASSWORD=your-google-app-password
MAIL_FROM_ADDRESS="your-account@gmail.com"
MAIL_FROM_NAME="${APP_NAME}"

EMAIL_OTP_EXPIRES_MINUTES=10
EMAIL_OTP_RESEND_COOLDOWN_SECONDS=60
EMAIL_OTP_MAX_ATTEMPTS=5
```

Run `php artisan config:clear` after changing mail values.

## Tests

The backend suite uses MySQL, not SQLite, because reservation, locking, and
rollback behaviour must run against InnoDB. `phpunit.xml` fixes the test
database name to `campusevent_test`; connection credentials come from the
environment.

```sh
php artisan test
```

Dependency audit:

```sh
composer audit
```

Concurrency and hard-problem checks (real MySQL, concurrent OS processes):

```sh
php tests/Concurrency/run.php
php tests/Concurrency/run_payment.php
php tests/Concurrency/run_checkin.php
php tests/Concurrency/run_expiry.php
php tests/Concurrency/run_capacity.php
php tests/Concurrency/run_overselling.php
```

Each runner creates a unique temporary database
(`campusevent_test_<Ymd_His>_<12 hex>`), migrates it, releases all workers
through a file barrier, and drops only the database it created. It refuses
non-`campusevent_test_*` names and non-loopback hosts (except the `mysql` CI
service alias), requires `APP_ENV` to be `local`, `testing`, or `ci`, and never
runs `DROP DATABASE IF EXISTS`. The development database is not modified.

`run_overselling.php` is the exact presentation case: it seeds an isolated event
with capacity 100 and 95 confirmed registrations, then releases 100 distinct
worker processes against the remaining five tickets. It persists per-request
results under `storage/app/concurrency/`; see
[`../docs/demo/OVERSelling-TEST-REPORT.md`](../docs/demo/OVERSelling-TEST-REPORT.md).

See [`../docs/HARD_PROBLEM.md`](../docs/HARD_PROBLEM.md) for the diagnostic and
recorded evidence. These are separate from the PHPUnit suite and are not run by
the default CI job.

## Scheduler and queue

Reservations expire after ten minutes. `routes/console.php` schedules
`registrations:expire` every minute, so a deployment needs a scheduler entry:

```sh
* * * * * cd /path/to/backend && php artisan schedule:run >> /dev/null 2>&1
```

`QUEUE_CONNECTION=database` by default, so run a queue worker if queued jobs are
introduced:

```sh
php artisan queue:work --tries=1
```

See [`../docs/DEPLOYMENT.md`](../docs/DEPLOYMENT.md) for production details.

## Project layout

- `app/Http/Controllers`, `Requests`, `Middleware`, `Resources` — HTTP layer
- `app/Models` — Eloquent models and relations
- `app/Services` — registration, payment, ticket, check-in, and report logic
- `app/Enums`, `app/Policies` — status and authorization rules
- `routes/api.php`, `routes/console.php` — API and scheduled commands
- `database/migrations`, `factories`, `seeders`
- `tests/Feature`, `tests/Unit`, `tests/Concurrency`

Business rules and the transaction model are documented in
[`../docs/REQUIREMENTS.md`](../docs/REQUIREMENTS.md) and
[`../docs/ARCHITECTURE.md`](../docs/ARCHITECTURE.md).

## Security notes

- `.env` is ignored by Git; commit only `.env.example` placeholders.
- Production requires `APP_DEBUG=false`, HTTPS, secure cookies, restricted CORS,
  and a least-privilege database user.
- Run `composer audit` after dependency changes. Do not perform a major upgrade
  only to silence an advisory; use the patched release in the current major line
  and re-run the suite.
