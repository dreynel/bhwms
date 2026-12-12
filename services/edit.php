<?php
/**
 * Edit Health Service Announcement (Captain / Secretary / Supervisor)
 * BHWMS - Barangay Health Worker Management System
 */
require_once __DIR__ . '/../includes/functions.php';
require_login();
require_role(['admin', 'captain', 'secretary', 'supervisor', 'health_officer']);

define('PAGE_TITLE', 'Edit Health Service');
define('ACTIVE_NAV', 'services');

$pdo = get_db_connection();
$zones = get_zones();
$error = '';

$serviceId = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM health_services WHERE id = ? LIMIT 1");
$stmt->execute([$serviceId]);
$service = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$service) {
    set_flash('error', 'Health service announcement not found.');
    redirect('services/index.php');
}

$categories = [
    'Immunization',
    'Maternal & Child Care',
    'Senior Wellness',
    'Nutrition & Feeding',
    'Disease Prevention',
    'Dental Care',
    'General Medical Consultation',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Security session expired. Please try again.';
    } else {
        $title = trim($_POST['title'] ?? '');
        $category = trim($_POST['category'] ?? 'General Medical Consultation');
        $description = trim($_POST['description'] ?? '');

        // Resolve Target Audience from Selectable Switches / Checkboxes
        $selectedTargets = $_POST['target_audiences'] ?? [];
        $customNote = trim($_POST['target_custom_note'] ?? '');

        if (!empty($selectedTargets) && is_array($selectedTargets)) {
            if (in_array('All Residents', $selectedTargets) && count($selectedTargets) === 1) {
                $targetAudience = 'All Residents';
            } else {
                $filtered = array_values(array_filter($selectedTargets, function($t) { return $t !== 'All Residents'; }));
                $targetAudience = !empty($filtered) ? implode(', ', $filtered) : 'All Residents';
            }
        } elseif (!empty($_POST['target_audience'])) {
            $targetAudience = trim($_POST['target_audience']);
        } else {
            $targetAudience = 'All Residents';
        }

        if (!empty($customNote)) {
            $targetAudience .= ($targetAudience === 'All Residents' ? ' (' . $customNote . ')' : ', ' . $customNote);
        }

        $requirements = trim($_POST['requirements'] ?? '');
        $eligibilityCriteria = trim($_POST['eligibility_criteria'] ?? '');
        $registrationInstructions = trim($_POST['registration_instructions'] ?? '');
        $contactPerson = trim($_POST['contact_person'] ?? '');
        $contactPhone = trim($_POST['contact_phone'] ?? '');
        $venue = trim($_POST['venue'] ?? 'Barangay Health Station, Pasil');
        $eventDate = trim($_POST['event_date'] ?? date('Y-m-d'));
        $startTime = trim($_POST['start_time'] ?? '08:00');
        $endTime = trim($_POST['end_time'] ?? '12:00');
        $targetPurok = trim($_POST['target_purok'] ?? 'All Zones');
        $slots = (int)($_POST['slots_available'] ?? 100);
        $status = trim($_POST['status'] ?? 'published');
        $isFeatured = !empty($_POST['is_featured']) ? 1 : 0;
        $rescheduleNotes = trim($_POST['reschedule_notes'] ?? '');
        $cancellationReason = trim($_POST['cancellation_reason'] ?? '');

        if (empty($title) || empty($description) || empty($eventDate)) {
            $error = 'Please fill out all required fields (Program Title, Description, and Event Date).';
        } else {
            $upd = $pdo->prepare("
                UPDATE health_services 
                SET title = ?, category = ?, description = ?, target_audience = ?, requirements = ?,
                    eligibility_criteria = ?, registration_instructions = ?, contact_person = ?, contact_phone = ?,
                    venue = ?, event_date = ?, start_time = ?, end_time = ?, target_purok = ?,
                    slots_available = ?, status = ?, is_featured = ?, 
                    reschedule_notes = ?, cancellation_reason = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $upd->execute([
                $title, $category, $description, $targetAudience, $requirements,
                $eligibilityCriteria, $registrationInstructions, $contactPerson, $contactPhone,
                $venue, $eventDate, $startTime, $endTime, $targetPurok,
                $slots, $status, $isFeatured,
                $rescheduleNotes, $cancellationReason, $serviceId
            ]);

            log_audit('UPDATE_HEALTH_SERVICE', 'services', $serviceId, "Updated health service: {$title} (Status: {$status})");

            // If rescheduled or cancelled, broadcast notification to registered users / residents
            if (in_array($status, ['rescheduled', 'cancelled']) && $status !== $service['status']) {
                $statusUpper = strtoupper($status);
                $reasonText = ($status === 'rescheduled') ? $rescheduleNotes : $cancellationReason;
                $allUsers = $pdo->query("SELECT id FROM users WHERE is_active = 1")->fetchAll(PDO::FETCH_COLUMN);
                foreach ($allUsers as $uId) {
                    create_notification(
                        $uId,
                        null,
                        "Notice: {$title} has been {$statusUpper}",
                        "The Barangay Health Station announces that '{$title}' is {$status}. Reason/Notes: {$reasonText}",
                        ($status === 'rescheduled' ? 'schedule_change' : 'cancellation'),
                        'services/index.php'
                    );
                }
            }

            set_flash('success', "Health service '{$title}' successfully updated!");
            redirect('services/index.php');
        }
    }
}

// Compute active target switch states from existing target audience
$existingAudience = strtolower($service['target_audience'] ?? 'all');
$hasMaternal = (strpos($existingAudience, 'pregnant') !== false || strpos($existingAudience, 'maternal') !== false || strpos($existingAudience, 'prenatal') !== false);
$hasLactating = (strpos($existingAudience, 'lactat') !== false || strpos($existingAudience, 'breastfeed') !== false);
$hasInfant = (strpos($existingAudience, 'infant') !== false || strpos($existingAudience, '0-11') !== false || strpos($existingAudience, 'baby') !== false);
$hasUnder5 = (strpos($existingAudience, 'under 5') !== false || strpos($existingAudience, '12-59') !== false || strpos($existingAudience, 'children') !== false || strpos($existingAudience, 'child') !== false);
$hasSenior = (strpos($existingAudience, 'senior') !== false || strpos($existingAudience, 'elder') !== false || strpos($existingAudience, '60') !== false);
$hasNcd = (strpos($existingAudience, 'hyper') !== false || strpos($existingAudience, 'diabet') !== false || strpos($existingAudience, 'bp') !== false);
$hasPwd = (strpos($existingAudience, 'pwd') !== false || strpos($existingAudience, 'disab') !== false);
$hasSoloParent = (strpos($existingAudience, 'solo parent') !== false || strpos($existingAudience, 'single parent') !== false);
$hasMalnourished = (strpos($existingAudience, 'malnourish') !== false || strpos($existingAudience, 'underweight') !== false);
$hasBedridden = (strpos($existingAudience, 'bedridden') !== false || strpos($existingAudience, 'homebound') !== false);
$has4Ps = (strpos($existingAudience, '4ps') !== false || strpos($existingAudience, 'pantawid') !== false);

$hasSpecific = ($hasMaternal || $hasLactating || $hasInfant || $hasUnder5 || $hasSenior || $hasNcd || $hasPwd || $hasSoloParent || $hasMalnourished || $hasBedridden || $has4Ps);
$hasAll = !$hasSpecific || (strpos($existingAudience, 'all') !== false);

include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-4xl mx-auto space-y-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 sm:p-6 shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4 mb-4">
            <div>
                <h1 class="text-xl font-bold text-slate-900">Edit Health Service Announcement</h1>
                <p class="text-xs text-slate-500 mt-0.5">Update schedule, venue, status lifecycle, or resident instructions</p>
            </div>
            <a href="<?= base_url('services/index.php') ?>" class="btn btn-sm btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Catalog
            </a>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger py-2 px-3 small d-flex align-items-center mb-4 rounded-3" role="alert">
                <i class="fa-solid fa-circle-exclamation me-2 fs-6"></i>
                <div><?= e($error) ?></div>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= base_url('services/edit.php?id=' . $serviceId) ?>" class="space-y-4 text-xs">
            <?= csrf_field() ?>

            <div class="row g-3">
                <div class="col-12 col-md-8">
                    <label class="form-label fw-bold text-secondary mb-1">Health Service / Program Title *</label>
                    <input type="text" name="title" required class="form-control form-control-sm" value="<?= e($service['title']) ?>">
                </div>

                <div class="col-12 col-md-4">
                    <label class="form-label fw-bold text-secondary mb-1">Service Category *</label>
                    <select name="category" required class="form-select form-select-sm">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= e($cat) ?>" <?= $service['category'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12">
                    <label class="form-label fw-bold text-secondary mb-1">Public Description & Purpose *</label>
                    <textarea name="description" rows="3" required class="form-control form-control-sm"><?= e($service['description']) ?></textarea>
                </div>

                <!-- Target Audience / Eligible Sectors Selectable Switches -->
                <div class="col-12">
                    <div class="d-flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2 mb-2">
                        <div>
                            <label class="form-label fw-bold text-slate-800 mb-0 d-flex items-center gap-1.5 text-xs">
                                <i class="fa-solid fa-bullseye text-emerald-700"></i>
                                <span>Target Audience & Eligible Sectors *</span>
                            </label>
                            <span class="text-muted d-block" style="font-size: 0.72rem;">
                                Select all target groups eligible for this health event. (Current: <strong class="text-emerald-800"><?= e($service['target_audience'] ?: 'All Residents') ?></strong>)
                            </span>
                        </div>
                        <div class="d-flex items-center gap-1.5">
                            <button type="button" id="btn-select-all-targets" class="btn btn-xs btn-outline-emerald text-xs py-1 px-2.5 rounded-lg font-semibold">
                                <i class="fa-solid fa-check-double me-1"></i>Select All
                            </button>
                            <button type="button" id="btn-clear-targets" class="btn btn-xs btn-outline-secondary text-xs py-1 px-2.5 rounded-lg font-semibold">
                                <i class="fa-solid fa-rotate-left me-1"></i>Reset to All
                            </button>
                        </div>
                    </div>

                    <!-- Switches / Checkboxes Grid Profiled from BHW Residents -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                        
                        <!-- All Residents -->
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5 hover:border-emerald-300 transition flex items-center justify-between">
                            <div class="d-flex align-items-center space-x-2">
                                <div class="w-7 h-7 rounded-lg bg-emerald-100 text-emerald-800 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-users text-xs"></i>
                                </div>
                                <div>
                                    <label class="form-check-label fw-bold text-slate-800 text-xs d-block cursor-pointer" for="target_all">
                                        All Residents
                                    </label>
                                    <span class="text-muted d-block" style="font-size: 0.68rem;">General community-wide notice</span>
                                </div>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input cursor-pointer" type="checkbox" name="target_audiences[]" value="All Residents" id="target_all" <?= $hasAll ? 'checked' : '' ?> role="switch">
                            </div>
                        </div>

                        <!-- Pregnant Mothers -->
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5 hover:border-pink-300 transition flex items-center justify-between">
                            <div class="d-flex align-items-center space-x-2">
                                <div class="w-7 h-7 rounded-lg bg-pink-100 text-pink-700 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-person-breastfeeding text-xs"></i>
                                </div>
                                <div>
                                    <label class="form-check-label fw-bold text-slate-800 text-xs d-block cursor-pointer" for="target_maternal">
                                        Pregnant Mothers
                                    </label>
                                    <span class="text-muted d-block" style="font-size: 0.68rem;">Prenatal checkup & ferrous sulfate</span>
                                </div>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input target-specific-switch cursor-pointer" type="checkbox" name="target_audiences[]" value="Pregnant Mothers" id="target_maternal" <?= $hasMaternal ? 'checked' : '' ?> role="switch">
                            </div>
                        </div>

                        <!-- Lactating Mothers -->
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5 hover:border-pink-300 transition flex items-center justify-between">
                            <div class="d-flex align-items-center space-x-2">
                                <div class="w-7 h-7 rounded-lg bg-pink-50 text-pink-600 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-baby-carriage text-xs"></i>
                                </div>
                                <div>
                                    <label class="form-check-label fw-bold text-slate-800 text-xs d-block cursor-pointer" for="target_lactating">
                                        Lactating Mothers
                                    </label>
                                    <span class="text-muted d-block" style="font-size: 0.68rem;">Postpartum & breastfeeding care</span>
                                </div>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input target-specific-switch cursor-pointer" type="checkbox" name="target_audiences[]" value="Lactating Mothers" id="target_lactating" <?= $hasLactating ? 'checked' : '' ?> role="switch">
                            </div>
                        </div>

                        <!-- Infants (0-11 mos) -->
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5 hover:border-amber-300 transition flex items-center justify-between">
                            <div class="d-flex align-items-center space-x-2">
                                <div class="w-7 h-7 rounded-lg bg-amber-100 text-amber-800 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-baby text-xs"></i>
                                </div>
                                <div>
                                    <label class="form-check-label fw-bold text-slate-800 text-xs d-block cursor-pointer" for="target_infants">
                                        Infants (0-11 mos)
                                    </label>
                                    <span class="text-muted d-block" style="font-size: 0.68rem;">Pentavalent, polio & measles shots</span>
                                </div>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input target-specific-switch cursor-pointer" type="checkbox" name="target_audiences[]" value="Infants (0-11 mos)" id="target_infants" <?= $hasInfant ? 'checked' : '' ?> role="switch">
                            </div>
                        </div>

                        <!-- Children Under 5 (12-59 mos) -->
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5 hover:border-amber-300 transition flex items-center justify-between">
                            <div class="d-flex align-items-center space-x-2">
                                <div class="w-7 h-7 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-child-reaching text-xs"></i>
                                </div>
                                <div>
                                    <label class="form-check-label fw-bold text-slate-800 text-xs d-block cursor-pointer" for="target_under5">
                                        Children (12-59 mos)
                                    </label>
                                    <span class="text-muted d-block" style="font-size: 0.68rem;">Deworming, vitamin A & boosters</span>
                                </div>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input target-specific-switch cursor-pointer" type="checkbox" name="target_audiences[]" value="Children Under 5 (12-59 mos)" id="target_under5" <?= $hasUnder5 ? 'checked' : '' ?> role="switch">
                            </div>
                        </div>

                        <!-- Senior Citizens -->
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5 hover:border-indigo-300 transition flex items-center justify-between">
                            <div class="d-flex align-items-center space-x-2">
                                <div class="w-7 h-7 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-person-cane text-xs"></i>
                                </div>
                                <div>
                                    <label class="form-check-label fw-bold text-slate-800 text-xs d-block cursor-pointer" for="target_seniors">
                                        Senior Citizens (60+)
                                    </label>
                                    <span class="text-muted d-block" style="font-size: 0.68rem;">OSCA wellness & maintenance</span>
                                </div>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input target-specific-switch cursor-pointer" type="checkbox" name="target_audiences[]" value="Senior Citizens" id="target_seniors" <?= $hasSenior ? 'checked' : '' ?> role="switch">
                            </div>
                        </div>

                        <!-- Persons with Disability (PWD) -->
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5 hover:border-purple-300 transition flex items-center justify-between">
                            <div class="d-flex align-items-center space-x-2">
                                <div class="w-7 h-7 rounded-lg bg-purple-100 text-purple-800 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-wheelchair text-xs"></i>
                                </div>
                                <div>
                                    <label class="form-check-label fw-bold text-slate-800 text-xs d-block cursor-pointer" for="target_pwd">
                                        Persons with Disability (PWD)
                                    </label>
                                    <span class="text-muted d-block" style="font-size: 0.68rem;">Mobility & specialized healthcare</span>
                                </div>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input target-specific-switch cursor-pointer" type="checkbox" name="target_audiences[]" value="Persons with Disability (PWD)" id="target_pwd" <?= $hasPwd ? 'checked' : '' ?> role="switch">
                            </div>
                        </div>

                        <!-- Solo Parents -->
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5 hover:border-sky-300 transition flex items-center justify-between">
                            <div class="d-flex align-items-center space-x-2">
                                <div class="w-7 h-7 rounded-lg bg-sky-100 text-sky-800 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-person-breastfeeding text-xs"></i>
                                </div>
                                <div>
                                    <label class="form-check-label fw-bold text-slate-800 text-xs d-block cursor-pointer" for="target_solo_parent">
                                        Solo Parents
                                    </label>
                                    <span class="text-muted d-block" style="font-size: 0.68rem;">RA 11861 welfare & medical aid</span>
                                </div>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input target-specific-switch cursor-pointer" type="checkbox" name="target_audiences[]" value="Solo Parents" id="target_solo_parent" <?= $hasSoloParent ? 'checked' : '' ?> role="switch">
                            </div>
                        </div>

                        <!-- Hypertensive & Diabetic -->
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5 hover:border-rose-300 transition flex items-center justify-between">
                            <div class="d-flex align-items-center space-x-2">
                                <div class="w-7 h-7 rounded-lg bg-rose-100 text-rose-700 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-heart-pulse text-xs"></i>
                                </div>
                                <div>
                                    <label class="form-check-label fw-bold text-slate-800 text-xs d-block cursor-pointer" for="target_ncd">
                                        Hypertensive & Diabetic
                                    </label>
                                    <span class="text-muted d-block" style="font-size: 0.68rem;">BP, blood glucose & NCD care</span>
                                </div>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input target-specific-switch cursor-pointer" type="checkbox" name="target_audiences[]" value="Hypertensive & Diabetic Patients" id="target_ncd" <?= $hasNcd ? 'checked' : '' ?> role="switch">
                            </div>
                        </div>

                        <!-- Malnourished Children -->
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5 hover:border-amber-300 transition flex items-center justify-between">
                            <div class="d-flex align-items-center space-x-2">
                                <div class="w-7 h-7 rounded-lg bg-amber-100 text-amber-900 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-bowl-food text-xs"></i>
                                </div>
                                <div>
                                    <label class="form-check-label fw-bold text-slate-800 text-xs d-block cursor-pointer" for="target_malnourished">
                                        Malnourished / Underweight
                                    </label>
                                    <span class="text-muted d-block" style="font-size: 0.68rem;">Supplementary feeding & OPT+</span>
                                </div>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input target-specific-switch cursor-pointer" type="checkbox" name="target_audiences[]" value="Malnourished / Underweight Children" id="target_malnourished" <?= $hasMalnourished ? 'checked' : '' ?> role="switch">
                            </div>
                        </div>

                        <!-- Bedridden / Homebound -->
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5 hover:border-blue-300 transition flex items-center justify-between">
                            <div class="d-flex align-items-center space-x-2">
                                <div class="w-7 h-7 rounded-lg bg-blue-100 text-blue-800 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-bed-pulse text-xs"></i>
                                </div>
                                <div>
                                    <label class="form-check-label fw-bold text-slate-800 text-xs d-block cursor-pointer" for="target_bedridden">
                                        Bedridden / Homebound
                                    </label>
                                    <span class="text-muted d-block" style="font-size: 0.68rem;">Home visit checkup & wound care</span>
                                </div>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input target-specific-switch cursor-pointer" type="checkbox" name="target_audiences[]" value="Bedridden / Homebound Residents" id="target_bedridden" <?= $hasBedridden ? 'checked' : '' ?> role="switch">
                            </div>
                        </div>

                        <!-- 4Ps Beneficiaries -->
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5 hover:border-emerald-300 transition flex items-center justify-between">
                            <div class="d-flex align-items-center space-x-2">
                                <div class="w-7 h-7 rounded-lg bg-emerald-100 text-emerald-800 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-hand-holding-medical text-xs"></i>
                                </div>
                                <div>
                                    <label class="form-check-label fw-bold text-slate-800 text-xs d-block cursor-pointer" for="target_4ps">
                                        4Ps Beneficiaries
                                    </label>
                                    <span class="text-muted d-block" style="font-size: 0.68rem;">Pantawid health compliance</span>
                                </div>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input target-specific-switch cursor-pointer" type="checkbox" name="target_audiences[]" value="4Ps Beneficiaries" id="target_4ps" <?= $has4Ps ? 'checked' : '' ?> role="switch">
                            </div>
                        </div>

                        <!-- Custom Note -->
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5 hover:border-slate-300 transition flex items-center sm:col-span-2 lg:col-span-4">
                            <div class="d-flex align-items-center space-x-2 w-100">
                                <div class="w-7 h-7 rounded-lg bg-slate-200 text-slate-700 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-pen text-xs"></i>
                                </div>
                                <div class="w-100 pe-1">
                                    <label class="form-label fw-bold text-slate-700 mb-0.5 d-block" style="font-size: 0.68rem;">
                                        Additional Custom Sector Details (Optional)
                                    </label>
                                    <input type="text" name="target_custom_note" class="form-control form-control-sm text-xs py-0.5 px-2" placeholder="e.g. First-time parents, Grade 1 pupils, Barangay Tanods">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold text-secondary mb-1">Eligibility Criteria</label>
                    <input type="text" name="eligibility_criteria" class="form-control form-control-sm" value="<?= e($service['eligibility_criteria'] ?? '') ?>" placeholder="e.g. Registered Pasil residents only">
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold text-secondary mb-1">Required Documents / Requirements</label>
                    <input type="text" name="requirements" class="form-control form-control-sm" value="<?= e($service['requirements'] ?? '') ?>">
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold text-secondary mb-1">Registration Instructions</label>
                    <input type="text" name="registration_instructions" class="form-control form-control-sm" value="<?= e($service['registration_instructions'] ?? '') ?>">
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold text-secondary mb-1">Contact Person</label>
                    <input type="text" name="contact_person" class="form-control form-control-sm" value="<?= e($service['contact_person'] ?? '') ?>">
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold text-secondary mb-1">Contact Phone / Hotline</label>
                    <input type="text" name="contact_phone" class="form-control form-control-sm" value="<?= e($service['contact_phone'] ?? '') ?>">
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold text-secondary mb-1">Venue Location *</label>
                    <input type="text" name="venue" required class="form-control form-control-sm" value="<?= e($service['venue']) ?>">
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold text-secondary mb-1">Target Purok / Sitio</label>
                    <select name="target_purok" class="form-select form-select-sm">
                        <option value="All Zones" <?= ($service['target_purok'] === 'All Zones' || empty($service['target_purok'])) ? 'selected' : '' ?>>All Zones / Entire Barangay Pasil</option>
                        <?php foreach ($zones as $z): ?>
                            <option value="<?= e($z) ?>" <?= $service['target_purok'] === $z ? 'selected' : '' ?>><?= e($z) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label fw-bold text-secondary mb-1">Event Date *</label>
                    <input type="date" name="event_date" required class="form-control form-control-sm" value="<?= e($service['event_date']) ?>">
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label fw-bold text-secondary mb-1">Start Time</label>
                    <input type="time" name="start_time" class="form-control form-control-sm" value="<?= e(substr($service['start_time'] ?? '08:00', 0, 5)) ?>">
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label fw-bold text-secondary mb-1">End Time</label>
                    <input type="time" name="end_time" class="form-control form-control-sm" value="<?= e(substr($service['end_time'] ?? '12:00', 0, 5)) ?>">
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label fw-bold text-secondary mb-1">Available Slots</label>
                    <input type="number" name="slots_available" min="1" class="form-control form-control-sm" value="<?= e($service['slots_available'] ?? 100) ?>">
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold text-secondary mb-1">Lifecycle Status</label>
                    <select name="status" id="service_status_select" class="form-select form-select-sm" onchange="handleStatusFields(this.value)">
                        <option value="published" <?= in_array($service['status'], ['published', 'upcoming', 'ongoing']) ? 'selected' : '' ?>>Published / Active (Publicly Visible)</option>
                        <option value="draft" <?= $service['status'] === 'draft' ? 'selected' : '' ?>>Draft (Internal Staff Only)</option>
                        <option value="rescheduled" <?= $service['status'] === 'rescheduled' ? 'selected' : '' ?>>Rescheduled (With Notice)</option>
                        <option value="cancelled" <?= $service['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled (With Notice)</option>
                        <option value="completed" <?= $service['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                        <option value="archived" <?= $service['status'] === 'archived' ? 'selected' : '' ?>>Archived</option>
                    </select>
                </div>

                <div class="col-12 col-md-6 d-flex align-items-center pt-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="is_featured" <?= !empty($service['is_featured']) ? 'checked' : '' ?>>
                        <label class="form-check-label fw-bold text-slate-800" for="is_featured">
                            Pin as Featured Notice on Barangay Homepage
                        </label>
                    </div>
                </div>

                <!-- Conditional Reschedule Notes -->
                <div id="rescheduleNoticeBox" class="col-12" style="<?= $service['status'] === 'rescheduled' ? '' : 'display: none;' ?>">
                    <div class="p-3 bg-purple-50 rounded-xl border border-purple-200">
                        <label class="form-label fw-bold text-purple-900 mb-1">Reschedule Announcement & New Schedule Notice</label>
                        <textarea name="reschedule_notes" rows="2" class="form-control form-control-sm" placeholder="Explain why the program was moved and highlight the new date/venue to residents"><?= e($service['reschedule_notes'] ?? '') ?></textarea>
                    </div>
                </div>

                <!-- Conditional Cancellation Reason -->
                <div id="cancellationNoticeBox" class="col-12" style="<?= $service['status'] === 'cancelled' ? '' : 'display: none;' ?>">
                    <div class="p-3 bg-rose-50 rounded-xl border border-rose-200">
                        <label class="form-label fw-bold text-rose-900 mb-1">Cancellation Notice & Official Reason</label>
                        <textarea name="cancellation_reason" rows="2" class="form-control form-control-sm" placeholder="State reason for cancellation (e.g. Inclement weather, delayed vaccine delivery from DOH)"><?= e($service['cancellation_reason'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end space-x-2">
                <a href="<?= base_url('services/index.php') ?>" class="btn btn-sm btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-sm btn-emerald font-semibold px-4">
                    <i class="fa-solid fa-save me-1"></i> Update Health Announcement
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function handleStatusFields(val) {
    document.getElementById('rescheduleNoticeBox').style.display = (val === 'rescheduled') ? 'block' : 'none';
    document.getElementById('cancellationNoticeBox').style.display = (val === 'cancelled') ? 'block' : 'none';
}

(function() {
    function initTargetSwitches() {
        const allSwitch = document.getElementById('target_all');
        const specificSwitches = document.querySelectorAll('.target-specific-switch');
        const btnSelectAll = document.getElementById('btn-select-all-targets');
        const btnClear = document.getElementById('btn-clear-targets');

        if (!allSwitch) return;

        allSwitch.addEventListener('change', function() {
            if (this.checked) {
                specificSwitches.forEach(s => s.checked = false);
            }
        });

        specificSwitches.forEach(sw => {
            sw.addEventListener('change', function() {
                const anyChecked = Array.from(specificSwitches).some(s => s.checked);
                if (anyChecked) {
                    allSwitch.checked = false;
                } else {
                    allSwitch.checked = true;
                }
            });
        });

        if (btnSelectAll) {
            btnSelectAll.addEventListener('click', function(e) {
                e.preventDefault();
                specificSwitches.forEach(s => s.checked = true);
                allSwitch.checked = false;
            });
        }

        if (btnClear) {
            btnClear.addEventListener('click', function(e) {
                e.preventDefault();
                specificSwitches.forEach(s => s.checked = false);
                allSwitch.checked = true;
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initTargetSwitches);
    } else {
        initTargetSwitches();
    }
    document.addEventListener('bhwms:page-loaded', initTargetSwitches);
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
