<?php
declare(strict_types=1);

/**
 * Regression test: field-keyed form error state.
 *
 * Run: php tests/forms_validation.php
 */

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\FormState;
use App\Core\ValidationException;

$pass = 0;
$fail = 0;
function check(bool $ok, string $name, string $detail = ''): void {
    global $pass, $fail;
    if ($ok) { $pass++; echo "PASS  {$name}\n"; }
    else { $fail++; echo "FAIL  {$name}" . ($detail !== '' ? " — {$detail}" : '') . "\n"; }
}

check(class_exists(ValidationException::class), 'ValidationException exists');
check(class_exists(FormState::class), 'FormState exists');
check(function_exists('field_error'), 'field_error helper exists');
check(function_exists('old_value'), 'old_value helper exists');
check(function_exists('form_step'), 'form_step helper exists');

if (!class_exists(ValidationException::class) || !class_exists(FormState::class)
    || !function_exists('field_error') || !function_exists('old_value') || !function_exists('form_step')) {
    echo "\nforms_validation: FAIL — missing contract\n";
    exit(1);
}

$errors = [['field' => 'description', 'key' => 'val.required']];
$old = [
    'subject' => '  Sujet test  ',
    'description' => '  Description  ',
    'password' => 'secret',
    'parent_secret' => 'secret',
    'linked_secret' => 'secret',
    '_csrf' => 'token',
    'voice' => 'file',
];
$e = new ValidationException($errors, $old);
check($e->errors === $errors, 'ValidationException exposes exact errors');
check($e->old === $old, 'ValidationException exposes exact raw old input');

FormState::clear();
FormState::setErrors($errors);
FormState::setOld($old);
FormState::setStep(3);

check(old_value('subject') === 'Sujet test', 'old_value trims ordinary input');
foreach (['password', 'parent_secret', 'linked_secret', '_csrf', 'voice'] as $secret) {
    check(old_value($secret) === '', "old_value hides {$secret}");
}
check(form_step() === 3, 'form_step returns submitted step');

$html = field_error('description');
check(str_contains($html, 'id="err-description"'), 'field_error emits stable id');
check(str_contains($html, 'class="field-error"'), 'field_error uses field-error class');
check(str_contains($html, t('val.required')), 'field_error renders translated message');
check(field_error('category') === '', 'field_error is empty for a valid field');

FormState::clear();
check(FormState::errors() === [] && form_step() === 0, 'FormState clear resets errors and step');

echo "\nforms_validation: " . ($fail === 0 ? 'PASS' : 'FAIL') . " ({$pass} passed, {$fail} failed)\n";
exit($fail === 0 ? 0 : 1);
