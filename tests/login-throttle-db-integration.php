<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if (getenv('APP_ENV') !== 'testing' || getenv('ATACJL_RUN_DB_TESTS') !== '1') {
    echo "SKIP: Set APP_ENV=testing and ATACJL_RUN_DB_TESTS=1 against a disposable test database.\n";
    exit(0);
}
require_once dirname(__DIR__) . '/includes/auth.php';
$identifier = 'atacjl-test-' . bin2hex(random_bytes(8));
try {
    clearLoginAttempts($identifier);
    if (loginThrottleDelayMilliseconds($identifier) !== 0) throw new RuntimeException('Fresh identifier unexpectedly has a delay.');
    for ($i = 0; $i < 5; $i++) recordFailedLoginAttempt($identifier);
    $delay = loginThrottleDelayMilliseconds($identifier);
    if ($delay !== 750) throw new RuntimeException('Expected 750ms after five failed attempts; got ' . $delay . 'ms.');
    clearLoginAttempts($identifier);
    if (loginThrottleDelayMilliseconds($identifier) !== 0) throw new RuntimeException('Successful-login cleanup did not clear the client fingerprint.');
    echo "PASS: shared database login-throttle integration.\n";
} finally {
    clearLoginAttempts($identifier);
}
