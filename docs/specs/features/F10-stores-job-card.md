# F10 — Materials list to stores + install job card

Status: Spec   ·   Phase: 2   ·   Owner: Owner   ·   Effort: 1 d   ·   Depends on: F03, F05, F06, F07

## Why (problem + evidence)
E5: material needs are read out of free text, so installs start with items missing. F03 made the
materials structured; this gets them to stores before the day, and to the installer on one sheet.

## Scope
- In: a printable install job card per inspection; a plain-text pick list to send to stores by
  WhatsApp or copy.
- Out: stock levels, purchasing, prices, a stores login, automatic sending (F13), changing materials
  from the card, combined pick list for several jobs.

## User stories
- As office staff, I send stores the material list and install date in two taps.
- As stores, I read one clear list with quantities and sizes and tick what I packed.
- As an installer, I carry one card with the address, materials, cutting work and marked photos.

## Acceptance criteria
- AC-1 Given an inspection with a final report, office, admin and its engineer can open the job card;
  others get 403; without a final report it is not offered.
- AC-2 The card shows code, client, phone, address, PIN, install date (F07, else "Not captured"),
  inspector, installation and mounting type, cutting, glass, grill, ducting, additional requirements
  and the materials with quantity, unit and size.
- AC-3 With several units and different lists, materials are grouped per unit and followed by a total
  per item and size.
- AC-4 Annotated and installation location photos are printed; none means no empty section.
- AC-5 Print gives A4 portrait with no menus or buttons, pick and install tick boxes, signature lines
  and "Printed on <date time>".
- AC-6 "Send to stores" offers WhatsApp and Copy with: code, society or PIN, install date and the
  material totals. [ASSUMPTION] No client name, phone, street address or photos.
- AC-7 An inspection with no materials shows "No materials listed" and offers no send.
- AC-8 Each send or copy is written to `audit_log`.
- AC-9 The card links to the F07 status page to mark Material Ready; nothing changes the stage by itself.

## Design notes
- New page `public/jobcard.php?id=`: HTML with a print stylesheet; the phone or browser saves it as PDF
  (no Dompdf). [ASSUMPTION] Stores receive a printout or the WhatsApp text, not app access.
- [ASSUMPTION] Stores number is config `stores_whatsapp`; empty → WhatsApp asks for the contact.
- Item names and units come from `materials` in `app/options.php`. Linked from preview and list.

## Data
Reads `inspections`, `inspection_materials`, `photos`, `status_history` (F07). No migration.

## Files touched
`public/jobcard.php` · `app/jobcard.php` · `public/preview.php` · `public/index.php` ·
`public/assets/css/components.css` · `public/assets/js/ui.js` · `config.sample.php`

## Plan → Tasks

## Test (copy into `docs/testing/test-plan.md` when done)
1. Two units with different materials → grouped lists and correct totals by hand.
2. Print preview → A4, no menus, tick boxes, signature lines, photos not cut across pages.
3. Send to stores → message has no name, phone or street; audit entry written.
4. No materials → "No materials listed". Draft inspection → no job card. Other engineer's `?id=` → 403.

## Rollback
Revert the commit. No data change.
