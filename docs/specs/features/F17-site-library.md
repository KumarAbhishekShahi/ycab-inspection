# F17 — Site library: reuse past inspections by society and tower

Status: Spec   ·   Phase: 3   ·   Owner: Owner   ·   Effort: 2 d   ·   Depends on: F01, F06

## Why (problem + evidence)
Flats in one tower share windows, glass, AC and building type, but each visit starts from nothing. Past
findings can shorten the next one. Needs at least 3 months of data.

## Scope
- In: society and tower on inspections; suggestions from earlier inspections of the same society;
  copying selected building facts into a new draft.
- Out: copying client details, photos or remarks; a public lookup; maps; merging society records
  automatically; quotes.

## User stories
- As an engineer, at a known tower I see what was found before and copy the building facts.
- As office staff, I see how many jobs we have done in a society before quoting remotely.
- As an admin, I correct a misspelt society name so records group together.

## Acceptance criteria
- AC-1 The form and converted pre-checks have Society (≤120) and Tower (≤40), optional; typing suggests
  existing names in the same PIN.
- AC-2 With a society and PIN, a panel lists up to 5 final inspections there, same tower first: date,
  building type, AC type, outside air, sealing, installation type, cutting, glass type, units, area
  and materials.
- AC-3 The panel never shows client name, phone, flat or street address, photos or remarks.
- AC-4 "Use these" copies only the ticked fields, never overwrites a filled one without confirmation,
  and marks them "copied — check on site".
- AC-5 [ASSUMPTION] Engineers see these anonymised facts from other engineers' inspections; opening the
  full record still follows F06.
- AC-6 Matching ignores case and extra spaces; admin can rename or merge a society, and it is audited.
- AC-7 With no match the form behaves as today. The panel loads in < 1 s with 2,000 inspections.
- AC-8 Society and tower do not change the report layout.

## Design notes
- `public/api/site_library.php` (login, rate-limited) returns only the AC-2 fields.
- Existing records have no society: [ASSUMPTION] staff add it when they open them; addresses are not
  parsed automatically.

## Data
`inspections`, `inspection_materials`, `prechecks.society`/`tower`. Planned
`db/migrations/013_site_library.sql`: `inspections.society` (VARCHAR(120) NULL), `inspections.tower`
(VARCHAR(40) NULL), index on (pin, society); back-fill from linked pre-checks.

## Files touched
`public/api/site_library.php` · `app/site_library.php` · `app/inspections.php` · `app/prechecks.php` ·
`public/inspection.php` · `public/assets/form.js` · `public/admin/societies.php` · `app/views/layout.php` ·
`public/assets/css/components.css` · `db/migrations/013_site_library.sql`

## Plan → Tasks

## Test (copy into `docs/testing/test-plan.md` when done)
1. Two final inspections in one society → a third shows both, same tower first, with no personal data.
2. "Use these" → only ticked fields copied and marked; a filled field asks first.
3. Different PIN → no match. "  Green  Park " matches "green park".
4. Admin merges two spellings → both appear; audit entry written.
5. API logged out → 401; response holds no name, phone, address or photo.

## Rollback
Revert the commit. The added columns can stay.
