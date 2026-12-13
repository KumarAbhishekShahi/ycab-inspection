## What & why
<!-- Fxx / CR-NNNN: one or two lines. Link the spec. -->

## Checklist (Definition of Done — docs/ai-sdlc.md)
- [ ] Spec/CR is **Approved** and this PR stays within its scope
- [ ] Unit tests for new logic; `php tests/run.php` green; CI green
- [ ] `docs/testing/features/Fxx-tests.md` updated; P1 cases run and results recorded
- [ ] `/review` done: no Blocker from code-reviewer; control-owner **GO** (record in `docs/compliance/reviews/`)
- [ ] No secrets, `config.php`, real customer data, PDFs or dumps in the diff
- [ ] New migration? Backup + rollback note below
- [ ] UI change? Checked at 375 px; follows `docs/rules/ui-ux.md`
- [ ] CHANGELOG, roadmap status and `docs/STATE.md` updated
- [ ] Commit messages follow `Fxx: summary` (GIT-02)

## Rollback
<!-- revert commit / migration notes -->
