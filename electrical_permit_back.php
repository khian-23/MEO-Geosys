<?php
session_start();
include 'db.php';

$application_id = intval($_GET['id'] ?? 0);

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
if (strtolower(trim($_SESSION['role'])) !== 'admin') {
    header("Location: user_home.php");
    exit();
}

$data = [];
$submitted = false; // will be set via redirect if needed

if ($application_id > 0) {
    $result = $conn->query("SELECT * FROM electrical_permit_back_data WHERE application_id = $application_id");
    if ($result && $result->num_rows > 0) {
        $data = $result->fetch_assoc();
    }
}

if ($application_id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = $_POST;
    
    $fields = [];
    $params = [];
    
    $allFields = [
        'issued_date', 'ee_prc', 'ee_validity', 'doc_others_spec',
        'recv_by_elec_plans', 'recv_date_elec_plans',
        'recv_by_special_fix', 'recv_date_special_fix',
        'recv_by_doc_others', 'recv_date_doc_others',
        'start_date', 'completion_date',
        'flow_electrical_in_date', 'flow_electrical_in_time', 'flow_electrical_out_date', 'flow_electrical_out_time',
        'flow_others_spec', 'flow_others_in_date', 'flow_others_in_time', 'flow_others_out_date', 'flow_others_out_time',
        'box8_remarks'
    ];
    
    foreach ($allFields as $field) {
        if (isset($formData[$field])) {
            $fields[] = $field;
            $params[] = $formData[$field];
        }
    }
    
    if (!empty($fields)) {
        $conn->query("DELETE FROM electrical_permit_back_data WHERE application_id = $application_id");
        $sql = "INSERT INTO electrical_permit_back_data (application_id, " . implode(', ', $fields) . ") VALUES ($application_id, " . implode(', ', array_fill(0, count($fields), '?')) . ")";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(str_repeat('s', count($params)), ...$params);
        $stmt->execute();
    }
    
    header("Location: admin_uploaded_forms.php?id=" . $application_id . "&saved=1");
    exit();
}

$submitted = isset($_GET['saved']) && $_GET['saved'] == 1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NBC Form No. A-03 - Electrical Permit (Back)</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; font-size: 10px; background: #f0f0f0; }
        .page {
            width: 816px;
            margin: 20px auto;
            background: #fff;
            padding: 20px 24px;
            border: 1px solid #ccc;
        }
        .form-number { font-size: 9px; font-weight: bold; margin-bottom: 8px; }

        input[type="text"] {
            border: none; border-bottom: 1px solid #000;
            outline: none; font-size: 9px; background: transparent;
            padding: 1px 2px; font-family: Arial, sans-serif; width: 100%;
        }
        textarea {
            width: 100%; border: none; outline: none; resize: none;
            font-size: 9px; font-family: Arial, sans-serif; background: transparent;
        }

        .section-header {
            border: 1px solid #000; border-bottom: none;
            padding: 3px 6px; font-size: 9px; font-weight: bold;
        }

        /* Action Taken */
        .action-title { font-size: 11px; font-weight: bold; margin-bottom: 6px; }
        .action-subtitle { font-size: 10px; font-weight: bold; margin-bottom: 8px; }
        .conditions { border: 1px solid #000; padding: 10px 14px; margin-bottom: 10px; }
        .conditions ol { padding-left: 18px; }
        .conditions ol li { font-size: 9px; margin-bottom: 7px; text-align: justify; line-height: 1.5; }

        /* Issued by */
        .issued-wrap { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 10px; }
        .issued-block .issued-label { font-size: 9px; font-weight: bold; margin-bottom: 20px; }
        .issued-block .sig-name { font-size: 10px; font-weight: bold; border-top: 1px solid #000; padding-top: 2px; text-align: center; }
        .issued-block .sig-title { font-size: 9px; text-align: center; }
        .issued-block .sig-sub { font-size: 8px; font-style: italic; text-align: center; }
        .date-row { font-size: 9px; margin-top: 8px; display: flex; align-items: center; gap: 4px; }
        .date-row input[type="text"] { width: 160px; }

        /* Inspected by block */
        .inspect-block { font-size: 9px; }
        .inspect-block .inspect-label { font-weight: bold; margin-bottom: 20px; font-size: 9px; }
        .inspect-block .sig-line { border-top: 1px solid #000; padding-top: 2px; text-align: center; font-size: 9px; font-weight: bold; }
        .inspect-block .sig-sub { text-align: center; font-size: 8px; }

        /* EE block */
        .ee-block { border: 1px solid #000; padding: 8px; font-size: 9px; }
        .ee-block .ee-label { font-weight: bold; margin-bottom: 16px; }
        .ee-creds { font-size: 9px; margin-top: 6px; }
        .ee-creds div { margin-bottom: 3px; display: flex; gap: 4px; align-items: center; }
        .ee-creds label { font-weight: bold; white-space: nowrap; }

        /* Doc checklist */
        .recv-input { border: none !important; outline: none; width: 100%; font-size: 9px; background: transparent; font-family: Arial, sans-serif; text-align: center; }

        /* Progress flow */
        .flow-col-header { padding: 3px 5px; font-size: 8px; font-weight: bold; text-align: center; border-right: 1px solid #000; }
        .flow-col-header:last-child { border-right: none; }
        .flow-cell { padding: 3px 4px; border-right: 1px solid #000; display: flex; align-items: center; }
        .flow-cell:last-child { border-right: none; }
        .flow-input { border: none; border-bottom: 1px solid #000; width: 100%; font-size: 8px; outline: none; background: transparent; font-family: Arial, sans-serif; }

        /* BUTTON ROW – exactly as in unified_building_permit_application.php */
        .btn-row {
            display: flex;
            justify-content: center;
            margin-top: 18px;
            gap: 12px;
        }
        .btn-submit {
            background: #1a3a7a;
            color: #fff;
            border: none;
            padding: 9px 40px;
            font-family: 'Source Sans 3', sans-serif;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.05em;
            cursor: pointer;
            border-radius: 2px;
            transition: background 0.2s;
        }
        .btn-submit:hover {
            background: #0f2454;
        }
        .btn-back {
            background: #6c757d;
            color: #fff;
            border: none;
            padding: 9px 20px;
            font-family: 'Source Sans 3', sans-serif;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            border-radius: 2px;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        .btn-back:hover {
            background: #5a6268;
        }

        @media print {
            body { background: #fff; }
            .page { margin: 0; border: none; }
            .btn-row { display: none; }
        }
    </style>
</head>
<body>
<div class="page">

    <div class="form-number">NBC FORM NO. A - 03</div>

    <form method="POST" action="?id=<?= $application_id ?>">

    <!-- ══ ACTION TAKEN ═══════════════════════════════════════ -->
    <div class="action-title">ACTION TAKEN:</div>
    <div class="action-subtitle">PERMIT IS HEREBY ISSUED SUBJECT TO THE FOLLOWING:</div>

    <div class="conditions">
        <ol>
            <li>That the proposed electrical works shall be in accordance with the electrical plans filed with this Office and in conformity with the provisions of the latest Philippine Electrical Codes, the National Building Code and its IRR.</li>
            <li>That prior to any electrical installation, the Owner/Permittee shall submit a duly accomplished prescribed Notice of Construction to the Office of the Building Official.</li>
            <li>That for installed electrical capacity of 200 amperes and above at 230 volts nominal and above, a specialty electrical contractor duly licensed by the Philippine Contractors Accreditation Board (PCAB) shall be required.</li>
            <li>That a duly licensed electrical practitioner shall be in-charge of the installation, and that upon completion of the electrical works, he shall submit the entry of the logbook duly signed and sealed to the OBO including as-built plans and other documents. He shall also accomplish the Certificate of Completion stating that the electrical works conform to the provisions of the Philippine Electrical Codes, the National Building Code and its IRR.</li>
            <li>That this permit is null and void unless accompanied by the building permit except for projects involving purely electrical works in which case only the building permit number of the existing building/structure shall be required.</li>
            <li>That a Certificate of Final Electrical Inspection (CFEI) shall be secured prior to the actual occupancy of the building.</li>
            <li>That this permit shall be posted at the door or site of work.</li>
        </ol>
    </div>

    <!-- ── Permit Issued By + Inspected By ───────────────────── -->
    <div class="issued-wrap">
        <!-- Issued By -->
        <div class="issued-block">
            <div class="issued-label">PERMIT ISSUED BY:</div>
            <div class="sig-name">ERROL M. CANJA</div>
            <div class="sig-title">BUILDING OFFICIAL</div>
            <div class="sig-sub">(Signature Over Printed Name)</div>
            <div class="date-row">
                Date <input type="text" name="issued_date" placeholder="_________________________" value="<?= htmlspecialchars($data['issued_date'] ?? '') ?>">
            </div>
        </div>
        <!-- Inspected By -->
        <div class="inspect-block">
            <div class="inspect-label">INSPECTED BY:</div>
            <div style="margin-top:20px;">
                <div class="sig-line">JOEL PANES</div>
                <div class="sig-sub">Electrician</div>
            </div>
        </div>
    </div>

    <!-- Electrical Engineer block -->
    <div class="ee-block" style="margin-bottom:10px;">
        <div class="ee-label">ELECTRICAL ENGINEER</div>
        <div style="margin-top:24px;border-top:1px solid #000;padding-top:2px;text-align:center;font-size:8px;width:260px;margin-left:auto;margin-right:auto;">
            <em>(Signature over Printed name)</em>
        </div>
        <div class="ee-creds" style="margin-top:8px;">
            <div>
                <label>PRC Reg. No.:</label>
                <input type="text" name="ee_prc" style="width:200px;" value="<?= htmlspecialchars($data['ee_prc'] ?? '') ?>">
            </div>
            <div>
                <label>Validity:</label>
                <input type="text" name="ee_validity" style="width:200px;" value="<?= htmlspecialchars($data['ee_validity'] ?? '') ?>">
            </div>
        </div>
    </div>

    <div style="font-size:9px;font-weight:bold;margin-bottom:6px;">
        TO BE ACCOMPLISHED BY THE PROCESSING &amp; EVALUATION DIVISION
    </div>

    <!-- ══ BOX 6 ══════════════════════════════════════════════ -->
    <div class="section-header" style="display:grid;grid-template-columns:1fr 120px 120px;">
        <span>BOX 6</span>
        <span style="border-left:1px solid #000;padding-left:6px;">RECEIVED BY:</span>
        <span style="border-left:1px solid #000;padding-left:6px;">DATE:</span>
    </div>

    <div style="border:1px solid #000;border-top:none;border-bottom:none;padding:3px 6px;font-size:9px;font-weight:bold;">
        FIVE (5) SETS OF ELECTRICAL DOCUMENTS
    </div>

    <?php
    $docs = [
        'elec_plans'   => 'ELECTRICAL PLANS AND SPECIFICATIONS',
        'special_fix'  => 'SPECIAL FIXTURES AND EQUIPMENT',
        'doc_others'   => 'OTHERS (Specify)',
    ];
    foreach ($docs as $key => $label):
    ?>
    <div style="display:grid;grid-template-columns:1fr 120px 120px;border:1px solid #000;border-top:none;min-height:26px;">
        <div style="padding:3px 6px;font-size:9px;border-right:1px solid #000;display:flex;align-items:center;">
            <?php if ($key === 'doc_others'): ?>
                <?= $label ?> <input type="text" name="doc_others_spec" style="width:200px;margin-left:6px;" value="<?= htmlspecialchars($data['doc_others_spec'] ?? '') ?>">
            <?php else: ?>
                <?= $label ?>
            <?php endif; ?>
        </div>
        <div style="padding:3px 4px;border-right:1px solid #000;">
            <input type="text" class="recv-input" name="recv_by_<?= $key ?>" value="<?= htmlspecialchars($data['recv_by_'.$key] ?? '') ?>">
        </div>
        <div style="padding:3px 4px;">
            <input type="text" class="recv-input" name="recv_date_<?= $key ?>" value="<?= htmlspecialchars($data['recv_date_'.$key] ?? '') ?>">
        </div>
    </div>
    <?php endforeach; ?>

    <!-- Proposed / Expected Dates -->
    <div style="border:1px solid #000;border-top:none;padding:6px 8px;font-size:9px;">
        <div style="margin-bottom:6px;">
            <strong>PROPOSED STARTING DATE OF INSTALLATION/CONSTRUCTION</strong><br>
            <input type="text" name="start_date" style="margin-top:4px;" value="<?= htmlspecialchars($data['start_date'] ?? '') ?>">
        </div>
        <div>
            <strong>EXPECTED DATE OF COMPLETION/INSTALLATION/CONSTRUCTION</strong><br>
            <input type="text" name="completion_date" style="margin-top:4px;" value="<?= htmlspecialchars($data['completion_date'] ?? '') ?>">
        </div>
    </div>

    <!-- ══ BOX 7 ══════════════════════════════════════════════ -->
    <div class="section-header" style="margin-top:0;">BOX 7</div>

    <div style="font-size:9px;font-weight:bold;border:1px solid #000;border-top:none;border-bottom:none;padding:2px 6px;">
        PROGRESS FLOW
    </div>

    <!-- Column headers -->
    <div style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr 1fr;border:1px solid #000;border-top:none;border-bottom:none;">
        <div class="flow-col-header" style="text-align:left;">PROCESSED BY:</div>
        <div class="flow-col-header" style="grid-column:2/4;">IN</div>
        <div class="flow-col-header" style="border-right:none;"></div>
        <div class="flow-col-header" style="grid-column:4/6;border-right:none;">OUT</div>
    </div>
    <div style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr 1fr;border:1px solid #000;border-top:none;border-bottom:none;">
        <div class="flow-col-header" style="text-align:left;"></div>
        <div class="flow-col-header">DATE</div>
        <div class="flow-col-header">TIME</div>
        <div class="flow-col-header">DATE</div>
        <div class="flow-col-header" style="border-right:none;">TIME</div>
    </div>

    <?php
    $flow_rows = [
        'electrical' => 'ELECTRICAL',
        'others'     => 'OTHERS (Specify)',
    ];
    foreach ($flow_rows as $key => $label):
    ?>
    <div style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr 1fr;border:1px solid #000;border-top:none;min-height:28px;">
        <div class="flow-cell">
            <?php if ($key === 'others'): ?>
                <?= $label ?> <input type="text" class="flow-input" name="flow_others_spec" style="width:90px;margin-left:4px;" value="<?= htmlspecialchars($data['flow_others_spec'] ?? '') ?>">
            <?php else: ?>
                <?= $label ?>
            <?php endif; ?>
        </div>
        <div class="flow-cell"><input type="text" class="flow-input" name="flow_<?= $key ?>_in_date" value="<?= htmlspecialchars($data['flow_'.$key.'_in_date'] ?? '') ?>"></div>
        <div class="flow-cell"><input type="text" class="flow-input" name="flow_<?= $key ?>_in_time" value="<?= htmlspecialchars($data['flow_'.$key.'_in_time'] ?? '') ?>"></div>
        <div class="flow-cell"><input type="text" class="flow-input" name="flow_<?= $key ?>_out_date" value="<?= htmlspecialchars($data['flow_'.$key.'_out_date'] ?? '') ?>"></div>
        <div class="flow-cell" style="border-right:none;"><input type="text" class="flow-input" name="flow_<?= $key ?>_out_time" value="<?= htmlspecialchars($data['flow_'.$key.'_out_time'] ?? '') ?>"></div>
    </div>
    <?php endforeach; ?>

    <!-- ══ BOX 8 ══════════════════════════════════════════════ -->
    <div class="section-header" style="margin-top:0;">BOX 8</div>
    <div style="border:1px solid #000;border-top:none;min-height:120px;padding:6px;">
        <textarea name="box8_remarks" rows="6" placeholder="Remarks / Additional Notes..."><?= htmlspecialchars($data['box8_remarks'] ?? '') ?></textarea>
    </div>

    <!-- BUTTON ROW – exactly as in unified_building_permit_application.php -->
    <div class="btn-row">
        <a href="admin_uploaded_forms.php?id=<?= $application_id ?>" class="btn-back">← Back to Forms</a>
        <button type="submit" class="btn-submit">Save Data</button>
    </div>

    </form>

    <?php if ($submitted): ?>
    <div style="margin-top:16px;padding:10px 16px;background:#e6f4ea;border:1px solid #34a853;border-radius:4px;font-size:11px;color:#1a7431;">
        ✔ Back page data submitted successfully.
    </div>
    <?php endif; ?>

</div>
</body>
</html>
