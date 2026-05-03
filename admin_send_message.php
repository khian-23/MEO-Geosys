<?php
session_start();
include 'db.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo 'Error: Access denied';
    exit();
}

if(!isset($_POST['user_id']) || !isset($_POST['message'])) {
    echo 'Error: Invalid request';
    exit();
}

$admin_id = $_SESSION['user_id'];
$user_id = intval($_POST['user_id']);
$message = trim($_POST['message']);

if(empty($message) || $user_id <= 0) {
    echo 'Error: Invalid data';
    exit();
}

$stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, sender_type, message) VALUES (?, ?, 'admin', ?)");
$stmt->bind_param("iis", $admin_id, $user_id, $message);

if($stmt->execute()) {
    echo 'Message sent!';
} else {
    echo 'Error: Failed to send';
}
