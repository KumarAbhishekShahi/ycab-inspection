# F01 — Mobile inspection form

Status: Spec · Phase: 1 · Effort: 2–3 d · Depends on: F00, F06 (login; build F06 first or stub the user)

## Why
E2 (PIN missing 15/21), E3 (contact missing 14/21), E4 ("12:00 am" defaults), E6 (mixed inspector
contact). The visit already happens, so a structured form improves every report with no change for
the customer. Quick win #1.

## Scope
- In: sections 1, 2, 3, 6, 7 of the client spec; validation; save draft per section; edit draft.
- Out: auto address (F02), installation section (F03), photos (F04), PDF (F05).

## Fields (values come from `app/options.php` — do not hard-code)
| Section | Field | Type | Rules |
|---|---|---|---|
| 1 | Client / Company Name | text | required, 2–120 chars |
| 1 | Site Address | textarea | required (F02 auto-fills) |
| 1 | Person(s) Met | text | optional |
| 1 | Contact Number | tel | required, Indian mobile `^[6-9]\d{9}$` (strip +91/spaces) |
| 1 | Inspection Date | date | required, pre-filled today, not in future |
| 1 | Inspection Time | time | required, pre-filled now (rounded to 5 min), editable |
| 1 | Location PIN | text | required, `^[1-9]\d{5}$` |
| 2 | Total Area at Site (sq ft) | number | required, 50–100000 |
| 2 | Area to Cover (sq ft) | number | required, ≤ Total Area |
| 2 | Total Recommended Units | number | required, 1–50 |
| 3 | Building Type, Sealing, Dampness, Leakages, AC Type, Fresh Air Provision, Site Type, Building, Outside Air | select | all required; no pre-selected value |
| 6 | Remarks | textarea | optional, ≤2000 chars |
| 7 | Inspected By | auto = logged-in user | read-only |
| 7 | Inspector Contact | auto = user phone | read-only, phone format |

## Acceptance criteria
- AC-1 On a 375 px wide phone the form is usable without horizontal scroll; tap targets ≥44 px.
- AC-2 Submitting with a required field empty shows an error next to that field; nothing is lost.
- AC-3 Contact "+91 98991 82035" is saved as "9899182035"; "12345" is rejected.
- AC-4 Date/time are pre-filled with now and saved exactly as edited; "12:00 am" appears only if chosen.
- AC-5 Each "Save & continue" stores a draft (status `draft`); reopening shows saved values.
- AC-6 Area to Cover > Total Area is rejected with a clear message.
- AC-7 Every POST has a valid CSRF token; all output is escaped.
- AC-8 Inspection gets a code `YCAB-YYYY-NNNN` on first save.

## Data
`inspections` table (migration 001). No new migration expected.

## Files touched
`public/inspection.php` (form, ?id= for edit) · `app/inspections.php` (validate/save/load) ·
`app/views/layout.php` · `public/assets/app.css` · `public/assets/form.js` · `app/options.php` (read)

## Plan → Tasks
1. [ ] Layout + CSS (mobile-first, sections as collapsible cards)
2. [ ] `inspections_validate(array): array $errors` + normalisers (phone, PIN)
3. [ ] Save/load draft; code generator
4. [ ] Form page with errors + CSRF
5. [ ] Manual test on phone viewport; add to test plan

## Test
1. Fill all fields on a phone viewport → save → reopen → values intact.
2. Try invalid phone, PIN, area → field errors shown.
3. Leave a dropdown unselected → blocked.
