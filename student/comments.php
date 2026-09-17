<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';
scms_try_remember_login($conn);
scms_require_active_student($conn);

$studentId = $_SESSION['user_id'];
$flashError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'react') {
    if (!scms_csrf_valid()) {
        $flashError = 'Your session expired. Please try again.';
    } else {
        $publicCommentId = (int)($_POST['public_comment_id'] ?? 0);
        $reaction = $_POST['reaction'] ?? '';

        if ($publicCommentId > 0 && in_array($reaction, ['Support', 'Unsupport'], true)) {
            // Confirm the target public comment actually exists (defense in depth).
            $chk = mysqli_prepare($conn, "SELECT id FROM public_comments WHERE id = ? LIMIT 1");
            mysqli_stmt_bind_param($chk, 'i', $publicCommentId);
            mysqli_stmt_execute($chk);
            mysqli_stmt_store_result($chk);
            $exists = mysqli_stmt_num_rows($chk) > 0;
            mysqli_stmt_close($chk);

            if ($exists) {
                $stmt = mysqli_prepare($conn, "SELECT id, reaction_type FROM reactions WHERE public_comment_id = ? AND student_id = ? LIMIT 1");
                mysqli_stmt_bind_param($stmt, 'ii', $publicCommentId, $studentId);
                mysqli_stmt_execute($stmt);
                $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                mysqli_stmt_close($stmt);

                if (!$existing) {
                    $stmt = mysqli_prepare($conn, "INSERT INTO reactions (public_comment_id, student_id, reaction_type) VALUES (?, ?, ?)");
                    mysqli_stmt_bind_param($stmt, 'iis', $publicCommentId, $studentId, $reaction);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                } elseif ($existing['reaction_type'] === $reaction) {
                    // Same reaction clicked again -> remove it.
                    $stmt = mysqli_prepare($conn, "DELETE FROM reactions WHERE id = ?");
                    mysqli_stmt_bind_param($stmt, 'i', $existing['id']);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                } else {
                    // Opposite reaction clicked -> replace it.
                    $stmt = mysqli_prepare($conn, "UPDATE reactions SET reaction_type = ? WHERE id = ?");
                    mysqli_stmt_bind_param($stmt, 'si', $reaction, $existing['id']);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
            }
        }
        // Post/redirect/get so a page refresh never resubmits the reaction.
        header('Location: /scms/student/comments.php');
        exit;
    }
}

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
");
while ($row = mysqli_fetch_assoc($res)) $public[] = $row;

// This student's own current reaction per public comment, so buttons can show "active".
$myReactions = [];
$stmt = mysqli_prepare($conn, "SELECT public_comment_id, reaction_type FROM reactions WHERE student_id = ?");
mysqli_stmt_bind_param($stmt, 'i', $studentId);
mysqli_stmt_execute($stmt);
$res2 = mysqli_stmt_get_result($stmt);
while ($row = mysqli_fetch_assoc($res2)) $myReactions[$row['public_comment_id']] = $row['reaction_type'];
mysqli_stmt_close($stmt);

$pageTitle = 'Public Complaints';
$active = 'comments';
include __DIR__ . '/../includes/student_header.php';
?>

<div class="page-title">
    <div>
        <h1>Public Complaints</h1>
        <p>Complaints approved by the admin for public visibility. All identities are shown as Anonymous.</p>
    </div>
</div>

<?php if ($flashError): ?>
    <div class="alert alert-error"><?php echo scms_clean($flashError); ?></div>
<?php endif; ?>

<div class="card">
    <?php if (empty($public)): ?>
        <div class="empty-state">No public complaints at this time.</div>
    <?php else: ?>
        <?php foreach ($public as $p): ?>
            <?php $mine = $myReactions[$p['public_id']] ?? null; ?>
            <div class="public-comment">
                <div class="who">Anonymous &middot; <?php echo scms_format_date($p['published_at']); ?></div>
                <div><?php echo nl2br(scms_clean($p['content'])); ?></div>
                <div class="reaction-row">
                    <form method="POST" action="comments.php" style="display:inline;">
                        <?php scms_csrf_field(); ?>
                        <input type="hidden" name="action" value="react">
                        <input type="hidden" name="public_comment_id" value="<?php echo (int)$p['public_id']; ?>">
                        <input type="hidden" name="reaction" value="Support">
                        <button type="submit" class="reaction-btn support <?php echo $mine === 'Support' ? 'active' : ''; ?>">
                            &#9650; Support (<?php echo (int)$p['support_count']; ?>)
                        </button>
                    </form>
                    <form method="POST" action="comments.php" style="display:inline;">
                        <?php scms_csrf_field(); ?>
                        <input type="hidden" name="action" value="react">
                        <input type="hidden" name="public_comment_id" value="<?php echo (int)$p['public_id']; ?>">
                        <input type="hidden" name="reaction" value="Unsupport">
                        <button type="submit" class="reaction-btn unsupport <?php echo $mine === 'Unsupport' ? 'active' : ''; ?>">
                            &#9660; Unsupport (<?php echo (int)$p['unsupport_count']; ?>)
                        </button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
