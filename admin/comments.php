<?php
declare(strict_types=1);
require_once __DIR__ . '/_common.php';

const COMMENTS_PER_PAGE = 30;
if (post()) {
    verifyCsrf();
    $id = max(0, (int)($_POST['id'] ?? 0));
    $do = (string)($_POST['do'] ?? '');
    try {
        if ($id > 0 && in_array($do, ['visible', 'hidden'], true)) {
            db()->prepare('UPDATE comments SET status = ? WHERE id = ?')->execute([$do, $id]);
            adminAudit('comment_' . $do, 'comment', $id);
            flash('success', $do === 'hidden' ? 'Comment hidden from the public.' : 'Comment is visible again.');
        } elseif ($id > 0 && $do === 'delete') {
            db()->prepare('DELETE FROM comments WHERE id = ?')->execute([$id]);
            adminAudit('comment_delete', 'comment', $id);
            flash('success', 'Comment deleted.');
        }
    } catch (Throwable $e) { error_log('ATACJL comment moderation failed: ' . $e->getMessage()); flash('error', 'The comment could not be updated.'); }
    redirect('comments.php?' . http_build_query(array_filter(['status' => (string)($_POST['f_status'] ?? ''), 'type' => (string)($_POST['f_type'] ?? ''), 'page' => (int)($_POST['f_page'] ?? 0) ?: null])));
}

$status = in_array($_GET['status'] ?? '', ['visible', 'hidden', 'pending'], true) ? (string)$_GET['status'] : '';
$type = in_array($_GET['type'] ?? '', ['project', 'news', 'event', 'gallery'], true) ? (string)$_GET['type'] : '';
$page = max(1, (int)($_GET['page'] ?? 1));
$where = ['1=1']; $params = [];
if ($status !== '') { $where[] = 'c.status = ?'; $params[] = $status; }
if ($type !== '') { $where[] = 'c.content_type = ?'; $params[] = $type; }
$whereSql = implode(' AND ', $where);
$total = adminSafeScalar("SELECT COUNT(*) FROM comments c WHERE $whereSql", $params, 'comment count');
$pages = max(1, (int)ceil($total / COMMENTS_PER_PAGE));
$page = min($page, $pages);
$rows = adminSafeRows(
    "SELECT c.*, u.full_name, u.username,
       CASE c.content_type WHEN 'news' THEN (SELECT title_en FROM news WHERE id = c.content_id)
                           WHEN 'project' THEN (SELECT title_en FROM projects WHERE id = c.content_id)
                           WHEN 'event' THEN (SELECT title_en FROM events WHERE id = c.content_id) END AS target_title
     FROM comments c LEFT JOIN users u ON u.id = c.user_id WHERE $whereSql
     ORDER BY c.created_at DESC, c.id DESC LIMIT " . COMMENTS_PER_PAGE . ' OFFSET ' . (($page - 1) * COMMENTS_PER_PAGE), $params, 'comments list');
$link = static fn(string $t, int $id): string => match ($t) { 'news' => APP_URL . '/story?id=' . $id, 'project' => APP_URL . '/project?id=' . $id, 'event' => APP_URL . '/event?id=' . $id, default => APP_URL . '/photo-gallery' };

$pageTitle = 'Comments';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="section"><div class="container">
  <div class="section-head"><div><p class="eyebrow">COMMUNITY</p><h1 class="section-title">Comment moderation</h1><p class="copy">Hide comments that break the rules or delete them permanently. Hidden comments disappear from the public site immediately.</p></div></div>
  <form method="get" class="gm-actions atacjl-style-56" >
    <label for="cf-status" class="sr-only">Status</label>
    <select id="cf-status" name="status" class="atacjl-style-57" ><option value="">All statuses</option><?php foreach (['visible', 'hidden', 'pending'] as $s): ?><option value="<?=$s?>"<?=$status === $s ? ' selected' : ''?>><?=ucfirst($s)?></option><?php endforeach; ?></select>
    <label for="cf-type" class="sr-only">Content type</label>
    <select id="cf-type" name="type" class="atacjl-style-58" ><option value="">All content</option><?php foreach (['news' => 'News', 'project' => 'Projects', 'event' => 'Events', 'gallery' => 'Gallery'] as $k => $v): ?><option value="<?=$k?>"<?=$type === $k ? ' selected' : ''?>><?=$v?></option><?php endforeach; ?></select>
    <button type="submit" class="btn">Filter</button><span class="help"><?=number_format($total)?> comment(s)</span>
  </form>
  <?php if (!$rows): ?><p class="gm-empty">No comments found.</p><?php else: ?>
  <div class="table-wrap"><table><thead><tr><th>Author</th><th>Comment</th><th>On</th><th>Posted</th><th>Status</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><strong><?=e((string)($r['full_name'] ?? 'Deleted user'))?></strong><br><small><?=e((string)($r['username'] ?? ''))?></small></td>
      <td class="atacjl-style-59" ><?=nl2br(e(mb_strimwidth((string)$r['body'], 0, 400, '…', 'UTF-8')))?></td>
      <td><a class="text-link" href="<?=e($link((string)$r['content_type'], (int)$r['content_id']))?>" target="_blank" rel="noopener"><?=e(ucfirst((string)$r['content_type']))?>: <?=e(mb_strimwidth((string)($r['target_title'] ?? '#' . $r['content_id']), 0, 40, '…', 'UTF-8'))?></a></td>
      <td><?=e(substr((string)$r['created_at'], 0, 16))?></td>
      <td><span class="tag"><?=e((string)$r['status'])?></span></td>
      <td><form method="post" class="gm-actions atacjl-style-60" ><?=csrfField()?><input type="hidden" name="id" value="<?=(int)$r['id']?>"><input type="hidden" name="f_status" value="<?=e($status)?>"><input type="hidden" name="f_type" value="<?=e($type)?>"><input type="hidden" name="f_page" value="<?=$page?>">
        <?php if ($r['status'] === 'visible'): ?><button name="do" value="hidden" class="gm-btn">Hide</button><?php else: ?><button name="do" value="visible" class="gm-btn primary">Show</button><?php endif; ?>
        <button name="do" value="delete" data-confirm="Delete this comment permanently?" class="gm-btn danger">Delete</button></form></td></tr>
  <?php endforeach; ?></tbody></table></div>
  <?php if ($pages > 1): ?><nav aria-label="Pages" class="gm-pager"><?php for ($p = 1; $p <= $pages; $p++): ?><a class="gm-btn<?=$p === $page ? ' primary' : ''?>" href="comments.php?<?=e(http_build_query(array_filter(['status' => $status, 'type' => $type, 'page' => $p])))?>"><?=$p?></a><?php endfor; ?></nav><?php endif; ?>
  <?php endif; ?>
</div></section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
