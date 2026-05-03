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

$folder_id = isset($_GET['folder']) ? intval($_GET['folder']) : 0;
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_record'])) {
    $first_name = $_POST['first_name'] ?? '';
    $middle_name = $_POST['middle_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $address = $_POST['address'] ?? '';
    $contact_number = $_POST['contact_number'] ?? '';
    $email = $_POST['email'] ?? '';
    $building_type = $_POST['building_type'] ?? '';
    $project_name = $_POST['project_name'] ?? '';
    $project_location = $_POST['project_location'] ?? '';
    
    if (!empty($first_name) && !empty($last_name)) {
        $check = $conn->query("SHOW COLUMNS FROM applications LIKE 'applicant_name'");
        if ($check->num_rows == 0) {
            $conn->query("ALTER TABLE applications ADD COLUMN applicant_name VARCHAR(255)");
            $conn->query("ALTER TABLE applications ADD COLUMN applicant_address VARCHAR(255)");
            $conn->query("ALTER TABLE applications ADD COLUMN applicant_contact VARCHAR(100)");
            $conn->query("ALTER TABLE applications ADD COLUMN applicant_email VARCHAR(255)");
        }
        
        $fullName = trim($first_name . ' ' . ($middle_name ? $middle_name . ' ' : '') . $last_name);
        $fullNameEsc = $conn->real_escape_string($fullName);
        $addressEsc = $conn->real_escape_string($address);
        $contactEsc = $conn->real_escape_string($contact_number);
        $emailEsc = $conn->real_escape_string($email);
        $buildingTypeEsc = $conn->real_escape_string($building_type);
        $projectNameEsc = $conn->real_escape_string($project_name);
        $projectLocationEsc = $conn->real_escape_string($project_location);
        
        $sql = "INSERT INTO applications (user_id, reference_number, project_name, project_location, building_type, owner_name, status, folder_id, applicant_name, applicant_address, applicant_contact, applicant_email) 
                VALUES ({$_SESSION['user_id']}, '', '$projectNameEsc', '$projectLocationEsc', '$buildingTypeEsc', '$fullNameEsc', 'pending', $folder_id, '$fullNameEsc', '$addressEsc', '$contactEsc', '$emailEsc')";
        $conn->query($sql);
        
        $application_id = $conn->insert_id;
        $ref_num = date('Y') . '-' . str_pad($application_id, 5, '0', STR_PAD_LEFT);
        $conn->query("UPDATE applications SET reference_number = '$ref_num' WHERE id = $application_id");
        
        if ($application_id > 0) {
            header("Location: file_forms.php?id=" . $application_id . "&folder=" . $folder_id);
            exit();
        }
    }
}

// Admin full name for greeting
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
    <title>MEO GeoSys — Create New File</title>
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
            min-height: 100vh;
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
            background-image: repeating-linear-gradient(0deg, transparent, transparent 79px, rgba(26,92,46,0.04) 79px, rgba(26,92,46,0.04) 80px);
        }
        .app { position: relative; z-index: 2; min-height: 100vh; display: flex; flex-direction: column; }

        /* Topbar */
        .topbar {
            display: flex; justify-content: space-between; align-items: center;
            padding: 14px 28px;
            background: rgba(250,246,238,0.85);
            backdrop-filter: blur(16px);
            border-bottom: 1px solid var(--border-gold);
            position: sticky; top: 0; z-index: 99;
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
        .user-area {
            display: flex;
            align-items: center;
            gap: 16px;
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
            max-width: 1000px;
            margin: 0 auto;
            padding: 28px;
            width: 100%;
        }
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            flex-wrap: wrap;
            gap: 16px;
        }
        .page-header h1 {
            font-family: var(--font-display);
            font-size: 28px;
            font-weight: 700;
            color: var(--forest-deep);
            letter-spacing: -0.02em;
        }
        .page-header h1 i {
            color: var(--gold);
            margin-right: 8px;
        }

        /* Card */
        .form-card {
            background: var(--card-bg);
            backdrop-filter: blur(4px);
            border: 1px solid var(--border-gold);
            border-radius: var(--radius-xl);
            overflow: hidden;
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
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }
        .back-btn {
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
            font-family: var(--font-body);
        }
        .back-btn:hover {
            background: var(--forest-pale);
            border-color: var(--forest);
            transform: translateX(-2px);
        }
        .card-body {
            padding: 24px;
        }
        .section-title {
            font-family: var(--font-display);
            font-size: 18px;
            font-weight: 700;
            color: var(--forest-deep);
            margin: 0 0 20px 0;
            padding-bottom: 8px;
            border-bottom: 2px solid var(--border-gold);
            display: inline-block;
        }
        .section-title i {
            color: var(--gold);
            margin-right: 8px;
        }

        /* Form grids */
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
        .form-group select {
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
        .form-group select:focus {
            outline: none;
            border-color: var(--forest);
            box-shadow: 0 0 0 3px rgba(26,92,46,0.1);
        }
        .form-group select option {
            background: var(--ivory);
            color: var(--ink);
        }
        .submit-wrapper {
            display: flex;
            justify-content: flex-end;
            margin-top: 28px;
        }
        .submit-btn {
            background: linear-gradient(135deg, var(--forest), var(--forest-mid));
            border: none;
            width: 52px;
            height: 52px;
            border-radius: 50%;
            font-size: 18px;
            color: white;
            cursor: pointer;
            transition: 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(26,92,46,0.2);
        }
        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(26,92,46,0.3);
        }

        /* Message */
        .message {
            max-width: 1000px;
            margin: 0 auto 20px;
            padding: 14px 20px;
            background: var(--forest-pale);
            border-left: 4px solid var(--forest);
            border-radius: var(--radius-md);
            color: var(--forest-deep);
            font-size: 13px;
            font-weight: 500;
        }

        /* Responsive */
        @media (max-width: 760px) {
            .form-row, .form-row-2col {
                grid-template-columns: 1fr;
                gap: 16px;
            }
            .container {
                padding: 20px;
            }
            .page-header h1 {
                font-size: 22px;
            }
            .topbar {
                padding: 10px 20px;
            }
            .admin-badge {
                display: none;
            }
        }

        /* Modal */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(26,18,8,0.6);
            backdrop-filter: blur(8px);
            z-index: 500;
            align-items: center;
            justify-content: center;
        }
        .modal-overlay.open {
            display: flex;
        }
        .modal-box {
            background: var(--ivory);
            border: 2px solid var(--border-gold);
            border-radius: var(--radius-xl);
            padding: 28px;
            max-width: 400px;
            width: 90%;
            text-align: center;
            animation: slideUp 0.2s ease;
            box-shadow: 0 20px 60px rgba(26,92,46,0.2);
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(18px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .modal-box i {
            font-size: 44px;
            margin-bottom: 14px;
            color: var(--crimson);
        }
        .modal-box h3 {
            font-family: var(--font-display);
            font-size: 22px;
            margin-bottom: 8px;
            color: var(--forest-deep);
        }
        .modal-box p {
            color: var(--muted);
            font-size: 13px;
            margin-bottom: 24px;
        }
        .modal-btns {
            display: flex;
            gap: 10px;
            justify-content: center;
        }
        .mbtn {
            padding: 10px 26px;
            border-radius: var(--radius-md);
            font-family: var(--font-body);
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: 0.2s;
        }
        .mbtn-confirm {
            background: linear-gradient(135deg, var(--crimson), var(--crimson-mid));
            color: #fff;
        }
        .mbtn-cancel {
            background: rgba(255,255,255,0.7);
            border: 1px solid var(--border);
            color: var(--forest-deep);
        }
        .mbtn:hover {
            opacity: 0.86;
            transform: translateY(-1px);
        }
    </style>
</head>
<body>

<div class="bg-layer"></div>
<div class="bg-texture"></div>
<div class="bg-lines"></div>

<div class="app">
    <!-- Topbar -->
    <div class="topbar">
        <div class="datetime-display">
            <span id="currentDate"></span>
            <span id="currentTime"></span>
        </div>
        <div class="user-area">
            <div class="admin-badge"><i class="fas fa-shield-alt"></i> Admin access</div>
            <button class="logout-btn" id="logoutBtn"><i class="fas fa-sign-out-alt"></i> Logout</button>
        </div>
    </div>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-file-plus"></i> Create New File</h1>
        </div>

        <?php if ($message): ?>
        <div class="message"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <div class="form-card">
            <div class="card-header">
                <a href="record_management.php?folder=<?= $folder_id ?>" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Folder</a>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="section-title"><i class="fas fa-user"></i> Applicant Information</div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>First Name *</label>
                            <input type="text" name="first_name" required placeholder="First Name">
                        </div>
                        <div class="form-group">
                            <label>Middle Name</label>
                            <input type="text" name="middle_name" placeholder="Middle Name">
                        </div>
                        <div class="form-group">
                            <label>Last Name *</label>
                            <input type="text" name="last_name" required placeholder="Last Name">
                        </div>
                    </div>
                    <div class="form-group" style="margin-bottom:20px;">
                        <label>Address</label>
                        <input type="text" name="address" placeholder="Complete Address">
                    </div>
                    <div class="form-row-2col">
                        <div class="form-group">
                            <label>Contact Number</label>
                            <input type="text" name="contact_number" placeholder="Contact Number">
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" placeholder="Email Address">
                        </div>
                    </div>

                    <div class="section-title" style="margin-top:24px;"><i class="fas fa-building"></i> Application Details</div>
                    <div class="form-row-2col">
                        <div class="form-group">
                            <label>Building Type *</label>
                            <select name="building_type" required>
                                <option value="">Select Building Type</option>
                                <option value="Residential">Residential</option>
                                <option value="Commercial">Commercial</option>
                                <option value="Industrial">Industrial</option>
                                <option value="Institutional">Institutional</option>
                                <option value="Hybrid">Hybrid</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Project Name</label>
                            <input type="text" name="project_name" placeholder="Project Name">
                        </div>
                    </div>
                    <div class="form-group" style="margin-bottom:20px;">
                        <label>Project Location</label>
                        <input type="text" name="project_location" placeholder="Project Location">
                    </div>

                    <div class="submit-wrapper">
                        <button type="submit" name="create_record" class="submit-btn"><i class="fas fa-arrow-right"></i></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Logout Modal -->
<div class="modal-overlay" id="logoutModal">
    <div class="modal-box">
        <i class="fas fa-sign-out-alt"></i>
        <h3>Confirm Logout</h3>
        <p>Are you sure you want to log out?</p>
        <div class="modal-btns">
            <button class="mbtn mbtn-confirm" onclick="window.location.href='logout.php'">Yes, Logout</button>
            <button class="mbtn mbtn-cancel" onclick="closeModal('logoutModal')">Cancel</button>
        </div>
    </div>
</div>

<script>
    // Date/Time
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
    logoutBtn.addEventListener('click', () => logoutModal.classList.add('open'));
    function closeModal(id) {
        document.getElementById(id).classList.remove('open');
    }
    window.addEventListener('click', (e) => {
        if (e.target === logoutModal) closeModal('logoutModal');
    });
</script>

</body>
</html>
