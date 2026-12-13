# STATE — read this first (update at the end of every session via /handoff)

Last updated: 2026-12-13

## Where we are
- DONE: F00, F06, F01, F03, F02, F04 (committed). Nothing deployed; not tested on a real phone.
- F05 report committed; needs the real logo (client file). PDF layout not yet checked by eye.
- F08 incl. CR-0002 committed. Pending: AC-2 timed test, real email.
- F18 (fake provider) committed. AC-1 partial (no real adapter), AC-10 not done (needs F11).
- F19 slice A committed. Pending: Lighthouse, real phone.
- F07 built, 32 HTTP checks on Docker pass, NOT committed. Not checked by eye or on a phone.
## Next up
0. AI-SDLC set up (agents, rules, tests, compliance). Run `git config core.hooksPath scripts/hooks`; then `/tests` for F02–F08, F18, F19 (traceability.md). CI `blocked-files` + gitleaks will FAIL until `secret.txt` is rotated + removed (R-01).
1. ★ Uncommitted port-replace edits in `vendor/dompdf/` (8080→8090 suspected): restore before committing. Then commit, push. On deploy run `scripts/migrate.php` first (002–005); cron `scripts/ai_worker.php` every 3 min.
2. ★ `secret.txt` is in 3a8f967, already on origin/main: change any secrets in it, then remove it.
3. Bug: `csrf_check()` returns 419, which Apache sends as 500 (still rejected). Use 403.
4. Check a generated PDF by eye (F05), including a remote one.
5. F18: calibrate blur/dark limits on real phone photos; choose a provider (ADR-0007); "extra trip" metric with F11.
6. F19 slice B (public survey, diagram, illustrations, pre-check views). Logo SVG/brand colours → `tokens.css`.
## Open questions for the client (blocking items marked ★)
- ★ Confirm [ASSUMPTION] values in `app/options.php` (Installation Type, Cutting, Ducting/Glass Type, Sealing).
- ★ Subdomain to use (assumed `inspect.thefinalleap.top`).
- ★ For F08 go-live: notify email, privacy-notice URL, company WhatsApp number (all in `config.php`).
- Logo file (PNG, ≥600 px wide) → `public/assets/brand/logo.png` (blocks F05 Done).
- F08 [A]: CR-0002 technical visit rules; material estimate and field mapping (spec build notes). Auto-delete after 12 months (not built)?
- F08: should glass "Don't know" block REMOTE OK? May a remote report be generated with no photos in it (current: yes)?
- May photos be changed after the report is final? (now locked)
- F07: add a "change date" action for visit/install (not specified, not built)?
- Who receives the material list? Should customers receive the report PDF (WhatsApp link or email)?
- Meaning of "LHS/RHS"? Reactivate a deactivated user? (not built)
## Known risks
- F18 fake approves any sharp, bright photo: "Remote OK" proves nothing about content. Use `ai.provider = off` on production until a real provider is chosen.
- PDF font has no Devanagari: Hindi text in names/remarks would not print correctly.
- Before go-live: check Nominatim / India Post usage terms; set `geocoder` in production `config.php`. Set `max_input_vars` to 3000 in cPanel; check `/health.php` upload limits; `mail()` must work on the host.
- Idle session may expire (~24 min), losing typed values. Real client (HNI) data never goes into git.
