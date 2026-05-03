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

$submitted = false;
$data = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $data = $_POST;
  
  if ($application_id > 0) {
    // Save JSON to application_form_data (for backup/compatibility)
    $form_data_json = json_encode($data);
    $form_data_json = $conn->real_escape_string($form_data_json);
    $conn->query("DELETE FROM application_form_data WHERE application_id = $application_id AND form_id = 0");
    $stmt = $conn->prepare("INSERT INTO application_form_data (application_id, form_id, form_data) VALUES (?, 0, ?)");
    $stmt->bind_param("is", $application_id, $form_data_json);
    $stmt->execute();
    
    // Save to structured table using direct query
    $project_nature = is_array($data['project_nature'] ?? null) ? implode(',', $data['project_nature']) : '';
    $land_use = is_array($data['land_use'] ?? null) ? implode(',', $data['land_use']) : '';
    
    $fieldsVals = [
      'applicant_name' => $data['applicant_name'] ?? '',
      'corporation_name' => $data['corporation_name'] ?? '',
      'applicant_address' => $data['applicant_address'] ?? '',
      'corporation_address' => $data['corporation_address'] ?? '',
      'rep_name' => $data['rep_name'] ?? '',
      'rep_address' => $data['rep_address'] ?? '',
      'project_title' => $data['project_title'] ?? '',
      'project_nature' => $project_nature,
      'project_nature_others' => $data['project_nature_others'] ?? '',
      'project_location' => $data['project_location'] ?? '',
      'area_lot' => $data['area_lot'] ?? '',
      'area_bldg' => $data['area_bldg'] ?? '',
      'right_over_land' => $data['right_over_land'] ?? '',
      'right_others' => $data['right_others'] ?? '',
      'project_tenure' => $data['project_tenure'] ?? '',
      'tenure_years' => $data['tenure_years'] ?? '',
      'land_use' => $land_use,
      'land_use_other_text' => $data['land_use_other_text'] ?? '',
      'crop_type' => $data['crop_type'] ?? '',
      'tenancy' => $data['tenancy'] ?? '',
      'project_cost' => $data['project_cost'] ?? '',
      'written_notice' => $data['written_notice'] ?? '',
      'release_mode' => $data['release_mode'] ?? '',
      'mail_to' => $data['mail_to'] ?? '',
      'sworn_day' => $data['sworn_day'] ?? '',
      'sworn_month' => $data['sworn_month'] ?? '',
      'sworn_year' => $data['sworn_year'] ?? '',
      'sworn_city' => $data['sworn_city'] ?? '',
      'res_cert_no' => $data['res_cert_no'] ?? '',
      'issued_at' => $data['issued_at'] ?? '',
      'issued_on' => $data['issued_on'] ?? '',
      'issued_year' => $data['issued_year'] ?? '',
      'page_no' => $data['page_no'] ?? '',
      'book_no' => $data['book_no'] ?? '',
      'series_of' => $data['series_of'] ?? ''
    ];
    
    $fields = [];
    $values = [];
    
    foreach ($fieldsVals as $key => $val) {
      $fields[] = $key;
      $values[] = "'" . $conn->real_escape_string($val) . "'";
    }
    
    $sql = "INSERT INTO location_clearance_data (application_id, " . implode(', ', $fields) . ") 
            VALUES ($application_id, " . implode(', ', $values) . ")
            ON DUPLICATE KEY UPDATE ";
    $updateParts = [];
    foreach ($fields as $field) {
      $updateParts[] = "$field = VALUES($field)";
    }
    $sql .= implode(', ', $updateParts);
    
    $conn->query($sql);
  }
  
  // Redirect to prevent resubmission on refresh
  header("Location: admin_uploaded_forms.php?id=" . $application_id . "&saved=1");
  exit();
}

$submitted = isset($_GET['saved']) && $_GET['saved'] == 1;

// Load saved data from database (try structured table first, fallback to JSON)
if ($application_id > 0) {
  $result = $conn->query("SELECT * FROM location_clearance_data WHERE application_id = $application_id");
  if ($result && $row = $result->fetch_assoc()) {
    // Convert structured data back to form format
    $data['applicant_name'] = $row['applicant_name'] ?? '';
    $data['corporation_name'] = $row['corporation_name'] ?? '';
    $data['applicant_address'] = $row['applicant_address'] ?? '';
    $data['corporation_address'] = $row['corporation_address'] ?? '';
    $data['rep_name'] = $row['rep_name'] ?? '';
    $data['rep_address'] = $row['rep_address'] ?? '';
    $data['project_title'] = $row['project_title'] ?? '';
    $data['project_nature'] = $row['project_nature'] ? explode(',', $row['project_nature']) : [];
    $data['project_nature_others'] = $row['project_nature_others'] ?? '';
    $data['project_location'] = $row['project_location'] ?? '';
    $data['area_lot'] = $row['area_lot'] ?? '';
    $data['area_bldg'] = $row['area_bldg'] ?? '';
    $data['right_over_land'] = $row['right_over_land'] ?? '';
    $data['right_others'] = $row['right_others'] ?? '';
    $data['project_tenure'] = $row['project_tenure'] ?? '';
    $data['tenure_years'] = $row['tenure_years'] ?? '';
    $data['land_use'] = $row['land_use'] ? explode(',', $row['land_use']) : [];
    $data['land_use_other_text'] = $row['land_use_other_text'] ?? '';
    $data['crop_type'] = $row['crop_type'] ?? '';
    $data['tenancy'] = $row['tenancy'] ?? '';
    $data['project_cost'] = $row['project_cost'] ?? '';
    $data['written_notice'] = $row['written_notice'] ?? '';
    $data['release_mode'] = $row['release_mode'] ?? '';
    $data['mail_to'] = $row['mail_to'] ?? '';
    $data['sworn_day'] = $row['sworn_day'] ?? '';
    $data['sworn_month'] = $row['sworn_month'] ?? '';
    $data['sworn_year'] = $row['sworn_year'] ?? '';
    $data['sworn_city'] = $row['sworn_city'] ?? '';
    $data['res_cert_no'] = $row['res_cert_no'] ?? '';
    $data['issued_at'] = $row['issued_at'] ?? '';
    $data['issued_on'] = $row['issued_on'] ?? '';
    $data['issued_year'] = $row['issued_year'] ?? '';
    $data['page_no'] = $row['page_no'] ?? '';
    $data['book_no'] = $row['book_no'] ?? '';
    $data['series_of'] = $row['series_of'] ?? '';
  } else {
    // Fallback to JSON format
    $result2 = $conn->query("SELECT form_data FROM application_form_data WHERE application_id = $application_id AND form_id = 0");
    if ($result2 && $row2 = $result2->fetch_assoc()) {
      $decoded = json_decode($row2['form_data'], true);
      if ($decoded) {
        $data = $decoded;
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
  <title>Application for Location Clearance / Certificate of Zoning Compliance</title>
  <link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,600;1,400&family=Source+Sans+3:wght@400;600&display=swap" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      font-family: 'Source Sans 3', sans-serif;
      font-size: 12px;
      background: #e8e4dc;
      color: #1a1a1a;
      padding: 20px;
    }

    .page {
      background: #fff;
      width: 816px;
      margin: 0 auto;
      padding: 32px 36px 40px;
      border: 1px solid #bbb;
      box-shadow: 0 4px 24px rgba(0,0,0,0.15);
    }

    /* ── HEADER ── */
    .header {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 18px;
      margin-bottom: 10px;
    }
    .header img { width: 64px; height: 64px; object-fit: contain; }
    .header-text { text-align: center; line-height: 1.45; }
    .header-text p { font-size: 11.5px; }
    .header-text strong { font-size: 12px; display: block; }

    .form-title {
      text-align: center;
      font-family: 'EB Garamond', serif;
      font-size: 15px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      margin: 14px 0 12px;
      border-top: 2px solid #1a1a1a;
      border-bottom: 2px solid #1a1a1a;
      padding: 6px 0;
    }

    /* ── GRID FORM TABLE ── */
    table {
      width: 100%;
      border-collapse: collapse;
    }
    td {
      border: 1px solid #555;
      padding: 5px 7px;
      vertical-align: top;
    }

    .cell-label {
      font-size: 10px;
      font-weight: 600;
      text-transform: uppercase;
      color: #333;
      display: block;
      margin-bottom: 3px;
    }

    input[type="text"],
    input[type="number"],
    textarea {
      width: 100%;
      border: none;
      border-bottom: 1px solid #888;
      outline: none;
      font-family: 'Source Sans 3', sans-serif;
      font-size: 12px;
      padding: 2px 0;
      background: transparent;
      color: #1a1a1a;
    }
    input[type="text"]:focus,
    input[type="number"]:focus,
    textarea:focus {
      border-bottom-color: #1a3a7a;
    }
    textarea { resize: none; }

    .checkbox-group { display: flex; flex-wrap: wrap; gap: 4px 14px; margin-top: 2px; }
    .checkbox-group label { display: flex; align-items: center; gap: 4px; cursor: pointer; white-space: nowrap; }
    .checkbox-group input[type="checkbox"],
    .checkbox-group input[type="radio"] { margin: 0; cursor: pointer; }

    .inline-input {
      border: none;
      border-bottom: 1px solid #888;
      outline: none;
      font-size: 12px;
      font-family: 'Source Sans 3', sans-serif;
      background: transparent;
      color: #1a1a1a;
      min-width: 80px;
    }
    .inline-input:focus { border-bottom-color: #1a3a7a; }

    /* span full width */
    .full-row td { }
    .half { width: 50%; }

    /* ── PROJECT AREA sub-inputs ── */
    .area-row { display: flex; flex-direction: column; gap: 4px; }
    .area-row .sub { display: flex; align-items: center; gap: 6px; }
    .area-row .sub span { font-size: 11px; white-space: nowrap; }
    .area-row .sub input { flex: 1; }

    /* ── SIGNATURE BOX ── */
    .sig-box {
      border: 1px solid #555;
      min-height: 52px;
      display: flex;
      align-items: flex-end;
      padding: 4px 7px;
    }
    .sig-line {
      border-top: 1px solid #555;
      width: 200px;
      text-align: center;
      font-size: 10px;
      padding-top: 2px;
    }

    /* ── NOTARIAL SECTION ── */
    .notarial {
      border: 1px solid #555;
      border-top: none;
      padding: 10px 10px 8px;
      font-size: 11.5px;
      line-height: 1.7;
    }
    .notarial .sworn-line { display: flex; flex-wrap: wrap; align-items: baseline; gap: 2px; }
    .notarial input.inline-input { min-width: 100px; }
    .notarial-footer {
      display: flex;
      justify-content: flex-end;
      margin-top: 10px;
    }
    .notarial-footer-box { text-align: left; }
    .notarial-footer-box .notary-label {
      text-align: center;
      border-top: 1px solid #555;
      font-weight: 600;
      font-size: 11px;
      padding-top: 3px;
      width: 180px;
    }
    .book-series { margin-top: 10px; font-size: 11.5px; line-height: 2; }
    .book-series div { display: flex; align-items: baseline; gap: 6px; }
    .book-series input { width: 130px; }

    /* ── SUBMIT BUTTON ── */
    .btn-row { display: flex; justify-content: center; gap: 12px; margin-top: 20px; }
    .btn-submit {
      background: #1a3a7a;
      color: #fff;
      border: none;
      padding: 10px 44px;
      font-family: 'Source Sans 3', sans-serif;
      font-size: 13px;
      font-weight: 600;
      letter-spacing: 0.05em;
      cursor: pointer;
      border-radius: 2px;
      transition: background 0.2s;
    }
    .btn-submit:hover { background: #0f2454; }
    .btn-back {
      background: #6c757d;
      color: #fff;
      border: none;
      padding: 10px 24px;
      font-family: 'Source Sans 3', sans-serif;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      border-radius: 2px;
      text-decoration: none;
      display: inline-block;
    }
    .btn-back:hover { background: #5a6268; }

    @media print {
      body { background: #fff; padding: 0; }
      .page { box-shadow: none; border: none; width: 100%; }
      .btn-row { display: none; }
    }
  </style>
</head>
<body>

<?php if ($submitted): ?>
<div style="background:#d4edda;border:1px solid #28a745;color:#155724;padding:12px 20px;max-width:816px;margin:0 auto 16px;border-radius:3px;font-family:'Source Sans 3',sans-serif;font-size:13px;">
  ✔ Data saved successfully. <a href="admin_uploaded_forms.php?id=<?= $application_id ?>">Return to Forms</a>
</div>
<?php endif; ?>

<div class="page">

  <!-- HEADER -->
  <div class="header">
    <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/2/2b/Seal_of_Pontevedra%2C_Negros_Occidental.svg/240px-Seal_of_Pontevedra%2C_Negros_Occidental.svg.png"
         alt="Pontevedra Seal" onerror="this.style.display='none'">
    <div class="header-text">
      <p>Republic of the Philippines</p>
      <p>Province of Negros Occidental</p>
      <p>Municipality of Pontevedra</p>
      <strong>MUNICIPAL PLANNING AND DEVELOPMENT OFFICE</strong>
      <strong>LAND USE AND ZONING DIVISION</strong>
    </div>
    <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/9/99/Bagong_Pilipinas_logo.svg/240px-Bagong_Pilipinas_logo.svg.png"
         alt="Bagong Pilipinas" onerror="this.style.display='none'">
  </div>

  <div class="form-title">Application for Location Clearance / Certificate of Zoning Compliance</div>

  <form method="POST" action="locational_clearance.php?id=<?php echo $application_id; ?>">
    <input type="hidden" name="application_id" value="<?php echo $application_id; ?>">

    <table>

      <!-- Row 1: Name of Applicant | Name of Corporation -->
      <tr>
        <td class="half">
          <span class="cell-label">1. Name of Applicant (last, first, middle)</span>
          <input type="text" name="applicant_name"
                 value="<?= htmlspecialchars($data['applicant_name'] ?? '') ?>">
        </td>
        <td class="half">
          <span class="cell-label">2. Name of Corporation</span>
          <input type="text" name="corporation_name"
                 value="<?= htmlspecialchars($data['corporation_name'] ?? '') ?>">
        </td>
      </tr>

      <!-- Row 2: Address of Applicant | Address of Corporation -->
      <tr>
        <td>
          <span class="cell-label">3. Address of Applicant</span>
          <input type="text" name="applicant_address"
                 value="<?= htmlspecialchars($data['applicant_address'] ?? '') ?>">
        </td>
        <td>
          <span class="cell-label">4. Address of Corporation</span>
          <input type="text" name="corporation_address"
                 value="<?= htmlspecialchars($data['corporation_address'] ?? '') ?>">
        </td>
      </tr>

      <!-- Row 3: Authorized Representative -->
      <tr>
        <td>
          <span class="cell-label">5. Name of Authorized Representative</span>
          <input type="text" name="rep_name"
                 value="<?= htmlspecialchars($data['rep_name'] ?? '') ?>">
        </td>
        <td>
          <span class="cell-label">6. Address of Authorized Representative</span>
          <input type="text" name="rep_address"
                 value="<?= htmlspecialchars($data['rep_address'] ?? '') ?>">
        </td>
      </tr>

      <!-- Row 4: Project Title | Project Nature -->
      <tr>
        <td>
          <span class="cell-label">7. Project Title</span>
          <input type="text" name="project_title"
                 value="<?= htmlspecialchars($data['project_title'] ?? '') ?>">
        </td>
        <td>
          <span class="cell-label">8. Project Nature</span>
          <div class="checkbox-group" style="margin-top:4px;">
            <label>
              <input type="checkbox" name="project_nature[]" value="New Development"
                <?= in_array('New Development', $data['project_nature'] ?? []) ? 'checked' : '' ?>>
              New Development
            </label>
            <label>
              <input type="checkbox" name="project_nature[]" value="Improvement"
                <?= in_array('Improvement', $data['project_nature'] ?? []) ? 'checked' : '' ?>>
              Improvement
            </label>
            <label>
              <input type="checkbox" name="project_nature[]" value="Others"
                <?= in_array('Others', $data['project_nature'] ?? []) ? 'checked' : '' ?>>
              Others (specify):
            </label>
            <input class="inline-input" type="text" name="project_nature_others"
                   style="width:100px;" value="<?= htmlspecialchars($data['project_nature_others'] ?? '') ?>">
          </div>
        </td>
      </tr>

      <!-- Row 5: Project Location | Project Area -->
      <tr>
        <td>
          <span class="cell-label">9. Project Location</span>
          <input type="text" name="project_location"
                 value="<?= htmlspecialchars($data['project_location'] ?? '') ?>">
        </td>
        <td>
          <span class="cell-label">10. Project Area (in square meter)</span>
          <div class="area-row">
            <div class="sub">
              <span>Lot:</span>
              <input type="text" name="area_lot"
                     value="<?= htmlspecialchars($data['area_lot'] ?? '') ?>">
            </div>
            <div class="sub">
              <span>Bldg./Improvement:</span>
              <input type="text" name="area_bldg"
                     value="<?= htmlspecialchars($data['area_bldg'] ?? '') ?>">
            </div>
          </div>
        </td>
      </tr>

      <!-- Row 6: Right over Land | Project Tenure -->
      <tr>
        <td>
          <span class="cell-label">11. Right Over Land</span>
          <div class="checkbox-group" style="margin-top:4px;">
            <label>
              <input type="radio" name="right_over_land" value="Owner"
                <?= ($data['right_over_land'] ?? '') === 'Owner' ? 'checked' : '' ?>>
              Owner
            </label>
            <label>
              <input type="radio" name="right_over_land" value="Lease"
                <?= ($data['right_over_land'] ?? '') === 'Lease' ? 'checked' : '' ?>>
              Lease
            </label>
            <label>
              <input type="radio" name="right_over_land" value="Others"
                <?= ($data['right_over_land'] ?? '') === 'Others' ? 'checked' : '' ?>>
              Others (specify):
            </label>
            <input class="inline-input" type="text" name="right_others"
                   style="width:90px;" value="<?= htmlspecialchars($data['right_others'] ?? '') ?>">
          </div>
        </td>
        <td>
          <span class="cell-label">12. Project Tenure</span>
          <div class="checkbox-group" style="margin-top:4px;">
            <label>
              <input type="radio" name="project_tenure" value="Permanent"
                <?= ($data['project_tenure'] ?? '') === 'Permanent' ? 'checked' : '' ?>>
              Permanent
            </label>
            <label>
              <input type="radio" name="project_tenure" value="Temporary"
                <?= ($data['project_tenure'] ?? '') === 'Temporary' ? 'checked' : '' ?>>
              Temporary (specify years):
            </label>
            <input class="inline-input" type="text" name="tenure_years"
                   style="width:60px;" value="<?= htmlspecialchars($data['tenure_years'] ?? '') ?>">
          </div>
        </td>
      </tr>

      <!-- Row 7: Existing Land Uses -->
      <tr>
        <td colspan="2">
          <span class="cell-label">13. Existing Land Uses of Project Site</span>
          <div style="display:flex; gap:30px; flex-wrap:wrap; margin-top:4px;">
            <div class="checkbox-group">
              <?php
              $landUses = ['Residential','Institutional','Commercial','Industrial','Other (specify)'];
              $selectedUses = $data['land_use'] ?? [];
              foreach ($landUses as $use):
              ?>
              <label>
                <input type="checkbox" name="land_use[]" value="<?= $use ?>"
                  <?= in_array($use, $selectedUses) ? 'checked' : '' ?>>
                <?= $use ?>
              </label>
              <?php endforeach; ?>
              <input class="inline-input" type="text" name="land_use_other_text"
                     style="width:100px;" value="<?= htmlspecialchars($data['land_use_other_text'] ?? '') ?>">
            </div>
            <div class="checkbox-group">
              <?php
              $moreUses = ['Vacant / Idle','Agricultural (specify crop)'];
              foreach ($moreUses as $use):
              ?>
              <label>
                <input type="checkbox" name="land_use[]" value="<?= $use ?>"
                  <?= in_array($use, $selectedUses) ? 'checked' : '' ?>>
                <?= $use ?>
              </label>
              <?php endforeach; ?>
              <input class="inline-input" type="text" name="crop_type"
                     style="width:90px;" placeholder="crop"
                     value="<?= htmlspecialchars($data['crop_type'] ?? '') ?>">
            </div>
            <div class="checkbox-group">
              <label>
                <input type="radio" name="tenancy" value="Tenant"
                  <?= ($data['tenancy'] ?? '') === 'Tenant' ? 'checked' : '' ?>>
                Tenant
              </label>
              <label>
                <input type="radio" name="tenancy" value="Not Tenanted"
                  <?= ($data['tenancy'] ?? '') === 'Not Tenanted' ? 'checked' : '' ?>>
                Not Tenanted
              </label>
            </div>
          </div>
        </td>
      </tr>

      <!-- Row 8: Project Cost -->
      <tr>
        <td colspan="2">
          <span class="cell-label">14. Project Cost / Capitalization (in pesos, write in words and figure)</span>
          <input type="text" name="project_cost" style="margin-top:2px;"
                 value="<?= htmlspecialchars($data['project_cost'] ?? '') ?>">
        </td>
      </tr>

      <!-- Row 9: Written Notice -->
      <tr>
        <td colspan="2">
          <span class="cell-label" style="text-transform:none;font-size:10.5px;">
            15. Is the project applied for the subject of written notice(s) from the office to the effect requiring
            presentation of Locational Clearances / Certificate of Zoning Compliance (LC / CZO) or to apply for LC / CZO
          </span>
          <div class="checkbox-group" style="margin-top:5px;">
            <label>
              <input type="radio" name="written_notice" value="Yes"
                <?= ($data['written_notice'] ?? '') === 'Yes' ? 'checked' : '' ?>>
              YES
            </label>
            <label>
              <input type="radio" name="written_notice" value="No"
                <?= ($data['written_notice'] ?? '') === 'No' ? 'checked' : '' ?>>
              NO
            </label>
          </div>
        </td>
      </tr>

      <!-- Row 10: Release Mode -->
      <tr>
        <td colspan="2">
          <span class="cell-label">16. Preferred Mode of Release of Decision</span>
          <div class="checkbox-group" style="margin-top:4px;">
            <label>
              <input type="radio" name="release_mode" value="Pick-up"
                <?= ($data['release_mode'] ?? '') === 'Pick-up' ? 'checked' : '' ?>>
              Pick-up
            </label>
            <label>
              <input type="radio" name="release_mode" value="By Mail"
                <?= ($data['release_mode'] ?? '') === 'By Mail' ? 'checked' : '' ?>>
              By mail, address to:
            </label>
            <label>
              <input type="radio" name="mail_to" value="Applicant"
                <?= ($data['mail_to'] ?? '') === 'Applicant' ? 'checked' : '' ?>>
              Applicant
            </label>
            <label>
              <input type="radio" name="mail_to" value="Authorized Representative"
                <?= ($data['mail_to'] ?? '') === 'Authorized Representative' ? 'checked' : '' ?>>
              Authorized Representative
            </label>
          </div>
        </td>
      </tr>

      <!-- Row 11: Signature -->
      <tr>
        <td colspan="2">
          <span class="cell-label">17. Signature of Applicant</span>
          <div style="min-height:50px; display:flex; align-items:flex-end; padding-top:8px;">
            <div class="sig-line">Signature over Printed Name</div>
          </div>
        </td>
      </tr>

    </table>

    <!-- NOTARIAL SECTION -->
    <div class="notarial">
      <div class="sworn-line">
        Republic of the Philippines)
      </div>
      <div style="margin-left:20px;">X &nbsp;- - - - - - - - - - - - - - - - - - - - -X) S.S.</div>
      <br>
      <div class="sworn-line">
        SUBSCRIBED AND SWORN to before me this
        <input class="inline-input" type="text" name="sworn_day" placeholder="day" style="width:40px;"
               value="<?= htmlspecialchars($data['sworn_day'] ?? '') ?>">
        day of
        <input class="inline-input" type="text" name="sworn_month" placeholder="month" style="width:100px;"
               value="<?= htmlspecialchars($data['sworn_month'] ?? '') ?>">
        , 20
        <input class="inline-input" type="text" name="sworn_year" placeholder="yy" style="width:30px;"
               value="<?= htmlspecialchars($data['sworn_year'] ?? '') ?>">
        in the City/Municipality of
        <input class="inline-input" type="text" name="sworn_city" placeholder="city/municipality" style="width:150px;"
               value="<?= htmlspecialchars($data['sworn_city'] ?? '') ?>">
        , Province of Negros Occidental affiant execute to me his/her Residence Certificate No.
        <input class="inline-input" type="text" name="res_cert_no" placeholder="cert no." style="width:120px;"
               value="<?= htmlspecialchars($data['res_cert_no'] ?? '') ?>">
        issued at
        <input class="inline-input" type="text" name="issued_at" placeholder="place issued" style="width:140px;"
               value="<?= htmlspecialchars($data['issued_at'] ?? '') ?>">
        on
        <input class="inline-input" type="text" name="issued_on" placeholder="date" style="width:100px;"
               value="<?= htmlspecialchars($data['issued_on'] ?? '') ?>">
        , 20
        <input class="inline-input" type="text" name="issued_year" placeholder="yy" style="width:30px;"
               value="<?= htmlspecialchars($data['issued_year'] ?? '') ?>">
      </div>

      <div class="notarial-footer">
        <div class="notarial-footer-box">
          <div style="min-height:48px;"></div>
          <div class="notary-label">NOTARY PUBLIC</div>
        </div>
      </div>

      <div class="book-series">
        <div>
          <span>Page No.</span>
          <input class="inline-input" type="text" name="page_no"
                 value="<?= htmlspecialchars($data['page_no'] ?? '') ?>">
        </div>
        <div>
          <span>Book No.</span>
          <input class="inline-input" type="text" name="book_no"
                 value="<?= htmlspecialchars($data['book_no'] ?? '') ?>">
        </div>
        <div>
          <span>Series of</span>
          <input class="inline-input" type="text" name="series_of"
                 value="<?= htmlspecialchars($data['series_of'] ?? '') ?>">
        </div>
      </div>
    </div>

    <!-- SUBMIT -->
    <div class="btn-row">
      <a href="file_forms.php?id=<?= $application_id ?>" class="btn-back">← Back to Forms</a>
      <button type="submit" class="btn-submit">Save Data</button>
    </div>

  </form>
</div>

</body>
</html>
