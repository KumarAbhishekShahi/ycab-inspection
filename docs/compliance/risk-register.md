# Risk register (owner: control-owner; reviewed monthly via `/audit`)

Score = Likelihood (1–3) × Impact (1–3). ≥ 6 = High.

| ID | Risk | L | I | Score | Mitigation | Owner | Status |
|---|---|---|---|---|---|---|---|
| R-01 | `secret.txt` committed and pushed to GitHub (private repo) — credentials may be exposed | 3 | 3 | 9 | Rotate every secret in it NOW; `git rm secret.txt`; pre-commit hook + CI secret scan; consider history purge | Owner | **Open** |
| R-02 | Free AI tier uses HNI home photos for model training | 2 | 3 | 6 | `fake` provider default; ADR-0007 terms review; minimised payload; customer notice | control-owner | Mitigated (until enabled) |
| R-03 | Spam/fake submissions on the public pre-check page | 2 | 1 | 2 | Honeypot, time trap, rate limits; Turnstile via CR if needed | Dev | Mitigated |
| R-04 | Customer data on engineers' personal phones/WhatsApp | 3 | 2 | 6 | Upload straight to app; delete local copies after upload; staff guidance | Owner | Open |
| R-05 | Not ready for DPDP Rules obligations (≈ May 2027): notice, erasure, breach process | 2 | 3 | 6 | PRV rules; C-08/C-10/C-12 to ✅ by Q1 2027 | control-owner | Open |
| R-06 | Backups not verified; data loss on shared hosting | 2 | 3 | 6 | Daily backups + quarterly restore test (REL-07) | Owner | Open |
| R-07 | Single maintainer / AI-dependent knowledge | 2 | 2 | 4 | Specs, ADRs, STATE.md, README keep knowledge in repo | Owner | Mitigated |
| R-08 | Remote-OK decision wrong → extra trip / poor install | 2 | 2 | 4 | Rules + staff confirmation; install-day check; metric (AI-12) | Ops | Mitigated |
| R-09 | Commit hygiene (pasted `git status` as messages) hides change history | 3 | 1 | 3 | GIT-02, PR template, commit-msg check in hook | Owner | Open |
| R-10 | Dependency vulnerability in Dompdf chain | 1 | 2 | 2 | Watch releases; update; CI | Dev | Mitigated |
