<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
scms_logout($conn);
header('Location: /scms/login.php');
exit;
