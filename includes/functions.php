<?php
function scms_clean($value) {
    return htmlspecialchars(trim($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Turn a numeric complaint id into a display code like CMP-000042.
 */
function scms_complaint_code($id) {
    return 'CMP-' . str_pad($id, 6, '0', STR_PAD_LEFT);
}

function scms_status_badge_class($status) {
    switch ($status) {
        case 'New':           return 'badge-new';
        case 'Under Review':  return 'badge-review';
        case 'Resolved':      return 'badge-resolved';
        case 'Rejected':      return 'badge-rejected';
        default:              return 'badge-new';
    }
}

function scms_membership_badge_class($status) {
    switch ($status) {
        case 'Pending':  return 'badge-new';
        case 'Accepted': return 'badge-resolved';
        case 'Rejected': return 'badge-rejected';
        default:         return 'badge-new';
    }
}

function scms_format_date($datetime) {
    return date('M j, Y g:i A', strtotime($datetime));
}

/**
 * Validate a password against the system's minimum policy.
 * Returns an error string, or null if the password is acceptable.
 */
function scms_password_policy_error($password) {
    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters long.';
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        return 'Password must contain at least one letter and one number.';
    }
    return null;
}
