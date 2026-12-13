# Docs index — read ONLY what the question needs

| If you need…                                    | Read                                          | Size |
|-------------------------------------------------|-----------------------------------------------|------|
| Current status / what to do next                | `docs/STATE.md`                               | XS   |
| Business context, report layout, evidence       | `docs/product/context.md`                     | S    |
| Why physical visit vs customer upload etc.      | `docs/product/options-evaluation.md`          | M    |
| Feature list, order, why, status                | `docs/product/roadmap.md`                     | S    |
| Rules that never change (stack, security, UX)   | `docs/specs/constitution.md`                  | S    |
| A specific feature                              | `docs/specs/features/Fxx-*.md`                | S    |
| Write a new feature spec / change request       | `docs/specs/_template-feature.md`, `_template-cr.md` | XS |
| A change request (why a feature changed)        | `docs/specs/changes/CR-NNNN-*.md`             | S    |
| Folder layout, request flow                     | `docs/architecture/overview.md`               | S    |
| Tables and why                                  | `docs/architecture/data-model.md` (+ `db/migrations/`) | S |
| Security checklist                              | `docs/architecture/security.md`               | S    |
| Past decisions                                  | `docs/decisions/ADR-*.md` (titles below)      | XS   |
| Manual test checklist                           | `docs/testing/test-plan.md`                   | S    |
| Test cases of a feature / coverage matrix       | `docs/testing/features/Fxx-tests.md`, `traceability.md` | S |
| Rules (coding, security, privacy, UX, testing, git, AI, compliance) | `docs/rules/README.md` → one rule file | S |
| Lifecycle, roles, gates, Definition of Done     | `docs/ai-sdlc.md`                             | S    |
| Controls, risks, incidents, licences            | `docs/compliance/*.md`                        | S    |
| Full consultant prompt (for other AI tools)     | `docs/prompts/consultant-prompt.md`           | L — only if asked |

## Decisions
- ADR-0001 Plain PHP + MySQL on cPanel, no framework
- ADR-0002 Dompdf for PDF, vendored in git
- ADR-0003 wa.me share links before WhatsApp Cloud API
- ADR-0004 Keep both Sealing and Dampness fields
- ADR-0005 Deploy with cPanel Git Version Control + .cpanel.yml
- ADR-0006 Public pre-check page without login (proposed, CR-0001)

## Change requests
- CR-0001 Public pre-check link (no login) + visit triage → F08 · Approved (amended by CR-0002)
- CR-0002 Remote self-survey (full detail) + AI photo check → F08, F18 · Draft
- CR-0003 Colourful, engaging, lean UI/UX: design system + refresh → F19 · Draft
