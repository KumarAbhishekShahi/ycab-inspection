# F11 — KPI dashboard

Status: Spec   ·   Phase: 2   ·   Owner: Owner   ·   Effort: 1–2 d   ·   Depends on: F07, F08, F18

## Why (problem + evidence)
There is no reporting: management cannot see how long a lead takes to reach installation, or whether
remote surveys really save visits. The pilot needs these numbers, and F18 AC-10 is waiting for them.

## Scope
- In: one dashboard page for office and admin with six KPIs, stage counts, AI-check quality, a period
  filter; an "extra trip was needed" flag on remote inspections.
- Out: charts library, exports, emails or scheduled reports, per-engineer ranking, revenue (F14).

## User stories
- As the owner, I open one page and see volume, turnaround and visits avoided for a chosen period.
- As office staff, I record that a remote job needed an extra trip, so the remote rules can be judged.

## Acceptance criteria
- AC-1 Office and admin can open the dashboard; engineers get 403 and see no menu link.
- AC-2 Period: last 30 days (default), last 90 days, all time (by Asia/Kolkata date).
- AC-3 [ASSUMPTION] The six KPIs are:
  1. New pre-checks and new inspections (two counts).
  2. Reports finalised (first time each inspection became Inspected).
  3. Median days, inspection created → Inspected.
  4. Median days, Inspected → Quoted.
  5. Median days, Quoted → Installed.
  6. Visits avoided: remote inspections as % of those finalised, and how many of them needed an extra trip.
- AC-4 A median with no data shows "—", never 0; each KPI shows how many records it counted.
- AC-5 Durations use the first time a stage was reached; a skipped stage is left out of that median.
- AC-6 "Pipeline now" shows the count per stage; tapping one opens the filtered list.
- AC-7 AI check, per provider: photos checked, how many staff marked "AI wrong", % not marked wrong, and
  remote jobs with an extra trip (F18 AC-10). Fake-provider figures are labelled "test data".
- AC-8 Office or admin can set and clear "Extra trip needed" (with a note) on a remote inspection; both
  are written to `audit_log`.
- AC-9 With 500 inspections the page loads in < 2 s; no personal data appears on it.

## Design notes
- Stat cards in two columns on a phone; no JavaScript needed; period as GET `?period=30|90|all`.
- Queries in `app/kpi.php`; the flag is set on the F07 status page.
- [ASSUMPTION] "Agreement" means checks not marked wrong: staff flag only errors, so it overstates agreement.

## Data
Reads `inspections`, `status_history` (F07), `prechecks`, `ai_checks`. Planned
`db/migrations/006_extra_trip.sql`: `inspections.extra_trip_at` (DATETIME NULL),
`inspections.extra_trip_note` (VARCHAR(255) NULL).

## Files touched
`public/dashboard.php` · `app/kpi.php` · `public/status.php` · `app/status.php` · `app/views/layout.php` ·
`public/assets/css/components.css` · `public/assets/icons.svg` · `db/migrations/006_extra_trip.sql`

## Plan → Tasks

## Test (copy into `docs/testing/test-plan.md` when done)
1. Seed fake inspections with known history dates → each KPI matches a hand calculation.
2. Empty database → counts 0, medians "—", no errors.
3. Switch 30 / 90 / all → numbers change as expected.
4. Engineer opens `/dashboard.php` → 403.
5. Flag a remote inspection "Extra trip needed" → KPI 6 and AI panel count it; clear it → gone.
6. Mark a photo "AI wrong" → AI panel changes.

## Rollback
Revert the commit. Migration 006 adds two nullable columns that old code ignores.
