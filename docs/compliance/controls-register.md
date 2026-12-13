# Controls register (owner: control-owner)

How each rule is actually enforced, and the evidence an auditor (or `/audit`) checks.
Status: ✅ in place · 🟡 partial · ❌ missing.

| ID | Control | Rules | How / evidence | Frequency | Status |
|---|---|---|---|---|---|
| C-01 | Specs/CRs approved before code | AI-01, AI-03 | Spec/CR `Status: Approved`; PR template checkbox | Every change | ✅ |
| C-02 | Independent code review | AI-04, SEC-xx, PHP-xx | `/review` output in PR; control record in `reviews/` | Every PR | 🟡 new |
| C-03 | Compliance gate before release | REL-01 | control-owner GO record in `reviews/` | Every release | 🟡 new |
| C-04 | Automated checks in CI | TST-04, PHP-01 | `.github/workflows/ci.yml`: lint, unit tests, migrations, secret scan | Every push | ✅ |
| C-05 | Secret prevention | SEC-07, GIT-03 | `.gitignore`, pre-commit hook, CI gitleaks | Every commit | 🟡 hook must be installed per machine; `secret.txt` still tracked (R-01) |
| C-06 | Test evidence per feature | TST-01/02/07 | `docs/testing/features/*`, `traceability.md` results rows | Every feature/release | 🟡 F02–F18 files pending |
| C-07 | Access control & audit log | SEC-03/04/16 | `require_login/role`, `audit_log` table | Continuous | ✅ (verify per feature) |
| C-08 | Consent & notice on public page | PRV-02/03 | F08 consent stored with version; privacy notice URL | Continuous | 🟡 notice URL pending |
| C-09 | AI data minimisation & kill-switch | PRV-06, AI-08–13 | `ai.provider=fake` default; payload redaction test (F18 AC-6); ADR-0007 before real provider | Monthly | ✅ (fake) |
| C-10 | Retention & erasure | PRV-10/11 | Retention cron + admin erase tool | Monthly | ❌ not built |
| C-11 | Backups & restore test | SEC-17, REL-07 | cPanel backup schedule; restore log | Daily / quarterly | ❌ evidence missing |
| C-12 | Incident response | PRV-13, CMP-02 | `incident-response.md`; contacts filled | Yearly drill | 🟡 contacts pending |
| C-13 | Licence compliance | CMP-08/09 | `licences.md` up to date with `composer.lock` | Every dependency change | ✅ |
| C-14 | Log retention 180 days, no PII | CMP-03, PRV-09 | Host log settings; app logs IDs only | Quarterly | 🟡 verify host |

## Processors (who receives personal data)
| Processor | Receives | Purpose | Location | Terms checked |
|---|---|---|---|---|
| Hosting (thefinalleap.top cPanel host) | All app data, photos, PDFs | Run the app | [verify] | [verify] |
| Email (host SMTP / PHP mail) | Staff emails, pre-check alerts (name, PIN) | Notifications | [verify] | [verify] |
| Geocoder (OSM Nominatim / Google) | GPS coordinates only | Address + PIN | outside India | usage policy (F02) |
| AI provider (F18) | Downscaled photos + non-identifying answers | Photo check | — | Not enabled (fake) — ADR-0007 required |
| WhatsApp (wa.me links) | Message text staff choose to send | Share reports | Meta | staff-initiated only (CMP-05) |
