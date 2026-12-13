---
description: Create (or run) test scenarios and test cases for a feature (e.g. /tests F01 or /tests F01 run)
---
Use the qa-engineer agent for: $ARGUMENTS
- Without "run": design mode — create/update `docs/testing/features/<Fxx>-tests.md` from the spec ACs,
  add unit tests for pure logic, update `docs/testing/traceability.md`.
- With "run": execute mode — run `php tests/run.php` + automatable checks, list manual cases for me,
  record results with the commit hash.
Reply with the agent's ≤ 8-line summary only.
