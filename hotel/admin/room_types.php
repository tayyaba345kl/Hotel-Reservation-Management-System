<?php
require __DIR__ . '/../config.php';
$u = require_role(['ADMIN']);
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        if (($_POST['action'] ?? '') === 'save') {
            $id = (int)($_POST['id'] ?? 0); $name = trim($_POST['type_name'] ?? ''); $desc = trim($_POST['description'] ?? '');
            $cap = (int)($_POST['capacity'] ?? 0); $price = (float)($_POST['base_price'] ?? 0);
            if ($name === '') throw new RuntimeException('Type name is required.');
            if ($id) $pdo->prepare('UPDATE room_types SET type_name = ?, description = ?, capacity = ?, base_price = ? WHERE room_type_id = ?')->execute([$name, $desc !== '' ? $desc : null, $cap, $price, $id]);
            else $pdo->prepare('INSERT INTO room_types (type_name, description, capacity, base_price) VALUES (?,?,?,?)')->execute([$name, $desc !== '' ? $desc : null, $cap, $price]);
            flash('ok', 'Room type saved.');
        } else {
            $pdo->prepare('DELETE FROM room_types WHERE room_type_id = ?')->execute([(int)($_POST['id'] ?? 0)]);
            flash('ok', 'Room type deleted.');
        }
    } catch (Throwable $e) { flash('err', err_msg($e)); }
    redirect(url('admin/room_types.php'));
}
$edit = null;
if (isset($_GET['edit'])) { $s = $pdo->prepare('SELECT * FROM room_types WHERE room_type_id = ?'); $s->execute([(int)$_GET['edit']]); $edit = $s->fetch() ?: null; }
$rows = $pdo->query('SELECT rt.*, (SELECT COUNT(*) FROM rooms rm WHERE rm.room_type_id = rt.room_type_id) AS room_count FROM room_types rt ORDER BY base_price')->fetchAll();
page_header('Room Types');
?>
<div class="card"><h2><?= $edit ? 'Edit room type' : 'Add room type' ?></h2>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= $edit['room_type_id'] ?? 0 ?>">
    <div class="row">
      <div><label>Name</label><input name="type_name" value="<?= e($edit['type_name'] ?? '') ?>" required></div>
      <div><label>Capacity (1-12)</label><input type="number" min="1" max="12" name="capacity" value="<?= e($edit['capacity'] ?? 2) ?>" required></div>
      <div><label>Base price / night</label><input type="number" step="0.01" min="1" name="base_price" value="<?= e($edit['base_price'] ?? '') ?>" required></div>
    </div>
    <label>Description</label><input name="description" maxlength="500" value="<?= e($edit['description'] ?? '') ?>">
    <p><button>Save</button> <?php if ($edit): ?><a class="btn gray" href="<?= url('admin/room_types.php') ?>">Cancel</a><?php endif; ?></p>
  </form></div>
<div class="card"><div class="tw"><table><tr><th>ID</th><th>Name</th><th>Description</th><th>Capacity</th><th>Price</th><th>Rooms</th><th></th></tr>
  <?php foreach ($rows as $r): ?><tr><td><?= $r['room_type_id'] ?></td><td><b><?= e($r['type_name']) ?></b></td><td><?= e($r['description']) ?></td><td><?= $r['capacity'] ?></td><td><?= money($r['base_price']) ?></td><td><?= $r['room_count'] ?></td>
    <td><a class="btn small" href="<?= url('admin/room_types.php?edit=' . $r['room_type_id']) ?>">Edit</a>
      <form class="inline" method="post" onsubmit="return confirm('Delete this room type?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['room_type_id'] ?>"><button class="small red">Delete</button></form></td></tr>
  <?php endforeach; ?></table></div></div>
<?php page_footer();
