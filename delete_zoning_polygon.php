<?php

include 'db.php';

header('Content-Type: application/json');

$data = json_decode(
    file_get_contents("php://input"),
    true
);

$id = $data['id'] ?? '';

if (!$id) {

    echo json_encode([
        "success" => false
    ]);

    exit;
}

$stmt = $conn->prepare(
    "DELETE FROM zoning_polygons WHERE id = ?"
);

$stmt->bind_param("s", $id);

$success = $stmt->execute();

echo json_encode([
    "success" => $success
]);