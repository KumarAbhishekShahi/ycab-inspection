# Traceability: Feature → ACs → Test cases → Last result

Updated by qa-engineer (`/tests Fxx`). A feature is Done only when every AC has ≥ 1 case and the last
run of its P1 cases passed (TST-01/02/07).

| Feature | Status | ACs | Test file | Cases (auto) | AC coverage | Last run | Result |
|---|---|---|---|---|---|---|---|
| F00 Foundation | Done | 5 | `test-plan.md` §F00 (legacy) | — | — | — | — |
| F01 Inspection form | Done | 8 | `features/F01-tests.md` | 18 (4) | 8/8 | — | not run |
| F02 Address + PIN | Done | 5 | to create: `/tests F02` | — | — | — | — |
| F03 Materials | Done | 5 | to create: `/tests F03` | — | — | — | — |
| F04 Photos | Done | 5 | to create: `/tests F04` | — | — | — | — |
| F05 PDF report | Done | 6 | to create: `/tests F05` | — | — | — | — |
| F06 Login + list | Done | 6 | to create: `/tests F06` | — | — | — | — |
| F07 Status tracking | Done | see spec | to create: `/tests F07` | — | — | — | — |
| F08 Pre-check link | Done | see spec | to create: `/tests F08` | — | — | — | — |
| F18 AI photo check | Done | 11 | to create: `/tests F18` | — | — | — | — |
| F19 UI/UX refresh | Slice A built | 9 | to create: `/tests F19` | — | — | — | — |

Shared automated tests: `tests/unit/HelpersTest.php`, `tests/unit/OptionsTest.php` (run `php tests/run.php`).
Statuses above are from the roadmap at the time of writing — qa-engineer re-checks them.
