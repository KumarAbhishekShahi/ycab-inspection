# F09 — In-browser photo annotation

Status: Spec   ·   Phase: 2   ·   Owner: Owner   ·   Effort: 1–2 d   ·   Depends on: F04, F05

## Why (problem + evidence)
E9: engineers mark the install point in different ways with their phone's own tools, then upload the
copy by hand, and many do not bother. Marking inside the app makes the habit quick and consistent.

## Scope
- In: draw a box, an arrow and a short text label on an existing inspection photo; undo; save as a new
  photo in "Annotated Installation Photos".
- Out: freehand drawing, measurements, cropping or rotating, editing the original, re-editing a saved
  annotation, marking photos on the public `/check` page.

## User stories
- As an engineer, I tap a site photo, box the install point, add "Core cut here" and save, without leaving the app.
- As the install team, I see the same marking style on every report.

## Acceptance criteria
- AC-1 Given an editable inspection, site, location and customer photos have a "Mark" button; others do not.
- AC-2 On a 360 px phone a box and an arrow are drawn by dragging with one finger; the page does not scroll.
- AC-3 [ASSUMPTION] Text is at most 40 characters, placed by tapping, readable on light and dark photos.
- AC-4 [ASSUMPTION] Two colours (red, yellow) and one line weight, scaled to the image size.
- AC-5 Undo removes the last mark; "Clear" removes all; leaving with unsaved marks asks first.
- AC-6 Save creates a new JPEG in the `annotated` category, keeping the source's unit and caption; the
  original is unchanged.
- AC-7 The saved photo passes the F04 checks (type, size, re-encode, private storage, 15 per category).
- AC-8 It appears in the report under Annotated Photos with no layout change.
- AC-9 After the report is final, "Mark" is hidden and a direct save is refused (F04 photo lock).
- AC-10 A failed upload keeps the marks and offers Retry.

## Design notes
- New page `public/annotate.php?id=<photo id>`: canvas at the stored image size, toolbar at the bottom
  (44 px targets). Vanilla JS with pointer events; marks are kept as a list and redrawn for undo.
- The flattened image is uploaded through `public/api/photo_upload.php` with `source_photo_id`; the
  server checks the source belongs to the same inspection.

## Data
`photos` (migration 001). Planned `db/migrations/007_photo_annotation.sql`: `photos.source_photo_id`
(INT UNSIGNED NULL). Deleting a source photo keeps its annotated copy.

## Files touched
`public/annotate.php` · `public/assets/annotate.js` · `public/api/photo_upload.php` · `app/lib/images.php` ·
`public/inspection.php` · `public/assets/photos.js` · `public/assets/css/components.css` ·
`public/assets/icons.svg` · `db/migrations/007_photo_annotation.sql`

## Plan → Tasks

## Test (copy into `docs/testing/test-plan.md` when done)
1. Phone: box, arrow and text on a site photo → Save → new annotated photo; original unchanged.
2. Undo, Clear, and Back with unsaved marks → behave as AC-5.
3. Go offline, Save → error and marks kept; reconnect, Retry → saved once.
4. Generate the report → the marked photo is under Annotated Photos.
5. Final inspection → no "Mark"; a posted save is refused. Another engineer's photo id → 403.

## Rollback
Revert the commit. The added column can stay; saved annotated photos remain ordinary photos.
