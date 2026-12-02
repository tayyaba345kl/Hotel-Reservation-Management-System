<?php
require __DIR__ . '/../config.php';
$u = require_role(['STAFF', 'ADMIN']);
$pdo = db();
$st = $_GET['status'] ?? '';
$qq = trim($_GET['q'] ?? '');
$sql = 'SELECT v.*, fn_reservation_total(v.reservation_id) AS total, ps.paid_amount
        FROM vw_booking_details v JOIN vw_payment_summary ps ON ps.reservation_id = v.reservation_id WHERE 1 = 1';
$par = [];
if ($st !== '') { $sql .= ' AND v.status = ?'; $par[] = $st; }
if ($qq !== '') { $sql .= ' AND (v.booking_code LIKE ? OR v.customer_name LIKE ? OR v.email LIKE ?)'; $l = '%' . $qq . '%'; array_push($par, $l, $l, $l); }
$sql .= ' ORDER BY v.reservation_id DESC LIMIT 300';
$s = $pdo->prepare($sql); $s->execute($par); $rows = $s->fetchAll();
$statuses = ['PENDING', 'CONFIRMED', 'CHECKED_IN', 'CHECKED_OUT', 'CANCELLED', 'REJECTED'];
page_header('Reservations');
?>
<div class="card">
  <form method="get"><div class="row">
    <div><label>Status</label><select name="status"><option value="">All</option><?= opts($statuses, $st) ?></select></div>
    <div><label>Search (code, name, email)</label><input name="q" value="<?= e($qq) ?>"></div>
    <div><button>Filter</button> <a class="btn gray" href="<?= url('staff/reservations.php') ?>">Reset</a>
      <a class="btn green" href="<?= url('staff/new_booking.php') ?>">+ New</a></div>
  </div></form>
</div>
<div class="card"><div class="tw"><table>
  <tr><th>Code</th><th>Customer</th><th>Check-in</th><th>Check-out</th><th>Rooms</th><th>Status</th><th>Total</th><th>Paid</th><th></th></tr>
  <?php foreach ($rows as $r): ?>
    <tr><td><b><?= e($r['booking_code']) ?></b></td><td><?= e($r['customer_name']) ?><br><span class="muted"><?= e($r['email']) ?></span></td>
      <td><?= e($r['check_in']) ?></td><td><?= e($r['check_out']) ?></td><td><?= e($r['rooms'] ?: '-') ?></td><td><?= badge($r['status']) ?></td>
      <td><?= money($r['total']) ?></td><td><?= money($r['paid_amount']) ?></td>
      <td><a class="btn small" href="<?= url('staff/reservation.php?id=' . $r['reservation_id']) ?>">Manage</a></td></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="9" class="muted">No reservations found.</td></tr><?php endif; ?>
</table></div></div>
<?php page_footer();
