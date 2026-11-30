<?php
declare(strict_types=1);
require_once __DIR__ . '/_common.php';

/** Whitelisted exports. Passwords, tokens and security fingerprints are never included. */
$exports = [
    'users' => ['Users & members', 'SELECT id, username, full_name, email, role, email_verified, is_active, is_banned, occupation, created_at, last_login FROM users ORDER BY id'],
    'memberships' => ['Membership applications', 'SELECT m.id, u.full_name, u.email, m.status, m.motivation, m.admin_note, m.created_at, m.reviewed_at FROM membership_applications m LEFT JOIN users u ON u.id = m.user_id ORDER BY m.id'],
    'volunteers' => ['Volunteer applications', 'SELECT id, full_name, email, phone, age, area_of_interest, availability, status, motivation, created_at FROM volunteer_applications ORDER BY id'],
    'messages' => ['Contact messages', 'SELECT id, name, email, subject, message, status, submitted_at FROM contact_submissions ORDER BY id'],
    'registrations' => ['Event registrations', 'SELECT r.id, e.title_en AS event, e.event_date, r.name, r.email, r.registered_at FROM event_rsvps r LEFT JOIN events e ON e.id = r.event_id ORDER BY r.id'],
    'comments' => ['Comments', 'SELECT c.id, c.content_type, c.content_id, u.full_name AS author, c.body, c.status, c.created_at FROM comments c LEFT JOIN users u ON u.id = c.user_id ORDER BY c.id'],
];

$type = (string)($_GET['type'] ?? '');
if ($type !== '' && isset($exports[$type])) {
    try {
        $rows = db()->query($exports[$type][1])->fetchAll();
    } catch (Throwable $e) {
        error_log('ATACJL export failed: ' . $e->getMessage());
        flash('error', 'That export is not available yet. Open System health and repair the database first.');
        redirect('export.php');
    }
    adminAudit('export', $type, null, ['rows' => count($rows)]);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="atacjl-' . $type . '-' . date('Y-m-d') . '.csv"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");   // UTF-8 BOM so Excel shows accents and Arabic correctly
    if ($rows) fputcsv($out, array_keys($rows[0]));
    foreach ($rows as $row) {
        // Neutralise spreadsheet formulas (CSV injection).
        fputcsv($out, array_map(static fn($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v, $row));
    }
    fclose($out);
    exit;
}

$counts = [];
foreach ($exports as $key => [$label, $sql]) {
    $table = match ($key) { 'users' => 'users', 'memberships' => 'membership_applications', 'volunteers' => 'volunteer_applications', 'messages' => 'contact_submissions', 'registrations' => 'event_rsvps', default => 'comments' };
    $counts[$key] = adminSafeScalar("SELECT COUNT(*) FROM $table", [], 'export count');
}
$pageTitle = 'Export data';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="section"><div class="container">
  <div class="section-head"><div><p class="eyebrow">OPERATIONS</p><h1 class="section-title">Export data</h1><p class="copy">Download CSV files that open in Excel or Google Sheets. Passwords and security data are never included. Handle personal data carefully.</p></div></div>
  <div class="gm-albums">
  <?php foreach ($exports as $key => [$label, $sql]): ?>
    <article class="gm-album"><div class="gm-body"><h3><?=e($label)?></h3><p class="gm-meta"><?=number_format($counts[$key])?> row(s)</p>
      <div class="gm-actions"><a class="gm-btn primary" href="export.php?type=<?=e($key)?>">Download CSV</a></div></div></article>
  <?php endforeach; ?>
  </div>
</div></section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
