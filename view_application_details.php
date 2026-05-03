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

$app_id    = isset($_GET['id'])     && is_numeric($_GET['id'])     ? intval($_GET['id'])     : 0;
$from      = isset($_GET['from'])   ? $_GET['from']                : 'record_management';
$folder_id = isset($_GET['folder']) && is_numeric($_GET['folder']) ? intval($_GET['folder']) : null;

if (!$app_id) {
    header("Location: record_management.php");
    exit();
}

// Try applications first, then approved_applications
$app   = null;
$table = 'applications';

$stmt = $conn->prepare("
    SELECT a.*, u.first_name, u.last_name, u.email, u.phone, u.address AS user_address
    FROM applications a
    JOIN users u ON a.user_id = u.id
    WHERE a.id = ?
");
$stmt->bind_param("i", $app_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows > 0) {
    $app   = $res->fetch_assoc();
    $table = 'applications';
} else {
    $stmt2 = $conn->prepare("
        SELECT a.*, u.first_name, u.last_name, u.email, u.phone, u.address AS user_address,
               'approved' AS status, a.approved_at AS submitted_at
        FROM approved_applications a
        JOIN users u ON a.user_id = u.id
        WHERE a.id = ?
    ");
    $stmt2->bind_param("i", $app_id);
    $stmt2->execute();
    $res2 = $stmt2->get_result();
    if ($res2->num_rows > 0) {
        $app   = $res2->fetch_assoc();
        $table = 'approved';
    }
}

if (!$app) {
    header("Location: record_management.php");
    exit();
}

// Back URL
$back_url = "record_management.php" . ($folder_id ? "?folder=$folder_id" : "");

// Handle status update from this page
if (isset($_POST['update_status'])) {
    $new_status = $_POST['status'];
    $allowed    = ['pending', 'approved', 'rejected'];
    if (in_array($new_status, $allowed) && $table === 'applications') {
        $upd = $conn->prepare("UPDATE applications SET status = ? WHERE id = ?");
        $upd->bind_param("si", $new_status, $app_id);
        $upd->execute();
        header("Location: view_application_details.php?id=$app_id&from=$from" . ($folder_id ? "&folder=$folder_id" : ""));
        exit();
    }
}

// Handle file attachment upload
if (isset($_POST['upload_file']) && isset($_FILES['attachment'])) {
    $file = $_FILES['attachment'];
    $upload_dir = 'uploads/attachments/';

    if ($file['error'] === UPLOAD_ERR_OK) {
        $file_name = basename($file['name']);
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_types = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'doc', 'docx', 'xls', 'xlsx'];
        $max_size = 10 * 1024 * 1024; // 10MB

        if (in_array($file_ext, $allowed_types) && $file['size'] <= $max_size) {
            $unique_name = uniqid('attach_', true) . '.' . $file_ext;
            $target_path = $upload_dir . $unique_name;

            if (move_uploaded_file($file['tmp_name'], $target_path)) {
                $stmt = $conn->prepare("INSERT INTO application_attachments (application_id, file_name, file_path, file_type, file_size, uploaded_by) VALUES (?, ?, ?, ?, ?, ?)");
                $file_type = $file['type'];
                $file_size = $file['size'];
                $uploaded_by = $_SESSION['user_id'];
                $stmt->bind_param("isssii", $app_id, $file_name, $target_path, $file_type, $file_size, $uploaded_by);
                $stmt->execute();
                $stmt->close();

                header("Location: view_application_details.php?id=$app_id&from=$from" . ($folder_id ? "&folder=$folder_id" : ""));
                exit();
            }
        }
    }
}

// Handle file deletion
if (isset($_GET['delete_attachment'])) {
    $attach_id = intval($_GET['delete_attachment']);
    $stmt = $conn->prepare("SELECT file_path FROM application_attachments WHERE id = ? AND application_id = ?");
    $stmt->bind_param("ii", $attach_id, $app_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $file_path = $row['file_path'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
        $del_stmt = $conn->prepare("DELETE FROM application_attachments WHERE id = ?");
        $del_stmt->bind_param("i", $attach_id);
        $del_stmt->execute();
        $del_stmt->close();
    }
    $stmt->close();
    header("Location: view_application_details.php?id=$app_id&from=$from" . ($folder_id ? "&folder=$folder_id" : ""));
    exit();
}

// Fetch attached files
$attachments = [];
$stmt = $conn->prepare("SELECT aa.*, u.first_name, u.last_name FROM application_attachments aa LEFT JOIN users u ON aa.uploaded_by = u.id WHERE aa.application_id = ? ORDER BY aa.uploaded_at DESC");
$stmt->bind_param("i", $app_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $attachments[] = $row;
}
$stmt->close();

// Handle edit application details
if (isset($_POST['edit_app_details'])) {
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $building_type = $_POST['building_type'] ?? '';
    $project_location = $_POST['project_location'] ?? '';
    $user_address = $_POST['user_address'] ?? '';
    $user_phone = $_POST['user_phone'] ?? '';
    $user_email = $_POST['user_email'] ?? '';
    $remarks = $_POST['remarks'] ?? '';

    // Update users table (first_name, last_name, address, phone, email)
    $stmt = $conn->prepare("UPDATE users SET first_name = ?, last_name = ?, address = ?, phone = ?, email = ? WHERE id = ?");
    $stmt->bind_param("sssssi", $first_name, $last_name, $user_address, $user_phone, $user_email, $app['user_id']);
    $stmt->execute();
    $stmt->close();

    // Update applications or approved_applications table
    if ($table === 'applications') {
        $stmt = $conn->prepare("UPDATE applications SET building_type = ?, project_location = ?, admin_notes = ? WHERE id = ?");
        $stmt->bind_param("sssi", $building_type, $project_location, $remarks, $app_id);
        $stmt->execute();
        $stmt->close();
    } elseif ($table === 'approved') {
        $stmt = $conn->prepare("UPDATE approved_applications SET building_type = ?, project_location = ?, additional_remarks = ? WHERE id = ?");
        $stmt->bind_param("sssi", $building_type, $project_location, $remarks, $app_id);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: view_application_details.php?id=$app_id&from=$from" . ($folder_id ? "&folder=$folder_id" : ""));
    exit();
}

// Handle edit assessment data
if (isset($_POST['edit_assessment'])) {
    $permit_number = $_POST['permit_number'] ?? '';
    $assessment_fee = $_POST['assessment_fee'] ?? 0;
    $approved_date = !empty($_POST['approved_date']) ? $_POST['approved_date'] : null;
    $engineer_name = $_POST['engineer_name'] ?? '';
    $inspector_name = $_POST['inspector_name'] ?? '';
    $additional_remarks = $_POST['additional_remarks'] ?? '';

    $lookup_id = ($table === 'approved' && isset($app['application_id'])) ? $app['application_id'] : $app_id;

    $stmt = $conn->prepare("SELECT id FROM application_assessment WHERE application_id = ?");
    $stmt->bind_param("i", $lookup_id);
    $stmt->execute();
    $stmt->store_result();
    $exists = $stmt->num_rows > 0;
    $stmt->close();

    if ($exists) {
        $stmt = $conn->prepare("UPDATE application_assessment SET permit_number = ?, assessment_fee = ?, approved_date = ?, engineer_name = ?, inspector_name = ?, additional_remarks = ? WHERE application_id = ?");
        $stmt->bind_param("sdssssi", $permit_number, $assessment_fee, $approved_date, $engineer_name, $inspector_name, $additional_remarks, $lookup_id);
    } else {
        $stmt = $conn->prepare("INSERT INTO application_assessment (application_id, permit_number, assessment_fee, approved_date, engineer_name, inspector_name, additional_remarks) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isdssss", $lookup_id, $permit_number, $assessment_fee, $approved_date, $engineer_name, $inspector_name, $additional_remarks);
    }
    $stmt->execute();
    $stmt->close();

    header("Location: view_application_details.php?id=$app_id&from=$from" . ($folder_id ? "&folder=$folder_id" : ""));
    exit();
}

// Initialize empty docs array (application_documents table removed)
$docs = [];
$docs_by_type = [];

$status_class = [
    'pending'  => 'status-pending',
    'approved' => 'status-approved',
    'rejected' => 'status-rejected',
][$app['status'] ?? 'pending'] ?? 'status-pending';

$permit_forms = [
    1  => 'Application for Location Clearance / Certificate of Zoning Compliance',
    2  => 'Unified Application Form for Building Permit',
    3  => 'Architectural Permit — Front',
    4  => 'Architectural Permit — Back',
    5  => 'Plumbing Permit — Front',
    6  => 'Plumbing Permit — Back',
    7  => 'Electrical Permit — Front',
    8  => 'Electrical Permit — Back',
    9  => 'Sanitary Permit — Front',
    10 => 'Sanitary Permit — Back',
    11 => 'Fencing Permit — Front',
    12 => 'Fencing Permit — Back',
    13 => 'Civil / Structural Permit — Front',
    14 => 'Civil / Structural Permit — Back',
    15 => 'Mechanical Permit',
    16 => 'Electronics Permit',
];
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
            --forest:        #1a5c2e;
            --forest-deep:   #0f3d1e;
            --forest-mid:    #1e6e35;
            --forest-light:  #2a8a44;
            --forest-pale:   rgba(26,92,46,0.12);
            --gold:          #d4a017;
            --gold-bright:   #f0bc1e;
            --gold-pale:     rgba(212,160,23,0.15);
            --gold-glow:     rgba(240,188,30,0.25);
            --crimson:       #9b1c1c;
            --crimson-mid:   #b91c1c;
            --crimson-pale:  rgba(155,28,28,0.12);
            --ivory:         #faf6ee;
            --ivory-warm:    #f5efe0;
            --cream:         #ede5d0;
            --ink:           #1a1208;
            --ink-soft:      #2d2010;
            --muted:         rgba(26,18,8,0.5);
            --muted-light:   rgba(26,18,8,0.35);
            --border:        rgba(26,92,46,0.18);
            --border-gold:   rgba(212,160,23,0.3);
            --border-strong: rgba(26,92,46,0.32);
            --card-bg:       rgba(255,255,255,0.6);
            --card-hover:    rgba(255,255,255,0.75);
            --sidebar-bg:    rgba(250,246,238,0.85);
            --font-display:  'Cormorant Garamond', serif;
            --font-body:     'Outfit', sans-serif;
            --font-mono:     'JetBrains Mono', monospace;
            --radius-sm:  6px;
            --radius-md:  10px;
            --radius-lg:  16px;
            --radius-xl:  22px;
            --sidebar-width: 280px;
        }

        body { font-family: var(--font-body); background: var(--ivory); color: var(--ink); overflow-x: hidden; }

        .bg-layer {
            position: fixed; inset: 0; z-index: 0;
            background:
                radial-gradient(ellipse 80% 70% at 15% 50%, rgba(26,92,46,0.08) 0%, transparent 60%),
                radial-gradient(ellipse 50% 50% at 85% 15%, rgba(212,160,23,0.07) 0%, transparent 55%),
                radial-gradient(ellipse 40% 60% at 75% 85%, rgba(155,28,28,0.05) 0%, transparent 50%),
                linear-gradient(160deg, #faf6ee 0%, #f2ead5 40%, #eee4ca 100%);
        }

        .bg-lines {
            position: fixed; inset: 0; z-index: 0; pointer-events: none;
            background-image: repeating-linear-gradient(
                0deg, transparent, transparent 79px,
                rgba(26,92,46,0.04) 79px, rgba(26,92,46,0.04) 80px
            );
        }

        .app { position: relative; z-index: 2; display: flex; min-height: 100vh; }

        /* ── TOP BAR ── */
        .main-content { flex: 1; margin-left: 0; background: rgba(250,246,238,0.4); }

        .topbar {
            display: flex; justify-content: flex-end; align-items: center;
            padding: 14px 28px;
            background: rgba(250,246,238,0.85); backdrop-filter: blur(16px);
            border-bottom: 1px solid var(--border-gold);
            position: sticky; top: 0; z-index: 99;
        }

        .user-area { display: flex; align-items: center; gap: 16px; }

        .admin-badge {
            background: var(--gold-pale); padding: 5px 12px; border-radius: 20px;
            font-size: 10px; font-family: var(--font-mono);
            border: 1px solid var(--border-gold); color: var(--forest-deep); letter-spacing: 0.06em;
        }

        .datetime-display { display: flex; flex-direction: column; font-family: var(--font-mono); font-size: 11px; color: var(--muted); text-align: right; }
        .datetime-display #currentDate { color: var(--forest-deep); font-weight: 600; letter-spacing: 0.04em; }
        .datetime-display #currentTime { color: var(--gold); font-size: 13px; font-weight: 600; }

        .logout-btn {
            background: linear-gradient(135deg, var(--crimson), var(--crimson-mid));
            border: none; padding: 7px 18px; border-radius: var(--radius-md);
            color: white; font-weight: 500; cursor: pointer; transition: 0.2s;
            font-size: 12px; font-family: var(--font-body); letter-spacing: 0.04em;
        }

        .logout-btn:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(155,28,28,0.3); }

        /* ── CONTAINER ── */
        .container {
            padding: 28px;
            max-width: 1400px;
            margin: 0 auto;
            width: 100%;
        }

        /* ── BREADCRUMB ── */
        .breadcrumb {
            display: flex; align-items: center; gap: 8px; margin-bottom: 22px;
            font-size: 12px; font-family: var(--font-mono); color: var(--muted);
        }

        .breadcrumb a { color: var(--forest); text-decoration: none; }
        .breadcrumb a:hover { color: var(--forest-light); text-decoration: underline; }
        .breadcrumb span { color: var(--muted-light); }

        /* ── CARD ── */
        .card {
            background: var(--card-bg); border: 1px solid var(--border-gold);
            border-radius: var(--radius-xl); padding: 24px; margin-bottom: 22px;
            backdrop-filter: blur(4px); transition: all 0.25s;
        }

        .card:hover { border-color: var(--border-strong); background: var(--card-hover); box-shadow: 0 8px 24px rgba(26,92,46,0.08); }

        .card-title {
            font-family: var(--font-display); font-size: 22px; font-weight: 700;
            color: var(--forest-deep); letter-spacing: -0.01em;
            display: flex; align-items: center; gap: 10px; margin-bottom: 6px;
        }

        .card-title i { color: var(--forest); }
        .card-subtitle { color: var(--muted); font-size: 13px; margin-bottom: 22px; line-height: 1.6; }

        /* ── HERO HEADER ── */
        .detail-hero {
            display: flex; align-items: flex-start; justify-content: space-between;
            gap: 20px; flex-wrap: wrap; margin-bottom: 28px;
        }

        .detail-hero-left { display: flex; flex-direction: column; gap: 8px; }

        .ref-number {
            font-family: var(--font-mono); font-size: 13px;
            color: var(--muted); letter-spacing: 0.06em;
        }

        .applicant-name {
            font-family: var(--font-display); font-size: 32px; font-weight: 700;
            color: var(--forest-deep); line-height: 1.1;
        }

        .detail-hero-right { display: flex; flex-direction: column; align-items: flex-end; gap: 10px; }

        /* ── STATUS BADGE ── */
        .status-badge {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 6px 14px; border-radius: 20px;
            font-size: 11px; font-family: var(--font-mono); letter-spacing: 0.06em;
            font-weight: 600;
        }

        .status-badge::before { content: ''; width: 7px; height: 7px; border-radius: 50%; background: currentColor; }

        .status-pending  { background: var(--gold-pale);      color: var(--gold);    border: 1px solid rgba(212,160,23,0.35); }
        .status-approved { background: rgba(26,92,46,0.15);   color: var(--forest);  border: 1px solid rgba(26,92,46,0.35); }
        .status-rejected { background: var(--crimson-pale);   color: var(--crimson); border: 1px solid rgba(155,28,28,0.35); }

        /* ── DIVIDER ── */
        .divider {
            height: 1px; background: linear-gradient(90deg, var(--border-gold), transparent);
            margin: 20px 0;
        }

        /* ── INFO GRID ── */
        .info-grid {
            display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 18px;
        }

        .info-item { display: flex; flex-direction: column; gap: 4px; }

        .info-label {
            font-size: 10px; font-family: var(--font-mono);
            color: var(--muted); text-transform: uppercase; letter-spacing: 0.09em;
        }

        .info-value {
            font-size: 14px; color: var(--ink-soft); font-weight: 500;
        }

        .info-value.mono { font-family: var(--font-mono); font-size: 13px; }

        /* ── STATUS UPDATE FORM ── */
        .status-form { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }

        .status-select {
            padding: 8px 14px; border-radius: var(--radius-md);
            border: 1px solid var(--border); background: rgba(255,255,255,0.8);
            color: var(--ink); font-family: var(--font-body); font-size: 13px;
            outline: none; cursor: pointer; transition: border-color 0.2s;
        }

        .status-select:focus { border-color: var(--forest-light); background: #fff; box-shadow: 0 0 0 3px rgba(26,92,46,0.1); }

        .btn-primary {
            display: inline-flex; align-items: center; gap: 7px;
            background: linear-gradient(135deg, var(--forest-deep), var(--forest-mid));
            color: white; padding: 9px 18px; border-radius: var(--radius-md);
            border: none; font-weight: 600; font-size: 12px;
            font-family: var(--font-body); letter-spacing: 0.04em;
            cursor: pointer; transition: all 0.15s;
        }

        .btn-primary:hover { transform: translateY(-1px); box-shadow: 0 4px 14px rgba(26,92,46,0.25); }

        .btn-secondary {
            display: inline-flex; align-items: center; gap: 7px;
            background: var(--card-bg); border: 1px solid var(--border);
            color: var(--forest-deep); padding: 9px 18px; border-radius: var(--radius-md);
            font-size: 12px; font-weight: 500; font-family: var(--font-body);
            cursor: pointer; text-decoration: none; transition: all 0.15s;
        }

        .btn-secondary:hover { background: var(--forest-pale); border-color: var(--forest); }

        .btn-danger {
            display: inline-flex; align-items: center; gap: 7px;
            background: linear-gradient(135deg, var(--crimson), var(--crimson-mid));
            color: white; padding: 9px 18px; border-radius: var(--radius-md);
            border: none; font-size: 12px; font-weight: 500;
            font-family: var(--font-body); cursor: pointer; transition: all 0.15s;
        }

        .btn-danger:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(155,28,28,0.3); }

        /* ── PERMIT TABLE ── */
        .permit-table-wrapper {
            overflow-x: auto;
            border-radius: var(--radius-md);
            border: 1px solid var(--border-gold);
        }

        .permit-table {
            width: 100%;
            border-collapse: collapse;
            font-family: var(--font-body);
            font-size: 13px;
        }

        .permit-table thead tr {
            background: linear-gradient(135deg, var(--forest-deep), var(--forest-mid));
            color: white;
        }

        .permit-table thead th {
            padding: 12px 16px;
            text-align: left;
            font-weight: 600;
            font-size: 11px;
            letter-spacing: 0.07em;
            text-transform: uppercase;
            font-family: var(--font-mono);
            white-space: nowrap;
        }

        .permit-table thead th:last-child { text-align: center; }

        .permit-table tbody tr {
            border-bottom: 1px solid var(--border);
            transition: background 0.15s;
        }

        .permit-table tbody tr:last-child { border-bottom: none; }

        .permit-table tbody tr:nth-child(even) {
            background: rgba(26,92,46,0.025);
        }

        .permit-table tbody tr:hover {
            background: rgba(26,92,46,0.06);
        }

        .permit-table tbody td {
            padding: 11px 16px;
            vertical-align: middle;
            color: var(--ink-soft);
        }

        .permit-table .row-num {
            font-family: var(--font-mono);
            font-size: 11px;
            color: var(--muted);
            width: 40px;
            text-align: center;
        }

        .permit-table .doc-label {
            font-weight: 500;
            line-height: 1.4;
        }

        .permit-table .actions-cell {
            text-align: center;
            white-space: nowrap;
            width: 160px;
        }

        .btn-view-doc,
        .btn-edit-doc {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 12px;
            border-radius: var(--radius-sm);
            font-size: 11px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.15s;
            font-family: var(--font-body);
            border: none;
            letter-spacing: 0.03em;
        }

        .btn-view-doc {
            background: var(--forest-pale);
            border: 1px solid rgba(26,92,46,0.3);
            color: var(--forest-mid);
            margin-right: 5px;
        }

        .btn-view-doc:hover {
            background: rgba(26,92,46,0.18);
            border-color: var(--forest);
            transform: translateY(-1px);
        }

        .btn-edit-doc {
            background: var(--gold-pale);
            border: 1px solid var(--border-gold);
            color: #6b4d00;
        }

        .btn-edit-doc:hover {
            background: rgba(212,160,23,0.25);
            border-color: var(--gold);
            transform: translateY(-1px);
        }

        /* ── ACTION ROW ── */
        .action-row { display: flex; gap: 12px; flex-wrap: wrap; margin-top: 8px; }

        /* ── MODAL ── */
        .modal {
            display: none; position: fixed; inset: 0;
            background: rgba(26,18,8,0.6); backdrop-filter: blur(8px);
            z-index: 1000; align-items: center; justify-content: center;
        }

        .modal.active { display: flex; }

        .modal-content {
            background: var(--ivory); border: 2px solid var(--border-gold);
            border-radius: var(--radius-xl); max-width: 420px; width: 90%;
            padding: 28px; text-align: center; animation: slideDown 0.2s ease;
            box-shadow: 0 20px 60px rgba(26,92,46,0.2);
        }

        @keyframes slideDown { from { transform: translateY(-30px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }

        .modal-content i   { font-size: 42px; color: var(--crimson); margin-bottom: 14px; }
        .modal-content h3  { font-family: var(--font-display); font-size: 22px; margin-bottom: 10px; color: var(--forest-deep); font-weight: 700; }
        .modal-content p   { color: var(--muted); margin-bottom: 22px; font-size: 13px; line-height: 1.6; }
        .modal-buttons     { display: flex; gap: 10px; justify-content: center; }

        .modal-btn { padding: 8px 22px; border-radius: var(--radius-md); font-weight: 500; cursor: pointer; border: none; transition: 0.2s; font-family: var(--font-body); font-size: 12px; }
        .modal-btn-confirm { background: linear-gradient(135deg, var(--crimson), var(--crimson-mid)); color: white; }
        .modal-btn-confirm:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(155,28,28,0.3); }
        .modal-btn-cancel  { background: var(--card-bg); border: 1px solid var(--border); color: var(--forest-deep); }
        .modal-btn-cancel:hover { background: var(--forest-pale); }

        /* ── PRINT ── */
        @media print {
            .topbar, .action-row, .breadcrumb, .status-form, .no-print { display: none !important; }
            .main-content { margin-left: 0 !important; }
            .card { box-shadow: none; border: 1px solid #ccc; }
            .btn-view-doc, .btn-edit-doc { display: none !important; }
        }

        /* ── RESPONSIVE ── */
        @media (max-width: 900px) {
            .container { padding: 18px; }
            .datetime-display { display: none; }
            .applicant-name { font-size: 24px; }
            .detail-hero { flex-direction: column; }
            .detail-hero-right { align-items: flex-start; }
        }

        @media (max-width: 600px) {
            .info-grid { grid-template-columns: 1fr; }
            .applicant-name { font-size: 20px; }
            .permit-table .row-num { display: none; }
            .btn-view-doc span, .btn-edit-doc span { display: none; }
        }

        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: var(--ivory-warm); }
        ::-webkit-scrollbar-thumb { background: var(--forest); border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--forest-mid); }
    </style>
</head>
<body>

<div class="bg-layer"></div>
<div class="bg-lines"></div>

<div class="app">

    <div class="main-content" style="margin-left:0;">

        <div class="topbar">
            <div class="user-area">
                <div class="datetime-display">
                    <span id="currentDate"></span>
                    <span id="currentTime"></span>
                </div>
                <div class="admin-badge"><i class="fas fa-shield-alt"></i> Admin access</div>
                <button class="logout-btn" id="logoutBtn"><i class="fas fa-sign-out-alt"></i> Logout</button>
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

        <!-- Delete Modal -->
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

        <!-- Edit Application Details Modal -->
        <div class="modal" id="editAppDetailsModal">
            <div class="modal-content" style="max-width:600px;text-align:left;">
                <i class="fas fa-edit" style="font-size:32px;color:var(--forest);margin-bottom:14px;display:block;"></i>
                <h3 style="text-align:center;">Edit Application Details</h3>
                <form method="POST" style="margin-top:20px;">
                    <input type="hidden" name="edit_app_details" value="1">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;margin-bottom:15px;">
                        <div>
                            <label style="font-size:11px;font-family:var(--font-mono);color:var(--muted);text-transform:uppercase;letter-spacing:0.09em;">First Name</label>
                            <input type="text" name="first_name" value="<?= htmlspecialchars($app['first_name'] ?? '') ?>" required style="width:100%;padding:8px 12px;border:1px solid var(--border);border-radius:var(--radius-sm);font-size:13px;margin-top:4px;">
                        </div>
                        <div>
                            <label style="font-size:11px;font-family:var(--font-mono);color:var(--muted);text-transform:uppercase;letter-spacing:0.09em;">Last Name</label>
                            <input type="text" name="last_name" value="<?= htmlspecialchars($app['last_name'] ?? '') ?>" required style="width:100%;padding:8px 12px;border:1px solid var(--border);border-radius:var(--radius-sm);font-size:13px;margin-top:4px;">
                        </div>
                        <div>
                            <label style="font-size:11px;font-family:var(--font-mono);color:var(--muted);text-transform:uppercase;letter-spacing:0.09em;">Building Type</label>
                            <input type="text" name="building_type" value="<?= htmlspecialchars($app['building_type'] ?? '') ?>" required style="width:100%;padding:8px 12px;border:1px solid var(--border);border-radius:var(--radius-sm);font-size:13px;margin-top:4px;">
                        </div>
                        <div>
                            <label style="font-size:11px;font-family:var(--font-mono);color:var(--muted);text-transform:uppercase;letter-spacing:0.09em;">Project Location</label>
                            <input type="text" name="project_location" value="<?= htmlspecialchars($app['project_location'] ?? '') ?>" required style="width:100%;padding:8px 12px;border:1px solid var(--border);border-radius:var(--radius-sm);font-size:13px;margin-top:4px;">
                        </div>
                        <div>
                            <label style="font-size:11px;font-family:var(--font-mono);color:var(--muted);text-transform:uppercase;letter-spacing:0.09em;">Applicant Address</label>
                            <input type="text" name="user_address" value="<?= htmlspecialchars($app['user_address'] ?? '') ?>" required style="width:100%;padding:8px 12px;border:1px solid var(--border);border-radius:var(--radius-sm);font-size:13px;margin-top:4px;">
                        </div>
                        <div>
                            <label style="font-size:11px;font-family:var(--font-mono);color:var(--muted);text-transform:uppercase;letter-spacing:0.09em;">Applicant Phone</label>
                            <input type="text" name="user_phone" value="<?= htmlspecialchars($app['phone'] ?? '') ?>" required style="width:100%;padding:8px 12px;border:1px solid var(--border);border-radius:var(--radius-sm);font-size:13px;margin-top:4px;">
                        </div>
                        <div>
                            <label style="font-size:11px;font-family:var(--font-mono);color:var(--muted);text-transform:uppercase;letter-spacing:0.09em;">Applicant Email</label>
                            <input type="email" name="user_email" value="<?= htmlspecialchars($app['email'] ?? '') ?>" required style="width:100%;padding:8px 12px;border:1px solid var(--border);border-radius:var(--radius-sm);font-size:13px;margin-top:4px;">
                        </div>
                    </div>
                    <div style="margin-bottom:15px;">
                        <label style="font-size:11px;font-family:var(--font-mono);color:var(--muted);text-transform:uppercase;letter-spacing:0.09em;">Remarks / Notes</label>
                        <textarea name="remarks" rows="3" style="width:100%;padding:8px 12px;border:1px solid var(--border);border-radius:var(--radius-sm);font-size:13px;margin-top:4px;"><?= htmlspecialchars($app['remarks'] ?? '') ?></textarea>
                    </div>
                    <div class="modal-buttons" style="justify-content:flex-end;gap:10px;">
                        <button type="button" class="modal-btn modal-btn-cancel" onclick="document.getElementById('editAppDetailsModal').classList.remove('active')">Cancel</button>
                        <button type="submit" class="modal-btn modal-btn-confirm" style="background:linear-gradient(135deg,var(--forest-deep),var(--forest-mid));color:white;">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit Assessment Data Modal -->
        <div class="modal" id="editAssessmentModal">
            <div class="modal-content" style="max-width:600px;text-align:left;">
                <i class="fas fa-database" style="font-size:32px;color:var(--forest);margin-bottom:14px;display:block;"></i>
                <h3 style="text-align:center;">Edit Assessment Data</h3>
                <form method="POST" style="margin-top:20px;">
                    <input type="hidden" name="edit_assessment" value="1">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;margin-bottom:15px;">
                        <div>
                            <label style="font-size:11px;font-family:var(--font-mono);color:var(--muted);text-transform:uppercase;letter-spacing:0.09em;">Permit Number</label>
                            <input type="text" name="permit_number" value="<?= htmlspecialchars($assessment['permit_number'] ?? '') ?>" style="width:100%;padding:8px 12px;border:1px solid var(--border);border-radius:var(--radius-sm);font-size:13px;margin-top:4px;">
                        </div>
                        <div>
                            <label style="font-size:11px;font-family:var(--font-mono);color:var(--muted);text-transform:uppercase;letter-spacing:0.09em;">Assessment Fee</label>
                            <input type="number" step="0.01" name="assessment_fee" value="<?= htmlspecialchars($assessment['assessment_fee'] ?? '') ?>" style="width:100%;padding:8px 12px;border:1px solid var(--border);border-radius:var(--radius-sm);font-size:13px;margin-top:4px;">
                        </div>
                        <div>
                            <label style="font-size:11px;font-family:var(--font-mono);color:var(--muted);text-transform:uppercase;letter-spacing:0.09em;">Approved Date</label>
                            <input type="date" name="approved_date" value="<?= !empty($assessment['approved_date']) ? date('Y-m-d', strtotime($assessment['approved_date'])) : '' ?>" style="width:100%;padding:8px 12px;border:1px solid var(--border);border-radius:var(--radius-sm);font-size:13px;margin-top:4px;">
                        </div>
                        <div>
                            <label style="font-size:11px;font-family:var(--font-mono);color:var(--muted);text-transform:uppercase;letter-spacing:0.09em;">Engineer Name</label>
                            <input type="text" name="engineer_name" value="<?= htmlspecialchars($assessment['engineer_name'] ?? '') ?>" style="width:100%;padding:8px 12px;border:1px solid var(--border);border-radius:var(--radius-sm);font-size:13px;margin-top:4px;">
                        </div>
                        <div>
                            <label style="font-size:11px;font-family:var(--font-mono);color:var(--muted);text-transform:uppercase;letter-spacing:0.09em;">Inspector Name</label>
                            <input type="text" name="inspector_name" value="<?= htmlspecialchars($assessment['inspector_name'] ?? '') ?>" style="width:100%;padding:8px 12px;border:1px solid var(--border);border-radius:var(--radius-sm);font-size:13px;margin-top:4px;">
                        </div>
                    </div>
                    <div style="margin-bottom:15px;">
                        <label style="font-size:11px;font-family:var(--font-mono);color:var(--muted);text-transform:uppercase;letter-spacing:0.09em;">Additional Remarks</label>
                        <textarea name="additional_remarks" rows="3" style="width:100%;padding:8px 12px;border:1px solid var(--border);border-radius:var(--radius-sm);font-size:13px;margin-top:4px;"><?= htmlspecialchars($assessment['additional_remarks'] ?? '') ?></textarea>
                    </div>
                    <div class="modal-buttons" style="justify-content:flex-end;gap:10px;">
                        <button type="button" class="modal-btn modal-btn-cancel" onclick="document.getElementById('editAssessmentModal').classList.remove('active')">Cancel</button>
                        <button type="submit" class="modal-btn modal-btn-confirm" style="background:linear-gradient(135deg,var(--forest-deep),var(--forest-mid));color:white;">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="container">

            <!-- Breadcrumb -->
            <div class="breadcrumb no-print">
                <a href="record_management.php"><i class="fas fa-folder-open"></i> Record Management</a>
                <?php if ($folder_id): ?>
                    <span>›</span>
                    <a href="record_management.php?folder=<?= $folder_id ?>"><?= htmlspecialchars($app['folder_name'] ?? 'Folder') ?></a>
                <?php endif; ?>
                <span>›</span>
                <span><?= htmlspecialchars($app['reference_number'] ?? 'Application') ?></span>
            </div>

            <!-- Hero Card -->
            <div class="card">
                <div class="detail-hero">
                    <div class="detail-hero-left">
                        <div class="ref-number"><i class="fas fa-hashtag"></i> <?= htmlspecialchars($app['reference_number'] ?? 'N/A') ?></div>
                        <div class="applicant-name"><?= htmlspecialchars(($app['first_name'] ?? '') . ' ' . ($app['last_name'] ?? '')) ?></div>
                        <div style="font-size:13px;color:var(--muted);display:flex;align-items:center;gap:6px;">
                            <i class="fas fa-envelope"></i> <?= htmlspecialchars($app['email'] ?? 'N/A') ?>
                            &nbsp;·&nbsp;
                            <i class="fas fa-phone"></i> <?= htmlspecialchars($app['phone'] ?? 'N/A') ?>
                        </div>
                    </div>
                    <div class="detail-hero-right">
                        <span class="status-badge <?= $status_class ?>"><?= ucfirst($app['status'] ?? 'pending') ?></span>
                        <div style="font-size:11px;font-family:var(--font-mono);color:var(--muted);">
                            Submitted: <?= isset($app['submitted_at']) ? date('M d, Y · g:i A', strtotime($app['submitted_at'])) : 'N/A' ?>
                        </div>
                    </div>
                </div>

                <!-- Action Row -->
                <div class="action-row no-print">
                    <a href="<?= $back_url ?>" class="btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
                    <button class="btn-secondary" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
                    <?php if ($table === 'applications'): ?>
                    <button class="btn-secondary" onclick="document.getElementById('editAppDetailsModal').classList.add('active')"><i class="fas fa-edit"></i> Edit Details</button>
                    <?php endif; ?>
                    <button class="btn-danger" onclick="document.getElementById('deleteModal').classList.add('active')"><i class="fas fa-trash"></i> Delete</button>
                </div>
            </div>

            <!-- Application Details Card -->
            <div class="card">
                <div class="card-title"><i class="fas fa-file-alt"></i> Application Details
                    <?php if ($table === 'applications'): ?>
                    <button class="btn-secondary no-print" style="margin-left:auto;padding:5px 12px;font-size:11px;" onclick="document.getElementById('editAppDetailsModal').classList.add('active')">
                        <i class="fas fa-edit"></i> Edit
                    </button>
                    <?php endif; ?>
                </div>
                <div class="card-subtitle">Complete information submitted with this building permit application.</div>
                 <div class="info-grid">
                     <div class="info-item">
                         <div class="info-label">Building Type</div>
                         <div class="info-value"><?= htmlspecialchars($app['building_type'] ?? 'N/A') ?></div>
                     </div>
                     <div class="info-item">
                         <div class="info-label">Project Location</div>
                         <div class="info-value"><?= htmlspecialchars($app['project_location'] ?? 'N/A') ?></div>
                     </div>
                     <div class="info-item">
                         <div class="info-label">Applicant Address</div>
                         <div class="info-value"><?= htmlspecialchars($app['user_address'] ?? 'N/A') ?></div>
                     </div>
                     <div class="info-item">
                         <div class="info-label">Applicant Contact</div>
                         <div class="info-value"><?= htmlspecialchars($app['phone'] ?? 'N/A') ?></div>
                     </div>
                     <div class="info-item">
                         <div class="info-label">Applicant Email</div>
                         <div class="info-value"><?= htmlspecialchars($app['email'] ?? 'N/A') ?></div>
                     </div>
                     <div class="info-item">
                         <div class="info-label">Reference No.</div>
                         <div class="info-value mono"><?= htmlspecialchars($app['reference_number'] ?? 'N/A') ?></div>
                     </div>
                 </div>

                <?php if (!empty($app['remarks'])): ?>
                <div class="divider"></div>
                <div class="info-item">
                    <div class="info-label">Remarks / Notes</div>
                    <div class="info-value" style="line-height:1.7;"><?= nl2br(htmlspecialchars($app['remarks'])) ?></div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Assessment Data Card -->
            <?php
            $assessment = null;
            $lookup_id = ($table === 'approved' && isset($app['application_id'])) ? $app['application_id'] : $app_id;
            $assess_stmt = $conn->prepare("SELECT * FROM application_assessment WHERE application_id = ?");
            if ($assess_stmt) {
                $assess_stmt->bind_param("i", $lookup_id);
                $assess_stmt->execute();
                $assess_res = $assess_stmt->get_result();
                if ($assess_res->num_rows > 0) {
                    $assessment = $assess_res->fetch_assoc();
                }
            }
            ?>
            <div class="card">
                <div class="card-title"><i class="fas fa-database"></i> Assessment Data
                    <button class="btn-secondary no-print" style="margin-left:auto;padding:5px 12px;font-size:11px;" onclick="document.getElementById('editAssessmentModal').classList.add('active')">
                        <i class="fas fa-edit"></i> Edit
                    </button>
                </div>
                <div class="card-subtitle">Assessment information inserted via the admin insert data page.</div>
                <?php if ($assessment): ?>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Permit Number</div>
                        <div class="info-value mono"><?= htmlspecialchars($assessment['permit_number'] ?? 'N/A') ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Assessment Fee</div>
                        <div class="info-value"><?= isset($assessment['assessment_fee']) ? '₱ ' . number_format($assessment['assessment_fee'], 2) : 'N/A' ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Approved Date</div>
                        <div class="info-value"><?= !empty($assessment['approved_date']) ? date('M d, Y', strtotime($assessment['approved_date'])) : 'N/A' ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Engineer Name</div>
                        <div class="info-value"><?= htmlspecialchars($assessment['engineer_name'] ?? 'N/A') ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Inspector Name</div>
                        <div class="info-value"><?= htmlspecialchars($assessment['inspector_name'] ?? 'N/A') ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Assessment Added</div>
                        <div class="info-value"><?= isset($assessment['created_at']) ? date('M d, Y · g:i A', strtotime($assessment['created_at'])) : 'N/A' ?></div>
                    </div>
                </div>
                <?php if (!empty($assessment['additional_remarks'])): ?>
                <div class="divider"></div>
                <div class="info-item">
                    <div class="info-label">Additional Remarks</div>
                    <div class="info-value" style="line-height:1.7;"><?= nl2br(htmlspecialchars($assessment['additional_remarks'])) ?></div>
                </div>
                <?php endif; ?>
                <?php else: ?>
                <div style="text-align:center;padding:30px 20px;color:var(--muted);font-size:13px;">
                    <i class="fas fa-database" style="font-size:28px;color:var(--gold);margin-bottom:10px;display:block;"></i>
                    No assessment data has been inserted for this application yet.
                </div>
                <?php endif; ?>
            </div>

            <!-- Status Update Card (only for applications table) -->
            <?php if ($table === 'applications'): ?>
            <div class="card no-print">
                <div class="card-title"><i class="fas fa-exchange-alt"></i> Update Status</div>
                <div class="card-subtitle">Change the processing status of this application.</div>
                <form method="POST" class="status-form">
                    <select name="status" class="status-select">
                        <option value="pending"  <?= ($app['status'] ?? '') === 'pending'  ? 'selected' : '' ?>>Pending</option>
                        <option value="approved" <?= ($app['status'] ?? '') === 'approved' ? 'selected' : '' ?>>Approved</option>
                        <option value="rejected" <?= ($app['status'] ?? '') === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                    </select>
                    <button type="submit" name="update_status" class="btn-primary"><i class="fas fa-save"></i> Save Status</button>
                </form>
            </div>
            <?php endif; ?>

            <!-- Documents Card -->
            <div class="card">
                <div class="card-title"><i class="fas fa-paperclip"></i> Submitted Documents</div>
                <div class="card-subtitle">Required permit forms and documents for this building application.</div>

                <!-- File Upload Form -->
                <div class="no-print" style="margin-bottom:20px;padding:16px;background:var(--ivory-warm);border-radius:var(--radius-md);border:1px dashed var(--border-gold);">
                    <form method="POST" enctype="multipart/form-data" style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
                        <label style="font-size:13px;font-weight:500;color:var(--forest-deep);">
                            <i class="fas fa-upload" style="margin-right:6px;"></i>Attach New File:
                        </label>
                        <input type="file" name="attachment" required style="flex:1;min-width:200px;padding:6px 10px;border:1px solid var(--border);border-radius:var(--radius-sm);font-size:12px;background:#fff;">
                        <button type="submit" name="upload_file" class="btn-primary" style="padding:7px 16px;">
                            <i class="fas fa-paperclip"></i> Attach File
                        </button>
                    </form>
                    <div style="font-size:10px;color:var(--muted);margin-top:8px;font-family:var(--font-mono);">
                        Allowed: PDF, JPG, PNG, GIF, DOC, DOCX, XLS, XLSX (Max 10MB)
                    </div>
                </div>

                <!-- Attached Files List -->
                <?php if (!empty($attachments)): ?>
                <div class="permit-table-wrapper" style="margin-bottom:20px;">
                    <table class="permit-table">
                        <thead>
                            <tr>
                                <th style="width:40px;">#</th>
                                <th>File Name</th>
                                <th style="width:100px;">Size</th>
                                <th style="width:140px;">Uploaded By</th>
                                <th style="width:120px;">Date</th>
                                <th class="no-print" style="width:120px;text-align:center;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attachments as $index => $attachment): ?>
                            <tr>
                                <td class="row-num"><?= $index + 1 ?></td>
                                <td class="doc-label">
                                    <i class="fas fa-file" style="color:var(--forest-mid);margin-right:8px;font-size:12px;"></i>
                                    <?= htmlspecialchars($attachment['file_name']) ?>
                                </td>
                                <td style="font-size:12px;font-family:var(--font-mono);"><?= round($attachment['file_size'] / 1024, 1) ?> KB</td>
                                <td style="font-size:12px;"><?= htmlspecialchars(($attachment['first_name'] ?? '') . ' ' . ($attachment['last_name'] ?? '')) ?></td>
                                <td style="font-size:11px;font-family:var(--font-mono);color:var(--muted);"><?= date('M d, Y', strtotime($attachment['uploaded_at'])) ?></td>
                                <td class="actions-cell no-print">
                                    <a href="<?= htmlspecialchars($attachment['file_path']) ?>" target="_blank" class="btn-view-doc" style="margin-right:4px;">
                                        <i class="fas fa-eye"></i> <span>View</span>
                                    </a>
                                    <a href="?id=<?= $app_id ?>&delete_attachment=<?= $attachment['id'] ?>&from=<?= $from ?><?= $folder_id ? "&folder=$folder_id" : "" ?>"
                                       onclick="return confirm('Delete this file?')" class="btn-edit-doc" style="background:var(--crimson-pale);border-color:rgba(155,28,28,0.35);color:var(--crimson);">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div style="text-align:center;padding:20px;color:var(--muted);font-size:13px;background:var(--ivory-warm);border-radius:var(--radius-md);margin-bottom:20px;">
                    <i class="fas fa-paperclip" style="font-size:24px;color:var(--gold);margin-bottom:8px;display:block;"></i>
                    No files attached yet. Use the form above to attach files.
                </div>
                <?php endif; ?>

                <div class="permit-table-wrapper">
                    <table class="permit-table">
                        <thead>
                            <tr>
                                <th class="row-num">#</th>
                                <th>Form / Document</th>
                                <th class="no-print" style="text-align:center;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($permit_forms as $num => $label): ?>
                            <tr>
                                <td class="row-num"><?= $num ?></td>
                                <td class="doc-label">
                                    <i class="fas fa-file-alt" style="color:var(--forest-mid);margin-right:8px;font-size:12px;"></i>
                                    <?= htmlspecialchars($label) ?>
                                </td>
                                 <td class="actions-cell no-print">
                                     <button class="btn-view-doc" onclick="alert('View function not implemented yet')" style="cursor:pointer;">
                                         <i class="fas fa-eye"></i> <span>View</span>
                                     </button>
                                 </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div><!-- /container -->
    </div><!-- /main-content -->
</div><!-- /app -->

<script>
    // Date & Time
    function updateDateTime() {
        const now = new Date();
        document.getElementById('currentDate').textContent = now.toLocaleDateString('en-US', { weekday:'short', year:'numeric', month:'short', day:'2-digit' });
        document.getElementById('currentTime').textContent = now.toLocaleTimeString('en-US', { hour:'2-digit', minute:'2-digit', second:'2-digit' });
    }
    updateDateTime();
    setInterval(updateDateTime, 1000);

    // Logout modal
    document.getElementById('logoutBtn').addEventListener('click',   () => document.getElementById('logoutModal').classList.add('active'));
    document.getElementById('cancelLogout').addEventListener('click', () => document.getElementById('logoutModal').classList.remove('active'));
    document.getElementById('confirmLogout').addEventListener('click',() => window.location.href = 'logout.php');
    window.addEventListener('click', e => { if (e.target === document.getElementById('logoutModal')) document.getElementById('logoutModal').classList.remove('active'); });

    // Delete modal
    document.getElementById('cancelDelete').addEventListener('click', () => document.getElementById('deleteModal').classList.remove('active'));
    document.getElementById('confirmDelete').addEventListener('click', () => {
        window.location.href = `record_management.php?delete=<?= $app_id ?>&table=<?= $table ?><?= $folder_id ? "&folder=$folder_id" : "" ?>`;
    });
    window.addEventListener('click', e => { if (e.target === document.getElementById('deleteModal')) document.getElementById('deleteModal').classList.remove('active'); });

    // Edit App Details Modal
    window.addEventListener('click', e => { if (e.target === document.getElementById('editAppDetailsModal')) document.getElementById('editAppDetailsModal').classList.remove('active'); });
    // Edit Assessment Modal
    window.addEventListener('click', e => { if (e.target === document.getElementById('editAssessmentModal')) document.getElementById('editAssessmentModal').classList.remove('active'); });
</script>
</body>
</html>