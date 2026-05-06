<?php
declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'error' => 'Authentication required.',
    ]);
    exit;
}

require_once __DIR__ . '/../db.php';

try {
    $sql = "
        SELECT
            id,
            project_name,
            latitude,
            longitude,
            status
        FROM engineering_projects
        WHERE
            latitude IS NOT NULL
            AND longitude IS NOT NULL
            AND status IN ('ongoing', 'completed')
        ORDER BY project_name ASC
    ";

    $result = $conn->query($sql);

    if (!$result) {
        throw new RuntimeException($conn->error);
    }

    $projects = [];
    while ($row = $result->fetch_assoc()) {
        $projects[] = [
            'id' => (int) $row['id'],
            'project_name' => $row['project_name'],
            'latitude' => (float) $row['latitude'],
            'longitude' => (float) $row['longitude'],
            'status' => $row['status'],
        ];
    }

    echo json_encode([
        'success' => true,
        'data' => $projects,
    ], JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    error_log('Project map API error: ' . $e->getMessage());

    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Unable to load projects.',
    ]);
}
