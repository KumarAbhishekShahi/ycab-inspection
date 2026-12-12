# CR-0003 — Colourful, engaging yet lean & professional UI/UX (design system + refresh)

Date: 2026-12-12 · Requested by: Owner · Status: Approved (2026-12-12, with defaults) · Size: L (in 3 slices)
Adds: F19 (write its spec from this CR on approval) · Affects: all screens; F05 PDF only as noted
Amends: `docs/specs/constitution.md` (adds a Design section on approval)

## Change
Make the app colourful, beautiful and engaging — pictures, illustrations, diagrams, icons, smooth
interactions — while staying **lean, clean, fast and professional** for HNI customers and field engineers.

## Why
- The public self-survey (F08) is the **first thing an HNI or their staff sees** of YOGa Clean Air. It must
  feel as premium as the product and the referral reputation; a plain form lowers trust and completion.
- A long self-survey (CR-0002) needs visual guidance — example pictures, a progress stepper, instant
  feedback — or people abandon it, and every abandoned survey becomes a visit again.
- Engineers fill forms on phones in sunlight, in a hurry: big, colour-coded, tappable choices are
  faster and cause fewer errors than plain dropdowns.
- One shared design system now prevents each new feature (F07, F11…) inventing its own look, and lets the
  AI assistant read one short token file instead of all CSS (saves tokens).

## Design principles (the "lean but beautiful" guard-rails)
1. **Brand-led colour, used with purpose.** Colour signals meaning (status, success, attention), not decoration.
2. **Show, don't tell.** Pictures and diagrams where people must *do* something (take a photo, choose a
   window type); text kept short.
3. **Calm and premium.** Generous white space, one accent per screen, soft shadows, rounded corners, no clutter.
4. **Fast on 4G, works on cheap phones.** No frameworks, no CDNs, no web-font bloat; everything self-hosted.
5. **Accessible.** WCAG 2.1 AA contrast, visible focus, 44 px tap targets, respects "reduce motion".
6. **Consistent.** Every screen built from the same tokens and ~15 components.

## Scope

### 1. Design system (foundation)
- **Tokens** in `public/assets/css/tokens.css` (CSS custom properties) + a 1-page human/AI reference
  `docs/design/design-system.md`:
  - Colours: brand primary + secondary derived from the YOGa logo [ASSUMPTION: fresh "clean-air" teal/green
    + sky blue — confirm with logo file], neutrals (slate), semantic: success (green), warning (amber),
    danger (red), info (blue); each with tint/shade; all text pairs AA-checked.
  - **Status colours** used everywhere (list chips, timeline, dashboard): Draft · Inspected · Quoted ·
    Material Ready · Scheduled · Installed · Closed; pre-check outcomes REMOTE OK (green), VISIT (amber),
    STAFF REVIEW (blue), insufficient (red outline).
  - Type: system font stack (no download) — or one self-hosted variable font ≤ 60 KB if the client wants
    a brand font [decision]. Scale 12/14/16/20/24/32. Spacing 4-pt grid. Radius 8/12/16. 3 shadow levels.
  - Motion: 150–250 ms ease-out; disabled under `prefers-reduced-motion`.
- **Components** (plain CSS + small vanilla JS): app header with logo, bottom nav on phone / side nav on
  desktop, buttons (primary/secondary/ghost/danger, loading state), inputs with inline ✓/✕ validation,
  **choice cards & segmented buttons** (replace dropdowns with ≤ 5 options; keep `<select>` for longer
  lists — same codes from `app/options.php`), stepper/progress bar, cards, status chips, toasts,
  skeleton loaders, empty states, modal/sheet, photo tile (thumbnail, caption, AI verdict badge),
  timeline, stat tile, simple bar/donut charts (inline SVG, no chart library), tooltip/help "i".
- **Icons:** one inline SVG sprite (`public/assets/icons.svg`) from an open-licence set (e.g. Lucide, ISC)
  — only the ~40 icons used.
- **Style guide page** `public/styleguide.php` (admin only) showing every component and colour — the
  visual reference for testing and future features.

### 2. Pictures, illustrations & diagrams
- **"How Y-CAB works" diagram** (animated inline SVG, ~10 s loop, pauses for reduced-motion): outside air
  → Y-CAB outside the window → filtered → clean air into the room, with positive-pressure arrows keeping
  dust out. Used on the public page and login screen. Explains the product's difference in 5 seconds.
- **Guided photo illustrations** for every photo slot (window from inside, view outside, power socket,
  tape measure, facade, floor plan): simple line drawings with a ✓ "like this" and ✕ "not like this"
  example. Self-drawn SVG — no stock photos, no licensing issues, tiny size.
- **Choice illustrations**: small pictograms on choice cards (openable window, fixed glass, grill,
  balcony, wall; split AC vs ducted; apartment/villa/office).
- **Empty states & thank-you** illustrations (e.g. "No inspections yet", "Thank you — here's what happens next"
  3-step mini timeline).
- **Real photos** (optional, phase C): 3–6 photos of finished installs for the public page *only* with the
  customer's written consent and nothing identifying (no faces, house numbers, society names) — compressed
  WebP ≤ 120 KB each. [decision]
- Optional brand touch: AQI-style colour band (good → severe) as a subtle accent on the public page.

### 3. Screen-by-screen refresh
| Screen | What changes |
|---|---|
| **Public self-survey** `check.php`, `check_done.php` (highest priority) | Welcome hero with logo + "How Y-CAB works" diagram + "takes ~10 min · or ask for a visit" ; stepper with section icons; choice cards with pictograms; photo slots with example illustrations and live AI ✓/retake badges; sticky "Continue" bar; "I prefer a physical inspection" as a clear secondary card on every step; celebratory but calm thank-you with next-steps timeline and WhatsApp button |
| **Login** | Split layout (desktop) / card (phone) with brand colour, diagram, clear errors |
| **Inspections list** `index.php` | Cards on phone, table on desktop; status chips; search with instant filter; counters at top (Today · Drafts · Awaiting quote); colour-coded left border by status |
| **Inspection form** `inspection.php` | Section stepper with completion ticks; segmented buttons/choice cards for 2–5-option fields; sticky save bar with "Saved ✓ 10:42"; materials checklist as toggle tiles with +/– quantity steppers; units as tabs |
| **Photos** | Category tabs with counts; grid tiles; upload progress ring; full-screen viewer with swipe |
| **Preview** `preview.php` | Report shown on a paper-like card; floating action bar (Edit · Generate PDF · WhatsApp) |
| **Pre-checks** `prechecks.php`, `precheck.php` | Outcome chips; per-photo AI verdict badges; "why" reasons as a checklist; contradiction callouts; one-tap decision buttons |
| **Admin users** | Tidy table/cards, role chips, confirm sheets |
| Errors / 404 / expired link | Friendly illustration + one clear action |

### 4. PDF report (F05) — guarded
Layout and branding stay as the client's current report (non-negotiable). Allowed only with client
approval [decision]: brand-colour thin section headers, status/outcome chip, small icons in the
assessment grid. Nothing that moves or removes existing content.

## Out of scope
Frameworks (React/Tailwind/Bootstrap), external CDNs or Google Fonts, dark mode (later CR), custom
illustrations by a paid designer, animations beyond the diagram and micro-interactions, changes to
behaviour/validation/data.

## Performance & quality budget (acceptance gates)
- CSS total ≤ 35 KB min+gzip ≤ 10 KB; JS per page ≤ 30 KB; icons sprite ≤ 15 KB; each illustration ≤ 8 KB
  SVG; public page total ≤ 300 KB with no user photos; zero third-party requests.
- Lighthouse (mobile, throttled 4G): Performance ≥ 90, Accessibility ≥ 95, Best Practices ≥ 95 on
  `check.php`, `index.php`, `inspection.php`.
- Works on Chrome Android, Safari iOS (last 2 versions), 360 px – 1440 px wide; no horizontal scroll.

## User stories
- As an **HNI's house manager**, the survey looks trustworthy and shows me exactly what photo to take, so I
  finish it in one go.
- As an **HNI**, I understand how Y-CAB works from one diagram before deciding on a visit.
- As an **engineer**, I tap big coloured choices instead of scrolling dropdowns and see what's left to fill.
- As **office staff**, I spot what needs action from colours and counters without opening each record.
- As the **owner**, every new screen looks consistent without redesigning it each time.

## Acceptance criteria
- AC-1 All screens use only tokens from `tokens.css` (no hard-coded colours/sizes in page CSS; grep check).
- AC-2 Style guide page shows every component in all states; admin-only.
- AC-3 Fields with ≤ 5 options render as segmented buttons/choice cards; values saved are unchanged codes
  from `app/options.php` (existing data still displays correctly).
- AC-4 Public page shows the "How Y-CAB works" diagram, stepper, example illustration per photo slot,
  and the physical-inspection option on every step.
- AC-5 Status and pre-check outcome colours are identical on list, detail, timeline and dashboard.
- AC-6 Performance/accessibility budget above met (Lighthouse report saved in `docs/testing/`).
- AC-7 Text contrast ≥ 4.5:1 (≥ 3:1 for large text/icons); keyboard focus visible; reduced-motion respected.
- AC-8 No behaviour, validation or data change: all existing tests in `docs/testing/test-plan.md` still pass.
- AC-9 PDF layout unchanged unless the optional accents are approved; then only those accents differ.

## Delivery in 3 slices (each shippable on its own)
| Slice | Content | Why this order | Effort |
|---|---|---|---|
| A | Tokens, components, icons, style guide; refresh login + list + inspection form | Engineers use these daily; sets the system every other slice reuses | 3–4 d |
| B | Public self-survey + thank-you: hero, "How Y-CAB works" diagram, choice pictograms, photo-slot illustrations, pre-check staff views | Customer-facing; drives remote inspections (CR-0002) | 3–4 d |
| C | Photos viewer, preview, admin, error pages, optional real install photos, optional PDF accents; charts/timeline reused by F07/F11 | Polish + future features | 2–3 d |

## Impact
- Files: new `public/assets/css/{tokens,base,components}.css` (replacing/absorbing `app.css`),
  `public/assets/icons.svg`, `public/assets/img/*.svg`, `public/assets/js/ui.js` (toasts, stepper,
  segmented controls), `public/styleguide.php`, `app/views/components/*.php` (small render helpers),
  `app/views/layout.php`; markup updates in every page listed above; `docs/design/design-system.md`.
- Data/migrations: none. `app/options.php`: optional `icon` key per option (pictogram name).
- Risk: visual regressions → mitigated by slices, style guide and test plan; CSS caching → versioned
  asset URLs (`?v=<git short hash or date>`).

## Decision needed from the owner/client
Approve; provide the **logo file (SVG preferred) and brand colours/font** if any (else the assumption
above); approve real install photos (with consent) for the public page; approve optional PDF accents;
any screens to prioritise differently.
