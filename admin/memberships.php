<?php
declare(strict_types=1);
require_once __DIR__ . '/_common.php';

$error = '';
if (post()) {
    verifyCsrf();
    $id = (int)($_POST['id'] ?? 0);
    $status = (string)($_POST['status'] ?? '');
    $note = clean('note', 3000);
    if ($id > 0 && in_array($status, ['approved', 'rejected'], true)) {
        try {
            $stmt = db()->prepare('SELECT user_id FROM membership_applications WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $application = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$application) throw new RuntimeException('This application has already been reviewed or no longer exists.');

            $update = db()->prepare('UPDATE membership_applications SET status = ?, reviewed_by = ?, reviewed_at = NOW(), admin_note = ? WHERE id = ? AND status = \'pending\'');
            $update->execute([$status, (int)$admin['id'], $note, $id]);
            if ($update->rowCount() !== 1) throw new RuntimeException('This application has already been reviewed or no longer exists.');
            if ($status === 'approved') {
                // Membership approval and email verification are deliberately separate checks.
                db()->prepare('UPDATE users SET role = \'member\', is_active = 1, is_banned = 0 WHERE id = ?')
                    ->execute([(int)$application['user_id']]);
            }
            sendMemberDecisionEmail((int)$application['user_id'], $status, $note);
            adminAudit('membership_' . $status, 'membership_application', $id, ['user_id' => (int)$application['user_id']]);
            flash('success', 'Membership application reviewed.');
        } catch (Throwable $exception) {
            error_log('ATACJL membership review failed: ' . $exception->getMessage());
            flash('error', $exception instanceof RuntimeException ? $exception->getMessage() : 'The membership application could not be updated.');
        }
    }
    redirect('memberships.php');
}

$rows = db()->query(
    "SELECT a.*, u.full_name, u.email, u.email_verified
     FROM membership_applications a
     JOIN users u ON u.id = a.user_id
     ORDER BY FIELD(a.status, 'pending', 'approved', 'rejected'), a.created_at DESC"
)->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Membership applications';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="section">
  <div class="container">
    <p class="eyebrow">Member onboarding</p>
    <h1 class="section-title">Membership applications.</h1>
    <p class="copy">Review applications and notify applicants of the decision. Membership approval and email verification are separate checks.</p>
    <div class="table-wrap atacjl-style-24" >
      <table>
        <thead><tr><th>Applicant</th><th>Motivation</th><th>Email</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $application): ?>
          <tr id="application-<?= (int)$application['id'] ?>">
            <td><?= e((string)$application['full_name']) ?></td>
            <td class="atacjl-style-25" ><?= e((string)$application['motivation']) ?></td>
            <td><?= e((string)$application['email']) ?><br><small><?= ((int)$application['email_verified']) ? 'Email verified' : 'Email not verified' ?></small></td>
            <td><span class="status-chip status-<?= e((string)$application['status']) ?>"><?= e(ucfirst((string)$application['status'])) ?></span></td>
            <td>
              <?php if ($application['status'] === 'pending'): ?>
                <form method="post" class="admin-actions">
                  <?= csrfField() ?>
                  <input type="hidden" name="id" value="<?= (int)$application['id'] ?>">
                  <input name="note" maxlength="3000" placeholder="Optional note to applicant" aria-label="Optional note to applicant">
                  <button name="status" value="approved" class="btn primary">Approve member</button>
                  <button name="status" value="rejected" class="btn coral">Reject</button>
                </form>
              <?php else: ?>
                Reviewed <?= e((string)$application['reviewed_at']) ?>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
