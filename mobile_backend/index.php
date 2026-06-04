<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$path = trim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/', '/');
$segments = $path === '' ? [] : explode('/', $path);
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

if (($segments[0] ?? '') === 'MEO-Geosys') {
    array_shift($segments);
}
if (($segments[0] ?? '') === 'mobile_backend') {
    array_shift($segments);
}

if (count($segments) < 2 || $segments[0] !== 'api' || $segments[1] !== 'v1') {
    mobile_json_response([
        'success' => true,
        'message' => $config['app']['name'],
    ]);
}

$resource = $segments[2] ?? '';

if ($resource === 'auth' && ($segments[3] ?? '') === 'register' && $method === 'POST') {
    $body = mobile_get_json_body();
    foreach (['first_name', 'last_name', 'email', 'phone', 'password'] as $field) {
        if (empty($body[$field])) {
            mobile_json_response(['success' => false, 'message' => "Missing field: {$field}."], 422);
        }
    }

    $email = strtolower(trim((string) $body['email']));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        mobile_json_response(['success' => false, 'message' => 'Invalid email address.'], 422);
    }

    $phone = trim((string) $body['phone']);
    $check = $mobileConn->prepare("SELECT id FROM mobile_users WHERE email = ? OR phone = ? LIMIT 1");
    $check->bind_param('ss', $email, $phone);
    $check->execute();
    if ($check->get_result()->fetch_assoc()) {
        mobile_json_response(['success' => false, 'message' => 'Email or phone already exists.'], 409);
    }

    $passwordHash = password_hash((string) $body['password'], PASSWORD_DEFAULT);
    $stmt = $mobileConn->prepare("
        INSERT INTO mobile_users (first_name, middle_name, last_name, email, phone, address, barangay_name, password_hash)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $firstName = trim((string) $body['first_name']);
    $middleName = trim((string) ($body['middle_name'] ?? ''));
    $lastName = trim((string) $body['last_name']);
    $address = trim((string) ($body['address'] ?? ''));
    $barangayName = trim((string) ($body['barangay_name'] ?? ''));
    $stmt->bind_param('ssssssss', $firstName, $middleName, $lastName, $email, $phone, $address, $barangayName, $passwordHash);
    $stmt->execute();

    $token = mobile_issue_token($mobileConn, $config, (int) $mobileConn->insert_id);
    mobile_json_response([
        'success' => true,
        'token' => $token,
        'user' => [
            'first_name' => $firstName,
            'middle_name' => $middleName,
            'last_name' => $lastName,
            'email' => $email,
            'phone' => $phone,
            'address' => $address,
            'barangay_name' => $barangayName,
        ],
    ], 201);
}

if ($resource === 'auth' && ($segments[3] ?? '') === 'login' && $method === 'POST') {
    $body = mobile_get_json_body();
    $email = strtolower(trim((string) ($body['email'] ?? '')));
    $password = (string) ($body['password'] ?? '');

    $stmt = $mobileConn->prepare("SELECT * FROM mobile_users WHERE email = ? LIMIT 1");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if (!$user || !password_verify($password, (string) $user['password_hash'])) {
        mobile_json_response(['success' => false, 'message' => 'Invalid credentials.'], 401);
    }

    $token = mobile_issue_token($mobileConn, $config, (int) $user['id']);
    mobile_json_response([
        'success' => true,
        'token' => $token,
        'user' => [
            'id' => (int) $user['id'],
            'first_name' => $user['first_name'],
            'middle_name' => $user['middle_name'],
            'last_name' => $user['last_name'],
            'email' => $user['email'],
            'phone' => $user['phone'],
            'address' => $user['address'],
            'barangay_name' => $user['barangay_name'],
        ],
    ]);
}

if ($resource === 'me' && $method === 'GET') {
    $user = mobile_authenticated_user($mobileConn);
    mobile_json_response([
        'success' => true,
        'user' => [
            'id' => (int) $user['id'],
            'first_name' => $user['first_name'],
            'middle_name' => $user['middle_name'],
            'last_name' => $user['last_name'],
            'email' => $user['email'],
            'phone' => $user['phone'],
            'address' => $user['address'],
            'barangay_name' => $user['barangay_name'],
        ],
    ]);
}

if ($resource === 'applications' && count($segments) === 3 && $method === 'GET') {
    $user = mobile_authenticated_user($mobileConn);
    $stmt = $mobileConn->prepare("SELECT * FROM mobile_applications WHERE user_id = ? ORDER BY submitted_at DESC");
    $stmt->bind_param('i', $user['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $applications = [];
    while ($row = $result->fetch_assoc()) {
        $applications[] = mobile_application_payload($row);
    }
    mobile_json_response(['success' => true, 'applications' => $applications]);
}

if ($resource === 'applications' && count($segments) === 3 && $method === 'POST') {
    $user = mobile_authenticated_user($mobileConn);
    $body = mobile_get_json_body();

    foreach (['project_name', 'building_type', 'project_location_text', 'polygon_points'] as $field) {
        if (empty($body[$field])) {
            mobile_json_response(['success' => false, 'message' => "Missing field: {$field}."], 422);
        }
    }

    if (!is_array($body['polygon_points']) || count($body['polygon_points']) < 3) {
        mobile_json_response(['success' => false, 'message' => 'At least three corner points are required.'], 422);
    }

    $idempotencyKey = trim((string) ($_SERVER['HTTP_X_IDEMPOTENCY_KEY'] ?? $body['idempotency_key'] ?? ''));
    if ($idempotencyKey !== '') {
        $existingStmt = $mobileConn->prepare("SELECT * FROM mobile_applications WHERE idempotency_key = ? LIMIT 1");
        $existingStmt->bind_param('s', $idempotencyKey);
        $existingStmt->execute();
        $existing = $existingStmt->get_result()->fetch_assoc();
        if ($existing) {
            mobile_json_response([
                'success' => true,
                'application' => mobile_application_payload($existing),
                'deduplicated' => true,
            ]);
        }
    }

    $validatedPoints = [];
    foreach ($body['polygon_points'] as $point) {
        if (!is_array($point)) {
            mobile_json_response(['success' => false, 'message' => 'Invalid polygon point format.'], 422);
        }
        $validated = mobile_validate_point($point, $config['location_bounds']);
        if (!$validated) {
            mobile_json_response(['success' => false, 'message' => 'One or more corner points are outside the allowed Pontevedra bounds.'], 422);
        }
        $validatedPoints[] = $validated;
    }

    $metrics = mobile_polygon_metrics($validatedPoints);
    $projectName = trim((string) $body['project_name']);
    $buildingType = trim((string) $body['building_type']);
    $projectLocationText = trim((string) $body['project_location_text']);
    $mappedAddress = trim((string) ($body['mapped_address'] ?? ''));
    $barangayName = trim((string) ($body['barangay_name'] ?? ''));
    $locationCaptureMode = 'polygon_walk';
    $referenceNumber = mobile_reference_number();
    $polygonJson = json_encode($validatedPoints, JSON_UNESCAPED_SLASHES);
    $status = 'submitted';

    $stmt = $mobileConn->prepare("
        INSERT INTO mobile_applications (
            user_id, reference_number, project_name, building_type, project_location_text, mapped_address,
            barangay_name, location_capture_mode, polygon_coordinates_json, centroid_latitude, centroid_longitude,
            lot_area_sqm, status, idempotency_key
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param(
        'issssssssdddss',
        $user['id'],
        $referenceNumber,
        $projectName,
        $buildingType,
        $projectLocationText,
        $mappedAddress,
        $barangayName,
        $locationCaptureMode,
        $polygonJson,
        $metrics['centroid_latitude'],
        $metrics['centroid_longitude'],
        $metrics['lot_area_sqm'],
        $status,
        $idempotencyKey
    );
    $stmt->execute();
    $applicationId = (int) $mobileConn->insert_id;

    $pointStmt = $mobileConn->prepare("
        INSERT INTO mobile_application_polygon_points (application_id, point_order, latitude, longitude)
        VALUES (?, ?, ?, ?)
    ");
    foreach ($validatedPoints as $index => $point) {
        $order = $index + 1;
        $pointStmt->bind_param('iidd', $applicationId, $order, $point['latitude'], $point['longitude']);
        $pointStmt->execute();
    }

    $resultStmt = $mobileConn->prepare("SELECT * FROM mobile_applications WHERE id = ? LIMIT 1");
    $resultStmt->bind_param('i', $applicationId);
    $resultStmt->execute();
    $created = $resultStmt->get_result()->fetch_assoc();

    if ($created) {
        mobile_bridge_sync_application($config, $user, $created);
    }

    mobile_json_response([
        'success' => true,
        'application' => $created ? mobile_application_payload($created) : null,
    ], 201);
}

if ($resource === 'applications' && count($segments) === 4 && $method === 'GET') {
    $user = mobile_authenticated_user($mobileConn);
    $applicationId = (int) $segments[3];
    $stmt = $mobileConn->prepare("SELECT * FROM mobile_applications WHERE id = ? AND user_id = ? LIMIT 1");
    $stmt->bind_param('ii', $applicationId, $user['id']);
    $stmt->execute();
    $application = $stmt->get_result()->fetch_assoc();

    if (!$application) {
        mobile_json_response(['success' => false, 'message' => 'Application not found.'], 404);
    }

    $attachmentsStmt = $mobileConn->prepare("
        SELECT id, original_name, stored_name, file_path, mime_type, file_size, uploaded_at
        FROM mobile_application_attachments
        WHERE application_id = ?
        ORDER BY uploaded_at DESC
    ");
    $attachmentsStmt->bind_param('i', $applicationId);
    $attachmentsStmt->execute();
    $attachments = [];
    $attachmentResult = $attachmentsStmt->get_result();
    while ($row = $attachmentResult->fetch_assoc()) {
        $attachments[] = $row;
    }

    mobile_json_response([
        'success' => true,
        'application' => mobile_application_payload($application),
        'attachments' => $attachments,
    ]);
}

if ($resource === 'applications' && count($segments) === 5 && $segments[4] === 'attachments' && $method === 'POST') {
    $user = mobile_authenticated_user($mobileConn);
    $applicationId = (int) $segments[3];
    $stmt = $mobileConn->prepare("SELECT id FROM mobile_applications WHERE id = ? AND user_id = ? LIMIT 1");
    $stmt->bind_param('ii', $applicationId, $user['id']);
    $stmt->execute();
    if (!$stmt->get_result()->fetch_assoc()) {
        mobile_json_response(['success' => false, 'message' => 'Application not found.'], 404);
    }

    if (!isset($_FILES['attachment']) || !is_array($_FILES['attachment'])) {
        mobile_json_response(['success' => false, 'message' => 'Attachment file is required.'], 422);
    }

    $file = $_FILES['attachment'];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        mobile_json_response(['success' => false, 'message' => 'File upload failed.'], 422);
    }

    if ((int) $file['size'] > (int) $config['app']['max_upload_size']) {
        mobile_json_response(['success' => false, 'message' => 'Attachment exceeds the maximum size limit.'], 422);
    }

    $uploadDir = __DIR__ . '/storage/uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $extension = pathinfo((string) $file['name'], PATHINFO_EXTENSION);
    $storedName = uniqid('mobile_attach_', true) . ($extension !== '' ? '.' . strtolower($extension) : '');
    $destination = $uploadDir . '/' . $storedName;

    if (!move_uploaded_file((string) $file['tmp_name'], $destination)) {
        mobile_json_response(['success' => false, 'message' => 'Unable to store the uploaded file.'], 500);
    }

    $originalName = (string) $file['name'];
    $mimeType = mime_content_type($destination) ?: ($file['type'] ?? 'application/octet-stream');
    $fileSize = (int) $file['size'];
    $relativePath = 'storage/uploads/' . $storedName;

    $insert = $mobileConn->prepare("
        INSERT INTO mobile_application_attachments (application_id, original_name, stored_name, file_path, mime_type, file_size)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $insert->bind_param('issssi', $applicationId, $originalName, $storedName, $relativePath, $mimeType, $fileSize);
    $insert->execute();

    mobile_json_response([
        'success' => true,
        'attachment' => [
            'id' => (int) $mobileConn->insert_id,
            'original_name' => $originalName,
            'file_path' => $relativePath,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
        ],
    ], 201);
}

mobile_json_response(['success' => false, 'message' => 'Unknown route.'], 404);
