# CampusEvent Stage 2.2 Manual Browser UAT

Tanggal: 2026-12-13
Status acceptance: **BLOCKED, not COMPLETE**

## Environment

- Branch: `checkpoint/pre-stage2-2026-12-12`
- HEAD: `0f696c70a86ae59005d7b7ea6ca6c5d1b46c1fa4`
- Worktree: already contained uncommitted Stage 2/2.1 changes before this UAT. No commit, push, reset, or branch switch was performed.
- Browser: VS Code integrated Chromium 150.0.7871.250 on Windows. Browser timezone: `Asia/Makassar`.
- Frontend: `http://localhost:5173`
- Backend: `http://localhost:8001`, Laravel 12.77.0, PHP 8.5.5
- Database: local MySQL 8.0.30, `campusevent`, `APP_ENV=local`
- API health endpoint returned HTTP 200.
- A separate Master Finalization document was not found in the workspace. Requirements were checked against `docs/REQUIREMENTS.md`, `docs/prompt.md`, `docs/stage-2-acceptance.md`, and `docs/stage-2-validation.md`.
- Accounts tested: existing local demo Admin, User, and CIO accounts. Passwords and secrets are not recorded.
- Staff account: `elsafutri7@gmail.com` has an accepted invitation and active assignment in the existing data. Its password was not available, reset, or guessed, so Staff login was not attempted.

The pending migration `2026_12_13_100000_support_registration_history_and_cancellation_audits` was applied after reviewing its SQL and verifying there were no duplicate active registrations. It changes schema only. Before and after counts remained: 9 users, 23 events, 2 registrations, 1 payment, and 2 tickets. The new cancellation audit table has 0 rows. No event, registration, payment, ticket, invitation, or assignment data was changed by the UAT.

## Results

| Area | Status | Browser steps and actual result |
|---|---|---|
| Public home and event discovery | PASS | Opened home and event listing, searched for `Startup Idea Competition` and received one matching result, selected Workshop and saw 10 results, opened an event detail, and followed its login CTA. |
| Admin login/logout and dashboard | PASS | Logged in and logged out using the existing local demo account. Dashboard showed platform-level aggregate counts. No participant-level rows were shown there. |
| Admin organization and transfer review | PASS | Opened organization management and the CIO transfer review page. The transfer queue displayed its empty state. No approval, rejection, or recovery action was submitted. |
| Admin data boundary | PASS, scoped | Direct navigation to an event report returned to the Admin dashboard; direct Staff workspace navigation also returned to the dashboard. `/tickets` and `/registrations` were reachable as self-service pages but showed no records for this Admin account. No other user's ticket or registration was observed. |
| Admin exceptional cancellation | BLOCKED | No Admin UI path to an event report was available; direct navigation returned to the dashboard. No cancellation API request was made and no participant data was changed. |
| User login/logout and dashboard | PASS | Logged in and logged out using the existing local demo account. Dashboard showed the account's own summary. |
| User registration and ticket history | PASS, read-only | The dashboard, `/registrations`, and `/tickets` showed one matching confirmed registration and one active ticket owned by the logged-in User. No ticket token or QR was used. |
| User event registration/payment | BLOCKED | The available events and existing user records are not an isolated fixture. No registration or payment was submitted against existing data. |
| User Staff invitations | PARTIAL | The invitation link was present in the account menu and opened `/staff/invitations`. The logged-in demo User had no invitations, so accept/reject could not be exercised. A different accepted Staff account exists but its credentials were not provided. |
| User restricted routes | PASS | Direct navigation to Admin transfer review, organization management, and Staff workspace returned the User to their dashboard. |
| User intended redirect | PASS | From an event detail, the login CTA preserved `redirect=/events/16`; after User login the browser returned to that event detail. |
| CIO login/dashboard/organization | PASS, read-only | Logged in and opened the CIO dashboard, own organization, event edit form, Staff assignment list, and event report. No form was saved. |
| CIO organization boundary | PASS | Direct navigation to another organization's detail displayed an authorization error with a retry control and returned HTTP 403. The browser stayed on the page and did not reveal the organization detail. |
| CIO cancellation UI and reason validation | PARTIAL | Opened the cancellation form for an existing confirmed registration. Empty and too-short reasons were blocked by native validation (minimum 10 characters). The form was closed without submitting a valid cancellation. |
| Successful cancellation, repeated cancellation, re-registration | BLOCKED | The only existing registrations belong to existing data. A successful cancellation would create an append-only audit record and cannot be safely cleaned from this database. No original participant was cancelled. |
| CIO event create/edit, staff invite, transfer | PARTIAL | Existing event edit, Staff assignment, and transfer forms were opened and inspected. No event, invitation, assignment, or transfer was created or changed. |
| Staff workspace and scanner | BLOCKED | An accepted assignment exists, but its account credentials were unavailable. Staff login, workspace, assignment revocation behavior, QR scanning, and check-in were not tested. |
| QR and camera | NOT TESTED | No Staff session or physical camera permission/device was available. No valid, invalid, duplicate, VOID, or cross-event QR was scanned. |
| Session/error handling | PARTIAL | Guest `/auth/user` returned HTTP 401 without redirecting the public page. Intended redirect worked. Cross-organization access returned HTTP 403 with a visible message and no session redirect. Authenticated expiry, HTTP 419, server-side HTTP 422, and HTTP 500 were not safely triggered. |
| Console and network | PARTIAL | No application JavaScript exception or failed request was observed on the tested normal pages. The guest auth probe returned expected 401; cross-organization denial returned expected 403. A Vue Router warning came from the deliberate probe of the nonexistent `/payments` frontend path, not from an application link. Duplicate-request behavior and all API responses were not exhaustively audited. |
| Responsive viewports | PASS, sampled | At 360, 390, 768, 1366, and 1440 px, no document-level horizontal overflow was measured on the public home/events, Admin dashboard, CIO report, and CIO event edit pages. The report table uses its own horizontal scroll container on mobile. The mobile navigation opened and closed. Other pages and text clipping were not exhaustively checked. |
| Visual/antislop review | PARTIAL | Viewed browser screenshots of the login and CIO event edit screens. Screenshots were not saved because the captured role view contained account data. Contrast, full keyboard-only flows, every interactive control, and global visual approval remain unverified. |

## Data safety, defects, and follow-up

- No application data was added or changed. D-07 and D-10 schema migrations were applied; the D-10 OTP table remains empty. No event, registration, payment, ticket, invitation, or assignment was mutated.
- No code defect was fixed during this UAT; no regression test was needed for a code change.
- No original event schedule was changed, and no existing registration was cancelled.
- The Stage 2.1 automated results remain as documented in `docs/stage-2-acceptance.md`; they are not used as proof of manual browser PASS.
- Remaining blockers: owner-provided browser access to the accepted Staff account without sharing its password in chat; an isolated, cleanable fixture for successful registration/payment/cancellation/re-registration; and a browser/device session with camera access for physical QR testing.
- Admin exceptional cancellation remains unverified because no authorized Admin UI path was available. Confirm the intended operational path before treating this as a defect or changing access policy.

## D-10 browser smoke check (2026-12-13)

**Status: PASS, limited to the post-change login notice.**

- Reused the existing local Chromium tab and opened
  `http://localhost:5173/login?email_changed=1`.
- The page displayed “Email berhasil diperbarui. Silakan masuk kembali.”
- No credentials were entered and no account email-change request or OTP was submitted.
- The expected unauthenticated `/auth/user` probe returned HTTP 401; no account or business data
  was changed.
- A real account change, OTP receipt, and notification to the old address remain BLOCKED pending
  authorized staging credentials and SMTP validation. No external email was sent.

## Antislop Delivery Gate status

**NOT COMPLETE.** This report does not claim that the global UI Delivery Gate passed. Evidence is limited to the pages and viewport sizes listed above. Contrast, full keyboard navigation, every control, all responsive pages, and camera permission remain NOT TESTED.

## Final acceptance follow-up (2026-12-13)

The existing UAT evidence above was retained rather than repeating scenarios already recorded as
PASS. No credentials were requested or reused for the blocked Staff account. No new role UAT,
state-changing flow, SMTP delivery, physical QR scan, or full UI Delivery Gate was claimed in this
follow-up. Overall manual UAT remains **PARTIAL / BLOCKED**; see
[`FINAL-ACCEPTANCE-REPORT.md`](./FINAL-ACCEPTANCE-REPORT.md) for the per-role disposition and owner
prerequisites.
