# CampusEvent Final Project Status

**Assessment date:** 2026-12-13  
**Final acceptance:** **READY WITH EXTERNAL BLOCKERS**  
**Production readiness:** **NOT READY**; no staging or production deployment was performed.

## Status by area

| Area | Status | Evidence / remaining work |
|---|---|---|
| D-07 registration cancellation | PASS | Prior 20-worker concurrency run passed; no cancellation or business-data changes were repeated. |
| D-08 legacy mapping audit | PASS, disposition BLOCKED | Read-only per-record inventory completed. Eight role records are policy-aligned candidates; one legacy check-in identity and two organizations without a CIO require owner confirmation. No roles or ownership changed. |
| D-09 Admin boundaries | PASS | Existing automated coverage remains; the final backend suite passed. |
| D-10 verified email change | PASS, local | Migration is applied to local `campusevent`; schema and focused tests passed. Real SMTP and staging remain BLOCKED. |
| Backup and restore | PASS, local | Fresh post-D-10 backup and isolated restore passed; 33 tables, 25 migration records, 0 row-count mismatches, 0 FK orphans, and exact schema signatures. See [`BACKUP-RECOVERY-REPORT.md`](./BACKUP-RECOVERY-REPORT.md). |
| Manual UAT | PARTIAL | Existing Admin/User/CIO evidence retained; D-10 login notice smoke check passed. Staff, isolated state-changing flows, camera/QR, and broader visual checks remain BLOCKED or NOT TESTED. |
| Dependency security | BLOCKED, dev-only | Fresh Composer audit and production npm audit are clean; full npm audit reports five moderate dev/test advisories with no safe fix within the declared dependency ranges. |
| Production configuration | NOT TESTED | Only local development configuration is available. Do not copy it as production configuration. |

## D-10 operational migration

- Reviewed migration `2026_12_13_110000_add_verified_email_change_support.php` and verified there were no column/table collisions or case-insensitive duplicate emails.
- A pre-migration backup was made and its restore validated before applying the additive migration.
- The migration is now `Ran` on local `campusevent` (batch 13). `users.pending_email`, the generated `email_reservation_key` and its unique index, and `email_change_codes` with a unique user FK and expiry index were verified.
- All 25 migration files are `Ran` with 0 pending. A clean replay in a disposable MySQL database applied all 25 migrations and matched the live schema across tables, columns, indexes, foreign keys, constraints, CHECKs, and triggers.
- Existing counts remained 9 users, 23 events, 2 registrations, 1 payment, and 2 tickets. `email_change_codes` has 0 operational rows.
- `php artisan test --filter=EmailChangeTest`: **9 passed (82 assertions)**. This covers OTP, expiry, attempts, cooldown, notification behavior, revocation, and fail-closed session configuration. The workflow was not manually submitted against a real account.

## D-08 legacy data mapping audit

The audit used read-only per-record queries with internal numeric IDs only; names, emails, credentials, and free-text notes were not exposed. No role, ownership, or other operational data was changed.

| Data set | Total | Structurally valid | Invalid/orphan | Duplicate | Ambiguous / owner action |
|---|---:|---:|---:|---:|---|
| Users | 9 | 9 active | 0 | 0 duplicate emails | None roleless |
| User-role assignments | 9 | 9 active, verified, FK-backed rows; 8 policy-aligned candidates (`SUPER_ADMIN` 3, `STUDENT` 5) | 0 | 0 duplicate pairs | The single `CHECK_IN_OFFICER` identity is ambiguous; do not auto-map. Record-level dispositions are in [`FINAL-ACCEPTANCE-REPORT.md`](./FINAL-ACCEPTANCE-REPORT.md). |
| Organizations | 3 | 1 has a valid CIO FK and matching membership | 0 invalid CIO FKs | 0 duplicate CIO IDs/names | 2 have no CIO and need owner evidence. |
| Organization memberships | 1 | 1 | 0 | 0 | No unresolved member link. |
| Event officer assignments | 1 | 1 `ACCEPTED` user/event assignment | 0 | 0 event/user duplicates | This is Staff context by accepted assignment; the user’s global role is `STUDENT`, unchanged. |
| Staff invitation/history | 1 accepted invitation and 2 assignment-history rows | 1 valid invitation/assignment link; 2 valid history rows | 0 | 0 duplicate invitation numbers or orphans | Password was not used; the invitation/assignment was only observed. |
| Legacy check-in applications/links | 1 approved application and 1 linked organization officer | 1 valid relation | 0 | 0 duplicate applicant/org or officer/org pairs | An organization-level approval is not an event-level Staff assignment. |
| CIO transfer requests/history | 0 / 0 | — | — | — | No transfer evidence to map. |

`ORGANIZATION_ADMIN` has 0 assignments; `organization_applications` has 0 rows. All 9 users currently have `email_verified_at` set, with 0 unverified users, pending email changes, verification codes, or email-change codes; this is only a database snapshot, not a policy claim about every legacy account. Core role, organization, membership, event-officer, invitation/history, and check-in relationships had 0 orphan records. User 14 has an accepted Staff assignment for event 23 (organization 3); user 20 has the valid CIO relation for organization 3. User 17's approved legacy check-in relation is organization-level, not an event assignment. Organizations 1 and 2 have no CIO. Owner confirmation is required before changing any role or ownership.

## Backup and restore evidence

- Pre-D-10 backup: `D:\laragon\backups\campusevent\campusevent-full-20261213-130935.sql`, 84,749 bytes, SHA-256 `224BE7430C4245D3DD81951DF35B97F4175F8C2EA692FFE701C29B54D1B8D264`. Restore: 32 tables, 24 migration records, 0 row-count mismatches, 0 FK orphans; indexes, FKs, constraints, triggers, checks, routines, and events matched.
- Latest post-D-10 backup: `D:\laragon\backups\campusevent\campusevent-full-20261213-134543.sql`, 86,877 bytes, SHA-256 `E78D48F1D32E304B37B378E8B25B5E4000CEE29FC7E4C46AB0BB702152E21B38`.
- Latest restore: **PASS**; 33 tables, 25 migration records, 0 row-count mismatches, 0 orphan references, 45 FK columns, 129 index columns, 125 constraints, 12 triggers, 26 CHECK constraints, 0 routines/events. Table/column/index/FK/constraint/CHECK/trigger/migration signatures matched exactly. D-10 code table was present and empty. See [`BACKUP-RECOVERY-REPORT.md`](./BACKUP-RECOVERY-REPORT.md).
- Both restore-test databases were uniquely named, isolated, and removed after validation. Historical backups were preserved. No `migrate:fresh`, `db:wipe`, truncate, reset, or business-data deletion was run.

## Manual UAT, SMTP, and environment

| Role | Actual browser evidence | Status / gap |
|---|---|---|
| Admin | Login/dashboard, organization management, and CIO-transfer review pages opened; no approval, rejection, transfer, or recovery was submitted. | PASS for read-only pages; actions and exceptional cancellation NOT TESTED. |
| User | Login/dashboard, event browsing, own registration/ticket history, and intended redirect were verified. | PASS for tested read-only paths; successful registration/payment and D-10 account flow BLOCKED to protect existing data / pending authorized access. |
| CIO | Login, own organization, event edit/report, and assignment pages opened; cross-organization denial returned 403; cancellation reason validation was sampled. | PASS for scoped reads; successful cancellation, event changes, invitation, and transfer NOT TESTED. |
| Staff | An accepted assignment exists, but no credentials were used or requested. | BLOCKED: workspace, scanner, check-in, and assignment-revocation behavior NOT TESTED. |

- Browser smoke check: opening `http://localhost:5173/login?email_changed=1` displayed the expected “Email berhasil diperbarui. Silakan masuk kembali.” notice. No credentials were entered.
- Staff login/workspace, successful registration/payment/cancellation/re-registration against isolated fixtures, physical QR/camera, and comprehensive keyboard/visual/network checks remain BLOCKED or NOT TESTED. See [`stage-2-manual-uat.md`](./stage-2-manual-uat.md).
- Local SMTP settings are present (SMTP transport, Gmail host on port 587, sender configured); values are withheld. Runtime uses scheme `smtp`; TLS negotiation and external delivery were not tested. OTP defaults are 10-minute expiry, 60-second resend cooldown, and 5 attempts. Auth/OTP/email-change routes are rate-limited. Mail-fake coverage passed; no external SMTP message was sent, so delivery is BLOCKED pending staging verification.
- OTP delivery is synchronous; failures are surfaced and logged, manual resend is cooldown-limited, and old-address notification is best-effort. No worker was running. The scheduler lists `registrations:expire` every minute.
- `.env.example` has blank secret placeholders and local defaults. Active settings remain development-only (`APP_ENV=local`, debug on, localhost origins, non-secure local cookies, database queue, debug logging); production CORS, HTTPS, secrets, least-privilege DB access, monitoring, permissions, backup schedule/retention, and rollback need deployment-specific validation.

## Final integration and quality checks

- Backend `php artisan test`: **261 passed (1,551 assertions)**.
- Focused D-10 `EmailChangeTest`: **9 passed (82 assertions)**.
- Frontend `npm test`: **21 files, 129 tests passed**. The first run overlapped backend/build work and timed out one guard test; the isolated full rerun passed.
- Frontend `npm run build`: **421 modules transformed**, successful.
- Pint: **passed**. `composer audit`: **0 advisories**.
- `npm audit --omit=dev`: **0 vulnerabilities**. Full npm audit: **5 moderate dev/test advisories** through `@vue/test-utils@2.6.0` → `js-beautify@2.0.3` → `editorconfig@3.0.2`, `glob@13.0.7`, and `minimatch@10.2.6`. Available fixes fall outside dependency ranges; no forced downgrade or override was applied.
- D-07 process concurrency remains PASS from the earlier isolated 20-worker run; it was not repeated because no D-07 code changed.
- `git diff --check`: **PASS**; only normal Windows LF-to-CRLF working-copy warnings were reported. Existing worktree changes were preserved. No branch switch, commit, push, merge, or deployment was performed.

## Remaining blockers and owner actions

1. Approve evidence-backed D-08 per-record disposition, especially the two organizations without a CIO and the legacy check-in identity; do not auto-map.
2. Provide safe Staff access and isolated disposable fixtures for remaining role UAT, without sharing passwords in chat; provide a camera-enabled browser/device for QR checks.
3. Validate actual SMTP delivery and deployment/session behavior on staging.
4. Decide whether to accept the five dev/test advisories or authorize a separately tested dependency compatibility change.
5. Supply production-specific domains, HTTPS/proxy, secret manager, DB account, CORS/Sanctum, queue/scheduler, monitoring, storage, backup/retention, rollback, privacy, and operational approvals.

**Decision:** **READY WITH EXTERNAL BLOCKERS** for final acceptance review. **NOT READY FOR PRODUCTION.**

See [`PRODUCTION-READINESS.md`](./PRODUCTION-READINESS.md), [`SECURITY-REVIEW.md`](./SECURITY-REVIEW.md), and [`stage-2-manual-uat.md`](./stage-2-manual-uat.md).
