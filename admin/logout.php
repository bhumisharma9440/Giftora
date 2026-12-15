<?php
require_once __DIR__ . '/../includes/auth.php';
unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_role']);
setFlash('info', 'Signed out of Admin Portal.');
redirect('admin/login.php');
