# STATE — read this first (update at the end of every session via /handoff)

Last updated: 2026-12-12

## Where we are
- DONE: F00 foundation, F06 login + list, F01 inspection form, F03 installation + materials.
- F06/F01/F03 are tested locally only: not committed, not deployed.

## Next up
1. Commit F06+F01+F03 (leave out `secret.txt`; review the F02/F05 spec and `docker-compose.yml` port changes first).
2. `/feature F02` (address + PIN) or `/feature F04` (photos); approve the spec first. F05 must audit "finalise".
3. Bug: `csrf_check()` returns 419, which Apache sends as 500 (still rejected). Use 403.

## Open questions for the client (blocking items marked ★)
- ★ Confirm [ASSUMPTION] values in `app/options.php` (Installation Type, Cutting, Ducting/Glass Type, Sealing) — F01/F03 are built on them.
- ★ Subdomain to use (assumed `inspect.thefinalleap.top`).
- Logo file (SVG or PNG, ≥600 px wide) — current reports show broken logo alt text.
- Who receives the material list (stores email/WhatsApp number)?
- Should customers receive the report PDF? Via WhatsApp link or email?
- Meaning of "LHS/RHS" (assumed: unit orientation left/right).
- Should admins be able to reactivate a deactivated user? (not built)

## Known risks
- Set `max_input_vars` to 3000 in cPanel before deploy (default 1000 blocks long per-unit material lists).
- Idle session may expire (~24 min) during a visit; typed, unsaved values would be lost.
- Shared-hosting upload limits — check `/health.php` output on production before F04.
- Real client reports contain HNI personal data: never commit them to git.
