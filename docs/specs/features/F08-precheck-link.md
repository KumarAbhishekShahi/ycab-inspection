# F08 — Public pre-check link + visit triage

Status: In progress · Phase: 2 (first) · Effort: 3–4 d · Depends on: F01, F04, F06
Source: `docs/specs/changes/CR-0001-public-precheck-link.md` (questions, triage rules, reasons)

> **Amended by CR-0002** — question set (full detail, per room), outcome model (VISIT client-requested /
> insufficient / technical, STAFF REVIEW, REMOTE OK), "prefer physical inspection" option and AI photo
> check (F18) follow `docs/specs/changes/CR-0002-remote-self-survey-and-ai-photo-check.md`.
> CR-0002 is still Draft: what is built here follows CR-0001 only. When CR-0002 is approved, update this
> spec from it, then run `/feature F08` again for the changes.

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

## Plan → Tasks
1. Migration 002 (new tables; `share_links` gets nullable `inspection_id`, prefill name/mobile, `used_at`), `pc_*` options, config keys.
2. `app/prechecks.php`: validate, triage, save with limits, links, convert, delete, email.
3. Public form, thank-you, photo upload API, `check.js`, CSS, pretty URL.
4. Staff list (+ create link) and detail (photos, decide, convert, delete); nav badge.
5. Inspection page: customer photos (read-only) and link back. `app/lib/images.php`: store photos outside an inspection folder.
6. Test each AC on Docker.

Added to Files touched: `app/lib/images.php`, `public/inspection.php`.

## Build notes (2026-12-12)
- Verified on Docker: all ACs pass except AC-2 (not run) and real email delivery for AC-13 (no mail server).
- Remote quote needs pollution answered "No"; "Don't know" or blank gives video call.
- Convert asks for the engineer. [ASSUMPTION] Central/VRV → FCU; pollution Yes/No → outside air Chemical/Normal.
- Not built: PIN locality on the public form, automatic 12-month deletion, a "close" action.

## Test
1. Logged out, phone viewport: open `/check?ref=TEST`, fill required only → thank-you; staff list shows it with ref.
2. Pick "Only an outside wall" → suggested "Site visit required" with that reason.
3. Openable window + normal glass + 2 photos + Living + 3 rooms + permission not needed → "Remote quote possible".
4. Submit 6 times quickly from one IP → 6th blocked. Fill in under 10 s → rejected. Fill honeypot → rejected.
5. Upload a .php renamed .jpg → rejected. Open photo URL logged out → 403.
6. Create personal link → name pre-filled → submit → reuse link → "already used". Expired → friendly page.
7. Convert → draft inspection pre-filled with photos; convert again → blocked.
8. Delete pre-check → photos gone; audit entry present.

## Rollback
Revert the commit(s). Migration 002 adds two tables and, on `share_links`, makes `inspection_id` nullable and adds
`prefill_name`, `prefill_mobile`, `used_at`. The old code works with these left in place.
