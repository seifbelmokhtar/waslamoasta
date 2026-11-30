# Form Validation Rebuild Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replace generic flashed validation errors with field-keyed server errors and one shared client validator that renders inline, accessible messages across all WASLAMOASTA forms.

**Architecture:** Services throw `ValidationException` carrying field/key pairs and raw old input; controllers persist it through `FormState`; layouts emit translated messages and clear state after render; `forms.js` renders inline errors from real HTML attributes and exposes `validateStep()` to the wizards. No design or business-flow rewrite.

**Tech Stack:** PHP 8.2, CSS custom properties, vanilla JS, Neon Postgres, Vercel.

**Spec:** `docs/superpowers/specs/2026-11-30-form-validation-rebuild-design.md`

## Global Constraints

- Preserve CSRF, RBAC, routes, business rules, RTL/LTR, visual identity.
- Keep the global err flash for the first error; field errors are additive.
- Never repopulate `password|secret|_csrf|voice|token` fields.
- Use `e()` on all output; use `t()` for all messages.
- Add paired keys to both `lang/ar.php` and `lang/fr.php`.
- One-off inline styles and orphan views stay out of scope.

## Review Focus

- Wizard server error on a later step must reopen that step, not hide the field — test in Task 5 browser checks.
- Secret-like old input must never be rendered — test in Task 1 unit assertions.
- Multi-submit appointment forms must only require `note` for the `reject` button — test in Task 4 static + browser checks.
- CSRF failure must remain 403 and must not be treated as a field error — test in Task 4 existing `Csrf` behavior check.
- `val.required` must be rendered in both AR and FR next to the field with `aria-invalid`/`aria-describedby` — test in Task 3 browser checks.

---

### Task 1: Server error contract

**Files:**
- Create: `app/Core/ValidationException.php`, `app/Core/FormState.php`
- Modify: `app/Core/helpers.php`
- Test: `tests/forms_validation.php`

**Interfaces:**
- Produces: `ValidationException::__construct(array $errors, array $old)` with readonly `errors` / `old`; `FormState::setErrors(array)`, `setOld(array)`, `setStep(int)`, `errors(?string $field = null): array`, `old(string $field): ?string`, `step(): int`, `clear(): void`; helpers `field_error(string $field): string`, `old_value(string $field, string $default = ''): string`, `form_step(): int`. Controllers store the submitted `form_step` hidden field when present.

- [ ] **Step 1: Write the failing `tests/forms_validation.php` unit section**

Assert: `ValidationException` exposes the exact errors array and old input; `FormState::old('password')`, `old('parent_secret')`, `old('linked_secret')`, `old('_csrf')`, `old('voice')` return null even when supplied; `old('subject')` returns the trimmed value; `FormState::setStep(3)` makes `form_step()` return `3`; `field_error('description')` emits `aria-describedby` and translated message when state is set.

- [ ] **Step 2: Run it and verify RED**

Run `php tests/forms_validation.php`. Expected: FAIL, classes/helpers missing.

- [ ] **Step 3: Implement the contract**

Create the two classes and helpers. Exclusion check is a case-insensitive regex on `password|secret|_csrf|voice|token`.

- [ ] **Step 4: Run it and verify GREEN**

Expected: all unit assertions pass.

- [ ] **Step 5: Commit**

`git add app/Core/ValidationException.php app/Core/FormState.php app/Core/helpers.php tests/forms_validation.php && git commit -m "feat: add field-keyed form error state"`

### Task 2: Validate-based services and controllers

**Files:**
- Modify: `app/Services/ComplaintService.php`, `ReceptionService.php`, `RegisterReportService.php`, `AccountService.php`; `app/Controllers/Citizen/ComplaintController.php`, `ReceptionController.php`, `RegisterReportController.php`, `AccountController.php`

**Interfaces:**
- Consumes: `ValidationException`, `FormState` from Task 1.
- Produces: field-keyed errors for the four `Validator::make()` flows, stored before redirect to the same route.

- [ ] **Step 1: Extend `tests/forms_validation.php` with service assertions**

Assert each service throws `ValidationException` when a required field is empty, and that `errors[0]['field']` is `description`, `subject`, `administration_name`, or `place_of_birth` respectively. Assert controllers store errors and raw old input before redirect.

- [ ] **Step 2: Verify RED**

Run `php tests/forms_validation.php`. Expected: FAIL with `AppException` thrown instead.

- [ ] **Step 3: Replace first-error throws with full-error throws**

In the four services, throw `new ValidationException($errors, $input)` at the existing error branches. Controllers catch it, call `FormState::setErrors($e->errors)`, `FormState::setOld($_POST)`, keep `Session::flash(['type'=>'err','key'=>$e->errors[0]['key']])`, then redirect to their existing form route.

- [ ] **Step 4: Verify GREEN and existing suite**

Run `php tests/forms_validation.php`; then lint and `php tests/selftest.php`. Expected: pass, 26/26.

- [ ] **Step 5: Commit**

`git commit -m "refactor: field-keyed validation for form services"`

### Task 3: Shared client validator and layout rendering

**Files:**
- Create: `assets/js/forms.js`
- Modify: `app/Views/layouts/base_public.php`, `base_space.php`, `assets/css/app.css`, `app/Core/helpers.php` if needed
- Test: `tests/forms_validation.php` + browser checks

**Interfaces:**
- Consumes: `field_error()` / `old_value()` from Task 1.
- Produces: `window.WASLA.validateStep(HTMLElement): boolean`, `window.WASLA.showFieldError(field, message): void`, `window.WASLA.clearFieldError(field): void`.

- [ ] **Step 1: Extend the test with markup assertions**

Assert both layouts load `assets/js/forms.js`, emit `window.WASLA_FORM_MESSAGES` containing `val.required` and `val.email`, and call `FormState::clear()` after the page include.

- [ ] **Step 2: Verify RED**

Run `php tests/forms_validation.php`. Expected: FAIL.

- [ ] **Step 3: Implement `forms.js`, layout messages, CSS, and missing translation keys**

Rules: `required`, `email`, `minlength`, `maxlength`, `pattern`, `data-rule-ref`, `data-required-for`. Render `.field-error`, set `aria-invalid=true` and `aria-describedby`, focus first invalid. Expose `WASLA.restoreStep(step)` using the form's `data-field-step` map. Add keys `val.reason.required`, `val.slot.unavailable`, `val.voice.consent`, `val.voice.duration`, `verify.invalid` to both languages.

- [ ] **Step 4: Verify GREEN and browser checks**

Run the test. In a browser at 390×844 and 1440×900, submit an empty login and an empty complaint form; expect inline AR and FR messages and focus on the first field. Confirm no native bubble appears.

- [ ] **Step 5: Commit**

`git commit -m "feat: shared inline form validation"`

### Task 4: Field error hooks and mismatch closure in views

**Files:**
- Modify affected view templates in `app/Views`, `assets/js/wizard.js`, `assets/js/track.js`, and the controllers/services named in the spec mismatch list.

**Interfaces:**
- Consumes: `field_error()`, `old_value()`, `window.WASLA.validateStep()`.
- Produces: every visible user-input POST form has `data-validate`, CSRF, and field error containers; multi-submit forms use `data-required-for`.

- [ ] **Step 1: Extend `tests/forms_validation.php` with static contract assertions**

Assert: every POST form containing visible input/select/textarea has `data-validate`; no view contains `style="color:#fff;border-color:rgba(255,255,255,.4)"`; complaint wizard no longer marks `subject` required and marks `parent_ref`/`parent_secret` with `data-required-on-show="1"`; `verified_availability` has `required`; appointment `note` has `data-required-for="reject"`; CSRF guard file still returns 403 on invalid token.

- [ ] **Step 2: Verify RED**

Expected: FAIL listing the missing hooks and mismatches.

- [ ] **Step 3: Apply the view and mismatch changes**

Add `data-validate`, `field_error()` containers, `form_step` hidden input, and `old_value()` where safe. Add `data-field-step` maps to both wizards and call `WASLA.restoreStep(form_step())` after `show(0)`. Wire `wizard.js` to `WASLA.validateStep()` and `track.js` to `requestSubmit()`. Convert remaining field-level `AppException`s (login, register, parent ref/secret, voice, reply, review, slot, verification) to `ValidationException`. Pass `reception_mode` through `ReceptionController` and enforce it in `ReceptionService`. Enforce `capacity <= 50` server-side.

- [ ] **Step 4: Verify GREEN and full suite**

Run `php tests/forms_validation.php`, lint, selftest, `a11y_inputs.php`, `touch_targets.php`, `color_tokens.php`. Expected: all pass.

- [ ] **Step 5: Commit**

`git commit -m "refactor: wire all forms to shared validation"`

### Task 5: Verification and production

**Files:** none new; screenshots in temp.

- [ ] **Step 1: Capture before/after screenshots**

Use `impeccable shot` for complaint, reception, login, register, register-report, and track at 390×844 and 1440×900 in AR and FR. Compare with baseline; report meaningful diffs.

- [ ] **Step 2: Live flow checks**

Submit invalid then valid forms for complaint, reception, register-report, login, register, and track. Confirm inline errors, preserved input, successful submission, and no secret value repopulated.

- [ ] **Step 3: Push and deploy**

`git push origin main && vercel deploy --prod --yes`.

- [ ] **Step 4: Production verification**

Re-run all tests against production; confirm health and affected routes return 200; capture one production error state and compare with local after shot.

- [ ] **Step 5: Record task completion**

Use `task-done` with the full test command.
