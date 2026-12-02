<?php
require __DIR__ . '/../config.php';
$u = require_role(['STAFF', 'ADMIN']);
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        if (!in_array($_POST['payment_status'] ?? '', ['PENDING', 'PAID', 'FAILED', 'REFUNDED'], true)) throw new RuntimeException('Invalid status.');
        $pdo->prepare("UPDATE payments SET payment_status = ?, received_by = ?, paid_at = IF(? = 'PAID', COALESCE(paid_at, NOW()), paid_at) WHERE payment_id = ?")
            ->execute([$_POST['payment_status'], $u['id'], $_POST['payment_status'], (int)($_POST['payment_id'] ?? 0)]);
        flash('ok', 'Payment updated.');
    } catch (Throwable $e) { flash('err', err_msg($e)); }
    redirect(url('staff/payments.php?status=' . urlencode($_POST['filter'] ?? '')));
}
$st = $_GET['status'] ?? '';
$sql = 'SELECT p.*, r.booking_code, r.reservation_id, c.full_name FROM payments p JOIN reservations r ON r.reservation_id = p.reservation_id JOIN users c ON c.user_id = r.customer_id';
$par = [];
if ($st !== '') { $sql .= ' WHERE p.payment_status = ?'; $par[] = $st; }
$s = $pdo->prepare($sql . ' ORDER BY p.payment_id DESC LIMIT 300'); $s->execute($par); $rows = $s->fetchAll();
page_header('Payments');
?>
<div class="card"><form method="get"><div class="row"><div><label>Status</label><select name="status"><option value="">All</option><?= opts(['PENDING', 'PAID', 'FAILED', 'REFUNDED'], $st) ?></select></div><div><button>Filter</button></div></div></form></div>
<div class="card"><div class="tw"><table>
  <tr><th>#</th><th>Booking</th><th>Customer</th><th>Amount</th><th>Method</th><th>Status</th><th>Reference</th><th>Paid at</th><th>Change status</th></tr>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= $r['payment_id'] ?></td><td><a href="<?= url('staff/reservation.php?id=' . $r['reservation_id']) ?>"><?= e($r['booking_code']) ?></a></td><td><?= e($r['full_name']) ?></td>
      <td><?= money($r['amount']) ?></td><td><?= e($r['payment_method']) ?></td><td><?= badge($r['payment_status']) ?></td><td><?= e($r['transaction_ref'] ?: '-') ?></td><td><?= e($r['paid_at'] ?: '-') ?></td>
      <td><form class="inline" method="post"><?= csrf_field() ?><input type="hidden" name="payment_id" value="<?= $r['payment_id'] ?>"><input type="hidden" name="filter" value="<?= e($st) ?>">
        <select name="payment_status" style="width:auto"><?= opts(['PENDING', 'PAID', 'FAILED', 'REFUNDED'], $r['payment_status']) ?></select> <button class="small">Save</button></form></td></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="9" class="muted">No payments found.</td></tr><?php endif; ?>
</table></div></div>
<?php page_footer();
