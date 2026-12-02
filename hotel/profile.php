<?php
require __DIR__ . '/config.php';
$u = require_role(['ADMIN', 'STAFF', 'CUSTOMER']);
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        if (($_POST['action'] ?? '') === 'profile') {
            $name = trim($_POST['full_name'] ?? ''); $phone = trim($_POST['phone'] ?? '');
            if ($name === '') throw new RuntimeException('Name is required.');
            $pdo->prepare('UPDATE users SET full_name = ?, phone = ? WHERE user_id = ?')->execute([$name, $phone !== '' ? $phone : null, $u['id']]);
            $_SESSION['user']['name'] = $name;
            flash('ok', 'Profile updated.');
        } else {
            $s = $pdo->prepare('SELECT password_hash FROM users WHERE user_id = ?'); $s->execute([$u['id']]);
            $new = $_POST['new_password'] ?? '';
            if (!password_verify($_POST['current_password'] ?? '', (string)$s->fetchColumn())) throw new RuntimeException('Current password is wrong.');
            if (strlen($new) < 6) throw new RuntimeException('New password must be at least 6 characters.');
            if ($new !== ($_POST['confirm'] ?? '')) throw new RuntimeException('New passwords do not match.');
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')->execute([password_hash($new, PASSWORD_BCRYPT), $u['id']]);
            flash('ok', 'Password changed.');
        }
    } catch (Throwable $e) { flash('err', err_msg($e)); }
    redirect(url('profile.php'));
}
$s = $pdo->prepare('SELECT * FROM users WHERE user_id = ?'); $s->execute([$u['id']]); $me = $s->fetch();
page_header('My Profile');
?>
<div class="two">
  <div class="card"><h2>Personal details</h2>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="profile">
      <label>Full name</label><input name="full_name" value="<?= e($me['full_name']) ?>" required>
      <label>Email (cannot be changed)</label><input value="<?= e($me['email']) ?>" disabled>
      <label>Phone</label><input name="phone" value="<?= e($me['phone']) ?>">
      <p><button>Save profile</button></p>
    </form></div>
  <div class="card"><h2>Change password</h2>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="password">
      <label>Current password</label><input type="password" name="current_password" required>
      <label>New password</label><input type="password" name="new_password" required>
      <label>Confirm new password</label><input type="password" name="confirm" required>
      <p><button>Change password</button></p>
    </form></div>
</div>
<?php page_footer();
