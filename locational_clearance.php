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
      .btn-row { display: flex; justify-content: center; margin-top: 18px; gap: 12px; }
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
      .btn-submit:hover { background: #0f2454; }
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
      body { background: #fff; padding: 0; }
      .page { box-shadow: none; border: none; width: 100%; }
      .btn-row { display: none; }
    }
  </style>
</head>
<body>

<?php
// Handle form submission
$submitted = false;
$data = [];
$application_id = intval($_GET['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $submitted = true;
  $data = $_POST;
  // TODO: process / save $data as needed
}
?>

<?php if ($submitted): ?>
<div style="background:#d4edda;border:1px solid #28a745;color:#155724;padding:12px 20px;max-width:816px;margin:0 auto 16px;border-radius:3px;font-family:'Source Sans 3',sans-serif;font-size:13px;">
  ✔ Application submitted successfully. A copy of your submission is shown below.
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

  <form method="POST" action="">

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
  <a href="admin_uploaded_forms.php?id=<?= $application_id ?>" class="btn-back">← Back to Forms</a>
  <button type="submit" class="btn-submit">Submit Application</button>
</div>

  </form>
</div>

</body>
</html>
