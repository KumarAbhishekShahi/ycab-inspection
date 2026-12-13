# UI/UX rules (UX-xx) — lean, clean, professional (see CR-0003 for the design system)

## Users & context
- UX-01 Design for two users: **engineer** on a phone at a site (sunlight, hurry, gloves) and **HNI/staff**
  on a phone (first impression of the brand). Staff desktop is secondary.
- UX-02 ★ Mobile-first: works at 360 px, no horizontal scroll; tap targets ≥ 44 px; inputs ≥ 16 px font
  (prevents iOS zoom).

## Consistency
- UX-03 ★ Colours, spacing, radius, shadows only from design tokens (`tokens.css` once CR-0003 lands);
  status/outcome colours identical everywhere.
- UX-04 Reuse components from the style guide; a new component needs a note in `docs/design/design-system.md`.
- UX-05 ★ Report/PDF layout and branding unchanged unless a CR approves it.

## Forms
- UX-06 ≤ 5 options → segmented buttons/choice cards; more → `<select>`; free text only when unavoidable.
- UX-07 Correct input types (`tel`, `number`, `date`, `time`, `email`) and `autocomplete` hints.
- UX-08 Validate inline on blur; error text next to the field, saying how to fix it; never clear user input.
- UX-09 Long forms: sections with progress, autosave, "finish later", "Don't know" for optional facts.
- UX-10 No silent defaults for facts (the "12:00 am" lesson); pre-fill only true values (now, logged-in user).

## Feedback & content
- UX-11 Every action gives feedback within 100 ms (pressed state) and a result (toast/inline) within 1 s
  or a progress indicator.
- UX-12 Plain English, short sentences, verbs on buttons ("Save & continue", "Generate PDF").
- UX-13 Empty, error, expired and offline states designed — never a blank page or raw error.
- UX-14 Illustrations/icons: own SVG or open-licence (CMP-08); no stock photos of people; real install
  photos only with consent (PRV-08).

## Accessibility (WCAG 2.1 AA)
- UX-15 ★ Contrast ≥ 4.5:1 text, ≥ 3:1 large text/icons; never colour alone (add icon/text).
- UX-16 ★ Labels on every input; visible focus; full keyboard use; images have `alt` (decorative `alt=""`).
- UX-17 Respect `prefers-reduced-motion`; animations ≤ 250 ms except the explainer diagram.

## Performance
- UX-18 No frameworks/CDNs/web-font downloads; CSS ≤ 35 KB, JS ≤ 30 KB per page; images lazy-loaded;
  Lighthouse mobile Performance ≥ 90, Accessibility ≥ 95 on key pages.
