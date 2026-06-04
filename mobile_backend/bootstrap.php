<?php
declare(strict_types=1);

$config = require __DIR__ . '/config.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Idempotency-Key');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function mobile_json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

function mobile_db_connect(array $dbConfig, bool $withoutDatabase = false): mysqli
{
    $conn = new mysqli(
        $dbConfig['host'],
        $dbConfig['username'],
        $dbConfig['password'],
        $withoutDatabase ? '' : $dbConfig['database']
    );

    if ($conn->connect_error) {
        mobile_json_response([
            'success' => false,
            'message' => 'Database connection failed.',
            'error' => $conn->connect_error,
        ], 500);
    }

    $conn->set_charset('utf8mb4');
    return $conn;
}

function mobile_ensure_database(mysqli $conn, string $databaseName): void
{
    $databaseEsc = $conn->real_escape_string($databaseName);
    $conn->query("CREATE DATABASE IF NOT EXISTS `{$databaseEsc}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $conn->select_db($databaseName);
}

function mobile_ensure_column(mysqli $conn, string $table, string $column, string $definition): void
{
    $tableEsc = $conn->real_escape_string($table);
    $columnEsc = $conn->real_escape_string($column);
    $check = $conn->query("SHOW COLUMNS FROM `{$tableEsc}` LIKE '{$columnEsc}'");

    if ($check && $check->num_rows === 0) {
        $conn->query("ALTER TABLE `{$tableEsc}` ADD COLUMN `{$column}` {$definition}");
    }
}

function mobile_bootstrap_schema(mysqli $conn): void
{
    $conn->query("
        CREATE TABLE IF NOT EXISTS mobile_users (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            first_name VARCHAR(120) NOT NULL,
            middle_name VARCHAR(120) DEFAULT NULL,
            last_name VARCHAR(120) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            phone VARCHAR(40) NOT NULL UNIQUE,
            address VARCHAR(255) DEFAULT NULL,
            barangay_name VARCHAR(120) DEFAULT NULL,
            password_hash VARCHAR(255) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS mobile_auth_tokens (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            token_hash CHAR(64) NOT NULL UNIQUE,
            expires_at DATETIME NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_mobile_auth_tokens_user_id (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS mobile_applications (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            reference_number VARCHAR(50) NOT NULL UNIQUE,
            project_name VARCHAR(255) NOT NULL,
            building_type VARCHAR(120) NOT NULL,
            project_location_text VARCHAR(255) NOT NULL,
            mapped_address VARCHAR(255) DEFAULT NULL,
            barangay_name VARCHAR(120) DEFAULT NULL,
            location_capture_mode VARCHAR(50) NOT NULL DEFAULT 'polygon_walk',
            polygon_coordinates_json LONGTEXT NOT NULL,
            centroid_latitude DECIMAL(10,7) NOT NULL,
            centroid_longitude DECIMAL(10,7) NOT NULL,
            lot_area_sqm DECIMAL(12,2) DEFAULT NULL,
            status ENUM('draft','submitted','pending','approved','rejected') NOT NULL DEFAULT 'submitted',
            idempotency_key VARCHAR(120) DEFAULT NULL UNIQUE,
            submitted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_mobile_applications_user_id (user_id),
            INDEX idx_mobile_applications_centroid (centroid_latitude, centroid_longitude)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS mobile_application_polygon_points (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            application_id INT UNSIGNED NOT NULL,
            point_order INT UNSIGNED NOT NULL,
            latitude DECIMAL(10,7) NOT NULL,
            longitude DECIMAL(10,7) NOT NULL,
            captured_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_mobile_polygon_application_id (application_id),
            UNIQUE KEY uniq_mobile_polygon_point_order (application_id, point_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS mobile_application_attachments (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            application_id INT UNSIGNED NOT NULL,
            original_name VARCHAR(255) NOT NULL,
            stored_name VARCHAR(255) NOT NULL,
            file_path VARCHAR(500) NOT NULL,
            mime_type VARCHAR(120) DEFAULT NULL,
            file_size INT UNSIGNED DEFAULT NULL,
            uploaded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_mobile_attachments_application_id (application_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
}

function mobile_get_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function mobile_bearer_token(): ?string
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (preg_match('/Bearer\s+(.+)/i', $header, $matches)) {
        return trim($matches[1]);
    }
    return null;
}

function mobile_hash_token(string $token): string
{
    return hash('sha256', $token);
}

function mobile_issue_token(mysqli $conn, array $config, int $userId): string
{
    $token = bin2hex(random_bytes(32));
    $hash = mobile_hash_token($token);
    $expiresAt = (new DateTimeImmutable('+' . ((int) $config['app']['token_expiry_days']) . ' days'))->format('Y-m-d H:i:s');

    $stmt = $conn->prepare("INSERT INTO mobile_auth_tokens (user_id, token_hash, expires_at) VALUES (?, ?, ?)");
    $stmt->bind_param('iss', $userId, $hash, $expiresAt);
    $stmt->execute();

    return $token;
}

function mobile_authenticated_user(mysqli $conn): array
{
    $token = mobile_bearer_token();
    if (!$token) {
        mobile_json_response(['success' => false, 'message' => 'Authentication token is required.'], 401);
    }

    $hash = mobile_hash_token($token);
    $stmt = $conn->prepare("
        SELECT u.*
        FROM mobile_auth_tokens t
        JOIN mobile_users u ON u.id = t.user_id
        WHERE t.token_hash = ? AND t.expires_at > NOW()
        LIMIT 1
    ");
    $stmt->bind_param('s', $hash);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if (!$user) {
        mobile_json_response(['success' => false, 'message' => 'Invalid or expired token.'], 401);
    }

    return $user;
}

function mobile_validate_point(array $point, array $bounds): ?array
{
    if (!isset($point['latitude'], $point['longitude'])) {
        return null;
    }

    $latitude = (float) $point['latitude'];
    $longitude = (float) $point['longitude'];

    if (
        $latitude < $bounds['min_latitude'] ||
        $latitude > $bounds['max_latitude'] ||
        $longitude < $bounds['min_longitude'] ||
        $longitude > $bounds['max_longitude']
    ) {
        return null;
    }

    return [
        'latitude' => round($latitude, 7),
        'longitude' => round($longitude, 7),
    ];
}

function mobile_polygon_metrics(array $points): array
{
    $count = count($points);
    $sumLat = 0.0;
    $sumLng = 0.0;

    foreach ($points as $point) {
        $sumLat += (float) $point['latitude'];
        $sumLng += (float) $point['longitude'];
    }

    $centroidLat = $sumLat / $count;
    $centroidLng = $sumLng / $count;
    $metersPerDegLat = 111320.0;
    $metersPerDegLng = cos(deg2rad($centroidLat)) * 111320.0;
    $xy = [];

    foreach ($points as $point) {
        $xy[] = [
            'x' => ((float) $point['longitude'] - $centroidLng) * $metersPerDegLng,
            'y' => ((float) $point['latitude'] - $centroidLat) * $metersPerDegLat,
        ];
    }

    $area = 0.0;
    for ($i = 0; $i < $count; $i++) {
        $j = ($i + 1) % $count;
        $area += ($xy[$i]['x'] * $xy[$j]['y']) - ($xy[$j]['x'] * $xy[$i]['y']);
    }

    return [
        'centroid_latitude' => round($centroidLat, 7),
        'centroid_longitude' => round($centroidLng, 7),
        'lot_area_sqm' => round(abs($area) / 2, 2),
    ];
}

function mobile_reference_number(): string
{
    return 'MMA-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
}

function mobile_application_payload(array $row): array
{
    $polygon = json_decode((string) $row['polygon_coordinates_json'], true);
    return [
        'application_id' => (int) $row['id'],
        'reference_number' => $row['reference_number'],
        'project_name' => $row['project_name'],
        'building_type' => $row['building_type'],
        'project_location_text' => $row['project_location_text'],
        'mapped_address' => $row['mapped_address'],
        'barangay_name' => $row['barangay_name'],
        'location_capture_mode' => $row['location_capture_mode'],
        'polygon_coordinates' => is_array($polygon) ? $polygon : [],
        'latitude' => (float) $row['centroid_latitude'],
        'longitude' => (float) $row['centroid_longitude'],
        'lot_area_sqm' => $row['lot_area_sqm'] !== null ? (float) $row['lot_area_sqm'] : null,
        'status' => $row['status'],
        'submitted_at' => $row['submitted_at'],
        'updated_at' => $row['updated_at'],
    ];
}

function mobile_bridge_connection(array $config): mysqli
{
    $conn = mobile_db_connect($config['host_bridge']);
    $conn->select_db($config['host_bridge']['database']);
    return $conn;
}

function mobile_bridge_ensure_host_columns(mysqli $hostConn): void
{
    mobile_ensure_column($hostConn, 'applications', 'latitude', 'DECIMAL(10,7) NULL AFTER project_location');
    mobile_ensure_column($hostConn, 'applications', 'longitude', 'DECIMAL(10,7) NULL AFTER latitude');
    mobile_ensure_column($hostConn, 'applications', 'mapped_address', 'VARCHAR(255) NULL AFTER longitude');
    mobile_ensure_column($hostConn, 'applications', 'barangay_name', 'VARCHAR(120) NULL AFTER mapped_address');
    mobile_ensure_column($hostConn, 'applications', 'lot_corners_json', 'LONGTEXT NULL AFTER barangay_name');
    mobile_ensure_column($hostConn, 'applications', 'lot_area_sqm', 'DECIMAL(12,2) NULL AFTER lot_corners_json');
    mobile_ensure_column($hostConn, 'applications', 'location_capture_mode', 'VARCHAR(50) NULL AFTER lot_area_sqm');
    mobile_ensure_column($hostConn, 'applications', 'source_system', "VARCHAR(50) NOT NULL DEFAULT 'web' AFTER location_capture_mode");
    mobile_ensure_column($hostConn, 'applications', 'external_application_id', 'INT NULL AFTER source_system');
    mobile_ensure_column($hostConn, 'applications', 'synced_at', 'TIMESTAMP NULL DEFAULT NULL AFTER external_application_id');
}

function mobile_bridge_sync_user(mysqli $hostConn, array $mobileUser): int
{
    $stmt = $hostConn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $stmt->bind_param('s', $mobileUser['email']);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();

    if ($existing) {
        $userId = (int) $existing['id'];
        $update = $hostConn->prepare("
            UPDATE users
            SET first_name = ?, middle_name = ?, last_name = ?, phone = ?, address = ?
            WHERE id = ?
        ");
        $update->bind_param(
            'sssssi',
            $mobileUser['first_name'],
            $mobileUser['middle_name'],
            $mobileUser['last_name'],
            $mobileUser['phone'],
            $mobileUser['address'],
            $userId
        );
        $update->execute();
        return $userId;
    }

    $role = 'user';
    $insert = $hostConn->prepare("
        INSERT INTO users (first_name, middle_name, last_name, email, phone, address, barangay, password, role)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $insert->bind_param(
        'sssssssss',
        $mobileUser['first_name'],
        $mobileUser['middle_name'],
        $mobileUser['last_name'],
        $mobileUser['email'],
        $mobileUser['phone'],
        $mobileUser['address'],
        $mobileUser['barangay_name'],
        $mobileUser['password_hash'],
        $role
    );
    $insert->execute();
    return (int) $hostConn->insert_id;
}

function mobile_bridge_sync_application(array $config, array $mobileUser, array $mobileApplication): void
{
    $hostConn = mobile_bridge_connection($config);
    mobile_bridge_ensure_host_columns($hostConn);
    $hostUserId = mobile_bridge_sync_user($hostConn, $mobileUser);

    $lookup = $hostConn->prepare("
        SELECT id
        FROM applications
        WHERE source_system = 'mobile_backend' AND external_application_id = ?
        LIMIT 1
    ");
    $lookup->bind_param('i', $mobileApplication['id']);
    $lookup->execute();
    $existing = $lookup->get_result()->fetch_assoc();

    $status = in_array($mobileApplication['status'], ['approved', 'rejected'], true) ? $mobileApplication['status'] : 'pending';
    $ownerName = trim($mobileUser['first_name'] . ' ' . ($mobileUser['middle_name'] ? $mobileUser['middle_name'] . ' ' : '') . $mobileUser['last_name']);
    $estimatedCost = 0.00;
    $numFloors = 1;

    if ($existing) {
        $applicationId = (int) $existing['id'];
        $update = $hostConn->prepare("
            UPDATE applications
            SET user_id = ?, reference_number = ?, project_name = ?, project_location = ?, building_type = ?, num_floors = ?,
                estimated_cost = ?, owner_name = ?, status = ?, latitude = ?, longitude = ?, mapped_address = ?,
                barangay_name = ?, lot_corners_json = ?, lot_area_sqm = ?, location_capture_mode = ?, synced_at = NOW()
            WHERE id = ?
        ");
        $update->bind_param(
            'issssidssddsssdsi',
            $hostUserId,
            $mobileApplication['reference_number'],
            $mobileApplication['project_name'],
            $mobileApplication['project_location_text'],
            $mobileApplication['building_type'],
            $numFloors,
            $estimatedCost,
            $ownerName,
            $status,
            $mobileApplication['centroid_latitude'],
            $mobileApplication['centroid_longitude'],
            $mobileApplication['mapped_address'],
            $mobileApplication['barangay_name'],
            $mobileApplication['polygon_coordinates_json'],
            $mobileApplication['lot_area_sqm'],
            $mobileApplication['location_capture_mode'],
            $applicationId
        );
        $update->execute();
        return;
    }

    $sourceSystem = 'mobile_backend';
    $insert = $hostConn->prepare("
        INSERT INTO applications (
            user_id, reference_number, project_name, project_location, building_type, num_floors, estimated_cost,
            owner_name, status, latitude, longitude, mapped_address, barangay_name, lot_corners_json, lot_area_sqm,
            location_capture_mode, source_system, external_application_id, synced_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $insert->bind_param(
        'issssidssddsssdssi',
        $hostUserId,
        $mobileApplication['reference_number'],
        $mobileApplication['project_name'],
        $mobileApplication['project_location_text'],
        $mobileApplication['building_type'],
        $numFloors,
        $estimatedCost,
        $ownerName,
        $status,
        $mobileApplication['centroid_latitude'],
        $mobileApplication['centroid_longitude'],
        $mobileApplication['mapped_address'],
        $mobileApplication['barangay_name'],
        $mobileApplication['polygon_coordinates_json'],
        $mobileApplication['lot_area_sqm'],
        $mobileApplication['location_capture_mode'],
        $sourceSystem,
        $mobileApplication['id']
    );
    $insert->execute();
}

$setupConn = mobile_db_connect($config['db'], true);
mobile_ensure_database($setupConn, $config['db']['database']);
mobile_bootstrap_schema($setupConn);
$mobileConn = $setupConn;
