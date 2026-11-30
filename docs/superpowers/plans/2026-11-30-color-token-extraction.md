# Color Token Extraction Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Move all 47 hard-coded hex colors and the repeated inline layout declarations into the existing design-token system without changing any rendered value.

**Architecture:** Add semantic tokens to `assets/css/tokens.css`; replace literals in `app.css` with `var(...)`; add three small utility classes; migrate only repeated inline styles. Existing palette values and all layout values stay byte-identical.

**Tech Stack:** CSS custom properties, PHP 8.2 views, Impeccable screenshot tooling, PHP CLI tests.

**Spec:** `docs/superpowers/specs/2026-11-30-color-token-extraction-design.md`

## Global Constraints

- Preserve the existing palette exactly; no new colors or gradients.
- Do not change typography, spacing, dimensions, borders, shadows, or component appearance.
- Preserve RTL/LTR and responsive behavior.
- Replace inline styles only when a reusable CSS class is appropriate.
- No database, business-logic, or route changes.
- No broad automated replacements; every substitution follows the inventory in the spec.

## Review Focus

- `#fff` used as white text on dark surfaces must become `--on-color`, not a surface token — test: computed color on `.btn-primary` equals `rgb(255,255,255)`.
- Six literals already equal existing tokens — test: `--wasla-green-900`, `--ok-100`, `--ok-700`, `--err-100`, `--err-700`, `--info-700` keep their exact values.
- Hex values hidden in fallbacks (`var(--surface-2, #f6f4ee)`, `var(--err-700, #b3261e)`) must be migrated — test: `app.css` contains zero hex literals.
- The two hero CTA inline colors must keep the exact white + 40% white border — test: `.btn-on-dark` computed color/border equals baseline.
- `margin-inline-start:auto` and 12rem/14rem input widths must not change value — test: computed styles from migrated elements equal baseline.

---

### Task 1: Baseline and failing regression test

**Files:**
- Create: `tests/color_tokens.php`
- Output: baseline screenshots in temp (not committed)

**Interfaces:**
- Produces: `tests/color_tokens.php` with exit 0 only when `assets/css/app.css` has zero hex literals, all spec token names exist with exact values, and no repeated inline color/layout declarations remain in views.

- [ ] **Step 1: Capture baseline screenshots at 390×844 and 1440×900 for AR and FR public pages**

Run `impeccable shot` on `home`, `login`, `services` with `lang=ar` and `lang=fr`; save to a temp baseline directory. Expected: three AR + three FR mobile shots and three AR + three FR desktop shots.

- [ ] **Step 2: Write the failing `tests/color_tokens.php`**

Assertions: `app.css` has zero `#hex` matches; `tokens.css` defines every token from the spec inventory with the exact value; no view contains `style="color:#fff;border-color:rgba(255,255,255,.4)"`, `style="margin-inline-start:auto"`, `style="max-inline-size:12rem"`, or `style="max-inline-size:14rem"`.

- [ ] **Step 3: Run the test and verify RED**

Run `php tests/color_tokens.php`. Expected: FAIL, reporting 47 hex literals and 14 inline declarations.

- [ ] **Step 4: Commit the test only**

`git add tests/color_tokens.php && git commit -m "test: pin color token extraction contract"`

### Task 2: Extract semantic tokens and migrate app.css

**Files:**
- Modify: `assets/css/tokens.css`, `assets/css/app.css`

**Interfaces:**
- Consumes: token inventory from design doc.
- Produces: zero hex literals in `app.css`; all new tokens defined.

- [ ] **Step 1: Add tokens in `tokens.css`**

Add `--white: #ffffff`, `--on-color: var(--white)`, `--on-color-border: rgba(255,255,255,.4)`, `--space-admin-accent: var(--info-700)`, `--space-admin-accent-deep: #275d92`, `--space-technical-bg: #16211c`, `--space-technical-border: #24332b`, `--space-technical-fg: #cfd8d2`, `--space-technical-muted: #6e7f76`, `--danger-hover: #8f1d16`, `--console-ok: #7fc79b`, `--console-err: #ff9b8f`, `--flash-ok-ink: #14532d`, `--surface-2-fallback: #f6f4ee`. Never redefine the six existing tokens.

- [ ] **Step 2: Replace literals in `app.css` following the inventory exactly**

`#fff` → `var(--on-color)` (25); `#16211c` → `var(--space-technical-bg)` (4); `#3172b5` → `var(--space-admin-accent)` (2); `#cfd8d2` → `var(--space-technical-fg)` (2); `#8f1d16` → `var(--danger-hover)` (2); remaining 11 literals per the design table. Leave rgba values and all non-color declarations untouched.

- [ ] **Step 3: Run `php tests/color_tokens.php`**

Expected: color assertions pass; inline-style assertions still fail (RED for Task 3).

- [ ] **Step 4: Commit**

`git add assets/css/tokens.css assets/css/app.css && git commit -m "refactor: extract color tokens into tokens.css"`

### Task 3: Migrate repeated inline styles

**Files:**
- Modify: `assets/css/app.css`, `app/Views/citizen/home.php`, and admin/mediateur views found by the inline audit
- Test: `tests/color_tokens.php`

**Interfaces:**
- Consumes: `--on-color`, `--on-color-border` from Task 2.
- Produces: zero targeted inline declarations in views.

- [ ] **Step 1: Add utility classes to `app.css`**

`.btn-on-dark { color: var(--on-color); border-color: var(--on-color-border); }` after `.btn-ghost`; `.input-narrow { max-inline-size: 12rem; }`; `.input-medium { max-inline-size: 14rem; }`. Do not add other declarations.

- [ ] **Step 2: Migrate the 2 hero CTA inline colors in `home.php`**

Replace `style="color:#fff;border-color:rgba(255,255,255,.4)"` with `class="btn btn-ghost btn-on-dark"` preserving existing classes.

- [ ] **Step 3: Migrate 7 `margin-inline-start:auto` to existing `.ms-auto`, 4 `max-inline-size:12rem` to `.input-narrow`, 3 `max-inline-size:14rem` to `.input-medium`**

Use the inline audit list; one-off inline styles stay.

- [ ] **Step 4: Run `php tests/color_tokens.php`**

Expected: PASS with zero hex literals and zero targeted inline declarations.

- [ ] **Step 5: Commit**

`git add tests/color_tokens.php assets/css/app.css app/Views && git commit -m "refactor: replace repeated inline color and layout styles with utilities"`

### Task 4: Verification and production

**Files:**
- Temp screenshot directories; no new source files

**Interfaces:**
- Consumes: all previous tasks.

- [ ] **Step 1: Run full local verification**

`php -l` all PHP files; `php tests/selftest.php`; `php tests/a11y_inputs.php`; `php tests/touch_targets.php`; `php tests/color_tokens.php`. Expected: 0 lint failures, 26/26 selftest, a11y PASS, touch PASS, color PASS.

- [ ] **Step 2: Compare screenshots**

Capture after shots at both viewports and both languages. Expected: no meaningful pixel differences versus baseline; report any vertical shifts explicitly.

- [ ] **Step 3: Push and deploy**

`git push origin main && vercel deploy --prod --yes`. Expected: clean push, deployment ready.

- [ ] **Step 4: Verify production**

Re-run `color_tokens.php`, `a11y_inputs.php`, `touch_targets.php` against the production URL; check `home`, `login`, `services`, `health` return 200; capture one production shot and compare with the local after shot.
