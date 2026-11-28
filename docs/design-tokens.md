# WASLAMOASTA — Design Tokens (Phase 3)

Single source of truth: `assets/css/tokens.css` (loaded before `app.css`).
Values anchored on the measured visual reference board from the Phase 0 report
(§3: institutional deep green, warm ivory surfaces, restrained gold accent).

## Palette

| Token | Value | Usage |
|---|---|---|
| `--wasla-green-900` | `#1e3a2c` | Hero/footer backgrounds, hover states |
| `--wasla-green-700` | `#2a4a3a` | Primary actions, links, sidebar current item |
| `--wasla-green-500` | `#3e6b54` | Secondary brand surfaces |
| `--wasla-green-100/50` | `#e7f0eb` / `#f2f7f4` | Icon chips, table headers, hovers |
| `--gold-500` | `#c9a227` | Accent: focus ring, kickers, brand details |
| `--gold-600` | `#a9861d` | Accent hover, optional-field chips |
| `--gold-100` | `#f6efd8` | Callouts, badges |
| `--surface-page` | `#faf7f0` | Warm ivory page background |
| `--surface-card` | `#ffffff` | Cards, panels |
| `--surface-alt` / `--surface-sunken` | `#f5efe3` / `#f1ece1` | List hovers, code blocks |

Status chips follow the iron law (pale fill + saturated border): submitted
amber, received blue, under-review violet, needs-information orange,
response-sent teal, closed green, rejected red; verification uses
reported/under-verification/verified/unconfirmed variants.

## Typography

- Arabic (default, RTL): **Noto Naskh Arabic** body, **Noto Kufi Arabic**
  headings/buttons — variable fonts bundled locally (`assets/fonts/`, SIL OFL
  licenses in `assets/fonts/licenses/`), line-height 1.75 for diacritics.
- French (LTR): **Inter** throughout — same license.
- Fluid sizes via `clamp()` (`--fs-hero` … `--fs-xs`); no fixed page widths
  anywhere in the system.

## Shape, elevation, focus

- Radii 6/10/16 px + pill; shadows `--shadow-sm|md|lg`.
- Focus: `--ring` gold halo on `:focus-visible` (keyboard accessibility, N-08).
- Spacing scale `--sp-1..8`.

## Layout & responsiveness (N-03)

- Public space: centered `--content-max` (72rem) container, sticky header,
  hero, 4-column service grid collapsing 4→2→1.
- Institutional spaces: `--sidebar-w` (16.5rem) sidebar + fluid main; below
  900 px the sidebar becomes a slide-over drawer (`data-menu-toggle`).
- Tables wrap in `.table-wrap { overflow-x: auto }` with `min-inline-size`
  so wide tables scroll inside their container, never the page.
- All directional CSS uses logical properties (`inline-start`/`block-end`),
  so one stylesheet serves `dir="rtl"` and `dir="ltr"` (INTL-02).

## Four distinct space identities

| Space | Signature |
|---|---|
| Citizen | Ivory + hero gradient, public site framing, Arabic-first |
| Administration | Blue topbar/border — operational intake density |
| Mediateur | Green topbar + gold border — oversight & decisions |
| Technical Admin | Dark console sidebar (`#16211c`), gold current item, monospace panels |

## Rules encoded

- BR-12: zero external URLs (audit-checked); fonts bundled with OFL licenses.
- Charts render through Chart.js (bundled in Phase 4) into `.chart-frame`.
- `data-*` hooks (`data-menu-toggle`, `data-upload-zone`, `data-reveal-password`,
  `data-media-preview`) are the only JS contracts; progressive enhancement only.
