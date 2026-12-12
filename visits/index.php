<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

define('PAGE_TITLE', 'Visit Schedules');
define('ACTIVE_NAV', 'visits');

$pdo = get_db_connection();

$statusFilter = trim($_GET['status'] ?? '');
$typeFilter = trim($_GET['visit_type'] ?? '');
$bhwFilter = (int)($_GET['bhw_id'] ?? 0);

$sql = "
    SELECT vs.*, r.first_name, r.last_name, r.is_pregnant, r.is_infant, r.is_senior, r.is_pwd,
           h.household_number, h.purok, u.name AS bhw_name
    FROM visit_schedules vs
    JOIN residents r ON vs.resident_id = r.id
    JOIN households h ON r.household_id = h.id
    JOIN users u ON vs.bhw_user_id = u.id
    WHERE 1=1
";
$params = [];

if ($statusFilter !== '') {
    $sql .= " AND vs.status = :status";
    $params['status'] = $statusFilter;
}

if ($typeFilter !== '') {
    $sql .= " AND vs.visit_type = :type";
    $params['type'] = $typeFilter;
}

if ($bhwFilter > 0) {
    $sql .= " AND vs.bhw_user_id = :bhw";
    $params['bhw'] = $bhwFilter;
}

$sql .= " ORDER BY vs.scheduled_date ASC, vs.scheduled_time ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Counts
$countTotal = (int)$pdo->query("SELECT COUNT(*) FROM visit_schedules")->fetchColumn();
$countScheduled = (int)$pdo->query("SELECT COUNT(*) FROM visit_schedules WHERE status = 'scheduled'")->fetchColumn();
$countCompleted = (int)$pdo->query("SELECT COUNT(*) FROM visit_schedules WHERE status = 'completed'")->fetchColumn();
$countMaternal = (int)$pdo->query("SELECT COUNT(*) FROM visit_schedules WHERE visit_type = 'maternal_checkup'")->fetchColumn();
$countChild = (int)$pdo->query("SELECT COUNT(*) FROM visit_schedules WHERE visit_type = 'child_immunization'")->fetchColumn();
$countSenior = (int)$pdo->query("SELECT COUNT(*) FROM visit_schedules WHERE visit_type = 'senior_wellness'")->fetchColumn();

// Lists for filter & modals
$bhws = $pdo->query("SELECT id, name FROM users WHERE role = 'bhw' AND is_active = 1 ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$residents = $pdo->query("SELECT r.id, r.first_name, r.last_name, h.household_number, h.purok FROM residents r JOIN households h ON r.household_id = h.id ORDER BY r.last_name, r.first_name")->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-4">
    <!-- Header Banner -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 text-xs font-semibold text-amber-700 uppercase tracking-wide mb-1">
                <i class="fa-solid fa-calendar-check text-amber-600"></i>
                <span>Field Healthcare Calendar &bull; Sitio Surveillance</span>
            </div>
            <h1 class="h4 font-bold text-slate-900 mb-0">Scheduled Field Visits & Monitoring</h1>
            <p class="text-xs text-slate-500 mb-0 mt-1">
                Planned maternal checkups, EPI child vaccinations, senior maintenance follow-ups, and routine house-to-house health visits.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-lgu shadow-sm d-flex align-items-center gap-1.5" data-bs-toggle="modal" data-bs-target="#addVisitModal">
                <i class="fa-solid fa-calendar-plus"></i>
                <span>Schedule New Visit</span>
            </button>
            <a href="<?= base_url('visit_logs/index.php') ?>" class="btn btn-outline-secondary d-flex align-items-center gap-1.5">
                <i class="fa-solid fa-location-crosshairs text-emerald-700"></i>
                <span>Activity Logs</span>
            </a>
        </div>
    </div>

    <!-- Quick Metric Counters -->
    <div class="row g-2 g-md-3">
        <div class="col-6 col-md-2">
            <a href="<?= base_url('visits/index.php') ?>" class="bg-white p-3 rounded-xl border <?= (empty($statusFilter) && empty($typeFilter)) ? 'border-amber-600 ring-2 ring-amber-600/20' : 'border-slate-200' ?> shadow-sm d-block text-decoration-none">
                <span class="text-muted text-[11px] d-block fw-semibold uppercase">Total</span>
                <h4 class="font-bold text-slate-900 mb-0"><?= $countTotal ?></h4>
                <span class="text-[10px] text-muted">All Visits</span>
            </a>
        </div>
        <div class="col-6 col-md-2">
            <a href="<?= base_url('visits/index.php?status=scheduled') ?>" class="bg-white p-3 rounded-xl border <?= $statusFilter === 'scheduled' ? 'border-primary ring-2 ring-primary/20' : 'border-slate-200' ?> shadow-sm d-block text-decoration-none">
                <span class="text-primary text-[11px] d-block fw-semibold uppercase"><i class="fa-solid fa-clock me-1"></i> Scheduled</span>
                <h4 class="font-bold text-slate-900 mb-0"><?= $countScheduled ?></h4>
                <span class="text-[10px] text-primary fw-semibold">Upcoming</span>
            </a>
        </div>
        <div class="col-6 col-md-2">
            <a href="<?= base_url('visits/index.php?status=completed') ?>" class="bg-white p-3 rounded-xl border <?= $statusFilter === 'completed' ? 'border-success ring-2 ring-success/20' : 'border-slate-200' ?> shadow-sm d-block text-decoration-none">
                <span class="text-success text-[11px] d-block fw-semibold uppercase"><i class="fa-solid fa-circle-check me-1"></i> Completed</span>
                <h4 class="font-bold text-slate-900 mb-0"><?= $countCompleted ?></h4>
                <span class="text-[10px] text-success fw-semibold">Logged Visits</span>
            </a>
        </div>
        <div class="col-6 col-md-2">
            <a href="<?= base_url('visits/index.php?visit_type=maternal_checkup') ?>" class="bg-white p-3 rounded-xl border <?= $typeFilter === 'maternal_checkup' ? 'border-pink-500 ring-2 ring-pink-500/20' : 'border-slate-200' ?> shadow-sm d-block text-decoration-none">
                <span class="text-pink-600 text-[11px] d-block fw-semibold uppercase"><i class="fa-solid fa-person-pregnant me-1"></i> Maternal</span>
                <h4 class="font-bold text-slate-900 mb-0"><?= $countMaternal ?></h4>
                <span class="text-[10px] text-pink-600 fw-semibold">Prenatal</span>
            </a>
        </div>
        <div class="col-6 col-md-2">
            <a href="<?= base_url('visits/index.php?visit_type=child_immunization') ?>" class="bg-white p-3 rounded-xl border <?= $typeFilter === 'child_immunization' ? 'border-cyan-500 ring-2 ring-cyan-500/20' : 'border-slate-200' ?> shadow-sm d-block text-decoration-none">
                <span class="text-info text-[11px] d-block fw-semibold uppercase"><i class="fa-solid fa-baby me-1"></i> EPI Vaccine</span>
                <h4 class="font-bold text-slate-900 mb-0"><?= $countChild ?></h4>
                <span class="text-[10px] text-info fw-semibold">Infant Care</span>
            </a>
        </div>
        <div class="col-6 col-md-2">
            <a href="<?= base_url('visits/index.php?visit_type=senior_wellness') ?>" class="bg-white p-3 rounded-xl border <?= $typeFilter === 'senior_wellness' ? 'border-amber-500 ring-2 ring-amber-500/20' : 'border-slate-200' ?> shadow-sm d-block text-decoration-none">
                <span class="text-warning-emphasis text-[11px] d-block fw-semibold uppercase"><i class="fa-solid fa-heart-pulse me-1"></i> Senior Care</span>
                <h4 class="font-bold text-slate-900 mb-0"><?= $countSenior ?></h4>
                <span class="text-[10px] text-warning-emphasis fw-semibold">BP & Sugar</span>
            </a>
        </div>
    </div>

    <!-- Filter & Search Bar -->
    <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm">
        <form method="GET" action="<?= base_url('visits/index.php') ?>" class="row g-2 align-items-center text-xs">
            <div class="col-12 col-md-3">
                <select name="status" class="form-select text-xs">
                    <option value="">-- All Statuses --</option>
                    <option value="scheduled" <?= $statusFilter === 'scheduled' ? 'selected' : '' ?>>Scheduled (Pending)</option>
                    <option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>>Completed</option>
                    <option value="rescheduled" <?= $statusFilter === 'rescheduled' ? 'selected' : '' ?>>Rescheduled</option>
                    <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </div>
            <div class="col-12 col-md-3">
                <select name="visit_type" class="form-select text-xs">
                    <option value="">-- All Visit Types --</option>
                    <option value="routine_monitoring" <?= $typeFilter === 'routine_monitoring' ? 'selected' : '' ?>>Routine Household Monitoring</option>
                    <option value="maternal_checkup" <?= $typeFilter === 'maternal_checkup' ? 'selected' : '' ?>>Maternal & Prenatal Checkup</option>
                    <option value="child_immunization" <?= $typeFilter === 'child_immunization' ? 'selected' : '' ?>>Child Immunization (EPI)</option>
                    <option value="senior_wellness" <?= $typeFilter === 'senior_wellness' ? 'selected' : '' ?>>Senior Citizen Wellness</option>
                    <option value="pwd_assistance" <?= $typeFilter === 'pwd_assistance' ? 'selected' : '' ?>>PWD Mobility & Support</option>
                </select>
            </div>
            <div class="col-12 col-md-4">
                <select name="bhw_id" class="form-select text-xs">
                    <option value="">-- Filter by Assigned BHW --</option>
                    <?php foreach ($bhws as $b): ?>
                        <option value="<?= $b['id'] ?>" <?= $bhwFilter === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-lgu w-100 d-flex align-items-center justify-content-center gap-1.5 text-xs py-2">
                    <i class="fa-solid fa-filter"></i>
                    <span>Filter</span>
                </button>
                <?php if ($statusFilter !== '' || $typeFilter !== '' || $bhwFilter > 0): ?>
                    <a href="<?= base_url('visits/index.php') ?>" class="btn btn-outline-secondary d-flex align-items-center justify-content-center px-3 text-xs" title="Reset Filters">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Scheduled Visits Data Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-3 border-b border-slate-100 d-flex justify-content-between align-items-center">
            <h3 class="font-bold text-sm text-slate-900 mb-0 d-flex align-items-center gap-2">
                <i class="fa-solid fa-calendar-days text-amber-600"></i>
                <span>Field Visit Schedules (<?= count($schedules) ?>)</span>
            </h3>
            <span class="text-xs text-muted">Use <strong>View</strong> to open quick visit details</span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle text-xs">
                <thead class="bg-light text-uppercase tracking-wider text-muted border-bottom" style="font-size: 0.68rem;">
                    <tr>
                        <th class="ps-4">Target Resident</th>
                        <th>Sector / Sitio</th>
                        <th>Assigned BHW</th>
                        <th>Visit Program</th>
                        <th>Scheduled Date & Time</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($schedules)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-calendar-xmark fs-2 d-block mb-2 text-slate-300"></i>
                                No visit schedules match the specified filter.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($schedules as $vs): 
                            $dateObj = date_create($vs['scheduled_date']);
                            $isPast = strtotime($vs['scheduled_date']) < strtotime(date('Y-m-d'));
                            $timeStr = $vs['scheduled_time'] ? date('g:i A', strtotime($vs['scheduled_time'])) : 'Anytime';
                            $resName = $vs['last_name'] . ', ' . $vs['first_name'];
                        ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold text-dark"><?= e($resName) ?></div>
                                    <div class="font-monospace text-muted" style="font-size: 0.7rem;"><?= e($vs['household_number']) ?></div>
                                </td>
                                <td>
                                    <span class="badge bg-emerald-50 text-emerald-800 border border-emerald-200 fw-semibold">
                                        <i class="fa-solid fa-location-dot me-1"></i> <?= e($vs['purok']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-1.5">
                                        <i class="fa-solid fa-user-nurse text-emerald-700"></i>
                                        <span class="fw-semibold text-dark"><?= e($vs['bhw_name']) ?></span>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($vs['visit_type'] === 'maternal_checkup'): ?>
                                        <span class="badge bg-pink-100 text-pink-700 border border-pink-200"><i class="fa-solid fa-person-pregnant me-1"></i> Maternal Care</span>
                                    <?php elseif ($vs['visit_type'] === 'child_immunization'): ?>
                                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle"><i class="fa-solid fa-baby me-1"></i> EPI Vaccine</span>
                                    <?php elseif ($vs['visit_type'] === 'senior_wellness'): ?>
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle"><i class="fa-solid fa-heart-pulse me-1"></i> Senior Care</span>
                                    <?php elseif ($vs['visit_type'] === 'pwd_assistance'): ?>
                                        <span class="badge bg-purple-100 text-purple-700 border border-purple-200"><i class="fa-solid fa-wheelchair me-1"></i> PWD Support</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-dark border"><i class="fa-solid fa-clipboard-check me-1"></i> Routine Monitoring</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark"><?= date_format($dateObj, 'M d, Y') ?></div>
                                    <div class="text-muted" style="font-size: 0.7rem;"><i class="fa-regular fa-clock me-1"></i><?= $timeStr ?></div>
                                </td>
                                <td>
                                    <?php if ($vs['priority'] === 'urgent'): ?>
                                        <span class="badge bg-danger text-white">Urgent</span>
                                    <?php elseif ($vs['priority'] === 'high'): ?>
                                        <span class="badge bg-warning text-dark">High</span>
                                    <?php elseif ($vs['priority'] === 'medium'): ?>
                                        <span class="badge bg-info-subtle text-info-emphasis">Medium</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-muted border">Low</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($vs['status'] === 'completed'): ?>
                                        <span class="badge bg-success text-white"><i class="fa-solid fa-check me-1"></i> Completed</span>
                                    <?php elseif ($vs['status'] === 'cancelled'): ?>
                                        <span class="badge bg-danger-subtle text-danger">Cancelled</span>
                                    <?php elseif ($vs['status'] === 'rescheduled'): ?>
                                        <span class="badge bg-warning-subtle text-warning-emphasis">Rescheduled</span>
                                    <?php else: ?>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Scheduled</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex gap-1">
                                        <!-- Quick Modal View Button -->
                                        <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2.5 js-quick-view-vs"
                                            data-bs-toggle="modal"
                                            data-bs-target="#viewVisitModal"
                                            data-id="<?= $vs['id'] ?>"
                                            data-resident="<?= e($resName) ?>"
                                            data-household="<?= e($vs['household_number']) ?>"
                                            data-purok="<?= e($vs['purok']) ?>"
                                            data-bhw="<?= e($vs['bhw_name']) ?>"
                                            data-type="<?= e($vs['visit_type']) ?>"
                                            data-date="<?= date_format($dateObj, 'F d, Y') ?>"
                                            data-time="<?= $timeStr ?>"
                                            data-priority="<?= e($vs['priority']) ?>"
                                            data-status="<?= e($vs['status']) ?>"
                                            data-notes="<?= e($vs['notes'] ?? 'None recorded') ?>"
                                            title="Quick View Visit">
                                            <i class="fa-solid fa-eye me-1"></i> View
                                        </button>

                                        <?php if ($vs['status'] !== 'completed'): ?>
                                            <a href="<?= base_url('visit_logs/create.php?schedule_id=' . $vs['id']) ?>" class="btn btn-sm btn-outline-success py-1 px-2" title="Log Visit with GPS Check-In">
                                                <i class="fa-solid fa-location-dot"></i>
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
            <span>Showing <?= count($schedules) ?> field visit schedule(s)</span>
            <span class="fw-semibold text-amber-700">Barangay Pasil Schedule Desk</span>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL 1: SCHEDULE NEW VISIT (MODULAR)      -->
<!-- ========================================== -->
<div class="modal fade" id="addVisitModal" tabindex="-1" aria-labelledby="addVisitModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-2xl overflow-hidden">
            <div class="modal-header bg-amber-600 text-white p-4">
                <div class="d-flex align-items-center gap-2">
                    <div class="w-8 h-8 rounded bg-white/20 d-flex align-items-center justify-content-center">
                        <i class="fa-solid fa-calendar-plus"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold fs-6 mb-0" id="addVisitModalLabel">Schedule Field Health Visit</h5>
                        <p class="text-white/80 small mb-0" style="font-size: 0.72rem;">Set planned home visit for resident monitoring</p>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form method="POST" action="<?= base_url('visits/store.php') ?>" class="p-4 text-xs">
                <?= csrf_field() ?>
                
                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label fw-bold text-dark">Target Resident *</label>
                        <select name="resident_id" required class="form-select">
                            <option value="">-- Choose Resident (Sitio & Household #) --</option>
                            <?php foreach ($residents as $r): ?>
                                <option value="<?= $r['id'] ?>"><?= e($r['last_name'] . ', ' . $r['first_name']) ?> (<?= e($r['purok']) ?> - <?= e($r['household_number']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-5">
                        <label class="form-label fw-bold text-dark">Assigned BHW Worker *</label>
                        <select name="bhw_user_id" required class="form-select">
                            <option value="">-- Choose BHW --</option>
                            <?php foreach ($bhws as $b): ?>
                                <option value="<?= $b['id'] ?>"><?= e($b['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Scheduled Date *</label>
                        <input type="date" name="scheduled_date" value="<?= date('Y-m-d') ?>" required class="form-control">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Scheduled Time</label>
                        <input type="time" name="scheduled_time" value="09:00" class="form-control">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Visit Type / Health Intervention *</label>
                        <select name="visit_type" required class="form-select">
                            <option value="routine_monitoring" selected>Routine Household Monitoring</option>
                            <option value="maternal_checkup">Maternal & Prenatal Checkup</option>
                            <option value="child_immunization">Child Immunization (EPI Follow-up)</option>
                            <option value="senior_wellness">Senior Citizen Wellness (BP / Sugar)</option>
                            <option value="pwd_assistance">PWD Mobility & Health Support</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Priority Level *</label>
                        <select name="priority" required class="form-select">
                            <option value="medium" selected>Medium Priority</option>
                            <option value="high">High Priority</option>
                            <option value="urgent">Urgent</option>
                            <option value="low">Low Priority</option>
                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-bold text-dark">Visit Objectives / Instructions</label>
                        <textarea name="notes" rows="2" placeholder="e.g. Bring maintenance medicines, check blood pressure, monitor infant weight..." class="form-control"></textarea>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                    <button type="button" class="btn btn-light px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-lgu px-4">
                        <i class="fa-solid fa-calendar-check me-1"></i> Save Schedule
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL 2: QUICK VIEW VISIT DETAILS          -->
<!-- ========================================== -->
<div class="modal fade" id="viewVisitModal" tabindex="-1" aria-labelledby="viewVisitModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-2xl overflow-hidden">
            <div class="modal-header bg-slate-900 text-white p-3">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa-solid fa-calendar-days text-amber-400 fs-5"></i>
                    <div>
                        <h6 class="modal-title fw-bold mb-0" id="viewVisitModalLabel">Field Visit Details</h6>
                        <span id="vvs_status_badge" class="badge bg-primary text-xs">Scheduled</span>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4 text-xs space-y-3">
                <div>
                    <span class="text-muted d-block" style="font-size: 0.7rem;">Target Beneficiary</span>
                    <h5 class="fw-bold text-dark mb-0" id="vvs_resident">—</h5>
                    <span class="text-muted" id="vvs_location">—</span>
                </div>

                <div class="bg-light p-3 rounded border space-y-2">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Assigned BHW:</span>
                        <span class="fw-bold text-emerald-800" id="vvs_bhw">—</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Date & Time:</span>
                        <span class="fw-semibold text-dark" id="vvs_datetime">—</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Visit Type:</span>
                        <span class="fw-semibold text-dark" id="vvs_type">—</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Priority:</span>
                        <span class="badge" id="vvs_priority">Medium</span>
                    </div>
                </div>

                <div class="border p-2.5 rounded bg-slate-50">
                    <span class="text-muted d-block" style="font-size: 0.68rem;">Notes & Instructions:</span>
                    <p class="mb-0 text-slate-700" id="vvs_notes">—</p>
                </div>
            </div>

            <div class="modal-footer bg-light p-3 d-flex justify-content-between">
                <a href="#" id="vvs_log_link" class="btn btn-sm btn-success">
                    <i class="fa-solid fa-location-crosshairs me-1"></i> Perform GPS Check-In
                </a>
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
// Modular JavaScript event binding for Quick View Visit Modal
function initVisitEvents() {
    const quickViewButtons = document.querySelectorAll('.js-quick-view-vs');
    quickViewButtons.forEach(btn => {
        btn.onclick = function () {
            const id = this.getAttribute('data-id');
            const res = this.getAttribute('data-resident');
            const hh = this.getAttribute('data-household');
            const purok = this.getAttribute('data-purok');
            const bhw = this.getAttribute('data-bhw');
            const type = this.getAttribute('data-type');
            const date = this.getAttribute('data-date');
            const time = this.getAttribute('data-time');
            const priority = this.getAttribute('data-priority');
            const status = this.getAttribute('data-status');
            const notes = this.getAttribute('data-notes') || 'None recorded.';

            const resEl = document.getElementById('vvs_resident');
            if (resEl) resEl.textContent = res;
            const locEl = document.getElementById('vvs_location');
            if (locEl) locEl.textContent = purok + ' (HH ' + hh + ')';
            const bhwEl = document.getElementById('vvs_bhw');
            if (bhwEl) bhwEl.textContent = bhw;
            const dtEl = document.getElementById('vvs_datetime');
            if (dtEl) dtEl.textContent = date + ' at ' + time;
            const typeEl = document.getElementById('vvs_type');
            if (typeEl) typeEl.textContent = type.replace('_', ' ').toUpperCase();
            const notesEl = document.getElementById('vvs_notes');
            if (notesEl) notesEl.textContent = notes;

            // Priority badge
            const prioElem = document.getElementById('vvs_priority');
            if (prioElem) {
                prioElem.textContent = priority.toUpperCase();
                prioElem.className = 'badge ' + (priority === 'urgent' ? 'bg-danger' : (priority === 'high' ? 'bg-warning text-dark' : 'bg-info-subtle text-info-emphasis'));
            }

            // Status badge
            const statElem = document.getElementById('vvs_status_badge');
            if (statElem) {
                statElem.textContent = status.toUpperCase();
                statElem.className = 'badge ' + (status === 'completed' ? 'bg-success' : 'bg-primary');
            }

            const logLink = document.getElementById('vvs_log_link');
            if (logLink) {
                if (status === 'completed') {
                    logLink.style.display = 'none';
                } else {
                    logLink.style.display = 'inline-block';
                    logLink.href = '<?= base_url('visit_logs/create.php?schedule_id=') ?>' + id;
                }
            }
        };
    });
}

document.addEventListener('DOMContentLoaded', initVisitEvents);
document.addEventListener('bhwms:page-loaded', initVisitEvents);
initVisitEvents();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
