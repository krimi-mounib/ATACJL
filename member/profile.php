<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/functions.php';

$u = requireRole('user', 'member', 'admin');
$error = '';
$emailInput = (string)$u['email'];
$hasOccupation = dbHasColumn('users', 'occupation');

if (post()) {
    verifyCsrf();
    $action = (string)($_POST['action'] ?? 'profile');
    try {
        if ($action === 'profile') {
            $name = clean('full_name', 150);
            $emailInput = trim((string)($_POST['email'] ?? ''));
            $email = emailField('email');
            if (!$email || mb_strlen($email, 'UTF-8') > 150) {
                throw new RuntimeException('Please enter a valid email address (maximum 150 characters).');
            }
            $emailChanged = strcasecmp($email, (string)$u['email']) !== 0;
            if ($emailChanged) {
                $duplicate = db()->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
                $duplicate->execute([$email, (int)$u['id']]);
                if ($duplicate->fetchColumn()) {
                    throw new RuntimeException('That email address is already used by another account.');
                }
                $emailCheck = emailCheck($email);
                if (!$emailCheck['ok']) throw new RuntimeException($emailCheck['message']);
            }
            $phone = clean('phone', 40);
            $bio = clean('bio', 3000);
            $occupation = clean('occupation', 150);
            if (mb_strlen($name, 'UTF-8') < 2) throw new RuntimeException('Please enter a valid name.');

            $photo = safeFileUpload('profile_photo');
            $fields = ['full_name = ?', 'email = ?', 'phone = ?', 'bio = ?'];
            $values = [$name, $email, $phone, $bio];
            if ($emailChanged) $fields[] = 'email_verified = 0';
            if ($hasOccupation) {
                $fields[] = 'occupation = ?';
                $values[] = $occupation;
            }
            if ($photo !== null) {
                $fields[] = 'profile_photo = ?';
                $values[] = $photo;
            }
            $values[] = (int)$u['id'];
            db()->beginTransaction();
            try {
                db()->prepare('UPDATE users SET '.implode(', ', $fields).' WHERE id = ?')->execute($values);
                if ($emailChanged && schemaTableExists(db(), 'email_verification_tokens')) {
                    db()->prepare('DELETE FROM email_verification_tokens WHERE user_id = ?')->execute([(int)$u['id']]);
                }
                db()->commit();
            } catch (Throwable $saveError) {
                if (db()->inTransaction()) db()->rollBack();
                throw $saveError;
            }
            if ($emailChanged) {
                $sent = sendVerificationEmail(['id'=>(int)$u['id'],'full_name'=>$name,'email'=>$email,'email_verified'=>0]);
                flash($sent ? 'success' : 'info', $sent
                    ? 'Your profile has been updated. A verification link was sent to your new email address.'
                    : 'Your profile has been updated and your new email is awaiting verification. Email delivery is unavailable; ask an administrator to check System health or resend the link.');
            } else {
                flash('success', 'Your profile has been updated.');
            }
            redirect('profile.php');
        }
    } catch (Throwable $exception) {
        error_log('ATACJL member profile save failed: '.$exception->getMessage());
        $error = $exception instanceof RuntimeException ? $exception->getMessage() : 'Your profile could not be saved. Please try again.';
    }
}

$history = [];
$pending = [];
$events = [];
$stmt = db()->prepare("SELECT c.*, e.title_en, e.event_date, e.location FROM participation_claims c JOIN events e ON e.id = c.event_id WHERE c.member_id = ? AND c.status = 'verified' ORDER BY c.participation_date DESC");
$stmt->execute([(int)$u['id']]);
$history = $stmt->fetchAll();
if ($u['role'] === 'member') {
    $stmt = db()->prepare("SELECT c.*, e.title_en, e.event_date FROM participation_claims c JOIN events e ON e.id = c.event_id WHERE c.member_id = ? AND c.status = 'pending' ORDER BY c.created_at DESC");
    $stmt->execute([(int)$u['id']]);
    $pending = $stmt->fetchAll();
    $events = db()->query('SELECT id, title_en, event_date FROM events WHERE event_date <= CURDATE() ORDER BY event_date DESC LIMIT 100')->fetchAll();
}
$pageTitle = 'My profile';
require dirname(__DIR__).'/includes/header.php';
?>
<section class="section member-profile-settings-section">
  <div class="container member-profile-page">
    <div class="portal-page-heading">
      <div><p class="eyebrow">YOUR ACCOUNT</p><h1 class="section-title">Your profile.</h1><p class="copy">Keep your information up to date and choose what other approved ATACJL members can see.</p></div>
      <a class="btn ghost" href="<?=APP_URL?>/member/index.php">← Back to dashboard</a>
    </div>
    <?php if($error):?><div role="alert" class="inline-flash error atacjl-style-1" ><?=e($error)?></div><?php endif;?>
    <?php if(!$hasOccupation):?><div class="portal-notice notice-warning"><strong>Occupation field not enabled yet</strong><span>Your profile can still be saved. To enable occupation editing, run <code>database/migrate_add_occupation.sql</code> once in phpMyAdmin.</span></div><?php endif;?>
    <div class="member-profile-settings-grid">
      <div class="form-shell member-profile-form-shell atacjl-style-2" >
        <div class="form-shell-heading"><div><p class="eyebrow">PROFILE INFORMATION</p><h2>Personal details</h2></div><span class="status-chip status-approved"><?=e(ucfirst((string)$u['role']))?></span></div>
        <form method="post" enctype="multipart/form-data" data-disable-on-submit>
          <?=csrfField()?>
          <input type="hidden" name="action" value="profile">
          <div class="grid-2">
            <div class="field"><label for="profile-full-name">Full name</label><input id="profile-full-name" name="full_name" value="<?=e((string)$u['full_name'])?>" required maxlength="150"></div>
            <div class="field"><label for="profile-username">Username</label><input id="profile-username" value="<?=e((string)$u['username'])?>" disabled><small class="help">Your username cannot be changed.</small></div>
            <div class="field"><label for="profile-email">Email address</label><input id="profile-email" type="email" name="email" value="<?=e($emailInput)?>" maxlength="150" autocomplete="email" required aria-describedby="profile-email-help"><small class="help" id="profile-email-help">You can update this address at any time. Changing it sends a verification link to the new address; your current address remains active until the change is saved.</small></div>
            <div class="field"><label for="profile-phone">Phone</label><input id="profile-phone" name="phone" value="<?=e((string)($u['phone']??''))?>" maxlength="40"></div>
            <div class="field"><label for="profile-occupation">Occupation</label><input id="profile-occupation" name="occupation" value="<?=e((string)($u['occupation']??''))?>" maxlength="150" <?=$hasOccupation?'':'disabled'?>><small class="help"><?=$hasOccupation?'Shown on your member profile.':'Enable this field with the supplied one-column migration.'?></small></div>
            <div class="field grid-full"><label for="profile-bio">About me</label><textarea id="profile-bio" name="bio" maxlength="3000" rows="5" placeholder="Share a little about your interests and activities."><?=e((string)($u['bio']??''))?></textarea></div>
          </div>
          <div class="field profile-photo-field"><label for="profile-photo">Profile photograph</label><input id="profile-photo" type="file" name="profile_photo" accept="image/jpeg,image/png,image/gif,image/webp"><small class="help">JPG, PNG, GIF or WebP. Your picture is stored through ImgBB.</small></div>
          <div class="profile-form-actions"><button type="submit" class="btn primary">Save changes</button><a class="btn ghost" href="<?=APP_URL?>/member/index.php">Cancel</a></div>
        </form>
      </div>
      <aside class="feature member-account-summary">
        <?php if(!empty($u['profile_photo'])):?><img class="member-summary-avatar" src="<?=e((string)$u['profile_photo'])?>" alt="Profile photo" width="400" height="400" loading="lazy" decoding="async"><?php else:?><span class="member-summary-avatar member-directory-initials"><?=e(mb_strtoupper(mb_substr((string)$u['full_name'],0,1,'UTF-8'),'UTF-8'))?></span><?php endif;?>
        <p class="eyebrow">ACCOUNT OVERVIEW</p><h2><?=e((string)$u['full_name'])?></h2><span class="pill"><?=e(ucfirst((string)$u['role']))?></span>
        <div class="account-summary-row"><span>Email verification</span><strong><?=((int)$u['email_verified'])?'Verified':'Pending'?></strong></div>
        <?php if (!(int)$u['email_verified']): ?><p class="help">Your email is not verified yet. <a href="<?=APP_URL?>/resend-verification">Request a verification link</a>.</p><?php endif; ?>
        <div class="account-summary-row"><span>Account status</span><strong><?=((int)$u['is_active'])?'Active':'Inactive'?></strong></div>
        <div class="account-summary-row"><span>Member since</span><strong><?=e(substr((string)$u['created_at'],0,10))?></strong></div>
        <?php if($u['role']==='member' || $u['role']==='admin'):?><a class="btn ghost" href="<?=APP_URL?>/member/directory.php">Open member community</a><?php endif;?>
      </aside>
    </div>

    <?php if($u['role']==='member'):?>
      <section id="activity-history" class="member-profile-history"><div class="member-profile-history-heading"><div><p class="eyebrow">YOUR CONTRIBUTION</p><h2>Verified activity</h2></div><span class="member-directory-count"><?=count($history)?> <small>activities</small></span></div>
        <?php if(!$history):?><div class="empty-state compact"><h3>No verified participation yet</h3><p>Once an administrator verifies your participation, it will appear here.</p></div><?php else:?>
          <?php foreach($history as $item):?><article class="member-profile-activity"><strong><?=e((string)$item['title_en'])?></strong><small><?=e((string)$item['participation_date'])?> · <?=e((string)$item['location'])?></small><?php if(!empty($item['details'])):?><p><?=e((string)$item['details'])?></p><?php endif;?></article><?php endforeach;?>
        <?php endif;?>
      </section>
      <section id="pending-claims" class="member-profile-history"><div class="member-profile-history-heading"><div><p class="eyebrow">AWAITING REVIEW</p><h2>Pending participation claims</h2></div><span class="member-directory-count"><?=count($pending)?> <small>pending</small></span></div>
        <?php if(!$pending):?><div class="empty-state compact"><h3>Nothing waiting for review</h3><p>Your submitted participation claims will appear here.</p></div><?php else:?>
          <?php foreach($pending as $item):?><article class="member-profile-activity"><strong><?=e((string)$item['title_en'])?></strong><small><?=e((string)$item['participation_date'])?> · <span class="status-chip status-pending">Pending</span></small></article><?php endforeach;?>
        <?php endif;?>
      </section>
      <section class="member-profile-history"><div class="member-profile-history-heading"><div><p class="eyebrow">ADD TO YOUR HISTORY</p><h2>Request participation verification</h2></div></div>
        <p class="copy">If you took part in a past ATACJL event, send a claim for administrator review.</p>
        <form method="post" action="<?=APP_URL?>/member/claim-participation.php" class="claim-participation-form"><?=csrfField()?>
          <div class="grid-2"><div class="field"><label for="claim-event">Past event</label><select id="claim-event" name="event_id" required><option value="">Select an event</option><?php foreach($events as $event):?><option value="<?=$event['id']?>"><?=e((string)$event['title_en'])?> · <?=e((string)$event['event_date'])?></option><?php endforeach;?></select></div><div class="field"><label for="claim-date">Participation date</label><input id="claim-date" type="date" name="participation_date" required></div><div class="field grid-full"><label for="claim-details">Details (optional)</label><textarea id="claim-details" name="details" rows="3" maxlength="2000" placeholder="Tell us briefly how you participated."></textarea></div></div>
          <button type="submit" class="btn coral">Submit for verification</button>
        </form>
      </section>
    <?php endif;?>
  </div>
</section>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
