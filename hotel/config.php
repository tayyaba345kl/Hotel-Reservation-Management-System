<?php
// ============================================================================
// Hotel Reservation Website - settings + helper functions
// ============================================================================
session_start();
date_default_timezone_set('Asia/Karachi');

define('BASE_URL', '/hotel');          // folder name inside htdocs
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'hotel_reservation_db');
define('DB_USER', 'root');
define('DB_PASS', '123456');                 // <-- yahan apna MySQL root password likhein

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER, DB_PASS,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
        } catch (PDOException $e) {
            die('<h3>Database connection failed</h3><p>' . htmlspecialchars($e->getMessage()) .
                '</p><p>Check DB_PASS / DB_PORT in config.php and make sure MySQL is running and the SQL script was executed.</p>');
        }
    }
    return $pdo;
}

// ---------- small helpers ----------
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function redirect(string $to): void { header('Location: ' . $to); exit; }
function money($n): string { return 'Rs ' . number_format((float)$n, 0); }
function valid_date(string $d): bool { $x = DateTime::createFromFormat('Y-m-d', $d); return $x && $x->format('Y-m-d') === $d; }
function nights(string $a, string $b): int { return (int)round((strtotime($b) - strtotime($a)) / 86400); }
function badge(string $s): string { return '<span class="badge st-' . e($s) . '">' . e(str_replace('_', ' ', $s)) . '</span>'; }
function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function opts(array $values, $selected = ''): string {
    $h = '';
    foreach ($values as $v) $h .= '<option value="' . e($v) . '"' . ((string)$v === (string)$selected ? ' selected' : '') . '>' . e(str_replace('_', ' ', $v)) . '</option>';
    return $h;
}

function csrf_field(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        die('Invalid form token. Please go back, refresh the page and try again.');
    }
}

function db_error(PDOException $e): string {
    $code = $e->errorInfo[1] ?? 0;
    $msg  = $e->errorInfo[2] ?? $e->getMessage();
    if ($code == 1451) return 'This record is used by other data, so it cannot be deleted. Set it to inactive instead.';
    if ($code == 1062) return 'Duplicate value: that email / phone / name / code already exists.';
    if ($code == 3819) return 'A value is not allowed by the database rules (check price, capacity, dates or rating).';
    if ($code == 1452) return 'A related record does not exist.';
    return $msg;
}
function err_msg(Throwable $e): string { return $e instanceof PDOException ? db_error($e) : $e->getMessage(); }

function call_proc(PDO $p, string $sql, array $params = []): array {
    $s = $p->prepare($sql);
    $s->execute($params);
    $rows = [];
    try { $rows = $s->fetchAll(); } catch (PDOException $e) { /* procedure had no result set */ }
    $s->closeCursor();
    return $rows;
}

function audit(PDO $p, ?int $uid, string $action, string $table, ?int $rid, string $details = ''): void {
    $p->prepare('INSERT INTO audit_logs (user_id, action_type, table_name, record_id, details) VALUES (?,?,?,?,?)')
      ->execute([$uid, $action, $table, $rid, $details]);
}

// ---------- authentication ----------
function user(): ?array { return $_SESSION['user'] ?? null; }
function home_url(string $role): string {
    $dir = ['ADMIN' => 'admin', 'STAFF' => 'staff', 'CUSTOMER' => 'customer'][$role] ?? 'customer';
    return url($dir . '/index.php');
}
function require_role(array $roles): array {
    $u = user();
    if (!$u) { flash('err', 'Please login first.'); redirect(url('login.php')); }
    $s = db()->prepare('SELECT account_status FROM users WHERE user_id = ?');
    $s->execute([$u['id']]);
    if ($s->fetchColumn() !== 'ACTIVE') {
        $_SESSION = []; session_destroy(); session_start();
        flash('err', 'Your account is not active.'); redirect(url('login.php'));
    }
    if (!in_array($u['role'], $roles, true)) {
        http_response_code(403);
        page_header('Access denied');
        echo '<div class="card"><p>You do not have permission to open this page.</p><a class="btn" href="' . e(home_url($u['role'])) . '">Go to my dashboard</a></div>';
        page_footer();
        exit;
    }
    return $u;
}

// ---------- layout ----------
function nav_links(string $role): array {
    if ($role === 'ADMIN') return [
        ['Dashboard', 'admin/index.php'], ['Reservations', 'staff/reservations.php'], ['New Booking', 'staff/new_booking.php'],
        ['Users', 'admin/users.php'], ['Room Types', 'admin/room_types.php'], ['Rooms', 'admin/rooms.php'],
        ['Services', 'admin/services.php'], ['Payments', 'staff/payments.php'], ['Reviews', 'admin/reviews.php'],
        ['Reports', 'admin/reports.php'], ['Audit Log', 'admin/audit.php'], ['Profile', 'profile.php'],
    ];
    if ($role === 'STAFF') return [
        ['Dashboard', 'staff/index.php'], ['Reservations', 'staff/reservations.php'], ['New Booking', 'staff/new_booking.php'],
        ['Rooms', 'staff/rooms.php'], ['Payments', 'staff/payments.php'], ['Profile', 'profile.php'],
    ];
    return [['My Bookings', 'customer/index.php'], ['Book a Room', 'customer/search.php'], ['Profile', 'profile.php']];
}

function page_header(string $title): void {
    $u = user();
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($title) . ' - Grand Hotel</title><link rel="stylesheet" href="' . url('assets/style.css') . '"></head><body>';
    echo '<header class="top"><div class="wrap bar"><a class="brand" href="' . url('index.php') . '">&#127976; Grand Hotel</a><nav>';
    if ($u) {
        foreach (nav_links($u['role']) as $l) echo '<a href="' . url($l[1]) . '">' . e($l[0]) . '</a>';
        echo '<span class="who">' . e($u['name']) . ' (' . e($u['role']) . ')</span><a class="btn small" href="' . url('logout.php') . '">Logout</a>';
    } else {
        echo '<a href="' . url('login.php?role=CUSTOMER') . '">Login</a><a href="' . url('register.php') . '">Register</a>';
    }
    echo '</nav></div></header><main class="wrap">';
    foreach ($_SESSION['flash'] ?? [] as $f) echo '<div class="alert ' . ($f[0] === 'ok' ? 'ok' : 'err') . '">' . e($f[1]) . '</div>';
    unset($_SESSION['flash']);
    echo '<h1>' . e($title) . '</h1>';
}
function page_footer(): void {
    echo '</main><footer class="wrap muted" style="padding:20px 16px">Grand Hotel Reservation System &middot; Database Project</footer></body></html>';
}

// ---------- booking logic ----------
function room_free(PDO $p, int $roomId, string $in, string $out, int $excludeRes = 0): bool {
    $s = $p->prepare("SELECT COUNT(*) FROM reservation_rooms rr JOIN reservations r ON r.reservation_id = rr.reservation_id
        WHERE rr.room_id = ? AND r.reservation_id <> ? AND r.status IN ('PENDING','CONFIRMED','CHECKED_IN')
        AND r.check_in < ? AND r.check_out > ?");
    $s->execute([$roomId, $excludeRes, $out, $in]);
    return (int)$s->fetchColumn() === 0;
}

function create_booking(PDO $p, int $customer, string $in, string $out, int $adults, int $children, array $roomIds, string $request, ?int $staff, string $status): int {
    if (!$roomIds) throw new RuntimeException('Select at least one room.');
    if ($adults < 1 || $children < 0) throw new RuntimeException('At least 1 adult is required.');
    if (!valid_date($in) || !valid_date($out) || $out <= $in) throw new RuntimeException('Check-out must be after check-in.');
    $cap = 0; $rates = [];
    $q = $p->prepare('SELECT rm.room_id, rm.status, rt.capacity, rt.base_price FROM rooms rm JOIN room_types rt ON rt.room_type_id = rm.room_type_id WHERE rm.room_id = ?');
    foreach ($roomIds as $rid) {
        $q->execute([$rid]);
        $r = $q->fetch();
        if (!$r || $r['status'] !== 'AVAILABLE') throw new RuntimeException('A selected room is not available.');
        $cap += (int)$r['capacity'];
        $rates[$rid] = $r['base_price'];
    }
    if ($adults + $children > $cap) throw new RuntimeException('Guests (' . ($adults + $children) . ') exceed the total capacity of the selected rooms (' . $cap . ').');
    $p->beginTransaction();
    try {
        $p->prepare('INSERT INTO reservations (booking_code, customer_id, handled_by, check_in, check_out, adults, children, status, special_request) VALUES (?,?,?,?,?,?,?,?,?)')
          ->execute(['TMP' . uniqid(), $customer, $staff, $in, $out, $adults, $children, $status, $request !== '' ? $request : null]);
        $id = (int)$p->lastInsertId();
        $p->prepare('UPDATE reservations SET booking_code = ? WHERE reservation_id = ?')->execute([sprintf('BK-%s-%04d', date('Y'), $id), $id]);
        $ins = $p->prepare('INSERT INTO reservation_rooms (reservation_id, room_id, nightly_rate) VALUES (?,?,?)');
        foreach ($rates as $rid => $rate) $ins->execute([$id, $rid, $rate]);
        audit($p, $staff ?? $customer, 'BOOKING_CREATED', 'reservations', $id, 'Rooms: ' . implode(',', array_keys($rates)));
        $p->commit();
        return $id;
    } catch (Throwable $e) {
        $p->rollBack();
        throw $e;
    }
}

function update_reservation_details(PDO $p, int $id, string $in, string $out, int $ad, int $ch, string $req, bool $checkPast): void {
    if (!valid_date($in) || !valid_date($out) || $out <= $in) throw new RuntimeException('Enter valid dates (check-out after check-in).');
    if ($checkPast && $in < date('Y-m-d')) throw new RuntimeException('Check-in date cannot be in the past.');
    if ($ad < 1 || $ch < 0) throw new RuntimeException('At least 1 adult is required.');
    $s = $p->prepare('SELECT rm.room_id, rm.room_number, rt.capacity FROM reservation_rooms rr JOIN rooms rm ON rm.room_id = rr.room_id JOIN room_types rt ON rt.room_type_id = rm.room_type_id WHERE rr.reservation_id = ?');
    $s->execute([$id]);
    $rooms = $s->fetchAll();
    $cap = 0;
    foreach ($rooms as $r) {
        $cap += (int)$r['capacity'];
        if (!room_free($p, (int)$r['room_id'], $in, $out, $id)) throw new RuntimeException('Room ' . $r['room_number'] . ' is already reserved on those dates.');
    }
    if ($rooms && $ad + $ch > $cap) throw new RuntimeException('Guests exceed the room capacity (' . $cap . ').');
    $p->prepare('UPDATE reservations SET check_in = ?, check_out = ?, adults = ?, children = ?, special_request = ? WHERE reservation_id = ?')
      ->execute([$in, $out, $ad, $ch, $req !== '' ? $req : null, $id]);
}
