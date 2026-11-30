# Design — Color token extraction (2026-11-30)

## Intent
Centralize the 47 hard-coded hex literals in `assets/css/app.css`, the 2 inline color styles in `home.php`, and the repeated inline layout declarations into the existing design-token system. Preserve the visual result exactly. No redesign.

## Approaches
1. **Colors only** — tokenize the hex literals and add `.btn-on-dark`; leave inline layout declarations untouched. Smallest diff, but 14 repeated layout declarations remain inline.
2. **Colors + repeated utilities (chosen)** — tokenize all hex literals, add `.btn-on-dark`, migrate the 14 repeated inline layout declarations to existing/new utilities. One-off inline styles stay untouched.

Chosen because the user wants both color and repeated inline-layout centralization, while constraint 7 permits classes only where reuse is proven. `.ms-auto` already exists; 7 inline uses migrate to it. New `.input-narrow` (12rem) and `.input-medium` (14rem) cover 4 + 3 repeated uses.

## Inventory and token mapping
| Literal | Count | Semantic name | Action |
|---|---:|---|---|
| `#fff` | 25 | `--on-color` (alias of `--white`) | new primitive + alias |
| `#16211c` | 4 | `--space-technical-bg` | new token |
| `#3172b5` | 2 | `--space-admin-accent` = `--info-700` | alias existing |
| `#cfd8d2` | 2 | `--space-technical-fg` | new token |
| `#8f1d16` | 2 | `--danger-hover` | new token |
| `#275d92` | 1 | `--space-admin-accent-deep` | new token |
| `#24332b` | 1 | `--space-technical-border` | new token |
| `#6e7f76` | 1 | `--space-technical-muted` | new token |
| `#1e3a2c` | 1 | `--wasla-green-900` | existing token |
| `#7fc79b` | 1 | `--console-ok` | new token |
| `#ff9b8f` | 1 | `--console-err` | new token |
| `#f6f4ee` | 1 | `--surface-2-fallback` | new token |
| `#f0fdf4` | 1 | `--ok-100` | existing token |
| `#2e7d32` | 1 | `--ok-700` | existing token |
| `#14532d` | 1 | `--flash-ok-ink` | new token |
| `#fef2f2` | 1 | `--err-100` | existing token |
| `#b3261e` | 1 | `--err-700` | existing token |

Inline color style `color:#fff;border-color:rgba(255,255,255,.4)` → `.btn-on-dark` with `--on-color` and `--on-color-border`.

## Files to modify
- `assets/css/tokens.css` — new tokens only.
- `assets/css/app.css` — replace literals with tokens; add `.btn-on-dark`, `.input-narrow`, `.input-medium`.
- `app/Views/citizen/home.php` — `.btn-on-dark` on two CTAs.
- 5 admin/mediateur views — replace repeated `style="margin-inline-start:auto"`, `max-inline-size:12rem|14rem`.
- One regression test for token usage and visual parity.

## Non-goals
No new colors, gradients, typography, spacing, border widths, shadows, or dimension values. No business logic or database changes. One-off inline styles remain.

## Verification
Baseline screenshots at 390×844 and 1440×900 for AR and FR; PHP lint; selftest; `tests/a11y_inputs.php`; `tests/touch_targets.php`; screenshot diff before/after; production verification after deploy.
