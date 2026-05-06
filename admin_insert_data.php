<?php
session_start();
include 'db.php';

// Protect page: only admin
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
if (strtolower(trim($_SESSION['role'])) !== 'admin') {
    header("Location: user_home.php");
    exit();
}

$message = '';
$error = '';

// Handle infrastructure polygon save/delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_infra'])) {
        $name = trim($_POST['name']);
        $type = trim($_POST['type']);
        $description = trim($_POST['description']);
        $street = trim($_POST['street'] ?? '');
        $barangay = trim($_POST['barangay'] ?? '');
        $city_municipality = 'Pontevedra';
        $coordinates = $_POST['coordinates'];
        $infra_app_id = intval($_POST['infra_app_id']);
        if ($infra_app_id <= 0) $infra_app_id = 0;
        $area_sqm = floatval($_POST['area_sqm'] ?? 0);
        
        if (empty($name)) {
            $error = "Infrastructure name is required.";
        } elseif (empty($type)) {
            $error = "Infrastructure type is required.";
        } elseif (empty($coordinates)) {
            $error = "Please draw a polygon on the map.";
        } else {
            // Use direct insert instead of prepared statement
            $name_esc = $conn->real_escape_string($name);
            $type_esc = $conn->real_escape_string($type);
            $desc_esc = $conn->real_escape_string($description);
            $street_esc = $conn->real_escape_string($street);
            $barangay_esc = $conn->real_escape_string($barangay);
            $city_esc = $conn->real_escape_string($city_municipality);
            $coords_esc = $conn->real_escape_string($coordinates);
            $photo_esc = $conn->real_escape_string($photo);
            $user_id = $_SESSION['user_id'];
            
            $sql = "INSERT INTO infrastructure_polygons (name, infrastructure_type, description, street, barangay, city_municipality, coordinates, area_sqm, created_by, application_id)
                    VALUES ('$name_esc', '$type_esc', '$desc_esc', '$street_esc', '$barangay_esc', '$city_esc', '$coords_esc', $area_sqm, $user_id, $infra_app_id)";
            
            if ($conn->query($sql)) {
                $message = "Infrastructure saved successfully!";
                
                // Verify the link matches application_assessment
                if ($infra_app_id > 0) {
                    $verify = $conn->prepare("SELECT id FROM application_assessment WHERE application_id = ?");
                    $verify->bind_param("i", $infra_app_id);
                    $verify->execute();
                    $verifyResult = $verify->get_result();
                    if ($verifyResult->num_rows == 0) {
                        $message .= " (Note: Assessment not yet inserted for this application)";
                    }
                }
            } else {
                $error = "Failed to save infrastructure: " . $conn->error;
            }
        }
    }
    if (isset($_POST['delete_infra'])) {
        $infra_id = intval($_POST['id']);
        $stmt = $conn->prepare("DELETE FROM infrastructure_polygons WHERE id = ?");
        $stmt->bind_param("i", $infra_id);
        $stmt->execute();
    }
}

// Check if application ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: admin_applications.php");
    exit();
}
$app_id = intval($_GET['id']);

// Fetch application with user details
$stmt = $conn->prepare("
    SELECT a.*, u.id as user_id, u.created_at, u.first_name, u.middle_name, u.last_name, u.email, u.phone, u.address 
    FROM applications a 
    JOIN users u ON a.user_id = u.id 
    WHERE a.id = ?
");
$stmt->bind_param("i", $app_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows == 0) {
    header("Location: admin_applications.php");
    exit();
}
$app = $result->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['insert_assessment'])) {
    $permit_number = trim($_POST['permit_number']);
    $assessment_fee = floatval($_POST['assessment_fee']);
    $approved_date = $_POST['approved_date'] ?: null;
    $engineer_name = trim($_POST['engineer_name']);
    $inspector_name = trim($_POST['inspector_name'] ?? '');
    $additional_remarks = trim($_POST['additional_remarks']);

    // Check if assessment already exists
    $check_exist = $conn->prepare("SELECT id FROM application_assessment WHERE application_id = ?");
    $check_exist->bind_param("i", $app_id);
    $check_exist->execute();
    $check_result = $check_exist->get_result();
    
    if ($check_result->num_rows > 0) {
        // Update existing assessment
        $update = $conn->prepare("UPDATE application_assessment SET permit_number = ?, assessment_fee = ?, approved_date = ?, engineer_name = ?, inspector_name = ?, additional_remarks = ? WHERE application_id = ?");
        $update->bind_param("sdssssi", $permit_number, $assessment_fee, $approved_date, $engineer_name, $inspector_name, $additional_remarks, $app_id);
        $update->execute();
    } else {
        // Insert new assessment
        $insert = $conn->prepare("INSERT INTO application_assessment (application_id, permit_number, assessment_fee, approved_date, engineer_name, inspector_name, additional_remarks) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $insert->bind_param("isdssss", $app_id, $permit_number, $assessment_fee, $approved_date, $engineer_name, $inspector_name, $additional_remarks);
        $insert->execute();
    }
    
    // Get user_id for notification
    $getUser = $conn->prepare("SELECT user_id, reference_number FROM applications WHERE id = ?");
    $getUser->bind_param("i", $app_id);
    $getUser->execute();
    $userResult = $getUser->get_result();
    $appData = $userResult->fetch_assoc();

    // Get full application data before updating
    $getApp = $conn->prepare("SELECT * FROM applications WHERE id = ?");
    $getApp->bind_param("i", $app_id);
    $getApp->execute();
    $appResult = $getApp->get_result();
    $appInfo = $appResult->fetch_assoc();

    // Get current year for folder
    $current_year = date('Y');
    
    // Check if folder exists for current year, create if not
    $folderCheck = $conn->query("SELECT id FROM record_folders WHERE folder_name = '$current_year'");
    if ($folderCheck->num_rows > 0) {
        $folderRow = $folderCheck->fetch_assoc();
        $folder_id = $folderRow['id'];
    } else {
        $conn->query("INSERT INTO record_folders (folder_name, description) VALUES ('$current_year', 'Applications approved in $current_year')");
        $folder_id = $conn->insert_id;
    }
    
    // Insert into approved_applications table
    $approved_date_val = $approved_date ?: null;
    
    // Use direct query to avoid prepared statement issues
    $sql = "INSERT INTO approved_applications SET
            application_id = $app_id,
            user_id = " . intval($appInfo['user_id']) . ",
            reference_number = '" . $conn->real_escape_string($appInfo['reference_number']) . "',
            project_name = '" . $conn->real_escape_string($appInfo['project_name']) . "',
            project_location = '" . $conn->real_escape_string($appInfo['project_location']) . "',
            building_type = '" . $conn->real_escape_string($appInfo['building_type']) . "',
            num_floors = " . intval($appInfo['num_floors']) . ",
            estimated_cost = " . floatval($appInfo['estimated_cost']) . ",
            owner_name = '" . $conn->real_escape_string($appInfo['owner_name']) . "',
            permit_number = '" . $conn->real_escape_string($permit_number) . "',
            assessment_fee = " . floatval($assessment_fee) . ",
            approved_date = " . ($approved_date_val ? "'" . $conn->real_escape_string($approved_date_val) . "'" : "NULL") . ",
            engineer_name = '" . $conn->real_escape_string($engineer_name) . "',
            additional_remarks = '" . $conn->real_escape_string($additional_remarks) . "',
            folder_id = " . intval($folder_id);
    $conn->query($sql);



    // Delete from applications table
    $deleteApp = $conn->prepare("DELETE FROM applications WHERE id = ?");
    $deleteApp->bind_param("i", $app_id);
    $deleteApp->execute();

    // Create notification
    $notifTitle = "Application Approved";
    $notifMessage = "Your application " . $appData['reference_number'] . " has been approved! Permit #: " . $permit_number . ", Fee: ₱" . number_format($assessment_fee, 2);
    $notifStmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, file_path) VALUES (?, ?, ?, ?)");
    $filePath = "my_applications.php?ref=" . $appData['reference_number'];
    $notifStmt->bind_param("isss", $appData['user_id'], $notifTitle, $notifMessage, $filePath);
    $notifStmt->execute();

    // Redirect to admin_approved.php
    header("Location: admin_approved.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>MEO GeoSys — Insert Assessment Data</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Outfit:wght@300;400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet-draw@1.0.4/dist/leaflet.draw.css" />
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            /* Logo-derived palette (forest/gold/crimson) */
            --forest:       #1a5c2e;
            --forest-deep:  #0f3d1e;
            --forest-mid:   #1e6e35;
            --forest-light: #2a8a44;
            --forest-pale:  rgba(26,92,46,0.12);
            --gold:         #d4a017;
            --gold-bright:  #f0bc1e;
            --gold-pale:    rgba(212,160,23,0.15);
            --gold-glow:    rgba(240,188,30,0.25);
            --crimson:      #9b1c1c;
            --crimson-mid:  #b91c1c;
            --crimson-pale: rgba(155,28,28,0.12);
            --ivory:        #faf6ee;
            --ivory-warm:   #f5efe0;
            --cream:        #ede5d0;
            --ink:          #1a1208;
            --ink-soft:     #2d2010;
            --muted:        rgba(26,18,8,0.5);
            --muted-light:  rgba(26,18,8,0.35);
            --border:       rgba(26,92,46,0.18);
            --border-gold:  rgba(212,160,23,0.3);
            --border-strong:rgba(26,92,46,0.32);
            --card-bg:      rgba(255,255,255,0.6);
            --card-hover:   rgba(255,255,255,0.75);
            --sidebar-bg:   rgba(250,246,238,0.85);

            --font-display: 'Cormorant Garamond', serif;
            --font-body:    'Outfit', sans-serif;
            --font-mono:    'JetBrains Mono', monospace;

            --radius-sm:  6px;
            --radius-md:  10px;
            --radius-lg:  16px;
            --radius-xl:  22px;
        }

        body { 
            font-family: var(--font-body); 
            background: var(--ivory); 
            color: var(--ink); 
            overflow-x: hidden; 
        }

        .bg-layer {
            position: fixed; inset: 0; z-index: 0;
            background:
                radial-gradient(ellipse 80% 70% at 15% 50%, rgba(26,92,46,0.08) 0%, transparent 60%),
                radial-gradient(ellipse 50% 50% at 85% 15%, rgba(212,160,23,0.07) 0%, transparent 55%),
                radial-gradient(ellipse 40% 60% at 75% 85%, rgba(155,28,28,0.05) 0%, transparent 50%),
                linear-gradient(160deg, #faf6ee 0%, #f2ead5 40%, #eee4ca 100%);
        }

        .bg-texture {
            position: fixed; inset: 0; z-index: 0; opacity: 0.03;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 512 512' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");
            background-size: 256px 256px;
        }

        .bg-lines {
            position: fixed; inset: 0; z-index: 0; pointer-events: none;
            background-image: repeating-linear-gradient(
                0deg,
                transparent,
                transparent 79px,
                rgba(26,92,46,0.04) 79px,
                rgba(26,92,46,0.04) 80px
            );
        }

        .main-content { 
            position: relative;
            z-index: 2;
            min-height: 100vh;
        }

        .topbar { 
            display: flex; justify-content: space-between; align-items: center; 
            padding: 14px 28px; 
            background: rgba(250,246,238,0.85); 
            backdrop-filter: blur(16px); 
            border-bottom: 1px solid var(--border-gold); 
            position: sticky; top: 0; z-index: 99;
        }

        .user-area { 
            display: flex; align-items: center; gap: 16px; 
        }

        .admin-badge { 
            background: var(--gold-pale); 
            padding: 5px 12px; 
            border-radius: 20px; 
            font-size: 10px; 
            font-family: var(--font-mono); 
            border: 1px solid var(--border-gold);
            color: var(--forest-deep);
            letter-spacing: 0.06em;
        }

        .datetime-display { 
            display: flex; flex-direction: column; 
            font-family: var(--font-mono); 
            font-size: 11px; 
            color: var(--muted);
            text-align: right;
        }

        .datetime-display #currentDate { 
            color: var(--forest-deep); 
            font-weight: 600;
            letter-spacing: 0.04em;
        }

        .datetime-display #currentTime { 
            color: var(--gold); 
            font-size: 13px;
            font-weight: 600;
        }

        .logout-btn { 
            background: linear-gradient(135deg, var(--crimson), var(--crimson-mid)); 
            border: none; 
            padding: 7px 18px; 
            border-radius: var(--radius-md); 
            color: white; 
            font-weight: 500; 
            cursor: pointer; 
            transition: 0.2s; 
            font-size: 12px;
            font-family: var(--font-body);
            letter-spacing: 0.04em;
        }

        .logout-btn:hover { 
            transform: translateY(-1px); 
            box-shadow: 0 4px 12px rgba(155,28,28,0.3);
        }

        .container { padding: 28px; max-width: 1400px; margin: 0 auto; }

        /* Enhanced Cards */
        .card {
            background: var(--card-bg);
            border: 1px solid var(--border-gold);
            border-radius: var(--radius-xl);
            padding: 28px;
            margin-bottom: 28px;
            transition: all 0.25s;
            backdrop-filter: blur(4px);
            position: relative;
        }

        .card:hover {
            border-color: var(--border-strong);
            background: var(--card-hover);
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(26,92,46,0.08);
        }

        .card h3 {
            font-family: var(--font-display);
            font-size: 20px;
            font-weight: 700;
            color: var(--forest-deep);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            border-left: 3px solid var(--gold);
            padding-left: 14px;
        }

        .card h3 i {
            color: var(--gold);
            font-size: 18px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin-bottom: 20px;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid var(--border);
        }

        .info-label {
            font-family: var(--font-mono);
            font-size: 11px;
            color: var(--muted);
            letter-spacing: 0.04em;
        }

        .info-value {
            color: var(--ink-soft);
            font-size: 13px;
            font-weight: 500;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 11px;
            font-family: var(--font-mono);
            color: var(--muted);
            margin-bottom: 6px;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .form-group input, 
        .form-group textarea, 
        .form-group select {
            width: 100%;
            padding: 10px 14px;
            background: rgba(255,255,255,0.5);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            color: var(--ink);
            font-family: var(--font-body);
            font-size: 13px;
            transition: all 0.2s;
        }

        .form-group input:focus, 
        .form-group textarea:focus, 
        .form-group select:focus {
            outline: none;
            border-color: var(--forest);
            background: rgba(255,255,255,0.7);
            box-shadow: 0 0 0 2px var(--forest-pale);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--forest), var(--forest-mid));
            border: none;
            padding: 10px 24px;
            border-radius: var(--radius-md);
            color: white;
            font-weight: 500;
            cursor: pointer;
            transition: 0.2s;
            font-size: 12px;
            font-family: var(--font-body);
            letter-spacing: 0.04em;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(26,92,46,0.3);
            filter: brightness(1.05);
        }

        .alert {
            padding: 12px 18px;
            border-radius: var(--radius-md);
            margin-bottom: 24px;
            font-size: 12px;
            font-family: var(--font-mono);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background: rgba(26,92,46,0.12);
            border: 1px solid rgba(26,92,46,0.3);
            color: var(--forest-deep);
        }

        .alert-error {
            background: rgba(155,28,28,0.12);
            border: 1px solid rgba(155,28,28,0.3);
            color: var(--crimson);
        }

        .close-btn {
            position: absolute;
            top: 20px;
            left: 20px;
            background: rgba(255,255,255,0.5);
            border: 1px solid var(--border);
            border-radius: 50%;
            width: 38px;
            height: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--forest);
            text-decoration: none;
            transition: 0.2s;
            z-index: 10;
        }

        .close-btn:hover {
            background: var(--forest-pale);
            border-color: var(--forest);
            transform: scale(1.05);
        }

        /* Map container */
        #infraMap {
            height: 400px;
            width: 100%;
            border-radius: var(--radius-md);
            margin-bottom: 16px;
            border: 1px solid var(--border-gold);
        }

        .draw-controls {
            display: flex;
            gap: 10px;
            margin-bottom: 16px;
            flex-wrap: wrap;
        }

        /* Infrastructure list */
        .infra-list {
            margin-top: 20px;
        }

        .infra-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px;
            background: rgba(255,255,255,0.4);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            margin-bottom: 8px;
            transition: 0.2s;
        }

        .infra-item:hover {
            border-color: var(--border-gold);
            background: rgba(255,255,255,0.6);
        }

        .infra-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .infra-icon {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
        }

        .infra-icon.residential { background: rgba(26,92,46,0.15); color: var(--forest); }
        .infra-icon.commercial { background: rgba(212,160,23,0.15); color: var(--gold); }
        .infra-icon.agricultural { background: rgba(124,159,42,0.15); color: #5f7d1f; }
        .infra-icon.industrial { background: rgba(155,28,28,0.15); color: var(--crimson); }
        .infra-icon.institutional { background: rgba(139,92,246,0.15); color: #7c3aed; }
        .infra-icon.hybrid { background: rgba(236,72,153,0.15); color: #db2777; }

        .infra-details h4 {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 2px;
            color: var(--forest-deep);
        }

        .infra-details p {
            font-size: 11px;
            color: var(--muted);
        }

        .infra-actions {
            display: flex;
            gap: 8px;
        }

        .infra-btn {
            padding: 6px 12px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            font-size: 11px;
            transition: 0.2s;
            font-family: var(--font-mono);
        }

        .infra-btn.view {
            background: rgba(26,92,46,0.12);
            color: var(--forest);
        }

        .infra-btn.view:hover {
            background: rgba(26,92,46,0.2);
        }

        .infra-btn.delete {
            background: rgba(155,28,28,0.12);
            color: var(--crimson);
        }

        .infra-btn.delete:hover {
            background: rgba(155,28,28,0.2);
        }

        /* Badges for form counts */
        .badge-input {
            color: var(--gold);
            background: rgba(212,160,23,0.15);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            border: 1px solid rgba(212,160,23,0.3);
        }

        @media (max-width: 900px) {
            .container { padding: 18px; }
            .info-grid { grid-template-columns: 1fr; }
        }

        @media (max-width: 550px) {
            .user-area { gap: 8px; }
            .admin-badge { display: none; }
        }

        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: var(--ivory-warm); }
        ::-webkit-scrollbar-thumb { background: var(--forest); border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--forest-mid); }

        /* Area Modal */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        .modal-overlay.active { display: flex; }
        .modal-box {
            background: white;
            padding: 24px;
            border-radius: var(--radius-lg);
            max-width: 400px;
            width: 90%;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
        }
        .modal-box h4 {
            font-family: var(--font-display);
            color: var(--forest-deep);
            margin-bottom: 16px;
            font-size: 18px;
        }
        .modal-box .area-display {
            background: var(--forest-pale);
            padding: 12px;
            border-radius: var(--radius-md);
            margin-bottom: 16px;
            font-family: var(--font-mono);
            color: var(--forest-deep);
            font-size: 14px;
            text-align: center;
        }
        .modal-actions {
            display: flex;
            gap: 12px;
            justify-content: flex-end;
        }
    </style>
</head>
<body>

<div class="bg-layer"></div>
<div class="bg-texture"></div>
<div class="bg-lines"></div>

<div class="main-content">
    <div class="topbar">
        <div style="display: flex; align-items: center; gap: 20px;">
            <div class="datetime-display">
                <span id="currentDate"></span>
                <span id="currentTime"></span>
            </div>
        </div>
        <div class="user-area">
            <div class="admin-badge"><i class="fas fa-shield-alt"></i> Admin access</div>
            <form action="logout.php" method="POST" style="margin:0;"><button class="logout-btn" type="submit"><i class="fas fa-sign-out-alt"></i> Logout</button></form>
        </div>
    </div>

    <div class="container">
        <?php if ($message): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Applicant Information Card -->
        <div class="card">
            <a href="admin_applications.php" class="close-btn" title="Back to Applications"><i class="fas fa-arrow-left"></i></a>
            <h3 style="margin-top: 40px;"><i class="fas fa-user-circle"></i> Applicant Information</h3>
            <div class="info-grid">
                <div class="info-item"><span class="info-label">Full Name</span><span class="info-value"><?= htmlspecialchars($app['first_name'] . ' ' . $app['middle_name'] . ' ' . $app['last_name']) ?></span></div>
                <div class="info-item"><span class="info-label">User ID</span><span class="info-value"><?= htmlspecialchars(date('Y', strtotime($app['created_at'])) . '-' . str_pad($app['user_id'], 4, '0', STR_PAD_LEFT) . '-P') ?></span></div>
                <div class="info-item"><span class="info-label">Email</span><span class="info-value"><?= htmlspecialchars($app['email']) ?></span></div>
                <div class="info-item"><span class="info-label">Phone</span><span class="info-value"><?= htmlspecialchars($app['phone']) ?></span></div>
                <div class="info-item"><span class="info-label">Address</span><span class="info-value"><?= htmlspecialchars($app['address']) ?></span></div>
                <div class="info-item"><span class="info-label">Reference No.</span><span class="info-value"><?= htmlspecialchars($app['reference_number']) ?></span></div>
                <div class="info-item"><span class="info-label">Building Type</span><span class="info-value"><?= htmlspecialchars($app['building_type']) ?></span></div>
            </div>
        </div>

        <!-- Insert Data into Forms -->
        <?php
        $input_count = 0;
        $input_forms_list = [];

        if ($app_id > 0) {
            // Count input forms from each table
            $input_tables = [
                0 => 'location_clearance_data',
                1 => 'unified_building_permit_data',
                2 => 'architectural_permit_front_data',
                3 => 'architectural_permit_back_data',
                4 => 'sanitary_permit_front_data',
                5 => 'sanitary_permit_back_data',
                6 => 'fencing_permit_front_data',
                7 => 'fencing_permit_back_data',
                8 => 'civil_structural_front_data',
                9 => 'civil_structural_back_data',
                10 => 'mechanical_permit_data',
                11 => 'electronics_permit_data'

            ];
            
            foreach ($input_tables as $form_id => $table) {
                $result = $conn->query("SELECT id FROM $table WHERE application_id = $app_id LIMIT 1");
                if ($result && $result->num_rows > 0) {
                    $input_forms_list[] = $form_id;
                }
            }
            $input_count = count($input_forms_list);
        }
        ?>
        <div class="card" style="text-align: center;">
            <h3><i class="fas fa-file-import"></i> Insert Data</h3>
            <p style="color: var(--muted); margin-bottom: 20px;">Select and fill in the required building permit forms for this application.</p>
            <a href="admin_uploaded_forms.php?id=<?= $app_id ?>" class="btn-primary" style="display: inline-flex; align-items: center; gap: 8px; text-decoration: none;">
                <i class="fas fa-plus-circle"></i> Insert Data
            </a>
            <?php if ($input_count > 0): ?>
            <div style="margin-top: 16px; display: flex; justify-content: center; gap: 24px; flex-wrap: wrap;">
                <p class="badge-input"><i class="fas fa-edit"></i> <?= $input_count ?> inputted</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Infrastructure Mapping -->
        <div class="card">
            <h3><i class="fas fa-draw-polygon"></i> Infrastructure Mapping</h3>
            <p style="color: var(--muted); margin-bottom: 16px;">Select type and draw polygon on the map</p>
            
            <div class="form-group">
                <label>Type</label>
                <select id="infraType">
                    <option value="">Auto-detected after drawing</option>
                    <option value="residential">Residential</option>
                    <option value="commercial">Commercial</option>
                    <option value="agricultural">Agricultural</option>
                </select>
            </div>

            <div class="form-group" style="display: flex; gap: 12px; align-items: flex-end;">
                <div style="flex: 1;">
                    <label>Street/Road/Compound</label>
                    <input type="text" id="infraStreet" value="<?= htmlspecialchars($app['street'] ?? '') ?>" placeholder="Enter street, road, or compound name">
                </div>
                <div style="flex: 1;">
                    <label>Barangay</label>
                    <select id="infraBarangay">
                        <option value="">Select Barangay</option>
                        <option value="Antipolo" <?= ($app['barangay'] ?? '') === 'Antipolo' ? 'selected' : '' ?>>Antipolo</option>
                        <option value="Barangay I" <?= ($app['barangay'] ?? '') === 'Barangay I' ? 'selected' : '' ?>>Barangay I</option>
                        <option value="Barangay II" <?= ($app['barangay'] ?? '') === 'Barangay II' ? 'selected' : '' ?>>Barangay II</option>
                        <option value="Barangay III" <?= ($app['barangay'] ?? '') === 'Barangay III' ? 'selected' : '' ?>>Barangay III</option>
                        <option value="Buenavista Gibong" <?= ($app['barangay'] ?? '') === 'Buenavista Gibong' ? 'selected' : '' ?>>Buenavista Gibong</option>
                        <option value="Buenavista Rizal" <?= ($app['barangay'] ?? '') === 'Buenavista Rizal' ? 'selected' : '' ?>>Buenavista Rizal</option>
                        <option value="Burgos" <?= ($app['barangay'] ?? '') === 'Burgos' ? 'selected' : '' ?>>Burgos</option>
                        <option value="Cambarus" <?= ($app['barangay'] ?? '') === 'Cambarus' ? 'selected' : '' ?>>Cambarus</option>
                        <option value="Canroma" <?= ($app['barangay'] ?? '') === 'Canroma' ? 'selected' : '' ?>>Canroma</option>
                        <option value="Don Salvador Benedicto" <?= ($app['barangay'] ?? '') === 'Don Salvador Benedicto' ? 'selected' : '' ?>>Don Salvador Benedicto</option>
                        <option value="General Malvar" <?= ($app['barangay'] ?? '') === 'General Malvar' ? 'selected' : '' ?>>General Malvar</option>
                        <option value="Gomez" <?= ($app['barangay'] ?? '') === 'Gomez' ? 'selected' : '' ?>>Gomez</option>
                        <option value="M. H. del Pilar" <?= ($app['barangay'] ?? '') === 'M. H. del Pilar' ? 'selected' : '' ?>>M. H. del Pilar</option>
                        <option value="Mabini" <?= ($app['barangay'] ?? '') === 'Mabini' ? 'selected' : '' ?>>Mabini</option>
                        <option value="Miranda" <?= ($app['barangay'] ?? '') === 'Miranda' ? 'selected' : '' ?>>Miranda</option>
                        <option value="Pandan" <?= ($app['barangay'] ?? '') === 'Pandan' ? 'selected' : '' ?>>Pandan</option>
                        <option value="Recreo" <?= ($app['barangay'] ?? '') === 'Recreo' ? 'selected' : '' ?>>Recreo</option>
                        <option value="San Isidro" <?= ($app['barangay'] ?? '') === 'San Isidro' ? 'selected' : '' ?>>San Isidro</option>
                        <option value="San Juan" <?= ($app['barangay'] ?? '') === 'San Juan' ? 'selected' : '' ?>>San Juan</option>
                        <option value="Zamora" <?= ($app['barangay'] ?? '') === 'Zamora' ? 'selected' : '' ?>>Zamora</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>City/Municipality</label>
                <input type="text" value="Pontevedra, Western Visayas 6105, Philippines" readonly>
            </div>
            <p id="zoningInfo" style="margin-top: -8px; margin-bottom: 14px; font-size: 12px; color: var(--muted);">
                Draw a polygon inside Pontevedra boundary. Barangay and land type are auto-identified from GeoJSON zoning layers.
            </p>

            <input type="hidden" id="infraAreaHidden" value="">
            
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                <h4 style="margin: 0; font-family: var(--font-display); color: var(--forest-deep);"><i class="fas fa-draw-polygon"></i> Save Infrastructure</h4>
                <button type="button" id="toggleMapView" class="btn-primary" style="padding: 6px 14px; font-size: 11px;"><i class="fas fa-satellite"></i> Satellite View</button>
            </div>
            
            <div id="infraMap"></div>
            
            <div style="margin-top: 12px;">
                <button type="button" id="saveInfraBtn" class="btn-primary"><i class="fas fa-save"></i> Save Infrastructure</button>
            </div>
            
            <!-- Existing Infrastructure List -->
            <h4 style="margin-top: 24px; margin-bottom: 12px; font-family: var(--font-display); color: var(--forest-deep);">Saved Infrastructure</h4>
            <div class="infra-list" id="infraList">
                <?php
                $infraResult = $conn->prepare("SELECT * FROM infrastructure_polygons WHERE application_id = ? ORDER BY created_at DESC LIMIT 20");
                $infraResult->bind_param("i", $app_id);
                $infraResult->execute();
                $infraListResult = $infraResult->get_result();
                while ($infra = $infraListResult->fetch_assoc()): ?>
                <div class="infra-item" data-id="<?= $infra['id'] ?>" data-coords="<?= htmlspecialchars($infra['coordinates']) ?>">
                    <div class="infra-info">
                        <div class="infra-icon <?= $infra['infrastructure_type'] ?>">
                            <i class="fas fa-<?= $infra['infrastructure_type'] === 'residential' ? 'home' : ($infra['infrastructure_type'] === 'commercial' ? 'store' : ($infra['infrastructure_type'] === 'agricultural' ? 'seedling' : ($infra['infrastructure_type'] === 'industrial' ? 'factory' : ($infra['infrastructure_type'] === 'institutional' ? 'university' : 'layer-group')))) ?>"></i>
                        </div>
                        <div class="infra-details">
                            <h4><?= htmlspecialchars($infra['name']) ?></h4>
                            <p><?= htmlspecialchars($infra['infrastructure_type']) ?> — <?= htmlspecialchars($infra['description'] ?? 'No description') ?></p>
                            <?php if (!empty($infra['area_sqm']) && $infra['area_sqm'] > 0): ?>
                            <p style="font-size: 11px; color: var(--forest); margin-top: 4px;"><i class="fas fa-ruler-combined"></i> <?= number_format($infra['area_sqm'], 2) ?> sqm</p>
                            <?php endif; ?>
                            <?php if (!empty($infra['street']) || !empty($infra['barangay'])): ?>
                            <p style="font-size: 11px; color: var(--muted); margin-top: 4px;">
                                <i class="fas fa-map-marker-alt"></i> 
                                <?= htmlspecialchars(($infra['street'] ?? '') . ( !empty($infra['street']) && !empty($infra['barangay']) ? ', ' : '') . ($infra['barangay'] ?? '') . ', Pontevedra'); ?>
                            </p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="infra-actions">
                        <button class="infra-btn view" onclick="viewInfra(<?= $infra['id'] ?>)"><i class="fas fa-eye"></i> View</button>
                        <button class="infra-btn delete" onclick="deleteInfra(<?= $infra['id'] ?>)"><i class="fas fa-trash"></i></button>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>

        <!-- Blank Form to Insert Assessment Data -->
        <div class="card">
            <h3><i class="fas fa-database"></i> Insert Assessment Data</h3>
            <form method="POST">
                <div class="form-group">
                    <label>Permit Number</label>
                    <input type="text" name="permit_number" placeholder="e.g., BP-2025-001" required>
                </div>
                <div class="form-group">
                    <label>Assessment Fee (₱)</label>
                    <input type="number" step="0.01" name="assessment_fee" placeholder="0.00" required>
                </div>
                <div class="form-group">
                    <label>Approved Date</label>
                    <input type="date" name="approved_date">
                </div>
                <div class="form-group">
                    <label>Engineer Name</label>
                    <input type="text" name="engineer_name" placeholder="Full name of the engineer">
                </div>
                <div class="form-group">
                    <label>Inspector Name</label>
                    <input type="text" name="inspector_name" placeholder="Full name of the inspector">
                </div>
                <div class="form-group">
                    <label>Additional Remarks</label>
                    <textarea name="additional_remarks" placeholder="Any extra notes..."></textarea>
                </div>
                <button type="submit" name="insert_assessment" class="btn-primary"><i class="fas fa-plus-circle"></i> Insert Data</button>
                <a href="admin_applications.php" style="margin-left: 12px; color: var(--forest); text-decoration: none;">Cancel</a>
            </form>
        </div>
    </div>
</div>

<div id="areaModal" class="modal-overlay">
    <div class="modal-box">
        <h4><i class="fas fa-ruler-combined"></i> Enter Area</h4>
        <div class="area-display" id="areaDisplay">Calculated: 0 sqm</div>
        <div class="form-group">
            <label>Square Meters</label>
            <input type="number" id="infraArea" step="0.01" placeholder="Enter area in square meters" required>
        </div>
        <div class="modal-actions">
            <button type="button" class="btn-primary" style="background: #ccc;" onclick="closeAreaModal()">Cancel</button>
            <button type="button" class="btn-primary" onclick="confirmArea()">Confirm</button>
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://unpkg.com/leaflet-draw@1.0.4/dist/leaflet.draw.js"></script>
<script>
function updateDateTime() {
    const now = new Date();
    const options = { weekday: 'short', year: 'numeric', month: 'short', day: '2-digit' };
    document.getElementById('currentDate').textContent = now.toLocaleDateString('en-US', options);
    document.getElementById('currentTime').textContent = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
}
updateDateTime();
setInterval(updateDateTime, 1000);

// Infrastructure Map
const infraMap = L.map('infraMap').setView([10.3678, 122.8703], 13);
const pontevedraBoundaryUrl = 'static/geojson/pontevedra_boundary.geojson';
const barangayLayerUrl = 'static/geojson/pontevedra_barangays.geojson';
const landUseLayerUrl = 'static/geojson/pontevedra_landuse.geojson';
let pontevedraBoundaryGeojson = null;
let barangaysGeojson = null;
let landUseGeojson = null;
let boundaryLayer = null;
let barangayVisualLayer = null;
let selectedBarangayFeature = null;

const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap',
    maxZoom: 19
});

const satelliteLayer = L.tileLayer('http://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
    attribution: '© Esri, i-cubed, USDA, USGS, AEX, GeoEye, Getmapping, Aerogrid, IGN, IGP, UPR-EGP, and the GIS User Community',
    maxZoom: 18
});

let isSatelliteView = localStorage.getItem('mapView') === 'satellite';
if (isSatelliteView) {
    osmLayer.remove();
    satelliteLayer.addTo(infraMap);
    document.getElementById('toggleMapView').innerHTML = '<i class="fas fa-map"></i> Map View';
    document.getElementById('toggleMapView').style.background = 'linear-gradient(135deg, #1e6e35, #2a8a44)';
} else {
    osmLayer.addTo(infraMap);
}

document.getElementById('toggleMapView').addEventListener('click', function() {
    if (isSatelliteView) {
        infraMap.removeLayer(satelliteLayer);
        osmLayer.addTo(infraMap);
        this.innerHTML = '<i class="fas fa-satellite"></i> Satellite View';
        this.style.background = '';
        localStorage.setItem('mapView', 'map');
    } else {
        infraMap.removeLayer(osmLayer);
        satelliteLayer.addTo(infraMap);
        this.innerHTML = '<i class="fas fa-map"></i> Map View';
        this.style.background = 'linear-gradient(135deg, #1e6e35, #2a8a44)';
        localStorage.setItem('mapView', 'satellite');
    }
    isSatelliteView = !isSatelliteView;
});

const drawnItems = new L.FeatureGroup();
infraMap.addLayer(drawnItems);

const drawControl = new L.Control.Draw({
    draw: {
        polygon: true,
        polyline: false,
        circle: false,
        circlemarker: false,
        marker: false,
        rectangle: false
    },
    edit: {
        featureGroup: drawnItems
    }
});
infraMap.addControl(drawControl);

async function fetchGeoJson(url) {
    const response = await fetch(url, { credentials: 'same-origin' });
    if (!response.ok) {
        throw new Error('Failed to load ' + url);
    }
    return response.json();
}

async function loadGeoLayers() {
    try {
        const [boundaryData, barangaysData, landUseData] = await Promise.all([
            fetchGeoJson(pontevedraBoundaryUrl),
            fetchGeoJson(barangayLayerUrl),
            fetchGeoJson(landUseLayerUrl)
        ]);

        pontevedraBoundaryGeojson = boundaryData;
        barangaysGeojson = barangaysData;
        landUseGeojson = landUseData;

        boundaryLayer = L.geoJSON(boundaryData, {
            style: {
                color: '#1e6e35',
                weight: 2,
                fillOpacity: 0.06
            }
        }).addTo(infraMap);

        const bounds = boundaryLayer.getBounds();
        if (bounds.isValid()) {
            infraMap.fitBounds(bounds.pad(0.03));
            infraMap.setMaxBounds(bounds.pad(0.08));
            infraMap.options.maxBoundsViscosity = 1.0;
        }

        barangayVisualLayer = L.geoJSON(barangaysData, {
            style: function() {
                return { color: '#1e6e35', weight: 1, fillColor: '#1e6e35', fillOpacity: 0.03 };
            }
        }).addTo(infraMap);

        L.geoJSON(landUseData, {

            style: function(feature) {

                const landType = (
                    feature.properties &&
                    feature.properties.land_type || ''
                ).toLowerCase();

                let fillColor = '#86efac'; // default agricultural green

                // RESIDENTIAL → LIGHT BLUE
                if (landType === 'residential') {
                    fillColor = '#7dd3fc';
                }

                // COMMERCIAL → LIGHT ORANGE
                else if (landType === 'commercial') {
                    fillColor = '#fdba74';
                }

                // AGRICULTURAL → GREEN
                else if (landType === 'agricultural') {
                    fillColor = '#86efac';
                }

                return {
                    color: fillColor,
                    weight: 2,
                    fillColor: fillColor,
                    fillOpacity: 0.35
                };

            },

            onEachFeature: function(feature, layer) {

                const landType =
                    feature.properties.land_type || 'Unknown';

                layer.bindPopup(
                    '<b>Land Type:</b> ' + landType
                );

            }

        }).addTo(infraMap);

        const selected = document.getElementById('infraBarangay').value;
        if (selected) {
            applyBarangaySelection(selected);
        }

        autoDetectBarangayFromAddress();
    } catch (error) {
        console.error(error);
        document.getElementById('zoningInfo').textContent = 'Warning: zoning layers failed to load. Check GeoJSON files in static/geojson.';
        document.getElementById('zoningInfo').style.color = 'var(--crimson)';
    }
}

function getBarangayFeatureByName(name) {
    if (!barangaysGeojson || !Array.isArray(barangaysGeojson.features)) return null;
    const target = String(name || '').trim().toLowerCase();
    for (let i = 0; i < barangaysGeojson.features.length; i++) {
        const feature = barangaysGeojson.features[i];
        const props = feature.properties || {};
        const candidates = [
            props.barangay_name,
            props.NAME_3,
            props.name,
            props.brgy_name
        ];
        for (let j = 0; j < candidates.length; j++) {
            const featureName = String(candidates[j] || '').trim().toLowerCase();
            if (featureName && featureName === target) {
                return feature;
            }
        }
    }
    return null;
}

function applyBarangaySelection(name) {
    selectedBarangayFeature = getBarangayFeatureByName(name);
    const zoningInfoEl = document.getElementById('zoningInfo');

    if (!barangayVisualLayer) return;

    barangayVisualLayer.eachLayer(function(layer) {
        const featureName = String((layer.feature.properties && layer.feature.properties.barangay_name) || '').trim().toLowerCase();
        const isSelected = selectedBarangayFeature && featureName === String(name).trim().toLowerCase();
        layer.setStyle(
            isSelected
                ? { color: '#d4a017', weight: 3, fillColor: '#d4a017', fillOpacity: 0.22 }
                : { color: '#1e6e35', weight: 0, fillColor: '#1e6e35', fillOpacity: 0 }
        );
    });

    if (selectedBarangayFeature) {
        if (zoningInfoEl) {
            zoningInfoEl.textContent = 'Selected barangay: ' + name + '. Draw inside this barangay to auto-fill land type.';
            zoningInfoEl.style.color = 'var(--forest-mid)';
        }
        const selectedLayer = L.geoJSON(selectedBarangayFeature);
        const selectedBounds = selectedLayer.getBounds();
        if (selectedBounds.isValid()) {
            infraMap.fitBounds(selectedBounds.pad(0.05));
            infraMap.setMaxBounds(selectedBounds.pad(0.10));
            infraMap.options.maxBoundsViscosity = 1.0;
        }
    } else if (boundaryLayer) {
        if (name && zoningInfoEl) {
            zoningInfoEl.textContent = 'Selected barangay is not found in barangay GeoJSON. Update static/geojson/pontevedra_barangays.geojson.';
            zoningInfoEl.style.color = 'var(--crimson)';
        } else if (zoningInfoEl) {
            zoningInfoEl.textContent = 'Draw a polygon inside Pontevedra boundary. Barangay and land type are auto-identified from GeoJSON zoning layers.';
            zoningInfoEl.style.color = 'var(--muted)';
        }
        const municipalityBounds = boundaryLayer.getBounds();
        if (municipalityBounds.isValid()) {
            infraMap.fitBounds(municipalityBounds.pad(0.03));
            infraMap.setMaxBounds(municipalityBounds.pad(0.08));
            infraMap.options.maxBoundsViscosity = 1.0;
        }
    }
}

// Save to localStorage functions
function saveInfraData() {
    const data = {
        infraType: document.getElementById('infraType').value,
        infraStreet: document.getElementById('infraStreet').value,
        infraBarangay: document.getElementById('infraBarangay').value,
        infraArea: document.getElementById('infraAreaHidden').value
    };
    localStorage.setItem('infraData', JSON.stringify(data));
    
    const layers = drawnItems.getLayers();
    if (layers.length > 0) {
        const coords = JSON.stringify(layers[0].getLatLngs()[0].map(function(ll) {
            return [ll.lat, ll.lng];
        }));
        localStorage.setItem('infraCoords', coords);
    }
}
function autoDetectBarangayFromAddress() {

    const streetInput = document.getElementById('infraStreet');
    const barangaySelect = document.getElementById('infraBarangay');

    if (!streetInput || !barangaySelect) {
        return;
    }

    const address = String(streetInput.value || '')
        .replace(/,/g, ' ')
        .replace(/\s+/g, ' ')
        .trim()
        .toLowerCase();

    if (!address || !barangaysGeojson) {
        return;
    }

    let detectedBarangay = '';

    barangaysGeojson.features.forEach(function(feature) {

        const props = feature.properties || {};

        const names = [
            props.barangay_name,
            props.NAME_3,
            props.name,
            props.brgy_name
        ];

        names.forEach(function(name) {

            if (!name) return;

            const cleanName = String(name)
                .trim()
                .toLowerCase();

            if (
                cleanName &&
                address.includes(cleanName)
            ) {
                detectedBarangay = name;
            }

        });

    });

    if (detectedBarangay) {

        barangaySelect.value = detectedBarangay;

        applyBarangaySelection(detectedBarangay);

        saveInfraData();

        console.log(
            'Detected barangay:',
            detectedBarangay
        );

    }

}
function loadInfraData() {
    const savedData = localStorage.getItem('infraData');
    if (savedData) {
        const data = JSON.parse(savedData);
        if (data.infraType) document.getElementById('infraType').value = data.infraType;
        if (data.infraStreet) document.getElementById('infraStreet').value = data.infraStreet;
        if (data.infraBarangay) document.getElementById('infraBarangay').value = data.infraBarangay;
    }
    
    const savedCoords = localStorage.getItem('infraCoords');
    if (savedCoords) {
        const coords = JSON.parse(savedCoords);
        const color = getInfraColor(document.getElementById('infraType').value) || '#1e6e35';
        const polygon = L.polygon(coords, { color: color, fillColor: color, fillOpacity: 0.4 }).addTo(drawnItems);
        infraMap.fitBounds(polygon.getBounds());
    }
}

// Load saved data on page load
loadInfraData();
loadGeoLayers();

// Auto-save on input changes
document.getElementById('infraType').addEventListener('change', saveInfraData);
document.getElementById('infraStreet').addEventListener('input', function() {

    saveInfraData();

    autoDetectBarangayFromAddress();

});
document.getElementById('infraBarangay').addEventListener('change', function() {
    saveInfraData();
    applyBarangaySelection(this.value);
});

function getInfraColor(type) {
    const colors = {
        'residential': '#1e6e35',
        'commercial': '#d4a017',
        'agricultural': '#7c9f2a'
    };
    return colors[type] || '#6b7280';
}

function ringContainsPoint(ring, lng, lat) {
    let inside = false;
    for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
        const xi = Number(ring[i][0]);
        const yi = Number(ring[i][1]);
        const xj = Number(ring[j][0]);
        const yj = Number(ring[j][1]);
        const intersect = (yi > lat) !== (yj > lat) && (lng < ((xj - xi) * (lat - yi)) / (yj - yi) + xi);
        if (intersect) inside = !inside;
    }
    return inside;
}

function polygonContainsPoint(polygonCoordinates, lng, lat) {
    if (!Array.isArray(polygonCoordinates) || polygonCoordinates.length === 0) return false;
    const inOuter = ringContainsPoint(polygonCoordinates[0], lng, lat);
    if (!inOuter) return false;
    for (let i = 1; i < polygonCoordinates.length; i++) {
        if (ringContainsPoint(polygonCoordinates[i], lng, lat)) return false;
    }
    return true;
}

function geometryContainsPoint(geometry, lng, lat) {
    if (!geometry || !geometry.type || !geometry.coordinates) return false;
    if (geometry.type === 'Polygon') return polygonContainsPoint(geometry.coordinates, lng, lat);
    if (geometry.type === 'MultiPolygon') {
        return geometry.coordinates.some(function(poly) {
            return polygonContainsPoint(poly, lng, lat);
        });
    }
    return false;
}

function identifyFeatureByPoint(featureCollection, lng, lat, key) {
    if (!featureCollection || !Array.isArray(featureCollection.features)) return '';
    for (let i = 0; i < featureCollection.features.length; i++) {
        const feature = featureCollection.features[i];
        if (geometryContainsPoint(feature.geometry, lng, lat)) {
            return (feature.properties && feature.properties[key]) ? String(feature.properties[key]) : '';
        }
    }
    return '';
}

function identifyFeatureByPointAnyKey(featureCollection, lng, lat, keys) {
    if (!featureCollection || !Array.isArray(featureCollection.features)) return '';
    for (let i = 0; i < featureCollection.features.length; i++) {
        const feature = featureCollection.features[i];
        if (!geometryContainsPoint(feature.geometry, lng, lat)) continue;
        const props = feature.properties || {};
        for (let k = 0; k < keys.length; k++) {
            const value = props[keys[k]];
            if (value !== undefined && value !== null && String(value).trim() !== '') {
                return String(value);
            }
        }
    }
    return '';
}

function getPolygonCentroid(latlngs) {
    let latSum = 0;
    let lngSum = 0;
    latlngs.forEach(function(ll) {
        latSum += ll.lat;
        lngSum += ll.lng;
    });
    return {
        lat: latSum / latlngs.length,
        lng: lngSum / latlngs.length
    };
}

function autoFillZoningFieldsFromLayer(layer) {
    if (!layer) return;
    const typeInput = document.getElementById('infraType');
    const barangayInput = document.getElementById('infraBarangay');
    const latlngs = layer.getLatLngs()[0];
    if (!latlngs || !latlngs.length) return;

    const centroid = getPolygonCentroid(latlngs);
    const selectedBarangay = String(barangayInput.value || '').trim();
    let detectedBarangay = selectedBarangay;
    if (!detectedBarangay) {
        detectedBarangay = identifyFeatureByPointAnyKey(
            barangaysGeojson,
            centroid.lng,
            centroid.lat,
            ['barangay_name', 'NAME_3', 'name', 'brgy_name']
        );
    }
    const detectedLandTypeRaw = identifyFeatureByPoint(landUseGeojson, centroid.lng, centroid.lat, 'land_type');
    const detectedLandType = String(detectedLandTypeRaw || '').toLowerCase();

    if (detectedBarangay) {
        barangayInput.value = detectedBarangay;
    }

    if (['commercial', 'residential', 'agricultural'].includes(detectedLandType)) {
        typeInput.value = detectedLandType;
        const detectedColor = getInfraColor(detectedLandType);
        layer.setStyle({ color: detectedColor, fillColor: detectedColor, fillOpacity: 0.4 });
    }
}

function isPolygonInsidePontevedra(latlngs) {
    if (!pontevedraBoundaryGeojson || !Array.isArray(pontevedraBoundaryGeojson.features)) {
        return true;
    }
    return latlngs.every(function(ll) {
        return pontevedraBoundaryGeojson.features.some(function(feature) {
            return geometryContainsPoint(feature.geometry, ll.lng, ll.lat);
        });
    });
}

function isPolygonInsideSelectedBarangay(latlngs) {
    if (!selectedBarangayFeature) return true;
    return latlngs.every(function(ll) {
        return geometryContainsPoint(selectedBarangayFeature.geometry, ll.lng, ll.lat);
    });
}

function calculateArea(latlngs) {
    let area = 0;
    const n = latlngs.length;
    if (n < 3) return 0;
    for (let i = 0; i < n; i++) {
        const j = (i + 1) % n;
        const lat1 = latlngs[i].lat * Math.PI / 180;
        const lat2 = latlngs[j].lat * Math.PI / 180;
        const lng1 = latlngs[i].lng * Math.PI / 180;
        const lng2 = latlngs[j].lng * Math.PI / 180;
        area += lng1 * lat2 - lng2 * lat1;
    }
    area = Math.abs(area / 2);
    const R = 6371000;
    area = area * R * R;
    return area;
}

function closeAreaModal() {
    document.getElementById('areaModal').classList.remove('active');
    document.getElementById('infraArea').value = '';
    drawnItems.clearLayers();
    localStorage.removeItem('infraData');
    localStorage.removeItem('infraCoords');
}

function confirmArea() {
    const area = document.getElementById('infraArea').value;
    if (!area || area <= 0) {
        alert('Please enter a valid area');
        return;
    }
    document.getElementById('infraAreaHidden').value = area;
    document.getElementById('areaModal').classList.remove('active');
    document.getElementById('infraArea').value = '';
    autoFillZoningFieldsFromLayer(currentDrawnLayer);
    saveInfraData();
}

let currentDrawnLayer = null;

infraMap.on(L.Draw.Event.CREATED, function(e) {
    drawnItems.clearLayers();
    const typeInput = document.getElementById('infraType');
    const type = typeInput.value || 'residential';
    const color = getInfraColor(type);
    e.layer.setStyle({ color: color, fillColor: color, fillOpacity: 0.4 });
    
    const latlngs = e.layer.getLatLngs()[0];
    if (!isPolygonInsidePontevedra(latlngs)) {
        alert('Polygon must be inside Pontevedra municipal boundary.');
        return;
    }
    if (!isPolygonInsideSelectedBarangay(latlngs)) {
        alert('Polygon must be inside the selected barangay.');
        return;
    }

    autoFillZoningFieldsFromLayer(e.layer);
    if (!typeInput.value) {
        typeInput.value = 'residential';
    }

    drawnItems.addLayer(e.layer);
    currentDrawnLayer = e.layer;

    const areaSqM = calculateArea(latlngs);
    document.getElementById('areaDisplay').textContent = 'Calculated: ' + areaSqM.toFixed(2) + ' sqm';
    document.getElementById('infraArea').value = areaSqM.toFixed(2);
    document.getElementById('infraAreaHidden').value = areaSqM.toFixed(2);
    document.getElementById('areaModal').classList.add('active');
    saveInfraData();
});

document.getElementById('saveInfraBtn').addEventListener('click', function() {
    const layers = drawnItems.getLayers();
    if (layers.length === 0) {
        alert('Please draw a polygon first');
        return;
    }
    const areaHidden = document.getElementById('infraAreaHidden').value;
    if (!areaHidden || areaHidden <= 0) {
        alert('Please enter the square meters in the popup');
        document.getElementById('areaModal').classList.add('active');
        return;
    }
    const type = document.getElementById('infraType').value;
    const barangay = document.getElementById('infraBarangay').value;
    
    if (!type || !['commercial', 'residential', 'agricultural'].includes(type)) {
        alert('Land type must be detected as commercial, residential, or agricultural.');
        return;
    }
    if (!barangay) {
        alert('Barangay could not be identified. Update barangay GeoJSON boundaries and draw again.');
        return;
    }
    
    const name = type.charAt(0).toUpperCase() + type.slice(1) + ' Area';
    const areaVal = document.getElementById('infraAreaHidden').value;
    const description = areaVal ? areaVal + ' sqm' : '';
    
    const coords = JSON.stringify(layers[0].getLatLngs()[0].map(function(ll) {
        return [ll.lat, ll.lng];
    }));
    
    const urlParams = new URLSearchParams(window.location.search);
    const infraAppId = urlParams.get('id') || '0';
    
    const formData = new FormData();
    formData.append('save_infra', '1');
    formData.append('name', name);
    formData.append('type', type);
    formData.append('description', description);
    formData.append('street', document.getElementById('infraStreet').value);
    formData.append('barangay', barangay);
    formData.append('coordinates', coords);
    formData.append('infra_app_id', infraAppId);
    formData.append('area_sqm', document.getElementById('infraAreaHidden').value || '');

        fetch('admin_insert_data.php?id=' + infraAppId, {
        method: 'POST',
        body: formData
    })
    .then(r => r.text())
    .then(function() {
        document.getElementById('infraStreet').value = '';
        document.getElementById('infraBarangay').value = '';
        document.getElementById('infraAreaHidden').value = '';
        document.getElementById('infraType').value = '';
        localStorage.removeItem('infraData');
        localStorage.removeItem('infraCoords');
        location.reload();
    })
    .catch(function(error) {
        alert('Error saving infrastructure. Please try again.');
    });
});

function viewInfra(id) {
    const item = document.querySelector('.infra-item[data-id="' + id + '"]');
    if (item) {
        const coords = JSON.parse(item.dataset.coords);
        drawnItems.clearLayers();
        const polygon = L.polygon(coords, {color: '#d4a017', fillOpacity: 0.3}).addTo(drawnItems);
        infraMap.fitBounds(polygon.getBounds());
    }
}

function deleteInfra(id) {
    if (confirm('Delete this infrastructure?')) {
        const formData = new FormData();
        formData.append('delete_infra', '1');
        formData.append('id', id);
        fetch(window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(r => r.text())
        .then(function() {
            location.reload();
        });
    }
}
</script>
</body>
</html>
