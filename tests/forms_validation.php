<?php
declare(strict_types=1);

/**
 * Regression test: field-keyed form error state.
 *
 * Run: php tests/forms_validation.php
 */

require dirname(__DIR__) . '/app/bootstrap.php';

$root = dirname(__DIR__);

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

// Validator-based services must expose the offending field, not only a key.
$serviceCases = [
    ['App\Services\ComplaintService::create', [['type' => 'COMPLAINT', 'category' => 1, 'anonymity' => 'anonymous'], [], null], 'description'],
    ['App\Services\ReceptionService::create', [['contact_name' => 'QA'], null], 'subject'],
    ['App\Services\RegisterReportService::create', [[], [], null], 'administration_name'],
    ['App\Services\AccountService::updateProfile', [1, ['place_of_birth' => str_repeat('x', 121)]], 'place_of_birth'],
];
foreach ($serviceCases as [$callable, $args, $field]) {
    try {
        $callable(...$args);
        check(false, "{$callable} throws ValidationException", 'no exception');
    } catch (ValidationException $e) {
        check(($e->errors[0]['field'] ?? '') === $field, "{$callable} reports field {$field}", (string) ($e->errors[0]['field'] ?? 'none'));
    } catch (Throwable $e) {
        check(false, "{$callable} throws ValidationException", get_class($e));
    }
}

$controllers = [
    'Citizen/ComplaintController.php', 'Citizen/ReceptionController.php',
    'Citizen/RegisterReportController.php', 'Citizen/AccountController.php',
];
foreach ($controllers as $rel) {
    $src = (string) file_get_contents(dirname(__DIR__) . '/app/Controllers/' . $rel);
    check(str_contains($src, 'ValidationException'), "{$rel} catches ValidationException");
    check(str_contains($src, 'FormState::setErrors'), "{$rel} stores field errors");
    check(str_contains($src, 'FormState::setOld'), "{$rel} stores old input");
}

// Task 4: every POST form with visible fields is opted into the shared validator.
$formsMissingValidate = [];
$formsMissingCsrf = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/app'));
foreach ($it as $file) {
    if (!$file->isFile() || $file->getExtension() !== 'php') { continue; }
    $content = (string) file_get_contents($file->getPathname());
    $offset = 0;
    while (($start = strpos($content, '<form', $offset)) !== false) {
        $j = $start + 5;
        while ($j < strlen($content)) {
            if (substr($content, $j, 2) === '<?') {
                $k = strpos($content, '?>', $j);
                if ($k === false) { break; }
                $j = $k + 2;
                continue;
            }
            if ($content[$j] === '>') { break; }
            $j++;
        }
        if ($j >= strlen($content)) { break; }
        $attrs = substr($content, $start, $j - $start + 1);
        $close = strpos($content, '</form>', $j);
        if ($close === false) { break; }
        $inner = substr($content, $j + 1, $close - $j - 1);
        $offset = $close + 7;
        if (stripos($attrs, 'method="post"') === false) { continue; }
        if (preg_match('/<input(?![^>]*type="hidden")[^>]*>|<select\b[^>]*>|<textarea\b[^>]*>/', $inner) !== 1) { continue; }
        if (stripos($attrs, 'data-validate') === false) {
            $formsMissingValidate[] = str_replace($root . '/', '', $file->getPathname());
        }
        if (stripos($inner, "csrf_field()") === false && stripos($inner, 'Csrf::field()') === false) {
            $formsMissingCsrf[] = str_replace($root . '/', '', $file->getPathname());
        }
    }
}
check($formsMissingValidate === [], 'every POST form with visible fields has data-validate', implode(', ', array_unique($formsMissingValidate)));
check($formsMissingCsrf === [], 'every POST form has CSRF', implode(', ', array_unique($formsMissingCsrf)));

// Task 4: align the known client/server requirement mismatches.
$cw = (string) file_get_contents($root . '/app/Views/citizen/complaint_wizard.php');
$rw = (string) file_get_contents($root . '/app/Views/citizen/reception_wizard.php');
$ver = (string) file_get_contents($root . '/app/Views/mediateur/verifications.php');
$ap = (string) file_get_contents($root . '/app/Views/administration/appointments.php');
check(str_contains($cw, 'name="subject" type="text"') && !str_contains($cw, 'name="subject" type="text" required'), 'complaint subject is optional (server folds it into description)');
check(str_contains($cw, 'name="parent_ref"') && str_contains($cw, 'data-required-on-show="1"'), 'complaint parent fields are conditionally required');
check(str_contains($rw, 'name="linked_ref"') && str_contains($rw, 'data-required-on-show="1"'), 'reception linked fields are conditionally required');
check(str_contains($ver, 'name="verified_availability"') && str_contains($ver, 'required'), 'verified_availability is required client-side');
check(str_contains($ap, 'name="capacity"') && str_contains($ap, 'max="50"'), 'slot capacity keeps its 50 upper bound');
$ac = (string) file_get_contents($root . '/app/Controllers/Administration/AppointmentController.php');
check(str_contains($ac, 'capacity') && str_contains($ac, '> 50'), 'slot capacity is enforced server-side');
$rs = (string) file_get_contents($root . '/app/Services/ReceptionService.php');
check(str_contains($rs, "reception_mode") && str_contains($rs, "linked_ref"), 'reception linked mode is enforced server-side');

// Shared client validator is loaded and seeded by both layouts.
foreach (['base_public.php', 'base_space.php'] as $layout) {
    $src = (string) file_get_contents(dirname(__DIR__) . '/app/Views/layouts/' . $layout);
    check(str_contains($src, 'assets/js/forms.js'), "{$layout} loads forms.js");
    check(str_contains($src, 'id="wasla-form-messages"'), "{$layout} emits form messages");
    check(str_contains($src, 'FormState::clear()'), "{$layout} clears form state after render");
}

echo "\nforms_validation: " . ($fail === 0 ? 'PASS' : 'FAIL') . " ({$pass} passed, {$fail} failed)\n";
exit($fail === 0 ? 0 : 1);
