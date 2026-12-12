# Manual test plan (run locally before every deploy; smoke-test prod after)

Use FAKE data only (e.g. "Test Client", 9999999999, PIN 122002). Phone viewport: Chrome DevTools →
iPhone SE (375 px).

## Smoke (every deploy) — 3 minutes
- [ ] `/health.php?key=…` all green (PHP ≥8.1, pdo_mysql, gd, mbstring, DB OK, storage writable).
- [ ] Home page loads over HTTPS without warnings.
- [ ] (after F06) Log in / log out works.
- [ ] (after F05) Generate a test report; logo renders; one page; delete test inspection.

## F00 Foundation
- [ ] Migrations apply on an empty DB; re-running applies nothing new.
- [ ] `create_user.php` creates admin; password stored hashed.
- [ ] `/health.php` without key → 404.
- [ ] `/app/options.php`, `/config.php`, `/storage/...` not reachable from the browser (404/403).

## F01–F06
Copy each spec's "Test" section here when the feature is marked Done.
