<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
scms_try_remember_login($conn);

if (scms_is_logged_in()) {
    if (scms_current_role() === 'admin') {
        header('Location: /scms/admin/dashboard.php');
    } else {
        $status = scms_membership_status($conn, $_SESSION['user_id']);
        if ($status === 'Accepted') {
            header('Location: /scms/student/dashboard.php');
        } else {
            header('Location: /scms/membership_status.php');
        }
    }
    exit;
}
header('Location: /scms/login.php');
exit;
