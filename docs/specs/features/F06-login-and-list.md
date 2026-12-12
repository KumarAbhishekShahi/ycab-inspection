# F06 — Login + inspections list

Status: Done · Phase: 1 · Effort: 1–2 d · Depends on: F00 · Build before or with F01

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

## Plan
Username = staff email. User is re-read from the DB on every request, so deactivation and password
reset end open sessions. First admin comes from `scripts/create_user.php`. Newest = `created_at`;
date filter = inspection date (created date if not captured). "Own" = inspector or creator.
No migration needed.

## Tasks
- [x] `audit.php`: write to `audit_log`
- [x] `auth.php`: login + lockout, session, `require_login/role`, inspection access check
- [x] `layout.php`: mobile-first header/footer
- [x] `login.php`, `logout.php`
- [x] `admin/users.php`: add, deactivate, reset password
- [x] `index.php`: scoped list, search, filters, 25 per page
- [x] Verify AC-1…6 locally

AC-3 and AC-6 (create/edit) were completed with F01. AC-6 "finalise" goes with F05, which adds that action.

## Test
- [ ] 5 wrong passwords lock that email for 15 min; other users can still log in.
- [ ] Admin adds a user; temporary password shows once and works.
- [ ] Reset password and Deactivate end that user's open session; deactivated user cannot log in.
- [ ] Engineer sees only own inspections and no Users link; office sees all.
- [ ] Search by client, phone, PIN, code; filter by status, engineer, dates; 25 per page.
- [ ] Engineer changing `?id=` to another's inspection gets 403; create/edit/finalise audited.
