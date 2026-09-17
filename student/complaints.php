<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';
scms_try_remember_login($conn);
scms_require_active_student($conn);

$studentId = $_SESSION['user_id'];
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'new_complaint') {
    if (!scms_csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        $content = trim($_POST['content'] ?? '');
        if ($content === '') {
            $errors[] = 'Please describe your complaint before submitting.';
        } elseif (mb_strlen($content) > 5000) {
            $errors[] = 'Complaint text is too long (max 5000 characters).';
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO complaints (student_id, content, status) VALUES (?, ?, 'New')");
            mysqli_stmt_bind_param($stmt, 'is', $studentId, $content);
            if (mysqli_stmt_execute($stmt)) {
                $success = 'Your complaint has been submitted successfully.';
            } else {
                $errors[] = 'Something went wrong. Please try again.';
            }
            mysqli_stmt_close($stmt);
        }
    }
}

// Fetch this student's complaints, optionally filtered by status (via ?status=), newest first.
$allowedStatuses = ['New', 'Under Review', 'Resolved', 'Rejected'];
$statusFilter = scms_clean($_GET['status'] ?? '');

$sql = "
    SELECT c.id, c.content, c.status, c.created_at, f.content AS feedback
    FROM complaints c
    LEFT JOIN feedback f ON f.complaint_id = c.id
    WHERE c.student_id = ?";
$types = 'i';
$params = [$studentId];

if ($statusFilter !== '' && in_array($statusFilter, $allowedStatuses, true)) {
    $sql .= " AND c.status = ?";
    $types .= 's';
    $params[] = $statusFilter;
}
$sql .= " ORDER BY c.created_at DESC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$complaints = [];
while ($row = mysqli_fetch_assoc($res)) $complaints[] = $row;
mysqli_stmt_close($stmt);

$openModal = isset($_GET['new']) || !empty($errors);

$pageTitle = 'My Complaints';
$active = 'complaints';
include __DIR__ . '/../includes/student_header.php';
?>

<div class="page-title">
    <div>
        <h1>My Complaints</h1>
        <p>View your past complaints, their status, and admin feedback.</p>
    </div>
    <button class="btn btn-primary" onclick="scmsOpenModal('newComplaintModal')">+ New Complaint</button>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo scms_clean($success); ?></div>
<?php endif; ?>
<?php if (!empty($errors) && !$openModal): ?>
    <div class="alert alert-error"><?php foreach ($errors as $e) echo scms_clean($e) . '<br>'; ?></div>
<?php endif; ?>

<div class="card">
    <div class="filters-row" style="margin-bottom:0;">
        <span style="align-self:center;font-weight:600;font-size:.9rem;">Filter:</span>
        <a href="complaints.php" class="btn <?php echo $statusFilter === '' ? 'btn-primary' : 'btn-outline'; ?> btn-sm">All</a>
        <?php foreach ($allowedStatuses as $s): ?>
            <a href="complaints.php?status=<?php echo urlencode($s); ?>" class="btn <?php echo $statusFilter === $s ? 'btn-primary' : 'btn-outline'; ?> btn-sm"><?php echo $s; ?></a>
        <?php endforeach; ?>
    </div>
</div>

<div class="card">
    <h2 class="section-title">Past Complaints</h2>
    <?php if (empty($complaints)): ?>
        <div class="empty-state">
            <?php echo $statusFilter !== '' ? 'No complaints with this status.' : 'You haven\'t submitted any complaints yet. Click "+ New Complaint" to get started.'; ?>
        </div>
    <?php else: ?>
        <?php foreach ($complaints as $c): ?>
            <div class="complaint-card">
                <div class="complaint-card-head">
                    <span class="complaint-id"><?php echo scms_complaint_code($c['id']); ?></span>
                    <span class="badge <?php echo scms_status_badge_class($c['status']); ?>"><?php echo scms_clean($c['status']); ?></span>
                </div>
                <div class="complaint-date">Submitted <?php echo scms_format_date($c['created_at']); ?></div>
                <div class="complaint-content"><?php echo nl2br(scms_clean($c['content'])); ?></div>
                <?php if (!empty($c['feedback'])): ?>
                    <div class="complaint-feedback"><strong>Admin Feedback:</strong> <?php echo nl2br(scms_clean($c['feedback'])); ?></div>
                <?php else: ?>
                    <div class="complaint-feedback none">No feedback yet</div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<div class="modal-overlay <?php echo $openModal ? 'open' : ''; ?>" id="newComplaintModal">
    <div class="modal-box">
        <h2>Submit New Complaint</h2>
        <?php if (!empty($errors) && $openModal): ?>
            <div class="alert alert-error"><?php foreach ($errors as $e) echo scms_clean($e) . '<br>'; ?></div>
        <?php endif; ?>
        <form method="POST" action="complaints.php">
            <?php scms_csrf_field(); ?>
            <input type="hidden" name="action" value="new_complaint">
            <div class="form-group">
                <label>Complaint Details</label>
                <textarea name="content" class="form-control" rows="6" placeholder="Describe your complaint..." required><?php echo isset($_POST['content']) ? scms_clean($_POST['content']) : ''; ?></textarea>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" onclick="scmsCloseModal('newComplaintModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Submit Complaint</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>