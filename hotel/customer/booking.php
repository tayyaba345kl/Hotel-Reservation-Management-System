<?php
require __DIR__ . '/../config.php';
$u = require_role(['CUSTOMER']);
$pdo = db();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$s = $pdo->prepare('SELECT r.*, fn_reservation_total(r.reservation_id) AS total, fn_nights(r.check_in, r.check_out) AS nights FROM reservations r WHERE r.reservation_id = ? AND r.customer_id = ?');
$s->execute([$id, $u['id']]);
$r = $s->fetch();
if (!$r) { flash('err', 'Booking not found.'); redirect(url('customer/index.php')); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $a = $_POST['action'] ?? '';
    try {
        if ($a === 'update') {
            if ($r['status'] !== 'PENDING') throw new RuntimeException('Only pending bookings can be edited.');
            update_reservation_details($pdo, $id, $_POST['check_in'] ?? '', $_POST['check_out'] ?? '', (int)($_POST['adults'] ?? 0), (int)($_POST['children'] ?? 0), trim($_POST['special_request'] ?? ''), true);
            audit($pdo, $u['id'], 'BOOKING_EDITED', 'reservations', $id, 'Edited by customer');
            flash('ok', 'Booking updated.');
        } elseif ($a === 'review') {
            if ($r['status'] !== 'CHECKED_OUT') throw new RuntimeException('You can review a stay after check-out.');
            $rating = (int)($_POST['rating'] ?? 0);
            $pdo->prepare('INSERT INTO reviews (reservation_id, customer_id, rating, comments) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE rating = VALUES(rating), comments = VALUES(comments)')
                ->execute([$id, $u['id'], $rating, trim($_POST['comments'] ?? '') ?: null]);
            flash('ok', 'Thank you for your review.');
        } elseif ($a === 'delete_review') {
            $pdo->prepare('DELETE FROM reviews WHERE reservation_id = ? AND customer_id = ?')->execute([$id, $u['id']]);
            flash('ok', 'Review deleted.');
        }
    } catch (Throwable $e) { flash('err', err_msg($e)); }
    redirect(url('customer/booking.php?id=' . $id));
}

$rooms = $pdo->prepare('SELECT rm.room_number, rt.type_name, rr.nightly_rate FROM reservation_rooms rr JOIN rooms rm ON rm.room_id = rr.room_id JOIN room_types rt ON rt.room_type_id = rm.room_type_id WHERE rr.reservation_id = ?');
$rooms->execute([$id]); $rooms = $rooms->fetchAll();
$svc = $pdo->prepare('SELECT s.service_name, rs.quantity, rs.unit_price, rs.service_date FROM reservation_services rs JOIN services s ON s.service_id = rs.service_id WHERE rs.reservation_id = ?');
$svc->execute([$id]); $svc = $svc->fetchAll();
$pay = $pdo->prepare('SELECT * FROM payments WHERE reservation_id = ? ORDER BY payment_id');
$pay->execute([$id]); $pay = $pay->fetchAll();
$rev = $pdo->prepare('SELECT * FROM reviews WHERE reservation_id = ?');
$rev->execute([$id]); $rev = $rev->fetch();
$paid = 0; foreach ($pay as $p) if ($p['payment_status'] === 'PAID') $paid += $p['amount'];

page_header('Booking ' . $r['booking_code']);
?>
<p><a href="<?= url('customer/index.php') ?>">&larr; Back to my bookings</a></p>
<div class="two">
  <div class="card"><h2>Details</h2>
    <dl class="kv">
      <dt>Status</dt><dd><?= badge($r['status']) ?></dd>
      <dt>Check-in</dt><dd><?= e($r['check_in']) ?></dd><dt>Check-out</dt><dd><?= e($r['check_out']) ?> (<?= e($r['nights']) ?> nights)</dd>
      <dt>Guests</dt><dd><?= $r['adults'] ?> adults, <?= $r['children'] ?> children</dd>
      <dt>Special request</dt><dd><?= e($r['special_request'] ?: '-') ?></dd>
      <dt>Total bill</dt><dd><b><?= money($r['total']) ?></b></dd>
      <dt>Paid</dt><dd><?= money($paid) ?></dd>
    </dl>
  </div>
  <?php if ($r['status'] === 'PENDING'): ?>
  <div class="card"><h2>Edit booking</h2>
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
</div>
<div class="two">
  <div class="card"><h2>Rooms</h2><div class="tw"><table><tr><th>Room</th><th>Type</th><th>Rate / night</th></tr>
    <?php foreach ($rooms as $x): ?><tr><td><?= e($x['room_number']) ?></td><td><?= e($x['type_name']) ?></td><td><?= money($x['nightly_rate']) ?></td></tr><?php endforeach; ?>
  </table></div></div>
  <div class="card"><h2>Extra services</h2><div class="tw"><table><tr><th>Service</th><th>Qty</th><th>Price</th><th>Date</th></tr>
    <?php foreach ($svc as $x): ?><tr><td><?= e($x['service_name']) ?></td><td><?= $x['quantity'] ?></td><td><?= money($x['unit_price']) ?></td><td><?= e($x['service_date']) ?></td></tr><?php endforeach; ?>
    <?php if (!$svc): ?><tr><td colspan="4" class="muted">No extra services.</td></tr><?php endif; ?>
  </table></div></div>
</div>
<div class="card"><h2>Payments</h2><div class="tw"><table><tr><th>Amount</th><th>Method</th><th>Status</th><th>Reference</th><th>Paid at</th></tr>
  <?php foreach ($pay as $x): ?><tr><td><?= money($x['amount']) ?></td><td><?= e($x['payment_method']) ?></td><td><?= badge($x['payment_status']) ?></td><td><?= e($x['transaction_ref'] ?: '-') ?></td><td><?= e($x['paid_at'] ?: '-') ?></td></tr><?php endforeach; ?>
  <?php if (!$pay): ?><tr><td colspan="5" class="muted">No payments recorded yet. Pay at the front desk.</td></tr><?php endif; ?>
</table></div></div>
<?php if ($r['status'] === 'CHECKED_OUT'): ?>
<div class="card"><h2>Your review</h2>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="review"><input type="hidden" name="id" value="<?= $id ?>">
    <div class="row"><div><label>Rating</label><select name="rating"><?php foreach ([5, 4, 3, 2, 1] as $n): ?><option value="<?= $n ?>" <?= $rev && $rev['rating'] == $n ? 'selected' : '' ?>><?= $n ?> star<?= $n > 1 ? 's' : '' ?></option><?php endforeach; ?></select></div></div>
    <label>Comments</label><textarea name="comments" maxlength="1000"><?= e($rev['comments'] ?? '') ?></textarea>
    <p><button><?= $rev ? 'Update review' : 'Submit review' ?></button></p>
  </form>
  <?php if ($rev): ?><form method="post" onsubmit="return confirm('Delete your review?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete_review"><input type="hidden" name="id" value="<?= $id ?>"><button class="small red">Delete review</button></form><?php endif; ?>
</div>
<?php endif;
page_footer();
