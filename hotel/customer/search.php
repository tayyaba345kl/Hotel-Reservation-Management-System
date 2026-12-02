<?php
require __DIR__ . '/../config.php';
$u = require_role(['CUSTOMER']);
$mode = 'customer';
require __DIR__ . '/../includes/booking_flow.php';
