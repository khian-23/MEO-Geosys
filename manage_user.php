<?php
session_start();
include 'db.php';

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

/* ================= DELETE USER ================= */
if (isset($_GET['delete'])) {
    $user_id = intval($_GET['delete']);
    if ($user_id != $_SESSION['user_id']) {
        $conn->query("DELETE FROM users WHERE id = $user_id");
    }
    header("Location: manage_user.php");
    exit();
}

/* ================= SEARCH / FILTER ================= */
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$role_filter = isset($_GET['role_filter']) ? $conn->real_escape_string($_GET['role_filter']) : '';

$query = "SELECT id, first_name, middle_name, last_name, email, phone, address, role, created_at FROM users WHERE 1=1";
if ($search) {
    $query .= " AND (first_name LIKE '%$search%' OR last_name LIKE '%$search%' OR email LIKE '%$search%' OR phone LIKE '%$search%')";
}
if ($role_filter && $role_filter != 'all') {
    $query .= " AND role = '$role_filter'";
}
$query .= " ORDER BY created_at DESC";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>MEO GeoSys — Manage Users</title>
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
            background-image: url("image/svg+xml,%3Csvg viewBox='0 0 512 512' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");
            background-size: 256px 256px;
        }

        .bg-lines {
            position: fixed; inset: 0; z-index: 0; pointer-events: none;
            background-image: repeating-linear-gradient(
                0deg, transparent, transparent 79px,
                rgba(26,92,46,0.04) 79px, rgba(26,92,46,0.04) 80px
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
            font-size: 13px; 
            font-weight: 500; 
            transition: all 0.2s; 
            border-left: 3px solid transparent;
            background: transparent;
        }

        .nav-item i { 
            width: 20px; font-size: 1rem; text-align: center; 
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
            background: transparent; border: none; width: 100%; cursor: pointer; 
            color: var(--muted); transition: all 0.2s;
            display: flex; align-items: center; gap: 12px;
            padding: 11px 14px; border-radius: var(--radius-md);
            font-size: 13px; font-weight: 500; font-family: var(--font-body);
        }

        .dropdown-btn:hover { background: var(--forest-pale); color: var(--forest-deep); }

        .dropdown-btn.active { 
            background: linear-gradient(135deg, var(--forest-pale), rgba(212,160,23,0.08)); 
            color: var(--forest-deep); border-left: 3px solid var(--gold);
        }

        .dropdown-btn i.fa-chevron-down {
            margin-left: auto; font-size: 10px; color: var(--muted);
            transition: transform 0.2s;
        }

        .dropdown-btn.active i.fa-chevron-down {
            transform: rotate(180deg); color: var(--forest);
        }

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

        .dropdown-container a.active { 
            background: var(--gold-pale); color: var(--forest-deep);
            border-left: 2px solid var(--gold);
        }

        /* ===== SIDEBAR BOTTOM — Enhanced Visual Design ===== */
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
            position: absolute; top: 0; left: 50%;
            transform: translateX(-50%);
            width: 60px; height: 2px;
            background: linear-gradient(90deg, transparent, var(--gold), transparent);
        }

        .sidebar-status::after {
            content: '✦';
            position: absolute; top: 8px; right: 12px;
            font-size: 10px; color: var(--gold); opacity: 0.4;
        }

        .status-title {
            font-size: 9px; font-family: var(--font-mono);
            color: var(--muted); text-align: center;
            text-transform: uppercase; letter-spacing: 0.15em;
            margin-bottom: 18px; position: relative;
            display: inline-block; width: 100%;
        }

        .status-title::before, .status-title::after {
            content: ''; position: absolute; top: 50%;
            width: 35px; height: 1px;
            background: linear-gradient(90deg, transparent, var(--border-gold));
        }

        .status-title::before { left: calc(50% - 50px); }
        .status-title::after {
            right: calc(50% - 50px);
            background: linear-gradient(90deg, var(--border-gold), transparent);
        }

        .status-rows {
            display: flex; flex-direction: column; gap: 10px;
            margin-bottom: 18px; position: relative; z-index: 1;
        }

        .status-row {
            display: flex; align-items: center; gap: 10px;
            justify-content: center; padding: 6px 12px;
            background: rgba(255,255,255,0.4);
            border-radius: 20px; border: 1px solid var(--border);
            transition: all 0.2s;
        }

        .status-row:hover {
            background: rgba(255,255,255,0.7);
            border-color: var(--border-gold);
            transform: translateX(2px);
        }

        .sb-dot {
            width: 7px; height: 7px; border-radius: 50%;
            flex-shrink: 0; animation: sb-blink 2s ease-in-out infinite;
            box-shadow: 0 0 8px currentColor;
        }

        .sb-dot.green { background: var(--forest-light); color: var(--forest-light); animation-delay: 0s; }
        .sb-dot.gold { background: var(--gold); color: var(--gold); animation-delay: 0.7s; }
        .sb-dot.crimson { background: var(--crimson); color: var(--crimson); animation-delay: 1.3s; }

        .status-row span {
            font-size: 10px; font-family: var(--font-mono);
            color: var(--muted); letter-spacing: 0.06em; font-weight: 500;
        }

        .status-divider {
            display: flex; align-items: center; justify-content: center;
            margin: 16px 0; gap: 8px; opacity: 0.4;
        }

        .status-divider::before, .status-divider::after {
            content: ''; width: 30px; height: 1px;
            background: linear-gradient(90deg, transparent, var(--border-gold));
        }

        .status-divider-icon { font-size: 8px; color: var(--gold); }

        .ver-tag {
            font-size: 9px; font-family: var(--font-mono);
            color: var(--muted-light); text-align: center;
            letter-spacing: 0.08em; padding: 8px;
            background: rgba(26,92,46,0.06);
            border-radius: 6px; border: 1px dashed var(--border);
            position: relative;
        }

        .ver-tag::before {
            content: '◆'; position: absolute; left: 50%; top: -5px;
            transform: translateX(-50%); font-size: 6px;
            color: var(--gold); background: var(--sidebar-bg);
            padding: 0 4px;
        }

        .sidebar-status-pattern {
            position: absolute; bottom: -20px; left: 50%;
            transform: translateX(-50%); width: 150%; height: 100px;
            background: radial-gradient(ellipse at center, rgba(212,160,23,0.03) 0%, transparent 70%);
            pointer-events: none; z-index: 0;
        }

        @keyframes sb-blink { 0%,100% { opacity: 1; transform: scale(1); } 50% { opacity: 0.5; transform: scale(0.85); } }

        .main-content {
            flex: 1; margin-left: var(--sidebar-width);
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
            display: none; background: var(--card-bg);
            border: 1px solid var(--border); border-radius: 50%;
            width: 38px; height: 38px; color: var(--forest);
            font-size: 1rem; cursor: pointer; transition: 0.2s;
            align-items: center; justify-content: center;
        }

        .menu-toggle:hover { background: var(--forest-pale); }

        .user-area { display: flex; align-items: center; gap: 16px; }

        .admin-badge {
            background: var(--gold-pale); padding: 5px 12px;
            border-radius: 20px; font-size: 10px;
            font-family: var(--font-mono); border: 1px solid var(--border-gold);
            color: var(--forest-deep); letter-spacing: 0.06em;
        }

        .datetime-display {
            display: flex; flex-direction: column;
            font-family: var(--font-mono); font-size: 11px;
            color: var(--muted); text-align: right;
        }

        .datetime-display #currentDate {
            color: var(--forest-deep); font-weight: 600; letter-spacing: 0.04em;
        }

        .datetime-display #currentTime {
            color: var(--gold); font-size: 13px; font-weight: 600;
        }

        .logout-btn {
            background: linear-gradient(135deg, var(--crimson), var(--crimson-mid));
            border: none; padding: 7px 18px; border-radius: var(--radius-md);
            color: white; font-weight: 500; cursor: pointer;
            transition: 0.2s; font-size: 12px; font-family: var(--font-body);
            letter-spacing: 0.04em;
        }

        .logout-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(155,28,28,0.3);
        }

        /* CONTAINER & CARDS */
        .container { padding: 28px; max-width: 1400px; }

        .card {
            background: var(--card-bg); border: 1px solid var(--border-gold);
            border-radius: var(--radius-xl); padding: 24px;
            margin-bottom: 24px; transition: all 0.25s;
            backdrop-filter: blur(4px);
        }

        .card:hover {
            border-color: var(--border-strong); background: var(--card-hover);
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(26,92,46,0.08);
        }

        .card h3 {
            font-family: var(--font-display); font-size: 22px;
            font-weight: 700; margin-bottom: 8px;
            color: var(--forest-deep); letter-spacing: -0.01em;
            display: flex; align-items: center; gap: 10px;
        }

        .card h3 i { color: var(--forest); }

        .card > p { color: var(--muted); line-height: 1.6; margin-bottom: 20px; font-size: 13px; }

        /* FILTER BAR */
        .filter-bar {
            display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 20px;
        }

        .filter-bar input,
        .filter-bar select {
            flex: 1; min-width: 180px; padding: 10px 14px;
            background: rgba(255,255,255,0.8); border: 1px solid var(--border);
            border-radius: var(--radius-md); color: var(--ink);
            font-family: var(--font-body); font-size: 13px;
            outline: none; transition: border-color 0.2s, box-shadow 0.2s;
        }

        .filter-bar input::placeholder { color: rgba(26,18,8,0.3); }

        .filter-bar input:focus,
        .filter-bar select:focus {
            border-color: var(--forest-light);
            background: #fff;
            box-shadow: 0 0 0 3px rgba(26,92,46,0.1);
        }

        .filter-bar select option { background: var(--ivory); color: var(--ink); }

        .btn-filter {
            background: linear-gradient(135deg, var(--forest-deep), var(--forest-mid));
            border: none; padding: 10px 18px; border-radius: var(--radius-md);
            color: white; cursor: pointer; font-family: var(--font-body);
            font-size: 12px; font-weight: 600; letter-spacing: 0.04em;
            transition: all 0.15s; display: inline-flex; align-items: center; gap: 8px;
        }

        .btn-filter:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 14px rgba(26,92,46,0.25);
        }

        .btn-reset {
            background: var(--card-bg); border: 1px solid var(--border);
            padding: 10px 18px; border-radius: var(--radius-md);
            color: var(--forest-deep); cursor: pointer; transition: 0.2s;
            font-family: var(--font-body); font-size: 12px;
            text-decoration: none; display: inline-flex; align-items: center; gap: 8px;
        }

        .btn-reset:hover {
            background: var(--forest-pale); border-color: var(--forest);
        }

        /* TABLE */
        .table-wrapper { overflow-x: auto; }

        table { width: 100%; border-collapse: collapse; }

        th, td {
            padding: 12px 10px; text-align: left;
            border-bottom: 1px solid var(--border);
        }

        th {
            font-family: var(--font-mono); font-size: 10px;
            color: var(--muted); text-transform: uppercase;
            letter-spacing: 0.08em; font-weight: 600;
        }

        td {
            color: var(--ink-soft); font-size: 13px;
            vertical-align: middle;
        }

        tr:hover td { background: rgba(212,160,23,0.06); }

        .badge {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 4px 10px; border-radius: 20px;
            font-size: 10px; font-family: var(--font-mono);
            letter-spacing: 0.04em; font-weight: 500;
        }

        .badge-admin {
            background: rgba(26,92,46,0.15); color: var(--forest);
            border: 1px solid rgba(26,92,46,0.3);
        }

        .badge-user {
            background: var(--gold-pale); color: var(--gold);
            border: 1px solid rgba(212,160,23,0.3);
        }

        .btn-icon {
            background: none; border: none; cursor: pointer;
            font-size: 16px; margin: 0 4px; transition: 0.2s;
            padding: 6px; border-radius: var(--radius-sm);
        }

        .btn-del {
            color: var(--crimson);
        }

        .btn-del:hover {
            background: var(--crimson-pale);
            color: var(--crimson-mid);
            transform: scale(1.05);
        }

        /* EMPTY STATE */
        .empty-state {
            text-align: center; padding: 40px 20px;
            color: var(--muted); font-size: 14px;
        }

        .empty-state i {
            font-size: 32px; color: var(--gold);
            margin-bottom: 12px; display: block;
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
            .menu-toggle { display: flex; align-items: center; justify-content: center; }
            .topbar { padding: 12px 18px; }
            .container { padding: 18px; }
            .datetime-display { display: none; }
            .filter-bar { flex-direction: column; }
        }

        @media (max-width: 600px) {
            th, td { padding: 10px 8px; font-size: 12px; }
            .card h3 { font-size: 18px; }
        }

        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: var(--ivory-warm); }
        ::-webkit-scrollbar-thumb { background: var(--forest); border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--forest-mid); }

        /* MODALS */
        .modal {
            display: none; position: fixed; top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(26,18,8,0.6); backdrop-filter: blur(8px);
            z-index: 1000; align-items: center; justify-content: center;
        }

        .modal.active { display: flex; }

        .modal-content {
            background: var(--ivory); border: 2px solid var(--border-gold);
            border-radius: var(--radius-xl); max-width: 420px; width: 90%;
            padding: 28px; text-align: center; backdrop-filter: blur(16px);
            animation: slideDown 0.2s ease;
            box-shadow: 0 20px 60px rgba(26,92,46,0.2);
        }

        @keyframes slideDown { from { transform: translateY(-30px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }

        .modal-content i { font-size: 42px; color: var(--crimson); margin-bottom: 14px; }
        .modal-content h3 {
            font-family: var(--font-display); font-size: 22px;
            margin-bottom: 10px; color: var(--forest-deep); font-weight: 700;
        }
        .modal-content p { color: var(--muted); margin-bottom: 22px; font-size: 13px; line-height: 1.6; }

        .modal-buttons { display: flex; gap: 10px; justify-content: center; }

        .modal-btn {
            padding: 8px 22px; border-radius: var(--radius-md);
            font-weight: 500; cursor: pointer; border: none;
            transition: 0.2s; font-family: var(--font-body); font-size: 12px;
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
            background: var(--card-bg); border: 1px solid var(--border);
            color: var(--forest-deep);
        }

        .modal-btn-cancel:hover { background: var(--forest-pale); }
    </style>
</head>
<body>

<div class="bg-layer"></div>
<div class="bg-texture"></div>
<div class="bg-lines"></div>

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
            <a href="manage_user.php" class="nav-item active"><i class="fas fa-users-cog"></i> Manage User</a>
            <a href="admin_settings.php" class="nav-item"><i class="fas fa-cog"></i> Settings</a>
            <a href="about_us.php" class="nav-item"><i class="fas fa-info-circle"></i> About Us</a>
        </div>

        <!-- Enhanced Sidebar Bottom Design -->
        <div class="sidebar-status">
            <div class="status-title">System Status</div>
            
            <div class="status-rows">
                <div class="status-row">
                    <div class="sb-dot green"></div>
                    <span>GeoSys Online</span>
                </div>
                <div class="status-row">
                    <div class="sb-dot gold"></div>
                    <span>DB Connected</span>
                </div>
                <div class="status-row">
                    <div class="sb-dot crimson"></div>
                    <span>Map Sync Active</span>
                </div>
            </div>

            <div class="status-divider">
                <span class="status-divider-icon">✦</span>
            </div>

            <div class="ver-tag">MEO GeoSys v1.0.0</div>
            
            <div class="sidebar-status-pattern"></div>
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
                 <div class="admin-badge"><i class="fas fa-shield-alt"></i> Admin access</div>
                 <button class="logout-btn" id="logoutBtn"><i class="fas fa-sign-out-alt"></i> Logout</button>
             </div>
        </div>

        <div class="container">
            <div class="card">
                <h3><i class="fas fa-users"></i> Registered Users</h3>

                <!-- Search & Filter -->
                <form method="GET" class="filter-bar">
                    <input type="text" name="search" placeholder="Search by name, email, or phone" value="<?= htmlspecialchars($search) ?>">
                    <select name="role_filter">
                        <option value="all" <?= $role_filter == 'all' ? 'selected' : '' ?>>All Roles</option>
                        <option value="admin" <?= $role_filter == 'admin' ? 'selected' : '' ?>>Admin</option>
                        <option value="user"  <?= $role_filter == 'user'  ? 'selected' : '' ?>>User</option>
                    </select>
                    <button type="submit" class="btn-filter"><i class="fas fa-search"></i> Filter</button>
                    <a href="manage_user.php" class="btn-reset"><i class="fas fa-rotate-left"></i> Reset</a>
                </form>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Address</th>
                                <th>Role</th>
                                <th>Registered On</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result && $result->num_rows > 0): ?>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td style="font-family:var(--font-mono);font-size:12px;font-weight:500;">
                                        <?= htmlspecialchars(date('Y', strtotime($row['created_at'])) . '-' . str_pad($row['id'], 4, '0', STR_PAD_LEFT) . '-P') ?>
                                    </td>
                                    <td style="color:var(--ink-soft);font-weight:500;">
                                        <?= htmlspecialchars(trim($row['first_name'] . ' ' . $row['middle_name'] . ' ' . $row['last_name'])) ?>
                                    </td>
                                    <td><?= htmlspecialchars($row['email']) ?></td>
                                    <td><?= htmlspecialchars($row['phone']) ?></td>
                                    <td><?= htmlspecialchars($row['address'] ?? 'Not provided') ?></td>
                                    <td>
                                        <?php if ($row['role'] == 'admin'): ?>
                                            <span class="badge badge-admin"><i class="fas fa-shield-alt" style="font-size:9px;"></i> Admin</span>
                                        <?php else: ?>
                                            <span class="badge badge-user"><i class="fas fa-user" style="font-size:9px;"></i> User</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-family:var(--font-mono);"><?= date('M d, Y', strtotime($row['created_at'])) ?></td>
                                    <td>
                                        <?php if ($row['id'] != $_SESSION['user_id']): ?>
                                            <a href="?delete=<?= $row['id'] ?>" onclick="return confirm('Delete this user permanently?')" class="btn-icon btn-del" title="Delete user">
                                                <i class="fas fa-trash-alt"></i>
                                            </a>
                                        <?php else: ?>
                                            <span style="color:var(--muted);font-size:11px;font-family:var(--font-mono);">(You)</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8">
                                        <div class="empty-state">
                                            <i class="fas fa-users-slash"></i>
                                            No users found.
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- LOGOUT MODAL -->
<div class="modal" id="logoutModal" style="display:none;">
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

     <script>
         document.addEventListener('DOMContentLoaded', function() {
             // Date & Time
             function updateDateTime() {
                 const now = new Date();
                 document.getElementById('currentDate').textContent = now.toLocaleDateString('en-US', { weekday:'short', year:'numeric', month:'short', day:'2-digit' });
                 document.getElementById('currentTime').textContent = now.toLocaleTimeString('en-US', { hour:'2-digit', minute:'2-digit', second:'2-digit' });
             }
             updateDateTime();
             setInterval(updateDateTime, 1000);

             // Dropdown toggle
             const dropdownTrigger = document.getElementById('dropdownTrigger');
             const dropdownMenu = document.getElementById('dropdownMenu');
             if (dropdownTrigger && dropdownMenu) {
                 dropdownTrigger.addEventListener('click', (e) => {
                     e.preventDefault();
                     const isOpen = dropdownMenu.style.display === 'flex';
                     dropdownMenu.style.display = isOpen ? 'none' : 'flex';
                     dropdownTrigger.classList.toggle('active', !isOpen);
                 });
             }

             // Mobile sidebar toggle
             const menuToggle = document.getElementById('menuToggle');
             const sidebar = document.getElementById('sidebar');
             if (menuToggle && sidebar) {
                 menuToggle.addEventListener('click', () => sidebar.classList.toggle('open'));
                 document.addEventListener('click', (e) => {
                     if (window.innerWidth <= 900 && sidebar.classList.contains('open')
                         && !sidebar.contains(e.target) && !menuToggle.contains(e.target)) {
                         sidebar.classList.remove('open');
                     }
                 });
             }

             // Logout modal
             const logoutBtn = document.getElementById('logoutBtn');
             const logoutModal = document.getElementById('logoutModal');
             const confirmLogout = document.getElementById('confirmLogout');
             const cancelLogout = document.getElementById('cancelLogout');

             if (logoutBtn && logoutModal) {
                 logoutBtn.addEventListener('click', () => {
                     logoutModal.style.display = 'flex';
                 });
             }
             if (cancelLogout && logoutModal) {
                 cancelLogout.addEventListener('click', () => {
                     logoutModal.style.display = 'none';
                 });
             }
             if (confirmLogout) {
                 confirmLogout.addEventListener('click', () => {
                     window.location.href = 'logout.php';
                 });
             }
             if (logoutModal) {
                 window.addEventListener('click', (e) => {
                     if (e.target === logoutModal) {
                         logoutModal.style.display = 'none';
                     }
                 });
             }
         });
     </script>

 </body>
 </html>
