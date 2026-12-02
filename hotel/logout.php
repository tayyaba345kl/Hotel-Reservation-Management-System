<?php
require __DIR__ . '/config.php';
$_SESSION = [];
session_destroy();
session_start();
flash('ok', 'You have been logged out.');
redirect(url('login.php'));
