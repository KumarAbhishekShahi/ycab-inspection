# ADR-0002 Dompdf for PDFs, vendored in git
Status: Accepted · 2026-12-12

**Decision.** Use Dompdf (pure PHP, HTML/CSS → PDF). Install with Composer locally and commit
`vendor/` so the server needs no Composer.

**Why.** Same HTML template for preview and PDF (F05 AC-1); works on shared hosting; no binaries.
mPDF is the fallback if CSS support becomes a problem.

**Trade-offs.** Larger repo; AI must never read `vendor/` (blocked in `.claude/settings.json`).
