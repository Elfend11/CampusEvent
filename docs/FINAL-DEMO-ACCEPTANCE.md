# CampusEvent Final Demo Acceptance

Date: 2026-12-13

## Decision

- Local UAS demo: **READY WITH EXTERNAL BLOCKERS**.
- Production readiness: **NOT READY**.

This decision covers only the isolated local presentation package and measured
flows below. No staging, production deployment, or real external service was
validated.

## Acceptance evidence

| Area | Status | Evidence |
|---|---|---|
| Guarded fictional demo fixtures | PASS | 7 focused tests / 74 assertions; full backend suite includes fixture idempotency and operational DB refusal |
| Demo database schema | PASS | MySQL loopback `campusevent_demo`, 33 tables, all 25 migrations `Ran` |
| Demo data integrity | PASS | 19 registrations/tickets, 10 payments, 2 check-ins; 0 orphan records in checked registration/ticket/payment/attendance relations |
| User | PASS | Browser login, event discovery, free registration/ticket, and paid simulation failure/retry/success |
| Admin | PASS, read-only | Browser login/dashboard and pending organization application list; no approval/rejection submitted |
| CIO | PASS, read-only | Browser login/dashboard, own organization, event list, and event report; no data-changing form submitted |
| Staff | PASS | Browser login, accepted-assignment workspace, and valid manual-token check-in returned HTTP 200 and recorded one attendance |
| Camera QR scanning | NOT TESTED | No camera/permission validation was performed |
| Exact 95-sold/100-request case | PASS | MySQL 8.0.30/InnoDB; exactly 5 success, 95 HTTP 409, final 100 sold/0 reserved; 100 JSON results saved |
| Backend tests | PASS | 264 tests, 1,590 assertions |
| Frontend tests | PASS, bounded | 21 files, 130 tests using two workers and 20-second timeout; default parallel invocation encountered worker/timeouts on this shared host |
| Production frontend build | PASS | 421 modules transformed |
| Pint | PASS, targeted | Demo PHP seeders, tests, and runner pass `pint --test` |
| Composer audit | PASS | No advisories |
| Production npm dependencies | PASS | `npm audit --omit=dev`: 0 vulnerabilities |
| Full npm audit | BLOCKED, dev/test only | 5 moderate advisories through `@vue/test-utils@2.6.0` -> `js-beautify@2.0.3` -> `editorconfig@3.0.2`, `glob@13.0.7`, `minimatch@10.2.6`; non-forced dry run offers no compatible fix and recommends an out-of-range downgrade |
| Email / SMTP | NOT TESTED externally | Local demo used the `log` mailer; no message was sent |
| Staging, deployment, production configuration | NOT TESTED | No external environment or deployment was used |

## Remaining external actions

1. Provide a camera-enabled browser/device and perform physical QR scan testing.
2. Validate real SMTP and OTP delivery in an authorized staging environment.
3. Review the five moderate development/test advisories and authorize a
   separately tested dependency change if a compatible fix becomes available.
4. Supply deployment-specific configuration and operational approvals before
   any production-readiness decision.

## Documents

- [`demo/DEMO-GUIDE.md`](demo/DEMO-GUIDE.md): safe local setup and fictional accounts.
- [`demo/DEMO-SCRIPT.md`](demo/DEMO-SCRIPT.md): presenter walkthrough.
- [`demo/DEMO-TEST-CASES.md`](demo/DEMO-TEST-CASES.md): manual and automated cases.
- [`demo/DEMO-RESULTS.md`](demo/DEMO-RESULTS.md): actual browser, database, test, and audit results.
- [`demo/OVERSelling-TEST-REPORT.md`](demo/OVERSelling-TEST-REPORT.md): exact concurrency evidence.
