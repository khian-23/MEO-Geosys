<?php
session_start();

// Protect page: only logged-in users can view About page
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_role = isset($_SESSION['role']) ? htmlspecialchars($_SESSION['role']) : 'User';
$user_name = isset($_SESSION['name']) ? htmlspecialchars($_SESSION['name']) : 'Officer';

// Get admin full name if role is admin (for display in sidebar status, optional)
$admin_name = $user_name;
if (isset($_SESSION['user_id']) && strtolower(trim($user_role)) === 'admin') {
    include 'db.php';
    $stmt = $conn->prepare("SELECT first_name, middle_name, last_name FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        $admin_name = $row['first_name'] . ' ' . ($row['middle_name'] ? $row['middle_name'] . ' ' : '') . $row['last_name'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>MEO GeoSys — About Us</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Outfit:wght@300;400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            /* Logo-derived palette */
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

        /* SIDEBAR */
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

        .dropdown-btn { 
            background: transparent; 
            border: none; 
            width: 100%; 
            cursor: pointer; 
            color: var(--muted); 
            transition: all 0.2s;
            display: flex; align-items: center; gap: 12px;
            padding: 11px 14px;
            border-radius: var(--radius-md);
            font-size: 13px;
            font-weight: 500;
            font-family: var(--font-body);
        }

        .dropdown-btn:hover { 
            background: var(--forest-pale); 
            color: var(--forest-deep);
        }

        .dropdown-btn.active { 
            background: linear-gradient(135deg, var(--forest-pale), rgba(212,160,23,0.08)); 
            color: var(--forest-deep);
            border-left: 3px solid var(--gold);
        }

        .dropdown-btn i.fa-chevron-down {
            margin-left: auto;
            font-size: 10px;
            color: var(--muted);
            transition: transform 0.2s;
        }

        .dropdown-btn.active i.fa-chevron-down {
            transform: rotate(180deg);
            color: var(--forest);
        }

        .dropdown-container { 
            display: none; 
            margin-left: 32px; 
            margin-top: 4px; 
            flex-direction: column; 
            gap: 4px; 
        }

        .dropdown-container a { 
            padding: 8px 14px; 
            font-size: 12px; 
            color: var(--muted); 
            text-decoration: none; 
            border-radius: var(--radius-sm); 
            transition: 0.2s;
            display: flex; align-items: center; gap: 10px;
        }

        .dropdown-container a:hover { 
            background: rgba(212,160,23,0.1); 
            color: var(--forest-deep);
        }

        .dropdown-container a.active { 
            background: var(--gold-pale); 
            color: var(--forest-deep);
            border-left: 2px solid var(--gold);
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

        .status-title::before {
            left: calc(50% - 50px);
        }

        .status-title::after {
            right: calc(50% - 50px);
            background: linear-gradient(90deg, var(--border-gold), transparent);
        }

        .status-rows { 
            display: flex; flex-direction: column; gap: 10px; 
            margin-bottom: 18px;
            position: relative;
            z-index: 1;
        }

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

        .sb-dot.green { 
            background: var(--forest-light); 
            color: var(--forest-light);
            animation-delay: 0s; 
        }
        
        .sb-dot.gold { 
            background: var(--gold); 
            color: var(--gold);
            animation-delay: 0.7s; 
        }
        
        .sb-dot.crimson { 
            background: var(--crimson); 
            color: var(--crimson);
            animation-delay: 1.3s; 
        }

        .status-row span { 
            font-size: 10px; 
            font-family: var(--font-mono); 
            color: var(--muted);
            letter-spacing: 0.06em;
            font-weight: 500;
        }

        .status-divider {
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 16px 0;
            gap: 8px;
            opacity: 0.4;
        }

        .status-divider::before,
        .status-divider::after {
            content: '';
            width: 30px;
            height: 1px;
            background: linear-gradient(90deg, transparent, var(--border-gold));
        }

        .status-divider-icon {
            font-size: 8px;
            color: var(--gold);
        }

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
            left: 50%;
            top: -5px;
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

        .modal { 
            display: none; 
            position: fixed; top: 0; left: 0; 
            width: 100%; height: 100%; 
            background: rgba(26,18,8,0.6); 
            backdrop-filter: blur(8px); 
            z-index: 1000; 
            align-items: center; justify-content: center; 
        }

        .modal-content { 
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

        @keyframes slideDown { 
            from { transform: translateY(-30px); opacity: 0; } 
            to { transform: translateY(0); opacity: 1; } 
        }

        .modal-content i { 
            font-size: 42px; 
            color: var(--crimson); 
            margin-bottom: 14px; 
        }

        .modal-content h3 { 
            font-family: var(--font-display);
            font-size: 22px; 
            margin-bottom: 10px; 
            color: var(--forest-deep);
            font-weight: 700;
        }

        .modal-content p { 
            color: var(--muted); 
            margin-bottom: 22px;
            font-size: 13px;
            line-height: 1.6;
        }

        .modal-buttons { 
            display: flex; gap: 10px; justify-content: center; 
        }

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

        .modal-btn-confirm { 
            background: linear-gradient(135deg, var(--crimson), var(--crimson-mid)); 
            color: white;
        }

        .modal-btn-confirm:hover { 
            transform: translateY(-1px); 
            box-shadow: 0 4px 12px rgba(155,28,28,0.3);
        }

        .modal-btn-cancel { 
            background: var(--card-bg); 
            border: 1px solid var(--border); 
            color: var(--forest-deep);
        }

        .modal-btn-cancel:hover { 
            background: var(--forest-pale); 
        }

        .container { padding: 28px; max-width: 1400px; }

        /* About content cards */
        .card {
            background: var(--card-bg);
            border: 1px solid var(--border-gold);
            border-radius: var(--radius-xl);
            padding: 28px;
            margin-bottom: 28px;
            transition: all 0.25s;
            backdrop-filter: blur(4px);
        }

        .card:hover {
            border-color: var(--border-strong);
            background: var(--card-hover);
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(26,92,46,0.08);
        }

        .card h1 {
            font-family: var(--font-display);
            font-size: 28px;
            font-weight: 700;
            color: var(--forest-deep);
            margin-bottom: 16px;
            letter-spacing: -0.01em;
        }

        .card h1 span {
            color: var(--gold);
        }

        h2 {
            font-family: var(--font-display);
            font-size: 22px;
            font-weight: 700;
            color: var(--forest-deep);
            margin: 24px 0 16px 0;
            border-left: 4px solid var(--gold);
            padding-left: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        h3 {
            font-family: var(--font-display);
            font-size: 18px;
            font-weight: 600;
            color: var(--forest-mid);
            margin: 20px 0 12px 0;
        }

        p {
            color: var(--ink-soft);
            line-height: 1.7;
            margin-bottom: 1rem;
            font-size: 14px;
        }

        .grid-2col {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 24px;
            margin: 24px 0;
        }

        .service-card {
            background: rgba(255,255,255,0.4);
            border-radius: var(--radius-lg);
            padding: 24px;
            border: 1px solid var(--border);
            transition: 0.2s;
        }

        .service-card:hover {
            border-color: var(--border-gold);
            background: rgba(255,255,255,0.6);
        }

        .service-card > i {
            font-size: 28px;
            color: var(--forest);
            margin-bottom: 16px;
            display: block;
        }

        .service-card h4 {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 10px;
            color: var(--forest-deep);
        }

        .stat-item {
            background: rgba(255,255,255,0.4);
            border-radius: var(--radius-lg);
            padding: 20px;
            border: 1px solid var(--border);
        }

        .stat-number {
            font-size: 28px;
            font-weight: 700;
            font-family: var(--font-mono);
            color: var(--gold);
        }

        hr {
            border: none;
            border-top: 1px solid var(--border-gold);
            margin: 24px 0;
        }

        footer {
            text-align: center;
            padding: 20px;
            font-size: 11px;
            color: var(--muted);
            border-top: 1px solid var(--border-gold);
            margin-top: 40px;
            font-family: var(--font-mono);
            letter-spacing: 0.04em;
        }

        /* Responsive */
        @media (max-width: 900px) {
            .sidebar { 
                transform: translateX(-100%); 
                position: fixed; z-index: 1000; 
                width: 260px;
                box-shadow: 4px 0 24px rgba(26,92,46,0.15);
            }

            .sidebar.open { transform: translateX(0); }

            .main-content { margin-left: 0 !important; }

            .menu-toggle { 
                display: flex; align-items: center; justify-content: center;
            }

            .topbar { padding: 12px 18px; }

            .container { padding: 18px; }

            .datetime-display { display: none; }

            .card h1 { font-size: 24px; }
            h2 { font-size: 20px; }
        }

        @media (max-width: 600px) {
            .user-area { gap: 8px; }
            .admin-badge { display: none; }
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

<div class="app">

    <!-- SIDEBAR (exactly as in admin_home) -->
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
            <a href="admin_home.php" class="nav-item"><i class="fas fa-home"></i> Homepage</a>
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
            <a href="about_us.php" class="nav-item active"><i class="fas fa-info-circle"></i> About Us</a>
        </div>

        <div class="sidebar-status">
            <div class="status-title">System Status</div>
            <div class="status-rows">
                <div class="status-row"><div class="sb-dot green"></div><span>GeoSys Online</span></div>
                <div class="status-row"><div class="sb-dot gold"></div><span>DB Connected</span></div>
                <div class="status-row"><div class="sb-dot crimson"></div><span>Map Sync Active</span></div>
            </div>

            <div class="status-divider">
                <span class="status-divider-icon">✦</span>
            </div>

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
                <div class="admin-badge"><i class="fas fa-shield-alt"></i> <?= ucfirst($user_role) ?> access</div>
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

            <!-- Hero Section -->
            <div class="card">
                <h1>About <span>Municipal Engineering Office</span></h1>
                <p>Welcome, <?= htmlspecialchars($user_name) ?> — you are viewing the institutional profile of the MEO GeoSys platform. Our office is dedicated to delivering resilient, sustainable, and community‑centered infrastructure across the municipality.</p>
                <p>Established in 1987, the Municipal Engineering Office (MEO) has been the backbone of public works, ensuring that roads, bridges, drainage systems, and public buildings meet national standards while serving the needs of over 65,000 residents.</p>
            </div>

            <!-- Mission & Vision -->
            <div class="grid-2col">
                <div class="card">
                    <i class="fas fa-bullseye" style="font-size:28px;color:var(--forest);margin-bottom:12px;display:inline-block;"></i>
                    <h3>Our Mission</h3>
                    <p>To plan, design, construct, and maintain high‑quality public infrastructure that fosters economic growth, ensures public safety, and enhances the quality of life for every citizen — using innovative engineering solutions and transparent governance.</p>
                </div>
                <div class="card">
                    <i class="fas fa-eye" style="font-size:28px;color:var(--forest);margin-bottom:12px;display:inline-block;"></i>
                    <h3>Our Vision</h3>
                    <p>A smart, climate‑resilient municipality where modern engineering and digital systems work seamlessly to provide accessible, safe, and sustainable public works for generations to come.</p>
                </div>
            </div>

            <!-- Core Values -->
            <div class="card">
                <h2><i class="fas fa-gem"></i> Core Values</h2>
                <div class="grid-2col">
                    <div><strong style="color:var(--forest);">🔹 Integrity</strong><br>Uncompromising honesty in procurement, project execution, and public service.</div>
                    <div><strong style="color:var(--forest);">🔹 Excellence</strong><br>Continuous improvement through modern engineering standards and digital innovation.</div>
                    <div><strong style="color:var(--forest);">🔹 Collaboration</strong><br>Working hand‑in‑hand with local government units, contractors, and communities.</div>
                    <div><strong style="color:var(--forest);">🔹 Sustainability</strong><br>Eco‑friendly designs, disaster risk reduction, and long‑term resource efficiency.</div>
                </div>
            </div>

            <!-- Services Offered -->
            <div class="card">
                <h2><i class="fas fa-cogs"></i> Key Services & Responsibilities</h2>
                <div class="grid-2col">
                    <div class="service-card">
                        <i class="fas fa-road"></i>
                        <h4>Infrastructure Planning</h4>
                        <p>Annual and medium‑term investment plans for roads, bridges, flood control, and public markets. Feasibility studies and engineering designs.</p>
                    </div>
                    <div class="service-card">
                        <i class="fas fa-file-signature"></i>
                        <h4>Building Permit & Inspection</h4>
                        <p>Issuance of building permits, certificates of occupancy, and structural inspections to ensure compliance with the National Building Code.</p>
                    </div>
                    <div class="service-card">
                        <i class="fas fa-drafting-compass"></i>
                        <h4>Project Management & Supervision</h4>
                        <p>End‑to‑end contract administration, site supervision, quality assurance, and progress monitoring of all municipal infrastructure projects.</p>
                    </div>
                    <div class="service-card">
                        <i class="fas fa-chart-line"></i>
                        <h4>Asset Management</h4>
                        <p>Inventory and condition assessment of public assets: roads, drainage, government buildings, and equipment.</p>
                    </div>
                    <div class="service-card">
                        <i class="fas fa-hard-hat"></i>
                        <h4>Technical Assistance</h4>
                        <p>Advisory services to barangays, homeowners, and private developers on engineering standards, flood prevention, and geotechnical concerns.</p>
                    </div>
                    <div class="service-card">
                        <i class="fas fa-database"></i>
                        <h4>GeoSys Digital Portal</h4>
                        <p>Our integrated online system for permit applications, requirements submission, project tracking, and public information – available 24/7.</p>
                    </div>
                </div>
            </div>

            <!-- Statistics & Achievements -->
            <div class="card">
                <h2><i class="fas fa-chart-simple"></i> Office Milestones</h2>
                <div class="grid-2col">
                    <div class="stat-item">
                        <div class="stat-number">187+ km</div>
                        <div style="color:var(--muted);margin-top:6px;">Road network maintained (2025)</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number">34</div>
                        <div style="color:var(--muted);margin-top:6px;">Bridges constructed / retrofitted</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number">1,280+</div>
                        <div style="color:var(--muted);margin-top:6px;">Building permits issued last year</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number">₱142M</div>
                        <div style="color:var(--muted);margin-top:6px;">Annual infrastructure budget</div>
                    </div>
                </div>
                <p style="margin-top:20px;">Since 2020, MEO has digitized 92% of its permitting process, reduced processing time by 45%, and implemented a GIS‑based asset management system. Our engineering team consists of licensed civil engineers, architects, and project managers committed to excellence.</p>
            </div>

            <!-- Leadership & Team -->
            <div class="card">
                <h2><i class="fas fa-users"></i> Meet the Engineering Team</h2>
                <p><strong style="color:var(--forest);">Engr. Michael Dela Cruz</strong> — Municipal Engineer / Department Head (20+ years of experience in public infrastructure).<br>
                <strong style="color:var(--forest);">Arch. Sofia Ramirez</strong> — Assistant Municipal Engineer / Building Official.<br>
                <strong style="color:var(--forest);">Engr. James Rivera</strong> — Project Development Officer III.<br>
                <strong style="color:var(--forest);">Engr. Liza Mendoza</strong> — Quality Assurance & Safety Inspector.<br>
                <strong style="color:var(--forest);">Ms. Carmela Torres</strong> — Administrative & Permit Coordinator.<br>
                <em>... plus a dedicated team of technical staff, draftspersons, and field inspectors.</em></p>
                <p>We conduct monthly community dialogues and technical workshops to ensure transparency and public participation in all major infrastructure initiatives.</p>
            </div>

            <!-- Contact & Location -->
            <div class="card">
                <h2><i class="fas fa-map-marker-alt"></i> Visit Our Office</h2>
                <p><strong style="color:var(--forest);">Address:</strong> Municipal Hall Building, Poblacion Zone 2, Pontevedra, Negros Occidental, Philippines 6105<br>
                <strong style="color:var(--forest);">Email:</strong> meo@pontevedra.gov.ph<br>
                <strong style="color:var(--forest);">Hotline:</strong> (034) 446‑1234 / 0917‑555‑MEO1<br>
                <strong style="color:var(--forest);">Office Hours:</strong> Monday–Friday, 8:00 AM – 5:00 PM (no noon break)</p>
                <hr>
                <p style="font-style:italic;">"Building better communities through engineering excellence and digital transformation." — MEO GeoSys</p>
            </div>

            <footer>
                © 2026 Municipal Engineering Office — All rights reserved. &nbsp;|&nbsp; Version 2.0 &nbsp;|&nbsp; GeoSys Portal
            </footer>

        </div><!-- /container -->
    </div><!-- /main-content -->
</div><!-- /app -->

<script>
    // Date & Time
    function updateDateTime() {
        const now = new Date();
        document.getElementById('currentDate').textContent = now.toLocaleDateString('en-US', { weekday:'short', year:'numeric', month:'short', day:'2-digit' });
        document.getElementById('currentTime').textContent = now.toLocaleTimeString('en-US', { hour:'2-digit', minute:'2-digit', second:'2-digit' });
    }
    updateDateTime();
    setInterval(updateDateTime, 1000);

    // Sidebar dropdown
    const dropdownBtn = document.getElementById('dropdownTrigger');
    const dropdownMenu = document.getElementById('dropdownMenu');
    dropdownBtn.addEventListener('click', (e) => {
        e.preventDefault();
        dropdownBtn.classList.toggle('active');
        dropdownMenu.style.display = dropdownMenu.style.display === 'flex' ? 'none' : 'flex';
    });

    // Mobile sidebar toggle
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    menuToggle.addEventListener('click', () => sidebar.classList.toggle('open'));
    document.addEventListener('click', (e) => {
        if (window.innerWidth <= 900 && sidebar.classList.contains('open') && !sidebar.contains(e.target) && !menuToggle.contains(e.target)) {
            sidebar.classList.remove('open');
        }
    });

    // Logout modal
    const logoutBtn = document.getElementById('logoutBtn');
    const logoutModal = document.getElementById('logoutModal');
    const confirmLogout = document.getElementById('confirmLogout');
    const cancelLogout = document.getElementById('cancelLogout');
    logoutBtn.addEventListener('click', () => logoutModal.style.display = 'flex');
    confirmLogout.addEventListener('click', () => window.location.href = 'logout.php');
    cancelLogout.addEventListener('click', () => logoutModal.style.display = 'none');
    window.addEventListener('click', (e) => { if (e.target === logoutModal) logoutModal.style.display = 'none'; });
</script>

</body>
</html>