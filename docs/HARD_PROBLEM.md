# THE 30% HARD PROBLEM — DIAGNOSTIC & TEST EVIDENCE

**Project:** CampusEvent  
**Scope:** High concurrency race condition, ACID/rollback, ticket overselling prevention.

---

## 1. Root Cause Analysis

### A. High Concurrency Race Condition

The race occurs when many students reserve the last tickets at the same time. A naive
sequence of `read available quota -> check -> increment` allows two requests to read the
same free slot and both reserve it.

**Mitigation in CampusEvent:**

1. `RegistrationService::register()` runs inside `DB::transaction()` with three retries.
2. The event row is locked with `SELECT ... FOR UPDATE` (`lockForUpdate()`), forcing all
   concurrent reservations to serialize on the same inventory row.
3. The quota is re-checked **after** the lock is acquired (`assertEventAcceptsRegistration()`
   and `availableQuota()`), so stale reads are impossible.
4. `reserved_count` / `sold_count` are incremented on the locked row only.
5. The database invariant `reserved_count + sold_count <= capacity` is preserved and
   additionally enforced by MySQL `CHECK` constraints (migration
   `2026_12_04_000001_add_inventory_check_constraints_to_events.php`, requires MySQL 8.0.16+):
   `capacity >= 1`, `reserved_count >= 0`, `sold_count >= 0`, and
   `reserved_count + sold_count <= capacity`.
6. Capacity updates (`EventService::update`) also run in a transaction that locks the
   event row, re-reads the counters, and rejects a new capacity below
   `reserved_count + sold_count`. A capacity change therefore cannot race a registration.

### B. ACID Transaction and Rollback

- Reservation, payment confirmation, administrative cancellation, expiration and check-in
  are all wrapped in `DB::transaction()`.
- Related rows are locked in a defined order and status is re-read after locking.
- Any exception (payment record failure, ticket issuance failure, deadlock) rolls back the
  whole transaction; no partial registration, quota change or ticket remains.
- MySQL deadlock errors are retried up to three times (Laravel transaction attempts).

### C. Ticket Overselling Prevention

- A single `events` row owns `capacity`, `reserved_count`, `sold_count`; every mutation is
  performed on that locked row.
- `available = capacity - reserved_count - sold_count`, clamped at zero.
- Payment confirmation moves one unit from `reserved_count` to `sold_count` atomically and
  issues exactly one ticket (unique `registration_id`).
- Expiration/cancellation release quota exactly once because the status is re-checked under
  lock and terminal states (`EXPIRED`, `CANCELLED`) are never released again.

### D. Deadlock & Idempotency

- All inventory-mutating flows use one global lock order:
  **`events` → `registrations` → `payments` → `tickets` → `attendances`** (per
  ARCHITECTURE §9.5–§9.7 and RULES §11.4/§11.6). Payment confirmation, expiration,
  cancellation and check-in acquire rows only in this sequence, so they cannot deadlock
  each other. Registration already follows this order: it locks the event row first.
- Check-in is the one documented exception: it locks only `tickets` (and then
  `attendances`) and never mutates event inventory, so it cannot participate in an
  inventory cycle.
- Payment confirmation is idempotent: a `PAID` payment returns the existing ticket instead of
  issuing a new one.
- Check-in locks the ticket row and checks the existing attendance, so one ticket produces at
  most one attendance row (unique `ticket_id`).
- The expiration command re-checks `isReservationExpired()` and status under lock.

---

## 2. Evidence (MySQL 8 / InnoDB, real concurrent processes)

All scenarios were executed against a real MySQL InnoDB database using separate OS
processes (not SQLite, not mocks).

| Scenario | Command | Observed result |
|---|---|---|
| 100 concurrent registrations, 5 paid tickets | `php tests/Concurrency/run.php` | paid: 5 success, 95 rejected (409); `reserved_count=5`, `sold_count=0`, 5 payments, 0 tickets |
| 100 concurrent registrations, 5 free tickets | `php tests/Concurrency/run.php` | free: 5 success, 95 rejected (409); `sold_count=5`, `reserved_count=0`, 5 tickets |
| 10 concurrent confirmations of the same payment | `php tests/Concurrency/run_payment.php` | all 10 idempotent OK; exactly 1 ticket, `sold_count=1`, `reserved_count=0`, payment `PAID` |
| 20 concurrent check-ins of the same token | `php tests/Concurrency/run_checkin.php` | 1 success, 19 rejected (409); 1 attendance row; ticket `USED` |
| 10 concurrent `registrations:expire` processes over 5 reservations | `php tests/Concurrency/run_expiry.php` | 5 expired, exactly 5 quota releases, `reserved_count=0`, never negative, 0 tickets |
| Concurrent registrations vs. capacity updates | `php tests/Concurrency/run_capacity.php` | 40 registrations + 4 capacity updates: e.g. 8 registrations OK, 1 capacity update OK, 35 rejected; final `capacity=8`, `sold_count=8`, `reserved_count=0`; counts vary per run, invariant always held |
| Exact presentation case: 95 sold, 100 workers for the last 5 | `php tests/Concurrency/run_overselling.php` | MySQL 8.0.30/InnoDB: 5 successful, 95 service-level status 409 rejections; final 100 sold, 0 reserved, 100 registrations, 100 participants, 100 active tickets, 0 payments, no duplicate/orphan rows. Per-worker evidence is in `docs/demo/OVERSelling-TEST-REPORT.md`. |
| Exact presentation case over real HTTP: 95 sold, 100 authenticated HTTP requests for the last 5 | `php tests/Concurrency/run_http_overselling.php` | MySQL 8.0.30/InnoDB via 16 local `php -S` Laravel servers: 5 HTTP 201 successes, 95 HTTP 409 quota rejections, 0 unexpected, 0 connection failures; final 100 sold, 0 reserved, 100 active registrations, 100 unique participants, 100 active tickets, 0 payments, 0 duplicates/orphans. Full request-level evidence is in `docs/demo/OVERSelling-TEST-REPORT.md`. |

### ACID rollback evidence (feature tests)

`tests/Feature/Integration/TransactionIntegrityTest.php` proves:

- paid reservation rolls back completely when payment record creation fails;
- free registration rolls back completely when ticket issuance fails;
- expiration releases reserved quota exactly once;
- an expired reservation cannot be paid and does not leak quota.

`tests/Feature/Payment/PaymentTest.php` also proves rollback when ticket issuance fails during
payment confirmation.

---

## 3. How to Reproduce

For a full presentation walkthrough (happy path, payment, check-in, quota exhaustion,
and the 100-request scenario), see `docs/DEMO.md`.

```bash
cd backend

php tests/Concurrency/run.php
php tests/Concurrency/run_payment.php
php tests/Concurrency/run_checkin.php
php tests/Concurrency/run_expiry.php
php tests/Concurrency/run_capacity.php
php tests/Concurrency/run_overselling.php
php tests/Concurrency/run_http_overselling.php

php artisan test
```

Each service-level concurrency runner creates its own uniquely named temporary MySQL database
(`campusevent_test_<Ymd_His>_<12 hex>`), runs `migrate:fresh` there, boots real worker
processes behind a temporary-file barrier (all workers signal ready, the parent then
releases them together), prints the measured counters and drops only the database it
created. The runners refuse to touch a database name that does not match their
`campusevent_test_*` allowlist, only connect to loopback hosts (`127.0.0.1`/`localhost`)
or the `mysql` CI service alias, require `APP_ENV` to be `local`, `testing`, or `ci`,
never run `DROP DATABASE IF EXISTS`, and do not modify the development database. A
non-zero exit code means an invariant was violated. The HTTP runner
(`run_http_overselling.php`) applies the same guard and additionally restricts its database
name to `campusevent_http_test_*`, starts its own local Laravel HTTP servers on unused
loopback ports, terminates and verifies them in a `finally` block, and drops only the
database it created.

The shared barrier harness (`support/concurrency.php`) polls `proc_get_status()` while
waiting for workers. If a worker exits before reaching the barrier, the runner reports that
worker's exit code and stdout/stderr instead of waiting for the full timeout, then terminates
the remaining workers and removes the gate directory. This keeps a failed run diagnosable and
prevents stale gates or orphaned workers from affecting the next run. A successful run cleans
up the same way.

---

## 4. Conclusion

The hard problem is addressed by database-enforced serialization on a single inventory row,
transactional state transitions, status re-checks after locking, and idempotent confirmation
paths. The measured results show 0 overselling, no negative quota, no duplicate tickets and no
duplicate check-ins under concurrent load.

## 5. Security hardening regression run (2026-12-17)

The event-ID authorization and registration-input changes preserve the existing transaction,
`SELECT ... FOR UPDATE`, quota re-check, counter updates, and idempotency behavior. No inventory
service or concurrency lock was changed.

The exact isolated runner `php tests/Concurrency/run_overselling.php` created a uniquely named
test database on local MySQL 8.0.30/InnoDB, seeded 95 of 100 tickets as sold, and released 100
distinct worker processes against the remaining five tickets:

| Measure | Result |
|---|---:|
| Requests | 100 |
| Successful registrations | 5 |
| Service-level quota rejections (status 409) | 95 |
| Unexpected outcomes | 0 |
| Final sold / reserved / available | 100 / 0 / 0 |
| Final registrations / participants / tickets | 100 / 100 / 100 |
| Final payments | 0 |

The runner exited successfully and verified cleanup of its uniquely created database. Detailed
per-worker evidence was written to the ignored local file
`backend/storage/app/concurrency/overselling-20261217-042133-210fe160.json`. That runner's
workers call `RegistrationService::register()` directly, so it is service-level evidence.

The companion HTTP runner `php tests/Concurrency/run_http_overselling.php` covers the full HTTP
path. It creates its own uniquely named `campusevent_http_test_*` database on local MySQL
8.0.30/InnoDB, starts 16 local Laravel PHP servers (`php -S`) against that database, prepares 100
distinct student Sanctum bearer tokens, and queues 100 authenticated
`POST /api/v1/registrations` requests in a `curl_multi` batch before releasing them together. Each
request passes through the HTTP server, Sanctum/middleware, `StoreRegistrationRequest`,
`RegistrationController`, `RegistrationService`, and the database. Observed result on
2026-12-17:

| Measure | Result |
|---|---:|
| HTTP requests | 100 |
| HTTP 201 successes | 5 |
| HTTP 409 quota rejections | 95 |
| Unexpected responses | 0 |
| Connection failures | 0 |
| Final sold / reserved / available | 100 / 0 / 0 |
| Final active registrations / unique participants / active tickets | 100 / 100 / 100 |
| Final payments | 0 |
| Duplicate / rejected-user / orphan rows | 0 / 0 / 0 |

Request concurrency window was 2.304 seconds across 16 server processes. Per-request evidence:
`backend/storage/app/concurrency/http-overselling-20261217-045204-3f980100.json`. The runner
verified that all HTTP servers stopped and its temporary database was removed. This is local
test evidence; it does not establish production topology or other database engines.
