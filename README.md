# CampusEvent

Integrated Campus Event & Ticketing Management System.

- `backend/` — Laravel 12 REST API (PHP 8.2+, MySQL InnoDB, Sanctum cookie-based SPA auth)
- `frontend/` — Vue.js 3 + Vite + Pinia + Axios
- `docs/` — REQUIREMENTS, ARCHITECTURE, RULES, TASKS, HARD_PROBLEM, DEMO, PORTFOLIO, DEPLOYMENT, and the UAS demo package

## Requirements

- PHP 8.2 or newer. Laravel 12, Sanctum 4, PHPUnit 11, and Symfony 7.4 all declare
  `^8.2`/`>=8.2`; this repository was verified on PHP 8.5.5. Validate any other
  runtime with the backend test suite before claiming support for it.
- PHP extensions: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`,
  `json`, `bcmath`, `curl`, `fileinfo`
- Composer 2.x
- Node.js 24 (verified) and npm; Vite 8 requires a modern Node.js release
- MySQL 8.x (InnoDB)

Backend and frontend have their own setup notes in
[`backend/README.md`](backend/README.md) and [`frontend/README.md`](frontend/README.md).
Deployment and operational requirements are in
[`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md). No production deployment has been
performed or verified from this repository.

## Backend setup

```sh
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Configure the database credentials in `backend/.env`. For email OTP delivery,
set the Gmail SMTP values in `backend/.env` (use a Google App Password, never the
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
```

Gmail SMTP setup:

1. Enable 2-Step Verification on the Gmail account that will send OTP emails.
2. Open Google's App Password page and create a password named for CampusEvent.
3. Set `MAIL_USERNAME` to the full Gmail address.
4. Set `MAIL_PASSWORD` to the 16-character Google App Password. Do not use the
   normal Google account password.
5. Set `MAIL_FROM_ADDRESS` to the same Gmail address to avoid sender mismatch.
6. Run `php artisan config:clear` after changing mail values.
7. Start with Mailtrap or Laravel's `array`/`log` mailer for local testing if real
   Gmail delivery is not needed. Do not commit the real credentials.

Optional OTP policy overrides:

```dotenv
EMAIL_OTP_EXPIRES_MINUTES=10
EMAIL_OTP_RESEND_COOLDOWN_SECONDS=60
EMAIL_OTP_MAX_ATTEMPTS=5

SEED_SUPER_ADMIN_NAME="Super Admin CampusEvent"
SEED_SUPER_ADMIN_EMAIL="your-admin@gmail.com"
SEED_SUPER_ADMIN_PASSWORD="your-local-admin-password"
```

`SEED_SUPER_ADMIN_PASSWORD` must be configured only in `backend/.env` and must not
be committed. These variables create or update exactly one idempotent
`SUPER_ADMIN`. Separate fictional demo accounts are created only by the guarded
demo seeder on a safe local demo database.

Create the databases and set the credentials in `backend/.env`:

```sql
CREATE DATABASE campusevent CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE campusevent_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```sh
php artisan migrate
php artisan db:seed
php artisan serve --host=127.0.0.1 --port=8001
```

The backend port must match the Vite proxy in `frontend/vite.config.js`, which
targets `http://localhost:8001`. If you prefer port 8000, change both the
`artisan serve` command and the proxy target together.

`DatabaseSeeder` creates the environment-based Super Admin and then runs
`DemoAccountsSeeder`. Demo accounts are fictional and restricted to a local
loopback `campusevent_demo*` database (or the isolated `campusevent_test*`
database in tests). `DemoPresentationSeeder` adds the marked presentation
scenarios only to that same safe target. These seeders are not production
provisioning tools.

Students can create their own account from the frontend registration page
(`/register`), which calls `POST /api/v1/auth/register`. Registration does not
log the user in. A six-digit OTP is emailed and must be entered at
`/verify-email`; only verified accounts can log in.

Authentication endpoints:

- `POST /api/v1/auth/register` — create an unverified student account and send OTP.
- `POST /api/v1/auth/verify-otp` — verify the email with the OTP.
- `POST /api/v1/auth/resend-otp` — resend the OTP after the cooldown.
- `POST /api/v1/auth/login` — rejected with `403 EMAIL_UNVERIFIED` until verified.
- `POST /api/v1/auth/logout` and `GET /api/v1/auth/user` — session endpoints.

Accounts created by an administrator through `POST /api/v1/users` are treated as
trusted and marked verified immediately. Accounts that existed before email
verification was enabled are backfilled as verified by migration.

## Frontend setup

```sh
cd frontend
npm install
npm run dev
```

The Vite dev server runs on `http://localhost:5173` and proxies `/api` and
`/sanctum` to `http://localhost:8001`.

## Health check

```sh
curl http://127.0.0.1:8001/api/v1/health
```

## Tests

```sh
cd backend
php artisan test
```

### Concurrency and hard-problem tests

These tests run against a real MySQL InnoDB database and spawn concurrent OS
processes. See `docs/HARD_PROBLEM.md` for the full diagnostic and measured
evidence, and `docs/DEMO.md` for a presentation-ready walkthrough.

```sh
cd backend
php tests/Concurrency/run.php          # 100 registrations for 5 tickets (paid and free)
php tests/Concurrency/run_payment.php  # concurrent confirmations of one payment
php tests/Concurrency/run_checkin.php  # concurrent scans of one QR token
php tests/Concurrency/run_expiry.php   # concurrent reservation expiration
php tests/Concurrency/run_capacity.php # concurrent registrations vs. capacity updates
php tests/Concurrency/run_overselling.php # 95 already sold, then 100 requests for the last 5
```

Each runner creates its own uniquely named temporary database
(`campusevent_test_<Ymd_His>_<12 hex>`), applies migrations there, uses a file barrier to
release all worker processes at once, and drops only the database it created. The runner
refuses non-`campusevent_test_*` names, refuses non-loopback hosts except the `mysql`
CI service alias, requires `APP_ENV` to be `local`, `testing`, or `ci`, and never runs
`DROP DATABASE IF EXISTS`. The development database is not modified. See `docs/HARD_PROBLEM.md` for the measured evidence.

The runnable local UAS walkthrough, fictional accounts, test cases, measured
results, and final demo acceptance are in
[`docs/demo/DEMO-GUIDE.md`](docs/demo/DEMO-GUIDE.md). The exact 95-sold/100-request
InnoDB result is in [`docs/demo/OVERSelling-TEST-REPORT.md`](docs/demo/OVERSelling-TEST-REPORT.md).
These documents describe a local demo only; they are not production-readiness
evidence.

The backend PHPUnit suite uses the fixed `campusevent_test` database configured in
`backend/phpunit.xml`. The database name and connection are set there; host, port,
username, and password are read from your local environment or the CI workflow. CI uses
a run-scoped password for its disposable MySQL service; no production database
credentials are committed. Set `DB_HOST`, `DB_PORT`, `DB_USERNAME`, and `DB_PASSWORD`
before running the suite.

### Frontend tests

```sh
cd frontend
npm test          # Vitest + Vue Test Utils, single run
npm run test:watch
```

The suite covers utility formatting/categories, the auth store, countdown behaviour,
router guards, and the event detail, payment, ticket, and check-in views. It runs under
`jsdom` as configured in `frontend/vite.config.js`.

### Frontend build

```sh
cd frontend
npm run build
```

## Dependency audit

```sh
cd backend
composer audit
```

Run this after any Composer change and before a release. The audit is also part
of the CI workflow. Do not upgrade major versions only to silence an advisory;
prefer the patched release within the current major line and re-run the suite.

## Continuous integration

[`.github/workflows/ci.yml`](.github/workflows/ci.yml) runs on push and pull
request:

- backend: Composer install, dependency audit, and `php artisan test` against a
  MySQL 8 service;
- frontend: `npm ci --legacy-peer-deps`, `npm test`, and `npm run build`.

The workflow has been executed successfully on GitHub Actions for commit
`b4e0736` (push run `47331516237` and pull-request run `47331749968`, both jobs
succeeded). Confirm the latest run in GitHub Actions before treating it as
evidence for newer commits.

## Deployment

See [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) for the production checklist:
HTTPS and trusted proxies, Sanctum/cookie configuration, environment secrets,
migrations, scheduler and queue workers, backup/restore, monitoring, and
rollback. No production deployment has been performed or verified.
