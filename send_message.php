<?php
session_start();
header('Content-Type: application/json');
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

if (!isset($_POST['message'])) {
    echo json_encode(['success' => false, 'message' => 'No message']);
    exit();
}

$user_id = $_SESSION['user_id'];
$message = trim($_POST['message']);

if (empty($message)) {
    echo json_encode(['success' => false, 'message' => 'Empty message']);
    exit();
}

// Get admin user id
$adminQuery = $conn->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1");
$adminRow = $adminQuery->fetch_assoc();
$admin_id = $adminRow ? $adminRow['id'] : 0;

$stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, sender_type, message) VALUES (?, ?, 'user', ?)");
$stmt->bind_param("iis", $user_id, $admin_id, $message);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Message sent!']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to send']);
}
