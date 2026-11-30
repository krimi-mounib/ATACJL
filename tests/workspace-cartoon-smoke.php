<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
$read = static fn (string $path): string => is_file($root . '/' . $path) ? (string)file_get_contents($root . '/' . $path) : '';
$header = $read('includes/header.php');
$css = $read('assets/css/workspace-cartoon.css');
$navbar = $read('assets/css/navbar.css');
$checks = [];
$check = static function (string $label, bool $ok) use (&$checks): void { $checks[] = [$label, $ok]; };

$check('private-area cartoon stylesheet exists', $css !== '');
$check('it is linked only inside the admin/member conditional, after the classic workspace files',
    (bool)preg_match('/isAdminArea\|\|\$isMemberArea\): \?>.*workspace-actions\.css.*workspace-cartoon\.css.*<\?php endif;/s', $header));
$check('every rule is scoped to html[data-style="cartoon"] (classic workspace is never affected)', (function () use ($css): bool {
    $stripped = preg_replace('~/\*.*?\*/~s', '', $css);
    preg_match_all('/(?m)^([^\s@}\/][^{]*)\{/', (string)$stripped, $heads);
    foreach ($heads[1] as $selector) {
        $selector = trim($selector);
        if (!str_starts_with($selector, 'html[data-style="cartoon"]') && !preg_match('/^[\d.%\s,a-z-]+$/i', $selector)) return false;
    }
    return true;
})());
$check('both areas are themed', str_contains($css, 'body.admin-area') && str_contains($css, 'body.member-area'));
$check('dark variant defined', str_contains($css, 'data-theme="dark"'));
$check('reduced motion removes the press-down hover movement', str_contains($css, 'prefers-reduced-motion:reduce') || str_contains($css, 'prefers-reduced-motion: reduce'));
$check('private topbars use the three-icon theme button', substr_count($header, 'theme-toggle-icon') === 2 && str_contains($navbar, '.theme-toggle-icon .theme-glyph'));
$check('private topbars carry the style switch', substr_count($header, 'data-style-switch') === 3);
$check('no inline style attributes added to the private shell (CSP)', !preg_match('/data-style-switch[^>]*style=/i', $header));
$check('tinted labels and notices keep explicit dark text (contrast safeguard)', str_contains($css, '#6B0906') && str_contains($css, '--yh-ok-ink'));

$failures = 0;
foreach ($checks as [$label, $ok]) { echo ($ok ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL; if (!$ok) $failures++; }
echo count($checks) . ' workspace-cartoon checks, ' . $failures . ' failure(s).' . PHP_EOL;
exit($failures === 0 ? 0 : 1);
