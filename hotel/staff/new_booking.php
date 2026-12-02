<?php
require __DIR__ . '/../config.php';
$u = require_role(['STAFF', 'ADMIN']);
$mode = 'staff';
require __DIR__ . '/../includes/booking_flow.php';
