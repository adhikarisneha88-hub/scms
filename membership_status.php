<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
scms_try_remember_login($conn);
scms_require_login();

if (scms_current_role() !== 'student') {
    header('Location: /scms/index.php');
    exit;
}

$status = scms_membership_status($conn, $_SESSION['user_id']);

if ($status === 'Accepted') {
    header('Location: /scms/student/dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Membership Status - SCMS</title>
<link rel="stylesheet" href="/scms/assets/css/style.css">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card">
        <h1>Membership Status</h1>
        <?php if ($status === 'Rejected'): ?>
            <div class="alert alert-error" style="text-align:center;font-weight:600;">
                Sorry, your membership request is rejected.
            </div>
            <p class="sub" style="margin-top:0;">If you believe this was a mistake, please contact the college administration.</p>
        <?php else: ?>
            <div class="alert alert-warning" style="text-align:center;font-weight:600;">
                Your membership request is still Pending admin approval.
            </div>
            <p class="sub" style="margin-top:0;">You'll be able to access the student portal as soon as it's accepted. Check back later.</p>
        <?php endif; ?>
        <a href="/scms/logout.php" class="btn btn-outline btn-block">Logout</a>
    </div>
</div>
</body>
</html>
