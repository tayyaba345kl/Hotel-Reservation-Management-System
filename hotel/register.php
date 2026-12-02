<?php
require __DIR__ . '/config.php';
if (user()) redirect(home_url(user()['role']));
$f = ['full_name' => '', 'email' => '', 'phone' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($f as $k => $v) $f[$k] = trim($_POST[$k] ?? '');
    $p1 = $_POST['password'] ?? '';
    $p2 = $_POST['confirm'] ?? '';
    if ($f['full_name'] === '' || !filter_var($f['email'], FILTER_VALIDATE_EMAIL)) {
        flash('err', 'Enter your full name and a valid email.');
    } elseif (strlen($p1) < 6) {
        flash('err', 'Password must be at least 6 characters.');
    } elseif ($p1 !== $p2) {
        flash('err', 'Passwords do not match.');
    } else {
        try {
            db()->prepare("INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (?,?,?,?, 'CUSTOMER')")
                ->execute([$f['full_name'], strtolower($f['email']), $f['phone'] !== '' ? $f['phone'] : null, password_hash($p1, PASSWORD_BCRYPT)]);
            flash('ok', 'Account created. Please login.');
            redirect(url('login.php?role=CUSTOMER'));
        } catch (PDOException $e) {
            flash('err', db_error($e));
        }
    }
}
page_header('Create customer account');
?>
<div class="auth"><div class="card">
  <form method="post">
    <?= csrf_field() ?>
    <label>Full name</label><input name="full_name" value="<?= e($f['full_name']) ?>" required>
    <label>Email</label><input type="email" name="email" value="<?= e($f['email']) ?>" required>
    <label>Phone (optional)</label><input name="phone" value="<?= e($f['phone']) ?>">
    <label>Password (min 6 characters)</label><input type="password" name="password" required>
    <label>Confirm password</label><input type="password" name="confirm" required>
    <p><button type="submit">Register</button> <a href="<?= url('login.php') ?>">Back to login</a></p>
  </form>
</div></div>
<?php page_footer();
