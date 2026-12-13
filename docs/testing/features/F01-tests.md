# F01 — Mobile inspection form · Test scenarios & cases

Spec: `docs/specs/features/F01-inspection-form.md` · Rules: `docs/rules/testing.md` · Owner: qa-engineer
Test data: fake only. Viewport 375 px (Chrome DevTools → iPhone SE) unless stated.
Worked example of the standard format — other features follow `docs/testing/_template-tests.md`.

## Scenarios
| ID | Scenario | Type | ACs | Priority |
|---|---|---|---|---|
| TS-F01-01 | Engineer completes and saves a full inspection | Functional | AC-5, AC-8 | P1 |
| TS-F01-02 | Required fields and formats are enforced | Negative | AC-2, AC-3, AC-6 | P1 |
| TS-F01-03 | Date/time are true values, never silent defaults | Functional | AC-4 | P1 |
| TS-F01-04 | Only the right people can see/edit an inspection | Security | AC-7 (+F06 AC-3) | P1 |
| TS-F01-05 | Form is safe against CSRF and injection | Security | AC-7 | P1 |
| TS-F01-06 | Usable on a phone | UX | AC-1 | P2 |
| TS-F01-07 | Dropdowns come only from options.php | Functional | (constitution) | P2 |

## Test cases

### TC-F01-01-01 — Save a complete inspection
- P1 · Functional · Manual · Pre: logged in as engineer "Test Engineer"
- Data: Client "Test Client", phone 9999999999, address "Test Address, Sector 1", PIN 122002, area 2000/1500,
  units 2, all dropdowns chosen, remarks "test"
- Steps: 1. New inspection 2. Fill all sections 3. Save & continue on each section 4. Open list
- Expected: inspection listed with code `YCAB-<year>-NNNN`, status Draft, values as entered · AC-5, AC-8

### TC-F01-01-02 — Draft reopens with values intact
- P1 · Functional · Manual · Pre: TC-F01-01-01 done
- Steps: 1. Log out, log in 2. Open the inspection
- Expected: every field shows the saved value · AC-5

### TC-F01-01-03 — Code generated once and unique
- P2 · Data · Manual (DB) · Steps: create two inspections; in phpMyAdmin check `inspections.code`
- Expected: two different codes, sequential, none NULL after first save · AC-8

### TC-F01-02-01 — Missing required field
- P1 · Negative · Steps: leave Client Name empty → Save
- Expected: error next to Client Name; all other typed values still present · AC-2

### TC-F01-02-02 — Phone normalised
- P1 · Negative · Automated: unit `tests/unit/HelpersTest.php` covers helpers; phone normaliser case to add
  when its function name is confirmed · Data: "+91 99999 99999"
- Expected: saved as `9999999999` · AC-3

### TC-F01-02-03 — Invalid phone rejected
- P1 · Negative · Data: "12345", "5999999999" · Expected: field error "Enter a 10-digit Indian mobile" · AC-3

### TC-F01-02-04 — Invalid PIN rejected
- P1 · Negative · Data: "012345", "12345", "ABCDEF" · Expected: field error on PIN · (spec field rules)

### TC-F01-02-05 — Area to cover larger than total area
- P1 · Negative · Data: total 1000, cover 1500 · Expected: clear error, not saved · AC-6

### TC-F01-02-06 — Unselected dropdown blocks save
- P1 · Negative · Steps: leave "Dampness" unselected · Expected: field error · (spec)

### TC-F01-03-01 — Date/time pre-filled with now
- P1 · Functional · Steps: open new form at a known time · Expected: today's date and current time (5-min
  rounding), editable · AC-4

### TC-F01-03-02 — Edited time saved exactly
- P1 · Functional · Data: 10:35 · Expected: report/list show 10:35 am; "12:00 am" never appears unless chosen · AC-4

### TC-F01-04-01 — Logged-out access blocked
- P1 · Security · Steps: log out; open `/inspection.php?id=<id>` · Expected: redirected to login · F06

### TC-F01-04-02 — Engineer cannot open another engineer's inspection
- P1 · Security · Pre: inspection by engineer A · Steps: log in as engineer B; open its URL
- Expected: 403 page, no data shown · F06 AC-3

### TC-F01-05-01 — CSRF token required
- P1 · Security · Steps: DevTools → remove `csrf` hidden input → Save
- Expected: request rejected (403/419 page); nothing saved · AC-7

### TC-F01-05-02 — HTML/script is escaped
- P1 · Security · Data: Client Name `<script>alert(1)</script>` · Steps: save; open list and form
- Expected: text shown literally, no alert · AC-7

### TC-F01-05-03 — SQL-like input stored as text
- P2 · Security · Data: remarks `' OR 1=1 --` · Expected: saved and shown literally; no error · PHP-03

### TC-F01-06-01 — Phone layout
- P2 · UX · Steps: 375 px viewport; scroll whole form · Expected: no horizontal scroll; buttons ≥ 44 px;
  inputs don't zoom on focus (iOS) · AC-1

### TC-F01-07-01 — Options source of truth
- P2 · Functional · Automated: `tests/unit/OptionsTest.php` · Expected: every assessment field group
  exists in `app/options.php` with ≥ 2 options

## Results
| Date | Commit | Tester | Env | Passed | Failed | Blocked | Notes |
|---|---|---|---|---|---|---|---|
| — | — | — | — | — | — | — | not run yet: run `/tests F01 run` |
