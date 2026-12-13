# CampusEvent — Deployment Checklist

**Status:** checklist/recommendation. **No production deployment has been
performed or verified from this repository.** Nothing in this document proves
that the steps below work on a real host. Validate them on a staging environment
before treating them as evidence.

**Latest local verification (2026-12-13):**

- D-10 migration `2026_12_13_110000_add_verified_email_change_support` is `Ran`
  on local `campusevent` (batch 13). All 25 migration files are applied with
  0 pending; this is not a staging or production run.
- Fresh post-D-10 backup `campusevent-full-20261213-134543.sql` is 86,877 bytes,
  SHA-256 `E78D48F1D32E304B37B378E8B25B5E4000CEE29FC7E4C46AB0BB702152E21B38`.
- Its isolated restore passed with 33 tables, 25 migration records, zero
  row-count mismatches, zero FK orphans, 45 FK columns, 129 index columns,
  125 constraints, 12 triggers, and 26 CHECK constraints. Table and schema
  signatures matched exactly. The temporary restore database was removed;
  historical backups were preserved. See
  [`BACKUP-RECOVERY-REPORT.md`](./BACKUP-RECOVERY-REPORT.md).
- A separate clean-install rehearsal applied all 25 migrations to an empty
  disposable database and matched the live schema exactly. This does not
  establish staging or production readiness.
- Local business counts remained 9 users, 23 events, 2 registrations,
  1 payment, and 2 tickets. No production or staging environment was available.
- D-08 per-record read-only audit found 9 structurally valid active role rows:
  3 `SUPER_ADMIN`, 5 `STUDENT`, and 1 `CHECK_IN_OFFICER`. Eight are
  policy-aligned candidates; the legacy check-in identity remains ambiguous.
  Organization 3 has a valid CIO/member link; organizations 1 and 2 have no
  CIO. There are no duplicate role pairs, invalid FKs, orphan relationships,
  organization applications, or transfer records. No role or ownership was
  changed; owner approval is required before any change.
- Runtime SMTP uses the `smtp` scheme on port 587 with sender identity present.
  Secrets are withheld. No external connection or email was sent, so TLS
  negotiation and delivery remain unverified. Production configuration,
  staging, deployment, and rollback remain unverified.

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
4. D-10 requires `SESSION_DRIVER=database`, `SESSION_CONNECTION` unset or equal
   to the application's default database connection, and the configured session
   table. Email change returns 503 rather than changing identity if those
   revocation prerequisites are unavailable.
5. Inventory CHECK constraints require MySQL 8.0.16+ (verified on 8.0.30).
   Before deploying, verify no existing `events` row violates
   `capacity >= 1`, `reserved_count >= 0`, `sold_count >= 0`, or
   `reserved_count + sold_count <= capacity`; the migration will fail if one does.
6. Confirm the `campusevent_test` database is separate from production and is
   never targeted by production commands.
7. Run `php artisan config:cache`, `route:cache`, and `view:cache` only after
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

- From the repository root, use the project script:

  ```powershell
  .\scripts\backup-campusevent.ps1
  ```

- For a deliberately passwordless local MySQL instance only, pass
  `-AllowEmptyPassword`. For a password-authenticated instance, set
  `CAMPUSEVENT_DB_PASSWORD` from an approved secret source and do not pass that
  switch. Never use a blank-password setup in production.
- Verify the printed size and SHA-256 with `Get-FileHash`. Keep backups
  encrypted and off-host with owner-approved retention.
- Restore only to a newly named, isolated database after checking that exact
  database does not already exist. For MySQL client restore, create the
  disposable database and run `mysql` with a protected defaults file and
  `--database=<restore_db> --execute="SOURCE <absolute_backup_path>"`.
- Compare table and migration counts, indexes, foreign keys, constraints,
  triggers, and row counts; check FK orphans. Drop only the exact disposable
  restore database after validation. Never restore over the operational DB as
  part of a drill.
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

- Keep the previous release artifact and its separately protected environment
  configuration.
- Prefer a forward fix for additive migrations. Before any database rollback,
  stop writes or use the approved maintenance window, inspect the exact current
  migration/data state, and verify a restorable backup.
- Do not run `migrate:rollback` blindly. D-10 rollback removes its support
  columns/table and must not run while pending email changes exist. Never use
  `migrate:fresh` or `db:wipe`.
- If an approved recovery requires restoring data, restore the verified backup
  into a separate database, validate it, and switch the application only after
  owner approval. Do not overwrite the operational database during a drill.
- Switch the release and its matching configuration together, then rebuild
  `config:cache`/`route:cache` as appropriate.
- Verify health, authentication, registration, payment, ticket, and check-in
  smoke paths. Record the recovery decision and retain the prior backup.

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

For authenticated MySQL, set `CAMPUSEVENT_DB_PASSWORD` in the operator
environment using an approved secret mechanism. `-AllowEmptyPassword` is an
explicit local-only opt-in for passwordless MySQL. Set remaining database values
only through script parameters or an approved deployment secret mechanism. The
script does not add or remove database users, databases, tables, or data, and
does not delete existing backups.

## 14. Not yet verified

- No staging or production deployment has been executed.
- No load test, penetration test, staging restore drill, or rollback drill has
  been recorded. The local post-D-10 backup restore drill is recorded above.
- CI (`.github/workflows/ci.yml`) has not been run in GitHub Actions yet.
- License and privacy/retention policy are still owner decisions.
