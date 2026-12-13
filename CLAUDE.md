# YCAB Inspection — AI working rules (always loaded; keep under 60 lines)

Mobile web app for YOGa Clean Air (Yogan Solutions Pvt. Ltd.): engineers fill a site-inspection
form → branded PDF report → tracking to installation. Plain PHP 8.1+ / MySQL on cPanel shared
hosting (thefinalleap.top). No frameworks, no Node at runtime.

## Token budget rules (the owner has very limited tokens — obey strictly)
1. Start every session by reading `docs/STATE.md` (≈30 lines). Do NOT scan the repo.
2. Use `docs/INDEX.md` to pick the ONE or TWO docs you need. Never read all of `docs/`.
3. For a feature, read only its spec `docs/specs/features/Fxx-*.md` + the files in its
   "Files touched" list. Do not grep the whole repo unless the spec is wrong.
4. If `graphify-out/GRAPH_REPORT.md` exists, read it before any Glob/Grep.
5. Never read: `vendor/`, `storage/`, `*.pdf`, `*.jpg`, `*.png`, `docs/prompts/` (unless asked),
   `graphify-out/graph.json`.
6. One feature or CR per session. Finish with `/handoff`, then the user runs `/clear`.
7. Answers: short. No recaps of files you just wrote. Diffs over full rewrites.

## Workflow (spec-driven) — details in `.claude/skills/ycab-engineer/SKILL.md`
spec → plan (inside spec) → tasks (inside spec) → implement → verify → update
`docs/STATE.md`, `docs/product/roadmap.md` status, `CHANGELOG.md`.
- New idea or change? Write a CR from `docs/specs/_template-cr.md` first. No code without an
  approved spec/CR (Status: Approved).
- Behaviour not in the spec = do not build it. Ask.

## Non-negotiables (full list: `docs/specs/constitution.md`)
- Keep the existing report layout & branding (see `docs/product/context.md`).
- PDO prepared statements, CSRF on every POST, `e()` on every echo, uploads outside web root.
- Dropdown values and materials live ONLY in `app/options.php`.
- DB changes ONLY via a new numbered file in `db/migrations/`; never edit an applied one.
- Must run on shared hosting: no shell_exec, no long jobs, respect upload limits.

## Roles, rules, lifecycle (details: `docs/ai-sdlc.md`)
- Agents in `.claude/agents/`: product-owner · ux-designer · qa-engineer · code-reviewer ·
  control-owner (compliance gate, GO/NO-GO) · release-manager. Developer = `ycab-engineer` skill.
- Rules with IDs in `docs/rules/` (PHP, SEC, PRV, UX, TST, GIT/REL, AI, CMP) — read only the relevant file.
- Done = ACs pass + `docs/testing/features/Fxx-tests.md` results + `php tests/run.php` green +
  `/review` no Blocker + control-owner GO.

## Commands
`/spec Fxx [Fyy]` write spec(s) from the roadmap · `/feature Fxx` build a feature · `/cr <idea>` draft a change request · `/verify Fxx` test against
acceptance criteria · `/tests Fxx [run]` design/run test cases · `/review` code + compliance review ·
`/release` release gate & notes · `/audit` monthly compliance audit · `/handoff` update STATE.md.

## Local run
`docker compose up -d` → http://localhost:8090 · health: /health.php?key=local-health-key
