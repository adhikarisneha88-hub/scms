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

$stmt = mysqli_prepare($conn, "SELECT full_name, username, email, password FROM users WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $studentId);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!scms_csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        $full_name = scms_clean($_POST['full_name'] ?? '');
        $email = scms_clean($_POST['email'] ?? '');
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';

        if ($full_name === '' || $email === '') {
            $errors[] = 'Full name and email are required.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }

        if (empty($errors) && $email !== $user['email']) {
            $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, 'si', $email, $studentId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);
            if (mysqli_stmt_num_rows($stmt) > 0) {
                $errors[] = 'That email is already used by another account.';
            }
            mysqli_stmt_close($stmt);
        }

        $newHash = $user['password'];
        if ($new_password !== '') {
            if ($current_password === '' || !password_verify($current_password, $user['password'])) {
                $errors[] = 'Current password is incorrect.';
            } else {
                $pwError = scms_password_policy_error($new_password);
                if ($pwError) {
                    $errors[] = $pwError;
                } else {
                    $newHash = password_hash($new_password, PASSWORD_DEFAULT);
                }
            }
        }

        if (empty($errors)) {
            $stmt = mysqli_prepare($conn, "UPDATE users SET full_name = ?, email = ?, password = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'sssi', $full_name, $email, $newHash, $studentId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $_SESSION['full_name'] = $full_name;
            $user['full_name'] = $full_name;
            $user['email'] = $email;
            $success = 'Profile updated successfully.';
        }
    }
}

$pageTitle = 'Profile';
$active = 'profile';
include __DIR__ . '/../includes/student_header.php';
?>

<div class="page-title">
    <div><h1>My Profile</h1><p>Update your basic details and password.</p></div>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error"><?php foreach ($errors as $e) echo scms_clean($e) . '<br>'; ?></div>
<?php endif; ?>
<?php if ($success): ?>
    <div class="alert alert-success"><?php echo scms_clean($success); ?></div>
<?php endif; ?>

<div class="card">
    <form method="POST" action="profile.php">
        <?php scms_csrf_field(); ?>
        <div class="form-group">
            <label>Username</label>
            <input type="text" class="form-control" value="<?php echo scms_clean($user['username']); ?>" disabled>
        </div>
        <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="full_name" class="form-control" value="<?php echo scms_clean($user['full_name']); ?>" required>
        </div>
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" class="form-control" value="<?php echo scms_clean($user['email']); ?>" required>
        </div>
        <hr style="border:none;border-top:1px solid var(--border);margin:20px 0;">
        <p style="color:var(--muted);font-size:.9rem;margin-top:0;">Leave password fields blank to keep your current password.</p>
        <div class="form-group"><label>Current Password</label><input type="password" name="current_password" class="form-control"></div>
        <div class="form-group"><label>New Password</label><input type="password" name="new_password" class="form-control"></div>
        <button type="submit" class="btn btn-primary">Save Changes</button>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
