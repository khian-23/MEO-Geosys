<?php
session_start();
include 'db.php';

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

/* ===== HANDLE APPLICATION SUBMISSION ===== */
if (isset($_POST['submit_application'])) {
    $user_id = $_SESSION['user_id'];
    
    // Get user info
    $stmt = $conn->prepare("SELECT first_name, middle_name, last_name, address FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user_result = $stmt->get_result();
    $user = $user_result->fetch_assoc();
    
    // Generate reference number
    $ref_number = 'MEO-' . date('Y') . '-' . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
    
    // Get form data
    $project_name = $_POST['project_name'];
    $barangay = $_POST['barangay'];
    $municipality = $_POST['municipality'];
    $province = $_POST['province'];
    $project_location = $barangay . ', ' . $municipality . ', ' . $province;
    $building_type = $_POST['building_type'];
    $owner_name = $user['first_name'] . ' ' . ($user['middle_name'] ?? '') . ' ' . $user['last_name'];

    /* ===== BUILDING COORDINATES ===== */
    $coordinates = $_POST['coordinates'] ?? [];

    $cleanCoordinates = [];

    foreach ($coordinates as $coord) {
        $lat = trim($coord['lat'] ?? '');
        $lng = trim($coord['lng'] ?? '');

        if ($lat !== '' && $lng !== '') {
            $cleanCoordinates[] = [
                (float)$lng,
                (float)$lat
            ];
        }
    }

    // Must have at least 3 coordinates
    if (count($cleanCoordinates) < 3) {
        die('At least 3 coordinates are required.');
    }

    // Auto close polygon
    $firstCoordinate = $cleanCoordinates[0];
    $cleanCoordinates[] = $firstCoordinate;

    $coordinates_json = json_encode($cleanCoordinates);
    error_log(print_r($cleanCoordinates, true));
    
    // Insert into database
    $stmt = $conn->prepare("INSERT INTO applications (
        user_id,
        reference_number,
        project_name,
        project_location,
        building_type,
        owner_name,
        lot_corners_json,
        status
    ) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");

    $stmt->bind_param(
        "issssss",
        $user_id,
        $ref_number,
        $project_name,
        $project_location,
        $building_type,
        $owner_name,
        $coordinates_json
    );   
    if ($stmt->execute()) {
        $_SESSION['application_submitted'] = true;
        $_SESSION['ref_number'] = $ref_number;
        header("Location: submit_application.php");
        exit();
    }
}

/* ===== FETCH FORMS FROM ADMIN ===== */
$result = $conn->query("SELECT id, title, description, file_path FROM requirements WHERE file_path IS NOT NULL ORDER BY id DESC");

// Fetch guidance file
$guidance_res = $conn->query("SELECT file_path FROM site_settings WHERE setting_key='guidance_file'");
$guidance_file = null;
if ($guidance_res && $guidance_res->num_rows > 0) {
    $guidance_data = $guidance_res->fetch_assoc();
    $guidance_file = $guidance_data['file_path'];
}

$user_id = $_SESSION['user_id'];

// Get user details (for sidebar and profile)
$stmt = $conn->prepare("SELECT first_name, middle_name, last_name, email, phone, address, created_at FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Fetch unread notifications count
$unreadStmt = $conn->prepare("SELECT COUNT(*) as cnt FROM notifications WHERE user_id = ? AND is_read = 0");
$unreadStmt->bind_param("i", $user_id);
$unreadStmt->execute();
$unreadResult = $unreadStmt->get_result();
$unreadData = $unreadResult->fetch_assoc();
$unreadCount = $unreadData['cnt'];

// Fetch notifications for user
$notifStmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$notifStmt->bind_param("i", $user_id);
$notifStmt->execute();
$notifications = $notifStmt->get_result();

// Fetch user application counts (for sidebar consistency)
$totalApps = $conn->prepare("SELECT COUNT(*) as count FROM applications WHERE user_id = ?");
$totalApps->bind_param("i", $user_id);
$totalApps->execute();
$totalAppsCount = $totalApps->get_result()->fetch_assoc()['count'];

$pendingApps = $conn->prepare("SELECT COUNT(*) as count FROM applications WHERE user_id = ? AND status = 'pending'");
$pendingApps->bind_param("i", $user_id);
$pendingApps->execute();
$pendingAppsCount = $pendingApps->get_result()->fetch_assoc()['count'];

$approvedApps = $conn->prepare("SELECT COUNT(*) as count FROM applications WHERE user_id = ? AND status = 'approved'");
$approvedApps->bind_param("i", $user_id);
$approvedApps->execute();
$approvedAppsCount = $approvedApps->get_result()->fetch_assoc()['count'];

$fullname = $user['first_name'] . ' ' . ($user['middle_name'] ? $user['middle_name'] . ' ' : '') . $user['last_name'];
$regYear = date('Y', strtotime($user['created_at']));
$formattedId = $regYear . '-' . str_pad($user_id, 4, '0', STR_PAD_LEFT) . '-P';
$joinDate = date("F d, Y", strtotime($user['created_at']));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>MEO GeoSys — Download Forms</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Outfit:wght@300;400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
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
            --sidebar-width: 280px;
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

        .app { position: relative; z-index: 2; display: flex; min-height: 100vh; }

        /* ── SIDEBAR (identical to dashboard) ── */
        .sidebar {
            width: var(--sidebar-width);
            background: var(--sidebar-bg);
            backdrop-filter: blur(16px);
            border-right: 1px solid var(--border-gold);
            display: flex; flex-direction: column;
            transition: all 0.3s cubic-bezier(0.2,0.9,0.4,1.1);
            position: fixed; top: 0; left: 0; bottom: 0; z-index: 100;
            overflow-y: auto; overflow-x: hidden;
            box-shadow: 4px 0 24px rgba(26,92,46,0.08);
        }

        .sidebar-header {
            padding: 24px 20px;
            border-bottom: 1px solid var(--border-gold);
            background: linear-gradient(135deg, rgba(212,160,23,0.08) 0%, transparent 100%);
        }

        .sidebar-logo {
            display: flex; flex-direction: column; align-items: center; gap: 12px;
            margin-bottom: 8px;
        }

        .sidebar-logo-img {
            width: 64px; height: 64px; border-radius: 50%;
            overflow: hidden;
            border: 3px solid var(--gold);
            box-shadow: 0 0 0 4px rgba(212,160,23,0.12), 0 4px 12px rgba(26,92,46,0.15);
        }

        .sidebar-logo-img img {
            width: 100%; height: 100%; object-fit: cover;
        }

        .sidebar-brand {
            text-align: center;
        }

        .sidebar-brand h1 {
            font-family: var(--font-display);
            font-size: 20px; font-weight: 700;
            color: var(--forest-deep);
            letter-spacing: -0.02em;
        }

        .sidebar-brand p {
            font-size: 10px; font-family: var(--font-mono);
            color: var(--muted);
            letter-spacing: 0.08em;
            text-transform: uppercase;
            margin-top: 2px;
        }

        .nav { flex: 1; padding: 20px 16px; display: flex; flex-direction: column; gap: 6px; overflow-y: auto; }

        .nav-item {
            display: flex; align-items: center; gap: 12px;
            padding: 11px 14px;
            border-radius: var(--radius-md);
            color: var(--muted);
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.2s;
            border-left: 3px solid transparent;
            background: transparent;
        }

        .nav-item i {
            width: 20px;
            font-size: 1rem;
            text-align: center;
            color: var(--forest-mid);
        }

        .nav-item:hover {
            background: var(--forest-pale);
            color: var(--forest-deep);
            border-left-color: var(--forest);
        }

        .nav-item.active {
            background: linear-gradient(135deg, var(--forest-pale), rgba(212,160,23,0.08));
            color: var(--forest-deep);
            border-left-color: var(--gold);
            font-weight: 600;
        }

        .sidebar-status {
            border-top: 2px solid var(--border-gold);
            padding: 24px 20px 28px;
            flex-shrink: 0;
            background: linear-gradient(180deg, rgba(26,92,46,0.04) 0%, rgba(212,160,23,0.06) 100%);
            position: relative;
            overflow: hidden;
        }

        .sidebar-status::before {
            content: '';
            position: absolute;
            top: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 2px;
            background: linear-gradient(90deg, transparent, var(--gold), transparent);
        }

        .sidebar-status::after {
            content: '✦';
            position: absolute;
            top: 8px;
            right: 12px;
            font-size: 10px;
            color: var(--gold);
            opacity: 0.4;
        }

        .status-title {
            font-size: 9px;
            font-family: var(--font-mono);
            color: var(--muted);
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 0.15em;
            margin-bottom: 18px;
            position: relative;
            display: inline-block;
            width: 100%;
        }

        .status-title::before,
        .status-title::after {
            content: '';
            position: absolute;
            top: 50%;
            width: 35px;
            height: 1px;
            background: linear-gradient(90deg, transparent, var(--border-gold));
        }

        .status-title::before { left: calc(50% - 50px); }
        .status-title::after  { right: calc(50% - 50px); background: linear-gradient(90deg, var(--border-gold), transparent); }

        .status-rows { display: flex; flex-direction: column; gap: 10px; margin-bottom: 18px; position: relative; z-index: 1; }

        .status-row {
            display: flex; align-items: center; gap: 10px;
            justify-content: center;
            padding: 6px 12px;
            background: rgba(255,255,255,0.4);
            border-radius: 20px;
            border: 1px solid var(--border);
            transition: all 0.2s;
        }

        .status-row:hover {
            background: rgba(255,255,255,0.7);
            border-color: var(--border-gold);
            transform: translateX(2px);
        }

        .sb-dot {
            width: 7px; height: 7px; border-radius: 50%;
            flex-shrink: 0;
            animation: sb-blink 2s ease-in-out infinite;
            box-shadow: 0 0 8px currentColor;
        }

        .sb-dot.green  { background: var(--forest-light); color: var(--forest-light); animation-delay: 0s; }
        .sb-dot.gold   { background: var(--gold);         color: var(--gold);         animation-delay: 0.7s; }
        .sb-dot.crimson{ background: var(--crimson);      color: var(--crimson);      animation-delay: 1.3s; }

        .status-row span {
            font-size: 10px;
            font-family: var(--font-mono);
            color: var(--muted);
            letter-spacing: 0.06em;
            font-weight: 500;
        }

        .status-divider {
            display: flex; align-items: center; justify-content: center;
            margin: 16px 0; gap: 8px; opacity: 0.4;
        }

        .status-divider::before,
        .status-divider::after {
            content: '';
            width: 30px; height: 1px;
            background: linear-gradient(90deg, transparent, var(--border-gold));
        }

        .status-divider-icon { font-size: 8px; color: var(--gold); }

        .ver-tag {
            font-size: 9px;
            font-family: var(--font-mono);
            color: var(--muted-light);
            text-align: center;
            letter-spacing: 0.08em;
            padding: 8px;
            background: rgba(26,92,46,0.06);
            border-radius: 6px;
            border: 1px dashed var(--border);
            position: relative;
        }

        .ver-tag::before {
            content: '◆';
            position: absolute;
            left: 50%; top: -5px;
            transform: translateX(-50%);
            font-size: 6px;
            color: var(--gold);
            background: var(--sidebar-bg);
            padding: 0 4px;
        }

        @keyframes sb-blink {
            0%,100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.5; transform: scale(0.85); }
        }

        /* ── MAIN CONTENT ── */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            transition: margin-left 0.3s;
            background: rgba(250,246,238,0.4);
        }

        .topbar {
            display: flex; justify-content: space-between; align-items: center;
            padding: 14px 28px;
            background: rgba(250,246,238,0.85);
            backdrop-filter: blur(16px);
            border-bottom: 1px solid var(--border-gold);
            position: sticky; top: 0; z-index: 99;
        }

        .menu-toggle {
            display: none;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 50%;
            width: 38px; height: 38px;
            color: var(--forest);
            font-size: 1rem;
            cursor: pointer;
            transition: 0.2s;
            align-items: center; justify-content: center;
        }

        .menu-toggle:hover { background: var(--forest-pale); }

        .datetime-display {
            display: flex; flex-direction: column;
            font-family: var(--font-mono);
            font-size: 11px;
            color: var(--muted);
            text-align: right;
        }

        .datetime-display #currentDate { color: var(--forest-deep); font-weight: 600; letter-spacing: 0.04em; }
        .datetime-display #currentTime { color: var(--gold); font-size: 13px; font-weight: 600; }

        .user-area { display: flex; align-items: center; gap: 12px; }

        .user-badge {
            background: var(--gold-pale);
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 10px;
            font-family: var(--font-mono);
            border: 1px solid var(--border-gold);
            color: var(--forest-deep);
            letter-spacing: 0.06em;
        }

        .icon-topbar-btn {
            width: 36px; height: 36px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 50%;
            color: var(--forest-mid);
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.2s;
            display: flex; align-items: center; justify-content: center;
            position: relative;
        }

        .icon-topbar-btn:hover {
            background: var(--forest-pale);
            border-color: var(--forest);
            color: var(--forest-deep);
        }

        .notif-badge {
            position: absolute; top: -4px; right: -4px;
            background: var(--crimson);
            color: white;
            font-size: 9px;
            padding: 2px 5px;
            border-radius: 50%;
            font-family: var(--font-mono);
            line-height: 1;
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

        /* ── CONTAINER & FORM STYLES ── */
        .container { padding: 28px; max-width: 1400px; }

        .page-header-card {
            background: var(--card-bg);
            border: 1px solid var(--border-gold);
            border-radius: var(--radius-xl);
            padding: 20px 28px;
            margin-bottom: 24px;
            backdrop-filter: blur(4px);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 18px;
        }

        .page-title h2 {
            font-family: var(--font-display);
            font-size: 24px;
            font-weight: 700;
            color: var(--forest-deep);
            letter-spacing: -0.02em;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .page-title p {
            font-size: 12px;
            color: var(--muted);
            margin-top: 4px;
            font-family: var(--font-mono);
        }

        .info-card {
            background: var(--card-bg);
            border: 1px solid var(--border-gold);
            border-radius: var(--radius-xl);
            backdrop-filter: blur(4px);
            margin-bottom: 24px;
            transition: all 0.25s;
            overflow: hidden;
        }

        .info-card:hover {
            border-color: var(--border-strong);
            background: var(--card-hover);
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(26,92,46,0.08);
        }

        .card-header {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 18px 24px;
            background: linear-gradient(135deg, rgba(212,160,23,0.08) 0%, transparent 100%);
            border-bottom: 1px solid var(--border-gold);
        }

        .card-header-icon {
            width: 40px;
            height: 40px;
            border-radius: var(--radius-md);
            background: var(--forest-pale);
            border: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--forest);
            font-size: 18px;
        }

        .card-header h3 {
            font-family: var(--font-display);
            font-size: 20px;
            font-weight: 700;
            color: var(--forest-deep);
        }

        .card-body {
            padding: 24px;
        }

        /* Table styles */
        .table-wrapper {
            overflow-x: auto;
            margin: 16px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 14px 12px;
            text-align: left;
            border-bottom: 1px solid var(--border);
        }
        th {
            font-family: var(--font-mono);
            font-size: 11px;
            color: var(--muted);
            font-weight: 600;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }
        td {
            color: var(--ink-soft);
            font-size: 13px;
        }
        tr:hover td {
            background: rgba(26,92,46,0.04);
        }
        .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: var(--radius-sm);
            text-decoration: none;
            font-size: 12px;
            font-weight: 500;
            transition: 0.2s;
        }
        .btn-view {
            background: var(--forest-pale);
            border: 1px solid rgba(26,92,46,0.3);
            color: var(--forest);
        }
        .btn-view:hover {
            background: var(--forest-pale);
            border-color: var(--forest);
        }
        .btn-download {
            background: var(--gold-pale);
            border: 1px solid rgba(212,160,23,0.3);
            color: var(--gold);
        }
        .btn-download:hover {
            background: var(--gold-pale);
            border-color: var(--gold);
        }
        .empty-state {
            text-align: center;
            padding: 48px 20px;
            color: var(--muted);
        }
        .empty-state i {
            font-size: 48px;
            margin-bottom: 16px;
            opacity: 0.4;
        }

        /* Guidance alert */
        .guidance-box {
            background: var(--gold-pale);
            border: 1px solid var(--border-gold);
            border-radius: var(--radius-lg);
            padding: 20px;
            margin-bottom: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
        }
        .guidance-text h4 {
            font-family: var(--font-display);
            font-size: 16px;
            color: var(--gold);
            margin-bottom: 4px;
        }
        .guidance-text p {
            font-size: 13px;
            color: var(--muted);
        }
        .guidance-btn {
            background: linear-gradient(135deg, var(--forest), var(--forest-mid));
            padding: 8px 18px;
            border-radius: var(--radius-md);
            color: white;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: 0.2s;
        }
        .guidance-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(26,92,46,0.25);
        }

        /* Form styles */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
        }
        .form-grid-full {
            grid-column: span 2;
        }
        .form-label {
            font-size: 11px;
            font-family: var(--font-mono);
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 0.06em;
            display: block;
            margin-bottom: 6px;
        }
        .form-input, .form-select {
            width: 100%;
            padding: 10px 12px;
            background: rgba(255,255,255,0.5);
            border: 1px solid var(--border-gold);
            border-radius: var(--radius-md);
            color: var(--ink);
            font-family: var(--font-body);
            font-size: 13px;
            transition: border-color 0.2s;
            outline: none;
        }
        .form-input:focus, .form-select:focus {
            border-color: var(--forest);
            background: rgba(255,255,255,0.7);
        }
        .form-select {
            cursor: pointer;
        }
        .submit-btn {
            background: linear-gradient(135deg, var(--forest), var(--forest-mid));
            border: none;
            padding: 12px 24px;
            border-radius: var(--radius-md);
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
            font-family: var(--font-body);
            font-size: 13px;
            width: 100%;
            margin-top: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(26,92,46,0.25);
        }

        @media (max-width: 700px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            .form-grid-full {
                grid-column: span 1;
            }
        }

        /* Modals (identical to dashboard) */
        .modal {
            display: none;
            position: fixed; top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(26,18,8,0.6);
            backdrop-filter: blur(8px);
            z-index: 1000;
            align-items: center; justify-content: center;
        }

        .modal-confirm-content {
            background: var(--ivory);
            border: 2px solid var(--border-gold);
            border-radius: var(--radius-xl);
            max-width: 380px; width: 90%;
            padding: 28px;
            text-align: center;
            backdrop-filter: blur(16px);
            animation: slideDown 0.2s ease;
            box-shadow: 0 20px 60px rgba(26,92,46,0.2);
        }

        .modal-confirm-content i { font-size: 42px; color: var(--crimson); margin-bottom: 14px; }
        .modal-confirm-content h3 { font-family: var(--font-display); font-size: 22px; margin-bottom: 10px; color: var(--forest-deep); font-weight: 700; }
        .modal-confirm-content p { color: var(--muted); margin-bottom: 22px; font-size: 13px; line-height: 1.6; }

        .modal-buttons { display: flex; gap: 10px; justify-content: center; }

        .modal-btn {
            padding: 8px 22px;
            border-radius: var(--radius-md);
            font-weight: 500;
            cursor: pointer;
            border: none;
            transition: 0.2s;
            font-family: var(--font-body);
            font-size: 12px;
        }

        .modal-btn-confirm { background: linear-gradient(135deg, var(--crimson), var(--crimson-mid)); color: white; }
        .modal-btn-confirm:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(155,28,28,0.3); }
        .modal-btn-cancel { background: var(--card-bg); border: 1px solid var(--border); color: var(--forest-deep); }
        .modal-btn-cancel:hover { background: var(--forest-pale); }

        .modal-panel-content {
            background: var(--ivory);
            border: 1px solid var(--border-gold);
            border-radius: var(--radius-xl);
            width: 90%;
            max-width: 480px;
            max-height: 85vh;
            overflow-y: auto;
            backdrop-filter: blur(16px);
            animation: slideDown 0.2s ease;
            box-shadow: 0 20px 60px rgba(26,92,46,0.18);
        }

        .modal-panel-header {
            padding: 18px 24px;
            border-bottom: 1px solid var(--border-gold);
            display: flex; justify-content: space-between; align-items: center;
            background: linear-gradient(135deg, rgba(212,160,23,0.08) 0%, transparent 100%);
        }

        .modal-panel-header h2 {
            font-family: var(--font-display);
            font-size: 20px; font-weight: 700;
            color: var(--forest-deep);
            display: flex; align-items: center; gap: 9px;
        }

        .modal-panel-header h2 i { font-size: 16px; color: var(--forest-mid); }

        .close-modal {
            background: none; border: none;
            font-size: 22px; color: var(--muted);
            cursor: pointer; transition: color 0.2s;
            display: flex; align-items: center; justify-content: center;
            width: 28px; height: 28px;
            border-radius: 50%;
        }

        .close-modal:hover { color: var(--crimson); background: var(--crimson-pale); }

        .modal-panel-body { padding: 22px 24px; }

        .profile-avatar {
            width: 60px; height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--forest), var(--forest-mid));
            display: flex; align-items: center; justify-content: center;
            font-size: 22px; font-weight: 700;
            color: white;
            font-family: var(--font-display);
            box-shadow: 0 0 0 3px var(--gold-pale), 0 4px 12px rgba(26,92,46,0.2);
            margin-bottom: 16px;
        }

        .info-grid { display: flex; flex-direction: column; gap: 0; }

        .info-item {
            display: flex; justify-content: space-between;
            align-items: flex-start;
            padding: 11px 0;
            border-bottom: 1px solid var(--border);
            gap: 12px;
        }

        .info-item:last-child { border-bottom: none; }

        .info-item .label {
            font-size: 11px;
            font-family: var(--font-mono);
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 0.06em;
            flex-shrink: 0;
            margin-top: 1px;
        }

        .info-item .value {
            font-size: 13px;
            color: var(--ink-soft);
            font-weight: 500;
            text-align: right;
        }

        .notification-item {
            padding: 12px 14px;
            border-radius: var(--radius-md);
            cursor: pointer;
            transition: all 0.2s;
            border: 1px solid transparent;
            margin-bottom: 6px;
        }

        .notification-item:hover {
            background: var(--forest-pale);
            border-color: var(--border);
        }

        .notification-item p { margin: 0; font-size: 13px; color: var(--ink-soft); }

        .notification-item .notif-time {
            font-size: 10px;
            font-family: var(--font-mono);
            color: var(--muted);
            margin-top: 4px;
        }

        .settings-form label {
            font-size: 11px;
            font-family: var(--font-mono);
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--muted);
            display: block;
            margin-bottom: 6px;
            margin-top: 14px;
        }

        .settings-form label:first-child { margin-top: 0; }

        .settings-form input,
        .settings-form select {
            width: 100%;
            padding: 10px 12px;
            background: rgba(255,255,255,0.5);
            border: 1px solid var(--border-gold);
            border-radius: var(--radius-md);
            color: var(--ink);
            font-family: var(--font-body);
            font-size: 13px;
            transition: border-color 0.2s;
            outline: none;
        }

        .settings-form input:focus,
        .settings-form select:focus { border-color: var(--forest); }

        .save-btn {
            margin-top: 18px;
            background: linear-gradient(135deg, var(--forest), var(--forest-mid));
            border: none;
            padding: 10px 22px;
            border-radius: var(--radius-md);
            color: white;
            font-weight: 500;
            cursor: pointer;
            transition: 0.2s;
            font-family: var(--font-body);
            font-size: 13px;
        }

        .save-btn:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(26,92,46,0.25); }

        .settings-note {
            font-size: 11px;
            color: var(--muted);
            margin-top: 14px;
            font-style: italic;
            font-family: var(--font-mono);
            line-height: 1.5;
        }

        @keyframes slideDown {
            from { transform: translateY(-30px); opacity: 0; }
            to   { transform: translateY(0); opacity: 1; }
        }

        @media (max-width: 900px) {
            .sidebar {
                transform: translateX(-100%);
                position: fixed; z-index: 1000;
                width: 260px;
                box-shadow: 4px 0 24px rgba(26,92,46,0.15);
            }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0 !important; }
            .menu-toggle { display: flex; }
            .topbar { padding: 12px 18px; }
            .container { padding: 18px; }
            .datetime-display { display: none; }
            .page-header-card { flex-direction: column; align-items: flex-start; }
            .guidance-box { flex-direction: column; align-items: flex-start; }
        }
        .coordinate-section {
            margin-top: 20px;
        }

        .coordinate-row {
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
        }

        .coordinate-row input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 8px;
        }

        @media (max-width: 600px) {
            .user-area { gap: 8px; }
            .user-badge { display: none; }
        }
    </style>
</head>
<body>

<div class="bg-layer"></div>
<div class="bg-texture"></div>
<div class="bg-lines"></div>

<div class="app">

    <!-- SIDEBAR (identical to dashboard) -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-logo">
                <div class="sidebar-logo-img">
                    <img src="download1.jpg" alt="Municipality of Pontevedra Seal">
                </div>
                <div class="sidebar-brand">
                    <h1>MEO GeoSys</h1>
                    <p>Municipal Engineering Office</p>
                </div>
            </div>
        </div>

        <div class="nav">
            <a href="user_home.php" class="nav-item"><i class="fas fa-home"></i> Dashboard</a>
            <a href="my_applications.php" class="nav-item"><i class="fas fa-file-alt"></i> My Applications</a>
            <a href="request_application.php" class="nav-item"><i class="fas fa-plus-circle"></i> Request Application</a>
            <a href="about.php" class="nav-item"><i class="fas fa-info-circle"></i> About Us</a>
        </div>

        <div class="sidebar-status">
            <div class="status-title">System Status</div>
            <div class="status-rows">
                <div class="status-row"><div class="sb-dot green"></div><span>GeoSys Online</span></div>
                <div class="status-row"><div class="sb-dot gold"></div><span>DB Connected</span></div>
                <div class="status-row"><div class="sb-dot crimson"></div><span>Portal Active</span></div>
            </div>
            <div class="status-divider"><span class="status-divider-icon">✦</span></div>
            <div class="ver-tag">MEO GeoSys v1.0.0</div>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="topbar">
            <div style="display:flex;align-items:center;gap:18px;">
                <button class="menu-toggle" id="menuToggle"><i class="fas fa-bars"></i></button>
                <div class="datetime-display">
                    <span id="currentDate"></span>
                    <span id="currentTime"></span>
                </div>
            </div>
            <div class="user-area">
                <button class="icon-topbar-btn" id="notificationBtn" title="Notifications">
                    <i class="fas fa-bell"></i>
                    <?php if ($unreadCount > 0): ?>
                        <span class="notif-badge"><?= $unreadCount > 9 ? '9+' : $unreadCount ?></span>
                    <?php endif; ?>
                </button>
                <button class="icon-topbar-btn" id="settingsBtn" title="Settings"><i class="fas fa-cog"></i></button>
                <button class="icon-topbar-btn" onclick="openProfileModal()" title="My Profile"><i class="fas fa-user-circle"></i></button>
                <div class="user-badge"><i class="fas fa-id-badge"></i> <?= htmlspecialchars($formattedId) ?></div>
                <button class="logout-btn" id="logoutBtn"><i class="fas fa-sign-out-alt"></i> Logout</button>
            </div>
        </div>

        <!-- LOGOUT MODAL -->
        <div class="modal" id="logoutModal">
            <div class="modal-confirm-content">
                <i class="fas fa-sign-out-alt"></i>
                <h3>Confirm Logout</h3>
                <p>Are you sure you want to log out of your account?</p>
                <div class="modal-buttons">
                    <button class="modal-btn modal-btn-confirm" id="confirmLogout">Yes, Logout</button>
                    <button class="modal-btn modal-btn-cancel" id="cancelLogout">Cancel</button>
                </div>
            </div>
        </div>

        <div class="container">
            <!-- Header Card -->
            <div class="page-header-card">
                <div class="page-title">
                    <h2><i class="fas fa-download" style="color:var(--forest);"></i> Download Forms</h2>
                    <p>Required documents and application forms for building permit</p>
                </div>
                <a href="request_application.php" class="guidance-btn" style="background: rgba(212,160,23,0.2); color: var(--gold); border: 1px solid var(--border-gold);">
                    <i class="fas fa-arrow-left"></i> Back to Request
                </a>
            </div>

            <!-- Guidance File Alert -->
            <?php if ($guidance_file): ?>
            <div class="guidance-box">
                <div class="guidance-text">
                    <h4><i class="fas fa-info-circle"></i> Requirements Guidelines</h4>
                    <p>Please read the requirements guide before submitting your application.</p>
                </div>
                <a href="<?= $guidance_file ?>" target="_blank" download class="guidance-btn">
                    <i class="fas fa-file-alt"></i> View Guidelines
                </a>
            </div>
            <?php endif; ?>

            <!-- Forms Table Card -->
            <div class="info-card">
                <div class="card-header">
                    <div class="card-header-icon"><i class="fas fa-file-pdf"></i></div>
                    <h3>Available Forms</h3>
                </div>
                <div class="card-body">
                    <?php if ($result && $result->num_rows > 0): ?>
                        <div class="table-wrapper">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Description</th>
                                        <th>File</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = $result->fetch_assoc()): ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($row['title']) ?></strong></td>
                                            <td><?= htmlspecialchars($row['description']) ?></td>
                                            <td><?= htmlspecialchars(basename($row['file_path'])) ?></td>
                                            <td>
                                                <a href="view_form.php?id=<?= $row['id'] ?>" class="btn-action btn-view"><i class="fas fa-eye"></i> View</a>
                                                <a href="<?= $row['file_path'] ?>" download class="btn-action btn-download"><i class="fas fa-download"></i> Download</a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-folder-open"></i>
                            <h3>No forms available yet</h3>
                            <p>Please wait for the admin to upload forms.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- New Building Permit Application Form -->
            <div class="info-card">
                <div class="card-header">
                    <div class="card-header-icon"><i class="fas fa-pen-ruler"></i></div>
                    <h3>New Building Permit Application</h3>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="form-grid">
                            <div>
                                <label class="form-label">Project Name</label>
                                <input class="form-input" type="text" name="project_name" required placeholder="e.g., Residential Building Phase 1">
                            </div>
                            <div>
                                <label class="form-label">Building Type</label>
                                <select class="form-select" name="building_type" required>
                                    <option value="" disabled selected>Select Building Type</option>
                                    <option value="Residential">Residential</option>
                                    <option value="Commercial">Commercial</option>
                                    <option value="Industrial">Industrial</option>
                                    <option value="Institutional">Institutional</option>
                                    <option value="Hybrid">Hybrid (Combination)</option>
                                </select>
                            </div>
                            <div>
                                <label class="form-label">Barangay</label>
                                <select class="form-select" name="barangay" required>
                                    <option value="" disabled selected>Select Barangay</option>
                                    <option value="Antipolo">Antipolo</option>
                                    <option value="Barangay I">Barangay I</option>
                                    <option value="Barangay II">Barangay II</option>
                                    <option value="Barangay III">Barangay III</option>
                                    <option value="Buenavista Gibong">Buenavista Gibong</option>
                                    <option value="Buenavista Rizal">Buenavista Rizal</option>
                                    <option value="Burgos">Burgos</option>
                                    <option value="Cambarus">Cambarus</option>
                                    <option value="Canroma">Canroma</option>
                                    <option value="Don Salvador Benedicto">Don Salvador Benedicto</option>
                                    <option value="General Malvar">General Malvar</option>
                                    <option value="Gomez">Gomez</option>
                                    <option value="M. H. del Pilar">M. H. del Pilar</option>
                                    <option value="Mabini">Mabini</option>
                                    <option value="Miranda">Miranda</option>
                                    <option value="Pandan">Pandan</option>
                                    <option value="Recreo">Recreo</option>
                                    <option value="San Isidro">San Isidro</option>
                                    <option value="San Juan">San Juan</option>
                                    <option value="Zamora">Zamora</option>
                                </select>
                            </div>
                            <div>
                                <label class="form-label">Municipality</label>
                                <input class="form-input" type="text" name="municipality" value="Pontevedra" readonly>
                            </div>
                            <div class="form-grid-full">
                                <label class="form-label">Province</label>
                                <input class="form-input" type="text" name="province" value="Negros Occidental" readonly>
                            </div>
                            <!-- BUILDING COORDINATES -->
                            <div class="form-group coordinate-section">
                                <label class="form-label">
                                    Building Coordinates
                                </label>

                                <small style="display:block; margin-bottom:12px; color:#666;">
                                    Enter at least 3 coordinates.
                                </small>

                                <div id="coordinates-container">

                                    <!-- Coordinate 1 -->
                                    <div class="coordinate-row">
                                        <input
                                            type="number"
                                            step="any"
                                            name="coordinates[0][lat]"
                                            placeholder="Longitude"
                                            required
                                        >

                                        <input
                                            type="number"
                                            step="any"
                                            name="coordinates[0][lng]"
                                            placeholder="Latitude"
                                            required
                                        >
                                    </div>

                                    <!-- Coordinate 2 -->
                                    <div class="coordinate-row">
                                        <input
                                            type="number"
                                            step="any"
                                            name="coordinates[1][lat]"
                                            placeholder="Latitude"
                                            required
                                        >

                                        <input
                                            type="number"
                                            step="any"
                                            name="coordinates[1][lng]"
                                            placeholder="Longitude"
                                            required
                                        >
                                    </div>

                                    <!-- Coordinate 3 -->
                                    <div class="coordinate-row">
                                        <input
                                            type="number"
                                            step="any"
                                            name="coordinates[2][lat]"
                                            placeholder="Latitude"
                                            required
                                        >

                                        <input
                                            type="number"
                                            step="any"
                                            name="coordinates[2][lng]"
                                            placeholder="Longitude"
                                            required
                                        >
                                    </div>

                                </div>

                                <button
                                    type="button"
                                    id="add-coordinate-btn"
                                    class="download-btn"
                                    style="margin-top:12px;"
                                >
                                    <i class="fas fa-plus"></i>
                                    Add Coordinate
                                </button>
                            </div>
                        </div>
                        <button type="submit" name="submit_application" class="submit-btn">
                            <i class="fas fa-paper-plane"></i> Submit Application
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- PROFILE MODAL -->
<div class="modal" id="profileModal">
    <div class="modal-panel-content">
        <div class="modal-panel-header">
            <h2><i class="fas fa-user-circle"></i> My Profile</h2>
            <button class="close-modal" onclick="closeProfileModal()">&times;</button>
        </div>
        <div class="modal-panel-body">
            <div class="profile-avatar"><?= strtoupper(substr($user['first_name'],0,1).substr($user['last_name'],0,1)) ?></div>
            <div class="info-grid">
                <div class="info-item"><span class="label">Full Name</span><span class="value"><?= htmlspecialchars($fullname) ?></span></div>
                <div class="info-item"><span class="label">User ID</span><span class="value"><?= htmlspecialchars($formattedId) ?></span></div>
                <div class="info-item"><span class="label">Email</span><span class="value"><?= htmlspecialchars($user['email']) ?></span></div>
                <div class="info-item"><span class="label">Phone</span><span class="value"><?= htmlspecialchars($user['phone'] ?: '—') ?></span></div>
                <div class="info-item"><span class="label">Address</span><span class="value"><?= htmlspecialchars($user['address'] ?: '—') ?></span></div>
                <div class="info-item"><span class="label">Member Since</span><span class="value"><?= $joinDate ?></span></div>
            </div>
        </div>
    </div>
</div>

<!-- NOTIFICATIONS MODAL -->
<div class="modal" id="notificationsModal">
    <div class="modal-panel-content">
        <div class="modal-panel-header">
            <h2><i class="fas fa-bell"></i> Notifications</h2>
            <button class="close-modal" onclick="closeNotificationsModal()">&times;</button>
        </div>
        <div class="modal-panel-body">
            <?php if ($notifications && $notifications->num_rows > 0): ?>
                <?php while ($notif = $notifications->fetch_assoc()): ?>
                    <?php $link = !empty($notif['file_path']) ? $notif['file_path'] : 'my_applications.php'; ?>
                    <div class="notification-item" onclick="window.location.href='<?= htmlspecialchars($link) ?>'">
                        <p><strong><?= htmlspecialchars($notif['title']) ?></strong><br><?= htmlspecialchars($notif['message']) ?></p>
                        <div class="notif-time"><i class="fas fa-clock"></i> <?= date('M d, Y h:i A', strtotime($notif['created_at'])) ?></div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="text-align:center;padding:32px 0;color:var(--muted);"><i class="fas fa-bell-slash" style="font-size:32px;margin-bottom:10px;opacity:0.4;"></i><br>No notifications</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- SETTINGS MODAL -->
<div class="modal" id="settingsModal">
    <div class="modal-panel-content">
        <div class="modal-panel-header">
            <h2><i class="fas fa-cog"></i> Account Settings</h2>
            <button class="close-modal" onclick="closeSettingsModal()">&times;</button>
        </div>
        <div class="modal-panel-body">
            <form class="settings-form" method="POST" action="update_settings.php">
                <label>Current Password</label>
                <input type="password" name="current_password" placeholder="Enter current password">
                <label>New Password</label>
                <input type="password" name="new_password" placeholder="Enter new password">
                <label>Confirm New Password</label>
                <input type="password" name="confirm_password" placeholder="Confirm new password">
                <label>Email Notifications</label>
                <select name="notify_email"><option value="yes">Enable</option><option value="no">Disable</option></select>
                <button type="submit" class="save-btn"><i class="fas fa-save"></i> Save Changes</button>
            </form>
            <p class="settings-note">* Other profile details (name, address, contact) can only be updated by contacting the admin.</p>
        </div>
    </div>
</div>

<script>
    // DateTime
    function updateDateTime() {
        var now = new Date();
        document.getElementById('currentDate').textContent = now.toLocaleDateString('en-US',{weekday:'short',year:'numeric',month:'short',day:'2-digit'});
        document.getElementById('currentTime').textContent = now.toLocaleTimeString('en-US',{hour:'2-digit',minute:'2-digit',second:'2-digit'});
    }
    updateDateTime(); setInterval(updateDateTime, 1000);

    // Mobile sidebar
    var menuToggle = document.getElementById('menuToggle');
    var sidebar = document.getElementById('sidebar');
    menuToggle.addEventListener('click', function(){ sidebar.classList.toggle('open'); });
    document.addEventListener('click', function(e){
        if(window.innerWidth<=900 && sidebar.classList.contains('open') && !sidebar.contains(e.target) && !menuToggle.contains(e.target))
            sidebar.classList.remove('open');
    });

    // Logout modal
    var logoutBtn = document.getElementById('logoutBtn'), logoutModal = document.getElementById('logoutModal');
    logoutBtn.addEventListener('click', function(){ logoutModal.style.display='flex'; });
    document.getElementById('confirmLogout').addEventListener('click', function(){ window.location.href='logout.php'; });
    document.getElementById('cancelLogout').addEventListener('click', function(){ logoutModal.style.display='none'; });

    // Profile modal
    function openProfileModal(){ document.getElementById('profileModal').style.display='flex'; }
    function closeProfileModal(){ document.getElementById('profileModal').style.display='none'; }

    // Notifications modal
    var notifBtn = document.getElementById('notificationBtn');
    function closeNotificationsModal(){ document.getElementById('notificationsModal').style.display='none'; }
    notifBtn.addEventListener('click', function(){
        document.getElementById('notificationsModal').style.display='flex';
        fetch('mark_notifications_read.php',{method:'POST'});
    });

    // Settings modal
    var settingsBtn = document.getElementById('settingsBtn');
    function closeSettingsModal(){ document.getElementById('settingsModal').style.display='none'; }
    settingsBtn.addEventListener('click', function(){ document.getElementById('settingsModal').style.display='flex'; });

    // Click outside to close modals
    window.addEventListener('click', function(e){
        var modals = ['logoutModal','profileModal','notificationsModal','settingsModal'];
        modals.forEach(function(id){
            var m = document.getElementById(id);
            if(e.target === m) m.style.display='none';
        });
    });
let coordinateIndex = 3;

const coordinatesContainer = document.getElementById('coordinates-container');
const addCoordinateBtn = document.getElementById('add-coordinate-btn');

addCoordinateBtn.addEventListener('click', () => {

    const row = document.createElement('div');
    row.className = 'coordinate-row';

    row.innerHTML = `
        <input
            type="number"
            step="any"
            name="coordinates[${coordinateIndex}][lat]"
            placeholder="Latitude"
            required
        >

        <input
            type="number"
            step="any"
            name="coordinates[${coordinateIndex}][lng]"
            placeholder="Longitude"
            required
        >
    `;

    coordinatesContainer.appendChild(row);

    coordinateIndex++;
});
</script>
</body>
</html>