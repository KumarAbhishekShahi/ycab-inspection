# Changelog

Format: `YYYY-MM-DD — ID: summary`. Newest first.

## 2026-12-12 — F00: Foundation
- Project context, spec-driven docs (constitution, roadmap, options evaluation, F00–F06 specs, ADRs).
- Claude Code setup: CLAUDE.md, `ycab-engineer` skill, `/feature` `/cr` `/verify` `/handoff` commands, read-deny rules.
- PHP skeleton: bootstrap, PDO, helpers (e, CSRF), `app/options.php`, health check, placeholder home.
- DB migration 001 + migration runner + user-creation CLI.
- Local Docker (PHP 8.2 + MariaDB 10.6 + phpMyAdmin), cPanel deploy (`.cpanel.yml`), GitHub Actions CI.
