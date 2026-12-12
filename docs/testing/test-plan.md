# Manual test plan (run locally before every deploy; smoke-test prod after)

Use FAKE data only (e.g. "Test Client", 9999999999, PIN 122002). Phone viewport: Chrome DevTools →
iPhone SE (375 px).

## Smoke (every deploy) — 3 minutes
- [ ] `/health.php?key=…` all green (PHP ≥8.1, pdo_mysql, gd, mbstring, DB OK, storage writable).
- [ ] Home page loads over HTTPS without warnings.
- [ ] Log in / log out works.
- [ ] (after F05) Generate a test report; logo renders; one page; delete test inspection.

## F00 Foundation
- [ ] Migrations apply on an empty DB; re-running applies nothing new.
- [ ] `create_user.php` creates admin; password stored hashed.
- [ ] `/health.php` without key → 404.
- [ ] `/app/options.php`, `/config.php`, `/storage/...` not reachable from the browser (404/403).

## F01 Inspection form
- [ ] Fill all fields on a phone viewport → save → reopen → values intact.
- [ ] Try invalid phone, PIN, area → field errors shown.
- [ ] Leave a dropdown unselected → blocked.

## F06 Login + list
- [ ] 5 wrong passwords lock that email for 15 min; other users can still log in.
- [ ] Admin adds a user; temporary password shows once and works.
- [ ] Reset password and Deactivate end that user's open session; deactivated user cannot log in.
- [ ] Engineer sees only own inspections and no Users link; office sees all.
- [ ] Search by client, phone, PIN, code; filter by status, engineer, dates; 25 per page.
- [ ] Engineer changing `?id=` to another's inspection gets 403; create/edit/finalise audited.

## F03 Installation + materials
- [ ] Save section 4 with Ducting = No → no Ducting Type shown or asked; with Yes → required.
- [ ] Tick an item without qty (and size where asked) → error; fill it → saved and reloads.
- [ ] Units = 2, "Same for all units" OFF → one checklist per unit; values stay with their unit.
- [ ] Add an item to `materials` in `options.php` → it appears with no other change.

## F02, F04, F05
Copy each spec's "Test" section here when the feature is marked Done.
