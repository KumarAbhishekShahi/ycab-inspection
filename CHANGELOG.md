# Changelog

Format: `YYYY-MM-DD — ID: summary`. Newest first.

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
