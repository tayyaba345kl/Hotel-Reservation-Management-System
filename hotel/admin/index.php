<?php
require __DIR__ . '/../config.php';
$u = require_role(['ADMIN']);
$pdo = db();
$one = function (string $sql) use ($pdo) { return $pdo->query($sql)->fetchColumn(); };
$stats = [
    'Customers'          => $one("SELECT COUNT(*) FROM users WHERE role = 'CUSTOMER'"),
    'Staff members'      => $one("SELECT COUNT(*) FROM users WHERE role = 'STAFF'"),
    'Rooms'              => $one('SELECT COUNT(*) FROM rooms'),
    'Total reservations' => $one('SELECT COUNT(*) FROM reservations'),
    'Pending requests'   => $one("SELECT COUNT(*) FROM reservations WHERE status = 'PENDING'"),
    'Guests in-house'    => $one("SELECT COUNT(*) FROM reservations WHERE status = 'CHECKED_IN'"),
    'Revenue (paid)'     => money($one("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_status = 'PAID'")),
    'Pending payments'   => money($one("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_status = 'PENDING'")),
    'Average rating'     => number_format((float)$one('SELECT COALESCE(AVG(rating), 0) FROM reviews'), 1) . ' / 5',
];
$recent = $pdo->query('SELECT * FROM vw_booking_details ORDER BY reservation_id DESC LIMIT 8')->fetchAll();
$rev = $pdo->query('SELECT * FROM vw_monthly_revenue ORDER BY revenue_month DESC LIMIT 6')->fetchAll();
page_header('Admin Dashboard');
?>
<div class="grid">
  <?php foreach ($stats as $label => $val): ?><div class="stat"><b><?= e($val) ?></b><span><?= e($label) ?></span></div><?php endforeach; ?>
</div>
<div class="two">
  <div class="card"><h2>Recent reservations</h2><div class="tw"><table>
    <tr><th>Code</th><th>Customer</th><th>Dates</th><th>Status</th><th></th></tr>
    <?php foreach ($recent as $r): ?><tr><td><b><?= e($r['booking_code']) ?></b></td><td><?= e($r['customer_name']) ?></td><td><?= e($r['check_in']) ?> &rarr; <?= e($r['check_out']) ?></td><td><?= badge($r['status']) ?></td>
      <td><a class="btn small" href="<?= url('staff/reservation.php?id=' . $r['reservation_id']) ?>">Manage</a></td></tr><?php endforeach; ?>
  </table></div></div>
  <div class="card"><h2>Monthly revenue</h2><div class="tw"><table>
    <tr><th>Month</th><th>Payments</th><th class="right">Revenue</th></tr>
    <?php foreach ($rev as $r): ?><tr><td><?= e($r['revenue_month']) ?></td><td><?= e($r['payment_count']) ?></td><td class="right"><?= money($r['total_revenue']) ?></td></tr><?php endforeach; ?>
    <?php if (!$rev): ?><tr><td colspan="3" class="muted">No paid payments yet.</td></tr><?php endif; ?>
  </table></div></div>
</div>
<?php page_footer();
