<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
require_once $root . '/includes/emailcheck.php';
require_once $root . '/includes/onboarding.php';

$checks = [];
$check = static function (string $label, bool $ok) use (&$checks): void { $checks[] = [$label, $ok]; };
$yes = static fn (string $d): ?bool => true;
$no = static fn (string $d): ?bool => false;
$unknown = static fn (string $d): ?bool => null;

$check('a normal address passes when the domain has mail records', emailCheck('sana@gmail.com', $yes)['ok']);
$check('example/test addresses are rejected', !emailCheck('a@example.com', $yes)['ok']);
$check('disposable domains are rejected', emailCheck('a@mailinator.com', $yes)['reason'] === 'disposable');
$check('subdomains of disposable domains are rejected', emailCheck('a@x.mailinator.com', $yes)['reason'] === 'disposable');
$typo = emailCheck('sana@gmial.com', $no);
$check('typo of a popular provider is rejected with a suggestion', !$typo['ok'] && $typo['reason'] === 'typo' && $typo['suggestion'] === 'sana@gmail.com');
$check('typo domain that really has mail is allowed', emailCheck('sana@gmial.com', $yes)['ok']);
$check('unknown domain without mail records is rejected', emailCheck('sana@no-such-domain-xyz.org', $no)['reason'] === 'no_mail_server');
$check('check is skipped when DNS is unavailable', emailCheck('sana@no-such-domain-xyz.org', $unknown)['ok']);
$check('real provider domains never get a suggestion', emailTypoSuggestion('gmail.com') === '');
$check('domain extraction handles case and trailing dots', emailDomainOf('Sana@Gmail.COM.') === 'gmail.com');

$register = (string)file_get_contents($root . '/pages/register.php');
$profile = (string)file_get_contents($root . '/member/profile.php');
$check('registration runs the pre-check before inserting the user', strpos($register, 'emailCheck(') !== false && strpos($register, 'emailCheck(') < strpos($register, 'INSERT INTO users'));
$check('profile email change runs the pre-check', str_contains($profile, 'emailCheck('));
$check('onboarding loads the module', str_contains((string)file_get_contents($root . '/includes/onboarding.php'), "emailcheck.php"));

$failures = 0;
foreach ($checks as [$label, $ok]) { echo ($ok ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL; if (!$ok) $failures++; }
echo count($checks) . ' email-check checks, ' . $failures . ' failure(s).' . PHP_EOL;
exit($failures === 0 ? 0 : 1);
