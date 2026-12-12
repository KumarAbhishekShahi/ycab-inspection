# Constitution — rules every spec and change must follow

## Stack
- PHP 8.1+ (no framework), MySQL 5.7+/MariaDB 10.4+ via PDO, vanilla JS, plain CSS.
- Third-party PHP libs only if pure PHP and vendored in `vendor/` (ADR-0002). No Node at runtime.
- Runs on cPanel shared hosting: no shell_exec/exec, no daemons, scheduled work via cPanel cron only.
- Timezone Asia/Kolkata. Dates shown as "23 Nov 2026, 12:48 pm".

## Simplicity
- Smallest change that meets the acceptance criteria. No speculative abstractions.
- One page = one PHP file in `public/` + logic in `app/`. Shared layout in `app/views/`.
- Dropdowns/materials only in `app/options.php`. DB changes only via new `db/migrations/NNN_*.sql`.

## UX (engineer on a phone, at a customer's home)
- Mobile-first, thumb-friendly (min 44 px targets), large inputs, native date/time pickers.
- Dropdowns over typing. No silent defaults for facts (date/time pre-filled with "now" but editable;
  never "12:00 am").
- Form completable in ≤5 minutes; drafts saved on every section.
- Clear errors next to the field, in plain English.

## Design (CR-0003)
- Build screens from `docs/design/design-system.md`; colours and sizes only in `tokens.css`.
- WCAG 2.1 AA contrast; no frameworks, CDNs or web fonts.

## Report
- Keep the existing layout & branding (`docs/product/context.md`). Missing values print "Not captured",
  never blank. No orphan footer page.

## Security & privacy (see `docs/architecture/security.md`)
- PDO prepared statements only · CSRF token on every POST · `e()` on every output ·
  `password_hash`/`password_verify` · session cookie HttpOnly+Secure+SameSite=Lax · HTTPS.
- Uploads stored outside the web root, random names, re-encoded, served via an auth-checked script.
- Least data: collect only what the report or installation needs. HNI data never in git or logs.
- DPDP 2023: consent text where customers submit data; retention and deletion are honoured.

## Quality
- Every feature has numbered acceptance criteria and a manual test in `docs/testing/test-plan.md`.
- CI must pass (`php -l` on all PHP files). Test locally (README §4) before deploying.
- Each change updates `CHANGELOG.md`, roadmap status and `docs/STATE.md`.
