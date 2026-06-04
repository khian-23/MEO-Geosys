<?php

session_start();
include 'db.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    echo json_encode([
        "success" => false,
        "message" => "No data received"
    ]);
    exit;
}

$zone_type = $data['zone_type'];
$coordinates = json_encode($data['coordinates']);

$created_by = $_SESSION['user_id'] ?? null;

$stmt = $conn->prepare("
    INSERT INTO zoning_polygons
    (zone_type, polygon_coordinates, created_by)
    VALUES (?, ?, ?)
");

$stmt->bind_param(
    "ssi",
    $zone_type,
    $coordinates,
    $created_by
);

if ($stmt->execute()) {

    echo json_encode([
        "success" => true
    ]);

} else {

    echo json_encode([
        "success" => false,
        "message" => $stmt->error
    ]);
}
?>