<?php
declare(strict_types=1);
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/db.php';

function formHoneypotTriggered(string $field = 'website'): bool
{
    return trim((string)($_POST[$field] ?? '')) !== '';
}

function formClientFingerprint(): string
{
    $address = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $agent = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 200);
    // Include the established first-party session so shared IP addresses
    // do not make unrelated visitors consume the same form allowance.
    $session = session_id();
    return hash('sha256', $address . "\0" . $agent . "\0" . $session);
}

function formHoneypotField(string $id): string
{
    $safeId = preg_replace('/[^A-Za-z0-9_-]/', '', $id) ?: 'website-field';
    return '<div aria-hidden="true" class="form-honeypot"><label for="' . e($safeId) . '">Leave this field empty</label>'
        . '<input id="' . e($safeId) . '" type="text" name="website" value="" tabindex="-1" autocomplete="off"></div>';
}

function formAttemptsTableAvailable(): bool
{
    static $available = null;
    if ($available !== null) return $available;
    try {
        db()->query('SELECT 1 FROM app_form_attempts LIMIT 1');
        return $available = true;
    } catch (Throwable $error) {
        error_log('ATACJL form rate-limit table unavailable; using per-session fallback. Apply database/migrations/20261104_add_app_form_attempts.sql.');
        return $available = false;
    }
}

function formFallbackAttempts(string $formKey): array
{
    $now = time();
    $attempts = $_SESSION['_atacjl_form_attempts'][$formKey] ?? [];
    if (!is_array($attempts)) $attempts = [];
    return array_values(array_filter($attempts, static fn($stamp): bool => is_numeric($stamp) && (int)$stamp > $now - 3600));
}

function formRateLimitExceeded(string $formKey, int $limit, int $windowMinutes = 60): bool
{
    if (!preg_match('/^[a-z][a-z0-9_]{1,31}$/', $formKey)) throw new InvalidArgumentException('Invalid form rate-limit key.');
    $limit = max(1, min(100, $limit));
    $windowMinutes = max(1, min(1440, $windowMinutes));
    if (formAttemptsTableAvailable()) {
        try {
            $statement = db()->prepare(
                'SELECT COUNT(*) FROM app_form_attempts
                 WHERE form_key = ? AND client_hash = ?
                   AND attempted_at >= DATE_SUB(NOW(), INTERVAL ' . $windowMinutes . ' MINUTE)'
            );
            $statement->execute([$formKey, formClientFingerprint()]);
            return (int)$statement->fetchColumn() >= $limit;
        } catch (Throwable $error) {
            error_log('ATACJL form rate-limit query failed: ' . $error->getMessage());
        }
    }
    return count(formFallbackAttempts($formKey)) >= $limit;
}

function recordFormAttempt(string $formKey): void
{
    if (!preg_match('/^[a-z][a-z0-9_]{1,31}$/', $formKey)) throw new InvalidArgumentException('Invalid form rate-limit key.');
    if (formAttemptsTableAvailable()) {
        try {
            db()->exec('DELETE FROM app_form_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 2 DAY)');
            db()->prepare('INSERT INTO app_form_attempts(form_key, client_hash) VALUES (?, ?)')
                ->execute([$formKey, formClientFingerprint()]);
            return;
        } catch (Throwable $error) {
            error_log('ATACJL form rate-limit insert failed: ' . $error->getMessage());
        }
    }
    startSecureSession();
    $_SESSION['_atacjl_form_attempts'][$formKey] = formFallbackAttempts($formKey);
    $_SESSION['_atacjl_form_attempts'][$formKey][] = time();
}
