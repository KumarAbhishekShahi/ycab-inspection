# F05 — PDF report: preview, final, share

Status: In progress · Phase: 1 · Effort: 2–3 d · Depends on: F01, F03, F04 · Needs: logo file from client

## Why
E1 (logo broken 21/21), E7 (orphan footer page), E8 (file names). Manual report making is the
biggest delay between visit and quote. Auto-generation turns hours into minutes.

## Scope
- In: HTML preview page (same template as PDF) → "Edit" or "Confirm & generate" → Dompdf PDF saved,
  inspection status `submitted`; download; "Share on WhatsApp" (wa.me link with a signed, expiring
  link to the PDF); regenerate after edit (new version, old kept).
- Out: WhatsApp API sending (F13), customer e-sign.

## Layout (keep existing; additions marked +)
Header logo + title → client block + date/time right → PIN / Total Area / Area to Cover / Units →
2-col grid (Building Type | Sealing · Dampness+ | Leakages · AC Type | Fresh Air · Site Type |
Building · Outside Air) → + Installation Requirements (2-col) → + Materials table (Item | Qty | Size,
per unit if different) → Site Photos → + Installation Location Photos → + Annotated Photos (3 per row,
captions) → Remarks (grey box) → Inspected by (name + phone) → footer on every page.

Rules: missing value → "Not captured" (italic grey). Footer via Dompdf page footer, not trailing
content (fixes E7). Photos avoid page-break-inside. A4 portrait. Logo embedded as base64 data URI
(fixes E1). File name `YCAB_Inspection_<ClientSlug>_<PIN>_<YYYYMMDD>_v<n>.pdf`.

## Acceptance criteria
- AC-1 Preview and PDF show identical content; logo renders.
- AC-2 A report with no photos and short remarks fits on 1 page; no page has only the footer.
- AC-3 Missing optional values print "Not captured".
- AC-4 Share opens WhatsApp with a prefilled message + link; link expires after config `share_link_days` (default 14) and then returns 410.
- AC-5 Editing after final creates v2; v1 remains downloadable to office/admin.
- AC-6 Generation of a 12-photo report completes in < 20 s on shared hosting (check max_execution_time).

## Data
`inspections.pdf_path`, `inspections.pdf_version`, `share_links` table (migration 001).

## Files touched
`public/preview.php` · `public/report.php` (download) · `public/r.php` (public signed link) ·
`app/report.php` · `app/views/report_template.php` · `public/assets/brand/logo.png` · `vendor/` (Dompdf) ·
`composer.json` · `composer.lock` · `public/inspection.php` (preview link, edit after final)

## Plan → Tasks
1. Vendor Dompdf (Composer in Docker, platform PHP 8.1).
2. `report_template.php`: one template for preview and PDF; no lat/lng.
3. `report.php`: data, blockers (F01 required fields, F04 photos), generate version, share link, send file.
4. `preview.php`: preview, Confirm & generate (audit `finalise`), download, share, old versions.
5. `report.php` (download) and `r.php` (public link: latest version, 410 when expired).
6. `inspection.php`: preview link; fields editable after final, photos stay draft-only (F04).
7. Verify AC-1…6.

## Notes
- Final submit needs the F01 required fields and materials to be complete, plus the F04 photos.
- After final, fields stay editable; photos are locked (F04: "delete before final").
- A share link serves the latest version. Tokens are random; only their hash is stored (migration 001).
- "Persons met" is not printed (not in the layout above).
- AC-1 logo: verified with a placeholder image; waits for the client file at `public/assets/brand/logo.png`.
  Until then the report prints the company name as text.
