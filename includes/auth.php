<?php
// Must be included AFTER config/db.php on every page.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Auto-login via "Remember Me" cookie if there is no active session.
 */
function scms_try_remember_login($conn) {
    if (isset($_SESSION['user_id'])) {
        return;
    }
    if (!isset($_COOKIE['scms_remember'])) {
        return;
    }

    $token = $_COOKIE['scms_remember'];
    $stmt = mysqli_prepare($conn, "SELECT id, full_name, username, role FROM users WHERE remember_token = ? AND remember_expires > NOW() LIMIT 1");
    mysqli_stmt_bind_param($stmt, 's', $token);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($user = mysqli_fetch_assoc($result)) {
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['username']  = $user['username'];
        $_SESSION['role']      = $user['role'];
    }
    mysqli_stmt_close($stmt);
}

function scms_is_logged_in() {
    return isset($_SESSION['user_id']);
}

function scms_current_role() {
    return $_SESSION['role'] ?? null;
}

/**
 * Looks up the membership status for a student (Pending / Accepted /
 * Rejected). Returns null if no request exists at all (shouldn't
 * normally happen, since a request is created at submission time).
 */
function scms_membership_status($conn, $userId) {
    $stmt = mysqli_prepare($conn, "SELECT status FROM membership_requests WHERE user_id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    return $row['status'] ?? null;
}

/**
 * Redirect to login if not authenticated.
 */
function scms_require_login() {
    if (!scms_is_logged_in()) {
        header('Location: /scms/login.php');
        exit;
    }
}

/**
 * Guard for /admin/* pages: must be logged in AND role = admin.
 * Anything else is denied and sent back to the login page.
 */
function scms_require_admin() {
    scms_require_login();
    if (scms_current_role() !== 'admin') {
        header('Location: /scms/login.php');
        exit;
    }
}

/**
 * Guard for /student/* pages: must be logged in, role = student, AND
 * membership status = Accepted. Pending/Rejected students are bounced
 * to the status page instead of the portal.
 */
function scms_require_active_student($conn) {
    scms_require_login();
    if (scms_current_role() !== 'student') {
        header('Location: /scms/login.php');
        exit;
    }
    $status = scms_membership_status($conn, $_SESSION['user_id']);
    if ($status !== 'Accepted') {
        header('Location: /scms/membership_status.php');
        exit;
    }
}

function scms_logout($conn) {
    if (isset($_SESSION['user_id'])) {
        $stmt = mysqli_prepare($conn, "UPDATE users SET remember_token = NULL, remember_expires = NULL WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $_SESSION['user_id']);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    $_SESSION = [];
    session_destroy();
    if (isset($_COOKIE['scms_remember'])) {
        setcookie('scms_remember', '', time() - 3600, '/');
    }
}
