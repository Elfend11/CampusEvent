# CampusEvent Production Readiness

**Assessment date:** 2026-12-13  
**Decision:** **NO-GO for production.** Only a local development database was exercised; no staging or production deployment was performed.

## Verified locally

- Backend `php artisan test`: **261 passed (1,551 assertions)**; focused `EmailChangeTest`: **9 passed (82 assertions)**.
- Frontend `npm test`: **21 files / 129 tests passed** after an isolated rerun; production build succeeded with **421 modules transformed**.
- Pint passed; Composer audit reported **0 advisories**.
- `npm audit --omit=dev` reported **0 vulnerabilities**; full audit reports **5 moderate dev/test advisories** with no safe fix within the declared dependency ranges.
- D-10 migration `2026_12_13_110000_add_verified_email_change_support` is `Ran` on local `campusevent`; existing business row counts remained unchanged.
- All 25 migration files are `Ran` locally with 0 pending. A clean replay in a disposable database produced an exact schema match: 33 tables, 280 columns, 129 index-column entries, 45 FK columns, 125 constraints, 26 CHECK constraints, and 12 triggers.
- Latest post-D-10 backup: `D:\laragon\backups\campusevent\campusevent-full-20261213-134543.sql`, 86,877 bytes, SHA-256 `E78D48F1D32E304B37B378E8B25B5E4000CEE29FC7E4C46AB0BB702152E21B38`. Its isolated restore matched all 33 tables and row counts, all migration records and schema signatures, and had 0 FK orphans. The test database was removed.
- D-08 per-record inventory is complete and read-only; no roles or ownership were changed. Eight role records are policy-aligned candidates, one legacy check-in identity is ambiguous, and two organizations lack a CIO. Owner disposition remains blocked.
- The prior 20-worker cancellation concurrency test remains valid; no D-07 code changed, so it was not repeated.

## Release blockers

### Environment and deployment

- Current environment is development-only: `APP_ENV=local`, debug on, localhost URLs/origins, non-secure local cookies, and debug logging. The safe `.env.example` contains placeholders, not production values.
- No production HTTPS/proxy, secure-cookie, CORS/Sanctum, secret manager, least-privilege database account, monitoring, storage permissions, backup schedule/retention, or rollback rehearsal was available to validate.
- The scheduler lists `registrations:expire` every minute; no queue worker was running. Neither scheduler execution nor worker operations were tested against staging.
- No staging domain/database, deployment rehearsal, real SMTP delivery, privacy/retention approval, or operational ownership evidence was provided.
- D-10 requires database sessions, the configured session table, and the default application database connection; the code fails closed if these conditions are not met.

### Database and recovery

- D-10 is applied only to the local `campusevent` database. This does not authorize or verify applying it to staging or production.
- Latest backup: `D:\laragon\backups\campusevent\campusevent-full-20261213-134543.sql`, 86,877 bytes, SHA-256 `E78D48F1D32E304B37B378E8B25B5E4000CEE29FC7E4C46AB0BB702152E21B38`. Its full isolated restore passed; see [`BACKUP-RECOVERY-REPORT.md`](./BACKUP-RECOVERY-REPORT.md). Older backups remain preserved.
- No production data was changed, and no reset, truncate, `migrate:fresh`, or `db:wipe` was run.

### External decisions and manual validation

- D-08 role/ownership mapping must remain unchanged until the owner approves the evidence-backed per-record disposition. Two organizations have no CIO; the legacy check-in identity has no event-level Staff assignment.
- Manual UAT remains partial: Staff login/workspace, safe state-changing flows on isolated fixtures, physical QR/camera, full keyboard/visual/network coverage, and Admin exceptional cancellation remain BLOCKED or NOT TESTED.
- The browser verified only the D-10 post-change login notice; it did not submit an email-change request against a real account.
- Runtime SMTP uses `smtp.gmail.com:587` with scheme `smtp` and a configured sender. No SMTP handshake or email was attempted; TLS negotiation and delivery remain unverified.
- Privacy, retention, incident response, production operations, and final visual approval require owner/legal decisions.

## Dependency audit

- Composer: no advisories.
- Production frontend dependencies: no vulnerabilities.
- Five moderate findings remain in the frontend dev/test chain: `@vue/test-utils@2.6.0` → `js-beautify@2.0.3` → `editorconfig@3.0.2`, `glob@13.0.7`, and `minimatch@10.2.6`. `npm audit` offers a downgrade of `@vue/test-utils` to 2.4.11, outside the declared `^2.6.0` range; patched transitive major versions also fall outside current ranges. No forced fix or override was applied.

## Go / no-go

**NO-GO for production.** Proceed only after owner-approved D-08 mapping, a staging backup/restore and migration rehearsal, SMTP/session verification, deployment-specific configuration, remaining UAT, dependency disposition, and required privacy/operational approvals.

See [`final-project-status.md`](./final-project-status.md), [`DEPLOYMENT.md`](./DEPLOYMENT.md), and [`SECURITY-REVIEW.md`](./SECURITY-REVIEW.md).
