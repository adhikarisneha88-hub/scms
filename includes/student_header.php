<?php
// Expects $active to be set by the including page: home, complaints, comments, membership, profile
$active = $active ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo isset($pageTitle) ? scms_clean($pageTitle) . ' - SCMS' : 'Student Portal - SCMS'; ?></title>
<link rel="stylesheet" href="/scms/assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <div class="navbar-inner">
        <div class="navbar-brand">Student Complaint System</div>
        <button class="navbar-toggle">&#9776;</button>
        <ul class="navbar-links">
            <li><a href="/scms/student/dashboard.php" class="<?php echo $active === 'home' ? 'active' : ''; ?>">Home</a></li>
            <li><a href="/scms/student/complaints.php" class="<?php echo $active === 'complaints' ? 'active' : ''; ?>">Complaints</a></li>
            <li><a href="/scms/student/comments.php" class="<?php echo $active === 'comments' ? 'active' : ''; ?>">Public Complaints</a></li>
            <li><a href="/scms/student/membership.php" class="<?php echo $active === 'membership' ? 'active' : ''; ?>">Membership</a></li>
            <li><a href="/scms/student/profile.php" class="<?php echo $active === 'profile' ? 'active' : ''; ?>">Profile</a></li>
            <li><a href="/scms/logout.php">Logout</a></li>
        </ul>
    </div>
</nav>
<div class="container">
