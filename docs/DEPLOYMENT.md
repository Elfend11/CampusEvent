# CampusEvent — Deployment Checklist

**Status:** checklist/recommendation. **No production deployment has been
performed or verified from this repository.** Nothing in this document proves
that the steps below work on a real host. Validate them on a staging environment
before treating them as evidence.

**Production Readiness Stage 1 audit status (2026-12-12):**

- Full backup created and restore-tested:
  `campusevent-full-20261212-224307.sql`.
- SHA-256:
  `4C18C37EEF5506B99ECC3C064FD549B37DC6BD2851FA80CF770D4FBFAE5B76F0`.
- MySQL 8.0.30; active database `campusevent`; 31 base tables.
- Restore test used an isolated database and verified 31 tables, 44 foreign keys,
  26 CHECK constraints, 10 triggers, migration records, and zero table-content
  mismatches.
- Current environment remains `APP_ENV=local`, `APP_DEBUG=true`, localhost CORS,
  database sessions, and SMTP configuration. None is a verified production setup.
- D-10 verified email-change workflow remains NOT IMPLEMENTED.
- No staging domain/database/deployment rehearsal was available in this session.

## 1. Target topology

A conventional three-tier deployment:

- static frontend build (`frontend/dist/`) served by a web server or CDN;
- Laravel API (`backend/`) behind an HTTPS reverse proxy;
- MySQL 8.x with InnoDB for data;
- a scheduler entry for reservation expiry and a supervised queue worker if
  queued jobs are used.

The frontend calls the API at `/api/v1` and Sanctum at `/sanctum`. Either serve
both from the same origin (recommended, simplest cookie behaviour) or configure
CORS and Sanctum stateful domains for the separate frontend origin.

## 2. Runtime versions

- PHP 8.2+ (Laravel 12/Symfony 7.4 floor). The repository was verified on PHP
  8.5.5; run the backend suite on the exact production runtime before release.
- Composer 2.x.
- MySQL 8.x, InnoDB.
- Node.js 24 for building the frontend (Vite 8). The build output is static.
- Required PHP extensions: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`,
  `xml`, `ctype`, `json`, `bcmath`, `curl`, `fileinfo`.

## 3. Environment and secrets

Set these on the server or secret manager, never in Git:

```dotenv
APP_NAME=CampusEvent
APP_ENV=production
APP_KEY=base64:...            # generated once, backed up securely
APP_DEBUG=false
APP_URL=https://api.example.edu
FRONTEND_URL=https://events.example.edu

DB_CONNECTION=mysql
DB_HOST=...
DB_PORT=3306
DB_DATABASE=campusevent
DB_USERNAME=campusevent_app
DB_PASSWORD=...

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax
SESSION_DOMAIN=.example.edu   # adjust to the real parent domain

SANCTUM_STATEFUL_DOMAINS=events.example.edu,api.example.edu

MAIL_MAILER=smtp
MAIL_HOST=...
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=no-reply@example.edu
MAIL_FROM_NAME="${APP_NAME}"

SEED_SUPER_ADMIN_NAME="Super Admin CampusEvent"
SEED_SUPER_ADMIN_EMAIL=...
SEED_SUPER_ADMIN_PASSWORD=... # set once, then rotate/remove as appropriate
```

Notes:

- `APP_KEY` must be unique per environment and backed up; losing it breaks
  encrypted cookies/sessions.
- Use a dedicated least-privilege MySQL user, not `root`.
- `SEED_SUPER_ADMIN_PASSWORD` is only for the initial seed. Do not keep a shared
  default password in a public repository.
- `APP_DEBUG=false` in production. Debug pages can expose configuration and
  stack traces.

## 4. HTTPS, proxy, and trusted headers

- Terminate TLS at the reverse proxy and redirect HTTP to HTTPS.
- Send HSTS only after HTTPS is confirmed stable.
- If the app runs behind a proxy/load balancer, configure trusted proxies in
  `backend/bootstrap/app.php` (Laravel 12 `$middleware->trustProxies(...)`) and
  set the correct forwarded headers. The repository does **not** currently
  configure trusted proxies; without this, URL generation and client IPs can be
  wrong behind a proxy.
- Review the `symfony/http-kernel` forwarded-header advisories addressed by the
  7.4.25 update and keep the proxy configuration consistent with them.
- Restrict `FRONTEND_URL`/CORS to the real frontend origin. The current
  `config/cors.php` also allows `http://127.0.0.1:5173` for local development;
  confirm that is acceptable in the target environment.

## 5. Sanctum, cookies, and CSRF

- Keep the SPA and API on the same site if possible. Cross-site cookies require
  `SameSite=None; Secure` and careful third-party-cookie handling.
- `SANCTUM_STATEFUL_DOMAINS` must contain the frontend host that the browser
  uses.
- Keep `SESSION_SECURE_COOKIE=true` under HTTPS.
- Sanctum's CSRF cookie flow (`/sanctum/csrf-cookie`) must be reachable through
  the same origin/proxy as `/api`.
- Do not store bearer tokens in `localStorage`; the frontend uses the cookie
  session.
- Confirm CORS `supports_credentials` stays enabled and `allowed_origins` is not
  widened to `*` when credentials are used.

## 6. Database and migrations

1. Take a verified backup before deploying schema changes.
2. Run `php artisan migrate --force` as part of the release, not ad hoc.
3. Review migrations for destructive operations; Laravel rollback does not
   restore deleted data.
4. Inventory CHECK constraints require MySQL 8.0.16+ (verified on 8.0.30).
   Before deploying, verify no existing `events` row violates
   `capacity >= 1`, `reserved_count >= 0`, `sold_count >= 0`, or
   `reserved_count + sold_count <= capacity`; the migration will fail if one does.
5. Confirm the `campusevent_test` database is separate from production and is
   never targeted by production commands.
6. Run `php artisan config:cache`, `route:cache`, and `view:cache` only after
   environment values are final; clear them when values change.

## 7. Scheduler and queue

Reservations expire after ten minutes. `routes/console.php` schedules
`registrations:expire` every minute. Add a cron entry:

```sh
* * * * * cd /path/to/backend && php artisan schedule:run >> /dev/null 2>&1
```

`QUEUE_CONNECTION=database` by default. If queued jobs are used, run a
supervised worker (systemd/Supervisor):

```sh
php artisan queue:work --tries=1
```

Monitor `failed_jobs` and restart workers after deployments.

## 8. Build and release

Backend:

```sh
cd backend
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
php artisan config:cache
php artisan route:cache
```

Frontend:

```sh
cd frontend
npm ci
npm run build
```

Publish `frontend/dist/` to the static host/CDN. Ensure the web server forwards
`/api` and `/sanctum` to Laravel if the frontend is served from the same origin,
or configure the API origin and CORS for a split deployment.

Set writable permissions only where needed (`storage/`, `bootstrap/cache/`).

## 9. Backup and restore

- Back up MySQL with a consistent snapshot, for example:

  ```sh
  mysqldump --single-transaction --routines --triggers \
    -u USER -p campusevent > campusevent-$(date +%F).sql
  ```

- Store backups off the application host, encrypt them, and define retention.
- Test restore into a separate database on a schedule; an untested backup is not
  a recovery plan.
- Document who can restore and how the application is pointed at the restored
  database.
- Back up `APP_KEY` and other secrets separately from the database.

## 10. Monitoring and logging

- Health endpoints: `GET /api/v1/health` and Laravel's `/up`.
- Ship application logs off-host; set `LOG_LEVEL` appropriately and avoid
  logging secrets or full request bodies containing credentials.
- Monitor web server 5xx rate, PHP-FPM workers, MySQL connections/slow queries,
  disk space, queue backlog, `failed_jobs`, and scheduler execution.
- Alert on repeated reservation-expiry failures and payment/check-in error
  spikes.
- Define log retention and access control.

## 11. Rollback

- Keep the previous release artifact and environment file.
- Prefer backward-compatible migrations; if a rollback is required, confirm the
  database state first.
- Re-run `php artisan config:cache`/`route:cache` after switching releases.
- Verify health, login, registration, payment, ticket, and check-in smoke paths
  after rollback.

## 12. Security checklist

- `APP_ENV=production`, `APP_DEBUG=false`.
- HTTPS everywhere; secure, HttpOnly cookies.
- Restricted CORS and Sanctum stateful domains.
- Least-privilege database user; no public database port.
- Secrets in a secret manager, not in the repository or build logs.
- Rate limiting remains enabled for auth/OTP/registration.
- `composer audit` and `npm audit` reviewed before release.
- Dependency patches applied within the current major line; re-run the test
  suite.
- File permissions and directory listing reviewed.

## 13. Backup automation

An operator-safe backup script is available at
`../scripts/backup-campusevent.ps1`. It:

- creates a timestamped full MySQL dump;
- includes routines, triggers, events, and binary-safe data;
- uses a temporary protected defaults file for the database password;
- deletes the temporary defaults file after the dump;
- prints file size and SHA-256;
- does not delete existing backups.

Set `CAMPUSEVENT_DB_PASSWORD` in the operator environment before running it.
Set the remaining database values only through script parameters or an approved
deployment secret mechanism. The script does not add or remove database users,
databases, tables, or data.

## 14. Not yet verified

- No staging or production deployment has been executed.
- No load test, penetration test, backup restore drill, or rollback drill has
  been recorded.
- CI (`.github/workflows/ci.yml`) has not been run in GitHub Actions yet.
- License and privacy/retention policy are still owner decisions.
