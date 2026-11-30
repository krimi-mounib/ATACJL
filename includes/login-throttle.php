<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

function loginThrottleIdentityHash(string $identifier): string
{
    $normalized = function_exists('mb_strtolower')
        ? mb_strtolower(trim($identifier), 'UTF-8')
        : strtolower(trim($identifier));
    return hash('sha256', $normalized);
}

/**
 * A client fingerprint combines the server-observed address with a bounded
 * User-Agent value. We deliberately do not trust X-Forwarded-For because a
 * client can forge it on hosting that does not explicitly sanitize proxies.
 */
function loginThrottleClientHash(): string
{
    $address = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $agent = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 200);
    // The session ID separates legitimate visitors behind shared NAT/proxy IPs.
    // Only the hash is stored; the raw session identifier is never persisted.
    $session = session_id();
    return hash('sha256', $address . "\0" . $agent . "\0" . $session);
}

/** Progressive delay in milliseconds. No identity-wide lockout is imposed. */
function loginThrottleDelayForCount(int $attemptCount): int
{
    if ($attemptCount < 3) return 0;
    if ($attemptCount < 5) return 250;
    if ($attemptCount < 7) return 750;
    if ($attemptCount < 9) return 1500;
    if ($attemptCount < 12) return 3000;
    return 5000;
}

function loginThrottleDelayMilliseconds(string $identifier): int
{
    $statement = db()->prepare(
        'SELECT COUNT(*) FROM app_api_login_attempts
         WHERE identity_hash = ? AND client_hash = ?
           AND attempted_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)'
    );
    $statement->execute([loginThrottleIdentityHash($identifier), loginThrottleClientHash()]);
    return loginThrottleDelayForCount((int)$statement->fetchColumn());
}

function recordFailedLoginAttempt(string $identifier): void
{
    db()->exec('DELETE FROM app_api_login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 2 DAY)');
    db()->prepare(
        'INSERT INTO app_api_login_attempts(identity_hash, client_hash) VALUES (?, ?)'
    )->execute([loginThrottleIdentityHash($identifier), loginThrottleClientHash()]);
}

function clearLoginAttempts(string $identifier): void
{
    db()->prepare(
        'DELETE FROM app_api_login_attempts WHERE identity_hash = ? AND client_hash = ?'
    )->execute([loginThrottleIdentityHash($identifier), loginThrottleClientHash()]);
}
