---
description: Pre-merge review of the current branch/diff by code-reviewer and control-owner (e.g. /review or /review F08)
---
Scope: $ARGUMENTS (default: `git diff origin/main...HEAD` plus uncommitted changes).
1. Run the code-reviewer agent on the scope.
2. Run the control-owner agent on the same scope (it saves its record in `docs/compliance/reviews/`).
3. Reply with both verdicts and only Blocker/Major findings (≤ 15 lines). Do not fix anything unless I ask.
