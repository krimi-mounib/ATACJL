<?php
declare(strict_types=1);

require_once __DIR__ . '/emailcheck.php';

/**
 * Onboarding & transactional emails: email verification, membership decisions,
 * event registration confirmation, admin alerts.
 * Every function is failure-tolerant: a mail problem must never block a visitor.
 */

/** A real, deliverable address (not @localhost, @example.*, *.test, *.local …). */
function emailIsDeliverable(string $email): bool
{
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return false;
    return !preg_match('/@(localhost|example\.[a-z]+|.+\.(test|local|invalid|localhost))$/i', $email);
}

function mailSignature(): string
{
    return "\n\n— The ATACJL team\n" . APP_URL . "\n";
}
function firstName(array $user): string
{
    $n = trim((string)($user['full_name'] ?? ''));
    return $n !== '' ? explode(' ', $n)[0] : 'there';
}

/** Single-use verification link, valid 48 hours. Older unused links for the user are removed. */
function createEmailVerificationLink(int $userId): string
{
    $secret = bin2hex(random_bytes(32));
    db()->prepare('DELETE FROM email_verification_tokens WHERE user_id = ? OR expires_at < NOW()')->execute([$userId]);
    db()->prepare('INSERT INTO email_verification_tokens(user_id, token_hash, expires_at) VALUES(?, ?, DATE_ADD(NOW(), INTERVAL 48 HOUR))')
        ->execute([$userId, hash('sha256', $secret)]);
    return APP_URL . '/verify-email?token=' . (int)db()->lastInsertId() . '.' . $secret;
}

function sendVerificationEmail(array $user): bool
{
    try {
        $email = (string)($user['email'] ?? '');
        if (!emailIsDeliverable($email) || (int)($user['email_verified'] ?? 0) === 1) return false;
        $link = createEmailVerificationLink((int)$user['id']);
        return sendMail($email, 'Confirm your email for ATACJL',
            'Hello ' . firstName($user) . ",\n\nWelcome to ATACJL! Please confirm your email address so you can comment, like and register for events:\n\n$link\n\n"
            . "The link works for 48 hours. If you did not create an account, you can ignore this message." . mailSignature());
    } catch (Throwable $e) {
        error_log('ATACJL verification email failed: ' . $e->getMessage());
        return false;
    }
}

/** Tell a member the result of their application (and any note the admin left). */
function sendMemberDecisionEmail(int $userId, string $status, string $note = ''): void
{
    try {
        $s = db()->prepare('SELECT id, full_name, email FROM users WHERE id = ?');
        $s->execute([$userId]);
        $u = $s->fetch();
        if (!$u || !emailIsDeliverable((string)$u['email'])) return;
        if ($status === 'approved') {
            $subject = 'Your ATACJL membership is approved';
            $body = 'Hello ' . firstName($u) . ",\n\nGood news — your membership application has been approved. You can now use the member area, comment, like and register for events:\n\n" . APP_URL . "/sign-in";
        } else {
            $subject = 'About your ATACJL membership application';
            $body = 'Hello ' . firstName($u) . ",\n\nThank you for your interest in ATACJL. We are not able to approve your membership application at this time. You are welcome to follow our activities and apply again later.";
        }
        if (trim($note) !== '') $body .= "\n\nMessage from the team:\n" . trim($note);
        sendMail((string)$u['email'], $subject, $body . mailSignature());
    } catch (Throwable $e) {
        error_log('ATACJL decision email failed: ' . $e->getMessage());
    }
}

/** "Your account is verified" — used when an administrator verifies someone by hand. */
function sendAccountVerifiedEmail(int $userId): void
{
    try {
        $s = db()->prepare('SELECT id, full_name, email FROM users WHERE id = ?');
        $s->execute([$userId]);
        $u = $s->fetch();
        if (!$u || !emailIsDeliverable((string)$u['email'])) return;
        sendMail((string)$u['email'], 'Your ATACJL account is verified',
            'Hello ' . firstName($u) . ",\n\nYour account has been verified. You can now comment, like and register for events:\n\n" . APP_URL . "/sign-in" . mailSignature());
    } catch (Throwable $e) { error_log('ATACJL verified email failed: ' . $e->getMessage()); }
}

/** Confirmation after registering for an event, with a calendar link. */
function sendRsvpConfirmation(int $eventId, array $user): void
{
    try {
        if (!emailIsDeliverable((string)($user['email'] ?? ''))) return;
        $s = db()->prepare('SELECT id, title_en, event_date, event_time, location FROM events WHERE id = ?');
        $s->execute([$eventId]);
        $ev = $s->fetch();
        if (!$ev) return;
        $when = date('l, j F Y', strtotime((string)$ev['event_date'])) . (trim((string)$ev['event_time']) !== '' ? ' at ' . substr((string)$ev['event_time'], 0, 5) : '');
        sendMail((string)$user['email'], 'You are registered: ' . $ev['title_en'],
            'Hello ' . firstName($user) . ",\n\nYour place is confirmed.\n\nEvent: " . $ev['title_en'] . "\nWhen: $when\nWhere: " . $ev['location']
            . "\n\nAdd it to your calendar: " . APP_URL . '/event.ics?id=' . (int)$ev['id']
            . "\nEvent page (you can cancel there): " . APP_URL . '/event?id=' . (int)$ev['id'] . mailSignature());
    } catch (Throwable $e) { error_log('ATACJL RSVP email failed: ' . $e->getMessage()); }
}

/** Admin alerts. */
function notifyNewComment(array $user, string $type, int $contentId, string $body): void
{
    // Keep comment notifications bounded so a verified account cannot flood the admin inbox.
    if (formRateLimitExceeded('comment_alert', 8, 60)) return;
    recordFormAttempt('comment_alert');
    $where = match ($type) { 'news' => '/story?id=', 'project' => '/project?id=', 'event' => '/event?id=', default => '/photo-gallery#' };
    notifyAdmin('New comment on ' . $type, ($user['full_name'] ?? 'A member') . " wrote:\n\n" . mb_strimwidth($body, 0, 600, '…', 'UTF-8')
        . "\n\nView: " . APP_URL . $where . $contentId . "\nModerate: " . APP_URL . '/admin/comments.php');
}
function notifyNewAccount(string $name, string $username, string $email): void
{
    notifyAdmin('New account: ' . $username, "$name ($username) <$email> has just registered.\n\nUsers: " . APP_URL . '/admin/users.php');
}

/** Yellow notice shown to signed-in members who have not confirmed their email yet. */
function unverifiedNotice(array $user): string
{
    if ((int)($user['email_verified'] ?? 1) === 1 || ($user['role'] ?? '') === 'admin') return '';
    $deliverable = emailIsDeliverable((string)$user['email']);
    return '<div role="status" class="inline-flash notice"><strong>Please confirm your email address.</strong> '
        . ($deliverable
            ? 'Until then you can browse, but not comment, like or register for events. <a href="' . e(APP_URL) . '/resend-verification">Send me the confirmation link</a>.'
            : 'The address on your account (' . e((string)$user['email']) . ') is not a real inbox. Update it in <a href="' . e(APP_URL) . '/member/profile.php">your profile</a>, then request a link.')
        . '</div>';
}
