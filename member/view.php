<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/functions.php';
requireRole('member', 'admin');

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(404);
    exit('Member not found.');
}

$hasOccupation = dbHasColumn('users', 'occupation');
$hasBio = dbHasColumn('users', 'bio');
$hasPhoto = dbHasColumn('users', 'profile_photo');
$hasCreated = dbHasColumn('users', 'created_at');
$select = ['id', 'full_name', 'username'];
$select[] = $hasOccupation ? 'occupation' : 'NULL AS occupation';
$select[] = $hasBio ? 'bio' : 'NULL AS bio';
$select[] = $hasPhoto ? 'profile_photo' : 'NULL AS profile_photo';
$select[] = $hasCreated ? 'created_at' : 'NULL AS created_at';

$stmt = db()->prepare('SELECT '.implode(', ', $select).' FROM users WHERE id=? AND role=\'member\' AND is_active=1 AND is_banned=0 LIMIT 1');
$stmt->execute([$id]);
$member = $stmt->fetch();
if (!$member) {
    http_response_code(404);
    exit('Member not found.');
}

$history = [];
try {
    $stmt = db()->prepare("SELECT e.title_en, e.event_date, e.location, c.details, c.participation_date FROM participation_claims c JOIN events e ON e.id=c.event_id WHERE c.member_id=? AND c.status='verified' ORDER BY c.participation_date DESC LIMIT 30");
    $stmt->execute([$id]);
    $history = $stmt->fetchAll();
} catch (Throwable $error) {
    error_log('ATACJL member public history failed: '.$error->getMessage());
}

$memberInitial = mb_strtoupper(mb_substr((string)$member['full_name'], 0, 1, 'UTF-8'), 'UTF-8');
$pageTitle = (string)$member['full_name'];
$pageDescription = 'View the ATACJL member profile and verified community involvement of '.(string)$member['full_name'].'.';
require dirname(__DIR__).'/includes/header.php';
?>
<section class="section member-public-profile-section">
  <div class="container member-profile-page">
    <a class="btn ghost member-profile-back" href="<?=APP_URL?>/member/directory.php">← Back to member community</a>
    <article class="member-profile-hero">
      <div>
        <?php if (!empty($member['profile_photo'])): ?>
          <img class="member-profile-photo" src="<?=e((string)$member['profile_photo'])?>" alt="<?=e((string)$member['full_name'])?>" loading="lazy" width="400" height="400" decoding="async">
        <?php else: ?>
          <div aria-label="Member initials" class="member-profile-photo member-profile-photo-placeholder"><?=e($memberInitial)?></div>
        <?php endif; ?>
      </div>
      <div class="member-profile-content">
        <p class="eyebrow">ATACJL MEMBER</p>
        <h1><?=e((string)$member['full_name'])?></h1>
        <?php if (!empty($member['occupation'])): ?><p class="member-profile-occupation"><?=e((string)$member['occupation'])?></p><?php endif; ?>
        <?php if (!empty($member['bio'])): ?><p class="member-profile-bio"><?=nl2br(e((string)$member['bio']))?></p><?php else: ?><p class="member-profile-bio">An approved member of the ATACJL community.</p><?php endif; ?>
        <div class="member-profile-meta">
          <span>Verified member</span>
          <?php if (!empty($member['created_at'])): ?><span>Member since <?=e(date('M Y', strtotime((string)$member['created_at'])))?></span><?php endif; ?>
          <span><?=count($history)?> verified activities</span>
        </div>
      </div>
    </article>

    <section aria-labelledby="member-history-title" class="member-profile-history">
      <div class="member-profile-history-heading">
        <div><p class="eyebrow">COMMUNITY CONTRIBUTION</p><h2 id="member-history-title">Verified involvement</h2></div>
        <span class="member-directory-count"><?=count($history)?> <small>activities</small></span>
      </div>
      <?php if (!$history): ?>
        <div class="empty-state compact"><h3>No verified activity published yet</h3><p>Verified event participation will appear here when it is approved by an administrator.</p></div>
      <?php else: ?>
        <div class="member-profile-activity-list">
          <?php foreach ($history as $item): ?>
            <article class="member-profile-activity">
              <div><strong><?=e((string)$item['title_en'])?></strong><small><?=e((string)($item['participation_date'] ?? $item['event_date']))?> · <?=e((string)$item['location'])?></small></div>
              <?php if (!empty($item['details'])): ?><p><?=e((string)$item['details'])?></p><?php endif; ?>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>
</section>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
