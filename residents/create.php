<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

$pdo = get_db_connection();
$currentUser = current_user();
$isBhw = has_role('bhw') && !has_role(['admin', 'captain', 'secretary', 'health_officer']);
$assignedZones = $isBhw ? get_bhw_assigned_zones() : [];
$canProfile = !$isBhw || !empty($assignedZones);

$selectedHhId = (int)($_GET['household_id'] ?? ($_POST['household_id'] ?? 0));
$isNewHousehold = !empty($_GET['new_hh']);
$error = '';

// Load selected household if present
$selectedHousehold = null;
$existingResidentsCount = 0;
if ($selectedHhId > 0) {
    $stmtHh = $pdo->prepare("SELECT * FROM households WHERE id = ?");
    $stmtHh->execute([$selectedHhId]);
    $selectedHousehold = $stmtHh->fetch(PDO::FETCH_ASSOC);

    if ($selectedHousehold) {
        if ($isBhw && !in_array($selectedHousehold['purok'], $assignedZones)) {
            $error = 'Unauthorized: You are only permitted to profile residents in your assigned zone (' . implode(', ', $assignedZones) . ').';
            $selectedHousehold = null;
            $selectedHhId = 0;
        } else {
            $existingResidentsCount = (int)$pdo->query("SELECT COUNT(*) FROM residents WHERE household_id = {$selectedHhId}")->fetchColumn();
        }
    } else {
        $selectedHhId = 0;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        die('Invalid CSRF token.');
    }

    if ($isBhw && empty($assignedZones)) {
        die('Unauthorized: You do not have an active Sitio/Zone assignment.');
    }

    $householdId = (int)($_POST['household_id'] ?? 0);
    $familyCode = trim($_POST['family_code'] ?? '');
    $firstName = trim($_POST['first_name'] ?? '');
    $middleName = trim($_POST['middle_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $suffix = trim($_POST['suffix'] ?? '');
    $dateOfBirth = trim($_POST['date_of_birth'] ?? '');
    $sex = trim($_POST['sex'] ?? '');
    $civilStatus = trim($_POST['civil_status'] ?? 'Single');
    $contactNumber = trim($_POST['contact_number'] ?? '');
    $philhealthNumber = trim($_POST['philhealth_number'] ?? '');
    $immunizationStatus = trim($_POST['immunization_status'] ?? '');
    $medicalNotes = trim($_POST['medical_notes'] ?? '');

    $isHead = isset($_POST['is_head']) ? 1 : 0;
    $isPregnant = isset($_POST['is_pregnant']) ? 1 : 0;
    $isLactating = isset($_POST['is_lactating']) ? 1 : 0;
    $isInfant = isset($_POST['is_infant']) ? 1 : 0;
    $isSenior = isset($_POST['is_senior']) ? 1 : 0;
    $isPwd = isset($_POST['is_pwd']) ? 1 : 0;
    $isSoloParent = isset($_POST['is_solo_parent']) ? 1 : 0;
    $isBedridden = isset($_POST['is_bedridden']) ? 1 : 0;
    $hasHypertension = isset($_POST['has_hypertension']) ? 1 : 0;
    $hasDiabetes = isset($_POST['has_diabetes']) ? 1 : 0;
    $hasMalnutrition = isset($_POST['has_malnutrition']) ? 1 : 0;
    $submitAction = trim($_POST['submit_action'] ?? 'save_and_finish');

    // Verify target household authorization
    $stmtCheckHh = $pdo->prepare("SELECT household_number, head_name, purok FROM households WHERE id = ?");
    $stmtCheckHh->execute([$householdId]);
    $hhTarget = $stmtCheckHh->fetch(PDO::FETCH_ASSOC);

    if (empty($householdId) || !$hhTarget) {
        $error = 'Please select a valid registered household.';
    } elseif ($isBhw && !in_array($hhTarget['purok'], $assignedZones)) {
        $error = 'You are only authorized to add residents under households in your assigned zone: ' . implode(', ', $assignedZones);
    } elseif (empty($firstName) || empty($lastName) || empty($dateOfBirth) || empty($sex)) {
        $error = 'Please complete all required fields (First Name, Last Name, Birthdate, Biological Sex).';
    } else {
        $stmtInsert = $pdo->prepare("
            INSERT INTO residents
            (household_id, family_code, first_name, middle_name, last_name, suffix, date_of_birth, sex, civil_status, contact_number, philhealth_number, is_head, is_pregnant, is_lactating, is_infant, is_senior, is_pwd, is_solo_parent, is_bedridden, has_hypertension, has_diabetes, has_malnutrition, immunization_status, medical_notes, created_at, updated_at)
            VALUES
            (:hh_id, :fam_code, :fname, :mname, :lname, :suffix, :dob, :sex, :status, :contact, :philhealth, :is_head, :is_pregnant, :is_lactating, :is_infant, :is_senior, :is_pwd, :is_solo_parent, :is_bedridden, :has_hpn, :has_dm, :has_mal, :immu, :notes, NOW(), NOW())
        ");
        $stmtInsert->execute([
            'hh_id' => $householdId,
            'fam_code' => $familyCode,
            'fname' => $firstName,
            'mname' => $middleName,
            'lname' => $lastName,
            'suffix' => $suffix,
            'dob' => $dateOfBirth,
            'sex' => $sex,
            'status' => $civilStatus,
            'contact' => $contactNumber,
            'philhealth' => $philhealthNumber,
            'is_head' => $isHead,
            'is_pregnant' => $isPregnant,
            'is_lactating' => $isLactating,
            'is_infant' => $isInfant,
            'is_senior' => $isSenior,
            'is_pwd' => $isPwd,
            'is_solo_parent' => $isSoloParent,
            'is_bedridden' => $isBedridden,
            'has_hpn' => $hasHypertension,
            'has_dm' => $hasDiabetes,
            'has_mal' => $hasMalnutrition,
            'immu' => $immunizationStatus,
            'notes' => $medicalNotes,
        ]);

        $newResidentId = (int)$pdo->lastInsertId();
        log_audit('CREATE_RESIDENT', 'residents', $newResidentId, "Profiled resident {$firstName} {$lastName} under household {$hhTarget['household_number']}");

        if ($isHead) {
            // Ensure single head integrity for this household
            $pdo->prepare("UPDATE residents SET is_head = 0 WHERE household_id = ? AND id != ?")->execute([$householdId, $newResidentId]);
            $fullName = trim($firstName . ' ' . ($middleName ? $middleName . ' ' : '') . $lastName . ($suffix ? ' ' . $suffix : ''));
            $pdo->prepare("UPDATE households SET head_name = ?, updated_at = NOW() WHERE id = ?")->execute([$fullName, $householdId]);
            log_audit('SET_HOUSEHOLD_HEAD', 'households', $householdId, "Assigned {$fullName} as Head of Household {$hhTarget['household_number']}");
        }

        if ($submitAction === 'save_and_add_another') {
            set_flash('success', "Resident {$firstName} {$lastName} profile saved! You can now add the next family member under Household {$hhTarget['household_number']}.");
            redirect('residents/create.php?household_id=' . $householdId);
        } else {
            set_flash('success', "Resident {$firstName} {$lastName} successfully profiled under Household {$hhTarget['household_number']}!");
            redirect('households/show.php?id=' . $householdId);
        }
    }
}

// Fetch households for dropdown scoped to BHW if applicable
if ($isBhw && !empty($assignedZones)) {
    $placeholders = implode(',', array_fill(0, count($assignedZones), '?'));
    $stmtHouseholds = $pdo->prepare("
        SELECT id, household_number, head_name, purok 
        FROM households 
        WHERE purok IN ($placeholders) 
        ORDER BY purok, household_number
    ");
    $stmtHouseholds->execute($assignedZones);
    $households = $stmtHouseholds->fetchAll(PDO::FETCH_ASSOC);
} else {
    $households = $pdo->query("
        SELECT id, household_number, head_name, purok 
        FROM households 
        ORDER BY purok, household_number
    ")->fetchAll(PDO::FETCH_ASSOC);
}

define('PAGE_TITLE', 'Profile Resident Record');
define('ACTIVE_NAV', 'residents');

include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="font-heading text-2xl font-black text-slate-900 dark:text-white">Resident Health Profiling</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Barangay Pasil Central Health Registry &bull; Individual Profiling</p>
        </div>
        <div class="flex items-center space-x-2">
            <?php if ($selectedHousehold): ?>
                <a href="<?= base_url('households/show.php?id=' . $selectedHousehold['id']) ?>" class="px-4 py-2 bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 rounded-xl text-xs font-bold hover:bg-slate-300 transition">
                    &larr; View Household
                </a>
            <?php else: ?>
                <a href="<?= base_url('residents/index.php') ?>" class="px-4 py-2 bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 rounded-xl text-xs font-bold hover:bg-slate-300 transition">
                    &larr; Back to Masterlist
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Process Workflow Stepper Banner -->
    <div class="bg-teal-50 dark:bg-teal-950/40 border border-teal-200 dark:border-teal-800/60 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
        <div class="flex items-center space-x-3">
            <span class="w-8 h-8 rounded-full bg-teal-600 text-white font-bold flex items-center justify-center text-xs shadow-sm flex-shrink-0">2</span>
            <div>
                <h4 class="font-bold text-xs text-teal-950 dark:text-teal-200 mb-0">Step 2: Profile Residents & Family Health Record</h4>
                <p class="text-[11px] text-teal-800 dark:text-teal-400 mb-0">Record all individuals living in this household, flagging vulnerable members (infants, pregnant, seniors, PWD, chronic cases).</p>
            </div>
        </div>
        <div class="text-xs">
            <span class="px-2.5 py-1 rounded-full font-bold <?= $isBhw ? 'bg-teal-200/80 text-teal-900' : 'bg-slate-200 text-slate-800' ?>">
                <i class="fa-solid fa-user-nurse me-1"></i>
                <?= $isBhw ? 'BHW Zone: ' . e(implode(', ', $assignedZones)) : 'Full Barangay' ?>
            </span>
        </div>
    </div>

    <?php if ($isBhw && empty($assignedZones)): ?>
        <div class="p-6 rounded-3xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-amber-900 dark:text-amber-200 space-y-3">
            <div class="flex items-center space-x-3">
                <i class="fa-solid fa-triangle-exclamation text-3xl text-amber-600"></i>
                <div>
                    <h3 class="font-bold text-base mb-0">Sitio Assignment Required</h3>
                    <p class="text-xs text-amber-800 dark:text-amber-300 mt-1">
                        You are logged in as a Barangay Health Worker (BHW) but do not currently have an assigned Sitio/Zone. Only BHWs with active Sitio assignments can profile households and residents.
                    </p>
                </div>
            </div>
            <p class="text-xs font-medium">Please coordinate with the Barangay Captain or Administrator to have your Sitio assignment configured.</p>
            <div>
                <a href="<?= base_url('residents/index.php') ?>" class="btn btn-secondary text-xs font-bold">Return to Masterlist</a>
            </div>
        </div>
    <?php else: ?>

        <?php if ($selectedHousehold): ?>
            <!-- Targeted Household Information Box -->
            <div class="bg-white dark:bg-slate-900 rounded-2xl p-4 sm:p-5 border border-slate-200 dark:border-slate-800 shadow-sm space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-3">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-teal-600 dark:text-teal-400">Assigned Household Profile</span>
                        <h3 class="text-base font-bold text-slate-900 dark:text-white mb-0">
                            <?= e($selectedHousehold['household_number']) ?> &bull; <?= (empty($selectedHousehold['head_name']) || $selectedHousehold['head_name'] === 'Pending Head Assignment') ? '<span class="text-amber-600 dark:text-amber-400 font-semibold text-xs">[Pending Head Assignment]</span>' : e($selectedHousehold['head_name']) . "'s Family" ?>
                        </h3>
                    </div>
                    <div class="flex items-center space-x-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-emerald-100 text-emerald-800">
                            <?= e($selectedHousehold['purok']) ?>
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">
                            <?= $existingResidentsCount ?> Profiled Member(s)
                        </span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="text-slate-500">
                        <i class="fa-solid fa-location-dot text-rose-500 me-1"></i>
                        <?= e($selectedHousehold['address_details'] ?: 'Barangay Pasil') ?>
                        <?php if ($selectedHousehold['latitude'] && $selectedHousehold['longitude']): ?>
                            <span class="text-emerald-700 font-mono text-[11px] ml-2">(GPS: <?= number_format($selectedHousehold['latitude'], 5) ?>, <?= number_format($selectedHousehold['longitude'], 5) ?>)</span>
                        <?php endif; ?>
                    </div>

                    <?php if ($existingResidentsCount === 0): ?>
                        <button type="button" 
                                onclick="quickFillHead('<?= addslashes(e($selectedHousehold['head_name'])) ?>')" 
                                class="px-3 py-1.5 rounded-lg bg-teal-50 hover:bg-teal-100 text-teal-700 border border-teal-300 font-bold text-xs flex items-center space-x-1.5 transition">
                            <i class="fa-solid fa-bolt text-teal-600"></i>
                            <span>Quick-Fill Household Head Profile</span>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-xs font-semibold">
                <i class="fa-solid fa-circle-exclamation mr-1.5 text-rose-500"></i> <?= e($error) ?>
            </div>
        <?php endif; ?>

        <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 sm:p-8 border border-slate-200 dark:border-slate-800 shadow-xl">
            <form method="POST" action="create.php" class="space-y-4 text-xs">
                <?= csrf_field() ?>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Target Household *</label>
                        <select name="household_id" required class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:border-teal-500" onchange="if(this.value) window.location.href='create.php?household_id=' + this.value">
                            <option value="">-- Choose Registered Household --</option>
                            <?php foreach ($households as $h): ?>
                                <option value="<?= $h['id'] ?>" <?= ($selectedHhId === (int)$h['id']) ? 'selected' : '' ?>>
                                    <?= e($h['household_number']) ?> &mdash; <?= (empty($h['head_name']) || $h['head_name'] === 'Pending Head Assignment') ? '[Pending Head Assignment]' : e($h['head_name']) ?> (<?= e($h['purok']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="text-[10px] text-slate-400 mt-1 block">Every resident must be associated with an existing household</span>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Family Code / Reference</label>
                        <input type="text" name="family_code" placeholder="e.g. FAM-001" class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white font-mono">
                        <span class="text-[10px] text-slate-400 mt-1 block">Optional family grouping code for extended households</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">First Name *</label>
                        <input type="text" name="first_name" id="res_fname" required placeholder="e.g. Maria Teresa" class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Middle Name</label>
                        <input type="text" name="middle_name" placeholder="e.g. Cruz" class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Last Name *</label>
                        <input type="text" name="last_name" id="res_lname" required placeholder="e.g. Gonzales" class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Date of Birth *</label>
                        <input type="date" name="date_of_birth" required class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white" onchange="autoDetectVulnerabilities(this.value)">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Biological Sex *</label>
                        <select name="sex" id="res_sex" required class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Civil Status</label>
                        <select name="civil_status" id="res_civil" class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                            <option value="Single">Single</option>
                            <option value="Married">Married</option>
                            <option value="Widowed">Widowed</option>
                            <option value="Separated">Separated</option>
                        </select>
                    </div>
                </div>

                <!-- Household Head Assignment Section -->
                <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/50 flex items-start space-x-3">
                    <input type="checkbox" name="is_head" id="cb_head" value="1" <?= ($existingResidentsCount === 0 || empty($selectedHousehold['head_name']) || ($selectedHousehold['head_name'] ?? '') === 'Pending Head Assignment') ? 'checked' : '' ?> class="mt-1 rounded text-amber-600 focus:ring-amber-500 w-4 h-4 cursor-pointer">
                    <div>
                        <label for="cb_head" class="font-bold text-xs text-amber-950 dark:text-amber-200 cursor-pointer block">
                            <i class="fa-solid fa-crown text-amber-600 mr-1"></i> Designate as Head of Household
                        </label>
                        <p class="text-[11px] text-amber-800 dark:text-amber-400 mb-0">
                            <?= (!empty($selectedHousehold['head_name']) && $selectedHousehold['head_name'] !== 'Pending Head Assignment') 
                                ? 'Currently designated head is <strong>' . e($selectedHousehold['head_name']) . '</strong>. Checking this will reassign the household head to this resident.' 
                                : 'This household currently has no head assigned. Check this box to designate this resident as the family head.' ?>
                        </p>
                    </div>
                </div>

                <!-- Health & Community Vulnerability Checklist -->
                <div class="p-4 rounded-2xl bg-teal-50 dark:bg-teal-950/30 border border-teal-200 dark:border-teal-800/40 space-y-3">
                    <div class="flex items-center justify-between">
                        <h4 class="font-bold text-xs uppercase text-teal-900 dark:text-teal-300 flex items-center">
                            <i class="fa-solid fa-heart-pulse text-teal-600 mr-2"></i> Health & Community Vulnerability Checklist
                        </h4>
                        <span class="text-[10px] text-teal-700 font-semibold">Priority flags for BHW field visits</span>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 text-xs">
                        <label class="flex items-center space-x-2 text-slate-700 dark:text-slate-300 cursor-pointer">
                            <input type="checkbox" name="is_pregnant" id="cb_pregnant" class="rounded text-pink-600">
                            <span>Pregnant Mother</span>
                        </label>
                        <label class="flex items-center space-x-2 text-slate-700 dark:text-slate-300 cursor-pointer">
                            <input type="checkbox" name="is_lactating" id="cb_lactating" class="rounded text-pink-600">
                            <span>Lactating Mother</span>
                        </label>
                        <label class="flex items-center space-x-2 text-slate-700 dark:text-slate-300 cursor-pointer">
                            <input type="checkbox" name="is_infant" id="cb_infant" class="rounded text-cyan-600">
                            <span>Infant (0-12 months)</span>
                        </label>
                        <label class="flex items-center space-x-2 text-slate-700 dark:text-slate-300 cursor-pointer">
                            <input type="checkbox" name="is_senior" id="cb_senior" class="rounded text-amber-600">
                            <span>Senior Citizen (60+)</span>
                        </label>
                        <label class="flex items-center space-x-2 text-slate-700 dark:text-slate-300 cursor-pointer">
                            <input type="checkbox" name="is_pwd" class="rounded text-purple-600">
                            <span>PWD Individual</span>
                        </label>
                        <label class="flex items-center space-x-2 text-slate-700 dark:text-slate-300 cursor-pointer">
                            <input type="checkbox" name="has_hypertension" class="rounded text-rose-600">
                            <span>Hypertension Case</span>
                        </label>
                        <label class="flex items-center space-x-2 text-slate-700 dark:text-slate-300 cursor-pointer">
                            <input type="checkbox" name="has_diabetes" class="rounded text-orange-600">
                            <span>Diabetes Mellitus</span>
                        </label>
                        <label class="flex items-center space-x-2 text-slate-700 dark:text-slate-300 cursor-pointer">
                            <input type="checkbox" name="has_malnutrition" class="rounded text-amber-600">
                            <span>Underweight / Malnourished</span>
                        </label>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">PhilHealth Identification #</label>
                        <input type="text" name="philhealth_number" placeholder="e.g. 12-054329871-9" class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl font-mono text-slate-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Contact Phone Number</label>
                        <input type="text" name="contact_number" placeholder="e.g. 09171234567" class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Immunization Status</label>
                    <input type="text" name="immunization_status" placeholder="e.g. BCG, Pentavalent 3, or Fully Immunized Child" class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Medical Notes & Health History</label>
                    <textarea name="medical_notes" rows="3" placeholder="Enter chronic conditions, allergies, or ongoing medications..." class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white"></textarea>
                </div>

                <!-- Dual Action Buttons -->
                <div class="pt-4 border-t border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row items-center justify-between gap-3">
                    <a href="<?= $selectedHousehold ? base_url('households/show.php?id=' . $selectedHousehold['id']) : base_url('residents/index.php') ?>" class="px-5 py-2.5 rounded-xl bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold hover:bg-slate-300 transition text-center w-full sm:w-auto">
                        Cancel
                    </a>

                    <div class="flex flex-col sm:flex-row items-center gap-2 w-full sm:w-auto">
                        <button type="submit" name="submit_action" value="save_and_add_another" class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold shadow-md transition flex items-center justify-center space-x-1.5">
                            <i class="fa-solid fa-user-plus"></i>
                            <span>Save & Profile Next Member</span>
                        </button>
                        <button type="submit" name="submit_action" value="save_and_finish" class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-teal-700 hover:bg-teal-600 text-white font-black shadow-lg shadow-teal-800/20 transition flex items-center justify-center space-x-1.5">
                            <i class="fa-solid fa-check-double"></i>
                            <span>Save & Finish Household</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<script>
function quickFillHead(fullName) {
    if (!fullName) return;
    const parts = fullName.trim().split(/\s+/);
    const fnameInput = document.getElementById('res_fname');
    const lnameInput = document.getElementById('res_lname');
    const headCheckbox = document.getElementById('cb_head');

    if (parts.length === 1) {
        fnameInput.value = parts[0];
    } else if (parts.length === 2) {
        fnameInput.value = parts[0];
        lnameInput.value = parts[1];
    } else {
        fnameInput.value = parts.slice(0, -1).join(' ');
        lnameInput.value = parts[parts.length - 1];
    }

    if (headCheckbox) headCheckbox.checked = true;
}

function autoDetectVulnerabilities(dobStr) {
    if (!dobStr) return;
    const dob = new Date(dobStr);
    const today = new Date();
    let age = today.getFullYear() - dob.getFullYear();
    const m = today.getMonth() - dob.getMonth();
    if (m < 0 || (m === 0 && today.getDate() < dob.getDate())) {
        age--;
    }

    const seniorCb = document.getElementById('cb_senior');
    const infantCb = document.getElementById('cb_infant');

    if (seniorCb) {
        seniorCb.checked = (age >= 60);
    }
    if (infantCb) {
        const diffMonths = (today.getFullYear() - dob.getFullYear()) * 12 + (today.getMonth() - dob.getMonth());
        infantCb.checked = (diffMonths >= 0 && diffMonths <= 12);
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
