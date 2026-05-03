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

if ($application_id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = $_POST;
    
    $fields = [];
    $params = [];
    
    $allFields = [
        'last_name', 'first_name', 'mi', 'tin', 'form_ownership',
        'addr_street', 'addr_brgy', 'addr_city', 'zip', 'tel',
        'lot_no', 'blk_no', 'tct_no', 'tax_dec', 'loc_street', 'loc_brgy', 'loc_city',
        'scope', 'repair_spec', 'others_spec', 'demolition_spec',
        'box2_date', 'box2_addr', 'box2_prc', 'box2_prc_val', 'box2_ptr', 'box2_ptr_date', 'box2_issued', 'box2_tin',
        'box3_date', 'box3_addr', 'box3_prc', 'box3_prc_val', 'box3_ptr', 'box3_ptr_date', 'box3_issued', 'box3_tin',
        'box4_app_date', 'box4_app_addr', 'box4_app_ctc', 'box4_app_ctc_date', 'box4_app_ctc_place',
        'box4_lot_date', 'box4_lot_addr', 'box4_lot_ctc', 'box4_lot_ctc_date', 'box4_lot_ctc_place',
        'not_city', 'not_before_city', 'not_date',
        'not_app_ctc', 'not_app_ctc_date', 'not_app_ctc_place',
        'not_eng_ctc', 'not_eng_ctc_date', 'not_eng_ctc_place',
        'doc_no', 'page_no', 'book_no', 'series_no', 'notary_until'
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
        $conn->query("DELETE FROM fencing_permit_front_data WHERE application_id = $application_id");
        $sql = "INSERT INTO fencing_permit_front_data (application_id, " . implode(', ', $fields) . ") VALUES ($application_id, " . implode(', ', array_fill(0, count($fields), '?')) . ")";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(str_repeat('s', count($params)), ...$params);
        $stmt->execute();
    }
    
    header("Location: admin_uploaded_forms.php?id=" . $application_id . "&saved=1");
    exit();
}

if ($application_id > 0) {
    $result = $conn->query("SELECT * FROM fencing_permit_front_data WHERE application_id = $application_id");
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
    }
}

$submitted = isset($_GET['saved']) && $_GET['saved'] == 1;
$scope_arr = isset($data['scope']) && is_array($data['scope']) ? $data['scope'] : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NBC Form No. B-03 - Fencing Permit</title>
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

        /* Sections */
        .section-header { border: 1px solid #000; border-bottom: none; padding: 3px 6px; font-size: 9px; font-weight: bold; }
        .section-body { border: 1px solid #000; border-top: none; }

        table { width: 100%; border-collapse: collapse; }
        td { border: 1px solid #000; padding: 3px 5px; vertical-align: top; font-size: 9px; }

        input[type="text"] {
            width: 100%; border: none; border-bottom: 1px solid #000;
            outline: none; font-size: 9px; background: transparent;
            padding: 1px 2px; font-family: Arial, sans-serif;
        }
        input[type="checkbox"] { margin-right: 3px; transform: scale(0.9); }

        .lbl { font-size: 8px; font-weight: bold; }

        .scope-grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 2px 10px; padding: 4px 6px; }
        .scope-item { display: flex; align-items: center; font-size: 9px; }
        .scope-item input[type="text"] { flex: 1; margin-left: 4px; }

        /* Box 5 Notarial */
        .notarial { border: 1px solid #000; border-top: none; padding: 10px 12px; font-size: 9px; line-height: 1.7; }
        .notarial table { border: none; }
        .notarial td { border: none; border-bottom: 1px solid #000; padding: 2px 6px; font-size: 9px; }
        .notarial .doc-grid { display: grid; grid-template-columns: auto 1fr; gap: 3px 10px; margin-top: 8px; font-size: 9px; }
        .notarial .doc-grid label { font-weight: bold; white-space: nowrap; }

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
            <h1>FENCING PERMIT</h1>
        </div>
        <div>
            <div style="width:65px;height:65px;border:2px solid #1a6fc4;border-radius:4px;display:flex;align-items:center;justify-content:center;font-size:7px;text-align:center;color:#1a6fc4;font-weight:bold;">
                BAGONG<br>PILIPINAS
            </div>
        </div>
    </div>

    <form method="POST" action="?id=<?= $application_id ?>">

    <!-- Permit Numbers -->
    <div class="permit-numbers">
        <div class="permit-cell">
            <label>APPLICATION NO.</label>
            <div class="permit-boxes"><?php for($i=0;$i<9;$i++): ?><span></span><?php endfor; ?></div>
        </div>
        <div class="permit-cell">
            <label>FP NO</label>
            <div class="permit-boxes"><?php for($i=0;$i<9;$i++): ?><span></span><?php endfor; ?></div>
        </div>
        <div class="permit-cell">
            <label>BUILDING PERMIT NO.</label>
            <div class="permit-boxes"><?php for($i=0;$i<9;$i++): ?><span></span><?php endfor; ?></div>
        </div>
    </div>

    <!-- BOX 1 -->
    <div class="section-header">BOX 1 (TO BE ACCOMPLISHED BY THE OWNER/APPLICANT)</div>
    <div class="section-body">
        <table>
            <tr>
                <td style="width:110px;"><span class="lbl">OWNER/APPLICANT</span></td>
                <td>
                    <span class="lbl">LAST NAME</span><br>
                    <input type="text" name="last_name" value="<?= htmlspecialchars($data['last_name'] ?? '') ?>">
                </td>
                <td>
                    <span class="lbl">FIRST NAME</span><br>
                    <input type="text" name="first_name" value="<?= htmlspecialchars($data['first_name'] ?? '') ?>">
                </td>
                <td style="width:36px;">
                    <span class="lbl">M.I.</span><br>
                    <input type="text" name="mi" value="<?= htmlspecialchars($data['mi'] ?? '') ?>">
                </td>
                <td style="width:100px;">
                    <span class="lbl">TIN</span><br>
                    <input type="text" name="tin" value="<?= htmlspecialchars($data['tin'] ?? '') ?>">
                </td>
            </tr>
            <tr>
                <td><span class="lbl">FOR CONSTRUCTION OWNED<br>BY AN ENTERPRISE</span></td>
                <td colspan="4">
                    <span class="lbl">FORM OF OWNERSHIP</span><br>
                    <input type="text" name="form_ownership" value="<?= htmlspecialchars($data['form_ownership'] ?? '') ?>">
                </td>
            </tr>
            <tr>
                <td colspan="5" style="padding:4px 6px;">
                    <div style="display:grid;grid-template-columns:50px 1fr 80px 1fr 1fr 60px 100px;gap:4px;align-items:end;">
                        <span class="lbl">ADDRESS: NO., STREET,</span>
                        <input type="text" name="addr_street" value="<?= htmlspecialchars($data['addr_street'] ?? '') ?>">
                        <span class="lbl">BARANGAY,</span>
                        <input type="text" name="addr_brgy" value="<?= htmlspecialchars($data['addr_brgy'] ?? '') ?>">
                        <span class="lbl">CITY/MUNICIPALITY</span>
                        <input type="text" name="addr_city" value="<?= htmlspecialchars($data['addr_city'] ?? '') ?>">
                    </div>
                    <div style="display:grid;grid-template-columns:60px 1fr 90px 1fr;gap:4px;align-items:end;margin-top:4px;">
                        <span class="lbl">ZIP CODE</span>
                        <input type="text" name="zip" value="<?= htmlspecialchars($data['zip'] ?? '') ?>">
                        <span class="lbl">TELEPHONE NO</span>
                        <input type="text" name="tel" value="<?= htmlspecialchars($data['tel'] ?? '') ?>">
                    </div>
                </td>
            </tr>
            <tr>
                <td colspan="5" style="padding:4px 6px;">
                    <div style="display:grid;grid-template-columns:auto 1fr auto 1fr auto 1fr auto 1fr;gap:4px;align-items:end;">
                        <span class="lbl">LOCATION OF CONSTRUCTION: LOT NO.</span>
                        <input type="text" name="lot_no" value="<?= htmlspecialchars($data['lot_no'] ?? '') ?>">
                        <span class="lbl">BLK NO.</span>
                        <input type="text" name="blk_no" value="<?= htmlspecialchars($data['blk_no'] ?? '') ?>">
                        <span class="lbl">TCT NO.</span>
                        <input type="text" name="tct_no" value="<?= htmlspecialchars($data['tct_no'] ?? '') ?>">
                        <span class="lbl">TAX DEC. NO.</span>
                        <input type="text" name="tax_dec" value="<?= htmlspecialchars($data['tax_dec'] ?? '') ?>">
                    </div>
                    <div style="display:grid;grid-template-columns:auto 1fr auto 1fr auto 1fr;gap:4px;align-items:end;margin-top:4px;">
                        <span class="lbl">STREET</span>
                        <input type="text" name="loc_street" value="<?= htmlspecialchars($data['loc_street'] ?? '') ?>">
                        <span class="lbl">BARANGAY</span>
                        <input type="text" name="loc_brgy" value="<?= htmlspecialchars($data['loc_brgy'] ?? '') ?>">
                        <span class="lbl">CITY/MUNICIPALITY OF</span>
                        <input type="text" name="loc_city" value="<?= htmlspecialchars($data['loc_city'] ?? '') ?>">
                    </div>
                </td>
            </tr>
            <!-- Scope of Work -->
            <tr>
                <td colspan="5" style="padding:0;">
                    <div style="padding:3px 6px;font-weight:bold;font-size:9px;">SCOPE OF WORK</div>
                    <div class="scope-grid">
                        <label class="scope-item"><input type="checkbox" name="scope[]" value="new_construction" <?= in_array('new_construction',$scope_arr) ? 'checked':'' ?>> NEW CONSTRUCTION</label>
                        <label class="scope-item"><input type="checkbox" name="scope[]" value="repair" <?= in_array('repair',$scope_arr) ? 'checked':'' ?>> REPAIR <input type="text" name="repair_spec" value="<?= htmlspecialchars($data['repair_spec'] ?? '') ?>"></label>
                        <div class="scope-item">
                            <input type="checkbox" name="scope[]" value="others" <?= in_array('others',$scope_arr) ? 'checked':'' ?>>
                            OTHERS (Specify) <input type="text" name="others_spec" value="<?= htmlspecialchars($data['others_spec'] ?? '') ?>">
                        </div>
                        <label class="scope-item"><input type="checkbox" name="scope[]" value="erection" <?= in_array('erection',$scope_arr) ? 'checked':'' ?>> ERECTION</label>
                        <label class="scope-item"><input type="checkbox" name="scope[]" value="demolition" <?= in_array('demolition',$scope_arr) ? 'checked':'' ?>> DEMOLITION <input type="text" name="demolition_spec" value="<?= htmlspecialchars($data['demolition_spec'] ?? '') ?>"></label>
                        <div></div>
                        <label class="scope-item"><input type="checkbox" name="scope[]" value="addition" <?= in_array('addition',$scope_arr) ? 'checked':'' ?>> ADDITION</label>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <!-- BOX 2 & 3 -->
    <div style="display:grid;grid-template-columns:1fr 1fr;border:1px solid #000;border-top:none;">
        <!-- BOX 2 -->
        <div style="padding:6px;min-height:120px;border-right:1px solid #000;">
            <div style="font-weight:bold;font-size:9px;border-bottom:1px solid #000;padding-bottom:2px;margin-bottom:4px;">BOX 2</div>
            <div style="font-size:8px;font-weight:bold;margin-bottom:20px;">DESIGN PROFESSIONAL, PLANS AND SPECIFICATIONS</div>
            <div style="margin-top:30px;">
                <div style="display:flex;align-items:flex-end;gap:8px;">
                    <div style="flex:1;border-top:1px solid #000;padding-top:2px;text-align:center;font-size:8px;">
                        <strong>ARCHITECT OR CIVIL ENGINEER</strong><br>
                        <em>(Signed and Sealed Over Printed Name)</em>
                    </div>
                    <div style="font-size:8px;white-space:nowrap;">
                        Date <input type="text" name="box2_date" style="width:70px;" value="<?= htmlspecialchars($data['box2_date'] ?? '') ?>">
                    </div>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:3px;margin-top:6px;font-size:8px;">
                    <div style="grid-column:1/-1;">Address <input type="text" name="box2_addr" value="<?= htmlspecialchars($data['box2_addr'] ?? '') ?>"></div>
                    <div>PRC. No <input type="text" name="box2_prc" value="<?= htmlspecialchars($data['box2_prc'] ?? '') ?>"></div>
                    <div>Validity <input type="text" name="box2_prc_val" value="<?= htmlspecialchars($data['box2_prc_val'] ?? '') ?>"></div>
                    <div>PTR. No <input type="text" name="box2_ptr" value="<?= htmlspecialchars($data['box2_ptr'] ?? '') ?>"></div>
                    <div>Date Issued <input type="text" name="box2_ptr_date" value="<?= htmlspecialchars($data['box2_ptr_date'] ?? '') ?>"></div>
                    <div>Issued at <input type="text" name="box2_issued" value="<?= htmlspecialchars($data['box2_issued'] ?? '') ?>"></div>
                    <div>TIN <input type="text" name="box2_tin" value="<?= htmlspecialchars($data['box2_tin'] ?? '') ?>"></div>
                </div>
            </div>
        </div>
        <!-- BOX 3 -->
        <div style="padding:6px;min-height:120px;">
            <div style="font-weight:bold;font-size:9px;border-bottom:1px solid #000;padding-bottom:2px;margin-bottom:4px;">BOX 3</div>
            <div style="font-size:8px;font-weight:bold;margin-bottom:20px;">FULL-TIME INSPECTOR AND SUPERVISOR OF CONSTRUCTION WORKS</div>
            <div style="margin-top:30px;">
                <div style="display:flex;align-items:flex-end;gap:8px;">
                    <div style="flex:1;border-top:1px solid #000;padding-top:2px;text-align:center;font-size:8px;">
                        <strong>ARCHITECT OR CIVIL ENGINEER</strong><br>
                        <em>(Signed and Sealed Over Printed Name)</em>
                    </div>
                    <div style="font-size:8px;white-space:nowrap;">
                        Date <input type="text" name="box3_date" style="width:70px;" value="<?= htmlspecialchars($data['box3_date'] ?? '') ?>">
                    </div>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:3px;margin-top:6px;font-size:8px;">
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
    </div>

    <!-- BOX 4 -->
    <div class="section-header" style="border-top:1px solid #000;margin-top:0;">BOX 4 (TO BE ACCOMPLISHED BY THE APPLICANT)</div>
    <div style="display:grid;grid-template-columns:1fr 1fr;border:1px solid #000;border-top:none;">
        <!-- Applicant -->
        <div style="padding:6px;min-height:100px;border-right:1px solid #000;">
            <div style="font-size:8px;font-weight:bold;margin-bottom:2px;">APPLICANT:</div>
            <div style="margin-top:40px;">
                <div style="border-top:1px solid #000;padding-top:2px;text-align:center;font-size:8px;">
                    <em>(Signature Over Printed Name)</em>
                </div>
                <div style="display:flex;font-size:8px;margin-top:4px;">
                    Date: <input type="text" name="box4_app_date" style="width:80px;" value="<?= htmlspecialchars($data['box4_app_date'] ?? '') ?>">
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:4px;margin-top:6px;font-size:8px;">
                    <div style="grid-column:1/-1;">Address <input type="text" name="box4_app_addr" value="<?= htmlspecialchars($data['box4_app_addr'] ?? '') ?>"></div>
                    <div>C.T.C. No. <input type="text" name="box4_app_ctc" value="<?= htmlspecialchars($data['box4_app_ctc'] ?? '') ?>"></div>
                    <div>Date Issued <input type="text" name="box4_app_ctc_date" value="<?= htmlspecialchars($data['box4_app_ctc_date'] ?? '') ?>"></div>
                    <div>Place Issued <input type="text" name="box4_app_ctc_place" value="<?= htmlspecialchars($data['box4_app_ctc_place'] ?? '') ?>"></div>
                </div>
            </div>
        </div>
        <!-- Lot Owner -->
        <div style="padding:6px;min-height:100px;">
            <div style="font-size:8px;font-weight:bold;margin-bottom:2px;">WITH MY CONSENT: LOT OWNER</div>
            <div style="margin-top:40px;">
                <div style="border-top:1px solid #000;padding-top:2px;text-align:center;font-size:8px;">
                    <em>(Signature Over Printed Name)</em>
                </div>
                <div style="display:flex;font-size:8px;margin-top:4px;">
                    Date: <input type="text" name="box4_lot_date" style="width:80px;" value="<?= htmlspecialchars($data['box4_lot_date'] ?? '') ?>">
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:4px;margin-top:6px;font-size:8px;">
                    <div style="grid-column:1/-1;">Address <input type="text" name="box4_lot_addr" value="<?= htmlspecialchars($data['box4_lot_addr'] ?? '') ?>"></div>
                    <div>C.T.C. No. <input type="text" name="box4_lot_ctc" value="<?= htmlspecialchars($data['box4_lot_ctc'] ?? '') ?>"></div>
                    <div>Date Issued <input type="text" name="box4_lot_ctc_date" value="<?= htmlspecialchars($data['box4_lot_ctc_date'] ?? '') ?>"></div>
                    <div>Place Issued <input type="text" name="box4_lot_ctc_place" value="<?= htmlspecialchars($data['box4_lot_ctc_place'] ?? '') ?>"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- BOX 5 – Notarial -->
    <div class="section-header" style="border-top:1px solid #000;margin-top:0;">BOX 5</div>
    <div class="notarial">
        <div style="display:grid;grid-template-columns:1fr auto;gap:4px;margin-bottom:4px;">
            <div>
                <strong>REPUBLIC OF THE PHILIPPINES</strong> &nbsp;&nbsp;&nbsp; ) S.S<br>
                CITY/MUNICIPALITY OF <input type="text" name="not_city" style="width:200px;display:inline-block;" value="<?= htmlspecialchars($data['not_city'] ?? '') ?>"> )
            </div>
        </div>
        <div style="margin-bottom:8px;">
            BEFORE ME, at the City/Municipality of
            <input type="text" name="not_before_city" style="width:220px;display:inline-block;" value="<?= htmlspecialchars($data['not_before_city'] ?? '') ?>">,
            on <input type="text" name="not_date" style="width:140px;display:inline-block;" value="<?= htmlspecialchars($data['not_date'] ?? '') ?>"> personally appeared the following:
        </div>

        <!-- Signatories table -->
        <table style="margin-bottom:8px;">
            <tr>
                <td style="width:40%;text-align:center;font-size:8px;border-bottom:1px solid #000;padding-bottom:2px;">
                    <div style="margin-top:20px;border-top:1px solid #000;padding-top:2px;">APPLICANT</div>
                </td>
                <td style="width:20%;text-align:center;font-size:8px;">
                    CTC No. <input type="text" name="not_app_ctc" value="<?= htmlspecialchars($data['not_app_ctc'] ?? '') ?>">
                </td>
                <td style="width:20%;text-align:center;font-size:8px;">
                    Date Issued <input type="text" name="not_app_ctc_date" value="<?= htmlspecialchars($data['not_app_ctc_date'] ?? '') ?>">
                </td>
                <td style="width:20%;text-align:center;font-size:8px;">
                    Place Issued <input type="text" name="not_app_ctc_place" value="<?= htmlspecialchars($data['not_app_ctc_place'] ?? '') ?>">
                </td>
            </tr>
            <tr>
                <td style="text-align:center;font-size:8px;padding-top:14px;">
                    <div style="border-top:1px solid #000;padding-top:2px;">
                        LICENSED ARCHITECT OR CIVIL ENGINEER<br>
                        <em>(Full-Time Inspector and Supervisor of Fencing Works)</em>
                    </div>
                </td>
                <td style="text-align:center;font-size:8px;">
                    CTC No. <input type="text" name="not_eng_ctc" value="<?= htmlspecialchars($data['not_eng_ctc'] ?? '') ?>">
                </td>
                <td style="text-align:center;font-size:8px;">
                    Date Issued <input type="text" name="not_eng_ctc_date" value="<?= htmlspecialchars($data['not_eng_ctc_date'] ?? '') ?>">
                </td>
                <td style="text-align:center;font-size:8px;">
                    Place Issued <input type="text" name="not_eng_ctc_place" value="<?= htmlspecialchars($data['not_eng_ctc_place'] ?? '') ?>">
                </td>
            </tr>
        </table>

        <div style="margin-bottom:8px;font-size:9px;">
            whose signatures appear herein above, known to me to be the same persons who executed this standard prescribed form and acknowledged to me that the same is their free and voluntary act and deed.
        </div>
        <div style="margin-bottom:10px;font-size:9px;">
            WITHNESS MY HAND AND SEAL on the date and place above written.
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;align-items:end;">
            <!-- Doc numbers -->
            <div class="doc-grid" style="display:grid;grid-template-columns:auto 1fr;gap:3px 8px;font-size:9px;align-items:center;">
                <label>Doc. No.</label>
                <input type="text" name="doc_no" value="<?= htmlspecialchars($data['doc_no'] ?? '') ?>">
                <label>Page No.</label>
                <input type="text" name="page_no" value="<?= htmlspecialchars($data['page_no'] ?? '') ?>">
                <label>Book No.</label>
                <input type="text" name="book_no" value="<?= htmlspecialchars($data['book_no'] ?? '') ?>">
                <label>Series No.</label>
                <input type="text" name="series_no" value="<?= htmlspecialchars($data['series_no'] ?? '') ?>">
            </div>
            <!-- Notary Public -->
            <div style="text-align:center;">
                <div style="margin-top:40px;border-top:1px solid #000;padding-top:2px;font-size:9px;">
                    NOTARY PUBLIC (Until December
                    <input type="text" name="notary_until" style="width:100px;display:inline-block;" value="<?= htmlspecialchars($data['notary_until'] ?? '') ?>">)
                </div>
            </div>
        </div>
    </div>

    <!-- BUTTON ROW – unified style -->
    <div class="btn-row">
        <a href="admin_uploaded_forms.php?id=<?= $application_id ?>" class="btn-back">← Back to Forms</a>
        <button type="submit" class="btn-submit">Save Data</button>
    </div>

    </form>

    <?php if ($submitted): ?>
    <div style="margin-top:16px;padding:10px 16px;background:#e6f4ea;border:1px solid #34a853;border-radius:4px;font-size:11px;color:#1a7431;">
        ✔ Fencing Permit application submitted successfully.
    </div>
    <?php endif; ?>

</div>
</body>
</html>
