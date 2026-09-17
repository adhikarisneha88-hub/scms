<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/functions.php';
scms_try_remember_login($conn);

if (scms_is_logged_in()) {
    header('Location: /scms/index.php');
    exit;
}

$errors = [];
$success = false;
$full_name = $username = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!scms_csrf_valid()) {
        $errors[] = 'Your session expired. Please reload this page and try again.';
    } else {
        $full_name = scms_clean($_POST['full_name'] ?? '');
        $username  = scms_clean($_POST['username'] ?? '');
        $email     = scms_clean($_POST['email'] ?? '');
        $password  = $_POST['password'] ?? '';
        $confirm   = $_POST['confirm_password'] ?? '';

        // ---- Section 1: account details ----
        if ($full_name === '' || mb_strlen($full_name) < 2) {
            $errors[] = 'Please enter your full name.';
        }
        if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
            $errors[] = 'Username must be 3-30 characters (letters, numbers, underscore only).';
        }

        // ---- Section 2: login credentials ----
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        $pwError = scms_password_policy_error($password);
        if ($pwError) {
            $errors[] = $pwError;
        }
        if ($password !== $confirm) {
            $errors[] = 'Passwords do not match.';
        }

        // ---- Uniqueness (server-side, cannot be skipped by disabling JS) ----
        if (empty($errors)) {
            $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, 'ss', $username, $email);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);
            if (mysqli_stmt_num_rows($stmt) > 0) {
                $errors[] = 'That username or email is already registered.';
            }
            mysqli_stmt_close($stmt);
        }

        if (empty($errors)) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            mysqli_begin_transaction($conn);
            try {
                $stmt = mysqli_prepare($conn, "INSERT INTO users (full_name, username, email, password, role) VALUES (?, ?, ?, ?, 'student')");
                mysqli_stmt_bind_param($stmt, 'ssss', $full_name, $username, $email, $hash);
                mysqli_stmt_execute($stmt);
                $newUserId = mysqli_insert_id($conn);
                mysqli_stmt_close($stmt);

                $stmt = mysqli_prepare($conn, "INSERT INTO membership_requests (user_id, status) VALUES (?, 'Pending')");
                mysqli_stmt_bind_param($stmt, 'i', $newUserId);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                mysqli_commit($conn);
                $success = true;
                unset($_SESSION['csrf_token']);
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $errors[] = 'Something went wrong submitting your request. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Request Membership - SCMS</title>
<link rel="stylesheet" href="/scms/assets/css/style.css">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card wide">
        <h1>Request Membership</h1>
        <p class="sub">Create your account and submit it for admin approval</p>

        <?php if ($success): ?>
            <div class="alert alert-success">
                Your membership request has been submitted and is now <strong>Pending</strong>.
                An admin will review it. You can log in at any time to check your status.
            </div>
            <a href="login.php" class="btn btn-primary btn-block">Go to Login</a>
        <?php else: ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error" id="serverErrors">
                    <?php foreach ($errors as $e) echo scms_clean($e) . '<br>'; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="membership_request.php" id="membershipForm" novalidate>
                <?php scms_csrf_field(); ?>

                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" id="full_name" name="full_name" class="form-control" value="<?php echo scms_clean($full_name); ?>">
                    <div class="field-error" id="full_nameError"></div>
                </div>
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" class="form-control" value="<?php echo scms_clean($username); ?>">
                    <div class="field-hint">3-30 characters: letters, numbers, underscore only.</div>
                    <div class="field-error" id="usernameError"></div>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" class="form-control" value="<?php echo scms_clean($email); ?>">
                    <div class="field-error" id="emailError"></div>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control">
                    <div class="field-hint">At least 8 characters, with at least one letter and one number.</div>
                    <div class="field-error" id="passwordError"></div>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control">
                    <div class="field-error" id="confirm_passwordError"></div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Submit Request</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<script>
(function () {
    var form = document.getElementById('membershipForm');
    if (!form) return;

    var fields = {
        full_name: document.getElementById('full_name'),
        username: document.getElementById('username'),
        email: document.getElementById('email'),
        password: document.getElementById('password'),
        confirm_password: document.getElementById('confirm_password')
    };
    var errors = {
        full_name: document.getElementById('full_nameError'),
        username: document.getElementById('usernameError'),
        email: document.getElementById('emailError'),
        password: document.getElementById('passwordError'),
        confirm_password: document.getElementById('confirm_passwordError')
    };

    function setError(name, message) {
        fields[name].classList.add('invalid');
        errors[name].textContent = message;
        errors[name].classList.add('show');
    }
    function clearError(name) {
        fields[name].classList.remove('invalid');
        errors[name].textContent = '';
        errors[name].classList.remove('show');
    }

    function validateAll() {
        var ok = true;
        var name = fields.full_name.value.trim();
        var uname = fields.username.value.trim();
        var email = fields.email.value.trim();
        var pw = fields.password.value;
        var confirm = fields.confirm_password.value;

        if (name.length < 2) { setError('full_name', 'Please enter your full name.'); ok = false; }
        else clearError('full_name');

        if (!/^[A-Za-z0-9_]{3,30}$/.test(uname)) {
            setError('username', 'Username must be 3-30 characters (letters, numbers, underscore only).');
            ok = false;
        } else clearError('username');

        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            setError('email', 'Please enter a valid email address.');
            ok = false;
        } else clearError('email');

        if (pw.length < 8 || !/[A-Za-z]/.test(pw) || !/[0-9]/.test(pw)) {
            setError('password', 'At least 8 characters, with a letter and a number.');
            ok = false;
        } else clearError('password');

        if (confirm !== pw || confirm === '') {
            setError('confirm_password', 'Passwords do not match.');
            ok = false;
        } else clearError('confirm_password');

        return ok;
    }

    Object.keys(fields).forEach(function (name) {
        fields[name].addEventListener('input', function () {
            if (fields[name].classList.contains('invalid')) validateAll();
        });
        fields[name].addEventListener('blur', validateAll);
    });

    form.addEventListener('submit', function (e) {
        if (!validateAll()) {
            e.preventDefault();
            for (var key in fields) {
                if (fields[key].classList.contains('invalid')) { fields[key].focus(); break; }
            }
        }
    });
})();
</script>
</body>
</html>
