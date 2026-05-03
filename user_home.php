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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>MEO GeoSys — User Dashboard</title>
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

        /* ── SIDEBAR ── */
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

        .nav-item i { width: 20px; font-size: 1rem; text-align: center; color: var(--forest-mid); }

        .nav-item:hover { background: var(--forest-pale); color: var(--forest-deep); border-left-color: var(--forest); }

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
            position: relative; overflow: hidden;
        }

        .sidebar-status::before {
            content: '';
            position: absolute; top: 0; left: 50%; transform: translateX(-50%);
            width: 60px; height: 2px;
            background: linear-gradient(90deg, transparent, var(--gold), transparent);
        }

        .sidebar-status::after { content: '✦'; position: absolute; top: 8px; right: 12px; font-size: 10px; color: var(--gold); opacity: 0.4; }

        .status-title {
            font-size: 9px; font-family: var(--font-mono); color: var(--muted);
            text-align: center; text-transform: uppercase; letter-spacing: 0.15em;
            margin-bottom: 18px; position: relative; display: inline-block; width: 100%;
        }

        .status-title::before, .status-title::after {
            content: ''; position: absolute; top: 50%; width: 35px; height: 1px;
            background: linear-gradient(90deg, transparent, var(--border-gold));
        }

        .status-title::before { left: calc(50% - 50px); }
        .status-title::after  { right: calc(50% - 50px); background: linear-gradient(90deg, var(--border-gold), transparent); }

        .status-rows { display: flex; flex-direction: column; gap: 10px; margin-bottom: 18px; position: relative; z-index: 1; }

        .status-row {
            display: flex; align-items: center; gap: 10px; justify-content: center;
            padding: 6px 12px; background: rgba(255,255,255,0.4);
            border-radius: 20px; border: 1px solid var(--border); transition: all 0.2s;
        }

        .status-row:hover { background: rgba(255,255,255,0.7); border-color: var(--border-gold); transform: translateX(2px); }

        .sb-dot {
            width: 7px; height: 7px; border-radius: 50%; flex-shrink: 0;
            animation: sb-blink 2s ease-in-out infinite; box-shadow: 0 0 8px currentColor;
        }

        .sb-dot.green  { background: var(--forest-light); color: var(--forest-light); animation-delay: 0s; }
        .sb-dot.gold   { background: var(--gold);         color: var(--gold);         animation-delay: 0.7s; }
        .sb-dot.crimson{ background: var(--crimson);      color: var(--crimson);      animation-delay: 1.3s; }

        .status-row span { font-size: 10px; font-family: var(--font-mono); color: var(--muted); letter-spacing: 0.06em; font-weight: 500; }

        .status-divider { display: flex; align-items: center; justify-content: center; margin: 16px 0; gap: 8px; opacity: 0.4; }

        .status-divider::before, .status-divider::after {
            content: ''; width: 30px; height: 1px;
            background: linear-gradient(90deg, transparent, var(--border-gold));
        }

        .status-divider-icon { font-size: 8px; color: var(--gold); }

        .ver-tag {
            font-size: 9px; font-family: var(--font-mono); color: var(--muted-light);
            text-align: center; letter-spacing: 0.08em; padding: 8px;
            background: rgba(26,92,46,0.06); border-radius: 6px; border: 1px dashed var(--border);
            position: relative;
        }

        .ver-tag::before {
            content: '◆'; position: absolute; left: 50%; top: -5px; transform: translateX(-50%);
            font-size: 6px; color: var(--gold); background: var(--sidebar-bg); padding: 0 4px;
        }

        @keyframes sb-blink {
            0%,100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.5; transform: scale(0.85); }
        }

        /* ── MAIN ── */
        .main-content {
            flex: 1; margin-left: var(--sidebar-width); transition: margin-left 0.3s;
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
            display: none; background: var(--card-bg); border: 1px solid var(--border);
            border-radius: 50%; width: 38px; height: 38px; color: var(--forest);
            font-size: 1rem; cursor: pointer; transition: 0.2s;
            align-items: center; justify-content: center;
        }

        .menu-toggle:hover { background: var(--forest-pale); }

        .datetime-display {
            display: flex; flex-direction: column; font-family: var(--font-mono);
            font-size: 11px; color: var(--muted); text-align: right;
        }

        .datetime-display #currentDate { color: var(--forest-deep); font-weight: 600; letter-spacing: 0.04em; }
        .datetime-display #currentTime { color: var(--gold); font-size: 13px; font-weight: 600; }

        .user-area { display: flex; align-items: center; gap: 12px; }

        .user-badge {
            background: var(--gold-pale); padding: 5px 12px; border-radius: 20px;
            font-size: 10px; font-family: var(--font-mono); border: 1px solid var(--border-gold);
            color: var(--forest-deep); letter-spacing: 0.06em;
        }

        .icon-topbar-btn {
            width: 36px; height: 36px; background: var(--card-bg); border: 1px solid var(--border);
            border-radius: 50%; color: var(--forest-mid); font-size: 0.95rem; cursor: pointer;
            transition: all 0.2s; display: flex; align-items: center; justify-content: center; position: relative;
        }

        .icon-topbar-btn:hover { background: var(--forest-pale); border-color: var(--forest); color: var(--forest-deep); }

        .notif-badge {
            position: absolute; top: -4px; right: -4px; background: var(--crimson); color: white;
            font-size: 9px; padding: 2px 5px; border-radius: 50%; font-family: var(--font-mono); line-height: 1;
        }

        .logout-btn {
            background: linear-gradient(135deg, var(--crimson), var(--crimson-mid)); border: none;
            padding: 7px 18px; border-radius: var(--radius-md); color: white; font-weight: 500;
            cursor: pointer; transition: 0.2s; font-size: 12px; font-family: var(--font-body); letter-spacing: 0.04em;
        }

        .logout-btn:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(155,28,28,0.3); }

        .container { padding: 28px; max-width: 1400px; }

        /* ── WELCOME OVERVIEW CARD ── */
        .welcome-overview-card {
            background: var(--card-bg); border: 1px solid var(--border-gold); border-radius: var(--radius-xl);
            padding: 0; margin-bottom: 24px; backdrop-filter: blur(4px); transition: all 0.25s; overflow: hidden;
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

        .user-avatar {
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
            display: inline-flex; align-items: center; gap: 5px; background: var(--gold-pale);
            border: 1px solid var(--border-gold); padding: 3px 10px; border-radius: 20px;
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
            display: flex; align-items: center; justify-content: center; font-size: 15px; flex-shrink: 0;
        }

        .woc-stat-icon.pending  { background: rgba(245,158,11,0.15); color: var(--gold);    border: 1px solid rgba(212,160,23,0.3); }
        .woc-stat-icon.approved { background: rgba(26,92,46,0.12);   color: var(--forest);  border: 1px solid rgba(26,92,46,0.25); }
        .woc-stat-icon.total    { background: rgba(155,28,28,0.12);  color: var(--crimson); border: 1px solid rgba(155,28,28,0.25); }

        .woc-stat-number { font-family: var(--font-display); font-size: 24px; font-weight: 700; color: var(--forest-deep); line-height: 1; }
        .woc-stat-label  { font-size: 10px; color: var(--muted); margin-top: 2px; font-family: var(--font-mono); letter-spacing: 0.06em; text-transform: uppercase; }

        /* ── GENERAL CARD ── */
        .card {
            background: var(--card-bg); border: 1px solid var(--border-gold); border-radius: var(--radius-xl);
            padding: 24px; margin-bottom: 24px; transition: all 0.25s; backdrop-filter: blur(4px);
        }

        .card:hover {
            border-color: var(--border-strong); background: var(--card-hover);
            transform: translateY(-2px); box-shadow: 0 8px 24px rgba(26,92,46,0.08);
        }

        .card-header {
            display: flex; align-items: center; gap: 10px; margin-bottom: 16px;
            padding-bottom: 14px; border-bottom: 1px solid var(--border-gold);
        }

        .card-header-icon {
            width: 34px; height: 34px; border-radius: var(--radius-md); background: var(--forest-pale);
            border: 1px solid var(--border); display: flex; align-items: center; justify-content: center;
            color: var(--forest); font-size: 14px;
        }

        .card-header h3 { font-family: var(--font-display); font-size: 18px; font-weight: 700; letter-spacing: -0.01em; color: var(--forest-deep); }
        .card-header p  { font-size: 11px; color: var(--muted); margin-top: 1px; font-family: var(--font-mono); }

        .card-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 24px; }

        .office-body { color: var(--muted); font-size: 13.5px; line-height: 1.8; display: flex; flex-direction: column; gap: 14px; }
        .office-body p { margin: 0; }

        .apply-btn {
            display: inline-flex; align-items: center; gap: 8px; margin-top: 20px;
            background: linear-gradient(135deg, var(--forest), var(--forest-mid));
            padding: 10px 22px; border-radius: var(--radius-md); color: white; text-decoration: none;
            font-weight: 500; font-size: 13px; transition: 0.2s; border: 1px solid rgba(26,92,46,0.4); font-family: var(--font-body);
        }

        .apply-btn:hover { transform: translateY(-2px); box-shadow: 0 6px 18px rgba(26,92,46,0.25); background: linear-gradient(135deg, var(--forest-mid), var(--forest-light)); }

        .quick-links { display: flex; flex-direction: column; gap: 8px; }

        .quick-link-item {
            display: flex; align-items: center; gap: 12px; padding: 12px 14px; border-radius: var(--radius-md);
            text-decoration: none; color: var(--ink-soft); background: rgba(255,255,255,0.4);
            border: 1px solid var(--border); transition: all 0.2s; font-size: 13px; font-weight: 500;
        }

        .quick-link-item:hover { background: var(--forest-pale); border-color: var(--forest); color: var(--forest-deep); transform: translateX(4px); }

        .quick-link-icon { width: 30px; height: 30px; border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: center; font-size: 13px; flex-shrink: 0; }
        .quick-link-icon.green  { background: var(--forest-pale);  color: var(--forest); border: 1px solid rgba(26,92,46,0.25); }
        .quick-link-icon.gold   { background: var(--gold-pale);    color: var(--gold);   border: 1px solid rgba(212,160,23,0.3); }
        .quick-link-icon.red    { background: var(--crimson-pale); color: var(--crimson);border: 1px solid rgba(155,28,28,0.3); }
        .quick-link-arrow { margin-left: auto; color: var(--muted-light); font-size: 10px; }

        /* ── MODALS ── */
        .modal {
            display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(26,18,8,0.6); backdrop-filter: blur(8px);
            z-index: 1000; align-items: center; justify-content: center;
        }

        .modal-confirm-content {
            background: var(--ivory); border: 2px solid var(--border-gold); border-radius: var(--radius-xl);
            max-width: 380px; width: 90%; padding: 28px; text-align: center; backdrop-filter: blur(16px);
            animation: slideDown 0.2s ease; box-shadow: 0 20px 60px rgba(26,92,46,0.2);
        }

        .modal-confirm-content i { font-size: 42px; color: var(--crimson); margin-bottom: 14px; }
        .modal-confirm-content h3 { font-family: var(--font-display); font-size: 22px; margin-bottom: 10px; color: var(--forest-deep); font-weight: 700; }
        .modal-confirm-content p  { color: var(--muted); margin-bottom: 22px; font-size: 13px; line-height: 1.6; }

        .modal-buttons { display: flex; gap: 10px; justify-content: center; }

        .modal-btn { padding: 8px 22px; border-radius: var(--radius-md); font-weight: 500; cursor: pointer; border: none; transition: 0.2s; font-family: var(--font-body); font-size: 12px; }
        .modal-btn-confirm { background: linear-gradient(135deg, var(--crimson), var(--crimson-mid)); color: white; }
        .modal-btn-confirm:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(155,28,28,0.3); }
        .modal-btn-cancel  { background: var(--card-bg); border: 1px solid var(--border); color: var(--forest-deep); }
        .modal-btn-cancel:hover { background: var(--forest-pale); }

        .modal-panel-content {
            background: var(--ivory); border: 1px solid var(--border-gold); border-radius: var(--radius-xl);
            width: 90%; max-width: 480px; max-height: 85vh; overflow-y: auto;
            backdrop-filter: blur(16px); animation: slideDown 0.2s ease; box-shadow: 0 20px 60px rgba(26,92,46,0.18);
        }

        .modal-panel-header {
            padding: 18px 24px; border-bottom: 1px solid var(--border-gold);
            display: flex; justify-content: space-between; align-items: center;
            background: linear-gradient(135deg, rgba(212,160,23,0.08) 0%, transparent 100%);
        }

        .modal-panel-header h2 { font-family: var(--font-display); font-size: 20px; font-weight: 700; color: var(--forest-deep); display: flex; align-items: center; gap: 9px; }
        .modal-panel-header h2 i { font-size: 16px; color: var(--forest-mid); }

        .close-modal {
            background: none; border: none; font-size: 22px; color: var(--muted);
            cursor: pointer; transition: color 0.2s; display: flex; align-items: center; justify-content: center;
            width: 28px; height: 28px; border-radius: 50%;
        }

        .close-modal:hover { color: var(--crimson); background: var(--crimson-pale); }

        .modal-panel-body { padding: 22px 24px; }

        .profile-avatar {
            width: 60px; height: 60px; border-radius: 50%;
            background: linear-gradient(135deg, var(--forest), var(--forest-mid));
            display: flex; align-items: center; justify-content: center;
            font-size: 22px; font-weight: 700; color: white; font-family: var(--font-display);
            box-shadow: 0 0 0 3px var(--gold-pale), 0 4px 12px rgba(26,92,46,0.2); margin-bottom: 16px;
        }

        .info-grid { display: flex; flex-direction: column; gap: 0; }

        .info-item { display: flex; justify-content: space-between; align-items: flex-start; padding: 11px 0; border-bottom: 1px solid var(--border); gap: 12px; }
        .info-item:last-child { border-bottom: none; }
        .info-item .label { font-size: 11px; font-family: var(--font-mono); color: var(--muted); text-transform: uppercase; letter-spacing: 0.06em; flex-shrink: 0; margin-top: 1px; }
        .info-item .value { font-size: 13px; color: var(--ink-soft); font-weight: 500; text-align: right; }

        .notification-item { padding: 12px 14px; border-radius: var(--radius-md); cursor: pointer; transition: all 0.2s; border: 1px solid transparent; margin-bottom: 6px; }
        .notification-item:hover { background: var(--forest-pale); border-color: var(--border); }
        .notification-item p { margin: 0; font-size: 13px; color: var(--ink-soft); }
        .notification-item .notif-time { font-size: 10px; font-family: var(--font-mono); color: var(--muted); margin-top: 4px; }

        .settings-form label { font-size: 11px; font-family: var(--font-mono); text-transform: uppercase; letter-spacing: 0.08em; color: var(--muted); display: block; margin-bottom: 6px; margin-top: 14px; }
        .settings-form label:first-child { margin-top: 0; }
        .settings-form input, .settings-form select { width: 100%; padding: 10px 12px; background: rgba(255,255,255,0.5); border: 1px solid var(--border-gold); border-radius: var(--radius-md); color: var(--ink); font-family: var(--font-body); font-size: 13px; transition: border-color 0.2s; outline: none; }
        .settings-form input:focus, .settings-form select:focus { border-color: var(--forest); }
        .settings-form select { cursor: pointer; }

        .save-btn { margin-top: 18px; background: linear-gradient(135deg, var(--forest), var(--forest-mid)); border: none; padding: 10px 22px; border-radius: var(--radius-md); color: white; font-weight: 500; cursor: pointer; transition: 0.2s; font-family: var(--font-body); font-size: 13px; }
        .save-btn:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(26,92,46,0.25); }

        .settings-note { font-size: 11px; color: var(--muted); margin-top: 14px; font-style: italic; font-family: var(--font-mono); line-height: 1.5; }

        /* ════════════════════════════════════════════
           ── ENHANCED CHAT MODAL ──
        ════════════════════════════════════════════ */

        /* Override the generic modal-panel-content for chat */
        #chatModal .modal-panel-content {
            max-width: 500px;
            max-height: 90vh;
            border-radius: 20px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            border: 1px solid var(--border-gold);
            box-shadow:
                0 30px 80px rgba(26,18,8,0.25),
                0 0 0 1px rgba(212,160,23,0.12),
                inset 0 1px 0 rgba(255,255,255,0.6);
        }

        /* Chat Header */
        .chat-header {
            padding: 0;
            background: linear-gradient(135deg, var(--forest-deep) 0%, var(--forest) 60%, var(--forest-mid) 100%);
            position: relative;
            overflow: hidden;
            flex-shrink: 0;
        }

        .chat-header::before {
            content: '';
            position: absolute; inset: 0;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.65' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.08'/%3E%3C/svg%3E");
            background-size: 200px 200px;
            pointer-events: none;
        }

        .chat-header::after {
            content: '';
            position: absolute;
            bottom: 0; left: 0; right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(212,160,23,0.5), transparent);
        }

        .chat-header-inner {
            padding: 18px 20px 16px;
            display: flex;
            align-items: center;
            gap: 14px;
            position: relative;
            z-index: 1;
        }

        .chat-admin-avatar {
            width: 44px; height: 44px;
            border-radius: 50%;
            background: linear-gradient(135deg, rgba(212,160,23,0.3), rgba(212,160,23,0.15));
            border: 2px solid rgba(212,160,23,0.5);
            display: flex; align-items: center; justify-content: center;
            font-size: 18px; color: var(--gold-bright);
            flex-shrink: 0;
            box-shadow: 0 0 0 3px rgba(212,160,23,0.12), 0 4px 12px rgba(0,0,0,0.2);
            position: relative;
        }

        .chat-admin-avatar .online-dot {
            position: absolute;
            bottom: 1px; right: 1px;
            width: 10px; height: 10px;
            background: #22c55e;
            border-radius: 50%;
            border: 2px solid var(--forest-deep);
            animation: pulse-online 2s ease-in-out infinite;
        }

        @keyframes pulse-online {
            0%, 100% { box-shadow: 0 0 0 0 rgba(34,197,94,0.5); }
            50% { box-shadow: 0 0 0 4px rgba(34,197,94,0); }
        }

        .chat-header-info { flex: 1; }

        .chat-header-info h3 {
            font-family: var(--font-display);
            font-size: 17px; font-weight: 700;
            color: white;
            letter-spacing: -0.01em;
            line-height: 1.2;
        }

        .chat-header-info .chat-status {
            display: flex; align-items: center; gap: 5px;
            font-size: 10px; font-family: var(--font-mono);
            color: rgba(255,255,255,0.55);
            margin-top: 3px; letter-spacing: 0.05em;
        }

        .chat-status-dot {
            width: 6px; height: 6px;
            border-radius: 50%;
            background: #22c55e;
            animation: sb-blink 2s ease-in-out infinite;
            box-shadow: 0 0 6px rgba(34,197,94,0.8);
        }

        .chat-close-btn {
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.15);
            color: rgba(255,255,255,0.7);
            width: 30px; height: 30px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 14px;
            display: flex; align-items: center; justify-content: center;
            transition: all 0.2s;
            flex-shrink: 0;
        }

        .chat-close-btn:hover {
            background: rgba(155,28,28,0.4);
            border-color: rgba(155,28,28,0.5);
            color: white;
            transform: rotate(90deg);
        }

        /* Gold accent bar under header */
        .chat-header-bar {
            height: 3px;
            background: linear-gradient(90deg, var(--gold), var(--gold-bright), var(--gold));
            background-size: 200% 100%;
            animation: shimmer-bar 2.5s linear infinite;
        }

        @keyframes shimmer-bar {
            0% { background-position: -200% 0; }
            100% { background-position: 200% 0; }
        }

        /* Chat Messages Area */
        .chat-messages-area {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
            background:
                linear-gradient(180deg, rgba(250,246,238,0.95) 0%, rgba(245,239,224,0.95) 100%);
            min-height: 260px;
            max-height: 340px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            scroll-behavior: smooth;
        }

        .chat-messages-area::-webkit-scrollbar { width: 4px; }
        .chat-messages-area::-webkit-scrollbar-track { background: transparent; }
        .chat-messages-area::-webkit-scrollbar-thumb { background: var(--border-gold); border-radius: 10px; }

        /* Day separator */
        .chat-day-sep {
            display: flex; align-items: center; gap: 10px;
            margin: 4px 0;
        }

        .chat-day-sep::before, .chat-day-sep::after {
            content: ''; flex: 1; height: 1px;
            background: linear-gradient(90deg, transparent, var(--border-gold), transparent);
        }

        .chat-day-sep span {
            font-size: 9px; font-family: var(--font-mono); color: var(--muted);
            letter-spacing: 0.1em; text-transform: uppercase; white-space: nowrap;
            background: rgba(250,246,238,0.8);
            padding: 2px 8px;
            border-radius: 20px;
            border: 1px solid var(--border-gold);
        }

        /* Message bubble base */
        .chat-bubble-wrap {
            display: flex;
            align-items: flex-end;
            gap: 8px;
            animation: bubbleIn 0.25s cubic-bezier(0.34,1.56,0.64,1) both;
        }

        @keyframes bubbleIn {
            from { opacity: 0; transform: translateY(10px) scale(0.95); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }

        .chat-bubble-wrap.sent {
            flex-direction: row-reverse;
        }

        /* Mini avatar in chat */
        .chat-mini-avatar {
            width: 28px; height: 28px;
            border-radius: 50%;
            flex-shrink: 0;
            display: flex; align-items: center; justify-content: center;
            font-size: 11px; font-weight: 700; font-family: var(--font-display);
            letter-spacing: 0;
        }

        .chat-mini-avatar.admin {
            background: linear-gradient(135deg, var(--forest), var(--forest-mid));
            color: white;
            box-shadow: 0 2px 6px rgba(26,92,46,0.3);
        }

        .chat-mini-avatar.user {
            background: linear-gradient(135deg, var(--gold), var(--gold-bright));
            color: var(--forest-deep);
            box-shadow: 0 2px 6px rgba(212,160,23,0.3);
        }

        /* The bubble itself */
        .chat-bubble {
            max-width: 72%;
            padding: 10px 14px;
            border-radius: 16px;
            font-size: 13px;
            line-height: 1.55;
            position: relative;
        }

        /* Received (admin) bubble */
        .chat-bubble.received {
            background: white;
            color: var(--ink-soft);
            border: 1px solid var(--border);
            border-bottom-left-radius: 4px;
            box-shadow: 0 2px 8px rgba(26,18,8,0.06);
        }

        /* Sent (user) bubble */
        .chat-bubble.sent {
            background: linear-gradient(135deg, var(--forest), var(--forest-mid));
            color: white;
            border-bottom-right-radius: 4px;
            box-shadow: 0 2px 8px rgba(26,92,46,0.25);
        }

        .chat-bubble-time {
            font-size: 9px;
            font-family: var(--font-mono);
            margin-top: 4px;
            display: block;
            letter-spacing: 0.04em;
        }

        .chat-bubble.received .chat-bubble-time { color: var(--muted-light); }
        .chat-bubble.sent     .chat-bubble-time { color: rgba(255,255,255,0.55); }

        /* Empty state */
        .chat-empty-state {
            flex: 1;
            display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            gap: 10px; padding: 30px;
            text-align: center;
        }

        .chat-empty-icon {
            width: 52px; height: 52px;
            border-radius: 50%;
            background: var(--forest-pale);
            border: 1px solid var(--border);
            display: flex; align-items: center; justify-content: center;
            font-size: 22px; color: var(--forest);
            margin-bottom: 4px;
        }

        .chat-empty-state h4 {
            font-family: var(--font-display);
            font-size: 15px; font-weight: 600;
            color: var(--forest-deep);
        }

        .chat-empty-state p {
            font-size: 11px; font-family: var(--font-mono);
            color: var(--muted); letter-spacing: 0.04em; line-height: 1.6;
            max-width: 200px;
        }

        /* Chat Footer / Input */
        .chat-footer {
            padding: 14px 16px;
            background: rgba(250,246,238,0.95);
            border-top: 1px solid var(--border-gold);
            flex-shrink: 0;
        }

        /* Quick reply chips */
        .chat-quick-replies {
            display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 10px;
        }

        .chat-chip {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 10px; font-family: var(--font-mono);
            background: rgba(255,255,255,0.6);
            border: 1px solid var(--border-gold);
            color: var(--forest-deep);
            cursor: pointer; letter-spacing: 0.04em;
            transition: all 0.15s;
            white-space: nowrap;
        }

        .chat-chip:hover {
            background: var(--forest-pale);
            border-color: var(--forest);
            transform: translateY(-1px);
        }

        /* Input row */
        .chat-input-row {
            display: flex; gap: 8px; align-items: center;
        }

        .chat-input-wrap {
            flex: 1;
            position: relative;
            background: white;
            border: 1.5px solid var(--border-gold);
            border-radius: 24px;
            transition: border-color 0.2s, box-shadow 0.2s;
            display: flex; align-items: center;
            overflow: hidden;
        }

        .chat-input-wrap:focus-within {
            border-color: var(--forest);
            box-shadow: 0 0 0 3px rgba(26,92,46,0.1);
        }

        .chat-text-input {
            flex: 1;
            padding: 10px 14px;
            background: transparent;
            border: none;
            outline: none;
            font-size: 13px;
            font-family: var(--font-body);
            color: var(--ink);
        }

        .chat-text-input::placeholder { color: var(--muted-light); }

        .chat-attach-btn {
            padding: 0 12px;
            background: none; border: none;
            color: var(--muted);
            cursor: pointer; font-size: 14px;
            transition: color 0.2s;
            flex-shrink: 0;
        }

        .chat-attach-btn:hover { color: var(--forest); }

        .chat-send-btn {
            width: 40px; height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--forest), var(--forest-mid));
            border: none; color: white;
            font-size: 14px; cursor: pointer;
            display: flex; align-items: center; justify-content: center;
            transition: all 0.2s; flex-shrink: 0;
            box-shadow: 0 3px 10px rgba(26,92,46,0.3);
        }

        .chat-send-btn:hover {
            transform: scale(1.08) translateY(-1px);
            box-shadow: 0 5px 16px rgba(26,92,46,0.4);
            background: linear-gradient(135deg, var(--forest-mid), var(--forest-light));
        }

        .chat-send-btn:active {
            transform: scale(0.95);
        }

        /* Typing indicator */
        .chat-typing {
            display: none;
            align-items: center; gap: 4px;
            padding: 8px 12px;
            background: white; border: 1px solid var(--border);
            border-radius: 14px; border-bottom-left-radius: 4px;
            width: fit-content;
            box-shadow: 0 2px 8px rgba(26,18,8,0.06);
        }

        .chat-typing.visible { display: flex; }

        .typing-dot {
            width: 6px; height: 6px;
            border-radius: 50%;
            background: var(--forest);
            animation: typing-bounce 1.2s ease-in-out infinite;
        }

        .typing-dot:nth-child(1) { animation-delay: 0s; }
        .typing-dot:nth-child(2) { animation-delay: 0.2s; }
        .typing-dot:nth-child(3) { animation-delay: 0.4s; }

        @keyframes typing-bounce {
            0%, 80%, 100% { transform: translateY(0); opacity: 0.4; }
            40% { transform: translateY(-5px); opacity: 1; }
        }

        /* Sent status icons */
        .msg-status { font-size: 9px; display: inline-flex; align-items: center; gap: 2px; }
        .msg-status.delivered { color: rgba(255,255,255,0.5); }
        .msg-status.read { color: var(--gold-bright); }

        /* ── RESPONSIVE ── */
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
            .card-grid { grid-template-columns: 1fr; }
            #chatModal .modal-panel-content { max-width: 95vw; }
        }

        @media (max-width: 600px) {
            .woc-stats { flex-direction: column; }
            .woc-stat-item { border-right: none; border-bottom: 1px solid var(--border-gold); }
            .woc-stat-item:last-child { border-bottom: none; }
            .user-area { gap: 8px; }
            .user-badge { display: none; }
            .woc-greet-text h2 { font-size: 18px; }
        }

        @keyframes slideDown {
            from { transform: translateY(-30px); opacity: 0; }
            to   { transform: translateY(0); opacity: 1; }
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

    <!-- ── SIDEBAR ── -->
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
            <a href="user_home.php" class="nav-item active"><i class="fas fa-home"></i> Dashboard</a>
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

    <!-- ── MAIN CONTENT ── -->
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
                <button class="icon-topbar-btn" id="chatBtn" title="Message Admin">
                    <i class="fas fa-comments"></i>
                </button>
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

            <!-- Welcome + Stats -->
            <div class="welcome-overview-card">
                <div class="woc-inner">
                    <div class="woc-greet">
                        <div class="woc-greet-top">
                            <div class="user-avatar">
                                <?php echo strtoupper(substr($user['first_name'],0,1).substr($user['last_name'],0,1)); ?>
                            </div>
                            <div class="woc-greet-text">
                                <h2>Welcome, <?= htmlspecialchars($user['first_name']) ?> 👋</h2>
                                <div class="role-badge"><i class="fas fa-user" style="font-size:9px;"></i> Registered User</div>
                            </div>
                        </div>
                        <p class="woc-greet-sub">Access building permit applications and track your requests. Submit applications, upload requirements, and monitor your permit status — all from this portal.</p>
                    </div>
                    <div class="woc-stats">
                        <div class="woc-stat-item">
                            <div class="woc-stat-icon pending"><i class="fas fa-hourglass-half"></i></div>
                            <div class="woc-stat-info">
                                <div class="woc-stat-number"><?= $pendingAppsCount ?></div>
                                <div class="woc-stat-label">Pending</div>
                            </div>
                        </div>
                        <div class="woc-stat-item">
                            <div class="woc-stat-icon approved"><i class="fas fa-check-circle"></i></div>
                            <div class="woc-stat-info">
                                <div class="woc-stat-number"><?= $approvedAppsCount ?></div>
                                <div class="woc-stat-label">Approved</div>
                            </div>
                        </div>
                        <div class="woc-stat-item">
                            <div class="woc-stat-icon total"><i class="fas fa-file-alt"></i></div>
                            <div class="woc-stat-info">
                                <div class="woc-stat-number"><?= $totalAppsCount ?></div>
                                <div class="woc-stat-label">Total Apps</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Two-column cards -->
            <div class="card-grid">
                <div class="card">
                    <div class="card-header">
                        <div class="card-header-icon"><i class="fas fa-landmark"></i></div>
                        <div>
                            <h3>Office of the Municipal Engineer</h3>
                            <p>About our office &amp; services</p>
                        </div>
                    </div>
                    <div class="office-body">
                        <p>The Office of the Municipal Engineer is responsible for planning, designing, and supervising infrastructure projects within the municipality — including roads, bridges, drainage systems, and public buildings.</p>
                        <p>This system streamlines the process of applying for building permits, allowing residents to submit applications, upload requirements, and track their request status online.</p>
                        <p>The office aims to improve transparency, efficiency, and accessibility of services while ensuring all constructions comply with existing engineering standards and regulations.</p>
                    </div>
                    <a href="request_application.php" class="apply-btn">
                        Request for Application <i class="fas fa-arrow-right"></i>
                    </a>
                </div>

                <div class="card">
                    <div class="card-header">
                        <div class="card-header-icon"><i class="fas fa-th-large"></i></div>
                        <div>
                            <h3>Quick Access</h3>
                            <p>Navigate to key sections</p>
                        </div>
                    </div>
                    <div class="quick-links">
                        <a href="request_application.php" class="quick-link-item">
                            <div class="quick-link-icon green"><i class="fas fa-plus-circle"></i></div>
                            <span>New Application</span>
                            <i class="fas fa-chevron-right quick-link-arrow"></i>
                        </a>
                        <a href="my_applications.php" class="quick-link-item">
                            <div class="quick-link-icon gold"><i class="fas fa-file-alt"></i></div>
                            <span>My Applications</span>
                            <i class="fas fa-chevron-right quick-link-arrow"></i>
                        </a>
                        <a href="my_applications.php?filter=approved" class="quick-link-item">
                            <div class="quick-link-icon green"><i class="fas fa-check-circle"></i></div>
                            <span>Approved Permits</span>
                            <i class="fas fa-chevron-right quick-link-arrow"></i>
                        </a>
                        <a href="my_applications.php?filter=pending" class="quick-link-item">
                            <div class="quick-link-icon gold"><i class="fas fa-hourglass-half"></i></div>
                            <span>Pending Applications</span>
                            <i class="fas fa-chevron-right quick-link-arrow"></i>
                        </a>
                        <a href="about.php" class="quick-link-item">
                            <div class="quick-link-icon red"><i class="fas fa-info-circle"></i></div>
                            <span>About Us</span>
                            <i class="fas fa-chevron-right quick-link-arrow"></i>
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════
     ── ENHANCED CHAT MODAL ──
══════════════════════════════════════════════ -->
<div class="modal" id="chatModal">
    <div class="modal-panel-content" style="display:flex;flex-direction:column;">

        <!-- Header -->
        <div class="chat-header">
            <div class="chat-header-inner">
                <div class="chat-admin-avatar">
                    <i class="fas fa-user-shield"></i>
                    <span class="online-dot"></span>
                </div>
                <div class="chat-header-info">
                    <h3>Municipal Engineering Office</h3>
                    <div class="chat-status">
                        <span class="chat-status-dot"></span>
                        Admin Support · Online
                    </div>
                </div>
                <button class="chat-close-btn" onclick="closeChatModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="chat-header-bar"></div>
        </div>

        <!-- Messages -->
        <div class="chat-messages-area" id="chatMessages">
            <!-- JS-rendered content goes here -->
            <div class="chat-empty-state" id="chatEmptyState">
                <div class="chat-empty-icon"><i class="fas fa-comments"></i></div>
                <h4>Start a conversation</h4>
                <p>Send a message to the admin team and we'll get back to you shortly.</p>
            </div>
        </div>

        <!-- Footer -->
        <div class="chat-footer">
            <!-- Quick reply chips -->
            <div class="chat-quick-replies">
                <button class="chat-chip" onclick="fillInput('What is the status of my application?')">Application status?</button>
                <button class="chat-chip" onclick="fillInput('What are the requirements for a building permit?')">Requirements?</button>
                <button class="chat-chip" onclick="fillInput('How long does approval take?')">Processing time?</button>
            </div>

            <!-- Input row -->
            <form id="chatForm">
                <div class="chat-input-row">
                    <div class="chat-input-wrap">
                        <input
                            type="text"
                            id="chatInput"
                            class="chat-text-input"
                            placeholder="Type your message…"
                            autocomplete="off"
                            required
                        >
                        <button type="button" class="chat-attach-btn" title="Attach file">
                            <i class="fas fa-paperclip"></i>
                        </button>
                    </div>
                    <button type="submit" class="chat-send-btn" title="Send">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </div>
            </form>
        </div>

    </div>
</div>

<!-- ── PROFILE MODAL ── -->
<div class="modal" id="profileModal">
    <div class="modal-panel-content">
        <div class="modal-panel-header">
            <h2><i class="fas fa-user-circle"></i> My Profile</h2>
            <button class="close-modal" onclick="closeProfileModal()">&times;</button>
        </div>
        <div class="modal-panel-body">
            <div class="profile-avatar">
                <?= strtoupper(substr($user['first_name'],0,1).substr($user['last_name'],0,1)) ?>
            </div>
            <div class="info-grid">
                <div class="info-item">
                    <span class="label">Full Name</span>
                    <span class="value"><?= htmlspecialchars($fullname) ?></span>
                </div>
                <div class="info-item">
                    <span class="label">User ID</span>
                    <span class="value"><?= htmlspecialchars($formattedId) ?></span>
                </div>
                <div class="info-item">
                    <span class="label">Email</span>
                    <span class="value"><?= htmlspecialchars($user['email']) ?></span>
                </div>
                <div class="info-item">
                    <span class="label">Phone</span>
                    <span class="value"><?= htmlspecialchars($user['phone'] ?: '—') ?></span>
                </div>
                <div class="info-item">
                    <span class="label">Address</span>
                    <span class="value"><?= htmlspecialchars($user['address'] ?: '—') ?></span>
                </div>
                <div class="info-item">
                    <span class="label">Member Since</span>
                    <span class="value"><?= $joinDate ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ── NOTIFICATIONS MODAL ── -->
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
                        <div class="notif-time"><i class="fas fa-clock" style="font-size:9px;margin-right:4px;"></i><?= date('M d, Y h:i A', strtotime($notif['created_at'])) ?></div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="text-align:center;padding:32px 0;color:var(--muted);">
                    <i class="fas fa-bell-slash" style="font-size:32px;display:block;margin-bottom:10px;opacity:0.4;"></i>
                    <span style="font-family:var(--font-mono);font-size:12px;letter-spacing:0.06em;">No notifications yet</span>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ── SETTINGS MODAL ── -->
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
                <select name="notify_email">
                    <option value="yes">Enable</option>
                    <option value="no">Disable</option>
                </select>
                <button type="submit" class="save-btn"><i class="fas fa-save" style="margin-right:6px;"></i>Save Changes</button>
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

    // ══════════════════════════════════════
    // ENHANCED CHAT LOGIC
    // ══════════════════════════════════════

    var userInitials = "<?= strtoupper(substr($user['first_name'],0,1).substr($user['last_name'],0,1)) ?>";

    function formatChatTime(dateStr) {
        if (!dateStr) {
            var now = new Date();
            return now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
        }
        return new Date(dateStr).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
    }

    function scrollToBottom() {
        var area = document.getElementById('chatMessages');
        area.scrollTop = area.scrollHeight;
    }

    function fillInput(text) {
        document.getElementById('chatInput').value = text;
        document.getElementById('chatInput').focus();
    }

    function renderMessages(response) {
        var area = document.getElementById('chatMessages');

        try {
            var data = JSON.parse(response);
            if (data.error) {
                area.innerHTML = '<div class="chat-empty-state"><p>' + data.error + '</p></div>';
                return;
            }

            var messages = data.messages || [];
            if (messages.length === 0) {
                area.innerHTML = `
                    <div class="chat-empty-state">
                        <div class="chat-empty-icon"><i class="fas fa-comments"></i></div>
                        <h4>Start a conversation</h4>
                        <p>Send a message and the admin team will respond shortly.</p>
                    </div>`;
                return;
            }

            area.innerHTML = '';
            var lastDate = null;

            messages.forEach(function(msg) {
                var msgDate = msg.created_at ? msg.created_at.split(' ')[0] : null;
                if (msgDate && msgDate !== lastDate) {
                    lastDate = msgDate;
                    var divider = document.createElement('div');
                    divider.className = 'chat-date-divider';
                    divider.innerHTML = '<span>' + formatDateLabel(msgDate) + '</span>';
                    area.appendChild(divider);
                }

                var isAdmin = (msg.sender === 'admin');
                var wrap = document.createElement('div');
                wrap.className = 'chat-bubble-wrap ' + (isAdmin ? 'received' : 'sent');

                var timeLabel = msg.created_at ? formatChatTime(msg.created_at) : '';
                var senderLabel = isAdmin ? (msg.sender_name || 'Admin') : 'You';

                wrap.innerHTML =
                    '<div class="chat-mini-avatar">' + (isAdmin ? 'A' : userInitials) + '</div>' +
                    '<div class="chat-bubble ' + (isAdmin ? 'received' : 'sent') + '">' +
                        '<span class="chat-bubble-sender">' + senderLabel + '</span>' +
                        '<span>' + escapeHtml(msg.message) + '</span>' +
                        '<span class="chat-bubble-time">' + timeLabel + '</span>' +
                    '</div>';

                area.appendChild(wrap);
            });

            scrollToBottom();
        } catch(e) {
            // Fallback: render as plain HTML
            area.innerHTML = response;
            scrollToBottom();
        }
    }

    function appendSentBubble(text) {
        var area = document.getElementById('chatMessages');
        // Remove empty state if present
        var empty = area.querySelector('.chat-empty-state');
        if (empty) empty.remove();

        var now = new Date();
        var timeStr = now.toLocaleTimeString('en-US', {hour:'2-digit', minute:'2-digit'});

        var wrap = document.createElement('div');
        wrap.className = 'chat-bubble-wrap sent';
        wrap.innerHTML =
            '<div class="chat-mini-avatar user">' + userInitials + '</div>' +
            '<div class="chat-bubble sent">' +
                '<span>' + escapeHtml(text) + '</span>' +
                '<span class="chat-bubble-time">' + timeStr +
                    ' &nbsp;<span class="msg-status delivered"><i class="fas fa-check-double"></i></span>' +
                '</span>' +
            '</div>';
        area.appendChild(wrap);
        scrollToBottom();
    }

    function escapeHtml(str) {
        return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;');
    }

    function formatDateLabel(dateStr) {
        if (!dateStr) return '';
        var d = new Date(dateStr + 'T00:00:00');
        var today = new Date(); today.setHours(0,0,0,0);
        var yest = new Date(today); yest.setDate(today.getDate() - 1);
        if (d.getTime() === today.getTime()) return 'Today';
        if (d.getTime() === yest.getTime()) return 'Yesterday';
        return d.toLocaleDateString('en-US', {month:'short', day:'numeric', year:'numeric'});
    }

    function formatChatTime(datetimeStr) {
        if (!datetimeStr) return '';
        var d = new Date(datetimeStr.replace(' ','T'));
        return d.toLocaleTimeString('en-US', {hour:'2-digit', minute:'2-digit'});
    }

    function loadChatMessages() {
        var xhr = new XMLHttpRequest();
        xhr.open('GET', 'get_chat_messages.php', true);
        xhr.onload = function() {
            if (xhr.status === 200) {
                renderMessages(xhr.responseText);
            }
        };
        xhr.send();
    }

    var chatBtn = document.getElementById('chatBtn');
    chatBtn.addEventListener('click', function() {
        document.getElementById('chatModal').style.display = 'flex';
        loadChatMessages();
    });

    function closeChatModal() {
        document.getElementById('chatModal').style.display = 'none';
    }

    document.getElementById('chatForm').addEventListener('submit', function(e) {
        e.preventDefault();
        var input = document.getElementById('chatInput');
        var msg = input.value.trim();
        if (!msg) return;

        // Optimistically render the sent bubble immediately
        appendSentBubble(msg);
        input.value = '';

        // Send to backend
        var xhr = new XMLHttpRequest();
        xhr.open('POST', 'send_message.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onload = function() {
            if (xhr.status === 200) {
                // Reload full thread to include any admin reply
                loadChatMessages();
            }
        };
        xhr.send('message=' + encodeURIComponent(msg));
    });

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
        var modals = ['logoutModal','profileModal','notificationsModal','settingsModal','chatModal'];
        modals.forEach(function(id){
            var m = document.getElementById(id);
            if (e.target === m) m.style.display = 'none';
        });
    });
</script>
</body>
</html>
