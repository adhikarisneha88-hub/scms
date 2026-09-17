<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';
scms_try_remember_login($conn);
scms_require_admin();

$success = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complaint_id'], $_POST['action']))
     {
    if (!scms_csrf_valid())
         {
        $errors[] = 'Your session expired. Please try again.';
    } else
     {
        $complaintId = (int)$_POST['complaint_id'];

               if ($_POST['action'] === 'unpublish') 
                {
            $stmt = mysqli_prepare($conn, "DELETE FROM public_comments WHERE complaint_id = ?");
            mysqli_stmt_bind_param($stmt, 'i', $complaintId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $success = 'Comment removed from public view.';
        }
        }
    }


$public = [];
$res = mysqli_query($conn, "
    SELECT pc.complaint_id, c.id, c.content, c.status, pc.published_at, f.content AS feedback,
           u.full_name, u.username,
           SUM(r.reaction_type = 'Support') AS support_count,
           SUM(r.reaction_type = 'Unsupport') AS unsupport_count
    FROM public_comments pc
    JOIN complaints c ON c.id = pc.complaint_id
    JOIN users u ON u.id = c.student_id
    LEFT JOIN feedback f ON f.complaint_id = c.id
    LEFT JOIN reactions r ON r.public_comment_id = pc.id
    GROUP BY pc.complaint_id, c.id, c.content, c.status, pc.published_at, f.content, u.full_name, u.username
    ORDER BY pc.published_at DESC
");
while ($row = mysqli_fetch_assoc($res)) $public[] = $row;

$pageTitle = 'Public Complaints';
$active = 'comments';
include __DIR__ . '/../includes/admin_header.php';
?>

<div class="page-title">
    <div><h1>Public Complaints</h1><p>All complaints currently visible to the public. Displayed publicly as Anonymous.</p></div>
</div>

<?php if ($success): ?><div class="alert alert-success"><?php echo scms_clean($success); ?></div><?php endif; ?>
<?php if (!empty($errors)): ?><div class="alert alert-error"><?php foreach ($errors as $e) echo scms_clean($e) . '<br>'; ?></div><?php endif; ?>

<div class="card">
    <?php if (empty($public)): ?>
        <div class="empty-state">No public comments right now.</div>
    <?php else: ?>
        <?php foreach ($public as $p): ?>
            <div class="public-comment">
                <div class="complaint-card-head">
                    <span class="complaint-id"><?php echo scms_complaint_code($p['id']); ?></span>
                    <span class="badge <?php echo scms_status_badge_class($p['status']); ?>"><?php echo scms_clean($p['status']); ?></span>
                </div>
                <div class="who">Public as: Anonymous &middot; internally <?php echo scms_clean($p['full_name']); ?> (<?php echo scms_clean($p['username']); ?>) &middot; <?php echo scms_format_date($p['published_at']); ?></div>
                <div><?php echo nl2br(scms_clean($p['content'])); ?></div>
                <div class="reaction-row">
                    <span class="badge badge-resolved">&#9650; <?php echo (int)$p['support_count']; ?> Support</span>
                    <span class="badge badge-rejected">&#9660; <?php echo (int)$p['unsupport_count']; ?> Unsupport</span>
                </div>

                <form method="POST" action="comments.php" style="margin-top:8px;">
                    <?php scms_csrf_field(); ?>
                    <input type="hidden" name="complaint_id" value="<?php echo $p['id']; ?>">
                    <input type="hidden" name="action" value="unpublish">
                    <button type="submit" class="btn btn-danger btn-sm">Remove from Public</button>
                </form>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
