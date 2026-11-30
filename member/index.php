<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/functions.php';
$u = requireRole('user', 'member', 'admin');
$id = (int)$u['id'];
$role = (string)$u['role'];
$counts = ['registrations' => 0, 'pending' => 0, 'verified' => 0];

$stmt = db()->prepare('SELECT COUNT(*) FROM event_rsvps WHERE user_id=?');
$stmt->execute([$id]);
$counts['registrations'] = (int)$stmt->fetchColumn();
if ($role === 'member') {
    $stmt = db()->prepare("SELECT COUNT(*) FROM participation_claims WHERE member_id=? AND status='pending'");
    $stmt->execute([$id]);
    $counts['pending'] = (int)$stmt->fetchColumn();
    $stmt = db()->prepare("SELECT COUNT(*) FROM participation_claims WHERE member_id=? AND status='verified'");
    $stmt->execute([$id]);
    $counts['verified'] = (int)$stmt->fetchColumn();
}

$application = null;
if ($role === 'user') {
    $stmt = db()->prepare('SELECT status, created_at FROM membership_applications WHERE user_id=? ORDER BY created_at DESC LIMIT 1');
    $stmt->execute([$id]);
    $application = $stmt->fetch() ?: null;
}
$stmt = db()->prepare("SELECT e.id, e.title_en, e.event_date, e.event_time, e.location, e.featured_image FROM events e JOIN event_rsvps r ON r.event_id=e.id WHERE r.user_id=? AND e.event_date>=CURDATE() ORDER BY e.event_date ASC, e.event_time ASC LIMIT 3");
$stmt->execute([$id]);
$registeredEvents = $stmt->fetchAll();

$firstName = strtok(trim((string)$u['full_name']), ' ') ?: 'there';
$initial = mb_strtoupper(mb_substr((string)$u['full_name'], 0, 1, 'UTF-8'), 'UTF-8');
$pageTitle = 'Member dashboard';
require dirname(__DIR__).'/includes/header.php';
?>
<section class="section member-dashboard-section">
  <div class="container">
    <div class="member-dashboard-hero">
      <div>
        <p class="eyebrow">YOUR ATACJL SPACE</p>
        <h1>Welcome back, <?=e($firstName)?>.</h1>
        <p class="copy">Your place to manage your profile, stay connected with activities and follow your participation.</p>
        <div class="member-dashboard-actions">
          <a class="btn primary" href="<?=APP_URL?>/member/profile.php">Manage my profile <span aria-hidden="true">→</span></a>
          <a class="btn ghost" href="<?=APP_URL?>/upcoming-events">Explore events</a>
        </div>
      </div>
      <aside class="member-dashboard-identity">
        <?php if (!empty($u['profile_photo'])): ?>
          <img class="member-dashboard-avatar" src="<?=e((string)$u['profile_photo'])?>" alt="Profile photograph" width="400" height="400" loading="lazy" decoding="async">
        <?php else: ?>
          <span aria-hidden="true" class="member-dashboard-avatar member-directory-initials"><?=e($initial)?></span>
        <?php endif; ?>
        <strong><?=e((string)$u['full_name'])?></strong>
        <small><?=e(ucfirst($role))?> account</small>
        <a class="text-link" href="<?=APP_URL?>/member/profile.php">Edit profile →</a>
      </aside>
    </div>

    <?php if (!(int)$u['email_verified'] && $role !== 'admin'): ?>
      <div class="portal-notice notice-warning"><strong>Account verification pending</strong><span>Your account is read-only until an administrator verifies your email. You can still update your profile while you wait.</span></div>
    <?php endif; ?>

    <?php if ($role === 'user'): ?>
      <div class="portal-notice"><strong>Membership application</strong><span><?php if ($application): ?>Your latest application is <span class="status-chip status-<?=e((string)$application['status'])?>"><?=e(ucfirst((string)$application['status']))?></span><?php else: ?>You are registered with ATACJL but are not yet an approved member.<?php endif; ?></span>
        <?php if (!$application || $application['status'] === 'rejected'): ?><a class="text-link" href="<?=APP_URL?>/become-a-member">Explore membership →</a><?php endif; ?>
      </div>
    <?php endif; ?>

    <div class="dashboard-cards member-stats-grid">
      <article class="dash-card"><div class="dash-icon">▦</div><small>Event registrations</small><strong><?=$counts['registrations']?></strong><a class="text-link" href="<?=APP_URL?>/upcoming-events">Explore events →</a></article>
      <?php if ($role === 'member'): ?>
        <article class="dash-card"><div class="dash-icon">✓</div><small>Verified activities</small><strong><?=$counts['verified']?></strong><a class="text-link" href="<?=APP_URL?>/member/profile.php#activity-history">View history →</a></article>
        <article class="dash-card"><div class="dash-icon">◷</div><small>Pending claims</small><strong><?=$counts['pending']?></strong><a class="text-link" href="<?=APP_URL?>/member/profile.php#pending-claims">Track claims →</a></article>
      <?php else: ?>
        <article class="dash-card"><div class="dash-icon">◎</div><small>Membership status</small><strong class="role-metric"><?=e($application ? ucfirst((string)$application['status']) : 'Not applied')?></strong><a class="text-link" href="<?=APP_URL?>/become-a-member">Membership details →</a></article>
      <?php endif; ?>
      <article class="dash-card"><div class="dash-icon">♙</div><small>Account type</small><strong class="role-metric"><?=e(ucfirst($role))?></strong><a class="text-link" href="<?=APP_URL?>/member/profile.php">Profile settings →</a></article>
    </div>

    <nav aria-label="Quick links" class="member-quick-links">
      <a class="member-quick-link" href="<?=APP_URL?>/member/profile.php"><span class="member-quick-link-icon">♙</span><span><strong>My profile</strong><small>Personal details and account information</small></span></a>
      <a class="member-quick-link" href="<?=APP_URL?>/upcoming-events"><span class="member-quick-link-icon">▦</span><span><strong>Events & activities</strong><small>Find something to take part in</small></span></a>
      <?php if (in_array($role, ['member', 'admin'], true)): ?>
        <a class="member-quick-link" href="<?=APP_URL?>/member/directory.php"><span class="member-quick-link-icon">♧</span><span><strong>Member community</strong><small>Discover approved members</small></span></a>
      <?php else: ?>
        <a class="member-quick-link" href="<?=APP_URL?>/become-a-member"><span class="member-quick-link-icon">✦</span><span><strong>Become a member</strong><small>Learn how to join the community</small></span></a>
      <?php endif; ?>
    </nav>

    <div class="portal-section-head"><div><p class="eyebrow">YOUR SCHEDULE</p><h2>Upcoming registered events</h2></div><a class="btn ghost" href="<?=APP_URL?>/upcoming-events">Browse events</a></div>
    <?php if ($registeredEvents): ?>
      <div class="grid-3 member-event-grid">
        <?php foreach ($registeredEvents as $event): ?>
          <article class="card member-event-card">
            <div class="card-media"><?php if (!empty($event['featured_image'])): ?><img loading="lazy" src="<?=e((string)$event['featured_image'])?>" alt="" width="1200" height="800" decoding="async"><?php else: ?><div aria-hidden="true" class="media-placeholder media-event"><span>ATACJL EVENT</span></div><?php endif; ?></div>
            <div class="card-body"><span class="tag"><?=e(date('D, M j', strtotime((string)$event['event_date'])))?> · <?=e(substr((string)$event['event_time'], 0, 5))?></span><h3><?=e(localTitle($event))?></h3><p><?=e((string)$event['location'])?></p><a class="text-link" href="<?=APP_URL?>/event?id=<?=(int)$event['id']?>">View event details →</a></div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="empty-state compact"><span class="empty-icon">▦</span><h3>No upcoming registrations</h3><p>Explore upcoming activities and reserve a place that interests you.</p><a class="btn primary" href="<?=APP_URL?>/upcoming-events">Explore events</a></div>
    <?php endif; ?>
  </div>
</section>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
