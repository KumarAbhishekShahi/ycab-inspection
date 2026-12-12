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

## F02 Address + PIN
- [ ] Chrome DevTools → Sensors → Gurugram → "Use my location" fills address and PIN; both editable.
- [ ] Block location → message shown, no console error, manual entry works.
- [ ] Type PIN 122001 → "Gurgaon, Haryana" shown; 122098 has no India Post record, so nothing shown.
- [ ] Save, reopen → `lat`/`lng` still stored. Logged out, `/api/geocode.php` and `/api/pincode.php` → 401.

## F04 Photos
- [ ] On a real phone, add a ~6 MB photo from camera and from gallery → upright thumbnail, ≤600 KB, caption field.
- [ ] Rename a .txt/.php file to .jpg and add it → rejected, with Retry / Remove.
- [ ] Logged out, `/photo.php?id=N` → 403; another engineer → 403.
- [ ] Units > 1: set caption and unit, reload → kept, upload order kept. Delete → gone.
- [ ] 16th photo in a category is refused. Non-draft inspection: photos shown read-only.

## F05 PDF report
- [ ] Draft without photos or with a required field empty → Preview lists what is missing, no Confirm button.
- [ ] Confirm & generate → download opens; file name `YCAB_Inspection_<Client>_<PIN>_<date>_v1.pdf`.
- [ ] Open the PDF: matches preview, real logo shows, footer on every page, no footer-only page, no lat/lng.
- [ ] Short report without photos renders on 1 page (render only: final submit needs photos).
- [ ] Share on WhatsApp on a real phone → message + link; link opens logged out; expired link → 410.
- [ ] Edit after final → generate → v2; office/admin can still download v1, engineer cannot. Photos read-only.

## F08 Public pre-check
- [ ] 3 first-time users complete `/check` on their own phones in ≤ 3 minutes (AC-2).
- [ ] Real phone: camera and gallery photos upload upright; `?ref=TEST` shows on the staff detail.
- [ ] Only an outside wall → Site visit; openable, normal glass, Living, ≤4 rooms, pollution No, 2 photos,
      permission not needed → Remote quote.
- [ ] Under 10 s, honeypot, 6th per IP/hour, 4th per mobile/day → refused. `.php` renamed `.jpg` → refused.
- [ ] Personal link: pre-filled, works once; used/expired → friendly page. Photo URL logged out → 403.
- [ ] Convert → pre-filled draft with customer photos; twice → blocked. Delete → photos gone, audit entry.
- [ ] Production: notification email arrives.
