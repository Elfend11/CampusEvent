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
