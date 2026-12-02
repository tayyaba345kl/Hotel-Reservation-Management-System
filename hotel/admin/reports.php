<?php
require __DIR__ . '/../config.php';
$u = require_role(['ADMIN']);
$pdo = db();
$year = (int)($_GET['year'] ?? date('Y'));
$monthly = call_proc($pdo, 'CALL sp_monthly_revenue_report(?)', [$year]);
$byMethod = $pdo->query("SELECT payment_method, COUNT(*) AS cnt, SUM(amount) AS total FROM payments WHERE payment_status = 'PAID' GROUP BY payment_method")->fetchAll();
$byStatus = $pdo->query('SELECT status, COUNT(*) AS cnt FROM reservations GROUP BY status')->fetchAll();
$top = $pdo->query("SELECT c.full_name, COUNT(r.reservation_id) AS bookings, COALESCE(SUM(fn_reservation_total(r.reservation_id)), 0) AS value
    FROM users c JOIN reservations r ON r.customer_id = c.user_id WHERE r.status <> 'CANCELLED' AND r.status <> 'REJECTED' GROUP BY c.user_id, c.full_name ORDER BY value DESC LIMIT 10")->fetchAll();
$types = $pdo->query('SELECT rt.type_name, COUNT(DISTINCT rm.room_id) AS rooms, COUNT(rr.reservation_room_id) AS bookings FROM room_types rt LEFT JOIN rooms rm ON rm.room_type_id = rt.room_type_id LEFT JOIN reservation_rooms rr ON rr.room_id = rm.room_id GROUP BY rt.room_type_id, rt.type_name')->fetchAll();
page_header('Reports');
?>
<div class="card"><form method="get" class="row"><div><label>Year</label><input type="number" name="year" value="<?= $year ?>" min="2000" max="2100"></div><div><button>Show</button></div></form></div>
<div class="two">
  <div class="card"><h2>Monthly revenue <?= $year ?></h2><div class="tw"><table><tr><th>Month</th><th>Payments</th><th class="right">Revenue</th></tr>
    <?php foreach ($monthly as $r): ?><tr><td><?= e($r['revenue_month']) ?></td><td><?= e($r['payment_count']) ?></td><td class="right"><?= money($r['total_revenue']) ?></td></tr><?php endforeach; ?>
    <?php if (!$monthly): ?><tr><td colspan="3" class="muted">No paid payments in <?= $year ?>.</td></tr><?php endif; ?></table></div></div>
  <div class="card"><h2>Revenue by payment method</h2><div class="tw"><table><tr><th>Method</th><th>Payments</th><th class="right">Total</th></tr>
    <?php foreach ($byMethod as $r): ?><tr><td><?= e($r['payment_method']) ?></td><td><?= $r['cnt'] ?></td><td class="right"><?= money($r['total']) ?></td></tr><?php endforeach; ?></table></div></div>
  <div class="card"><h2>Reservations by status</h2><div class="tw"><table><tr><th>Status</th><th>Count</th></tr>
    <?php foreach ($byStatus as $r): ?><tr><td><?= badge($r['status']) ?></td><td><?= $r['cnt'] ?></td></tr><?php endforeach; ?></table></div></div>
  <div class="card"><h2>Top customers</h2><div class="tw"><table><tr><th>Customer</th><th>Bookings</th><th class="right">Value</th></tr>
    <?php foreach ($top as $r): ?><tr><td><?= e($r['full_name']) ?></td><td><?= $r['bookings'] ?></td><td class="right"><?= money($r['value']) ?></td></tr><?php endforeach; ?></table></div></div>
  <div class="card"><h2>Room type demand</h2><div class="tw"><table><tr><th>Type</th><th>Rooms</th><th>Total bookings</th></tr>
    <?php foreach ($types as $r): ?><tr><td><?= e($r['type_name']) ?></td><td><?= $r['rooms'] ?></td><td><?= $r['bookings'] ?></td></tr><?php endforeach; ?></table></div></div>
</div>
<?php page_footer();
