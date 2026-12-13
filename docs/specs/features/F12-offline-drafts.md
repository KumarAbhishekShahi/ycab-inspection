# F12 — Offline draft save and resync

Status: Spec   ·   Phase: 3   ·   Owner: Owner   ·   Effort: 2 d   ·   Depends on: F01

## Why (problem + evidence)
Engineers work at sites with weak mobile data, and an idle session expires after about 24 minutes, so
typed values can be lost on save. Per the roadmap, build only if engineers report data loss.

## Scope
- In: keep the inspection form's typed values on the phone; show that they are not yet saved; restore
  them after a reload; send them to the server once it is reachable.
- Out: opening the app or form with no network (no service worker or install), offline photos, offline
  list, merging two people's edits, the public `/check` page (it already autosaves).

## User stories
- As an engineer, I keep filling the form with no signal and save it when the signal returns.
- As an engineer, if my browser closes or my login expires, what I typed is still there.

## Acceptance criteria
- AC-1 Given an open form, typed values are stored on the phone within 2 s of a change.
- AC-2 Offline "Save" keeps the page, shows "Saved on this phone, not yet sent" and loses nothing.
- AC-3 [ASSUMPTION] When the connection returns, a banner offers "Send now"; nothing is sent by itself.
- AC-4 Sending uses the normal validation; field errors show as usual and the local copy is kept.
- AC-5 After the server confirms, the local copy is deleted and the save bar shows "Saved ✓ HH:MM".
- AC-6 An expired login asks the user to log in again; the values are restored afterwards.
- AC-7 If the server record changed since the form was opened, the user sees both times and chooses
  "Keep mine" or "Discard mine"; nothing is overwritten silently.
- AC-8 Repeating a send of a new inspection (lost reply) creates only one record.
- AC-9 Local copies belong to one user: another user on the phone never sees them; logout deletes them
  after a warning; [ASSUMPTION] copies older than 7 days are deleted.
- AC-10 If the browser refuses local storage, the form works as today and says offline save is unavailable.

## Design notes
- `public/assets/drafts.js`: `localStorage` keyed by user id and inspection id (or a random key for a
  new one). No photos, no CSRF token, no password stored.
- A fresh CSRF token is fetched before resending (`public/api/draft_token.php`, login required).
- This holds customer data on the engineer's phone; AC-9 is the limit on it.

## Data
`inspections`. Planned `db/migrations/008_offline_drafts.sql`: `inspections.client_key`
(CHAR(32) NULL, UNIQUE); `updated_at` is used to detect changes.

## Files touched
`public/assets/drafts.js` · `public/api/draft_token.php` · `public/inspection.php` · `app/inspections.php` ·
`app/views/layout.php` · `public/login.php` · `public/assets/css/components.css` ·
`db/migrations/008_offline_drafts.sql`

## Plan → Tasks

## Test (copy into `docs/testing/test-plan.md` when done)
1. Flight mode: fill two sections, Save → local notice. Reconnect → Send now → saved, copy removed.
2. Close the browser offline, reopen online → values restored.
3. Expire the session, Save → login → values restored → saved.
4. Change the record on another device, then send → the choice in AC-7 appears.
5. Block the reply to a first save and send again → one inspection.
6. Log out with unsent values → warning; next user sees nothing.

## Rollback
Revert the commit. The added column can stay. Unsent copies on phones are lost, so ask engineers to
send them first.
