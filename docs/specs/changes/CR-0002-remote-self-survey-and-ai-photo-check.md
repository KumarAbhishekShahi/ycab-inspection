# CR-0002 — Remote self-survey (full detail) + AI photo check to avoid inspection visits

Date: 2026-12-12 · Requested by: Owner · Status: Approved (2026-12-12) · Size: L
Amends: CR-0001 / F08 (where they differ, this CR wins) · Adds: F18 · Affects: F01, F04, F07, F11
Related ADRs: ADR-0006 (public page, no login), ADR-0007 (AI provider, proposed below)

## Change (owner's words, clarified)
1. **One page without login** that can be shared with the client (HNI, family or staff) and that asks
   for **as much detail as needed to decide, without a visit, whether an inspection is required** —
   not the bare minimum of CR-0001. Goal: replace the inspection visit for straightforward sites.
2. **The client can always choose a physical inspection** instead (at the start or at any step).
3. **If the information supplied is insufficient or unclear, a visit is done** — never guess.
4. **A program using free LLM (vision) APIs checks the uploaded photos**: is each photo the right
   subject, clear enough, and do the photos support the client's answers? Its output helps staff decide
   "remote OK" vs "visit". **Built first with a fake LLM** (deterministic, no external calls); a real
   free provider is switched on later by config.

## Why
- Reducing inspections is the quickest win: a visit costs an engineer half a day in NCR traffic and
  adds days before the quote; most apartment installs follow a known pattern.
- The inspection report (F01/F03) needs ~25 facts. A client can supply most of them with guided
  questions and photos; only a few (core-cut feasibility, exterior mounting safety) truly need eyes on site.
- Manual photo review by staff is slow and inconsistent; an automatic first check flags missing or
  unusable photos immediately, so the client can fix them while still on the page.
- Keeping an explicit "I prefer a physical inspection" option protects the premium relationship.

## Decision model (replaces CR-0001 triage)
Every self-survey ends in exactly one **suggested outcome** with reasons; staff confirm or override
(with a note). Order of evaluation:

| # | Condition | Suggested outcome |
|---|---|---|
| 1 | Client chose "I prefer a physical inspection" | **VISIT — client requested** |
| 2 | Any required answer missing, or required photo slot empty | **VISIT — information insufficient** (list what's missing) |
| 3 | AI photo check (F18): a required photo is wrong subject / unusable, or a high-confidence contradiction with an answer | **VISIT — information insufficient** (list photos + reasons) |
| 4 | Any technical "visit" rule (below) | **VISIT — technical** |
| 5 | AI check unavailable (provider down / quota) | **STAFF REVIEW** (never blocks; staff look at photos) |
| 6 | Otherwise | **REMOTE OK** — remote inspection report + quote; installation day starts with a 10-minute check |

Before submit, the page shows the client what is still missing (rule 2) and photo problems the AI
found (rule 3, when it runs in time) so they can fix them — this is what turns many "insufficient"
cases into "remote OK".

**Technical visit rules [ASSUMPTION — confirm with client]:** only an outside wall available (core cut) ·
toughened or fixed glass · central/VRV ducted AC (FCU) · under construction · office/commercial ·
outside air near kitchen exhaust, DG set or garbage · society permission "need to check" · unit must
go above ground floor with no balcony/ledge access from inside · > 4 units/rooms · independent
house/farmhouse with > 2 rooms (multiple exterior options to compare) · dampness "bad".

## What the self-survey asks (mapped to inspection report fields)
Required (★) unless the client chose physical inspection, in which case only contact, address/PIN and
preferred slots are required.

**A. About you & preference** — name★, mobile★, I am Owner / Family / Staff / Office admin★, email,
best time to call, **"I prefer a physical inspection" toggle** (visible on every step).
**B. Property** — address★ (with "use my location"), PIN★, society/building, tower & floor number★,
property type★ (Apartment / Builder floor / Independent house-villa / Farmhouse / Office),
building age (Old / Modern ≈ under 10 years) → *Building Type*, status★ (Living / Under renovation /
Under construction) → *Site Type*, Interconnected / Independent floor → *Building*, total area (sq ft)★,
area to cover (sq ft)★, AC type★ (Split-window / Central-VRV ducted / Don't know) → *AC Type*,
existing fresh air (None / Exhaust fan / TFA / Don't know) → *Fresh Air Provision*, dampness on walls
(None / Some / A lot) → *Dampness*, gaps around doors/windows (No / Some / Many) → *Leakages/Sealing*,
anything near the windows outside: kitchen exhaust / DG set / garbage / heavy traffic / none★ →
*Outside Air*, society permission for outside fixtures★ (Not needed / Have it / Need to check / Don't know).
**C. Rooms to cover (repeat 1…N)★** — room name, approx. size (L×W ft or sq ft), where the unit could go:
openable window / fixed glass / grill-ventilator / balcony / only outside wall / don't know★,
glass type (Normal / Toughened / Don't know), approx. opening size W×H (in/ft), outside of the window
reachable from inside (balcony/ledge)? (Yes/No/Don't know), nearest power socket (<2 m / 2–5 m / >5 m).
→ *Installation Type, Mounting, Cutting, Glass, Grill, Ducting, materials (estimate)*.
**D. Photos (guided, with example pictures and tips)** — per room: ① window/balcony from inside, full
frame★ ② view outside from it★ ③ nearest power socket★ ④ opening with a measuring tape (optional,
improves remote sizing). Per property: ⑤ building facade where the unit would be visible (optional),
⑥ floor plan photo/screenshot (optional). Video: link only (Drive/YouTube unlisted), optional.
**E. Consent★** — DPDP consent (unticked), "photos may be checked by an automated AI service" line,
submitter confirms they may share the owner's details.

Design for length: one section per screen, progress bar, autosave in the browser after every answer,
"finish later" (personal links resume server-side), every non-required question has "Don't know",
example photo next to each photo slot. Target: 8–12 minutes with photos; contact-only path for
"physical inspection" ≤ 2 minutes.

## Outputs for staff
- Pre-check detail: answers, photos with AI verdict per photo, **suggested outcome + reasons**,
  completeness %, contradictions.
- **REMOTE OK → "Create remote inspection"**: a draft inspection pre-filled from answers (all mapped
  fields above + estimated materials), photos attached as "Customer Uploads", marked
  `source = remote`. Engineer/office reviews and generates the normal PDF (F05) — same layout,
  with a line "Remote inspection based on customer-supplied information".
- **VISIT → "Schedule visit"**: draft inspection pre-filled the same way (engineer arrives prepared;
  fewer fields to fill on site).
- Client receives (via staff WhatsApp, ADR-0003) either the quote/next steps or visit slot options.

## Impact
- F08 spec: question set, outcomes and conversion rules change as above (F08 to be updated when CR approved).
- New F18 (AI photo check) — story in `docs/specs/features/F18-ai-photo-check.md`.
- Data (planned, write migration on implementation): `prechecks` gains rooms (child table
  `precheck_rooms`), `client_prefers_visit`, `completeness_pct`, `outcome`, `outcome_reasons`;
  new `ai_checks` (per photo result + raw response + provider/model/prompt version) and `ai_jobs` queue;
  `inspections.source` (`onsite` / `remote`).
- `app/options.php`: new `pc_*` groups for the questions above, `pc_outcome`, `ai_verdict`.
- PDF (F05): one extra line for remote inspections; layout otherwise unchanged.
- Hosting: AI runs from a cPanel cron worker (no long web requests); fake provider makes no network calls.
- Privacy: see ADR-0007 and F18 — free tiers may use submitted content for model improvement; photos
  are downscaled, EXIF-stripped, and sent with no names/addresses; provider is off (`fake`) by default.

## Acceptance criteria (CR level)
- AC-1 Client can complete the self-survey without login on a phone; "I prefer a physical inspection" is
  available on every step and, if chosen, only contact + address/PIN + slots are required.
- AC-2 Outcome rules 1–6 produce the documented outcome and reasons for each case (table-driven tests).
- AC-3 Missing required answers/photos are listed to the client before submit; client can still submit
  (→ VISIT — information insufficient).
- AC-4 With `ai.provider = fake`, every photo gets a deterministic verdict; switching provider needs only
  config + API key, no code change.
- AC-5 AI failure never blocks submission or staff work (→ STAFF REVIEW).
- AC-6 REMOTE OK and VISIT both create a pre-filled draft inspection; remote PDFs carry the remote line.
- AC-7 KPIs available (F11): % pre-checks REMOTE OK, % visits avoided, AI vs staff agreement,
  remote-OK installs needing an extra trip/rework (target < 10%).

## Decisions (owner, 2026-12-12)
- Approved. AI data terms for HNI home photos: acceptable.
- Technical visit rules and thresholds: as listed above, still [ASSUMPTION] until the client confirms.
- Remote line on the PDF: "Remote inspection based on customer-supplied information".
- REMOTE OK is confirmed by the office.
- Provider: fake first; the developer picks the real free provider after checking limits and terms (ADR-0007).
