<?php
session_start();
include __DIR__ . '\\db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
if (strtolower(trim($_SESSION['role'])) !== 'admin') {
    header("Location: user_home.php");
    exit();
}

$application_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$data = [];

if ($application_id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = $_POST;
    
    $fields = [];
    $params = [];
    
    $allFields = [
        'last_name', 'first_name', 'mi', 'tin', 'form_ownership', 'use_occupancy',
        'addr_street', 'addr_brgy', 'addr_city', 'zip', 'tel',
        'lot_no', 'blk_no', 'tct_no', 'tax_dec', 'loc_street', 'loc_brgy', 'loc_city',
        'scope', 'renovation_spec', 'raising_spec', 'conversion_spec', 'demolition_spec', 'repair_spec', 'accessory_spec', 'moving_spec', 'others_spec',
        'fixtures_left', 'fixtures_right', 'fix_total_left', 'fix_total_right', 'systems',
        'prepared_by',
        'box3_date', 'box3_addr', 'box3_prc', 'box3_prc_val', 'box3_ptr', 'box3_ptr_date', 'box3_issued', 'box3_tin',
        'box4_date', 'box4_addr', 'box4_prc', 'box4_prc_val', 'box4_ptr', 'box4_ptr_date', 'box4_issued', 'box4_tin',
        'box5_date', 'box5_addr', 'box5_ctc', 'box5_ctc_date', 'box5_ctc_place',
        'box6_date', 'box6_addr', 'box6_ctc', 'box6_ctc_date', 'box6_ctc_place'
    ];
    
    foreach ($allFields as $field) {
        if (isset($formData[$field])) {
            $fields[] = $field;
            $value = $formData[$field];
            if (is_array($value)) {
                $value = implode(',', $value);
            }
            $params[] = $value;
        }
    }
    
    if (!empty($fields)) {
        $conn->query("DELETE FROM plumbing_permit_front_data WHERE application_id = $application_id");
        $sql = "INSERT INTO plumbing_permit_front_data (application_id, " . implode(', ', $fields) . ") VALUES ($application_id, " . implode(', ', array_fill(0, count($fields), '?')) . ")";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(str_repeat('s', count($params)), ...$params);
        $stmt->execute();
    }
    
    header("Location: admin_uploaded_forms.php?id=" . $application_id);
    exit();
}

if ($application_id > 0) {
    $result = $conn->query("SELECT * FROM plumbing_permit_front_data WHERE application_id = $application_id");
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        foreach ($row as $key => $value) {
            if ($key !== 'id' && $key !== 'application_id' && $key !== 'created_at' && $key !== 'updated_at') {
                $data[$key] = $value;
            }
        }
        if (isset($data['scope']) && is_string($data['scope'])) {
            $data['scope'] = explode(',', $data['scope']);
        }
        if (isset($data['systems']) && is_string($data['systems'])) {
            $data['systems'] = explode(',', $data['systems']);
        }
        if (isset($data['fixtures_left']) && is_string($data['fixtures_left'])) {
            $data['fixtures_left'] = json_decode($data['fixtures_left'], true) ?: [];
        }
        if (isset($data['fixtures_right']) && is_string($data['fixtures_right'])) {
            $data['fixtures_right'] = json_decode($data['fixtures_right'], true) ?: [];
        }
    }
}

$scope_arr = isset($data['scope']) && is_array($data['scope']) ? $data['scope'] : [];
$systems_arr = isset($data['systems']) && is_array($data['systems']) ? $data['systems'] : [];
$fix_new_l_arr = isset($data['fix_new_l']) && is_array($data['fix_new_l']) ? $data['fix_new_l'] : [];
$fix_ex_l_arr = isset($data['fix_ex_l']) && is_array($data['fix_ex_l']) ? $data['fix_ex_l'] : [];
$fix_new_r_arr = isset($data['fix_new_r']) && is_array($data['fix_new_r']) ? $data['fix_new_r'] : [];
$fix_ex_r_arr = isset($data['fix_ex_r']) && is_array($data['fix_ex_r']) ? $data['fix_ex_r'] : [];

$fixtures_left = [
    'water_closet'   => 'WATER CLOSET',
    'floor_drain'    => 'FLOOR DRAIN',
    'lavatory'       => 'LAVATORY',
    'kitchen_sink'   => 'KITCHEN SINK',
    'faucet'         => 'FAUCET',
    'shower_head'    => 'SHOWER HEAD',
    'water_meter'    => 'WATER METER',
    'grease_trap'    => 'GREASE TRAP',
    'bath_tub'       => 'BATH TUB',
    'slop_sink'      => 'SLOP SINK',
    'urinal'         => 'URINAL',
    'aircon'         => 'AIR CONDITIONING UNIT',
    'water_tank'     => 'WATER TANK/RESERVOIR',
];
$fixtures_right = [
    'bidette'        => 'BIDETTE',
    'laundry'        => 'LAUNDRY TRAYS',
    'dental'         => 'DENTAL CUSPIDOR',
    'drinking'       => 'DRINKING FOUNTAIN',
    'bar_sink'       => 'BAR SINK',
    'soda_sink'      => 'SODA FOUNTAIN SINK',
    'lab_sink'       => 'LABORATORY SINK',
    'sterilizer'     => 'STERILIZER',
    'fix_others1'    => 'OTHERS (Specify)',
    'fix_others2'    => '',
    'fix_others3'    => '',
    'fix_others4'    => '',
];

if (!isset($data)) {
    $data = [];
    if ($application_id > 0) {
        $result = $conn->query("SELECT * FROM plumbing_permit_front_data WHERE application_id = $application_id");
        if ($result && $result->num_rows > 0) {
            $data = $result->fetch_assoc();
            if ($data['scope']) $data['scope'] = json_decode($data['scope'], true);
            if ($data['systems']) $data['systems'] = json_decode($data['systems'], true);
            if ($data['fixtures_left']) {
                $fix_left = json_decode($data['fixtures_left'], true);
                if ($fix_left && isset($fix_left['qty'])) {
                    foreach ($fix_left['qty'] as $k => $v) {
                        $data['fix_qty_l_' . $k] = $v;
                    }
                }
                if ($fix_left && isset($fix_left['new'])) $data['fix_new_l'] = $fix_left['new'];
                if ($fix_left && isset($fix_left['existing'])) $data['fix_ex_l'] = $fix_left['existing'];
            }
            if ($data['fixtures_right']) {
                $fix_right = json_decode($data['fixtures_right'], true);
                if ($fix_right && isset($fix_right['qty'])) {
                    foreach ($fix_right['qty'] as $k => $v) {
                        $data['fix_qty_r_' . $k] = $v;
                    }
                }
                if ($fix_right && isset($fix_right['new'])) $data['fix_new_r'] = $fix_right['new'];
                if ($fix_right && isset($fix_right['existing'])) $data['fix_ex_r'] = $fix_right['existing'];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NBC Form No. A-06 - Plumbing Permit</title>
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
        .form-number { font-size: 9px; font-weight: bold; margin-bottom: 4px; }

        /* Header */
        .header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px; }
        .header-center { text-align: center; flex: 1; }
        .header-center p { font-size: 10px; }
        .header-center h2 { font-size: 13px; font-weight: bold; }
        .header-center h1 { font-size: 20px; font-weight: bold; }

        /* Permit numbers */
        .permit-numbers { display: grid; grid-template-columns: 1fr 1fr 1fr; border: 1px solid #000; margin-bottom: 6px; }
        .permit-cell { padding: 3px 5px; border-right: 1px solid #000; }
        .permit-cell:last-child { border-right: none; }
        .permit-cell label { display: block; font-size: 8px; font-weight: bold; margin-bottom: 3px; }
        .permit-boxes { display: flex; gap: 2px; }
        .permit-boxes span { display: inline-block; width: 18px; height: 18px; border: 1px solid #000; font-size: 11px; text-align: center; line-height: 18px; }

        /* Section */
        .section-header { border: 1px solid #000; border-bottom: none; padding: 3px 6px; font-size: 9px; font-weight: bold; }
        .section-body { border: 1px solid #000; border-top: none; }

        table { width: 100%; border-collapse: collapse; }
        td { border: 1px solid #000; padding: 3px 5px; vertical-align: top; font-size: 9px; }

        input[type="text"] {
            width: 100%; border: none; border-bottom: 1px solid #000;
            outline: none; font-size: 9px; background: transparent; padding: 1px 2px;
            font-family: Arial, sans-serif;
        }
        input[type="checkbox"] { margin-right: 3px; transform: scale(0.9); }

        .scope-grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 2px 10px; padding: 4px 6px; }
        .scope-item { display: flex; align-items: center; font-size: 9px; }
        .scope-item input[type="text"] { flex: 1; margin-left: 4px; }

        /* Fixtures table */
        .fix-table { width: 100%; border-collapse: collapse; }
        .fix-table td { border: 1px solid #000; padding: 2px 4px; font-size: 8px; vertical-align: middle; }
        .fix-input { border: none !important; outline: none; width: 100%; font-size: 8px; background: transparent; font-family: Arial, sans-serif; text-align: center; }

        /* Systems row */
        .systems-row { display: flex; align-items: center; gap: 16px; padding: 4px 6px; font-size: 9px; border-top: 1px solid #000; }

        /* Boxes */
        .box34 { display: grid; grid-template-columns: 1fr 1fr; border: 1px solid #000; border-top: none; }
        .box3, .box4 { padding: 6px; min-height: 110px; }
        .box4 { border-left: 1px solid #000; }
        .box-header { font-weight: bold; font-size: 9px; border-bottom: 1px solid #000; padding-bottom: 2px; margin-bottom: 6px; }

        .sig-area { margin-top: 30px; border-top: 1px solid #000; padding-top: 2px; text-align: center; font-size: 8px; }
        .cred-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 3px; margin-top: 6px; font-size: 8px; }
        .cred-row { display: flex; gap: 4px; align-items: center; }
        .cred-row label { font-weight: bold; white-space: nowrap; }

        .box56 { display: grid; grid-template-columns: 1fr 1fr; border: 1px solid #000; border-top: none; }
        .box5, .box6 { padding: 6px; min-height: 90px; }
        .box6 { border-left: 1px solid #000; }

        /* BUTTON ROW – same as unified_building_permit_application.php */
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

    <!-- Header -->
    <div class="header">
        <div>
            <div style="width:65px;height:65px;border:2px solid #555;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:7px;text-align:center;color:#555;">
                MUNICIPALITY<br>OF PONTEVEDRA<br>OFFICIAL SEAL
            </div>
        </div>
        <div class="header-center">
            <p>Republic of the Philippines</p>
            <p>Municipality of Pontevedra</p>
            <p>Province of Negros Occidental</p>
            <h2>OFFICE OF THE BUILDING OFFICIAL</h2>
            <h1>PLUMBING PERMIT</h1>
        </div>
        <div>
            <div style="width:65px;height:65px;border:2px solid #1a6fc4;border-radius:4px;display:flex;align-items:center;justify-content:center;font-size:7px;text-align:center;color:#1a6fc4;font-weight:bold;">
                BAGONG<br>PILIPINAS
            </div>
        </div>
    </div>

    <form method="POST" action="">

    <!-- Permit Numbers -->
    <div class="permit-numbers">
        <div class="permit-cell">
            <label>APPLICATION NO.</label>
            <div class="permit-boxes">
                <?php for($i=0;$i<9;$i++): ?><span></span><?php endfor; ?>
            </div>
        </div>
        <div class="permit-cell">
            <label>PP NO</label>
            <div class="permit-boxes">
                <?php for($i=0;$i<9;$i++): ?><span></span><?php endfor; ?>
            </div>
        </div>
        <div class="permit-cell">
            <label>BUILDING PERMIT NO.</label>
            <div class="permit-boxes">
                <?php for($i=0;$i<9;$i++): ?><span></span><?php endfor; ?>
            </div>
        </div>
    </div>

    <!-- BOX 1 -->
    <div class="section-header">BOX 1 (TO BE ACCOMPLISHED IN PRINT BY THE OWNER/APPLICANT)</div>
    <div class="section-body">
        <table>
            <tr>
                <td style="width:110px;" class="label-cell"><strong>OWNER/APPLICANT</strong></td>
                <td>
                    <span style="font-size:8px;font-weight:bold;">LAST NAME</span><br>
                    <input type="text" name="last_name" value="<?= htmlspecialchars($data['last_name'] ?? '') ?>">
                </td>
                <td>
                    <span style="font-size:8px;font-weight:bold;">FIRST NAME</span><br>
                    <input type="text" name="first_name" value="<?= htmlspecialchars($data['first_name'] ?? '') ?>">
                </td>
                <td style="width:36px;">
                    <span style="font-size:8px;font-weight:bold;">M.I.</span><br>
                    <input type="text" name="mi" value="<?= htmlspecialchars($data['mi'] ?? '') ?>">
                </td>
                <td style="width:100px;">
                    <span style="font-size:8px;font-weight:bold;">TIN</span><br>
                    <input type="text" name="tin" value="<?= htmlspecialchars($data['tin'] ?? '') ?>">
                </td>
            </tr>
            <tr>
                <td><strong style="font-size:8px;">FOR CONSTRUCTION OWNED<br>BY AN ENTERPRISE</strong></td>
                <td colspan="2">
                    <span style="font-size:8px;font-weight:bold;">FORM OF OWNERSHIP</span><br>
                    <input type="text" name="form_ownership" value="<?= htmlspecialchars($data['form_ownership'] ?? '') ?>">
                </td>
                <td colspan="2">
                    <span style="font-size:8px;font-weight:bold;">USE OR CHARACTER OF OCCUPANCY</span><br>
                    <input type="text" name="use_occupancy" value="<?= htmlspecialchars($data['use_occupancy'] ?? '') ?>">
                </td>
            </tr>
            <tr>
                <td colspan="5" style="padding:4px 6px;">
                    <div style="display:grid;grid-template-columns:50px 1fr 1fr 1fr 70px 110px;gap:4px;align-items:end;">
                        <span style="font-size:8px;font-weight:bold;">ADDRESS: NO., STREET,</span>
                        <input type="text" name="addr_street" value="<?= htmlspecialchars($data['addr_street'] ?? '') ?>">
                        <span style="font-size:8px;font-weight:bold;white-space:nowrap;">BARANGAY,</span>
                        <input type="text" name="addr_brgy" value="<?= htmlspecialchars($data['addr_brgy'] ?? '') ?>">
                        <span style="font-size:8px;font-weight:bold;">CITY/MUNICIPALITY</span>
                        <input type="text" name="addr_city" value="<?= htmlspecialchars($data['addr_city'] ?? '') ?>">
                    </div>
                    <div style="display:grid;grid-template-columns:60px 1fr 80px 1fr;gap:4px;align-items:end;margin-top:4px;">
                        <span style="font-size:8px;font-weight:bold;">ZIP CODE</span>
                        <input type="text" name="zip" value="<?= htmlspecialchars($data['zip'] ?? '') ?>">
                        <span style="font-size:8px;font-weight:bold;">TELEPHONE NO</span>
                        <input type="text" name="tel" value="<?= htmlspecialchars($data['tel'] ?? '') ?>">
                    </div>
                </td>
            </tr>
            <tr>
                <td colspan="5" style="padding:4px 6px;">
                    <div style="display:grid;grid-template-columns:auto 1fr auto 1fr auto 1fr auto 1fr;gap:4px;align-items:end;">
                        <span style="font-size:8px;font-weight:bold;">LOCATION OF CONSTRUCTION: LOT NO.</span>
                        <input type="text" name="lot_no" value="<?= htmlspecialchars($data['lot_no'] ?? '') ?>">
                        <span style="font-size:8px;font-weight:bold;">BLK NO.</span>
                        <input type="text" name="blk_no" value="<?= htmlspecialchars($data['blk_no'] ?? '') ?>">
                        <span style="font-size:8px;font-weight:bold;">TCT NO.</span>
                        <input type="text" name="tct_no" value="<?= htmlspecialchars($data['tct_no'] ?? '') ?>">
                        <span style="font-size:8px;font-weight:bold;">TAX DEC. NO.</span>
                        <input type="text" name="tax_dec" value="<?= htmlspecialchars($data['tax_dec'] ?? '') ?>">
                    </div>
                    <div style="display:grid;grid-template-columns:auto 1fr auto 1fr auto 1fr;gap:4px;align-items:end;margin-top:4px;">
                        <span style="font-size:8px;font-weight:bold;">STREET</span>
                        <input type="text" name="loc_street" value="<?= htmlspecialchars($data['loc_street'] ?? '') ?>">
                        <span style="font-size:8px;font-weight:bold;">BARANGAY</span>
                        <input type="text" name="loc_brgy" value="<?= htmlspecialchars($data['loc_brgy'] ?? '') ?>">
                        <span style="font-size:8px;font-weight:bold;">CITY/MUNICIPALITY OF</span>
                        <input type="text" name="loc_city" value="<?= htmlspecialchars($data['loc_city'] ?? '') ?>">
                    </div>
                </td>
            </tr>
            <!-- Scope of Work -->
            <tr>
                <td colspan="5" style="padding:0;">
                    <div style="padding:3px 6px;font-weight:bold;font-size:9px;">SCOPE OF WORK</div>
                    <div class="scope-grid">
                        <label class="scope-item"><input type="checkbox" name="scope[]" value="new_construction" <?= in_array('new_construction',$data['scope']??[]) ? 'checked':'' ?>> NEW CONSTRUCTION</label>
                        <label class="scope-item"><input type="checkbox" name="scope[]" value="renovation" <?= in_array('renovation',$data['scope']??[]) ? 'checked':'' ?>> RENOVATION <input type="text" name="renovation_spec" value="<?= htmlspecialchars($data['renovation_spec'] ?? '') ?>"></label>
                        <label class="scope-item"><input type="checkbox" name="scope[]" value="raising" <?= in_array('raising',$data['scope']??[]) ? 'checked':'' ?>> RAISING <input type="text" name="raising_spec" value="<?= htmlspecialchars($data['raising_spec'] ?? '') ?>"></label>
                        <label class="scope-item"><input type="checkbox" name="scope[]" value="erection" <?= in_array('erection',$data['scope']??[]) ? 'checked':'' ?>> ERECTION</label>
                        <label class="scope-item"><input type="checkbox" name="scope[]" value="conversion" <?= in_array('conversion',$data['scope']??[]) ? 'checked':'' ?>> CONVERSION <input type="text" name="conversion_spec" value="<?= htmlspecialchars($data['conversion_spec'] ?? '') ?>"></label>
                        <label class="scope-item"><input type="checkbox" name="scope[]" value="demolition" <?= in_array('demolition',$data['scope']??[]) ? 'checked':'' ?>> DEMOLITION <input type="text" name="demolition_spec" value="<?= htmlspecialchars($data['demolition_spec'] ?? '') ?>"></label>
                        <label class="scope-item"><input type="checkbox" name="scope[]" value="addition" <?= in_array('addition',$data['scope']??[]) ? 'checked':'' ?>> ADDITION</label>
                        <label class="scope-item"><input type="checkbox" name="scope[]" value="repair" <?= in_array('repair',$data['scope']??[]) ? 'checked':'' ?>> REPAIR <input type="text" name="repair_spec" value="<?= htmlspecialchars($data['repair_spec'] ?? '') ?>"></label>
                        <label class="scope-item"><input type="checkbox" name="scope[]" value="accessory" <?= in_array('accessory',$data['scope']??[]) ? 'checked':'' ?>> ACCESSORY BUILDING/STRUCTURE <input type="text" name="accessory_spec" value="<?= htmlspecialchars($data['accessory_spec'] ?? '') ?>"></label>
                        <label class="scope-item"><input type="checkbox" name="scope[]" value="alteration" <?= in_array('alteration',$data['scope']??[]) ? 'checked':'' ?>> ALTERATION</label>
                        <label class="scope-item"><input type="checkbox" name="scope[]" value="moving" <?= in_array('moving',$data['scope']??[]) ? 'checked':'' ?>> MOVING <input type="text" name="moving_spec" value="<?= htmlspecialchars($data['moving_spec'] ?? '') ?>"></label>
                        <label class="scope-item"><input type="checkbox" name="scope[]" value="others" <?= in_array('others',$data['scope']??[]) ? 'checked':'' ?>> OTHERS (Specify) <input type="text" name="others_spec" value="<?= htmlspecialchars($data['others_spec'] ?? '') ?>"></label>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <!-- BOX 2 -->
    <div class="section-header">BOX 2 (TO BE ACCOMPLISHED BY THE DESIGN PROFESSIONAL)</div>
    <div class="section-body" style="padding:6px;">
        <div style="font-weight:bold;font-size:9px;margin-bottom:4px;">FIXTURES TO BE INSTALLED</div>
        <table class="fix-table">
            <thead>
                <tr style="background:#f5f5f5;">
                    <td style="font-weight:bold;font-size:8px;width:55px;text-align:center;">QTY.</td>
                    <td style="font-weight:bold;font-size:8px;width:60px;text-align:center;">NEW<br>FIXTURES</td>
                    <td style="font-weight:bold;font-size:8px;width:60px;text-align:center;">EXISTING<br>FIXTURES</td>
                    <td style="font-weight:bold;font-size:8px;">KIND OF FIXTURES</td>
                    <td style="font-weight:bold;font-size:8px;width:55px;text-align:center;">QTY.</td>
                    <td style="font-weight:bold;font-size:8px;width:60px;text-align:center;">NEW<br>FIXTURES</td>
                    <td style="font-weight:bold;font-size:8px;width:60px;text-align:center;">EXISTING<br>FIXTURES</td>
                    <td style="font-weight:bold;font-size:8px;">KIND OF FIXTURES</td>
                </tr>
            </thead>
            <tbody>
                <?php
                $left_keys  = array_keys($fixtures_left);
                $right_keys = array_keys($fixtures_right);
                $rows = max(count($left_keys), count($right_keys));
                for ($i = 0; $i < $rows; $i++):
                    $lk = $left_keys[$i]  ?? null;
                    $rk = $right_keys[$i] ?? null;
                    $ll = $lk ? $fixtures_left[$lk]  : '';
                    $rl = $rk ? $fixtures_right[$rk] : '';
                ?>
                <tr>
                    <td><input type="text" class="fix-input" name="fix_qty_l_<?= $lk ?>" value="<?= htmlspecialchars($data['fix_qty_l_'.$lk] ?? '') ?>"></td>
                    <td><input type="checkbox" name="fix_new_l[]" value="<?= $lk ?>" <?= in_array($lk, $data['fix_new_l'] ?? []) ? 'checked' : '' ?>></td>
                    <td><input type="checkbox" name="fix_ex_l[]" value="<?= $lk ?>" <?= in_array($lk, $data['fix_ex_l'] ?? []) ? 'checked' : '' ?>></td>
                    <td style="font-size:8px;">
                        <?php if (str_starts_with($lk ?? '', 'fix_others')): ?>
                            <input type="text" class="fix-input" name="fix_label_<?= $lk ?>" value="<?= htmlspecialchars($data['fix_label_'.$lk] ?? '') ?>">
                        <?php else: ?>
                            <?= htmlspecialchars($ll) ?>
                        <?php endif; ?>
                    </td>
                    <td><input type="text" class="fix-input" name="fix_qty_r_<?= $rk ?>" value="<?= htmlspecialchars($data['fix_qty_r_'.$rk] ?? '') ?>"></td>
                    <td><input type="checkbox" name="fix_new_r[]" value="<?= $rk ?>" <?= in_array($rk, $data['fix_new_r'] ?? []) ? 'checked' : '' ?>></td>
                    <td><input type="checkbox" name="fix_ex_r[]" value="<?= $rk ?>" <?= in_array($rk, $data['fix_ex_r'] ?? []) ? 'checked' : '' ?>></td>
                    <td style="font-size:8px;">
                        <?php if (str_starts_with($rk ?? '', 'fix_others')): ?>
                            <input type="text" class="fix-input" name="fix_label_<?= $rk ?>" value="<?= htmlspecialchars($data['fix_label_'.$rk] ?? '') ?>">
                        <?php else: ?>
                            <?= htmlspecialchars($rl) ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endfor; ?>
                <!-- Totals row -->
                <tr style="background:#f5f5f5;">
                    <td colspan="3" style="font-weight:bold;font-size:8px;text-align:right;">TOTAL</td>
                    <td><input type="text" class="fix-input" name="fix_total_left" value="<?= htmlspecialchars($data['fix_total_left'] ?? '') ?>"></td>
                    <td colspan="3" style="font-weight:bold;font-size:8px;text-align:right;">TOTAL</td>
                    <td><input type="text" class="fix-input" name="fix_total_right" value="<?= htmlspecialchars($data['fix_total_right'] ?? '') ?>"></td>
                </tr>
            </tbody>
        </table>

        <!-- Systems row -->
        <div class="systems-row">
            <label><input type="checkbox" name="systems[]" value="water" <?= in_array('water',$data['systems']??[]) ? 'checked':'' ?>> WATER DISTRIBUTION SYSTEM</label>
            <label><input type="checkbox" name="systems[]" value="sewage" <?= in_array('sewage',$data['systems']??[]) ? 'checked':'' ?>> SEWAGE SYSTEM</label>
            <label><input type="checkbox" name="systems[]" value="septic" <?= in_array('septic',$data['systems']??[]) ? 'checked':'' ?>> SEPTIC TANK</label>
            <label><input type="checkbox" name="systems[]" value="storm" <?= in_array('storm',$data['systems']??[]) ? 'checked':'' ?>> STORM DRAINAGE SYSTEM</label>
        </div>
        <div style="padding:4px 6px;font-size:9px;border-top:1px solid #000;display:flex;align-items:center;gap:6px;">
            <strong>PREPARED BY:</strong>
            <input type="text" name="prepared_by" style="flex:1;" value="<?= htmlspecialchars($data['prepared_by'] ?? '') ?>">
        </div>
    </div>

    <!-- BOX 3 & 4 -->
    <div style="display:grid;grid-template-columns:1fr 1fr;border:1px solid #000;border-top:none;">
        <!-- BOX 3 -->
        <div style="padding:6px;min-height:120px;border-right:1px solid #000;">
            <div style="font-weight:bold;font-size:9px;border-bottom:1px solid #000;padding-bottom:2px;margin-bottom:4px;">BOX 3</div>
            <div style="font-size:8px;font-weight:bold;margin-bottom:20px;">DESIGN PROFESSIONAL, PLANS AND SPECIFICATIONS</div>
            <div style="margin-top:30px;">
                <div style="border-top:1px solid #000;padding-top:2px;text-align:center;font-size:8px;">
                    <strong>MASTER PLUMBER</strong><br>
                    <em>(Signed and Sealed Over Printed Name)</em>
                </div>
                <div style="display:flex;justify-content:flex-end;font-size:8px;margin-top:4px;">
                    Date: <input type="text" name="box3_date" style="width:80px;" value="<?= htmlspecialchars($data['box3_date'] ?? '') ?>">
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:4px;margin-top:6px;font-size:8px;">
                    <div style="grid-column:1/-1;">Address <input type="text" name="box3_addr" value="<?= htmlspecialchars($data['box3_addr'] ?? '') ?>"></div>
                    <div>PRC. No <input type="text" name="box3_prc" value="<?= htmlspecialchars($data['box3_prc'] ?? '') ?>"></div>
                    <div>Validity <input type="text" name="box3_prc_val" value="<?= htmlspecialchars($data['box3_prc_val'] ?? '') ?>"></div>
                    <div>PTR. No <input type="text" name="box3_ptr" value="<?= htmlspecialchars($data['box3_ptr'] ?? '') ?>"></div>
                    <div>Date Issued <input type="text" name="box3_ptr_date" value="<?= htmlspecialchars($data['box3_ptr_date'] ?? '') ?>"></div>
                    <div>Issued at <input type="text" name="box3_issued" value="<?= htmlspecialchars($data['box3_issued'] ?? '') ?>"></div>
                    <div>TIN <input type="text" name="box3_tin" value="<?= htmlspecialchars($data['box3_tin'] ?? '') ?>"></div>
                </div>
            </div>
        </div>
        <!-- BOX 4 -->
        <div style="padding:6px;min-height:120px;">
            <div style="font-weight:bold;font-size:9px;border-bottom:1px solid #000;padding-bottom:2px;margin-bottom:4px;">BOX 4</div>
            <div style="font-size:8px;font-weight:bold;margin-bottom:20px;">SUPERVISOR / IN-CHARGE OF PLUMBING WORKS</div>
            <div style="margin-top:30px;">
                <div style="border-top:1px solid #000;padding-top:2px;text-align:center;font-size:8px;">
                    <strong>MASTER PLUMBER</strong><br>
                    <em>(Signed and Sealed Over Printed Name)</em>
                </div>
                <div style="display:flex;justify-content:flex-end;font-size:8px;margin-top:4px;">
                    Date: <input type="text" name="box4_date" style="width:80px;" value="<?= htmlspecialchars($data['box4_date'] ?? '') ?>">
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:4px;margin-top:6px;font-size:8px;">
                    <div style="grid-column:1/-1;">Address <input type="text" name="box4_addr" value="<?= htmlspecialchars($data['box4_addr'] ?? '') ?>"></div>
                    <div>PRC. No <input type="text" name="box4_prc" value="<?= htmlspecialchars($data['box4_prc'] ?? '') ?>"></div>
                    <div>Validity <input type="text" name="box4_prc_val" value="<?= htmlspecialchars($data['box4_prc_val'] ?? '') ?>"></div>
                    <div>PTR. No <input type="text" name="box4_ptr" value="<?= htmlspecialchars($data['box4_ptr'] ?? '') ?>"></div>
                    <div>Date Issued <input type="text" name="box4_ptr_date" value="<?= htmlspecialchars($data['box4_ptr_date'] ?? '') ?>"></div>
                    <div>Issued at <input type="text" name="box4_issued" value="<?= htmlspecialchars($data['box4_issued'] ?? '') ?>"></div>
                    <div>TIN <input type="text" name="box4_tin" value="<?= htmlspecialchars($data['box4_tin'] ?? '') ?>"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- BOX 5 & 6 -->
    <div style="display:grid;grid-template-columns:1fr 1fr;border:1px solid #000;border-top:none;">
        <!-- BOX 5 -->
        <div style="padding:6px;min-height:100px;border-right:1px solid #000;">
            <div style="font-weight:bold;font-size:9px;border-bottom:1px solid #000;padding-bottom:2px;margin-bottom:4px;">BOX 5</div>
            <div style="font-size:8px;font-weight:bold;margin-bottom:2px;">BUILDING OWNER</div>
            <div style="margin-top:36px;">
                <div style="border-top:1px solid #000;padding-top:2px;text-align:center;font-size:8px;">
                    <em>(Signature Over Printed Name)</em>
                </div>
                <div style="display:flex;font-size:8px;margin-top:4px;">
                    Date: <input type="text" name="box5_date" style="width:80px;" value="<?= htmlspecialchars($data['box5_date'] ?? '') ?>">
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:4px;margin-top:6px;font-size:8px;">
                    <div style="grid-column:1/-1;">Address <input type="text" name="box5_addr" value="<?= htmlspecialchars($data['box5_addr'] ?? '') ?>"></div>
                    <div>C.T.C. No. <input type="text" name="box5_ctc" value="<?= htmlspecialchars($data['box5_ctc'] ?? '') ?>"></div>
                    <div>Date Issued <input type="text" name="box5_ctc_date" value="<?= htmlspecialchars($data['box5_ctc_date'] ?? '') ?>"></div>
                    <div>Place Issued <input type="text" name="box5_ctc_place" value="<?= htmlspecialchars($data['box5_ctc_place'] ?? '') ?>"></div>
                </div>
            </div>
        </div>
        <!-- BOX 6 -->
        <div style="padding:6px;min-height:100px;">
            <div style="font-weight:bold;font-size:9px;border-bottom:1px solid #000;padding-bottom:2px;margin-bottom:4px;">BOX 6</div>
            <div style="font-size:8px;font-weight:bold;margin-bottom:2px;">WITH MY CONSENT: LOT OWNER</div>
            <div style="margin-top:36px;">
                <div style="border-top:1px solid #000;padding-top:2px;text-align:center;font-size:8px;">
                    <em>(Signature Over Printed Name)</em>
                </div>
                <div style="display:flex;font-size:8px;margin-top:4px;">
                    Date: <input type="text" name="box6_date" style="width:80px;" value="<?= htmlspecialchars($data['box6_date'] ?? '') ?>">
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:4px;margin-top:6px;font-size:8px;">
                    <div style="grid-column:1/-1;">Address <input type="text" name="box6_addr" value="<?= htmlspecialchars($data['box6_addr'] ?? '') ?>"></div>
                    <div>C.T.C. No. <input type="text" name="box6_ctc" value="<?= htmlspecialchars($data['box6_ctc'] ?? '') ?>"></div>
                    <div>Date Issued <input type="text" name="box6_ctc_date" value="<?= htmlspecialchars($data['box6_ctc_date'] ?? '') ?>"></div>
                    <div>Place Issued <input type="text" name="box6_ctc_place" value="<?= htmlspecialchars($data['box6_ctc_place'] ?? '') ?>"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- BUTTON ROW – exactly as in unified_building_permit_application.php -->
    <div class="btn-row">
        <a href="admin_uploaded_forms.php?id=<?= $application_id ?>" class="btn-back">← Back to Forms</a>
        <button type="submit" class="btn-submit">Save Data</button>
    </div>

    </form>

</div>
</body>
</html>
