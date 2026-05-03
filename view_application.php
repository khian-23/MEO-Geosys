<?php
session_start();
include 'db.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = isset($_SESSION['role']) ? htmlspecialchars($_SESSION['role']) : 'User';

// Check if ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: my_applications.php");
    exit();
}

$app_id = intval($_GET['id']);

// Fetch application – ensure it belongs to the logged-in user
$stmt = $conn->prepare("SELECT * FROM applications WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $app_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: my_applications.php");
    exit();
}

$application = $result->fetch_assoc();

// Documents feature removed
$docs = [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>MEO GeoSys — Application Details</title>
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

        .app { position: relative; z-index: 2; min-height: 100vh; }

        /* Topbar – matching dashboard */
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

        .datetime-display {
            display: flex;
            flex-direction: column;
            font-family: var(--font-mono);
            font-size: 11px;
            color: var(--muted);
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

        .user-area {
            display: flex;
            align-items: center;
            gap: 12px;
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

        /* Main container */
        .container {
            padding: 28px;
            max-width: 1200px;
            margin: 0 auto;
            width: 100%;
        }

        /* Card – same as dashboard */
        .card {
            background: var(--card-bg);
            border: 1px solid var(--border-gold);
            border-radius: var(--radius-xl);
            padding: 28px;
            margin-bottom: 24px;
            backdrop-filter: blur(4px);
            transition: all 0.25s;
        }

        .card:hover {
            border-color: var(--border-strong);
            background: var(--card-hover);
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(26,92,46,0.08);
        }

        .card-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border-gold);
        }

        .card-header-icon {
            width: 34px;
            height: 34px;
            border-radius: var(--radius-md);
            background: var(--forest-pale);
            border: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--forest);
            font-size: 14px;
        }

        .card-header h3 {
            font-family: var(--font-display);
            font-size: 20px;
            font-weight: 700;
            color: var(--forest-deep);
            letter-spacing: -0.01em;
        }

        .card-header p {
            font-size: 11px;
            color: var(--muted);
            font-family: var(--font-mono);
            letter-spacing: 0.04em;
        }

        /* Info grid */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 20px;
            margin-bottom: 16px;
        }

        .info-item {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .info-label {
            font-size: 10px;
            font-family: var(--font-mono);
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 0.09em;
        }

        .info-value {
            font-size: 14px;
            color: var(--ink-soft);
            font-weight: 500;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-family: var(--font-mono);
            font-weight: 600;
            letter-spacing: 0.04em;
        }

        .status-badge::before {
            content: '';
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: currentColor;
        }

        .status-pending {
            background: var(--gold-pale);
            color: var(--gold);
            border: 1px solid rgba(212,160,23,0.35);
        }

        .status-approved {
            background: rgba(26,92,46,0.15);
            color: var(--forest);
            border: 1px solid rgba(26,92,46,0.35);
        }

        .status-rejected {
            background: var(--crimson-pale);
            color: var(--crimson);
            border: 1px solid rgba(155,28,28,0.35);
        }

        /* Remarks box */
        .remarks-box {
            background: rgba(26,92,46,0.06);
            border-radius: var(--radius-lg);
            padding: 16px 20px;
            margin: 18px 0;
            border-left: 3px solid var(--gold);
        }

        .remarks-box p {
            color: var(--ink-soft);
            line-height: 1.6;
            font-size: 13px;
        }

        /* Documents list */
        .doc-list {
            list-style: none;
            margin-top: 8px;
        }

        .doc-list li {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 0;
            border-bottom: 1px solid var(--border);
        }

        .doc-list li:last-child {
            border-bottom: none;
        }

        .doc-list i {
            color: var(--crimson);
            font-size: 18px;
            width: 28px;
        }

        .doc-list a {
            color: var(--forest);
            text-decoration: none;
            font-weight: 500;
            font-size: 13px;
            transition: color 0.2s;
        }

        .doc-list a:hover {
            color: var(--forest-light);
            text-decoration: underline;
        }

        .doc-meta {
            font-size: 10px;
            font-family: var(--font-mono);
            color: var(--muted);
            margin-left: auto;
        }

        /* Back button */
        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            padding: 9px 20px;
            border-radius: var(--radius-md);
            color: var(--forest-deep);
            text-decoration: none;
            margin-top: 20px;
            transition: all 0.2s;
            font-size: 13px;
            font-weight: 500;
        }

        .btn-back:hover {
            background: var(--forest-pale);
            border-color: var(--forest);
            transform: translateX(-3px);
        }

        /* Modal (logout) */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(26,18,8,0.6);
            backdrop-filter: blur(8px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: var(--ivory);
            border: 2px solid var(--border-gold);
            border-radius: var(--radius-xl);
            max-width: 380px;
            width: 90%;
            padding: 28px;
            text-align: center;
            animation: slideDown 0.2s ease;
            box-shadow: 0 20px 60px rgba(26,92,46,0.2);
        }

        @keyframes slideDown {
            from { transform: translateY(-30px); opacity: 0; }
            to   { transform: translateY(0); opacity: 1; }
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
            display: flex;
            gap: 10px;
            justify-content: center;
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

        /* Responsive */
        @media (max-width: 900px) {
            .container { padding: 18px; }
            .topbar { padding: 12px 20px; }
            .datetime-display { display: none; }
            .info-grid { grid-template-columns: 1fr; }
        }

        @media (max-width: 600px) {
            .card { padding: 20px; }
            .card-header h3 { font-size: 18px; }
            .user-area .role-badge { display: none; }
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
    <!-- Topbar (matching dashboard) -->
    <div class="topbar">
        <div class="datetime-display">
            <span id="currentDate"></span>
            <span id="currentTime"></span>
        </div>
        <div class="user-area">
            <div class="role-badge"><i class="fas fa-user-check"></i> <?= ucfirst($user_role) ?> access</div>
            <button class="logout-btn" id="logoutBtn"><i class="fas fa-sign-out-alt"></i> Logout</button>
        </div>
    </div>

    <!-- Main content -->
    <div class="container">
        <div class="card">
            <div class="card-header">
                <div class="card-header-icon"><i class="fas fa-file-alt"></i></div>
                <div>
                    <h3>Application Details</h3>
                    <p>Reference: <?= htmlspecialchars($application['reference_number']) ?></p>
                </div>
            </div>

            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Submitted On</span>
                    <span class="info-value"><?= date('F d, Y g:i A', strtotime($application['submitted_at'])) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Last Updated</span>
                    <span class="info-value"><?= date('F d, Y g:i A', strtotime($application['updated_at'])) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Status</span>
                    <span class="info-value">
                        <?php
                        $status = $application['status'];
                        $status_class = 'status-pending';
                        if ($status == 'approved') $status_class = 'status-approved';
                        elseif ($status == 'rejected') $status_class = 'status-rejected';
                        ?>
                        <span class="status-badge <?= $status_class ?>"><?= ucfirst($status) ?></span>
                    </span>
                </div>
            </div>

            <!-- Admin Remarks -->
            <div class="remarks-box">
                <div style="font-family: var(--font-mono); font-size: 10px; color: var(--gold); margin-bottom: 6px; letter-spacing: 0.08em;">
                    <i class="fas fa-comment"></i> ADMIN REMARKS
                </div>
                <?php if (!empty($application['admin_notes'])): ?>
                    <p><?= nl2br(htmlspecialchars($application['admin_notes'])) ?></p>
                <?php else: ?>
                    <p style="font-style: italic;">No remarks yet. Your application is under review.</p>
                <?php endif; ?>
            </div>

             <!-- Document upload feature removed -->

            <a href="my_applications.php" class="btn-back"><i class="fas fa-arrow-left"></i> Back to My Applications</a>
        </div>
    </div>
</div>

<!-- Logout Modal -->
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

<script>
    // Live datetime
    function updateDateTime() {
        const now = new Date();
        document.getElementById('currentDate').textContent = now.toLocaleDateString('en-US', {
            weekday: 'short', year: 'numeric', month: 'short', day: '2-digit'
        });
        document.getElementById('currentTime').textContent = now.toLocaleTimeString('en-US', {
            hour: '2-digit', minute: '2-digit', second: '2-digit'
        });
    }
    updateDateTime();
    setInterval(updateDateTime, 1000);

    // Logout modal logic
    const logoutBtn = document.getElementById('logoutBtn');
    const logoutModal = document.getElementById('logoutModal');
    const confirmLogout = document.getElementById('confirmLogout');
    const cancelLogout = document.getElementById('cancelLogout');

    logoutBtn.addEventListener('click', () => {
        logoutModal.style.display = 'flex';
    });

    confirmLogout.addEventListener('click', () => {
        window.location.href = 'logout.php';
    });

    cancelLogout.addEventListener('click', () => {
        logoutModal.style.display = 'none';
    });

    window.addEventListener('click', (e) => {
        if (e.target === logoutModal) {
            logoutModal.style.display = 'none';
        }
    });
</script>
</body>
</html>