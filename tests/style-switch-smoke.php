<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
$read = static fn (string $path): string => (string)file_get_contents($root . '/' . $path);
$header = $read('includes/header.php');
$footer = $read('includes/footer.php');
$home = $read('pages/home.php');
$theme = $read('assets/css/theme-style.css');
$motionJs = $read('assets/js/motion.js');
$motionCss = $read('assets/css/motion.css');
$switchJs = $read('assets/js/style-switch.js');
$appJs = $read('assets/js/app.js');
$siteCss = $read('assets/css/site.css');
$checks = [];
$check = static function (string $label, bool $ok) use (&$checks): void { $checks[] = [$label, $ok]; };

// Markup and bootstrap
$check('navbar has an accessible switch (role=switch, aria-checked, label)', str_contains($header, 'role="switch"') && str_contains($header, 'aria-checked=') && str_contains($header, 'aria-label="New look"'));
$check('theme button shows system, sun and moon icons according to the selected mode', str_contains($header, 'theme-glyph-system') && str_contains($header, 'theme-glyph-light') && str_contains($header, 'theme-glyph-dark') && str_contains($read('assets/css/navbar.css'), 'data-theme-preference="dark"') && str_contains($appJs, 'themePreference'));
$check('public navigation is slim: bold labels and an icon-only theme button', str_contains($read('assets/css/navbar.css'), 'font-weight:700') && str_contains($header, 'nav-theme-trigger') && str_contains($header, 'navbar.css') && !str_contains($siteCss, 'V18.10.4'));
$check('member headings use exact 25px perimeter padding', str_contains($read('assets/css/workspace-actions.css'), 'padding: 25px 25px 25px;')); 
$check('one switch in the public navbar and one in each private topbar', substr_count($header, 'data-style-switch') === 3);
$check('style is applied before first paint by the nonce bootstrap', (strpos($header, "dataset['style'] = visualStyle") !== false || strpos($header, 'dataset.style = style') !== false) && strpos($header, (strpos($header, "dataset['style'] = visualStyle") !== false ? "dataset['style'] = visualStyle" : 'dataset.style = style')) < strpos($header, '</head>'));
$check('saved choice is read from localStorage key atacjl-style', str_contains($header, "localStorage.getItem('atacjl-style')") && str_contains($switchJs, "'atacjl-style'"));
$check('reduced-motion visitors default to the classic style', str_contains($header, 'prefers-reduced-motion: reduce'));
$check('default style comes from a validated setting', str_contains($header, "setting('default_style'"));
$check('theme-style.css is loaded after site.min.css', strpos($header, 'site.min.css') < strpos($header, 'theme-style.css'));
$check('style-switch.js is loaded in the footer', str_contains($footer, 'style-switch.js'));
$check('switch markup has no inline style attributes (CSP)', !preg_match('/data-style-switch[^>]*style=/i', $header));
$check('both heroes exist on the home page', str_contains($home, 'journal-hero hero-scroll-scene') && str_contains($home, 'class="yh-hero'));
$check('hero photo supports srcset when variants exist', str_contains($home, '$heroSrcset') && is_file($root . '/scripts/make-image-variants.php'));

// Theme isolation
$marker = strpos($theme, 'CARTOON THEME — only active');
$check('cartoon section exists', $marker !== false);
$scoped = $marker === false ? '' : substr($theme, (int)strpos($theme, '*/', $marker) + 2);   // everything after the marker comment
preg_match_all('/(?m)^([^\s@}\/][^{]*)\{/', $scoped, $heads);
$unscoped = array_filter($heads[1], static fn (string $selector): bool => !str_starts_with(trim($selector), 'html[data-style="cartoon"]') && !preg_match('/^[\d.%\s,a-z-]+$/i', trim($selector)));
$check('every cartoon rule is scoped to html[data-style="cartoon"]', count($unscoped) === 0);
$check('classic stylesheet is the untouched V18.8 file (no cartoon block)', !str_contains($siteCss, 'youth refresh'));
$check('arrow links have no underline in the cartoon theme', !preg_match('/journal-arrow-link[^{]*\{[^}]*text-decoration\s*:\s*underline/', $theme));
$check('hover images use GPU compositing hints', str_contains($theme, 'will-change:transform') && str_contains($theme, 'backface-visibility:hidden') && str_contains($theme, 'translate3d'));
$check('page transition honours reduced motion', substr_count($theme, 'prefers-reduced-motion:reduce') >= 2 && str_contains($switchJs, 'prefers-reduced-motion'));
$check('active nav link has balanced padding', (bool)preg_match('/\[aria-current="page"\]\s*\{[^}]*padding:10px 18px/', $theme));

// Motion
$check('scroll reveal replays (separate enter and exit observers)', str_contains($motionJs, 'enterObserver') && str_contains($motionJs, 'exitObserver') && str_contains($motionJs, "classList.remove('is-in')"));
$check('reveal never runs for reduced-motion visitors', str_contains($motionJs, 'if (reduce) return;'));
$check('reveal uses opacity + translate, not transform (keeps hover effects)', str_contains($motionCss, 'translate:0 24px') && !preg_match('/\.reveal[^{]*\{[^}]*transform\s*:/', $motionCss));
$check('printing never captures hidden blocks', str_contains($motionCss, '@media print'));

$failures = 0;
foreach ($checks as [$label, $ok]) { echo ($ok ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL; if (!$ok) $failures++; }
echo count($checks) . ' style-switch checks, ' . $failures . ' failure(s).' . PHP_EOL;
exit($failures === 0 ? 0 : 1);
