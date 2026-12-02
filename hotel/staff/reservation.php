<?php
require __DIR__ . '/../config.php';
$u = require_role(['STAFF', 'ADMIN']);
$pdo = db();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$sel = 'SELECT r.*, c.full_name, c.email, c.phone, h.full_name AS handler, fn_reservation_total(r.reservation_id) AS total, fn_nights(r.check_in, r.check_out) AS nights
        FROM reservations r JOIN users c ON c.user_id = r.customer_id LEFT JOIN users h ON h.user_id = r.handled_by WHERE r.reservation_id = ?';
$s = $pdo->prepare($sel); $s->execute([$id]); $r = $s->fetch();
if (!$r) { flash('err', 'Reservation not found.'); redirect(url('staff/reservations.php')); }
$active = ['PENDING', 'CONFIRMED', 'CHECKED_IN'];
$allStatus = ['PENDING', 'CONFIRMED', 'CHECKED_IN', 'CHECKED_OUT', 'CANCELLED', 'REJECTED'];
$next = ['PENDING' => ['CONFIRMED', 'REJECTED', 'CANCELLED'], 'CONFIRMED' => ['CHECKED_IN', 'CANCELLED'], 'CHECKED_IN' => ['CHECKED_OUT'], 'CHECKED_OUT' => [], 'CANCELLED' => [], 'REJECTED' => []];
$allowed = $u['role'] === 'ADMIN' ? array_values(array_diff($allStatus, [$r['status']])) : $next[$r['status']];
$locked = in_array($r['status'], ['CHECKED_OUT', 'CANCELLED', 'REJECTED'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $a = $_POST['action'] ?? '';
    try {
        if ($a === 'status') {
            $new = $_POST['status'] ?? '';
            if (!in_array($new, $allowed, true)) throw new RuntimeException('That status change is not allowed.');
            $rc = $pdo->prepare('SELECT room_id FROM reservation_rooms WHERE reservation_id = ?'); $rc->execute([$id]);
            $rids = $rc->fetchAll(PDO::FETCH_COLUMN);
            if (in_array($new, ['CONFIRMED', 'CHECKED_IN'], true) && !$rids) throw new RuntimeException('Assign at least one room first.');
            if (in_array($new, $active, true) && !in_array($r['status'], $active, true)) {
                foreach ($rids as $rid) if (!room_free($pdo, (int)$rid, $r['check_in'], $r['check_out'], $id)) throw new RuntimeException('A room is no longer free for these dates.');
            }
            call_proc($pdo, 'CALL sp_update_reservation_status(?,?,?)', [$id, $new, $u['id']]);
            flash('ok', 'Status changed to ' . str_replace('_', ' ', $new) . '.');
        } elseif ($a === 'update') {
            if ($locked) throw new RuntimeException('This reservation can no longer be edited.');
            update_reservation_details($pdo, $id, $_POST['check_in'] ?? '', $_POST['check_out'] ?? '', (int)($_POST['adults'] ?? 0), (int)($_POST['children'] ?? 0), trim($_POST['special_request'] ?? ''), false);
            audit($pdo, $u['id'], 'BOOKING_EDITED', 'reservations', $id, 'Edited by ' . $u['role']);
            flash('ok', 'Reservation updated.');
        } elseif ($a === 'add_room') {
            if ($locked) throw new RuntimeException('This reservation can no longer be changed.');
            $q = $pdo->prepare('SELECT rm.status, rt.base_price FROM rooms rm JOIN room_types rt ON rt.room_type_id = rm.room_type_id WHERE rm.room_id = ?');
            $q->execute([(int)($_POST['room_id'] ?? 0)]); $rm = $q->fetch();
            if (!$rm || $rm['status'] !== 'AVAILABLE') throw new RuntimeException('That room is not available.');
            $pdo->prepare('INSERT INTO reservation_rooms (reservation_id, room_id, nightly_rate) VALUES (?,?,?)')->execute([$id, (int)$_POST['room_id'], $rm['base_price']]);
            flash('ok', 'Room added.');
        } elseif ($a === 'del_room') {
            if ($locked) throw new RuntimeException('This reservation can no longer be changed.');
            $cnt = $pdo->prepare('SELECT COUNT(*) FROM reservation_rooms WHERE reservation_id = ?'); $cnt->execute([$id]);
            if (in_array($r['status'], ['CONFIRMED', 'CHECKED_IN'], true) && (int)$cnt->fetchColumn() <= 1) throw new RuntimeException('Cannot remove the last room of a confirmed / checked-in booking.');
            $pdo->prepare('DELETE FROM reservation_rooms WHERE reservation_room_id = ? AND reservation_id = ?')->execute([(int)($_POST['rr_id'] ?? 0), $id]);
            flash('ok', 'Room removed.');
        } elseif ($a === 'add_service') {
            $q = $pdo->prepare('SELECT price FROM services WHERE service_id = ? AND is_active = 1'); $q->execute([(int)($_POST['service_id'] ?? 0)]);
            $price = $q->fetchColumn();
            $qty = (int)($_POST['quantity'] ?? 0); $sd = $_POST['service_date'] ?? '';
            if ($price === false) throw new RuntimeException('Select a valid service.');
            if ($qty < 1 || !valid_date($sd)) throw new RuntimeException('Enter a valid quantity and date.');
            $pdo->prepare('INSERT INTO reservation_services (reservation_id, service_id, quantity, unit_price, service_date) VALUES (?,?,?,?,?)')->execute([$id, (int)$_POST['service_id'], $qty, $price, $sd]);
            flash('ok', 'Service added.');
        } elseif ($a === 'del_service') {
            $pdo->prepare('DELETE FROM reservation_services WHERE reservation_service_id = ? AND reservation_id = ?')->execute([(int)($_POST['rs_id'] ?? 0), $id]);
            flash('ok', 'Service removed.');
        } elseif ($a === 'add_payment') {
            $amt = (float)($_POST['amount'] ?? 0); $ref = trim($_POST['transaction_ref'] ?? '');
            if ($amt <= 0) throw new RuntimeException('Amount must be greater than zero.');
            if (!in_array($_POST['payment_method'] ?? '', ['CASH', 'CARD', 'BANK_TRANSFER', 'ONLINE'], true) || !in_array($_POST['payment_status'] ?? '', ['PENDING', 'PAID', 'FAILED', 'REFUNDED'], true)) throw new RuntimeException('Invalid payment method or status.');
            $pdo->prepare('INSERT INTO payments (reservation_id, amount, payment_method, payment_status, transaction_ref, received_by) VALUES (?,?,?,?,?,?)')
                ->execute([$id, $amt, $_POST['payment_method'], $_POST['payment_status'], $ref !== '' ? $ref : null, $u['id']]);
            flash('ok', 'Payment recorded.');
        } elseif ($a === 'pay_status') {
            if (!in_array($_POST['payment_status'] ?? '', ['PENDING', 'PAID', 'FAILED', 'REFUNDED'], true)) throw new RuntimeException('Invalid status.');
            $pdo->prepare("UPDATE payments SET payment_status = ?, received_by = ?, paid_at = IF(? = 'PAID', COALESCE(paid_at, NOW()), paid_at) WHERE payment_id = ? AND reservation_id = ?")
                ->execute([$_POST['payment_status'], $u['id'], $_POST['payment_status'], (int)($_POST['payment_id'] ?? 0), $id]);
            flash('ok', 'Payment updated.');
        } elseif ($a === 'delete' && $u['role'] === 'ADMIN') {
            audit($pdo, $u['id'], 'BOOKING_DELETED', 'reservations', $id, 'Deleted by admin: ' . $r['booking_code']);
            $pdo->prepare('DELETE FROM reservations WHERE reservation_id = ?')->execute([$id]);
            flash('ok', 'Reservation deleted.');
            redirect(url('staff/reservations.php'));
        }
    } catch (Throwable $e) { flash('err', err_msg($e)); }
    redirect(url('staff/reservation.php?id=' . $id));
}

$rooms = $pdo->prepare('SELECT rr.reservation_room_id, rm.room_number, rt.type_name, rr.nightly_rate FROM reservation_rooms rr JOIN rooms rm ON rm.room_id = rr.room_id JOIN room_types rt ON rt.room_type_id = rm.room_type_id WHERE rr.reservation_id = ?');
$rooms->execute([$id]); $rooms = $rooms->fetchAll();
$svc = $pdo->prepare('SELECT rs.*, s.service_name FROM reservation_services rs JOIN services s ON s.service_id = rs.service_id WHERE rs.reservation_id = ?');
$svc->execute([$id]); $svc = $svc->fetchAll();
$pay = $pdo->prepare('SELECT p.*, u.full_name AS receiver FROM payments p LEFT JOIN users u ON u.user_id = p.received_by WHERE p.reservation_id = ? ORDER BY p.payment_id');
$pay->execute([$id]); $pay = $pay->fetchAll();
$paid = 0; foreach ($pay as $p) if ($p['payment_status'] === 'PAID') $paid += $p['amount'];
$freeRooms = $locked ? [] : call_proc($pdo, 'CALL sp_search_available_rooms(?,?,?)', [$r['check_in'], $r['check_out'], 1]);
$services = $pdo->query('SELECT * FROM services WHERE is_active = 1 ORDER BY service_name')->fetchAll();

page_header('Reservation ' . $r['booking_code']);
?>
<p><a href="<?= url('staff/reservations.php') ?>">&larr; Back to reservations</a></p>
<div class="two">
  <div class="card"><h2>Summary</h2>
    <dl class="kv">
      <dt>Status</dt><dd><?= badge($r['status']) ?></dd>
      <dt>Customer</dt><dd><?= e($r['full_name']) ?><br><span class="muted"><?= e($r['email']) ?> &middot; <?= e($r['phone'] ?: 'no phone') ?></span></dd>
      <dt>Stay</dt><dd><?= e($r['check_in']) ?> &rarr; <?= e($r['check_out']) ?> (<?= e($r['nights']) ?> nights)</dd>
      <dt>Guests</dt><dd><?= $r['adults'] ?> adults, <?= $r['children'] ?> children</dd>
      <dt>Request</dt><dd><?= e($r['special_request'] ?: '-') ?></dd>
      <dt>Handled by</dt><dd><?= e($r['handler'] ?: '-') ?></dd>
      <dt>Total bill</dt><dd><b><?= money($r['total']) ?></b></dd>
      <dt>Paid</dt><dd><?= money($paid) ?></dd>
      <dt>Balance</dt><dd><b><?= money(max(0, $r['total'] - $paid)) ?></b></dd>
    </dl>
  </div>
  <div class="card"><h2>Change status</h2>
    <?php if ($allowed): ?>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= $id ?>">
      <label>New status</label><select name="status"><?= opts($allowed) ?></select>
      <p><button>Update status</button></p>
    </form>
    <?php else: ?><p class="muted">This reservation is closed. No further status changes.</p><?php endif; ?>
    <?php if ($u['role'] === 'ADMIN'): ?>
    <form method="post" onsubmit="return confirm('Delete this reservation permanently?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $id ?>"><button class="red small">Delete reservation (admin)</button></form>
    <?php endif; ?>
  </div>
</div>

<?php if (!$locked): ?>
<div class="card"><h2>Edit stay details</h2>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= $id ?>">
    <div class="row">
      <div><label>Check-in</label><input type="date" name="check_in" value="<?= e($r['check_in']) ?>" required></div>
      <div><label>Check-out</label><input type="date" name="check_out" value="<?= e($r['check_out']) ?>" required></div>
      <div><label>Adults</label><input type="number" min="1" name="adults" value="<?= $r['adults'] ?>"></div>
      <div><label>Children</label><input type="number" min="0" name="children" value="<?= $r['children'] ?>"></div>
    </div>
    <label>Special request</label><textarea name="special_request" maxlength="500"><?= e($r['special_request']) ?></textarea>
    <p><button>Save changes</button></p>
  </form>
</div>
<?php endif; ?>

<div class="two">
  <div class="card"><h2>Rooms</h2><div class="tw"><table><tr><th>Room</th><th>Type</th><th>Rate</th><th></th></tr>
    <?php foreach ($rooms as $x): ?><tr><td><b><?= e($x['room_number']) ?></b></td><td><?= e($x['type_name']) ?></td><td><?= money($x['nightly_rate']) ?></td>
      <td><?php if (!$locked): ?><form class="inline" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="del_room"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="rr_id" value="<?= $x['reservation_room_id'] ?>"><button class="small red">Remove</button></form><?php endif; ?></td></tr>
    <?php endforeach; if (!$rooms): ?><tr><td colspan="4" class="muted">No room assigned yet.</td></tr><?php endif; ?>
  </table></div>
  <?php if (!$locked): ?>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add_room"><input type="hidden" name="id" value="<?= $id ?>">
    <label>Add a free room for these dates</label>
    <div class="row"><select name="room_id" required><option value="">-- select --</option>
      <?php foreach ($freeRooms as $f): ?><option value="<?= $f['room_id'] ?>"><?= e($f['room_number']) ?> - <?= e($f['type_name']) ?> (<?= money($f['base_price']) ?>)</option><?php endforeach; ?></select>
      <div><button>Add room</button></div></div>
  </form>
  <?php endif; ?>
  </div>

  <div class="card"><h2>Extra services</h2><div class="tw"><table><tr><th>Service</th><th>Qty</th><th>Unit</th><th>Date</th><th></th></tr>
    <?php foreach ($svc as $x): ?><tr><td><?= e($x['service_name']) ?></td><td><?= $x['quantity'] ?></td><td><?= money($x['unit_price']) ?></td><td><?= e($x['service_date']) ?></td>
      <td><form class="inline" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="del_service"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="rs_id" value="<?= $x['reservation_service_id'] ?>"><button class="small red">Remove</button></form></td></tr>
    <?php endforeach; if (!$svc): ?><tr><td colspan="5" class="muted">No services added.</td></tr><?php endif; ?>
  </table></div>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add_service"><input type="hidden" name="id" value="<?= $id ?>">
    <div class="row">
      <div><label>Service</label><select name="service_id" required><option value="">-- select --</option><?php foreach ($services as $x): ?><option value="<?= $x['service_id'] ?>"><?= e($x['service_name']) ?> (<?= money($x['price']) ?>)</option><?php endforeach; ?></select></div>
      <div><label>Qty</label><input type="number" min="1" name="quantity" value="1"></div>
      <div><label>Date</label><input type="date" name="service_date" value="<?= max(date('Y-m-d'), $r['check_in']) ?>"></div>
      <div><button>Add</button></div>
    </div>
  </form></div>
</div>

<div class="card"><h2>Payments</h2><div class="tw"><table><tr><th>Amount</th><th>Method</th><th>Status</th><th>Reference</th><th>Paid at</th><th>Received by</th><th>Change status</th></tr>
  <?php foreach ($pay as $x): ?><tr><td><?= money($x['amount']) ?></td><td><?= e($x['payment_method']) ?></td><td><?= badge($x['payment_status']) ?></td><td><?= e($x['transaction_ref'] ?: '-') ?></td><td><?= e($x['paid_at'] ?: '-') ?></td><td><?= e($x['receiver'] ?: '-') ?></td>
    <td><form class="inline" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="pay_status"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="payment_id" value="<?= $x['payment_id'] ?>">
      <select name="payment_status" style="width:auto"><?= opts(['PENDING', 'PAID', 'FAILED', 'REFUNDED'], $x['payment_status']) ?></select> <button class="small">Save</button></form></td></tr>
  <?php endforeach; if (!$pay): ?><tr><td colspan="7" class="muted">No payments yet.</td></tr><?php endif; ?>
</table></div>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add_payment"><input type="hidden" name="id" value="<?= $id ?>">
  <div class="row">
    <div><label>Amount</label><input type="number" step="0.01" min="0.01" name="amount" value="<?= max(0, $r['total'] - $paid) ?>" required></div>
    <div><label>Method</label><select name="payment_method"><?= opts(['CASH', 'CARD', 'BANK_TRANSFER', 'ONLINE']) ?></select></div>
    <div><label>Status</label><select name="payment_status"><?= opts(['PAID', 'PENDING', 'FAILED', 'REFUNDED']) ?></select></div>
    <div><label>Transaction ref (optional)</label><input name="transaction_ref"></div>
    <div><button>Add payment</button></div>
  </div>
</form></div>
<?php page_footer();
