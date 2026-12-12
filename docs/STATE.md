# STATE — read this first (update at the end of every session via /handoff)

Last updated: 2026-12-12

## Where we are
- Phase 0 / F00 Foundation: DONE — skeleton, health check, migration 001, Docker, cPanel deploy, CI.
- Phase 1 quick wins: NOT STARTED.

## Next up
1. Get answers to the open questions below (they change F01/F03 dropdowns).
2. `/feature F01` — inspection form (fields + validation + save draft).

## Open questions for the client (blocking items marked ★)
- ★ Confirm dropdown values marked [ASSUMPTION] in `app/options.php` (Installation Type, Cutting, Ducting Type, Glass Type, Sealing).
- ★ Subdomain to use (assumed `inspect.thefinalleap.top`).
- Logo file (SVG or PNG, ≥600 px wide) — current reports show broken logo alt text.
- Who receives the material list (stores email/WhatsApp number)?
- Should customers receive the report PDF? Via WhatsApp link or email?
- Meaning of "LHS/RHS" in remarks (assumed: unit orientation left/right).

## Known risks
- Shared-hosting upload limits — check `/health.php` output on production before F04.
- Real client reports contain HNI personal data: never commit them to git.
