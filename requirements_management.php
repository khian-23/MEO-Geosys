<?php
session_start();
include 'db.php';

// Protect page - only admin access
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
if (strtolower(trim($_SESSION['role'])) !== 'admin') {
    header("Location: user_home.php");
    exit();
}

// Get admin details
$admin_stmt = $conn->prepare("SELECT first_name, middle_name, last_name FROM users WHERE id = ?");
$admin_stmt->bind_param("i", $_SESSION['user_id']);
$admin_stmt->execute();
$admin_result = $admin_stmt->get_result();
$admin_data = $admin_result->fetch_assoc();
$admin_name = $admin_data['first_name'] . ' ' . ($admin_data['middle_name'] ? $admin_data['middle_name'] . ' ' : '') . $admin_data['last_name'];

// Create upload directory if not exists
$uploadDir = 'uploads/requirement_templates/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// --- Ensure requirements table exists (with 'title' column) ---
$tableCheck = $conn->query("SHOW TABLES LIKE 'requirements'");
if ($tableCheck->num_rows == 0) {
    $conn->query("
        CREATE TABLE `requirements` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `title` varchar(255) NOT NULL,
            `description` text,
            `file_path` varchar(500) DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
}

// --- Process actions ---
$msg = '';
$error = '';

// Handle Add / Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_requirement'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $file = $_FILES['requirement_file'];

    if (empty($title)) {
        $error = "Requirement title is required.";
    } else {
        $filePath = null;
        if ($file && $file['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx', 'zip'];
            if (!in_array($ext, $allowed)) {
                $error = "Invalid file type. Allowed: " . implode(', ', $allowed);
            } elseif ($file['size'] > 10 * 1024 * 1024) {
                $error = "File too large (max 10MB).";
            } else {
                $safeName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($file['name']));
                $targetPath = $uploadDir . $safeName;
                if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                    $filePath = $targetPath;
                } else {
                    $error = "Failed to upload file.";
                }
            }
        }

        if (!$error) {
            $stmt = $conn->prepare("INSERT INTO requirements (title, description, file_path) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $title, $description, $filePath);
            if ($stmt->execute()) {
                $msg = "Requirement added successfully.";
            } else {
                $error = "Database error: " . $conn->error;
            }
            $stmt->close();
        }
    }
    if ($msg) header("Location: requirements_management.php?msg=" . urlencode($msg));
    if ($error) header("Location: requirements_management.php?error=" . urlencode($error));
    exit();
}

// Handle Edit (update title & description)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_requirement'])) {
    $id = (int)$_POST['id'];
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);

    if (empty($title)) {
        $error = "Requirement title is required.";
    } else {
        $stmt = $conn->prepare("UPDATE requirements SET title = ?, description = ? WHERE id = ?");
        $stmt->bind_param("ssi", $title, $description, $id);
        if ($stmt->execute()) {
            $msg = "Requirement updated successfully.";
        } else {
            $error = "Update failed.";
        }
        $stmt->close();
    }
    if ($msg) header("Location: requirements_management.php?msg=" . urlencode($msg));
    if ($error) header("Location: requirements_management.php?error=" . urlencode($error));
    exit();
}

// Handle Delete
if (isset($_GET['delete_id']) && is_numeric($_GET['delete_id'])) {
    $id = (int)$_GET['delete_id'];
    $stmt = $conn->prepare("SELECT file_path FROM requirements WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->bind_result($filePath);
    if ($stmt->fetch() && $filePath && file_exists($filePath)) {
        unlink($filePath);
    }
    $stmt->close();

    $del = $conn->prepare("DELETE FROM requirements WHERE id = ?");
    $del->bind_param("i", $id);
    $del->execute();
    $del->close();
    header("Location: requirements_management.php?msg=" . urlencode("Requirement deleted."));
    exit();
}

// Get all requirements for listing
$requirements = $conn->query("SELECT id, title, description, file_path, created_at FROM requirements ORDER BY created_at DESC");
$reqCount = $conn->query("SELECT COUNT(*) as count FROM requirements")->fetch_assoc()['count'];

$msg = isset($_GET['msg']) ? htmlspecialchars($_GET['msg']) : '';
$error = isset($_GET['error']) ? htmlspecialchars($_GET['error']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>MEO GeoSys — Requirements Management</title>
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

        /* MAIN CONTENT */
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
        .container { padding: 28px; max-width: 1400px; margin: 0 auto; }

        .card {
            background: var(--card-bg); border: 1px solid var(--border-gold);
            border-radius: var(--radius-xl);
            margin-bottom: 24px;
            backdrop-filter: blur(4px);
            transition: all 0.25s;
            overflow: hidden;
        }

        .card:hover {
            border-color: var(--border-strong);
            background: var(--card-hover);
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(26,92,46,0.08);
        }

        /* Unified card header */
        .card-header {
            padding: 20px 24px;
            display: flex;
            align-items: center;
            gap: 14px;
            border-bottom: 1px solid var(--border-gold);
            background: linear-gradient(135deg, rgba(212,160,23,0.06) 0%, transparent 100%);
        }

        .card-header-icon {
            width: 38px; height: 38px;
            border-radius: var(--radius-md);
            background: var(--forest-pale);
            border: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--forest);
            font-size: 16px;
        }

        .card-header h2 {
            font-family: var(--font-display);
            font-size: 20px;
            font-weight: 700;
            color: var(--forest-deep);
            letter-spacing: -0.01em;
            margin: 0;
        }

        .card-header p {
            font-size: 11px;
            color: var(--muted);
            margin-top: 4px;
            font-family: var(--font-mono);
        }

        /* Welcome card special (no internal border) */
        .welcome-overview-card {
            background: var(--card-bg);
            border: 1px solid var(--border-gold);
            border-radius: var(--radius-xl);
            margin-bottom: 24px;
            overflow: hidden;
            transition: all 0.25s;
        }

        .welcome-overview-card:hover {
            border-color: var(--border-strong);
            background: var(--card-hover);
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(26,92,46,0.08);
        }

        .woc-inner {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 0;
            align-items: stretch;
        }

        .woc-greet {
            padding: 24px 28px 24px 24px;
            border-right: 1px solid var(--border-gold);
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 12px;
        }

        .woc-greet-top {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .admin-avatar {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--forest), var(--forest-mid));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            font-weight: 700;
            color: white;
            flex-shrink: 0;
            box-shadow: 0 0 0 3px var(--gold-pale);
            font-family: var(--font-display);
        }

        .woc-greet-text h2 {
            font-family: var(--font-display);
            font-size: 22px;
            font-weight: 700;
            letter-spacing: -0.02em;
            line-height: 1.2;
            color: var(--forest-deep);
        }

        .woc-greet-text .role-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: var(--gold-pale);
            border: 1px solid var(--border-gold);
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 9px;
            font-family: var(--font-mono);
            color: var(--forest-deep);
            margin-top: 5px;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .woc-greet-sub {
            color: var(--muted);
            font-size: 13px;
            line-height: 1.6;
            max-width: 420px;
        }

        .woc-stats {
            display: flex;
            flex-direction: column;
            min-width: 220px;
        }

        .woc-stat-item {
            flex: 1;
            padding: 18px 24px;
            display: flex;
            align-items: center;
            gap: 14px;
            border-bottom: 1px solid var(--border-gold);
            transition: background 0.2s;
        }

        .woc-stat-item:last-child {
            border-bottom: none;
        }

        .woc-stat-item:hover {
            background: rgba(212,160,23,0.06);
        }

        .woc-stat-icon {
            width: 44px;
            height: 44px;
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
            background: rgba(26,92,46,0.12);
            color: var(--forest);
            border: 1px solid rgba(26,92,46,0.25);
        }

        .woc-stat-number {
            font-family: var(--font-display);
            font-size: 28px;
            font-weight: 700;
            color: var(--forest-deep);
            line-height: 1;
        }

        .woc-stat-label {
            font-size: 10px;
            color: var(--muted);
            margin-top: 4px;
            font-family: var(--font-mono);
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        /* Forms & Alerts */
        .alert-success {
            background: rgba(26,92,46,0.15);
            border-left: 4px solid var(--forest);
            padding: 12px 16px;
            border-radius: var(--radius-md);
            margin-bottom: 20px;
            color: var(--forest-deep);
            font-size: 13px;
        }

        .alert-error {
            background: rgba(155,28,28,0.12);
            border-left: 4px solid var(--crimson);
            padding: 12px 16px;
            border-radius: var(--radius-md);
            margin-bottom: 20px;
            color: var(--crimson);
            font-size: 13px;
        }

        .form-group {
            margin-bottom: 20px;
            padding: 0 24px;
        }

        label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: var(--forest-deep);
            margin-bottom: 6px;
            font-family: var(--font-mono);
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        input[type="text"], textarea, input[type="file"] {
            width: 100%;
            padding: 10px 14px;
            background: rgba(255,255,255,0.7);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            font-family: var(--font-body);
            font-size: 13px;
            color: var(--ink);
            outline: none;
            transition: all 0.2s;
        }

        textarea {
            min-height: 80px;
            resize: vertical;
        }

        input:focus, textarea:focus {
            border-color: var(--forest);
            box-shadow: 0 0 0 3px var(--forest-pale);
            background: white;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 20px;
            border-radius: var(--radius-md);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: all 0.2s;
            font-family: var(--font-body);
            margin-left: 24px;
            margin-bottom: 24px;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--forest), var(--forest-mid));
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(26,92,46,0.3);
        }

        .btn-secondary {
            background: var(--gold-pale);
            border: 1px solid var(--border-gold);
            color: var(--forest-deep);
        }

        .btn-secondary:hover {
            background: var(--gold);
            color: white;
            border-color: var(--gold);
        }

        .btn-danger {
            background: var(--crimson-pale);
            color: var(--crimson);
            border: 1px solid rgba(155,28,28,0.3);
        }

        .btn-danger:hover {
            background: var(--crimson);
            color: white;
        }

        .btn-sm {
            padding: 4px 12px;
            font-size: 11px;
            margin: 0;
        }

        .requirements-table {
            width: 100%;
            border-collapse: collapse;
        }

        .requirements-table th, .requirements-table td {
            padding: 14px 12px;
            text-align: left;
            border-bottom: 1px solid var(--border);
            font-size: 13px;
            vertical-align: middle;
        }

        .requirements-table th {
            font-family: var(--font-mono);
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--muted);
            font-weight: 600;
        }

        .requirements-table tr:hover {
            background: rgba(26,92,46,0.03);
        }

        .file-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: var(--forest-pale);
            padding: 4px 10px;
            border-radius: 20px;
            text-decoration: none;
            color: var(--forest);
            font-size: 11px;
            font-family: var(--font-mono);
        }

        .file-link:hover {
            background: var(--forest);
            color: white;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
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
            margin-bottom: 20px;
            color: var(--forest-deep);
        }

        .modal-buttons {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }

        .modal-btn {
            padding: 8px 22px;
            border-radius: var(--radius-md);
            font-weight: 500;
            cursor: pointer;
            border: none;
            transition: 0.2s;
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

        /* RESPONSIVE */
        @media (max-width: 900px) {
            .sidebar {
                transform: translateX(-100%);
                position: fixed;
                z-index: 1000;
                width: 260px;
                box-shadow: 4px 0 24px rgba(26,92,46,0.15);
            }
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
            .requirements-table th, .requirements-table td { padding: 10px 8px; }
            .action-buttons { flex-direction: column; gap: 4px; }
            .form-group { padding: 0 16px; }
            .btn { margin-left: 16px; margin-bottom: 16px; }
        }

        @media (max-width: 600px) {
            .woc-stats { flex-direction: column; }
            .woc-stat-item { border-right: none; border-bottom: 1px solid var(--border-gold); }
            .woc-stat-item:last-child { border-bottom: none; }
            .card-header h2 { font-size: 18px; }
            .woc-greet-text h2 { font-size: 18px; }
            .requirements-table td { font-size: 12px; }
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

            <a href="record_management.php" class="nav-item"><i class="fas fa-folder-open"></i> Record Management</a>
            <a href="requirements_management.php" class="nav-item active"><i class="fas fa-clipboard-list"></i> Requirements Management</a>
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

            <!-- WELCOME OVERVIEW CARD (Header UI) -->
            <div class="welcome-overview-card">
                <div class="woc-inner">
                    <div class="woc-greet">
                        <div class="woc-greet-top">
                            <div class="admin-avatar">
                                <?php
                                    $initial = strtoupper(substr($admin_data['first_name'] ?? 'A', 0, 1));
                                    $initial .= strtoupper(substr($admin_data['last_name'] ?? '', 0, 1));
                                    echo $initial ?: 'A';
                                ?>
                            </div>
                            <div class="woc-greet-text">
                                <h2>Welcome, <?= htmlspecialchars($admin_data['first_name'] ?? 'Admin') ?> 👋</h2>
                                <div class="role-badge"><i class="fas fa-shield-alt"></i> Administrator</div>
                            </div>
                        </div>
                        <div class="woc-greet-sub">
                            Manage building permit requirements and document templates for the Municipal Engineering Office. Upload, edit, or remove requirement definitions as needed.
                        </div>
                    </div>
                    <div class="woc-stats">
                        <div class="woc-stat-item">
                            <div class="woc-stat-icon"><i class="fas fa-clipboard-list"></i></div>
                            <div>
                                <div class="woc-stat-number"><?= $reqCount ?></div>
                                <div class="woc-stat-label">Total Requirements</div>
                            </div>
                        </div>
                        <div class="woc-stat-item">
                            <div class="woc-stat-icon"><i class="fas fa-file-upload"></i></div>
                            <div>
                                <div class="woc-stat-number"><?= $requirements->num_rows ?></div>
                                <div class="woc-stat-label">With Attachments</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($msg): ?>
                <div class="alert-success"><i class="fas fa-check-circle" style="margin-right:8px;"></i> <?= $msg ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert-error"><i class="fas fa-exclamation-triangle" style="margin-right:8px;"></i> <?= $error ?></div>
            <?php endif; ?>

            <!-- ADD NEW REQUIREMENT CARD -->
            <div class="card">
                <div class="card-header">
                    <div class="card-header-icon"><i class="fas fa-plus-circle"></i></div>
                    <div>
                        <h2>Add New Requirement</h2>
                        <p>Upload a new requirement template or reference file</p>
                    </div>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Requirement Name *</label>
                        <input type="text" name="title" required placeholder="e.g., Building Permit Application Form">
                    </div>
                    <div class="form-group">
                        <label>Description (optional)</label>
                        <textarea name="description" placeholder="Brief explanation of this requirement..."></textarea>
                    </div>
                    <div class="form-group">
                        <label>Attach Template / Reference File</label>
                        <input type="file" name="requirement_file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.zip">
                        <small style="font-size: 10px; color: var(--muted); display: block; margin-top: 5px;">Max 10MB. Allowed: PDF, JPG, PNG, DOC, XLS, ZIP</small>
                    </div>
                    <button type="submit" name="add_requirement" class="btn btn-primary"><i class="fas fa-upload"></i> Upload Requirement</button>
                </form>
            </div>

            <!-- EXISTING REQUIREMENTS CARD -->
            <div class="card">
                <div class="card-header">
                    <div class="card-header-icon"><i class="fas fa-list-ul"></i></div>
                    <div>
                        <h2>Existing Requirements</h2>
                        <p>Manage all current requirement templates</p>
                    </div>
                </div>
                <?php if ($requirements->num_rows == 0): ?>
                    <p style="text-align: center; padding: 30px; color: var(--muted);">No requirements defined yet. Use the form above to add one.</p>
                <?php else: ?>
                    <table class="requirements-table">
                        <thead>
                            <tr><th>Name</th><th>Description</th><th>Attachment</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php while ($req = $requirements->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($req['title']) ?></strong></td>
                                    <td><?= nl2br(htmlspecialchars($req['description'] ?: '—')) ?></td>
                                    <td>
                                        <?php if ($req['file_path'] && file_exists($req['file_path'])): ?>
                                            <a href="<?= htmlspecialchars($req['file_path']) ?>" target="_blank" class="file-link"><i class="fas fa-download"></i> View File</a>
                                        <?php else: ?>
                                            <span style="color: var(--muted); font-size: 11px;">No file attached</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="action-buttons">
                                        <button class="btn btn-secondary btn-sm" onclick="openEditModal(<?= $req['id'] ?>, '<?= addslashes(htmlspecialchars($req['title'])) ?>', '<?= addslashes(htmlspecialchars($req['description'])) ?>')"><i class="fas fa-edit"></i> Edit</button>
                                        <button class="btn btn-danger btn-sm" onclick="confirmDelete(<?= $req['id'] ?>)"><i class="fas fa-trash-alt"></i> Delete</button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- EDIT MODAL -->
<div class="modal" id="editModal">
    <div class="modal-content">
        <i class="fas fa-edit"></i>
        <h3>Edit Requirement</h3>
        <form method="POST" action="requirements_management.php">
            <input type="hidden" name="id" id="edit_id">
            <div class="form-group" style="padding:0 0 16px 0;">
                <label>Requirement Name *</label>
                <input type="text" name="title" id="edit_title" required>
            </div>
            <div class="form-group" style="padding:0 0 16px 0;">
                <label>Description</label>
                <textarea name="description" id="edit_description" rows="3"></textarea>
            </div>
            <div class="modal-buttons">
                <button type="button" class="modal-btn modal-btn-cancel" onclick="closeEditModal()">Cancel</button>
                <button type="submit" name="edit_requirement" class="modal-btn modal-btn-confirm">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- DELETE MODAL -->
<div class="modal" id="deleteModal">
    <div class="modal-content">
        <i class="fas fa-trash-alt"></i>
        <h3>Delete Requirement</h3>
        <p>Are you sure you want to permanently delete this requirement? The attached file will also be removed.</p>
        <div class="modal-buttons">
            <button class="modal-btn modal-btn-cancel" onclick="closeDeleteModal()">Cancel</button>
            <button class="modal-btn modal-btn-confirm" id="confirmDeleteBtn">Yes, Delete</button>
        </div>
    </div>
</div>

<script>
    // Date/time update
    function updateDateTime() {
        const now = new Date();
        document.getElementById('currentDate').textContent = now.toLocaleDateString('en-US', { weekday: 'short', year: 'numeric', month: 'short', day: '2-digit' });
        document.getElementById('currentTime').textContent = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    }
    updateDateTime();
    setInterval(updateDateTime, 1000);

    // Sidebar dropdown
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
    if (logoutBtn && logoutModal) {
        logoutBtn.addEventListener('click', () => logoutModal.classList.add('active'));
        cancelLogout.addEventListener('click', () => logoutModal.classList.remove('active'));
        confirmLogout.addEventListener('click', () => window.location.href = 'logout.php');
        window.addEventListener('click', (e) => { if (e.target === logoutModal) logoutModal.classList.remove('active'); });
    }

    // Edit modal
    const editModal = document.getElementById('editModal');
    function openEditModal(id, title, description) {
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_title').value = title;
        document.getElementById('edit_description').value = description;
        editModal.classList.add('active');
    }
    function closeEditModal() {
        editModal.classList.remove('active');
    }

    // Delete modal
    const deleteModal = document.getElementById('deleteModal');
    let deleteId = null;
    function confirmDelete(id) {
        deleteId = id;
        deleteModal.classList.add('active');
    }
    function closeDeleteModal() {
        deleteModal.classList.remove('active');
        deleteId = null;
    }
    const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
    if (confirmDeleteBtn) {
        confirmDeleteBtn.addEventListener('click', () => {
            if (deleteId) {
                window.location.href = 'requirements_management.php?delete_id=' + deleteId;
            }
        });
    }
    window.addEventListener('click', (e) => {
        if (e.target === editModal) closeEditModal();
        if (e.target === deleteModal) closeDeleteModal();
    });
</script>
</body>
</html>