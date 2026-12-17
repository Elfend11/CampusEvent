# Exact Overselling Concurrency Test Report

Date: 2026-12-13 | Command: `php tests/Concurrency/run_overselling.php` from `backend/` | Result: **PASS**

## Scenario

- Database engine: MySQL 8.0.30, InnoDB.
- Capacity: 100 tickets.
- Initial state: 95 sold, 0 reserved, 5 available.
- Contenders: 100 distinct student accounts, each making one concurrent
  `RegistrationService::register()` call behind a shared start barrier.
- Test database: unique `campusevent_test_*`; never the operational or demo
  database.

## Results

| Metric | Expected | Actual |
|---|---:|---:|
| Request results | 100 | 100 |
| Successful registrations | 5 | 5 |
| Service-level status 409 rejections | 95 | 95 |
| Unexpected results | 0 | 0 |
| Final capacity | 100 | 100 |
| Final sold / reserved / available | 100 / 0 / 0 | 100 / 0 / 0 |
| Registrations / distinct participants | 100 / 100 | 100 / 100 |
| Tickets / active tickets | 100 / 100 | 100 / 100 |
| Payments | 0 | 0 |
| Duplicate groups | 0 | 0 |
| Rejected-user partial registrations/tickets/payments | 0 / 0 / 0 | 0 / 0 / 0 |
| Orphan registrations/tickets/payments | 0 / 0 / 0 | 0 / 0 / 0 |

Worker concurrency window: 24.7664 seconds. Total wall time reported by the
runner: 138.16 seconds. The runner verified that its unique temporary database
no longer existed after the run. The saved JSON contains exactly 100 worker-result records. Workers call the
registration service directly, not the HTTP server; route-level HTTP 409
behavior is covered by feature tests. The real HTTP concurrency run is a
separate runner documented below:

`backend/storage/app/concurrency/overselling-20261213-072744-c9dff979.json`

## Real HTTP API concurrency run (2026-12-17)

Date: 2026-12-17 | Command: `php tests/Concurrency/run_http_overselling.php` from `backend/` | Result: **PASS**

- Database engine: MySQL 8.0.30, InnoDB, isolated unique `campusevent_http_test_*` database.
- Capacity: 100 tickets; initial state 95 sold, 0 reserved, 5 available.
- Contenders: 100 distinct student accounts with valid Sanctum bearer tokens, each sending one
  `POST /api/v1/registrations` request through 16 local Laravel PHP servers (`php -S`).
- All 100 handles were queued in `curl_multi` before release; each request passed through the
  HTTP server, middleware, `StoreRegistrationRequest`, controller, `RegistrationService`, and
  database (no service calls or mocks).

| Metric | Expected | Actual |
|---|---:|---:|
| HTTP requests | 100 | 100 |
| HTTP 201 successes | 5 | 5 |
| HTTP 409 quota rejections | 95 | 95 |
| Unexpected responses | 0 | 0 |
| Connection failures | 0 | 0 |
| Final capacity | 100 | 100 |
| Final sold / reserved / available | 100 / 0 / 0 | 100 / 0 / 0 |
| Active registrations / unique participants / active tickets | 100 / 100 / 100 | 100 / 100 / 100 |
| Payments | 0 | 0 |
| Duplicate / rejected-user / orphan rows | 0 / 0 / 0 | 0 / 0 / 0 |

Request concurrency window: 2.304 seconds. All HTTP servers stopped and the temporary database
was verified removed after the run. Per-request evidence (100 records):

`backend/storage/app/concurrency/http-overselling-20261217-045204-3f980100.json`

One earlier attempt failed during setup (`curl_multi_setopt()` returns a boolean in PHP, not a
`CURLM_*` code) and is not counted as a pass. The runner was fixed and then passed.

## Attempts and cleanup

One earlier attempt did not start every worker before the harness's startup
deadline and exited without reaching the test assertions. Its shutdown cleanup
removed the temporary database. The subsequent completed run above passed all
invariants and wrote the worker-level JSON. The earlier attempt is not counted
as a pass.

## Reproduction and safeguards

```powershell
Set-Location .\backend
$env:APP_ENV = 'local'
php tests/Concurrency/run_overselling.php
```

The runner only creates a new, uniquely named allow-listed test database,
migrates that database, and drops only the database it created. It checks the
InnoDB engine, exact worker count and outcomes, inventory counters, record
counts, duplicates, partial records for rejected users, and orphan records.
It refuses to proceed unless the local MySQL environment passes its safety
guard. Do not edit the database name allowlist or point it at `campusevent`.
