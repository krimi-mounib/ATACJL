<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
if (currentUser()) redirect('welcome');
$error = '';
if (post()) {
    verifyCsrf();
    if (formHoneypotTriggered()) {
        flash('success', 'Account request received. An administrator will review new accounts.');
        redirect('sign-in');
    }
    if (formRateLimitExceeded('register', 3, 60)) {
        $error = 'Too many account attempts from this connection. Please try again later.';
    } else {
        recordFormAttempt('register');
        $name = clean('full_name', 150);
        $email = emailField('email');
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['password_confirm'] ?? '');
        $username = strtolower(trim((string)($_POST['username'] ?? '')));
        if (mb_strlen($name) < 2 || !$email || !preg_match('/^[a-z0-9._-]{3,80}$/', $username) || !validPassword($password) || $password !== $confirm) {
            $error = 'Use a valid name, username (3–80 letters/numbers), matching passwords, and a password of at least 8 characters containing a letter and a number.';
        } elseif (!($emailCheck = emailCheck($email))['ok']) {
            $error = $emailCheck['message'];
        } else {
            try {
                $statement = db()->prepare('INSERT INTO users(username,full_name,email,password_hash,role,email_verified) VALUES(?,?,?,?,\'user\',0)');
                $statement->execute([$username, $name, $email, password_hash($password, PASSWORD_DEFAULT)]);
                $newUser = ['id' => (int)db()->lastInsertId(), 'full_name' => $name, 'email' => $email, 'email_verified' => 0];
                $mailed = sendVerificationEmail($newUser);
                notifyNewAccount($name, $username, $email);
                flash('success', $mailed
                    ? 'Account created! We sent a confirmation link to ' . $email . ' — click it to unlock commenting, likes and event registration. Check your spam folder if it does not arrive.'
                    : 'Account created. You can sign in now. An administrator will verify your email before you can interact with content.');
                redirect('sign-in');
            } catch (PDOException $exception) {
                error_log('ATACJL registration failed: ' . $exception->getMessage());
                $error = $exception->getCode() === '23000'
                    ? 'That username or email address is already registered.'
                    : 'Registration is temporarily unavailable. Please try again later.';
            }
        }
    }
}
$pageTitle = 'Create account';
$pageDescription = 'Create an ATACJL account to join the conversation and register for events in Hammam Sousse.';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="form-shell"><p class="eyebrow">Join the community</p><h1>Create your account</h1>
<?php if ($error): ?><div role="alert" aria-live="assertive" class="inline-flash error"><?=e($error)?></div><?php endif; ?>
<form method="post" data-disable-on-submit><?=csrfField()?><?=formHoneypotField('register-website')?>
 <div class="field"><label for="register-name">Full name</label><input id="register-name" name="full_name" maxlength="150" autocomplete="name" required></div>
 <div class="field"><label for="register-username">Username</label><input id="register-username" name="username" pattern="[A-Za-z0-9._-]{3,80}" maxlength="80" autocomplete="username" required></div>
 <div class="field"><label for="register-email">Email</label><input id="register-email" type="email" name="email" autocomplete="email" required></div>
 <div class="field"><label for="register-password">Password</label><input id="register-password" type="password" name="password" minlength="8" autocomplete="new-password" data-pw-rules required></div>
 <div class="field"><label for="register-password-confirm">Confirm password</label><input id="register-password-confirm" type="password" name="password_confirm" minlength="8" autocomplete="new-password" required></div>
 <p class="help">By creating an account you agree to our <a href="<?=APP_URL?>/terms">Terms</a> and acknowledge our <a href="<?=APP_URL?>/privacy">Privacy Policy</a>.</p>
 <button type="submit" class="btn primary">Create account</button>
</form></div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
