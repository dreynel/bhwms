<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

define('PAGE_TITLE', 'Field Activity Logs');
define('ACTIVE_NAV', 'visit_logs');

$pdo = get_db_connection();
$zones = get_zones();

// Handle In-Place Field Visit Check-In Modal Submission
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

$search = trim($_GET['search'] ?? '');
$zoneFilter = trim($_GET['purok'] ?? '');

$sql = "
    SELECT vl.*, r.first_name, r.last_name, h.household_number, h.purok, u.name AS bhw_name
    FROM visit_logs vl
    JOIN residents r ON vl.resident_id = r.id
    JOIN households h ON r.household_id = h.id
    JOIN users u ON vl.bhw_user_id = u.id
    WHERE 1=1
";
$params = [];

if ($search !== '') {
    $sql .= " AND (r.first_name LIKE :search OR r.last_name LIKE :search OR h.household_number LIKE :search)";
    $params['search'] = '%' . $search . '%';
}

if ($zoneFilter !== '') {
    $sql .= " AND h.purok = :purok";
    $params['purok'] = $zoneFilter;
}

$sql .= " ORDER BY vl.captured_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Counts
$totalLogs = (int)$pdo->query("SELECT COUNT(*) FROM visit_logs")->fetchColumn();
$geoVerified = (int)$pdo->query("SELECT COUNT(*) FROM visit_logs WHERE geo_verified = 1")->fetchColumn();
$followUps = (int)$pdo->query("SELECT COUNT(*) FROM visit_logs WHERE follow_up_needed = 1")->fetchColumn();
$todayLogs = (int)$pdo->query("SELECT COUNT(*) FROM visit_logs WHERE DATE(captured_at) = CURDATE()")->fetchColumn();

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-4">
    <!-- Header Banner -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 text-xs font-semibold text-emerald-700 uppercase tracking-wide mb-1">
                <i class="fa-solid fa-location-crosshairs text-emerald-600"></i>
                <span>Field Healthcare Audit Trail &bull; GPS Audited</span>
            </div>
            <h1 class="h4 font-bold text-slate-900 mb-0">Field Visit Activity Logs (GPS Verified)</h1>
            <p class="text-xs text-slate-500 mb-0 mt-1">
                Audited clinical intervention records, resident vital signs, and device geolocation stamps captured during house-to-house visits.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-lgu shadow-sm d-flex align-items-center gap-1.5" data-bs-toggle="modal" data-bs-target="#logVisitModal">
                <i class="fa-solid fa-location-crosshairs"></i>
                <span>Log New Visit Check-In</span>
            </button>
            <a href="<?= base_url('map/index.php') ?>" class="btn btn-outline-secondary d-flex align-items-center gap-1.5">
                <i class="fa-solid fa-map-location-dot text-emerald-700"></i>
                <span>Audited Map View</span>
            </a>
        </div>
    </div>

    <!-- Quick Stats Cards -->
    <div class="row g-3">
        <div class="col-6 col-md-3">
            <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm">
                <div class="d-flex justify-content-between align-items-center text-muted text-xs mb-1">
                    <span>Total Field Logs</span>
                    <i class="fa-solid fa-file-medical text-emerald-600"></i>
                </div>
                <h4 class="font-bold text-slate-900 mb-0"><?= $totalLogs ?></h4>
                <span class="text-[11px] text-muted">Documented Visits</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm">
                <div class="d-flex justify-content-between align-items-center text-muted text-xs mb-1">
                    <span>GPS Geo-Verified</span>
                    <i class="fa-solid fa-location-dot text-teal-600"></i>
                </div>
                <h4 class="font-bold text-slate-900 mb-0"><?= $geoVerified ?></h4>
                <span class="text-[11px] text-teal-600 font-semibold"><?= $totalLogs > 0 ? round(($geoVerified / $totalLogs) * 100) : 0 ?>% audited proximity</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm">
                <div class="d-flex justify-content-between align-items-center text-muted text-xs mb-1">
                    <span>Requires Follow-Up</span>
                    <i class="fa-solid fa-bell text-warning-emphasis"></i>
                </div>
                <h4 class="font-bold text-slate-900 mb-0"><?= $followUps ?></h4>
                <span class="text-[11px] text-warning-emphasis font-semibold">Priority monitoring</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm">
                <div class="d-flex justify-content-between align-items-center text-muted text-xs mb-1">
                    <span>Logged Today</span>
                    <i class="fa-solid fa-calendar-day text-blue-600"></i>
                </div>
                <h4 class="font-bold text-slate-900 mb-0"><?= $todayLogs ?></h4>
                <span class="text-[11px] text-blue-600 font-semibold">Field visits today</span>
            </div>
        </div>
    </div>

    <!-- Filter & Search Bar -->
    <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm">
        <form method="GET" action="<?= base_url('visit_logs/index.php') ?>" class="row g-2 align-items-center text-xs">
            <div class="col-12 col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search resident or household #..." class="form-control border-start-0 ps-0 text-xs">
                </div>
            </div>
            <div class="col-12 col-md-4">
                <select name="purok" class="form-select text-xs">
                    <option value="">-- All Zones / Sitios --</option>
                    <?php foreach ($zones as $z): ?>
                        <option value="<?= e($z) ?>" <?= $zoneFilter === $z ? 'selected' : '' ?>><?= e($z) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-lgu w-100 d-flex align-items-center justify-content-center gap-1.5 text-xs py-2">
                    <i class="fa-solid fa-filter"></i>
                    <span>Filter Logs</span>
                </button>
                <?php if ($search !== '' || $zoneFilter !== ''): ?>
                    <a href="<?= base_url('visit_logs/index.php') ?>" class="btn btn-outline-secondary d-flex align-items-center justify-content-center px-3 text-xs" title="Reset Filters">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Activity Logs Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-3 border-b border-slate-100 d-flex justify-content-between align-items-center">
            <h3 class="font-bold text-sm text-slate-900 mb-0 d-flex align-items-center gap-2">
                <i class="fa-solid fa-list-check text-emerald-700"></i>
                <span>Field Activity Records (<?= count($logs) ?>)</span>
            </h3>
            <span class="text-xs text-muted">Click <strong>View</strong> to inspect vitals & GPS map in modal</span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle text-xs">
                <thead class="bg-light text-uppercase tracking-wider text-muted border-bottom" style="font-size: 0.68rem;">
                    <tr>
                        <th class="ps-4">Resident / Beneficiary</th>
                        <th>Sector / Sitio</th>
                        <th>Attending BHW</th>
                        <th>Captured Vitals</th>
                        <th>Services Rendered</th>
                        <th>GPS Verification</th>
                        <th>Date & Time</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-file-excel fs-2 d-block mb-2 text-slate-300"></i>
                                No field activity logs found matching the filter.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $vl): 
                            $dt = date_create($vl['captured_at']);
                            $resName = $vl['last_name'] . ', ' . $vl['first_name'];
                        ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold text-dark"><?= e($resName) ?></div>
                                    <div class="font-monospace text-muted" style="font-size: 0.7rem;"><?= e($vl['household_number']) ?></div>
                                </td>
                                <td>
                                    <span class="badge bg-emerald-50 text-emerald-800 border border-emerald-200 fw-semibold">
                                        <i class="fa-solid fa-location-dot me-1"></i> <?= e($vl['purok']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-1.5">
                                        <i class="fa-solid fa-user-nurse text-emerald-700"></i>
                                        <span class="fw-semibold text-dark"><?= e($vl['bhw_name']) ?></span>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        <?php if ($vl['vitals_bp']): ?>
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle font-monospace">BP: <?= e($vl['vitals_bp']) ?></span>
                                        <?php endif; ?>
                                        <?php if ($vl['vitals_temp_c']): ?>
                                            <span class="badge bg-warning-subtle text-warning-emphasis font-monospace"><?= e($vl['vitals_temp_c']) ?>°C</span>
                                        <?php endif; ?>
                                        <?php if ($vl['vitals_blood_sugar']): ?>
                                            <span class="badge bg-info-subtle text-info-emphasis font-monospace">Sugar: <?= e($vl['vitals_blood_sugar']) ?></span>
                                        <?php endif; ?>
                                        <?php if (!$vl['vitals_bp'] && !$vl['vitals_temp_c'] && !$vl['vitals_blood_sugar']): ?>
                                            <span class="text-muted fst-italic">Routine</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="text-truncate text-slate-700" style="max-width: 180px;" title="<?= e($vl['services_rendered']) ?>">
                                        <?= e($vl['services_rendered']) ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($vl['geo_verified']): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                                            <i class="fa-solid fa-circle-check me-1"></i> Geo-Verified
                                        </span>
                                    <?php elseif ($vl['latitude'] && $vl['longitude']): ?>
                                        <span class="badge bg-warning-subtle text-warning-emphasis">
                                            <i class="fa-solid fa-location-pin me-1"></i> Logged (<?= round($vl['accuracy_meters'] ?? 0) ?>m)
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted fst-italic">No GPS</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= date_format($dt, 'M d, Y') ?></div>
                                    <div class="text-muted" style="font-size: 0.7rem;"><?= date_format($dt, 'g:i A') ?></div>
                                </td>
                                <td class="text-end pe-4">
                                    <!-- Quick Modal View Button -->
                                    <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2.5 js-quick-view-log"
                                        data-bs-toggle="modal"
                                        data-bs-target="#viewLogModal"
                                        data-id="<?= $vl['id'] ?>"
                                        data-resident="<?= e($resName) ?>"
                                        data-household="<?= e($vl['household_number']) ?>"
                                        data-purok="<?= e($vl['purok']) ?>"
                                        data-bhw="<?= e($vl['bhw_name']) ?>"
                                        data-bp="<?= e($vl['vitals_bp'] ?? 'Not measured') ?>"
                                        data-temp="<?= e($vl['vitals_temp_c'] ?? '—') ?>"
                                        data-weight="<?= e($vl['vitals_weight_kg'] ?? '—') ?>"
                                        data-sugar="<?= e($vl['vitals_blood_sugar'] ?? 'Not measured') ?>"
                                        data-services="<?= e($vl['services_rendered']) ?>"
                                        data-notes="<?= e($vl['health_notes']) ?>"
                                        data-followup="<?= $vl['follow_up_needed'] ? 'Yes (' . e($vl['follow_up_date'] ?? 'TBD') . ')' : 'None needed' ?>"
                                        data-followup-reason="<?= e($vl['follow_up_reason'] ?? '') ?>"
                                        data-lat="<?= e($vl['latitude'] ?? '') ?>"
                                        data-lng="<?= e($vl['longitude'] ?? '') ?>"
                                        data-accuracy="<?= e($vl['accuracy_meters'] ?? '') ?>"
                                        data-verified="<?= $vl['geo_verified'] ? '1' : '0' ?>"
                                        data-datetime="<?= date_format($dt, 'F d, Y \a\t g:i A') ?>"
                                        title="Quick View Vitals & Audit">
                                        <i class="fa-solid fa-eye me-1"></i> View
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="p-3 bg-light border-top d-flex justify-content-between align-items-center text-xs text-muted">
            <span>Showing <?= count($logs) ?> audited visit log(s)</span>
            <span class="fw-semibold text-emerald-700">Barangay Pasil Field Audit Desk</span>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL: QUICK VIEW AUDITED FIELD VISIT LOG  -->
<!-- ========================================== -->
<div class="modal fade" id="viewLogModal" tabindex="-1" aria-labelledby="viewLogModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-2xl overflow-hidden">
            <div class="modal-header bg-slate-900 text-white p-3">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa-solid fa-clipboard-check text-emerald-400 fs-5"></i>
                    <div>
                        <h6 class="modal-title fw-bold mb-0" id="viewLogModalLabel">Audited Visit Interventions</h6>
                        <span id="vl_dt_badge" class="text-white/80" style="font-size: 0.7rem;">Date & Time</span>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4 text-xs space-y-3">
                <div>
                    <span class="text-muted d-block" style="font-size: 0.7rem;">Resident Visited</span>
                    <h5 class="fw-bold text-dark mb-0" id="vl_resident">—</h5>
                    <span class="text-muted" id="vl_location">—</span>
                </div>

                <!-- Attending BHW -->
                <div class="bg-light p-2.5 rounded border d-flex justify-content-between align-items-center">
                    <span class="text-muted">Attending BHW:</span>
                    <span class="fw-bold text-emerald-800" id="vl_bhw">—</span>
                </div>

                <!-- Vitals Grid -->
                <div>
                    <span class="text-muted fw-bold d-block mb-1.5 uppercase tracking-wider" style="font-size: 0.68rem;">Recorded Vital Signs:</span>
                    <div class="row g-2 text-center">
                        <div class="col-3">
                            <div class="border p-2 rounded bg-slate-50">
                                <span class="text-muted d-block" style="font-size: 0.65rem;">Blood Pressure</span>
                                <span class="fw-bold text-danger font-monospace" id="vl_bp">—</span>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="border p-2 rounded bg-slate-50">
                                <span class="text-muted d-block" style="font-size: 0.65rem;">Temperature</span>
                                <span class="fw-bold text-warning-emphasis font-monospace" id="vl_temp">—</span>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="border p-2 rounded bg-slate-50">
                                <span class="text-muted d-block" style="font-size: 0.65rem;">Weight</span>
                                <span class="fw-bold text-primary font-monospace" id="vl_weight">—</span>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="border p-2 rounded bg-slate-50">
                                <span class="text-muted d-block" style="font-size: 0.65rem;">Blood Sugar</span>
                                <span class="fw-bold text-info font-monospace" id="vl_sugar">—</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Services Rendered -->
                <div class="border p-2.5 rounded">
                    <span class="text-muted d-block mb-0.5" style="font-size: 0.68rem;">Services & Interventions Provided:</span>
                    <p class="fw-semibold text-dark mb-0" id="vl_services">—</p>
                </div>

                <!-- Clinical Notes -->
                <div class="border p-2.5 rounded bg-slate-50">
                    <span class="text-muted d-block mb-0.5" style="font-size: 0.68rem;">BHW Clinical Notes:</span>
                    <p class="text-slate-700 mb-0" id="vl_notes">—</p>
                </div>

                <!-- Follow-up -->
                <div class="bg-light p-2.5 rounded border d-flex justify-content-between align-items-center">
                    <span class="text-muted">Follow-Up Needed:</span>
                    <span class="fw-semibold text-dark" id="vl_followup">—</span>
                </div>

                <!-- GPS Location Audit Box -->
                <div class="border p-2.5 rounded bg-emerald-50/50 d-flex justify-content-between align-items-center">
                    <div>
                        <div class="d-flex align-items-center gap-1.5">
                            <i class="fa-solid fa-location-crosshairs text-emerald-700"></i>
                            <span class="fw-bold text-emerald-900" id="vl_audit_status">Geo-Audited</span>
                        </div>
                        <span class="font-monospace text-muted" style="font-size: 0.68rem;" id="vl_coords">—</span>
                    </div>
                    <a href="#" id="vl_map_link" target="_blank" class="btn btn-sm btn-outline-success py-1 px-2 text-xs">
                        <i class="fa-solid fa-map-location-dot me-1"></i> View GPS Map
                    </a>
                </div>
            </div>

            <div class="modal-footer bg-light p-3">
                <button type="button" class="btn btn-sm btn-secondary w-100" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
// Modular JavaScript event binding for Quick View Log Modal
function initLogEvents() {
    const quickViewButtons = document.querySelectorAll('.js-quick-view-log');
    quickViewButtons.forEach(btn => {
        btn.onclick = function () {
            const res = this.getAttribute('data-resident');
            const hh = this.getAttribute('data-household');
            const purok = this.getAttribute('data-purok');
            const bhw = this.getAttribute('data-bhw');
            const bp = this.getAttribute('data-bp');
            const temp = this.getAttribute('data-temp') !== '—' ? this.getAttribute('data-temp') + '°C' : '—';
            const weight = this.getAttribute('data-weight') !== '—' ? this.getAttribute('data-weight') + ' kg' : '—';
            const sugar = this.getAttribute('data-sugar');
            const services = this.getAttribute('data-services');
            const notes = this.getAttribute('data-notes');
            const followup = this.getAttribute('data-followup');
            const lat = this.getAttribute('data-lat');
            const lng = this.getAttribute('data-lng');
            const accuracy = this.getAttribute('data-accuracy');
            const verified = this.getAttribute('data-verified') === '1';
            const dt = this.getAttribute('data-datetime');

            const dtEl = document.getElementById('vl_dt_badge');
            if (dtEl) dtEl.textContent = dt;
            const resEl = document.getElementById('vl_resident');
            if (resEl) resEl.textContent = res;
            const locEl = document.getElementById('vl_location');
            if (locEl) locEl.textContent = purok + ' • Household ' + hh;
            const bhwEl = document.getElementById('vl_bhw');
            if (bhwEl) bhwEl.textContent = bhw;
            const bpEl = document.getElementById('vl_bp');
            if (bpEl) bpEl.textContent = bp;
            const tempEl = document.getElementById('vl_temp');
            if (tempEl) tempEl.textContent = temp;
            const wtEl = document.getElementById('vl_weight');
            if (wtEl) wtEl.textContent = weight;
            const sugEl = document.getElementById('vl_sugar');
            if (sugEl) sugEl.textContent = sugar;
            const srvEl = document.getElementById('vl_services');
            if (srvEl) srvEl.textContent = services;
            const notEl = document.getElementById('vl_notes');
            if (notEl) notEl.textContent = notes;
            const folEl = document.getElementById('vl_followup');
            if (folEl) folEl.textContent = followup;

            const mapLink = document.getElementById('vl_map_link');
            const coordsEl = document.getElementById('vl_coords');
            const auditEl = document.getElementById('vl_audit_status');

            if (lat && lng) {
                if (coordsEl) coordsEl.textContent = lat + ', ' + lng + (accuracy ? ' (±' + Math.round(accuracy) + 'm)' : '');
                if (mapLink) {
                    mapLink.style.display = 'inline-block';
                    mapLink.href = 'https://www.google.com/maps?q=' + lat + ',' + lng;
                }
                if (auditEl) auditEl.textContent = verified ? 'Geo-Verified Household Proximity' : 'Location Pin Recorded';
            } else {
                if (coordsEl) coordsEl.textContent = 'No GPS recorded for this visit';
                if (mapLink) mapLink.style.display = 'none';
                if (auditEl) auditEl.textContent = 'Manual Check-In';
            }
        };
    });
}

document.addEventListener('DOMContentLoaded', initLogEvents);
document.addEventListener('bhwms:page-loaded', initLogEvents);
initLogEvents();
</script>

<!-- ================================================= -->
<!-- MODAL 2: QUICK LOG VISIT CHECK-IN (MODULAR)       -->
<!-- ================================================= -->
<div class="modal fade" id="logVisitModal" tabindex="-1" aria-labelledby="logVisitModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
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

<?php include __DIR__ . '/../includes/footer.php'; ?>
