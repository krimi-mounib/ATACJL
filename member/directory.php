<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/functions.php';
$u = requireRole('member', 'admin');
$pageTitle = 'Member community';
$q = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 80, 'UTF-8');
$members = [];
$directoryError = false;
$hasOccupation = false;
$hasPhoto = false;

try {
    $columns = db()->query('SHOW COLUMNS FROM `users`')->fetchAll(PDO::FETCH_COLUMN, 0);
    $available = array_fill_keys(array_map('strval', $columns), true);
    foreach (['id', 'full_name', 'role'] as $column) {
        if (!isset($available[$column])) {
            throw new RuntimeException('The users table is missing a required column: '.$column);
        }
    }

    $hasOccupation = isset($available['occupation']);
    $hasPhoto = isset($available['profile_photo']);
    $select = ['`id`', '`full_name`'];
    $select[] = $hasOccupation ? '`occupation`' : 'NULL AS `occupation`';
    $select[] = isset($available['bio']) ? '`bio`' : 'NULL AS `bio`';
    $select[] = $hasPhoto ? '`profile_photo`' : 'NULL AS `profile_photo`';

    $where = ["`role` = 'member'"];
    if (isset($available['is_active'])) $where[] = '`is_active` = 1';
    if (isset($available['is_banned'])) $where[] = '`is_banned` = 0';
    $params = [];
    if ($q !== '') {
        $searchParts = ['`full_name` LIKE ?'];
        $like = '%'.$q.'%';
        $params[] = $like;
        if ($hasOccupation) {
            $searchParts[] = '`occupation` LIKE ?';
            $params[] = $like;
        }
        $where[] = '('.implode(' OR ', $searchParts).')';
    }
    $sql = 'SELECT '.implode(', ', $select).' FROM `users` WHERE '.implode(' AND ', $where).' ORDER BY `full_name` ASC LIMIT 100';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $members = $stmt->fetchAll();
} catch (Throwable $error) {
    error_log('ATACJL member directory failed: '.$error->getMessage());
    $directoryError = true;
}

require dirname(__DIR__).'/includes/header.php';
?>
<section class="section member-directory-section">
  <div class="container">
    <div class="portal-page-heading">
      <div>
        <p class="eyebrow">YOUR ATACJL COMMUNITY</p>
        <h1 class="section-title">Meet the community.</h1>
        <p class="copy">Discover approved ATACJL members, learn about their interests and explore their verified involvement.</p>
      </div>
      <span class="member-directory-count"><?=count($members)?> <small>members shown</small></span>
    </div>

    <form class="member-directory-search" method="get" action="<?=APP_URL?>/member/directory.php" role="search">
      <label for="member-directory-q" class="sr-only">Search members</label>
      <input id="member-directory-q" type="search" name="q" value="<?=e($q)?>" placeholder="Search by name<?= $hasOccupation ? ' or occupation' : '' ?>…">
      <button type="submit" class="btn primary">Search</button>
      <?php if ($q !== ''): ?><a class="btn ghost" href="<?=APP_URL?>/member/directory.php">Clear</a><?php endif; ?>
    </form>

    <?php if ($directoryError): ?>
      <div role="status" class="empty-state compact">
        <h3>The community directory is temporarily unavailable.</h3>
        <p>The application recorded the technical details for the administrator. Please check the database schema and <code>storage/php-error.log</code>.</p>
      </div>
    <?php elseif ($members): ?>
      <div class="grid-3 member-directory-grid">
        <?php foreach ($members as $member): ?>
          <article class="feature member-directory-card">
            <a class="member-directory-person" href="<?=APP_URL?>/member/view.php?id=<?=(int)$member['id']?>" aria-label="View profile of <?=e((string)$member['full_name'])?>">
              <?php if (!empty($member['profile_photo'])): ?>
                <img class="member-directory-photo" src="<?=e((string)$member['profile_photo'])?>" alt="" loading="lazy" width="400" height="400" decoding="async">
              <?php else: ?>
                <span aria-hidden="true" class="member-directory-photo member-directory-initials"><?=e(mb_strtoupper(mb_substr((string)$member['full_name'], 0, 1, 'UTF-8'), 'UTF-8'))?></span>
              <?php endif; ?>
              <span class="member-directory-identity">
                <strong><?=e((string)$member['full_name'])?></strong>
                <?php if (!empty($member['occupation'])): ?><small><?=e((string)$member['occupation'])?></small><?php else: ?><small>ATACJL member</small><?php endif; ?>
              </span>
              <span aria-hidden="true" class="member-directory-arrow">↗</span>
            </a>
            <?php if (!empty($member['bio'])): ?><p><?=e(mb_strimwidth(strip_tags((string)$member['bio']), 0, 145, '…', 'UTF-8'))?></p><?php else: ?><p class="muted">Explore this member's profile and verified activities.</p><?php endif; ?>
            <a class="text-link" href="<?=APP_URL?>/member/view.php?id=<?=(int)$member['id']?>">View profile <span aria-hidden="true">→</span></a>
          </article>
        <?php endforeach; ?>
      </div>
      <?php if (count($members) === 100): ?><p class="member-directory-limit">Showing the first 100 matching members. Refine your search to find someone specific.</p><?php endif; ?>
    <?php else: ?>
      <div class="empty-state compact">
        <h3><?=$q !== '' ? 'No members match your search.' : 'No approved members to display yet.'?></h3>
        <p><?=$q !== '' ? 'Try a different name or occupation.' : 'Approved members will appear here once their accounts are active.'?></p>
        <?php if ($q !== ''): ?><a class="btn ghost" href="<?=APP_URL?>/member/directory.php">Show all members</a><?php endif; ?>
      </div>
    <?php endif; ?>
    <p class="member-directory-privacy">This directory is available only to signed-in ATACJL members and administrators.</p>
  </div>
</section>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
