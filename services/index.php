<?php
/**
 * Health Services & Community Bulletins Catalog
 * Primary Objective: Informing residents of health services offered
 * BHWMS - Barangay Health Worker Management System
 */
require_once __DIR__ . '/../includes/functions.php';
require_login();

define('PAGE_TITLE', 'Health Services Offered & Announcements');
define('ACTIVE_NAV', 'services');

$pdo = get_db_connection();
$zones = get_zones();
$currentUser = current_user();

$categoryFilter = trim($_GET['category'] ?? '');
$zoneFilter = trim($_GET['zone'] ?? '');
$search = trim($_GET['search'] ?? '');

$sql = "SELECT s.*, u.name AS creator_name 
        FROM health_services s
        LEFT JOIN users u ON s.created_by = u.id
        WHERE 1=1";
$params = [];

if (!empty($categoryFilter)) {
    $sql .= " AND s.category = :cat";
    $params['cat'] = $categoryFilter;
}

if (!empty($zoneFilter)) {
    $sql .= " AND (s.target_purok = :purok OR s.target_purok = 'All Zones')";
    $params['purok'] = $zoneFilter;
}

if (!empty($search)) {
    $sql .= " AND (s.title LIKE :q OR s.description LIKE :q OR s.target_audience LIKE :q OR s.venue LIKE :q)";
    $params['q'] = "%{$search}%";
}

$sql .= " ORDER BY s.event_date ASC, s.start_time ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Counts
$totalServices = (int)$pdo->query("SELECT COUNT(*) FROM health_services")->fetchColumn();
$upcomingServices = (int)$pdo->query("SELECT COUNT(*) FROM health_services WHERE event_date >= CURDATE() AND status != 'cancelled'")->fetchColumn();
$pendingRequests = (int)$pdo->query("SELECT COUNT(*) FROM service_requests WHERE status = 'pending'")->fetchColumn();

$categories = [
    'Immunization' => ['icon' => 'fa-syringe', 'color' => '#0284c7', 'bg' => '#eff6ff'],
    'Maternal & Child Care' => ['icon' => 'fa-person-breastfeeding', 'color' => '#15803d', 'bg' => '#ecfdf5'],
    'Senior Wellness' => ['icon' => 'fa-heart-pulse', 'color' => '#f59e0b', 'bg' => '#fffbeb'],
    'Nutrition & Feeding' => ['icon' => 'fa-apple-whole', 'color' => '#10b981', 'bg' => '#ecfdf5'],
    'Disease Prevention' => ['icon' => 'fa-shield-virus', 'color' => '#e11d48', 'bg' => '#fff1f2'],
    'Dental Care' => ['icon' => 'fa-tooth', 'color' => '#4f46e5', 'bg' => '#eef2ff'],
];

$canManage = has_role(['admin', 'secretary']);
$isResident = has_role('resident');

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-4">
    <!-- Hero Banner for Informing Residents -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="d-flex align-items-center gap-2 text-xs font-semibold text-emerald-700 uppercase tracking-wide mb-1">
                <i class="fa-solid fa-bullhorn text-emerald-600"></i>
                <span>Barangay Health Station &bull; Primary Community Service Mission</span>
            </div>
            <h1 class="h4 font-bold text-slate-900 mb-0">Health Services Offered to Residents</h1>
            <p class="text-xs text-slate-500 mb-0 mt-1">
                Official directory of free medical checkups, infant immunizations, maternal care, senior maintenance programs, and community wellness schedules.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <?php if ($canManage): ?>
                <a href="<?= base_url('services/inquiries.php') ?>" class="btn btn-outline-secondary d-flex align-items-center gap-1.5 position-relative">
                    <i class="fa-solid fa-inbox text-blue-600"></i>
                    <span>Resident Requests</span>
                    <?php if ($pendingRequests > 0): ?>
                        <span class="badge bg-danger rounded-pill ms-1"><?= $pendingRequests ?></span>
                    <?php endif; ?>
                </a>
                <button type="button" class="btn btn-lgu shadow-sm d-flex align-items-center gap-1.5" data-bs-toggle="modal" data-bs-target="#postServiceModal">
                    <i class="fa-solid fa-plus"></i>
                    <span>Post Health Service</span>
                </button>
            <?php elseif (has_role('resident')): ?>
                <button type="button" class="btn btn-lgu shadow-sm d-flex align-items-center gap-1.5" data-bs-toggle="modal" data-bs-target="#requestVisitModal">
                    <i class="fa-solid fa-hand-holding-medical"></i>
                    <span>Request Home Visit / Assistance</span>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Category Pill Filters -->
    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="<?= base_url('services/index.php') ?>" class="btn btn-sm <?= empty($categoryFilter) ? 'btn-lgu' : 'btn-outline-secondary' ?> rounded-pill px-3 py-1 font-semibold" style="font-size: 0.75rem;">
            All Health Programs (<?= $totalServices ?>)
        </a>
        <?php foreach ($categories as $catName => $meta): ?>
            <a href="<?= base_url('services/index.php?category=' . urlencode($catName)) ?>" class="btn btn-sm <?= $categoryFilter === $catName ? 'btn-lgu' : 'btn-outline-secondary' ?> rounded-pill px-3 py-1 font-semibold d-flex align-items-center gap-1.5" style="font-size: 0.75rem;">
                <i class="fa-solid <?= $meta['icon'] ?>"></i>
                <span><?= e($catName) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Search & Zone Filter Bar -->
    <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm">
        <form method="GET" action="<?= base_url('services/index.php') ?>" class="row g-2 align-items-center text-xs">
            <?php if (!empty($categoryFilter)): ?>
                <input type="hidden" name="category" value="<?= e($categoryFilter) ?>">
            <?php endif; ?>

            <div class="col-12 col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search by service title, target group, venue, description..." class="form-control border-start-0 ps-0 text-xs">
                </div>
            </div>

            <div class="col-12 col-md-4">
                <select name="zone" class="form-select text-xs">
                    <option value="">-- All Target Sitios / Zones --</option>
                    <?php foreach ($zones as $z): ?>
                        <option value="<?= e($z) ?>" <?= $zoneFilter === $z ? 'selected' : '' ?>><?= e($z) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-lgu w-100 d-flex align-items-center justify-content-center gap-1.5 text-xs py-2">
                    <i class="fa-solid fa-filter"></i>
                    <span>Filter Services</span>
                </button>
                <?php if (!empty($search) || !empty($zoneFilter) || !empty($categoryFilter)): ?>
                    <a href="<?= base_url('services/index.php') ?>" class="btn btn-outline-secondary d-flex align-items-center justify-content-center px-3 text-xs" title="Reset Filters">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Health Services Card Grid -->
    <div class="row g-3">
        <?php if (empty($services)): ?>
            <div class="col-12">
                <div class="bg-white rounded-xl p-5 border border-slate-200 text-center text-muted">
                    <i class="fa-solid fa-notes-medical fs-1 d-block mb-3 text-slate-300"></i>
                    <h3 class="h6 font-bold text-slate-700">No Health Services Found</h3>
                    <p class="small text-slate-500 mb-3">No active health schedules match your filter criteria.</p>
                    <?php if ($canManage): ?>
                        <button type="button" class="btn btn-sm btn-lgu px-3" data-bs-toggle="modal" data-bs-target="#postServiceModal">
                            <i class="fa-solid fa-plus me-1"></i> Post New Health Service
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($services as $srv): 
                $catMeta = $categories[$srv['category']] ?? ['icon' => 'fa-notes-medical', 'color' => '#15803d', 'bg' => '#ecfdf5'];
                $eventTimestamp = strtotime($srv['event_date']);
                $isUpcoming = $eventTimestamp >= strtotime(date('Y-m-d'));
                $formattedDate = date('l, F j, Y', $eventTimestamp);
                $timeSlot = date('g:i A', strtotime($srv['start_time'])) . ' - ' . date('g:i A', strtotime($srv['end_time']));
            ?>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="card h-100 border border-slate-200 shadow-sm rounded-xl overflow-hidden hover:shadow-md transition">
                        <!-- Card Header Strip -->
                        <div class="p-3 border-bottom d-flex align-items-start justify-content-between gap-2" style="background-color: <?= $catMeta['bg'] ?>;">
                            <div class="d-flex align-items-center gap-2">
                                <div class="w-8 h-8 rounded-lg d-flex align-items-center justify-content-center text-white shadow-sm flex-shrink-0" style="background-color: <?= $catMeta['color'] ?>;">
                                    <i class="fa-solid <?= $catMeta['icon'] ?>"></i>
                                </div>
                                <div>
                                    <span class="badge text-uppercase fw-bold px-2 py-0.5 rounded" style="background-color: #ffffff; color: <?= $catMeta['color'] ?>; font-size: 0.68rem; border: 1px solid <?= $catMeta['color'] ?>30;">
                                        <?= e($srv['category']) ?>
                                    </span>
                                    <div class="text-[11px] text-muted mt-0.5 d-flex align-items-center gap-1">
                                        <i class="fa-solid fa-location-dot text-emerald-700"></i>
                                        <span class="fw-semibold"><?= e($srv['target_purok']) ?></span>
                                    </div>
                                </div>
                            </div>
                            <?php
                            $badgeBgMap = [
                                'rescheduled' => 'bg-purple-600',
                                'cancelled' => 'bg-danger',
                                'completed' => 'bg-secondary',
                                'draft' => 'bg-dark',
                            ];
                            $badgeBg = $badgeBgMap[$srv['status']] ?? ($isUpcoming ? 'bg-success' : 'bg-secondary');

                            $badgeTextMap = [
                                'rescheduled' => 'Rescheduled',
                                'cancelled' => 'Cancelled',
                                'completed' => 'Completed',
                                'draft' => 'Draft',
                            ];
                            $badgeText = $badgeTextMap[$srv['status']] ?? ($isUpcoming ? 'Scheduled' : 'Completed');
                            ?>
                            <div class="d-flex align-items-center gap-1.5">
                                <button type="button" class="btn btn-xs btn-outline-light text-white py-0.5 px-2 text-[10px] fw-bold js-view-service-btn border-white/40 shadow-2xs"
                                    data-bs-toggle="modal"
                                    data-bs-target="#viewServiceModal"
                                    data-id="<?= $srv['id'] ?>"
                                    data-title="<?= e($srv['title']) ?>"
                                    data-category="<?= e($srv['category']) ?>"
                                    data-date="<?= $formattedDate ?>"
                                    data-time="<?= $timeSlot ?>"
                                    data-venue="<?= e($srv['venue']) ?>"
                                    data-audience="<?= e($srv['target_audience']) ?>"
                                    data-requirements="<?= e($srv['requirements'] ?? 'None specified') ?>"
                                    data-slots="<?= e($srv['slots_available'] ?: 'Open Capacity') ?>"
                                    data-description="<?= e($srv['description'] ?? 'No additional guidelines recorded.') ?>"
                                    data-status="<?= $badgeText ?>"
                                    title="View Announcement Details">
                                    <i class="fa-solid fa-eye me-1"></i> Details
                                </button>
                                <span class="badge <?= $badgeBg ?> text-white font-semibold" style="font-size: 0.68rem;">
                                    <?= $badgeText ?>
                                </span>
                            </div>
                        </div>

                        <!-- Card Body -->
                        <div class="card-body p-3 text-xs d-flex flex-column justify-content-between">
                            <div>
                                <h5 class="fw-bold text-dark fs-6 mb-1.5 leading-snug">
                                    <?= e($srv['title']) ?>
                                </h5>

                                <p class="text-muted line-clamp-2 mb-2.5" style="font-size: 0.75rem;">
                                    <?= e($srv['description']) ?>
                                </p>

                                <?php if ($srv['status'] === 'rescheduled' && !empty($srv['reschedule_notes'])): ?>
                                    <div class="alert alert-warning py-1.5 px-2 text-[11px] mb-2 border-warning-subtle d-flex align-items-start gap-1.5">
                                        <i class="fa-solid fa-clock-rotate-left text-purple-700 mt-0.5"></i>
                                        <div>
                                            <strong class="text-purple-900">Reschedule Notice:</strong>
                                            <span class="text-purple-800"><?= e($srv['reschedule_notes']) ?></span>
                                        </div>
                                    </div>
                                <?php elseif ($srv['status'] === 'cancelled' && !empty($srv['cancellation_reason'])): ?>
                                    <div class="alert alert-danger py-1.5 px-2 text-[11px] mb-2 border-danger-subtle d-flex align-items-start gap-1.5">
                                        <i class="fa-solid fa-triangle-exclamation text-rose-700 mt-0.5"></i>
                                        <div>
                                            <strong class="text-rose-900">Cancellation Notice:</strong>
                                            <span class="text-rose-800"><?= e($srv['cancellation_reason']) ?></span>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <!-- Date, Time, Venue -->
                                <div class="bg-light rounded p-2.5 border space-y-1 mb-2.5">
                                    <div class="d-flex align-items-center text-slate-700">
                                        <i class="fa-regular fa-calendar text-emerald-700 w-4 me-1.5 text-center"></i>
                                        <span class="fw-semibold text-dark"><?= $formattedDate ?></span>
                                    </div>
                                    <div class="d-flex align-items-center text-slate-700">
                                        <i class="fa-regular fa-clock text-blue-600 w-4 me-1.5 text-center"></i>
                                        <span><?= $timeSlot ?></span>
                                    </div>
                                    <div class="d-flex align-items-center text-slate-700">
                                        <i class="fa-solid fa-building-circle-check text-amber-600 w-4 me-1.5 text-center"></i>
                                        <span class="text-truncate"><?= e($srv['venue']) ?></span>
                                    </div>
                                </div>

                                <!-- Target & Requirements -->
                                <div class="space-y-1">
                                    <div>
                                        <span class="fw-bold text-dark">Target Group:</span>
                                        <span class="text-muted ms-1"><?= e($srv['target_audience']) ?></span>
                                    </div>
                                    <?php if (!empty($srv['requirements'])): ?>
                                        <div>
                                            <span class="fw-bold text-dark">Requirements:</span>
                                            <span class="text-emerald-800 bg-emerald-50 px-1.5 py-0.5 rounded ms-1 border border-emerald-200 fw-medium" style="font-size: 0.7rem;">
                                                <?= e($srv['requirements']) ?>
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Card Footer -->
                        <div class="card-footer bg-light p-2.5 border-top d-flex align-items-center justify-content-between text-xs">
                            <?php if ($canManage): ?>
                                <div class="d-flex align-items-center gap-1.5">
                                    <a href="<?= base_url('services/edit.php?id=' . $srv['id']) ?>" class="btn btn-sm btn-outline-secondary py-1 px-2">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </a>
                                    <?php if (has_role('admin')): ?>
                                        <form method="POST" action="<?= base_url('services/delete.php') ?>" class="d-inline" onsubmit="return confirm('Delete this scheduled health service announcement?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= $srv['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" title="Delete Announcement">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                                <a href="<?= base_url('services/inquiries.php?service_id=' . $srv['id']) ?>" class="btn btn-sm btn-light border text-dark fw-semibold">
                                    Inquiries
                                </a>
                            <?php elseif (has_role('resident')): ?>
                                <span class="text-muted" style="font-size: 0.7rem;">
                                    <i class="fa-solid fa-circle-check text-emerald-600 me-1"></i> Free LGU Program
                                </span>
                                <button type="button" class="btn btn-sm btn-lgu py-1 px-3 d-flex align-items-center gap-1.5 js-req-btn"
                                    data-bs-toggle="modal"
                                    data-bs-target="#requestVisitModal"
                                    data-service-id="<?= $srv['id'] ?>"
                                    data-service-title="<?= e($srv['title']) ?>">
                                    <i class="fa-solid fa-hand-holding-medical"></i>
                                    <span>Request Visit</span>
                                </button>
                            <?php else: ?>
                                <span class="text-muted" style="font-size: 0.7rem;">
                                    <i class="fa-solid fa-circle-check text-emerald-600 me-1"></i> Free LGU Program
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL 1: POST HEALTH SERVICE (ADMIN/SEC)   -->
<!-- ========================================== -->
<?php if ($canManage): ?>
<div class="modal fade" id="postServiceModal" tabindex="-1" aria-labelledby="postServiceModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <form method="POST" action="<?= base_url('services/create.php') ?>" id="postServiceForm" class="modal-content border-0 shadow-lg rounded-2xl overflow-hidden">
            <?= csrf_field() ?>
            <div class="modal-header bg-emerald-800 text-white p-3 sm:p-4 shrink-0">
                <div class="d-flex align-items-center gap-2">
                    <div class="w-8 h-8 rounded bg-white/20 d-flex align-items-center justify-content-center flex-shrink-0">
                        <i class="fa-solid fa-bullhorn"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold fs-6 mb-0 text-white" id="postServiceModalLabel">Post New Health Service Announcement</h5>
                        <p class="text-white/80 small mb-0" style="font-size: 0.72rem;">Inform Barangay Pasil residents of healthcare services offered</p>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4 text-xs overflow-y-auto" style="max-height: calc(85vh - 130px);">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label fw-bold text-dark">Health Program / Service Title *</label>
                        <input type="text" name="title" required placeholder="e.g. Maternal & Child Care Immunization Caravan" class="form-control">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark">Category *</label>
                        <select name="category" required class="form-select">
                            <option value="Immunization">Immunization & Vaccines</option>
                            <option value="Maternal & Child Care">Maternal & Child Care</option>
                            <option value="Senior Wellness">Senior Citizen Wellness</option>
                            <option value="Nutrition & Feeding">Nutrition & Supplementary Feeding</option>
                            <option value="Disease Prevention">Disease Prevention & Dengue Control</option>
                            <option value="Dental Care">Dental Health Mission</option>
                        </select>
                    </div>

                    <div class="col-md-12">
                        <label class="form-label fw-bold text-dark">Target Sitios / Zones *</label>
                        <select name="target_purok" required class="form-select">
                            <option value="All Zones">All Zones / Entire Barangay</option>
                            <?php foreach ($zones as $z): ?>
                                <option value="<?= e($z) ?>"><?= e($z) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Target Beneficiaries Selectable Switches & Categories Profiled from BHW -->
                    <div class="col-12">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom pb-2 mb-2">
                            <div>
                                <label class="form-label fw-bold text-dark mb-0 d-flex align-items-center gap-1.5">
                                    <i class="fa-solid fa-bullseye text-emerald-700"></i>
                                    <span>Target Beneficiaries (Profiled from BHW Records) *</span>
                                </label>
                                <span class="text-muted d-block" style="font-size: 0.72rem;">
                                    Select target resident sectors eligible for this health service in Barangay Pasil.
                                </span>
                            </div>
                            <div class="d-flex align-items-center gap-1.5">
                                <button type="button" id="modal-btn-select-all-targets" class="btn btn-outline-success btn-sm py-0.5 px-2" style="font-size: 0.7rem;">
                                    <i class="fa-solid fa-check-double me-1"></i>Select All
                                </button>
                                <button type="button" id="modal-btn-clear-targets" class="btn btn-outline-secondary btn-sm py-0.5 px-2" style="font-size: 0.7rem;">
                                    <i class="fa-solid fa-rotate-left me-1"></i>Reset to All
                                </button>
                            </div>
                        </div>

                        <!-- 3-Column Grid for Modal -->
                        <div class="row g-2">
                            <!-- All Residents -->
                            <div class="col-12 col-sm-6 col-md-4">
                                <label class="p-2 border rounded-xl bg-light h-100 d-flex align-items-center justify-content-between cursor-pointer w-100 mb-0 hover:bg-emerald-50 transition" for="modal_target_all">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="w-7 h-7 rounded-lg bg-emerald-100 text-emerald-800 d-flex align-items-center justify-content-center flex-shrink-0">
                                            <i class="fa-solid fa-users text-xs"></i>
                                        </div>
                                        <div>
                                            <span class="fw-bold text-dark d-block" style="font-size: 0.75rem;">All Residents</span>
                                            <span class="text-muted d-block" style="font-size: 0.65rem;">General community</span>
                                        </div>
                                    </div>
                                    <div class="form-check form-switch m-0 ms-1">
                                        <input class="form-check-input cursor-pointer" type="checkbox" name="target_audiences[]" value="All Residents" id="modal_target_all" checked role="switch">
                                    </div>
                                </label>
                            </div>

                            <!-- Pregnant Mothers -->
                            <div class="col-12 col-sm-6 col-md-4">
                                <label class="p-2 border rounded-xl bg-light h-100 d-flex align-items-center justify-content-between cursor-pointer w-100 mb-0 hover:bg-pink-50 transition" for="modal_target_pregnant">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="w-7 h-7 rounded-lg bg-pink-100 text-pink-700 d-flex align-items-center justify-content-center flex-shrink-0">
                                            <i class="fa-solid fa-person-breastfeeding text-xs"></i>
                                        </div>
                                        <div>
                                            <span class="fw-bold text-dark d-block" style="font-size: 0.75rem;">Pregnant Mothers</span>
                                            <span class="text-muted d-block" style="font-size: 0.65rem;">Prenatal checkups</span>
                                        </div>
                                    </div>
                                    <div class="form-check form-switch m-0 ms-1">
                                        <input class="form-check-input modal-target-specific cursor-pointer" type="checkbox" name="target_audiences[]" value="Pregnant Mothers" id="modal_target_pregnant" role="switch">
                                    </div>
                                </label>
                            </div>

                            <!-- Lactating Mothers -->
                            <div class="col-12 col-sm-6 col-md-4">
                                <label class="p-2 border rounded-xl bg-light h-100 d-flex align-items-center justify-content-between cursor-pointer w-100 mb-0 hover:bg-pink-50 transition" for="modal_target_lactating">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="w-7 h-7 rounded-lg bg-pink-50 text-pink-600 border border-pink-200 d-flex align-items-center justify-content-center flex-shrink-0">
                                            <i class="fa-solid fa-baby-carriage text-xs"></i>
                                        </div>
                                        <div>
                                            <span class="fw-bold text-dark d-block" style="font-size: 0.75rem;">Lactating Mothers</span>
                                            <span class="text-muted d-block" style="font-size: 0.65rem;">Postpartum care</span>
                                        </div>
                                    </div>
                                    <div class="form-check form-switch m-0 ms-1">
                                        <input class="form-check-input modal-target-specific cursor-pointer" type="checkbox" name="target_audiences[]" value="Lactating Mothers" id="modal_target_lactating" role="switch">
                                    </div>
                                </label>
                            </div>

                            <!-- Infants (0-11 mos) -->
                            <div class="col-12 col-sm-6 col-md-4">
                                <label class="p-2 border rounded-xl bg-light h-100 d-flex align-items-center justify-content-between cursor-pointer w-100 mb-0 hover:bg-amber-50 transition" for="modal_target_infants">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="w-7 h-7 rounded-lg bg-amber-100 text-amber-800 d-flex align-items-center justify-content-center flex-shrink-0">
                                            <i class="fa-solid fa-baby text-xs"></i>
                                        </div>
                                        <div>
                                            <span class="fw-bold text-dark d-block" style="font-size: 0.75rem;">Infants (0-11 mos)</span>
                                            <span class="text-muted d-block" style="font-size: 0.65rem;">Vaccine & immunization</span>
                                        </div>
                                    </div>
                                    <div class="form-check form-switch m-0 ms-1">
                                        <input class="form-check-input modal-target-specific cursor-pointer" type="checkbox" name="target_audiences[]" value="Infants (0-11 mos)" id="modal_target_infants" role="switch">
                                    </div>
                                </label>
                            </div>

                            <!-- Children Under 5 (12-59 mos) -->
                            <div class="col-12 col-sm-6 col-md-4">
                                <label class="p-2 border rounded-xl bg-light h-100 d-flex align-items-center justify-content-between cursor-pointer w-100 mb-0 hover:bg-amber-50 transition" for="modal_target_children">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="w-7 h-7 rounded-lg bg-amber-50 text-amber-700 border border-amber-200 d-flex align-items-center justify-content-center flex-shrink-0">
                                            <i class="fa-solid fa-child-reaching text-xs"></i>
                                        </div>
                                        <div>
                                            <span class="fw-bold text-dark d-block" style="font-size: 0.75rem;">Children (12-59m)</span>
                                            <span class="text-muted d-block" style="font-size: 0.65rem;">Deworming & vit A</span>
                                        </div>
                                    </div>
                                    <div class="form-check form-switch m-0 ms-1">
                                        <input class="form-check-input modal-target-specific cursor-pointer" type="checkbox" name="target_audiences[]" value="Children Under 5 (12-59 mos)" id="modal_target_children" role="switch">
                                    </div>
                                </label>
                            </div>

                            <!-- Senior Citizens (60+) -->
                            <div class="col-12 col-sm-6 col-md-4">
                                <label class="p-2 border rounded-xl bg-light h-100 d-flex align-items-center justify-content-between cursor-pointer w-100 mb-0 hover:bg-indigo-50 transition" for="modal_target_seniors">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="w-7 h-7 rounded-lg bg-indigo-100 text-indigo-700 d-flex align-items-center justify-content-center flex-shrink-0">
                                            <i class="fa-solid fa-person-cane text-xs"></i>
                                        </div>
                                        <div>
                                            <span class="fw-bold text-dark d-block" style="font-size: 0.75rem;">Senior Citizens</span>
                                            <span class="text-muted d-block" style="font-size: 0.65rem;">60+ OSCA wellness</span>
                                        </div>
                                    </div>
                                    <div class="form-check form-switch m-0 ms-1">
                                        <input class="form-check-input modal-target-specific cursor-pointer" type="checkbox" name="target_audiences[]" value="Senior Citizens" id="modal_target_seniors" role="switch">
                                    </div>
                                </label>
                            </div>

                            <!-- Persons with Disability (PWD) -->
                            <div class="col-12 col-sm-6 col-md-4">
                                <label class="p-2 border rounded-xl bg-light h-100 d-flex align-items-center justify-content-between cursor-pointer w-100 mb-0 hover:bg-purple-50 transition" for="modal_target_pwd">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="w-7 h-7 rounded-lg bg-purple-100 text-purple-800 d-flex align-items-center justify-content-center flex-shrink-0">
                                            <i class="fa-solid fa-wheelchair text-xs"></i>
                                        </div>
                                        <div>
                                            <span class="fw-bold text-dark d-block" style="font-size: 0.75rem;">PWD</span>
                                            <span class="text-muted d-block" style="font-size: 0.65rem;">Persons with disability</span>
                                        </div>
                                    </div>
                                    <div class="form-check form-switch m-0 ms-1">
                                        <input class="form-check-input modal-target-specific cursor-pointer" type="checkbox" name="target_audiences[]" value="Persons with Disability (PWD)" id="modal_target_pwd" role="switch">
                                    </div>
                                </label>
                            </div>

                            <!-- Solo Parents -->
                            <div class="col-12 col-sm-6 col-md-4">
                                <label class="p-2 border rounded-xl bg-light h-100 d-flex align-items-center justify-content-between cursor-pointer w-100 mb-0 hover:bg-sky-50 transition" for="modal_target_solo_parent">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="w-7 h-7 rounded-lg bg-sky-100 text-sky-800 d-flex align-items-center justify-content-center flex-shrink-0">
                                            <i class="fa-solid fa-people-roof text-xs"></i>
                                        </div>
                                        <div>
                                            <span class="fw-bold text-dark d-block" style="font-size: 0.75rem;">Solo Parents</span>
                                            <span class="text-muted d-block" style="font-size: 0.65rem;">RA 11861 welfare</span>
                                        </div>
                                    </div>
                                    <div class="form-check form-switch m-0 ms-1">
                                        <input class="form-check-input modal-target-specific cursor-pointer" type="checkbox" name="target_audiences[]" value="Solo Parents" id="modal_target_solo_parent" role="switch">
                                    </div>
                                </label>
                            </div>

                            <!-- Hypertensive & Diabetic -->
                            <div class="col-12 col-sm-6 col-md-4">
                                <label class="p-2 border rounded-xl bg-light h-100 d-flex align-items-center justify-content-between cursor-pointer w-100 mb-0 hover:bg-rose-50 transition" for="modal_target_ncd">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="w-7 h-7 rounded-lg bg-rose-100 text-rose-700 d-flex align-items-center justify-content-center flex-shrink-0">
                                            <i class="fa-solid fa-heart-pulse text-xs"></i>
                                        </div>
                                        <div>
                                            <span class="fw-bold text-dark d-block" style="font-size: 0.75rem;">Hypertensive / Diab.</span>
                                            <span class="text-muted d-block" style="font-size: 0.65rem;">BP & blood glucose care</span>
                                        </div>
                                    </div>
                                    <div class="form-check form-switch m-0 ms-1">
                                        <input class="form-check-input modal-target-specific cursor-pointer" type="checkbox" name="target_audiences[]" value="Hypertensive & Diabetic Patients" id="modal_target_ncd" role="switch">
                                    </div>
                                </label>
                            </div>

                            <!-- Malnourished Children -->
                            <div class="col-12 col-sm-6 col-md-4">
                                <label class="p-2 border rounded-xl bg-light h-100 d-flex align-items-center justify-content-between cursor-pointer w-100 mb-0 hover:bg-amber-50 transition" for="modal_target_malnourished">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="w-7 h-7 rounded-lg bg-amber-100 text-amber-900 d-flex align-items-center justify-content-center flex-shrink-0">
                                            <i class="fa-solid fa-bowl-food text-xs"></i>
                                        </div>
                                        <div>
                                            <span class="fw-bold text-dark d-block" style="font-size: 0.75rem;">Malnourished Kids</span>
                                            <span class="text-muted d-block" style="font-size: 0.65rem;">OPT+ feeding</span>
                                        </div>
                                    </div>
                                    <div class="form-check form-switch m-0 ms-1">
                                        <input class="form-check-input modal-target-specific cursor-pointer" type="checkbox" name="target_audiences[]" value="Malnourished / Underweight Children" id="modal_target_malnourished" role="switch">
                                    </div>
                                </label>
                            </div>

                            <!-- Bedridden / Homebound -->
                            <div class="col-12 col-sm-6 col-md-4">
                                <label class="p-2 border rounded-xl bg-light h-100 d-flex align-items-center justify-content-between cursor-pointer w-100 mb-0 hover:bg-blue-50 transition" for="modal_target_bedridden">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="w-7 h-7 rounded-lg bg-blue-100 text-blue-800 d-flex align-items-center justify-content-center flex-shrink-0">
                                            <i class="fa-solid fa-bed-pulse text-xs"></i>
                                        </div>
                                        <div>
                                            <span class="fw-bold text-dark d-block" style="font-size: 0.75rem;">Bedridden</span>
                                            <span class="text-muted d-block" style="font-size: 0.65rem;">Home visit checkup</span>
                                        </div>
                                    </div>
                                    <div class="form-check form-switch m-0 ms-1">
                                        <input class="form-check-input modal-target-specific cursor-pointer" type="checkbox" name="target_audiences[]" value="Bedridden / Homebound Residents" id="modal_target_bedridden" role="switch">
                                    </div>
                                </label>
                            </div>

                            <!-- 4Ps Beneficiaries -->
                            <div class="col-12 col-sm-6 col-md-4">
                                <label class="p-2 border rounded-xl bg-light h-100 d-flex align-items-center justify-content-between cursor-pointer w-100 mb-0 hover:bg-emerald-50 transition" for="modal_target_4ps">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="w-7 h-7 rounded-lg bg-emerald-100 text-emerald-800 d-flex align-items-center justify-content-center flex-shrink-0">
                                            <i class="fa-solid fa-hand-holding-medical text-xs"></i>
                                        </div>
                                        <div>
                                            <span class="fw-bold text-dark d-block" style="font-size: 0.75rem;">4Ps Families</span>
                                            <span class="text-muted d-block" style="font-size: 0.65rem;">Pantawid compliance</span>
                                        </div>
                                    </div>
                                    <div class="form-check form-switch m-0 ms-1">
                                        <input class="form-check-input modal-target-specific cursor-pointer" type="checkbox" name="target_audiences[]" value="4Ps Beneficiaries" id="modal_target_4ps" role="switch">
                                    </div>
                                </label>
                            </div>

                            <!-- Optional Custom Note -->
                            <div class="col-12">
                                <div class="p-2 border rounded-xl bg-light d-flex align-items-center gap-2">
                                    <div class="w-7 h-7 rounded-lg bg-secondary text-white d-flex align-items-center justify-content-center flex-shrink-0">
                                        <i class="fa-solid fa-pen text-xs"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <input type="text" name="target_custom_note" class="form-control form-control-sm text-xs py-1 px-2" placeholder="Other specific target (optional, e.g. Barangay Tanods, Daycare pupils, First-time mothers)">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Email Notification Switch -->
                    <div class="col-12">
                        <div class="p-2.5 bg-emerald-50 rounded-xl border border-emerald-200 d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-2">
                                <i class="fa-solid fa-envelope-circle-check text-emerald-700 fs-5"></i>
                                <div>
                                    <label class="form-check-label fw-bold text-dark mb-0 cursor-pointer" for="modal_send_email_notif">
                                        Dispatch Brevo Email & In-App Alerts
                                    </label>
                                    <span class="text-muted d-block" style="font-size: 0.7rem;">
                                        Instantly notify matching residents in Pasil via Brevo email relay and resident portal notifications.
                                    </span>
                                </div>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input cursor-pointer" type="checkbox" name="send_email_notif" value="1" id="modal_send_email_notif" checked role="switch">
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark">Event Date *</label>
                        <input type="date" name="event_date" value="<?= date('Y-m-d') ?>" required class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark">Start Time *</label>
                        <input type="time" name="start_time" value="08:00" required class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark">End Time *</label>
                        <input type="time" name="end_time" value="12:00" required class="form-control">
                    </div>

                    <div class="col-md-8">
                        <label class="form-label fw-bold text-dark">Venue / Exact Location *</label>
                        <input type="text" name="venue" required placeholder="e.g. Barangay Pasil Health Station & Multi-purpose Hall" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark">Available Slots / Capacity</label>
                        <input type="number" name="slots_available" value="50" class="form-control">
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-bold text-dark">Requirements to Bring (What Residents Must Prepare)</label>
                        <input type="text" name="requirements" placeholder="e.g. Baby Immunization Card (Yellow Book), Senior Citizen ID, PhilHealth MDR" class="form-control">
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-bold text-dark">Service Description / Health Guidelines</label>
                        <textarea name="description" rows="3" placeholder="Provide complete instructions, medical advice, and services included in this offering..." class="form-control"></textarea>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-light p-3 border-top d-flex justify-content-end gap-2 shrink-0">
                <button type="button" class="btn btn-light px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" id="btnPublishService" class="btn btn-lgu px-4">
                    <i class="fa-solid fa-bullhorn me-1"></i> <span id="btnPublishServiceText">Publish Announcement</span>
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
<?php endif; ?>

<!-- ========================================== -->
<!-- MODAL 2: RESIDENT VISIT/ASSISTANCE REQUEST -->
<!-- ========================================== -->
<div class="modal fade" id="requestVisitModal" tabindex="-1" aria-labelledby="requestVisitModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <form method="POST" action="<?= base_url('services/request.php') ?>" class="modal-content border-0 shadow-lg rounded-2xl overflow-hidden">
            <?= csrf_field() ?>
            <div class="modal-header bg-teal-800 text-white p-3 sm:p-4 shrink-0">
                <div class="d-flex align-items-center gap-2">
                    <div class="w-8 h-8 rounded bg-white/20 d-flex align-items-center justify-content-center flex-shrink-0">
                        <i class="fa-solid fa-hand-holding-medical"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold fs-6 mb-0 text-white" id="requestVisitModalLabel">Request Home Visit or Health Assistance</h5>
                        <p class="text-white/80 small mb-0" style="font-size: 0.72rem;">Submit a direct request to your assigned Barangay Health Worker</p>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4 text-xs overflow-y-auto" style="max-height: calc(85vh - 130px);">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Selected Health Service Program</label>
                        <select name="service_id" id="req_service_select" class="form-select">
                            <option value="">-- General Health Visit / Checkup --</option>
                            <?php foreach ($services as $s): ?>
                                <option value="<?= $s['id'] ?>"><?= e($s['title']) ?> (<?= e($s['category']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Resident / Patient Full Name *</label>
                        <input type="text" name="resident_name" required value="<?= e($currentUser['name'] ?? '') ?>" class="form-control">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Sitio / Sector of Residence *</label>
                        <select name="purok" required class="form-select">
                            <?php foreach ($zones as $z): ?>
                                <option value="<?= e($z) ?>" <?= ($currentUser['purok'] ?? '') === $z ? 'selected' : '' ?>><?= e($z) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="text-muted" style="font-size: 0.7rem;">Your request will be routed to the BHW assigned to this Sitio</span>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Contact Phone Number *</label>
                        <input type="text" name="contact_phone" required value="<?= e($currentUser['phone_number'] ?? '') ?>" placeholder="09xxxxxxxxx" class="form-control">
                    </div>

                    <div class="col-md-8">
                        <label class="form-label fw-bold text-dark">Address Details / House Landmark *</label>
                        <input type="text" name="address" required placeholder="e.g. House near Sitio Chapel, Crossing Sitio Turil" class="form-control">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark">Preferred Visit Date</label>
                        <input type="date" name="preferred_date" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" class="form-control">
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-bold text-dark">Reason for Request / Health Concern Details *</label>
                        <textarea name="remarks" rows="3" required placeholder="Please describe what assistance you need (e.g. Senior maintenance BP check, Infant immunization inquiry, prenatal vitamins request...)" class="form-control"></textarea>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-light p-3 border-top d-flex justify-content-end gap-2 shrink-0">
                <button type="button" class="btn btn-light px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-lgu px-4">
                    <i class="fa-solid fa-paper-plane me-1"></i> Submit Request
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL 3: VIEW SERVICE ANNOUNCEMENT DETAILS -->
<!-- ========================================== -->
<div class="modal fade" id="viewServiceModal" tabindex="-1" aria-labelledby="viewServiceModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content border-0 shadow-xl rounded-2xl overflow-hidden">
            <div class="modal-header bg-slate-900 text-white p-4">
                <div class="d-flex align-items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-teal-600 text-white d-flex align-items-center justify-content-center">
                        <i class="fa-solid fa-bullhorn"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold fs-6 mb-0" id="vsrv_title">Health Service Announcement</h5>
                        <span class="badge bg-teal-600 text-[10px]" id="vsrv_category">Category</span>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4 text-xs space-y-3">
                <div class="bg-light p-3 rounded-xl border space-y-1.5">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted"><i class="fa-regular fa-calendar text-emerald-700 me-1"></i> Date:</span>
                        <strong class="text-dark" id="vsrv_date">—</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted"><i class="fa-regular fa-clock text-blue-600 me-1"></i> Schedule:</span>
                        <span class="text-dark font-medium" id="vsrv_time">—</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted"><i class="fa-solid fa-building-circle-check text-amber-600 me-1"></i> Venue / Station:</span>
                        <strong class="text-dark text-end" id="vsrv_venue">—</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted"><i class="fa-solid fa-users text-indigo-600 me-1"></i> Intended Beneficiaries:</span>
                        <span class="text-dark font-semibold" id="vsrv_audience">—</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted"><i class="fa-solid fa-ticket text-teal-600 me-1"></i> Capacity / Slots:</span>
                        <span class="badge bg-secondary font-monospace" id="vsrv_slots">—</span>
                    </div>
                </div>

                <div class="p-3 bg-emerald-50 rounded-xl border border-emerald-200">
                    <span class="fw-bold text-emerald-950 text-[11px] d-block mb-1">
                        <i class="fa-solid fa-clipboard-list text-emerald-700 me-1"></i> What Residents Must Bring & Prepare:
                    </span>
                    <p class="mb-0 text-emerald-900 leading-relaxed font-medium" id="vsrv_requirements">—</p>
                </div>

                <div class="p-3 bg-slate-50 rounded-xl border">
                    <span class="fw-bold text-slate-800 text-[11px] d-block mb-1">
                        <i class="fa-solid fa-circle-info text-teal-700 me-1"></i> Guidelines & Service Description:
                    </span>
                    <p class="mb-0 text-slate-700 leading-relaxed" id="vsrv_description">—</p>
                </div>
            </div>

            <div class="modal-footer bg-light p-3 d-flex justify-content-between">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
                <?php if (has_role('resident')): ?>
                    <button type="button" class="btn btn-sm btn-lgu js-modal-req-trigger" data-bs-toggle="modal" data-bs-target="#requestVisitModal">
                        <i class="fa-solid fa-hand-holding-medical me-1"></i> Request This Service
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const viewButtons = document.querySelectorAll('.js-view-service-btn');
    viewButtons.forEach(btn => {
        btn.onclick = function () {
            document.getElementById('vsrv_title').textContent = this.getAttribute('data-title');
            document.getElementById('vsrv_category').textContent = this.getAttribute('data-category');
            document.getElementById('vsrv_date').textContent = this.getAttribute('data-date');
            document.getElementById('vsrv_time').textContent = this.getAttribute('data-time');
            document.getElementById('vsrv_venue').textContent = this.getAttribute('data-venue');
            document.getElementById('vsrv_audience').textContent = this.getAttribute('data-audience');
            document.getElementById('vsrv_slots').textContent = this.getAttribute('data-slots');
            document.getElementById('vsrv_requirements').textContent = this.getAttribute('data-requirements');
            document.getElementById('vsrv_description').textContent = this.getAttribute('data-description');

            const srvId = this.getAttribute('data-id');
            const reqTrigger = document.querySelector('.js-modal-req-trigger');
            if (reqTrigger && srvId) {
                reqTrigger.onclick = function () {
                    const sel = document.getElementById('req_service_select');
                    if (sel) sel.value = srvId;
                };
            }
        };
    });
    const reqButtons = document.querySelectorAll('.js-req-btn');
    reqButtons.forEach(btn => {
        btn.addEventListener('click', function () {
            const serviceId = this.getAttribute('data-service-id');
            const select = document.getElementById('req_service_select');
            if (select && serviceId) {
                select.value = serviceId;
            }
        });
    });

    // Modal Target Beneficiary Switches Coordinator
    const modalAllSwitch = document.getElementById('modal_target_all');
    const modalSpecificSwitches = document.querySelectorAll('.modal-target-specific');
    const modalBtnSelectAll = document.getElementById('modal-btn-select-all-targets');
    const modalBtnClear = document.getElementById('modal-btn-clear-targets');

    if (modalAllSwitch && modalSpecificSwitches.length > 0) {
        modalAllSwitch.addEventListener('change', function() {
            if (this.checked) {
                modalSpecificSwitches.forEach(s => s.checked = false);
            }
        });

        modalSpecificSwitches.forEach(sw => {
            sw.addEventListener('change', function() {
                const anyChecked = Array.from(modalSpecificSwitches).some(s => s.checked);
                if (anyChecked) {
                    modalAllSwitch.checked = false;
                } else {
                    modalAllSwitch.checked = true;
                }
            });
        });

        if (modalBtnSelectAll) {
            modalBtnSelectAll.addEventListener('click', function(e) {
                e.preventDefault();
                modalSpecificSwitches.forEach(s => s.checked = true);
                modalAllSwitch.checked = false;
            });
        }

        if (modalBtnClear) {
            modalBtnClear.addEventListener('click', function(e) {
                e.preventDefault();
                modalSpecificSwitches.forEach(s => s.checked = false);
                modalAllSwitch.checked = true;
            });
        }
    }

    // Post Health Service Submission with Waiting Progress Overlay
    const postServiceForm = document.getElementById('postServiceForm');
    if (postServiceForm) {
        postServiceForm.addEventListener('submit', function(e) {
            if (!this.checkValidity()) {
                return; // Let native HTML5 validation highlight missing fields
            }

            const submitBtn = document.getElementById('btnPublishService');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status"></span> Publishing & Dispatching...';
            }

            // Hide the input form modal
            const postModalEl = document.getElementById('postServiceModal');
            if (postModalEl && typeof bootstrap !== 'undefined') {
                const postModalInstance = bootstrap.Modal.getInstance(postModalEl);
                if (postModalInstance) {
                    postModalInstance.hide();
                }
            }

            // Show waiting modal with static backdrop
            const waitModalEl = document.getElementById('postingWaitModal');
            if (waitModalEl && typeof bootstrap !== 'undefined') {
                const waitModal = new bootstrap.Modal(waitModalEl, {
                    backdrop: 'static',
                    keyboard: false
                });
                waitModal.show();

                // Live timer & progress bar stepper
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
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
