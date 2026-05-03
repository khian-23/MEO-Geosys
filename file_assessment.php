<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
if (strtolower(trim($_SESSION['role'])) !== 'admin') {
    header("Location: user_home.php");
    exit();
}

$application_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$folder_id = isset($_GET['folder']) ? intval($_GET['folder']) : 0;
if (!$application_id) {
    header("Location: record_management.php");
    exit();
}

$stmt = $conn->prepare("SELECT a.*, u.first_name, u.last_name, u.middle_name FROM applications a JOIN users u ON a.user_id = u.id WHERE a.id = ?");
$stmt->bind_param("i", $application_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows == 0) {
    header("Location: record_management.php");
    exit();
}
$app = $result->fetch_assoc();

$message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['insert_assessment'])) {
    $permit_number = trim($_POST['permit_number']);
    $assessment_fee = floatval($_POST['assessment_fee']);
    $approved_date = $_POST['approved_date'] ?: null;
    $engineer_name = trim($_POST['engineer_name']);
    $inspector_name = trim($_POST['inspector_name']);
    $additional_remarks = trim($_POST['additional_remarks']);
    
    $check = $conn->query("SHOW TABLES LIKE 'application_assessment'");
    if ($check->num_rows == 0) {
        $conn->query("CREATE TABLE application_assessment (
            id INT AUTO_INCREMENT PRIMARY KEY,
            application_id INT NOT NULL,
            permit_number VARCHAR(100),
            assessment_fee DECIMAL(15,2),
            approved_date DATE,
            engineer_name VARCHAR(255),
            inspector_name VARCHAR(255),
            additional_remarks TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_application_id (application_id)
        )");
    } else {
    // Ensure inspector_name column exists
    $tableCheck = $conn->query("SHOW TABLES LIKE 'application_assessment'");
    if ($tableCheck && $tableCheck->num_rows > 0) {
        $colCheck = $conn->query("SHOW COLUMNS FROM application_assessment LIKE 'inspector_name'");
        if (!$colCheck || $colCheck->num_rows == 0) {
            $conn->query("ALTER TABLE application_assessment ADD COLUMN inspector_name VARCHAR(255) AFTER engineer_name");
        }
    }
    }
    
    $check_exist = $conn->prepare("SELECT id FROM application_assessment WHERE application_id = ?");
    $check_exist->bind_param("i", $application_id);
    $check_exist->execute();
    $check_result = $check_exist->get_result();
    
    $permitEsc = $conn->real_escape_string($permit_number);
    $engineerEsc = $conn->real_escape_string($engineer_name);
    $inspectorEsc = $conn->real_escape_string($inspector_name);
    $remarksEsc = $conn->real_escape_string($additional_remarks);
    $dateEsc = $approved_date ? "'$approved_date'" : "NULL";
    
    if ($check_result->num_rows > 0) {
        $sql = "UPDATE application_assessment SET permit_number = '$permitEsc', assessment_fee = $assessment_fee, approved_date = $dateEsc, engineer_name = '$engineerEsc', inspector_name = '$inspectorEsc', additional_remarks = '$remarksEsc' WHERE application_id = $application_id";
        $conn->query($sql);
    } else {
        $sql = "INSERT INTO application_assessment (application_id, permit_number, assessment_fee, approved_date, engineer_name, inspector_name, additional_remarks)
                VALUES ($application_id, '$permitEsc', $assessment_fee, $dateEsc, '$engineerEsc', '$inspectorEsc', '$remarksEsc')";
        $conn->query($sql);
    }
    
    header("Location: record_management.php?folder=" . $folder_id);
    exit();
}

// Get existing assessment
$stmt2 = $conn->prepare("SELECT * FROM application_assessment WHERE application_id = ?");
$stmt2->bind_param("i", $application_id);
$stmt2->execute();
$assessment = $stmt2->get_result()->fetch_assoc();

// Admin full name for display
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
    <title>MEO GeoSys — Assessment Data</title>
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
            background-image: repeating-linear-gradient(0deg, transparent, transparent 79px, rgba(26,92,46,0.04) 79px, rgba(26,92,46,0.04) 80px);
        }

        /* TOPBAR */
        .topbar {
            display: flex; justify-content: space-between; align-items: center;
            padding: 14px 28px;
            background: rgba(250,246,238,0.85);
            backdrop-filter: blur(16px);
            border-bottom: 1px solid var(--border-gold);
            position: sticky; top: 0; z-index: 99;
        }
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

        /* MAIN CONTAINER */
        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 28px;
            position: relative;
            z-index: 1;
        }

        /* BACK BUTTON */
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 20px;
            border-radius: 40px;
            background: var(--forest-pale);
            border: 1px solid var(--border);
            color: var(--forest);
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            transition: 0.2s;
            margin-bottom: 24px;
        }
        .back-link:hover {
            background: var(--forest-pale);
            border-color: var(--forest);
            transform: translateX(-2px);
        }

        /* APPLICATION INFO CARD */
        .app-info-card {
            background: var(--card-bg);
            border: 1px solid var(--border-gold);
            border-radius: var(--radius-xl);
            padding: 20px 24px;
            margin-bottom: 28px;
            backdrop-filter: blur(4px);
            transition: all 0.25s;
        }
        .app-info-card:hover {
            border-color: var(--border-strong);
            background: var(--card-hover);
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(26,92,46,0.08);
        }
        .app-info-card h2 {
            font-family: var(--font-display);
            font-size: 20px;
            font-weight: 700;
            color: var(--forest-deep);
            margin-bottom: 8px;
        }
        .app-info-card p {
            color: var(--muted);
            font-size: 13px;
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }
        .app-info-card p i {
            color: var(--gold);
            width: 20px;
        }

        /* FORM CARD */
        .form-card {
            background: var(--card-bg);
            border: 1px solid var(--border-gold);
            border-radius: var(--radius-xl);
            overflow: hidden;
            backdrop-filter: blur(4px);
            transition: all 0.25s;
        }
        .form-card:hover {
            border-color: var(--border-strong);
            background: var(--card-hover);
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(26,92,46,0.08);
        }
        .card-header {
            padding: 20px 24px;
            border-bottom: 1px solid var(--border-gold);
            background: linear-gradient(135deg, rgba(212,160,23,0.06) 0%, transparent 100%);
        }
        .card-header h3 {
            font-family: var(--font-display);
            font-size: 18px;
            font-weight: 700;
            color: var(--forest-deep);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .card-header h3 i {
            color: var(--gold);
        }
        .card-body {
            padding: 24px;
        }

        /* FORM GRIDS */
        .form-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 20px;
        }
        .form-row-2col {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 20px;
        }
        .form-group {
            margin-bottom: 0;
        }
        .form-group label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 0.06em;
            font-family: var(--font-mono);
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            background: rgba(255,255,255,0.8);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            color: var(--ink);
            font-size: 14px;
            font-family: var(--font-body);
            transition: all 0.2s;
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--forest);
            box-shadow: 0 0 0 3px rgba(26,92,46,0.1);
            background: rgba(255,255,255,0.95);
        }
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        .submit-wrapper {
            display: flex;
            justify-content: flex-end;
            margin-top: 28px;
        }
        .submit-btn {
            background: linear-gradient(135deg, var(--forest), var(--forest-mid));
            border: none;
            padding: 12px 32px;
            border-radius: var(--radius-md);
            color: white;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-family: var(--font-body);
            letter-spacing: 0.04em;
        }
        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(26,92,46,0.3);
            filter: brightness(1.05);
        }

        /* MESSAGE */
        .message {
            margin-bottom: 20px;
            padding: 14px 20px;
            background: var(--forest-pale);
            border-left: 4px solid var(--forest);
            border-radius: var(--radius-md);
            color: var(--forest-deep);
            font-size: 13px;
            font-weight: 500;
        }

        /* LOGOUT MODAL */
        .logout-modal {
            display: none;
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(26,18,8,0.7);
            backdrop-filter: blur(8px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        .logout-modal.active {
            display: flex;
        }
        .logout-modal-content {
            background: var(--ivory);
            border: 2px solid var(--border-gold);
            border-radius: var(--radius-xl);
            max-width: 400px;
            width: 90%;
            padding: 32px;
            text-align: center;
            backdrop-filter: blur(16px);
            box-shadow: 0 20px 40px rgba(26,92,46,0.2);
        }
        .logout-modal-content i {
            font-size: 48px;
            color: var(--crimson);
            margin-bottom: 16px;
            display: block;
        }
        .logout-modal-content h3 {
            font-family: var(--font-display);
            font-size: 22px;
            color: var(--forest-deep);
            margin-bottom: 10px;
        }
        .logout-modal-content p {
            color: var(--muted);
            font-size: 13px;
            margin-bottom: 24px;
        }
        .logout-modal-buttons {
            display: flex;
            gap: 12px;
            justify-content: center;
        }
        .logout-modal-btn {
            padding: 8px 22px;
            border-radius: var(--radius-md);
            font-family: var(--font-body);
            font-size: 12px;
            font-weight: 500;
            cursor: pointer;
            border: none;
            transition: 0.2s;
        }
        .logout-modal-btn-confirm {
            background: linear-gradient(135deg, var(--crimson), var(--crimson-mid));
            color: white;
        }
        .logout-modal-btn-cancel {
            background: var(--card-bg);
            border: 1px solid var(--border);
            color: var(--forest-deep);
        }

        /* RESPONSIVE */
        @media (max-width: 760px) {
            .form-row, .form-row-2col {
                grid-template-columns: 1fr;
                gap: 16px;
            }
            .container {
                padding: 20px;
            }
            .topbar {
                padding: 12px 20px;
            }
            .admin-badge {
                display: none;
            }
            .app-info-card p {
                flex-direction: column;
                gap: 6px;
            }
        }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: var(--ivory-warm); }
        ::-webkit-scrollbar-thumb { background: var(--forest); border-radius: 10px; }
    </style>
</head>
<body>

<div class="bg-layer"></div>
<div class="bg-texture"></div>
<div class="bg-lines"></div>

<!-- TOPBAR -->
<div class="topbar">
    <div class="datetime-display">
        <span id="currentDate"></span>
        <span id="currentTime"></span>
    </div>
    <div class="user-area">
        <div class="admin-badge"><i class="fas fa-clipboard-check"></i> Assessment</div>
        <button class="logout-btn" id="logoutBtn"><i class="fas fa-sign-out-alt"></i> Logout</button>
    </div>
</div>

<!-- LOGOUT MODAL -->
<div class="logout-modal" id="logoutModal">
    <div class="logout-modal-content">
        <i class="fas fa-sign-out-alt"></i>
        <h3>Confirm Logout</h3>
        <p>Are you sure you want to log out?</p>
        <div class="logout-modal-buttons">
            <button class="logout-modal-btn logout-modal-btn-confirm" id="confirmLogout">Yes, Logout</button>
            <button class="logout-modal-btn logout-modal-btn-cancel" id="cancelLogout">Cancel</button>
        </div>
    </div>
</div>

<!-- MAIN CONTENT -->
<div class="container">
    <a href="file_forms.php?id=<?= $application_id ?>&folder=<?= $folder_id ?>" class="back-link"><i class="fas fa-arrow-left"></i> Back to Forms</a>

    <?php if ($message): ?>
    <div class="message"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <!-- Application Info Card -->
    <div class="app-info-card">
        <h2><i class="fas fa-hashtag" style="color: var(--gold); margin-right: 8px;"></i> <?= htmlspecialchars($app['reference_number']) ?></h2>
        <p><i class="fas fa-user"></i> Applicant: <?= htmlspecialchars($app['first_name'] . ' ' . ($app['middle_name'] ? $app['middle_name'] . ' ' : '') . $app['last_name']) ?> &nbsp;|&nbsp; <i class="fas fa-building"></i> Building Type: <?= htmlspecialchars($app['building_type']) ?></p>
    </div>

    <!-- Assessment Form -->
    <div class="form-card">
        <div class="card-header">
            <h3><i class="fas fa-clipboard-list"></i> Permit Assessment & Personnel</h3>
        </div>
        <div class="card-body">
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label>Permit Number</label>
                        <input type="text" name="permit_number" value="<?= htmlspecialchars($assessment['permit_number'] ?? '') ?>" placeholder="e.g., BP-2024-00123">
                    </div>
                    <div class="form-group">
                        <label>Assessment Fee (PHP)</label>
                        <input type="number" name="assessment_fee" value="<?= htmlspecialchars($assessment['assessment_fee'] ?? '') ?>" placeholder="0.00" step="0.01">
                    </div>
                    <div class="form-group">
                        <label>Date Approved</label>
                        <input type="date" name="approved_date" value="<?= htmlspecialchars($assessment['approved_date'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-row-2col">
                    <div class="form-group">
                        <label>Engineer Name</label>
                        <input type="text" name="engineer_name" value="<?= htmlspecialchars($assessment['engineer_name'] ?? '') ?>" placeholder="Full name">
                    </div>
                    <div class="form-group">
                        <label>Inspector Name</label>
                        <input type="text" name="inspector_name" value="<?= htmlspecialchars($assessment['inspector_name'] ?? '') ?>" placeholder="Full name">
                    </div>
                </div>

                <div class="form-group">
                    <label>Additional Remarks</label>
                    <textarea name="additional_remarks" placeholder="Any notes, conditions, or observations..."><?= htmlspecialchars($assessment['additional_remarks'] ?? '') ?></textarea>
                </div>

                <div class="submit-wrapper">
                    <button type="submit" name="insert_assessment" class="submit-btn"><i class="fas fa-check-circle"></i> Save & Continue</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // DateTime
    function updateDateTime() {
        const now = new Date();
        document.getElementById('currentDate').textContent = now.toLocaleDateString('en-US', { weekday: 'short', year: 'numeric', month: 'short', day: '2-digit' });
        document.getElementById('currentTime').textContent = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    }
    updateDateTime();
    setInterval(updateDateTime, 1000);

    // Logout modal
    const logoutBtn = document.getElementById('logoutBtn');
    const logoutModal = document.getElementById('logoutModal');
    const confirmLogout = document.getElementById('confirmLogout');
    const cancelLogout = document.getElementById('cancelLogout');

    logoutBtn.addEventListener('click', () => logoutModal.classList.add('active'));
    cancelLogout.addEventListener('click', () => logoutModal.classList.remove('active'));
    confirmLogout.addEventListener('click', () => window.location.href = 'logout.php');
    logoutModal.addEventListener('click', (e) => { if (e.target === logoutModal) logoutModal.classList.remove('active'); });
</script>

</body>
</html>
