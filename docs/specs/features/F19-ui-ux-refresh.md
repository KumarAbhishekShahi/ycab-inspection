# F19 — UI/UX refresh (design system)

Status: In progress (slice A) · Source: CR-0003 (approved 2026-12-12) · Phase: 2

## Why
See CR-0003: the screens must look professional and be quicker to use on a phone.

## Decisions (approved defaults)
Teal + sky blue until the logo arrives · system font · no install photos · PDF unchanged · slice A first.

## Slices
- **A (this build):** tokens, base components, icons, style guide; login, inspections list, inspection form.
- B: public self-survey, thank-you, "How Y-CAB works" diagram, pictograms, photo illustrations, pre-check views.
- C: photo viewer, preview, admin, error pages, charts, timeline.

## Scope of slice A
- `app.css` split into `tokens.css` (the only file with colours and sizes), `base.css`, `components.css`.
- Phone: bottom navigation; desktop: side navigation.
- List: counters (Today, Drafts, Awaiting quote), status chip and coloured edge, instant filter of the page shown.
- Form: fields with ≤5 options are segmented buttons (tap again to clear); section stepper with ticks for
  saved sections; sticky save bar with the save time; material tiles with +/−; units as tabs.
- No behaviour, validation or data change. Components not yet used (modal, skeleton, toast, timeline,
  charts, tooltip) are built by the slice that first needs them.

## Acceptance criteria (slice A)
- AC-1 `base.css` and `components.css` hold no hard-coded colours.
- AC-2 `/styleguide.php` shows every slice A component; admin only.
- AC-3 ≤5-option fields render as segmented buttons; saved codes are unchanged.
- AC-4 Status colours match on list and form.
- AC-5 Budget: CSS ≤35 KB (≤10 KB gzip), JS per page ≤30 KB, icons ≤15 KB, no third-party requests.
- AC-6 Text contrast ≥4.5:1, visible keyboard focus, reduced motion respected.
- AC-7 Lighthouse (mobile): Performance ≥90, Accessibility ≥95, Best Practices ≥95.
- AC-8 Existing pages keep working; PDF unchanged.

## Plan → Tasks
1. Tokens, base and component CSS; remove `app.css`.
2. Icons sprite and layout with navigation.
3. `ui.js`: instant filter, clearable segments, stepper, +/−, unit tabs.
4. Login and list.
5. Inspection form.
6. Style guide and design-system note.
7. Verify.

## Files touched
`public/assets/css/*` `public/assets/app.css` (removed) `public/assets/icons.svg` `public/assets/js/ui.js`
`app/views/layout.php` `public/login.php` `public/index.php` `public/inspection.php`
`public/styleguide.php` `docs/design/design-system.md` `docs/specs/constitution.md`

## Test
1. Log in; phone width 360 px: bottom navigation, no sideways scroll; desktop: side navigation.
2. List: counters open the matching filter; typing hides non-matching cards.
3. New inspection: fill by segmented buttons, save each section; ticks and save time appear; reload keeps values.
4. Two units, "Same for all units" off: tabs switch; +/− changes quantity; both units saved.
5. Submit with an error in unit 2: unit 2 tab opens on the error.
6. `/styleguide.php` as engineer → 403.
