<?php
/**
 * Create New Health Service Announcement (Captain / Secretary / Supervisor)
 * BHWMS - Barangay Health Worker Management System
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/mailer.php';
require_login();
require_role(['admin', 'captain', 'secretary', 'supervisor', 'health_officer']);

// Allow ample execution time for Brevo SMTP email dispatching
@set_time_limit(180);

define('PAGE_TITLE', 'Post New Health Service');
define('ACTIVE_NAV', 'services');

$pdo = get_db_connection();
$zones = get_zones();
$error = '';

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
        $sendEmailNotif = !empty($_POST['send_email_notif']);

        if (empty($title) || empty($description) || empty($eventDate)) {
            $error = 'Please fill out all required fields (Program Title, Description, and Event Date).';
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO health_services (
                    title, category, description, target_audience, requirements, 
                    eligibility_criteria, registration_instructions, contact_person, contact_phone,
                    venue, event_date, start_time, end_time, target_purok, slots_available, 
                    status, is_featured, published_at, created_by, created_at
                ) VALUES (
                    ?, ?, ?, ?, ?, 
                    ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?, 
                    ?, ?, NOW(), ?, NOW()
                )
            ");
            $stmt->execute([
                $title, $category, $description, $targetAudience, $requirements,
                $eligibilityCriteria, $registrationInstructions, $contactPerson, $contactPhone,
                $venue, $eventDate, $startTime, $endTime, $targetPurok, $slots,
                $status, $isFeatured, current_user()['id']
            ]);

            $serviceId = (int)$pdo->lastInsertId();
            log_audit('CREATE_HEALTH_SERVICE', 'services', (string)$serviceId, "Created health service announcement: {$title}");

            $dispatchInfo = '';
            if ($sendEmailNotif && $status !== 'draft') {
                $eventData = [
                    'id' => $serviceId,
                    'title' => $title,
                    'category' => $category,
                    'description' => $description,
                    'target_audience' => $targetAudience,
                    'target_purok' => $targetPurok,
                    'venue' => $venue,
                    'event_date' => $eventDate,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'requirements' => $requirements,
                    'contact_person' => $contactPerson,
                    'contact_phone' => $contactPhone
                ];

                $dispatchResult = dispatch_announcement_to_targets($serviceId, $eventData);
                $sentCount = $dispatchResult['sent'] ?? 0;
                $totalTargets = $dispatchResult['total'] ?? 0;

                if ($sentCount > 0) {
                    $dispatchInfo = " Brevo email notifications sent to {$sentCount} target residents in {$targetPurok}.";
                } elseif ($totalTargets > 0) {
                    $dispatchInfo = " In-app notifications generated for {$totalTargets} residents.";
                }
            }

            set_flash('success', "Health program '{$title}' successfully published!{$dispatchInfo}");
            redirect('services/index.php');
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-4xl mx-auto space-y-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 sm:p-6 shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4 mb-4">
            <div>
                <h1 class="text-xl font-bold text-slate-900">Publish New Health Service Announcement</h1>
                <p class="text-xs text-slate-500 mt-0.5">Inform residents of upcoming clinic days, vaccinations, or medical missions</p>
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

        <form method="POST" action="<?= base_url('services/create.php') ?>" id="createServiceForm" class="space-y-4 text-xs">
            <?= csrf_field() ?>

            <div class="row g-3">
                <div class="col-12 col-md-8">
                    <label class="form-label fw-bold text-secondary mb-1">Health Service / Program Title *</label>
                    <input type="text" name="title" required class="form-control form-control-sm" placeholder="e.g. Free Maternal & Infant Immunization Caravan">
                </div>

                <div class="col-12 col-md-4">
                    <label class="form-label fw-bold text-secondary mb-1">Service Category *</label>
                    <select name="category" required class="form-select form-select-sm">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12">
                    <label class="form-label fw-bold text-secondary mb-1">Public Description & Purpose *</label>
                    <textarea name="description" rows="3" required class="form-control form-control-sm" placeholder="Explain the objective, vaccines offered, doctors attending, etc."></textarea>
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
                                Select all target groups eligible for this health event. Brevo email alerts will automatically dispatch to matching residents in Pasil.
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
                                <input class="form-check-input cursor-pointer" type="checkbox" name="target_audiences[]" value="All Residents" id="target_all" checked role="switch">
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
                                <input class="form-check-input target-specific-switch cursor-pointer" type="checkbox" name="target_audiences[]" value="Pregnant Mothers" id="target_maternal" role="switch">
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
                                <input class="form-check-input target-specific-switch cursor-pointer" type="checkbox" name="target_audiences[]" value="Lactating Mothers" id="target_lactating" role="switch">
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
                                <input class="form-check-input target-specific-switch cursor-pointer" type="checkbox" name="target_audiences[]" value="Infants (0-11 mos)" id="target_infants" role="switch">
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
                                <input class="form-check-input target-specific-switch cursor-pointer" type="checkbox" name="target_audiences[]" value="Children Under 5 (12-59 mos)" id="target_under5" role="switch">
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
                                <input class="form-check-input target-specific-switch cursor-pointer" type="checkbox" name="target_audiences[]" value="Senior Citizens" id="target_seniors" role="switch">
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
                                <input class="form-check-input target-specific-switch cursor-pointer" type="checkbox" name="target_audiences[]" value="Persons with Disability (PWD)" id="target_pwd" role="switch">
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
                                <input class="form-check-input target-specific-switch cursor-pointer" type="checkbox" name="target_audiences[]" value="Solo Parents" id="target_solo_parent" role="switch">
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
                                <input class="form-check-input target-specific-switch cursor-pointer" type="checkbox" name="target_audiences[]" value="Hypertensive & Diabetic Patients" id="target_ncd" role="switch">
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
                                <input class="form-check-input target-specific-switch cursor-pointer" type="checkbox" name="target_audiences[]" value="Malnourished / Underweight Children" id="target_malnourished" role="switch">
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
                                <input class="form-check-input target-specific-switch cursor-pointer" type="checkbox" name="target_audiences[]" value="Bedridden / Homebound Residents" id="target_bedridden" role="switch">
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
                                <input class="form-check-input target-specific-switch cursor-pointer" type="checkbox" name="target_audiences[]" value="4Ps Beneficiaries" id="target_4ps" role="switch">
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
                    <input type="text" name="eligibility_criteria" class="form-control form-control-sm" placeholder="e.g. Pasil residents with Yellow Book or DOH card">
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold text-secondary mb-1">Required Documents / Requirements</label>
                    <input type="text" name="requirements" class="form-control form-control-sm" placeholder="e.g. Valid ID, Baby's Immunization Book, Ballpen">
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold text-secondary mb-1">Registration Instructions</label>
                    <input type="text" name="registration_instructions" class="form-control form-control-sm" placeholder="e.g. Walk-in permitted; priority given to online requests">
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold text-secondary mb-1">Contact Person</label>
                    <input type="text" name="contact_person" class="form-control form-control-sm" placeholder="e.g. Head Nurse Maria Santos">
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold text-secondary mb-1">Contact Phone / Hotline</label>
                    <input type="text" name="contact_phone" class="form-control form-control-sm" placeholder="e.g. 0917-123-4567">
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold text-secondary mb-1">Venue Location *</label>
                    <input type="text" name="venue" required class="form-control form-control-sm" value="Barangay Health Station, Pasil">
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold text-secondary mb-1">Target Purok / Sitio</label>
                    <select name="target_purok" class="form-select form-select-sm">
                        <option value="All Zones">All Zones / Entire Barangay Pasil</option>
                        <?php foreach ($zones as $z): ?>
                            <option value="<?= e($z) ?>"><?= e($z) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label fw-bold text-secondary mb-1">Event Date *</label>
                    <input type="date" name="event_date" required class="form-control form-control-sm" value="<?= date('Y-m-d', strtotime('+3 days')) ?>">
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label fw-bold text-secondary mb-1">Start Time</label>
                    <input type="time" name="start_time" class="form-control form-control-sm" value="08:00">
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label fw-bold text-secondary mb-1">End Time</label>
                    <input type="time" name="end_time" class="form-control form-control-sm" value="12:00">
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label fw-bold text-secondary mb-1">Available Slots</label>
                    <input type="number" name="slots_available" min="1" class="form-control form-control-sm" value="50">
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold text-secondary mb-1">Publication Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="published" selected>Published (Visible to Public)</option>
                        <option value="upcoming">Upcoming</option>
                        <option value="draft">Draft (Staff Only)</option>
                    </select>
                </div>

                <div class="col-12 col-md-6 d-flex align-items-center pt-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="is_featured">
                        <label class="form-check-label fw-bold text-slate-800" for="is_featured">
                            Pin as Featured Notice on Barangay Homepage
                        </label>
                    </div>
                </div>

                <div class="col-12">
                    <div class="bg-emerald-50/80 border border-emerald-200 rounded-xl p-3.5 flex items-start space-x-3">
                        <div class="form-check mt-0.5">
                            <input class="form-check-input" type="checkbox" name="send_email_notif" value="1" id="send_email_notif" checked style="cursor: pointer;">
                        </div>
                        <label class="form-check-label block" for="send_email_notif" style="cursor: pointer;">
                            <span class="font-bold text-emerald-950 text-xs flex items-center gap-1.5">
                                <i class="fa-solid fa-paper-plane text-emerald-700"></i>
                                Send Brevo Email & In-App Notifications to Target Residents
                            </span>
                            <span class="text-slate-600 block text-xs mt-0.5 leading-relaxed">
                                When enabled, an official Barangay Pasil Health Station email announcement will be automatically dispatched via Brevo relay to registered residents matching the target audience sector and Sitio.
                            </span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end space-x-2">
                <a href="<?= base_url('services/index.php') ?>" class="btn btn-sm btn-outline-secondary">Cancel</a>
                <button type="submit" id="btnPublishPageService" class="btn btn-sm btn-emerald font-semibold px-4">
                    <i class="fa-solid fa-bullhorn me-1"></i> <span id="btnPublishPageText">Publish Announcement</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- WAITING / PROCESSING MODAL (BREVO EMAIL DISPATCHING) -->
<div class="modal fade" id="postingWaitModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 480px;">
        <div class="modal-content border-0 shadow-2xl rounded-2xl p-4 text-center overflow-hidden">
            <div class="py-2">
                <!-- Animated Pulse Icon -->
                <div class="w-16 h-16 mx-auto mb-3 rounded-2xl bg-emerald-100 text-emerald-700 d-flex align-items-center justify-content-center shadow-inner">
                    <i class="fa-solid fa-paper-plane fs-3 fa-bounce"></i>
                </div>
                
                <h5 class="fw-bold text-dark mb-1">Publishing Health Service Announcement</h5>
                <p class="text-muted small mb-3" style="font-size: 0.78rem;">
                    Please wait while the system registers this program and dispatches Brevo email notifications to target residents in Barangay Pasil.
                </p>

                <!-- Animated Striped Progress Bar -->
                <div class="progress mb-3 rounded-pill" style="height: 10px;">
                    <div class="progress-bar progress-bar-striped progress-bar-animated bg-emerald-600" id="waitProgressBar" role="progressbar" style="width: 25%; transition: width 0.5s ease;"></div>
                </div>

                <!-- Live Status Steps -->
                <div class="bg-slate-50 rounded-xl p-3 text-start small mb-3 border">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-xs fw-bold text-slate-700 text-uppercase tracking-wider" style="font-size: 0.68rem;">Processing Steps</span>
                        <span class="badge bg-emerald-100 text-emerald-800 font-monospace text-xs" id="waitTimerBadge">1s elapsed</span>
                    </div>

                    <div class="space-y-2 text-xs" style="font-size: 0.75rem;">
                        <div class="d-flex align-items-center gap-2 text-emerald-800 fw-semibold" id="step1">
                            <i class="fa-solid fa-circle-check text-emerald-600 shrink-0" id="step1Icon"></i>
                            <span>1. Saving health program & schedule to registry</span>
                        </div>
                        <div class="d-flex align-items-center gap-2 text-slate-600" id="step2">
                            <i class="fa-solid fa-circle-notch fa-spin text-emerald-600 shrink-0" id="step2Icon"></i>
                            <span>2. Connecting to Brevo SMTP service (smtp-relay.brevo.com)</span>
                        </div>
                        <div class="d-flex align-items-center gap-2 text-slate-400" id="step3">
                            <i class="fa-regular fa-circle text-slate-400 shrink-0" id="step3Icon"></i>
                            <span>3. Dispatching emails to target beneficiary sectors</span>
                        </div>
                        <div class="d-flex align-items-center gap-2 text-slate-400" id="step4">
                            <i class="fa-regular fa-circle text-slate-400 shrink-0" id="step4Icon"></i>
                            <span>4. Generating in-app notifications for resident accounts</span>
                        </div>
                    </div>
                </div>

                <div class="alert alert-warning py-2 px-3 mb-0 text-start d-flex align-items-center gap-2 rounded-xl" style="font-size: 0.72rem;">
                    <i class="fa-solid fa-triangle-exclamation text-amber-600 fs-6 shrink-0"></i>
                    <span>Please do <strong>not close or refresh</strong> this page. You will be redirected automatically once the process is complete.</span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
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

    function initFormSubmission() {
        const createForm = document.getElementById('createServiceForm');
        if (!createForm) return;

        createForm.addEventListener('submit', function(e) {
            if (!this.checkValidity()) {
                return;
            }

            const submitBtn = document.getElementById('btnPublishPageService');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status"></span> Publishing & Dispatching...';
            }

            // Show waiting modal
            const waitModalEl = document.getElementById('postingWaitModal');
            if (waitModalEl && typeof bootstrap !== 'undefined') {
                const waitModal = new bootstrap.Modal(waitModalEl, {
                    backdrop: 'static',
                    keyboard: false
                });
                waitModal.show();

                let waitSeconds = 0;
                const timerBadge = document.getElementById('waitTimerBadge');
                const progressBar = document.getElementById('waitProgressBar');
                const step2 = document.getElementById('step2');
                const step3 = document.getElementById('step3');
                const step4 = document.getElementById('step4');
                const step2Icon = document.getElementById('step2Icon');
                const step3Icon = document.getElementById('step3Icon');
                const step4Icon = document.getElementById('step4Icon');

                setInterval(function() {
                    waitSeconds++;
                    if (timerBadge) timerBadge.textContent = waitSeconds + 's elapsed';

                    if (waitSeconds >= 2 && waitSeconds < 4) {
                        if (progressBar) progressBar.style.width = '45%';
                        if (step2) step2.className = 'd-flex align-items-center gap-2 text-emerald-800 fw-semibold';
                        if (step2Icon) step2Icon.className = 'fa-solid fa-circle-check text-emerald-600 shrink-0';
                        if (step3) step3.className = 'd-flex align-items-center gap-2 text-emerald-800 fw-semibold';
                        if (step3Icon) step3Icon.className = 'fa-solid fa-circle-notch fa-spin text-emerald-600 shrink-0';
                    } else if (waitSeconds >= 4 && waitSeconds < 7) {
                        if (progressBar) progressBar.style.width = '75%';
                        if (step3Icon) step3Icon.className = 'fa-solid fa-circle-check text-emerald-600 shrink-0';
                        if (step4) step4.className = 'd-flex align-items-center gap-2 text-emerald-800 fw-semibold';
                        if (step4Icon) step4Icon.className = 'fa-solid fa-circle-notch fa-spin text-emerald-600 shrink-0';
                    } else if (waitSeconds >= 7) {
                        if (progressBar) progressBar.style.width = '95%';
                    }
                }, 1000);
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            initTargetSwitches();
            initFormSubmission();
        });
    } else {
        initTargetSwitches();
        initFormSubmission();
    }
    document.addEventListener('bhwms:page-loaded', function() {
        initTargetSwitches();
        initFormSubmission();
    });
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
