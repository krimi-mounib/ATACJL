<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
header('Referrer-Policy: no-referrer');   // the reset token lives in the URL
if (currentUser()) redirect('welcome');

/** Returns the token row when "id.secret" is valid, unused and not expired. */
function resetTokenRow(string $token): ?array
{
    if (!preg_match('/^(\d{1,10})\.([a-f0-9]{64})$/', $token, $m)) return null;
    $stmt = db()->prepare('SELECT t.id, t.user_id, t.token_hash FROM password_reset_tokens t
                           JOIN users u ON u.id = t.user_id AND u.is_active = 1 AND u.is_banned = 0
                           WHERE t.id = ? AND t.used_at IS NULL AND t.expires_at > NOW()');
    $stmt->execute([(int)$m[1]]);
    $row = $stmt->fetch();
    return ($row && hash_equals((string)$row['token_hash'], hash('sha256', $m[2]))) ? $row : null;
}

$token = (string)($_POST['token'] ?? $_GET['token'] ?? '');
$row = null;
$error = '';
try { $row = resetTokenRow($token); } catch (Throwable $exception) { error_log('ATACJL reset lookup failed: ' . $exception->getMessage()); }

if ($row && post()) {
    verifyCsrf();
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['password_confirm'] ?? '');
    if (formRateLimitExceeded('pwresetuse', 10, 60)) {
        $error = 'Too many attempts. Please wait a while and try again.';
    } elseif (!validPassword($password)) {
        $error = 'Use at least 8 characters, including a letter and a number.';
    } elseif ($password !== $confirm) {
        $error = 'The two passwords do not match.';
    } else {
        recordFormAttempt('pwresetuse');
        try {
            $pdo = db();
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), (int)$row['user_id']]);
            $pdo->prepare('UPDATE password_reset_tokens SET used_at = NOW() WHERE id = ?')->execute([(int)$row['id']]);
            $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id = ? AND id <> ?')->execute([(int)$row['user_id'], (int)$row['id']]);
            $pdo->commit();
            flash('success', 'Password updated. You can now sign in with your new password.');
            redirect('sign-in');
        } catch (Throwable $exception) {
            if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
            error_log('ATACJL password reset failed: ' . $exception->getMessage());
            $error = 'The password could not be updated. Please try again.';
        }
    }
}

$pageTitle = 'Choose a new password';
$pageDescription = 'Choose a new password for your ATACJL account.';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="form-shell auth-form-shell">
  <p class="eyebrow">Account help</p>
  <?php if (!$row): ?>
    <h1>This link is no longer valid</h1>
    <p class="copy">Reset links work once and expire after 60 minutes. Request a new one and try again.</p>
    <p><a class="btn primary" href="<?=APP_URL?>/forgot-password">Request a new link</a></p>
  <?php else: ?>
    <h1>Choose a new password</h1>
    <?php if ($error !== ''): ?><div role="alert" aria-live="assertive" class="inline-flash error"><?=e($error)?></div><?php endif; ?>
    <form method="post" data-disable-on-submit>
      <?=csrfField()?><input type="hidden" name="token" value="<?=e($token)?>">
      <div class="field"><label for="reset-password">New password</label><input id="reset-password" type="password" name="password" minlength="8" autocomplete="new-password" data-pw-rules required></div>
      <div class="field"><label for="reset-password-confirm">Confirm new password</label><input id="reset-password-confirm" type="password" name="password_confirm" minlength="8" autocomplete="new-password" required></div>
      <button type="submit" class="btn primary">Save new password</button>
    </form>
  <?php endif; ?>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
