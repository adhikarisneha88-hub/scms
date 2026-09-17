<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
scms_try_remember_login($conn);
scms_require_active_student($conn);

$studentId = $_SESSION['user_id'];
$stmt = mysqli_prepare($conn, "SELECT status, created_at, updated_at FROM membership_requests WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $studentId);
mysqli_stmt_execute($stmt);
$request = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

$pageTitle = 'Membership';
$active = 'membership';
include __DIR__ . '/../includes/student_header.php';
?>

<div class="page-title">
    <div>
        <h1>Membership</h1>
        <p>Your account's membership status.</p>
    </div>
</div>

<div class="card">
    <p style="margin:0 0 12px;">Status: <span class="badge <?php echo scms_membership_badge_class($request['status']); ?>"><?php echo scms_clean($request['status']); ?></span></p>
    <p style="color:var(--muted);font-size:.9rem;margin:0;">
        Requested <?php echo scms_format_date($request['created_at']); ?>
        <?php if ($request['updated_at'] !== $request['created_at']): ?>
            &middot; last updated <?php echo scms_format_date($request['updated_at']); ?>
        <?php endif; ?>
    </p>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
