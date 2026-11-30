<?php
declare(strict_types=1);
require_once __DIR__ . '/_common.php';

if (post()) {
    verifyCsrf();
    if ((string)($_POST['action'] ?? '') === 'purge_old') {
        try {
            $removed = db()->exec("DELETE FROM mail_log WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)");
            adminAudit('mail_log_purge', 'mail_log', null, ['removed' => (int)$removed]);
            flash('success', 'Removed ' . (int)$removed . ' log entr' . ((int)$removed === 1 ? 'y' : 'ies') . ' older than 90 days.');
        } catch (Throwable $error) {
            error_log('ATACJL mail log purge failed: ' . $error->getMessage());
            flash('error', 'The email log could not be cleaned. Open System health and run the database repair first.');
        }
    }
    header('Location: ' . APP_URL . '/admin/email-log.php');
    exit;
}

$filter = (string)($_GET['status'] ?? '');
if (!in_array($filter, ['sent', 'failed'], true)) $filter = '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 50;
$where = $filter !== '' ? 'WHERE status = ?' : '';
$params = $filter !== '' ? [$filter] : [];
$total = adminSafeScalar('SELECT COUNT(*) FROM mail_log ' . $where, $params, 'mail log count');
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$rows = adminSafeRows('SELECT id, recipient, subject, transport, status, detail, created_at FROM mail_log ' . $where . ' ORDER BY id DESC LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage), $params, 'mail log list');
$sent7 = adminSafeScalar("SELECT COUNT(*) FROM mail_log WHERE status = 'sent' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)", [], 'mail sent 7d');
$failed7 = adminSafeScalar("SELECT COUNT(*) FROM mail_log WHERE status = 'failed' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)", [], 'mail failed 7d');
$tableReady = true;
try { $tableReady = schemaTableExists(db(), 'mail_log'); } catch (Throwable $error) { $tableReady = false; }
$lastMail = mailLastStatus();
$pageTitle = 'Email log';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="section"><div class="container">
  <div class="section-head"><div><p class="eyebrow">OPERATIONS</p><h1 class="section-title">Email log</h1>
    <p class="copy">Every email the website tries to send (password resets, confirmations, notifications) with its outcome. Message bodies are never stored. “Sent” means the mail server accepted the message; it cannot prove the inbox received it.</p></div>
    <div class="admin-actions"><a class="btn ghost" href="system.php">Send a test email</a></div></div>

  <?php if (!$tableReady): ?>
    <div role="alert" class="inline-flash error"><strong>The email log table does not exist yet.</strong> Open <a href="system.php">System health</a> and press “Repair database” (it only adds the missing table).</div>
  <?php endif; ?>

  <div class="dashboard-cards">
    <a class="dash-card dashboard-metric" href="email-log.php?status=sent"><span class="dash-icon">✓</span><small>Accepted, last 7 days</small><strong><?=$sent7?></strong><span class="metric-foot">Show sent →</span></a>
    <a class="dash-card dashboard-metric" href="email-log.php?status=failed"><span class="dash-icon">!</span><small>Failed, last 7 days</small><strong><?=$failed7?></strong><span class="metric-foot">Show failures →</span></a>
  </div>

  <?php if ($lastMail && !$lastMail['ok']): ?>
    <div role="alert" class="inline-flash error"><strong>Most recent attempt failed:</strong> <?=e((string)$lastMail['detail'])?><br><?=e(mailHint((string)$lastMail['detail']))?></div>
  <?php endif; ?>

  <p class="help">Show: <a href="email-log.php"<?=$filter === '' ? ' aria-current="page"' : ''?>>all</a> · <a href="email-log.php?status=sent"<?=$filter === 'sent' ? ' aria-current="page"' : ''?>>sent</a> · <a href="email-log.php?status=failed"<?=$filter === 'failed' ? ' aria-current="page"' : ''?>>failed</a></p>

  <?php if (!$rows): ?><p class="gm-empty">No email attempts recorded<?=$filter !== '' ? ' for this filter' : ' yet'?>.</p><?php else: ?>
  <div class="table-wrap"><table><thead><tr><th>When</th><th>To</th><th>Subject</th><th>Method</th><th>Result</th><th>Detail</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?=e(substr((string)$r['created_at'], 0, 16))?></td>
      <td><?=e((string)$r['recipient'])?></td>
      <td><?=e(mb_strimwidth((string)$r['subject'], 0, 70, '…', 'UTF-8'))?></td>
      <td><?=e(strtoupper((string)$r['transport']))?></td>
      <td><?=$r['status'] === 'sent' ? '<strong class="status-ok">✓ Accepted</strong>' : '<strong class="status-bad">✗ Failed</strong>'?></td>
      <td><small><?=e(mb_strimwidth((string)$r['detail'], 0, 140, '…', 'UTF-8'))?></small></td></tr>
  <?php endforeach; ?></tbody></table></div>
  <?php if ($pages > 1): ?><nav aria-label="Pages" class="gm-pager"><?php for ($p = 1; $p <= min($pages, 40); $p++): ?><a class="gm-btn<?=$p === $page ? ' primary' : ''?>" href="email-log.php?<?=$filter !== '' ? 'status=' . e($filter) . '&amp;' : ''?>page=<?=$p?>"><?=$p?></a><?php endfor; ?></nav><?php endif; ?>
  <?php endif; ?>

  <form method="post" class="backup-download-form"><?=csrfField()?><input type="hidden" name="action" value="purge_old">
    <button type="submit" class="btn ghost" data-confirm="Delete log entries older than 90 days?">Clean entries older than 90 days</button></form>
</div></section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
