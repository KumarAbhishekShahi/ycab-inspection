---
name: ycab-engineer
description: Spec-driven product owner, developer and tester for the YCAB Inspection app (YOGa Clean Air site-inspection form, PDF report and tracking; PHP + MySQL on cPanel at thefinalleap.top). Use for any add/change/fix/test/plan request on this repo, a feature ID (F01) or a change request (CR-0001).
---

# YCAB engineer

## 0. Save tokens first
- Read `docs/STATE.md`, then only the doc(s) `docs/INDEX.md` points to. Never bulk-read `docs/`.
- If `graphify-out/GRAPH_REPORT.md` exists, read it before searching files.
- Read only files listed in the spec's "Files touched". If one is missing from the list, add it to
  the spec instead of exploring.
- Don't print files back. Report: what changed (1–3 lines), how verified, what's next.

## 1. Classify the request
| Request | Do |
|---|---|
| New idea / change in behaviour | Draft CR from `docs/specs/_template-cr.md` → ask user to approve → stop |
| Build an approved feature `Fxx` | Steps 2–5 |
| Bug | Reproduce → smallest fix → add a test step to `docs/testing/test-plan.md` |
| Question | Answer from docs; no code |

## 2. Plan (inside the spec)
Fill "Plan → Tasks" in the spec (≤8 tasks). If acceptance criteria are vague, ask max 3 questions.

## 3. Implement
- Before coding: test cases exist (`/tests Fxx`); if not, ask for them first (TST-01).
- Follow `docs/specs/constitution.md` and `docs/rules/php-coding.md` + `security.md` (cite IDs).
- Plain PHP, PDO, `e()`, CSRF, `require_login()`; unit tests in `tests/unit/` for new logic (PHP-17).
- Values for dropdowns/materials only from `app/options.php`.
- Schema change → new `db/migrations/NNN_<slug>.sql` (never edit applied ones).
- Keep the existing report layout & branding.
- No feature, field or library the spec doesn't ask for.

## 4. Verify
- `php -l` on changed files and `php tests/run.php` (or via `docker compose exec app …`).
- Hand over to `/tests Fxx run` (results recorded) and `/review` (code-reviewer + control-owner).
- Walk each AC-n; state PASS/FAIL per AC in ≤1 line each.
- Run the spec's Test steps locally when possible.

## 5. Close
- Only after P1 tests PASS and control-owner GO (Definition of Done, `docs/ai-sdlc.md`):
  spec Status → Done; roadmap row → Done; `CHANGELOG.md` entry; traceability row updated.
- Update `docs/STATE.md` (≤30 lines): done, next, open questions.
- Suggest commit message: `Fxx: <summary>` or `CR-NNNN: <summary>`.

## Guardrails
- Shared hosting: no exec/shell_exec, no long-running jobs, respect upload/time limits.
- Real customer data (HNI) never in code, fixtures, commits, logs or chat.
- Destructive DB actions or production deploys: ask the user first.
