<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';
scms_try_remember_login($conn);
scms_require_admin();

$success = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!scms_csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    } elseif (isset($_POST['request_id'], $_POST['decision'])) {
        $requestId = (int)$_POST['request_id'];
        $decision = $_POST['decision'] === 'Accepted' ? 'Accepted' : 'Rejected';

        $stmt = mysqli_prepare($conn, "UPDATE membership_requests SET status = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'si', $decision, $requestId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $success = 'Request #' . $requestId . ' marked as ' . $decision . '.';
    } elseif (isset($_POST['action'], $_POST['user_id']) && $_POST['action'] === 'remove_member') {
        $userId = (int)$_POST['user_id'];

        // Only ever remove student accounts - never allow this to touch an admin.
        $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ? AND role = 'student'");
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $deleted = mysqli_stmt_affected_rows($stmt) > 0;
        mysqli_stmt_close($stmt);

        // Deleting the user cascades (via foreign keys) to their membership
        // request, complaints, feedback, public comments, and reactions.
        $success = $deleted ? 'Member removed. Their account and all related data have been deleted.' : 'That member could not be found.';
    }
}

$requests = [];
$res = mysqli_query($conn, "
    SELECT m.id, m.status, m.created_at, u.id AS user_id, u.full_name, u.username, u.email
    FROM membership_requests m
    JOIN users u ON u.id = m.user_id
    ORDER BY (m.status = 'Pending') DESC, m.created_at DESC
");
while ($row = mysqli_fetch_assoc($res)) $requests[] = $row;

$pageTitle = 'Membership Requests';
$active = 'requests';
include __DIR__ . '/../includes/admin_header.php';
?>

<div class="page-title">
    <div><h1>Membership Requests</h1><p>Review and approve or reject student membership requests. You can also remove a member's account at any time.</p></div>
</div>

<?php if ($success): ?><div class="alert alert-success"><?php echo scms_clean($success); ?></div><?php endif; ?>
<?php if (!empty($errors)): ?><div class="alert alert-error"><?php foreach ($errors as $e) echo scms_clean($e) . '<br>'; ?></div><?php endif; ?>

<div class="card">
    <?php if (empty($requests)): ?>
        <div class="empty-state">No membership requests yet.</div>
    <?php else: ?>
        <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Student</th><th>Username / Email</th><th>Submitted</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($requests as $r): ?>
                <tr>
                    <td><?php echo scms_clean($r['full_name']); ?></td>
                    <td><?php echo scms_clean($r['username']); ?><br><span style="color:var(--muted);font-size:.8rem;"><?php echo scms_clean($r['email']); ?></span></td>
                    <td><?php echo scms_format_date($r['created_at']); ?></td>
                    <td><span class="badge <?php echo scms_membership_badge_class($r['status']); ?>"><?php echo scms_clean($r['status']); ?></span></td>
                    <td>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;">
                            <?php if ($r['status'] === 'Pending'): ?>
                                <form method="POST" action="requests.php" style="display:flex;gap:6px;">
                                    <?php scms_csrf_field(); ?>
                                    <input type="hidden" name="request_id" value="<?php echo $r['id']; ?>">
                                    <button type="submit" name="decision" value="Accepted" class="btn btn-success btn-sm">Accept</button>
                                    <button type="submit" name="decision" value="Rejected" class="btn btn-danger btn-sm">Reject</button>
                                </form>
                            <?php endif; ?>
                            <button type="button" class="btn btn-outline btn-sm remove-member-btn" style="color:var(--danger);border-color:var(--danger);" data-user-id="<?php echo (int)$r['user_id']; ?>" data-name="<?php echo scms_clean($r['full_name']); ?>">Remove Member</button>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</div>

<div class="modal-overlay" id="removeMemberModal">
    <div class="modal-box">
        <h2>Remove member?</h2>
        <p style="color:var(--muted);font-size:.92rem;">
            This will permanently delete <strong id="removeMemberName"></strong>'s account, complaints, and feedback. This cannot be undone.
        </p>
        <form method="POST" action="requests.php">
            <?php scms_csrf_field(); ?>
            <input type="hidden" name="action" value="remove_member">
            <input type="hidden" name="user_id" id="removeUserId" value="">
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" onclick="scmsCloseModal('removeMemberModal')">Cancel</button>
                <button type="submit" class="btn btn-danger">Remove Member</button>
            </div>
        </form>
    </div>
</div>

<script>
document.querySelectorAll('.remove-member-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.getElementById('removeUserId').value = btn.dataset.userId;
        document.getElementById('removeMemberName').textContent = btn.dataset.name;
        scmsOpenModal('removeMemberModal');
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>