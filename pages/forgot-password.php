<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
if (currentUser()) redirect('welcome');

$sent = false;
$error = '';
if (post()) {
    verifyCsrf();
    if (formHoneypotTriggered()) { $sent = true; }
    elseif (formRateLimitExceeded('pwreset', 5, 60)) {
        $error = 'Too many reset requests from this connection. Please wait a while and try again.';
    } else {
        recordFormAttempt('pwreset');
        $email = emailField('email');
        if ($email === '') {
            $error = 'Enter a valid email address.';
        } else {
            $sent = true; // The same answer is shown whether or not the address exists.
            try {
                $stmt = db()->prepare('SELECT id, full_name FROM users WHERE email = ? AND is_active = 1 AND is_banned = 0 LIMIT 1');
                $stmt->execute([$email]);
                $user = $stmt->fetch();
                if ($user) {
                    $link = createPasswordResetLink((int)$user['id']);
                    $name = trim((string)$user['full_name']);
                    sendMail($email, 'Reset your ATACJL password',
                        "Hello" . ($name !== '' ? ' ' . $name : '') . ",\n\n"
                        . "We received a request to reset the password of your ATACJL account.\n"
                        . "Open this link within 60 minutes to choose a new password:\n\n$link\n\n"
                        . "If you did not ask for this, you can ignore this email — your password stays the same.\n\n— ATACJL");
                }
            } catch (Throwable $exception) {
                error_log('ATACJL password reset request failed: ' . $exception->getMessage());
            }
        }
    }
}

$pageTitle = 'Forgot password';
$pageDescription = 'Reset your ATACJL password: enter your email and we will send you a secure link.';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="form-shell auth-form-shell">
  <p class="eyebrow">Account help</p>
  <h1>Forgot your password?</h1>
  <?php if ($sent): ?>
    <div role="status" aria-live="polite" class="inline-flash success">If an active account uses that email address, a reset link is on its way. It stays valid for 60 minutes. Check your spam folder too.</div>
    <p><a href="<?=APP_URL?>/sign-in">← Back to sign in</a></p>
  <?php else: ?>
    <p class="copy">Enter the email address of your account and we will send you a link to choose a new password.</p>
    <?php if ($error !== ''): ?><div role="alert" aria-live="assertive" class="inline-flash error"><?=e($error)?></div><?php endif; ?>
    <form method="post" data-disable-on-submit>
      <?=csrfField()?><?=formHoneypotField('forgot-website')?>
      <div class="field"><label for="forgot-email">Email address</label><input id="forgot-email" type="email" name="email" autocomplete="email" required></div>
      <button type="submit" class="btn primary">Send reset link</button>
    </form>
    <p><a href="<?=APP_URL?>/sign-in">← Back to sign in</a></p>
  <?php endif; ?>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
