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

$application_id = intval($_GET['id'] ?? 0);

$data = [];

if ($application_id > 0) {
    $result = $conn->query("SELECT * FROM plumbing_permit_back_data WHERE application_id = $application_id");
    if ($result && $result->num_rows > 0) {
        $data = $result->fetch_assoc();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $application_id > 0) {
    $post = $_POST;
    
    $fields = [
        'issued_date' => $post['issued_date'] ?? '',
        'doc_others_spec' => $post['doc_others_spec'] ?? '',
        'recv_by_plumbing_plans' => $post['recv_by_plumbing_plans'] ?? '',
        'recv_by_bill_materials' => $post['recv_by_bill_materials'] ?? '',
        'recv_by_cost_estimates' => $post['recv_by_cost_estimates'] ?? '',
        'recv_by_doc_others' => $post['recv_by_doc_others'] ?? '',
        'recv_date_plumbing_plans' => $post['recv_date_plumbing_plans'] ?? '',
        'recv_date_bill_materials' => $post['recv_date_bill_materials'] ?? '',
        'recv_date_cost_estimates' => $post['recv_date_cost_estimates'] ?? '',
        'recv_date_doc_others' => $post['recv_date_doc_others'] ?? '',
        'flow_others_spec' => $post['flow_others_spec'] ?? '',
        'flow_receiving_in_date' => $post['flow_receiving_in_date'] ?? '',
        'flow_receiving_in_time' => $post['flow_receiving_in_time'] ?? '',
        'flow_receiving_out_date' => $post['flow_receiving_out_date'] ?? '',
        'flow_receiving_out_time' => $post['flow_receiving_out_time'] ?? '',
        'flow_plumbing_in_date' => $post['flow_plumbing_in_date'] ?? '',
        'flow_plumbing_in_time' => $post['flow_plumbing_in_time'] ?? '',
        'flow_plumbing_out_date' => $post['flow_plumbing_out_date'] ?? '',
        'flow_plumbing_out_time' => $post['flow_plumbing_out_time'] ?? '',
        'flow_others_in_date' => $post['flow_others_in_date'] ?? '',
        'flow_others_in_time' => $post['flow_others_in_time'] ?? '',
        'flow_others_out_date' => $post['flow_others_out_date'] ?? '',
        'flow_others_out_time' => $post['flow_others_out_time'] ?? '',
        'box9_remarks' => $post['box9_remarks'] ?? '',
    ];
    
    $conn->query("DELETE FROM plumbing_permit_back_data WHERE application_id = $application_id");
    
    $cols = 'application_id, ' . implode(', ', array_keys($fields));
    $vals = $application_id . ', ' . implode(', ', array_map(fn($v) => "'" . $conn->real_escape_string($v) . "'", array_values($fields)));
    $conn->query("INSERT INTO plumbing_permit_back_data ($cols) VALUES ($vals)");
    
    header("Location: admin_uploaded_forms.php?id=" . $application_id);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NBC Form No. A-06 - Plumbing Permit (Back)</title>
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

        /* Section header */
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
        .issued-block { width: 50%; margin-bottom: 10px; }
        .issued-block .issued-label { font-size: 9px; font-weight: bold; margin-bottom: 20px; }
        .issued-block .sig-name { font-size: 10px; font-weight: bold; border-top: 1px solid #000; padding-top: 2px; text-align: center; }
        .issued-block .sig-title { font-size: 9px; text-align: center; }
        .issued-block .sig-sub { font-size: 8px; font-style: italic; text-align: center; }
        .date-row { font-size: 9px; margin-top: 8px; display: flex; align-items: center; gap: 4px; }
        .date-row input[type="text"] { width: 160px; }

        /* Box 7 */
        .doc-table { width: 100%; border-collapse: collapse; }
        .doc-table td { border: 1px solid #000; padding: 3px 6px; font-size: 9px; vertical-align: middle; }
        .recv-input { border: none !important; outline: none; width: 100%; font-size: 9px; background: transparent; font-family: Arial, sans-serif; text-align: center; }

        /* Box 8 progress flow */
        .flow-grid { display: grid; gap: 0; }

        /* Box 9 */
        .box9-body { border: 1px solid #000; border-top: none; min-height: 120px; padding: 6px; }
        .box9-body textarea { width: 100%; border: none; outline: none; resize: none; font-size: 9px; font-family: Arial, sans-serif; min-height: 100px; background: transparent; }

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

    <div class="form-number">NBC FORM NO. A - 06</div>

    <form method="POST" action="">
    <input type="hidden" name="application_id" value="<?= $application_id ?>">

    <!-- ══ ACTION TAKEN ═══════════════════════════════════════ -->
    <div class="action-title">ACTION TAKEN:</div>
    <div class="action-subtitle">PERMIT IS HEREBY ISSUED SUBJECT TO THE FOLLOWING:</div>

    <div class="conditions">
        <ol>
            <li>That the proposed plumbing works shall be in accordance with the plumbing plans filed with this Office and in conformity with the Revised Plumbing Code of the Philippines, the National Building Code and its IRR.</li>
            <li>That prior to any commencement of plumbing works, a duly accomplished prescribed "Notice of Construction" shall be submitted to the Office of the Building Official.</li>
            <li>That upon completion of the plumbing works, the licensed supervisor/in-charge shall submit the entry to the logbook duly signed and sealed to the building official including as-built plans and other documents and shall also accomplish the Certificate of Completion stating that the plumbing works of the building conform to the provision of the Revised Plumbing Code, the National Building Code and its IRR.</li>
            <li>That this permit is null and void unless accompanied by the building permit.</li>
        </ol>
    </div>

    <!-- ── Permit Issued By ───────────────────────────────────── -->
    <div class="issued-block">
        <div class="issued-label">PERMIT ISSUED BY:</div>
        <div class="sig-name">ERROL M. CANJA</div>
        <div class="sig-title">BUILDING OFFICIAL</div>
        <div class="sig-sub">(Signature Over Printed Name)</div>
        <div class="date-row">
            Date <input type="text" name="issued_date" placeholder="____________________" value="<?= htmlspecialchars($data['issued_date'] ?? '') ?>">
        </div>
    </div>

    <div style="font-size:9px;font-weight:bold;margin-bottom:6px;">
        TO BE ACCOMPLISHED BY THE PROCESSING AND EVALUATION DIVISION
    </div>

    <!-- ══ BOX 7 ══════════════════════════════════════════════ -->
    <div class="section-header" style="display:grid;grid-template-columns:1fr 120px 120px;">
        <span>BOX 7</span>
        <span style="border-left:1px solid #000;padding-left:6px;">RECEIVED BY:</span>
        <span style="border-left:1px solid #000;padding-left:6px;">DATE:</span>
    </div>

    <div style="border:1px solid #000;border-top:none;padding:3px 6px;font-size:9px;font-weight:bold;border-bottom:none;">
        FIVE (5) SETS OF PLUMBING DOCUMENTS
    </div>

    <?php
    $docs = [
        'plumbing_plans' => 'PLUMBING PLANS AND SPECIFICATIONS',
        'bill_materials' => 'BILL OF MATERIALS',
        'cost_estimates' => 'COST ESTIMATES',
        'doc_others'     => 'OTHERS (Specify)',
    ];
    foreach ($docs as $key => $label):
    ?>
    <div style="display:grid;grid-template-columns:1fr 120px 120px;border:1px solid #000;border-top:none;min-height:26px;">
        <div style="padding:3px 6px;font-size:9px;border-right:1px solid #000;display:flex;align-items:center;">
            <?php if ($key === 'doc_others'): ?>
                <?= $label ?> <input type="text" name="doc_others_spec" style="width:180px;margin-left:6px;" value="<?= htmlspecialchars($data['doc_others_spec'] ?? '') ?>">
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

    <!-- ══ BOX 8 ══════════════════════════════════════════════ -->
    <div class="section-header" style="margin-top:0;">BOX 8</div>

    <div style="font-size:9px;font-weight:bold;border:1px solid #000;border-top:none;border-bottom:none;padding:2px 6px;">
        PROGRESS FLOW
    </div>

    <!-- Column headers: Processed By | IN DATE | IN TIME | OUT DATE | OUT TIME -->
    <div style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr 1fr;border:1px solid #000;border-top:none;border-bottom:none;">
        <div style="padding:3px 5px;font-size:8px;font-weight:bold;border-right:1px solid #000;">PROCESSED BY:</div>
        <div style="padding:3px 5px;font-size:8px;font-weight:bold;text-align:center;border-right:1px solid #000;grid-column:2/4;">IN</div>
        <div style="padding:3px 5px;font-size:8px;font-weight:bold;text-align:center;border-right:1px solid #000;"></div>
        <div style="padding:3px 5px;font-size:8px;font-weight:bold;text-align:center;grid-column:4/6;">OUT</div>
    </div>
    <div style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr 1fr;border:1px solid #000;border-top:none;border-bottom:none;">
        <div style="padding:2px 5px;font-size:8px;border-right:1px solid #000;"></div>
        <div style="padding:2px 5px;font-size:8px;font-weight:bold;text-align:center;border-right:1px solid #000;">DATE</div>
        <div style="padding:2px 5px;font-size:8px;font-weight:bold;text-align:center;border-right:1px solid #000;">TIME</div>
        <div style="padding:2px 5px;font-size:8px;font-weight:bold;text-align:center;border-right:1px solid #000;">DATE</div>
        <div style="padding:2px 5px;font-size:8px;font-weight:bold;text-align:center;">TIME</div>
    </div>

    <?php
    $flow_rows = [
        'receiving' => 'RECEIVING AND RECORDING',
        'plumbing'  => 'PLUMBING',
        'others'    => 'OTHERS (Specify)',
    ];
    foreach ($flow_rows as $key => $label):
    ?>
    <div style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr 1fr;border:1px solid #000;border-top:none;min-height:28px;">
        <div style="padding:3px 5px;font-size:8px;border-right:1px solid #000;display:flex;align-items:center;">
            <?php if ($key === 'others'): ?>
                <?= $label ?> <input type="text" name="flow_others_spec" style="border:none;border-bottom:1px solid #000;width:90px;font-size:8px;outline:none;margin-left:4px;" value="<?= htmlspecialchars($data['flow_others_spec'] ?? '') ?>">
            <?php else: ?>
                <?= $label ?>
            <?php endif; ?>
        </div>
        <div style="padding:3px 4px;border-right:1px solid #000;">
            <input type="text" name="flow_<?= $key ?>_in_date" style="border:none;border-bottom:1px solid #000;width:100%;font-size:8px;outline:none;background:transparent;" value="<?= htmlspecialchars($data['flow_'.$key.'_in_date'] ?? '') ?>">
        </div>
        <div style="padding:3px 4px;border-right:1px solid #000;">
            <input type="text" name="flow_<?= $key ?>_in_time" style="border:none;border-bottom:1px solid #000;width:100%;font-size:8px;outline:none;background:transparent;" value="<?= htmlspecialchars($data['flow_'.$key.'_in_time'] ?? '') ?>">
        </div>
        <div style="padding:3px 4px;border-right:1px solid #000;">
            <input type="text" name="flow_<?= $key ?>_out_date" style="border:none;border-bottom:1px solid #000;width:100%;font-size:8px;outline:none;background:transparent;" value="<?= htmlspecialchars($data['flow_'.$key.'_out_date'] ?? '') ?>">
        </div>
        <div style="padding:3px 4px;">
            <input type="text" name="flow_<?= $key ?>_out_time" style="border:none;border-bottom:1px solid #000;width:100%;font-size:8px;outline:none;background:transparent;" value="<?= htmlspecialchars($data['flow_'.$key.'_out_time'] ?? '') ?>">
        </div>
    </div>
    <?php endforeach; ?>

    <!-- ══ BOX 9 ══════════════════════════════════════════════ -->
    <div class="section-header" style="margin-top:0;">BOX 9</div>
    <div style="border:1px solid #000;border-top:none;padding:4px 6px;font-size:9px;font-weight:bold;border-bottom:none;">
        OTHERS (Specify)
    </div>
    <div class="box9-body">
        <textarea name="box9_remarks" placeholder="Remarks / Additional Notes..."><?= htmlspecialchars($data['box9_remarks'] ?? '') ?></textarea>
    </div>

    <!-- BUTTON ROW – same as unified_building_permit_application.php -->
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
