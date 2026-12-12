---
description: Check a feature against its acceptance criteria (e.g. /verify F01)
---
Read `docs/specs/features/$ARGUMENTS-*.md` and only its "Files touched".
Run `php -l` on them. For each AC-n reply one line: `AC-n PASS|FAIL — reason`.
List fixes needed (don't apply them unless asked). No other output.
