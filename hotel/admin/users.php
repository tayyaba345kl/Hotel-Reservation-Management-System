<?php
require __DIR__ . '/../config.php';
$u = require_role(['ADMIN']);
$pdo = db();
$roles = ['ADMIN', 'STAFF', 'CUSTOMER'];
$stats = ['ACTIVE', 'INACTIVE', 'BLOCKED'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $a = $_POST['action'] ?? '';
    try {
        if ($a === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            $name = trim($_POST['full_name'] ?? ''); $email = strtolower(trim($_POST['email'] ?? '')); $phone = trim($_POST['phone'] ?? '');
            $role = $_POST['role'] ?? ''; $status = $_POST['account_status'] ?? ''; $pass = $_POST['password'] ?? '';
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Enter a name and a valid email.');
            if (!in_array($role, $roles, true) || !in_array($status, $stats, true)) throw new RuntimeException('Invalid role or status.');
            if ($id === 0) {
                if (strlen($pass) < 6) throw new RuntimeException('Password must be at least 6 characters.');
                $pdo->prepare('INSERT INTO users (full_name, email, phone, password_hash, role, account_status) VALUES (?,?,?,?,?,?)')
                    ->execute([$name, $email, $phone !== '' ? $phone : null, password_hash($pass, PASSWORD_BCRYPT), $role, $status]);
                $id = (int)$pdo->lastInsertId();
            } else {
                if ($id === (int)$u['id'] && ($role !== 'ADMIN' || $status !== 'ACTIVE')) throw new RuntimeException('You cannot demote or deactivate your own account.');
                $pdo->prepare('UPDATE users SET full_name = ?, email = ?, phone = ?, role = ?, account_status = ? WHERE user_id = ?')
                    ->execute([$name, $email, $phone !== '' ? $phone : null, $role, $status, $id]);
                if ($pass !== '') {
                    if (strlen($pass) < 6) throw new RuntimeException('New password must be at least 6 characters.');
                    $pdo->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')->execute([password_hash($pass, PASSWORD_BCRYPT), $id]);
                }
            }
            if ($role === 'STAFF') {
                $hire = trim($_POST['hire_date'] ?? ''); $sal = trim($_POST['salary'] ?? '');
                $pdo->prepare('INSERT INTO staff_profiles (user_id, job_title, hire_date, salary) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE job_title = VALUES(job_title), hire_date = VALUES(hire_date), salary = VALUES(salary)')
                    ->execute([$id, trim($_POST['job_title'] ?? '') ?: 'Staff', valid_date($hire) ? $hire : null, $sal !== '' ? $sal : null]);
            }
            audit($pdo, $u['id'], 'USER_SAVED', 'users', $id, $email . ' / ' . $role);
            flash('ok', 'User saved.');
        } elseif ($a === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id === (int)$u['id']) throw new RuntimeException('You cannot delete your own account.');
            $pdo->beginTransaction();
            try {
                $pdo->prepare('DELETE FROM staff_profiles WHERE user_id = ?')->execute([$id]);
                $pdo->prepare('DELETE FROM users WHERE user_id = ?')->execute([$id]);
                $pdo->commit();
                flash('ok', 'User deleted.');
            } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
        }
    } catch (Throwable $e) { flash('err', err_msg($e)); }
    redirect(url('admin/users.php'));
}
$edit = null;
if (isset($_GET['edit'])) {
    $s = $pdo->prepare('SELECT u.*, sp.job_title, sp.hire_date, sp.salary FROM users u LEFT JOIN staff_profiles sp ON sp.user_id = u.user_id WHERE u.user_id = ?');
    $s->execute([(int)$_GET['edit']]); $edit = $s->fetch() ?: null;
}
$filter = $_GET['role'] ?? '';
$sql = 'SELECT u.*, sp.job_title FROM users u LEFT JOIN staff_profiles sp ON sp.user_id = u.user_id';
$par = [];
if (in_array($filter, $roles, true)) { $sql .= ' WHERE u.role = ?'; $par[] = $filter; }
$s = $pdo->prepare($sql . ' ORDER BY u.role, u.full_name'); $s->execute($par); $rows = $s->fetchAll();
page_header('Users');
?>
<div class="card"><h2><?= $edit ? 'Edit user #' . $edit['user_id'] : 'Add user' ?></h2>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= $edit['user_id'] ?? 0 ?>">
    <div class="row">
      <div><label>Full name</label><input name="full_name" value="<?= e($edit['full_name'] ?? '') ?>" required></div>
      <div><label>Email</label><input type="email" name="email" value="<?= e($edit['email'] ?? '') ?>" required></div>
      <div><label>Phone</label><input name="phone" value="<?= e($edit['phone'] ?? '') ?>"></div>
      <div><label>Role</label><select name="role"><?= opts($roles, $edit['role'] ?? 'CUSTOMER') ?></select></div>
      <div><label>Status</label><select name="account_status"><?= opts($stats, $edit['account_status'] ?? 'ACTIVE') ?></select></div>
      <div><label><?= $edit ? 'New password (leave blank to keep)' : 'Password' ?></label><input type="password" name="password" <?= $edit ? '' : 'required' ?>></div>
    </div>
    <p class="muted" style="margin-bottom:0">Staff only:</p>
    <div class="row">
      <div><label>Job title</label><input name="job_title" value="<?= e($edit['job_title'] ?? '') ?>"></div>
      <div><label>Hire date</label><input type="date" name="hire_date" value="<?= e($edit['hire_date'] ?? '') ?>"></div>
      <div><label>Salary</label><input type="number" step="0.01" min="0" name="salary" value="<?= e($edit['salary'] ?? '') ?>"></div>
    </div>
    <p><button>Save user</button> <?php if ($edit): ?><a class="btn gray" href="<?= url('admin/users.php') ?>">Cancel</a><?php endif; ?></p>
  </form>
</div>
<div class="card"><form method="get" class="row"><div><label>Show role</label><select name="role"><option value="">All</option><?= opts($roles, $filter) ?></select></div><div><button>Filter</button></div></form></div>
<div class="card"><div class="tw"><table>
  <tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Status</th><th>Job title</th><th>Created</th><th></th></tr>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= $r['user_id'] ?></td><td><?= e($r['full_name']) ?></td><td><?= e($r['email']) ?></td><td><?= e($r['phone'] ?: '-') ?></td><td><?= e($r['role']) ?></td><td><?= badge($r['account_status']) ?></td><td><?= e($r['job_title'] ?: '-') ?></td><td><?= e(substr($r['created_at'], 0, 10)) ?></td>
      <td><a class="btn small" href="<?= url('admin/users.php?edit=' . $r['user_id']) ?>">Edit</a>
        <?php if ($r['user_id'] != $u['id']): ?><form class="inline" method="post" onsubmit="return confirm('Delete this user?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['user_id'] ?>"><button class="small red">Delete</button></form><?php endif; ?></td></tr>
  <?php endforeach; ?>
</table></div></div>
<?php page_footer();
