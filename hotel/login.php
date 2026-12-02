<?php
require __DIR__ . '/config.php';
if (user()) redirect(home_url(user()['role']));
$role = strtoupper($_GET['role'] ?? $_POST['role'] ?? 'CUSTOMER');
if (!in_array($role, ['ADMIN', 'STAFF', 'CUSTOMER'], true)) $role = 'CUSTOMER';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass  = $_POST['password'] ?? '';
    $s = db()->prepare('SELECT * FROM users WHERE email = ?');
    $s->execute([$email]);
    $u = $s->fetch();
    if (!$u || !password_verify($pass, $u['password_hash'])) {
        flash('err', 'Wrong email or password.');
    } elseif ($u['role'] !== $role) {
        flash('err', 'This account is not a ' . strtolower($role) . ' account. Please use the correct login tab.');
    } elseif ($u['account_status'] !== 'ACTIVE') {
        flash('err', 'Your account is ' . strtolower($u['account_status']) . '. Please contact the hotel.');
    } else {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$u['user_id'], 'name' => $u['full_name'], 'role' => $u['role']];
        redirect(home_url($u['role']));
    }
}
page_header(ucfirst(strtolower($role)) . ' Login');
?>
<div class="auth">
  <div class="tabs">
    <?php foreach (['CUSTOMER' => 'Customer', 'STAFF' => 'Staff', 'ADMIN' => 'Admin'] as $k => $v): ?>
      <a class="<?= $k === $role ? 'on' : '' ?>" href="<?= url('login.php?role=' . $k) ?>"><?= $v ?></a>
    <?php endforeach; ?>
  </div>
  <div class="card">
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="role" value="<?= e($role) ?>">
      <label>Email</label><input type="email" name="email" required autofocus>
      <label>Password</label><input type="password" name="password" required>
      <p><button type="submit">Login as <?= e(ucfirst(strtolower($role))) ?></button></p>
    </form>
    <?php if ($role === 'CUSTOMER'): ?><p class="muted">No account? <a href="<?= url('register.php') ?>">Register here</a></p><?php endif; ?>
  </div>
  
</div>
<?php page_footer();
