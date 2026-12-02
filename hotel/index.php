<?php
require __DIR__ . '/config.php';
if (user()) redirect(home_url(user()['role']));
$types = db()->query('SELECT * FROM room_types ORDER BY base_price')->fetchAll();
page_header('Welcome to Grand Hotel');
?>
<div class="card hero">
  <h2>Book your stay, manage your reservations online</h2>
  <p class="muted">Choose how you want to sign in</p>
  <p>
    <a class="btn" href="<?= url('login.php?role=CUSTOMER') ?>">Customer Login</a>
    <a class="btn gray" href="<?= url('login.php?role=STAFF') ?>">Staff Login</a>
    <a class="btn gray" href="<?= url('login.php?role=ADMIN') ?>">Admin Login</a>
  </p>
  <p class="muted">New guest? <a href="<?= url('register.php') ?>">Create an account</a></p>
</div>
<div class="card">
  <h2>Our rooms</h2>
  <div class="tw"><table>
    <tr><th>Type</th><th>Description</th><th>Capacity</th><th>Price / night</th></tr>
    <?php foreach ($types as $t): ?>
      <tr><td><b><?= e($t['type_name']) ?></b></td><td><?= e($t['description']) ?></td><td><?= e($t['capacity']) ?> guests</td><td><?= money($t['base_price']) ?></td></tr>
    <?php endforeach; ?>
  </table></div>
</div>
<?php page_footer();
