<?php
session_start();
include 'db.php';

// Protect page: only admin
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
if (strtolower(trim($_SESSION['role'])) !== 'admin') {
    header("Location: user_home.php");
    exit();
}

// Document management feature has been removed
// Redirect to record management
header("Location: record_management.php");
exit();
?>
<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="refresh" content="0;url=record_management.php">
    <title>Redirecting...</title>
</head>
<body>
    <p>Document management has been removed. Redirecting to <a href="record_management.php">Record Management</a>...</p>
</body>
</html>
