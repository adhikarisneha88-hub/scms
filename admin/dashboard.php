<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
scms_try_remember_login($conn);
scms_require_admin();

$newComplaints = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM complaints WHERE status = 'New'"))['c'];
$totalComplaints = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM complaints"))['c'];
$newRequests = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM membership_requests WHERE status = 'Pending'"))['c'];
$resolvedComplaints = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM complaints WHERE status = 'Resolved'"))['c'];

$public = [];
$res = mysqli_query($conn, "
    SELECT pc.id AS public_id, c.content, pc.published_at, u.full_name, u.username,
           SUM(r.reaction_type = 'Support') AS support_count,
           SUM(r.reaction_type = 'Unsupport') AS unsupport_count
    FROM public_comments pc
    JOIN complaints c ON c.id = pc.complaint_id
    JOIN users u ON u.id = c.student_id
    LEFT JOIN reactions r ON r.public_comment_id = pc.id
    GROUP BY pc.id, c.content, pc.published_at, u.full_name, u.username
    ORDER BY pc.published_at DESC
    LIMIT 8
");
while ($row = mysqli_fetch_assoc($res)) $public[] = $row;

$pageTitle = 'Dashboard';
$active = 'home';
include __DIR__ . '/../includes/admin_header.php';
?>

<div class="page-title">
    <div><h1>Admin Dashboard</h1><p>Current status, pulled live from the database.</p></div>
</div>

<div class="stat-grid">
    <a class="stat-card stat-card-link" href="complaints.php?status=New">
        <div class="stat-number"><?php echo (int)$newComplaints; ?></div><div class="stat-label">New Complaints Received</div>
    </a>
    <a class="stat-card stat-card-link" href="requests.php">
        <div class="stat-number"><?php echo (int)$newRequests; ?></div><div class="stat-label">New Requests</div>
    </a>
    <a class="stat-card stat-card-link" href="complaints.php">
        <div class="stat-number"><?php echo (int)$totalComplaints; ?></div><div class="stat-label">Total Complaints</div>
    </a>
    <a class="stat-card stat-card-link" href="complaints.php?status=Resolved">
        <div class="stat-number"><?php echo (int)$resolvedComplaints; ?></div><div class="stat-label">Resolved Complaints</div>
    </a>
</div>

<div class="card">
    <div class="page-title" style="margin-bottom:12px;">
        <h2 class="section-title" style="margin:0;">Public Complaints</h2>
        <a href="comments.php" class="btn btn-outline btn-sm">Manage All</a>
    </div>
    <?php if (empty($public)): ?>
        <div class="empty-state">No public comments yet.</div>
    <?php else: ?>
        <?php foreach ($public as $p): ?>
            <div class="public-comment">
                <div class="who">Anonymous (internally: <?php echo scms_clean($p['full_name']); ?>, <?php echo scms_clean($p['username']); ?>) &middot; <?php echo scms_format_date($p['published_at']); ?></div>
                <div><?php echo nl2br(scms_clean($p['content'])); ?></div>
                <div class="reaction-row">
                    <span class="badge badge-resolved">&#9650; <?php echo (int)$p['support_count']; ?> Support</span>
                    <span class="badge badge-rejected">&#9660; <?php echo (int)$p['unsupport_count']; ?> Unsupport</span>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
