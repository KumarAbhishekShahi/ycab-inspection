# Security rules (SEC-xx) — OWASP Top 10 applied to this app

Detailed checklist per area: `docs/architecture/security.md`. These IDs are what reviews cite.

- SEC-01 ★ Output encoding: `e()` on every value echoed into HTML; `json_encode` for JS; `rawurlencode` for URLs.
- SEC-02 ★ CSRF: `csrf_field()` in every form, `csrf_check()` first line of every POST/JSON handler.
- SEC-03 ★ AuthN: `require_login()` on every staff page/API; public pages only those listed in ADR-0006.
- SEC-04 ★ AuthZ: object-level checks (engineer → own inspections only); role checks via `require_role()`.
- SEC-05 ★ SQL injection: PHP-03.
- SEC-06 ★ Uploads: size limit, `getimagesize`, GD re-encode, random name, stored outside web root,
  served via auth-checked script with correct `Content-Type` + `nosniff`.
- SEC-07 ★ Secrets: only in `config.php` (gitignored). Never in code, commits, logs, issues or AI chats.
  Committed secret = rotate immediately, then remove (history keeps it).
- SEC-08 Sessions: HttpOnly, Secure, SameSite=Lax, regenerate ID on login, idle timeout 8 h [ASSUMPTION].
- SEC-09 Passwords: `password_hash`/`password_verify`; lockout 5 failures/15 min; no password in URLs/logs.
- SEC-10 Tokens/links: ≥ 128-bit random, stored hashed (sha256), expiry, single-use where stated.
- SEC-11 Rate limits on login, public forms, inline AI checks.
- SEC-12 Headers via `.htaccess`: nosniff, X-Frame-Options DENY, Referrer-Policy, Permissions-Policy; HSTS once HTTPS verified.
- SEC-13 Outbound HTTP (geocode, AI): cURL with TLS verify on, timeouts, fixed hosts from config (no user-supplied URLs → SSRF).
- SEC-14 Errors never reveal stack traces, SQL or paths in production (`display_errors=0`).
- SEC-15 Dependencies: review `composer.lock` changes; update Dompdf on security releases.
- SEC-16 Audit log for login, failed login, create/edit/submit/convert/delete, settings changes.
- SEC-17 Backups enabled and restore tested once per quarter (REL-07).
