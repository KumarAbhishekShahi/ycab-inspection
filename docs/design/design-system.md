# Design system (F19)

See it live at `/styleguide.php` (admin). Values: `public/assets/css/tokens.css` (the only place for them).

## Rules
- Colour carries meaning: brand = action, success/warning/danger/info = state, `--st-*` = record status.
- One main action per screen; others use `secondary` or `ghost`.
- Tap targets ≥ `--tap` (44 px); keep the focus outline; no motion under "reduce motion".
- No frameworks, CDNs or web fonts. Icons are decorative: always add text.

## Components (`components.css`)
| Need | Use |
|---|---|
| Panel | `.card` |
| 2–5 choices | `fieldset.question[data-clearable] > .chips > label.chip > input + span` |
| Status / outcome | `.status-chip` + `.s-<status>` or `.o-<outcome>` |
| Counter | `.stats > a.stat > b` |
| Record in a list | `.card.record.s-<status>[data-row]`, with `input[data-filter]` |
| Sections | `nav.stepper > a[href="#id"]` (`.done`) |
| Save bar | `.actions.savebar` + `.saved` |
| Nothing to show | `.card.empty` |
| Icon | `icon('name')`, sprite `public/assets/icons.svg` |

`js/ui.js` adds filtering, clearing a choice, stepper scrolling, −/+ on `[qty]` inputs and unit tabs
(`[data-units="each"] > [data-unit-panel]`). Pages must work without it.
