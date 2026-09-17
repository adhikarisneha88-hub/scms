<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';
scms_try_remember_login($conn);
scms_require_admin();

$success = '';
$errors = [];
$allowedStatuses = ['New', 'Under Review', 'Resolved', 'Rejected'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complaint_id'], $_POST['action'])) {
    if (!scms_csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        $complaintId = (int)$_POST['complaint_id'];

        if ($_POST['action'] === 'set_status') {
            $status = $_POST['status'] ?? '';
            if (!in_array($status, $allowedStatuses, true)) {
                $errors[] = 'Invalid status.';
            } else {
                $stmt = mysqli_prepare($conn, "UPDATE complaints SET status = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, 'si', $status, $complaintId);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $success = scms_complaint_code($complaintId) . ' marked as ' . $status . '.';
            }
        } elseif ($_POST['action'] === 'save_feedback') {
            $feedbackText = trim($_POST['admin_feedback'] ?? '');
            $makePublic = isset($_POST['is_public']);

            mysqli_begin_transaction($conn);
            try {
                if ($feedbackText === '') {
                    $stmt = mysqli_prepare($conn, "DELETE FROM feedback WHERE complaint_id = ?");
                    mysqli_stmt_bind_param($stmt, 'i', $complaintId);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                } else {
                    $stmt = mysqli_prepare($conn, "INSERT INTO feedback (complaint_id, content) VALUES (?, ?) ON DUPLICATE KEY UPDATE content = VALUES(content)");
                    mysqli_stmt_bind_param($stmt, 'is', $complaintId, $feedbackText);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }

                if ($makePublic) {
                    $stmt = mysqli_prepare($conn, "INSERT IGNORE INTO public_comments (complaint_id) VALUES (?)");
                    mysqli_stmt_bind_param($stmt, 'i', $complaintId);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                } else {
                    $stmt = mysqli_prepare($conn, "DELETE FROM public_comments WHERE complaint_id = ?");
                    mysqli_stmt_bind_param($stmt, 'i', $complaintId);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }

                mysqli_commit($conn);
                $success = 'Feedback and publication saved for ' . scms_complaint_code($complaintId) . '.';
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $errors[] = 'Something went wrong saving feedback.';
            }
        }
    }
}

$search = scms_clean($_GET['search'] ?? '');
$statusFilter = scms_clean($_GET['status'] ?? '');

$sql = "SELECT c.id, c.content, c.status, c.created_at, f.content AS feedback,
               u.full_name, u.username,
               (pc.id IS NOT NULL) AS is_public
        FROM complaints c
        JOIN users u ON u.id = c.student_id
        LEFT JOIN feedback f ON f.complaint_id = c.id
        LEFT JOIN public_comments pc ON pc.complaint_id = c.id
        WHERE 1=1";
$types = '';
$params = [];

if ($search !== '') {
    $sql .= " AND (c.content LIKE ? OR u.full_name LIKE ? OR u.username LIKE ? OR c.id = ?)";
    $like = "%$search%";
    $types .= 'sssi';
    $params[] = $like; $params[] = $like; $params[] = $like;
    $params[] = (int)preg_replace('/\D/', '', $search) ?: 0;
}
if ($statusFilter !== '' && in_array($statusFilter, $allowedStatuses, true)) {
    $sql .= " AND c.status = ?";
    $types .= 's';
    $params[] = $statusFilter;
}
$sql .= " ORDER BY c.created_at DESC";

$stmt = mysqli_prepare($conn, $sql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$complaints = [];
while ($row = mysqli_fetch_assoc($res)) $complaints[] = $row;
mysqli_stmt_close($stmt);

$pageTitle = 'Complaints';
$active = 'complaints';
include __DIR__ . '/../includes/admin_header.php';
?>

<div class="page-title">
    <div><h1>Manage Complaints</h1><p>View, search, filter, and update every submitted complaint.</p></div>
</div>

<?php if ($success): ?><div class="alert alert-success"><?php echo scms_clean($success); ?></div><?php endif; ?>
<?php if (!empty($errors)): ?><div class="alert alert-error"><?php foreach ($errors as $e) echo scms_clean($e) . '<br>'; ?></div><?php endif; ?>

<div class="card">
    <form method="GET" action="complaints.php" class="filters-row">
        <input type="text" name="search" class="form-control" placeholder="Search by ID, student, or content" value="<?php echo scms_clean($search); ?>">
        <select name="status" class="form-control">
            <option value="">All Statuses</option>
            <?php foreach ($allowedStatuses as $s): ?>
                <option value="<?php echo $s; ?>" <?php echo $statusFilter === $s ? 'selected' : ''; ?>><?php echo $s; ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary">Filter</button>
        <a href="complaints.php" class="btn btn-outline">Reset</a>
    </form>
</div>

<?php if (empty($complaints)): ?>
    <div class="card"><div class="empty-state">No complaints match your search/filter.</div></div>
<?php else: ?>
    <?php foreach ($complaints as $c): ?>
        <div class="complaint-card">
            <div class="complaint-card-head">
                <span class="complaint-id"><?php echo scms_complaint_code($c['id']); ?></span>
                <span class="badge <?php echo scms_status_badge_class($c['status']); ?>"><?php echo scms_clean($c['status']); ?></span>
            </div>
            <div class="complaint-date">
                Submitted <?php echo scms_format_date($c['created_at']); ?> by
                <strong><?php echo scms_clean($c['full_name']); ?></strong> (<?php echo scms_clean($c['username']); ?>) &mdash; internal reference only
            </div>
            <div class="complaint-content"><?php echo nl2br(scms_clean($c['content'])); ?></div>

            <!-- Quick one-click status buttons -->
            <div class="form-group">
                <label>Set Status</label>
                <div class="reaction-row">
                    <?php foreach ($allowedStatuses as $s): ?>
                        <form method="POST" action="complaints.php" style="display:inline;">
                            <?php scms_csrf_field(); ?>
                            <input type="hidden" name="complaint_id" value="<?php echo $c['id']; ?>">
                            <input type="hidden" name="action" value="set_status">
                            <input type="hidden" name="status" value="<?php echo $s; ?>">
                            <button type="submit" class="reaction-btn <?php echo $c['status'] === $s ? 'active support' : ''; ?>" <?php echo $c['status'] === $s ? 'disabled' : ''; ?>>
                                <?php echo $s; ?>
                            </button>
                        </form>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Feedback + publication, saved together -->
            <form method="POST" action="complaints.php">
                <?php scms_csrf_field(); ?>
                <input type="hidden" name="complaint_id" value="<?php echo $c['id']; ?>">
                <input type="hidden" name="action" value="save_feedback">
                <div class="form-group">
                    <label>Admin Feedback</label>
                    <textarea name="admin_feedback" class="form-control" rows="3" placeholder="Write a reply to the student..."><?php echo scms_clean($c['feedback']); ?></textarea>
                </div>
                <div class="form-group checkbox-row">
                    <input type="checkbox" id="pub<?php echo $c['id']; ?>" name="is_public" <?php echo $c['is_public'] ? 'checked' : ''; ?>>
                    <label for="pub<?php echo $c['id']; ?>" style="margin:0;font-weight:400;">Make this complaint Public (shown as Anonymous)</label>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Save Feedback</button>
            </form>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
