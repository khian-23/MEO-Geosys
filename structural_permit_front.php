<?php
// Handle form submission
$success = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Basic validation
    if (empty($_POST['last_name'])) $errors[] = "Last name is required.";
    if (empty($_POST['first_name'])) $errors[] = "First name is required.";
    if (empty($_POST['address_street'])) $errors[] = "Address street is required.";

    if (empty($errors)) {
        // Process form data here (e.g., save to DB, send email)
        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Civil/Structural Permit — Municipality of Pontevedra</title>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,600;1,400&family=Source+Code+Pro:wght@400;600&display=swap" rel="stylesheet">
<style>
  :root {
    --navy: #0d1b2a;
    --gold: #c9a84c;
    --gold-light: #e8c97a;
    --cream: #faf7f0;
    --paper: #f3ede0;
    --border: #c8bfa8;
    --text: #1a1208;
    --muted: #6b5e45;
    --red: #8b1a1a;
    --section-bg: #fff9ee;
    --header-bg: #0d1b2a;
  }

  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  body {
    background: var(--cream);
    background-image:
      radial-gradient(ellipse at 20% 10%, rgba(201,168,76,0.07) 0%, transparent 60%),
      radial-gradient(ellipse at 80% 90%, rgba(13,27,42,0.05) 0%, transparent 60%);
    font-family: 'EB Garamond', Georgia, serif;
    color: var(--text);
    min-height: 100vh;
    padding: 2rem 1rem 4rem;
  }

  .page-wrapper {
    max-width: 900px;
    margin: 0 auto;
  }

  /* ── HEADER ─────────────────────────────────────── */
  .permit-header {
    background: var(--header-bg);
    color: #fff;
    border-radius: 4px 4px 0 0;
    padding: 2rem 2.5rem 1.5rem;
    display: grid;
    grid-template-columns: 64px 1fr 64px;
    align-items: center;
    gap: 1rem;
    border-bottom: 3px solid var(--gold);
  }

  .permit-header img {
    width: 56px; height: 56px;
    border-radius: 50%;
    border: 2px solid var(--gold);
    object-fit: cover;
  }

  .header-seal-placeholder {
    width: 56px; height: 56px;
    border-radius: 50%;
    border: 2px solid var(--gold);
    background: rgba(201,168,76,0.15);
    display: flex; align-items: center; justify-content: center;
    font-size: 10px; color: var(--gold); text-align: center; line-height: 1.2;
    font-family: 'Source Code Pro', monospace;
  }

  .header-center { text-align: center; }
  .header-center .republic {
    font-size: .85rem; color: rgba(255,255,255,0.7); letter-spacing:.08em;
  }
  .header-center .lgu {
    font-size: 1rem; color: var(--gold-light); font-weight: 600; margin-top:2px;
  }
  .header-center .office {
    font-size: .8rem; color: rgba(255,255,255,0.55); letter-spacing:.06em; margin-top:1px;
  }
  .header-center .form-title {
    font-size: 1.8rem; font-weight: 600; color: #fff;
    letter-spacing: .04em; margin-top: .5rem;
    border-top: 1px solid rgba(201,168,76,0.4);
    padding-top: .5rem;
  }
  .header-center .form-subtitle {
    font-size: .78rem; font-family: 'Source Code Pro', monospace;
    color: var(--gold); letter-spacing: .1em; margin-top: 2px;
  }

  /* ── FORM BODY ───────────────────────────────────── */
  .form-body {
    background: var(--paper);
    border: 1px solid var(--border);
    border-top: none;
    border-radius: 0 0 4px 4px;
    padding: 0 0 2rem;
  }

  /* Alert messages */
  .alert {
    margin: 1.5rem 2rem 0;
    padding: .85rem 1.2rem;
    border-radius: 3px;
    font-size: .9rem;
  }
  .alert-success {
    background: #f0faf0; border: 1px solid #5a9a5a; color: #2d5a2d;
  }
  .alert-error {
    background: #fdf0f0; border: 1px solid #c06060; color: var(--red);
  }
  .alert ul { margin-top: .4rem; padding-left: 1.2rem; }

  /* Reference numbers bar */
  .ref-bar {
    background: var(--section-bg);
    border-bottom: 1px solid var(--border);
    padding: 1rem 2rem;
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1rem;
  }

  /* Sections */
  .section {
    padding: 1.2rem 2rem 1rem;
    border-bottom: 1px solid var(--border);
  }
  .section:last-child { border-bottom: none; }

  .section-label {
    font-family: 'Source Code Pro', monospace;
    font-size: .7rem;
    font-weight: 600;
    letter-spacing: .12em;
    color: var(--muted);
    text-transform: uppercase;
    background: var(--header-bg);
    color: var(--gold);
    display: inline-block;
    padding: 2px 10px;
    border-radius: 2px;
    margin-bottom: 1rem;
  }

  /* Grid helpers */
  .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: .9rem; }
  .grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: .9rem; }
  .grid-4 { display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: .9rem; }
  .col-span-2 { grid-column: span 2; }
  .col-span-3 { grid-column: span 3; }
  .col-span-4 { grid-column: span 4; }

  /* Field */
  .field { display: flex; flex-direction: column; gap: 4px; }
  .field label {
    font-size: .72rem;
    font-family: 'Source Code Pro', monospace;
    letter-spacing: .05em;
    color: var(--muted);
    text-transform: uppercase;
  }
  .field input,
  .field select,
  .field textarea {
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 2px;
    padding: .45rem .65rem;
    font-family: 'EB Garamond', serif;
    font-size: .95rem;
    color: var(--text);
    transition: border-color .15s, box-shadow .15s;
    width: 100%;
  }
  .field input:focus,
  .field select:focus,
  .field textarea:focus {
    outline: none;
    border-color: var(--gold);
    box-shadow: 0 0 0 3px rgba(201,168,76,0.18);
  }
  .field textarea { resize: vertical; min-height: 70px; }
  .field input.error, .field select.error { border-color: var(--red); }

  /* Checkboxes */
  .check-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: .5rem .8rem;
    margin-top: .5rem;
  }
  .check-item {
    display: flex; align-items: flex-start; gap: .45rem; cursor: pointer;
  }
  .check-item input[type="checkbox"] {
    width: 15px; height: 15px; min-width: 15px;
    accent-color: var(--navy);
    margin-top: 3px; cursor: pointer;
  }
  .check-item span {
    font-size: .88rem;
    line-height: 1.35;
    color: var(--text);
  }
  .check-item input[type="text"] {
    margin-top: .2rem;
    width: 100%;
    font-size: .82rem;
    padding: .25rem .45rem;
    border: 1px solid var(--border);
    border-radius: 2px;
    background: #fff;
  }

  /* Two-column section layout */
  .section-half-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0;
    border-bottom: 1px solid var(--border);
  }
  .section-half { padding: 1.2rem 2rem 1rem; }
  .section-half:first-child { border-right: 1px solid var(--border); }

  /* Signature block */
  .sig-block { margin-top: .8rem; }
  .sig-line {
    border-bottom: 1px solid var(--text);
    height: 36px; margin-bottom: 4px;
  }
  .sig-caption {
    text-align: center;
    font-size: .78rem;
    font-family: 'Source Code Pro', monospace;
    color: var(--muted);
    letter-spacing: .04em;
  }

  /* Submit area */
  .submit-area {
    padding: 1.5rem 2rem 0;
    display: flex;
    justify-content: flex-end;
    gap: 1rem;
    align-items: center;
  }

  .btn-reset {
    font-family: 'Source Code Pro', monospace;
    font-size: .8rem;
    letter-spacing: .08em;
    padding: .6rem 1.5rem;
    border: 1px solid var(--border);
    border-radius: 2px;
    background: transparent;
    color: var(--muted);
    cursor: pointer;
    transition: background .15s, color .15s;
  }
  .btn-reset:hover { background: var(--border); color: var(--text); }

  .btn-submit {
    font-family: 'Source Code Pro', monospace;
    font-size: .85rem;
    font-weight: 600;
    letter-spacing: .1em;
    text-transform: uppercase;
    padding: .7rem 2.2rem;
    background: var(--navy);
    color: var(--gold-light);
    border: none;
    border-radius: 2px;
    cursor: pointer;
    transition: background .15s, transform .1s;
    box-shadow: 0 2px 8px rgba(13,27,42,0.25);
  }
  .btn-submit:hover { background: #162740; transform: translateY(-1px); }
  .btn-submit:active { transform: translateY(0); }

  .form-note {
    font-size: .78rem; color: var(--muted);
    font-family: 'Source Code Pro', monospace;
    padding: .8rem 2rem 0;
  }

  /* NBC form number */
  .nbc-no {
    font-family: 'Source Code Pro', monospace;
    font-size: .72rem;
    color: var(--muted);
    letter-spacing: .06em;
    padding: .6rem 2rem;
    background: var(--section-bg);
    border-bottom: 1px solid var(--border);
  }

  @media (max-width: 640px) {
    .permit-header { grid-template-columns: 48px 1fr; }
    .header-seal-placeholder:last-child { display: none; }
    .header-center .form-title { font-size: 1.3rem; }
    .grid-2, .grid-3, .grid-4 { grid-template-columns: 1fr; }
    .col-span-2, .col-span-3, .col-span-4 { grid-column: span 1; }
    .check-grid { grid-template-columns: 1fr 1fr; }
    .section-half-grid { grid-template-columns: 1fr; }
    .section-half:first-child { border-right: none; border-bottom: 1px solid var(--border); }
    .ref-bar { grid-template-columns: 1fr; }
    .section, .section-half { padding: 1rem 1rem .8rem; }
    .submit-area { padding: 1.2rem 1rem 0; flex-direction: column; align-items: stretch; }
    .btn-submit, .btn-reset { text-align: center; }
  }
</style>
</head>
<body>
<div class="page-wrapper">

<div class="permit-header">
  <div class="header-seal-placeholder">SEAL<br>PONTEVEDRA</div>
  <div class="header-center">
    <div class="republic">Republic of the Philippines</div>
    <div class="lgu">Municipality of Pontevedra &mdash; Province of Negros Occidental</div>
    <div class="office">Office of the Building Official</div>
    <div class="form-title">Civil / Structural Permit</div>
    <div class="form-subtitle">NBC Form No. A-05</div>
  </div>
  <div class="header-seal-placeholder">BAGONG<br>PILIPINAS</div>
</div>

<div class="form-body">

  <?php if ($success): ?>
  <div class="alert alert-success">
    ✓ Application submitted successfully. Please keep your application number for reference.
  </div>
  <?php elseif (!empty($errors)): ?>
  <div class="alert alert-error">
    <strong>Please correct the following:</strong>
    <ul><?php foreach ($errors as $e) echo "<li>".htmlspecialchars($e)."</li>"; ?></ul>
  </div>
  <?php endif; ?>

  <form method="POST" action="" novalidate>

    <!-- Reference Numbers -->
    <div class="ref-bar">
      <div class="field">
        <label>Application No.</label>
        <input type="text" name="application_no" value="<?= htmlspecialchars($_POST['application_no'] ?? '') ?>" placeholder="e.g. 2025-0001">
      </div>
      <div class="field">
        <label>C/SP No.</label>
        <input type="text" name="csp_no" value="<?= htmlspecialchars($_POST['csp_no'] ?? '') ?>">
      </div>
      <div class="field">
        <label>Building Permit No.</label>
        <input type="text" name="building_permit_no" value="<?= htmlspecialchars($_POST['building_permit_no'] ?? '') ?>">
      </div>
    </div>

    <!-- BOX 1: Owner / Applicant -->
    <div class="section">
      <span class="section-label">Box 1 — Owner / Applicant</span>
      <div class="grid-4">
        <div class="field col-span-2">
          <label>Last Name <span style="color:var(--red)">*</span></label>
          <input type="text" name="last_name" value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>" required class="<?= in_array('Last name is required.', $errors) ? 'error' : '' ?>">
        </div>
        <div class="field">
          <label>First Name <span style="color:var(--red)">*</span></label>
          <input type="text" name="first_name" value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>" required class="<?= in_array('First name is required.', $errors) ? 'error' : '' ?>">
        </div>
        <div class="field">
          <label>M.I.</label>
          <input type="text" name="middle_initial" maxlength="3" value="<?= htmlspecialchars($_POST['middle_initial'] ?? '') ?>">
        </div>
        <div class="field col-span-2">
          <label>TIN</label>
          <input type="text" name="tin" placeholder="000-000-000-000" value="<?= htmlspecialchars($_POST['tin'] ?? '') ?>">
        </div>
        <div class="field col-span-2">
          <label>For Construction Owned by an Enterprise</label>
          <input type="text" name="enterprise_name" value="<?= htmlspecialchars($_POST['enterprise_name'] ?? '') ?>">
        </div>
        <div class="field col-span-2">
          <label>Form of Ownership</label>
          <select name="form_of_ownership">
            <option value="">— Select —</option>
            <option value="Single Proprietorship" <?= ($_POST['form_of_ownership'] ?? '') === 'Single Proprietorship' ? 'selected' : '' ?>>Single Proprietorship</option>
            <option value="Partnership" <?= ($_POST['form_of_ownership'] ?? '') === 'Partnership' ? 'selected' : '' ?>>Partnership</option>
            <option value="Corporation" <?= ($_POST['form_of_ownership'] ?? '') === 'Corporation' ? 'selected' : '' ?>>Corporation</option>
            <option value="Cooperative" <?= ($_POST['form_of_ownership'] ?? '') === 'Cooperative' ? 'selected' : '' ?>>Cooperative</option>
            <option value="Government" <?= ($_POST['form_of_ownership'] ?? '') === 'Government' ? 'selected' : '' ?>>Government</option>
          </select>
        </div>
        <div class="field col-span-4">
          <label>Use or Character of Occupancy</label>
          <input type="text" name="use_of_occupancy" value="<?= htmlspecialchars($_POST['use_of_occupancy'] ?? '') ?>">
        </div>
      </div>

      <div class="grid-4" style="margin-top:.9rem">
        <div class="field col-span-2">
          <label>Address — No. &amp; Street <span style="color:var(--red)">*</span></label>
          <input type="text" name="address_street" value="<?= htmlspecialchars($_POST['address_street'] ?? '') ?>" required class="<?= in_array('Address street is required.', $errors) ? 'error' : '' ?>">
        </div>
        <div class="field">
          <label>Barangay</label>
          <input type="text" name="address_barangay" value="<?= htmlspecialchars($_POST['address_barangay'] ?? '') ?>">
        </div>
        <div class="field">
          <label>City / Municipality</label>
          <input type="text" name="address_city" value="<?= htmlspecialchars($_POST['address_city'] ?? '') ?>">
        </div>
        <div class="field">
          <label>ZIP Code</label>
          <input type="text" name="address_zip" maxlength="4" value="<?= htmlspecialchars($_POST['address_zip'] ?? '') ?>">
        </div>
        <div class="field col-span-3">
          <label>Telephone No.</label>
          <input type="tel" name="telephone" value="<?= htmlspecialchars($_POST['telephone'] ?? '') ?>">
        </div>
      </div>
    </div>

    <!-- Location of Construction -->
    <div class="section">
      <span class="section-label">Location of Construction</span>
      <div class="grid-4">
        <div class="field">
          <label>Lot No.</label>
          <input type="text" name="lot_no" value="<?= htmlspecialchars($_POST['lot_no'] ?? '') ?>">
        </div>
        <div class="field">
          <label>Block No.</label>
          <input type="text" name="blk_no" value="<?= htmlspecialchars($_POST['blk_no'] ?? '') ?>">
        </div>
        <div class="field">
          <label>TCT No.</label>
          <input type="text" name="tct_no" value="<?= htmlspecialchars($_POST['tct_no'] ?? '') ?>">
        </div>
        <div class="field">
          <label>Tax Dec. No.</label>
          <input type="text" name="tax_dec_no" value="<?= htmlspecialchars($_POST['tax_dec_no'] ?? '') ?>">
        </div>
        <div class="field col-span-2">
          <label>Street</label>
          <input type="text" name="loc_street" value="<?= htmlspecialchars($_POST['loc_street'] ?? '') ?>">
        </div>
        <div class="field">
          <label>Barangay</label>
          <input type="text" name="loc_barangay" value="<?= htmlspecialchars($_POST['loc_barangay'] ?? '') ?>">
        </div>
        <div class="field">
          <label>City / Municipality</label>
          <input type="text" name="loc_city" value="<?= htmlspecialchars($_POST['loc_city'] ?? '') ?>">
        </div>
      </div>
    </div>

    <!-- Scope of Work -->
    <div class="section">
      <span class="section-label">Scope of Work</span>
      <div class="check-grid">
        <?php
        $scopeItems = [
          'New Construction', 'Renovation', 'Raising', 'Erection', 'Conversion',
          'Demolition', 'Addition', 'Repair', 'Accessory Building/Structure',
          'Alteration', 'Moving', 'Others'
        ];
        $selectedScope = $_POST['scope_of_work'] ?? [];
        foreach ($scopeItems as $item):
          $key = strtolower(str_replace([' ', '/'], ['_', '_'], $item));
        ?>
        <label class="check-item">
          <input type="checkbox" name="scope_of_work[]" value="<?= htmlspecialchars($item) ?>"
            <?= in_array($item, (array)$selectedScope) ? 'checked' : '' ?>>
          <span><?= htmlspecialchars($item) ?></span>
        </label>
        <?php endforeach; ?>
      </div>
      <?php if (in_array('Others', (array)$selectedScope)): ?>
      <div class="field" style="margin-top:.8rem; max-width:400px">
        <label>Others — Specify</label>
        <input type="text" name="scope_others_specify" value="<?= htmlspecialchars($_POST['scope_others_specify'] ?? '') ?>">
      </div>
      <?php endif; ?>
    </div>

    <!-- BOX 2: Nature of Civil/Structural Works -->
    <div class="section">
      <span class="section-label">Box 2 — Nature of Civil / Structural Works</span>
      <?php
      $workItems = [
        'Staking', 'Erection/Lifting', 'Prestress Works',
        'Excavation', 'Concrete Framing', 'Materials Testing',
        'Soil Stabilization', 'Structural Steel Framing', 'Steel Works',
        'Piling Works', 'Slabs', 'Tanks',
        'Foundation', 'Walls', 'Others'
      ];
      $selectedWork = $_POST['nature_of_works'] ?? [];
      ?>
      <div class="check-grid">
        <?php foreach ($workItems as $item): ?>
        <label class="check-item">
          <input type="checkbox" name="nature_of_works[]" value="<?= htmlspecialchars($item) ?>"
            <?= in_array($item, (array)$selectedWork) ? 'checked' : '' ?>>
          <span><?= htmlspecialchars($item) ?></span>
        </label>
        <?php endforeach; ?>
      </div>
      <?php if (in_array('Others', (array)$selectedWork)): ?>
      <div class="field" style="margin-top:.8rem; max-width:400px">
        <label>Others — Specify</label>
        <input type="text" name="work_others_specify" value="<?= htmlspecialchars($_POST['work_others_specify'] ?? '') ?>">
      </div>
      <?php endif; ?>
      <div class="field" style="margin-top:.9rem">
        <label>Prepared By</label>
        <input type="text" name="prepared_by" value="<?= htmlspecialchars($_POST['prepared_by'] ?? '') ?>">
      </div>
    </div>

    <!-- BOX 3 & 4 side by side -->
    <div class="section-half-grid">
      <!-- BOX 3 -->
      <div class="section-half">
        <span class="section-label">Box 3 — Design Professional</span>
        <div style="display:grid; gap:.7rem; margin-top:.2rem">
          <div class="field">
            <label>Civil Engineer (Design)</label>
            <input type="text" name="design_engineer_name" value="<?= htmlspecialchars($_POST['design_engineer_name'] ?? '') ?>">
          </div>
          <div class="field">
            <label>Address</label>
            <input type="text" name="design_engineer_address" value="<?= htmlspecialchars($_POST['design_engineer_address'] ?? '') ?>">
          </div>
          <div class="grid-2">
            <div class="field"><label>PRC No.</label><input type="text" name="design_prc_no" value="<?= htmlspecialchars($_POST['design_prc_no'] ?? '') ?>"></div>
            <div class="field"><label>Validity</label><input type="date" name="design_prc_validity" value="<?= htmlspecialchars($_POST['design_prc_validity'] ?? '') ?>"></div>
            <div class="field"><label>PTR No.</label><input type="text" name="design_ptr_no" value="<?= htmlspecialchars($_POST['design_ptr_no'] ?? '') ?>"></div>
            <div class="field"><label>Date Issued</label><input type="date" name="design_ptr_date" value="<?= htmlspecialchars($_POST['design_ptr_date'] ?? '') ?>"></div>
            <div class="field"><label>Issued At</label><input type="text" name="design_issued_at" value="<?= htmlspecialchars($_POST['design_issued_at'] ?? '') ?>"></div>
            <div class="field"><label>TIN</label><input type="text" name="design_tin" value="<?= htmlspecialchars($_POST['design_tin'] ?? '') ?>"></div>
          </div>
          <div class="field"><label>Date Signed</label><input type="date" name="design_date_signed" value="<?= htmlspecialchars($_POST['design_date_signed'] ?? '') ?>"></div>
        </div>
      </div>

      <!-- BOX 4 -->
      <div class="section-half">
        <span class="section-label">Box 4 — Supervisor / Sanitary Works</span>
        <div style="display:grid; gap:.7rem; margin-top:.2rem">
          <div class="field">
            <label>Civil Engineer (Supervisor)</label>
            <input type="text" name="supv_engineer_name" value="<?= htmlspecialchars($_POST['supv_engineer_name'] ?? '') ?>">
          </div>
          <div class="field">
            <label>Address</label>
            <input type="text" name="supv_engineer_address" value="<?= htmlspecialchars($_POST['supv_engineer_address'] ?? '') ?>">
          </div>
          <div class="grid-2">
            <div class="field"><label>PRC No.</label><input type="text" name="supv_prc_no" value="<?= htmlspecialchars($_POST['supv_prc_no'] ?? '') ?>"></div>
            <div class="field"><label>Validity</label><input type="date" name="supv_prc_validity" value="<?= htmlspecialchars($_POST['supv_prc_validity'] ?? '') ?>"></div>
            <div class="field"><label>PTR No.</label><input type="text" name="supv_ptr_no" value="<?= htmlspecialchars($_POST['supv_ptr_no'] ?? '') ?>"></div>
            <div class="field"><label>Date Issued</label><input type="date" name="supv_ptr_date" value="<?= htmlspecialchars($_POST['supv_ptr_date'] ?? '') ?>"></div>
            <div class="field"><label>Issued At</label><input type="text" name="supv_issued_at" value="<?= htmlspecialchars($_POST['supv_issued_at'] ?? '') ?>"></div>
            <div class="field"><label>TIN</label><input type="text" name="supv_tin" value="<?= htmlspecialchars($_POST['supv_tin'] ?? '') ?>"></div>
          </div>
          <div class="field"><label>Date Signed</label><input type="date" name="supv_date_signed" value="<?= htmlspecialchars($_POST['supv_date_signed'] ?? '') ?>"></div>
        </div>
      </div>
    </div>

    <!-- BOX 5 & 6 side by side -->
    <div class="section-half-grid">
      <!-- BOX 5: Building Owner -->
      <div class="section-half">
        <span class="section-label">Box 5 — Building Owner</span>
        <div style="display:grid; gap:.7rem; margin-top:.2rem">
          <div class="field">
            <label>Full Name</label>
            <input type="text" name="bldg_owner_name" value="<?= htmlspecialchars($_POST['bldg_owner_name'] ?? '') ?>">
          </div>
          <div class="field">
            <label>Address</label>
            <input type="text" name="bldg_owner_address" value="<?= htmlspecialchars($_POST['bldg_owner_address'] ?? '') ?>">
          </div>
          <div class="grid-3">
            <div class="field"><label>CTC No.</label><input type="text" name="bldg_ctc_no" value="<?= htmlspecialchars($_POST['bldg_ctc_no'] ?? '') ?>"></div>
            <div class="field"><label>Date Issued</label><input type="date" name="bldg_ctc_date" value="<?= htmlspecialchars($_POST['bldg_ctc_date'] ?? '') ?>"></div>
            <div class="field"><label>Place Issued</label><input type="text" name="bldg_ctc_place" value="<?= htmlspecialchars($_POST['bldg_ctc_place'] ?? '') ?>"></div>
          </div>
          <div class="field"><label>Date Signed</label><input type="date" name="bldg_owner_date_signed" value="<?= htmlspecialchars($_POST['bldg_owner_date_signed'] ?? '') ?>"></div>
        </div>
      </div>

      <!-- BOX 6: Lot Owner -->
      <div class="section-half">
        <span class="section-label">Box 6 — Lot Owner (Consent)</span>
        <div style="display:grid; gap:.7rem; margin-top:.2rem">
          <div class="field">
            <label>Full Name</label>
            <input type="text" name="lot_owner_name" value="<?= htmlspecialchars($_POST['lot_owner_name'] ?? '') ?>">
          </div>
          <div class="field">
            <label>Address</label>
            <input type="text" name="lot_owner_address" value="<?= htmlspecialchars($_POST['lot_owner_address'] ?? '') ?>">
          </div>
          <div class="grid-3">
            <div class="field"><label>CTC No.</label><input type="text" name="lot_ctc_no" value="<?= htmlspecialchars($_POST['lot_ctc_no'] ?? '') ?>"></div>
            <div class="field"><label>Date Issued</label><input type="date" name="lot_ctc_date" value="<?= htmlspecialchars($_POST['lot_ctc_date'] ?? '') ?>"></div>
            <div class="field"><label>Place Issued</label><input type="text" name="lot_ctc_place" value="<?= htmlspecialchars($_POST['lot_ctc_place'] ?? '') ?>"></div>
          </div>
          <div class="field"><label>Date Signed</label><input type="date" name="lot_owner_date_signed" value="<?= htmlspecialchars($_POST['lot_owner_date_signed'] ?? '') ?>"></div>
        </div>
      </div>
    </div>

    <p class="form-note">Fields marked <span style="color:var(--red)">*</span> are required. All information must be printed legibly.</p>

    <div class="submit-area">
      <button type="reset" class="btn-reset">Reset Form</button>
      <button type="submit" class="btn-submit">Submit Application →</button>
    </div>

  </form>

  <div class="nbc-no">NBC Form No. A-05 &mdash; Republic Act No. 6541 (National Building Code of the Philippines)</div>
</div><!-- /.form-body -->
</div><!-- /.page-wrapper -->
</body>
</html>