# CampusEvent Local Demo Results

Date: 2026-12-13

## Environment and data boundary

- Backend: Laravel 12, PHP 8.5.5.
- Database: MySQL 8.0.30, isolated local `campusevent_demo`, InnoDB.
- Frontend: Vue/Vite local browser at `http://localhost:5174`; API on loopback
  port 8002 during the browser session.
- Mailer/queue/session for the demo: `log` / `sync` / `file`; no external email
  was sent.
- The pre-existing operational `campusevent` database was not changed by the
  demo flows or the concurrency runner.

## Browser flows

- User login, event discovery, free registration, ticket, and QR/token display:
  PASS.
- Paid registration: the failed simulation was retried and then succeeded;
  payment remains a simulation, not a real transaction.
- Admin login/dashboard and pending organization application list: PASS,
  read-only. No application decision was submitted.
- CIO login/dashboard, owned organization, event list, and event report: PASS,
  read-only. No organization, event, member, or transfer data was changed.
- Staff login/workspace and check-in: PASS. A truncated 62-character pasted
  token was rejected with 404; the full valid token then returned HTTP 200,
  recorded attendance, and changed the ticket to `USED`.
- Physical camera scanning, duplicate check-in UI, real OTP delivery, and
  external SMTP: NOT TESTED.

## Current demo database snapshot

All 25 migration records are `Ran`; 33 base tables exist.

| Event | Capacity | Sold | Reserved | Registrations | Active | Used | Void | Check-ins | Paid payments |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|
| Campus Celebration - Ongoing | 20 | 3 | 0 | 4 | 1 | 2 | 1 | 2 | 0 |
| Student Leadership Workshop - 1 Seat Left | 10 | 10 | 0 | 10 | 10 | 0 | 0 | 0 | 10 |
| Campus Music Forum - Sold Out | 5 | 5 | 0 | 5 | 5 | 0 | 0 | 0 | 0 |

Totals: 14 users, 2 organizations, 3 events, 19 registrations, 19 tickets,
10 payments, 2 attendances, 1 Staff invitation, and 1 pending organization
application. Orphan checks for registrations, tickets, payments, and
attendances each returned 0. The “1 Seat Left” title is historical: that event
is now full after the paid-registration browser test.

The fixture seeder is intentionally non-destructive on rerun. Do not rerun it
to restore the initial counts; use a separately created, verified demo database
if a clean baseline is needed.

## Automated and quality checks

| Check | Result |
|---|---|
| Focused demo seeder tests | PASS, 7 tests / 74 assertions (prior focused run) |
| Full backend suite | PASS, 264 tests / 1,590 assertions |
| Full frontend suite | PASS, 21 files / 130 tests with `npm test -- --maxWorkers=2 --testTimeout=20000` |
| Targeted Pint | PASS for demo seeders, tests, and overselling runner |
| Frontend production build | PASS, 421 modules transformed |
| Composer audit | PASS, no advisories |
| `npm audit --omit=dev` | PASS, 0 vulnerabilities |
| Full `npm audit` | BLOCKED, 5 moderate dev/test advisories in the Vue Test Utils formatting dependency chain |

The default parallel frontend test invocation hit worker-startup and test-timeout
errors on this shared, resource-constrained host. The complete suite passed
without changing source or tests when limited to two workers with a 20-second
timeout. This is recorded rather than represented as a clean default-command run.

## Concurrency result

The final formatted exact-case runner passed on MySQL 8.0.30/InnoDB. The
initial-state record, all 100 individual results, final invariants, and timings
are in [`OVERSelling-TEST-REPORT.md`](OVERSelling-TEST-REPORT.md). The runner's
temporary database was removed and cleanup verified.

## External limitations

No staging or production environment, real SMTP delivery, physical camera, or
deployment was validated. See [`../FINAL-DEMO-ACCEPTANCE.md`](../FINAL-DEMO-ACCEPTANCE.md).
