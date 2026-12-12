# F03 — Installation requirements + materials checklist

Status: Done · Phase: 1 · Effort: 1–2 d · Depends on: F01

## Why
E5: the bill of materials is free text in Remarks with 3–4 spellings per item, so stores can't plan
and installs hit missing items. Structured items make the report usable as a pick list (and later
feed F10 job card and F14 quote).

## Scope
- In: section 4 of the client spec + a materials checklist, per unit when units > 1
  ("Same for all units" toggle default ON to keep it fast).
- Out: pricing, stock levels.

## Fields (values in `app/options.php`; items marked [ASSUMPTION] need client confirmation)
| Field | Type |
|---|---|
| Installation Type | select `installation_type` |
| Mounting Type | select `mounting_type` (Ceiling / Wall / Floor / Ceiling with Trap Door) |
| Cutting Requirement | multi-select `cutting` |
| Glass Replacement Required | Yes/No + Glass Type select `glass_type` when Yes |
| Custom Grill Required | Yes/No |
| Ducting Required | Yes/No |
| Ducting Type | select `ducting_type` (shown only if Ducting = Yes) |
| Additional Requirements | textarea |
| Materials checklist | each item in `materials`: checkbox + qty (+ size if `has_size`) |
| Glass delivery date | date, optional (seen in remarks) |
| Phased install | "Install now: n of N units" number, optional |

## Acceptance criteria
- AC-1 Every item in `options.php` `materials` renders as a checkbox with unit label (m, ft, nos).
- AC-2 Ticking an item requires qty > 0; size required where `has_size` is true.
- AC-3 Ducting Type is hidden and not required unless Ducting = Yes.
- AC-4 With units = 2 and "Same for all units" OFF, the section repeats per unit and saves `unit_no`.
- AC-5 Adding a new item in `options.php` makes it appear with no other code change.

## Data
`inspections` columns (installation fields) + `inspection_materials` (migration 001).

## Files touched
`public/inspection.php` (section 4) · `app/inspections.php` · `public/assets/form.js` · `app/options.php` ·
`public/assets/app.css` (checkboxes)

## Decisions
- Required when section 4 is saved: Installation Type, Mounting Type, Cutting, Glass Replacement,
  Custom Grill, Ducting; Glass Type / Ducting Type only when the answer is Yes. The rest is optional.
- Cutting "None" cannot be combined with other choices. "Install now" cannot exceed total units.
- Materials: quantity up to 2 decimals. With 1 unit, or "Same for all units" ON, `unit_no` = 0.

## Plan → Tasks
1. [x] Section 4 fields: validate, save, load
2. [x] Materials: validate, save per unit, load
3. [x] Section 4 form + show/hide (form.js, app.css)
4. [x] Verify AC-1…5 and re-run F01 checks

## Test
1. Save section 4 with Ducting = No → no Ducting Type shown or asked; with Yes → required.
2. Tick an item without qty (and size where asked) → error; fill it → saved and reloads.
3. Units = 2, "Same for all units" OFF → one checklist per unit; values stay with their unit.
4. Add an item to `materials` in `options.php` → it appears with no other change.
