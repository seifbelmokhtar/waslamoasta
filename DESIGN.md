# WASLAMOASTA — Design system

**Mode:** Operate for every authenticated space; Persuade only for the public services landing. The visitor is completing a public-service task, so clarity and institutional trust outrank expression.

## Visual world

Institutional, calm, precise. Deep forest green signals public authority; warm ivory keeps the page humane; restrained gold marks the few actions and states that matter. No emblems, seals, or invented official marks.

### Tokens

| Token | Value | Use |
|---|---|---|
| `--wasla-green-900` | `#1e3a2c` | Primary surfaces, headings |
| `--wasla-green-700` | `#2a4a3a` | Primary actions, active navigation |
| `--wasla-green-100` | `#e7f0eb` | Icon wells, quiet fills |
| `--gold-500` | `#c9a227` | Focus, accent, emphasis |
| `--gold-100` | `#f6efd8` | Tinted informational fills |
| `--surface-page` | `#faf7f0` | Page background |
| `--surface-card` | `#ffffff` | Cards, tables, inputs |
| `--ink-900` | `#1c2321` | Body text |
| `--ink-500` | `#5c6660` | Secondary text |

Type: Noto Kufi Arabic for Arabic headings, Noto Naskh Arabic for Arabic body, IBM Plex Sans for Latin. Body 1rem / 1.75 line-height. Headings carry their own weight: no eyebrow labels.

Shape: 12–16px radii, 1px borders, one soft offset shadow per elevation. Cards never nest and never use a one-sided decorative bar.

## Rules

- **RTL/LTR:** one stylesheet, CSS logical properties only. `dir` is set from the locale; `lang` alone never determines direction.
- **Icons:** local SVG sprite at `assets/icons.svg`, 24×24 stroke icons, 1.8px stroke, `currentColor`. Unicode glyphs and emoji are never used as icons.
- **Kicker ban:** no eyebrow or `kicker` labels above headings. Removed from all views.
- **Color:** semantic tokens only; no ad-hoc hex values in components. Status chips use pale fill plus saturated border.
- **Spacing:** tight groups, generous separation between groups. More space above a heading than below it.
- **Motion:** one authored moment (wizard step entrance). Everything else is instant or a short border/shadow change. Reduced-motion keeps state changes but removes motion.
- **Focus:** 2px gold outline with 2px offset. No focus ring is ever removed without replacement.
- **Targets:** 44×44px minimum for controls on touch; keyboard and visible focus preserved.
- **Tables:** horizontally scrollable with visible border and tabular numerals; no data hidden on small screens.
- **Browser surfaces:** selection, caret, focus, scrollbars, underline offset and tabular numerals are themed from tokens.

## Components

`btn`, `input`, `card`, `svc-card`, `table.data`, `empty-state`, `wizard-progress`, `wizard-panel`, `flash`, `chip`, `nav-toggle`/`nav` drawer. Each has default, hover, focus, active, disabled, error, empty, and loading states where applicable.

## Non-goals

No dark theme (not requested, and the usage scene is lit institutional desks and mobile daylight). No animation for decoration. No new official seals, signatures, legal claims, or deadlines.
