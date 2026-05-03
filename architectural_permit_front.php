<?php
// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Process form data here
    $message = "Form submitted successfully!";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>NBC Form No. A-01 - Architectural Permit</title>
</head>
<body>

<form method="POST" action="">

    <p align="center"><strong>NBC FORM NO. A - 01</strong></p>
    <p align="center">Republic of the Philippines<br>
    Municipality of Pontevedra<br>
    Province of Negros Occidental</p>
    <p align="center"><strong>OFFICE OF BUILDING OFFICIAL</strong><br>
    <strong><big>ARCHITECTURAL PERMIT</big></strong></p>

    <table border="0" cellpadding="2" cellspacing="0" width="100%">
        <tr>
            <td width="33%">APPLICATION NO.: <input type="text" name="application_no" size="20"></td>
            <td width="33%">ARCHITECTURAL PERMIT NO.: <input type="text" name="permit_no" size="20"></td>
            <td width="34%">BUILDING PERMIT NO.: <input type="text" name="building_permit_no" size="20"></td>
        </tr>
    </table>

    <br>

    <!-- BOX 1 -->
    <table border="1" cellpadding="4" cellspacing="0" width="100%">
        <tr>
            <td colspan="4"><strong>BOX 1 (TO BE ACCOMPLISHED IN PRINT BY THE OWNER/APPLICANT)</strong></td>
        </tr>
        <tr>
            <td>OWNER/APPLICANT</td>
            <td>LAST NAME: <input type="text" name="last_name" size="20"></td>
            <td>FIRST NAME: <input type="text" name="first_name" size="20"></td>
            <td>M.I.: <input type="text" name="mi" size="3"> &nbsp; TIN: <input type="text" name="tin" size="15"></td>
        </tr>
        <tr>
            <td colspan="2">FOR CONSTRUCTION OWNED BY AN ENTERPRISE: <input type="text" name="enterprise" size="20"></td>
            <td>FORM OF OWNERSHIP: <input type="text" name="form_of_ownership" size="20"></td>
            <td>USE OR CHARACTER OF OCCUPANCY: <input type="text" name="occupancy" size="20"></td>
        </tr>
        <tr>
            <td colspan="4">
                ADDRESS: NO.: <input type="text" name="addr_no" size="5">
                STREET: <input type="text" name="addr_street" size="15">
                BARANGAY: <input type="text" name="addr_barangay" size="15">
                CITY/MUN.: <input type="text" name="addr_city" size="15">
                ZIP CODE: <input type="text" name="addr_zip" size="8">
                CONTACT NO./EMAIL ADDRESS: <input type="text" name="addr_contact" size="20">
            </td>
        </tr>
        <tr>
            <td colspan="4">
                LOCATION OF CONSTRUCTION:
                LOT NO.: <input type="text" name="lot_no" size="10">
                BLK NO.: <input type="text" name="blk_no" size="10">
                TCT NO.: <input type="text" name="tct_no" size="15">
                TAX DEC. NO.: <input type="text" name="tax_dec_no" size="15"><br>
                STREET: <input type="text" name="loc_street" size="20">
                BARANGAY: <input type="text" name="loc_barangay" size="20">
                CITY/MUNICIPALITY: <input type="text" name="loc_city" size="20">
            </td>
        </tr>
        <tr>
            <td colspan="4">
                <strong>SCOPE OF WORK</strong><br>
                <input type="checkbox" name="scope[]" value="new_construction"> NEW CONSTRUCTION &nbsp;&nbsp;
                <input type="checkbox" name="scope[]" value="renovation"> RENOVATION: <input type="text" name="renovation_desc" size="15"> &nbsp;&nbsp;
                <input type="checkbox" name="scope[]" value="raising"> RAISING: <input type="text" name="raising_desc" size="15"><br>
                <input type="checkbox" name="scope[]" value="erection"> ERECTION &nbsp;&nbsp;
                <input type="checkbox" name="scope[]" value="conversion"> CONVERSION: <input type="text" name="conversion_desc" size="15"> &nbsp;&nbsp;
                <input type="checkbox" name="scope[]" value="accessory"> ACCESSORY BUILDING/STRUCTURE: <input type="text" name="accessory_desc" size="15"><br>
                <input type="checkbox" name="scope[]" value="addition"> ADDITION &nbsp;&nbsp;
                <input type="checkbox" name="scope[]" value="repair"> REPAIR: <input type="text" name="repair_desc" size="15"> &nbsp;&nbsp;
                <input type="checkbox" name="scope[]" value="others"> OTHERS (Specify): <input type="text" name="scope_others" size="15"><br>
                <input type="checkbox" name="scope[]" value="alteration"> ALTERATION &nbsp;&nbsp;
                <input type="checkbox" name="scope[]" value="moving"> MOVING
            </td>
        </tr>
    </table>

    <br>

    <!-- BOX 2 -->
    <table border="1" cellpadding="4" cellspacing="0" width="100%">
        <tr>
            <td colspan="4"><strong>BOX 2 (TO BE ACCOMPLISHED BY THE DESIGN PROFESSIONAL)</strong></td>
        </tr>
        <tr>
            <td colspan="4">
                <strong>1. ARCHITECTURAL FACILITIES AND OTHER FEATURES PURSUANT TO BATAS PAMBANSA BILANG 344, REQUIRING CERTAIN BUILDINGS, INSTITUTIONS, ESTABLISHMENTS AND PUBLIC UTILITIES TO INSTALL FACILITIES AND OTHER DEVICES.</strong>
            </td>
        </tr>
        <tr>
            <td>
                <input type="checkbox" name="facilities[]" value="stairs"> STAIRS<br>
                <input type="checkbox" name="facilities[]" value="walkways"> WALKWAYS<br>
                <input type="checkbox" name="facilities[]" value="corridors"> CORRIDORS<br>
                <input type="checkbox" name="facilities[]" value="doors"> DOORS, ENTRANCES &amp; THRESHOLDS
            </td>
            <td>
                <input type="checkbox" name="facilities[]" value="washrooms"> WASH ROOMS AND TOILETS<br>
                <input type="checkbox" name="facilities[]" value="lifts"> LIFTS/ELEVATORS<br>
                <input type="checkbox" name="facilities[]" value="ramps"> RAMPS<br>
                <input type="checkbox" name="facilities[]" value="parking"> PARKING AREAS
            </td>
            <td>
                <input type="checkbox" name="facilities[]" value="switches"> SWITCHES, CONTROLS, BUZZERS<br>
                <input type="checkbox" name="facilities[]" value="handrails"> HANDRAILS<br>
                <input type="checkbox" name="facilities[]" value="thresholds"> THRESHOLDS<br>
                <input type="checkbox" name="facilities[]" value="floor_finishes"> FLOOR FINISHES
            </td>
            <td>
                <input type="checkbox" name="facilities[]" value="drinking_fountains"> DRINKING FOUNTAINS<br>
                <input type="checkbox" name="facilities[]" value="public_telephones"> PUBLIC TELEPHONES<br>
                <input type="checkbox" name="facilities[]" value="seating"> SEATING ACCOMMODATIONS<br>
                <input type="checkbox" name="facilities[]" value="others_fac"> OTHERS (Specify): <input type="text" name="facilities_others" size="10">
            </td>
        </tr>
        <tr>
            <td colspan="2" valign="top">
                <strong>2. PERCENTAGE OF SITE OCCUPANCY</strong><br><br>
                PERCENTAGE OF BUILDING FOOTPRINT: <input type="text" name="pct_footprint" size="5"> %<br>
                PERCENTAGE OF IMPERVIOUS SURFACE AREA: <input type="text" name="pct_impervious" size="5"> %<br>
                PERCENTAGE OF UNPAVED SURFACE AREA: <input type="text" name="pct_unpaved" size="5"> %<br>
                OTHERS (Specify): <input type="text" name="pct_others" size="20">
            </td>
            <td colspan="2" valign="top">
                <strong>3. CONFORMANCE TO FIRE CODE OF THE PHILIPPINES (P.D. 1185)</strong><br><br>
                <input type="checkbox" name="fire[]" value="exit_doors"> NUMBER AND WIDTH OF EXIT DOORS &nbsp;
                <input type="checkbox" name="fire[]" value="fire_walls"> FIRE WALLS &nbsp;
                <input type="checkbox" name="fire[]" value="fire_others"> OTHERS (Specify): <input type="text" name="fire_others" size="10"><br>
                <input type="checkbox" name="fire[]" value="corridors_width"> WIDTH OF CORRIDORS &nbsp;
                <input type="checkbox" name="fire[]" value="fire_fighting"> FIRE FIGHTING AND SAFETY FACILITIES<br>
                <input type="checkbox" name="fire[]" value="fire_exits_dist"> DISTANCE TO FIRE EXITS &nbsp;
                <input type="checkbox" name="fire[]" value="smoke_detectors"> SMOKE DETECTORS<br>
                <input type="checkbox" name="fire[]" value="public_street"> ACCESS TO PUBLIC STREET &nbsp;
                <input type="checkbox" name="fire[]" value="emergency_lights"> EMERGENCY LIGHTS
            </td>
        </tr>
    </table>

    <br>

    <!-- BOX 3 & BOX 4 -->
    <table border="1" cellpadding="4" cellspacing="0" width="100%">
        <tr>
            <td width="50%" valign="top">
                <strong>BOX 3</strong><br>
                DESIGN PROFESSIONAL, PLANS AND SPECIFICATION<br><br><br><br>
                <hr>
                ARCHITECT (Signed and Sealed Over Printed name)<br>
                Name: <input type="text" name="box3_architect_name" size="30"><br>
                Date: <input type="text" name="box3_date" size="15"><br><br>
                Address: <input type="text" name="box3_address" size="35"><br>
                IAPOA No.: <input type="text" name="box3_iapoa" size="15"> &nbsp; Validity: <input type="text" name="box3_iapoa_validity" size="15"><br>
                PRC No.: <input type="text" name="box3_prc" size="15"> &nbsp; Validity: <input type="text" name="box3_prc_validity" size="15"><br>
                PTR No.: <input type="text" name="box3_ptr" size="15"> &nbsp; Date Issued: <input type="text" name="box3_ptr_date" size="15"><br>
                Issued at: <input type="text" name="box3_issued_at" size="15"> &nbsp; TIN: <input type="text" name="box3_tin" size="15">
            </td>
            <td width="50%" valign="top">
                <strong>BOX 4</strong><br>
                SUPERVISOR / IN-CHARGE OF ARCHITECTURAL WORKS<br><br><br><br>
                <hr>
                ARCHITECT (Signed and Sealed Over Printed name)<br>
                Name: <input type="text" name="box4_architect_name" size="30"><br>
                Date: <input type="text" name="box4_date" size="15"><br><br>
                Address: <input type="text" name="box4_address" size="35"><br>
                IAPOA No.: <input type="text" name="box4_iapoa" size="15"> &nbsp; Validity: <input type="text" name="box4_iapoa_validity" size="15"><br>
                PRC No.: <input type="text" name="box4_prc" size="15"> &nbsp; Validity: <input type="text" name="box4_prc_validity" size="15"><br>
                PTR No.: <input type="text" name="box4_ptr" size="15"> &nbsp; Date Issued: <input type="text" name="box4_ptr_date" size="15"><br>
                Issued at: <input type="text" name="box4_issued_at" size="15"> &nbsp; TIN: <input type="text" name="box4_tin" size="15">
            </td>
        </tr>
    </table>

    <br>

    <!-- BOX 5 & BOX 6 -->
    <table border="1" cellpadding="4" cellspacing="0" width="100%">
        <tr>
            <td width="50%" valign="top">
                <strong>BOX 5</strong><br>
                BUILDING OWNER<br><br><br><br>
                <hr>
                (Signature over Printed name)<br>
                Name: <input type="text" name="box5_owner_name" size="30"><br>
                Date: <input type="text" name="box5_date" size="15"><br><br>
                Address: <input type="text" name="box5_address" size="35"><br>
                C.T.C. No.: <input type="text" name="box5_ctc" size="15">
                &nbsp; Date Issued: <input type="text" name="box5_ctc_date" size="12">
                &nbsp; Place Issued: <input type="text" name="box5_ctc_place" size="12">
            </td>
            <td width="50%" valign="top">
                <strong>BOX 6</strong><br>
                WITH MY CONSENT: LOT OWNER<br><br><br><br>
                <hr>
                (Signature over Printed name)<br>
                Name: <input type="text" name="box6_owner_name" size="30"><br>
                Date: <input type="text" name="box6_date" size="15"><br><br>
                Address: <input type="text" name="box6_address" size="35"><br>
                C.T.C. No.: <input type="text" name="box6_ctc" size="15">
                &nbsp; Date Issued: <input type="text" name="box6_ctc_date" size="12">
                &nbsp; Place Issued: <input type="text" name="box6_ctc_place" size="12">
            </td>
        </tr>
    </table>

    <br>
    <p><strong>NOTE:</strong> THIS PERMIT MAY BE CANCELLED OR REVOKED PURSUANT TO SECTIONS 305 AND 306 OF THE "NATIONAL BUILDING CODE".</p>

    <br>
    <input type="submit" value="Submit">
    <input type="reset" value="Reset">

</form>

<?php if (isset($message)): ?>
    <p><strong><?php echo htmlspecialchars($message); ?></strong></p>
<?php endif; ?>

</body>
</html>
