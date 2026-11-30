<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
$config = file_get_contents($root . '/includes/config.php');
$backup = file_get_contents($root . '/admin/backup.php');
$checks = [];
$check = static function (string $label, bool $ok) use (&$checks): void { $checks[] = [$label, $ok]; };
$check('CSP allows only same-origin stylesheets', str_contains($config, "style-src 'self'"));
$check('CSP explicitly blocks style attributes', str_contains($config, "style-src-attr 'none'"));
$check('CSP does not allow unsafe-inline styles', !preg_match('/style-src[^;]*unsafe-inline/i', $config));
$inline = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($it as $file) {
    if (!$file->isFile() || $file->getExtension() !== 'php' || str_contains($file->getPathname(), DIRECTORY_SEPARATOR . 'tests' . DIRECTORY_SEPARATOR)) continue;
    $body = file_get_contents($file->getPathname());
    if (preg_match('/\sstyle\s*=/i', $body) || preg_match('/<style\b/i', $body)) $inline[] = $file->getPathname();
}
$check('PHP templates contain no inline style attributes or style blocks', $inline === []);
$check('backup endpoint requires admin workspace authorization', str_contains($backup, "require_once __DIR__ . '/_common.php'"));
$check('backup endpoint rejects non-POST requests', str_contains($backup, "!== 'POST'"));
$check('backup endpoint validates CSRF before exporting', strpos($backup, 'verifyCsrf();') !== false && strpos($backup, 'verifyCsrf();') < strpos($backup, '$pdo = db();'));
$check('backup is streamed without a server-side dump file', !preg_match('/file_put_contents|fopen\s*\(/i', $backup));
$failures = 0;
foreach ($checks as [$label, $ok]) { echo ($ok ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL; if (!$ok) $failures++; }
echo count($checks) . ' CSP and backup checks, ' . $failures . ' failure(s).' . PHP_EOL;
exit($failures === 0 ? 0 : 1);
