# F15 — Unit-sizing helper with override

Status: Spec   ·   Phase: 3   ·   Owner: Owner   ·   Effort: 1 d   ·   Depends on: F01, F08

## Why (problem + evidence)
Inconsistent sizing: the recommended number of units depends on who visits. A suggestion from the area
to cover, which the engineer can overrule with a reason, makes it consistent. Needs historical data to
set the rule.

## Scope
- In: suggested units from area to cover on the inspection form and on converted pre-checks; override
  with a reason; recording both values.
- Out: airflow or load calculations, sizing by leakage or outside-air factors, automatic learning,
  showing a suggestion to customers.

## User stories
- As an engineer, I see the suggested unit count when I enter the area and accept it with one tap.
- As office staff, I see where and why the recommendation differs from the rule.
- As the owner, I can change the rule without a code change to the form.

## Acceptance criteria
- AC-1 [ASSUMPTION] Suggestion = area to cover ÷ coverage per unit, rounded up, between 1 and 50.
- AC-2 [ASSUMPTION] Coverage per unit is one value, `unit_coverage_sqft`, in `app/options.php`; while it
  is empty, no suggestion appears and the form works as today.
- AC-3 The suggestion updates as the area changes and shows the rule ("1200 ÷ 500 → 3").
- AC-4 It never fills or changes "Total Recommended Units" without a tap.
- AC-5 [ASSUMPTION] Saving a different number needs a reason: Room layout, Sealing or leakage, Client
  choice, Budget or Other (with a note).
- AC-6 The suggestion and coverage value used are stored with the inspection and stay after the rule changes.
- AC-7 A converted pre-check shows its room-based estimate and the area suggestion side by side.
- AC-8 Neither suggestion nor reason is printed on the report.

## Design notes
- The same function calculates on the server and feeds the on-screen hint.
- To set the value: compare area to cover with units in past reports before approval.

## Data
Planned `db/migrations/011_unit_sizing.sql`: `inspections.units_suggested` (TINYINT UNSIGNED NULL),
`coverage_used` (INT UNSIGNED NULL), `units_reason` (VARCHAR(20) NULL), `units_note` (VARCHAR(150) NULL).

## Files touched
`app/options.php` · `app/inspections.php` · `public/inspection.php` · `public/assets/form.js` ·
`app/prechecks.php` · `db/migrations/011_unit_sizing.sql`

## Plan → Tasks

## Test (copy into `docs/testing/test-plan.md` when done)
1. Coverage empty → no suggestion. Set 500, area 1200 → suggests 3; area 500 → 1.
2. Accept with one tap → saved. Enter 5 → reason required; "Other" needs a note.
3. Change coverage → old records keep their stored values.
4. Convert a pre-check → both estimates visible. Report shows neither.

## Rollback
Revert the commit. The added columns can stay.
