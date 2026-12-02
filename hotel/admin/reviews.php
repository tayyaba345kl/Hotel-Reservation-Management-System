<?php
require __DIR__ . '/../config.php';
$u = require_role(['ADMIN']);
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $pdo->prepare('DELETE FROM reviews WHERE review_id = ?')->execute([(int)($_POST['id'] ?? 0)]);
    flash('ok', 'Review deleted.');
    redirect(url('admin/reviews.php'));
}
$rows = $pdo->query('SELECT rv.*, c.full_name, r.booking_code FROM reviews rv JOIN users c ON c.user_id = rv.customer_id JOIN reservations r ON r.reservation_id = rv.reservation_id ORDER BY rv.review_id DESC')->fetchAll();
page_header('Customer Reviews');
?>
<div class="card"><div class="tw"><table><tr><th>Booking</th><th>Customer</th><th>Rating</th><th>Comments</th><th>Date</th><th></th></tr>
  <?php foreach ($rows as $r): ?><tr><td><?= e($r['booking_code']) ?></td><td><?= e($r['full_name']) ?></td><td><?= str_repeat('&#9733;', (int)$r['rating']) ?></td><td><?= e($r['comments']) ?></td><td><?= e(substr($r['created_at'], 0, 10)) ?></td>
    <td><form class="inline" method="post" onsubmit="return confirm('Delete review?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['review_id'] ?>"><button class="small red">Delete</button></form></td></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="6" class="muted">No reviews yet.</td></tr><?php endif; ?></table></div></div>
<?php page_footer();
