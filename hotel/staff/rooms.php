<?php
require __DIR__ . '/../config.php';
$u = require_role(['STAFF', 'ADMIN']);
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        if (!in_array($_POST['status'] ?? '', ['AVAILABLE', 'MAINTENANCE', 'INACTIVE'], true)) throw new RuntimeException('Invalid status.');
        $notes = trim($_POST['notes'] ?? '');
        $pdo->prepare('UPDATE rooms SET status = ?, notes = ? WHERE room_id = ?')->execute([$_POST['status'], $notes !== '' ? $notes : null, (int)($_POST['room_id'] ?? 0)]);
        audit($pdo, $u['id'], 'ROOM_STATUS', 'rooms', (int)$_POST['room_id'], 'Status: ' . $_POST['status']);
        flash('ok', 'Room updated.');
    } catch (Throwable $e) { flash('err', err_msg($e)); }
    redirect(url('staff/rooms.php'));
}
$rows = $pdo->query("SELECT rm.*, rt.type_name, rt.capacity, rt.base_price,
    (SELECT r.booking_code FROM reservation_rooms rr JOIN reservations r ON r.reservation_id = rr.reservation_id WHERE rr.room_id = rm.room_id AND r.status = 'CHECKED_IN' LIMIT 1) AS occupied_by
    FROM rooms rm JOIN room_types rt ON rt.room_type_id = rm.room_type_id ORDER BY rm.room_number")->fetchAll();
page_header('Rooms');
?>
<div class="card"><div class="tw"><table>
  <tr><th>Room</th><th>Type</th><th>Floor</th><th>Capacity</th><th>Rate</th><th>Occupied now</th><th>Status &amp; notes</th></tr>
  <?php foreach ($rows as $r): ?>
    <tr><td><b><?= e($r['room_number']) ?></b></td><td><?= e($r['type_name']) ?></td><td><?= e($r['floor_no']) ?></td><td><?= e($r['capacity']) ?></td><td><?= money($r['base_price']) ?></td>
      <td><?= $r['occupied_by'] ? '<span class="badge st-CHECKED_IN">' . e($r['occupied_by']) . '</span>' : '<span class="muted">vacant</span>' ?></td>
      <td><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="room_id" value="<?= $r['room_id'] ?>">
        <select name="status" style="width:auto"><?= opts(['AVAILABLE', 'MAINTENANCE', 'INACTIVE'], $r['status']) ?></select>
        <input name="notes" value="<?= e($r['notes']) ?>" placeholder="notes" style="width:180px"> <button class="small">Save</button></form></td></tr>
  <?php endforeach; ?>
</table></div></div>
<?php page_footer();
