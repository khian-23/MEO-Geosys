<?php
session_start();
include 'db.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Check if ID is provided
if (!isset($_GET['id'])) {
    header("Location: download_forms.php");
    exit();
}

$id = intval($_GET['id']);
$user_role = isset($_SESSION['role']) ? htmlspecialchars($_SESSION['role']) : 'User';

/* ===== FETCH FORM ===== */
$stmt = $conn->prepare("SELECT * FROM requirements WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: download_forms.php");
    exit();
}

$form = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>MEO GeoSys — View Form</title>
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
        }

        body {
            font-family: var(--font-body);
            background: var(--ivory);
            color: var(--ink);
            overflow-x: hidden;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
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

        /* Topbar (Simplified, no sidebar) */
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 14px 28px;
            background: rgba(250,246,238,0.85);
            backdrop-filter: blur(16px);
            border-bottom: 1px solid var(--border-gold);
            position: sticky;
            top: 0;
            z-index: 99;
        }

        .logo-area {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .logo-icon {
            width: 38px;
            height: 38px;
            background: linear-gradient(135deg, var(--forest), var(--forest-mid));
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 0 12px var(--gold-glow);
        }

        .logo-icon i {
            font-size: 18px;
            color: white;
        }

        .logo-text h1 {
            font-family: var(--font-display);
            font-size: 20px;
            font-weight: 700;
            color: var(--forest-deep);
            letter-spacing: -0.02em;
        }

        .logo-text p {
            font-size: 9px;
            font-family: var(--font-mono);
            color: var(--muted);
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .user-area {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .role-badge {
            background: var(--gold-pale);
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 10px;
            font-family: var(--font-mono);
            border: 1px solid var(--border-gold);
            color: var(--forest-deep);
            letter-spacing: 0.06em;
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

        /* Container & Card */
        .container {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 32px;
            max-width: 1400px;
            margin: 0 auto;
            width: 100%;
        }

        .card {
            background: var(--card-bg);
            border: 1px solid var(--border-gold);
            border-radius: var(--radius-xl);
            padding: 32px;
            backdrop-filter: blur(8px);
            transition: all 0.25s;
            width: 100%;
            max-width: 1100px;
            position: relative;
        }

        .card:hover {
            border-color: var(--border-strong);
            background: var(--card-hover);
            transform: translateY(-2px);
            box-shadow: 0 12px 28px rgba(26,92,46,0.1);
        }

        /* Close button inside card (top-right) */
        .close-card-btn {
            position: absolute;
            top: 24px;
            right: 24px;
            background: var(--card-bg);
            border: 1px solid var(--border-gold);
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--muted);
            text-decoration: none;
            transition: all 0.2s;
            font-size: 18px;
            z-index: 10;
        }

        .close-card-btn:hover {
            background: var(--crimson-pale);
            border-color: var(--crimson);
            color: var(--crimson);
            transform: rotate(90deg);
        }

        .card-header {
            margin-bottom: 24px;
            padding-right: 48px;
        }

        .card-header h2 {
            font-family: var(--font-display);
            font-size: 28px;
            font-weight: 700;
            color: var(--forest-deep);
            letter-spacing: -0.01em;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .card-header h2 i {
            font-size: 28px;
            color: var(--gold);
        }

        .description {
            color: var(--muted);
            margin: 12px 0 24px 0;
            font-size: 14px;
            line-height: 1.7;
            border-left: 3px solid var(--gold);
            padding-left: 16px;
        }

        .viewer {
            width: 100%;
            height: 550px;
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            overflow: hidden;
            background: rgba(0,0,0,0.03);
            margin: 16px 0;
        }

        iframe {
            width: 100%;
            height: 100%;
            border: none;
        }

        .image-preview {
            max-width: 100%;
            border-radius: var(--radius-lg);
            margin: 16px 0;
            border: 1px solid var(--border);
        }

        .download-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: linear-gradient(135deg, var(--forest), var(--forest-mid));
            border: none;
            padding: 10px 24px;
            border-radius: var(--radius-md);
            color: white;
            font-weight: 500;
            font-size: 13px;
            cursor: pointer;
            transition: 0.2s;
            text-decoration: none;
            margin-top: 12px;
            font-family: var(--font-body);
            letter-spacing: 0.04em;
        }

        .download-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(26,92,46,0.3);
            background: linear-gradient(135deg, var(--forest-mid), var(--forest-light));
        }

        /* Responsive */
        @media (max-width: 900px) {
            .topbar { padding: 12px 20px; }
            .container { padding: 24px 20px; }
            .card { padding: 24px; }
            .card-header h2 { font-size: 22px; }
            .viewer { height: 400px; }
            .close-card-btn { top: 16px; right: 16px; width: 36px; height: 36px; }
        }

        @media (max-width: 550px) {
            .user-area .role-badge { display: none; }
            .logo-text p { display: none; }
            .logo-text h1 { font-size: 16px; }
            .viewer { height: 300px; }
            .card-header h2 { font-size: 18px; }
            .description { font-size: 12px; }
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
    <!-- Topbar (dashboard style) -->
    <div class="topbar">
        <div class="logo-area">
            <div class="logo-icon"><i class="fas fa-draw-polygon"></i></div>
            <div class="logo-text">
                <h1>MEO GeoSys</h1>
                <p>Municipal Engineering Office</p>
            </div>
        </div>
        <div class="user-area">
            <div class="role-badge"><i class="fas fa-user-check"></i> <?= ucfirst($user_role) ?> access</div>
            <form action="logout.php" method="POST" style="margin:0;">
                <button class="logout-btn" type="submit"><i class="fas fa-sign-out-alt"></i> Logout</button>
            </form>
        </div>
    </div>

    <!-- Main Card with close button inside -->
    <div class="container">
        <div class="card">
            <a href="download_forms.php" class="close-card-btn" title="Close">
                <i class="fas fa-times"></i>
            </a>

            <div class="card-header">
                <h2><i class="fas fa-file-alt"></i> <?= htmlspecialchars($form['title']) ?></h2>
            </div>
            <?php if (!empty($form['description'])): ?>
                <div class="description"><?= nl2br(htmlspecialchars($form['description'])) ?></div>
            <?php endif; ?>

            <?php if (!empty($form['file_path'])): ?>
                <?php 
                $file_ext = strtolower(pathinfo($form['file_path'], PATHINFO_EXTENSION));
                $is_pdf = $file_ext === 'pdf';
                $is_image = in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                ?>
                
                <?php if ($is_pdf): ?>
                    <div class="viewer">
                        <iframe src="<?= $form['file_path'] ?>"></iframe>
                    </div>
                <?php elseif ($is_image): ?>
                    <img src="<?= $form['file_path'] ?>" class="image-preview" alt="Form preview">
                <?php else: ?>
                    <p style="color: var(--muted); margin: 16px 0;">This file type cannot be previewed. Please download to view.</p>
                <?php endif; ?>

                <a href="<?= $form['file_path'] ?>" download class="download-btn">
                    <i class="fas fa-download"></i> Download File
                </a>
            <?php else: ?>
                <p style="color: var(--muted); margin: 32px 0; text-align: center;">No file attached to this requirement.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>