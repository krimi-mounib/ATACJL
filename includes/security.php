<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

const ATACJL_SESSION_IDLE_TIMEOUT = 1800;       // 30 minutes
const ATACJL_SESSION_ABSOLUTE_TIMEOUT = 43200; // 12 hours

/** Pure timeout check so the session policy can be behaviour-tested. */
function atacjlSessionExpired(int $startedAt, int $lastActivityAt, int $now): bool
{
    $idleExpired = $lastActivityAt > 0 && ($now - $lastActivityAt) > ATACJL_SESSION_IDLE_TIMEOUT;
    $absoluteExpired = $startedAt > 0 && ($now - $startedAt) > ATACJL_SESSION_ABSOLUTE_TIMEOUT;
    return $idleExpired || $absoluteExpired;
}

function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.gc_maxlifetime', (string)ATACJL_SESSION_ABSOLUTE_TIMEOUT);

    session_name(envv('SESSION_NAME', 'atacjl_session'));
    $isHttps = strtolower((string)(parse_url(APP_URL, PHP_URL_SCHEME) ?? 'https')) === 'https';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    $now = time();
    $startedAt = (int)($_SESSION['_atacjl_started_at'] ?? 0);
    $lastActivityAt = (int)($_SESSION['_atacjl_last_activity_at'] ?? 0);
    if (atacjlSessionExpired($startedAt, $lastActivityAt, $now)) {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    $_SESSION['_atacjl_started_at'] ??= $now;
    $_SESSION['_atacjl_last_activity_at'] = $now;
}

function csrf(): string
{
    startSecureSession();
    if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="' . htmlspecialchars(csrf(), ENT_QUOTES, 'UTF-8') . '">';
}

function verifyCsrf(): void
{
    startSecureSession();
    $expected = (string)($_SESSION['csrf'] ?? '');
    $provided = (string)($_POST['csrf'] ?? '');
    if ($expected === '' || $provided === '' || !hash_equals($expected, $provided)) {
        http_response_code(419);
        exit('Invalid request token. Please reload the page and try again.');
    }
}

function e(?string $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirectLocation(string $path): string
{
    $path = trim($path);
    $parts = parse_url($path);
    if ($path === '' || $parts === false || isset($parts['scheme']) || isset($parts['host']) || isset($parts['user']) || isset($parts['pass']) || preg_match('/[\r\n\\\\]/', $path)) {
        $path = 'welcome';
        $parts = parse_url($path) ?: ['path' => 'welcome'];
    }

    $route = (string)($parts['path'] ?? '');
    $decodedRoute = rawurldecode($route);
    if ($route === '' || preg_match('#(^|/)\.\.(?:/|$)#', $decodedRoute)) {
        $route = 'welcome';
        $path = 'welcome';
        $parts = parse_url($path) ?: ['path' => 'welcome'];
    }

    $isAppRootRelative = str_starts_with($route, '/') || str_contains(trim($route, '/'), '/');
    if (!$isAppRootRelative) {
        $scriptPath = (string)(parse_url((string)($_SERVER['SCRIPT_NAME'] ?? ''), PHP_URL_PATH) ?: '');
        $appPath = rtrim((string)(parse_url(APP_URL, PHP_URL_PATH) ?: ''), '/');
        if ($appPath !== '' && ($scriptPath === $appPath || str_starts_with($scriptPath, $appPath . '/'))) {
            $scriptPath = substr($scriptPath, strlen($appPath));
        }
        $currentDir = trim(dirname($scriptPath), '/');
        $candidate = ($currentDir !== '' && $currentDir !== '.' ? $currentDir . '/' : '') . ltrim($route, '/');
        if (is_file(ROOT_PATH . '/' . $candidate)) $route = $candidate;
    }

    $route = ltrim($route, '/');
    if ($route === '') $route = 'welcome';
    $suffix = '';
    $originalPath = (string)($parts['path'] ?? '');
    if (str_starts_with($path, $originalPath)) $suffix = substr($path, strlen($originalPath));
    return rtrim(APP_URL, '/') . '/' . $route . $suffix;
}

function redirect(string $path): never
{
    header('Location: ' . redirectLocation($path), true, 303);
    exit;
}

function flash(string $type, string $message): void
{
    startSecureSession();
    $_SESSION['flash'][] = [$type, $message];
}

function flashes(): array
{
    startSecureSession();
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($items) ? $items : [];
}
