<?php
require_once __DIR__ . '/../includes/auth.php';
unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['applied_coupon']);
setFlash('info', 'You have been signed out.');
redirect('index.php');
