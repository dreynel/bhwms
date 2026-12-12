<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

$pdo = get_db_connection();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM residents WHERE id = :id LIMIT 1");
$stmt->execute(['id' => $id]);
$resident = $stmt->fetch();

if (!$resident) {
    set_flash('error', 'Resident record not found.');
    redirect('residents/index.php');
}

$currentUser = current_user();
$isBhw = has_role('bhw') && !has_role(['admin', 'captain', 'secretary', 'health_officer']);
$assignedZones = $isBhw ? get_bhw_assigned_zones() : [];

$stmtHhCheck = $pdo->prepare("SELECT purok FROM households WHERE id = ?");
$stmtHhCheck->execute([$resident['household_id']]);
$currentPurok = $stmtHhCheck->fetchColumn();

if ($isBhw && !in_array($currentPurok, $assignedZones)) {
    set_flash('error', 'Unauthorized: You are only permitted to edit residents in your assigned zone: ' . implode(', ', $assignedZones));
    redirect('residents/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        die('Invalid CSRF token.');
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

    if (empty($householdId) || empty($firstName) || empty($lastName) || empty($dateOfBirth) || empty($sex)) {
        $error = 'Please complete all required fields.';
    } else {
        $stmtUpdate = $pdo->prepare("
            UPDATE residents
            SET household_id = :hh_id,
                family_code = :fam_code,
                first_name = :fname,
                middle_name = :mname,
                last_name = :lname,
                suffix = :suffix,
                date_of_birth = :dob,
                sex = :sex,
                civil_status = :status,
                contact_number = :contact,
                philhealth_number = :philhealth,
                is_head = :is_head,
                is_pregnant = :is_pregnant,
                is_lactating = :is_lactating,
                is_infant = :is_infant,
                is_senior = :is_senior,
                is_pwd = :is_pwd,
                is_solo_parent = :is_solo_parent,
                is_bedridden = :is_bedridden,
                has_hypertension = :has_hpn,
                has_diabetes = :has_dm,
                has_malnutrition = :has_mal,
                immunization_status = :immu,
                medical_notes = :notes,
                updated_at = NOW()
            WHERE id = :id
        ");
        $stmtUpdate->execute([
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
            'id' => $id
        ]);

        if ($isHead) {
            $pdo->prepare("UPDATE residents SET is_head = 0 WHERE household_id = ? AND id != ?")->execute([$householdId, $id]);
            $fullName = trim($firstName . ' ' . ($middleName ? $middleName . ' ' : '') . $lastName . ($suffix ? ' ' . $suffix : ''));
            $pdo->prepare("UPDATE households SET head_name = ?, updated_at = NOW() WHERE id = ?")->execute([$fullName, $householdId]);
        } elseif ($resident['is_head'] && !$isHead) {
            $otherHead = $pdo->prepare("SELECT first_name, middle_name, last_name, suffix FROM residents WHERE household_id = ? AND id != ? AND is_head = 1 LIMIT 1");
            $otherHead->execute([$householdId, $id]);
            $otherHeadRow = $otherHead->fetch(PDO::FETCH_ASSOC);
            if ($otherHeadRow) {
                $otherName = trim($otherHeadRow['first_name'] . ' ' . ($otherHeadRow['middle_name'] ? $otherHeadRow['middle_name'] . ' ' : '') . $otherHeadRow['last_name'] . ($otherHeadRow['suffix'] ? ' ' . $otherHeadRow['suffix'] : ''));
                $pdo->prepare("UPDATE households SET head_name = ?, updated_at = NOW() WHERE id = ?")->execute([$otherName, $householdId]);
            } else {
                $pdo->prepare("UPDATE households SET head_name = 'Pending Head Assignment', updated_at = NOW() WHERE id = ?")->execute([$householdId]);
            }
        }

        // Sync shared identity/contact fields to linked resident portal user account
        if (!empty($resident['linked_user_id'])) {
            $syncedFullName = trim($firstName . ' ' . ($middleName ? $middleName . ' ' : '') . $lastName . ($suffix ? ' ' . $suffix : ''));
            $stmtTargetPurok = $pdo->prepare("SELECT purok FROM households WHERE id = ? LIMIT 1");
            $stmtTargetPurok->execute([$householdId]);
            $syncedPurok = $stmtTargetPurok->fetchColumn() ?: $currentPurok;

            $pdo->prepare("
                UPDATE users
                SET name = ?,
                    phone_number = CASE WHEN ? != '' THEN ? ELSE phone_number END,
                    purok = CASE WHEN ? != '' THEN ? ELSE purok END,
                    updated_at = NOW()
                WHERE id = ?
            ")->execute([
                $syncedFullName,
                $contactNumber, $contactNumber,
                $syncedPurok, $syncedPurok,
                $resident['linked_user_id']
            ]);
        }

        $isProfilingMode = isset($_GET['profiling']) || (strpos($resident['medical_notes'] ?? '', 'Pending in-person clinical profiling') !== false);
        if ($isProfilingMode) {
            log_audit('RESIDENT_PROFILED', 'residents', $id, "Completed in-person clinical health profiling for resident {$firstName} {$lastName} by BHW {$currentUser['name']}");
            set_flash('success', "In-person clinical health profile for {$firstName} {$lastName} successfully completed and saved!");
        } else {
            log_audit('UPDATE_RESIDENT', 'residents', $id, "Updated resident {$firstName} {$lastName}");
            set_flash('success', "Resident profile updated successfully.");
        }
        redirect('residents/show.php?id=' . $id);
    }
}

$households = $pdo->query("SELECT id, household_number, head_name, purok FROM households ORDER BY purok, household_number")->fetchAll();

define('PAGE_TITLE', 'Edit Resident ' . $resident['first_name'] . ' ' . $resident['last_name']);
define('ACTIVE_NAV', 'residents');

include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-3xl mx-auto space-y-6">
    <?php $isProfilingSurvey = isset($_GET['profiling']) || (strpos($resident['medical_notes'] ?? '', 'Pending in-person clinical profiling') !== false); ?>
    <?php if ($isProfilingSurvey): ?>
        <div class="bg-amber-50 border border-amber-300 rounded-2xl p-4 text-xs shadow-xs text-amber-950">
            <div class="d-flex align-items-start gap-3">
                <div class="w-9 h-9 rounded-xl bg-amber-500 text-slate-950 font-bold d-flex align-items-center justify-content-center flex-shrink-0 fs-5">
                    <i class="fa-solid fa-clipboard-user"></i>
                </div>
                <div>
                    <h3 class="font-bold text-sm text-slate-900 mb-0.5">In-Person Clinical Health Profiling Survey</h3>
                    <p class="text-slate-700 mb-0 leading-relaxed">
                        Resident <strong><?= e($resident['first_name'] . ' ' . $resident['last_name']) ?></strong> registered online and is awaiting your official in-person clinical profiling in <strong><?= e($currentPurok) ?></strong>. Check all verified health categories (Maternal, Infant, Senior, PWD, Hypertension, Diabetes, Malnutrition) and record clinical notes below.
                    </p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="flex items-center justify-between">
        <div>
            <h1 class="font-heading text-2xl font-black text-slate-900 dark:text-white"><?= $isProfilingSurvey ? 'Conduct In-Person Health Profiling' : 'Edit Resident Record' ?></h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1"><?= e($resident['first_name'] . ' ' . $resident['last_name']) ?></p>
        </div>
        <a href="<?= base_url('residents/show.php?id=' . $id) ?>" class="px-4 py-2 bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 rounded-xl text-xs font-bold hover:bg-slate-300 transition">
            &larr; Back to Profile
        </a>
    </div>

    <?php if ($error): ?>
        <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-xs font-semibold">
            <i class="fa-solid fa-circle-exclamation mr-1.5 text-rose-500"></i> <?= e($error) ?>
        </div>
    <?php endif; ?>

    <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 sm:p-8 border border-slate-200 dark:border-slate-800 shadow-xl">
        <form method="POST" action="edit.php?id=<?= $id ?>" class="space-y-4 text-xs">
            <?= csrf_field() ?>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Assigned Household *</label>
                    <select name="household_id" required class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                        <?php foreach ($households as $h): ?>
                            <option value="<?= $h['id'] ?>" <?= ((int)$resident['household_id'] === (int)$h['id']) ? 'selected' : '' ?>>
                                <?= e($h['household_number']) ?> - <?= e($h['head_name']) ?> (<?= e($h['purok']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Family Code / Reference</label>
                    <input type="text" name="family_code" value="<?= e($resident['family_code']) ?>" class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white font-mono">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">First Name *</label>
                    <input type="text" name="first_name" value="<?= e($resident['first_name']) ?>" required class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Middle Name</label>
                    <input type="text" name="middle_name" value="<?= e($resident['middle_name']) ?>" class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Last Name *</label>
                    <input type="text" name="last_name" value="<?= e($resident['last_name']) ?>" required class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Date of Birth *</label>
                    <input type="date" name="date_of_birth" value="<?= e($resident['date_of_birth']) ?>" required class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Biological Sex *</label>
                    <select name="sex" required class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                        <option value="Male" <?= $resident['sex'] === 'Male' ? 'selected' : '' ?>>Male</option>
                        <option value="Female" <?= $resident['sex'] === 'Female' ? 'selected' : '' ?>>Female</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Civil Status</label>
                    <select name="civil_status" class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                        <option value="Single" <?= $resident['civil_status'] === 'Single' ? 'selected' : '' ?>>Single</option>
                        <option value="Married" <?= $resident['civil_status'] === 'Married' ? 'selected' : '' ?>>Married</option>
                        <option value="Widowed" <?= $resident['civil_status'] === 'Widowed' ? 'selected' : '' ?>>Widowed</option>
                        <option value="Separated" <?= $resident['civil_status'] === 'Separated' ? 'selected' : '' ?>>Separated</option>
                    </select>
                </div>
            </div>

            <!-- Household Head Assignment Section -->
            <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/50 flex items-start space-x-3">
                <input type="checkbox" name="is_head" id="cb_head" value="1" <?= $resident['is_head'] ? 'checked' : '' ?> class="mt-1 rounded text-amber-600 focus:ring-amber-500 w-4 h-4 cursor-pointer">
                <div>
                    <label for="cb_head" class="font-bold text-xs text-amber-950 dark:text-amber-200 cursor-pointer block">
                        <i class="fa-solid fa-crown text-amber-600 mr-1"></i> Designate as Head of Household
                    </label>
                    <p class="text-[11px] text-amber-800 dark:text-amber-400 mb-0">
                        <?= $resident['is_head'] ? 'This resident is currently the official Head of Household.' : 'Checking this establishes this resident as the family head and updates the household records.' ?>
                    </p>
                </div>
            </div>

            <!-- Health & Vulnerability Profile -->
            <div class="p-4 rounded-2xl bg-teal-50 dark:bg-teal-950/30 border border-teal-200 dark:border-teal-800/40 space-y-3">
                <h4 class="font-bold text-xs uppercase text-teal-900 dark:text-teal-300 flex items-center">
                    <i class="fa-solid fa-heart-pulse text-teal-600 mr-2"></i> Health & Community Vulnerability Checklist
                </h4>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 text-xs">
                    <label class="flex items-center space-x-2 text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox" name="is_pregnant" <?= $resident['is_pregnant'] ? 'checked' : '' ?> class="rounded text-pink-600">
                        <span>Pregnant Mother</span>
                    </label>
                    <label class="flex items-center space-x-2 text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox" name="is_lactating" <?= $resident['is_lactating'] ? 'checked' : '' ?> class="rounded text-pink-600">
                        <span>Lactating Mother</span>
                    </label>
                    <label class="flex items-center space-x-2 text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox" name="is_infant" <?= $resident['is_infant'] ? 'checked' : '' ?> class="rounded text-cyan-600">
                        <span>Infant (0-12 months)</span>
                    </label>
                    <label class="flex items-center space-x-2 text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox" name="is_senior" <?= $resident['is_senior'] ? 'checked' : '' ?> class="rounded text-amber-600">
                        <span>Senior Citizen (60+)</span>
                    </label>
                    <label class="flex items-center space-x-2 text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox" name="is_pwd" <?= $resident['is_pwd'] ? 'checked' : '' ?> class="rounded text-purple-600">
                        <span>PWD Individual</span>
                    </label>
                    <label class="flex items-center space-x-2 text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox" name="has_hypertension" <?= $resident['has_hypertension'] ? 'checked' : '' ?> class="rounded text-rose-600">
                        <span>Hypertension Case</span>
                    </label>
                    <label class="flex items-center space-x-2 text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox" name="has_diabetes" <?= $resident['has_diabetes'] ? 'checked' : '' ?> class="rounded text-orange-600">
                        <span>Diabetes Mellitus</span>
                    </label>
                    <label class="flex items-center space-x-2 text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox" name="has_malnutrition" <?= $resident['has_malnutrition'] ? 'checked' : '' ?> class="rounded text-amber-600">
                        <span>Underweight / Malnourished</span>
                    </label>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">PhilHealth Identification #</label>
                    <input type="text" name="philhealth_number" value="<?= e($resident['philhealth_number']) ?>" class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl font-mono text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Contact Phone Number</label>
                    <input type="text" name="contact_number" value="<?= e($resident['contact_number']) ?>" class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Immunization Status</label>
                <input type="text" name="immunization_status" value="<?= e($resident['immunization_status']) ?>" class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
            </div>

            <div>
                <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Medical Notes & Health History</label>
                <textarea name="medical_notes" rows="3" class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white"><?= e($resident['medical_notes']) ?></textarea>
            </div>

            <div class="pt-4 flex items-center justify-end space-x-3">
                <a href="<?= base_url('residents/show.php?id=' . $id) ?>" class="px-5 py-2.5 rounded-xl bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold hover:bg-slate-300 transition">Cancel</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-500 text-white font-black shadow-lg shadow-teal-700/20 transition">Update Resident Record</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

