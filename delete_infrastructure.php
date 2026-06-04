<?php
session_start();
include 'db.php';

header('Content-Type: application/json');

$data = json_decode(
    file_get_contents("php://input"),
    true
);

$id = intval($data['id'] ?? 0);

if (!$id) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid ID"
    ]);
    exit;
}

$stmt = $conn->prepare(
    "DELETE FROM infrastructure_polygons WHERE id = ?"
);

$stmt->bind_param("i", $id);

$success = $stmt->execute();

echo json_encode([
    "success" => $success,
    "message" => $success ? "Deleted" : $conn->error
]);