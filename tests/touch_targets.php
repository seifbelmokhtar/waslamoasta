<?php
declare(strict_types=1);

/**
 * Regression test (P2): compact buttons must still expose a 44x44 CSS-pixel
 * hit area on touch / narrow viewports, without adjacent hit areas overlapping.
 *
 * Run: php tests/touch_targets.php
 * Requires Chrome/Edge for a real CSS+layout measurement at a narrow viewport.
 */

$base = rtrim((string) (getenv('WASLA_BASE_URL') ?: 'http://127.0.0.1:8082'), '/');
$chrome = (string) (getenv('CHROME_PATH') ?: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe');
if (!is_file($chrome)) {
    fwrite(STDERR, "Chrome not found: {$chrome}\n");
    exit(2);
}

$dir = sys_get_temp_dir() . '/wasla-touch-target';
@mkdir($dir, 0700, true);
$fixture = $dir . '/fixture.html';
$profile = $dir . '/profile';
$cssUrl = $base . '/assets/css/app.css';

$html = <<<HTML
<!doctype html>
<html lang="ar" dir="rtl"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="{$cssUrl}"></head>
<body>
<div class="flex" style="gap:8px">
  <button type="button" class="btn btn-ghost btn-sm" id="a">إلغاء</button>
  <button type="button" class="btn btn-danger btn-sm" id="b">رفض</button>
</div>
<pre id="result">pending</pre>
<script>
window.addEventListener('load', function () {
  var a = document.getElementById('a').getBoundingClientRect();
  var b = document.getElementById('b').getBoundingClientRect();
  document.getElementById('result').textContent = JSON.stringify({
    viewport: innerWidth + 'x' + innerHeight,
    narrow: matchMedia('(max-width: 640px)').matches,
    a: { w: Math.round(a.width), h: Math.round(a.height) },
    b: { w: Math.round(b.width), h: Math.round(b.height) },
    gap: Math.round(Math.abs(a.left - b.right))
  });
});
</script></body></html>
HTML;
file_put_contents($fixture, $html);

$cmd = escapeshellarg($chrome)
    . ' --headless --disable-gpu --no-sandbox --window-size=500,844'
    . ' --user-data-dir=' . escapeshellarg($profile)
    . ' --virtual-time-budget=3000 --dump-dom '
    . escapeshellarg('file:///' . str_replace('\\', '/', $fixture)) . ' 2>NUL';
$dom = (string) shell_exec($cmd);
if (preg_match('#<pre id="result">(.*?)</pre>#s', $dom, $m) !== 1) {
    fwrite(STDERR, "browser measurement did not run\n");
    exit(2);
}
$data = json_decode(trim($m[1]), true);
if (!is_array($data)) {
    fwrite(STDERR, "browser measurement was not JSON\n");
    exit(2);
}

echo 'viewport=' . $data['viewport'] . ' narrow=' . ($data['narrow'] ? 'yes' : 'no') . "\n";
echo 'a=' . $data['a']['w'] . 'x' . $data['a']['h'] . ' b=' . $data['b']['w'] . 'x' . $data['b']['h'] . ' gap=' . $data['gap'] . "\n";

$fail = [];
foreach (['a', 'b'] as $id) {
    if ($data[$id]['w'] < 44) { $fail[] = "{$id}.width={$data[$id]['w']} < 44"; }
    if ($data[$id]['h'] < 44) { $fail[] = "{$id}.height={$data[$id]['h']} < 44"; }
}
if ($data['gap'] < 0) { $fail[] = 'adjacent hit areas overlap'; }

if ($fail === []) {
    echo "touch_targets: PASS\n";
    exit(0);
}
echo 'touch_targets: FAIL — ' . implode('; ', $fail) . "\n";
exit(1);
