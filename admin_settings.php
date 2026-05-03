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

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Fetch current admin info
$stmt = $conn->prepare("SELECT first_name, middle_name, last_name, email, phone, address FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$admin = $result->fetch_assoc();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $first_name = trim($_POST['first_name']);
        $middle_name = trim($_POST['middle_name']);
        $last_name = trim($_POST['last_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $address = trim($_POST['address']);

        $update_stmt = $conn->prepare("UPDATE users SET first_name = ?, middle_name = ?, last_name = ?, email = ?, phone = ?, address = ? WHERE id = ?");
        $update_stmt->bind_param("ssssssi", $first_name, $middle_name, $last_name, $email, $phone, $address, $user_id);
        if ($update_stmt->execute()) {
            $message = "Profile updated successfully!";
            // Refresh admin data
            $admin = ['first_name' => $first_name, 'middle_name' => $middle_name, 'last_name' => $last_name, 'email' => $email, 'phone' => $phone, 'address' => $address];
        } else {
            $error = "Failed to update profile.";
        }
    }
    elseif (isset($_POST['change_password'])) {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];

        if ($new !== $confirm) {
            $error = "New passwords do not match.";
        } else {
            // Verify current password
            $pass_stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
            $pass_stmt->bind_param("i", $user_id);
            $pass_stmt->execute();
            $pass_result = $pass_stmt->get_result();
            $user_data = $pass_result->fetch_assoc();
            if (password_verify($current, $user_data['password'])) {
                $hashed = password_hash($new, PASSWORD_DEFAULT);
                $update_pass = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $update_pass->bind_param("si", $hashed, $user_id);
                if ($update_pass->execute()) {
                    $message = "Password changed successfully!";
                } else {
                    $error = "Failed to change password.";
                }
            } else {
                $error = "Current password is incorrect.";
            }
        }
    }
    elseif (isset($_POST['save_preferences'])) {
        $notify_email = $_POST['notify_email'] ?? 'yes';
        $theme = $_POST['theme'] ?? 'dark';
        // Save to a settings table (example)
        // For now just show success message
        $message = "Preferences saved! (Theme: $theme, Email notifications: $notify_email)";
        // You can store these in a `admin_settings` table if needed
    }
}

// Get admin full name for display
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
    <title>MEO GeoSys — Admin Settings</title>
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

        /* Settings Cards */
        .settings-card { 
            background: var(--card-bg); 
            border: 1px solid var(--border-gold); 
            border-radius: var(--radius-xl); 
            padding: 28px; 
            margin-bottom: 28px; 
            transition: all 0.25s; 
            backdrop-filter: blur(4px);
        }

        .settings-card:hover { 
            border-color: var(--border-strong); 
            background: var(--card-hover); 
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(26,92,46,0.08);
        }

        .settings-card h3 {
            font-family: var(--font-display);
            font-size: 20px;
            font-weight: 700;
            color: var(--forest-deep);
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            border-left: 3px solid var(--gold);
            padding-left: 14px;
        }

        .settings-card h3 i {
            color: var(--gold);
            font-size: 18px;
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

        .form-group input, .form-group select {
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

        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: var(--forest);
            background: rgba(255,255,255,0.7);
            box-shadow: 0 0 0 2px var(--forest-pale);
        }

        .row2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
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
            margin-top: 8px;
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

        hr {
            border: none;
            border-top: 1px solid var(--border-gold);
            margin: 24px 0;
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

            .menu-toggle { 
                display: flex; align-items: center; justify-content: center;
            }

            .topbar { padding: 12px 18px; }

            .container { padding: 18px; }

            .datetime-display { display: none; }

            .row2 { grid-template-columns: 1fr; gap: 12px; }
        }

        @media (max-width: 600px) {
            .user-area { gap: 8px; }
            .admin-badge { display: none; }
            .settings-card h3 { font-size: 18px; }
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
            <a href="requirements_management.php" class="nav-item"><i class="fas fa-clipboard-list"></i> Requirements Management</a>
            <a href="manage_user.php" class="nav-item"><i class="fas fa-users-cog"></i> Manage User</a>
            <a href="admin_settings.php" class="nav-item active"><i class="fas fa-cog"></i> Settings</a>
            <a href="about_us.php" class="nav-item"><i class="fas fa-info-circle"></i> About Us</a>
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
            <?php if ($message): ?>
                <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($message) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <!-- Profile Information -->
            <div class="settings-card">
                <h3><i class="fas fa-user-circle"></i> Profile Information</h3>
                <form method="POST">
                    <div class="row2">
                        <div class="form-group">
                            <label>First Name</label>
                            <input type="text" name="first_name" value="<?= htmlspecialchars($admin['first_name']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Middle Name</label>
                            <input type="text" name="middle_name" value="<?= htmlspecialchars($admin['middle_name']) ?>">
                        </div>
                    </div>
                    <div class="row2">
                        <div class="form-group">
                            <label>Last Name</label>
                            <input type="text" name="last_name" value="<?= htmlspecialchars($admin['last_name']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Email Address</label>
                            <input type="email" name="email" value="<?= htmlspecialchars($admin['email']) ?>" required>
                        </div>
                    </div>
                    <div class="row2">
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="text" name="phone" value="<?= htmlspecialchars($admin['phone']) ?>">
                        </div>
                        <div class="form-group">
                            <label>Address</label>
                            <input type="text" name="address" value="<?= htmlspecialchars($admin['address'] ?? '') ?>">
                        </div>
                    </div>
                    <button type="submit" name="update_profile" class="btn-primary"><i class="fas fa-save"></i> Update Profile</button>
                </form>
            </div>

            <!-- Change Password -->
            <div class="settings-card">
                <h3><i class="fas fa-lock"></i> Change Password</h3>
                <form method="POST">
                    <div class="form-group">
                        <label>Current Password</label>
                        <input type="password" name="current_password" required>
                    </div>
                    <div class="row2">
                        <div class="form-group">
                            <label>New Password</label>
                            <input type="password" name="new_password" required>
                        </div>
                        <div class="form-group">
                            <label>Confirm New Password</label>
                            <input type="password" name="confirm_password" required>
                        </div>
                    </div>
                    <button type="submit" name="change_password" class="btn-primary"><i class="fas fa-key"></i> Change Password</button>
                </form>
            </div>

            <!-- System Preferences -->
            <div class="settings-card">
                <h3><i class="fas fa-sliders-h"></i> System Preferences</h3>
                <form method="POST">
                    <div class="form-group">
                        <label>Email Notifications</label>
                        <select name="notify_email">
                            <option value="yes">Enable</option>
                            <option value="no">Disable</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Dashboard Theme</label>
                        <select name="theme">
                            <option value="dark">Dark (Default)</option>
                            <option value="light">Light (Coming Soon)</option>
                        </select>
                    </div>
                    <button type="submit" name="save_preferences" class="btn-primary"><i class="fas fa-check"></i> Save Preferences</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    // Date and Time
    function updateDateTime() {
        const now = new Date();
        const options = { weekday: 'short', year: 'numeric', month: 'short', day: '2-digit' };
        document.getElementById('currentDate').textContent = now.toLocaleDateString('en-US', options);
        document.getElementById('currentTime').textContent = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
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
