<?php
require __DIR__ . '/../config.php';
$u = require_role(['STAFF']);
$pdo = db();
$stats = [
    'Pending requests'   => "SELECT COUNT(*) FROM reservations WHERE status = 'PENDING'",
    'Arrivals today'     => "SELECT COUNT(*) FROM reservations WHERE status = 'CONFIRMED' AND check_in = CURDATE()",
    'Departures today'   => "SELECT COUNT(*) FROM reservations WHERE status = 'CHECKED_IN' AND check_out = CURDATE()",
    'Guests in-house'    => "SELECT COUNT(*) FROM reservations WHERE status = 'CHECKED_IN'",
    'Rooms available'    => "SELECT COUNT(*) FROM rooms WHERE status = 'AVAILABLE'",
];
$lists = [
    'Pending requests (need confirmation)' => "SELECT * FROM vw_booking_details WHERE status = 'PENDING' ORDER BY check_in LIMIT 10",
    'Arrivals today (confirmed)'           => "SELECT * FROM vw_booking_details WHERE status = 'CONFIRMED' AND check_in = CURDATE() ORDER BY booking_code",
    'Departures today (checked in)'        => "SELECT * FROM vw_booking_details WHERE status = 'CHECKED_IN' AND check_out = CURDATE() ORDER BY booking_code",
];
page_header('Staff Dashboard');
?>
<div class="grid">
  <?php foreach ($stats as $label => $sql): ?>
    <div class="stat"><b><?= (int)$pdo->query($sql)->fetchColumn() ?></b><span><?= e($label) ?></span></div>
  <?php endforeach; ?>
</div>
<p><a class="btn" href="<?= url('staff/new_booking.php') ?>">+ New booking</a> <a class="btn gray" href="<?= url('staff/reservations.php') ?>">All reservations</a></p>
<?php foreach ($lists as $title => $sql): $rows = $pdo->query($sql)->fetchAll(); ?>
<div class="card"><h2><?= e($title) ?></h2><div class="tw"><table>
  <tr><th>Code</th><th>Customer</th><th>Check-in</th><th>Check-out</th><th>Rooms</th><th>Status</th><th></th></tr>
  <?php foreach ($rows as $r): ?>
    <tr><td><b><?= e($r['booking_code']) ?></b></td><td><?= e($r['customer_name']) ?></td><td><?= e($r['check_in']) ?></td><td><?= e($r['check_out']) ?></td><td><?= e($r['rooms'] ?: '-') ?></td><td><?= badge($r['status']) ?></td>
      <td><a class="btn small" href="<?= url('staff/reservation.php?id=' . $r['reservation_id']) ?>">Manage</a></td></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="7" class="muted">Nothing here.</td></tr><?php endif; ?>
</table></div></div>
<?php endforeach;
page_footer();
