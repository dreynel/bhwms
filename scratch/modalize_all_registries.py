import os
import re

print("Starting Full Modular & Modalization Overhaul across all registries...")

def replace_in_file(path, old_text, new_text):
    with open(path, 'r', encoding='utf-8') as f:
        content = f.read()

    if old_text in content:
        content = content.replace(old_text, new_text)
    elif old_text.replace('\r\n', '\n') in content.replace('\r\n', '\n'):
        content_norm = content.replace('\r\n', '\n')
        old_norm = old_text.replace('\r\n', '\n')
        new_norm = new_text.replace('\r\n', '\n')
        content = content_norm.replace(old_norm, new_norm)
    else:
        print(f"FAILED to find target in {path}")
        return False

    with open(path, 'w', encoding='utf-8') as f:
        f.write(content)
    print(f"SUCCESS: Updated {path}")
    return True

# =============================================================================
# 1. MODULE: RESIDENTS REGISTRY (residents/index.php)
# Add In-Person Clinical Profiling Modal + POST Handler + Button Wiring
# =============================================================================
res_path = r'd:\xampp\htdocs\BHWMS\residents\index.php'

res_post_target = """$search = trim($_GET['search'] ?? '');"""
res_post_replacement = """// Handle In-Place Clinical Profiling Modal Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'profile_resident') {
    if (!verify_csrf()) {
        die('Invalid CSRF token.');
    }
    $targetResId = (int)($_POST['resident_id'] ?? 0);
    $stmtCheck = $pdo->prepare("SELECT r.*, h.purok FROM residents r JOIN households h ON r.household_id = h.id WHERE r.id = ?");
    $stmtCheck->execute([$targetResId]);
    $resTarget = $stmtCheck->fetch();

    if ($resTarget) {
        if ($isBhw && !in_array($resTarget['purok'], $assignedZones)) {
            set_flash('error', 'Unauthorized: You are only permitted to profile residents in your assigned zone.');
        } else {
            $isPregnant = isset($_POST['is_pregnant']) ? 1 : 0;
            $isLactating = isset($_POST['is_lactating']) ? 1 : 0;
            $isInfant = isset($_POST['is_infant']) ? 1 : 0;
            $isSenior = isset($_POST['is_senior']) ? 1 : 0;
            $isPwd = isset($_POST['is_pwd']) ? 1 : 0;
            $hasHpn = isset($_POST['has_hypertension']) ? 1 : 0;
            $hasDm = isset($_POST['has_diabetes']) ? 1 : 0;
            $hasMal = isset($_POST['has_malnutrition']) ? 1 : 0;
            $immuStatus = trim($_POST['immunization_status'] ?? '');
            $notes = trim($_POST['medical_notes'] ?? '');

            if (empty($notes) || strpos($notes, 'Pending in-person clinical profiling') !== false) {
                $notes = "In-person clinical profiling conducted on " . date('M d, Y') . " by BHW " . $currentUser['name'] . ".";
            }

            $stmtUp = $pdo->prepare("
                UPDATE residents SET
                    is_pregnant = ?, is_lactating = ?, is_infant = ?,
                    is_senior = ?, is_pwd = ?, has_hypertension = ?,
                    has_diabetes = ?, has_malnutrition = ?,
                    immunization_status = ?, medical_notes = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmtUp->execute([
                $isPregnant, $isLactating, $isInfant,
                $isSenior, $isPwd, $hasHpn,
                $hasDm, $hasMal,
                $immuStatus, $notes,
                $targetResId
            ]);

            log_audit('RESIDENT_PROFILED', 'residents', $targetResId, "In-place modal clinical profiling completed for {$resTarget['first_name']} {$resTarget['last_name']} by BHW {$currentUser['name']}");
            set_flash('success', "Resident {$resTarget['first_name']} {$resTarget['last_name']} clinically profiled and saved successfully!");
            redirect('residents/index.php');
        }
    }
}

$search = trim($_GET['search'] ?? '');"""
replace_in_file(res_path, res_post_target, res_post_replacement)

# Wire the button to open #profileResidentModal
res_btn_target = """                                        <?php if (strpos($r['medical_notes'] ?? '', 'Pending in-person clinical profiling') !== false && ($canProfile && (!$isBhw || in_array($r['purok'], $assignedZones)))): ?>
                                            <a href="<?= base_url('residents/edit.php?id=' . $r['id'] . '&profiling=1') ?>" class="btn btn-sm btn-warning py-1 px-2.5 text-slate-900 font-semibold shadow-2xs" title="Complete In-Person Health Profiling">
                                                <i class="fa-solid fa-clipboard-user me-1"></i> Profile Resident
                                            </a>
                                        <?php endif; ?>"""

res_btn_replacement = """                                        <?php if (strpos($r['medical_notes'] ?? '', 'Pending in-person clinical profiling') !== false && ($canProfile && (!$isBhw || in_array($r['purok'], $assignedZones)))): ?>
                                            <button type="button" class="btn btn-sm btn-warning py-1 px-2.5 text-slate-900 font-semibold shadow-2xs js-modal-profile-btn"
                                                data-bs-toggle="modal"
                                                data-bs-target="#profileResidentModal"
                                                data-id="<?= $r['id'] ?>"
                                                data-name="<?= e($fullName) ?>"
                                                data-dob="<?= e($r['date_of_birth']) ?>"
                                                data-age="<?= $age ?>"
                                                data-sex="<?= e($r['sex']) ?>"
                                                data-purok="<?= e($r['purok']) ?>"
                                                data-hh="<?= e($r['household_number']) ?>"
                                                data-pregnant="<?= $r['is_pregnant'] ?>"
                                                data-lactating="<?= $r['is_lactating'] ?>"
                                                data-infant="<?= $r['is_infant'] ?>"
                                                data-senior="<?= $r['is_senior'] ?>"
                                                data-pwd="<?= $r['is_pwd'] ?>"
                                                data-hpn="<?= $r['has_hypertension'] ?>"
                                                data-dm="<?= $r['has_diabetes'] ?>"
                                                data-mal="<?= $r['has_malnutrition'] ?>"
                                                data-immu="<?= e($r['immunization_status'] ?? '') ?>"
                                                data-notes="<?= e($r['medical_notes'] ?? '') ?>"
                                                title="In-Person Clinical Health Profiling (Modal)">
                                                <i class="fa-solid fa-clipboard-user me-1"></i> Profile Resident
                                            </button>
                                        <?php endif; ?>"""
replace_in_file(res_path, res_btn_target, res_btn_replacement)

# Add #profileResidentModal before the script in residents/index.php
res_modal_target = """<script>
// Modular JavaScript event binding for Quick View Resident Profile"""

res_modal_replacement = """<!-- ======================================================= -->
<!-- MODAL 3: IN-PERSON CLINICAL HEALTH PROFILING (MODULAR)  -->
<!-- ======================================================= -->
<div class="modal fade" id="profileResidentModal" tabindex="-1" aria-labelledby="profileResidentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-xl rounded-2xl overflow-hidden">
            <div class="modal-header bg-amber-500 text-slate-950 p-3.5">
                <div class="d-flex align-items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-slate-950 text-amber-400 d-flex align-items-center justify-content-center flex-shrink-0">
                        <i class="fa-solid fa-clipboard-user"></i>
                    </div>
                    <div>
                        <h6 class="modal-title fw-bold mb-0 text-slate-950" id="profileResidentModalLabel">In-Person Clinical Health Profiling</h6>
                        <span class="text-xs text-slate-900 font-medium">BHW Field Clinical Survey & Bull; Barangay Pasil</span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form method="POST" action="<?= base_url('residents/index.php') ?>" class="p-4 text-xs">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="profile_resident">
                <input type="hidden" name="resident_id" id="prof_res_id" value="">

                <!-- Resident Identity Strip -->
                <div class="p-3 bg-amber-50 rounded-xl border border-amber-200 mb-3 text-xs text-amber-950 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <span class="text-[10px] text-amber-800 text-uppercase fw-bold d-block">Surveying Resident</span>
                        <h5 class="fw-bold mb-0 text-slate-900" id="prof_res_name">—</h5>
                        <span class="text-slate-600" id="prof_res_meta">—</span>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-amber-200 text-amber-900 border border-amber-300" id="prof_res_hh">—</span>
                        <div class="text-[11px] text-slate-600 font-semibold" id="prof_res_purok">—</div>
                    </div>
                </div>

                <!-- Vulnerabilities Checklist -->
                <div class="bg-light p-3 rounded-xl border mb-3">
                    <label class="form-label fw-bold text-dark text-uppercase d-block mb-2 text-[11px]">
                        <i class="fa-solid fa-notes-medical text-teal-700 me-1"></i> Check All Verified Health Vulnerabilities & Risk Conditions:
                    </label>
                    <div class="row g-2.5">
                        <div class="col-6 col-sm-3">
                            <div class="form-check p-2 bg-white rounded border">
                                <input class="form-check-input ms-0 me-2" type="checkbox" name="is_pregnant" id="prof_pregnant" value="1">
                                <label class="form-check-label text-pink-700 fw-bold" for="prof_pregnant">Pregnant</label>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="form-check p-2 bg-white rounded border">
                                <input class="form-check-input ms-0 me-2" type="checkbox" name="is_lactating" id="prof_lactating" value="1">
                                <label class="form-check-label text-pink-700 fw-bold" for="prof_lactating">Lactating</label>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="form-check p-2 bg-white rounded border">
                                <input class="form-check-input ms-0 me-2" type="checkbox" name="is_infant" id="prof_infant" value="1">
                                <label class="form-check-label text-info fw-bold" for="prof_infant">Infant (0-12m)</label>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="form-check p-2 bg-white rounded border">
                                <input class="form-check-input ms-0 me-2" type="checkbox" name="is_senior" id="prof_senior" value="1">
                                <label class="form-check-label text-warning-emphasis fw-bold" for="prof_senior">Senior (60+)</label>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="form-check p-2 bg-white rounded border">
                                <input class="form-check-input ms-0 me-2" type="checkbox" name="is_pwd" id="prof_pwd" value="1">
                                <label class="form-check-label text-purple-700 fw-bold" for="prof_pwd">PWD</label>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="form-check p-2 bg-white rounded border">
                                <input class="form-check-input ms-0 me-2" type="checkbox" name="has_hypertension" id="prof_hpn" value="1">
                                <label class="form-check-label text-danger fw-bold" for="prof_hpn">Hypertension</label>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="form-check p-2 bg-white rounded border">
                                <input class="form-check-input ms-0 me-2" type="checkbox" name="has_diabetes" id="prof_dm" value="1">
                                <label class="form-check-label text-danger fw-bold" for="prof_dm">Diabetes (DM)</label>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="form-check p-2 bg-white rounded border">
                                <input class="form-check-input ms-0 me-2" type="checkbox" name="has_malnutrition" id="prof_mal" value="1">
                                <label class="form-check-label text-orange-700 fw-bold" for="prof_mal">Malnutrition</label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Immunization Status / Vaccine Record</label>
                        <input type="text" name="immunization_status" id="prof_immu" placeholder="e.g. Fully Immunized Child (FIC), Pentavalent 2, COVID Booster" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Maintenance Meds / Clinical Survey Notes</label>
                        <textarea name="medical_notes" id="prof_notes" rows="2" placeholder="Record maintenance drugs (e.g. Amlodipine 5mg, Losartan, Metformin) or maternal checkup notes..." class="form-control form-control-sm"></textarea>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                    <button type="button" class="btn btn-light px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning px-4 text-slate-950 font-bold shadow-sm">
                        <i class="fa-solid fa-check-double me-1"></i> Save Verified Health Profile
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Modular JavaScript event binding for Quick View Resident Profile"""
replace_in_file(res_path, res_modal_target, res_modal_replacement)

# Add event listener for profiler modal in initResidentEvents
res_js_target = """    const quickViewButtons = document.querySelectorAll('.js-quick-view-res');"""
res_js_replacement = """    // In-person clinical profiling modal handler
    const profileButtons = document.querySelectorAll('.js-modal-profile-btn');
    profileButtons.forEach(btn => {
        btn.onclick = function () {
            document.getElementById('prof_res_id').value = this.getAttribute('data-id');
            document.getElementById('prof_res_name').textContent = this.getAttribute('data-name');
            document.getElementById('prof_res_meta').textContent = this.getAttribute('data-age') + ' yrs old • ' + this.getAttribute('data-sex') + ' • Born ' + this.getAttribute('data-dob');
            document.getElementById('prof_res_hh').textContent = this.getAttribute('data-hh');
            document.getElementById('prof_res_purok').textContent = this.getAttribute('data-purok');

            document.getElementById('prof_pregnant').checked = this.getAttribute('data-pregnant') === '1';
            document.getElementById('prof_lactating').checked = this.getAttribute('data-lactating') === '1';
            document.getElementById('prof_infant').checked = this.getAttribute('data-infant') === '1';
            document.getElementById('prof_senior').checked = this.getAttribute('data-senior') === '1';
            document.getElementById('prof_pwd').checked = this.getAttribute('data-pwd') === '1';
            document.getElementById('prof_hpn').checked = this.getAttribute('data-hpn') === '1';
            document.getElementById('prof_dm').checked = this.getAttribute('data-dm') === '1';
            document.getElementById('prof_mal').checked = this.getAttribute('data-mal') === '1';

            document.getElementById('prof_immu').value = this.getAttribute('data-immu') || '';
            const existingNotes = this.getAttribute('data-notes') || '';
            document.getElementById('prof_notes').value = existingNotes.includes('Pending in-person') ? '' : existingNotes;
        };
    });

    const quickViewButtons = document.querySelectorAll('.js-quick-view-res');"""
replace_in_file(res_path, res_js_target, res_js_replacement)

# =============================================================================
# 2. MODULE: HOUSEHOLDS REGISTRY (households/index.php)
# Add Edit Household Modal + POST Handler + In-Place Edit Trigger
# =============================================================================
hh_path = r'd:\xampp\htdocs\BHWMS\households\index.php'

hh_post_target = """$search = trim($_GET['search'] ?? '');"""
hh_post_replacement = """// Handle In-Place Edit Household Modal Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_household') {
    if (!verify_csrf()) {
        die('Invalid CSRF token.');
    }
    $targetHhId = (int)($_POST['household_id'] ?? 0);
    $stmtCheck = $pdo->prepare("SELECT * FROM households WHERE id = ?");
    $stmtCheck->execute([$targetHhId]);
    $hhTarget = $stmtCheck->fetch();

    if ($hhTarget) {
        if ($isBhw && !in_array($hhTarget['purok'], $assignedZones)) {
            set_flash('error', 'Unauthorized: You are only permitted to edit households in your assigned zone.');
        } else {
            $headName = trim($_POST['head_name'] ?? '');
            $address = trim($_POST['address_details'] ?? '');
            $toilet = trim($_POST['sanitary_toilet'] ?? '');
            $water = trim($_POST['water_source'] ?? '');
            $income = trim($_POST['income_bracket'] ?? '');
            $lat = !empty($_POST['latitude']) ? (float)$_POST['latitude'] : null;
            $lon = !empty($_POST['longitude']) ? (float)$_POST['longitude'] : null;

            $stmtUp = $pdo->prepare("
                UPDATE households SET
                    head_name = ?, address_details = ?, sanitary_toilet = ?,
                    water_source = ?, income_bracket = ?, latitude = ?, longitude = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmtUp->execute([$headName, $address, $toilet, $water, $income, $lat, $lon, $targetHhId]);

            log_audit('UPDATE_HOUSEHOLD', 'households', $targetHhId, "Updated household {$hhTarget['household_number']} via modal by {$currentUser['name']}");
            set_flash('success', "Household {$hhTarget['household_number']} details and GPS pin updated successfully!");
            redirect('households/index.php');
        }
    }
}

$search = trim($_GET['search'] ?? '');"""
replace_in_file(hh_path, hh_post_target, hh_post_replacement)

# Edit button in households table row
hh_row_target = """                                        <a href="<?= base_url('households/edit.php?id=' . $h['id']) ?>" class="btn btn-sm btn-outline-secondary py-1 px-2" title="Edit Household">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>"""

hh_row_replacement = """                                        <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2 js-edit-hh"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editHouseholdModal"
                                            data-id="<?= $h['id'] ?>"
                                            data-number="<?= e($h['household_number']) ?>"
                                            data-head="<?= e($h['head_name']) ?>"
                                            data-purok="<?= e($h['purok']) ?>"
                                            data-address="<?= e($h['address_details'] ?? '') ?>"
                                            data-toilet="<?= e($h['sanitary_toilet']) ?>"
                                            data-water="<?= e($h['water_source']) ?>"
                                            data-income="<?= e($h['income_bracket']) ?>"
                                            data-lat="<?= e($h['latitude'] ?? '') ?>"
                                            data-lng="<?= e($h['longitude'] ?? '') ?>"
                                            title="Edit Household (Modal)">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>"""
replace_in_file(hh_path, hh_row_target, hh_row_replacement)

# Add #editHouseholdModal before script in households/index.php
hh_modal_target = """<script>
// Modular JavaScript event binding for Quick View modal"""

hh_modal_replacement = """<!-- ========================================== -->
<!-- MODAL 3: EDIT HOUSEHOLD (MODULAR)          -->
<!-- ========================================== -->
<div class="modal fade" id="editHouseholdModal" tabindex="-1" aria-labelledby="editHouseholdModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-2xl overflow-hidden">
            <div class="modal-header bg-slate-900 text-white p-4">
                <div class="d-flex align-items-center gap-2">
                    <div class="w-8 h-8 rounded bg-white/20 d-flex align-items-center justify-content-center">
                        <i class="fa-solid fa-pen-to-square text-emerald-400"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold fs-6 mb-0" id="editHouseholdModalLabel">Edit Household Details & GPS Pin</h5>
                        <span id="eh_number_badge" class="badge bg-emerald-600 font-monospace text-xs">HH-PAS-000</span>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form method="POST" action="<?= base_url('households/index.php') ?>" class="p-4 text-xs">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_household">
                <input type="hidden" name="household_id" id="eh_id" value="">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Sitio / Zone</label>
                        <input type="text" id="eh_purok" readonly class="form-control bg-light">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Head of Family *</label>
                        <input type="text" name="head_name" id="eh_head_name" required class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-bold text-dark">Address Details / Street Landmark</label>
                        <input type="text" name="address_details" id="eh_address" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Sanitary Toilet Facility *</label>
                        <select name="sanitary_toilet" id="eh_toilet" required class="form-select">
                            <option value="Water-sealed Sanitary Toilet">Water-sealed Sanitary Toilet (Standard)</option>
                            <option value="Pour Flush Toilet">Pour Flush Toilet</option>
                            <option value="Pit Latrine">Pit Latrine</option>
                            <option value="No Toilet Facility">No Toilet Facility</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Clean Water Source *</label>
                        <select name="water_source" id="eh_water" required class="form-select">
                            <option value="Level III - Waterworks System">Level III - Waterworks System</option>
                            <option value="Level II - Communal Faucet">Level II - Communal Faucet</option>
                            <option value="Level I - Protected Well">Level I - Protected Well</option>
                            <option value="Unprotected Well / Spring">Unprotected Well / Spring</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Income Bracket *</label>
                        <select name="income_bracket" id="eh_income" required class="form-select">
                            <option value="Low-Income / NTHP">Low-Income / NTHP</option>
                            <option value="4Ps Beneficiary">4Ps Beneficiary</option>
                            <option value="Middle Class">Middle Class</option>
                            <option value="Upper Class">Upper Class</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">GPS Coordinates (Latitude, Longitude)</label>
                        <div class="input-group">
                            <input type="text" step="any" name="latitude" id="eh_lat" placeholder="Latitude" class="form-control font-monospace">
                            <input type="text" step="any" name="longitude" id="eh_lng" placeholder="Longitude" class="form-control font-monospace">
                            <button type="button" class="btn btn-outline-success" id="btnEditGetGps" title="Acquire Device GPS Pin">
                                <i class="fa-solid fa-crosshairs"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                    <button type="button" class="btn btn-light px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-lgu px-4">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Update Household
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Modular JavaScript event binding for Quick View modal"""
replace_in_file(hh_path, hh_modal_target, hh_modal_replacement)

# Wire the edit household modal in household JS
hh_js_target = """    const quickViewButtons = document.querySelectorAll('.js-quick-view-hh');"""
hh_js_replacement = """    // Edit Household Modal Handlers
    const editHhButtons = document.querySelectorAll('.js-edit-hh');
    editHhButtons.forEach(btn => {
        btn.onclick = function () {
            document.getElementById('eh_id').value = this.getAttribute('data-id');
            document.getElementById('eh_number_badge').textContent = this.getAttribute('data-number');
            document.getElementById('eh_head_name').value = this.getAttribute('data-head');
            document.getElementById('eh_purok').value = this.getAttribute('data-purok');
            document.getElementById('eh_address').value = this.getAttribute('data-address');
            document.getElementById('eh_toilet').value = this.getAttribute('data-toilet');
            document.getElementById('eh_water').value = this.getAttribute('data-water');
            document.getElementById('eh_income').value = this.getAttribute('data-income');
            document.getElementById('eh_lat').value = this.getAttribute('data-lat');
            document.getElementById('eh_lng').value = this.getAttribute('data-lng');
        };
    });

    const btnEditGetGps = document.getElementById('btnEditGetGps');
    if (btnEditGetGps && navigator.geolocation) {
        btnEditGetGps.onclick = function () {
            btnEditGetGps.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    document.getElementById('eh_lat').value = pos.coords.latitude.toFixed(7);
                    document.getElementById('eh_lng').value = pos.coords.longitude.toFixed(7);
                    btnEditGetGps.innerHTML = '<i class="fa-solid fa-check text-success"></i>';
                },
                function (err) {
                    alert('Unable to acquire GPS position: ' + err.message);
                    btnEditGetGps.innerHTML = '<i class="fa-solid fa-crosshairs"></i>';
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        };
    }

    const quickViewButtons = document.querySelectorAll('.js-quick-view-hh');"""
replace_in_file(hh_path, hh_js_target, hh_js_replacement)

# =============================================================================
# 3. MODULE: INVENTORY MANAGEMENT (inventory/index.php)
# Add #addItemModal and wire "+ Add New Item" button in header
# =============================================================================
inv_path = r'd:\xampp\htdocs\BHWMS\inventory\index.php'

# Replace header button with modal trigger
inv_btn_target = """        <div class="flex items-center space-x-2">
            <button type="button" class="btn btn-emerald-700 btn-sm text-white font-bold" data-bs-toggle="modal" data-bs-target="#dispenseModal">
                <i class="fa-solid fa-hand-holding-medical me-1"></i> Dispense Medicine
            </button>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#stockInModal">
                <i class="fa-solid fa-arrow-down me-1"></i> Stock In
            </button>
        </div>"""

inv_btn_replacement = """        <div class="flex items-center space-x-2">
            <button type="button" class="btn btn-primary btn-sm text-white font-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#addItemModal">
                <i class="fa-solid fa-plus me-1"></i> Add Item / Medicine
            </button>
            <button type="button" class="btn btn-emerald-700 btn-sm text-white font-bold shadow-sm" style="background-color: #15803d;" data-bs-toggle="modal" data-bs-target="#dispenseModal">
                <i class="fa-solid fa-hand-holding-medical me-1"></i> Dispense
            </button>
            <button type="button" class="btn btn-outline-secondary btn-sm shadow-sm" data-bs-toggle="modal" data-bs-target="#stockInModal">
                <i class="fa-solid fa-arrow-down me-1"></i> Stock In
            </button>
        </div>"""
replace_in_file(inv_path, inv_btn_target, inv_btn_replacement)

# Append #addItemModal before </main> or footer
inv_modal_target = """<?php include __DIR__ . '/../includes/footer.php'; ?>"""
inv_modal_replacement = """<!-- Modal 3: Add New Inventory Item Catalogue -->
<div class="modal fade" id="addItemModal" tabindex="-1" aria-labelledby="addItemModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="<?= base_url('inventory/index.php') ?>" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create_item">
            <div class="modal-header bg-slate-900 text-white">
                <h5 class="modal-title font-bold text-sm" id="addItemModalLabel">
                    <i class="fa-solid fa-box-medical text-emerald-400 me-2"></i> Register New Commodity / Medicine Catalogue
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 space-y-3 text-xs">
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label font-bold uppercase text-slate-600">Item / Medicine Name *</label>
                        <input type="text" name="item_name" required placeholder="e.g. Paracetamol 500mg, Amoxicillin 500mg" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label font-bold uppercase text-slate-600">Category *</label>
                        <select name="category" required class="form-select form-select-sm">
                            <option value="medicine" selected>Medicine / Tablet</option>
                            <option value="vaccine">Vaccine / Biological</option>
                            <option value="vitamin">Vitamins & Micronutrients</option>
                            <option value="first_aid">First Aid & Dressings</option>
                            <option value="sanitation">Sanitation Supplies</option>
                            <option value="equipment">Medical Equipment</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label font-bold uppercase text-slate-600">Dispensing Unit *</label>
                        <input type="text" name="unit" value="tablets" placeholder="tablets, vials, boxes" required class="form-control form-control-sm">
                    </div>
                </div>

                <div class="row g-2">
                    <div class="col-md-3">
                        <label class="form-label font-bold uppercase text-slate-600">Item Code (Optional)</label>
                        <input type="text" name="item_code" placeholder="Auto-generated if blank" class="form-control form-control-sm font-mono">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label font-bold uppercase text-slate-600">Initial Quantity</label>
                        <input type="number" name="initial_quantity" min="0" value="0" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label font-bold uppercase text-slate-600">Reorder Threshold *</label>
                        <input type="number" name="minimum_stock_level" min="1" value="20" required class="form-control form-control-sm">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label font-bold uppercase text-slate-600">Allocation Source</label>
                        <select name="source" class="form-select form-select-sm">
                            <option value="rhu_allocation" selected>RHU New Lucena Allocation</option>
                            <option value="doh_procured">DOH National Program</option>
                            <option value="lgu_procured">Barangay LGU Purchase</option>
                            <option value="donation">Donation / Medical Mission</option>
                        </select>
                    </div>
                </div>

                <div class="row g-2">
                    <div class="col-md-4">
                        <label class="form-label font-bold uppercase text-slate-600">Batch / Lot Number</label>
                        <input type="text" name="batch_number" placeholder="e.g. B-2026-X4" class="form-control form-control-sm font-mono">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label font-bold uppercase text-slate-600">Expiry Date</label>
                        <input type="date" name="expiry_date" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label font-bold uppercase text-slate-600">Storage Location</label>
                        <input type="text" name="storage_location" value="Health Station Medicine Cabinet" class="form-control form-control-sm">
                    </div>
                </div>

                <div>
                    <label class="form-label font-bold uppercase text-slate-600">Description / Dosage Instructions</label>
                    <textarea name="description" rows="2" placeholder="e.g. Standard antipyretic/analgesic. For fever and mild-to-moderate pain." class="form-control form-control-sm"></textarea>
                </div>
            </div>
            <div class="modal-footer bg-slate-50 border-t border-slate-200">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary font-semibold px-4"><i class="fa-solid fa-plus me-1"></i> Save to Catalogue</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>"""
replace_in_file(inv_path, inv_modal_target, inv_modal_replacement)

# =============================================================================
# 4. MODULE: VISIT LOGS (visit_logs/index.php)
# Add #logVisitModal + POST Handler + Direct Modal Trigger
# =============================================================================
vl_path = r'd:\xampp\htdocs\BHWMS\visit_logs\index.php'

# Add POST handler for visit log creation
vl_post_target = """$search = trim($_GET['search'] ?? '');"""
vl_post_replacement = """// Handle In-Place Field Visit Check-In Modal Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'log_visit') {
    if (!verify_csrf()) {
        die('Invalid CSRF token.');
    }
    $residentId = (int)($_POST['resident_id'] ?? 0);
    $visitType = trim($_POST['visit_type'] ?? 'routine_followup');
    $bp = trim($_POST['vitals_bp'] ?? '');
    $temp = !empty($_POST['vitals_temp_c']) ? (float)$_POST['vitals_temp_c'] : null;
    $sugar = trim($_POST['vitals_blood_sugar'] ?? '');
    $weight = !empty($_POST['vitals_weight_kg']) ? (float)$_POST['vitals_weight_kg'] : null;
    $services = trim($_POST['services_rendered'] ?? 'Health consultation & vitals monitoring');
    $notes = trim($_POST['health_notes'] ?? '');
    $followUp = isset($_POST['follow_up_needed']) ? 1 : 0;
    $followUpDate = !empty($_POST['follow_up_date']) ? trim($_POST['follow_up_date']) : null;
    $followUpReason = trim($_POST['follow_up_reason'] ?? '');
    $lat = !empty($_POST['latitude']) ? (float)$_POST['latitude'] : null;
    $lon = !empty($_POST['longitude']) ? (float)$_POST['longitude'] : null;
    $geoVerified = ($lat && $lon) ? 1 : 0;

    $stmtInsert = $pdo->prepare("
        INSERT INTO visit_logs (
            resident_id, bhw_user_id, vitals_bp, vitals_temp_c, vitals_blood_sugar, vitals_weight_kg,
            services_rendered, health_notes, follow_up_needed, follow_up_date, follow_up_reason,
            latitude, longitude, geo_verified, captured_at, created_at, updated_at
        ) VALUES (
            ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?,
            ?, ?, ?, NOW(), NOW(), NOW()
        )
    ");
    $stmtInsert->execute([
        $residentId, $currentUser['id'], $bp, $temp, $sugar, $weight,
        $services, $notes, $followUp, $followUpDate, $followUpReason,
        $lat, $lon, $geoVerified
    ]);

    $newLogId = $pdo->lastInsertId();
    log_audit('CREATE_VISIT_LOG', 'visit_logs', $newLogId, "Logged in-place field check-in for resident #{$residentId} with GPS pin by {$currentUser['name']}");
    set_flash('success', 'Field visit check-in, vitals, and GPS audit coordinates logged successfully!');
    redirect('visit_logs/index.php');
}

// Fetch residents list for modal dropdown
$residentsForVisit = $pdo->query("
    SELECT r.id, r.first_name, r.last_name, h.household_number, h.purok 
    FROM residents r 
    JOIN households h ON r.household_id = h.id 
    ORDER BY h.purok, r.last_name, r.first_name
")->fetchAll(PDO::FETCH_ASSOC);

$search = trim($_GET['search'] ?? '');"""
replace_in_file(vl_path, vl_post_target, vl_post_replacement)

# Replace Header button with modal trigger
vl_btn_target = """            <a href="<?= base_url('visit_logs/create.php') ?>" class="btn btn-lgu shadow-sm d-flex align-items-center gap-1.5">
                <i class="fa-solid fa-location-crosshairs"></i>
                <span>Log New Visit Check-In</span>
            </a>"""

vl_btn_replacement = """            <button type="button" class="btn btn-lgu shadow-sm d-flex align-items-center gap-1.5" data-bs-toggle="modal" data-bs-target="#logVisitModal">
                <i class="fa-solid fa-location-crosshairs"></i>
                <span>Log New Visit Check-In</span>
            </button>"""
replace_in_file(vl_path, vl_btn_target, vl_btn_replacement)

# Add #logVisitModal before footer in visit_logs/index.php
vl_modal_target = """<?php include __DIR__ . '/../includes/footer.php'; ?>"""
vl_modal_replacement = """<!-- ================================================= -->
<!-- MODAL 2: QUICK LOG VISIT CHECK-IN (MODULAR)       -->
<!-- ================================================= -->
<div class="modal fade" id="logVisitModal" tabindex="-1" aria-labelledby="logVisitModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-xl rounded-2xl overflow-hidden">
            <div class="modal-header bg-emerald-800 text-white p-4">
                <div class="d-flex align-items-center gap-2">
                    <div class="w-8 h-8 rounded bg-white/20 d-flex align-items-center justify-content-center">
                        <i class="fa-solid fa-location-crosshairs"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold fs-6 mb-0" id="logVisitModalLabel">Log Field Visit Check-In & Vitals</h5>
                        <p class="text-white/80 small mb-0" style="font-size: 0.72rem;">GPS Geolocation Stamp & Bull; Clinical Vitals Audit</p>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form method="POST" action="<?= base_url('visit_logs/index.php') ?>" class="p-4 text-xs">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="log_visit">

                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label fw-bold text-dark">Resident Beneficiary *</label>
                        <select name="resident_id" required class="form-select">
                            <option value="">-- Select Resident (Sitio & Household) --</option>
                            <?php foreach ($residentsForVisit as $res): ?>
                                <option value="<?= $res['id'] ?>">
                                    <?= e($res['last_name'] . ', ' . $res['first_name']) ?> (<?= e($res['household_number']) ?> &bull; <?= e($res['purok']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark">Visit Category *</label>
                        <select name="visit_type" required class="form-select">
                            <option value="routine_followup" selected>Routine Follow-Up</option>
                            <option value="maternal_checkup">Maternal & Prenatal Checkup</option>
                            <option value="child_immunization">EPI Child Immunization</option>
                            <option value="senior_wellness">Senior Citizen Wellness</option>
                            <option value="chronic_disease_monitoring">Chronic Illness (HPN/DM)</option>
                        </select>
                    </div>

                    <!-- Clinical Vitals -->
                    <div class="col-12">
                        <div class="p-3 bg-light rounded-xl border">
                            <label class="form-label fw-bold text-dark text-uppercase d-block mb-2" style="font-size: 0.7rem;">
                                Clinical Vitals Signs & Monitoring
                            </label>
                            <div class="row g-2">
                                <div class="col-6 col-md-3">
                                    <label class="form-label text-[10px] text-muted mb-0.5">Blood Pressure</label>
                                    <input type="text" name="vitals_bp" placeholder="e.g. 120/80" class="form-control form-control-sm font-monospace">
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label text-[10px] text-muted mb-0.5">Temp (°C)</label>
                                    <input type="number" step="0.1" name="vitals_temp_c" placeholder="36.5" class="form-control form-control-sm font-monospace">
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label text-[10px] text-muted mb-0.5">Blood Sugar (mg/dL)</label>
                                    <input type="text" name="vitals_blood_sugar" placeholder="e.g. 110" class="form-control form-control-sm font-monospace">
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label text-[10px] text-muted mb-0.5">Weight (kg)</label>
                                    <input type="number" step="0.1" name="vitals_weight_kg" placeholder="e.g. 58" class="form-control form-control-sm font-monospace">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-bold text-dark">Services & Healthcare Provided *</label>
                        <input type="text" name="services_rendered" required placeholder="e.g. Vital signs assessment, maintenance medicine turnover, maternal counseling" class="form-control">
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-bold text-dark">Field Observations & Clinical Notes</label>
                        <textarea name="health_notes" rows="2" placeholder="Record patient symptoms, lifestyle advice, or findings..." class="form-control"></textarea>
                    </div>

                    <!-- Geolocation Audit Pin -->
                    <div class="col-12">
                        <div class="p-3 bg-slate-50 rounded-xl border">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label fw-bold text-dark text-xs mb-0">
                                    <i class="fa-solid fa-map-pin text-emerald-600 me-1"></i> Device GPS Geolocation Audit Stamp
                                </label>
                                <button type="button" class="btn btn-sm btn-outline-success py-1 px-2 text-xs" id="btnLogGetGps">
                                    <i class="fa-solid fa-crosshairs me-1"></i> Detect Live GPS
                                </button>
                            </div>
                            <div class="row g-2">
                                <div class="col-6">
                                    <input type="text" name="latitude" id="log_lat" placeholder="Latitude" class="form-control form-control-sm font-monospace text-xs">
                                </div>
                                <div class="col-6">
                                    <input type="text" name="longitude" id="log_lng" placeholder="Longitude" class="form-control form-control-sm font-monospace text-xs">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                    <button type="button" class="btn btn-light px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-lgu px-4">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Field Visit Check-In
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const btnGps = document.getElementById('btnLogGetGps');
    if (btnGps && navigator.geolocation) {
        btnGps.onclick = function () {
            btnGps.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Detecting...';
            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    document.getElementById('log_lat').value = pos.coords.latitude.toFixed(7);
                    document.getElementById('log_lng').value = pos.coords.longitude.toFixed(7);
                    btnGps.innerHTML = '<i class="fa-solid fa-check text-success"></i> GPS Acquired';
                },
                function (err) {
                    alert('Unable to acquire GPS coordinates: ' + err.message);
                    btnGps.innerHTML = '<i class="fa-solid fa-crosshairs"></i> Detect Live GPS';
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        };
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>"""
replace_in_file(vl_path, vl_modal_target, vl_modal_replacement)

# =============================================================================
# 5. MODULE: USER ACCOUNTS (users/index.php)
# Add #editUserModal + POST Handler + In-Place Trigger
# =============================================================================
users_path = r'd:\xampp\htdocs\BHWMS\users\index.php'

# Add POST handler for user edit
users_post_target = """$roleFilter = trim($_GET['role'] ?? '');"""
users_post_replacement = """// Handle In-Place Edit User Account Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_user') {
    if (!verify_csrf()) {
        die('Invalid CSRF token.');
    }
    $targetUserId = (int)($_POST['user_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = trim($_POST['role'] ?? 'bhw');
    $phone = trim($_POST['phone_number'] ?? '');
    $purok = trim($_POST['purok'] ?? '');
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    $stmtUp = $pdo->prepare("
        UPDATE users SET
            name = ?, email = ?, role = ?, phone_number = ?, purok = ?, is_active = ?, updated_at = NOW()
        WHERE id = ?
    ");
    $stmtUp->execute([$name, $email, $role, $phone, $purok, $isActive, $targetUserId]);

    log_audit('UPDATE_USER', 'users', $targetUserId, "Updated user account for {$name} ({$email}) via modal by Admin");
    set_flash('success', "User account for {$name} updated successfully!");
    redirect('users/index.php');
}

$roleFilter = trim($_GET['role'] ?? '');"""
replace_in_file(users_path, users_post_target, users_post_replacement)

# Replace edit button in table row with modal trigger
users_row_target = """                                        <a href="<?= base_url('users/edit.php?id=' . $u['id']) ?>" class="btn btn-sm btn-outline-secondary py-1 px-2" title="Edit Account">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>"""

users_row_replacement = """                                        <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2 js-edit-user-btn"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editUserModal"
                                            data-id="<?= $u['id'] ?>"
                                            data-name="<?= e($u['name']) ?>"
                                            data-email="<?= e($u['email']) ?>"
                                            data-role="<?= e($u['role']) ?>"
                                            data-phone="<?= e($u['phone_number'] ?? '') ?>"
                                            data-purok="<?= e($u['purok'] ?? '') ?>"
                                            data-active="<?= $u['is_active'] ?>"
                                            title="Edit Account (Modal)">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>"""
replace_in_file(users_path, users_row_target, users_row_replacement)

# Add #editUserModal before script in users/index.php
users_modal_target = """<script>
// Modular JavaScript event binding for Quick View User Modal"""

users_modal_replacement = """<!-- ========================================== -->
<!-- MODAL 3: EDIT USER ACCOUNT (MODULAR)       -->
<!-- ========================================== -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-xl rounded-2xl overflow-hidden">
            <div class="modal-header bg-slate-900 text-white p-4">
                <div class="d-flex align-items-center gap-2">
                    <div class="w-8 h-8 rounded bg-white/20 d-flex align-items-center justify-content-center">
                        <i class="fa-solid fa-user-pen text-emerald-400"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold fs-6 mb-0" id="editUserModalLabel">Edit Personnel Account</h5>
                        <p class="text-white/80 small mb-0" style="font-size: 0.72rem;">Update profile, access role, and zone deployment</p>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form method="POST" action="<?= base_url('users/index.php') ?>" class="p-4 text-xs">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_user">
                <input type="hidden" name="user_id" id="eu_id" value="">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Full Name *</label>
                        <input type="text" name="name" id="eu_name" required class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Official Email Address *</label>
                        <input type="email" name="email" id="eu_email" required class="form-control font-monospace">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">System Access Role *</label>
                        <select name="role" id="eu_role" required class="form-select">
                            <option value="bhw">Barangay Health Worker (BHW)</option>
                            <option value="secretary">Barangay Secretary</option>
                            <option value="resident">Resident Beneficiary</option>
                            <option value="admin">Captain / Administrator</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Assigned Sitio / Sector</label>
                        <select name="purok" id="eu_purok" class="form-select">
                            <option value="">-- Barangay-wide (No specific Sitio) --</option>
                            <?php foreach ($zones as $z): ?>
                                <option value="<?= e($z) ?>"><?= e($z) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Mobile Contact Number</label>
                        <input type="text" name="phone_number" id="eu_phone" class="form-control">
                    </div>
                    <div class="col-md-6 d-flex align-items-center">
                        <div class="form-check form-switch mt-3">
                            <input class="form-check-input" type="checkbox" name="is_active" id="eu_active" value="1">
                            <label class="form-check-label fw-bold text-dark" for="eu_active">Account Active & Authorized</label>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                    <button type="button" class="btn btn-light px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-lgu px-4">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Modular JavaScript event binding for Quick View User Modal"""
replace_in_file(users_path, users_modal_target, users_modal_replacement)

# Wire the edit user modal in users JS
users_js_target = """    const quickViewButtons = document.querySelectorAll('.js-quick-view-user');"""
users_js_replacement = """    // Edit user modal handlers
    const editUserButtons = document.querySelectorAll('.js-edit-user-btn');
    editUserButtons.forEach(btn => {
        btn.onclick = function () {
            document.getElementById('eu_id').value = this.getAttribute('data-id');
            document.getElementById('eu_name').value = this.getAttribute('data-name');
            document.getElementById('eu_email').value = this.getAttribute('data-email');
            document.getElementById('eu_role').value = this.getAttribute('data-role');
            document.getElementById('eu_phone').value = this.getAttribute('data-phone');
            document.getElementById('eu_purok').value = this.getAttribute('data-purok');
            document.getElementById('eu_active').checked = this.getAttribute('data-active') === '1';
        };
    });

    const quickViewButtons = document.querySelectorAll('.js-quick-view-user');"""
replace_in_file(users_path, users_js_target, users_js_replacement)

print("Modular & modalization scripts completed.")

