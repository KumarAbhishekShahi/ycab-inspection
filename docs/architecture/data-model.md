# Data model (source of truth: `db/migrations/`)

| Table | Purpose | Key columns |
|---|---|---|
| `users` | Staff logins | role (admin/engineer/office), phone, password_hash, active |
| `inspections` | One site inspection = one report | code `YCAB-YYYY-NNNN`, client fields, area/units, 9 assessment fields, installation fields, status, pdf_path, pdf_version, inspector_id |
| `inspection_materials` | Structured bill of materials | inspection_id, unit_no (0 = all units), item_code (from options.php), qty, size |
| `photos` | Uploaded images | inspection_id, category (site/location/annotated/customer), unit_no, file_path, caption, sort |
| `status_history` | Lineage of status changes (F07 uses it) | inspection_id, from_status, to_status, user_id, at |
| `share_links` | Signed expiring links for PDFs / customer uploads | token_hash, inspection_id, purpose, expires_at |
| `audit_log` | Who did what, when | user_id, action, entity, entity_id, ip, at |
| `login_attempts` | Lockout after failed logins | username, ip, at |
| `schema_migrations` | Applied migration files | filename, applied_at |
| `prechecks` *(planned, 002)* | Public pre-check answers + triage (F08) | code `PC-YYYY-NNNN`, contact, property answers, ref_code, consent_at, suggested_decision/reasons, decision, inspection_id |
| `precheck_photos` *(planned, 002)* | Guided customer photos | precheck_id, slot, file_path |

Pre-checks are kept apart from `inspections` so untrusted public input never mixes with engineer
data until staff press "Convert to inspection". `share_links.purpose` adds `precheck` (no migration).

## Why this shape
- Dropdown values are stored as short codes (e.g. `wall`) and labelled via `app/options.php`, so
  renaming a label never needs a migration.
- Materials are rows, not columns, so new items need no schema change (F03 AC-5).
- `unit_no` handles multi-unit sites without a separate units table (simplicity).
- Status values: draft → submitted → quoted → material_ready → scheduled → installed → closed
  (+ lead, visit_scheduled for F07).
