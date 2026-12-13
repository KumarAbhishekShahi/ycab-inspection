# Git & release rules (GIT-xx, REL-xx)

## Git
- GIT-01 `main` = deployable. Work on `feature/Fxx-slug`, `cr/NNNN-slug` or `fix/slug`; merge by PR.
- GIT-02 ★ Commit message: `Fxx: summary`, `CR-NNNN: summary` or `fix: summary` (≤ 72 chars) + optional
  body. Never paste `git status` output as the message.
- GIT-03 ★ Never commit secrets, `config.php`, `.env`, real customer data, PDFs, DB dumps or `storage/`.
  Install the pre-commit hook (`scripts/hooks/pre-commit`, README §AI-SDLC) — it blocks these.
- GIT-04 One feature/CR per PR; PR uses the template checklist; CI must be green.
- GIT-05 AI-assisted commits keep the `Co-Authored-By` trailer (AI-07).
- GIT-06 Don't rewrite pushed history on `main` (except an approved secret purge).

## Release
- REL-01 ★ Release gate: CI green + P1 tests pass (TST-07) + `/review` with no Blockers + control-owner GO.
- REL-02 Version tag `vYYYY.MM.DD-n` on the deployed commit; CHANGELOG entry under that tag.
- REL-03 Deploy only via cPanel Git "Deploy HEAD Commit" (ADR-0005); never edit files on the server.
- REL-04 New migrations: back up DB first (cPanel backup), then `scripts/migrate.php`, then smoke test.
- REL-05 Rollback plan written in the PR (revert commit + migration notes).
- REL-06 Deploy in low-traffic hours; announce to staff if the UI changes.
- REL-07 Quarterly: restore a backup to a test DB and run smoke tests (SEC-17).
