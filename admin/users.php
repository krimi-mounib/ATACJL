<?php
declare(strict_types=1);
require_once __DIR__ . '/_common.php';

$error = '';
$submittedData = null;
$hasOccupation = dbHasColumn('users', 'occupation');
$pendingBulkDelete = $_SESSION['atacjl_pending_user_delete'] ?? null;
if (is_array($pendingBulkDelete) && (int)($pendingBulkDelete['expires'] ?? 0) < time()) {
    unset($_SESSION['atacjl_pending_user_delete']);
    $pendingBulkDelete = null;
}

/** Remove the disposable tokens associated with one or more users, without requiring optional tables. */
$deleteUserTokens = static function (array $ids): void {
    if (!$ids) return;
    $marks = implode(',', array_fill(0, count($ids), '?'));
    foreach (['email_verification_tokens','password_reset_tokens'] as $table) {
        try { db()->prepare("DELETE FROM {$table} WHERE user_id IN ({$marks})")->execute($ids); }
        catch (Throwable $ignored) { /* Older installations may not have run the additive schema repair yet. */ }
    }
};

if (post()) {
    verifyCsrf();
    $action = (string)($_POST['action'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    try {
        if ($action === 'save') {
            $name = clean('full_name', 150);
            $email = emailField('email');
            $username = mb_strtolower(trim((string)($_POST['username'] ?? '')));
            $requestedRole = (string)($_POST['role'] ?? 'user');
            $password = (string)($_POST['password'] ?? '');
            $occupation = clean('occupation', 150);
            if (mb_strlen($name) < 2) throw new RuntimeException('Enter a full name with at least two characters.');
            if (!$email || mb_strlen($email) > 150) throw new RuntimeException('Enter a valid email address (maximum 150 characters).');
            if (!preg_match('/^[a-z0-9._-]{3,80}$/', $username)) throw new RuntimeException('Username must contain 3–80 letters, numbers, dots, underscores or hyphens.');

            if ($id > 0) {
                $oldStmt = db()->prepare('SELECT id, username, email, email_verified, full_name, role FROM users WHERE id = ? LIMIT 1');
                $oldStmt->execute([$id]);
                $oldUser = $oldStmt->fetch(PDO::FETCH_ASSOC);
                if (!$oldUser) throw new RuntimeException('This account no longer exists. Refresh the page and try again.');
                $isSelf = $id === (int)$admin['id'];
                $role = $isSelf ? (string)$oldUser['role'] : $requestedRole;
                if (!in_array($role, ['user', 'member', 'admin'], true)) throw new RuntimeException('Choose a valid account role.');
                if ($password !== '' && !validPassword($password)) throw new RuntimeException('Password must be at least 8 characters and contain a letter and a number.');

                $emailChanged = strcasecmp((string)$oldUser['email'], $email) !== 0;
                if ($emailChanged) {
                    $duplicate = db()->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
                    $duplicate->execute([$email, $id]);
                    if ($duplicate->fetchColumn()) throw new RuntimeException('That email address is already used by another account.');
                }

                $fields = ['username = ?', 'full_name = ?', 'email = ?', 'role = ?'];
                $values = [$username, $name, $email, $role];
                if ($emailChanged) $fields[]='email_verified=0';
                if ($hasOccupation) { $fields[] = 'occupation = ?'; $values[] = $occupation; }
                if ($password !== '') { $fields[] = 'password_hash = ?'; $values[] = password_hash($password, PASSWORD_DEFAULT); }
                $values[] = $id;

                db()->beginTransaction();
                try {
                    db()->prepare('UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = ?')->execute($values);
                    if ($emailChanged && schemaTableExists(db(), 'email_verification_tokens')) {
                        db()->prepare('DELETE FROM email_verification_tokens WHERE user_id = ?')->execute([$id]);
                    }
                    db()->commit();
                } catch (Throwable $saveError) {
                    if (db()->inTransaction()) db()->rollBack();
                    throw $saveError;
                }

                adminAudit('save', 'user', $id, ['role' => $role, 'email_changed' => $emailChanged]);
                if ($emailChanged) {
                    $sent = sendVerificationEmail(['id' => $id, 'full_name' => $name, 'email' => $email, 'email_verified' => 0]);
                    flash($sent ? 'success' : 'info', $sent
                        ? 'Account saved. A verification link was sent to the new email address.'
                        : 'Account saved and the new email is awaiting verification. Email delivery was unavailable, so check System health to resend the link.');
                } else {
                    flash('success', 'Account details saved.');
                }
            } else {
                if (!validPassword($password)) throw new RuntimeException('A new account needs a password of at least 8 characters containing a letter and a number.');
                if (!in_array($requestedRole, ['user', 'member', 'admin'], true)) throw new RuntimeException('Choose a valid account role.');
                $duplicate = db()->prepare('SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1');
                $duplicate->execute([$email, $username]);
                if ($duplicate->fetchColumn()) throw new RuntimeException('That email address or username is already in use.');
                if ($hasOccupation) {
                    db()->prepare('INSERT INTO users(username, full_name, email, password_hash, role, email_verified, occupation) VALUES(?,?,?,?,?,1,?)')
                        ->execute([$username, $name, $email, password_hash($password, PASSWORD_DEFAULT), $requestedRole, $occupation]);
                } else {
                    db()->prepare('INSERT INTO users(username, full_name, email, password_hash, role, email_verified) VALUES(?,?,?,?,?,1)')
                        ->execute([$username, $name, $email, password_hash($password, PASSWORD_DEFAULT), $requestedRole]);
                }
                $id = (int)db()->lastInsertId();
                adminAudit('create', 'user', $id, ['role' => $requestedRole]);
                flash('success', 'Account created.');
            }
            redirect('users.php');
        }

        if ($action === 'status' && $id > 0) {
            if ($id === (int)$admin['id']) throw new RuntimeException('Your own administrator account cannot be changed from the status controls.');
            $field = (string)($_POST['field'] ?? '');
            $value = (int)($_POST['value'] ?? 0);
            if (!in_array($field, ['email_verified', 'is_active', 'is_banned'], true) || !in_array($value, [0, 1], true)) {
                throw new RuntimeException('Choose a valid account status action.');
            }
            db()->prepare("UPDATE users SET {$field} = ? WHERE id = ?")->execute([$value, $id]);
            adminAudit('status_update', 'user', $id, [$field => $value]);
            if ($field === 'email_verified' && $value === 1) sendAccountVerifiedEmail($id);
            flash('success', 'User status updated.');
            redirect('users.php');
        }

        if ($action === 'delete' && $id > 0) {
            if ($id === (int)$admin['id']) throw new RuntimeException('You cannot delete the administrator account you are currently using.');
            $deleteUserTokens([$id]);
            db()->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
            adminAudit('delete', 'user', $id);
            flash('success', 'User account deleted.');
            redirect('users.php');
        }

        if ($action === 'bulk') {
            $rawIds = $_POST['user_ids'] ?? [];
            if (!is_array($rawIds)) throw new RuntimeException('Select at least one user.');
            $ids = array_values(array_unique(array_filter(array_map('intval', $rawIds), static fn(int $userId): bool => $userId > 0)));
            if (!$ids) throw new RuntimeException('Select at least one user before applying a bulk action.');
            if (count($ids) > 100) throw new RuntimeException('Bulk actions are limited to 100 accounts at a time.');
            $idMarks = implode(',', array_fill(0, count($ids), '?'));
            $existingStmt = db()->prepare("SELECT id FROM users WHERE id IN ({$idMarks})");
            $existingStmt->execute($ids);
            $ids = array_values(array_unique(array_map('intval', $existingStmt->fetchAll(PDO::FETCH_COLUMN))));
            if (!$ids) throw new RuntimeException('None of the selected accounts still exist. Refresh the list and try again.');
            if (in_array((int)$admin['id'], $ids, true)) throw new RuntimeException('Your own administrator account cannot be included in a bulk action.');
            $bulkAction = (string)($_POST['bulk_action'] ?? '');
            $allowedBulk = ['activate', 'deactivate', 'ban', 'unban', 'verify', 'unverify', 'delete'];
            if (!in_array($bulkAction, $allowedBulk, true)) throw new RuntimeException('Choose a valid bulk action.');

            if ($bulkAction === 'delete') {
                $_SESSION['atacjl_pending_user_delete'] = ['ids' => $ids, 'expires' => time() + 900];
                redirect('users.php?confirm_bulk_delete=1');
            }

            [$field, $value] = match ($bulkAction) {
                'activate' => ['is_active', 1], 'deactivate' => ['is_active', 0],
                'ban' => ['is_banned', 1], 'unban' => ['is_banned', 0],
                'verify' => ['email_verified', 1], 'unverify' => ['email_verified', 0],
            };
            $marks = implode(',', array_fill(0, count($ids), '?'));
            db()->prepare("UPDATE users SET {$field} = ? WHERE id IN ({$marks})")->execute(array_merge([$value], $ids));
            if ($field === 'email_verified' && $value === 1) {
                foreach ($ids as $verifiedId) sendAccountVerifiedEmail($verifiedId);
            }
            adminAudit('bulk_' . $bulkAction, 'users', null, ['user_ids' => $ids, 'count' => count($ids)]);
            flash('success', count($ids) . ' user account(s) updated.');
            redirect('users.php');
        }

        if ($action === 'bulk_delete_confirm') {
            $pending = $_SESSION['atacjl_pending_user_delete'] ?? null;
            if (!is_array($pending) || (int)($pending['expires'] ?? 0) < time()) {
                unset($_SESSION['atacjl_pending_user_delete']);
                throw new RuntimeException('The delete confirmation expired. Please select the accounts again.');
            }
            $ids = array_values(array_unique(array_filter(array_map('intval', (array)($pending['ids'] ?? [])), static fn(int $userId): bool => $userId > 0)));
            if (!$ids || in_array((int)$admin['id'], $ids, true)) throw new RuntimeException('The selected accounts are no longer valid. Please try again.');
            $marks = implode(',', array_fill(0, count($ids), '?'));
            $deleteUserTokens($ids);
            db()->prepare("DELETE FROM users WHERE id IN ({$marks})")->execute($ids);
            unset($_SESSION['atacjl_pending_user_delete']);
            adminAudit('bulk_delete', 'users', null, ['user_ids' => $ids, 'count' => count($ids)]);
            flash('success', count($ids) . ' user account(s) deleted.');
            redirect('users.php');
        }

        if ($action === 'bulk_delete_cancel') {
            unset($_SESSION['atacjl_pending_user_delete']);
            flash('info', 'Bulk deletion cancelled. No accounts were removed.');
            redirect('users.php');
        }
    } catch (Throwable $e) {
        try { if (db()->inTransaction()) db()->rollBack(); } catch (Throwable $rollbackError) { error_log('ATACJL user admin rollback failed: ' . $rollbackError->getMessage()); }
        error_log('ATACJL user admin action failed: ' . $e->getMessage());
        if (($action ?? '') === 'save') $submittedData = $_POST;
        $error = $e instanceof PDOException && (string)$e->getCode() === '23000'
            ? 'That email address or username is already in use.'
            : $e->getMessage();
    }
}

$edit = null;
if (isset($_GET['id'])) {
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([(int)$_GET['id']]);
    $edit = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}
$formData = $edit ?? [];
$isEditingAccount = $edit !== null;
if (is_array($submittedData)) {
    $submittedId = (int)($submittedData['id'] ?? 0);
    $isEditingAccount = $submittedId > 0;
    $formData = [
        'id' => $submittedId,
        'full_name' => (string)($submittedData['full_name'] ?? ''),
        'username' => (string)($submittedData['username'] ?? ''),
        'email' => (string)($submittedData['email'] ?? ''),
        'role' => (string)($submittedData['role'] ?? 'user'),
        'occupation' => (string)($submittedData['occupation'] ?? ''),
    ];
}
$users = db()->query('SELECT id, username, full_name, email, role, email_verified, is_active, is_banned, created_at, last_login FROM users ORDER BY created_at DESC')->fetchAll(PDO::FETCH_ASSOC);
$pendingDeleteUsers = [];
if (isset($_GET['confirm_bulk_delete']) && is_array($pendingBulkDelete)) {
    $pendingIds = array_values(array_unique(array_filter(array_map('intval', (array)($pendingBulkDelete['ids'] ?? [])), static fn(int $userId): bool => $userId > 0)));
    if ($pendingIds) {
        $marks = implode(',', array_fill(0, count($pendingIds), '?'));
        $stmt = db()->prepare("SELECT id, full_name, username, email FROM users WHERE id IN ({$marks}) ORDER BY full_name ASC");
        $stmt->execute($pendingIds);
        $pendingDeleteUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $_SESSION['atacjl_pending_user_delete'] = [
            'ids' => array_map(static fn(array $person): int => (int)$person['id'], $pendingDeleteUsers),
            'expires' => (int)($pendingBulkDelete['expires'] ?? (time() + 900)),
        ];
        $pendingBulkDelete = $_SESSION['atacjl_pending_user_delete'];
    }
}

$pageTitle = 'Users & members';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="section"><div class="container users-admin-page">
  <div class="section-head"><div><p class="eyebrow">COMMUNITY MANAGEMENT</p><h1 class="section-title">Users &amp; members</h1><p class="copy">Manage account details, email verification and access in one place.</p></div><span class="workspace-list-count"><?=count($users)?> <small>accounts</small></span></div>

  <?php if ($error): ?><div class="inline-flash error" role="alert"><?=e($error)?></div><?php endif; ?>

  <?php if (isset($_GET['confirm_bulk_delete']) && is_array($pendingBulkDelete)): ?>
    <section class="bulk-delete-confirmation" aria-labelledby="bulk-delete-title">
      <div><p class="eyebrow">CONFIRM DELETION</p><h2 id="bulk-delete-title">Delete <?=count($pendingDeleteUsers)?> selected account(s)?</h2><p>This permanently removes the selected accounts. This action cannot be undone.</p></div>
      <?php if ($pendingDeleteUsers): ?><ul><?php foreach ($pendingDeleteUsers as $person): ?><li><strong><?=e((string)$person['full_name'])?></strong><span><?=e((string)$person['email'])?></span></li><?php endforeach; ?></ul><?php else: ?><p>No selected accounts remain. You can safely return to the directory.</p><?php endif; ?>
      <div class="bulk-toolbar-actions">
        <form method="post"><?=csrfField()?><input type="hidden" name="action" value="bulk_delete_cancel"><button type="submit" class="btn ghost">Cancel</button></form>
        <?php if ($pendingDeleteUsers): ?><form method="post"><?=csrfField()?><input type="hidden" name="action" value="bulk_delete_confirm"><button type="submit" class="btn coral" data-confirm="Permanently delete these <?=count($pendingDeleteUsers)?> account(s)? This cannot be undone.">Delete permanently</button></form><?php endif; ?>
      </div>
    </section>
  <?php endif; ?>

  <section class="form-shell users-editor-shell" aria-labelledby="account-editor-title">
    <div class="users-editor-heading"><div><p class="eyebrow"><?=$isEditingAccount ? 'ACCOUNT DETAILS' : 'NEW ACCOUNT'?></p><h2 id="account-editor-title"><?=$isEditingAccount ? 'Edit account' : 'Create an account'?></h2><p class="copy"><?=$isEditingAccount ? 'Update the selected account. Changing an email address resets its verification status and sends a fresh verification link.' : 'Create a user, member or administrator account.'?></p></div>
      <?php if ($isEditingAccount): ?><a class="btn ghost" href="users.php">Cancel editing</a><?php endif; ?>
    </div>
    <form method="post" data-disable-on-submit><?=csrfField()?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($formData['id'] ?? 0) ?>">
      <div class="users-account-form-grid">
        <div class="field"><label for="user-full-name">Full name</label><input id="user-full-name" name="full_name" value="<?=e((string)($formData['full_name'] ?? ''))?>" maxlength="150" autocomplete="name" required></div>
        <div class="field"><label for="user-username">Username</label><input id="user-username" name="username" value="<?=e((string)($formData['username'] ?? ''))?>" maxlength="80" autocomplete="username" required></div>
        <div class="field"><label for="user-email">Email address</label><input id="user-email" type="email" name="email" value="<?=e((string)($formData['email'] ?? ''))?>" maxlength="150" autocomplete="email" required><small class="help">Use a valid, unused address. If it changes, the account must verify the new address.</small></div>
        <div class="field"><label for="user-role">Account role</label>
          <?php if ($isEditingAccount && (int)($formData['id'] ?? 0) === (int)$admin['id']): ?><input id="user-role" value="Administrator (locked for your own account)" disabled><input type="hidden" name="role" value="admin"><?php else: ?>
            <select id="user-role" name="role"><option value="user" <?=($formData['role'] ?? 'user') === 'user' ? 'selected' : ''?>>User</option><option value="member" <?=($formData['role'] ?? '') === 'member' ? 'selected' : ''?>>Member</option><option value="admin" <?=($formData['role'] ?? '') === 'admin' ? 'selected' : ''?>>Administrator</option></select>
          <?php endif; ?>
        </div>
        <div class="field"><label for="user-password">New password <span class="field-optional"><?=$isEditingAccount ? 'Optional' : 'Required'?></span></label><input id="user-password" type="password" name="password" autocomplete="new-password" <?=$isEditingAccount ? '' : 'required'?>><small class="help"><?=$isEditingAccount ? 'Leave blank to keep the current password.' : 'At least 8 characters, including a letter and a number.'?></small></div>
        <?php if ($hasOccupation): ?><div class="field"><label for="user-occupation">Occupation <span class="field-optional">Optional</span></label><input id="user-occupation" name="occupation" maxlength="150" value="<?=e((string)($formData['occupation'] ?? ''))?>" placeholder="e.g. Student, Designer, Teacher"></div><?php endif; ?>
      </div>
      <div class="users-editor-actions"><button class="btn primary" type="submit"><?=$isEditingAccount ? 'Save account changes' : 'Create account'?></button><?php if ($isEditingAccount): ?><a href="users.php" class="btn ghost">Discard</a><?php endif; ?></div>
    </form>
  </section>

  <section class="users-directory-section" aria-labelledby="users-list-title">
    <div class="users-directory-heading"><div><p class="eyebrow">ACCOUNT DIRECTORY</p><h2 id="users-list-title">All accounts</h2><p class="copy">Select multiple accounts to verify, activate, suspend or delete them together.</p></div></div>
    <form id="bulk-users-form" method="post" class="bulk-users-form"><?=csrfField()?><input type="hidden" name="action" value="bulk">
      <div class="bulk-users-toolbar">
        <div class="bulk-users-selection"><label for="bulk-user-action">With selected</label><select id="bulk-user-action" name="bulk_action" required><option value="">Choose an action</option><option value="activate">Activate accounts</option><option value="deactivate">Deactivate accounts</option><option value="verify">Mark email as verified</option><option value="unverify">Mark email as pending</option><option value="ban">Ban accounts</option><option value="unban">Lift account bans</option><option value="delete">Delete accounts…</option></select><button type="submit" class="btn primary">Apply</button></div>
        <span class="bulk-selection-count" data-bulk-selection-count aria-live="polite">0 selected</span>
      </div>
    </form>
    <div class="table-wrap users-table-wrap"><table class="users-table"><thead><tr><th class="users-select-column"><input type="checkbox" data-select-all-users aria-label="Select all accounts on this page" form="bulk-users-form"></th><th>User</th><th>Role</th><th>Email</th><th>Account status</th><th>Actions</th></tr></thead><tbody>
      <?php foreach ($users as $person): $personId = (int)$person['id']; $isCurrentAdmin = $personId === (int)$admin['id']; ?>
        <tr>
          <td class="users-select-column"><input type="checkbox" class="user-row-select" name="user_ids[]" value="<?=$personId?>" aria-label="Select <?=e((string)$person['full_name'])?>" form="bulk-users-form" <?=$isCurrentAdmin ? 'disabled title="Your current administrator account is protected"' : ''?>></td>
          <td><div class="user-identity"><strong><?=e((string)$person['full_name'])?></strong><small><?=e((string)($person['username'] ?? 'No username'))?></small></div></td>
          <td><span class="pill"><?=e(ucfirst((string)$person['role']))?></span></td>
          <td><div class="user-email-cell"><span><?=e((string)$person['email'])?></span><small class="status-chip <?=((int)$person['email_verified']) ? 'status-approved' : 'status-pending'?>"><?=((int)$person['email_verified']) ? 'Verified' : 'Pending verification'?></small></div></td>
          <td><div class="user-status-stack"><span class="status-chip <?=((int)$person['is_active']) ? 'status-active' : 'status-draft'?>"><?=((int)$person['is_active']) ? 'Active' : 'Inactive'?></span><?php if ((int)$person['is_banned']): ?><span class="status-chip status-rejected">Banned</span><?php endif; ?></div></td>
          <td><div class="user-row-actions"><a class="btn ghost" href="users.php?id=<?=$personId?>">Edit</a>
            <?php if (!$isCurrentAdmin): ?><details class="user-more-actions"><summary aria-label="More actions for <?=e((string)$person['full_name'])?>">More <span aria-hidden="true">⌄</span></summary><div class="user-more-actions-menu">
              <?php foreach ([['email_verified', (int)$person['email_verified'] ? 0 : 1, (int)$person['email_verified'] ? 'Mark email pending' : 'Verify email'], ['is_active', (int)$person['is_active'] ? 0 : 1, (int)$person['is_active'] ? 'Deactivate account' : 'Activate account'], ['is_banned', (int)$person['is_banned'] ? 0 : 1, (int)$person['is_banned'] ? 'Lift ban' : 'Ban account']] as [$field, $value, $label]): ?>
                <form method="post"><?=csrfField()?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?=$personId?>"><input type="hidden" name="field" value="<?=e($field)?>"><input type="hidden" name="value" value="<?=$value?>"><button type="submit" class="user-menu-action"><?=e($label)?></button></form>
              <?php endforeach; ?>
              <form method="post"><?=csrfField()?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$personId?>"><button type="submit" data-confirm="Delete this account permanently?" class="user-menu-action is-danger">Delete account</button></form>
            </div></details><?php else: ?><span class="current-admin-label">You</span><?php endif; ?>
          </div></td>
        </tr>
      <?php endforeach; ?>
    </tbody></table></div>
  </section>
</div></section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
