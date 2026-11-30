<?php
declare(strict_types=1);

/**
 * Regression test: all color literals live in tokens.css, repeated inline
 * declarations use shared utilities, and the extracted selectors preserve
 * their computed values.
 *
 * Run: php tests/color_tokens.php
 */

$root = dirname(__DIR__);
$appCss = (string) file_get_contents($root . '/assets/css/app.css');
$tokensCss = (string) file_get_contents($root . '/assets/css/tokens.css');
$base = rtrim((string) (getenv('WASLA_BASE_URL') ?: 'http://127.0.0.1:8082'), '/');

$expectedTokens = [
    '--white' => '#ffffff',
    '--on-color' => 'var(--white)',
    '--on-color-border' => 'rgba(255,255,255,.4)',
    '--space-admin-accent' => 'var(--info-700)',
    '--space-admin-accent-deep' => '#275d92',
    '--space-technical-bg' => '#16211c',
    '--space-technical-border' => '#24332b',
    '--space-technical-fg' => '#cfd8d2',
    '--space-technical-muted' => '#6e7f76',
    '--danger-hover' => '#8f1d16',
    '--console-ok' => '#7fc79b',
    '--console-err' => '#ff9b8f',
    '--flash-ok-ink' => '#14532d',
    '--surface-2-fallback' => '#f6f4ee',
];
$existingTokens = [
    '--wasla-green-900' => '#1e3a2c',
    '--ok-100' => '#f0fdf4',
    '--ok-700' => '#2e7d32',
    '--err-100' => '#fef2f2',
    '--err-700' => '#b3261e',
    '--info-700' => '#3172b5',
];

$failures = [];

preg_match_all('/#[0-9a-fA-F]{3,8}\b/', $appCss, $hex);
$hexCount = count($hex[0]);
if ($hexCount !== 0) {
    $failures[] = "app.css contains {$hexCount} hex literals (expected 0)";
}

foreach (array_merge($expectedTokens, $existingTokens) as $name => $value) {
    $pattern = '/\Q' . $name . '\E\s*:\s*\Q' . $value . '\E\s*;/';
    if (preg_match($pattern, $tokensCss) !== 1) {
        $failures[] = "tokens.css missing {$name}: {$value}";
    }
}

// The hero CTAs are anchors; a bare .btn-on-dark loses to a:hover (0,1,1).
if (strpos($appCss, '.btn.btn-on-dark') === false || strpos($appCss, '.btn-on-dark {') !== false) {
    $failures[] = '.btn-on-dark must use the .btn.btn-on-dark selector to survive a:hover';
}

$inlinePatterns = [
    'hero CTA color' => 'style="color:#fff;border-color:rgba(255,255,255,.4)"',
    'margin inline auto' => 'style="margin-inline-start:auto"',
    'input width 12rem' => 'style="max-inline-size:12rem"',
    'input width 14rem' => 'style="max-inline-size:14rem"',
];
$inlineCounts = array_fill_keys(array_keys($inlinePatterns), 0);
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/app'));
foreach ($it as $file) {
    if (!$file->isFile() || $file->getExtension() !== 'php') { continue; }
    $content = (string) file_get_contents($file->getPathname());
    foreach ($inlinePatterns as $label => $needle) {
        $inlineCounts[$label] += substr_count($content, $needle);
    }
}
foreach ($inlineCounts as $label => $count) {
    if ($count !== 0) { $failures[] = "inline {$label}: {$count} occurrence(s)"; }
}

// Real computed styles from the browser, using the shipped stylesheet.
$chrome = (string) (getenv('CHROME_PATH') ?: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe');
$styles = null;
if (is_file($chrome)) {
    $dir = sys_get_temp_dir() . '/wasla-color-probe';
    @mkdir($dir, 0700, true);
    $fixture = $dir . '/fixture.html';
    $cssUrl = $base . '/assets/css/tokens.css';
    $appUrl = $base . '/assets/css/app.css';
    $html = <<<HTML
<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8">
<link rel="stylesheet" href="{$cssUrl}"><link rel="stylesheet" href="{$appUrl}"></head>
<body><button class="btn btn-primary" id="p">P</button><a class="btn btn-ghost btn-on-dark" id="d">D</a>
<span class="ms-auto" id="m">M</span><input class="input input-narrow" id="n"><input class="input input-medium" id="w">
<pre id="result">pending</pre><script>window.addEventListener('load',function(){
function s(id,prop){return getComputedStyle(document.getElementById(id))[prop];}
document.getElementById('result').textContent=JSON.stringify({
pColor:s('p','color'), dColor:s('d','color'), dBorder:s('d','borderTopColor'),
mMargin:s('m','marginInlineStart'), nMax:s('n','maxInlineSize'), wMax:s('w','maxInlineSize')});});</script></body></html>
HTML;
    file_put_contents($fixture, $html);
    $cmd = escapeshellarg($chrome) . ' --headless --disable-gpu --no-sandbox --window-size=1000,800'
        . ' --user-data-dir=' . escapeshellarg($dir . '/profile') . ' --dump-dom '
        . escapeshellarg('file:///' . str_replace('\\', '/', $fixture)) . ' 2>NUL';
    $dom = (string) shell_exec($cmd);
    if (preg_match('#<pre id="result">(.*?)</pre>#s', $dom, $m) === 1) {
        $styles = json_decode(trim($m[1]), true);
    }
}

echo 'app_css_hex=' . $hexCount . "\n";
foreach ($inlineCounts as $label => $count) { echo 'inline_' . str_replace(' ', '_', $label) . '=' . $count . "\n"; }
if (is_array($styles)) {
    echo 'computed=' . json_encode($styles) . "\n";
    $expectedStyles = [
        'pColor' => 'rgb(255, 255, 255)',
        'dColor' => 'rgb(255, 255, 255)',
        'dBorder' => 'rgba(255, 255, 255, 0.4)',
        'mMargin' => 'auto',
        'nMax' => '192px',
        'wMax' => '224px',
    ];
    foreach ($expectedStyles as $key => $want) {
        if (($styles[$key] ?? null) !== $want) {
            $failures[] = "computed {$key}=" . ($styles[$key] ?? 'missing') . " expected {$want}";
        }
    }
} else {
    $failures[] = 'browser computed-style probe did not run';
}

if ($failures === []) {
    echo "color_tokens: PASS\n";
    exit(0);
}
echo 'color_tokens: FAIL — ' . count($failures) . " finding(s)\n";
foreach ($failures as $f) { echo '  - ', $f, "\n"; }
exit(1);
