# Fxx — <Feature name> · Test scenarios & cases

Spec: `docs/specs/features/Fxx-*.md` · Rules: `docs/rules/testing.md` · Owner: qa-engineer
Test data: fake only (e.g. "Test Client", 9999999999, PIN 122002). Viewport: 375 px unless stated.

## Scenarios
| ID | Scenario | Type | ACs | Priority |
|---|---|---|---|---|
| TS-Fxx-01 | <happy path> | Functional | AC-1, AC-2 | P1 |
| TS-Fxx-02 | <validation / negative> | Negative | AC-3 | P1 |
| TS-Fxx-03 | <roles / permissions / logged out> | Security | AC-… | P1 |
| TS-Fxx-04 | <CSRF / injection / upload abuse> | Security | — | P1 |
| TS-Fxx-05 | <mobile / accessibility> | UX | — | P2 |
| TS-Fxx-06 | <privacy: consent, no PII leak> | Privacy | — | P1 |

## Test cases
### TC-Fxx-01-01 — <title>
- Priority/Type: P1 · Functional · Automated: no | unit (`tests/unit/XTest.php::name`)
- Preconditions: <logged in as engineer, migration applied…>
- Data: <fake values>
- Steps: 1. … 2. … 3. …
- Expected: <one observable result>
- AC: AC-1

<!-- repeat per case -->

## Results
| Date | Commit | Tester | Env | Passed | Failed | Blocked | Notes |
|---|---|---|---|---|---|---|---|
| YYYY-MM-DD | abc1234 | name | local/prod | n | n | n | failed IDs… |
