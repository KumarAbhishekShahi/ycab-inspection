# CR-0001 — Public "pre-check" link (no login) to decide if a site visit is needed

Date: 2026-12-12 · Requested by: Owner · Status: Approved (2026-12-12) — **amended by CR-0002** (Draft:
full-detail self-survey, client can choose a visit, insufficient info → visit, AI photo check). Once CR-0002
is approved, it wins where they differ. · Size: M
Affects: F08 (rewritten), F07, F11, F17 (inputs), roadmap order · New: ADR-0006

## Change
Add a link that anyone can open **without logging in** — the HNI customer, family member, house
manager, PA or office admin — and answer only the few questions that tell us whether an engineer
needs to visit before quoting. Staff then decide: **remote quote**, **video call first**, or
**site visit**. This replaces the planned F08 ("customer pre-survey link, per inspection, expiring")
with a broader, simpler version, and moves it ahead of the other Phase 2 items.

## Why
- Today every lead becomes a physical visit, scheduled over phone/WhatsApp (travel across NCR, waiting
  for slots). Many sites — apartments with an openable normal-glass window or balcony — follow a known
  pattern (`docs/product/options-evaluation.md`, options B/D/F/G).
- HNIs delegate: the person who can take a photo of the window is often staff. A no-login link they
  can forward removes one step (phone call to collect basics) and often a whole trip.
- Evidence from the 21 reports: the decisive facts are few — ventilation point, glass type, outside
  air, AC type (FCU/central), site status, building type, area/rooms. These can be asked in plain words.
- The structured answers become the first record of the lead (tracking, referral source) and pre-fill
  the inspection form (less typing, F01).

## What the customer sees (≈2–3 minutes, mobile, English; Hindi later via CR)
Only 7 required answers; every other question has "Don't know" and is optional.
1. **About you:** name ★, mobile ★, "I am the" Owner / Family / Staff (house manager, PA) / Office admin.
2. **Property:** PIN ★ (locality shown), society/building name, property type ★ (Apartment high-rise /
   Builder floor / Independent house-villa / Farmhouse / Office), status (Living / Under renovation /
   Under construction), rooms to cover ★ (1–10+), approx. area band (<1,000 / 1,000–2,000 /
   2,000–4,000 / 4,000+ sq ft / Don't know).
3. **Where the unit could sit outside** ★ (main room): Openable window / Fixed glass / Grill or ventilator /
   Balcony / Only an outside wall / Don't know; glass type Normal / Toughened / Don't know; outside near
   kitchen exhaust, DG set, garbage or road traffic? Yes / No / Don't know; AC type Split-window /
   Central-VRV with ducts / Don't know; society permission for outside fixtures: Not needed / Have it /
   Need to check / Don't know.
4. **Photos (optional, up to 4):** guided tiles — "Window/balcony from inside", "View outside from it",
   "Nearest power socket", "Floor plan (photo/screenshot)". Optional video link (Google Drive/YouTube
   unlisted) — no video upload (hosting limits).
5. **Consent ★** (unticked box, purpose text, privacy link) + best time to call. Submit → thank-you page
   with what happens next and the company WhatsApp number.

## What staff see
New "Pre-checks" list (badge for new ones). Each pre-check shows answers, photos and a **suggested
triage** (rules below) with the reasons. Staff choose the final decision (with a note if they override),
tap WhatsApp/call, and can **Convert to inspection** — a draft inspection pre-filled from the answers,
photos attached as "Customer Uploads".

## Triage rules (suggestion only — staff decide) [ASSUMPTION — tune with the client]
- **Site visit required** if any: only an outside wall (core cut) · fixed or toughened glass ·
  central/VRV ducted AC · under construction · office · farmhouse/villa with > 4 rooms · outside air
  near exhaust/DG set · society permission "need to check".
- **Remote quote possible** if all: openable window, grill or balcony · normal glass (or not glass) ·
  outside air not near pollution source · Living · ≤ 4 rooms · ≥ 2 of the guided photos ·
  society permission not needed / have it. The installation day starts with a quick check;
  if it fails, it becomes the inspection (no extra trip).
- **Video call first** — everything else (usually "Don't know" answers or missing photos).

## Two ways to share the same page
- **General link** `…/check` — for WhatsApp status, website, referrers. Optional `?ref=<code>` records
  who referred (referral attribution, F11/F16).
- **Personal link** `…/check/<token>` — staff create it for a known lead; name/phone pre-filled;
  expires (default 14 days); one submission.

## Impact
- Screens: new public `check.php` + thank-you; staff `prechecks.php` list/detail; "Create pre-check link"
  button. Report/PDF: unchanged.
- Data: new tables `prechecks`, `precheck_photos` (planned migration `002_prechecks.sql`); `share_links.purpose`
  gains value `precheck` (no schema change). Convert reuses `inspections` + `photos` (category `customer`).
- `app/options.php`: new groups `pc_role`, `pc_property_type`, `pc_area_band`, `pc_vent_point`,
  `pc_glass`, `pc_yes_no_dk`, `pc_ac`, `pc_permission`, `pc_decision`.
- Security: first page that accepts data without login → spam/abuse controls (ADR-0006,
  `docs/architecture/security.md` §Public pages).
- Risk to existing behaviour: none — separate tables and pages; inspections unchanged until "Convert".

## Acceptance criteria (summary — full list in `docs/specs/features/F08-precheck-link.md`)
- AC-1 Link works without login on a phone; 7 required answers; completes in ≤ 3 minutes.
- AC-2 Staff see each pre-check with a suggested decision and the reasons; can override with a note.
- AC-3 "Convert to inspection" creates a pre-filled draft with the photos attached.
- AC-4 Spam controls: honeypot + time check + rate limit; uploads re-encoded; nothing readable publicly.
- AC-5 Consent recorded (time + text version); pre-check deletable on request.

## Files touched
See F08 spec. Docs updated by this CR: roadmap, options-evaluation, data-model, security, overview,
INDEX, STATE, CHANGELOG, ADR-0006.

## Decision needed from the owner/client
Approve this CR, and confirm: triage thresholds (4 rooms, ≥2 photos), who gets notified of new
pre-checks (email/WhatsApp number), privacy-notice URL, retention for pre-checks that never convert
(proposed 12 months), and the public URL (proposed `inspect.thefinalleap.top/check`).
