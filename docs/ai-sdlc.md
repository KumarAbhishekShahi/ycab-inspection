# AI-SDLC — how this project is built with AI, safely and cheaply

## Lifecycle, roles and gates
```mermaid
flowchart LR
  I[Idea] --> CR[CR / spec<br/>product-owner] --> DOR{Ready?} --> UX[UX notes<br/>ux-designer]
  UX --> T1[Test design<br/>qa-engineer] --> D[Build<br/>ycab-engineer] --> T2[Test run<br/>qa-engineer]
  T2 --> R[/review<br/>code-reviewer + control-owner/] --> M{Merge} --> REL[/release<br/>release-manager/] --> P[Deploy by human]
```
| Stage | Who (agent / human) | Command | Gate (must be true to continue) |
|---|---|---|---|
| Idea → CR/spec | product-owner, **owner approves** | `/cr`, `/spec` | Status: Approved; Definition of Ready PASS |
| UX | ux-designer | (in spec) | Screens, states, copy in spec (UI features only) |
| Test design | qa-engineer | `/tests Fxx` | Every AC has ≥ 1 test case |
| Build | ycab-engineer (developer) | `/feature Fxx` | Only spec scope; unit tests for logic |
| Test run | qa-engineer, **human runs manual cases** | `/tests Fxx run` | All P1 pass, results recorded |
| Review | code-reviewer + control-owner | `/review` | No Blocker; control GO |
| Release | release-manager, **human deploys** | `/release` | REL-01 gate ✓; tag + notes |
| Operate | control-owner | `/audit` (monthly) | Risks reviewed; controls ✅ |

## RACI (R = does, A = accountable, C = consulted)
| Activity | Owner (human) | product-owner | ux-designer | ycab-engineer | qa-engineer | code-reviewer | control-owner | release-manager |
|---|---|---|---|---|---|---|---|---|
| Specs/CRs | A | R | C | C | C | | C | |
| Design | A | C | R | C | | | | |
| Code | A | | C | R | C | C | | |
| Tests | A | C | | C | R | | C | |
| Compliance | A | | | | | C | R | |
| Release | A | | | | C | | C | R |

## Definition of Ready / Done
- **Ready:** see `.claude/agents/product-owner.md`.
- **Done:** ACs PASS · `docs/testing/features/Fxx-tests.md` with recorded P1 results · unit tests for new
  logic green in CI · `/review` no Blocker · control-owner GO · spec/roadmap status Done · CHANGELOG +
  STATE updated · commit message per GIT-02.

## Traceability chain
`CR-NNNN` → `Fxx` spec (AC-n) → test cases `TC-Fxx-nn-mm` → commit `Fxx: …` → review record →
release tag → CHANGELOG. Any link missing = not Done.

## Guard-rails for AI (summary of `docs/rules/ai-usage.md`)
Humans approve specs, merges and deploys · no customer data/secrets in prompts · AI output reviewed and
tested, never trusted blindly · facts about law/APIs verified at source · sessions small (token rules
in `CLAUDE.md`) · AI features in the product advise, people decide.

## Token economy (why the structure looks like this)
Short always-loaded `CLAUDE.md` · `STATE.md` instead of re-exploring · `INDEX.md` routing · specs list
files touched · rules with IDs (reviews cite IDs, not paragraphs) · role agents run in their own context
and return ≤ 30-line reports · `/clear` between features · cheaper model for release checks.
