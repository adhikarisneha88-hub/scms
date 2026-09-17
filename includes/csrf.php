<?php
// Session must already be started (includes/auth.php does this) before
// these functions are used.

/**
 * Returns the current CSRF token, generating one for this session if
 * it doesn't exist yet.
 */
function scms_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Renders a hidden input carrying the CSRF token. Include this inside
 * every form that changes data (POST requests).
 */
function scms_csrf_field() {
    echo '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(scms_csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Verifies a submitted CSRF token against the session token.
 * Call this at the top of every POST handler before touching the
 * database. Returns false (does not exit) so callers can decide how
 * to respond.
 */
function scms_csrf_valid() {
    $submitted = $_POST['csrf_token'] ?? '';
    $expected = $_SESSION['csrf_token'] ?? '';
    return $submitted !== '' && $expected !== '' && hash_equals($expected, $submitted);
}
