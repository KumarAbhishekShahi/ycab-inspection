# Testing rules (TST-xx)

- TST-01 ★ Every feature (Fxx) and CR has a test file `docs/testing/features/Fxx-tests.md` (template:
  `docs/testing/_template-tests.md`) **before** it is marked Done. Bugs add a regression case to the
  feature's file.
- TST-02 ★ Every acceptance criterion (AC-n) maps to ≥ 1 test case; the traceability matrix
  `docs/testing/traceability.md` shows Feature → AC → TC → result.
- TST-03 Cover per feature: happy path, validation/negative, permissions (each role + logged out),
  security (CSRF, injection, upload abuse where relevant), mobile viewport, and data checks in DB.
- TST-04 Automate what is pure logic: unit tests in `tests/unit/*Test.php`, run by `php tests/run.php`
  locally and in CI (rules engines like `precheck_suggest`, validators, normalisers, formatters).
- TST-05 Manual cases have exact steps, fake test data, and a single expected result each.
- TST-06 IDs: scenario `TS-Fxx-nn`, case `TC-Fxx-nn-mm`. Priority P1 (blocks release) / P2 / P3.
- TST-07 ★ Before every deploy: all P1 cases of changed features + the smoke suite pass locally;
  results recorded (date, tester, PASS/FAIL, build/commit) in the feature's test file.
- TST-08 After deploy: smoke suite on production with a test record, then delete it.
- TST-09 Test data is fake only (PRV-12); test photos are generic (no real homes).
- TST-10 A failed P1 case blocks release; a known P2/P3 failure needs an entry in STATE.md "Known risks".
