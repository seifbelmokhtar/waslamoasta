<?php
declare(strict_types=1);

/**
 * Regression test: all color literals live in tokens.css, and repeated inline
 * color/layout declarations use shared utility classes.
 *
 * Run: php tests/color_tokens.php
 */

$root = dirname(__DIR__);
$appCss = (string) file_get_contents($root . '/assets/css/app.css');
$tokensCss = (string) file_get_contents($root . '/assets/css/tokens.css');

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

$failures = [];

preg_match_all('/#[0-9a-fA-F]{3,8}\b/', $appCss, $hex);
$hexCount = count($hex[0]);
if ($hexCount !== 0) {
    $failures[] = "app.css contains {$hexCount} hex literals (expected 0)";
}

foreach ($expectedTokens as $name => $value) {
    $pattern = '/\Q' . $name . '\E\s*:\s*\Q' . $value . '\E\s*;/';
    if (preg_match($pattern, $tokensCss) !== 1) {
        $failures[] = "tokens.css missing {$name}: {$value}";
    }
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

echo 'app_css_hex=' . $hexCount . "\n";
foreach ($inlineCounts as $label => $count) { echo 'inline_' . str_replace(' ', '_', $label) . '=' . $count . "\n"; }

if ($failures === []) {
    echo "color_tokens: PASS\n";
    exit(0);
}
echo 'color_tokens: FAIL — ' . count($failures) . " finding(s)\n";
foreach ($failures as $f) { echo '  - ', $f, "\n"; }
exit(1);
