<?php
// Shared booking flow. Expects $mode ('customer' | 'staff') and $u (logged-in user) to be set by the caller.
$pdo = db();
$q = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$in = $q['check_in'] ?? '';
$out = $q['check_out'] ?? '';
$adults = max(1, (int)($q['adults'] ?? 2));
$children = max(0, (int)($q['children'] ?? 0));
$cust = $mode === 'customer' ? (int)$u['id'] : (int)($q['customer_id'] ?? 0);
$today = date('Y-m-d');
$isBook = ($_POST['action'] ?? '') === 'book';
$doSearch = isset($q['search']) || $isBook;
$dateErr = null;
if ($doSearch) {
    if (!valid_date($in) || !valid_date($out)) $dateErr = 'Please choose valid check-in and check-out dates.';
    elseif ($out <= $in) $dateErr = 'Check-out must be after check-in.';
    elseif ($in < $today) $dateErr = 'Check-in date cannot be in the past.';
}
$rooms = []; $searched = false; $note = '';

if ($isBook) {
    csrf_check();
    try {
        if ($dateErr) throw new RuntimeException($dateErr);
        if ($mode === 'staff' && $cust <= 0) throw new RuntimeException('Please select a customer.');
        $ids = array_map('intval', $_POST['rooms'] ?? []);
        $id = create_booking($pdo, $cust, $in, $out, $adults, $children, $ids, trim($_POST['special_request'] ?? ''),
            $mode === 'staff' ? (int)$u['id'] : null, $mode === 'staff' ? 'CONFIRMED' : 'PENDING');
        flash('ok', 'Booking created successfully.');
        redirect($mode === 'staff' ? url('staff/reservation.php?id=' . $id) : url('customer/booking.php?id=' . $id));
    } catch (Throwable $e) {
        flash('err', err_msg($e));
        $dateErr = null;
    }
} elseif ($dateErr) {
    flash('err', $dateErr);
}

if ($doSearch && !$dateErr) {
    $searched = true;
    $rooms = call_proc($pdo, 'CALL sp_search_available_rooms(?,?,?)', [$in, $out, $adults + $children]);
    if (!$rooms && $adults + $children > 1) {
        $rooms = call_proc($pdo, 'CALL sp_search_available_rooms(?,?,?)', [$in, $out, 1]);
        if ($rooms) $note = 'No single room fits all guests. Select two or more rooms so their total capacity covers everyone.';
    }
}
$customers = $mode === 'staff'
    ? $pdo->query("SELECT user_id, full_name, email FROM users WHERE role = 'CUSTOMER' AND account_status = 'ACTIVE' ORDER BY full_name")->fetchAll()
    : [];

page_header($mode === 'staff' ? 'New Booking (walk-in / phone)' : 'Book a Room');
?>
<div class="card">
  <h2>1. Choose dates and guests</h2>
  <form method="get">
    <div class="row">
      <?php if ($mode === 'staff'): ?>
        <div><label>Customer</label>
          <select name="customer_id" required><option value="">-- select customer --</option>
            <?php foreach ($customers as $c): ?>
              <option value="<?= $c['user_id'] ?>" <?= $cust == $c['user_id'] ? 'selected' : '' ?>><?= e($c['full_name']) ?> (<?= e($c['email']) ?>)</option>
            <?php endforeach; ?>
          </select></div>
      <?php endif; ?>
      <div><label>Check-in</label><input type="date" name="check_in" min="<?= $today ?>" value="<?= e($in) ?>" required></div>
      <div><label>Check-out</label><input type="date" name="check_out" min="<?= $today ?>" value="<?= e($out) ?>" required></div>
      <div><label>Adults</label><input type="number" name="adults" min="1" max="12" value="<?= $adults ?>"></div>
      <div><label>Children</label><input type="number" name="children" min="0" max="12" value="<?= $children ?>"></div>
      <div><button name="search" value="1">Search rooms</button></div>
    </div>
  </form>
</div>

<?php if ($searched): ?>
<div class="card">
  <h2>2. Select room(s)</h2>
  <?php if ($note): ?><div class="alert err"><?= e($note) ?></div><?php endif; ?>
  <?php if (!$rooms): ?>
    <p class="muted">No rooms are available for these dates. Please try different dates.</p>
  <?php else: $n = nights($in, $out); ?>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="book">
      <input type="hidden" name="check_in" value="<?= e($in) ?>"><input type="hidden" name="check_out" value="<?= e($out) ?>">
      <input type="hidden" name="adults" value="<?= $adults ?>"><input type="hidden" name="children" value="<?= $children ?>">
      <input type="hidden" name="customer_id" value="<?= $cust ?>">
      <div class="tw"><table>
        <tr><th></th><th>Room</th><th>Type</th><th>Capacity</th><th>Price / night</th><th><?= $n ?> night(s) total</th></tr>
        <?php foreach ($rooms as $r): ?>
          <tr><td><input type="checkbox" name="rooms[]" value="<?= $r['room_id'] ?>"></td>
            <td><b><?= e($r['room_number']) ?></b></td><td><?= e($r['type_name']) ?></td><td><?= e($r['capacity']) ?></td>
            <td><?= money($r['base_price']) ?></td><td><?= money($r['base_price'] * $n) ?></td></tr>
        <?php endforeach; ?>
      </table></div>
      <label>Special request (optional)</label><textarea name="special_request" maxlength="500"></textarea>
      <p><button>Confirm booking</button></p>
    </form>
  <?php endif; ?>
</div>
<?php endif;
page_footer();
