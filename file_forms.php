Here is the complete, corrected PHP code with duplicates removed and numbering fixed from 1 to 16.

```php
<?php
session_start();
include 'db.php';

// Check if this is an AJAX request to save forms
$is_ajax_input = $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_input_form']);

// Protect page: only admin (skip for AJAX save)
if (!$is_ajax_input) {
    if (!isset($_SESSION['user_id'])) {
        header("Location: index.php");
        exit();
    }
    if (strtolower(trim($_SESSION['role'])) !== 'admin') {
        header("Location: user_home.php");
        exit();
    }
}

// Handle saving input form data
if ($is_ajax_input) {
    header('Content-Type: application/json');
    $application_id = intval($_POST['application_id']);
    $form_id = intval($_POST['form_id']);
    $form_data_json = $_POST['form_data'] ?? '{}';
    
    if ($application_id > 0 && $form_id >= 0) {
        $form_data_json = $conn->real_escape_string($form_data_json);
        $conn->query("DELETE FROM application_form_data WHERE application_id = $application_id AND form_id = $form_id");
        
        $stmt = $conn->prepare("INSERT INTO application_form_data (application_id, form_id, form_data) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $application_id, $form_id, $form_data_json);
        $stmt->execute();
        
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid data']);
    }
    exit();
}

$application_id = intval($_GET['id'] ?? 0);
$app_id = $application_id;

// Load saved input data for all 16 forms (indices 0-15)
$saved_input_forms = [];
if ($application_id > 0) {
    // Map form_id => table_name
    $form_tables = [
        0 => 'location_clearance_data',
        1 => 'unified_building_permit_data',
        2 => 'architectural_permit_front_data',
        3 => 'architectural_permit_back_data',
        4 => 'plumbing_permit_front_data',
        5 => 'plumbing_permit_back_data',
        6 => 'electrical_permit_front_data',
        7 => 'electrical_permit_back_data',
        8 => 'sanitary_permit_front_data',
        9 => 'sanitary_permit_back_data',
        10 => 'fencing_permit_front_data',
        11 => 'fencing_permit_back_data',
        12 => 'civil_structural_front_data',
        13 => 'civil_structural_back_data',
        14 => 'mechanical_permit_data',
        15 => 'electronics_permit_data'
    ];
    
    foreach ($form_tables as $form_id => $table) {
        $result = $conn->query("SELECT id FROM $table WHERE application_id = $application_id LIMIT 1");
        if ($result && $result->num_rows > 0) {
            $saved_input_forms[$form_id] = true;
        }
    }
}

$input_success = isset($_GET['input_success']) && $_GET['saved'] == 1;
$input_form_name = isset($_GET['form_name']) ? htmlspecialchars($_GET['form_name']) : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>MEO GeoSys — Forms Input</title>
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
            scroll-padding-top: 80px;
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

        .container { 
            padding: 28px; 
            max-width: 1100px; 
            margin: 0 auto; 
            position: relative; 
            z-index: 1; 
        }

        .page-header { 
            margin-top: 20px; 
            margin-bottom: 30px; 
            padding-top: 70px; 
            position: relative; 
        }

        .back-btn { 
            display: inline-flex; 
            align-items: center; 
            gap: 8px; 
            color: var(--muted); 
            text-decoration: none; 
            font-size: 13px; 
            margin-bottom: 16px; 
            transition: color 0.2s; 
        }

        .back-btn:hover { 
            color: var(--forest); 
        }

        .page-header h1 { 
            font-family: var(--font-display);
            font-size: 28px; 
            font-weight: 700; 
            color: var(--forest-deep); 
            display: flex; 
            align-items: center; 
            gap: 12px; 
        }

        .page-header h1 i { 
            color: var(--gold); 
        }

        .page-header p { 
            color: var(--muted); 
            font-size: 13px; 
            margin-top: 6px; 
        }

        .category-label { 
            font-family: var(--font-mono); 
            font-size: 11px; 
            color: var(--forest); 
            text-transform: uppercase; 
            letter-spacing: 0.1em; 
            padding: 18px 0 8px 0; 
            border-top: 1px solid var(--border-gold); 
            margin-top: 10px; 
        }

        .category-label:first-of-type { 
            border-top: none; 
            margin-top: 0; 
            padding-top: 0; 
        }

        .forms-list { 
            display: flex; 
            flex-direction: column; 
            gap: 10px; 
        }

        .form-item {
            background: var(--card-bg);
            border: 1px solid var(--border-gold);
            border-radius: var(--radius-xl);
            padding: 16px 20px;
            display: flex;
            align-items: center;
            gap: 16px;
            transition: background 0.2s, border-color 0.2s;
            backdrop-filter: blur(4px);
        }

        .form-item:hover {
            background: var(--card-hover);
            border-color: var(--border-strong);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(26,92,46,0.08);
        }

        .form-num {
            font-family: var(--font-mono);
            font-size: 12px;
            color: var(--gold);
            background: var(--gold-pale);
            border: 1px solid var(--border-gold);
            border-radius: 6px;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-weight: 600;
        }

        .form-info { 
            flex: 1; 
            min-width: 0; 
        }

        .form-title { 
            font-size: 14px; 
            font-weight: 600; 
            color: var(--forest-deep); 
            line-height: 1.3; 
        }

        .form-status-row { 
            display: flex; 
            gap: 12px; 
            margin-top: 4px; 
        }

        .status-badge { 
            font-size: 11px; 
            font-family: var(--font-mono); 
            padding: 2px 8px; 
            border-radius: 4px; 
        }

        .status-badge.input { 
            background: rgba(212,160,23,0.12); 
            color: var(--gold); 
            border: 1px solid rgba(212,160,23,0.3); 
        }

        .status-badge.input.pending { 
            background: rgba(26,18,8,0.08); 
            color: var(--muted); 
            border: 1px solid rgba(26,18,8,0.15); 
        }

        .status-badge.input.done {
            background: rgba(212,160,23,0.2);
            color: var(--gold);
            border: 1px solid rgba(212,160,23,0.5);
        }

        .btn-input {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: linear-gradient(135deg, var(--gold-pale), rgba(212,160,23,0.2));
            border: 1px solid var(--border-gold);
            padding: 8px 16px;
            border-radius: 8px;
            color: var(--gold);
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
        }

        .btn-input:hover {
            background: linear-gradient(135deg, rgba(212,160,23,0.2), rgba(212,160,23,0.3));
            border-color: var(--gold);
            transform: translateY(-1px);
        }

        .close-btn {
            position: absolute;
            top: 0;
            left: 0;
            background: rgba(255,255,255,0.6);
            border: 1px solid var(--border);
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--forest);
            text-decoration: none;
            transition: 0.2s;
            z-index: 10;
        }

        .close-btn:hover {
            background: var(--forest-pale);
            border-color: var(--forest);
            transform: scale(1.05);
        }

        .modal-overlay {
            position: fixed; inset: 0; z-index: 1000;
            background: rgba(26,18,8,0.6);
            backdrop-filter: blur(8px);
            display: flex; align-items: center; justify-content: center;
            opacity: 0; pointer-events: none; transition: opacity 0.25s;
        }

        .modal-overlay.active { 
            opacity: 1; 
            pointer-events: all; 
        }

        .modal-box {
            background: var(--ivory);
            border: 2px solid var(--border-gold);
            border-radius: var(--radius-xl);
            padding: 28px;
            width: 95%;
            max-width: 720px;
            position: relative;
            display: flex;
            flex-direction: column;
            gap: 16px;
            box-shadow: 0 20px 40px rgba(26,92,46,0.2);
        }

        .modal-title { 
            font-family: var(--font-display);
            font-size: 18px; 
            font-weight: 700; 
            color: var(--forest-deep); 
            display: flex; 
            align-items: center; 
            gap: 10px; 
        }

        .modal-form-name { 
            font-size: 12px; 
            color: var(--muted); 
            font-family: var(--font-mono); 
            margin-top: 2px; 
        }

        .modal-close { 
            position: absolute; 
            top: 16px; 
            right: 16px; 
            background: rgba(26,92,46,0.1); 
            border: 1px solid var(--border); 
            border-radius: 50%; 
            width: 32px; 
            height: 32px; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            color: var(--forest); 
            cursor: pointer; 
            font-size: 14px; 
            transition: 0.2s; 
        }

        .modal-close:hover {
            background: var(--forest-pale);
            color: var(--crimson);
        }

        .done-area { 
            text-align: center; 
            margin-top: 24px; 
        }

        .btn-done { 
            display: inline-block; 
            padding: 10px 28px; 
            background: linear-gradient(135deg, var(--forest), var(--forest-mid)); 
            border-radius: var(--radius-md); 
            color: white; 
            text-decoration: none; 
            font-weight: 600; 
            font-size: 14px; 
            font-family: var(--font-body);
            letter-spacing: 0.04em;
            transition: 0.2s;
            border: none;
            cursor: pointer;
        }

        .btn-done:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 4px 12px rgba(26,92,46,0.3); 
            filter: brightness(1.05);
        }

        .input-form-modal { 
            max-height: 70vh; 
            overflow-y: auto; 
            padding: 20px 0; 
        }

        .input-form-group { 
            margin-bottom: 14px; 
        }

        .input-form-group label { 
            display: block; 
            font-size: 11px; 
            font-family: var(--font-mono); 
            color: var(--muted); 
            margin-bottom: 6px; 
            font-weight: 500; 
            letter-spacing: 0.04em;
        }

        .input-form-group input, 
        .input-form-group select, 
        .input-form-group textarea { 
            width: 100%; 
            padding: 10px 12px; 
            background: rgba(255,255,255,0.5); 
            border: 1px solid var(--border); 
            border-radius: 6px; 
            color: var(--ink); 
            font-family: var(--font-body); 
            font-size: 13px; 
        }

        .input-form-group input:focus, 
        .input-form-group select:focus, 
        .input-form-group textarea:focus {
            outline: none; 
            border-color: var(--forest); 
            background: rgba(255,255,255,0.7); 
            box-shadow: 0 0 0 2px var(--forest-pale);
        }

        .input-form-row { 
            display: flex; 
            gap: 12px; 
        }

        .input-form-row .input-form-group { 
            flex: 1; 
        }

        .input-form-section { 
            margin-top: 20px; 
            padding-top: 16px; 
            border-top: 1px solid var(--border-gold); 
        }

        .input-form-section h4 { 
            font-size: 12px; 
            color: var(--gold); 
            font-family: var(--font-mono); 
            margin-bottom: 12px; 
            text-transform: uppercase; 
            letter-spacing: 0.05em; 
        }

        .input-form-submit { 
            background: linear-gradient(135deg, var(--forest), var(--forest-mid)); 
            color: white; 
            border: none; 
            padding: 10px 24px; 
            border-radius: 8px; 
            font-size: 13px; 
            font-weight: 600; 
            cursor: pointer; 
            display: flex; 
            align-items: center; 
            gap: 8px; 
            margin: 0 auto;
        }

        .input-form-submit:hover { 
            opacity: 0.88; 
            transform: translateY(-1px); 
        }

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

        .logout-modal-btn-confirm:hover { 
            transform: translateY(-1px); 
            box-shadow: 0 4px 12px rgba(155,28,28,0.3);
        }

        .logout-modal-btn-cancel {
            background: var(--card-bg);
            border: 1px solid var(--border);
            color: var(--forest-deep);
        }

        .logout-modal-btn-cancel:hover { 
            background: var(--forest-pale); 
        }

        @media (max-width: 900px) {
            .container { padding: 18px; }
            .page-header h1 { font-size: 24px; }
            .form-item { flex-wrap: wrap; }
            .btn-input { width: 100%; justify-content: center; }
        }

        @media (max-width: 550px) {
            .topbar { padding: 12px 18px; }
            .admin-badge { display: none; }
            .user-area { gap: 8px; }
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

<div class="logout-modal" id="logoutModal">
    <div class="logout-modal-content">
        <i class="fas fa-sign-out-alt"></i>
        <h3>Confirm Logout</h3>
        <p>Are you sure you want to log out of your account?</p>
        <div class="logout-modal-buttons">
            <button class="logout-modal-btn logout-modal-btn-confirm" id="confirmLogout">Yes, Logout</button>
            <button class="logout-modal-btn logout-modal-btn-cancel" id="cancelLogout">Cancel</button>
        </div>
    </div>
</div>

<div class="container">
    <div class="page-header">
        <a href="create_file.php?id=<?= intval($_GET['id'] ?? 0) ?>" class="close-btn" title="Back to Insert Data">
            <i class="fas fa-arrow-left"></i>
        </a>
        <h1><i class="fas fa-file-alt"></i> Permit Application Forms</h1>
        <p>Input data into permit forms for processing.</p>
    </div>

    <div class="forms-list" id="formsList">
        <!-- CATEGORY 1: Location & Building -->
        <div class="category-label"><i class="fas fa-map-marker-alt"></i> &nbsp;Location & Building</div>

        <div class="form-item" data-index="0">
            <div class="form-num">1</div>
            <div class="form-info">
                <div class="form-title">Application for Location Clearance / Certificate of Zoning Compliance</div>
                <div class="form-status-row">
                    <span class="status-badge input" id="input-status-0">○ Input</span>
                </div>
            </div>
            <a href="locational_clearance.php?id=<?= intval($_GET['id'] ?? 0) ?>" class="btn-input"><i class="fas fa-edit"></i> Input</a>
        </div>

        <div class="form-item" data-index="1">
            <div class="form-num">2</div>
            <div class="form-info">
                <div class="form-title">Unified Application Form for Building Permit</div>
                <div class="form-status-row">
                    <span class="status-badge input" id="input-status-1">○ Input</span>
                </div>
            </div>
            <a href="unified_building_permit_application.php?id=<?= intval($_GET['id'] ?? 0) ?>" class="btn-input"><i class="fas fa-edit"></i> Input</a>
        </div>

        <!-- CATEGORY 2: Architectural Permit -->
        <div class="category-label"><i class="fas fa-drafting-compass"></i> &nbsp;Architectural Permit</div>

        <div class="form-item" data-index="2">
            <div class="form-num">3</div>
            <div class="form-info">
                <div class="form-title">Architectural Permit — Front</div>
                <div class="form-status-row">
                    <span class="status-badge input" id="input-status-2">○ Input</span>
                </div>
            </div>
            <a href="architectural_permit_front.php?id=<?= intval($_GET['id'] ?? 0) ?>" class="btn-input"><i class="fas fa-edit"></i> Input</a>
        </div>

        <div class="form-item" data-index="3">
            <div class="form-num">4</div>
            <div class="form-info">
                <div class="form-title">Architectural Permit — Back</div>
                <div class="form-status-row">
                    <span class="status-badge input" id="input-status-3">○ Input</span>
                </div>
            </div>
            <a href="architectural_permit_back.php?id=<?= intval($_GET['id'] ?? 0) ?>" class="btn-input"><i class="fas fa-edit"></i> Input</a>
        </div>

        <!-- CATEGORY 3: Plumbing Permit -->
        <div class="category-label"><i class="fas fa-faucet"></i> &nbsp;Plumbing Permit</div>

        <div class="form-item" data-index="4">
            <div class="form-num">5</div>
            <div class="form-info">
                <div class="form-title">Plumbing Permit — Front</div>
                <div class="form-status-row">
                    <span class="status-badge input" id="input-status-4">○ Input</span>
                </div>
            </div>
            <a href="plumbing_permit_front.php?id=<?= intval($_GET['id'] ?? 0) ?>" class="btn-input"><i class="fas fa-edit"></i> Input</a>
        </div>

        <div class="form-item" data-index="5">
            <div class="form-num">6</div>
            <div class="form-info">
                <div class="form-title">Plumbing Permit — Back</div>
                <div class="form-status-row">
                    <span class="status-badge input" id="input-status-5">○ Input</span>
                </div>
            </div>
            <a href="plumbing_permit_back.php?id=<?= intval($_GET['id'] ?? 0) ?>" class="btn-input"><i class="fas fa-edit"></i> Input</a>
        </div>

        <!-- CATEGORY 4: Electrical Permit -->
        <div class="category-label"><i class="fas fa-bolt"></i> &nbsp;Electrical Permit</div>

        <div class="form-item" data-index="6">
            <div class="form-num">7</div>
            <div class="form-info">
                <div class="form-title">Electrical Permit — Front</div>
                <div class="form-status-row">
                    <span class="status-badge input" id="input-status-6">○ Input</span>
                </div>
            </div>
            <a href="electrical_permit_front.php?id=<?= intval($_GET['id'] ?? 0) ?>" class="btn-input"><i class="fas fa-edit"></i> Input</a>
        </div>

        <div class="form-item" data-index="7">
            <div class="form-num">8</div>
            <div class="form-info">
                <div class="form-title">Electrical Permit — Back</div>
                <div class="form-status-row">
                    <span class="status-badge input" id="input-status-7">○ Input</span>
                </div>
            </div>
            <a href="electrical_permit_back.php?id=<?= intval($_GET['id'] ?? 0) ?>" class="btn-input"><i class="fas fa-edit"></i> Input</a>
        </div>

        <!-- CATEGORY 5: Sanitary Permit -->
        <div class="category-label"><i class="fas fa-toilet"></i> &nbsp;Sanitary Permit</div>

        <div class="form-item" data-index="8">
            <div class="form-num">9</div>
            <div class="form-info">
                <div class="form-title">Sanitary Permit — Front</div>
                <div class="form-status-row">
                    <span class="status-badge input" id="input-status-8">○ Input</span>
                </div>
            </div>
            <a href="sanitary_permit_front.php?id=<?= intval($_GET['id'] ?? 0) ?>" class="btn-input"><i class="fas fa-edit"></i> Input</a>
        </div>

        <div class="form-item" data-index="9">
            <div class="form-num">10</div>
            <div class="form-info">
                <div class="form-title">Sanitary Permit — Back</div>
                <div class="form-status-row">
                    <span class="status-badge input" id="input-status-9">○ Input</span>
                </div>
            </div>
            <a href="sanitary_permit_back.php?id=<?= intval($_GET['id'] ?? 0) ?>" class="btn-input"><i class="fas fa-edit"></i> Input</a>
        </div>

        <!-- CATEGORY 6: Fencing Permit -->
        <div class="category-label"><i class="fas fa-border-all"></i> &nbsp;Fencing Permit</div>

        <div class="form-item" data-index="10">
            <div class="form-num">11</div>
            <div class="form-info">
                <div class="form-title">Fencing Permit — Front</div>
                <div class="form-status-row">
                    <span class="status-badge input" id="input-status-10">○ Input</span>
                </div>
            </div>
            <a href="fencing_permit_front.php?id=<?= intval($_GET['id'] ?? 0) ?>" class="btn-input"><i class="fas fa-edit"></i> Input</a>
        </div>

        <div class="form-item" data-index="11">
            <div class="form-num">12</div>
            <div class="form-info">
                <div class="form-title">Fencing Permit — Back</div>
                <div class="form-status-row">
                    <span class="status-badge input" id="input-status-11">○ Input</span>
                </div>
            </div>
            <a href="fencing_permit_back.php?id=<?= intval($_GET['id'] ?? 0) ?>" class="btn-input"><i class="fas fa-edit"></i> Input</a>
        </div>

        <!-- CATEGORY 7: Civil / Structural Permit -->
        <div class="category-label"><i class="fas fa-hard-hat"></i> &nbsp;Civil / Structural Permit</div>

        <div class="form-item" data-index="12">
            <div class="form-num">13</div>
            <div class="form-info">
                <div class="form-title">Civil / Structural Permit — Front</div>
                <div class="form-status-row">
                    <span class="status-badge input" id="input-status-12">○ Input</span>
                </div>
            </div>
            <a href="structural_permit_front.php?id=<?= intval($_GET['id'] ?? 0) ?>" class="btn-input"><i class="fas fa-edit"></i> Input</a>
        </div>

        <div class="form-item" data-index="13">
            <div class="form-num">14</div>
            <div class="form-info">
                <div class="form-title">Civil / Structural Permit — Back</div>
                <div class="form-status-row">
                    <span class="status-badge input" id="input-status-13">○ Input</span>
                </div>
            </div>
            <a href="structural_permit_back.php?id=<?= intval($_GET['id'] ?? 0) ?>" class="btn-input"><i class="fas fa-edit"></i> Input</a>
        </div>

        <!-- CATEGORY 8: Mechanical & Electronics Permits -->
        <div class="category-label"><i class="fas fa-cogs"></i> &nbsp;Mechanical & Electronics Permits</div>

        <div class="form-item" data-index="14">
            <div class="form-num">15</div>
            <div class="form-info">
                <div class="form-title">Mechanical Permit</div>
                <div class="form-status-row">
                    <span class="status-badge input" id="input-status-14">○ Input</span>
                </div>
            </div>
            <a href="mechanical_permit.php?id=<?= intval($_GET['id'] ?? 0) ?>" class="btn-input"><i class="fas fa-edit"></i> Input</a>
        </div>

        <div class="form-item" data-index="15">
            <div class="form-num">16</div>
            <div class="form-info">
                <div class="form-title">Electronics Permit</div>
                <div class="form-status-row">
                    <span class="status-badge input" id="input-status-15">○ Input</span>
                </div>
            </div>
            <a href="electronics_permit.php?id=<?= intval($_GET['id'] ?? 0) ?>" class="btn-input"><i class="fas fa-edit"></i> Input</a>
        </div>
    </div>

<div class="done-area">
    <a href="file_assessment.php?id=<?= $application_id ?>" class="btn-done">Next</a>
</div>
</div>

<div class="modal-overlay" id="inputModal">
    <div class="modal-box" style="max-width: 800px;">
        <div class="modal-close" onclick="closeInputModal()"><i class="fas fa-times"></i></div>
        <div>
            <div class="modal-title"><i class="fas fa-edit"></i> Input Form Data</div>
            <div class="modal-form-name" id="inputFormName"></div>
        </div>
        <form id="inputForm" class="input-form-modal" onsubmit="saveInputForm(event)">
            <input type="hidden" id="inputFormIndex" name="form_index">
            
            <!-- Location Clearance Form Fields -->
            <div id="form-fields-0">
                <div class="input-form-row">
                    <div class="input-form-group">
                        <label>1. Name of Applicant (Last, First, Middle)</label>
                        <input type="text" name="applicant_name" placeholder="Last Name, First Name, Middle Name">
                    </div>
                    <div class="input-form-group">
                        <label>2. Name of Corporation</label>
                        <input type="text" name="corporation_name" placeholder="Corporation / Business Name">
                    </div>
                </div>
                <div class="input-form-row">
                    <div class="input-form-group">
                        <label>3. Address of Applicant</label>
                        <input type="text" name="applicant_address" placeholder="House No., Street, Barangay, City/Municipality">
                    </div>
                    <div class="input-form-group">
                        <label>4. Address of Corporation</label>
                        <input type="text" name="corporation_address" placeholder="Corporate address">
                    </div>
                </div>
                <div class="input-form-row">
                    <div class="input-form-group">
                        <label>5. Name of Authorized Representative</label>
                        <input type="text" name="rep_name" placeholder="Full name of representative">
                    </div>
                    <div class="input-form-group">
                        <label>6. Address of Authorized Representative</label>
                        <input type="text" name="rep_address" placeholder="Complete address">
                    </div>
                </div>
                <div class="input-form-row">
                    <div class="input-form-group">
                        <label>7. Project Title</label>
                        <input type="text" name="project_title" placeholder="Proposed project name">
                    </div>
                    <div class="input-form-group">
                        <label>8. Project Nature</label>
                        <select name="project_nature">
                            <option value="">Select...</option>
                            <option value="New Development">New Development</option>
                            <option value="Improvement">Improvement</option>
                            <option value="Others">Others</option>
                        </select>
                    </div>
                </div>
                <div class="input-form-row">
                    <div class="input-form-group">
                        <label>9. Project Location</label>
                        <input type="text" name="project_location" placeholder="Site address, lot/block, barangay, city">
                    </div>
                    <div class="input-form-group">
                        <label>10. Project Area (sqm)</label>
                        <input type="text" name="project_area" placeholder="e.g., 500 sqm">
                    </div>
                </div>
                <div class="input-form-row">
                    <div class="input-form-group">
                        <label>11. Right Over Land</label>
                        <select name="land_right">
                            <option value="">Select...</option>
                            <option value="Owner">Owner</option>
                            <option value="Lease">Lease</option>
                            <option value="Others">Others</option>
                        </select>
                    </div>
                    <div class="input-form-group">
                        <label>12. Project Cost (PHP)</label>
                        <input type="text" name="project_cost" placeholder="e.g., 5,000,000.00">
                    </div>
                </div>
            </div>
            
            <div id="form-fields-other" style="display:none;">
                <p style="color: var(--muted); text-align: center; padding: 20px;">Form fields for this permit type will be available soon.</p>
            </div>
            
            <div style="text-align: center; margin-top: 20px;">
                <button type="submit" class="input-form-submit"><i class="fas fa-save"></i> Save Data</button>
            </div>
        </form>
    </div>
</div>

<script>
function updateDateTime() {
    const now = new Date();
    document.getElementById('currentDate').textContent = now.toLocaleDateString('en-US', { weekday: 'short', year: 'numeric', month: 'short', day: '2-digit' });
    document.getElementById('currentTime').textContent = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
}
updateDateTime(); 
setInterval(updateDateTime, 1000);

const formTitles = [
    "Application for Location Clearance / Certificate of Zoning Compliance",
    "Unified Application Form for Building Permit",
    "Architectural Permit — Front",
    "Architectural Permit — Back",
    "Plumbing Permit — Front",
    "Plumbing Permit — Back",
    "Electrical Permit — Front",
    "Electrical Permit — Back",
    "Sanitary Permit — Front",
    "Sanitary Permit — Back",
    "Fencing Permit — Front",
    "Fencing Permit — Back",
    "Civil / Structural Permit — Front",
    "Civil / Structural Permit — Back",
    "Mechanical Permit",
    "Electronics Permit"
];

const savedInputForms = <?= json_encode($saved_input_forms) ?>;

// Update status badges for all forms
for (let i = 0; i <= 15; i++) {
    const statusSpan = document.getElementById('input-status-' + i);
    const btn = document.querySelector(`.form-item[data-index="${i}"] .btn-input`);
    if (savedInputForms[i] === true) {
        if (statusSpan) {
            statusSpan.classList.remove('pending');
            statusSpan.classList.add('done');
            statusSpan.innerHTML = '● Inputted';
        }
        if (btn) {
            btn.innerHTML = '<i class="fas fa-edit"></i> Edit';
        }
    }
}

function saveAllForms() {
    const appId = <?= $app_id ?>;
    window.location.href = 'admin_insert_data.php?id=' + appId;
}

document.getElementById('logoutBtn').addEventListener('click', function() {
    document.getElementById('logoutModal').classList.add('active');
});
document.getElementById('cancelLogout').addEventListener('click', function() {
    document.getElementById('logoutModal').classList.remove('active');
});
document.getElementById('confirmLogout').addEventListener('click', function() {
    window.location.href = 'logout.php';
});
document.getElementById('logoutModal').addEventListener('click', function(e) {
    if (e.target === this) this.classList.remove('active');
});

function openInputModal(index) {
    activeIndex = index;
    document.getElementById('inputFormIndex').value = index;
    document.getElementById('inputFormName').textContent = formTitles[index];
    
    document.getElementById('form-fields-0').style.display = index === 0 ? 'block' : 'none';
    document.getElementById('form-fields-other').style.display = index === 0 ? 'none' : 'block';
    
    if (savedInputForms[index] && typeof savedInputForms[index] === 'object') {
        const formData = savedInputForms[index];
        const form = document.getElementById('inputForm');
        for (const [key, value] of Object.entries(formData)) {
            const input = form.elements[key];
            if (input) {
                if (input.type === 'checkbox') {
                    if (Array.isArray(value)) {
                        value.forEach(v => {
                            const checkbox = form.querySelector(`input[name="${key}"][value="${v}"]`);
                            if (checkbox) checkbox.checked = true;
                        });
                    }
                } else if (Array.isArray(value)) {
                    input.value = value.join(', ');
                } else {
                    input.value = value;
                }
            }
        }
    } else {
        document.getElementById('inputForm').reset();
    }
    
    document.getElementById('inputModal').classList.add('active');
}

function closeInputModal() {
    document.getElementById('inputModal').classList.remove('active');
}

let activeIndex = null;

function saveInputForm(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);
    const data = {};
    
    for (const [key, value] of formData.entries()) {
        data[key] = value;
    }
    
    form.querySelectorAll('input[type="checkbox"]').forEach(cb => {
        if (cb.checked) {
            if (!data[cb.name]) data[cb.name] = [];
            if (!Array.isArray(data[cb.name])) data[cb.name] = [data[cb.name]];
            data[cb.name].push(cb.value);
        }
    });
    
    const appId = <?= $application_id ?>;
    const formDataToSave = new FormData();
    formDataToSave.append('save_input_form', '1');
    formDataToSave.append('application_id', appId);
    formDataToSave.append('form_id', activeIndex);
    formDataToSave.append('form_data', JSON.stringify(data));
    
    fetch('', {
        method: 'POST',
        body: formDataToSave,
        credentials: 'same-origin'
    })
    .then(res => res.json())
    .then(result => {
        if (result.success) {
            savedInputForms[activeIndex] = data;
            
            const statusSpan = document.getElementById('input-status-' + activeIndex);
            if (statusSpan) {
                statusSpan.classList.remove('pending');
                statusSpan.classList.add('done');
                statusSpan.innerHTML = '● Inputted';
            }
            
            const btn = document.querySelector(`.form-item[data-index="${activeIndex}"] .btn-input`);
            if (btn) {
                btn.innerHTML = '<i class="fas fa-edit"></i> Edit';
            }
            
            closeInputModal();
        } else {
            alert('Error saving form data: ' + (result.message || 'Unknown error'));
        }
    })
    .catch(err => {
        alert('Error: ' + err.message);
    });
}
</script>
</body>
</html>
```
