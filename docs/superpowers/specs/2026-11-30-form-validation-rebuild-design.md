# Design — Unified form validation with inline field errors

**Date:** 2026-11-30
**Status:** draft for approval

## Intent

The user saw the generic message «هذا الحقل إلزامي» (`val.required`, `lang/ar.php:397`) and asked for the website's forms to be rebuilt with clean methods. The message is correct but useless: services collapse all errors to the first language key and controllers flash one global banner, so the visitor cannot tell which field failed. Native `required` is also disabled by `novalidate` on eight forms, and two wizards carry their own private validator.

## Goals

- Every visible form control has one consistent validation path, client and server.
- Errors appear next to the offending field, in AR and FR, with `aria-invalid` / `aria-describedby`.
- The first invalid field receives focus; no native browser bubbles.
- Server-side validation remains authoritative; CSRF and security behavior unchanged.
- User input is preserved on error (except secrets/passwords).
- Existing visual identity, layout, routes, RBAC, and business rules preserved.

## Non-goals / anti-goals

- No redesign, no new form generator that replaces all views.
- No database schema changes.
- No weakening or bypassing CSRF.
- Do not repopulate password, parent_secret, linked_secret, voice, or CSRF values.
- Orphan views `citizen/complaint_submit.php` and `citizen/reception.php` are not rendered by any controller; leave them untouched in this pass.

## Constraints

- 46 `<form>` tags across 23 view files; 8 use `novalidate`.
- Only 4 `Validator::make` sites (`ComplaintService`, `ReceptionService`, `RegisterReportService`, `AccountService`); all throw only `$errors[0]['key']`.
- `AppException` is `final` and carries a single `langKey`.
- Layouts render one global flash via `Session::takeFlash()`; no existing field-level rendering.
- CSS already has `.field .error` and `.input[aria-invalid="true"]`; no view uses them.
- `assets/js/wizard.js` has a private step validator; `assets/js/track.js` calls `form.submit()` directly.
- Existing translations are paired line-for-line in `lang/ar.php` and `lang/fr.php`.

## Approaches

1. **Field-specific flash only** — keep native validation, add the field name to the flashed message. Smallest diff, but `novalidate` forms still have no client checks and browser bubbles remain inconsistent. Rejected as not "clean".
2. **Unified inline validation (chosen)** — one shared JS module and one field-keyed server error contract; inline messages and accessible attributes; wizard and track adapters use the same module. Keeps the design and all business logic; moderate, well-bounded diff.
3. **Full form-builder rewrite** — define every form in PHP and render centrally. Architecturally purest, but a redesign-level change with high regression risk across admin/mediateur/technical screens. Rejected for this task.

## How it will be built

### 1. Server error contract
- Add `App\Core\ValidationException` carrying `errors: list<array{field:string,key:string}>` and `old: array<string,mixed>`.
- Keep `AppException` for non-field errors (RBAC, not-found, rate-limit, business rules).
- Change the four services to throw `ValidationException` with the full `Validator::make()` result.
- Controllers that call those services catch `ValidationException`, keep the existing global err flash (first key), store field errors in session, store sanitized old input, and redirect to the same form route.
- Add helpers `field_error(string $field)` and `old_value(string $field, string $default='')`. Secret-like keys are excluded from `old`.
- Layouts call `FormState::clear()` after the page renders so errors and old input are one-shot.

### 2. Client validation
- Add `assets/js/forms.js`, loaded by both layouts.
- Forms opt in with `data-validate`; all POST forms with visible fields get it in this pass.
- Rules read from real HTML attributes: `required`, `type=email`, `minlength`, `maxlength`, `pattern`, `data-rule-ref`. Conditional blocks use existing `data-conditional-*` / `data-required-on-show` behavior.
- Messages come from `window.WASLA_FORM_MESSAGES` emitted by the layout using `t()`; field names come from the associated `<label>` text, so no field-name translation keys are needed.
- Rendering helper writes `<span class="field-error" id="err-{name}">`, sets `aria-invalid="true"` and `aria-describedby`, clears on input/change, and focuses the first invalid control.
- `wizard.js` calls `WASLA.validateStep(step)` instead of its private `invalidFields()`; `track.js` uses `form.requestSubmit()` so validation runs.

### 3. Align known client/server mismatches
- Complaint wizard: make `description` the single required free-text field; `subject` becomes optional (server already folds it into `description` when present).
- Complaint wizard: mark `parent_ref` and `parent_secret` with `data-required-on-show="1"` so they are required when type is additional/repeated, matching `ComplaintService`.
- Reception wizard: require `linked_ref` and `linked_secret` when `reception_mode=linked`; `ReceptionService` validates them instead of silently falling back to general.
- Appointment slot: enforce `capacity <= 50` server-side, matching the client.
- Verification: add `required` to `verified_availability`, matching `RegisterReportService`.
- Add missing translation keys in both languages: `val.reason.required`, `val.slot.unavailable`, `val.voice.consent`, `val.voice.duration`, `verify.invalid`.

### 4. tests
- New `tests/forms_validation.php`: every POST form with visible fields has `data-validate` + CSRF; every `Validator::make` service throws `ValidationException`; secret keys never appear in old input; mismatch list above is closed.
- Browser check for inline error rendering in AR and FR on complaint, reception, login, register, register-report, and track.
- Full suite: PHP lint, selftest, `a11y_inputs.php`, `touch_targets.php`, `color_tokens.php`.

## Files likely to change

- New: `app/Core/ValidationException.php`, `app/Core/FormState.php`, `assets/js/forms.js`, `tests/forms_validation.php`.
- Modify: `app/Core/Validator.php` (optional helper), four services, their controllers, both layouts, `app/Core/helpers.php`, `assets/js/wizard.js`, `assets/js/track.js`, `assets/css/app.css`, `lang/ar.php`, `lang/fr.php`, and the affected view templates.

## Builder decisions made here

- Global flash is retained for the first error; field errors are additive, not a replacement. This keeps existing behavior while adding precision.
- `novalidate` stays on forms; the shared JS is the single client validator, avoiding duplicate native and custom bubbles.
- CSRF-only action forms are not given field errors; they have no user input to validate.
- **Wizard resume:** `FormState` records the step containing the first invalid field; `wizard.js` reads `data-field-step` from the form and reopens that step before focusing the field. Server-side wizard errors must never be invisible.
- **Reception mode:** `ReceptionController` picks `reception_mode` and passes it to `ReceptionService`; linked mode requires `linked_ref` and `linked_secret`. Keep the general-mode fallback for general requests only.
- **Exception scope:** convert every genuine field error to `ValidationException` (registration including duplicate email, parent ref/secret, voice consent/duration, reply body, review reason/message/deadline, slot date/capacity, verification availability, login email/password). Keep `AppException` for business rules: ownership, not-found, rate limit, RBAC. CSRF stays as-is.
- **Old input:** store raw trimmed POST values, never the controller-transformed `$input` (no duplicated subject/preferred_hint). Exclude keys matching `password|secret|_csrf|voice|token`. Escaping stays at output via `e()`.
- **Multi-submit forms:** `forms.js` is button-aware. A field with `data-required-for="reject"` is only required when `event.submitter.value === 'reject'`; do not split those forms.
