<?php
header('Content-Type: application/json');
include 'db.php';

$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    echo json_encode(["success" => false, "message" => "Invalid payload"]);
    exit;
}

$name        = $conn->real_escape_string($data['infra_name'] ?? '');
$type        = $conn->real_escape_string($data['infra_type'] ?? '');
$area        = floatval($data['area'] ?? 0);
$street      = $conn->real_escape_string($data['street'] ?? '');
$barangay    = $conn->real_escape_string($data['barangay'] ?? '');
$city        = $conn->real_escape_string($data['city'] ?? 'Pontevedra');
$app_id      = intval($data['application_id'] ?? 0);
$created_by  = intval($data['created_by'] ?? 0);

// json_encode produces valid double-quoted JSON — no single-quote parse issues
$coordinates = $conn->real_escape_string(json_encode($data['polygon_coordinates'] ?? []));

$sql = "
    INSERT INTO infrastructure_polygons 
        (name, infrastructure_type, area_sqm, street, barangay, city_municipality, coordinates, application_id, created_by)
    VALUES 
        ('$name', '$type', $area, '$street', '$barangay', '$city', '$coordinates', $app_id, $created_by)
";

$result = $conn->query($sql);

if (!$result) {
    echo json_encode(["success" => false, "message" => $conn->error]);
    exit;
}

echo json_encode(["success" => true, "id" => $conn->insert_id]);