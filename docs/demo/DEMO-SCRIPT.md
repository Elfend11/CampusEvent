# CampusEvent UAS Demo Script

Suggested duration: 10-15 minutes. Follow
[`DEMO-GUIDE.md`](DEMO-GUIDE.md) first. Use only the isolated local demo
database and fictional accounts.

## 1. Frame the demo

Explain the product roles: Admin reviews platform applications; CIO manages an
organization and its events; User registers and receives tickets; Staff checks
in attendees for accepted event assignments. State that payment is simulated,
email delivery is local-log only, and no production deployment is being shown.

## 2. Public discovery and User flow

1. Open `/events` and show the three published demo events.
2. Sign in as `user@campusevent.test`. In the database used for the recorded
   run, show the existing free ticket and history; do not register that account
   again for the same event.
3. On a freshly seeded database, use `user@campusevent.test` for the free
   registration. For a repeat on an already-used database, use a student fixture
   not yet registered for the ongoing event, such as `student04@campusevent.test`.
4. On a fresh seed, the paid event has one seat left; `student10@campusevent.test`
   can demonstrate the payment simulation. In the recorded database it is full,
   so show the existing paid ticket/history instead of attempting another
   registration.
5. Show the payment simulation failure followed by a successful retry only on
   an available clean fixture. Do not claim a real payment was processed.

## 3. CIO organization flow

1. Sign in as `cio@campusevent.test`.
2. Open the dashboard and `CampusEvent Demo Check-In Organization`.
3. Show its event list and the report for `Campus Celebration - Ongoing`.
4. Explain the event counts and historical cancelled registration.
5. Do not submit a transfer, edit, invite, or cancellation during the walkthrough;
   those are state-changing actions and are not needed to show the seeded flow.

## 4. Staff check-in

1. Sign in as `staff@campusevent.test`; open the assigned event workspace and
   check-in page.
2. Use the QR scanner only if a camera is actually available and permission is
   granted. Otherwise paste the token from the demo ticket UI without displaying
   or recording the token in presentation materials.
3. Show the successful check-in response and attendance row in the history.
4. Explain that the successful recorded browser run returned HTTP 200, changed
   the ticket to `USED`, and increased the demo event's check-in count to two.
   Physical camera scanning was not tested.

## 5. Admin review

1. Sign in as `admin@campusevent.test`.
2. Show the dashboard and the pending `Demo Student Association Pending Review`
   application.
3. Open the pending list; do not approve or reject it during the demo.

## 6. Concurrency presentation

From `backend/`, run:

```powershell
php tests/Concurrency/run_overselling.php
```

This creates a uniquely named disposable MySQL test database, establishes 95 of
100 registrations, then releases 100 distinct worker processes for the last
five seats. Expected: 5 success, 95 HTTP 409, final sold 100/reserved 0. The
runner verifies and removes only the database it created. Allow about 2-3
minutes on the verified local host. Full measurements are in
[`OVERSelling-TEST-REPORT.md`](OVERSelling-TEST-REPORT.md).

## 7. Close with boundaries

Do not present the demo as production-ready. SMTP/staging, physical camera use,
deployment configuration, and the moderate development/test dependency
advisories remain outside this local walkthrough.
