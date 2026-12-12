# STATE — read this first (update at the end of every session via /handoff)

Last updated: 2026-12-12

## Where we are
- DONE: F00, F06, F01, F03, F02, F04.
- F05 report built; ACs pass locally except the real logo (client file). PDF layout not yet checked by eye.
- F06/F01/F03 committed (3a8f967); F02, F04, F05 not committed. Nothing deployed; not tested on a real phone.

## Next up
1. Open a generated PDF and check the layout; then commit F02 + F04 + F05 (include `vendor/`).
2. ★ `secret.txt` is in 3a8f967, already on origin/main: change any secrets in it, then remove it.
3. Bug: `csrf_check()` returns 419, which Apache sends as 500 (still rejected). Use 403.
4. CR-0001 + CR-0002 (no-login self-survey, AI photo check → F08, F18) are Draft: owner approves +
   answers CR-0002 "Decision needed"; rewrite F08 from CR-0002; then `/feature F08`, `/feature F18`.

## Open questions for the client (blocking items marked ★)
- ★ Confirm [ASSUMPTION] values in `app/options.php` (Installation Type, Cutting, Ducting/Glass Type, Sealing).
- ★ Subdomain to use (assumed `inspect.thefinalleap.top`).
- Logo file (PNG, ≥600 px wide) → `public/assets/brand/logo.png` (blocks F05 Done).
- May photos be changed after the report is final? (now locked)
- Who receives the material list (stores email/WhatsApp number)?
- Should customers receive the report PDF? Via WhatsApp link or email?
- Meaning of "LHS/RHS" (assumed: unit orientation left/right).
- Should admins be able to reactivate a deactivated user? (not built)
- CR-0001: triage thresholds, pre-check notify email, privacy-notice URL, retention (12 months?).

## Known risks
- PDF font has no Devanagari: Hindi text in names/remarks would not print correctly.
- Before go-live: check Nominatim / India Post usage terms; set `geocoder` in production `config.php`.
- Set `max_input_vars` to 3000 in cPanel (default 1000 blocks long per-unit material lists).
- Idle session may expire (~24 min) during a visit; typed, unsaved values would be lost.
- Check `/health.php` upload limits on production; real client data (HNI) never goes into git.
