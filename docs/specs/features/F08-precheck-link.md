# F08 — Public pre-check link + visit triage

Status: In progress (CR-0002 built; AC-2 and real email pending) · Phase: 2 (first) · Effort: 3–4 d · Depends on: F01, F04, F06
Source: `docs/specs/changes/CR-0001-public-precheck-link.md` (questions, triage rules, reasons)

> **Amended by CR-0002** — question set (full detail, per room), outcome model (VISIT client-requested /
> insufficient / technical, STAFF REVIEW, REMOTE OK), "prefer physical inspection" option and AI photo
> check (F18) follow `docs/specs/changes/CR-0002-remote-self-survey-and-ai-photo-check.md`.
> CR-0002 was approved on 2026-12-12. The changes are built (2026-12-12); "CR-0002 changes" below replaces AC-1, AC-3, AC-11 and AC-12 where they differ.

## Why
Every lead is a physical visit today. A no-login, forwardable link lets the HNI or their staff
answer the few decisive questions, so staff can quote remotely, do a video call, or send an engineer
already knowing the site. Removes the "call to collect basics" step and some trips.

## Scope
- In: public form (general link + personal token link), guided photos (≤4), consent, thank-you page;
  staff list/detail with suggested triage + override; create personal link; convert to inspection;
  email notification of new pre-checks; delete on request.
- Out: video upload (link only), Hindi (later CR), WhatsApp API (F13), calendar booking, automated
  quote (F14), customer seeing anything after submit.

## User stories
- As a house manager, I open a link from WhatsApp, answer in 3 minutes, add photos, done — no account.
- As office staff, I see new pre-checks, the suggested decision and why, and I call/WhatsApp back.
- As an engineer, a converted pre-check gives me a pre-filled draft and photos before I travel.

## Acceptance criteria
- AC-1 `/check` opens without login on a 375 px phone; required: name, mobile (`^[6-9]\d{9}$`), PIN,
  property type, rooms, ventilation point, consent. All other fields optional with "Don't know".
- AC-2 A first-time user completes it in ≤ 3 minutes (timed test with 3 people).
- AC-3 Up to 4 photos (images only, ≤ 8 MB each before resize), resized on the phone, re-encoded on
  the server, stored outside the web root, viewable only by logged-in staff.
- AC-4 Optional video link accepts only `https://` URLs; stored as text, never fetched or embedded.
- AC-5 Spam controls: hidden honeypot field; submissions faster than 10 s rejected; max 5 submissions
  per IP per hour and 3 per mobile per day; failures show a friendly message. (Turnstile/CAPTCHA only
  if spam appears — separate CR.)
- AC-6 Consent box is unticked by default; submit blocked without it; consent time + text version saved.
- AC-7 After submit: thank-you page with next steps + company WhatsApp number; nothing submitted is
  shown again (no public read-back); reloading does not resubmit.
- AC-8 `?ref=<code>` (letters/digits ≤ 30) is stored; invalid values ignored.
- AC-9 Personal link `/check/<token>`: name/phone pre-filled; expires after `share_link_days`; one
  submission; expired/used → friendly page with the WhatsApp number. Token stored hashed.
- AC-10 Staff list (`office`, `admin`; engineers see ones converted to them) with new-count badge,
  filter by decision/status; detail shows answers, photos, suggested decision + reasons.
- AC-11 Suggested decision follows the CR-0001 rules exactly (unit-testable function); staff can set a
  different decision only with a note; both are kept.
- AC-12 "Convert to inspection" creates a draft inspection with client name, phone, PIN, society in
  address, site type, AC type, outside air, installation type guess; photos copied as `customer`; link
  between the two kept; converting twice is blocked.
- AC-13 New pre-check sends one email to `precheck_notify_email` (config); failure is logged, not shown.
- AC-14 Admin can delete a pre-check (and its photos) on request; action written to `audit_log`.
- AC-15 Every staff action (view, decide, convert, delete, create link) is in `audit_log`.

## CR-0002 changes (to build)
Question list, field mapping, outcome table and technical visit rules: read them in CR-0002.
- AC-16 The self-survey asks CR-0002 sections A–E, rooms repeat 1…N, one section per screen with a
  progress bar; answers autosave in the browser; personal links resume server-side; every optional
  question offers "Don't know"; each photo slot shows an example and tip.
- AC-17 "I prefer a physical inspection" is on every step; when chosen only contact, address/PIN and
  preferred slots are required.
- AC-18 Photos per room: window/balcony inside★, view outside★, power socket★, measuring tape (optional);
  per property: facade, floor plan (optional). Video stays a link.
- AC-19 Outcome follows CR-0002 rules 1–6 (unit-testable function) with reasons and completeness %.
  Until F18 is built, rule 3 is skipped and rule 6 cases become STAFF REVIEW.
- AC-20 Missing required answers/photos are listed before submit; the client can still submit.
- AC-21 REMOTE OK and VISIT both create a pre-filled draft inspection (`source` = remote/onsite); the
  office confirms REMOTE OK; remote PDFs add "Remote inspection based on customer-supplied information".
- AC-22 Consent text includes that photos may be checked by an automated AI service and that the
  submitter may share the owner's details.

Data: `db/migrations/003_selfsurvey.sql` (`precheck_rooms`; `prechecks.client_prefers_visit`,
`completeness_pct`, `outcome`, `outcome_reasons`; `inspections.source`).
Extra files: `db/migrations/003_selfsurvey.sql` `public/inspection.php` `app/inspections.php`
`app/lib/images.php` `app/views/report_template.php`

## Design notes
- Pages: `public/check.php` (form + POST; token via `?t=` or rewrite `/check/<token>`),
  `public/check_done.php`, `public/prechecks.php` (list), `public/precheck.php?id=` (detail + actions),
  `public/api/precheck_photo.php` (upload during form, tied to a short-lived form session key).
- Logic: `app/prechecks.php` — validate, save, `precheck_suggest(array $answers): array{decision, reasons}`,
  convert. Labels/values only from `app/options.php` (`pc_*` groups).
- Public page has no session login; CSRF via a per-form token in the PHP session (cookie SameSite=Lax).
- Personal links reuse `share_links` (`purpose = 'precheck'`).
- Look: company logo + name; short, warm copy; one question per row; big tap targets; progress dots
  (About you → Property → Window/balcony → Photos → Consent).
- Notifications via PHP `mail()` (or SMTP if the host requires it — check on cPanel).

## Data (planned migration `002_prechecks.sql` — write it when implementing)
`prechecks`: id, code `PC-YYYY-NNNN`, status (new/reviewed/converted/closed), name, mobile, submitter_role,
pin, society, property_type, site_status, rooms, area_band, vent_point, glass_type, near_pollution,
ac_type, society_permission, video_link, best_time, ref_code, share_link_id, consent_at,
consent_version, suggested_decision, suggested_reasons (JSON), decision, decision_note, decided_by,
decided_at, inspection_id, ip_hash, created_at. Indexes: status, mobile, pin, created_at.
`precheck_photos`: id, precheck_id, slot (window_inside/outside_view/socket/floor_plan), file_path,
width, height, bytes, created_at. Retention per CR-0001 (proposed 12 months if not converted).

## Files touched
`public/check.php` `public/check_done.php` `public/prechecks.php` `public/precheck.php`
`public/api/precheck_photo.php` `public/.htaccess` (pretty URL) `app/prechecks.php` `app/options.php`
`app/views/layout.php` (nav badge) `db/migrations/002_prechecks.sql` `config.sample.php`
(`precheck_notify_email`, `company_whatsapp`, `privacy_url`) `public/assets/check.js` `public/assets/app.css`

## Plan → Tasks (CR-0002, 2026-12-12)
1. Migration 003 (rooms table, new columns, old rows mapped to outcomes), `pc_*` options.
2. `app/prechecks.php`: fields, soft "missing" list, outcome rules, drafts, save, decide, convert + material estimate.
3. Public form: screens, rooms, physical-inspection toggle, autosave, location pin, photo slots with drawings.
4. Staff list/detail for outcomes and rooms; remote/onsite drafts.
5. Remote line on the report; remote drafts need no engineer photos.
6. Rule table test, end-to-end and browser checks on Docker.

Added to Files touched: `app/report.php` (passes `remote` to the template), `app/lib/images.php`, `public/inspection.php`.

## Build notes (2026-12-12, CR-0002)
- Verified on Docker: 22 rule cases, 33 end-to-end checks, 9 headless-browser checks. Not run: AC-2 timed test, real email, real phone, PDF by eye.
- AC-19: without F18 nothing is suggested REMOTE OK. Staff choose it (note required), then convert.
- Sending is blocked only by name, mobile, PIN, consent and badly formed values (plus address and visit times for a physical inspection).
- "Don't know" on a required question counts as missing. Glass "Don't know" (not required) does not.
- "Use my location" attaches a map pin only; the address is typed (public address lookup not built).
- [ASSUMPTION] Estimates: one unit per room; cut or glass replacement by opening type; exhaust fan → Inline Fan; heavy traffic → Chemical.
- Personal links keep answers and photos on the server. Upload cap raised to 80 per IP per hour.
- Not built: automatic 12-month deletion, a "close" action.

## Test
1. Logged out, phone viewport: `/check?ref=TEST`, fill name, mobile, PIN, consent → Send lists what is missing → Send anyway → "Visit: information insufficient", ref shown.
2. Tick "I prefer a physical inspection" → 3 steps; needs address and visit times → "Visit: client requested".
3. All required answers + 3 photos per room, openable normal glass → "Staff review"; only outside wall → "Visit: technical".
4. Save decision "Remote OK" with a note → Create remote inspection → pre-filled draft, customer photos; report shows the remote line.
5. Convert without that decision → visit draft, no remote line.
6. Personal link: answer partly, open on another device → answers and photos there; after sending → "no longer active".
7. Submit 6 times quickly from one IP → 6th blocked. Under 10 s → rejected. Honeypot → rejected. `.php` renamed `.jpg` → rejected.
8. Admin deletes the pre-check → photos gone; audit entry present.

## Rollback
Revert the commit(s). Migration 002 adds two tables and, on `share_links`, makes `inspection_id` nullable and adds
`prefill_name`, `prefill_mobile`, `used_at`. The old code works with these left in place.
Migration 003 is not backward compatible for staff screens (old decision codes are renamed): revert only before real data exists, or restore a database backup.
