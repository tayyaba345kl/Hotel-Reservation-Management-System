<?php
require __DIR__ . '/../config.php';
$u = require_role(['ADMIN']);
$rows = db()->query('SELECT a.*, u.full_name FROM audit_logs a LEFT JOIN users u ON u.user_id = a.user_id ORDER BY a.log_id DESC LIMIT 300')->fetchAll();
page_header('Audit Log');
?>
<div class="card"><p class="muted">Latest 300 actions written by triggers, stored procedures and the website.</p><div class="tw"><table>
  <tr><th>#</th><th>Time</th><th>User</th><th>Action</th><th>Table</th><th>Record</th><th>Details</th></tr>
  <?php foreach ($rows as $r): ?><tr><td><?= $r['log_id'] ?></td><td><?= e($r['logged_at']) ?></td><td><?= e($r['full_name'] ?: '-') ?></td><td><?= e($r['action_type']) ?></td><td><?= e($r['table_name']) ?></td><td><?= e($r['record_id']) ?></td><td><?= e($r['details']) ?></td></tr><?php endforeach; ?>
</table></div></div>
<?php page_footer();
