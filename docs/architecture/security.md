# Security & privacy checklist (review on every feature)

## Code
- [ ] PDO prepared statements only (`db()` helper); no string-built SQL with user input.
- [ ] `csrf_field()` in every form; `csrf_check()` at the top of every POST handler.
- [ ] `e()` on every echoed value (HTML), `json_encode` for JS.
- [ ] `require_login()` / `require_role()` on every page and API except login, health (key), r.php (token)
      and the public pre-check pages (ADR-0006, see "Public pages" below).
- [ ] Object-level check: engineers only access their own inspections.
- [ ] No secrets in git: `config.php` gitignored; `config.sample.php` has placeholders only.
- [ ] Errors: `display_errors=0` in prod, log to file outside web root; no stack traces to users.

## Uploads
- [ ] Size limit, `getimagesize` check, GD re-encode (strips EXIF/GPS), random names.
- [ ] Stored outside web root; served via auth-checked script with `Content-Type` set and
      `X-Content-Type-Options: nosniff`.

## Sessions & login
- [ ] HttpOnly, Secure (prod), SameSite=Lax; `session_regenerate_id(true)` on login.
- [ ] Lockout: 5 failures / 15 min. `password_hash` (bcrypt/argon2) only.

## Transport & headers (in `public/.htaccess`)
- [ ] HTTPS forced (AutoSSL), HSTS after go-live is verified.
- [ ] `X-Frame-Options: DENY`, `Referrer-Policy: same-origin`, `X-Content-Type-Options: nosniff`.
- [ ] Directory listing off; dotfiles denied.

## Public pages (no login: `/check`, F08)
- [ ] Write-only: nothing submitted can be read back publicly; no IDs in URLs after submit.
- [ ] Honeypot field + minimum fill time (10 s) + rate limits (5/IP/hour, 3/mobile/day).
- [ ] CSRF token per form session; reload does not resubmit (POST → redirect → GET).
- [ ] Images only, re-encoded, outside web root; video as an `https://` link only, never fetched.
- [ ] Personal tokens: random ≥ 128-bit, stored hashed, expiring, single use.
- [ ] Store a hash of the IP (for rate limits), not the raw IP, on pre-checks.
- [ ] `X-Robots-Tag: noindex` on `/check`.

## Privacy (DPDP Act 2023)
- [ ] Pre-check (F08): unticked consent box, purpose + privacy link, submitter confirms they may share
      the owner's details; consent time + text version saved; delete on request; [ASSUMPTION] delete
      unconverted pre-checks after 12 months.
- [ ] Collect only fields needed for report/installation.
- [ ] Customer-facing upload page (F08) shows consent text + purpose; record consent time.
- [ ] Retention: [ASSUMPTION] delete photos 3 years after closure unless AMC active; delete on request.
- [ ] Shared links expire (default 14 days); tokens stored hashed.
- [ ] Real client data never in git, test fixtures, screenshots in issues, or AI chats.
- [ ] cPanel backups enabled; backup files not in web root.
