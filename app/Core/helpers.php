<?php
declare(strict_types=1);

/**
 * WASLA — global template helpers.
 * e() is the ONLY way views output dynamic data (SEC-04).
 */

use App\Core\FormState;
use App\Core\Lang;

/** Escape for HTML output (SEC-04). */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Translate a dictionary key (INTL-01). */
function t(string $key): string
{
    return Lang::t($key);
}

/** Build an in-app URL (skeleton: ?r= routing; Phase 4 keeps this contract). */
function url(string $route, ?string $lang = null): string
{
    $lang = $lang ?? Lang::locale();
    return '?r=' . rawurlencode($route) . '&lang=' . rawurlencode($lang);
}

/**
 * CSRF field (SEC-03): real rotating token once the session is active;
 * before installation the installer generates its own token inline.
 */
function csrf_field(): string
{
    if (session_status() === PHP_SESSION_ACTIVE && class_exists(\App\Core\Csrf::class)) {
        return \App\Core\Csrf::field();
    }
    return '<input type="hidden" name="_csrf" value="">';
}

/** Inline error markup for one field, when a server-side error exists. */
function field_error(string $field): string
{
    $errors = FormState::errors($field);
    if ($errors === []) { return ''; }
    $message = t((string) ($errors[0]['key'] ?? 'val.required'));
    return '<span class="field-error" id="err-' . e($field) . '" role="alert">' . e($message) . '</span>';
}

/** Previously submitted, non-secret value for a field. */
function old_value(string $field, string $default = ''): string
{
    return FormState::old($field) ?? $default;
}

/** Wizard step recorded with the failed submission. */
function form_step(): int
{
    return FormState::step();
}

/** Locale-aware label from a *_ar / *_fr column pair (INTL-01). */
function loc(string $ar, string $fr): string
{
    return Lang::locale() === 'ar' ? $ar : $fr;
}

/** Translated lifecycle status label ('st.' dictionary keys). */
function st_label(string $status): string
{
    return t('st.' . $status);
}

/** Status chip CSS class (pale fill + saturated border, iron law). */
function st_chip(string $status): string
{
    return [
        'SUBMITTED' => 'chip-st-submitted', 'REPORTED' => 'chip-st-submitted',
        'PROPOSED' => 'chip-st-submitted', 'OPEN' => 'chip-st-submitted',
        'RECEIVED' => 'chip-st-received', 'ACCEPTED' => 'chip-st-received',
        'UNDER_REVIEW' => 'chip-st-review', 'NEEDS_INFORMATION' => 'chip-st-review',
        'UNDER_VERIFICATION' => 'chip-st-review',
        'RESPONSE_SENT' => 'chip-st-response', 'RESPONDED' => 'chip-st-response',
        'CLOSED' => 'chip-st-closed', 'VERIFIED' => 'chip-st-verified',
        'CONFIRMED' => 'chip-st-verified', 'COMPLETED' => 'chip-st-closed',
        'REJECTED' => 'chip-st-rejected', 'CANCELLED' => 'chip-st-rejected',
        'UNCONFIRMED' => 'chip-st-unconfirmed', 'RESCHEDULED' => 'chip-st-review',
        'SCHEDULED' => 'chip-st-review', 'PROPOSED_ALTERNATIVE' => 'chip-st-review',
        'REVIEWED' => 'chip-st-closed',
    ][$status] ?? 'chip-muted';
}

/**
 * Inline SVG icon from the local sprite. Icons are drawn, never Unicode glyphs.
 * The name is whitelisted to avoid injecting arbitrary href values.
 */
function icon(string $name, string $class = ''): string
{
    $allowed = [
        'grid','file','report','calendar','message','check-circle','chart','archive',
        'user','key','settings','audit','shield','database','alert','home','layers',
        'clock','help','voice','plus','repeat','arrow','logout','doc','menu','close','eye','bell',
    ];
    if (!in_array($name, $allowed, true)) {
        $name = 'doc';
    }
    $cls = trim('ico ' . preg_replace('/[^a-z0-9 _-]/i', '', $class));
    return '<svg class="' . htmlspecialchars($cls, ENT_QUOTES, 'UTF-8') . '" aria-hidden="true" focusable="false"><use href="assets/icons.svg#i-' . $name . '"></use></svg>';
}
