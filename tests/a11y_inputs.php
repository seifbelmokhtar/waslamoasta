<?php
declare(strict_types=1);

/**
 * Accessibility regression test (P1): every visible form control and
 * icon-only interactive control must expose a programmatic accessible name.
 *
 * Run: php tests/a11y_inputs.php
 * Base URL override: WASLA_BASE_URL=http://127.0.0.1:8082
 */

$base = rtrim((string) (getenv('WASLA_BASE_URL') ?: 'http://127.0.0.1:8082'), '/');
$jar = sys_get_temp_dir() . '/wasla-a11y-cookies.txt';
@unlink($jar);

/** @return array{status:int,body:string} */
function request(string $url, string $jar, ?array $post = null): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR => $jar,
        CURLOPT_COOKIEFILE => $jar,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_FOLLOWLOCATION => false,
    ]);
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $body = (string) curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    return ['status' => $status, 'body' => $body];
}

function dom(string $html): DOMDocument
{
    $d = new DOMDocument();
    libxml_use_internal_errors(true);
    $d->loadHTML('<?xml encoding="utf-8"?>' . $html);
    libxml_clear_errors();
    return $d;
}

function attr(DOMElement $el, string $name): string
{
    return trim($el->getAttribute($name));
}

function namedByAria(DOMElement $el, DOMDocument $d): bool
{
    if (attr($el, 'aria-label') !== '') {
        return true;
    }
    $ids = preg_split('/\s+/', attr($el, 'aria-labelledby')) ?: [];
    foreach ($ids as $id) {
        if ($id === '') { continue; }
        $target = $d->getElementById($id);
        if ($target !== null && trim($target->textContent) !== '') { return true; }
    }
    return false;
}

function namedByLabel(DOMElement $el, DOMDocument $d): bool
{
    $id = attr($el, 'id');
    if ($id !== '') {
        foreach ($d->getElementsByTagName('label') as $label) {
            if (attr($label, 'for') === $id) { return true; }
        }
    }
    for ($p = $el->parentNode; $p instanceof DOMElement; $p = $p->parentNode) {
        if ($p->tagName === 'label') { return true; }
    }
    return false;
}

/** @return list<string> */
function failures(string $route, string $html): array
{
    $d = dom($html);
    $out = [];
    $controls = [];
    foreach (['input', 'select', 'textarea', 'button'] as $tag) {
        foreach ($d->getElementsByTagName($tag) as $el) { $controls[] = $el; }
    }
    foreach ($d->getElementsByTagName('a') as $el) { $controls[] = $el; }

    foreach ($controls as $el) {
        if (!$el instanceof DOMElement) { continue; }
        $tag = strtolower($el->tagName);
        $type = strtolower(attr($el, 'type'));
        $name = attr($el, 'name');

        if ($tag === 'input' && in_array($type, ['hidden', 'submit', 'button', 'reset', 'image'], true)) {
            continue;
        }
        if ($el->hasAttribute('hidden')) {
            continue; // hidden file triggers are not visible controls
        }
        if ($tag === 'button' && $type === 'submit' && attr($el, 'value') !== '') {
            continue;
        }
        if (attr($el, 'disabled') !== '' || str_contains(attr($el, 'class'), 'sr-only')) {
            continue;
        }

        $hasName = namedByAria($el, $d)
            || namedByLabel($el, $d)
            || trim(preg_replace('/\s+/', ' ', $el->textContent) ?? '') !== '';

        // title/placeholder alone never satisfy hasName above; icon-only
        // controls therefore still need aria-label or real text.

        if (!$hasName) {
            $desc = $tag . ($name !== '' ? "[name={$name}]" : '') . ($type !== '' ? "[type={$type}]" : '');
            $out[] = "{$route}: {$desc} has no accessible name";
        }
    }
    return $out;
}

$failures = [];
$checked = 0;

// Public routes.
$public = ['home', 'services', 'help', 'complaint/submit', 'register-report', 'reception', 'disclosure', 'track', 'track/center', 'verify', 'login'];
foreach ($public as $r) {
    $res = request($base . '/?r=' . rawurlencode($r), $jar);
    if ($res['status'] !== 200) {
        $failures[] = "public {$r}: HTTP {$res['status']}";
        continue;
    }
    $checked++;
    $failures = array_merge($failures, failures($r, $res['body']));
}

// Authenticated routes (mediateur has administration + mediateur spaces).
$loginPage = request($base . '/?r=login', $jar);
$loginDom = dom($loginPage['body']);
$csrf = '';
foreach ($loginDom->getElementsByTagName('input') as $i) {
    if ($i instanceof DOMElement && attr($i, 'name') === '_csrf') { $csrf = attr($i, 'value'); }
}
if ($csrf === '') {
    $failures[] = 'login: CSRF token not found';
} else {
    $loginPost = request($base . '/?r=login', $jar, [
        '_csrf' => $csrf,
        'email' => 'mediateur@example.test',
        'password' => 'MediateurPass123!',
    ]);
    if (!in_array($loginPost['status'], [302, 200], true)) {
        $failures[] = 'login POST: HTTP ' . $loginPost['status'];
    } else {
        $auth = ['med', 'med/complaints', 'med/statistics', 'med/verifications', 'med/appointments', 'admin', 'admin/complaints', 'admin/appointments', 'admin/disclosure', 'admin/reports'];
        foreach ($auth as $r) {
            $res = request($base . '/?r=' . rawurlencode($r), $jar);
            if ($res['status'] !== 200) {
                $failures[] = "auth {$r}: HTTP {$res['status']}";
                continue;
            }
            $checked++;
            $failures = array_merge($failures, failures($r, $res['body']));
        }
    }
}

echo "checked_routes={$checked}\n";
if ($failures === []) {
    echo "a11y_inputs: PASS — all visible controls have programmatic names\n";
    exit(0);
}
echo 'a11y_inputs: FAIL — ' . count($failures) . " finding(s)\n";
foreach ($failures as $f) { echo '  - ', $f, "\n"; }
exit(1);
