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
        'city_municipality', 'province',
        'last_name', 'first_name', 'mi', 'tin', 'enterprise', 'form_of_ownership', 'use_occupancy',
        'application_no', 'mp_no', 'building_permit_no',
        'scope', 'renovation_detail', 'conversion_detail', 'repair_detail', 'moving_detail',
        'demolition_detail', 'accessory_detail', 'raising_detail', 'others_scope_detail',
        'install', 'others_install_detail',
        'lot_no', 'blk_no', 'tct_no', 'tax_dec_no', 'street', 'barangay', 'city_loc',
        'prepared_by', 'prepared_by_address', 'zip_code', 'tel_no',
        'design_pme_name', 'design_pme_date', 'design_prc_no', 'design_prc_issued_at',
        'design_ptr_no', 'design_ptr_validity', 'design_ptr_date_issued', 'design_tin', 'design_address',
        'supervisor_name', 'supervisor_date', 'supervisor_prc_no', 'supervisor_prc_issued_at',
        'supervisor_ptr_no', 'supervisor_ptr_validity', 'supervisor_ptr_date_issued', 'supervisor_tin', 'supervisor_address',
        'lot_owner_name', 'lot_owner_date', 'lot_owner_ctc_no', 'lot_owner_ctc_date_issued', 'lot_owner_ctc_place_issued', 'lot_owner_address',
        'bldg_owner_name', 'bldg_owner_date', 'bldg_owner_ctc_no', 'bldg_owner_ctc_date_issued', 'bldg_owner_ctc_place_issued', 'bldg_owner_address',
        'docs', 'others_docs_detail',
        'received_by', 'received_date',
        'processed_by_mech', 'in_date_mech', 'in_time_mech', 'out_date_mech', 'out_time_mech',
        'action_taken', 'building_official_name', 'permit_issued_date', 'permit_others'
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
        $conn->query("DELETE FROM mechanical_permit_data WHERE application_id = $application_id");
        $sql = "INSERT INTO mechanical_permit_data (application_id, " . implode(', ', $fields) . ") VALUES ($application_id, " . implode(', ', array_fill(0, count($fields), '?')) . ")";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(str_repeat('s', count($params)), ...$params);
        $stmt->execute();
    }
    
    header("Location: admin_uploaded_forms.php?id=" . $application_id . "&saved=1");
    exit();
}

if ($application_id > 0) {
    $result = $conn->query("SELECT * FROM mechanical_permit_data WHERE application_id = $application_id");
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
        if (isset($data['install']) && is_string($data['install'])) {
            $data['install'] = explode(',', $data['install']);
        }
        if (isset($data['docs']) && is_string($data['docs'])) {
            $data['docs'] = explode(',', $data['docs']);
        }
    }
}

$submitted = isset($_GET['saved']) && $_GET['saved'] == 1;

function v($key) { global $data; return htmlspecialchars($data[$key] ?? ''); }
function chk($name, $val) { global $data; $arr = $data[$name] ?? []; if (!is_array($arr)) $arr = []; return in_array($val, $arr) ? 'checked' : ''; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NBC Form No. A-04 - Mechanical Permit</title>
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
        .form-number { font-size: 9px; font-weight: bold; margin-bottom: 4px; text-align: center; }

        /* Header */
        .header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px; }
        .header-center { text-align: center; flex: 1; }
        .header-center p { font-size: 10px; }
        .header-center h2 { font-size: 13px; font-weight: bold; }
        .header-center h1 { font-size: 20px; font-weight: bold; }

        /* Sections */
        fieldset {
            border: 1px solid #000;
            margin-bottom: 12px;
            padding: 8px 10px;
        }
        legend {
            font-size: 9px;
            font-weight: bold;
            padding: 0 6px;
            width: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        td, th {
            border: 1px solid #000;
            padding: 4px 6px;
            vertical-align: top;
            font-size: 9px;
        }
        input[type="text"], input[type="date"] {
            width: 100%;
            border: none;
            border-bottom: 1px solid #000;
            outline: none;
            font-size: 9px;
            background: transparent;
            padding: 2px 0;
            font-family: Arial, sans-serif;
        }
        input[type="checkbox"] {
            margin-right: 3px;
            transform: scale(0.9);
        }
        .inline-input {
            border: none;
            border-bottom: 1px solid #000;
            outline: none;
            font-size: 9px;
            background: transparent;
            padding: 2px 0;
            width: auto;
        }
        textarea {
            width: 100%;
            border: 1px solid #000;
            outline: none;
            font-size: 9px;
            font-family: Arial, sans-serif;
            padding: 4px;
            resize: vertical;
        }

        /* Button row */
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
    <div class="form-number">NBC FORM NO. A - 04</div>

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
            <h1>MECHANICAL PERMIT</h1>
        </div>
        <div>
            <div style="width:65px;height:65px;border:2px solid #1a6fc4;border-radius:4px;display:flex;align-items:center;justify-content:center;font-size:7px;text-align:center;color:#1a6fc4;font-weight:bold;">
                BAGONG<br>PILIPINAS
            </div>
        </div>
    </div>

    <form method="POST" action="?id=<?= $application_id ?>">

    <!-- City/Province line -->
    <p style="margin:6px 0;">
        City/Municipality of <input type="text" name="city_municipality" style="width:150px;" value="<?= v('city_municipality') ?>">
        &nbsp;&nbsp; Province of <input type="text" name="province" style="width:150px;" value="<?= v('province') ?>">
    </p>

    <!-- BOX 1 -->
    <fieldset>
        <legend>BOX 1 - TO BE ACCOMPLISHED IN PRINT BY THE OWNER/APPLICANT</legend>
        <table>
            <tr>
                <td>OWNER/APPLICANT LAST NAME<br><input type="text" name="last_name" value="<?= v('last_name') ?>"></td>
                <td>FIRST NAME<br><input type="text" name="first_name" value="<?= v('first_name') ?>"></td>
                <td>M.I.<br><input type="text" name="mi" value="<?= v('mi') ?>"></td>
                <td>TIN<br><input type="text" name="tin" value="<?= v('tin') ?>"></td>
            </tr>
            <tr>
                <td>FOR CONSTRUCTION OWNED BY AN ENTERPRISE<br><input type="text" name="enterprise" value="<?= v('enterprise') ?>"></td>
                <td>FORM OF OWNERSHIP<br><input type="text" name="form_of_ownership" value="<?= v('form_of_ownership') ?>"></td>
                <td colspan="2">USE OR CHARACTER OF OCCUPANCY<br><input type="text" name="use_occupancy" value="<?= v('use_occupancy') ?>"></td>
            </tr>
            <tr>
                <td>APPLICATION NO.<br><input type="text" name="application_no" value="<?= v('application_no') ?>"></td>
                <td>MP NO<br><input type="text" name="mp_no" value="<?= v('mp_no') ?>"></td>
                <td colspan="2">BUILDING PERMIT NO.<br><input type="text" name="building_permit_no" value="<?= v('building_permit_no') ?>"></td>
            </tr>
        </table>

        <br><strong>SCOPE OF WORK</strong><br>
        <table style="border:none;">
            <tr>
                <td><input type="checkbox" name="scope[]" value="new_construction" <?= chk('scope','new_construction') ?>> NEW CONSTRUCTION</td>
                <td><input type="checkbox" name="scope[]" value="erection" <?= chk('scope','erection') ?>> ERECTION</td>
                <td><input type="checkbox" name="scope[]" value="addition" <?= chk('scope','addition') ?>> ADDITION</td>
                <td><input type="checkbox" name="scope[]" value="alteration" <?= chk('scope','alteration') ?>> ALTERATION</td>
            </tr>
            <tr>
                <td><input type="checkbox" name="scope[]" value="renovation" <?= chk('scope','renovation') ?>> RENOVATION
                    <input type="text" name="renovation_detail" style="width:80px;" value="<?= v('renovation_detail') ?>"></td>
                <td><input type="checkbox" name="scope[]" value="conversion" <?= chk('scope','conversion') ?>> CONVERSION
                    <input type="text" name="conversion_detail" style="width:80px;" value="<?= v('conversion_detail') ?>"></td>
                <td><input type="checkbox" name="scope[]" value="repair" <?= chk('scope','repair') ?>> REPAIR
                    <input type="text" name="repair_detail" style="width:80px;" value="<?= v('repair_detail') ?>"></td>
                <td><input type="checkbox" name="scope[]" value="moving" <?= chk('scope','moving') ?>> MOVING
                    <input type="text" name="moving_detail" style="width:80px;" value="<?= v('moving_detail') ?>"></td>
            </tr>
            <tr>
                <td colspan="2"><input type="checkbox" name="scope[]" value="demolition" <?= chk('scope','demolition') ?>> DEMOLITION
                    <input type="text" name="demolition_detail" style="width:150px;" value="<?= v('demolition_detail') ?>"></td>
                <td colspan="2"><input type="checkbox" name="scope[]" value="accessory" <?= chk('scope','accessory') ?>> ACCESSORY BUILDING/STRUCTURE
                    <input type="text" name="accessory_detail" style="width:120px;" value="<?= v('accessory_detail') ?>"></td>
            </tr>
            <tr>
                <td colspan="2"><input type="checkbox" name="scope[]" value="raising" <?= chk('scope','raising') ?>> RAISING
                    <input type="text" name="raising_detail" style="width:150px;" value="<?= v('raising_detail') ?>"></td>
                <td colspan="2"><input type="checkbox" name="scope[]" value="others_scope" <?= chk('scope','others_scope') ?>> OTHERS (Specify)
                    <input type="text" name="others_scope_detail" style="width:150px;" value="<?= v('others_scope_detail') ?>"></td>
            </tr>
        </table>

        <br><strong>INSTALLATION AND OPERATION OF:</strong><br>
        <table style="border:none;">
            <tr>
                <td><input type="checkbox" name="install[]" value="window_aircon" <?= chk('install','window_aircon') ?>> WINDOW TYPE AIRCONDITIONING</td>
                <td><input type="checkbox" name="install[]" value="split_aircon" <?= chk('install','split_aircon') ?>> PACKAGED/SPLIT TYPE AIRCONDITIONING</td>
                <td><input type="checkbox" name="install[]" value="central_aircon" <?= chk('install','central_aircon') ?>> CENTRAL AIRCONDITIONING</td>
            </tr>
            <tr>
                <td><input type="checkbox" name="install[]" value="boiler" <?= chk('install','boiler') ?>> BOILER</td>
                <td><input type="checkbox" name="install[]" value="pressure_vessel" <?= chk('install','pressure_vessel') ?>> PRESSURE VESSEL</td>
                <td><input type="checkbox" name="install[]" value="mech_ventilation" <?= chk('install','mech_ventilation') ?>> MECHANICAL VENTILATION</td>
            </tr>
            <tr>
                <td><input type="checkbox" name="install[]" value="internal_combustion" <?= chk('install','internal_combustion') ?>> INTERNAL COMBUSTION ENGINE</td>
                <td><input type="checkbox" name="install[]" value="refrigeration" <?= chk('install','refrigeration') ?>> REFRIGERATION AND ICE MAKING</td>
                <td><input type="checkbox" name="install[]" value="escalator" <?= chk('install','escalator') ?>> ESCALATOR</td>
            </tr>
            <tr>
                <td><input type="checkbox" name="install[]" value="freight_elevator" <?= chk('install','freight_elevator') ?>> FREIGHT ELEVATOR</td>
                <td><input type="checkbox" name="install[]" value="passenger_elevator" <?= chk('install','passenger_elevator') ?>> PASSENGER ELEVATOR</td>
                <td><input type="checkbox" name="install[]" value="moving_sidewalk" <?= chk('install','moving_sidewalk') ?>> MOVING SIDEWALK</td>
            </tr>
            <tr>
                <td><input type="checkbox" name="install[]" value="pneumatic" <?= chk('install','pneumatic') ?>> PNEUMATIC TUBES, CONVEYORS and/or MONORAILS</td>
                <td><input type="checkbox" name="install[]" value="dumbwaiter" <?= chk('install','dumbwaiter') ?>> DUMBWAITER</td>
                <td><input type="checkbox" name="install[]" value="pumps" <?= chk('install','pumps') ?>> PUMPS</td>
            </tr>
            <tr>
                <td><input type="checkbox" name="install[]" value="compressed_air" <?= chk('install','compressed_air') ?>> COMPRESSED AIR, VACUUM, INSTITUTIONAL and/or INDUSTRIAL GAS</td>
                <td><input type="checkbox" name="install[]" value="cable_car" <?= chk('install','cable_car') ?>> CABLE CAR FUNICULAR</td>
                <td><input type="checkbox" name="install[]" value="others_install" <?= chk('install','others_install') ?>> OTHERS (Specify)
                    <input type="text" name="others_install_detail" style="width:120px;" value="<?= v('others_install_detail') ?>"></td>
            </tr>
        </table>

        <br>
        <table>
            <tr>
                <td colspan="4">LOCATION OF CONSTRUCTION:<br>
                    LOT NO. <input type="text" name="lot_no" style="width:80px;" value="<?= v('lot_no') ?>">
                    &nbsp; BLK NO. <input type="text" name="blk_no" style="width:80px;" value="<?= v('blk_no') ?>">
                    &nbsp; TCT NO. <input type="text" name="tct_no" style="width:100px;" value="<?= v('tct_no') ?>">
                    &nbsp; TAX DEC. NO. <input type="text" name="tax_dec_no" style="width:100px;" value="<?= v('tax_dec_no') ?>">
                </td>
            </tr>
            <tr>
                <td colspan="4">
                    STREET <input type="text" name="street" style="width:120px;" value="<?= v('street') ?>">
                    &nbsp; BARANGAY <input type="text" name="barangay" style="width:120px;" value="<?= v('barangay') ?>">
                    &nbsp; CITY/MUNICIPALITY OF <input type="text" name="city_loc" style="width:140px;" value="<?= v('city_loc') ?>">
                </td>
            </tr>
        </table>

        <br>
        PREPARED BY: <input type="text" name="prepared_by" style="width:180px;" value="<?= v('prepared_by') ?>">
        &nbsp;&nbsp; ADDRESS: <input type="text" name="prepared_by_address" style="width:250px;" value="<?= v('prepared_by_address') ?>">
        &nbsp; ZIP CODE <input type="text" name="zip_code" style="width:60px;" value="<?= v('zip_code') ?>">
        &nbsp; TEL NO. <input type="text" name="tel_no" style="width:100px;" value="<?= v('tel_no') ?>">
    </fieldset>

    <!-- BOX 2 -->
    <fieldset>
        <legend>BOX 2 - DESIGN PROFESSIONAL, PLANS AND SPECIFICATIONS</legend>
        <p><strong>PROFESSIONAL MECHANICAL ENGINEER</strong></p>
        <table>
            <tr>
                <td>Signed and Sealed Over Printed Name<br><input type="text" name="design_pme_name" value="<?= v('design_pme_name') ?>"></td>
                <td>Date<br><input type="text" name="design_pme_date" value="<?= v('design_pme_date') ?>"></td>
            </tr>
            <tr>
                <td>PRC No.<br><input type="text" name="design_prc_no" value="<?= v('design_prc_no') ?>"></td>
                <td>Issued at<br><input type="text" name="design_prc_issued_at" value="<?= v('design_prc_issued_at') ?>"></td>
            </tr>
            <tr>
                <td>PTR No.<br><input type="text" name="design_ptr_no" value="<?= v('design_ptr_no') ?>"></td>
                <td>Validity<br><input type="text" name="design_ptr_validity" value="<?= v('design_ptr_validity') ?>"></td>
            </tr>
            <tr>
                <td>Date Issued<br><input type="text" name="design_ptr_date_issued" value="<?= v('design_ptr_date_issued') ?>"></td>
                <td>TIN<br><input type="text" name="design_tin" value="<?= v('design_tin') ?>"></td>
            </tr>
            <tr>
                <td colspan="2">Address<br><input type="text" name="design_address" value="<?= v('design_address') ?>"></td>
            </tr>
        </table>
    </fieldset>

    <!-- BOX 3 -->
    <fieldset>
        <legend>BOX 3 - SUPERVISOR / IN-CHARGE OF MECHANICAL WORKS</legend>
        <p><strong>MECHANICAL ENGINEER</strong></p>
        <table>
            <tr>
                <td>Signed and/or Sealed Over Printed Name<br><input type="text" name="supervisor_name" value="<?= v('supervisor_name') ?>"></td>
                <td>Date<br><input type="text" name="supervisor_date" value="<?= v('supervisor_date') ?>"></td>
            </tr>
            <tr>
                <td>PRC No.<br><input type="text" name="supervisor_prc_no" value="<?= v('supervisor_prc_no') ?>"></td>
                <td>Issued at<br><input type="text" name="supervisor_prc_issued_at" value="<?= v('supervisor_prc_issued_at') ?>"></td>
            </tr>
            <tr>
                <td>PTR No.<br><input type="text" name="supervisor_ptr_no" value="<?= v('supervisor_ptr_no') ?>"></td>
                <td>Validity<br><input type="text" name="supervisor_ptr_validity" value="<?= v('supervisor_ptr_validity') ?>"></td>
            </tr>
            <tr>
                <td>Date Issued<br><input type="text" name="supervisor_ptr_date_issued" value="<?= v('supervisor_ptr_date_issued') ?>"></td>
                <td>TIN<br><input type="text" name="supervisor_tin" value="<?= v('supervisor_tin') ?>"></td>
            </tr>
            <tr>
                <td colspan="2">Address<br><input type="text" name="supervisor_address" value="<?= v('supervisor_address') ?>"></td>
            </tr>
        </table>
    </fieldset>

    <!-- BOX 4 -->
    <fieldset>
        <legend>BOX 4 - LOT OWNER</legend>
        <table>
            <tr>
                <td>Signature Over Printed Name<br><input type="text" name="lot_owner_name" value="<?= v('lot_owner_name') ?>"></td>
                <td>Date<br><input type="text" name="lot_owner_date" value="<?= v('lot_owner_date') ?>"></td>
            </tr>
            <tr>
                <td>C.T.C. No.<br><input type="text" name="lot_owner_ctc_no" value="<?= v('lot_owner_ctc_no') ?>"></td>
                <td>Date Issued<br><input type="text" name="lot_owner_ctc_date_issued" value="<?= v('lot_owner_ctc_date_issued') ?>"></td>
            </tr>
            <tr>
                <td>Place Issued<br><input type="text" name="lot_owner_ctc_place_issued" value="<?= v('lot_owner_ctc_place_issued') ?>"></td>
                <td>Address<br><input type="text" name="lot_owner_address" value="<?= v('lot_owner_address') ?>"></td>
            </tr>
        </table>
    </fieldset>

    <!-- BOX 5 -->
    <fieldset>
        <legend>BOX 5 - BUILDING OWNER WITH MY CONSENT</legend>
        <table>
            <tr>
                <td>Signature Over Printed Name<br><input type="text" name="bldg_owner_name" value="<?= v('bldg_owner_name') ?>"></td>
                <td>Date<br><input type="text" name="bldg_owner_date" value="<?= v('bldg_owner_date') ?>"></td>
            </tr>
            <tr>
                <td>C.T.C. No.<br><input type="text" name="bldg_owner_ctc_no" value="<?= v('bldg_owner_ctc_no') ?>"></td>
                <td>Date Issued<br><input type="text" name="bldg_owner_ctc_date_issued" value="<?= v('bldg_owner_ctc_date_issued') ?>"></td>
            </tr>
            <tr>
                <td>Place Issued<br><input type="text" name="bldg_owner_ctc_place_issued" value="<?= v('bldg_owner_ctc_place_issued') ?>"></td>
                <td>Address<br><input type="text" name="bldg_owner_address" value="<?= v('bldg_owner_address') ?>"></td>
            </tr>
        </table>
    </fieldset>

    <!-- BOX 6 -->
    <fieldset>
        <legend>BOX 6 - FIVE (5) SETS OF MECHANICAL DOCUMENTS</legend>
        <table style="border:none;">
            <tr>
                <td><input type="checkbox" name="docs[]" value="plans_specs" <?= chk('docs','plans_specs') ?>> MECHANICAL PLANS AND SPECIFICATIONS</td>
            </tr>
            <tr>
                <td><input type="checkbox" name="docs[]" value="bill_of_materials" <?= chk('docs','bill_of_materials') ?>> BILL OF MATERIALS</td>
            </tr>
            <tr>
                <td><input type="checkbox" name="docs[]" value="cost_estimates" <?= chk('docs','cost_estimates') ?>> COST ESTIMATES</td>
            </tr>
            <tr>
                <td><input type="checkbox" name="docs[]" value="others_docs" <?= chk('docs','others_docs') ?>> OTHERS (Specify)
                    <input type="text" name="others_docs_detail" style="width:200px;" value="<?= v('others_docs_detail') ?>"></td>
            </tr>
        </table>
        <br>
        RECEIVED BY: <input type="text" name="received_by" style="width:150px;" value="<?= v('received_by') ?>">
        &nbsp;&nbsp; DATE: <input type="text" name="received_date" style="width:100px;" value="<?= v('received_date') ?>">
    </fieldset>

    <!-- BOX 7 -->
    <fieldset>
        <legend>BOX 7 - TO BE ACCOMPLISHED BY THE PROCESSING AND EVALUATION DIVISION</legend>
        <strong>PROGRESS FLOW</strong>
        <table>
            <tr><th>PROCESSED BY</th><th>IN DATE</th><th>IN TIME</th><th>OUT DATE</th><th>OUT TIME</th></tr>
            <tr>
                <td>MECHANICAL<br><input type="text" name="processed_by_mech" value="<?= v('processed_by_mech') ?>"></td>
                <td><input type="text" name="in_date_mech" value="<?= v('in_date_mech') ?>"></td>
                <td><input type="text" name="in_time_mech" value="<?= v('in_time_mech') ?>"></td>
                <td><input type="text" name="out_date_mech" value="<?= v('out_date_mech') ?>"></td>
                <td><input type="text" name="out_time_mech" value="<?= v('out_time_mech') ?>"></td>
            </tr>
        </table>
        <br>
        <strong>ACTION TAKEN:</strong><br>
        <textarea name="action_taken" rows="3"><?= v('action_taken') ?></textarea>
    </fieldset>

    <!-- BOX 8 -->
    <fieldset>
        <legend>BOX 8 - PERMIT ISSUED BY</legend>
        <table>
            <tr>
                <td>BUILDING OFFICIAL (Signature Over Printed Name)<br>
                    <input type="text" name="building_official_name" value="<?= v('building_official_name') ?>"></td>
                <td>Date<br><input type="text" name="permit_issued_date" value="<?= v('permit_issued_date') ?>"></td>
            </tr>
        </table>
    </fieldset>

    <!-- BOX 9 -->
    <fieldset>
        <legend>BOX 9 - PERMIT CONDITIONS</legend>
        <ol style="margin-left:20px; margin-bottom:8px;">
            <li>That the proposed mechanical works shall be in accordance with the mechanical plans filed with this Office and in conformity with the latest Philippine Mechanical Code, the National Building Code and its IRR.</li>
            <li>That prior to any mechanical installation, a duly accomplished prescribed "NOTICE OF CONSTRUCTION" shall be submitted to the Office of the Building Official.</li>
            <li>That upon completion of the mechanical works, the licensed supervisor/in-charge shall submit the entry to the logbook duly signed and sealed to the building official including as-built plans and other documents and shall also accomplish the certificate of completion stating that the mechanical works conform to the provision of the Philippine Mechanical Code, the National Building Code and its IRR.</li>
            <li>That this permit is null and void unless accompanied by the building permit.</li>
            <li>That a Certificate of Operation shall be issued for the continuous use of mechanical installations.</li>
        </ol>
        OTHERS (Specify):<br>
        <textarea name="permit_others" rows="3"><?= v('permit_others') ?></textarea>
    </fieldset>

    <!-- BUTTON ROW -->
    <div class="btn-row">
        <a href="admin_uploaded_forms.php?id=<?= $application_id ?>" class="btn-back">← Back to Forms</a>
        <button type="submit" class="btn-submit">Save Data</button>
    </div>

    </form>

    <?php if ($submitted): ?>
    <div style="margin-top:16px;padding:10px 16px;background:#e6f4ea;border:1px solid #34a853;border-radius:4px;font-size:11px;color:#1a7431;">
        ✔ Mechanical Permit application saved successfully.
    </div>
    <?php endif; ?>

</div>
</body>
</html>
```
