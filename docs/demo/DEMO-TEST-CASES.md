# CampusEvent Demo Test Cases

Verified 2026-12-13. Statuses distinguish browser interactions from automated
coverage. A seeded fixture or Mail fake is not proof of an external service.

| ID | Scenario | Expected | Actual status and evidence |
|---|---|---|---|
| DEMO-01 | Seed presentation fixtures on the isolated DB | 14 accounts, 2 organizations, 3 events, service-created registration/payment/ticket/check-in states | PASS in backend suite; fixture counts and safety/idempotency are asserted |
| DEMO-02 | User login and event discovery | User can sign in and view published events | PASS in browser |
| DEMO-03 | Free registration and ticket | Confirmed registration creates an active ticket and QR/token | PASS in browser; one demo registration added |
| DEMO-04 | Paid registration retry | Failed simulation remains retryable; successful simulation confirms payment and ticket | PASS in browser; demo paid event now has 10 paid registrations |
| DEMO-05 | Admin review | Admin can open dashboard and pending application list | PASS, read-only browser check; no decision submitted |
| DEMO-06 | CIO organization/report | CIO can open own organization, event list, and report | PASS, read-only browser check; no data-changing form submitted |
| DEMO-07 | Staff access | Accepted Staff can sign in and open assigned workspace/check-in | PASS in browser |
| DEMO-08 | Valid Staff check-in | Valid token for assigned event records one attendance and changes ticket to `USED` | PASS; UI returned HTTP 200. One initial attempt used a truncated 62-character value and correctly returned 404; the full token succeeded. No token is reproduced here |
| DEMO-09 | Duplicate check-in | A used ticket is rejected and no second attendance is created | NOT TESTED manually in this demo; backend check-in tests cover one-use behavior |
| DEMO-10 | Physical QR camera | Browser scans QR with camera permission | NOT TESTED; no camera validation claimed |
| DEMO-11 | Exact overselling case | 95 sold, 5 remaining, then 100 simultaneous distinct requests | PASS on MySQL 8.0.30/InnoDB; 5 success, 95 HTTP 409; see request-level report |
| DEMO-12 | Full backend tests | All Laravel tests pass | PASS: 264 tests, 1,590 assertions |
| DEMO-13 | Full frontend tests | All Vitest files and tests pass | PASS using `npm test -- --maxWorkers=2 --testTimeout=20000`: 21 files, 130 tests. Default parallel settings timed out under this shared host's resource pressure |
| DEMO-14 | Production frontend build | Vite creates a production bundle | PASS: 421 modules transformed |
| DEMO-15 | Email delivery | Registration/OTP and email-change messages arrive externally | NOT TESTED; local demo uses the `log` mailer and no external email was sent |

## Current database snapshot

The local demo DB has 33 tables and 25 applied migrations. Current totals are
14 users, 2 organizations, 3 events, 19 registrations, 19 tickets, 10 payments,
2 attendances, 1 Staff invitation, and 1 pending organization application.
Registration, ticket, payment, and attendance orphan checks each returned zero.
See [`DEMO-RESULTS.md`](DEMO-RESULTS.md) for per-event counts and other quality
checks.
