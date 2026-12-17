# CampusEvent Security Review

**Review date:** 2026-12-13  
**Scope:** D-09 Admin user-management boundaries, demo-account seeder guard, and D-10 verified email-change implementation.  
**Review type:** Read-only static review by the security-review agent; no dynamic exploit attempts.

## Finding

| # | Severity | Finding | Status |
|---|---|---|---|
| 1 | MEDIUM (8/10 confidence) | Email change revoked API tokens and other sessions only when `SESSION_DRIVER=database`; a persistent alternate session driver could leave another authenticated session active. | Fixed |

### Remediation

Email-change start, resend, and verification now fail closed unless:

- the session driver is `database`;
- the session table exists; and
- the session connection is unset or matches the application's default database connection.

The verification path checks this before changing the account email. If the prerequisite is
unavailable, the API returns `503 EMAIL_CHANGE_SESSION_REVOCATION_UNAVAILABLE`; it does not
silently report success. After verification, API tokens and the user's database sessions are
deleted in the same application transaction, and the active session is invalidated.

Regression coverage includes both a non-database driver at request start and a driver change
between OTP issuance and verification. The email-change feature tests also verify token/session
revocation and fresh-login behavior. The final focused `EmailChangeTest` run passed 9 tests
(82 assertions), including the verification endpoint rate-limit case.

## Review outcome and limitations

- The reviewed D-09/D-10 scope had one substantiated finding; it was remediated.
- No additional findings were reported in that scope.
- The review did not dynamically probe endpoints or review staging/production configuration.
- The D-10 migration is now applied to the operational local database after a pre-migration
  backup and isolated restore test. A post-migration backup and restore also passed; this does not
  establish staging or production readiness.
- The focused D-10 suite passed 9 tests (82 assertions). The final backend suite passed 261 tests
  (1,551 assertions).
- SMTP settings are present in the local environment, but no external message was sent; real
  delivery and staging credentials remain unverified.
- The initial D-08 audit was aggregate-only; the follow-up acceptance audit is per-record using
  internal IDs. It found unresolved ownership or role disposition; no account role or ownership
  was changed.
- Full npm audit still reports five moderate dev/test advisories. Production dependencies and
  Composer audit are clean; no incompatible forced downgrade was applied.
- Security status does not imply production readiness; see
  [`PRODUCTION-READINESS.md`](./PRODUCTION-READINESS.md).

## Follow-up acceptance review (2026-12-13)

- A further read-only security-review agent pass over the reviewed current changes reported no
  vulnerabilities. No exploit attempts or staging/production tests were performed.
- Fresh Composer audit reported 0 advisories and `npm audit --omit=dev` reported 0 production
  vulnerabilities. The full npm audit still reports five moderate dev/test advisories; these are
  tracked separately as dependency findings in [`FINAL-ACCEPTANCE-REPORT.md`](./FINAL-ACCEPTANCE-REPORT.md).
- The D-08 inventory is now per-record using internal IDs only. It found no orphan relationships;
  role/ownership changes remain prohibited until the owner confirms the unresolved dispositions.
- The latest backup/restore and clean-install migration replay passed locally. This is not a
  penetration test, staging validation, or production-readiness approval.

## Event IDOR and registration authorization review (2026-12-17)

**Scope:** Public event detail, registration and inventory validation, ownership checks on
ID-bearing API routes, staff assignments/check-in, ticket status changes, and event-detail
frontend error handling.

### Findings and risk

- The existing Laravel `EventPolicy` restricts public details to `PUBLISHED` events whose
  organizations are active. A CIO or current accepted event staff member can view event details
  under the existing policy; a browser-supplied ID does not grant that access. `CLOSED` and
  `CANCELLED` are event statuses, not publicly viewable statuses. `SUSPENDED` is an organization
  status; a published event under a suspended organization is not public.
- No event-detail IDOR or registration quota bypass was confirmed. A request naming a different
  event is evaluated against that target event by the registration service, which locks the event
  row and checks its status, registration window, organization state, active duplicate
  registration, and current quota inside the transaction. The database event price is used to
  create/update payment records; client-supplied status, owner, and amount fields are not used.
- The project has no ticket-type table/model/API; ticket pricing is event-level. Before this
  change, an unsupported `ticket_type_id` field was silently omitted from validated input rather
  than explicitly rejected. The request now prohibits that unsupported field, including an ID
  belonging to another event. This was an input-contract gap, not a way to acquire another
  event's ticket.
- Registration, payment, ticket, report, organization, and staff endpoints apply ownership,
  CIO, platform-admin, or accepted-assignment checks in their existing policies/services. Ticket
  status has no user-facing update route; check-in changes status through the service after
  assignment and ticket validation.
- The read-only security-review agent reported no vulnerabilities in the reviewed scope. This
  is static review and automated local testing, not a penetration test or a review of deployed
  configuration.

### Changes made

- `StoreRegistrationRequest` now rejects any supplied `ticket_type_id`; pricing and ticket
  eligibility continue to derive from the database event.
- Added API feature tests for public ID selection, inaccessible event statuses, target-event
  quota enforcement, forged price/owner/status payload fields, unsupported cross-event ticket
  type IDs, and forbidden ticket status updates.
- The event-detail fetch now gives explicit user-facing handling for HTTP 401, 403, 404, and
  409. Registration requests also have status-specific fallbacks, while the existing API
  authentication handler remains responsible for 401 session behavior.
- No database schema, inventory lock order, transaction, idempotency, or business pricing model
  was changed.

### Audited endpoint groups

- Public event discovery/detail: `GET /api/v1/events`,
  `GET /api/v1/events/{event}`.
- Event create/manage/status: `POST /api/v1/events`, `PUT /api/v1/events/{event}`,
  `DELETE /api/v1/events/{event}`, `PATCH /api/v1/events/{event}/status`.
- Registrations: `GET /api/v1/registrations`, `POST /api/v1/registrations`,
  `GET /api/v1/registrations/{registration}`,
  `POST /api/v1/registrations/{registration}/cancel`.
- Payments and tickets: `GET /api/v1/payments/{payment}`,
  `POST /api/v1/payments/{payment}/simulate`, `GET /api/v1/tickets`,
  `GET /api/v1/tickets/{ticket}`, `POST /api/v1/tickets/validate`.
- Check-in and reports: `GET /api/v1/check-in/events`,
  `GET /api/v1/check-in/history`, `POST /api/v1/check-in/validate`,
  `GET /api/v1/reports/events/{event}`, `GET /api/v1/reports/attendance/{event}`.
- CIO organization/member routes: organization list/detail/create/update/status and
  organization member list/create/update/delete routes.
- Staff assignment routes: event staff list, invitation create/resend/revoke, invitation
  accept/reject, staff event list/dashboard, and check-in actions.
- Organization/check-in applications and CIO transfers: authenticated submission and owner
  response routes, plus super-admin review/recovery routes. Request ownership is derived from
  the authenticated user or checked by the corresponding policy; route-level role middleware
  remains in place for review actions.

### Automated security scenarios

| # | Scenario | Result |
|---|---|---|
| 1 | Valid published public event detail | PASS |
| 2 | Change URL to another public event; only that event's public data is returned | PASS |
| 3 | Draft, closed, cancelled, or inactive/suspended-organization event is not public | PASS |
| 4 | Register when quota is exhausted returns HTTP 409 | PASS |
| 5 | Manipulated `event_id` is checked against the target event's quota | PASS |
| 6 | Forged price/owner/status values do not override database/authenticated values | PASS |
| 7 | Supplied `ticket_type_id` from another event is rejected with HTTP 422 | PASS |
| 8 | Another user's registration/ticket is denied with HTTP 403 | PASS |
| 9 | CIO cannot update another organization's event | PASS |
| 10 | Staff cannot check in for an unassigned event | PASS |
| 11 | User ticket-status PATCH is rejected with HTTP 405 and status remains unchanged | PASS |
| 12 | Direct API registration against a full event returns HTTP 409 | PASS |
| 13 | 100 service workers against the last 5 tickets: 5 succeed, 95 are rejected with status 409 | PASS at service level |
| 14 | 100 authenticated HTTP requests against the last 5 tickets through real Laravel PHP servers: 5 succeed (HTTP 201), 95 are rejected (HTTP 409) | PASS |

Focused Laravel tests passed (70 tests, 313 assertions); the full Laravel suite passed (270 tests,
1,617 assertions). The full frontend suite passed (21 files, 133 tests), the production build
passed, `composer validate --strict` passed, `composer audit --locked` reported 0 advisories,
`vendor/bin/pint --test` passed, and `git diff --check` passed.

### Dependency advisory remediation and HTTP concurrency verification (2026-12-17)

- The Composer audit was re-read after the previous session's partial update. `composer audit
  --locked --format=json` now reports no advisories (`{"advisories":[],"abandoned":[]}`), and
  `composer validate --strict` reports the manifest valid. The lockfile was updated at patch level
  only, without `--force`, `--ignore`, or disabling audit:
  `guzzlehttp/guzzle` 7.18.0 → 7.19.1, `guzzlehttp/psr7` 2.13.7 → 2.13.8, and the six Symfony
  packages (`error-handler`, `http-foundation`, `http-kernel`, `mailer`, `mime`, `routing`)
  7.4.26 → 7.4.27. No major upgrade or `composer.json` change was made.
- `backend/tests/Concurrency/run_http_overselling.php` sends 100 authenticated `POST
  /api/v1/registrations` requests concurrently through 16 real local `php -S` Laravel servers,
  using 100 distinct student Sanctum bearer tokens. All requests are queued in `curl_multi`
  before release, so each request traverses the HTTP server, middleware, `StoreRegistrationRequest`,
  controller, `RegistrationService`, and database. It uses a uniquely named
  `campusevent_http_test_*` MySQL/InnoDB database (capacity 100, 95 pre-sold, 5 available) and
  verifies its own cleanup.
- Actual HTTP result: 100 requests sent; 5 × HTTP 201 (the API's created-registration status), 95
  × HTTP 409 quota rejections, 0 unexpected responses, 0 connection failures. Final inventory:
  sold 100, reserved 0, available 0; 100 active registrations, 100 unique participants, 100 active
  tickets, 0 payments, 0 duplicate groups, 0 rejected-user rows, 0 orphan rows. Server processes
  stopped and the temporary database was removed. Per-request evidence:
  `backend/storage/app/concurrency/http-overselling-20261217-045204-3f980100.json` (ignored local
  artifact). One earlier attempt failed during setup because of a runner bug
  (`curl_multi_setopt()` returns a boolean, not a `CURLM_*` code); that attempt is not counted as
  a pass, and the bug was fixed before the passing runs.

### Remaining risks and quality-gate findings

- The audited runtime is local. No production/staging credentials, database, or live endpoints
  were used or tested. Production authorization configuration and deployment exposure remain
  unverified.
- The HTTP concurrency result ran on local MySQL 8.0.30/InnoDB against 16 single-threaded PHP
  built-in servers. It proves the HTTP API rejects overselling under real concurrent HTTP load in
  this local topology, but it does not establish behavior for another database engine, PHP-FPM
  behind a reverse proxy, or production load/capacity.
- The full `npm audit` still reports five moderate dev/test advisories; this remediation did not
  change npm dependencies.
