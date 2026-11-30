<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
$user = requireLogin();
if ((int)$user['email_verified'] === 1 || $user['role'] === 'admin') {
    flash('success', 'Your email address is already confirmed.');
    redirect('member/index.php');
}

$sent = null;
if (post()) {
    verifyCsrf();
    if (!emailIsDeliverable((string)$user['email'])) {
        $sent = false;
    } elseif (formRateLimitExceeded('resendverify', 3, 60)) {
        flash('error', 'Too many requests. Please wait a while before asking for another link.');
        redirect('resend-verification');
    } else {
        recordFormAttempt('resendverify');
        $sent = sendVerificationEmail($user);
    }
}

$pageTitle = 'Confirm your email';
$pageDescription = 'Request a new email confirmation link for your ATACJL account.';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="form-shell auth-form-shell">
  <p class="eyebrow">Your account</p>
  <h1>Confirm your email</h1>
  <?php if (!emailIsDeliverable((string)$user['email'])): ?>
    <div role="alert" class="inline-flash error">The address on your account (<?=e((string)$user['email'])?>) is not a real inbox, so we cannot email you. Update it in <a href="<?=APP_URL?>/member/profile.php">your profile</a> first.</div>
  <?php elseif ($sent === true): ?>
    <div role="status" class="inline-flash success">We sent a confirmation link to <strong><?=e((string)$user['email'])?></strong>. It stays valid for 48 hours — check your spam folder too.</div>
  <?php elseif ($sent === false): ?>
    <div role="alert" class="inline-flash error">We could not send the email right now. Please try again later — an administrator can also verify your account.</div>
  <?php else: ?>
    <p class="copy">We will email a one-time link to <strong><?=e((string)$user['email'])?></strong>. Click it to unlock commenting, likes and event registration.</p>
  <?php endif; ?>
  <?php if (emailIsDeliverable((string)$user['email']) && $sent !== true): ?>
    <form method="post" data-disable-on-submit><?=csrfField()?><button type="submit" class="btn primary">Send the confirmation link</button></form>
  <?php endif; ?>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
