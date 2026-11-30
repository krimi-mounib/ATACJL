<?php
declare(strict_types=1);
require_once __DIR__ . '/_common.php';

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 50;
$total = adminSafeScalar('SELECT COUNT(*) FROM audit_logs', [], 'activity count');
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$hasTimestamps = dbHasColumn('audit_logs', 'created_at');
$orderBy = $hasTimestamps ? 'a.created_at DESC, a.id DESC' : 'a.id DESC';
$rows = adminSafeRows(
    'SELECT a.*, u.full_name, u.username FROM audit_logs a LEFT JOIN users u ON u.id = a.admin_id ORDER BY ' . $orderBy . ' LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage),
    [],
    'activity list'
);

$timestamp = static function (array $row): ?int {
    $value = trim((string)($row['created_at'] ?? ''));
    if ($value === '' || $value === '0000-00-00 00:00:00') return null;
    $parsed = strtotime($value);
    return $parsed === false ? null : $parsed;
};
$groups = [];
foreach ($rows as $row) {
    $rowTime = $timestamp($row);
    $actorId = (string)($row['admin_id'] ?? 'system');
    $lastIndex = count($groups) - 1;
    $append = false;
    if ($lastIndex >= 0) {
        $lastGroup = $groups[$lastIndex];
        $oldestInGroup = $lastGroup['rows'][count($lastGroup['rows']) - 1];
        $oldestTime = $timestamp($oldestInGroup);
        $gap = ($rowTime !== null && $oldestTime !== null) ? ($oldestTime - $rowTime) : null;
        $append = $rowTime !== null
            && $oldestTime !== null
            && $gap !== null
            && $gap > 0
            && $gap <= 300
            && $actorId === $lastGroup['actor_id']
            && count($lastGroup['rows']) < 12;
    }
    if ($append) {
        $groups[$lastIndex]['rows'][] = $row;
    } else {
        $groups[] = ['actor_id' => $actorId, 'rows' => [$row]];
    }
}

$formatTime = static function (array $row) use ($timestamp): string {
    $time = $timestamp($row);
    return $time === null ? 'Time unavailable' : date('M j, Y · H:i:s', $time);
};
$actorName = static fn(array $row): string => (string)($row['full_name'] ?? $row['username'] ?? 'System');
$detailText = static function (array $row): string {
    $detail = trim((string)($row['details'] ?? ''));
    if ($detail === '' || $detail === '[]' || $detail === '{}') return 'No additional details';
    $decoded = json_decode($detail, true);
    if (is_array($decoded)) {
        $parts = [];
        foreach ($decoded as $key => $value) {
            if (is_array($value)) $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $parts[] = is_int($key) ? (string)$value : (string)$key . ': ' . (string)$value;
        }
        $detail = implode(' · ', $parts);
    }
    return mb_strimwidth($detail, 0, 220, '…', 'UTF-8');
};

$pageTitle = 'Activity log';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="section"><div class="container activity-log-page">
  <div class="section-head"><div><p class="eyebrow">OPERATIONS</p><h1 class="section-title">Activity log</h1><p class="copy">A chronological record of changes made in the administration area.</p></div><span class="workspace-list-count"><?=$total?> <small>records</small></span></div>

  <?php if (!$hasTimestamps): ?>
    <div class="inline-flash info activity-timestamp-notice" role="status">Timestamp support is not installed yet. Open <a href="system.php">System health</a> and run “Repair database”. Older records will remain in the log; new activities will then receive accurate timestamps.</div>
  <?php endif; ?>

  <?php if (!$rows): ?>
    <div class="empty-state compact"><h2>No activity recorded yet</h2><p>Administrator actions will appear here as they happen.</p></div>
  <?php else: ?>
    <div class="activity-log-list">
      <?php foreach ($groups as $group): $items = $group['rows']; $count = count($items); $first = $items[0]; $last = $items[$count - 1]; ?>
        <?php if ($count > 1): ?>
          <details class="activity-log-group">
            <summary>
              <span class="activity-chevron" aria-hidden="true">›</span>
              <span class="activity-group-main"><strong><?=e($actorName($first))?></strong><small><?=$count?> actions · <?=e($formatTime($first))?> — <?=e($formatTime($last))?></small></span>
              <span class="activity-group-badge"><?=$count?> grouped</span>
            </summary>
            <ol class="activity-group-items">
              <?php foreach ($items as $item): ?>
                <li>
                  <time><?=e($formatTime($item))?></time>
                  <span class="activity-entry-main"><strong><span class="tag"><?=e((string)$item['action'])?></span> <?=e((string)$item['entity'])?><?=!empty($item['entity_id']) ? ' #' . (int)$item['entity_id'] : ''?></strong><small><?=e($detailText($item))?></small></span>
                </li>
              <?php endforeach; ?>
            </ol>
          </details>
        <?php else: $item = $first; ?>
          <article class="activity-log-entry">
            <time><?=e($formatTime($item))?></time>
            <span class="activity-entry-avatar" aria-hidden="true"><?=e(mb_strtoupper(mb_substr($actorName($item), 0, 1, 'UTF-8'), 'UTF-8'))?></span>
            <span class="activity-entry-main"><strong><?=e($actorName($item))?> <span class="tag"><?=e((string)$item['action'])?></span> <?=e((string)$item['entity'])?><?=!empty($item['entity_id']) ? ' #' . (int)$item['entity_id'] : ''?></strong><small><?=e($detailText($item))?></small></span>
          </article>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
    <?php if ($pages > 1): ?><nav aria-label="Activity log pages" class="gm-pager"><?php for ($p = 1; $p <= min($pages, 40); $p++): ?><a class="gm-btn<?=$p === $page ? ' primary' : ''?>" href="activity.php?page=<?=$p?>" aria-current="<?=$p === $page ? 'page' : 'false'?>"><?=$p?></a><?php endfor; ?></nav><?php endif; ?>
  <?php endif; ?>
</div></section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
