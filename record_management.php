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

// Handle folder actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_folder'])) {
        $folder_name = trim($_POST['folder_name']);
        $description = trim($_POST['description']);
        if (!empty($folder_name)) {
            $stmt = $conn->prepare("INSERT INTO record_folders (folder_name, description) VALUES (?, ?)");
            $stmt->bind_param("ss", $folder_name, $description);
            $stmt->execute();
        }
        header("Location: record_management.php");
        exit();
    }
    if (isset($_POST['move_to_folder']) && isset($_POST['app_ids']) && is_array($_POST['app_ids'])) {
        $target_folder = intval($_POST['target_folder']);
        $app_ids = array_map('intval', $_POST['app_ids']);
        $placeholders = implode(',', array_fill(0, count($app_ids), '?'));
        $stmt = $conn->prepare("UPDATE applications SET folder_id = ? WHERE id IN ($placeholders)");
        $stmt->bind_param('i' . str_repeat('i', count($app_ids)), $target_folder, ...$app_ids);
        $stmt->execute();
        header("Location: record_management.php?folder=" . $target_folder);
        exit();
    }
}

// Delete application
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $app_id = intval($_GET['delete']);
    $app_table = isset($_GET['table']) ? $_GET['table'] : 'applications';
    if ($app_table === 'approved') {
        $stmt = $conn->prepare("DELETE FROM approved_applications WHERE id = ?");
    } else {
        $stmt = $conn->prepare("DELETE FROM applications WHERE id = ?");
    }
    $stmt->bind_param("i", $app_id);
    $stmt->execute();
    $current_folder = isset($_GET['folder']) ? intval($_GET['folder']) : '';
    header("Location: record_management.php" . ($current_folder ? "?folder=" . $current_folder : ""));
    exit();
}

// Update single application status
if (isset($_GET['update_status']) && isset($_GET['status']) && is_numeric($_GET['update_status'])) {
    $app_id = intval($_GET['update_status']);
    $app_table = isset($_GET['table']) ? $_GET['table'] : 'applications';
    $status = $_GET['status'];
    $allowed = ['pending', 'approved', 'rejected'];
    if (in_array($status, $allowed)) {
        if ($app_table !== 'approved') {
            $stmt = $conn->prepare("UPDATE applications SET status = ? WHERE id = ?");
            $stmt->bind_param("si", $status, $app_id);
            $stmt->execute();
        }
    }
    $current_folder = isset($_GET['folder']) ? intval($_GET['folder']) : '';
    header("Location: record_management.php" . ($current_folder ? "?folder=" . $current_folder : ""));
    exit();
}

// Get current folder ID (if selected)
$current_folder = isset($_GET['folder']) && is_numeric($_GET['folder']) ? intval($_GET['folder']) : null;
$folder_name = '';
if ($current_folder) {
    $folder_query = $conn->prepare("SELECT folder_name FROM record_folders WHERE id = ?");
    $folder_query->bind_param("i", $current_folder);
    $folder_query->execute();
    $folder_res = $folder_query->get_result();
    if ($row = $folder_res->fetch_assoc()) {
        $folder_name = $row['folder_name'];
    }
}

// Fetch all folders
$folders_result = $conn->query("SELECT f.*, 
    (SELECT COUNT(*) FROM applications WHERE folder_id = f.id) + 
    (SELECT COUNT(*) FROM approved_applications WHERE folder_id = f.id) as app_count 
    FROM record_folders f ORDER BY f.folder_name DESC");

// For move dropdown, get all folders except current
$other_folders = [];
$folder_list = $conn->query("SELECT id, folder_name FROM record_folders ORDER BY folder_name");
while ($f = $folder_list->fetch_assoc()) {
    if ($f['id'] != $current_folder) {
        $other_folders[] = $f;
    }
}

// Statistics
$total = $conn->query("SELECT COUNT(*) as c FROM applications")->fetch_assoc()['c'];
$pending = $conn->query("SELECT COUNT(*) as c FROM applications WHERE status='pending'")->fetch_assoc()['c'];
$approved = $conn->query("SELECT COUNT(*) as c FROM applications WHERE status='approved'")->fetch_assoc()['c'];
$rejected = $conn->query("SELECT COUNT(*) as c FROM applications WHERE status='rejected'")->fetch_assoc()['c'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>MEO GeoSys — Record Management</title>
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

        .modal form { text-align: left; }

        .modal .form-group label {
            display: block; font-size: 11px; font-family: var(--font-mono);
            color: var(--muted); margin-bottom: 5px; letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .modal .form-group input,
        .modal .form-group textarea {
            width: 100%; padding: 10px 12px;
            background: rgba(255,255,255,0.8); border: 1px solid var(--border);
            border-radius: var(--radius-md); color: var(--ink);
            font-family: var(--font-body); font-size: 13px;
            outline: none; transition: border-color 0.2s;
        }

        .modal .form-group input:focus,
        .modal .form-group textarea:focus {
            border-color: var(--forest-light);
            background: #fff;
            box-shadow: 0 0 0 3px rgba(26,92,46,0.1);
        }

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

        /* Stats Grid */
        .stats-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 14px; margin-bottom: 24px;
        }

        .stat-card {
            background: var(--card-bg); border: 1px solid var(--border-gold);
            border-radius: var(--radius-lg); padding: 18px 16px;
            text-align: center; transition: all 0.2s;
        }

        .stat-card:hover {
            border-color: var(--border-strong);
            background: var(--card-hover);
            transform: translateY(-2px);
        }

        .stat-number {
            font-family: var(--font-display);
            font-size: 32px; font-weight: 700;
            color: var(--forest-deep); line-height: 1;
        }

        .stat-label {
            font-size: 10px; color: var(--muted);
            margin-top: 6px; font-family: var(--font-mono);
            letter-spacing: 0.06em; text-transform: uppercase;
        }

        /* Folders Grid */
        .folders-grid {
            display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
            gap: 14px; margin-bottom: 24px;
        }

        .folder-card {
            background: var(--card-bg); border: 1px solid var(--border-gold);
            border-radius: var(--radius-lg); padding: 20px 16px;
            text-align: center; transition: all 0.2s; cursor: pointer;
        }

        .folder-card:hover {
            border-color: var(--border-strong);
            background: var(--card-hover);
            transform: translateY(-2px);
        }

        .folder-card.active {
            border-color: var(--gold);
            background: linear-gradient(135deg, var(--gold-pale), rgba(26,92,46,0.08));
            box-shadow: 0 0 0 2px rgba(212,160,23,0.2);
        }

        .folder-icon {
            font-size: 32px; color: var(--forest);
            margin-bottom: 10px;
        }

        .folder-name {
            font-family: var(--font-display);
            font-size: 16px; font-weight: 600;
            color: var(--forest-deep); margin-bottom: 4px;
        }

        .folder-count {
            font-size: 10px; color: var(--muted);
            font-family: var(--font-mono); letter-spacing: 0.04em;
        }

        .create-folder-btn {
            border-style: dashed;
            color: var(--forest);
            display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            min-height: 120px;
        }

        .create-folder-btn .folder-icon { color: var(--gold); }

        /* Action Bar */
        .action-bar {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 16px; flex-wrap: wrap; gap: 12px;
        }

        .action-btn {
            display: inline-flex; align-items: center; gap: 8px;
            background: linear-gradient(135deg, var(--forest-deep), var(--forest-mid));
            color: white; padding: 10px 18px; border-radius: var(--radius-md);
            text-decoration: none; font-weight: 500; font-size: 12px;
            font-family: var(--font-body); letter-spacing: 0.04em;
            transition: all 0.15s;
        }

        .action-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 14px rgba(26,92,46,0.25);
        }

        .search-box { flex: 1; min-width: 200px; }

        .search-box input {
            width: 100%; padding: 10px 14px;
            background: rgba(255,255,255,0.8); border: 1px solid var(--border);
            border-radius: var(--radius-md); color: var(--ink);
            font-family: var(--font-body); font-size: 13px;
            outline: none; transition: border-color 0.2s;
        }

        .search-box input::placeholder { color: rgba(26,18,8,0.3); }

        .search-box input:focus {
            border-color: var(--forest-light);
            background: #fff;
            box-shadow: 0 0 0 3px rgba(26,92,46,0.1);
        }

        .search-btn {
            padding: 10px 18px;
            background: linear-gradient(135deg, var(--forest-deep), var(--forest-mid));
            border: none; border-radius: var(--radius-md);
            color: white; cursor: pointer; font-family: var(--font-body);
            font-size: 12px; font-weight: 600; letter-spacing: 0.04em;
            transition: all 0.15s;
        }

        .search-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 14px rgba(26,92,46,0.25);
        }

        /* Table */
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

        .status-badge {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 4px 10px; border-radius: 20px;
            font-size: 10px; font-family: var(--font-mono);
            letter-spacing: 0.04em;
        }

        .status-pending {
            background: var(--gold-pale); color: var(--gold);
            border: 1px solid rgba(212,160,23,0.3);
        }

        .status-approved {
            background: rgba(26,92,46,0.15); color: var(--forest);
            border: 1px solid rgba(26,92,46,0.3);
        }

        .status-rejected {
            background: var(--crimson-pale); color: var(--crimson);
            border: 1px solid rgba(155,28,28,0.3);
        }

        .action-buttons {
            display: flex; gap: 8px; align-items: center; flex-wrap: wrap;
        }

        .action-link {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 6px 12px;
            background: var(--forest-pale); border: 1px solid rgba(26,92,46,0.3);
            border-radius: var(--radius-sm);
            color: var(--forest-mid); text-decoration: none;
            font-size: 11px; font-weight: 500; font-family: var(--font-body);
            transition: all 0.15s;
        }

        .action-link:hover {
            background: rgba(26,92,46,0.15);
            border-color: var(--forest);
        }

        .delete-btn {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 6px 12px;
            background: var(--crimson-pale); border: 1px solid rgba(155,28,28,0.3);
            border-radius: var(--radius-sm);
            color: var(--crimson); cursor: pointer;
            font-size: 11px; font-weight: 500; font-family: var(--font-body);
            transition: all 0.15s;
        }

        .delete-btn:hover {
            background: rgba(155,28,28,0.2);
            border-color: var(--crimson);
        }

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
            .action-bar { flex-direction: column; align-items: stretch; }
            .search-box { min-width: auto; }
            .folders-grid { grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); }
        }

        @media (max-width: 600px) {
            th, td { padding: 10px 8px; font-size: 12px; }
            .card h3 { font-size: 18px; }
            .folders-grid { grid-template-columns: 1fr; }
            .stat-card { padding: 14px 12px; }
            .stat-number { font-size: 28px; }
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

            <a href="record_management.php" class="nav-item active"><i class="fas fa-folder-open"></i> Record Management</a>
            <a href="requirements_management.php" class="nav-item"><i class="fas fa-clipboard-list"></i> Requirements Management</a>
            <a href="manage_user.php" class="nav-item"><i class="fas fa-users-cog"></i> Manage User</a>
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
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card"><div class="stat-number"><?= $total ?></div><div class="stat-label">Total Apps</div></div>
                <div class="stat-card"><div class="stat-number"><?= $pending ?></div><div class="stat-label">Pending</div></div>
                <div class="stat-card"><div class="stat-number"><?= $approved ?></div><div class="stat-label">Approved</div></div>
                <div class="stat-card"><div class="stat-number"><?= $rejected ?></div><div class="stat-label">Rejected</div></div>
            </div>

            <!-- Folders Grid -->
            <div class="card">
                <h3><i class="fas fa-folder-tree"></i> Record Folders</h3>
                <div class="folders-grid">
                    <?php while ($folder = $folders_result->fetch_assoc()): 
                        $active_class = ($current_folder == $folder['id']) ? 'active' : '';
                    ?>
                    <div class="folder-card <?= $active_class ?>" onclick="window.location.href='?folder=<?= $folder['id'] ?>'">
                        <div class="folder-icon"><i class="fas fa-folder"></i></div>
                        <div class="folder-name"><?= htmlspecialchars($folder['folder_name']) ?></div>
                        <div class="folder-count"><?= $folder['app_count'] ?> applications</div>
                    </div>
                    <?php endwhile; ?>
                    <div class="folder-card create-folder-btn" onclick="openCreateFolderModal()">
                        <div class="folder-icon"><i class="fas fa-plus-circle"></i></div>
                        <div class="folder-name">Create New Folder</div>
                        <div class="folder-count">Add a new year or archive</div>
                    </div>
                </div>
            </div>

            <!-- Applications in selected folder -->
            <?php if ($current_folder): ?>
            <?php $folder_search = isset($_GET['folder_search']) ? $conn->real_escape_string($_GET['folder_search']) : ''; ?>
            <?php 
            $apps_result = null;
            $app_table = 'applications';
            if ($current_folder) {
                $checkApproved = $conn->query("SELECT id FROM approved_applications WHERE folder_id = $current_folder LIMIT 1");
                if ($checkApproved && $checkApproved->num_rows > 0) {
                    $query = "SELECT a.*, u.first_name, u.last_name, u.email, u.phone, 'approved' as status, a.approved_at as submitted_at
                              FROM approved_applications a 
                              JOIN users u ON a.user_id = u.id 
                              WHERE a.folder_id = $current_folder";
                    if ($folder_search) {
                        $query .= " AND (a.reference_number LIKE '%$folder_search%' OR u.first_name LIKE '%$folder_search%' OR u.last_name LIKE '%$folder_search%' OR u.email LIKE '%$folder_search%')";
                    }
                    $query .= " ORDER BY a.approved_at DESC";
                    $apps_result = $conn->query($query);
                    $app_table = 'approved';
                } else {
                    $query = "SELECT a.*, u.first_name, u.last_name, u.email, u.phone 
                              FROM applications a 
                              JOIN users u ON a.user_id = u.id 
                              WHERE a.folder_id = $current_folder";
                    if ($folder_search) {
                        $query .= " AND (a.reference_number LIKE '%$folder_search%' OR u.first_name LIKE '%$folder_search%' OR u.last_name LIKE '%$folder_search%' OR u.email LIKE '%$folder_search%')";
                    }
                    $query .= " ORDER BY a.submitted_at DESC";
                    $apps_result = $conn->query($query);
                    $app_table = 'applications';
                }
            }
            ?>
            <div class="card">
                <h3><i class="fas fa-file-alt"></i> Applications in "<?= htmlspecialchars($folder_name) ?>"</h3>
                <?php if ($apps_result && $apps_result->num_rows > 0): ?>
                <div class="action-bar">
                    <a href="create_file.php?folder=<?= $current_folder ?>" class="action-btn"><i class="fas fa-plus"></i> Create File</a>
                    <form method="GET" style="display: flex; gap: 12px; flex: 1; align-items: center;">
                        <input type="hidden" name="folder" value="<?= $current_folder ?>">
                        <div class="search-box">
                            <input type="text" name="folder_search" placeholder="Search reference number, name, email..." value="<?= htmlspecialchars($folder_search) ?>">
                        </div>
                        <button type="submit" class="search-btn"><i class="fas fa-search"></i> Search</button>
                    </form>
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Ref #</th>
                                <th>Applicant</th>
                                <th>Building Type</th>
                                <th>Submitted</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($app = $apps_result->fetch_assoc()): ?>
                                    <tr>
                                        <td style="font-family:var(--font-mono);font-weight:500;"><?= htmlspecialchars($app['reference_number']) ?></td>
                                        <td><?= htmlspecialchars($app['first_name'] . ' ' . $app['last_name']) ?></td>
                                        <td><?= htmlspecialchars($app['building_type'] ?? 'N/A') ?></td>
                                        <td style="font-family:var(--font-mono);"><?= date('M d, Y', strtotime($app['submitted_at'])) ?></td>
                                        <td class="action-buttons">
                                            <a href="view_application_details.php?id=<?= $app['id'] ?>&from=record_management&folder=<?= $current_folder ?>" class="action-link"><i class="fas fa-eye"></i> View</a>
                                            <button class="delete-btn" onclick="showDeleteModal(<?= $app['id'] ?>, '<?= $app_table ?>')"><i class="fas fa-trash"></i> Delete</button>
                                        </td>
                                    </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="action-bar">
                    <a href="create_file.php?folder=<?= $current_folder ?>" class="action-btn"><i class="fas fa-plus"></i> Create File</a>
                </div>
                <div class="empty-state">
                    <i class="fas fa-folder-open"></i>
                    <h4 style="color:var(--muted);margin-bottom:12px;font-family:var(--font-display);font-size:18px;">This folder is empty</h4>
                    <p style="color:var(--muted);margin-bottom:24px;font-size:13px;">Add applications to this folder to get started.</p>
                </div>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div class="card">
                <h3><i class="fas fa-info-circle"></i> Select a Folder</h3>
                <p style="color: var(--muted);">Please click on a folder from the list above to view its applications.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Create Folder Modal -->
    <div class="modal" id="createFolderModal">
        <div class="modal-content" style="max-width: 450px;">
            <i class="fas fa-folder-plus"></i>
            <h3>Create New Folder</h3>
            <form method="POST">
                <div class="form-group" style="margin-bottom: 15px;">
                    <label>Folder Name (e.g., 2025, Archive 2020)</label>
                    <input type="text" name="folder_name" required>
                </div>
                <div class="form-group" style="margin-bottom: 15px;">
                    <label>Description (optional)</label>
                    <textarea name="description" rows="2"></textarea>
                </div>
                <div class="modal-buttons">
                    <button type="submit" name="create_folder" class="modal-btn modal-btn-confirm">Create</button>
                    <button type="button" class="modal-btn modal-btn-cancel" onclick="closeCreateFolderModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal" id="deleteModal">
        <div class="modal-content">
            <i class="fas fa-exclamation-triangle"></i>
            <h3>Confirm Deletion</h3>
            <p>Are you sure you want to delete this application? This action cannot be undone.</p>
            <div class="modal-buttons">
                <button class="modal-btn modal-btn-confirm" id="confirmDelete">Yes, Delete</button>
                <button class="modal-btn modal-btn-cancel" id="cancelDelete">Cancel</button>
            </div>
        </div>
    </div>
</div>

<script>
    // Date & Time
    function updateDateTime() {
        const now = new Date();
        document.getElementById('currentDate').textContent = now.toLocaleDateString('en-US', { weekday: 'short', year: 'numeric', month: 'short', day: '2-digit' });
        document.getElementById('currentTime').textContent = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    }
    updateDateTime();
    setInterval(updateDateTime, 1000);

    // Dropdown toggle for Building Permit
    const dropdownBtn = document.getElementById('dropdownTrigger');
    const dropdownMenu = document.getElementById('dropdownMenu');
    if (dropdownBtn && dropdownMenu) {
        dropdownMenu.style.display = 'none';
        dropdownBtn.addEventListener('click', (e) => {
            e.preventDefault();
            dropdownBtn.classList.toggle('active');
            dropdownMenu.style.display = dropdownMenu.style.display === 'flex' ? 'none' : 'flex';
        });
    }

    // Sidebar mobile toggle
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
    logoutBtn.addEventListener('click', () => logoutModal.classList.add('active'));
    cancelLogout.addEventListener('click', () => logoutModal.classList.remove('active'));
    confirmLogout.addEventListener('click', () => window.location.href = 'logout.php');
    window.addEventListener('click', (e) => { if (e.target === logoutModal) logoutModal.classList.remove('active'); });

    // Create folder modal
    const createFolderModal = document.getElementById('createFolderModal');
    function openCreateFolderModal() { createFolderModal.classList.add('active'); }
    function closeCreateFolderModal() { createFolderModal.classList.remove('active'); }
    window.addEventListener('click', (e) => { if (e.target === createFolderModal) createFolderModal.classList.remove('active'); });

    // Delete modal
    let deleteId = null;
    let deleteTable = 'applications';
    const deleteModal = document.getElementById('deleteModal');
    const confirmDelete = document.getElementById('confirmDelete');
    const cancelDelete = document.getElementById('cancelDelete');
    function showDeleteModal(id, table) {
        deleteId = id;
        deleteTable = table || 'applications';
        deleteModal.classList.add('active');
    }
    confirmDelete.addEventListener('click', () => {
        if (deleteId) {
            let url = `?delete=${deleteId}&table=${deleteTable}`;
            <?php if ($current_folder): ?> url += `&folder=<?= $current_folder ?>`; <?php endif; ?>
            window.location.href = url;
        }
    });
    cancelDelete.addEventListener('click', () => deleteModal.classList.remove('active'));
    window.addEventListener('click', (e) => { if (e.target === deleteModal) deleteModal.classList.remove('active'); });
</script>
</body>
</html>
