<?php

require_once __DIR__ . '/../includes/functions.php';

require_login();



define('PAGE_TITLE', 'Household Profiles');

define('ACTIVE_NAV', 'households');



$pdo = get_db_connection();

$currentUser = current_user();

$isBhw = has_role('bhw') && !has_role(['admin', 'captain', 'secretary', 'health_officer']);

$assignedZones = $isBhw ? get_bhw_assigned_zones() : [];

$canProfile = !$isBhw || !empty($assignedZones);



$zones = ($isBhw && !empty($assignedZones)) ? $assignedZones : get_zones();



// Handle In-Place Edit Household Modal Submission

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



$search = trim($_GET['search'] ?? '');

$zoneFilter = trim($_GET['purok'] ?? '');



$sql = "

    SELECT h.*, COUNT(r.id) AS residents_count

    FROM households h

    LEFT JOIN residents r ON h.id = r.household_id

    WHERE 1=1

";

$params = [];



if ($isBhw && !empty($assignedZones) && $zoneFilter === '') {

    $inNames = [];

    foreach ($assignedZones as $i => $z) {

        $key = 'bhw_zone_' . $i;

        $inNames[] = ':' . $key;

        $params[$key] = $z;

    }

    $sql .= " AND h.purok IN (" . implode(',', $inNames) . ")";

}



if ($search !== '') {

    $sql .= " AND (h.household_number LIKE :search OR h.head_name LIKE :search)";

    $params['search'] = '%' . $search . '%';

}



if ($zoneFilter !== '') {

    $sql .= " AND h.purok = :purok";

    $params['purok'] = $zoneFilter;

}



$sql .= " GROUP BY h.id ORDER BY h.purok ASC, h.household_number ASC";



$stmt = $pdo->prepare($sql);

$stmt->execute($params);

$households = $stmt->fetchAll(PDO::FETCH_ASSOC);



// Metrics

$totalHouseholds = (int)$pdo->query("SELECT COUNT(*) FROM households")->fetchColumn();

$sanitaryCount = (int)$pdo->query("SELECT COUNT(*) FROM households WHERE sanitary_toilet LIKE '%Water-sealed%'")->fetchColumn();

$waterLevel3Count = (int)$pdo->query("SELECT COUNT(*) FROM households WHERE water_source LIKE '%Level III%'")->fetchColumn();

$gpsMappedCount = (int)$pdo->query("SELECT COUNT(*) FROM households WHERE latitude IS NOT NULL AND longitude IS NOT NULL")->fetchColumn();



// Auto next household number

$nextNum = 'HH-PAS-' . str_pad((string)($totalHouseholds + 1), 3, '0', STR_PAD_LEFT);



include __DIR__ . '/../includes/header.php';

?>



<div class="space-y-4">

    <!-- Header Banner -->

    <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-3">

        <div>

            <div class="d-flex align-items-center gap-2 text-xs font-semibold text-emerald-700 uppercase tracking-wide mb-1">

                <i class="fa-solid fa-house-chimney-user text-emerald-600"></i>

                <span>Barangay <?= e(get_barangay_settings()['barangay_name']) ?> &bull; Community Masterlist</span>

            </div>

            <h1 class="h4 font-bold text-slate-900 mb-0">Central Household Registry</h1>

            <p class="text-xs text-slate-500 mb-0 mt-1">

                Official registry of resident families, sanitary facilities, clean water sources, and mapped locations across the 7 Sitios.

            </p>

        </div>



        <div class="d-flex flex-wrap gap-2">

            <button type="button" class="btn btn-lgu shadow-sm d-flex align-items-center gap-1.5" data-bs-toggle="modal" data-bs-target="#addHouseholdModal">

                <i class="fa-solid fa-house-chimney-medical"></i>

                <span>Register Household</span>

            </button>

            <a href="<?= base_url('map/index.php') ?>" class="btn btn-outline-secondary d-flex align-items-center gap-1.5">

                <i class="fa-solid fa-map-location-dot text-emerald-700"></i>

                <span>Map View</span>

            </a>

        </div>

    </div>



    <?php if ($isBhw): ?>

        <div class="alert <?= empty($assignedZones) ? 'alert-warning' : 'alert-info' ?> border d-flex flex-column flex-md-row align-items-md-center justify-content-between p-3 mb-0 rounded-xl gap-2 shadow-sm">

            <div class="d-flex align-items-center gap-2">

                <i class="fa-solid <?= empty($assignedZones) ? 'fa-triangle-exclamation text-warning' : 'fa-map-location-dot text-info' ?> fs-4"></i>

                <div>

                    <strong><?= empty($assignedZones) ? 'Sitio Assignment Required' : 'Field Profiling Sector: ' . e(implode(', ', $assignedZones)) ?></strong>

                    <div class="small text-muted"><?= empty($assignedZones) ? 'You must be assigned to a designated Sitio before you can profile households and residents.' : 'You are currently managing households and family resident records in your assigned Sitio.' ?></div>

                </div>

            </div>

            <?php if (!empty($assignedZones)): ?>

                <a href="<?= base_url('households/create.php') ?>" class="btn btn-sm btn-success fw-bold text-nowrap">

                    <i class="fa-solid fa-plus me-1"></i> Register Household & Pin GPS

                </a>

            <?php endif; ?>

        </div>

    <?php endif; ?>



    <!-- Quick Stats Cards -->

    <div class="row g-3">

        <div class="col-6 col-md-3">

            <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm">

                <div class="d-flex justify-content-between align-items-center text-muted text-xs mb-1">

                    <span>Total Households</span>

                    <i class="fa-solid fa-houses text-emerald-600"></i>

                </div>

                <h4 class="font-bold text-slate-900 mb-0"><?= $totalHouseholds ?></h4>

                <span class="text-[11px] text-muted">Across 7 Sitios</span>

            </div>

        </div>

        <div class="col-6 col-md-3">

            <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm">

                <div class="d-flex justify-content-between align-items-center text-muted text-xs mb-1">

                    <span>Sanitary Toilet</span>

                    <i class="fa-solid fa-toilet text-teal-600"></i>

                </div>

                <h4 class="font-bold text-slate-900 mb-0"><?= $sanitaryCount ?></h4>

                <span class="text-[11px] text-teal-600 font-semibold"><?= $totalHouseholds > 0 ? round(($sanitaryCount / $totalHouseholds) * 100) : 0 ?>% coverage</span>

            </div>

        </div>

        <div class="col-6 col-md-3">

            <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm">

                <div class="d-flex justify-content-between align-items-center text-muted text-xs mb-1">

                    <span>Level III Water</span>

                    <i class="fa-solid fa-faucet-drip text-blue-600"></i>

                </div>

                <h4 class="font-bold text-slate-900 mb-0"><?= $waterLevel3Count ?></h4>

                <span class="text-[11px] text-blue-600 font-semibold"><?= $totalHouseholds > 0 ? round(($waterLevel3Count / $totalHouseholds) * 100) : 0 ?>% waterworks</span>

            </div>

        </div>

        <div class="col-6 col-md-3">

            <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm">

                <div class="d-flex justify-content-between align-items-center text-muted text-xs mb-1">

                    <span>GPS Coordinates</span>

                    <i class="fa-solid fa-location-crosshairs text-amber-600"></i>

                </div>

                <h4 class="font-bold text-slate-900 mb-0"><?= $gpsMappedCount ?></h4>

                <span class="text-[11px] text-amber-600 font-semibold"><?= $totalHouseholds > 0 ? round(($gpsMappedCount / $totalHouseholds) * 100) : 0 ?>% mapped</span>

            </div>

        </div>

    </div>



    <!-- Filter & Search Bar -->

    <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm">

        <form method="GET" action="<?= base_url('households/index.php') ?>" class="row g-2 align-items-center text-xs">

            <div class="col-12 col-md-5">

                <div class="input-group">

                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>

                    <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search household # or head name..." class="form-control border-start-0 ps-0 text-xs">

                </div>

            </div>

            <div class="col-12 col-md-4">

                <select name="purok" class="form-select text-xs">

                    <option value="">-- All Official Zones / Sitios --</option>

                    <?php foreach ($zones as $z): ?>

                        <option value="<?= e($z) ?>" <?= $zoneFilter === $z ? 'selected' : '' ?>><?= e($z) ?></option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="col-12 col-md-3 d-flex gap-2">

                <button type="submit" class="btn btn-lgu w-100 d-flex align-items-center justify-content-center gap-1.5 text-xs py-2">

                    <i class="fa-solid fa-filter"></i>

                    <span>Filter</span>

                </button>

                <?php if ($search !== '' || $zoneFilter !== ''): ?>

                    <a href="<?= base_url('households/index.php') ?>" class="btn btn-outline-secondary d-flex align-items-center justify-content-center px-3 text-xs" title="Reset Filters">

                        <i class="fa-solid fa-rotate-left"></i>

                    </a>

                <?php endif; ?>

            </div>

        </form>

    </div>



    <!-- Households Data Table Card -->

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">

        <div class="p-3 border-b border-slate-100 d-flex justify-content-between align-items-center">

            <h3 class="font-bold text-sm text-slate-900 mb-0 d-flex align-items-center gap-2">

                <i class="fa-solid fa-list-check text-emerald-700"></i>

                <span>Household Masterlist (<?= count($households) ?> records)</span>

            </h3>

            <span class="text-xs text-muted">Click <strong>View</strong> to inspect in modal</span>

        </div>



        <div class="table-responsive">

            <table class="table table-hover mb-0 align-middle text-xs">

                <thead class="bg-light text-uppercase tracking-wider text-muted border-bottom" style="font-size: 0.68rem;">

                    <tr>

                        <th class="ps-4">Household #</th>

                        <th>Head of Family</th>

                        <th>Zone / Sitio</th>

                        <th>Sanitary Toilet</th>

                        <th>Water Source</th>

                        <th>Family Members</th>

                        <th>GPS Status</th>

                        <th class="text-end pe-4">Actions</th>

                    </tr>

                </thead>

                <tbody>

                    <?php if (empty($households)): ?>

                        <tr>

                            <td colspan="8" class="text-center py-5 text-muted">

                                <i class="fa-solid fa-house-chimney-crack fs-2 d-block mb-2 text-slate-300"></i>

                                No household records found matching criteria.

                            </td>

                        </tr>

                    <?php else: ?>

                        <?php foreach ($households as $hh): ?>

                            <tr>

                                <td class="ps-4 font-monospace fw-bold text-dark">

                                    <?= e($hh['household_number']) ?>

                                </td>

                                <td>

                                    <?php if (empty($hh['head_name']) || $hh['head_name'] === 'Pending Head Assignment'): ?>

                                        <div class="d-flex align-items-center gap-1">

                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle py-1">

                                                <i class="fa-solid fa-user-clock me-1"></i> Pending Head Assignment

                                            </span>

                                            <a href="<?= base_url('residents/create.php?household_id=' . $hh['id']) ?>" class="btn btn-xs btn-outline-primary py-0 px-1.5" title="Add Resident & Assign Head">

                                                <i class="fa-solid fa-plus"></i>

                                            </a>

                                        </div>

                                    <?php else: ?>

                                        <div class="fw-bold text-dark"><i class="fa-solid fa-house-user text-emerald-600 me-1"></i><?= e($hh['head_name']) ?></div>

                                    <?php endif; ?>

                                    <div class="text-muted mt-0.5" style="font-size: 0.7rem;"><?= e($hh['income_bracket'] ?? 'Standard') ?></div>

                                </td>

                                <td>

                                    <span class="badge bg-emerald-50 text-emerald-800 border border-emerald-200 fw-semibold">

                                        <i class="fa-solid fa-location-dot me-1"></i> <?= e($hh['purok']) ?>

                                    </span>

                                </td>

                                <td>

                                    <?php if (strpos($hh['sanitary_toilet'], 'Water-sealed') !== false): ?>

                                        <span class="badge bg-success-subtle text-success border border-success-subtle">

                                            <i class="fa-solid fa-check me-1"></i> <?= e($hh['sanitary_toilet']) ?>

                                        </span>

                                    <?php else: ?>

                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">

                                            <?= e($hh['sanitary_toilet']) ?>

                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <span class="text-slate-600"><?= e($hh['water_source']) ?></span>

                                </td>

                                <td>

                                    <?php if ((int)$hh['residents_count'] === 0): ?>

                                        <a href="<?= base_url('residents/create.php?household_id=' . $hh['id'] . '&new_hh=1') ?>" class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle text-decoration-none py-1 px-1.5" title="Needs resident profiling">

                                            <i class="fa-solid fa-triangle-exclamation me-1"></i> 0 (Profile Now)

                                        </a>

                                    <?php else: ?>

                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-bold">

                                            <?= (int)$hh['residents_count'] ?> member(s)

                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <?php if ($hh['latitude'] && $hh['longitude']): ?>

                                        <span class="badge bg-light text-success border border-success-subtle font-monospace">

                                            <i class="fa-solid fa-location-crosshairs text-success me-1"></i> Pin Saved

                                        </span>

                                    <?php else: ?>

                                        <span class="text-muted fst-italic">No GPS</span>

                                    <?php endif; ?>

                                </td>

                                <td class="text-end pe-4">

                                    <div class="d-inline-flex gap-1">

                                        <!-- Quick Modal View Button -->

                                        <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2.5 js-quick-view-hh"

                                            data-bs-toggle="modal"

                                            data-bs-target="#viewHouseholdModal"

                                            data-id="<?= $hh['id'] ?>"

                                            data-number="<?= e($hh['household_number']) ?>"

                                            data-head="<?= e($hh['head_name']) ?>"

                                            data-purok="<?= e($hh['purok']) ?>"

                                            data-address="<?= e($hh['address_details'] ?? '') ?>"

                                            data-toilet="<?= e($hh['sanitary_toilet']) ?>"

                                            data-water="<?= e($hh['water_source']) ?>"

                                            data-income="<?= e($hh['income_bracket'] ?? '') ?>"

                                            data-members="<?= (int)$hh['residents_count'] ?>"

                                            data-lat="<?= e($hh['latitude'] ?? '') ?>"

                                            data-lng="<?= e($hh['longitude'] ?? '') ?>"

                                            title="Quick View Details">

                                            <i class="fa-solid fa-eye me-1"></i> View

                                        </button>



                                        <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2 js-edit-hh"

                                            data-bs-toggle="modal"

                                            data-bs-target="#editHouseholdModal"

                                            data-id="<?= $hh['id'] ?>"

                                            data-number="<?= e($hh['household_number']) ?>"

                                            data-head="<?= e($hh['head_name']) ?>"

                                            data-purok="<?= e($hh['purok']) ?>"

                                            data-address="<?= e($hh['address_details'] ?? '') ?>"

                                            data-toilet="<?= e($hh['sanitary_toilet']) ?>"

                                            data-water="<?= e($hh['water_source']) ?>"

                                            data-income="<?= e($hh['income_bracket'] ?? '') ?>"

                                            data-lat="<?= e($hh['latitude'] ?? '') ?>"

                                            data-lng="<?= e($hh['longitude'] ?? '') ?>"

                                            title="Edit Household (Modal)">

                                            <i class="fa-solid fa-pen-to-square"></i>

                                        </button>



                                        <?php if (has_role(['admin', 'secretary'])): ?>

                                            <a href="<?= base_url('households/delete.php?id=' . $hh['id'] . '&csrf_token=' . csrf_token()) ?>" onclick="return confirm('Are you sure you want to delete this household? This will also remove registered family residents.')" class="btn btn-sm btn-outline-danger py-1 px-2" title="Delete Household">

                                                <i class="fa-solid fa-trash-can"></i>

                                            </a>

                                        <?php endif; ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>



        <div class="p-3 bg-light border-top d-flex justify-content-between align-items-center text-xs text-muted">

            <span>Showing <?= count($households) ?> household profile(s)</span>

            <span class="fw-semibold text-emerald-700">Barangay <?= e(get_barangay_settings()['barangay_name']) ?>, New Lucena</span>

        </div>

    </div>

</div>



<!-- ========================================== -->

<!-- MODAL 1: REGISTER NEW HOUSEHOLD (MODULAR)  -->

<!-- ========================================== -->

<div class="modal fade" id="addHouseholdModal" tabindex="-1" aria-labelledby="addHouseholdModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">

    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">

        <div class="modal-content border-0 shadow-lg rounded-2xl overflow-hidden">

            <div class="modal-header bg-emerald-800 text-white p-4">

                <div class="d-flex align-items-center gap-2">

                    <div class="w-8 h-8 rounded bg-white/20 d-flex align-items-center justify-content-center">

                        <i class="fa-solid fa-house-chimney-medical"></i>

                    </div>

                    <div>

                        <h5 class="modal-title fw-bold fs-6 mb-0" id="addHouseholdModalLabel">Register New Household</h5>

                        <p class="text-white/80 small mb-0" style="font-size: 0.72rem;">Add family record to Barangay Pasil masterlist</p>

                    </div>

                </div>

                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>

            </div>



            <form method="POST" action="<?= base_url('households/create.php') ?>" class="p-4 text-xs">

                <?= csrf_field() ?>

                

                <div class="row g-3">

                    <div class="col-md-6">

                        <label class="form-label fw-bold text-dark">Household Number *</label>

                        <input type="text" name="household_number" value="<?= $nextNum ?>" required class="form-control font-monospace">

                        <span class="text-muted" style="font-size: 0.7rem;">Official assigned barangay barcode / HH number</span>

                    </div>



                    <div class="col-md-6">

                        <label class="form-label fw-bold text-dark">Assigned Zone / Sitio *</label>

                        <select name="purok" required class="form-select">

                            <?php foreach ($zones as $z): ?>

                                <option value="<?= e($z) ?>"><?= e($z) ?></option>

                            <?php endforeach; ?>

                        </select>

                        <span class="text-muted" style="font-size: 0.7rem;">One of the 7 designated Sitio sectors</span>

                    </div>



                    <div class="col-12">

                        <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 d-flex gap-2.5">

                            <i class="fa-solid fa-crown text-amber-600 fs-5 mt-1"></i>

                            <div>

                                <h6 class="fw-bold text-dark mb-0" style="font-size: 0.8rem;">Household Head Designation</h6>

                                <p class="text-muted mb-0" style="font-size: 0.73rem;">

                                    Household Head is assigned when entering and profiling individual residents. Once this physical household record is saved, you will immediately proceed to profile its residents and designate the family head.

                                </p>

                            </div>

                        </div>

                    </div>



                    <div class="col-12">

                        <label class="form-label fw-bold text-dark">Address Details / Landmark</label>

                        <input type="text" name="address_details" placeholder="e.g. Near Barangay Chapel, Crossing Sitio Turil" class="form-control">

                    </div>



                    <div class="col-md-6">

                        <label class="form-label fw-bold text-dark">Sanitary Toilet Facility *</label>

                        <select name="sanitary_toilet" required class="form-select">

                            <option value="Water-sealed Sanitary Toilet" selected>Water-sealed Sanitary Toilet (Standard)</option>

                            <option value="Pour Flush Toilet">Pour Flush Toilet</option>

                            <option value="Pit Latrine">Pit Latrine</option>

                            <option value="No Toilet Facility">No Toilet Facility (Priority Monitoring)</option>

                        </select>

                    </div>



                    <div class="col-md-6">

                        <label class="form-label fw-bold text-dark">Clean Water Source *</label>

                        <select name="water_source" required class="form-select">

                            <option value="Level III - Waterworks System">Level III - Waterworks System (Individual Faucet)</option>

                            <option value="Level II - Communal Faucet" selected>Level II - Communal Faucet</option>

                            <option value="Level I - Protected Well">Level I - Protected Well</option>

                            <option value="Unprotected Well / Spring">Unprotected Well / Spring</option>

                        </select>

                    </div>



                    <div class="col-md-6">

                        <label class="form-label fw-bold text-dark">Socio-Economic Income Bracket *</label>

                        <select name="income_bracket" required class="form-select">

                            <option value="Low-Income / NTHP" selected>Low-Income / NTHP</option>

                            <option value="4Ps Beneficiary">4Ps Pantawid Pamilya Beneficiary</option>

                            <option value="Middle Class">Middle Class</option>

                            <option value="Upper Class">Upper Class</option>

                        </select>

                    </div>



                    <div class="col-md-6">

                        <label class="form-label fw-bold text-dark">GPS Coordinates (Audit Pin)</label>

                        <div class="input-group">

                            <input type="text" step="any" id="modal_lat" name="latitude" placeholder="Latitude (10.88...)" class="form-control font-monospace">

                            <input type="text" step="any" id="modal_lng" name="longitude" placeholder="Longitude (122.61...)" class="form-control font-monospace">

                            <button type="button" class="btn btn-outline-success" id="btnGetGps" title="Acquire Device GPS Pin">

                                <i class="fa-solid fa-crosshairs"></i>

                            </button>

                        </div>

                    </div>

                </div>



                <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">

                    <button type="button" class="btn btn-light px-3" data-bs-dismiss="modal">Cancel</button>

                    <button type="submit" class="btn btn-lgu px-4">

                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Household

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>



<!-- ========================================== -->

<!-- MODAL 2: QUICK VIEW HOUSEHOLD (MODULAR)    -->

<!-- ========================================== -->

<div class="modal fade" id="viewHouseholdModal" tabindex="-1" aria-labelledby="viewHouseholdModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">

    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">

        <div class="modal-content border-0 shadow-lg rounded-2xl overflow-hidden">

            <div class="modal-header bg-slate-900 text-white p-3">

                <div class="d-flex align-items-center gap-2">

                    <i class="fa-solid fa-house-chimney text-emerald-400 fs-5"></i>

                    <div>

                        <h6 class="modal-title fw-bold mb-0" id="viewHouseholdModalLabel">Household Summary Profile</h6>

                        <span id="vh_number_badge" class="badge bg-emerald-600 font-monospace text-xs">HH-PAS-000</span>

                    </div>

                </div>

                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>

            </div>



            <div class="modal-body p-4 text-xs space-y-3">

                <div>

                    <span class="text-muted d-block" style="font-size: 0.7rem;">Head of Family</span>

                    <h5 class="fw-bold text-dark mb-0" id="vh_head_name">—</h5>

                    <span class="text-muted" id="vh_income_bracket">—</span>

                </div>



                <div class="bg-light p-3 rounded border space-y-2">

                    <div class="d-flex justify-content-between">

                        <span class="text-muted">Sector / Sitio:</span>

                        <span class="fw-bold text-dark" id="vh_purok">—</span>

                    </div>

                    <div class="d-flex justify-content-between">

                        <span class="text-muted">Address Details:</span>

                        <span class="text-dark text-end" id="vh_address">—</span>

                    </div>

                    <div class="d-flex justify-content-between">

                        <span class="text-muted">Registered Members:</span>

                        <span class="badge bg-primary" id="vh_members">0 members</span>

                    </div>

                </div>



                <div class="row g-2">

                    <div class="col-6">

                        <div class="border p-2 rounded">

                            <span class="text-muted d-block" style="font-size: 0.68rem;">Sanitary Toilet</span>

                            <span class="fw-semibold text-dark" id="vh_toilet">—</span>

                        </div>

                    </div>

                    <div class="col-6">

                        <div class="border p-2 rounded">

                            <span class="text-muted d-block" style="font-size: 0.68rem;">Water Source</span>

                            <span class="fw-semibold text-dark" id="vh_water">—</span>

                        </div>

                    </div>

                </div>



                <div class="border p-2.5 rounded bg-slate-50 d-flex justify-content-between align-items-center" id="vh_coords_box">

                    <div>

                        <span class="text-muted d-block" style="font-size: 0.68rem;">GPS Location Stamp</span>

                        <span class="font-monospace fw-bold text-emerald-800" id="vh_coords">No GPS recorded</span>

                    </div>

                    <a href="#" id="vh_map_link" target="_blank" class="btn btn-sm btn-outline-success py-1 px-2 text-xs">

                        <i class="fa-solid fa-map-location-dot me-1"></i> View on Map

                    </a>

                </div>

            </div>



            <div class="modal-footer bg-light p-3 d-flex justify-content-between">

                <a href="#" id="vh_full_link" class="btn btn-sm btn-outline-primary">

                    <i class="fa-solid fa-up-right-from-square me-1"></i> Open Full Profile & Residents

                </a>

                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>

            </div>

        </div>

    </div>

</div>



<!-- ========================================== -->

<!-- MODAL 3: EDIT HOUSEHOLD (MODULAR)          -->

<!-- ========================================== -->

<div class="modal fade" id="editHouseholdModal" tabindex="-1" aria-labelledby="editHouseholdModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">

    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">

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

// Modular JavaScript event binding for Quick View modal

function initHouseholdEvents() {

    // Edit Household Modal Handlers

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



    const quickViewButtons = document.querySelectorAll('.js-quick-view-hh');

    quickViewButtons.forEach(btn => {

        btn.onclick = function () {

            const id = this.getAttribute('data-id');

            const num = this.getAttribute('data-number');

            const head = this.getAttribute('data-head');

            const purok = this.getAttribute('data-purok');

            const address = this.getAttribute('data-address') || 'None recorded';

            const toilet = this.getAttribute('data-toilet');

            const water = this.getAttribute('data-water');

            const income = this.getAttribute('data-income') || 'Standard Low-Income';

            const members = this.getAttribute('data-members');

            const lat = this.getAttribute('data-lat');

            const lng = this.getAttribute('data-lng');



            const numEl = document.getElementById('vh_number_badge');

            if (numEl) numEl.textContent = num;

            const headEl = document.getElementById('vh_head_name');

            if (headEl) {
                if (!head || head === 'Pending Head Assignment') {
                    headEl.innerHTML = '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle py-1"><i class="fa-solid fa-user-clock me-1"></i> Pending Head Assignment</span>';
                } else {
                    headEl.textContent = head;
                }
            }

            const incEl = document.getElementById('vh_income_bracket');

            if (incEl) incEl.textContent = income;

            const purEl = document.getElementById('vh_purok');

            if (purEl) purEl.textContent = purok;

            const addrEl = document.getElementById('vh_address');

            if (addrEl) addrEl.textContent = address;

            const memEl = document.getElementById('vh_members');

            if (memEl) memEl.textContent = members + ' registered member(s)';

            const toilEl = document.getElementById('vh_toilet');

            if (toilEl) toilEl.textContent = toilet;

            const watEl = document.getElementById('vh_water');

            if (watEl) watEl.textContent = water;



            const mapLink = document.getElementById('vh_map_link');

            const coordsEl = document.getElementById('vh_coords');

            if (lat && lng) {

                if (coordsEl) coordsEl.textContent = lat + ', ' + lng;

                if (mapLink) {

                    mapLink.style.display = 'inline-block';

                    mapLink.href = 'https://www.google.com/maps?q=' + lat + ',' + lng;

                }

            } else {

                if (coordsEl) coordsEl.textContent = 'No GPS coordinates saved';

                if (mapLink) mapLink.style.display = 'none';

            }



            const fullLink = document.getElementById('vh_full_link');

            if (fullLink) fullLink.href = '<?= base_url('households/show.php?id=') ?>' + id;

        };

    });



    // Acquire GPS coordinates via Geolocation API

    const btnGetGps = document.getElementById('btnGetGps');

    if (btnGetGps && navigator.geolocation) {

        btnGetGps.onclick = function () {

            btnGetGps.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';

            navigator.geolocation.getCurrentPosition(

                function (pos) {

                    const latIn = document.getElementById('modal_lat');

                    const lngIn = document.getElementById('modal_lng');

                    if (latIn) latIn.value = pos.coords.latitude.toFixed(7);

                    if (lngIn) lngIn.value = pos.coords.longitude.toFixed(7);

                    btnGetGps.innerHTML = '<i class="fa-solid fa-check text-success"></i>';

                },

                function (err) {

                    alert('Unable to acquire GPS position: ' + err.message);

                    btnGetGps.innerHTML = '<i class="fa-solid fa-crosshairs"></i>';

                },

                { enableHighAccuracy: true, timeout: 10000 }

            );

        };

    }

}



document.addEventListener('DOMContentLoaded', initHouseholdEvents);

document.addEventListener('bhwms:page-loaded', initHouseholdEvents);

initHouseholdEvents();

</script>



<?php include __DIR__ . '/../includes/footer.php'; ?>

