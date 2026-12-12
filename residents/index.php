<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

define('PAGE_TITLE', 'Resident Health Masterlist');
define('ACTIVE_NAV', 'residents');

$pdo = get_db_connection();
$currentUser = current_user();
$isBhw = has_role('bhw') && !has_role(['admin', 'captain', 'secretary', 'health_officer']);
$assignedZones = $isBhw ? get_bhw_assigned_zones() : [];
$canProfile = !$isBhw || !empty($assignedZones);

$zones = ($isBhw && !empty($assignedZones)) ? $assignedZones : get_zones();

// Handle In-Place Clinical Profiling Modal Submission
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
            $isSoloParent = isset($_POST['is_solo_parent']) ? 1 : 0;
            $isBedridden = isset($_POST['is_bedridden']) ? 1 : 0;
            $hasHpn = isset($_POST['has_hypertension']) ? 1 : 0;
            $hasDm = isset($_POST['has_diabetes']) ? 1 : 0;
            $hasMal = isset($_POST['has_malnutrition']) ? 1 : 0;
            $philhealth = trim($_POST['philhealth_number'] ?? '');
            $immuStatus = trim($_POST['immunization_status'] ?? '');
            $notes = trim($_POST['medical_notes'] ?? '');

            if (empty($notes) || strpos($notes, 'Pending in-person clinical profiling') !== false) {
                $notes = "In-person clinical profiling conducted on " . date('M d, Y') . " by BHW " . $currentUser['name'] . ". Target beneficiary indicators updated.";
            }

            $stmtUp = $pdo->prepare("
                UPDATE residents SET
                    is_pregnant = ?, is_lactating = ?, is_infant = ?,
                    is_senior = ?, is_pwd = ?, is_solo_parent = ?, is_bedridden = ?,
                    has_hypertension = ?, has_diabetes = ?, has_malnutrition = ?,
                    philhealth_number = ?, immunization_status = ?, medical_notes = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmtUp->execute([
                $isPregnant, $isLactating, $isInfant,
                $isSenior, $isPwd, $isSoloParent, $isBedridden,
                $hasHpn, $hasDm, $hasMal,
                $philhealth, $immuStatus, $notes,
                $targetResId
            ]);

            log_audit('RESIDENT_PROFILED', 'residents', $targetResId, "Clinical & beneficiary profiling completed for {$resTarget['first_name']} {$resTarget['last_name']} by BHW {$currentUser['name']}");
            set_flash('success', "Target beneficiary profile for {$resTarget['first_name']} {$resTarget['last_name']} successfully saved!");
            redirect('residents/index.php');
        }
    }
}

$search = trim($_GET['search'] ?? '');
$vulnerability = trim($_GET['vulnerability'] ?? '');
$zoneFilter = trim($_GET['purok'] ?? '');

$sql = "
    SELECT r.*, h.household_number, h.purok, h.head_name, h.income_bracket
    FROM residents r
    JOIN households h ON r.household_id = h.id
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
    $sql .= " AND (r.first_name LIKE :search OR r.last_name LIKE :search OR r.family_code LIKE :search)";
    $params['search'] = '%' . $search . '%';
}

if ($zoneFilter !== '') {
    $sql .= " AND h.purok = :purok";
    $params['purok'] = $zoneFilter;
}

if ($vulnerability === 'pregnant') {
    $sql .= " AND r.is_pregnant = 1";
} elseif ($vulnerability === 'lactating') {
    $sql .= " AND r.is_lactating = 1";
} elseif ($vulnerability === 'infant') {
    $sql .= " AND r.is_infant = 1";
} elseif ($vulnerability === 'under5') {
    $sql .= " AND (TIMESTAMPDIFF(YEAR, r.date_of_birth, CURDATE()) < 5 AND r.is_infant = 0)";
} elseif ($vulnerability === 'senior') {
    $sql .= " AND r.is_senior = 1";
} elseif ($vulnerability === 'pwd') {
    $sql .= " AND r.is_pwd = 1";
} elseif ($vulnerability === 'solo_parent') {
    $sql .= " AND r.is_solo_parent = 1";
} elseif ($vulnerability === 'bedridden') {
    $sql .= " AND r.is_bedridden = 1";
} elseif ($vulnerability === 'hypertension') {
    $sql .= " AND r.has_hypertension = 1";
} elseif ($vulnerability === 'diabetes') {
    $sql .= " AND r.has_diabetes = 1";
} elseif ($vulnerability === 'malnutrition') {
    $sql .= " AND r.has_malnutrition = 1";
} elseif ($vulnerability === '4ps') {
    $sql .= " AND h.income_bracket LIKE '%4Ps%'";
} elseif ($vulnerability === 'pending_profiling') {
    $sql .= " AND r.medical_notes LIKE '%Pending in-person clinical profiling%'";
}

$sql .= " ORDER BY h.purok ASC, r.last_name ASC, r.first_name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$residents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Metrics Scoped per BHW Account Jurisdiction
$scopeSql = " FROM residents r JOIN households h ON r.household_id = h.id WHERE 1=1";
$scopeParams = [];
if ($isBhw && !empty($assignedZones)) {
    $mPlaceholders = [];
    foreach ($assignedZones as $idx => $z) {
        $pKey = 'm_zone_' . $idx;
        $mPlaceholders[] = ':' . $pKey;
        $scopeParams[$pKey] = $z;
    }
    $scopeSql .= " AND h.purok IN (" . implode(',', $mPlaceholders) . ")";
}

$stmtM = $pdo->prepare("SELECT COUNT(*) " . $scopeSql);
$stmtM->execute($scopeParams);
$countTotal = (int)$stmtM->fetchColumn();

$stmtM = $pdo->prepare("SELECT COUNT(*) " . $scopeSql . " AND r.is_pregnant = 1");
$stmtM->execute($scopeParams);
$countPregnant = (int)$stmtM->fetchColumn();

$stmtM = $pdo->prepare("SELECT COUNT(*) " . $scopeSql . " AND r.is_lactating = 1");
$stmtM->execute($scopeParams);
$countLactating = (int)$stmtM->fetchColumn();

$stmtM = $pdo->prepare("SELECT COUNT(*) " . $scopeSql . " AND r.is_infant = 1");
$stmtM->execute($scopeParams);
$countInfants = (int)$stmtM->fetchColumn();

$stmtM = $pdo->prepare("SELECT COUNT(*) " . $scopeSql . " AND (TIMESTAMPDIFF(YEAR, r.date_of_birth, CURDATE()) < 5 AND r.is_infant = 0)");
$stmtM->execute($scopeParams);
$countUnder5 = (int)$stmtM->fetchColumn();

$stmtM = $pdo->prepare("SELECT COUNT(*) " . $scopeSql . " AND r.is_senior = 1");
$stmtM->execute($scopeParams);
$countSeniors = (int)$stmtM->fetchColumn();

$stmtM = $pdo->prepare("SELECT COUNT(*) " . $scopeSql . " AND r.is_pwd = 1");
$stmtM->execute($scopeParams);
$countPwd = (int)$stmtM->fetchColumn();

$stmtM = $pdo->prepare("SELECT COUNT(*) " . $scopeSql . " AND r.is_solo_parent = 1");
$stmtM->execute($scopeParams);
$countSoloParent = (int)$stmtM->fetchColumn();

$stmtM = $pdo->prepare("SELECT COUNT(*) " . $scopeSql . " AND r.is_bedridden = 1");
$stmtM->execute($scopeParams);
$countBedridden = (int)$stmtM->fetchColumn();

$stmtM = $pdo->prepare("SELECT COUNT(*) " . $scopeSql . " AND (r.has_hypertension = 1 OR r.has_diabetes = 1)");
$stmtM->execute($scopeParams);
$countHpnDm = (int)$stmtM->fetchColumn();

$stmtM = $pdo->prepare("SELECT COUNT(*) " . $scopeSql . " AND r.has_malnutrition = 1");
$stmtM->execute($scopeParams);
$countMalnourished = (int)$stmtM->fetchColumn();

$stmtM = $pdo->prepare("SELECT COUNT(*) " . $scopeSql . " AND h.income_bracket LIKE '%4Ps%'");
$stmtM->execute($scopeParams);
$count4Ps = (int)$stmtM->fetchColumn();

$stmtM = $pdo->prepare("SELECT COUNT(*) " . $scopeSql . " AND r.medical_notes LIKE '%Pending in-person clinical profiling%'");
$stmtM->execute($scopeParams);
$countPendingProfiling = (int)$stmtM->fetchColumn();

// Households list for registration modal
$householdsList = $pdo->query("SELECT id, household_number, head_name, purok FROM households ORDER BY purok, household_number")->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-4">
    <!-- Header Banner -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 text-xs font-semibold text-teal-700 uppercase tracking-wide mb-1">
                <i class="fa-solid fa-users text-teal-600"></i>
                <span>Barangay Health Station &bull; Population Records</span>
            </div>
            <h1 class="h4 font-bold text-slate-900 mb-0">Resident Health Masterlist</h1>
            <p class="text-xs text-slate-500 mb-0 mt-1">
                Demographic records, maternal and infant tracking, senior wellness, and chronic illness surveillance across the 7 Sitios.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-lgu shadow-sm d-flex align-items-center gap-1.5" data-bs-toggle="modal" data-bs-target="#addResidentModal">
                <i class="fa-solid fa-user-plus"></i>
                <span>Register Resident</span>
            </button>
            <a href="<?= base_url('visits/create.php') ?>" class="btn btn-outline-secondary d-flex align-items-center gap-1.5">
                <i class="fa-solid fa-calendar-plus text-teal-700"></i>
                <span>Schedule Visit</span>
            </a>
        </div>
    </div>

    <!-- BHW Account Jurisdiction Banner -->
    <?php if ($isBhw): ?>
        <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-3 sm:p-4 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-700 text-white d-flex align-items-center justify-content-center shadow-sm shrink-0">
                    <i class="fa-solid fa-user-doctor fs-5"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-emerald-700 text-white text-uppercase" style="font-size: 0.65rem;">Assigned BHW Account</span>
                        <span class="text-xs text-emerald-900 fw-bold"><?= e($currentUser['name']) ?></span>
                    </div>
                    <h6 class="fw-bold text-emerald-950 mb-0 mt-0.5">
                        Profiling Jurisdiction: <?= !empty($assignedZones) ? e(implode(', ', $assignedZones)) : '<span class="text-danger">No Zone Assigned</span>' ?>
                    </h6>
                    <p class="text-xs text-emerald-800 mb-0 mt-0.5">
                        Target Beneficiaries Masterlist scoped to your assigned Sitios &bull; <?= $countPendingProfiling > 0 ? "<span class='text-amber-800 fw-bold bg-amber-100 px-1.5 py-0.5 rounded'>{$countPendingProfiling} resident(s) require in-person profiling</span>" : '<span class="text-emerald-700 font-semibold">All resident beneficiary profiles up-to-date</span>' ?>
                    </p>
                </div>
            </div>
            <div class="d-flex items-center gap-2">
                <?php if ($countPendingProfiling > 0): ?>
                    <a href="<?= base_url('residents/index.php?vulnerability=pending_profiling') ?>" class="btn btn-sm btn-warning text-dark font-bold shadow-sm">
                        <i class="fa-solid fa-clipboard-user me-1"></i> Profile Pending (<?= $countPendingProfiling ?>)
                    </a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Target Beneficiaries & Health Surveillance Quick Metric Cards -->
    <div class="row g-2 g-md-3">
        <!-- Total -->
        <div class="col-6 col-sm-4 col-md-2">
            <a href="<?= base_url('residents/index.php') ?>" class="bg-white p-2.5 rounded-xl border <?= empty($vulnerability) ? 'border-teal-600 ring-2 ring-teal-600/20' : 'border-slate-200' ?> shadow-sm d-block text-decoration-none h-100">
                <span class="text-muted text-[11px] d-block fw-semibold uppercase">Total</span>
                <h4 class="font-bold text-slate-900 mb-0"><?= $countTotal ?></h4>
                <span class="text-[10px] text-muted">All In Scope</span>
            </a>
        </div>
        <!-- Pregnant -->
        <div class="col-6 col-sm-4 col-md-2">
            <a href="<?= base_url('residents/index.php?vulnerability=pregnant') ?>" class="bg-white p-2.5 rounded-xl border <?= $vulnerability === 'pregnant' ? 'border-pink-500 ring-2 ring-pink-500/20' : 'border-slate-200' ?> shadow-sm d-block text-decoration-none h-100">
                <span class="text-pink-600 text-[11px] d-block fw-semibold uppercase"><i class="fa-solid fa-person-pregnant me-1"></i> Pregnant</span>
                <h4 class="font-bold text-slate-900 mb-0"><?= $countPregnant ?></h4>
                <span class="text-[10px] text-pink-600 fw-semibold">Maternal Care</span>
            </a>
        </div>
        <!-- Lactating -->
        <div class="col-6 col-sm-4 col-md-2">
            <a href="<?= base_url('residents/index.php?vulnerability=lactating') ?>" class="bg-white p-2.5 rounded-xl border <?= $vulnerability === 'lactating' ? 'border-pink-400 ring-2 ring-pink-400/20' : 'border-slate-200' ?> shadow-sm d-block text-decoration-none h-100">
                <span class="text-pink-600 text-[11px] d-block fw-semibold uppercase"><i class="fa-solid fa-baby-carriage me-1"></i> Lactating</span>
                <h4 class="font-bold text-slate-900 mb-0"><?= $countLactating ?></h4>
                <span class="text-[10px] text-pink-600 fw-semibold">Postpartum</span>
            </a>
        </div>
        <!-- Infants -->
        <div class="col-6 col-sm-4 col-md-2">
            <a href="<?= base_url('residents/index.php?vulnerability=infant') ?>" class="bg-white p-2.5 rounded-xl border <?= $vulnerability === 'infant' ? 'border-cyan-500 ring-2 ring-cyan-500/20' : 'border-slate-200' ?> shadow-sm d-block text-decoration-none h-100">
                <span class="text-info text-[11px] d-block fw-semibold uppercase"><i class="fa-solid fa-baby me-1"></i> Infants</span>
                <h4 class="font-bold text-slate-900 mb-0"><?= $countInfants ?></h4>
                <span class="text-[10px] text-info fw-semibold">0-11 Months</span>
            </a>
        </div>
        <!-- Seniors -->
        <div class="col-6 col-sm-4 col-md-2">
            <a href="<?= base_url('residents/index.php?vulnerability=senior') ?>" class="bg-white p-2.5 rounded-xl border <?= $vulnerability === 'senior' ? 'border-amber-500 ring-2 ring-amber-500/20' : 'border-slate-200' ?> shadow-sm d-block text-decoration-none h-100">
                <span class="text-warning-emphasis text-[11px] d-block fw-semibold uppercase"><i class="fa-solid fa-person-cane me-1"></i> Seniors</span>
                <h4 class="font-bold text-slate-900 mb-0"><?= $countSeniors ?></h4>
                <span class="text-[10px] text-warning-emphasis fw-semibold">60+ Wellness</span>
            </a>
        </div>
        <!-- PWD -->
        <div class="col-6 col-sm-4 col-md-2">
            <a href="<?= base_url('residents/index.php?vulnerability=pwd') ?>" class="bg-white p-2.5 rounded-xl border <?= $vulnerability === 'pwd' ? 'border-purple-500 ring-2 ring-purple-500/20' : 'border-slate-200' ?> shadow-sm d-block text-decoration-none h-100">
                <span class="text-purple-600 text-[11px] d-block fw-semibold uppercase"><i class="fa-solid fa-wheelchair me-1"></i> PWD</span>
                <h4 class="font-bold text-slate-900 mb-0"><?= $countPwd ?></h4>
                <span class="text-[10px] text-purple-600 fw-semibold">Disability Aid</span>
            </a>
        </div>
        <!-- Solo Parents -->
        <div class="col-6 col-sm-4 col-md-2">
            <a href="<?= base_url('residents/index.php?vulnerability=solo_parent') ?>" class="bg-white p-2.5 rounded-xl border <?= $vulnerability === 'solo_parent' ? 'border-sky-500 ring-2 ring-sky-500/20' : 'border-slate-200' ?> shadow-sm d-block text-decoration-none h-100">
                <span class="text-sky-700 text-[11px] d-block fw-semibold uppercase"><i class="fa-solid fa-people-roof me-1"></i> Solo Parents</span>
                <h4 class="font-bold text-slate-900 mb-0"><?= $countSoloParent ?></h4>
                <span class="text-[10px] text-sky-700 fw-semibold">RA 11861</span>
            </a>
        </div>
        <!-- Bedridden -->
        <div class="col-6 col-sm-4 col-md-2">
            <a href="<?= base_url('residents/index.php?vulnerability=bedridden') ?>" class="bg-white p-2.5 rounded-xl border <?= $vulnerability === 'bedridden' ? 'border-blue-600 ring-2 ring-blue-600/20' : 'border-slate-200' ?> shadow-sm d-block text-decoration-none h-100">
                <span class="text-blue-700 text-[11px] d-block fw-semibold uppercase"><i class="fa-solid fa-bed-pulse me-1"></i> Bedridden</span>
                <h4 class="font-bold text-slate-900 mb-0"><?= $countBedridden ?></h4>
                <span class="text-[10px] text-blue-700 fw-semibold">Home Care</span>
            </a>
        </div>
        <!-- HPN / DM -->
        <div class="col-6 col-sm-4 col-md-2">
            <a href="<?= base_url('residents/index.php?vulnerability=hypertension') ?>" class="bg-white p-2.5 rounded-xl border <?= in_array($vulnerability, ['hypertension', 'diabetes']) ? 'border-danger ring-2 ring-danger/20' : 'border-slate-200' ?> shadow-sm d-block text-decoration-none h-100">
                <span class="text-danger text-[11px] d-block fw-semibold uppercase"><i class="fa-solid fa-heart-pulse me-1"></i> HPN / DM</span>
                <h4 class="font-bold text-slate-900 mb-0"><?= $countHpnDm ?></h4>
                <span class="text-[10px] text-danger fw-semibold">Chronic Check</span>
            </a>
        </div>
        <!-- Malnourished -->
        <div class="col-6 col-sm-4 col-md-2">
            <a href="<?= base_url('residents/index.php?vulnerability=malnutrition') ?>" class="bg-white p-2.5 rounded-xl border <?= $vulnerability === 'malnutrition' ? 'border-amber-600 ring-2 ring-amber-600/20' : 'border-slate-200' ?> shadow-sm d-block text-decoration-none h-100">
                <span class="text-amber-800 text-[11px] d-block fw-semibold uppercase"><i class="fa-solid fa-bowl-food me-1"></i> Malnourished</span>
                <h4 class="font-bold text-slate-900 mb-0"><?= $countMalnourished ?></h4>
                <span class="text-[10px] text-amber-800 fw-semibold">OPT+ Feeding</span>
            </a>
        </div>
        <!-- 4Ps -->
        <div class="col-6 col-sm-4 col-md-2">
            <a href="<?= base_url('residents/index.php?vulnerability=4ps') ?>" class="bg-white p-2.5 rounded-xl border <?= $vulnerability === '4ps' ? 'border-emerald-600 ring-2 ring-emerald-600/20' : 'border-slate-200' ?> shadow-sm d-block text-decoration-none h-100">
                <span class="text-emerald-700 text-[11px] d-block fw-semibold uppercase"><i class="fa-solid fa-hand-holding-medical me-1"></i> 4Ps Families</span>
                <h4 class="font-bold text-slate-900 mb-0"><?= $count4Ps ?></h4>
                <span class="text-[10px] text-emerald-700 fw-semibold">Pantawid Aid</span>
            </a>
        </div>
        <!-- Pending Profiling -->
        <div class="col-6 col-sm-4 col-md-2">
            <a href="<?= base_url('residents/index.php?vulnerability=pending_profiling') ?>" class="bg-white p-2.5 rounded-xl border <?= $vulnerability === 'pending_profiling' ? 'border-amber-500 ring-2 ring-amber-500/20 bg-amber-50/30' : 'border-slate-200' ?> shadow-sm d-block text-decoration-none h-100">
                <span class="text-amber-700 text-[11px] d-block fw-semibold uppercase"><i class="fa-solid fa-clock-rotate-left me-1"></i> Profiling</span>
                <h4 class="font-bold text-slate-900 mb-0"><?= $countPendingProfiling ?></h4>
                <span class="text-[10px] text-amber-700 fw-semibold">Needs BHW Visit</span>
            </a>
        </div>
    </div>

    <!-- Filter & Search Bar -->
    <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm">
        <form method="GET" action="<?= base_url('residents/index.php') ?>" class="row g-2 align-items-center text-xs">
            <div class="col-12 col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search name or family code..." class="form-control border-start-0 ps-0 text-xs">
                </div>
            </div>
            <div class="col-12 col-md-3">
                <select name="vulnerability" class="form-select text-xs">
                    <option value="">-- All Beneficiary & Health Categories --</option>
                    <option value="pregnant" <?= $vulnerability === 'pregnant' ? 'selected' : '' ?>>Pregnant Mothers (<?= $countPregnant ?>)</option>
                    <option value="lactating" <?= $vulnerability === 'lactating' ? 'selected' : '' ?>>Lactating Mothers (<?= $countLactating ?>)</option>
                    <option value="infant" <?= $vulnerability === 'infant' ? 'selected' : '' ?>>Infants (0-11m) (<?= $countInfants ?>)</option>
                    <option value="under5" <?= $vulnerability === 'under5' ? 'selected' : '' ?>>Children Under 5</option>
                    <option value="senior" <?= $vulnerability === 'senior' ? 'selected' : '' ?>>Senior Citizens (60+) (<?= $countSeniors ?>)</option>
                    <option value="pwd" <?= $vulnerability === 'pwd' ? 'selected' : '' ?>>Persons with Disability (<?= $countPwd ?>)</option>
                    <option value="solo_parent" <?= $vulnerability === 'solo_parent' ? 'selected' : '' ?>>Solo Parents RA 11861 (<?= $countSoloParent ?>)</option>
                    <option value="bedridden" <?= $vulnerability === 'bedridden' ? 'selected' : '' ?>>Bedridden / Homebound (<?= $countBedridden ?>)</option>
                    <option value="hypertension" <?= $vulnerability === 'hypertension' ? 'selected' : '' ?>>Hypertension Cases</option>
                    <option value="diabetes" <?= $vulnerability === 'diabetes' ? 'selected' : '' ?>>Diabetes Cases</option>
                    <option value="malnutrition" <?= $vulnerability === 'malnutrition' ? 'selected' : '' ?>>Malnourished Children (<?= $countMalnourished ?>)</option>
                    <option value="4ps" <?= $vulnerability === '4ps' ? 'selected' : '' ?>>4Ps Beneficiary Families (<?= $count4Ps ?>)</option>
                    <option value="pending_profiling" <?= $vulnerability === 'pending_profiling' ? 'selected' : '' ?>>Pending BHW Profiling (<?= $countPendingProfiling ?>)</option>
                </select>
            </div>
            <div class="col-12 col-md-3">
                <select name="purok" class="form-select text-xs">
                    <option value="">-- All Zones / Sitios --</option>
                    <?php foreach ($zones as $z): ?>
                        <option value="<?= e($z) ?>" <?= $zoneFilter === $z ? 'selected' : '' ?>><?= e($z) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-lgu w-100 d-flex align-items-center justify-content-center gap-1.5 text-xs py-2">
                    <i class="fa-solid fa-filter"></i>
                    <span>Filter</span>
                </button>
                <?php if ($search !== '' || $vulnerability !== '' || $zoneFilter !== ''): ?>
                    <a href="<?= base_url('residents/index.php') ?>" class="btn btn-outline-secondary d-flex align-items-center justify-content-center px-3 text-xs" title="Reset Filters">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Residents Data Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-3 border-b border-slate-100 d-flex justify-content-between align-items-center">
            <h3 class="font-bold text-sm text-slate-900 mb-0 d-flex align-items-center gap-2">
                <i class="fa-solid fa-id-card-clip text-teal-700"></i>
                <span>Resident Master Records (<?= count($residents) ?>)</span>
            </h3>
            <span class="text-xs text-muted">Use <strong>View</strong> to open quick modal profile</span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle text-xs">
                <thead class="bg-light text-uppercase tracking-wider text-muted border-bottom" style="font-size: 0.68rem;">
                    <tr>
                        <th class="ps-4">Resident Name</th>
                        <th>Age / Sex</th>
                        <th>Household & Sitio</th>
                        <th>Health Vulnerabilities</th>
                        <th>PhilHealth #</th>
                        <th>Contact Number</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($residents)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-user-slash fs-2 d-block mb-2 text-slate-300"></i>
                                No resident records found matching criteria.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($residents as $r): 
                            $age = (int)date_diff(date_create($r['date_of_birth']), date_create('today'))->y;
                            $fullName = $r['last_name'] . ', ' . $r['first_name'] . ($r['middle_name'] ? ' ' . substr($r['middle_name'], 0, 1) . '.' : '') . ($r['suffix'] ? ' ' . $r['suffix'] : '');
                        ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="w-7 h-7 rounded-circle d-flex align-items-center justify-content-center text-white fw-bold text-[10px]" style="background-color: <?= $r['sex'] === 'Female' ? '#db2777' : '#0284c7' ?>;">
                                            <?= strtoupper(substr($r['first_name'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <span class="fw-bold text-dark d-block"><?= e($fullName) ?></span>
                                            <?php if ($r['is_head']): ?>
                                                <span class="badge bg-amber-50 text-amber-900 border border-amber-300" style="font-size: 0.65rem;"><i class="fa-solid fa-crown text-amber-600 me-1"></i> Head of Family</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="fw-semibold text-dark"><?= $age ?> yrs old</span>
                                    <div class="text-muted" style="font-size: 0.7rem;"><?= e($r['sex']) ?> &bull; <?= e($r['civil_status']) ?></div>
                                </td>
                                <td>
                                    <span class="badge bg-emerald-50 text-emerald-800 border border-emerald-200 fw-semibold">
                                        <i class="fa-solid fa-location-dot me-1"></i> <?= e($r['purok']) ?>
                                    </span>
                                    <div class="font-monospace text-muted mt-0.5" style="font-size: 0.7rem;"><?= e($r['household_number']) ?></div>
                                </td>
                                <td>
                                    <div class="badge-cluster">
                                        <?php if ($r['is_pregnant']): ?>
                                            <span class="badge bg-pink-100 text-pink-700 border border-pink-200"><i class="fa-solid fa-person-pregnant me-1"></i> Pregnant</span>
                                        <?php endif; ?>
                                        <?php if ($r['is_lactating']): ?>
                                            <span class="badge bg-pink-50 text-pink-600 border border-pink-200"><i class="fa-solid fa-baby-carriage me-1"></i> Lactating</span>
                                        <?php endif; ?>
                                        <?php if ($r['is_infant']): ?>
                                            <span class="badge bg-cyan-100 text-cyan-800 border border-cyan-200"><i class="fa-solid fa-baby me-1"></i> Infant (0-11m)</span>
                                        <?php elseif ($age < 5): ?>
                                            <span class="badge bg-amber-50 text-amber-700 border border-amber-200"><i class="fa-solid fa-child-reaching me-1"></i> Child (&lt;5yo)</span>
                                        <?php endif; ?>
                                        <?php if ($r['is_senior']): ?>
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle"><i class="fa-solid fa-person-cane me-1"></i> Senior (60+)</span>
                                        <?php endif; ?>
                                        <?php if ($r['is_pwd']): ?>
                                            <span class="badge bg-purple-100 text-purple-700 border border-purple-200"><i class="fa-solid fa-wheelchair me-1"></i> PWD</span>
                                        <?php endif; ?>
                                        <?php if ($r['is_solo_parent']): ?>
                                            <span class="badge bg-sky-100 text-sky-800 border border-sky-200"><i class="fa-solid fa-people-roof me-1"></i> Solo Parent</span>
                                        <?php endif; ?>
                                        <?php if ($r['is_bedridden']): ?>
                                            <span class="badge bg-blue-100 text-blue-800 border border-blue-200"><i class="fa-solid fa-bed-pulse me-1"></i> Bedridden</span>
                                        <?php endif; ?>
                                        <?php if ($r['has_hypertension']): ?>
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle"><i class="fa-solid fa-heart-pulse me-1"></i> HPN</span>
                                        <?php endif; ?>
                                        <?php if ($r['has_diabetes']): ?>
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle"><i class="fa-solid fa-droplet me-1"></i> DM</span>
                                        <?php endif; ?>
                                        <?php if ($r['has_malnutrition']): ?>
                                            <span class="badge bg-amber-100 text-amber-900 border border-amber-300"><i class="fa-solid fa-bowl-food me-1"></i> Malnourished</span>
                                        <?php endif; ?>
                                        <?php if (stripos($r['income_bracket'] ?? '', '4ps') !== false): ?>
                                            <span class="badge bg-emerald-100 text-emerald-800 border border-emerald-200"><i class="fa-solid fa-hand-holding-medical me-1"></i> 4Ps</span>
                                        <?php endif; ?>
                                        <?php if (strpos($r['medical_notes'] ?? '', 'Pending in-person clinical profiling') !== false): ?>
                                            <span class="badge bg-amber-100 text-amber-800 border border-amber-300">
                                                <i class="fa-solid fa-clock-rotate-left me-1"></i> Needs Profiling
                                            </span>
                                        <?php elseif (!$r['is_pregnant'] && !$r['is_lactating'] && !$r['is_infant'] && $age >= 5 && !$r['is_senior'] && !$r['is_pwd'] && !$r['is_solo_parent'] && !$r['is_bedridden'] && !$r['has_hypertension'] && !$r['has_diabetes'] && !$r['has_malnutrition'] && stripos($r['income_bracket'] ?? '', '4ps') === false): ?>
                                            <span class="text-muted" style="font-size: 0.7rem;">General Resident</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if (!empty($r['philhealth_number'])): ?>
                                        <span class="font-monospace text-emerald-700 fw-semibold"><?= e($r['philhealth_number']) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted fst-italic">—</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($r['contact_number'] ?: '—') ?></td>
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex gap-1">
                                        <?php 
                                        $canProfileThis = $canProfile && (!$isBhw || in_array($r['purok'], $assignedZones));
                                        $needsProfiling = strpos($r['medical_notes'] ?? '', 'Pending in-person clinical profiling') !== false;
                                        ?>
                                        <?php if ($canProfileThis): ?>
                                            <button type="button" class="btn btn-sm <?= $needsProfiling ? 'btn-warning text-dark font-bold shadow-2xs' : 'btn-outline-teal text-teal-800' ?> py-1 px-2.5 js-modal-profile-btn"
                                                data-bs-toggle="modal"
                                                data-bs-target="#profileResidentModal"
                                                data-id="<?= $r['id'] ?>"
                                                data-name="<?= e($fullName) ?>"
                                                data-dob="<?= e($r['date_of_birth']) ?>"
                                                data-age="<?= $age ?>"
                                                data-sex="<?= e($r['sex']) ?>"
                                                data-purok="<?= e($r['purok']) ?>"
                                                data-hh="<?= e($r['household_number']) ?>"
                                                data-philhealth="<?= e($r['philhealth_number'] ?? '') ?>"
                                                data-pregnant="<?= $r['is_pregnant'] ?>"
                                                data-lactating="<?= $r['is_lactating'] ?>"
                                                data-infant="<?= $r['is_infant'] ?>"
                                                data-senior="<?= $r['is_senior'] ?>"
                                                data-pwd="<?= $r['is_pwd'] ?>"
                                                data-solo-parent="<?= $r['is_solo_parent'] ?>"
                                                data-bedridden="<?= $r['is_bedridden'] ?>"
                                                data-hpn="<?= $r['has_hypertension'] ?>"
                                                data-dm="<?= $r['has_diabetes'] ?>"
                                                data-mal="<?= $r['has_malnutrition'] ?>"
                                                data-immu="<?= e($r['immunization_status'] ?? '') ?>"
                                                data-notes="<?= e($r['medical_notes'] ?? '') ?>"
                                                title="<?= $needsProfiling ? 'In-Person Clinical Health Profiling Needed' : 'Update Beneficiary Profile' ?>">
                                                <i class="fa-solid <?= $needsProfiling ? 'fa-clipboard-user' : 'fa-user-pen' ?> me-1"></i>
                                                <span><?= $needsProfiling ? 'Profile Resident' : 'Profile' ?></span>
                                            </button>
                                        <?php endif; ?>
                                        <!-- Quick Modal View Button -->
                                        <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2.5 js-quick-view-res"
                                            data-bs-toggle="modal"
                                            data-bs-target="#viewResidentModal"
                                            data-id="<?= $r['id'] ?>"
                                            data-name="<?= e($fullName) ?>"
                                            data-dob="<?= e($r['date_of_birth']) ?>"
                                            data-age="<?= $age ?>"
                                            data-sex="<?= e($r['sex']) ?>"
                                            data-civil="<?= e($r['civil_status']) ?>"
                                            data-household="<?= e($r['household_number']) ?>"
                                            data-head="<?= e($r['head_name']) ?>"
                                            data-purok="<?= e($r['purok']) ?>"
                                            data-philhealth="<?= e($r['philhealth_number'] ?? '') ?>"
                                            data-contact="<?= e($r['contact_number'] ?? '') ?>"
                                            data-notes="<?= e($r['medical_notes'] ?? '') ?>"
                                            data-pregnant="<?= $r['is_pregnant'] ? '1' : '0' ?>"
                                            data-lactating="<?= $r['is_lactating'] ? '1' : '0' ?>"
                                            data-infant="<?= $r['is_infant'] ? '1' : '0' ?>"
                                            data-senior="<?= $r['is_senior'] ? '1' : '0' ?>"
                                            data-pwd="<?= $r['is_pwd'] ? '1' : '0' ?>"
                                            data-solo-parent="<?= $r['is_solo_parent'] ? '1' : '0' ?>"
                                            data-bedridden="<?= $r['is_bedridden'] ? '1' : '0' ?>"
                                            data-hpn="<?= $r['has_hypertension'] ? '1' : '0' ?>"
                                            data-dm="<?= $r['has_diabetes'] ? '1' : '0' ?>"
                                            data-mal="<?= $r['has_malnutrition'] ? '1' : '0' ?>"
                                            data-4ps="<?= stripos($r['income_bracket'] ?? '', '4ps') !== false ? '1' : '0' ?>"
                                            title="Quick View Health Profile">
                                            <i class="fa-solid fa-eye me-1"></i> View
                                        </button>

                                        <a href="<?= base_url('residents/edit.php?id=' . $r['id']) ?>" class="btn btn-sm btn-outline-secondary py-1 px-2" title="Edit Resident">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>

                                        <?php if (has_role(['admin', 'secretary'])): ?>
                                            <a href="<?= base_url('residents/delete.php?id=' . $r['id'] . '&csrf_token=' . csrf_token()) ?>" onclick="return confirm('Are you sure you want to delete this resident record?')" class="btn btn-sm btn-outline-danger py-1 px-2" title="Delete Resident">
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
            <span>Showing <?= count($residents) ?> registered resident(s)</span>
            <span class="fw-semibold text-teal-700">Barangay Pasil Masterlist</span>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL 1: REGISTER NEW RESIDENT (MODULAR)   -->
<!-- ========================================== -->
<div class="modal fade" id="addResidentModal" tabindex="-1" aria-labelledby="addResidentModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <form method="POST" action="<?= base_url('residents/create.php') ?>" class="modal-content border-0 shadow-lg rounded-2xl overflow-hidden">
            <?= csrf_field() ?>
            <div class="modal-header bg-teal-800 text-white p-3 sm:p-4 shrink-0">
                <div class="d-flex align-items-center gap-2">
                    <div class="w-8 h-8 rounded bg-white/20 d-flex align-items-center justify-content-center flex-shrink-0">
                        <i class="fa-solid fa-user-plus"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold fs-6 mb-0 text-white" id="addResidentModalLabel">Register New Resident Record</h5>
                        <p class="text-white/80 small mb-0" style="font-size: 0.72rem;">Add family member profile with health risk flags</p>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4 text-xs overflow-y-auto" style="max-height: calc(85vh - 130px);">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-bold text-dark">Target Household Registry *</label>
                        <select name="household_id" required class="form-select">
                            <option value="">-- Select Household (Sitio & Head Name) --</option>
                            <?php foreach ($householdsList as $h): ?>
                                <option value="<?= $h['id'] ?>"><?= e($h['household_number']) ?> &mdash; <?= (empty($h['head_name']) || $h['head_name'] === 'Pending Head Assignment') ? '[Pending Head Assignment]' : 'Head: ' . e($h['head_name']) ?> (<?= e($h['purok']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark">First Name *</label>
                        <input type="text" name="first_name" required placeholder="e.g. Maria" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold text-dark">Middle Name</label>
                        <input type="text" name="middle_name" placeholder="e.g. Santos" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold text-dark">Last Name *</label>
                        <input type="text" name="last_name" required placeholder="e.g. Clara" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-bold text-dark">Suffix</label>
                        <input type="text" name="suffix" placeholder="Jr., III" class="form-control">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark">Date of Birth *</label>
                        <input type="date" name="date_of_birth" required class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark">Sex *</label>
                        <select name="sex" required class="form-select">
                            <option value="Female" selected>Female</option>
                            <option value="Male">Male</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark">Civil Status</label>
                        <select name="civil_status" class="form-select">
                            <option value="Single" selected>Single</option>
                            <option value="Married">Married</option>
                            <option value="Widowed">Widowed</option>
                            <option value="Separated">Separated</option>
                        </select>
                    </div>

                    <!-- Vulnerabilities Checkbox Grid -->
                    <div class="col-12">
                        <div class="bg-light p-3 rounded border">
                            <label class="form-label fw-bold text-dark d-block mb-2 text-uppercase" style="font-size: 0.7rem;">
                                Priority Health Vulnerability & Demographic Indicators
                            </label>
                            <div class="row g-2">
                                <div class="col-6 col-sm-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_pregnant" id="m_is_pregnant" value="1">
                                        <label class="form-check-label text-pink-700 fw-semibold" for="m_is_pregnant">Pregnant Mother</label>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_lactating" id="m_is_lactating" value="1">
                                        <label class="form-check-label text-pink-700 fw-semibold" for="m_is_lactating">Lactating Mother</label>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_infant" id="m_is_infant" value="1">
                                        <label class="form-check-label text-info-emphasis fw-semibold" for="m_is_infant">Infant (0-12m)</label>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_senior" id="m_is_senior" value="1">
                                        <label class="form-check-label text-warning-emphasis fw-semibold" for="m_is_senior">Senior (60+)</label>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_pwd" id="m_is_pwd" value="1">
                                        <label class="form-check-label text-purple-700 fw-semibold" for="m_is_pwd">PWD</label>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="has_hypertension" id="m_has_hpn" value="1">
                                        <label class="form-check-label text-danger fw-semibold" for="m_has_hpn">Hypertension</label>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="has_diabetes" id="m_has_dm" value="1">
                                        <label class="form-check-label text-danger fw-semibold" for="m_has_dm">Diabetes</label>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_solo_parent" id="m_is_solo_parent" value="1">
                                        <label class="form-check-label text-sky-700 fw-semibold" for="m_is_solo_parent">Solo Parent (RA 11861)</label>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_bedridden" id="m_is_bedridden" value="1">
                                        <label class="form-check-label text-blue-800 fw-semibold" for="m_is_bedridden">Bedridden</label>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="has_malnutrition" id="m_has_mal" value="1">
                                        <label class="form-check-label text-amber-900 fw-semibold" for="m_has_mal">Malnourished</label>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 pt-2 border-top">
                                    <div class="form-check d-flex align-items-center gap-2">
                                        <input class="form-check-input" type="checkbox" name="is_head" id="m_is_head" value="1">
                                        <label class="form-check-label text-amber-950 fw-bold mb-0" for="m_is_head">
                                            <i class="fa-solid fa-crown text-amber-600 me-1"></i> Designate as Head of Household (Updates Household Record)
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">PhilHealth Number</label>
                        <input type="text" name="philhealth_number" placeholder="12-xxxxxxxx-x" class="form-control font-monospace">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Mobile Contact Number</label>
                        <input type="text" name="contact_number" placeholder="09xxxxxxxxx" class="form-control">
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-bold text-dark">Medical Notes / Maintenance Medications</label>
                        <textarea name="medical_notes" rows="2" placeholder="e.g. Amlodipine 5mg OD, allergies, prenatal supplements..." class="form-control"></textarea>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-light p-3 border-top d-flex justify-content-end gap-2 shrink-0">
                <button type="button" class="btn btn-light px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-lgu px-4">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Register Resident
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: IN-PERSON CLINICAL & BENEFICIARY PROFILING (BHW) -->
<!-- ======================================================== -->
<div class="modal fade" id="profileResidentModal" tabindex="-1" aria-labelledby="profileResidentModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <form method="POST" action="<?= base_url('residents/index.php') ?>" class="modal-content border-0 shadow-lg rounded-2xl overflow-hidden">
            <?= csrf_field() ?>
            <div class="modal-header bg-emerald-800 text-white p-3 sm:p-4 shrink-0">
                <div class="d-flex align-items-center gap-2">
                    <div class="w-8 h-8 rounded bg-white/20 d-flex align-items-center justify-content-center flex-shrink-0">
                        <i class="fa-solid fa-clipboard-user text-white"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold fs-6 mb-0 text-white" id="profileResidentModalLabel">Beneficiary Health Profiling & Risk Assessment</h5>
                        <p class="text-white/80 small mb-0" style="font-size: 0.72rem;">Barangay Pasil BHW Healthcare Surveillance & Vulnerability Profiling</p>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4 text-xs overflow-y-auto" style="max-height: calc(85vh - 130px);">
                <input type="hidden" name="action" value="profile_resident">
                <input type="hidden" name="resident_id" id="prof_res_id" value="">

                <!-- Resident Identity Card -->
                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 mb-3 d-flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="text-muted d-block" style="font-size: 0.68rem;">Resident Name</span>
                        <h6 class="fw-bold text-slate-900 mb-0" id="prof_res_name">—</h6>
                        <span class="text-muted" style="font-size: 0.72rem;" id="prof_res_meta">—</span>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-emerald-100 text-emerald-800 border border-emerald-300 font-monospace" id="prof_res_hh">—</span>
                        <div class="text-slate-600 fw-semibold mt-0.5" style="font-size: 0.72rem;">
                            <i class="fa-solid fa-location-dot text-emerald-700 me-1"></i><span id="prof_res_purok">—</span>
                        </div>
                    </div>
                </div>

                <!-- Target Beneficiaries Grid with 10 Profiling Switches -->
                <div class="mb-3">
                    <div class="d-flex align-items-center justify-content-between border-b border-slate-100 pb-2 mb-2">
                        <label class="form-label fw-bold text-dark mb-0 d-flex align-items-center gap-1.5">
                            <i class="fa-solid fa-bullseye text-emerald-700"></i>
                            <span>Target Beneficiaries & Vulnerability Indicators *</span>
                        </label>
                        <span class="text-muted" style="font-size: 0.7rem;">Toggle all applicable sectors for this resident</span>
                    </div>

                    <div class="row g-2">
                        <!-- Pregnant Mother -->
                        <div class="col-12 col-sm-6">
                            <label class="p-2 border rounded-xl bg-light d-flex align-items-center justify-content-between cursor-pointer w-100 mb-0 hover:bg-pink-50 transition" for="prof_pregnant">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="w-7 h-7 rounded-lg bg-pink-100 text-pink-700 d-flex align-items-center justify-content-center shrink-0">
                                        <i class="fa-solid fa-person-breastfeeding text-xs"></i>
                                    </div>
                                    <div>
                                        <span class="fw-bold text-dark d-block" style="font-size: 0.75rem;">Pregnant Mother</span>
                                        <span class="text-muted d-block" style="font-size: 0.65rem;">Prenatal care & maternal health</span>
                                    </div>
                                </div>
                                <div class="form-check form-switch m-0 ms-1">
                                    <input class="form-check-input cursor-pointer" type="checkbox" name="is_pregnant" id="prof_pregnant" value="1" role="switch">
                                </div>
                            </label>
                        </div>

                        <!-- Lactating Mother -->
                        <div class="col-12 col-sm-6">
                            <label class="p-2 border rounded-xl bg-light d-flex align-items-center justify-content-between cursor-pointer w-100 mb-0 hover:bg-pink-50 transition" for="prof_lactating">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="w-7 h-7 rounded-lg bg-pink-50 text-pink-600 border border-pink-200 d-flex align-items-center justify-content-center shrink-0">
                                        <i class="fa-solid fa-baby-carriage text-xs"></i>
                                    </div>
                                    <div>
                                        <span class="fw-bold text-dark d-block" style="font-size: 0.75rem;">Lactating Mother</span>
                                        <span class="text-muted d-block" style="font-size: 0.65rem;">Postpartum & breastfeeding</span>
                                    </div>
                                </div>
                                <div class="form-check form-switch m-0 ms-1">
                                    <input class="form-check-input cursor-pointer" type="checkbox" name="is_lactating" id="prof_lactating" value="1" role="switch">
                                </div>
                            </label>
                        </div>

                        <!-- Infant (0-11 mos) -->
                        <div class="col-12 col-sm-6">
                            <label class="p-2 border rounded-xl bg-light d-flex align-items-center justify-content-between cursor-pointer w-100 mb-0 hover:bg-amber-50 transition" for="prof_infant">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="w-7 h-7 rounded-lg bg-amber-100 text-amber-800 d-flex align-items-center justify-content-center shrink-0">
                                        <i class="fa-solid fa-baby text-xs"></i>
                                    </div>
                                    <div>
                                        <span class="fw-bold text-dark d-block" style="font-size: 0.75rem;">Infant (0-11 mos)</span>
                                        <span class="text-muted d-block" style="font-size: 0.65rem;">EPI routine immunization</span>
                                    </div>
                                </div>
                                <div class="form-check form-switch m-0 ms-1">
                                    <input class="form-check-input cursor-pointer" type="checkbox" name="is_infant" id="prof_infant" value="1" role="switch">
                                </div>
                            </label>
                        </div>

                        <!-- Senior Citizen (60+) -->
                        <div class="col-12 col-sm-6">
                            <label class="p-2 border rounded-xl bg-light d-flex align-items-center justify-content-between cursor-pointer w-100 mb-0 hover:bg-indigo-50 transition" for="prof_senior">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="w-7 h-7 rounded-lg bg-indigo-100 text-indigo-700 d-flex align-items-center justify-content-center shrink-0">
                                        <i class="fa-solid fa-person-cane text-xs"></i>
                                    </div>
                                    <div>
                                        <span class="fw-bold text-dark d-block" style="font-size: 0.75rem;">Senior Citizen (60+)</span>
                                        <span class="text-muted d-block" style="font-size: 0.65rem;">OSCA geriatric wellness</span>
                                    </div>
                                </div>
                                <div class="form-check form-switch m-0 ms-1">
                                    <input class="form-check-input cursor-pointer" type="checkbox" name="is_senior" id="prof_senior" value="1" role="switch">
                                </div>
                            </label>
                        </div>

                        <!-- Persons with Disability (PWD) -->
                        <div class="col-12 col-sm-6">
                            <label class="p-2 border rounded-xl bg-light d-flex align-items-center justify-content-between cursor-pointer w-100 mb-0 hover:bg-purple-50 transition" for="prof_pwd">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="w-7 h-7 rounded-lg bg-purple-100 text-purple-800 d-flex align-items-center justify-content-center shrink-0">
                                        <i class="fa-solid fa-wheelchair text-xs"></i>
                                    </div>
                                    <div>
                                        <span class="fw-bold text-dark d-block" style="font-size: 0.75rem;">Persons with Disability (PWD)</span>
                                        <span class="text-muted d-block" style="font-size: 0.65rem;">Mobility & assistive healthcare</span>
                                    </div>
                                </div>
                                <div class="form-check form-switch m-0 ms-1">
                                    <input class="form-check-input cursor-pointer" type="checkbox" name="is_pwd" id="prof_pwd" value="1" role="switch">
                                </div>
                            </label>
                        </div>

                        <!-- Solo Parents -->
                        <div class="col-12 col-sm-6">
                            <label class="p-2 border rounded-xl bg-light d-flex align-items-center justify-content-between cursor-pointer w-100 mb-0 hover:bg-sky-50 transition" for="prof_solo_parent">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="w-7 h-7 rounded-lg bg-sky-100 text-sky-800 d-flex align-items-center justify-content-center shrink-0">
                                        <i class="fa-solid fa-people-roof text-xs"></i>
                                    </div>
                                    <div>
                                        <span class="fw-bold text-dark d-block" style="font-size: 0.75rem;">Solo Parent (RA 11861)</span>
                                        <span class="text-muted d-block" style="font-size: 0.65rem;">Solo parent welfare aid</span>
                                    </div>
                                </div>
                                <div class="form-check form-switch m-0 ms-1">
                                    <input class="form-check-input cursor-pointer" type="checkbox" name="is_solo_parent" id="prof_solo_parent" value="1" role="switch">
                                </div>
                            </label>
                        </div>

                        <!-- Bedridden / Homebound -->
                        <div class="col-12 col-sm-6">
                            <label class="p-2 border rounded-xl bg-light d-flex align-items-center justify-content-between cursor-pointer w-100 mb-0 hover:bg-blue-50 transition" for="prof_bedridden">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="w-7 h-7 rounded-lg bg-blue-100 text-blue-800 d-flex align-items-center justify-content-center shrink-0">
                                        <i class="fa-solid fa-bed-pulse text-xs"></i>
                                    </div>
                                    <div>
                                        <span class="fw-bold text-dark d-block" style="font-size: 0.75rem;">Bedridden / Homebound</span>
                                        <span class="text-muted d-block" style="font-size: 0.65rem;">Requires home visit checkup</span>
                                    </div>
                                </div>
                                <div class="form-check form-switch m-0 ms-1">
                                    <input class="form-check-input cursor-pointer" type="checkbox" name="is_bedridden" id="prof_bedridden" value="1" role="switch">
                                </div>
                            </label>
                        </div>

                        <!-- Malnourished / Underweight -->
                        <div class="col-12 col-sm-6">
                            <label class="p-2 border rounded-xl bg-light d-flex align-items-center justify-content-between cursor-pointer w-100 mb-0 hover:bg-amber-50 transition" for="prof_mal">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="w-7 h-7 rounded-lg bg-amber-100 text-amber-900 d-flex align-items-center justify-content-center shrink-0">
                                        <i class="fa-solid fa-bowl-food text-xs"></i>
                                    </div>
                                    <div>
                                        <span class="fw-bold text-dark d-block" style="font-size: 0.75rem;">Malnourished / Underweight</span>
                                        <span class="text-muted d-block" style="font-size: 0.65rem;">OPT+ supplementary feeding</span>
                                    </div>
                                </div>
                                <div class="form-check form-switch m-0 ms-1">
                                    <input class="form-check-input cursor-pointer" type="checkbox" name="has_malnutrition" id="prof_mal" value="1" role="switch">
                                </div>
                            </label>
                        </div>

                        <!-- Hypertension -->
                        <div class="col-12 col-sm-6">
                            <label class="p-2 border rounded-xl bg-light d-flex align-items-center justify-content-between cursor-pointer w-100 mb-0 hover:bg-rose-50 transition" for="prof_hpn">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="w-7 h-7 rounded-lg bg-rose-100 text-rose-700 d-flex align-items-center justify-content-center shrink-0">
                                        <i class="fa-solid fa-heart-pulse text-xs"></i>
                                    </div>
                                    <div>
                                        <span class="fw-bold text-dark d-block" style="font-size: 0.75rem;">Hypertension (HPN)</span>
                                        <span class="text-muted d-block" style="font-size: 0.65rem;">BP monitoring & maintenance</span>
                                    </div>
                                </div>
                                <div class="form-check form-switch m-0 ms-1">
                                    <input class="form-check-input cursor-pointer" type="checkbox" name="has_hypertension" id="prof_hpn" value="1" role="switch">
                                </div>
                            </label>
                        </div>

                        <!-- Diabetes -->
                        <div class="col-12 col-sm-6">
                            <label class="p-2 border rounded-xl bg-light d-flex align-items-center justify-content-between cursor-pointer w-100 mb-0 hover:bg-rose-50 transition" for="prof_dm">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="w-7 h-7 rounded-lg bg-rose-100 text-rose-700 d-flex align-items-center justify-content-center shrink-0">
                                        <i class="fa-solid fa-droplet text-xs"></i>
                                    </div>
                                    <div>
                                        <span class="fw-bold text-dark d-block" style="font-size: 0.75rem;">Diabetes Mellitus (DM)</span>
                                        <span class="text-muted d-block" style="font-size: 0.65rem;">Blood sugar control & insulin</span>
                                    </div>
                                </div>
                                <div class="form-check form-switch m-0 ms-1">
                                    <input class="form-check-input cursor-pointer" type="checkbox" name="has_diabetes" id="prof_dm" value="1" role="switch">
                                </div>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Clinical & Administrative Fields -->
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark mb-1">PhilHealth Identification #</label>
                        <input type="text" name="philhealth_number" id="prof_philhealth" placeholder="12-xxxxxxxx-x" class="form-control font-monospace">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark mb-1">Immunization Tracking Status</label>
                        <input type="text" name="immunization_status" id="prof_immu" placeholder="e.g. Fully Immunized Child (FIC), Booster 1 & 2" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-bold text-dark mb-1">Medical Assessment Notes & Maintenance Prescriptions</label>
                        <textarea name="medical_notes" id="prof_notes" rows="2" placeholder="Record maintenance medications, allergies, clinical observations..." class="form-control"></textarea>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-light p-3 border-top d-flex justify-content-end gap-2 shrink-0">
                <button type="button" class="btn btn-light px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-lgu px-4">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Save Beneficiary Profile
                </button>
            </div>
        </form>
    </div>
</div>
<!-- ========================================== -->
<!-- MODAL 2: QUICK VIEW RESIDENT PROFILE       -->
<!-- ========================================== -->
<div class="modal fade" id="viewResidentModal" tabindex="-1" aria-labelledby="viewResidentModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-2xl overflow-hidden">
            <div class="modal-header bg-slate-900 text-white p-3">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa-solid fa-id-card text-teal-400 fs-5"></i>
                    <div>
                        <h6 class="modal-title fw-bold mb-0" id="viewResidentModalLabel">Resident Health Card</h6>
                        <span id="vr_hh_badge" class="badge bg-teal-600 font-monospace text-xs">HH-PAS-000</span>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4 text-xs space-y-3">
                <div>
                    <span class="text-muted d-block" style="font-size: 0.7rem;">Resident Full Name</span>
                    <h5 class="fw-bold text-dark mb-0" id="vr_name">—</h5>
                    <div class="text-muted mt-0.5" id="vr_demographics">—</div>
                </div>

                <div class="bg-light p-3 rounded border space-y-2">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Sitio Location:</span>
                        <span class="fw-bold text-emerald-800" id="vr_purok">—</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Family Head:</span>
                        <span class="text-dark" id="vr_head">—</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">PhilHealth ID:</span>
                        <span class="font-monospace fw-bold text-dark" id="vr_philhealth">—</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Contact Phone:</span>
                        <span class="text-dark" id="vr_contact">—</span>
                    </div>
                </div>

                <!-- Vulnerabilities display container -->
                <div class="border p-2.5 rounded">
                    <span class="text-muted d-block mb-1" style="font-size: 0.68rem;">Health Surveillance Indicators:</span>
                    <div id="vr_flags_container" class="d-flex flex-wrap gap-1">
                        <!-- Populated by JS -->
                    </div>
                </div>

                <div class="border p-2.5 rounded bg-slate-50" id="vr_notes_box">
                    <span class="text-muted d-block" style="font-size: 0.68rem;">Medical Notes & Prescriptions:</span>
                    <p class="mb-0 text-slate-700" id="vr_notes">No medical notes recorded.</p>
                </div>
            </div>

            <div class="modal-footer bg-light p-3 d-flex justify-content-between">
                <a href="#" id="vr_schedule_link" class="btn btn-sm btn-outline-success">
                    <i class="fa-solid fa-calendar-plus me-1"></i> Schedule Visit
                </a>
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
// Modular JavaScript event binding for Beneficiary Profiling & Quick View Modals
function initResidentEvents() {
    // In-person clinical & beneficiary profiling modal handler
    const profileButtons = document.querySelectorAll('.js-modal-profile-btn');
    profileButtons.forEach(btn => {
        btn.onclick = function () {
            document.getElementById('prof_res_id').value = this.getAttribute('data-id');
            document.getElementById('prof_res_name').textContent = this.getAttribute('data-name');
            document.getElementById('prof_res_meta').textContent = this.getAttribute('data-age') + ' yrs old • ' + this.getAttribute('data-sex') + ' • Born ' + this.getAttribute('data-dob');
            document.getElementById('prof_res_hh').textContent = this.getAttribute('data-hh');
            document.getElementById('prof_res_purok').textContent = this.getAttribute('data-purok');

            const philEl = document.getElementById('prof_philhealth');
            if (philEl) philEl.value = this.getAttribute('data-philhealth') || '';

            document.getElementById('prof_pregnant').checked = this.getAttribute('data-pregnant') === '1';
            document.getElementById('prof_lactating').checked = this.getAttribute('data-lactating') === '1';
            document.getElementById('prof_infant').checked = this.getAttribute('data-infant') === '1';
            document.getElementById('prof_senior').checked = this.getAttribute('data-senior') === '1';
            document.getElementById('prof_pwd').checked = this.getAttribute('data-pwd') === '1';

            const soloEl = document.getElementById('prof_solo_parent');
            if (soloEl) soloEl.checked = this.getAttribute('data-solo-parent') === '1';

            const bedEl = document.getElementById('prof_bedridden');
            if (bedEl) bedEl.checked = this.getAttribute('data-bedridden') === '1';

            document.getElementById('prof_hpn').checked = this.getAttribute('data-hpn') === '1';
            document.getElementById('prof_dm').checked = this.getAttribute('data-dm') === '1';
            document.getElementById('prof_mal').checked = this.getAttribute('data-mal') === '1';

            document.getElementById('prof_immu').value = this.getAttribute('data-immu') || '';
            const existingNotes = this.getAttribute('data-notes') || '';
            document.getElementById('prof_notes').value = existingNotes.includes('Pending in-person') ? '' : existingNotes;
        };
    });

    const quickViewButtons = document.querySelectorAll('.js-quick-view-res');
    quickViewButtons.forEach(btn => {
        btn.onclick = function () {
            const id = this.getAttribute('data-id');
            const name = this.getAttribute('data-name');
            const dob = this.getAttribute('data-dob');
            const age = this.getAttribute('data-age');
            const sex = this.getAttribute('data-sex');
            const civil = this.getAttribute('data-civil');
            const household = this.getAttribute('data-household');
            const head = this.getAttribute('data-head');
            const purok = this.getAttribute('data-purok');
            const philhealth = this.getAttribute('data-philhealth') || 'Not Enrolled / None';
            const contact = this.getAttribute('data-contact') || 'None recorded';
            const notes = this.getAttribute('data-notes') || 'No medical notes recorded.';

            const isPregnant = this.getAttribute('data-pregnant') === '1';
            const isLactating = this.getAttribute('data-lactating') === '1';
            const isInfant = this.getAttribute('data-infant') === '1';
            const isSenior = this.getAttribute('data-senior') === '1';
            const isPwd = this.getAttribute('data-pwd') === '1';
            const isSoloParent = this.getAttribute('data-solo-parent') === '1';
            const isBedridden = this.getAttribute('data-bedridden') === '1';
            const hasHpn = this.getAttribute('data-hpn') === '1';
            const hasDm = this.getAttribute('data-dm') === '1';
            const hasMal = this.getAttribute('data-mal') === '1';
            const is4Ps = this.getAttribute('data-4ps') === '1';

            const nameEl = document.getElementById('vr_name');
            if (nameEl) nameEl.textContent = name;
            const hhEl = document.getElementById('vr_hh_badge');
            if (hhEl) hhEl.textContent = household;
            const demoEl = document.getElementById('vr_demographics');
            if (demoEl) demoEl.textContent = age + ' yrs old • ' + sex + ' • ' + civil + ' (DOB: ' + dob + ')';
            const purEl = document.getElementById('vr_purok');
            if (purEl) purEl.textContent = purok;
            const headEl = document.getElementById('vr_head');
            if (headEl) headEl.textContent = head;
            const philEl = document.getElementById('vr_philhealth');
            if (philEl) philEl.textContent = philhealth;
            const conEl = document.getElementById('vr_contact');
            if (conEl) conEl.textContent = contact;
            const notesEl = document.getElementById('vr_notes');
            if (notesEl) notesEl.textContent = notes;

            // Render all 12 target beneficiary flags
            const flagsContainer = document.getElementById('vr_flags_container');
            if (flagsContainer) {
                flagsContainer.innerHTML = '';
                let hasAnyFlag = false;

                if (isPregnant) {
                    flagsContainer.innerHTML += '<span class="badge bg-pink-100 text-pink-700 border border-pink-200"><i class="fa-solid fa-person-breastfeeding me-1"></i> Pregnant Mother</span>';
                    hasAnyFlag = true;
                }
                if (isLactating) {
                    flagsContainer.innerHTML += '<span class="badge bg-pink-50 text-pink-600 border border-pink-200"><i class="fa-solid fa-baby-carriage me-1"></i> Lactating Mother</span>';
                    hasAnyFlag = true;
                }
                if (isInfant) {
                    flagsContainer.innerHTML += '<span class="badge bg-cyan-100 text-cyan-800 border border-cyan-200"><i class="fa-solid fa-baby me-1"></i> Infant (0-11m)</span>';
                    hasAnyFlag = true;
                }
                if (parseInt(age) < 5 && !isInfant) {
                    flagsContainer.innerHTML += '<span class="badge bg-amber-50 text-amber-700 border border-amber-200"><i class="fa-solid fa-child-reaching me-1"></i> Child (<5yo)</span>';
                    hasAnyFlag = true;
                }
                if (isSenior) {
                    flagsContainer.innerHTML += '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle"><i class="fa-solid fa-person-cane me-1"></i> Senior Citizen (60+)</span>';
                    hasAnyFlag = true;
                }
                if (isPwd) {
                    flagsContainer.innerHTML += '<span class="badge bg-purple-100 text-purple-700 border border-purple-200"><i class="fa-solid fa-wheelchair me-1"></i> PWD</span>';
                    hasAnyFlag = true;
                }
                if (isSoloParent) {
                    flagsContainer.innerHTML += '<span class="badge bg-sky-100 text-sky-800 border border-sky-200"><i class="fa-solid fa-people-roof me-1"></i> Solo Parent (RA 11861)</span>';
                    hasAnyFlag = true;
                }
                if (isBedridden) {
                    flagsContainer.innerHTML += '<span class="badge bg-blue-100 text-blue-800 border border-blue-200"><i class="fa-solid fa-bed-pulse me-1"></i> Bedridden / Homebound</span>';
                    hasAnyFlag = true;
                }
                if (hasHpn) {
                    flagsContainer.innerHTML += '<span class="badge bg-danger-subtle text-danger border border-danger-subtle"><i class="fa-solid fa-heart-pulse me-1"></i> Hypertension</span>';
                    hasAnyFlag = true;
                }
                if (hasDm) {
                    flagsContainer.innerHTML += '<span class="badge bg-danger-subtle text-danger border border-danger-subtle"><i class="fa-solid fa-droplet me-1"></i> Diabetes</span>';
                    hasAnyFlag = true;
                }
                if (hasMal) {
                    flagsContainer.innerHTML += '<span class="badge bg-amber-100 text-amber-900 border border-amber-300"><i class="fa-solid fa-bowl-food me-1"></i> Malnourished Child</span>';
                    hasAnyFlag = true;
                }
                if (is4Ps) {
                    flagsContainer.innerHTML += '<span class="badge bg-emerald-100 text-emerald-800 border border-emerald-200"><i class="fa-solid fa-hand-holding-medical me-1"></i> 4Ps Beneficiary Family</span>';
                    hasAnyFlag = true;
                }

                if (!hasAnyFlag) {
                    flagsContainer.innerHTML = '<span class="text-muted">General Resident (No high-risk conditions flagged)</span>';
                }
            }

            const schedLink = document.getElementById('vr_schedule_link');
            if (schedLink) schedLink.href = '<?= base_url('visits/create.php?resident_id=') ?>' + id;
        };
    });
}

document.addEventListener('DOMContentLoaded', initResidentEvents);
document.addEventListener('bhwms:page-loaded', initResidentEvents);
initResidentEvents();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
