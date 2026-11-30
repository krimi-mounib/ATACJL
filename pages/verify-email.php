<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
header('Referrer-Policy: no-referrer');   // the token lives in the URL

$token = (string)($_GET['token'] ?? '');
$done = false;
if (preg_match('/^(\\d{1,10})\\.([a-f0-9]{64})$/', $token, $m)) {
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT t.id, t.user_id, t.token_hash
                               FROM email_verification_tokens t
                               JOIN users u ON u.id = t.user_id AND u.is_active = 1 AND u.is_banned = 0
                               WHERE t.id = ? AND t.used_at IS NULL AND t.expires_at > NOW()
                               FOR UPDATE');
        $stmt->execute([(int)$m[1]]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row && hash_equals((string)$row['token_hash'], hash('sha256', $m[2]))) {
            $pdo->prepare('UPDATE users SET email_verified = 1 WHERE id = ?')->execute([(int)$row['user_id']]);
            $consume = $pdo->prepare('UPDATE email_verification_tokens SET used_at = NOW() WHERE id = ? AND used_at IS NULL AND expires_at > NOW()');
            $consume->execute([(int)$row['id']]);
            if ($consume->rowCount() === 1) {
                $pdo->prepare('DELETE FROM email_verification_tokens WHERE user_id = ? AND id <> ?')->execute([(int)$row['user_id'], (int)$row['id']]);
                $pdo->commit();
                $done = true;
                adminAudit('email_verified', 'user', (int)$row['user_id']);
            } else {
                $pdo->rollBack();
            }
        } else {
            $pdo->rollBack();
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('ATACJL verify failed: ' . $e->getMessage());
    }
}

$pageTitle = 'Confirm your email';
$pageDescription = 'Confirm your email address to unlock comments, likes and event registration at ATACJL.';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="form-shell auth-form-shell">
  <p class="eyebrow">Your account</p>
  <?php if ($done): ?>
    <h1>Email confirmed ✓</h1>
    <p class="copy">Thank you! You can now comment, like and register for events.</p>
    <p><a class="btn primary" href="<?=APP_URL?>/<?=currentUser() ? 'member/index.php' : 'sign-in'?>"><?=currentUser() ? 'Go to my dashboard' : 'Sign in'?></a></p>
  <?php else: ?>
    <h1>This link is no longer valid</h1>
    <p class="copy">Confirmation links work once and expire after 48 hours. Sign in and request a new one.</p>
    <p><a class="btn primary" href="<?=APP_URL?>/resend-verification">Send me a new link</a></p>
  <?php endif; ?>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
