# F06 — Login + inspections list

Status: Spec · Phase: 1 · Effort: 1–2 d · Depends on: F00 · Build before or with F01

## Why
Inspection data is HNI personal data (addresses, contacts, home photos). It must be behind a login.
The list gives office staff one place to find any report — today they search WhatsApp chats.

## Scope
- In: login/logout, roles `admin`, `engineer`, `office`; admin adds/deactivates users and resets
  passwords; list with search (client, phone, PIN, code) and filter (status, engineer, date range);
  engineers see their own inspections, office/admin see all.
- Out: self sign-up, SSO, 2FA (revisit later).

## Acceptance criteria
- AC-1 Wrong password 5 times in 15 min locks that username for 15 min.
- AC-2 Session cookie is HttpOnly, Secure (in prod), SameSite=Lax; session id regenerated on login.
- AC-3 Engineer cannot open another engineer's inspection by changing `?id=` (403).
- AC-4 List loads 200 inspections in < 1 s; paginated 25 per page; newest first.
- AC-5 Deactivated user cannot log in; their inspections remain.
- AC-6 Every login, failed login, create/edit/finalise is written to `audit_log`.

## Files touched
`public/login.php` · `public/logout.php` · `public/index.php` (list) · `public/admin/users.php` ·
`app/lib/auth.php` · `app/lib/audit.php` · `app/views/layout.php`
