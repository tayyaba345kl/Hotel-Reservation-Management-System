<?php
require __DIR__ . '/../config.php';
$u = require_role(['CUSTOMER']);
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $a = $_POST['action'] ?? '';
    try {
        if ($a === 'cancel') {
            $s = $pdo->prepare("UPDATE reservations SET status = 'CANCELLED' WHERE reservation_id = ? AND customer_id = ? AND status IN ('PENDING','CONFIRMED')");
            $s->execute([$id, $u['id']]);
            if ($s->rowCount()) { audit($pdo, $u['id'], 'BOOKING_CANCELLED', 'reservations', $id, 'Cancelled by customer'); flash('ok', 'Booking cancelled.'); }
            else flash('err', 'This booking cannot be cancelled.');
        } elseif ($a === 'delete') {
            $s = $pdo->prepare("DELETE FROM reservations WHERE reservation_id = ? AND customer_id = ? AND status IN ('PENDING','CANCELLED','REJECTED')");
            $s->execute([$id, $u['id']]);
            if ($s->rowCount()) { audit($pdo, $u['id'], 'BOOKING_DELETED', 'reservations', $id, 'Deleted by customer'); flash('ok', 'Booking deleted.'); }
            else flash('err', 'Only pending, cancelled or rejected bookings can be deleted.');
        }
    } catch (PDOException $e) { flash('err', db_error($e)); }
    redirect(url('customer/index.php'));
}
$s = $pdo->prepare('SELECT v.*, fn_reservation_total(v.reservation_id) AS total FROM vw_booking_details v WHERE v.customer_id = ? ORDER BY v.check_in DESC');
$s->execute([$u['id']]);
$rows = $s->fetchAll();
page_header('My Bookings');
?>
<p><a class="btn" href="<?= url('customer/search.php') ?>">+ New booking</a></p>
<div class="card"><div class="tw"><table>
  <tr><th>Code</th><th>Check-in</th><th>Check-out</th><th>Nights</th><th>Rooms</th><th>Guests</th><th>Status</th><th>Total</th><th>Actions</th></tr>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><b><?= e($r['booking_code']) ?></b></td><td><?= e($r['check_in']) ?></td><td><?= e($r['check_out']) ?></td><td><?= e($r['nights']) ?></td>
      <td><?= e($r['rooms'] ?: '-') ?></td><td><?= $r['adults'] ?>A + <?= $r['children'] ?>C</td><td><?= badge($r['status']) ?></td><td><?= money($r['total']) ?></td>
      <td>
        <a class="btn small" href="<?= url('customer/booking.php?id=' . $r['reservation_id']) ?>">View<?= $r['status'] === 'PENDING' ? ' / Edit' : '' ?></a>
        <?php if (in_array($r['status'], ['PENDING', 'CONFIRMED'], true)): ?>
          <form class="inline" method="post" onsubmit="return confirm('Cancel this booking?')"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= $r['reservation_id'] ?>"><button class="small gray">Cancel</button></form>
        <?php endif; ?>
        <?php if (in_array($r['status'], ['PENDING', 'CANCELLED', 'REJECTED'], true)): ?>
          <form class="inline" method="post" onsubmit="return confirm('Delete this booking permanently?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['reservation_id'] ?>"><button class="small red">Delete</button></form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="9" class="muted">You have no bookings yet.</td></tr><?php endif; ?>
</table></div></div>
<?php page_footer();
