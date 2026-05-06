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
           u.first_name, u.last_name
    FROM applications a
    JOIN users u ON a.user_id = u.id
    ORDER BY a.submitted_at DESC
    LIMIT 100
");

// Get infrastructure polygons for map with full application and user data (including approved)
$infraPolys = $conn->query("
    SELECT
        ip.*,
        a.id as pending_app_id,
        aa.id as approved_app_id,
        COALESCE(a.id, aa.application_id) as orig_app_id,
        COALESCE(a.folder_id, aa.folder_id) as folder_id,
        COALESCE(a.reference_number, aa.reference_number) as reference_number,
        COALESCE(a.building_type, aa.building_type) as building_type,
        COALESCE(a.project_name, aa.project_name) as project_name,
        COALESCE(a.project_location, aa.project_location) as project_location,
        COALESCE(a.status, 'approved') as status,
        COALESCE(a.submitted_at, aa.approved_at) as submitted_at,
        COALESCE(a.estimated_cost, aa.estimated_cost) as estimated_cost,
        COALESCE(a.owner_name, aa.owner_name) as owner_name,
        COALESCE(a.num_floors, aa.num_floors) as num_floors,
        COALESCE(u.first_name, u2.first_name) as first_name,
        COALESCE(u.middle_name, u2.middle_name) as middle_name,
        COALESCE(u.last_name, u2.last_name) as last_name,
        COALESCE(u.email, u2.email) as email,
        COALESCE(u.phone, u2.phone) as phone,
        COALESCE(u.address, u2.address) as address,
        aa.engineer_name,
        ass.inspector_name,
        aa.assessment_fee,
        aa.permit_number,
        aa.approved_date,
        aa.additional_remarks,
        ip.area_sqm
    FROM infrastructure_polygons ip
    LEFT JOIN applications a ON ip.application_id = a.id
    LEFT JOIN approved_applications aa ON ip.application_id = aa.application_id
    LEFT JOIN application_assessment ass ON ip.application_id = ass.application_id
    LEFT JOIN users u ON a.user_id = u.id
    LEFT JOIN users u2 ON aa.user_id = u2.id
    ORDER BY ip.created_at DESC
");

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
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
     integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
     crossorigin=""/>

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
            padding: 14px 24px; display: flex; flex-wrap: wrap; gap: 8px; 
            border-bottom: 1px solid var(--border-gold); background: rgba(26,92,46,0.03); 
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

        .filter-btn.btn-all         { background: rgba(100,116,139,0.15); border-color: rgba(100,116,139,0.3); color: var(--ink-soft); }
        .filter-btn.btn-all:hover   { background: rgba(100,116,139,0.25); }
        .filter-btn.btn-all.active  { background: var(--forest); border-color: var(--forest); color: white; }

        .filter-btn.btn-residential         { background: rgba(26,92,46,0.12); border-color: rgba(26,92,46,0.3); color: var(--forest); }
        .filter-btn.btn-residential:hover   { background: rgba(26,92,46,0.2); }
        .filter-btn.btn-residential.active  { background: var(--forest); border-color: var(--forest); color: white; }

        .filter-btn.btn-commercial         { background: rgba(212,160,23,0.15); border-color: rgba(212,160,23,0.35); color: var(--gold); }
        .filter-btn.btn-commercial:hover   { background: rgba(212,160,23,0.25); }
        .filter-btn.btn-commercial.active  { background: var(--gold); border-color: var(--gold); color: white; }

        .filter-btn.btn-industrial         { background: rgba(155,28,28,0.12); border-color: rgba(155,28,28,0.3); color: var(--crimson); }
        .filter-btn.btn-industrial:hover   { background: rgba(155,28,28,0.2); }
        .filter-btn.btn-industrial.active  { background: var(--crimson); border-color: var(--crimson); color: white; }

        .filter-btn.btn-institutional         { background: rgba(139,92,246,0.12); border-color: rgba(139,92,246,0.3); color: #7c3aed; }
        .filter-btn.btn-institutional:hover   { background: rgba(139,92,246,0.2); }
        .filter-btn.btn-institutional.active  { background: #7c3aed; border-color: #7c3aed; color: white; }

        .filter-btn.btn-hybrid         { background: rgba(236,72,153,0.12); border-color: rgba(236,72,153,0.3); color: #db2777; }
        .filter-btn.btn-hybrid:hover   { background: rgba(236,72,153,0.2); }
        .filter-btn.btn-hybrid.active  { background: #db2777; border-color: #db2777; color: white; }

        .map-wrapper { position: relative; }

        .map-status-bar {
            position: absolute; top: 12px; right: 12px; z-index: 1000;
            display: flex; align-items: center; gap: 7px;
            background: var(--card-bg); border: 1px solid var(--border-gold);
            backdrop-filter: blur(8px); padding: 6px 12px; border-radius: 30px;
            font-size: 11px; font-family: var(--font-mono); color: var(--forest-deep);
            pointer-events: none; letter-spacing: 0.04em;
        }

        .map-status-bar .pulse-dot { width: 6px; height: 6px; border-radius: 50%; background: var(--forest-light); animation: sb-blink 2s ease-in-out infinite; }

        .map-fullscreen-btn {
            position: absolute; bottom: 12px; left: 12px; z-index: 1000;
            display: flex; align-items: center; gap: 7px;
            background: var(--card-bg); border: 1px solid var(--border-gold);
            backdrop-filter: blur(10px); padding: 8px 16px; border-radius: 30px;
            font-size: 11px; font-family: var(--font-mono); color: var(--forest-deep);
            cursor: pointer; transition: all 0.22s; pointer-events: auto;
            box-shadow: 0 4px 12px rgba(26,92,46,0.1); letter-spacing: 0.04em;
        }

        .map-fullscreen-btn:hover { background: var(--forest-pale); border-color: var(--forest); color: var(--forest-deep); transform: translateY(-1px); box-shadow: 0 6px 16px rgba(26,92,46,0.15); }
        .map-fullscreen-btn:active { transform: translateY(0); }
        .map-fullscreen-btn i { font-size: 11px; }

        #map { width: 100%; height: 480px; display: block; }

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
            .filter-row { justify-content: center; }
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
        }

        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: var(--ivory-warm); }
        ::-webkit-scrollbar-thumb { background: var(--forest); border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--forest-mid); }
    </style>
</head>
<body>

<div class="bg-layer"></div>
<div class="bg-texture"></div>
<div class="bg-lines"></div>

<!-- FULLSCREEN MAP OVERLAY -->
<div class="map-fullscreen-overlay" id="mapFullscreenOverlay">
    <div class="fsmap-topbar">
        <div class="fsmap-title">
            <div class="fsmap-title-icon"><i class="fas fa-map-marked-alt"></i></div>
            <span class="fsmap-title-text">Infrastructure Map</span>
            <div class="fsmap-info-tag">
                <span class="pulse-dot"></span>
                <span id="fsMapInfo">All Infrastructure</span>
            </div>
        </div>
        <div class="fsmap-controls">
            <button class="fsmap-layer-btn" id="fsMapLayerBtn" onclick="toggleFsMapLayer()">
                <i class="fas fa-satellite"></i> Satellite
            </button>
            <button class="fsmap-close-btn" onclick="closeFullscreenMap()">
                <i class="fas fa-compress-alt"></i> Exit Fullscreen
            </button>
        </div>
    </div>
    <div class="fsmap-filterbar">
        <button class="filter-btn btn-all active" id="fs-btn-all" onclick="handleFsFilter('all',this)"><i class="fas fa-globe"></i> All</button>
        <button class="filter-btn btn-residential" id="fs-btn-residential" onclick="handleFsFilter('residential',this)"><i class="fas fa-home"></i> Residential</button>
        <button class="filter-btn btn-commercial" id="fs-btn-commercial" onclick="handleFsFilter('commercial',this)"><i class="fas fa-store"></i> Commercial</button>
        <button class="filter-btn btn-industrial" id="fs-btn-industrial" onclick="handleFsFilter('industrial',this)"><i class="fas fa-industry"></i> Industrial</button>
        <button class="filter-btn btn-institutional" id="fs-btn-institutional" onclick="handleFsFilter('institutional',this)"><i class="fas fa-university"></i> Institutional</button>
        <button class="filter-btn btn-hybrid" id="fs-btn-hybrid" onclick="handleFsFilter('hybrid',this)"><i class="fas fa-layer-group"></i> Hybrid</button>
    </div>
    <div class="fsmap-container">
        <div id="mapFullscreen"></div>
        <div class="fsmap-esc-hint"><i class="fas fa-keyboard" style="margin-right:5px;"></i>Press ESC to exit fullscreen</div>
    </div>
</div>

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
            <div class="map-card">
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
                    <button class="filter-btn btn-all active" id="btn-all" onclick="handleFilter('all',this)"><i class="fas fa-globe"></i> All</button>
                    <button class="filter-btn btn-residential" id="btn-residential" onclick="handleFilter('residential',this)"><i class="fas fa-home"></i> Residential</button>
                    <button class="filter-btn btn-commercial" id="btn-commercial" onclick="handleFilter('commercial',this)"><i class="fas fa-store"></i> Commercial</button>
                    <button class="filter-btn btn-industrial" id="btn-industrial" onclick="handleFilter('industrial',this)"><i class="fas fa-industry"></i> Industrial</button>
                    <button class="filter-btn btn-institutional" id="btn-institutional" onclick="handleFilter('institutional',this)"><i class="fas fa-university"></i> Institutional</button>
                    <button class="filter-btn btn-hybrid" id="btn-hybrid" onclick="handleFilter('hybrid',this)"><i class="fas fa-layer-group"></i> Hybrid</button>
                </div>

                <div class="map-wrapper">
                    <div class="map-status-bar">
                        <div class="pulse-dot"></div>
                        <span id="mapInfo">All Infrastructure</span>
                        <button id="mapToggleBtn" onclick="toggleMapLayer()" style="margin-left:10px;background:var(--card-bg);border:1px solid var(--border);border-radius:4px;padding:3px 7px;color:var(--forest);font-size:10px;cursor:pointer;pointer-events:auto;font-family:var(--font-mono);">
                            <i class="fas fa-satellite"></i> Satellite
                        </button>
                    </div>
                    <button class="map-fullscreen-btn" onclick="openFullscreenMap()" title="Open fullscreen map">
                        <i class="fas fa-expand-alt"></i> Fullscreen
                    </button>
                    <div id="map"></div>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
    crossorigin=""></script>

<script>
    /* ════════════════════════════════════
       DATETIME
    ════════════════════════════════════ */
    function updateDateTime() {
        var now = new Date();
        document.getElementById('currentDate').textContent = now.toLocaleDateString('en-US',{weekday:'short',year:'numeric',month:'short',day:'2-digit'});
        document.getElementById('currentTime').textContent = now.toLocaleTimeString('en-US',{hour:'2-digit',minute:'2-digit',second:'2-digit'});
    }
    updateDateTime(); setInterval(updateDateTime, 1000);

    /* ════════════════════════════════════
       SIDEBAR
    ════════════════════════════════════ */
    var dropdownBtn = document.getElementById('dropdownTrigger');
    var dropdownMenu = document.getElementById('dropdownMenu');
    dropdownBtn.addEventListener('click', function(e){
        e.preventDefault();
        dropdownBtn.classList.toggle('active');
        dropdownMenu.style.display = dropdownMenu.style.display==='flex' ? 'none' : 'flex';
    });

    var menuToggle = document.getElementById('menuToggle');
    var sidebar = document.getElementById('sidebar');
    menuToggle.addEventListener('click', function(){ sidebar.classList.toggle('open'); });
    document.addEventListener('click', function(e){
        if(window.innerWidth<=900 && sidebar.classList.contains('open') && !sidebar.contains(e.target) && !menuToggle.contains(e.target)) sidebar.classList.remove('open');
    });

    /* ════════════════════════════════════
       LOGOUT MODAL
    ════════════════════════════════════ */
    var logoutBtn    = document.getElementById('logoutBtn');
    var logoutModal  = document.getElementById('logoutModal');
    var confirmLogout = document.getElementById('confirmLogout');
    var cancelLogout  = document.getElementById('cancelLogout');
    logoutBtn.addEventListener('click', function(){ logoutModal.style.display='flex'; });
    confirmLogout.addEventListener('click', function(){ window.location.href='logout.php'; });
    cancelLogout.addEventListener('click',  function(){ logoutModal.style.display='none'; });
    window.addEventListener('click', function(e){ if(e.target===logoutModal) logoutModal.style.display='none'; });

    /* ════════════════════════════════════
       MESSAGE MODAL
    ════════════════════════════════════ */
    var msgOverlay    = document.getElementById('msgModalOverlay');
    var msgUserTabs   = document.getElementById('msgUserTabs');
    var msgChatArea   = document.getElementById('msgChatArea');
    var msgReplyInput = document.getElementById('msgReplyInput');
    var msgSendBtn    = document.getElementById('msgSendBtn');
    var msgReplyToTag = document.getElementById('msgReplyToTag');
    var msgReplyToName= document.getElementById('msgReplyToName');
    var msgNotifBadge = document.getElementById('msgNotifBadge');

    var activeUserId   = null;
    var activeUserName = null;
    var allConversations = {}; // { userId: { name, initials, messages: [] } }

    /* Open / close */
    document.getElementById('msgBtn').addEventListener('click', function(){
        msgOverlay.classList.add('open');
        loadAllMessages();
    });

    function closeMsgModal() {
        msgOverlay.classList.remove('open');
    }

    /* Close on backdrop click */
    msgOverlay.addEventListener('click', function(e){
        if(e.target === msgOverlay) closeMsgModal();
    });

    /* ESC also closes message modal if fullscreen map isn't open */
    document.addEventListener('keydown', function(e){
        if(e.key==='Escape' || e.keyCode===27){
            if(document.getElementById('mapFullscreenOverlay').classList.contains('active')){
                closeFullscreenMap();
            } else {
                closeMsgModal();
            }
        }
    });

    /* ── Load all messages from server ── */
    function loadAllMessages() {
        msgUserTabs.innerHTML = '<div class="msg-loading"><div class="msg-spinner"></div><span>Loading users…</span></div>';
        var xhr = new XMLHttpRequest();
        xhr.open('GET', 'get_admin_messages.php', true);
        xhr.onload = function(){
            if(xhr.status === 200){
                try {
                    var data = JSON.parse(xhr.responseText);
                    processMessages(data);
                } catch(e) {
                    // Fallback: if legacy HTML response, show in a basic way
                    msgChatArea.innerHTML = '<div style="padding:16px;font-size:13px;color:var(--muted);">'+xhr.responseText+'</div>';
                    msgUserTabs.innerHTML = '<div class="msg-tab-empty">Legacy format</div>';
                }
            }
        };
        xhr.send();
    }

    /* ── Process messages JSON ── */
    /*
      Expected JSON format from get_admin_messages.php:
      [
        {
          "user_id": 5,
          "first_name": "Juan",
          "last_name": "Dela Cruz",
          "messages": [
            { "id": 1, "sender": "user",  "message": "Hello", "created_at": "2025-01-01 10:00:00" },
            { "id": 2, "sender": "admin", "message": "Hi!",   "created_at": "2025-01-01 10:01:00" }
          ],
          "unread_count": 2
        }
      ]
    */
    function processMessages(data) {
        allConversations = {};
        var totalUnread = 0;

        if(!data || !data.length){
            msgUserTabs.innerHTML = '<div class="msg-tab-empty"><i class="fas fa-inbox" style="margin-right:6px;"></i>No conversations yet</div>';
            renderChatEmpty();
            return;
        }

        data.forEach(function(convo){
            var uid = convo.user_id;
            var fname = convo.first_name || 'User';
            var lname = convo.last_name  || '';
            var fullName = fname + (lname ? ' ' + lname : '');
            var initials = (fname.charAt(0) + (lname ? lname.charAt(0) : '')).toUpperCase();
            allConversations[uid] = {
                name: fullName,
                initials: initials,
                messages: convo.messages || [],
                unread: convo.unread_count || 0
            };
            totalUnread += (convo.unread_count || 0);
        });

        /* Update topbar badge */
        if(totalUnread > 0){
            msgNotifBadge.style.display = 'flex';
            msgNotifBadge.textContent = totalUnread > 9 ? '9+' : totalUnread;
        } else {
            msgNotifBadge.style.display = 'none';
        }

        renderUserTabs();

        /* Re-render active conversation if any */
        if(activeUserId && allConversations[activeUserId]){
            renderConversation(activeUserId);
        } else {
            renderSelectPrompt();
        }
    }

    /* ── Render user tab list ── */
    function renderUserTabs(){
        msgUserTabs.innerHTML = '';
        Object.keys(allConversations).forEach(function(uid){
            var convo = allConversations[uid];
            var tab = document.createElement('button');
            tab.className = 'msg-tab-user' + (String(uid)===String(activeUserId) ? ' active' : '');
            tab.dataset.uid = uid;
            tab.innerHTML =
                '<span class="msg-tab-avatar">'+escapeHtml(convo.initials)+'</span>'
                +'<span class="msg-tab-name">'+escapeHtml(convo.name)+'</span>'
                +(convo.unread > 0 ? '<span class="msg-tab-unread">'+convo.unread+'</span>' : '');
            tab.addEventListener('click', function(){ selectUser(uid); });
            msgUserTabs.appendChild(tab);
        });
    }

    /* ── Select user / open conversation ── */
    function selectUser(uid){
        activeUserId   = String(uid);
        activeUserName = allConversations[uid] ? allConversations[uid].name : 'User';

        /* Update tab active state */
        document.querySelectorAll('.msg-tab-user').forEach(function(t){
            t.classList.toggle('active', t.dataset.uid === activeUserId);
        });

        /* Enable reply input */
        msgReplyInput.placeholder = 'Reply to ' + activeUserName + '…';
        msgReplyInput.disabled    = false;
        msgSendBtn.disabled       = false;
        msgReplyToTag.style.display = 'flex';
        msgReplyToName.textContent  = activeUserName;

        renderConversation(activeUserId);
        msgReplyInput.focus();
    }

    /* ── Render chat bubbles ── */
    function renderConversation(uid){
        var convo = allConversations[uid];
        if(!convo || !convo.messages.length){
            msgChatArea.innerHTML = '';
            var empty = document.createElement('div');
            empty.className = 'msg-empty-state';
            empty.innerHTML =
                '<div class="msg-empty-icon"><i class="fas fa-comment-slash"></i></div>'
                +'<h4>No messages yet</h4>'
                +'<p>Send the first reply to <strong>'+escapeHtml(convo ? convo.name : 'this user')+'</strong>.</p>';
            msgChatArea.appendChild(empty);
            return;
        }

        msgChatArea.innerHTML = '';
        var lastDate = null;

        convo.messages.forEach(function(msg){
            var msgDate = msg.created_at ? msg.created_at.split(' ')[0] : null;
            if(msgDate && msgDate !== lastDate){
                lastDate = msgDate;
                var divider = document.createElement('div');
                divider.className = 'msg-date-divider';
                divider.innerHTML = '<span>'+formatDateLabel(msgDate)+'</span>';
                msgChatArea.appendChild(divider);
            }

            var isAdmin = (msg.sender === 'admin');
            var row = document.createElement('div');
            row.className = 'msg-bubble-row ' + (isAdmin ? 'from-admin' : 'from-user');

            var avatarInitials = isAdmin
                ? '<?php echo strtoupper(substr($admin_data['first_name'],0,1).substr($admin_data['last_name'],0,1)); ?>'
                : (convo.initials || '?');

            var senderLabel = isAdmin ? 'You (Admin)' : escapeHtml(convo.name);
            var timeLabel   = msg.created_at ? formatTime(msg.created_at) : '';

            row.innerHTML =
                '<div class="msg-bubble-avatar">'+escapeHtml(avatarInitials)+'</div>'
                +'<div class="msg-bubble-content">'
                +'<span class="msg-bubble-sender">'+senderLabel+'</span>'
                +'<div class="msg-bubble">'+escapeHtml(msg.message)+'</div>'
                +(timeLabel ? '<span class="msg-bubble-time">'+timeLabel+'</span>' : '')
                +'</div>';

            msgChatArea.appendChild(row);
        });

        /* Scroll to bottom */
        msgChatArea.scrollTop = msgChatArea.scrollHeight;
    }

    function renderSelectPrompt(){
        msgChatArea.innerHTML =
            '<div class="msg-select-prompt">'
            +'<div class="msg-select-prompt-icon"><i class="fas fa-comments"></i></div>'
            +'<h4>Select a Conversation</h4>'
            +'<p>Choose a user from the tabs above to view and reply to their messages.</p>'
            +'</div>';
    }

    function renderChatEmpty(){
        msgChatArea.innerHTML =
            '<div class="msg-empty-state">'
            +'<div class="msg-empty-icon"><i class="fas fa-inbox"></i></div>'
            +'<h4>No Messages</h4>'
            +'<p>No user messages have been received yet.</p>'
            +'</div>';
    }

    /* ── Send reply ── */
    function sendReply(){
        var msg = msgReplyInput.value.trim();
        if(!msg || !activeUserId) return;

        /* Optimistically add bubble */
        var now = new Date();
        var tempMsg = {
            id: 'tmp_'+now.getTime(),
            sender: 'admin',
            message: msg,
            created_at: now.toISOString().replace('T',' ').substring(0,19)
        };

        if(allConversations[activeUserId]){
            allConversations[activeUserId].messages.push(tempMsg);
        }

        renderConversation(activeUserId);
        msgReplyInput.value = '';
        msgSendBtn.disabled = true;

        var xhr = new XMLHttpRequest();
        xhr.open('POST', 'admin_send_message.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onload = function(){
            msgSendBtn.disabled = false;
            if(xhr.status === 200){
                /* Reload fresh from server after short delay */
                setTimeout(loadAllMessages, 300);
            }
        };
        xhr.onerror = function(){ msgSendBtn.disabled = false; };
        xhr.send('user_id='+encodeURIComponent(activeUserId)+'&message='+encodeURIComponent(msg));
    }

    /* Allow Enter key to send */
    msgReplyInput.addEventListener('keydown', function(e){
        if(e.key === 'Enter' && !e.shiftKey){
            e.preventDefault();
            if(!msgSendBtn.disabled) sendReply();
        }
    });

    /* ── Poll for new messages every 15s when modal is open ── */
    var msgPollInterval = null;

    document.getElementById('msgBtn').addEventListener('click', function(){
        if(msgPollInterval) clearInterval(msgPollInterval);
        msgPollInterval = setInterval(function(){
            if(msgOverlay.classList.contains('open')) loadAllMessages();
        }, 15000);
    });

    /* Stop polling when closed */
    var origClose = closeMsgModal;
    closeMsgModal = function(){
        origClose();
        if(msgPollInterval){ clearInterval(msgPollInterval); msgPollInterval = null; }
    };

    /* ── Helpers ── */
    function escapeHtml(text){
        if(!text && text !== 0) return '';
        return String(text).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;');
    }

    function formatDateLabel(dateStr){
        if(!dateStr) return '';
        var d = new Date(dateStr + 'T00:00:00');
        var today = new Date(); today.setHours(0,0,0,0);
        var yest  = new Date(today); yest.setDate(today.getDate()-1);
        if(d.getTime()===today.getTime()) return 'Today';
        if(d.getTime()===yest.getTime())  return 'Yesterday';
        return d.toLocaleDateString('en-US',{month:'short',day:'numeric',year:'numeric'});
    }

    function formatTime(datetimeStr){
        if(!datetimeStr) return '';
        var d = new Date(datetimeStr.replace(' ','T'));
        return d.toLocaleTimeString('en-US',{hour:'2-digit',minute:'2-digit'});
    }

    /* ════════════════════════════════════
       PHP → JS DATA
    ════════════════════════════════════ */
    var mapData = <?php
        $data = [];
        if ($mapApps && $mapApps->num_rows > 0) {
            while ($row = $mapApps->fetch_assoc()) {
                $data[] = ['id'=>$row['id'],'ref'=>$row['reference_number'],'type'=>$row['building_type'],'location'=>$row['project_location'],'status'=>$row['status'],'name'=>$row['first_name'].' '.$row['last_name'],'date'=>date('M d, Y',strtotime($row['submitted_at']))];
            }
        }
        echo json_encode($data);
    ?>;

    var infraData = <?php
        $infra = [];
        if ($infraPolys && $infraPolys->num_rows > 0) {
            while ($row = $infraPolys->fetch_assoc()) {
                $infra[] = ['id'=>$row['id'],'pending_app_id'=>$row['pending_app_id'],'approved_app_id'=>$row['approved_app_id'],'orig_app_id'=>$row['orig_app_id'],'folder_id'=>$row['folder_id'],'name'=>$row['name'],'type'=>$row['infrastructure_type'],'description'=>$row['description'],'coords'=>json_decode($row['coordinates']),'street'=>$row['street']??'','barangay'=>$row['barangay']??'','city_municipality'=>$row['city_municipality']??'Pontevedra','photo'=>$row['photo']??'','reference_number'=>$row['reference_number'],'project_name'=>$row['project_name'],'project_location'=>$row['project_location'],'building_type'=>$row['building_type'],'status'=>$row['status'],'submitted_at'=>$row['submitted_at'],'estimated_cost'=>$row['estimated_cost'],'owner_name'=>$row['owner_name'],'num_floors'=>$row['num_floors'],'first_name'=>$row['first_name'],'middle_name'=>$row['middle_name'],'last_name'=>$row['last_name'],'email'=>$row['email'],'phone'=>$row['phone'],'address'=>$row['address'],'engineer_name'=>$row['engineer_name'],'inspector_name'=>$row['inspector_name'],'assessment_fee'=>$row['assessment_fee'],'permit_number'=>$row['permit_number'],'approved_date'=>$row['approved_date'],'additional_remarks'=>$row['additional_remarks'],'area_sqm'=>$row['area_sqm']];
            }
        }
        echo json_encode($infra);
    ?>;

    /* ════════════════════════════════════
       MAP STATE
    ════════════════════════════════════ */
    var map = null, fsMap = null;
    var infraPolygons = [], fsInfraPolygons = [];
    var currentFilter = 'all', fsCurrentFilter = 'all';

    function getInfraColor(type) {
        var c = {residential:'#1e6e35',commercial:'#d4a017',industrial:'#9b1c1c',institutional:'#8b5cf6',hybrid:'#ec4899'};
        return c[(type||'').toLowerCase()] || '#6b7280';
    }

    function makeOsm() { return L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'&copy; OpenStreetMap',maxZoom:19}); }
    function makeSat() { return L.tileLayer('http://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',{attribution:'&copy; Esri',maxZoom:18}); }

    function ipToggle(id) { var el=document.getElementById(id); if(el) el.classList.toggle('open'); }

    function ipRow(label, value, extraClass, fullWidth) {
        if (!value && value !== 0) return '';
        return '<div class="ip-cell'+(fullWidth?' full':'')+'"><span class="ip-lbl">'+label+'</span><span class="ip-val'+(extraClass?' '+extraClass:'')+'">'+value+'</span></div>';
    }

    function ipSection(uid, iconClass, title, bodyHtml) {
        return '<div class="ip-acc" id="'+uid+'">'
            +'<button class="ip-acc-btn" onclick="ipToggle(\''+uid+'\')">'
            +'<span class="ip-acc-icon"><i class="'+iconClass+'"></i></span>'+title
            +'<span class="ip-acc-arrow"><i class="fas fa-chevron-down" style="font-size:7px;"></i></span>'
            +'</button><div class="ip-acc-body"><div class="ip-grid">'+bodyHtml+'</div></div></div>';
    }

    function buildPopupContent(infra, suffix) {
        suffix = suffix || '';
        var color = getInfraColor(infra.type);
        var statusClass='ip-badge-pending', statusIcon='fas fa-hourglass-half';
        if (infra.status) {
            var sl = infra.status.toLowerCase();
            if (sl==='approved') { statusClass='ip-badge-approved'; statusIcon='fas fa-check'; }
            if (sl==='rejected') { statusClass='ip-badge-rejected'; statusIcon='fas fa-times'; }
        }
        var header =
            '<div class="ip-header">'
            +'<div class="ip-dot" style="background:'+color+';box-shadow:0 0 6px '+color+';"></div>'
            +'<div style="flex:1;min-width:0;">'
            +'<div class="ip-title">'+escapeHtml(infra.name||infra.project_name||'Unnamed Infrastructure')+'</div>'
            +'<div class="ip-ref">Polygon #'+infra.id+(infra.reference_number?' &nbsp;&middot;&nbsp; '+escapeHtml(infra.reference_number):'')+'</div>'
            +'<div class="ip-badges">'
            +(infra.building_type?'<span class="ip-badge ip-badge-type"><i class="fas fa-building" style="font-size:8px;"></i> '+escapeHtml(infra.building_type)+'</span>':'')
            +(infra.area_sqm?'<span class="ip-badge ip-badge-type"><i class="fas fa-ruler-combined" style="font-size:8px;"></i> '+parseFloat(infra.area_sqm).toLocaleString()+' sqm</span>':'')
            +(infra.status?'<span class="ip-badge '+statusClass+'"><i class="'+statusIcon+'" style="font-size:8px;"></i> '+escapeHtml(infra.status)+'</span>':'')
            +'</div></div></div>';

        var photoHtml = '';
        if (infra.photo) {
            var src = infra.photo.startsWith('data:') ? infra.photo : 'data:image/jpeg;base64,'+infra.photo;
            photoHtml = '<div class="ip-photo-wrap"><img class="ip-photo" src="'+src+'" alt="Site photo"><div class="ip-photo-overlay"></div><div class="ip-photo-label"><i class="fas fa-camera" style="font-size:8px;margin-right:3px;"></i>Site photo</div></div>';
        }

        var fullName = [infra.first_name,infra.middle_name,infra.last_name].filter(Boolean).map(escapeHtml).join(' ');
        var personalBody =
            (fullName?'<div class="ip-cell full"><span class="ip-lbl">Full name</span><span class="ip-val">'+fullName+'</span></div>':'<div class="ip-cell full"><span class="ip-empty">No applicant data</span></div>')
            +(infra.email?'<div class="ip-cell"><span class="ip-lbl">Email</span><span class="ip-val"><a href="mailto:'+escapeHtml(infra.email)+'">'+escapeHtml(infra.email)+'</a></span></div>':'')
            +ipRow('Phone',escapeHtml(infra.phone))
            +ipRow('Address',escapeHtml(infra.address),'',true);

        var appBody =
            ipRow('Reference no.',escapeHtml(infra.reference_number),'mono',true)
            +ipRow('Project name',escapeHtml(infra.project_name))
            +ipRow('Owner',escapeHtml(infra.owner_name))
            +ipRow('Location',escapeHtml(infra.project_location),'',true)
            +(infra.submitted_at?ipRow('Submitted',new Date(infra.submitted_at).toLocaleDateString('en-US',{year:'numeric',month:'short',day:'numeric'})):'');

        var locParts = [infra.street,infra.barangay,infra.city_municipality].filter(Boolean);
        var locBody = locParts.length
            ? '<div class="ip-cell full"><span class="ip-lbl">Street</span><span class="ip-val">'+escapeHtml(infra.street||'—')+'</span></div>'
              +ipRow('Barangay',escapeHtml(infra.barangay))
              +ipRow('Municipality',escapeHtml(infra.city_municipality))
              +'<div class="ip-cell full"><span class="ip-lbl">Province / Region</span><span class="ip-val">Western Visayas 6105, Philippines</span></div>'
            : '<div class="ip-cell full"><span class="ip-empty">No address data available</span></div>';

        var assessBody =
            (infra.permit_number?'<div class="ip-cell full"><span class="ip-lbl">Permit no.</span><span class="ip-val mono">'+escapeHtml(infra.permit_number)+'</span></div>':'<div class="ip-cell full"><span class="ip-empty">Not yet approved</span></div>')
            +(infra.assessment_fee?ipRow('Assessment fee','&#8369;'+parseFloat(infra.assessment_fee).toLocaleString(),'money'):'')
            +(infra.approved_date?ipRow('Approved',new Date(infra.approved_date+'T00:00:00').toLocaleDateString('en-US',{year:'numeric',month:'short',day:'numeric'})):'')
            +ipRow('Engineer',escapeHtml(infra.engineer_name))
            +ipRow('Inspector',escapeHtml(infra.inspector_name))
            +(infra.additional_remarks?'<div class="ip-cell full"><span class="ip-lbl">Remarks</span><span class="ip-val" style="font-style:italic;font-size:10px;color:rgba(26,18,8,0.5);">'+escapeHtml(infra.additional_remarks)+'</span></div>':'');

        var uid = 'ip'+infra.id+suffix;
        var viewLink = (infra.pending_app_id||infra.approved_app_id)
            ?'<a class="ip-view-link" href="view_application_details.php?id='+(infra.pending_app_id||infra.approved_app_id)+'&from=record_management'+(infra.folder_id?'&folder='+infra.folder_id:'')+'">View application <i class="fas fa-external-link-alt" style="font-size:8px;"></i></a>'
            :'<span style="font-size:9px;color:rgba(26,18,8,0.4);">No linked application</span>';

        return header+photoHtml
            +'<div class="ip-sections">'
            +ipSection(uid+'-personal','fas fa-user','Personal information',personalBody)
            +ipSection(uid+'-app','fas fa-file-alt','Application details',appBody)
            +ipSection(uid+'-loc','fas fa-map-marker-alt','Infrastructure location',locBody)
            +ipSection(uid+'-assess','fas fa-clipboard-check','Assessment &amp; engineer info',assessBody)
            +'</div>'
            +'<div class="ip-footer"><span class="ip-footer-id">Polygon ID: '+infra.id+'</span>'+viewLink+'</div>';
    }

    function addPolygonTo(infra, mapInst, polyArr, suffix) {
        if (!infra.coords || !infra.coords.length) return;
        var color = getInfraColor(infra.type);
        var poly = L.polygon(infra.coords, {color:color,fillColor:color,fillOpacity:0.35,weight:2}).addTo(mapInst);
        poly.bindPopup(buildPopupContent(infra, suffix), {maxWidth:360,className:''});
        polyArr.push(poly);
    }

    function fitMap(mapInst, polyArr) {
        if (!polyArr.length) return;
        mapInst.fitBounds(L.featureGroup(polyArr).getBounds().pad(0.1));
    }

    /* ── Normal map ── */
    function clearInfra() { infraPolygons.forEach(function(p){map.removeLayer(p);}); infraPolygons=[]; }

    function showAllInfra() {
        if (!map) { initMap(); return; }
        clearInfra();
        var el = document.getElementById('mapInfo');
        if (el) el.textContent = infraData.length ? 'All Infrastructure ('+infraData.length+')' : 'No infrastructure yet';
        infraData.forEach(function(i){ addPolygonTo(i,map,infraPolygons,''); });
        fitMap(map, infraPolygons);
    }

    function filterBuildingType(type) {
        initMap(); clearInfra();
        var filtered = infraData.filter(function(i){ return (i.type||'').toLowerCase()===type.toLowerCase(); });
        var label = type.charAt(0).toUpperCase()+type.slice(1);
        document.getElementById('mapInfo').textContent = label+' ('+filtered.length+')';
        if (!filtered.length) { alert('No infrastructure found for type: '+label); showAllInfra(); return; }
        filtered.forEach(function(i){ addPolygonTo(i,map,infraPolygons,''); });
        fitMap(map, infraPolygons);
    }

    function handleFilter(type, btn) {
        currentFilter = type;
        document.querySelectorAll('.filter-row .filter-btn').forEach(function(b){ b.classList.remove('active'); });
        btn.classList.add('active');
        if (type==='all') showAllInfra(); else filterBuildingType(type);
    }

    function toggleMapLayer() {
        if (!map||!map.baseLayers) return;
        if (map.currentBaseLayer==='osm') {
            map.removeLayer(map.baseLayers.osm); map.baseLayers.satellite.addTo(map);
            map.currentBaseLayer='satellite';
            document.getElementById('mapToggleBtn').innerHTML='<i class="fas fa-map"></i> Map';
            localStorage.setItem('mapLayer','satellite');
        } else {
            map.removeLayer(map.baseLayers.satellite); map.baseLayers.osm.addTo(map);
            map.currentBaseLayer='osm';
            document.getElementById('mapToggleBtn').innerHTML='<i class="fas fa-satellite"></i> Satellite';
            localStorage.setItem('mapLayer','osm');
        }
    }
    function loadGeoJsonLayers() {

        // PONTEVEDRA MUNICIPAL BOUNDARY
        fetch('static/geojson/pontevedra_boundary.geojson')
        .then(res => res.json())
        .then(data => {

            L.geoJSON(data, {
                style: {
                    color: '#14532d',
                    weight: 3,
                    fillOpacity: 0.05
                }
            }).addTo(map);

        });
        fetch('static/geojson/pontevedra_landuse.geojson')
        .then(res => res.json())
        .then(data => {

            L.geoJSON(data, {

                style: function(feature) {

                    let landType = (
                        feature.properties.land_type || ''
                    ).toLowerCase();

                    let fillColor = '#22c55e'; // default green

                    // RESIDENTIAL = LIGHT BLUE
                    if (landType === 'residential') {
                        fillColor = '#7dd3fc';
                    }

                    // COMMERCIAL = LIGHT ORANGE
                    else if (landType === 'commercial') {
                        fillColor = '#fdba74';
                    }

                    // AGRICULTURAL = GREEN
                    else if (landType === 'agricultural') {
                        fillColor = '#86efac';
                    }

                    return {
                        color: fillColor,
                        fillColor: fillColor,
                        weight: 2,
                        fillOpacity: 0.35
                    };

                },

                onEachFeature: function(feature, layer) {

                    let landType = feature.properties.land_type || 'Unknown';

                    layer.bindPopup(
                        '<b>Land Type:</b> ' + landType
                    );

                }

            }).addTo(map);

        });

        // BARANGAY BOUNDARIES
        fetch('static/geojson/pontevedra_barangays.geojson')
        .then(res => res.json())
        .then(data => {

            L.geoJSON(data, {

                style: function(feature) {

                    return {
                        color: '#166534',
                        weight: 1,
                        fillColor: '#22c55e',
                        fillOpacity: 0.15
                    };

                },

                onEachFeature: function(feature, layer) {

                    if(feature.properties) {

                        layer.bindPopup(
                            '<b>Barangay:</b> '
                            + (feature.properties.name || 'Unknown')
                        );

                    }

                }

            }).addTo(map);

        });

    }
    function loadFsGeoJsonLayers() {

        fetch('static/geojson/pontevedra_boundary.geojson')
        .then(res => res.json())
        .then(data => {

            L.geoJSON(data, {
                style: {
                    color: '#14532d',
                    weight: 3,
                    fillOpacity: 0.05
                }
            }).addTo(fsMap);

        });

        fetch('static/geojson/pontevedra_landuse.geojson')
        .then(res => res.json())
        .then(data => {

            L.geoJSON(data, {
                style: {
                    color: '#065f46',
                    weight: 1,
                    fillOpacity: 0.08
                }
            }).addTo(fsMap);

        });

        fetch('static/geojson/pontevedra_barangays.geojson')
        .then(res => res.json())
        .then(data => {

            L.geoJSON(data, {

                style: function(feature) {

                    return {
                        color: '#166534',
                        weight: 1,
                        fillColor: '#22c55e',
                        fillOpacity: 0.15
                    };

                }

            }).addTo(fsMap);

        });

    }

    function initMap() {
        if (map) return;
        map = L.map('map').setView([10.3678,122.8703],13);
        var osmL=makeOsm(), satL=makeSat();
        var saved = localStorage.getItem('mapLayer')||'osm';
        if (saved==='satellite') { satL.addTo(map); map.currentBaseLayer='satellite'; document.getElementById('mapToggleBtn').innerHTML='<i class="fas fa-map"></i> Map'; }
        else { osmL.addTo(map); map.currentBaseLayer='osm'; }
        map.baseLayers = {osm:osmL, satellite:satL};
        loadGeoJsonLayers();
        showAllInfra();
    }

    /* ── Fullscreen map ── */
    function clearFsInfra() { fsInfraPolygons.forEach(function(p){fsMap.removeLayer(p);}); fsInfraPolygons=[]; }

    function showAllFsInfra() {
        clearFsInfra();
        var el = document.getElementById('fsMapInfo');
        if (el) el.textContent = infraData.length ? 'All Infrastructure ('+infraData.length+')' : 'No infrastructure yet';
        infraData.forEach(function(i){ addPolygonTo(i,fsMap,fsInfraPolygons,'-fs'); });
        fitMap(fsMap, fsInfraPolygons);
    }

    function filterFsBuildingType(type) {
        clearFsInfra();
        var filtered = infraData.filter(function(i){ return (i.type||'').toLowerCase()===type.toLowerCase(); });
        var label = type.charAt(0).toUpperCase()+type.slice(1);
        document.getElementById('fsMapInfo').textContent = label+' ('+filtered.length+')';
        if (!filtered.length) { alert('No infrastructure found for type: '+label); showAllFsInfra(); return; }
        filtered.forEach(function(i){ addPolygonTo(i,fsMap,fsInfraPolygons,'-fs'); });
        fitMap(fsMap, fsInfraPolygons);
    }

    function handleFsFilter(type, btn) {
        fsCurrentFilter = type;
        document.querySelectorAll('.fsmap-filterbar .filter-btn').forEach(function(b){ b.classList.remove('active'); });
        btn.classList.add('active');
        if (type==='all') showAllFsInfra(); else filterFsBuildingType(type);
    }

    function toggleFsMapLayer() {
        if (!fsMap||!fsMap.baseLayers) return;
        var btn = document.getElementById('fsMapLayerBtn');
        if (fsMap.currentBaseLayer==='osm') {
            fsMap.removeLayer(fsMap.baseLayers.osm); fsMap.baseLayers.satellite.addTo(fsMap);
            fsMap.currentBaseLayer='satellite'; btn.innerHTML='<i class="fas fa-map"></i> Map';
        } else {
            fsMap.removeLayer(fsMap.baseLayers.satellite); fsMap.baseLayers.osm.addTo(fsMap);
            fsMap.currentBaseLayer='osm'; btn.innerHTML='<i class="fas fa-satellite"></i> Satellite';
        }
    }

    function initFsMap() {
        if (fsMap) { fsMap.invalidateSize(); return; }
        fsMap = L.map('mapFullscreen').setView([10.3678,122.8703],13);
        var osmL=makeOsm(), satL=makeSat();
        var saved = localStorage.getItem('mapLayer')||'osm';
        if (saved==='satellite') {
            satL.addTo(fsMap); fsMap.currentBaseLayer='satellite';
            document.getElementById('fsMapLayerBtn').innerHTML='<i class="fas fa-map"></i> Map';
        } else { osmL.addTo(fsMap); fsMap.currentBaseLayer='osm'; }
        fsMap.baseLayers = {osm:osmL, satellite:satL};
        loadFsGeoJsonLayers();
        showAllFsInfra();
    }

    function openFullscreenMap() {
        document.getElementById('mapFullscreenOverlay').classList.add('active');
        document.body.style.overflow = 'hidden';
        setTimeout(function(){
            initFsMap(); fsMap.invalidateSize();
            document.querySelectorAll('.fsmap-filterbar .filter-btn').forEach(function(b){ b.classList.remove('active'); });
            var syncBtn = document.getElementById('fs-btn-'+fsCurrentFilter);
            if (syncBtn) syncBtn.classList.add('active');
        }, 80);
    }

    function closeFullscreenMap() {
        document.getElementById('mapFullscreenOverlay').classList.remove('active');
        document.body.style.overflow = '';
    }

    document.addEventListener('DOMContentLoaded', initMap);
</script>

</body>
</html>