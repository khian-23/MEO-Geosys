<?php
session_start();
include 'db.php';

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

/* ===== FETCH USER INFO ===== */
$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT first_name, middle_name, last_name, email, phone, address, created_at FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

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

// Fetch user application counts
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

// ---- Fetch applications with optional status filter ----
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$applications = [];

$sql = "SELECT id, building_type, project_name, submitted_at, status FROM applications WHERE user_id = ?";
if ($filter === 'pending') {
    $sql .= " AND status = 'pending'";
} elseif ($filter === 'approved') {
    $sql .= " AND status = 'approved'";
} elseif ($filter === 'rejected') {
    $sql .= " AND status = 'rejected'";
}
$sql .= " ORDER BY submitted_at DESC";

$appStmt = $conn->prepare($sql);
$appStmt->bind_param("i", $user_id);
$appStmt->execute();
$appResult = $appStmt->get_result();
$applications = $appResult->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>MEO GeoSys — My Applications</title>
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

        /* ── APPLICATION SUMMARY CARD ── */
        .welcome-overview-card {
            background: var(--card-bg);
            border: 1px solid var(--border-gold);
            border-radius: var(--radius-xl);
            padding: 0;
            margin-bottom: 24px;
            backdrop-filter: blur(4px);
            overflow: hidden;
        }

        .woc-inner {
            display: flex;
            flex-wrap: wrap;
            align-items: stretch;
        }

        .woc-greet {
            flex: 1 1 300px;
            padding: 24px 28px;
            border-right: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            justify-content: center;
            background: linear-gradient(135deg, rgba(212,160,23,0.06) 0%, transparent 100%);
        }

        .woc-greet-top {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 10px;
        }

        .user-avatar {
            width: 48px; height: 48px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--forest), var(--forest-mid));
            display: flex; align-items: center; justify-content: center;
            font-size: 18px; font-weight: 700;
            color: white;
            font-family: var(--font-display);
            box-shadow: 0 0 0 3px var(--gold-pale), 0 4px 12px rgba(26,92,46,0.2);
        }

        .woc-greet-text h2 {
            font-family: var(--font-display);
            font-size: 20px; font-weight: 700;
            color: var(--forest-deep);
            margin: 0;
            letter-spacing: -0.02em;
        }

        .role-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 10px;
            font-family: var(--font-mono);
            color: var(--muted);
            background: rgba(255,255,255,0.5);
            padding: 4px 10px;
            border-radius: 20px;
            border: 1px solid var(--border);
            margin-top: 6px;
        }

        .woc-greet-sub {
            font-size: 13px;
            color: var(--muted);
            margin: 0;
            line-height: 1.5;
            margin-top: 4px;
        }

        .woc-stats {
            flex: 1 1 300px;
            display: flex;
            justify-content: space-around;
            align-items: center;
            padding: 20px 10px;
            background: rgba(255,255,255,0.3);
        }

        .woc-stat-item {
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
        }

        .woc-stat-icon {
            width: 44px; height: 44px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.1rem;
        }

        .woc-stat-icon.pending { background: var(--gold-pale); color: var(--gold); border: 1px solid rgba(212,160,23,0.3); }
        .woc-stat-icon.approved { background: rgba(26,92,46,0.12); color: var(--forest); border: 1px solid rgba(26,92,46,0.3); }
        .woc-stat-icon.total    { background: var(--forest-pale); color: var(--forest-mid); border: 1px solid rgba(26,92,46,0.25); }

        .woc-stat-number {
            font-family: var(--font-display);
            font-size: 26px; font-weight: 700;
            color: var(--ink);
            line-height: 1;
        }

        .woc-stat-label {
            font-size: 10px;
            font-family: var(--font-mono);
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }

        @media (max-width: 700px) {
            .woc-inner { flex-direction: column; }
            .woc-greet { border-right: none; border-bottom: 1px solid var(--border); }
            .woc-stats { gap: 16px; }
        }

        /* ── CONTAINER & CUSTOM STYLES FOR APPLICATIONS ── */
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

        .new-app-btn {
            background: linear-gradient(135deg, var(--forest), var(--forest-mid));
            padding: 10px 20px;
            border-radius: var(--radius-md);
            color: white;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: 0.2s;
            border: 1px solid rgba(26,92,46,0.4);
        }

        .new-app-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(26,92,46,0.25);
        }

        /* Filter tabs */
        .filter-tabs {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .filter-tab {
            background: rgba(255,255,255,0.4);
            border: 1px solid var(--border);
            border-radius: 40px;
            padding: 6px 18px;
            font-size: 12px;
            font-family: var(--font-mono);
            text-decoration: none;
            color: var(--muted);
            transition: all 0.2s;
        }

        .filter-tab.active {
            background: var(--forest-pale);
            border-color: var(--forest);
            color: var(--forest-deep);
            font-weight: 600;
        }

        .filter-tab:hover {
            background: var(--forest-pale);
            border-color: var(--forest);
        }

        /* Applications table */
        .applications-card {
            background: var(--card-bg);
            border: 1px solid var(--border-gold);
            border-radius: var(--radius-xl);
            backdrop-filter: blur(4px);
            overflow-x: auto;
            transition: 0.25s;
        }

        .applications-card:hover {
            border-color: var(--border-strong);
            background: var(--card-hover);
            box-shadow: 0 8px 24px rgba(26,92,46,0.08);
        }

        .apps-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        .apps-table th {
            text-align: left;
            padding: 18px 20px;
            background: rgba(212,160,23,0.06);
            font-family: var(--font-mono);
            font-size: 11px;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: var(--muted);
            border-bottom: 1px solid var(--border-gold);
        }

        .apps-table td {
            padding: 16px 20px;
            border-bottom: 1px solid var(--border);
            color: var(--ink-soft);
        }

        .apps-table tr:last-child td {
            border-bottom: none;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 30px;
            font-size: 11px;
            font-weight: 600;
            font-family: var(--font-mono);
            text-transform: uppercase;
        }

        .status-pending {
            background: var(--gold-pale);
            color: var(--gold);
            border: 1px solid rgba(212,160,23,0.4);
        }

        .status-approved {
            background: rgba(26,92,46,0.12);
            color: var(--forest);
            border: 1px solid rgba(26,92,46,0.3);
        }

        .status-rejected {
            background: var(--crimson-pale);
            color: var(--crimson);
            border: 1px solid rgba(155,28,28,0.3);
        }

        .action-link {
            color: var(--forest-mid);
            text-decoration: none;
            font-weight: 500;
            font-size: 12px;
            transition: 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .action-link:hover {
            color: var(--gold);
            transform: translateX(2px);
        }

        .empty-row td {
            text-align: center;
            padding: 48px 20px;
            color: var(--muted);
            font-family: var(--font-mono);
            font-size: 13px;
        }

        /* Same modal styles as dashboard */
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
        }

        @media (max-width: 600px) {
            .user-area { gap: 8px; }
            .user-badge { display: none; }
            .apps-table th, .apps-table td { padding: 12px 12px; }
        }
    </style>
</head>
<body>

<div class="bg-layer"></div>
<div class="bg-texture"></div>
<div class="bg-lines"></div>

<div class="app">

    <!-- SIDEBAR (identical) -->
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
            <a href="my_applications.php" class="nav-item active"><i class="fas fa-file-alt"></i> My Applications</a>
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
            <!-- Header Card with stats / new app button -->
            <div class="page-header-card">
                <div class="page-title">
                    <h2><i class="fas fa-file-alt" style="color:var(--forest);"></i> My Applications</h2>
                    <p>Track and manage your building permit requests</p>
                </div>
                <a href="request_application.php" class="new-app-btn"><i class="fas fa-plus-circle"></i> New Application</a>
            </div>

            <!-- Stats summary (same style) -->
            <div class="welcome-overview-card" style="margin-bottom: 24px;">
                <div class="woc-inner">
                    <div class="woc-greet" style="border-right: none;">
                        <div class="woc-greet-top">
                            <div class="user-avatar"><?= strtoupper(substr($user['first_name'],0,1).substr($user['last_name'],0,1)) ?></div>
                            <div class="woc-greet-text">
                                <h2>Application Summary</h2>
                                <div class="role-badge"><i class="fas fa-chart-line"></i> Overview</div>
                            </div>
                        </div>
                        <p class="woc-greet-sub">Below you'll find all permit applications you've submitted. Use filters to narrow down by status.</p>
                    </div>
                    <div class="woc-stats">
                        <div class="woc-stat-item">
                            <div class="woc-stat-icon pending"><i class="fas fa-hourglass-half"></i></div>
                            <div><div class="woc-stat-number"><?= $pendingAppsCount ?></div><div class="woc-stat-label">Pending</div></div>
                        </div>
                        <div class="woc-stat-item">
                            <div class="woc-stat-icon approved"><i class="fas fa-check-circle"></i></div>
                            <div><div class="woc-stat-number"><?= $approvedAppsCount ?></div><div class="woc-stat-label">Approved</div></div>
                        </div>
                        <div class="woc-stat-item">
                            <div class="woc-stat-icon total"><i class="fas fa-file-alt"></i></div>
                            <div><div class="woc-stat-number"><?= $totalAppsCount ?></div><div class="woc-stat-label">Total</div></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filter tabs -->
            <div class="filter-tabs">
                <a href="my_applications.php?filter=all" class="filter-tab <?= $filter === 'all' ? 'active' : '' ?>">All</a>
                <a href="my_applications.php?filter=pending" class="filter-tab <?= $filter === 'pending' ? 'active' : '' ?>">Pending</a>
                <a href="my_applications.php?filter=approved" class="filter-tab <?= $filter === 'approved' ? 'active' : '' ?>">Approved</a>
                <a href="my_applications.php?filter=rejected" class="filter-tab <?= $filter === 'rejected' ? 'active' : '' ?>">Rejected</a>
            </div>

            <!-- Applications table card -->
            <div class="applications-card">
                <table class="apps-table">
                    <thead>
                        <tr>
                            <th>Application ID</th>
                            <th>Project Name / Type</th>
                            <th>Date Submitted</th>
                            <th>Status</th>
                            <th>Permit #</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($applications)): ?>
                            <tr class="empty-row">
                                <td colspan="6">
                                    <i class="fas fa-folder-open" style="font-size:28px; display:block; margin-bottom:8px; opacity:0.5;"></i>
                                    No applications found.
                                    <a href="request_application.php" style="color: var(--forest); margin-left: 6px;">Start a new application →</a>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($applications as $app): ?>
                                <tr>
                                    <td><span style="font-family:var(--font-mono); font-size:12px;">#<?= str_pad($app['id'], 6, '0', STR_PAD_LEFT) ?></span></td>
                                    <td><strong><?= htmlspecialchars($app['project_name'] ?: $app['building_type']) ?></strong><br><span style="font-size:11px; color:var(--muted);"><?= htmlspecialchars($app['building_type']) ?></span></td>
                                    <td><?= date('M d, Y', strtotime($app['submitted_at'])) ?></td>
                                    <td>
                                        <?php if ($app['status'] === 'pending'): ?>
                                            <span class="status-badge status-pending"><i class="fas fa-clock"></i> Pending</span>
                                        <?php elseif ($app['status'] === 'approved'): ?>
                                            <span class="status-badge status-approved"><i class="fas fa-check-circle"></i> Approved</span>
                                        <?php else: ?>
                                            <span class="status-badge status-rejected"><i class="fas fa-times-circle"></i> Rejected</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>—</td>
                                    <td>
                                        <a href="view_application.php?id=<?= $app['id'] ?>" class="action-link">
                                            View <i class="fas fa-chevron-right" style="font-size:9px;"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- PROFILE MODAL (same) -->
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
    function updateDateTime() {
        var now = new Date();
        document.getElementById('currentDate').textContent = now.toLocaleDateString('en-US',{weekday:'short',year:'numeric',month:'short',day:'2-digit'});
        document.getElementById('currentTime').textContent = now.toLocaleTimeString('en-US',{hour:'2-digit',minute:'2-digit',second:'2-digit'});
    }
    updateDateTime(); setInterval(updateDateTime, 1000);

    var menuToggle = document.getElementById('menuToggle');
    var sidebar = document.getElementById('sidebar');
    menuToggle.addEventListener('click', function(){ sidebar.classList.toggle('open'); });
    document.addEventListener('click', function(e){
        if(window.innerWidth<=900 && sidebar.classList.contains('open') && !sidebar.contains(e.target) && !menuToggle.contains(e.target))
            sidebar.classList.remove('open');
    });

    var logoutBtn = document.getElementById('logoutBtn'), logoutModal = document.getElementById('logoutModal');
    logoutBtn.addEventListener('click', function(){ logoutModal.style.display='flex'; });
    document.getElementById('confirmLogout').addEventListener('click', function(){ window.location.href='logout.php'; });
    document.getElementById('cancelLogout').addEventListener('click', function(){ logoutModal.style.display='none'; });

    function openProfileModal(){ document.getElementById('profileModal').style.display='flex'; }
    function closeProfileModal(){ document.getElementById('profileModal').style.display='none'; }
    var notifBtn = document.getElementById('notificationBtn');
    function closeNotificationsModal(){ document.getElementById('notificationsModal').style.display='none'; }
    notifBtn.addEventListener('click', function(){
        document.getElementById('notificationsModal').style.display='flex';
        fetch('mark_notifications_read.php',{method:'POST'});
    });
    var settingsBtn = document.getElementById('settingsBtn');
    function closeSettingsModal(){ document.getElementById('settingsModal').style.display='none'; }
    settingsBtn.addEventListener('click', function(){ document.getElementById('settingsModal').style.display='flex'; });
    window.addEventListener('click', function(e){
        var modals = ['logoutModal','profileModal','notificationsModal','settingsModal'];
        modals.forEach(function(id){ var m = document.getElementById(id); if(e.target === m) m.style.display='none'; });
    });
</script>
</body>
</html>
