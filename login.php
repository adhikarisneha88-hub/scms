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
$identity = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!scms_csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        $identity = scms_clean($_POST['identity'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);

        if ($identity === '' || $password === '') {
            $errors[] = 'Please enter your username/email and password.';
        } else {
            $stmt = mysqli_prepare($conn, "SELECT id, full_name, username, password, role FROM users WHERE username = ? OR email = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, 'ss', $identity, $identity);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['username']  = $user['username'];
                $_SESSION['role']      = $user['role'];
                unset($_SESSION['csrf_token']); // rotate token after privilege change

                if ($remember) {
                    $token = bin2hex(random_bytes(32));
                    $expires = date('Y-m-d H:i:s', strtotime('+30 days'));
                    $upd = mysqli_prepare($conn, "UPDATE users SET remember_token = ?, remember_expires = ? WHERE id = ?");
                    mysqli_stmt_bind_param($upd, 'ssi', $token, $expires, $user['id']);
                    mysqli_stmt_execute($upd);
                    mysqli_stmt_close($upd);
                    setcookie('scms_remember', $token, time() + (30 * 24 * 60 * 60), '/', '', false, true);
                }

                if ($user['role'] === 'admin') {
                    header('Location: /scms/admin/dashboard.php');
                } else {
                    $status = scms_membership_status($conn, $user['id']);
                    if ($status === 'Accepted') {
                        header('Location: /scms/student/dashboard.php');
                    } else {
                        header('Location: /scms/membership_status.php');
                    }
                }
                exit;
            } else {
                $errors[] = 'Invalid username/email or password.';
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
<title>Login - SCMS</title>
<link rel="stylesheet" href="/scms/assets/css/style.css">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card">
        <h1>Student Complaint System</h1>
        <p class="sub">Login to your account</p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $e) echo scms_clean($e) . '<br>'; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php" id="loginForm" novalidate>
            <?php scms_csrf_field(); ?>
            <div class="form-group">
                <label for="identity">Username or Email</label>
                <input type="text" id="identity" name="identity" class="form-control" value="<?php echo scms_clean($identity); ?>" autocomplete="username">
                <div class="field-error" id="identityError"></div>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" autocomplete="current-password">
                <div class="field-error" id="passwordError"></div>
            </div>
            <div class="form-group checkbox-row">
                <input type="checkbox" id="remember" name="remember">
                <label for="remember" style="margin:0;font-weight:400;">Remember Me</label>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Login</button>
        </form>
        <div class="auth-links">
            New here? <a href="membership_request.php"><strong>Request Membership</strong></a>
        </div>
    </div>
</div>

<script>
(function () {
    var form = document.getElementById('loginForm');
    var identity = document.getElementById('identity');
    var password = document.getElementById('password');
    var identityError = document.getElementById('identityError');
    var passwordError = document.getElementById('passwordError');

    function looksLikeEmailAttempt(value) {
        return value.indexOf('@') !== -1;
    }
    function setError(input, errorEl, message) {
        input.classList.add('invalid');
        errorEl.textContent = message;
        errorEl.classList.add('show');
    }
    function clearError(input, errorEl) {
        input.classList.remove('invalid');
        errorEl.textContent = '';
        errorEl.classList.remove('show');
    }
    function validateIdentity() {
        var value = identity.value.trim();
        if (value === '') { setError(identity, identityError, 'Please enter your username or email.'); return false; }
        if (looksLikeEmailAttempt(value) && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
            setError(identity, identityError, "That doesn't look like a valid email address."); return false;
        }
        clearError(identity, identityError); return true;
    }
    function validatePassword() {
        if (password.value === '') { setError(password, passwordError, 'Please enter your password.'); return false; }
        clearError(password, passwordError); return true;
    }

    identity.addEventListener('input', function () { if (identity.classList.contains('invalid')) validateIdentity(); });
    password.addEventListener('input', function () { if (password.classList.contains('invalid')) validatePassword(); });
    identity.addEventListener('blur', validateIdentity);
    identity.addEventListener('keydown', function (e) {
        if (e.key === 'Tab' && !e.shiftKey && !validateIdentity()) e.preventDefault();
    });

    form.addEventListener('submit', function (e) {
        var identityOk = validateIdentity();
        var passwordOk = validatePassword();
        if (!identityOk) { e.preventDefault(); identity.focus(); return; }
        if (!passwordOk) { e.preventDefault(); password.focus(); }
    });
})();
</script>
</body>
</html>
