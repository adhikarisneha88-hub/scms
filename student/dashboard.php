<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
scms_try_remember_login($conn);
scms_require_active_student($conn);

$studentId = $_SESSION['user_id'];

$stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total, SUM(status='New') AS new_count, SUM(status='Under Review') AS review_count, SUM(status='Resolved') AS resolved_count FROM complaints WHERE student_id = ?");
mysqli_stmt_bind_param($stmt, 'i', $studentId);
mysqli_stmt_execute($stmt);
$stats = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

// Latest public complaints (Anonymous), with reaction counts.
$public = [];
$res = mysqli_query($conn, "
    SELECT pc.id AS public_id, c.content, pc.published_at,
           SUM(r.reaction_type = 'Support') AS support_count,
           SUM(r.reaction_type = 'Unsupport') AS unsupport_count
    FROM public_comments pc
    JOIN complaints c ON c.id = pc.complaint_id
    LEFT JOIN reactions r ON r.public_comment_id = pc.id
    GROUP BY pc.id, c.content, pc.published_at
    ORDER BY pc.published_at DESC
    LIMIT 5
");
while ($row = mysqli_fetch_assoc($res)) $public[] = $row;

$pageTitle = 'Home';
$active = 'home';
include __DIR__ . '/../includes/student_header.php';
?>

<div class="page-title">
    <div>
        <h1>Welcome, <?php echo scms_clean($_SESSION['full_name']); ?></h1>
        <p>Here is a quick overview of your account.</p>
    </div>
    <a href="complaints.php?new=1" class="btn btn-primary">+ New Complaint</a>
</div>

<div class="stat-grid">
    <a class="stat-card stat-card-link" href="complaints.php">
        <div class="stat-number"><?php echo (int)($stats['total'] ?? 0); ?></div><div class="stat-label">Total Complaints</div>
    </a>
    <a class="stat-card stat-card-link" href="complaints.php?status=New">
        <div class="stat-number"><?php echo (int)($stats['new_count'] ?? 0); ?></div><div class="stat-label">New</div>
    </a>
    <a class="stat-card stat-card-link" href="complaints.php?status=<?php echo urlencode('Under Review'); ?>">
        <div class="stat-number"><?php echo (int)($stats['review_count'] ?? 0); ?></div><div class="stat-label">Under Review</div>
    </a>
    <a class="stat-card stat-card-link" href="complaints.php?status=Resolved">
        <div class="stat-number"><?php echo (int)($stats['resolved_count'] ?? 0); ?></div><div class="stat-label">Resolved</div>
    </a>
</div>

<div class="card">
    <h2 class="section-title">Recent Public Complaints</h2>
    <?php if (empty($public)): ?>
        <div class="empty-state">No public complaints yet.</div>
    <?php else: ?>
        <?php foreach ($public as $p): ?>
            <div class="public-comment">
                <div class="who">Anonymous &middot; <?php echo scms_format_date($p['published_at']); ?></div>
                <div><?php echo nl2br(scms_clean($p['content'])); ?></div>
                <div class="reaction-row">
                    <span class="badge badge-resolved">&#9650; <?php echo (int)$p['support_count']; ?> Support</span>
                    <span class="badge badge-rejected">&#9660; <?php echo (int)$p['unsupport_count']; ?> Unsupport</span>
                </div>
            </div>
        <?php endforeach; ?>
        <a href="comments.php" class="btn btn-outline btn-sm">View All Public Complaints</a>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>