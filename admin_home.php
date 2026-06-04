<?php
session_start();
include 'db.php';

// Ensure inspector_name column exists
$tableCheck = $conn->query("SHOW TABLES LIKE 'application_assessment'");
if ($tableCheck && $tableCheck->num_rows > 0) {
    $colCheck = $conn->query("SHOW COLUMNS FROM application_assessment LIKE 'inspector_name'");
    if (!$colCheck || $colCheck->num_rows == 0) {
        $conn->query("ALTER TABLE application_assessment ADD COLUMN inspector_name VARCHAR(255) AFTER engineer_name");
    }
}

// Protect page
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Only admin
if (strtolower(trim($_SESSION['role'])) !== 'admin') {
    header("Location: user_home.php");
    exit();
}

// Get statistics
$totalUsers = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'user'")->fetch_assoc()['count'];
$pendingPermits = $conn->query("SELECT COUNT(*) as count FROM applications WHERE status = 'pending'")->fetch_assoc()['count'];

// Get applications with location data for map
$mapApps = $conn->query("
    SELECT a.id, a.reference_number, a.building_type, a.project_location, a.status, a.submitted_at,
           a.latitude, a.longitude, a.barangay_name, a.lot_area_sqm, a.location_capture_mode,
           u.first_name, u.last_name
    FROM applications a
    JOIN users u ON a.user_id = u.id
    ORDER BY a.submitted_at DESC
    LIMIT 100
");

$mobileMapMarkers = [];
if ($mapApps) {
    while ($row = $mapApps->fetch_assoc()) {
        if ($row['latitude'] === null || $row['longitude'] === null) {
            continue;
        }
        $mobileMapMarkers[] = $row;
    }
    $mapApps->data_seek(0);
}

// Get infrastructure polygons for map with full application and user data (including approved)
// Get infrastructure polygons for map
$infraPolys = $conn->query("
    SELECT
        ip.id,
        ip.name,
        ip.infrastructure_type,
        ip.coordinates,
        ip.area_sqm,
        ip.barangay,
        ip.street,
        ip.city_municipality,
        ip.application_id,
        ip.created_at,

        -- Application data (from approved_applications since original is deleted)
        aa.reference_number,
        aa.building_type,
        aa.project_name,
        aa.project_location,
        aa.estimated_cost,
        aa.owner_name,
        aa.num_floors,
        aa.permit_number,
        aa.assessment_fee,
        aa.approved_date,
        aa.engineer_name,
        aa.additional_remarks,
        aa.folder_id,

        -- User data via approved_applications
        u.first_name,
        u.middle_name,
        u.last_name,
        u.email,
        u.phone,
        u.address,

        -- Inspector
        ass.inspector_name

    FROM infrastructure_polygons ip
    LEFT JOIN approved_applications aa 
        ON ip.application_id = aa.application_id
    LEFT JOIN users u 
        ON aa.user_id = u.id
    LEFT JOIN application_assessment ass 
        ON ip.application_id = ass.application_id
    ORDER BY ip.created_at DESC
");

$infraPolygonsData = [];
while ($row = $infraPolys->fetch_assoc()) {
    $infraPolygonsData[] = $row;
}

// Get applications for filter dropdown
$applicationsList = $conn->query("
    SELECT a.id, a.reference_number, a.building_type, a.project_name, a.status,
           u.first_name, u.last_name
    FROM applications a
    JOIN users u ON a.user_id = u.id
    ORDER BY a.submitted_at DESC
    LIMIT 50
");

// Get admin full name
$admin_stmt = $conn->prepare("SELECT first_name, middle_name, last_name FROM users WHERE id = ?");
$admin_stmt->bind_param("i", $_SESSION['user_id']);
$admin_stmt->execute();
$admin_result = $admin_stmt->get_result();
$admin_data = $admin_result->fetch_assoc();
$admin_name = $admin_data['first_name'] . ' ' . ($admin_data['middle_name'] ? $admin_data['middle_name'] . ' ' : '') . $admin_data['last_name'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>MEO GeoSys — Admin Dashboard</title>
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

        /* ═══════════════════════════════════════
           SIDEBAR
        ═══════════════════════════════════════ */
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

        .sidebar-logo-img img { width: 100%; height: 100%; object-fit: cover; }

        .sidebar-brand { text-align: center; }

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
            font-size: 13px; font-weight: 500; 
            transition: all 0.2s; 
            border-left: 3px solid transparent;
            background: transparent;
        }

        .nav-item i { width: 20px; font-size: 1rem; text-align: center; color: var(--forest-mid); }

        .nav-item:hover { background: var(--forest-pale); color: var(--forest-deep); border-left-color: var(--forest); }

        .nav-item.active { 
            background: linear-gradient(135deg, var(--forest-pale), rgba(212,160,23,0.08)); 
            color: var(--forest-deep); 
            border-left-color: var(--gold);
            font-weight: 600;
        }

        .dropdown-btn { 
            background: transparent; border: none; width: 100%; cursor: pointer; 
            color: var(--muted); transition: all 0.2s;
            display: flex; align-items: center; gap: 12px;
            padding: 11px 14px; border-radius: var(--radius-md);
            font-size: 13px; font-weight: 500; font-family: var(--font-body);
        }

        .dropdown-btn:hover { background: var(--forest-pale); color: var(--forest-deep); }

        .dropdown-btn.active { 
            background: linear-gradient(135deg, var(--forest-pale), rgba(212,160,23,0.08)); 
            color: var(--forest-deep);
            border-left: 3px solid var(--gold);
        }

        .dropdown-btn i.fa-chevron-down {
            margin-left: auto; font-size: 10px; color: var(--muted); transition: transform 0.2s;
        }

        .dropdown-btn.active i.fa-chevron-down { transform: rotate(180deg); color: var(--forest); }

        .dropdown-container { 
            display: none; margin-left: 32px; margin-top: 4px; 
            flex-direction: column; gap: 4px; 
        }

        .dropdown-container a { 
            padding: 8px 14px; font-size: 12px; color: var(--muted); 
            text-decoration: none; border-radius: var(--radius-sm); 
            transition: 0.2s; display: flex; align-items: center; gap: 10px;
        }

        .dropdown-container a:hover { background: rgba(212,160,23,0.1); color: var(--forest-deep); }
        .dropdown-container a.active { background: var(--gold-pale); color: var(--forest-deep); border-left: 2px solid var(--gold); }

        .sidebar-status { 
            border-top: 2px solid var(--border-gold); 
            padding: 24px 20px 28px; 
            flex-shrink: 0;
            background: linear-gradient(180deg, rgba(26,92,46,0.04) 0%, rgba(212,160,23,0.06) 100%);
            position: relative; overflow: hidden;
        }

        .sidebar-status::before {
            content: '';
            position: absolute; top: 0; left: 50%; transform: translateX(-50%);
            width: 60px; height: 2px;
            background: linear-gradient(90deg, transparent, var(--gold), transparent);
        }

        .sidebar-status::after {
            content: '✦'; position: absolute; top: 8px; right: 12px;
            font-size: 10px; color: var(--gold); opacity: 0.4;
        }

        .status-title { 
            font-size: 9px; font-family: var(--font-mono); color: var(--muted); 
            text-align: center; text-transform: uppercase; letter-spacing: 0.15em; 
            margin-bottom: 18px; position: relative; display: inline-block; width: 100%;
        }

        .status-title::before,.status-title::after {
            content: ''; position: absolute; top: 50%; width: 35px; height: 1px;
            background: linear-gradient(90deg, transparent, var(--border-gold));
        }
        .status-title::before { left: calc(50% - 50px); }
        .status-title::after { right: calc(50% - 50px); background: linear-gradient(90deg, var(--border-gold), transparent); }

        .status-rows { display: flex; flex-direction: column; gap: 10px; margin-bottom: 18px; position: relative; z-index: 1; }

        .status-row { 
            display: flex; align-items: center; gap: 10px; justify-content: center;
            padding: 6px 12px; background: rgba(255,255,255,0.4);
            border-radius: 20px; border: 1px solid var(--border); transition: all 0.2s;
        }

        .status-row:hover { background: rgba(255,255,255,0.7); border-color: var(--border-gold); transform: translateX(2px); }

        .sb-dot { 
            width: 7px; height: 7px; border-radius: 50%; flex-shrink: 0; 
            animation: sb-blink 2s ease-in-out infinite;
            box-shadow: 0 0 8px currentColor;
        }

        .sb-dot.green { background: var(--forest-light); color: var(--forest-light); animation-delay: 0s; }
        .sb-dot.gold  { background: var(--gold);         color: var(--gold);         animation-delay: 0.7s; }
        .sb-dot.crimson { background: var(--crimson);    color: var(--crimson);      animation-delay: 1.3s; }

        .status-row span { font-size: 10px; font-family: var(--font-mono); color: var(--muted); letter-spacing: 0.06em; font-weight: 500; }

        .status-divider { display: flex; align-items: center; justify-content: center; margin: 16px 0; gap: 8px; opacity: 0.4; }
        .status-divider::before,.status-divider::after { content: ''; width: 30px; height: 1px; background: linear-gradient(90deg, transparent, var(--border-gold)); }
        .status-divider-icon { font-size: 8px; color: var(--gold); }

        .ver-tag { 
            font-size: 9px; font-family: var(--font-mono); color: var(--muted-light); 
            text-align: center; letter-spacing: 0.08em; padding: 8px;
            background: rgba(26,92,46,0.06); border-radius: 6px;
            border: 1px dashed var(--border); position: relative;
        }

        .ver-tag::before {
            content: '◆'; position: absolute; left: 50%; top: -5px; transform: translateX(-50%);
            font-size: 6px; color: var(--gold); background: var(--sidebar-bg); padding: 0 4px;
        }

        @keyframes sb-blink { 0%,100% { opacity: 1; transform: scale(1); } 50% { opacity: 0.5; transform: scale(0.85); } }

        /* ═══════════════════════════════════════
           MAIN CONTENT
        ═══════════════════════════════════════ */
        .main-content { 
            flex: 1; margin-left: var(--sidebar-width); 
            transition: margin-left 0.3s;
            background: rgba(250,246,238,0.4);
        }

        .topbar { 
            display: flex; justify-content: space-between; align-items: center; 
            padding: 14px 28px; 
            background: rgba(250,246,238,0.85); backdrop-filter: blur(16px); 
            border-bottom: 1px solid var(--border-gold); 
            position: sticky; top: 0; z-index: 99;
        }

        .menu-toggle { 
            display: none; background: var(--card-bg); border: 1px solid var(--border); 
            border-radius: 50%; width: 38px; height: 38px; color: var(--forest); 
            font-size: 1rem; cursor: pointer; transition: 0.2s;
            align-items: center; justify-content: center;
        }

        .menu-toggle:hover { background: var(--forest-pale); }

        .user-area { display: flex; align-items: center; gap: 16px; }

        .admin-badge { 
            background: var(--gold-pale); padding: 5px 12px; border-radius: 20px; 
            font-size: 10px; font-family: var(--font-mono); border: 1px solid var(--border-gold);
            color: var(--forest-deep); letter-spacing: 0.06em;
        }

        .datetime-display { 
            display: flex; flex-direction: column; 
            font-family: var(--font-mono); font-size: 11px; color: var(--muted); text-align: right;
        }

        .datetime-display #currentDate { color: var(--forest-deep); font-weight: 600; letter-spacing: 0.04em; }
        .datetime-display #currentTime { color: var(--gold); font-size: 13px; font-weight: 600; }

        .icon-topbar-btn {
            width: 36px; height: 36px;
            background: var(--card-bg);
            border: 1px solid var(--border-gold);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            color: var(--forest-mid);
            font-size: 14px;
            cursor: pointer;
            transition: all 0.2s;
            position: relative;
        }

        .icon-topbar-btn:hover {
            background: var(--forest-pale);
            border-color: var(--forest);
            color: var(--forest-deep);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(26,92,46,0.12);
        }

        .notif-badge {
            position: absolute; top: -4px; right: -4px;
            width: 16px; height: 16px; border-radius: 50%;
            background: var(--crimson);
            color: white; font-size: 8px; font-weight: 700;
            font-family: var(--font-mono);
            display: flex; align-items: center; justify-content: center;
            border: 2px solid var(--ivory);
            animation: badgePulse 2.5s ease-in-out infinite;
        }

        @keyframes badgePulse {
            0%,100% { box-shadow: 0 0 0 0 rgba(155,28,28,0.4); }
            50% { box-shadow: 0 0 0 4px rgba(155,28,28,0); }
        }

        .logout-btn { 
            background: linear-gradient(135deg, var(--crimson), var(--crimson-mid)); 
            border: none; padding: 7px 18px; border-radius: var(--radius-md); 
            color: white; font-weight: 500; cursor: pointer; transition: 0.2s; 
            font-size: 12px; font-family: var(--font-body); letter-spacing: 0.04em;
        }

        .logout-btn:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(155,28,28,0.3); }

        /* ═══════════════════════════════════════
           LOGOUT MODAL
        ═══════════════════════════════════════ */
        .modal { 
            display: none; position: fixed; top: 0; left: 0; 
            width: 100%; height: 100%; 
            background: rgba(26,18,8,0.6); backdrop-filter: blur(8px); 
            z-index: 1000; align-items: center; justify-content: center; 
        }

        .modal-content { 
            background: var(--ivory); border: 2px solid var(--border-gold); 
            border-radius: var(--radius-xl); max-width: 380px; width: 90%; 
            padding: 28px; text-align: center; backdrop-filter: blur(16px); 
            animation: slideDown 0.2s ease;
            box-shadow: 0 20px 60px rgba(26,92,46,0.2);
        }

        @keyframes slideDown { from { transform: translateY(-30px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }

        .modal-content i { font-size: 42px; color: var(--crimson); margin-bottom: 14px; }

        .modal-content h3 { 
            font-family: var(--font-display); font-size: 22px; margin-bottom: 10px; 
            color: var(--forest-deep); font-weight: 700;
        }

        .modal-content p { color: var(--muted); margin-bottom: 22px; font-size: 13px; line-height: 1.6; }

        .modal-buttons { display: flex; gap: 10px; justify-content: center; }

        .modal-btn { 
            padding: 8px 22px; border-radius: var(--radius-md); font-weight: 500; 
            cursor: pointer; border: none; transition: 0.2s;
            font-family: var(--font-body); font-size: 12px;
        }

        .modal-btn-confirm { background: linear-gradient(135deg, var(--crimson), var(--crimson-mid)); color: white; }
        .modal-btn-confirm:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(155,28,28,0.3); }
        .modal-btn-cancel { background: var(--card-bg); border: 1px solid var(--border); color: var(--forest-deep); }
        .modal-btn-cancel:hover { background: var(--forest-pale); }

        /* ═══════════════════════════════════════
           MESSAGE MODAL — REDESIGNED
        ═══════════════════════════════════════ */
        .msg-modal-overlay {
            display: none;
            position: fixed; inset: 0; z-index: 1000;
            background: rgba(26,18,8,0.55);
            backdrop-filter: blur(10px);
            align-items: center; justify-content: flex-end;
            padding: 20px;
            animation: overlayIn 0.25s ease;
        }

        .msg-modal-overlay.open { display: flex; }

        @keyframes overlayIn { from { opacity: 0; } to { opacity: 1; } }

        .msg-modal-panel {
            width: 100%;
            max-width: 560px;
            height: calc(100vh - 40px);
            max-height: 780px;
            background: var(--ivory);
            border: 1px solid var(--border-gold);
            border-radius: var(--radius-xl);
            display: flex; flex-direction: column;
            overflow: hidden;
            box-shadow: 0 24px 80px rgba(26,92,46,0.22), 0 4px 20px rgba(212,160,23,0.12);
            animation: panelSlideIn 0.3s cubic-bezier(0.2,0.9,0.4,1.1);
        }

        @keyframes panelSlideIn {
            from { transform: translateX(40px) scale(0.97); opacity: 0; }
            to   { transform: translateX(0) scale(1);       opacity: 1; }
        }

        /* Panel Header */
        .msg-panel-header {
            padding: 18px 22px 16px;
            background: linear-gradient(135deg, rgba(212,160,23,0.1) 0%, rgba(26,92,46,0.06) 100%);
            border-bottom: 1px solid var(--border-gold);
            display: flex; align-items: center; gap: 14px;
            flex-shrink: 0;
            position: relative;
        }

        .msg-panel-header::after {
            content: '';
            position: absolute; bottom: 0; left: 22px; right: 22px; height: 1px;
            background: linear-gradient(90deg, transparent, var(--border-gold), transparent);
        }

        .msg-panel-icon {
            width: 42px; height: 42px; border-radius: var(--radius-md);
            background: linear-gradient(135deg, var(--forest), var(--forest-mid));
            display: flex; align-items: center; justify-content: center;
            color: white; font-size: 16px; flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(26,92,46,0.25);
        }

        .msg-panel-titles { flex: 1; min-width: 0; }

        .msg-panel-titles h2 {
            font-family: var(--font-display);
            font-size: 20px; font-weight: 700;
            color: var(--forest-deep); letter-spacing: -0.01em;
            line-height: 1.2;
        }

        .msg-panel-titles p {
            font-size: 10px; font-family: var(--font-mono);
            color: var(--muted); letter-spacing: 0.06em;
            text-transform: uppercase; margin-top: 2px;
        }

        .msg-close-btn {
            width: 32px; height: 32px; border-radius: 50%;
            background: rgba(155,28,28,0.1);
            border: 1px solid rgba(155,28,28,0.25);
            color: var(--crimson); font-size: 14px;
            display: flex; align-items: center; justify-content: center;
            cursor: pointer; transition: all 0.2s; flex-shrink: 0;
        }

        .msg-close-btn:hover { background: rgba(155,28,28,0.2); border-color: var(--crimson); transform: rotate(90deg); }

        /* User tabs strip */
        .msg-tabs-strip {
            display: flex; gap: 0;
            border-bottom: 1px solid var(--border-gold);
            overflow-x: auto; flex-shrink: 0;
            background: rgba(26,92,46,0.03);
            scrollbar-width: thin;
            scrollbar-color: var(--forest) var(--ivory-warm);
        }

        .msg-tabs-strip::-webkit-scrollbar { height: 3px; }
        .msg-tabs-strip::-webkit-scrollbar-thumb { background: var(--forest); border-radius: 2px; }

        .msg-tab-user {
            display: flex; align-items: center; gap: 8px;
            padding: 10px 14px;
            cursor: pointer;
            border-right: 1px solid var(--border-gold);
            border-bottom: 2px solid transparent;
            transition: all 0.18s;
            white-space: nowrap;
            min-width: 110px;
            font-size: 11px;
            font-family: var(--font-body);
            color: var(--muted);
            background: transparent;
            border-top: none; border-left: none;
            position: relative;
        }

        .msg-tab-user:hover {
            background: var(--forest-pale);
            color: var(--forest-deep);
        }

        .msg-tab-user.active {
            background: linear-gradient(180deg, rgba(212,160,23,0.1) 0%, rgba(26,92,46,0.06) 100%);
            color: var(--forest-deep);
            border-bottom-color: var(--gold);
            font-weight: 600;
        }

        .msg-tab-avatar {
            width: 26px; height: 26px; border-radius: 50%;
            background: linear-gradient(135deg, var(--forest), var(--forest-mid));
            display: flex; align-items: center; justify-content: center;
            font-size: 9px; font-weight: 700; color: white;
            flex-shrink: 0; font-family: var(--font-body);
            border: 1.5px solid rgba(26,92,46,0.3);
        }

        .msg-tab-user.active .msg-tab-avatar {
            border-color: var(--gold);
            box-shadow: 0 0 0 2px var(--gold-pale);
        }

        .msg-tab-name {
            font-size: 11px; max-width: 90px;
            overflow: hidden; text-overflow: ellipsis;
        }

        .msg-tab-unread {
            width: 14px; height: 14px; border-radius: 50%;
            background: var(--crimson); color: white;
            font-size: 7px; font-weight: 700;
            display: flex; align-items: center; justify-content: center;
            font-family: var(--font-mono);
            margin-left: auto;
        }

        .msg-tab-empty {
            padding: 12px 16px;
            font-size: 11px; font-family: var(--font-mono);
            color: var(--muted); letter-spacing: 0.04em;
        }

        /* Chat area */
        .msg-chat-area {
            flex: 1; overflow-y: auto; overflow-x: hidden;
            padding: 16px;
            display: flex; flex-direction: column; gap: 10px;
            background: transparent;
            scrollbar-width: thin;
            scrollbar-color: var(--forest) var(--ivory-warm);
        }

        .msg-chat-area::-webkit-scrollbar { width: 4px; }
        .msg-chat-area::-webkit-scrollbar-thumb { background: var(--forest); border-radius: 2px; }

        /* Chat date divider */
        .msg-date-divider {
            display: flex; align-items: center; gap: 10px;
            margin: 8px 0 4px;
        }

        .msg-date-divider::before,.msg-date-divider::after {
            content: ''; flex: 1; height: 1px;
            background: var(--border-gold);
        }

        .msg-date-divider span {
            font-size: 9px; font-family: var(--font-mono);
            color: var(--muted); letter-spacing: 0.08em;
            text-transform: uppercase;
            padding: 2px 8px;
            background: var(--gold-pale);
            border: 1px solid var(--border-gold);
            border-radius: 20px;
        }

        /* Bubble row */
        .msg-bubble-row {
            display: flex; gap: 8px; align-items: flex-end;
        }

        .msg-bubble-row.from-user { justify-content: flex-start; }
        .msg-bubble-row.from-admin { justify-content: flex-end; }

        .msg-bubble-avatar {
            width: 28px; height: 28px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 9px; font-weight: 700; color: white;
            flex-shrink: 0; font-family: var(--font-body);
        }

        .msg-bubble-row.from-user .msg-bubble-avatar {
            background: linear-gradient(135deg, #4a7c59, #2d6a4f);
            border: 1.5px solid rgba(26,92,46,0.3);
        }

        .msg-bubble-row.from-admin .msg-bubble-avatar {
            background: linear-gradient(135deg, var(--gold), #b8860b);
            border: 1.5px solid var(--border-gold);
            order: 2;
        }

        .msg-bubble-content { max-width: 78%; display: flex; flex-direction: column; gap: 3px; }

        .msg-bubble-row.from-admin .msg-bubble-content { align-items: flex-end; }

        .msg-bubble-sender {
            font-size: 9px; font-family: var(--font-mono);
            color: var(--muted); letter-spacing: 0.04em;
            padding: 0 4px;
        }

        .msg-bubble {
            padding: 9px 13px;
            border-radius: 14px;
            font-size: 12.5px;
            line-height: 1.55;
            word-break: break-word;
            position: relative;
        }

        .msg-bubble-row.from-user .msg-bubble {
            background: rgba(255,255,255,0.75);
            border: 1px solid var(--border-gold);
            color: var(--ink);
            border-bottom-left-radius: 4px;
            box-shadow: 0 2px 8px rgba(26,92,46,0.07);
        }

        .msg-bubble-row.from-admin .msg-bubble {
            background: linear-gradient(135deg, var(--forest), var(--forest-mid));
            color: rgba(255,255,255,0.95);
            border-bottom-right-radius: 4px;
            box-shadow: 0 2px 10px rgba(26,92,46,0.2);
        }

        .msg-bubble-time {
            font-size: 9px; font-family: var(--font-mono);
            color: var(--muted-light); letter-spacing: 0.04em;
            padding: 0 4px;
        }

        /* Empty state */
        .msg-empty-state {
            flex: 1; display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            gap: 12px; padding: 40px;
            text-align: center;
        }

        .msg-empty-icon {
            width: 56px; height: 56px; border-radius: var(--radius-lg);
            background: var(--forest-pale);
            border: 1px solid var(--border);
            display: flex; align-items: center; justify-content: center;
            font-size: 22px; color: var(--forest-mid);
        }

        .msg-empty-state h4 {
            font-family: var(--font-display);
            font-size: 17px; font-weight: 700;
            color: var(--forest-deep);
        }

        .msg-empty-state p {
            font-size: 12px; color: var(--muted); line-height: 1.6;
        }

        /* No conversation selected */
        .msg-select-prompt {
            flex: 1; display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            gap: 14px; padding: 40px; text-align: center;
        }

        .msg-select-prompt-icon {
            width: 60px; height: 60px; border-radius: 50%;
            background: linear-gradient(135deg, var(--forest-pale), var(--gold-pale));
            border: 2px solid var(--border-gold);
            display: flex; align-items: center; justify-content: center;
            font-size: 24px; color: var(--forest-mid);
        }

        .msg-select-prompt h4 {
            font-family: var(--font-display);
            font-size: 18px; font-weight: 700; color: var(--forest-deep);
        }

        .msg-select-prompt p { font-size: 12px; color: var(--muted); line-height: 1.6; }

        /* Reply bar */
        .msg-reply-bar {
            padding: 14px 16px;
            border-top: 1px solid var(--border-gold);
            background: linear-gradient(0deg, rgba(212,160,23,0.05) 0%, transparent 100%);
            flex-shrink: 0;
        }

        .msg-reply-to-tag {
            display: flex; align-items: center; gap: 6px;
            margin-bottom: 8px;
            font-size: 10px; font-family: var(--font-mono);
            color: var(--muted); letter-spacing: 0.04em;
        }

        .msg-reply-to-tag .tag-name {
            color: var(--forest-deep); font-weight: 600;
            background: var(--forest-pale);
            border: 1px solid var(--border);
            padding: 2px 8px; border-radius: 20px;
        }

        .msg-reply-row {
            display: flex; gap: 8px; align-items: center;
        }

        .msg-reply-input {
            flex: 1; padding: 10px 15px;
            background: rgba(255,255,255,0.65);
            border: 1px solid var(--border-gold);
            border-radius: var(--radius-lg);
            font-size: 13px; font-family: var(--font-body);
            color: var(--ink); outline: none;
            transition: all 0.2s;
        }

        .msg-reply-input:focus {
            background: rgba(255,255,255,0.9);
            border-color: var(--forest);
            box-shadow: 0 0 0 3px var(--forest-pale);
        }

        .msg-reply-input::placeholder { color: var(--muted-light); }

        .msg-send-btn {
            width: 40px; height: 40px; border-radius: 50%;
            background: linear-gradient(135deg, var(--forest), var(--forest-mid));
            border: none; color: white; font-size: 14px;
            display: flex; align-items: center; justify-content: center;
            cursor: pointer; transition: all 0.2s; flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(26,92,46,0.25);
        }

        .msg-send-btn:hover {
            transform: scale(1.08) translateY(-1px);
            box-shadow: 0 6px 16px rgba(26,92,46,0.35);
        }

        .msg-send-btn:active { transform: scale(0.96); }

        .msg-send-btn:disabled {
            background: var(--border);
            box-shadow: none; cursor: not-allowed; transform: none;
        }

        /* Loading spinner */
        .msg-loading {
            display: flex; align-items: center; justify-content: center;
            gap: 8px; padding: 24px;
            color: var(--muted); font-size: 12px;
            font-family: var(--font-mono);
        }

        .msg-spinner {
            width: 16px; height: 16px; border-radius: 50%;
            border: 2px solid var(--border-gold);
            border-top-color: var(--forest);
            animation: spin 0.7s linear infinite;
        }

        @keyframes spin { to { transform: rotate(360deg); } }

        /* ═══════════════════════════════════════
           CARDS & CONTAINERS
        ═══════════════════════════════════════ */
        .container { padding: 28px; max-width: 1400px; }

        .card { 
            background: var(--card-bg); border: 1px solid var(--border-gold); 
            border-radius: var(--radius-xl); padding: 24px; 
            margin-bottom: 24px; transition: all 0.25s; backdrop-filter: blur(4px);
        }

        .card:hover { 
            border-color: var(--border-strong); background: var(--card-hover); 
            transform: translateY(-2px); box-shadow: 0 8px 24px rgba(26,92,46,0.08);
        }

        .welcome-overview-card { 
            background: var(--card-bg); border: 1px solid var(--border-gold); 
            border-radius: var(--radius-xl); padding: 0; 
            margin-bottom: 24px; backdrop-filter: blur(4px); transition: all 0.25s; overflow: hidden;
        }

        .welcome-overview-card:hover { 
            border-color: var(--border-strong); background: var(--card-hover); 
            transform: translateY(-2px); box-shadow: 0 8px 24px rgba(26,92,46,0.08);
        }

        .woc-inner { display: grid; grid-template-columns: 1fr auto; gap: 0; align-items: stretch; }

        .woc-greet { 
            padding: 24px 28px 24px 24px; border-right: 1px solid var(--border-gold); 
            display: flex; flex-direction: column; justify-content: center; gap: 10px; 
        }

        .woc-greet-top { display: flex; align-items: center; gap: 14px; }

        .admin-avatar { 
            width: 48px; height: 48px; border-radius: 50%; 
            background: linear-gradient(135deg, var(--forest), var(--forest-mid)); 
            display: flex; align-items: center; justify-content: center; 
            font-size: 18px; font-weight: 700; color: white; flex-shrink: 0; 
            box-shadow: 0 0 0 3px var(--gold-pale), 0 4px 12px rgba(26,92,46,0.2);
            font-family: var(--font-display);
        }

        .woc-greet-text h2 { 
            font-family: var(--font-display); font-size: 22px; font-weight: 700; 
            letter-spacing: -0.02em; line-height: 1.2; color: var(--forest-deep);
        }

        .woc-greet-text .role-badge { 
            display: inline-flex; align-items: center; gap: 5px; 
            background: var(--gold-pale); border: 1px solid var(--border-gold); 
            padding: 3px 10px; border-radius: 20px; 
            font-size: 9px; font-family: var(--font-mono); color: var(--forest-deep); 
            margin-top: 4px; letter-spacing: 0.06em; text-transform: uppercase;
        }

        .woc-greet-sub { color: var(--muted); font-size: 13px; line-height: 1.6; max-width: 420px; }

        .woc-stats { display: flex; flex-direction: column; min-width: 240px; }

        .woc-stat-item { 
            flex: 1; padding: 18px 24px; display: flex; align-items: center; gap: 14px; 
            border-bottom: 1px solid var(--border-gold); transition: background 0.2s; 
        }

        .woc-stat-item:last-child { border-bottom: none; }
        .woc-stat-item:hover { background: rgba(212,160,23,0.06); }

        .woc-stat-icon { 
            width: 38px; height: 38px; border-radius: var(--radius-md); 
            display: flex; align-items: center; justify-content: center; 
            font-size: 15px; flex-shrink: 0; 
        }

        .woc-stat-icon.pending { background: rgba(245,158,11,0.15); color: var(--gold); border: 1px solid rgba(212,160,23,0.3); }
        .woc-stat-icon.users   { background: rgba(26,92,46,0.12);   color: var(--forest); border: 1px solid rgba(26,92,46,0.25); }
        .woc-stat-icon.projects{ background: rgba(155,28,28,0.12);  color: var(--crimson); border: 1px solid rgba(155,28,28,0.25); }

        .woc-stat-number { font-family: var(--font-display); font-size: 24px; font-weight: 700; color: var(--forest-deep); line-height: 1; }
        .woc-stat-label  { font-size: 10px; color: var(--muted); margin-top: 2px; font-family: var(--font-mono); letter-spacing: 0.06em; text-transform: uppercase; }

        /* ═══════════════════════════════════════
           MAP
        ═══════════════════════════════════════ */
        .map-card { 
            background: var(--card-bg); border: 1px solid var(--border-gold); 
            border-radius: var(--radius-xl); overflow: hidden; 
            margin-bottom: 24px; transition: all 0.25s; backdrop-filter: blur(4px);
        }

        .map-card:hover { border-color: var(--border-strong); background: var(--card-hover); box-shadow: 0 8px 24px rgba(26,92,46,0.08); }

        .map-card.is-fullscreen {
            width: 100vw;
            height: 100vh;
            margin: 0;
            border-radius: 0;
            border: none;
            box-shadow: none;
            background: var(--ivory);
            display: grid;
            grid-template-rows: auto auto 1fr;
        }

        .map-card.is-fullscreen:hover {
            transform: none;
            box-shadow: none;
            background: var(--ivory);
        }

        .map-card-header { 
            padding: 20px 24px 16px; display: flex; align-items: center; justify-content: space-between; 
            flex-wrap: wrap; gap: 14px; border-bottom: 1px solid var(--border-gold);
            background: linear-gradient(135deg, rgba(212,160,23,0.06) 0%, transparent 100%);
        }

        .map-card-title { display: flex; align-items: center; gap: 10px; }

        .map-card-title-icon { 
            width: 34px; height: 34px; border-radius: var(--radius-md); 
            background: var(--forest-pale); border: 1px solid var(--border); 
            display: flex; align-items: center; justify-content: center; color: var(--forest); font-size: 14px;
        }

        .map-card-title h3 { font-family: var(--font-display); font-size: 18px; font-weight: 700; letter-spacing: -0.01em; color: var(--forest-deep); }
        .map-card-title p  { font-size: 11px; color: var(--muted); margin-top: 2px; font-family: var(--font-mono); }

        .filter-row { 
            padding: 14px 24px; display: flex; flex-wrap: wrap; gap: 12px; 
            border-bottom: 1px solid var(--border-gold); background: rgba(26,92,46,0.03); 
            align-items: center;
            justify-content: space-between;
        }

        .map-search-group {
            display: flex; align-items: center; gap: 8px;
            min-width: min(100%, 340px);
            flex: 1 1 280px;
        }

        .map-search-input-wrap {
            position: relative;
            flex: 1;
            min-width: 0;
        }

        .map-search-input-wrap i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 11px;
            color: var(--muted);
            pointer-events: none;
        }

        .map-search-input {
            width: 100%;
            height: 38px;
            padding: 0 14px 0 36px;
            border-radius: 999px;
            border: 1px solid var(--border);
            background: rgba(255,255,255,0.78);
            color: var(--ink);
            font-size: 12px;
            font-family: var(--font-body);
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
        }

        .map-search-input:focus {
            border-color: var(--forest);
            box-shadow: 0 0 0 3px var(--forest-pale);
            background: rgba(255,255,255,0.94);
        }

        .map-search-input::placeholder { color: var(--muted-light); }

        .map-search-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 38px;
            padding: 0 16px;
            border: 1px solid var(--border);
            border-radius: 999px;
            background: var(--forest);
            color: white;
            font-size: 11px;
            font-weight: 600;
            font-family: var(--font-mono);
            letter-spacing: 0.05em;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s, background 0.2s;
            box-shadow: 0 4px 12px rgba(26,92,46,0.18);
        }

        .map-search-btn:hover {
            background: var(--forest-mid);
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(26,92,46,0.22);
        }

        .map-search-btn:active { transform: translateY(0); }

        .map-layer-toggles {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
            flex: 1 1 420px;
            flex-wrap: wrap;
        }

        .filter-btn { 
            display: inline-flex; align-items: center; gap: 6px; padding: 7px 16px; 
            border-radius: 30px; font-size: 11px; font-weight: 600; border: 1px solid transparent; 
            cursor: pointer; transition: all 0.2s; color: var(--ink); letter-spacing: 0.04em;
            font-family: var(--font-body); background: var(--card-bg); border-color: var(--border);
        }

        .filter-btn i { font-size: 10px; }
        .filter-btn:hover { transform: translateY(-1px); background: var(--forest-pale); border-color: var(--forest); }
        .filter-btn:active { transform: translateY(0); }

        .layer-toggle-btn.active {
            background: var(--forest);
            border-color: var(--forest);
            color: white;
        }

        .layer-toggle-btn.is-off {
            background: rgba(255,255,255,0.55);
            border-color: var(--border);
            color: var(--muted);
            box-shadow: none;
        }

        .filter-btn.btn-all         { background: rgba(100,116,139,0.15); border-color: rgba(100,116,139,0.3); color: var(--ink-soft); }
        .filter-btn.btn-all:hover   { background: rgba(100,116,139,0.25); }
        .filter-btn.btn-all.active  { background: var(--forest); border-color: var(--forest); color: white; }

        .filter-btn.btn-residential         { background: rgba(26,92,46,0.12); border-color: rgba(26,92,46,0.3); color: var(--forest); }
        .filter-btn.btn-residential:hover   { background: rgba(26,92,46,0.2); }
        .filter-btn.btn-residential.active  { background: var(--forest); border-color: var(--forest); color: white; }

        .filter-btn.btn-commercial         { background: rgba(212,160,23,0.15); border-color: rgba(212,160,23,0.35); color: var(--gold); }
        .filter-btn.btn-commercial:hover   { background: rgba(212,160,23,0.25); }
        .filter-btn.btn-commercial.active  { background: var(--gold); border-color: var(--gold); color: white; }

        .filter-btn.btn-industrial         { background: rgba(12, 106, 51, 0.12); border-color: rgba(10, 135, 39, 0.3); color: var(--crimson); }
        .filter-btn.btn-industrial:hover   { background: rgba(28, 155, 100, 0.2); }
        .filter-btn.btn-industrial.active  { background: var(--crimson); border-color: var(--crimson); color: white; }

        

        .filter-btn.btn-hybrid         { background: rgba(236,72,153,0.12); border-color: rgba(236,72,153,0.3); color: #db2777; }
        .filter-btn.btn-hybrid:hover   { background: rgba(236,72,153,0.2); }
        .filter-btn.btn-hybrid.active  { background: #db2777; border-color: #db2777; color: white; }

        .map-content {
            display: grid;
            grid-template-columns: minmax(0, 1.65fr) minmax(300px, 0.8fr);
            gap: 0;
            align-items: stretch;
        }

        .map-card.is-fullscreen .map-content {
            height: 100%;
            grid-template-columns: minmax(0, 1fr) 380px;
        }

        .map-canvas-shell {
            min-width: 0;
            border-right: 1px solid var(--border-gold);
        }

        .map-card.is-fullscreen .map-canvas-shell {
            height: 100%;
            border-right: 1px solid var(--border-gold);
        }

        .map-wrapper { position: relative; background: #f5f5f0; }

        .map-card.is-fullscreen .map-wrapper {
            height: 100%;
            border-right: 1px solid var(--border-gold);
        }

        .map-card.is-fullscreen .map-info-panel {
            height: 100%;
            overflow-y: auto;
        }

        .map-info-panel {
            min-width: 0;
            background: rgba(255,255,255,0.5);
            display: flex;
            flex-direction: column;
        }

        .map-info-panel-head {
            padding: 18px 20px 14px;
            border-bottom: 1px solid var(--border-gold);
            background: linear-gradient(135deg, rgba(212,160,23,0.07) 0%, transparent 100%);
        }

        .map-info-panel-head h4 {
            font-family: var(--font-display);
            font-size: 18px;
            font-weight: 700;
            color: var(--forest-deep);
        }

        .map-info-panel-head p {
            margin-top: 4px;
            font-size: 10px;
            font-family: var(--font-mono);
            color: var(--muted);
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }

        .map-info-panel-body {
            padding: 18px 20px 20px;
            display: flex;
            flex-direction: column;
            gap: 16px;
            min-height: 480px;
        }

        .map-panel-section {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .map-panel-kicker {
            font-size: 10px;
            font-family: var(--font-mono);
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--muted);
        }

        .map-panel-title {
            font-family: var(--font-display);
            font-size: 22px;
            font-weight: 700;
            color: var(--forest-deep);
            line-height: 1.15;
        }

        .map-panel-subtitle {
            font-size: 12px;
            color: var(--muted);
            line-height: 1.55;
        }

        .map-panel-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }

        .map-stat-card {
            background: rgba(255,255,255,0.58);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            padding: 12px;
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 0;
        }

        .map-stat-label {
            font-size: 9px;
            font-family: var(--font-mono);
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--muted);
        }

        .map-stat-value {
            font-size: 13px;
            color: var(--ink-soft);
            line-height: 1.35;
            word-break: break-word;
        }

        .map-feature-list {
            margin: 0;
            padding: 0;
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .map-feature-item {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            padding: 10px 12px;
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            background: rgba(255,255,255,0.52);
            font-size: 12px;
            color: var(--ink-soft);
            line-height: 1.45;
        }

        .map-feature-item i {
            width: 14px;
            margin-top: 2px;
            color: var(--forest-mid);
            text-align: center;
            flex-shrink: 0;
        }

        .map-panel-empty {
            margin: auto 0;
            padding: 18px;
            border: 1px dashed var(--border-gold);
            border-radius: var(--radius-lg);
            background: rgba(212,160,23,0.06);
            text-align: center;
        }

        .map-panel-empty i {
            font-size: 24px;
            color: var(--forest-mid);
            margin-bottom: 10px;
        }

        .map-panel-empty h5 {
            font-family: var(--font-display);
            font-size: 18px;
            color: var(--forest-deep);
        }

        .map-panel-empty p {
            margin-top: 6px;
            font-size: 12px;
            color: var(--muted);
            line-height: 1.55;
        }

        .map-status-bar {
            position: absolute; top: 12px; right: 12px; z-index: 1000;
            display: flex; align-items: center; gap: 7px;
            background: var(--card-bg); border: 1px solid var(--border-gold);
            backdrop-filter: blur(8px); padding: 6px 12px; border-radius: 30px;
            font-size: 11px; font-family: var(--font-mono); color: var(--forest-deep);
            pointer-events: none; letter-spacing: 0.04em;
        }

        ter; transition: all 0.22s; pointer-events: auto;
            box-shadow: 0 4px 12px rgba(26,92,46,0.1); letter-spacing: 0.04em;
        }

        .map-fullscreen-btn:hover { background: var(--forest-pale); border-color: var(--forest); color: var(--forest-deep); transform: translateY(-1px); box-shadow: 0 6px 16px rgba(26,92,46,0.15); }
        .map-fullscreen-btn:active { transform: translateY(0); }
        .map-fullscreen-b.map-status-bar .pulse-dot { width: 6px; height: 6px; border-radius: 50%; background: var(--forest-light); animation: sb-blink 2s ease-in-out infinite; }

.map-fullscreen-btn {
    position: absolute; top: 45px; right: 18px; left: auto;
    z-index: 1000;  display: flex; align-items: center;
    gap: 7px;  background: var(--card-bg);
    border: 1px solid var(--border-gold);  backdrop-filter: blur(10px);  padding: 6px 13px;
    font-size: 10px;  gap: 6px;  border-radius: 24px;
    font-size: 11px;
    font-family: var(--font-mono);
    color: var(--forest-deep);  cursor: pointer;
    transition: all 0.2s ease;
}

.map-fullscreen-btn:hover {
    transform: translateY(-1px);
}

.map-fullscreen-btn i {
    font-size: 11px;
}

.map-fullscreen-btn:hover {
    transform: translateY(-1px);
}

.map-fullscreen-btn i {
    font-size: 11px;
}

        #map { width: 100%; height: 480px; display: block; background: #f5f5f0; }

        .map-card.is-fullscreen #map { height: 100%; min-height: 0; }

        .zoning-toolbar {
            position: absolute;
            top: 58px;
            right: 12px;
            z-index: 1000;
            width: min(250px, calc(100% - 24px));
            display: flex;
            flex-direction: column;
            gap: 10px;
            padding: 12px;
            border-radius: 12px;
            border: 1px solid var(--border-gold);
            background: rgba(250,246,238,0.92);
            backdrop-filter: blur(12px);
            box-shadow: 0 12px 28px rgba(26,92,46,0.12);
        }

        .zoning-toolbar-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .zoning-toolbar-title {
            font-size: 10px;
            font-family: var(--font-mono);
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--forest-deep);
        }

        .zoning-toolbar-status {
            font-size: 9px;
            font-family: var(--font-mono);
            color: var(--muted);
            letter-spacing: 0.06em;
        }

        .zoning-toolbar-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }

        .zoning-tool-btn {
            height: 36px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            border-radius: 10px;
            border: 1px solid var(--border);
            background: rgba(255,255,255,0.9);
            color: var(--ink-soft);
            font-size: 11px;
            font-weight: 600;
            font-family: var(--font-body);
            cursor: pointer;
            transition: transform 0.18s, border-color 0.18s, box-shadow 0.18s, background 0.18s;
        }

        .zoning-tool-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(26,92,46,0.1);
        }

        .zoning-tool-btn:active { transform: translateY(0); }

        .zoning-tool-btn.is-active {
            color: white;
            border-color: transparent;
            box-shadow: 0 8px 18px rgba(26,18,8,0.12);
        }

        .zoning-tool-btn.residential.is-active { background: #2563eb; }
        .zoning-tool-btn.commercial.is-active { background: #ea580c; }
        .zoning-tool-btn.agricultural.is-active { background: #15803d; }

        .zoning-tool-btn.clear-btn {
            background: rgba(155,28,28,0.08);
            border-color: rgba(155,28,28,0.2);
            color: var(--crimson);
        }

        .zoning-tool-btn.finish-btn {
            background: rgba(26,92,46,0.08);
            border-color: rgba(26,92,46,0.18);
            color: var(--forest-deep);
        }

        .zoning-tool-btn:disabled {
            opacity: 0.45;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .zoning-toolbar-hint {
            font-size: 10px;
            line-height: 1.5;
            color: var(--muted);
        }

        .gis-legend {
            position: absolute;
            left: 12px;
            top: 12px;
            z-index: 1000;
            width: min(220px, calc(100% - 24px));
            background: rgba(250,246,238,0.9);
            border: 1px solid var(--border-gold);
            border-radius: var(--radius-md);
            backdrop-filter: blur(10px);
            box-shadow: 0 10px 28px rgba(26,92,46,0.1);
            padding: 12px 12px 10px;
        }

        .gis-legend h5 {
            font-size: 10px;
            font-family: var(--font-mono);
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--forest-deep);
            margin-bottom: 10px;
        }

        .gis-legend-list {
            margin: 0;
            padding: 0;
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .gis-legend-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 11px;
            color: var(--ink-soft);
        }

        .gis-legend-swatch,
        .gis-legend-line {
            flex-shrink: 0;
            display: inline-block;
        }

        .gis-legend-swatch {
            width: 14px;
            height: 14px;
            border-radius: 4px;
            border: 1px solid rgba(26,18,8,0.15);
        }

        .gis-legend-line {
            width: 18px;
            height: 0;
            border-top: 3px solid currentColor;
            border-radius: 999px;
        }

        .gis-legend-note {
            margin-top: 10px;
            font-size: 9px;
            font-family: var(--font-mono);
            color: var(--muted);
            line-height: 1.5;
        }

        .gis-layer-hidden {
            display: none;
        }

        .barangay-label,
        .building-label {
            pointer-events: none;
            user-select: none;
            text-anchor: middle;
        }

        .barangay-label {
            fill: #52605a;
            font-size: 9px;
            font-weight: 600;
            opacity: 0.82;
        }

        .building-label {
            fill: #5d4d48;
            font-size: 7px;
            font-weight: 500;
            opacity: 0.78;
        }

        .barangay.is-active {
            fill: #4b86cf;
            stroke: #19354a;
            stroke-width: 1.4;
        }

        .barangay.is-dimmed {
            opacity: 0.68;
        }

        .barangay,
        .waterway,
        .road,
        .building {
            vector-effect: non-scaling-stroke;
        }

        /* Fullscreen Map */
        .map-fullscreen-overlay {
            display: none; position: fixed; inset: 0; z-index: 99999;
            background: var(--ivory); flex-direction: column; animation: fsIn 0.22s ease;
        }

        .map-fullscreen-overlay.active { display: flex; }

        @keyframes fsIn { from { opacity: 0; transform: scale(0.98); } to { opacity: 1; transform: scale(1); } }

        .fsmap-topbar {
            display: flex; align-items: center; justify-content: space-between;
            padding: 10px 20px; background: var(--sidebar-bg);
            border-bottom: 1px solid var(--border-gold); backdrop-filter: blur(12px);
            flex-shrink: 0; z-index: 10; gap: 12px;
        }

        .fsmap-title { display: flex; align-items: center; gap: 10px; }

        .fsmap-title-icon { 
            width: 28px; height: 28px; border-radius: var(--radius-md); 
            background: var(--forest-pale); border: 1px solid var(--border); 
            display: flex; align-items: center; justify-content: center; color: var(--forest); font-size: 11px;
        }

        .fsmap-title-text { font-family: var(--font-display); font-size: 16px; font-weight: 700; color: var(--forest-deep); letter-spacing: -0.01em; }

        .fsmap-info-tag {
            font-size: 9px; font-family: var(--font-mono); color: var(--muted);
            background: var(--gold-pale); border: 1px solid var(--border-gold);
            padding: 2px 9px; border-radius: 20px;
            display: flex; align-items: center; gap: 5px; letter-spacing: 0.06em;
        }

        .fsmap-info-tag .pulse-dot { width: 5px; height: 5px; border-radius: 50%; background: var(--forest-light); animation: sb-blink 2s ease-in-out infinite; flex-shrink: 0; }

        .fsmap-controls { display: flex; align-items: center; gap: 7px; }

        .fsmap-layer-btn {
            display: flex; align-items: center; gap: 6px;
            background: var(--card-bg); border: 1px solid var(--border);
            border-radius: 30px; padding: 6px 12px;
            color: var(--forest-deep); font-size: 10px; font-family: var(--font-mono);
            cursor: pointer; transition: all 0.18s; letter-spacing: 0.04em;
        }

        .fsmap-layer-btn:hover { background: var(--forest-pale); border-color: var(--forest); color: var(--forest-deep); }

        .fsmap-close-btn {
            display: flex; align-items: center; gap: 6px;
            background: var(--crimson-pale); border: 1px solid rgba(155,28,28,0.3);
            border-radius: 30px; padding: 6px 12px;
            color: var(--crimson); font-size: 10px; font-family: var(--font-mono);
            cursor: pointer; transition: all 0.18s; letter-spacing: 0.04em;
        }

        .fsmap-close-btn:hover { background: rgba(155,28,28,0.2); border-color: var(--crimson); color: var(--crimson); }

        .fsmap-filterbar {
            display: flex; align-items: center; gap: 7px; flex-wrap: wrap;
            padding: 8px 20px; background: rgba(26,92,46,0.04);
            border-bottom: 1px solid var(--border-gold); flex-shrink: 0;
        }

        .fsmap-filterbar .filter-btn { padding: 6px 13px; font-size: 11px; }

        .fsmap-container { flex: 1; position: relative; overflow: hidden; }
        #mapFullscreen { width: 100%; height: 100%; }

        .fsmap-esc-hint {
            position: absolute; bottom: 12px; right: 12px; z-index: 1000;
            background: var(--card-bg); border: 1px solid var(--border);
            backdrop-filter: blur(6px); padding: 4px 10px; border-radius: 20px;
            font-size: 9px; font-family: var(--font-mono); color: var(--muted);
            pointer-events: none; letter-spacing: 0.06em;
        }

        /* Leaflet Popup */
        .leaflet-popup-content-wrapper {
            background: var(--ivory); color: var(--ink);
            border-radius: 12px !important; border: 1px solid var(--border-gold);
            box-shadow: 0 12px 40px rgba(26,92,46,0.2); padding: 0 !important; overflow: hidden;
        }

        .leaflet-popup-tip-container { filter: drop-shadow(0 3px 6px rgba(26,92,46,0.15)); }
        .leaflet-popup-tip { background: var(--ivory) !important; }
        .leaflet-popup-content { margin: 0 !important; min-width: 300px; max-width: 340px; font-family: var(--font-body); }
        .leaflet-popup-close-button { color: var(--muted) !important; font-size: 18px !important; top: 8px !important; right: 10px !important; z-index: 10; line-height: 1 !important; }
        .leaflet-popup-close-button:hover { color: var(--crimson) !important; background: none !important; }

        .ip-header { padding: 12px 32px 10px 14px; background: linear-gradient(135deg, var(--forest-pale), rgba(212,160,23,0.08)); border-bottom: 1px solid var(--border-gold); display: flex; align-items: flex-start; gap: 9px; }
        .ip-dot { width: 9px; height: 9px; border-radius: 50%; margin-top: 3px; flex-shrink: 0; }
        .ip-title { font-family: var(--font-display); font-size: 14px; font-weight: 700; color: var(--forest-deep); line-height: 1.3; }
        .ip-ref { font-size: 9px; color: var(--muted); font-family: var(--font-mono); margin-top: 2px; letter-spacing: 0.04em; }
        .ip-badges { display: flex; gap: 4px; flex-wrap: wrap; margin-top: 6px; }
        .ip-badge { display: inline-flex; align-items: center; gap: 3px; padding: 2px 7px; border-radius: 20px; font-size: 9px; font-weight: 600; letter-spacing: 0.04em; text-transform: uppercase; font-family: var(--font-mono); }
        .ip-badge-type     { background: var(--forest-pale); color: var(--forest); border: 1px solid rgba(26,92,46,0.3); }
        .ip-badge-approved { background: rgba(26,92,46,0.15); color: var(--forest); border: 1px solid rgba(26,92,46,0.3); }
        .ip-badge-pending  { background: var(--gold-pale); color: var(--gold); border: 1px solid rgba(212,160,23,0.3); }
        .ip-badge-rejected { background: var(--crimson-pale); color: var(--crimson); border: 1px solid rgba(155,28,28,0.3); }
        .ip-photo-wrap { position: relative; overflow: hidden; max-height: 140px; border-bottom: 1px solid var(--border-gold); }
        .ip-photo { width: 100%; height: 140px; object-fit: cover; display: block; }
        .ip-photo-overlay { position: absolute; inset: 0; background: linear-gradient(to top, rgba(26,18,8,0.4) 0%, transparent 55%); pointer-events: none; }
        .ip-photo-label { position: absolute; bottom: 7px; left: 10px; font-size: 9px; color: rgba(26,18,8,0.6); font-family: var(--font-mono); letter-spacing: 0.04em; }
        .ip-sections { padding: 7px; display: flex; flex-direction: column; gap: 3px; }
        .ip-acc { border-radius: 7px; overflow: hidden; border: 1px solid var(--border); }
        .ip-acc-btn { width: 100%; display: flex; align-items: center; gap: 8px; padding: 8px 11px; background: rgba(255,255,255,0.4); border: none; cursor: pointer; color: var(--forest-deep); font-size: 11px; font-weight: 500; text-align: left; font-family: var(--font-body); transition: background 0.15s; }
        .ip-acc-btn:hover { background: var(--forest-pale); }
        .ip-acc-icon { font-size: 10px; color: var(--forest); width: 14px; text-align: center; flex-shrink: 0; }
        .ip-acc-arrow { margin-left: auto; font-size: 7px; color: var(--muted); width: 14px; height: 14px; border-radius: 50%; background: rgba(26,92,46,0.08); display: flex; align-items: center; justify-content: center; transition: transform 0.3s, background 0.2s; flex-shrink: 0; }
        .ip-acc.open .ip-acc-arrow { transform: rotate(180deg); background: var(--forest-pale); color: var(--forest); }
        .ip-acc.open .ip-acc-btn { background: var(--forest-pale); color: var(--forest-deep); border-bottom: 1px solid var(--border); }
        .ip-acc-body { display: none; padding: 9px 11px; background: rgba(26,92,46,0.03); }
        .ip-acc.open .ip-acc-body { display: block; }
        .ip-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; }
        .ip-cell { display: flex; flex-direction: column; gap: 1px; }
        .ip-cell.full { grid-column: 1 / -1; }
        .ip-lbl { font-size: 8px; text-transform: uppercase; letter-spacing: 0.08em; color: var(--muted); font-family: var(--font-mono); }
        .ip-val { font-size: 11px; color: var(--ink-soft); }
        .ip-val.mono { font-family: var(--font-mono); color: var(--forest-deep); font-weight: 500; }
        .ip-val.money { font-family: var(--font-mono); color: var(--forest); font-weight: 600; }
        .ip-val a { color: var(--forest-mid); text-decoration: none; }
        .ip-val a:hover { text-decoration: underline; }
        .ip-empty { color: var(--muted); font-style: italic; font-size: 10px; }
        .ip-footer { display: flex; justify-content: space-between; align-items: center; padding: 7px 12px; border-top: 1px solid var(--border-gold); background: rgba(212,160,23,0.06); }
        .ip-footer-id { font-size: 8px; font-family: var(--font-mono); color: var(--muted); letter-spacing: 0.04em; }
        .ip-view-link { font-size: 9px; color: var(--forest-mid); text-decoration: none; padding: 3px 9px; border-radius: 20px; background: var(--forest-pale); border: 1px solid rgba(26,92,46,0.2); display: inline-flex; align-items: center; gap: 4px; transition: background 0.15s; font-family: var(--font-mono); letter-spacing: 0.04em; }
        .ip-view-link:hover { background: rgba(26,92,46,0.15); }
        .map-tool-btn {
            position: absolute;
            top: 12px;
            right: 12px;
            z-index: 1000;
            display: flex;
            align-items: center;
            gap: 7px;
            background: var(--card-bg);
            border: 1px solid var(--border-gold);
            backdrop-filter: blur(10px);
            padding: 7px 14px;
            border-radius: 24px;
            font-size: 11px;
            font-family: var(--font-mono);
            color: var(--forest-deep);
            cursor: pointer;
            transition: all 0.2s;
            letter-spacing: 0.04em;
            box-shadow: 0 4px 12px rgba(26,92,46,0.1);
        }

        .map-tool-btn:hover {
            background: var(--forest-pale);
            border-color: var(--forest);
            transform: translateY(-1px);
        }

        .map-tool-btn.active {
            background: var(--forest);
            color: white;
            border-color: var(--forest);
            box-shadow: 0 4px 14px rgba(26,92,46,0.3);
        }
        /* Responsive */
        @media (max-width: 900px) {
            .sidebar { transform: translateX(-100%); position: fixed; z-index: 1000; width: 260px; box-shadow: 4px 0 24px rgba(26,92,46,0.15); }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0 !important; }
            .menu-toggle { display: flex; align-items: center; justify-content: center; }
            .topbar { padding: 12px 18px; }
            .container { padding: 18px; }
            .datetime-display { display: none; }
            .woc-inner { grid-template-columns: 1fr; }
            .woc-stats { flex-direction: row; min-width: auto; border-top: 1px solid var(--border-gold); }
            .woc-stat-item { border-bottom: none; border-right: 1px solid var(--border-gold); }
            .woc-stat-item:last-child { border-right: none; }
            .woc-greet { border-right: none; }
            .filter-row { justify-content: stretch; }
            .map-content { grid-template-columns: 1fr; }
            .map-canvas-shell { border-right: none; border-bottom: 1px solid var(--border-gold); }
            .map-info-panel-body { min-height: auto; }
            .map-card.is-fullscreen .map-content { grid-template-columns: 1fr; }
            .map-card.is-fullscreen .map-canvas-shell { border-right: none; border-bottom: 1px solid var(--border-gold); }
            .map-card.is-fullscreen .map-wrapper { border-right: none; border-bottom: 1px solid var(--border-gold); min-height: 0; }
            .map-card.is-fullscreen .map-info-panel { height: auto; max-height: 40vh; }
            .msg-modal-overlay { padding: 10px; align-items: flex-end; }
            .msg-modal-panel { max-height: 85vh; border-radius: var(--radius-lg) var(--radius-lg) 0 0; max-width: 100%; }
        }

        @media (max-width: 600px) {
            .woc-stats { flex-direction: column; }
            .woc-stat-item { border-right: none; border-bottom: 1px solid var(--border-gold); }
            .woc-stat-item:last-child { border-bottom: none; }
            .user-area { gap: 8px; }
            .admin-badge { display: none; }
            .woc-greet-text h2 { font-size: 18px; }
            .map-panel-grid { grid-template-columns: 1fr; }
            .map-search-group,
            .map-layer-toggles { flex-basis: 100%; }
            .map-search-btn { width: 100%; justify-content: center; }
            .gis-legend { width: calc(100% - 24px); }
        }

        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: var(--ivory-warm); }
        ::-webkit-scrollbar-thumb { background: var(--forest); border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--forest-mid); }
        .hidden {
    display: none;
}
#exitFullscreenDashboardBtn {
    background: rgba(155, 28, 28, 0.9);
    color: #fff;
    border: 1px solid rgba(255,255,255,0.2);
    transition: 0.2s ease;
}

#exitFullscreenDashboardBtn:hover {
    background: rgba(185, 28, 28, 1);
    transform: translateY(-1px);
}
    </style>
</head>
<body>

<div class="bg-layer"></div>
<div class="bg-texture"></div>
<div class="bg-lines"></div>

<!-- ════════════════════════════════════
      MESSAGE MODAL — Slide-in Panel
═════════════════════════════════════ -->
<div class="msg-modal-overlay" id="msgModalOverlay">
    <div class="msg-modal-panel" id="msgModalPanel">

        <!-- Header -->
        <div class="msg-panel-header">
            <div class="msg-panel-icon">
                <i class="fas fa-comments"></i>
            </div>
            <div class="msg-panel-titles">
                <h2>User Messages</h2>
                <p>Inbox · All Conversations</p>
            </div>
            <button class="msg-close-btn" onclick="closeMsgModal()" title="Close">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- User tabs -->
        <div class="msg-tabs-strip" id="msgUserTabs">
            <div class="msg-loading">
                <div class="msg-spinner"></div>
                <span>Loading users…</span>
            </div>
        </div>

        <!-- Chat area -->
        <div class="msg-chat-area" id="msgChatArea">
            <div class="msg-select-prompt">
                <div class="msg-select-prompt-icon">
                    <i class="fas fa-comments"></i>
                </div>
                <h4>Select a Conversation</h4>
                <p>Choose a user from the tabs above to view and reply to their messages.</p>
            </div>
        </div>

        <!-- Reply bar -->
        <div class="msg-reply-bar">
            <div class="msg-reply-to-tag" id="msgReplyToTag" style="display:none;">
                <i class="fas fa-reply" style="font-size:9px;color:var(--forest-mid);"></i>
                <span>Replying to</span>
                <span class="tag-name" id="msgReplyToName">—</span>
            </div>
            <div class="msg-reply-row">
                <input
                    type="text"
                    class="msg-reply-input"
                    id="msgReplyInput"
                    placeholder="Select a user first, then type a reply…"
                    disabled
                    autocomplete="off"
                >
                <button class="msg-send-btn" id="msgSendBtn" onclick="sendReply()" disabled title="Send reply">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
        </div>

    </div>
</div>

<div class="app">

    <!-- SIDEBAR -->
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
            <a href="admin_home.php" class="nav-item active"><i class="fas fa-home"></i> Homepage</a>
            <button class="dropdown-btn" id="dropdownTrigger">
                <i class="fas fa-hard-hat"></i> Building Permit
                <i class="fas fa-chevron-down"></i>
            </button>
            <div class="dropdown-container" id="dropdownMenu">
                <a href="process_requests.php"><i class="fas fa-cogs"></i> Process Request</a>
                <a href="admin_applications.php"><i class="fas fa-file-alt"></i> Application</a>
                <a href="admin_approved.php"><i class="fas fa-check-circle"></i> Approve</a>
                <a href="admin_rejected.php"><i class="fas fa-times-circle"></i> Rejected</a>
            </div>
            <a href="record_management.php" class="nav-item"><i class="fas fa-folder-open"></i> Record Management</a>
            <a href="requirements_management.php" class="nav-item"><i class="fas fa-clipboard-list"></i> Requirements Management</a>
            <a href="manage_user.php" class="nav-item"><i class="fas fa-users-cog"></i> Manage User</a>
            <a href="admin_settings.php" class="nav-item"><i class="fas fa-cog"></i> Settings</a>
            <a href="about_us.php" class="nav-item"><i class="fas fa-info-circle"></i> About Us</a>
        </div>

        <div class="sidebar-status">
            <div class="status-title">System Status</div>
            <div class="status-rows">
                <div class="status-row"><div class="sb-dot green"></div><span>GeoSys Online</span></div>
                <div class="status-row"><div class="sb-dot gold"></div><span>DB Connected</span></div>
                <div class="status-row"><div class="sb-dot crimson"></div><span>Map Sync Active</span></div>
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
                <!-- Messages button -->
                <button class="icon-topbar-btn" id="msgBtn" title="Messages from Users">
                    <i class="fas fa-envelope"></i>
                    <?php
                    $unread_count = $conn->query("SELECT COUNT(*) as cnt FROM messages WHERE receiver_id = {$_SESSION['user_id']} AND sender_type = 'user' AND is_read = 0")->fetch_assoc()['cnt'];
                    if ($unread_count > 0): ?>
                        <span class="notif-badge" id="msgNotifBadge" style="display:flex;"><?= $unread_count ?></span>
                    <?php else: ?>
                        <span class="notif-badge" id="msgNotifBadge" style="display:none;">0</span>
                    <?php endif; ?>
                </button>
                <div class="admin-badge"><i class="fas fa-shield-alt"></i> Admin access</div>
                <button class="logout-btn" id="logoutBtn"><i class="fas fa-sign-out-alt"></i> Logout</button>
            </div>
        </div>

        <!-- LOGOUT MODAL -->
        <div class="modal" id="logoutModal">
            <div class="modal-content">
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

            <!-- Welcome + Stats -->
            <div class="welcome-overview-card">
                <div class="woc-inner">
                    <div class="woc-greet">
                        <div class="woc-greet-top">
                            <div class="admin-avatar">
                                <?php echo strtoupper(substr($admin_data['first_name'],0,1).substr($admin_data['last_name'],0,1)); ?>
                            </div>
                            <div class="woc-greet-text">
                                <h2>Welcome, <?php echo htmlspecialchars($admin_name); ?> 👋</h2>
                                <div class="role-badge"><i class="fas fa-shield-alt" style="font-size:9px;"></i> Administrator</div>
                            </div>
                        </div>
                        <p class="woc-greet-sub">Manage permits, users, and engineering data from this unified dashboard. Monitor infrastructure projects and maintain engineering records with full administrative privileges.</p>
                    </div>
                    <div class="woc-stats">
                        <div class="woc-stat-item">
                            <div class="woc-stat-icon pending"><i class="fas fa-hourglass-half"></i></div>
                            <div class="woc-stat-info">
                                <div class="woc-stat-number"><?= $pendingPermits ?></div>
                                <div class="woc-stat-label">Pending Permits</div>
                            </div>
                        </div>
                        <div class="woc-stat-item">
                            <div class="woc-stat-icon users"><i class="fas fa-users"></i></div>
                            <div class="woc-stat-info">
                                <div class="woc-stat-number"><?= $totalUsers ?></div>
                                <div class="woc-stat-label">Registered Users</div>
                            </div>
                        </div>
                        <div class="woc-stat-item">
                            <div class="woc-stat-icon projects"><i class="fas fa-hard-hat"></i></div>
                            <div class="woc-stat-info">
                                <div class="woc-stat-number">8</div>
                                <div class="woc-stat-label">Active Projects</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Map Card -->
            <div class="map-card" id="mapCard">
                <div class="map-card-header">
                    <div class="map-card-title">
                        <div class="map-card-title-icon"><i class="fas fa-map-marked-alt"></i></div>
                        <div>
                            <h3>Infrastructure Map</h3>
                            <p>Filter and explore building types by zone</p>
                        </div>
                    </div>
                </div>

                <div class="filter-row">
                    <div class="map-search-group">
                        <div class="map-search-input-wrap">
                            <i class="fas fa-search"></i>
                            <input
                                type="text"
                                id="barangaySearch"
                                class="map-search-input"
                                list="barangaySearchList"
                                placeholder="Search barangay"
                                autocomplete="off"
                            >
                            <datalist id="barangaySearchList"></datalist>
                        </div>
                        <button type="button" class="map-search-btn" id="barangaySearchBtn">Locate</button>
                    </div>

                    <div class="map-layer-toggles">
                        <button type="button" class="filter-btn layer-toggle-btn active" data-layer-toggle="barangays">
                            <i class="fas fa-draw-polygon"></i> Barangays
                        </button>
                        <button type="button" class="filter-btn layer-toggle-btn active" data-layer-toggle="waterways">
                            <i class="fas fa-water"></i> Waterways
                        </button>
                        <button type="button" class="filter-btn layer-toggle-btn active" data-layer-toggle="roads">
                            <i class="fas fa-road"></i> Roads
                        </button>
                        <button type="button" class="filter-btn layer-toggle-btn active" data-layer-toggle="zoning">
                            <i class="fas fa-vector-square"></i> Zoning
                        </button>
                        <button type="button" class="filter-btn layer-toggle-btn active" data-layer-toggle="buildings">
                            <i class="fas fa-building"></i> Buildings
                        </button>
                        <button type="button" class="filter-btn layer-toggle-btn active" data-layer-toggle="labels">
                            <i class="fas fa-font"></i> Labels
                        </button>
                    </div>
                </div>

                <div class="map-content">
                    <div class="map-canvas-shell" id="mapCanvasShell">
                        <div class="map-wrapper">
                            <div id="map"></div>
                            <div class="gis-legend" aria-label="Map legend">
                                <h5>Map Legend</h5>
                                <ul class="gis-legend-list">
                                    <li class="gis-legend-item">
                                        <span class="gis-legend-swatch" style="background:#d8d5cc;"></span>
                                        Barangay polygons
                                    </li>
                                    <li class="gis-legend-item">
                                        <span class="gis-legend-line" style="color:#7694ad;"></span>
                                        Waterways
                                    </li>
                                    <li class="gis-legend-item">
                                        <span class="gis-legend-line" style="color:#4f4b45;"></span>
                                        Roads
                                    </li>
                                    <li class="gis-legend-item">
                                        <span class="gis-legend-swatch" style="background:rgba(59,130,246,0.45); border-color:#2563eb;"></span>
                                        Residential zoning
                                    </li>
                                    <li class="gis-legend-item">
                                        <span class="gis-legend-swatch" style="background:rgba(251,146,60,0.45); border-color:#ea580c;"></span>
                                        Commercial zoning
                                    </li>
                                    <li class="gis-legend-item">
                                        <span class="gis-legend-swatch" style="background:rgba(34,197,94,0.45); border-color:#15803d;"></span>
                                        Agricultural zoning
                                    </li>
                                    <li class="gis-legend-item">
                                        <span class="gis-legend-swatch" style="background:#8d4b46;"></span>
                                        Building footprints
                                    </li>
                                </ul>
                                <div class="gis-legend-note">Engineering-paper zoning editor with direct polygon drawing inside the municipal D3 GIS surface.</div>
                            </div>
                           <div id="zoningEditorPanel" class="zoning-toolbar hidden" aria-label="Zoning drawing tools">
                                <div class="zoning-toolbar-head">
                                    <div class="zoning-toolbar-title">Zoning Editor</div>
                                    <div class="zoning-toolbar-status" id="zoningToolbarStatus">Ready</div>
                                </div>
                                <div class="zoning-toolbar-grid">
                                    <button type="button" class="zoning-tool-btn residential" data-zone-draw="residential">
                                        <i class="fas fa-draw-polygon"></i> Residential
                                    </button>
                                    <button type="button" class="zoning-tool-btn commercial" data-zone-draw="commercial">
                                        <i class="fas fa-draw-polygon"></i> Commercial
                                    </button>
                                    <button type="button" class="zoning-tool-btn agricultural" data-zone-draw="agricultural">
                                        <i class="fas fa-draw-polygon"></i> Agricultural
                                    </button>
                                    <button type="button" class="zoning-tool-btn" id="editZoningBtn" disabled>
                                        <i class="fas fa-pen-ruler"></i> Edit Selected
                                    </button>
                                </div>
                                <div class="zoning-toolbar-grid">
                                    <button type="button" class="zoning-tool-btn finish-btn" id="finishDrawingBtn" disabled>
                                        <i class="fas fa-check"></i> Finish Polygon
                                    </button>
                                    <button type="button" class="zoning-tool-btn clear-btn" id="deleteZoningBtn" disabled>
                                        <i class="fas fa-trash-alt"></i> Delete Selected
                                    </button>
                                </div>
                                <div class="zoning-toolbar-grid">
                                    <button type="button" class="zoning-tool-btn" id="cancelDrawingBtn" disabled style="grid-column: 1 / -1;">
                                        <i class="fas fa-times"></i> Cancel
                                    </button>
                                </div>
                                <div class="zoning-toolbar-hint" id="zoningToolbarHint">Choose a land-use class, click vertices on the map, then double click or finish to close the polygon. Click an existing zone to select it.</div>
                            </div>

                            <button type="button" class="map-tool-btn" id="toggleZoningEditorBtn">
                                <i class="fas fa-draw-polygon"></i>
                                Zoning Editor
                            </button><br><br>

                            <div id="tooltip"></div>
                        </div>
                    </div>

                    <aside class="map-info-panel" aria-label="Barangay information panel">
                        <div class="map-info-panel-head">
                            <h4>Barangay Information</h4>
                            <p>Municipal GIS Explorer</p>
                        </div>
                        <div class="map-info-panel-body" id="barangayInfoPanel">
                            <div class="map-panel-empty">
                                <i class="fas fa-map-pin"></i>
                                <h5>Select a barangay</h5>
                                <p>Click a polygon or use search to inspect barangay details, named roads, and visible facilities.</p>
                            </div>
                        </div>
                    </aside>
                </div>

            </div>

        </div>
    </div>
</div>

<!-- CORRECT ORDER -->
<script>
window.infrastructurePolygons = <?php echo json_encode($infraPolygonsData); ?>;
window.mobileApplicationMarkers = <?php echo json_encode($mobileMapMarkers); ?>;
</script>
<script src="https://d3js.org/d3.v7.min.js"></script>
<script src="static/js/admin-dashboard-gis.js"></script>
<script>
    // Toggle Zoning Editor Panel
const toggleZoningBtn = document.getElementById('toggleZoningEditorBtn');
const zoningEditorPanel = document.getElementById('zoningEditorPanel');
if (toggleZoningBtn && zoningEditorPanel) {
    toggleZoningBtn.addEventListener('click', () => {
        zoningEditorPanel.classList.toggle('hidden');
        toggleZoningBtn.classList.toggle('active');
    });
}
    (function () {
        const dropdownBtn = document.getElementById('dropdownTrigger');
        const dropdownMenu = document.getElementById('dropdownMenu');
        if (dropdownBtn && dropdownMenu) {
            dropdownMenu.style.display = 'none';
            dropdownBtn.addEventListener('click', (event) => {
                event.preventDefault();
                event.stopPropagation();
                dropdownBtn.classList.toggle('active');
                dropdownMenu.style.display = dropdownMenu.style.display === 'flex' ? 'none' : 'flex';
            });

            document.addEventListener('click', (event) => {
                if (!dropdownBtn.contains(event.target) && !dropdownMenu.contains(event.target)) {
                    dropdownBtn.classList.remove('active');
                    dropdownMenu.style.display = 'none';
                }
            });
        }

        const menuToggle = document.getElementById('menuToggle');
        const sidebar = document.getElementById('sidebar');
        if (menuToggle && sidebar) {
            menuToggle.addEventListener('click', () => sidebar.classList.toggle('open'));
            document.addEventListener('click', (event) => {
                if (window.innerWidth <= 900 && sidebar.classList.contains('open') && !sidebar.contains(event.target) && !menuToggle.contains(event.target)) {
                    sidebar.classList.remove('open');
                }
            });
        }

        const logoutBtn = document.getElementById('logoutBtn');
        const logoutModal = document.getElementById('logoutModal');
        const confirmLogout = document.getElementById('confirmLogout');
        const cancelLogout = document.getElementById('cancelLogout');
        if (logoutBtn && logoutModal && confirmLogout && cancelLogout) {
            logoutBtn.addEventListener('click', () => {
                logoutModal.style.display = 'flex';
            });

            cancelLogout.addEventListener('click', () => {
                logoutModal.style.display = 'none';
            });

            confirmLogout.addEventListener('click', () => {
                window.location.href = 'logout.php';
            });

            window.addEventListener('click', (event) => {
                if (event.target === logoutModal) {
                    logoutModal.style.display = 'none';
                }
            });
        }
    })();
</script>

</body>
</html>
