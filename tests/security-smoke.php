<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/form-protection.php';

$checks = [];
$check = static function (string $label, bool $passed) use (&$checks): void { $checks[] = [$label, $passed]; };

$check('login throttle has no delay before three failures', loginThrottleDelayForCount(0) === 0 && loginThrottleDelayForCount(2) === 0);
$check('login throttle increases delay after repeated failures', loginThrottleDelayForCount(3) === 250 && loginThrottleDelayForCount(5) === 750 && loginThrottleDelayForCount(7) === 1500);
$check('login throttle caps delay to five seconds without hard lockout', loginThrottleDelayForCount(12) === 5000 && loginThrottleDelayForCount(100) === 5000);
$check('ordinary users are not admins', !userHasRole(['role' => 'user'], 'admin'));
$check('members are allowed member-only access', userHasRole(['role' => 'member'], 'member', 'admin'));
$check('admins are allowed member-only access', userHasRole(['role' => 'admin'], 'member', 'admin'));
$check('unknown roles are denied', !userHasRole(['role' => 'guest'], 'member', 'admin'));
$check('empty honeypot is accepted', !formHoneypotTriggered());
$_POST['website'] = 'bot-filled-field';
$check('filled honeypot is detected', formHoneypotTriggered());
unset($_POST['website']);
$check('idle session timeout expires after 30 minutes', atacjlSessionExpired(1000, 1000, 1000 + ATACJL_SESSION_IDLE_TIMEOUT + 1));
$check('active session remains valid before idle limit', !atacjlSessionExpired(1000, 1000, 1000 + ATACJL_SESSION_IDLE_TIMEOUT));
$check('absolute session timeout expires after 12 hours', atacjlSessionExpired(1000, 1000 + 60, 1000 + ATACJL_SESSION_ABSOLUTE_TIMEOUT + 1));
$check('session strict mode is enabled', ini_get('session.use_strict_mode') === '1');
$check('sessions are cookie-only', ini_get('session.use_only_cookies') === '1' && ini_get('session.use_trans_sid') === '0');
$cookie = session_get_cookie_params();
$check('session cookie is HttpOnly and SameSite Lax', !empty($cookie['httponly']) && ($cookie['samesite'] ?? '') === 'Lax');
$check('session cookie is marked Secure for the HTTPS site', !empty($cookie['secure']));
$check('login and form fingerprints include a session-specific value', session_id() !== '' && strlen(loginThrottleClientHash()) === 64 && strlen(formClientFingerprint()) === 64);

$failures = 0;
foreach ($checks as [$label, $passed]) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
    if (!$passed) $failures++;
}
echo count($checks) . ' behavioural checks, ' . $failures . ' failure(s).' . PHP_EOL;
exit($failures === 0 ? 0 : 1);
