<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
$mailer = (string)file_get_contents($root . '/includes/mailer.php');
$schema = (string)file_get_contents($root . '/includes/schema.php');
$page = (string)file_get_contents($root . '/admin/email-log.php');
$checks = [];
$check = static function (string $label, bool $ok) use (&$checks): void { $checks[] = [$label, $ok]; };
$check('mailer writes every outcome to mail_log', str_contains($mailer, 'INSERT INTO mail_log'));
$check('mail log never stores the message body', !preg_match('/INSERT INTO mail_log[^;]*\$body/', $mailer));
$check('all sendMail outcomes pass recipient and subject', substr_count($mailer, ', $to, $subject)') >= 3);
$check('schema repair can create mail_log', str_contains($schema, 'CREATE TABLE IF NOT EXISTS mail_log'));
$check('migration file exists', is_file($root . '/database/migrations/20261110_add_mail_log.sql'));
$check('email log page is admin-only', str_contains($page, "require_once __DIR__ . '/_common.php'"));
$check('email log purge verifies CSRF', strpos($page, 'verifyCsrf();') !== false && strpos($page, 'verifyCsrf();') < strpos($page, 'DELETE FROM mail_log'));
$check('email log page has no inline styles', !preg_match('/\sstyle\s*=/i', $page));
$failures = 0;
foreach ($checks as [$label, $ok]) { echo ($ok ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL; if (!$ok) $failures++; }
echo count($checks) . ' mail-log checks, ' . $failures . ' failure(s).' . PHP_EOL;
exit($failures === 0 ? 0 : 1);
