# F07 — Status tracking with history

Status: Done   ·   Phase: 2   ·   Owner: Owner   ·   Effort: 1–2 d   ·   Depends on: F01, F05, F06

## Why (problem + evidence)
After the report there is no record of where a customer stands: quoted, waiting for material,
scheduled or installed is kept in heads and WhatsApp chats. Tracking the stage, with who changed it and
when, is the first CRM value without another tool, and gives F11 its timing data.

## Scope
- In: change an inspection's stage (the existing `status` keys in `app/options.php`), with note and date;
  history timeline; stage chip and filter on the list.
- Out: notifications (F13), reminders, quotes and amounts (F14), stores job card (F10), stages for
  pre-checks (they keep their own), a separate "new lead" form, KPIs (F11).

## User stories
- As office staff, I move a customer to Quoted, Material Ready or Install Scheduled so anyone can see what is next.
- As an engineer, I mark my own job Installed from my phone.
- As an admin, I can correct a wrong stage and still see that it was corrected.

## Acceptance criteria
- AC-1 Given an inspection, when office or admin picks a later stage and saves, then the status changes,
  one `status_history` row (from, to, user, note, date, time) and one `audit_log` entry are written.
- AC-2 [ASSUMPTION] Forward moves may skip stages. Moving back is admin only and needs a note.
- AC-3 [ASSUMPTION] Visit Scheduled and Install Scheduled need a date; it shows on the list and timeline.
- AC-4 Inspected (`submitted`) is set only by F05 "Confirm & generate", never by hand; regenerating a
  report for a later stage does not move it back.
- AC-5 Stages after Inspected are not offered until a final report exists, except Closed.
- AC-6 [ASSUMPTION] Closed is allowed from any stage and needs a reason: Completed, Not proceeding or Duplicate.
- AC-7 Lead and Visit Scheduled behave like Draft: form and photos stay editable, F05 can finalise from
  them, and saving a form section does not change the stage.
- AC-8 [ASSUMPTION] Engineers may set only Visit Scheduled and Installed, on their own inspections;
  others get 403.
- AC-9 The timeline lists every change newest first; existing inspections show a back-filled first entry.
- AC-10 The list filters by every stage and chips use the design-system status colours.
- AC-11 If the stage changed since the page was opened, saving is refused with a "reload" message.

## Design notes
- New page `public/status.php?id=`: current stage, allowed next stages, date, note, timeline. Linked from
  the list card and the inspection page. POST with CSRF.
- Allowed transitions live in one function in `app/status.php`; labels and close reasons in `app/options.php`.

## Data
`inspections.status`, `status_history` (exists, migration 001). Planned `db/migrations/005_status_tracking.sql`:
add `status_history.event_date` (DATE NULL) and `status_history.reason` (VARCHAR(20) NULL); back-fill one
row per existing inspection (and the Inspected time from the F05 finalise record).

## Files touched
`public/status.php` · `app/status.php` · `app/options.php` · `app/inspections.php` · `app/report.php` ·
`app/lib/images.php` · `public/inspection.php` · `public/index.php` · `public/preview.php` ·
`public/assets/css/components.css` · `db/migrations/005_status_tracking.sql` · `public/api/photo_upload.php` ·
`app/views/layout.php`

## Plan → Tasks
Approved by the owner 2026-12-13, assumptions AC-2, 3, 6, 8 as written.

1. Migration 005: `event_date`, `reason`, back-fill.
2. `app/status.php` (allowed transitions, change, history) + close reasons in options.
3. History on create and on report generation; report keeps later stages.
4. Lead / Visit Scheduled editable like Draft (form, photos, upload API).
5. `public/status.php` page and timeline.
6. Links and dates on list, inspection and preview pages.
7. Verify on Docker.

Build notes: Draft and Visit Scheduled rank equal, so moving between them is not "back". A wrong
Quoted is corrected to Inspected by an admin moving to Draft, then "Generate new version". The form
stays read-only after Inspected; "Generate new version" stays available. Rescheduling a date means
an admin or office moving away and back (not specified).

## Test (copy into `docs/testing/test-plan.md` when done)
1. Office: Inspected → Quoted → Material Ready → Install Scheduled (with date) → Installed; timeline shows each.
2. Move back as office → refused; as admin without note → refused; with note → saved.
3. Draft → Quoted is not offered. Draft → Closed "Not proceeding" works.
4. Set a draft to Visit Scheduled, edit a section, add a photo, finalise → Inspected.
5. Regenerate a report on a Quoted inspection → stays Quoted.
6. Engineer: Installed on own job works; on another's `?id=` → 403; Quoted not offered.
7. Change the stage in two tabs → second save is refused.

## Rollback
Revert the commit. Migration 005 only adds columns and history rows, so old code works with it in place.
Inspections left in Lead or Visit Scheduled would lose photo editing: set them back to `draft` first.
