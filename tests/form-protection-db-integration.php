<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if (getenv('APP_ENV') !== 'testing' || getenv('ATACJL_RUN_DB_TESTS') !== '1') {
    echo "SKIP: Set APP_ENV=testing and ATACJL_RUN_DB_TESTS=1 against a disposable test database.\n";
    exit(0);
}
require_once dirname(__DIR__) . '/includes/functions.php';
$key = 'test_' . bin2hex(random_bytes(6));
try {
    if (formRateLimitExceeded($key, 2, 60)) throw new RuntimeException('Fresh form key is unexpectedly limited.');
    recordFormAttempt($key);
    if (formRateLimitExceeded($key, 2, 60)) throw new RuntimeException('One submission should remain below a limit of two.');
    recordFormAttempt($key);
    if (!formRateLimitExceeded($key, 2, 60)) throw new RuntimeException('Two submissions should reach a limit of two.');
    echo "PASS: form rate-limit database integration.\n";
} finally {
    if (formAttemptsTableAvailable()) db()->prepare('DELETE FROM app_form_attempts WHERE form_key=? AND client_hash=?')->execute([$key, formClientFingerprint()]);
}
