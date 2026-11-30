<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';

$signedIn = currentUser();
if ($signedIn) {
    redirect(($signedIn['role'] ?? '') === 'admin' ? 'admin/index.php' : 'welcome');
}

$error = '';
$identifier = trim((string)($_POST['identifier'] ?? ''));

if (post()) {
    verifyCsrf();
    $identifier = function_exists('mb_strtolower')
        ? mb_strtolower($identifier, 'UTF-8')
        : strtolower($identifier);
    $password = (string)($_POST['password'] ?? '');

    if ($identifier === '' || $password === '') {
        $error = 'Enter your username/email and password.';
    } else {
        try {
            $delayMs = loginThrottleDelayMilliseconds($identifier);
            if ($delayMs > 0) usleep($delayMs * 1000);

            $statement = db()->prepare('SELECT * FROM users WHERE email=? OR username=? LIMIT 1');
            $statement->execute([$identifier, $identifier]);
            $user = $statement->fetch();
            $validCredentials = $user
                && password_verify($password, (string)$user['password_hash'])
                && (int)$user['is_active'] === 1
                && (int)$user['is_banned'] === 0;

            if (!$validCredentials) {
                recordFailedLoginAttempt($identifier);
                $error = 'Invalid username/email or password, or the account is unavailable.';
            } else {
                clearLoginAttempts($identifier);
                loginUser($user);
                if (dbHasColumn('users', 'last_login')) {
                    db()->prepare('UPDATE users SET last_login=NOW() WHERE id=?')->execute([(int)$user['id']]);
                }
                redirect(($user['role'] ?? '') === 'admin' ? 'admin/index.php' : 'welcome');
            }
        } catch (Throwable $exception) {
            error_log('ATACJL web sign-in failed: ' . $exception->getMessage());
            $error = 'Sign-in is temporarily unavailable. Please try again later.';
        }
    }
}

$pageTitle = 'Login';
$pageDescription = 'Sign in to your ATACJL account to comment, like and register for events.';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="form-shell auth-form-shell">
  <p class="eyebrow">Welcome back</p>
  <h1>Sign in</h1>
  <p class="copy">Use your username or email address. New accounts can comment and register for events after confirming their email.</p>
  <?php if ($error !== ''): ?>
    <div role="alert" aria-live="assertive" class="inline-flash error auth-form-error"><?=e($error)?></div>
  <?php endif; ?>
  <form method="post">
    <?=csrfField()?>
    <div class="field">
      <label for="login-identifier">Username or email</label>
      <input id="login-identifier" name="identifier" value="<?=e($identifier)?>" autocomplete="username" required aria-invalid="<?=$error !== '' ? 'true' : 'false'?>">
    </div>
    <div class="field">
      <label for="login-password">Password</label>
      <input id="login-password" type="password" name="password" autocomplete="current-password" required>
      <p class="help"><a href="<?=APP_URL?>/forgot-password">Forgot your password?</a></p>
    </div>
    <button type="submit" class="btn primary">Sign in</button>
  </form>
  <p>New here? <a class="auth-create-link" href="<?=APP_URL?>/create-account">Create an account</a></p>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
