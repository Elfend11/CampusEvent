# CampusEvent Local UAS Demo Guide

Date verified: 2026-12-13

This guide is for a fictional, local-only presentation database. It does not
configure or validate staging or production.

## Safety boundary

- Use only MySQL on loopback and database `campusevent_demo`.
- Keep the operational `campusevent` database untouched. The seeders refuse that
  database, but verify the active `DB_DATABASE` before running commands.
- Never use `migrate:fresh`, `db:wipe`, `truncate`, or a database reset for this
  demo. `php artisan migrate` only applies pending migrations.
- The presentation seeder is additive and idempotent. If the three marked demo
  events already exist, it leaves the existing demo data unchanged. Do not rerun
  it as a reset after the demo has been used.
- Bind local services to loopback. Demo passwords are public test fixtures and
  must not be reused outside this local database.

## Prepare the database

Create `campusevent_demo` only if it does not already exist. If that database
already contains a used demo and a clean baseline is needed, create a separate
allow-listed database such as `campusevent_demo_uas` and set `DB_DATABASE` to
that name; do not drop or reset the existing demo database.

```sql
CREATE DATABASE campusevent_demo
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
```

In a PowerShell terminal, configure the local backend environment. Keep database
username and password in the ignored `backend/.env`; do not print or commit
them.

```powershell
Set-Location .\backend
$env:APP_ENV = 'local'
$env:APP_URL = 'http://localhost:8002'
$env:FRONTEND_URL = 'http://localhost:5174'
$env:DB_CONNECTION = 'mysql'
$env:DB_HOST = '127.0.0.1'
$env:DB_PORT = '3306'
$env:DB_DATABASE = 'campusevent_demo'
$env:SANCTUM_STATEFUL_DOMAINS = 'localhost:5174,127.0.0.1:5174,localhost:8002,127.0.0.1:8002'
$env:SESSION_DOMAIN = 'localhost'
$env:SESSION_SECURE_COOKIE = 'false'
$env:SESSION_SAME_SITE = 'lax'
$env:SESSION_DRIVER = 'file'
$env:QUEUE_CONNECTION = 'sync'
$env:MAIL_MAILER = 'log'
php artisan config:clear
php artisan migrate
php artisan db:seed --class=DemoPresentationSeeder
php artisan serve --host=127.0.0.1 --port=8002
```

`DemoPresentationSeeder` calls the guarded account seeder. The 25 migrations
must show `Ran`; the seeder should report 14 accounts, 2 organizations, 3
events, 17 registrations/tickets, 9 paid payments, 1 check-in, and 1 pending
organization application on a newly prepared database. Existing demo activity
increases those counts and is deliberately preserved.

## Start the frontend

In another PowerShell terminal:

```powershell
Set-Location .\frontend
$env:CAMPUS_EVENT_API_PROXY_TARGET = 'http://127.0.0.1:8002'
npm run dev -- --host 127.0.0.1 --port 5174 --strictPort
```

Open `http://localhost:5174` (use `localhost` consistently for the session
cookie). Check the API through the proxy at
`http://localhost:5174/api/v1/health`. Keep the API, frontend, and browser
origins aligned with the Sanctum and session settings above.

## Fictional demo accounts

These credentials are seeded in `backend/database/seeders/DemoAccountsSeeder.php`
and work only with the local demo database:

| Context | Login | Password |
|---|---|---|
| Admin | `admin@campusevent.test` | `Admin123!` |
| User | `user@campusevent.test` | `User123!` |
| CIO | `cio@campusevent.test` | `Cio123!` |
| Staff | `staff@campusevent.test` | `Staff123!` |
| Student fixtures | `student01@campusevent.test` through `student10@campusevent.test` | `Student123!` |

CIO and Staff access is based on organization membership and accepted event
assignment/invitation, not a synthetic global role. The Staff fixture is assigned
to `Campus Celebration - Ongoing`.

## Seeded scenarios

On a new demo database:

| Event | Capacity | Initial state | Demonstrates |
|---|---:|---|---|
| Campus Celebration - Ongoing | 20 | 2 sold; active, used, and void ticket examples | Event discovery, ticket lifecycle, Staff workspace/check-in |
| Student Leadership Workshop - 1 Seat Left | 10 | 9 sold; 1 seat available; 9 paid simulations | Paid registration and near-capacity state |
| Campus Music Forum - Sold Out | 5 | 5 sold; 0 available | Sold-out UI |

The database used for the 2026-12-13 browser run is already changed by that
intentional demo activity: it has 19 registrations/tickets, 10 payments, and 2
check-ins. The ongoing event has 3 sold, 4 registration rows (one cancelled),
2 used tickets, and 1 void ticket. The paid event is now full at 10/10. The
sold-out event remains 5/5. These are current demo results, not the initial
seeder baseline.

## Email and camera

The local demo uses `MAIL_MAILER=log` and a synchronous queue. No external email
is sent; OTP delivery and production SMTP are not validated by this guide.
Physical camera/QR scanning requires a camera-capable browser and permission.
The recorded check-in used a valid token pasted into the Staff UI; it is not
evidence of camera testing.
