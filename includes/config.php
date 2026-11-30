<?php
declare(strict_types=1);

/**
 * Read a value from the root .env file, then from the hosting environment.
 * Supports UTF-8 BOMs, optional `export`, and quoted values.
 */
const APP_VERSION = '18.10.5';

function envv(string $key, string $default = ''): string
{
    static $fileValues = null;
    if ($fileValues === null) {
        $fileValues = [];
        $file = dirname(__DIR__) . '/.env';
        if (is_file($file) && is_readable($file)) {
            $lines = file($file, FILE_IGNORE_NEW_LINES);
            if (is_array($lines)) {
                foreach ($lines as $line) {
                    $line = ltrim((string)$line, "\xEF\xBB\xBF");
                    $line = trim($line);
                    if ($line === '' || str_starts_with($line, '#')) {
                        continue;
                    }
                    if (str_starts_with($line, 'export ')) {
                        $line = trim(substr($line, 7));
                    }
                    $separator = strpos($line, '=');
                    if ($separator === false) {
                        continue;
                    }
                    $name = trim(substr($line, 0, $separator));
                    $value = trim(substr($line, $separator + 1));
                    if ($name === '' || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
                        continue;
                    }
                    if (strlen($value) >= 2) {
                        $first = $value[0];
                        $last = substr($value, -1);
                        if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                            $value = substr($value, 1, -1);
                        }
                    }
                    $fileValues[$name] = $value;
                }
            }
        }
    }

    if (array_key_exists($key, $fileValues) && $fileValues[$key] !== '') {
        return (string)$fileValues[$key];
    }
    $environmentValue = getenv($key);
    if ($environmentValue !== false && $environmentValue !== '') {
        return (string)$environmentValue;
    }
    if (isset($_ENV[$key]) && (string)$_ENV[$key] !== '') {
        return (string)$_ENV[$key];
    }
    return $default;
}

function requiredEnv(string $key): string
{
    $value = trim(envv($key, ''));
    if ($value === '') {
        throw new RuntimeException('Missing required environment setting: ' . $key);
    }
    return $value;
}

function appUrl(): string
{
    $value = rtrim(envv('APP_URL', 'https://atacjl.xo.je'), '/');
    if (!filter_var($value, FILTER_VALIDATE_URL)) {
        throw new RuntimeException('APP_URL must be a valid absolute URL.');
    }
    $scheme = (string)parse_url($value, PHP_URL_SCHEME);
    if (!in_array($scheme, ['https', 'http'], true)) {
        throw new RuntimeException('APP_URL must use HTTPS or HTTP.');
    }
    return $value;
}

define('APP_NAME', envv('APP_NAME', 'ATACJL'));
define('APP_URL', appUrl());
define('ROOT_PATH', dirname(__DIR__));
date_default_timezone_set('Africa/Tunis');

// A per-response nonce permits the one necessary inline theme bootstrap while
// keeping arbitrary inline scripts blocked by the Content-Security-Policy.
if (!defined('CSP_NONCE')) {
    define('CSP_NONCE', base64_encode(random_bytes(18)));
}

if (!headers_sent()) {
    $contentSecurityPolicy = implode('; ', [
        "default-src 'self'",
        "base-uri 'self'",
        "object-src 'none'",
        "frame-ancestors 'self'",
        "form-action 'self'",
        "script-src 'self' 'nonce-" . CSP_NONCE . "'",
        "style-src 'self'",
        "style-src-attr 'none'",
        "font-src 'self' data:",
        "img-src 'self' data: blob: https://i.ibb.co https://*.ibb.co",
        "connect-src 'self'",
        "frame-src 'self' https://www.google.com https://maps.google.com https://www.openstreetmap.org",
        "upgrade-insecure-requests",
    ]);
    header('Content-Security-Policy: ' . $contentSecurityPolicy);
}

if (envv('APP_ENV', 'production') === 'production') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', ROOT_PATH . '/storage/php-error.log');
}

set_exception_handler(function (Throwable $e): void {
    try {
        $reference = strtoupper(bin2hex(random_bytes(4)));
    } catch (Throwable $ignored) {
        $reference = 'ATACJL-ERROR';
    }
    error_log('[ATACJL error ' . $reference . '] ' . $e);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }
    $home = htmlspecialchars(APP_URL . '/welcome', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light dark"><title>Something went wrong · ATACJL</title><link rel="stylesheet" href="' . htmlspecialchars(APP_URL, ENT_QUOTES, 'UTF-8') . '/assets/css/error.css?v=1880"></head><body><main><span class="mark">A</span><h1>Something went wrong</h1><p>ATACJL could not complete this request. Your private data has not been shown on this page. Please try again; if the issue continues, contact the site administrator with the reference below.</p><small>Reference: ' . htmlspecialchars($reference, ENT_QUOTES, 'UTF-8') . '</small><br><a href="' . $home . '">Return to website</a></main></body></html>';
});
