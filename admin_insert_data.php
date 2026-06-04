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

// Calculate $brgy here so it's available throughout the page
$brgy = trim($app['barangay'] ?? '');
if (empty($brgy)) {
    $parts = explode(',', $app['project_location'] ?? '');
    $brgy = trim($parts[0] ?? '');
}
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
            coordinates = '" . $conn->real_escape_string($appInfo['lot_corners_json']) . "',
            folder_id = " . intval($folder_id);
    $polygon_sql = "

        INSERT INTO infrastructure_polygons (

            name,
            infrastructure_type,
            coordinates,
            area_sqm,
            barangay,
            street,
            city_municipality,
            application_id,
            created_by

        )

        VALUES (

            '" . $conn->real_escape_string($appInfo['project_name']) . "',

            '" . $conn->real_escape_string($appInfo['building_type']) . "',

            '" . $conn->real_escape_string($appInfo['lot_corners_json']) . "',

            " . floatval($appInfo['lot_area_sqm']) . ",

            '" . $conn->real_escape_string($appInfo['barangay_name']) . "',

            '" . $conn->real_escape_string($appInfo['project_location']) . "',

            'Pontevedra',

            $app_id,

            " . intval($_SESSION['user_id']) . "

        )

    ";
    $conn->query($sql);
    $conn->query($polygon_sql);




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
        .map-wrapper {
            width: 100%;
            height: 700px;
            min-height: 700px;
            margin-top: 20px;
            position: relative;
            border: none;
        }

        #map {
            width: 100%;
            height: 100%;
            min-height: 700px;
            background: #f5f1e8;
            border: 2px solid #d4c9a8;
            border-radius: 16px;
            overflow: hidden;
        }

        #map svg {
            width: 100%;
            height: 100%;
            display: block;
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
        #openLotToolsModalBtn {
            position: absolute;
            top: 20px;
            right: 20px;
            width: 52px;
            height: 52px;
            border: none;
            border-radius: 50%;
            background: #3b4c5a;
            color: #f5f5f0;
            font-size: 18px;
            cursor: pointer;
            z-index: 2000;
            box-shadow: 0 6px 18px rgba(0,0,0,0.2);
        }

        .lot-tools-modal {
            position: fixed;
            inset: 0;
            display: none;
            align-items: center;
            justify-content: center;
            background: rgba(0,0,0,0.35);
            backdrop-filter: blur(4px);
            z-index: 5000;
        }

        .lot-tools-modal.active {
            display: flex;
        }

        .lot-tools-modal-content {
            width: 320px;
            background: #f5f1e8;
            border-radius: 18px;
            padding: 24px;
            display: flex;
            flex-direction: column;
            gap: 14px;
            position: relative;
            box-shadow: 0 18px 40px rgba(0,0,0,0.25);
        }

        #closeLotToolsModalBtn {
            position: absolute;
            top: 12px;
            right: 12px;
            border: none;
            background: transparent;
            font-size: 16px;
            cursor: pointer;
            color: #5f5b55;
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
        .gis-legend {
            position: absolute;
            top: 18px;
            left: 18px;

            width: 210px;

            background: rgba(245, 243, 236, 0.96);

            border: 1px solid #d8caa3;

            border-radius: 14px;

            padding: 14px;

            z-index: 20;

            box-shadow:
                0 6px 18px rgba(0,0,0,0.08);

            backdrop-filter: blur(6px);
        }

        .legend-title {
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1.5px;
            color: #1d4d36;

            margin-bottom: 12px;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 10px;

            margin-bottom: 10px;

            font-size: 13px;
            color: #403c36;
        }

        .legend-box {
            width: 14px;
            height: 14px;

            border-radius: 4px;

            border: 1px solid rgba(0,0,0,0.25);

            flex-shrink: 0;
        }

        .legend-line {
            width: 16px;
            height: 2px;

            border-radius: 999px;

            flex-shrink: 0;
        }

        .legend-box.barangay {
            background: #d8d5cc;
        }

        .legend-line.waterway {
            background: #7694ad;
        }

        .legend-line.road {
            background: #4f4b45;
        }

        .legend-box.residential {
            background: rgba(59,130,246,0.55);
        }
        #openLotToolsModalBtn:hover {
            background: var(--forest-mid) !important;
        }
        .legend-box.commercial {
            background: rgba(251,146,60,0.55);
        }

        .legend-box.agricultural {
            background: rgba(34,197,94,0.55);
        }

        .legend-box.infrastructure {
            background: #8d4b46;
        }

        .legend-footer {
            margin-top: 14px;

            font-size: 10px;
            line-height: 1.5;

            color: #8b857d;
        }
        .map-container {
            position: relative;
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

            <!-- Map -->
            <div style="position:relative;border-radius:var(--radius-lg);overflow:hidden;border:1px solid var(--border-gold);margin-bottom:16px;">


                <div id="polygonDrawnBadge" style="
                    display:none;
                    position:absolute;top:14px;left:14px;z-index:100;
                    background:rgba(26,92,46,0.92);color:white;
                    border-radius:var(--radius-md);padding:7px 14px;
                    font-size:11px;font-family:var(--font-mono);
                    align-items:center;gap:8px;
                    backdrop-filter:blur(6px);
                    border:1px solid rgba(255,255,255,0.15);
                ">
                    <i class="fas fa-check-circle" style="color:#4ade80;"></i>
                    <span id="polygonBadgeText">Polygon drawn</span>
                </div>

                <div class="map-container">
                    <div id="map" style="width:100%;height:520px;background:#f5f1e8;"></div>

                    <div class="gis-legend">
                        <div class="legend-title">MAP LEGEND</div>
                        <div class="legend-item"><span class="legend-box barangay"></span><span>Barangay polygons</span></div>
                        <div class="legend-item"><span class="legend-line waterway"></span><span>Waterways</span></div>
                        <div class="legend-item"><span class="legend-line road"></span><span>Roads</span></div>
                        <div class="legend-item"><span class="legend-box residential"></span><span>Residential zoning</span></div>
                        <div class="legend-item"><span class="legend-box commercial"></span><span>Commercial zoning</span></div>
                        <div class="legend-item"><span class="legend-box agricultural"></span><span>Agricultural zoning</span></div>
                        <div class="legend-item"><span class="legend-box infrastructure"></span><span>Building footprints</span></div>
                    </div>
                </div>
            </div>

            <!-- Zoning info -->
            <p id="zoningInfo" style="font-size:12px;color:var(--muted);margin-bottom:16px;">
                <i class="fas fa-circle-info"></i>
                Drawing is restricted to <strong><?= htmlspecialchars($brgy ?: 'the project barangay') ?></strong>. 
                Barangay and land type are auto-detected from GeoJSON zoning layers.
            </p>

            <!-- Save button -->
            <div style="display:flex;align-items:center;gap:12px;">
                <button type="button" id="saveInfraBtn" class="btn-primary" disabled style="opacity:0.5;cursor:not-allowed;">
                    <i class="fas fa-save"></i> Save Infrastructure
                </button>
                <span id="saveInfraHint" style="font-size:11px;color:var(--muted);font-family:var(--font-mono);">
                    Draw a polygon first to enable saving.
                </span>
            </div>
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
        <!-- Lot Tools Modal — redesigned -->
        <div class="lot-tools-modal" id="lotToolsModal">
            <div class="lot-tools-modal-content" style="width:360px;padding:28px;gap:0;">

                <button type="button" id="closeLotToolsModalBtn" style="
                    position:absolute;top:14px;right:14px;
                    border:none;background:rgba(155,28,28,0.1);
                    border-radius:50%;width:30px;height:30px;
                    color:var(--crimson);cursor:pointer;font-size:13px;
                    display:flex;align-items:center;justify-content:center;
                "><i class="fas fa-times"></i></button>

                <!-- Header -->
                <div style="margin-bottom:20px;">
                    <div style="font-family:var(--font-display);font-size:20px;font-weight:700;color:var(--forest-deep);margin-bottom:4px;">
                        Lot Drawing Tools
                    </div>
                    <div style="font-size:11px;font-family:var(--font-mono);color:var(--muted);letter-spacing:0.06em;">
                        <?= htmlspecialchars(strtoupper($brgy ?: 'Project Barangay')) ?> · <?= htmlspecialchars(strtoupper($app['building_type'])) ?>
                    </div>
                </div>

</div>
<div id="areaModal" class="modal-overlay">

    <div class="modal-box">

        <h4>
            <i class="fas fa-map-marked-alt"></i>
            Submitted Lot Information
        </h4>

        <!-- AUTO DETECTED SUMMARY -->
        <div id="areaDetectedSummary" style="
            background: var(--forest-pale);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            padding: 12px 16px;
            margin-bottom: 16px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        ">

            <div style="
                display:flex;
                align-items:center;
                gap:8px;
                font-size:12px;
                color:var(--forest-deep);
            ">
                <i class="fas fa-map-marker-alt"
                   style="color:var(--gold);"></i>

                <span>
                    Barangay:
                    <strong id="detectedBarangay">—</strong>
                </span>
            </div>

            <div style="
                display:flex;
                align-items:center;
                gap:8px;
                font-size:12px;
                color:var(--forest-deep);
            ">
                <i class="fas fa-ruler-combined"
                   style="color:var(--gold);"></i>

                <span>
                    Area:
                    <strong id="detectedArea">—</strong>
                </span>
            </div>

        </div>

        <!-- READ ONLY DETAILS -->
        <div style="
            display:flex;
            flex-direction:column;
            gap:12px;
            margin-bottom:16px;
        ">

            <div class="form-group" style="margin:0;">

                <label>Street</label>

                <input
                    type="text"
                    value="<?= htmlspecialchars($app['street'] ?? '') ?>"
                    readonly
                    style="
                        background:#f5f5f5;
                        cursor:not-allowed;
                    "
                >

            </div>

            <div class="form-group" style="margin:0;">

                <label>Barangay</label>

                <input
                    type="text"
                    value="<?= htmlspecialchars($app['barangay'] ?? '') ?>"
                    readonly
                    style="
                        background:#f5f5f5;
                        cursor:not-allowed;
                    "
                >

            </div>

            <div class="form-group" style="margin:0;">

                <label>Coordinates Uploaded</label>

                <textarea
                    rows="5"
                    readonly
                    style="
                        background:#f5f5f5;
                        cursor:not-allowed;
                        resize:none;
                        font-size:11px;
                    "
                ><?= htmlspecialchars($app['lot_corners_json'] ?? '') ?></textarea>

            </div>

        </div>

        <!-- ACTIONS -->
        <div class="modal-actions">

            <button
                type="button"
                class="btn-primary"
                style="
                    background:#ccc;
                    color:#333;
                "
                onclick="closeAreaModal()"
            >
                <i class="fas fa-times"></i>
                Close
            </button>

        </div>

    </div>

</div>
<script>
function updateDateTime() {
    const now = new Date();
    document.getElementById('currentDate').textContent =
        now.toLocaleDateString('en-US',{weekday:'short',year:'numeric',month:'short',day:'2-digit'});
    document.getElementById('currentTime').textContent =
        now.toLocaleTimeString('en-US',{hour:'2-digit',minute:'2-digit',second:'2-digit'});
}
updateDateTime();
setInterval(updateDateTime, 1000);
</script>

<script>
    window.currentAppId        = <?= $app_id ?>;
    window.currentUserId       = <?= $_SESSION['user_id'] ?>;
    window.currentBuildingType = <?= json_encode(strtolower(trim($app['building_type']))) ?>;
    window.currentBarangay     = <?= json_encode(strtolower($brgy)) ?>;
    window.clientLotCoordinates =
    <?= json_encode(
        json_decode(
            $app['lot_corners_json'] ?? '[]',
            true
        )
    ); ?>;
</script>
<script src="https://d3js.org/d3.v7.min.js"></script>
<script src="static/js/admin-dashboard-gis.js"></script>
<script>
(function(){
    'use strict';

    window.__infraPolygonDrawn = false;
    if (
        Array.isArray(window.clientLotCoordinates) &&
        window.clientLotCoordinates.length >= 3
    ) {

        window.__infraPolygonDrawn = true;

    }

    function updateInfraUi(hasPolygon) {
        const saveBtn      = document.getElementById('saveInfraBtn');
        const saveHint     = document.getElementById('saveInfraHint');
        const statusText   = document.getElementById('infraStatusText');
        const badge        = document.getElementById('polygonDrawnBadge');
        const drawBtnLabel = document.getElementById('drawBtnLabel');
        const modalStatus  = document.getElementById('modalPolygonStatusText');

        if (hasPolygon) {
            if (saveBtn)      { saveBtn.disabled = false; saveBtn.style.opacity = '1'; saveBtn.style.cursor = 'pointer'; }
            if (saveHint)     { saveHint.textContent = 'Polygon saved.'; saveHint.style.color = 'var(--forest)'; }
            if (statusText)   statusText.innerHTML = '<i class="fas fa-check-circle" style="color:var(--forest);"></i> Infrastructure saved successfully.';
            if (badge)        badge.style.display = 'flex';
            if (drawBtnLabel) drawBtnLabel.textContent = 'Redraw Lot';
            if (modalStatus)  modalStatus.textContent = 'Polygon saved. Delete it to redraw.';
            if (startBtn)     { startBtn.style.opacity = '0.5'; startBtn.style.cursor = 'not-allowed'; }
        } else {
            if (saveBtn)      { saveBtn.disabled = true; saveBtn.style.opacity = '0.5'; saveBtn.style.cursor = 'not-allowed'; }
            if (saveHint)     { saveHint.textContent = 'Draw a polygon first to enable saving.'; saveHint.style.color = 'var(--muted)'; }
            if (statusText)   statusText.innerHTML = 'No polygon drawn yet. Click <strong>Draw Client Lot</strong> to begin.';
            if (badge)        badge.style.display = 'none';
            if (drawBtnLabel) drawBtnLabel.textContent = 'Draw Client Lot';
            if (modalStatus)  modalStatus.textContent = 'No polygon drawn yet.';
            if (startBtn)     { startBtn.style.opacity = '1'; startBtn.style.cursor = 'pointer'; }
        }
    }





    // After GIS file's confirmArea() succeeds → set polygon drawn
    // We wrap the original confirmArea to hook into its .then()
    const _origConfirmArea = window.confirmArea;
    window.confirmArea = function() {
        // Grab the save button in areaModal, watch for modal closing as signal of success
        const observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(m) {
                if (m.type === 'attributes' && m.attributeName === 'class') {
                    const modal = document.getElementById('areaModal');
                    if (modal && !modal.classList.contains('active')) {
                        // Modal closed — check if it was a save (state.clientLotPolygon still exists)
                        // Give it a tick to let GIS state settle
                        setTimeout(function() {
                            if (window.__pendingSave) {
                                window.__infraPolygonDrawn = true;
                                window.__pendingSave = false;
                                updateInfraUi(true);
                            }
                        }, 100);
                        observer.disconnect();
                    }
                }
            });
        });
        const areaModal = document.getElementById('areaModal');
        if (areaModal) observer.observe(areaModal, { attributes: true });
        window.__pendingSave = true;
        _origConfirmArea.apply(this, arguments);
    };

    // If user clicks Cancel in areaModal, clear pending save
    document.querySelector('#areaModal .modal-actions button:first-child')
        ?.addEventListener('click', function() {
            window.__pendingSave = false;
        });

    updateInfraUi(window.__infraPolygonDrawn);
})();
</script>
</body>
</html>