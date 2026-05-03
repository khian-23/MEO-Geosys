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
$submitted = false;

if ($application_id > 0) {
    $result = $conn->query("SELECT * FROM fencing_permit_back_data WHERE application_id = $application_id");
    if ($result && $result->num_rows > 0) {
        $data = $result->fetch_assoc();
        // Decode JSON arrays if stored as JSON
        if (isset($data['fence_type']) && is_string($data['fence_type'])) {
            $data['fence_type'] = json_decode($data['fence_type'], true);
        }
    }
}

if ($application_id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $post = $_POST;
    
    $fields = [];
    $params = [];
    
    // Basic fields
    $basicFields = [
        'issued_date',
        'fence_others1', 'fence_others2', 'fence_others3',
        'length_meters', 'height_meters',
        'flow_others_spec',
        'fee_others_spec',
    ];
    foreach ($basicFields as $field) {
        if (isset($post[$field])) {
            $fields[] = $field;
            $params[] = $post[$field];
        }
    }
    
    // fence_type (array -> JSON)
    if (isset($post['fence_type']) && is_array($post['fence_type'])) {
        $fields[] = 'fence_type';
        $params[] = json_encode($post['fence_type']);
    }
    
    // Flow fields: line_grade, civil, electrical, flow_others
    $flowTypes = ['line_grade', 'civil', 'electrical', 'flow_others'];
    foreach ($flowTypes as $ft) {
        foreach (['in_date', 'in_time', 'out_date', 'out_time'] as $suffix) {
            $fieldName = "flow_{$ft}_{$suffix}";
            if (isset($post[$fieldName])) {
                $fields[] = $fieldName;
                $params[] = $post[$fieldName];
            }
        }
    }
    
    // Fee fields: line_grade, fencing, electrical, fee_others, total
    $feeTypes = ['line_grade', 'fencing', 'electrical', 'fee_others', 'total'];
    foreach ($feeTypes as $ft) {
        foreach (['amt', 'or', 'date', 'by'] as $suffix) {
            $fieldName = "fee_{$suffix}_{$ft}";
            if (isset($post[$fieldName])) {
                $fields[] = $fieldName;
                $params[] = $post[$fieldName];
            }
        }
    }
    
    if (!empty($fields)) {
        $conn->query("DELETE FROM fencing_permit_back_data WHERE application_id = $application_id");
        $sql = "INSERT INTO fencing_permit_back_data (application_id, " . implode(', ', $fields) . ") VALUES ($application_id, " . implode(', ', array_fill(0, count($fields), '?')) . ")";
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
    <title>NBC Form No. B-03 - Fencing Permit (Back)</title>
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
        input[type="checkbox"] { margin-right: 3px; transform: scale(0.9); }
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
        .conditions ol li ol { list-style-type: lower-alpha; margin-top: 5px; padding-left: 16px; }
        .conditions ol li ol li { margin-bottom: 5px; }

        /* Issued by */
        .issued-block { width: 50%; margin-bottom: 10px; }
        .issued-block .issued-label { font-size: 9px; font-weight: bold; margin-bottom: 20px; }
        .issued-block .sig-name { font-size: 10px; font-weight: bold; border-top: 1px solid #000; padding-top: 2px; text-align: center; }
        .issued-block .sig-title { font-size: 9px; text-align: center; }
        .issued-block .sig-sub { font-size: 8px; font-style: italic; text-align: center; }
        .date-row { font-size: 9px; margin-top: 8px; display: flex; align-items: center; gap: 4px; }
        .date-row input[type="text"] { width: 160px; }

        /* Flow table */
        .flow-cell { padding: 3px 4px; border-right: 1px solid #000; display: flex; align-items: center; }
        .flow-cell:last-child { border-right: none; }
        .flow-input { border: none; border-bottom: 1px solid #000; width: 100%; font-size: 8px; outline: none; background: transparent; font-family: Arial, sans-serif; }

        /* Assessed fees table */
        .fee-table { width: 100%; border-collapse: collapse; }
        .fee-table td { border: 1px solid #000; padding: 3px 5px; font-size: 9px; vertical-align: middle; }
        .fee-input { border: none !important; outline: none; width: 100%; font-size: 9px; background: transparent; font-family: Arial, sans-serif; }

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
    <div class="form-number">NBC FORM NO. B - 03</div>

    <form method="POST" action="">

    <!-- ══ ACTION TAKEN ═══════════════════════════════════════ -->
    <div class="action-title">ACTION TAKEN:</div>
    <div class="section-header" style="border:none;padding:0;margin-bottom:6px;">
        <span style="font-size:9px;font-weight:bold;">BOX 8 (TO BE ACCOMPLISHED BY THE BUILDING OFFICIAL)</span>
    </div>
    <div class="action-subtitle">PERMIT IS HEREBY ISSUED/GRANTED SUBJECT TO THE FOLLOWING CONDITIONS:</div>

    <div class="conditions">
        <ol>
            <li>That under Article 1723 of the Civil Code of the Philippines, the engineer or architect who drew up the plans and specifications is liable for damages if within fifteen (15) years from the completion of the structure, it should collapse due to defect in the plans or specifications or defects in the ground. The engineer or architect who supervises the construction shall be solidarily liable with the contractor should the edifice collapse due to defect in the construction or the use of inferior materials.</li>
            <li>That the proposed construction/erection/addition, etc. shall be in conformity with the provisions of the "National Building Code" (P.D. 1096) and its Implementing Rules and Regulations.
                <ol>
                    <li>That prior to commencement of the proposed projects and construction an actual relocation survey shall be conducted by responsible licensed Geodetic Engineer.</li>
                    <li>That before commencing the excavation the person making or causing the excavation to be made shall verify in writing the owner of adjoining building not less than ten (10) days before such excavation is to be made and show how the adjoining building should be protected.</li>
                    <li>That the owner of the fence shall engage the services of responsible licensed Architect or Civil Engineer to undertake the full time inspection and supervision of the construction work.</li>
                    <li>That there shall be kept at the jobsite at all times a logbook wherein the actual progress of construction including test conducted, weather condition and other pertinent data are to be recorded, same shall be made available for scrutiny and comments by the OBO representative during the conduct of his/her inspection pursuant to Section 207 of the National Building Code.</li>
                </ol>
            </li>
        </ol>
    </div>

    <!-- ── Permit Issued By ───────────────────────────────────── -->
    <div class="issued-block">
        <div class="issued-label">PERMIT ISSUED BY:</div>
        <div class="sig-name">ERROL M. CANJA</div>
        <div class="sig-title">BUILDING OFFICIAL</div>
        <div class="sig-sub">(Signature Over Printed Name)</div>
        <div class="date-row">
            Date <input type="text" name="issued_date" placeholder="_____________________" value="<?= htmlspecialchars($data['issued_date'] ?? '') ?>">
        </div>
    </div>

    <!-- ══ BOX 6 ══════════════════════════════════════════════ -->
    <div class="section-header">BOX 6 (TO BE ACCOMPLISHED BY THE DESIGN PROFESSIONAL)</div>
    <div style="border:1px solid #000;border-top:none;padding:8px 10px;">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
            <!-- Type of Fencing -->
            <div>
                <div style="font-size:9px;font-weight:bold;margin-bottom:6px;">TYPE OF FENCING:</div>
                <?php
                $fence_types = [
                    'indigenous'    => 'INDIGENOUS MATERIALS',
                    'rc'            => 'R.C. (Reinforced Concrete)',
                    'rc_chb'        => 'R.C. and CONC. HOLLOW BLOCKS',
                    'rc_bricks'     => 'R.C. and BRICKS',
                    'rc_cyclone'    => 'R.C. and INTERLINK/CYCLONE WIRE',
                    'rc_matting'    => 'R.C. STEEL MATTING',
                    'rc_barbed'     => 'R.C. BARBED WIRE',
                ];
                $selected_types = isset($data['fence_type']) && is_array($data['fence_type']) ? $data['fence_type'] : [];
                foreach ($fence_types as $key => $label):
                ?>
                <label style="display:flex;align-items:center;font-size:9px;margin-bottom:3px;">
                    <input type="checkbox" name="fence_type[]" value="<?= $key ?>" <?= in_array($key, $selected_types) ? 'checked':'' ?>>
                    <?= $label ?>
                </label>
                <?php endforeach; ?>
                <div style="display:flex;align-items:center;font-size:9px;margin-bottom:3px;">
                    <input type="checkbox" name="fence_type[]" value="others1" <?= in_array('others1', $selected_types) ? 'checked':'' ?>>
                    OTHERS (Specify) <input type="text" name="fence_others1" style="flex:1;margin-left:4px;" value="<?= htmlspecialchars($data['fence_others1'] ?? '') ?>">
                </div>
                <div style="margin-left:18px;margin-bottom:3px;">
                    <input type="text" name="fence_others2" value="<?= htmlspecialchars($data['fence_others2'] ?? '') ?>">
                </div>
                <div style="margin-left:18px;">
                    <input type="text" name="fence_others3" value="<?= htmlspecialchars($data['fence_others3'] ?? '') ?>">
                </div>
            </div>
            <!-- Measurements -->
            <div style="display:flex;flex-direction:column;justify-content:flex-end;">
                <div style="font-size:9px;font-weight:bold;margin-bottom:8px;">MEASUREMENTS:</div>
                <div style="font-size:9px;margin-bottom:10px;display:flex;align-items:center;gap:6px;">
                    <input type="text" name="length_meters" style="width:120px;" value="<?= htmlspecialchars($data['length_meters'] ?? '') ?>">
                    <span>LENGTH IN METERS</span>
                </div>
                <div style="font-size:9px;display:flex;align-items:center;gap:6px;">
                    <input type="text" name="height_meters" style="width:120px;" value="<?= htmlspecialchars($data['height_meters'] ?? '') ?>">
                    <span>HEIGHT IN METERS</span>
                </div>
            </div>
        </div>
    </div>

    <!-- ══ BOX 7 ══════════════════════════════════════════════ -->
    <div class="section-header" style="margin-top:0;">BOX 7 (TO BE ACCOMPLISHED BY THE PROCESSING AND EVALUATION DIVISION)</div>

    <!-- Progress Flow -->
    <div style="font-size:9px;font-weight:bold;border:1px solid #000;border-top:none;border-bottom:none;padding:2px 6px;">
        PROGRESS FLOW
    </div>

    <!-- IN / OUT column headers -->
    <div style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr 1fr;border:1px solid #000;border-top:none;border-bottom:none;">
        <div style="padding:3px 5px;font-size:8px;font-weight:bold;border-right:1px solid #000;">PROCESSED BY:</div>
        <div style="padding:3px 5px;font-size:8px;font-weight:bold;text-align:center;border-right:1px solid #000;grid-column:2/4;">IN</div>
        <div style="padding:3px 5px;font-size:8px;border-right:1px solid #000;"></div>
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
        'line_grade'  => 'LINE AND GRADE (GEODETIC)',
        'civil'       => 'CIVIL/STRUCTURAL',
        'electrical'  => 'ELECTRICAL',
        'flow_others' => 'OTHERS (Specify)',
    ];
    foreach ($flow_rows as $key => $label):
    ?>
    <div style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr 1fr;border:1px solid #000;border-top:none;min-height:26px;">
        <div class="flow-cell">
            <?php if ($key === 'flow_others'): ?>
                <?= $label ?> <input type="text" class="flow-input" name="flow_others_spec" style="width:80px;margin-left:4px;" value="<?= htmlspecialchars($data['flow_others_spec'] ?? '') ?>">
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

    <!-- Assessed Fees -->
    <div style="font-size:9px;font-weight:bold;border:1px solid #000;border-top:none;border-bottom:none;padding:3px 6px;">
        ASSESSED FEES
    </div>
    <table class="fee-table" style="border-top:none;">
        <thead>
            <tr style="background:#f5f5f5;">
                <td style="font-weight:bold;font-size:8px;width:30%;"></td>
                <td style="font-weight:bold;font-size:8px;text-align:center;">Amount Due</td>
                <td style="font-weight:bold;font-size:8px;text-align:center;">O.R. Number</td>
                <td style="font-weight:bold;font-size:8px;text-align:center;">Date Paid</td>
                <td style="font-weight:bold;font-size:8px;text-align:center;">Processed By</td>
            </tr>
        </thead>
        <tbody>
            <?php
            $fee_rows = [
                'line_grade' => 'LINE AND GRADE (GEODETIC)',
                'fencing'    => 'FENCING',
                'electrical' => 'ELECTRICAL (If any)',
                'fee_others' => 'OTHERS (Specify)',
                'total'      => 'TOTAL',
            ];
            foreach ($fee_rows as $key => $label):
            ?>
            <tr>
                <td style="font-size:9px;font-weight:<?= $key==='total' ? 'bold' : 'normal' ?>;">
                    <?php if ($key === 'fee_others'): ?>
                        <?= $label ?> <input type="text" class="fee-input" name="fee_others_spec" style="width:100px;" value="<?= htmlspecialchars($data['fee_others_spec'] ?? '') ?>">
                    <?php else: ?>
                        <?= $label ?>
                    <?php endif; ?>
                 </td>
                <td><input type="text" class="fee-input" name="fee_amt_<?= $key ?>" value="<?= htmlspecialchars($data['fee_amt_'.$key] ?? '') ?>"></td>
                <td><input type="text" class="fee-input" name="fee_or_<?= $key ?>" value="<?= htmlspecialchars($data['fee_or_'.$key] ?? '') ?>"></td>
                <td><input type="text" class="fee-input" name="fee_date_<?= $key ?>" value="<?= htmlspecialchars($data['fee_date_'.$key] ?? '') ?>"></td>
                <td><input type="text" class="fee-input" name="fee_by_<?= $key ?>" value="<?= htmlspecialchars($data['fee_by_'.$key] ?? '') ?>"></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- BUTTON ROW – unified style -->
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
