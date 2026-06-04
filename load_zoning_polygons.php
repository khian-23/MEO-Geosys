<?php

include 'db.php';

header('Content-Type: application/json');

$result = $conn->query("
    SELECT * FROM zoning_polygons
");

$polygons = [];

while ($row = $result->fetch_assoc()) {

    // CONVERT JSON STRING -> ARRAY
    $row['polygon_coordinates'] =
        json_decode(
            $row['polygon_coordinates'],
            true
        );

    $polygons[] = $row;
}

echo json_encode($polygons);
?>