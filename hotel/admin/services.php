<?php
require __DIR__ . '/../config.php';
$u = require_role(['ADMIN']);
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        if (($_POST['action'] ?? '') === 'save') {
            $id = (int)($_POST['id'] ?? 0); $name = trim($_POST['service_name'] ?? ''); $desc = trim($_POST['description'] ?? '');
            $price = (float)($_POST['price'] ?? 0); $act = isset($_POST['is_active']) ? 1 : 0;
            if ($name === '') throw new RuntimeException('Service name is required.');
            if ($id) $pdo->prepare('UPDATE services SET service_name = ?, description = ?, price = ?, is_active = ? WHERE service_id = ?')->execute([$name, $desc !== '' ? $desc : null, $price, $act, $id]);
            else $pdo->prepare('INSERT INTO services (service_name, description, price, is_active) VALUES (?,?,?,?)')->execute([$name, $desc !== '' ? $desc : null, $price, $act]);
            flash('ok', 'Service saved.');
        } else {
            $pdo->prepare('DELETE FROM services WHERE service_id = ?')->execute([(int)($_POST['id'] ?? 0)]);
            flash('ok', 'Service deleted.');
        }
    } catch (Throwable $e) { flash('err', err_msg($e)); }
    redirect(url('admin/services.php'));
}
$edit = null;
if (isset($_GET['edit'])) { $s = $pdo->prepare('SELECT * FROM services WHERE service_id = ?'); $s->execute([(int)$_GET['edit']]); $edit = $s->fetch() ?: null; }
$rows = $pdo->query('SELECT * FROM services ORDER BY service_name')->fetchAll();
page_header('Services');
?>
<div class="card"><h2><?= $edit ? 'Edit service' : 'Add service' ?></h2>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= $edit['service_id'] ?? 0 ?>">
    <div class="row">
      <div><label>Name</label><input name="service_name" value="<?= e($edit['service_name'] ?? '') ?>" required></div>
      <div><label>Price</label><input type="number" step="0.01" min="0" name="price" value="<?= e($edit['price'] ?? '') ?>" required></div>
      <div><label>Description</label><input name="description" value="<?= e($edit['description'] ?? '') ?>"></div>
      <div><label><input type="checkbox" name="is_active" <?= !$edit || $edit['is_active'] ? 'checked' : '' ?>> Active</label></div>
    </div>
    <p><button>Save</button> <?php if ($edit): ?><a class="btn gray" href="<?= url('admin/services.php') ?>">Cancel</a><?php endif; ?></p>
  </form></div>
<div class="card"><div class="tw"><table><tr><th>ID</th><th>Name</th><th>Description</th><th>Price</th><th>Active</th><th></th></tr>
  <?php foreach ($rows as $r): ?><tr><td><?= $r['service_id'] ?></td><td><b><?= e($r['service_name']) ?></b></td><td><?= e($r['description']) ?></td><td><?= money($r['price']) ?></td><td><?= $r['is_active'] ? badge('ACTIVE') : badge('INACTIVE') ?></td>
    <td><a class="btn small" href="<?= url('admin/services.php?edit=' . $r['service_id']) ?>">Edit</a>
      <form class="inline" method="post" onsubmit="return confirm('Delete this service?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['service_id'] ?>"><button class="small red">Delete</button></form></td></tr>
  <?php endforeach; ?></table></div></div>
<?php page_footer();
