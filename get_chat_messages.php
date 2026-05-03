<?php
session_start();
header('Content-Type: application/json');
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not logged in']);
    exit();
}

$user_id = $_SESSION['user_id'];

// Get admin user id
$adminQuery = $conn->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1");
$adminRow = $adminQuery->fetch_assoc();
$admin_id = $adminRow ? $adminRow['id'] : 0;

// Get messages between user and admin
$query = "
    SELECT m.*, u.first_name, u.last_name
    FROM messages m
    JOIN users u ON m.sender_id = u.id
    WHERE (m.sender_id = $user_id AND m.receiver_id = $admin_id) OR (m.sender_id = $admin_id AND m.receiver_id = $user_id)
    ORDER BY m.created_at ASC
";

$result = $conn->query($query);
$messages = [];
while ($row = $result->fetch_assoc()) {
    $messages[] = [
        'id' => $row['id'],
        'sender' => $row['sender_type'],
        'sender_name' => $row['first_name'] . ' ' . $row['last_name'],
        'message' => $row['message'],
        'created_at' => $row['created_at']
    ];
}

// Mark admin messages as read
$conn->query("UPDATE messages SET is_read = 1 WHERE sender_id = $admin_id AND receiver_id = $user_id AND is_read = 0");

echo json_encode(['messages' => $messages]);

