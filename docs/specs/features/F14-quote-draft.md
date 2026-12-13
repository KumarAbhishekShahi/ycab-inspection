# F14 — Quote draft from materials and unit count

Status: Spec   ·   Phase: 3   ·   Owner: Owner   ·   Effort: 2–3 d   ·   Depends on: F03, F05, F06, F07

## Why (problem + evidence)
Quote lag: after the report, someone prices the job again by hand from the remarks. F03 made units and
materials structured, so a priced draft can be ready at once. Needs stable F03 data first.

## Scope
- In: a rate list kept by admin; a draft quote built from units and materials; editing lines; a
  printable quote with versions.
- Out: sending automatically, online acceptance or payment, invoices and tax filing, stock or cost and
  margin, discount approval flow.

## User stories
- As office staff, I open a finalised inspection and get a priced draft that I can adjust and print.
- As an admin, I change a price once and new quotes use it.
- As the owner, I can see which price each past quote used.

## Acceptance criteria
- AC-1 Admin sets a rate for the unit and for each `materials` item (and size, where `has_size`); only
  admin edits rates, and each change is audited.
- AC-2 Given a final report, office and admin get a draft with a line for units (quantity = total
  units) and one per material total (quantity × rate); engineers get 403.
- AC-3 A line with no rate is shown as "Rate missing"; the quote cannot be finalised until it is filled.
- AC-4 Office can change quantity, rate or description, remove lines and add free lines.
- AC-5 [ASSUMPTION] Totals are subtotal, optional discount amount, GST at `quote.gst_percent`
  (default 18) and grand total, in rupees, rounded to two decimals.
- AC-6 Finalising freezes the figures as v1; later rate changes do not alter it; editing makes v2 and
  keeps v1.
- AC-7 The printable quote shows company branding, quote number, date, client, lines, totals,
  [ASSUMPTION] validity of 15 days and the configured terms text, on A4 without menus.
- AC-8 If the inspection's materials or units changed after the draft, a warning offers to rebuild.
- AC-9 [ASSUMPTION] Finalising offers "Mark as Quoted" (F07); it does not change the stage by itself.
- AC-10 Rates and amounts appear nowhere for engineers or customers, including the inspection report.

## Design notes
- Pages: `public/admin/rates.php`, `public/quote.php?id=`. Amounts are computed on the server.
- Item names and units come from `materials`; the database holds only prices.
- [ASSUMPTION] One rate list for all customers and locations.

## Data
Planned `db/migrations/010_quotes.sql`: `rates` (item_key, size, rate, updated_by, updated_at), `quotes`
(id, inspection_id, version, status, discount, gst_percent, totals, created_by, finalised_at),
`quote_lines` (quote_id, item_key, description, qty, unit, rate, amount).

## Files touched
`public/quote.php` · `public/admin/rates.php` · `app/quotes.php` · `public/preview.php` ·
`public/index.php` · `app/views/layout.php` · `app/options.php` · `config.sample.php` ·
`public/assets/css/components.css` · `db/migrations/010_quotes.sql`

## Plan → Tasks

## Test (copy into `docs/testing/test-plan.md` when done)
1. Two units with different materials → line quantities and totals match a hand calculation.
2. Remove a rate → "Rate missing", finalise blocked.
3. Finalise, change a rate → v1 unchanged; new draft uses the new rate.
4. Change materials on the inspection → rebuild warning.
5. Engineer opens `/quote.php` or `/admin/rates.php` → 403.

## Rollback
Revert the commit. The new tables are additive.
