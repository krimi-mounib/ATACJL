<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/login-throttle.php';

startSecureSession();

function currentUser(): ?array
{
    static $user = 'unset';
    if ($user !== 'unset') {
        return $user;
    }

    $id = $_SESSION['user_id'] ?? null;
    if (!$id) {
        return $user = null;
    }

    $statement = db()->prepare(
        'SELECT * FROM users WHERE id = ? AND is_active = 1 AND is_banned = 0'
    );
    $statement->execute([$id]);

    return $user = ($statement->fetch() ?: null);
}

function loginUser(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['_atacjl_started_at'] = time();
    $_SESSION['_atacjl_last_activity_at'] = time();
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function logoutUser(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }

    session_destroy();
}

function requireLogin(): array
{
    $user = currentUser();
    if (!$user) {
        flash('error', 'Please log in to continue.');
        redirect('sign-in');
    }

    return $user;
}

function userHasRole(?array $user, string ...$roles): bool
{
    return $user !== null
        && isset($user['role'])
        && in_array((string)$user['role'], $roles, true);
}

function requireRole(string ...$roles): array
{
    $user = requireLogin();
    if (!userHasRole($user, ...$roles)) {
        http_response_code(403);
        exit('Forbidden: you do not have permission to access this area.');
    }

    return $user;
}

function requireVerifiedUser(): array
{
    $user = requireLogin();
    if (!(int)$user['email_verified'] && $user['role'] !== 'admin') {
        flash('error', 'Your account is waiting for admin email verification.');
        redirect('member/profile.php');
    }

    return $user;
}
