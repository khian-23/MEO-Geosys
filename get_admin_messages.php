<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || strtolower(trim($_SESSION['role'])) !== 'admin') {
    echo json_encode([]);
    exit();
}

$admin_id = $_SESSION['user_id'];

// Get all users who have exchanged messages with admin
$query = "
    SELECT
        u.id as user_id,
        u.first_name,
        u.middle_name,
        u.last_name,
        MAX(m.created_at) as last_activity,
        SUM(CASE WHEN m.sender_id = u.id AND m.receiver_id = $admin_id AND m.is_read = 0 THEN 1 ELSE 0 END) as unread_count
    FROM messages m
    JOIN users u ON (m.sender_id = u.id OR m.receiver_id = u.id)
    WHERE (m.sender_id = $admin_id OR m.receiver_id = $admin_id) AND u.role = 'user'
    GROUP BY u.id
    ORDER BY last_activity DESC
";

$result = $conn->query($query);
$conversations = [];

while ($row = $result->fetch_assoc()) {
    $uid = $row['user_id'];
    $fullName = $row['first_name'] . ' ' . ($row['middle_name'] ? $row['middle_name'] . ' ' : '') . $row['last_name'];

    // Get messages for this user
    $msgQuery = "
        SELECT m.*, u.first_name, u.last_name
        FROM messages m
        JOIN users u ON m.sender_id = u.id
        WHERE (m.sender_id = $uid AND m.receiver_id = $admin_id) OR (m.sender_id = $admin_id AND m.receiver_id = $uid)
        ORDER BY m.created_at ASC
    ";
    $msgResult = $conn->query($msgQuery);
    $messages = [];
    while ($msg = $msgResult->fetch_assoc()) {
        $messages[] = [
            'id' => $msg['id'],
            'sender' => $msg['sender_type'],
            'message' => $msg['message'],
            'created_at' => $msg['created_at']
        ];
    }

    $conversations[] = [
        'user_id' => $uid,
        'first_name' => $row['first_name'],
        'last_name' => $row['last_name'],
        'messages' => $messages,
        'unread_count' => (int)$row['unread_count']
    ];
}

header('Content-Type: application/json');
echo json_encode($conversations);
