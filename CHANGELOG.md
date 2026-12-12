# Changelog

Format: `YYYY-MM-DD — ID: summary`. Newest first.

## 2026-12-12 — F19 slice A: design system, login, list, inspection form
- New teal/sky styles split into `tokens.css`, `base.css`, `components.css` (`app.css` removed); icons, `ui.js`.
- Bottom/side navigation; list counters, status colours and instant filter.
- Inspection form: segmented buttons, section stepper, sticky save bar, +/− quantities, unit tabs.
- Admin style guide at `/styleguide.php`. No data or validation change.

## 2026-12-12 — CR-0003: UI/UX design refresh (docs only, no code)
- CR-0003 drafted: design system (tokens, ~15 components, icon sprite, style guide), "How Y-CAB works"
  diagram, photo-slot and choice illustrations, screen-by-screen refresh, performance/accessibility
  budget, 3 shippable slices. Roadmap F19, INDEX, STATE updated.

## 2026-12-12 — F18: AI photo check (fake provider)
- Photos are checked for size, darkness and blur, then by the AI provider; the customer sees retake tips on `/check`.
- A clean pre-check can now be suggested "Remote OK"; bad or doubtful photos give "Visit: information insufficient".
- Staff pre-check page shows per-photo verdicts, a summary and "AI wrong".
- Migration `004_ai_checks.sql`, new config `ai.*`, cron `scripts/ai_worker.php`. No real AI provider yet (ADR-0007).

## 2026-12-12 — F08: Remote self-survey (CR-0002)
- `/check` is now a step-by-step survey: property details, up to 10 rooms, guided photos, "I prefer a physical
  inspection", missing-answer list before sending, autosave, personal links resume.
- Outcomes: Visit (client / insufficient / technical), Staff review, Remote OK (set by staff until F18).
- Drafts are pre-filled with estimated materials and marked remote or onsite; remote reports carry a remote line
  and need no engineer photos.
- Migration `003_selfsurvey.sql` (run before using the new code). Consent text version `2026-12-v2`.

## 2026-12-12 — F08: Public pre-check link + visit triage (CR-0001 approved)
- `/check` (no login) and single-use `/check/<token>` links, up to 4 photos, consent, spam limits.
- Staff Pre-checks list/detail: suggested decision with reasons, override with note, convert to draft inspection,
  admin delete. Inspection page shows customer photos (not in the report).
- Migration `002_prechecks.sql` (run before using the new code). New config: `precheck_notify_email`,
  `company_whatsapp`, `privacy_url`.

## 2026-12-12 — CR-0002: Remote self-survey + AI photo check (docs only, no code)
- CR-0002 drafted: no-login page asks full detail (per room + guided photos) to replace inspection
  visits for simple sites; client can choose a physical inspection; insufficient/unclear info → visit;
  outcome model REMOTE OK / VISIT (client, insufficient, technical) / STAFF REVIEW.
- F18 story/spec: AI photo check with free vision LLM behind a provider interface, fake provider first.
- CR-0001 and F08 marked as amended by CR-0002; roadmap, INDEX, STATE updated.

## 2026-12-12 — CR-0001: Public pre-check link (docs only, no code)
- CR-0001 drafted: no-login link for HNIs/their staff; 7 required answers + guided photos; suggested
  triage (remote quote / video call / site visit); convert to inspection.
- F08 spec rewritten to match; roadmap moves F08 to first in Phase 2; ADR-0006 (proposed).
- Updated options evaluation (pilot measures triage accuracy), data model (planned migration 002),
  security (public pages section), INDEX, STATE.

## 2026-12-12 — F05: PDF report, preview, share
- Preview page, "Confirm & generate" (status Inspected), versioned PDFs with standard file names, download.
- "Share on WhatsApp" with an expiring public link (`share_link_days`, 14).
- Final submit is blocked until required fields and site + location photos exist (completes F04).
- Submitted inspections stay editable (photos locked). Dompdf 3.1 added in `vendor/`.

## 2026-12-12 — F04: Photos (final-submit check comes with F05)
- Section 5: three photo categories, resized on the phone, one upload per photo with progress and retry, caption, unit, delete.
- Photos are re-encoded without EXIF/GPS, stored outside the web root and served only through `photo.php`.
- New optional config `max_photos_per_category` (15).

## 2026-12-12 — F02: Auto address + PIN
- "Use my location" fills address and PIN (OpenStreetMap by default) and saves lat/lng.
- Typing a PIN shows its district and state (India Post). Logged-in, rate-limited proxies in `public/api/`.

## 2026-12-12 — F03: Installation requirements + materials
- Section 4 on the inspection form and a materials checklist, per unit when units > 1.
- New `yes_no` list in `app/options.php`.

## 2026-12-12 — F01: Mobile inspection form
- Sections 1, 2, 3, 6, 7 with validation, per-section draft save, edit, `YCAB-YYYY-NNNN` codes.
- Engineers edit their own, admins any, office read-only. New button and links on the list.
- Styles moved to `public/assets/app.css`.

## 2026-12-12 — F06: Login + inspections list
- Login/logout with lockout, roles, admin user management, searchable and paginated list, audit log.
- Per-inspection access check; create/edit audited (finalise comes with F05).

## 2026-12-12 — F00: Foundation
- Project context, spec-driven docs (constitution, roadmap, options evaluation, F00–F06 specs, ADRs).
- Claude Code setup: CLAUDE.md, `ycab-engineer` skill, `/feature` `/cr` `/verify` `/handoff` commands, read-deny rules.
- PHP skeleton: bootstrap, PDO, helpers (e, CSRF), `app/options.php`, health check, placeholder home.
- DB migration 001 + migration runner + user-creation CLI.
- Local Docker (PHP 8.2 + MariaDB 10.6 + phpMyAdmin), cPanel deploy (`.cpanel.yml`), GitHub Actions CI.
