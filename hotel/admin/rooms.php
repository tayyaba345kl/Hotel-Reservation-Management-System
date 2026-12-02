<?php
require __DIR__ . '/../config.php';
$u = require_role(['ADMIN']);
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        if (($_POST['action'] ?? '') === 'save') {
            $id = (int)($_POST['id'] ?? 0); $num = trim($_POST['room_number'] ?? ''); $type = (int)($_POST['room_type_id'] ?? 0);
            $floor = trim($_POST['floor_no'] ?? ''); $status = $_POST['status'] ?? ''; $notes = trim($_POST['notes'] ?? '');
            if ($num === '' || !$type) throw new RuntimeException('Room number and type are required.');
            if (!in_array($status, ['AVAILABLE', 'MAINTENANCE', 'INACTIVE'], true)) throw new RuntimeException('Invalid status.');
            $par = [$num, $type, $floor !== '' ? (int)$floor : null, $status, $notes !== '' ? $notes : null];
            if ($id) $pdo->prepare('UPDATE rooms SET room_number = ?, room_type_id = ?, floor_no = ?, status = ?, notes = ? WHERE room_id = ?')->execute(array_merge($par, [$id]));
            else $pdo->prepare('INSERT INTO rooms (room_number, room_type_id, floor_no, status, notes) VALUES (?,?,?,?,?)')->execute($par);
            flash('ok', 'Room saved.');
        } else {
            $pdo->prepare('DELETE FROM rooms WHERE room_id = ?')->execute([(int)($_POST['id'] ?? 0)]);
            flash('ok', 'Room deleted.');
        }
    } catch (Throwable $e) { flash('err', err_msg($e)); }
    redirect(url('admin/rooms.php'));
}
$edit = null;
if (isset($_GET['edit'])) { $s = $pdo->prepare('SELECT * FROM rooms WHERE room_id = ?'); $s->execute([(int)$_GET['edit']]); $edit = $s->fetch() ?: null; }
$types = $pdo->query('SELECT room_type_id, type_name FROM room_types ORDER BY type_name')->fetchAll();
$rows = $pdo->query('SELECT * FROM vw_room_inventory ORDER BY room_number')->fetchAll();
page_header('Rooms');
?>
<div class="card"><h2><?= $edit ? 'Edit room' : 'Add room' ?></h2>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= $edit['room_id'] ?? 0 ?>">
    <div class="row">
      <div><label>Room number</label><input name="room_number" maxlength="10" value="<?= e($edit['room_number'] ?? '') ?>" required></div>
      <div><label>Type</label><select name="room_type_id"><?php foreach ($types as $t): ?><option value="<?= $t['room_type_id'] ?>" <?= ($edit['room_type_id'] ?? 0) == $t['room_type_id'] ? 'selected' : '' ?>><?= e($t['type_name']) ?></option><?php endforeach; ?></select></div>
      <div><label>Floor</label><input type="number" name="floor_no" value="<?= e($edit['floor_no'] ?? '') ?>"></div>
      <div><label>Status</label><select name="status"><?= opts(['AVAILABLE', 'MAINTENANCE', 'INACTIVE'], $edit['status'] ?? 'AVAILABLE') ?></select></div>
      <div><label>Notes</label><input name="notes" value="<?= e($edit['notes'] ?? '') ?>"></div>
    </div>
    <p><button>Save</button> <?php if ($edit): ?><a class="btn gray" href="<?= url('admin/rooms.php') ?>">Cancel</a><?php endif; ?></p>
  </form></div>
<div class="card"><div class="tw"><table><tr><th>Room</th><th>Type</th><th>Capacity</th><th>Price</th><th>Floor</th><th>Status</th><th></th></tr>
  <?php foreach ($rows as $r): ?><tr><td><b><?= e($r['room_number']) ?></b></td><td><?= e($r['type_name']) ?></td><td><?= $r['capacity'] ?></td><td><?= money($r['base_price']) ?></td><td><?= e($r['floor_no']) ?></td><td><?= badge($r['status']) ?></td>
    <td><a class="btn small" href="<?= url('admin/rooms.php?edit=' . $r['room_id']) ?>">Edit</a>
      <form class="inline" method="post" onsubmit="return confirm('Delete this room?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['room_id'] ?>"><button class="small red">Delete</button></form></td></tr>
  <?php endforeach; ?></table></div></div>
<?php page_footer();
