<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$checks = [];
$check = static function (string $label, bool $ok) use (&$checks): void {
    $checks[] = [$label, $ok];
    echo ($ok ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
};
$read = static function (string $path) use ($root): string {
    $file = $root . '/' . $path;
    return is_file($file) ? (string)file_get_contents($file) : '';
};
$onboarding = $read('includes/onboarding.php');
$schema = $read('includes/schema.php');
$routes = $read('.htaccess');
$register = $read('pages/register.php');
$resend = $read('pages/resend-verification.php');
$verify = $read('pages/verify-email.php');
$event = $read('pages/event-detail.php');
$memberships = $read('admin/memberships.php');
$users = $read('admin/users.php');
$profile = $read('member/profile.php');
$comments = implode("\n", array_map($read, ['pages/gallery.php','pages/article.php','pages/project-detail.php']));
$migration = $read('database/migrations/20261106_add_email_verification_tokens.sql');

$check('verification tokens are stored as SHA-256 hashes', str_contains($onboarding, "hash('sha256', " . '$secret' . ")"));
$check('verification links have a bounded 48-hour lifetime', str_contains($onboarding, 'INTERVAL 48 HOUR'));
$check('verification token lookup is locked inside a transaction', str_contains($verify, 'beginTransaction()') && str_contains($verify, 'FOR UPDATE'));
$check('verification token consumption is conditional and single-use', str_contains($verify, 'used_at IS NULL') && str_contains($verify, '$consume->rowCount() === 1'));
$check('registration sends a verification email', str_contains($register, 'sendVerificationEmail($newUser)'));
$check('resend page uses generic account-safe wording and rate limiting', str_contains($resend, 'Too many requests') && str_contains($resend, 'sendVerificationEmail($user)'));
$check('verification and resend routes are configured', str_contains($routes, 'verify-email/?$') && str_contains($routes, 'resend-verification/?$'));
$check('schema repair creates the verification token table', str_contains($schema, "email_verification_tokens"));
$check('standalone migration is additive and creates the token table', str_contains($migration, 'CREATE TABLE IF NOT EXISTS email_verification_tokens'));
$check('event RSVP sends a confirmation email', str_contains($event, 'sendRsvpConfirmation('));
$check('event RSVP cancellation is available to the registrant', str_contains($event, 'cancel_rsvp') && str_contains($event, 'DELETE FROM event_rsvps WHERE event_id=? AND user_id=?'));
$check('membership approval does not silently verify email', str_contains($memberships, 'is_active = 1, is_banned = 0 WHERE id = ?') && !str_contains($memberships, 'email_verified = 1'));
$check('membership list displays the applicant email-verification state', str_contains($memberships, 'email_verified') && str_contains($memberships, 'Email not verified'));
$check('admin email changes reset verification and send a fresh link', str_contains($users, '$fields[]=' . "'email_verified=0'") && str_contains($users, 'sendVerificationEmail('));
$check('admin user deletion cleans up verification and reset tokens', str_contains($users, "['email_verification_tokens','password_reset_tokens']"));
$check('members and admins can edit verified or unverified profile emails', str_contains($profile, "emailField('email')") && str_contains($profile, "That email address is already used by another account.") && str_contains($profile, "email_verified = 0") && str_contains($profile, 'sendVerificationEmail(') && !preg_match('/<input[^>]+id=\"profile-email\"[^>]+disabled/i', $profile));
$check('admin comment alerts are wired on project, news and gallery', str_contains($comments, 'notifyNewComment('));
$check('event comments trigger admin alerts', str_contains($event, "notifyNewComment(" . '$u' . ",'event'"));

$check('comment notification emails retain an anti-flood rate limit', str_contains($onboarding, "formRateLimitExceeded('comment_alert', 8, 60)") && str_contains($onboarding, "recordFormAttempt('comment_alert')"));
$failed = count(array_filter($checks, static fn(array $row): bool => !$row[1]));
echo count($checks) . ' onboarding checks, ' . $failed . ' failure(s).' . PHP_EOL;
exit($failed ? 1 : 0);
