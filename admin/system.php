<?php
declare(strict_types=1);
require_once __DIR__ . '/_common.php';

$repairLog = [];
$mailResult = null;
if (post()) {
    verifyCsrf();
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'repair') {
        $repairLog = schemaRepair(db());
        schemaForgetCache();
        adminAudit('schema_repair', 'system', null, ['changes' => count($repairLog)]);
        flash($repairLog ? 'success' : 'success', $repairLog ? 'Database repair finished. See the details below.' : 'Nothing to repair — the database already matches.');
    } elseif ($action === 'test_mail') {
        $to = trim((string)($_POST['test_to'] ?? '')) ?: (string)($admin['email'] ?? '');
        $mailTarget = $to;
        $mailResult = filter_var($to, FILTER_VALIDATE_EMAIL) && sendMail($to, 'ATACJL test email', "This is a test email from the ATACJL system page.\nIf you can read it, password-reset and notification emails will work.");
    } elseif ($action === 'send_verifications') {
        $pending = db()->query("SELECT id, full_name, email, email_verified FROM users WHERE email_verified = 0 AND is_active = 1 AND is_banned = 0 AND role <> 'admin' ORDER BY id LIMIT 60")->fetchAll();
        $sentCount = 0; $skipped = 0; $failed = 0; $streak = 0;
        foreach ($pending as $pu) {
            if (!emailIsDeliverable((string)$pu['email'])) { $skipped++; continue; }
            if ($sentCount + $failed >= 25 || $streak >= 2) break;      // stay within PHP's time limit; stop if mail is clearly down
            if (sendVerificationEmail($pu)) { $sentCount++; $streak = 0; } else { $failed++; $streak++; }
        }
        $onboardResult = ['sent' => $sentCount, 'skipped' => $skipped, 'failed' => $failed, 'stopped' => $streak >= 2];
        adminAudit('send_verifications', 'users', null, $onboardResult);
    } elseif ($action === 'make_thumbnails') {
        $todo = db()->query("SELECT id FROM gallery_items WHERE (thumb_path IS NULL OR thumb_path = '') ORDER BY id DESC LIMIT 3")->fetchAll(PDO::FETCH_COLUMN);
        $ok = 0; $errors = [];
        foreach ($todo as $gid) { [$done, $why] = generateThumbnailFor((int)$gid); if ($done) $ok++; else $errors[] = "#$gid: $why"; }
        $thumbResult = ['ok' => $ok, 'errors' => $errors];
        adminAudit('make_thumbnails', 'gallery_item', null, ['ok' => $ok, 'failed' => count($errors)]);
    } elseif ($action === 'recovery_link') {
        $who = trim((string)($_POST['identifier'] ?? ''));
        $stmt = db()->prepare('SELECT id, full_name, email FROM users WHERE (email = ? OR username = ?) AND is_active = 1 AND is_banned = 0 LIMIT 1');
        $stmt->execute([$who, $who]);
        $target = $stmt->fetch();
        if ($target) {
            $recoveryLink = createPasswordResetLink((int)$target['id']);
            $recoveryName = (string)$target['full_name'];
            adminAudit('recovery_link', 'user', (int)$target['id']);
        } else {
            $recoveryError = 'No active account matches that username or email.';
        }
    }
}
$onboardResult = $onboardResult ?? null;
$thumbResult = $thumbResult ?? null;
$thumbsMissing = contentToolsReady() ? (int)adminSafeScalar("SELECT COUNT(*) FROM gallery_items WHERE thumb_path IS NULL OR thumb_path = ''", [], 'thumbnail count') : 0;
$unverified = adminSafeRows("SELECT id, email FROM users WHERE email_verified = 0 AND is_active = 1 AND is_banned = 0 AND role <> 'admin'", [], 'unverified users');
$unverifiedOk = count(array_filter($unverified, static fn(array $r): bool => emailIsDeliverable((string)$r['email'])));
$mailTarget = $mailTarget ?? '';
$recoveryLink = $recoveryLink ?? ''; $recoveryName = $recoveryName ?? ''; $recoveryError = $recoveryError ?? '';
$lastMail = mailLastStatus();
$adminEmailOk = (bool)filter_var((string)($admin['email'] ?? ''), FILTER_VALIDATE_EMAIL) && !preg_match('/@(localhost|example\.|.*\.local$)/i', (string)($admin['email'] ?? ''));

if (!$repairLog) schemaSyncContentFlag(db());
$schema = schemaStatus(db());
$missing = count(array_filter($schema, static fn(array $i): bool => !$i['ok']));
$bytes = static function (string $v): int {
    $v = trim($v); if ($v === '') return 0;
    $n = (int)$v; return match (strtolower(substr($v, -1))) { 'g' => $n * 1073741824, 'm' => $n * 1048576, 'k' => $n * 1024, default => $n };
};
$fmt = static fn(int $b): string => $b >= 1048576 ? round($b / 1048576, 1) . ' MB' : round($b / 1024) . ' KB';
$uploadMax = $bytes((string)ini_get('upload_max_filesize'));
$postMax = $bytes((string)ini_get('post_max_size'));
$checks = [
    ['ATACJL version', 'V' . APP_VERSION, true, ''],
    ['PHP version', PHP_VERSION, version_compare(PHP_VERSION, '8.0.0', '>='), 'PHP 8.0 or newer is recommended.'],
    ['Extensions', implode(', ', array_map(static fn(string $x): string => $x . (extension_loaded($x) ? ' ✓' : ' ✗'), ['pdo_mysql', 'mbstring', 'curl', 'fileinfo', 'openssl'])),
        !array_diff(['pdo_mysql', 'mbstring', 'curl', 'fileinfo', 'openssl'], get_loaded_extensions()), 'All five are needed (curl + fileinfo for image uploads, openssl for SMTP).'],
    ['Image storage (ImgBB)', envv('IMGBB_API_KEY') !== '' ? 'API key is set' : 'IMGBB_API_KEY is missing in .env', envv('IMGBB_API_KEY') !== '', 'Gallery and content uploads cannot work without it.'],
    ['Upload size limit', $fmt($uploadMax) . ' per file / ' . $fmt($postMax) . ' per request', $uploadMax >= 8 * 1048576, 'The site accepts up to 8 MB per image; raise upload_max_filesize if this is lower.'],
    ['Email delivery', mailTransport() === 'smtp' ? 'SMTP via ' . envv('MAIL_HOST') . ':' . envv('MAIL_PORT', '587') : 'PHP mail() — many free hosts block it', mailTransport() === 'smtp', 'Set MAIL_HOST, MAIL_USERNAME and MAIL_PASSWORD in .env for reliable password-reset emails.'],
    ['Admin notifications', filter_var(envv('ADMIN_NOTIFY_EMAIL'), FILTER_VALIDATE_EMAIL) ? envv('ADMIN_NOTIFY_EMAIL') : 'ADMIN_NOTIFY_EMAIL not set', (bool)filter_var(envv('ADMIN_NOTIFY_EMAIL'), FILTER_VALIDATE_EMAIL), 'Where new contact, membership and volunteer messages are announced.'],
    ['HTTPS', str_starts_with(APP_URL, 'https://') ? 'APP_URL uses HTTPS' : 'APP_URL is not HTTPS', str_starts_with(APP_URL, 'https://'), 'Use https:// in APP_URL for secure cookies.'],
    ['Environment', envv('APP_ENV', 'production'), envv('APP_ENV', 'production') === 'production', 'APP_ENV should be “production” on the live site.'],
];

$pageTitle = 'System health';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="section"><div class="container">
  <div class="section-head"><div><p class="eyebrow">OPERATIONS</p><h1 class="section-title">System health</h1>
    <p class="copy">A quick check of the database, email and uploads. Repairs only <strong>add</strong> what is missing — nothing is deleted or changed.</p></div></div>

  <div class="gm-panel backup-panel">
    <h2>Database backup</h2>
    <p class="copy">Download a complete SQL backup of your ATACJL database before making changes. The file is streamed directly to your browser and is not stored on the web server.</p>
    <form method="post" action="<?=APP_URL?>/admin/backup.php" class="backup-download-form"><?=csrfField()?>
      <button type="submit" class="btn primary">Download database backup (.sql)</button>
    </form>
  </div>

  <div class="gm-panel atacjl-style-5" >
    <h2 class="atacjl-style-6" >Database <?=$missing ? '<span class="tag status-tag-bad">' . $missing . ' to fix</span>' : '<span class="tag">All good</span>'?></h2>
    <div class="table-wrap"><table><thead><tr><th>Check</th><th>Item</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($schema as $i): ?><tr><td><?=e($i['label'])?></td><td><code><?=e($i['detail'])?></code></td><td><?=$i['ok'] ? '<strong class="status-ok">✓ OK</strong>' : '<strong class="status-bad">✗ Missing</strong>'?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php if ($repairLog): ?><ul class="atacjl-style-7" ><?php foreach ($repairLog as $l): ?><li class="<?=$l['ok'] ? 'status-ok' : 'status-bad'?>"><?=e($l['text'])?></li><?php endforeach; ?></ul><?php endif; ?>
    <?php if ($missing): ?>
      <form method="post" class="atacjl-style-8" ><?=csrfField()?><input type="hidden" name="action" value="repair"><button type="submit" data-confirm="Add the missing tables and columns now? Existing data is not changed." class="btn primary">Repair database</button></form>
      <p class="help">Tip: download a database backup from your hosting panel first — it is good practice before any change.</p>
    <?php endif; ?>
  </div>

  <div class="gm-panel atacjl-style-9" >
    <h2 class="atacjl-style-10" >Server &amp; services</h2>
    <div class="table-wrap"><table><thead><tr><th>Check</th><th>Current value</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($checks as [$name, $value, $ok, $hint]): ?>
      <tr><td><strong><?=e($name)?></strong></td><td><?=e((string)$value)?><?php if (!$ok): ?><br><small><?=e($hint)?></small><?php endif; ?></td><td><?=$ok ? '<strong class="status-ok">✓ OK</strong>' : '<strong class="status-warn">⚠ Review</strong>'?></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <?php if (!$adminEmailOk): ?><div role="alert" class="inline-flash error atacjl-style-11" ><strong>Your own account email (<?=e((string)($admin['email'] ?? ''))?>) is not a real inbox.</strong> Emails to it can never arrive. Change it in <a href="<?=APP_URL?>/member/profile.php" class="system-profile-link">your profile</a> or the Users page, or type a real address below.</div><?php endif; ?>
    <form method="post" class="atacjl-style-12" ><?=csrfField()?><input type="hidden" name="action" value="test_mail">
      <div class="field atacjl-style-13" ><label for="test-to">Send a test email to</label><input id="test-to" type="email" name="test_to" value="<?=e($adminEmailOk ? (string)$admin['email'] : '')?>" placeholder="you@gmail.com" required></div>
      <button type="submit" class="btn">Send test email</button>
      <?php if ($mailResult === true): ?><p class="help status-ok">✓ Accepted for delivery to <?=e($mailTarget)?> — check the inbox and the spam folder.</p>
      <?php elseif ($mailResult === false): ?><p class="help status-bad">✗ Could not send<?=filter_var($mailTarget, FILTER_VALIDATE_EMAIL) ? '' : ' (that is not a valid email address)'?>.</p><?php endif; ?></form>
    <?php if ($lastMail): ?><p class="help atacjl-style-14" ><strong>Last email attempt</strong> (<?=e((string)$lastMail['time'])?>): <?=$lastMail['ok'] ? '<span class="status-ok">✓ ' : '<span class="status-bad">✗ '?><?=e((string)$lastMail['detail'])?></span>
      <?php if (!$lastMail['ok']): ?><br><strong>What to do:</strong> <?=e(mailHint((string)$lastMail['detail']))?><?php endif; ?></p><?php endif; ?>
  </div>

  <?php if (contentToolsReady()): ?>
  <div class="gm-panel atacjl-style-15" >
    <h2 class="atacjl-style-16" >Gallery thumbnails</h2>
    <p class="copy">Small copies make the gallery load much faster on phones. New uploads get one automatically. <strong><?=$thumbsMissing?></strong> existing photo(s) do not have one yet. Originals and their links are never changed.</p>
    <?php if ($thumbResult): ?><p class="help <?=$thumbResult['errors'] ? 'status-bad' : 'status-ok'?>"><?=$thumbResult['errors'] ? '⚠' : '✓'?> Created <?=$thumbResult['ok']?> thumbnail(s)<?=$thumbResult['errors'] ? '. Problems: ' . e(implode(' · ', $thumbResult['errors'])) : '.'?></p><?php endif; ?>
    <?php if ($thumbsMissing): ?><form method="post"><?=csrfField()?><input type="hidden" name="action" value="make_thumbnails"><button type="submit" class="btn">Create thumbnails (3 at a time)</button><span class="help"> Press again until the number reaches 0.</span></form><?php endif; ?>
  </div>
  <?php endif; ?>

  <div class="gm-panel atacjl-style-17" >
    <h2 class="atacjl-style-18" >Onboarding — members waiting for email confirmation</h2>
    <p class="copy"><strong><?=count($unverified)?></strong> active account(s) have not confirmed their email; <strong><?=$unverifiedOk?></strong> have a real, deliverable address. New sign-ups now receive a confirmation link automatically — this sends one to the people who registered before.</p>
    <?php if ($onboardResult): ?><p class="help <?=$onboardResult['failed'] ? 'status-bad' : 'status-ok'?>"><?=$onboardResult['failed'] ? '⚠' : '✓'?> Sent <?=$onboardResult['sent']?> email(s)<?=$onboardResult['skipped'] ? ', skipped ' . $onboardResult['skipped'] . ' with no real inbox' : ''?><?=$onboardResult['failed'] ? ', ' . $onboardResult['failed'] . ' failed' : ''?>.<?=$onboardResult['stopped'] ? ' Stopped early because email looks unavailable — see “Last email attempt” above.' : ''?></p><?php endif; ?>
    <?php if ($unverifiedOk): ?><form method="post"><?=csrfField()?><input type="hidden" name="action" value="send_verifications"><button class="btn" type="submit" data-confirm="Send confirmation emails to <?=$unverifiedOk?> member(s) now?">Send confirmation emails</button></form><?php endif; ?>
  </div>

  <div class="gm-panel atacjl-style-19" >
    <h2 class="atacjl-style-20" >Account recovery link (no email needed)</h2>
    <p class="copy">If email is not working yet, create a one-time password-reset link for a member and send it to them yourself (WhatsApp, Messenger…). It works once and expires in 60 minutes.</p>
    <form method="post"><?=csrfField()?><input type="hidden" name="action" value="recovery_link">
      <div class="field atacjl-style-21" ><label for="rec-id">Username or email of the account</label><input id="rec-id" name="identifier" required autocomplete="off"></div>
      <button type="submit" class="btn">Create recovery link</button></form>
    <?php if ($recoveryError !== ''): ?><p class="help status-bad"><?=e($recoveryError)?></p><?php endif; ?>
    <?php if ($recoveryLink !== ''): ?><div role="status" class="inline-flash success atacjl-style-22" ><strong>Link for <?=e($recoveryName)?> (shown only now):</strong><br><input type="text" readonly value="<?=e($recoveryLink)?>" data-select-all class="system-recovery-input"></div><?php endif; ?>
  </div>
</div></section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
