<?php
if (!defined('PAGE_TITLE')) {
    define('PAGE_TITLE', 'Dashboard Overview');
}
if (!defined('ACTIVE_NAV')) {
    define('ACTIVE_NAV', 'dashboard');
}

$pdo = get_db_connection();
$setting = get_barangay_settings();
$zones = get_zones();

// Fetch summary metrics
$totalHouseholds = (int)$pdo->query("SELECT COUNT(*) FROM households")->fetchColumn();
$totalResidents = (int)$pdo->query("SELECT COUNT(*) FROM residents")->fetchColumn();
$totalBhws = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'bhw' AND is_active = 1")->fetchColumn();

// Vulnerability metrics
$pregnantCount = (int)$pdo->query("SELECT COUNT(*) FROM residents WHERE is_pregnant = 1")->fetchColumn();
$infantCount = (int)$pdo->query("SELECT COUNT(*) FROM residents WHERE is_infant = 1")->fetchColumn();
$seniorCount = (int)$pdo->query("SELECT COUNT(*) FROM residents WHERE is_senior = 1")->fetchColumn();
$pwdCount = (int)$pdo->query("SELECT COUNT(*) FROM residents WHERE is_pwd = 1")->fetchColumn();
$chronicCount = (int)$pdo->query("SELECT COUNT(*) FROM residents WHERE has_hypertension = 1 OR has_diabetes = 1")->fetchColumn();

// Visit metrics
$pendingVisits = (int)$pdo->query("SELECT COUNT(*) FROM visit_schedules WHERE status = 'scheduled'")->fetchColumn();
$completedVisits = (int)$pdo->query("SELECT COUNT(*) FROM visit_schedules WHERE status = 'completed'")->fetchColumn();
$pendingFollowups = (int)$pdo->query("SELECT COUNT(*) FROM visit_logs WHERE follow_up_needed = 1")->fetchColumn();

// Recent upcoming health services
$upcomingServices = $pdo->query("
    SELECT * FROM health_services 
    WHERE event_date >= CURDATE() AND status != 'cancelled' 
    ORDER BY event_date ASC 
    LIMIT 3
")->fetchAll(PDO::FETCH_ASSOC);

// Recent visit schedules
$stmtSchedules = $pdo->query("
    SELECT vs.*, r.first_name, r.last_name, u.name AS bhw_name, h.purok AS zone_name
    FROM visit_schedules vs
    JOIN residents r ON vs.resident_id = r.id
    JOIN users u ON vs.bhw_user_id = u.id
    LEFT JOIN households h ON r.household_id = h.id
    ORDER BY vs.scheduled_date ASC
    LIMIT 4
");
$recentSchedules = $stmtSchedules->fetchAll(PDO::FETCH_ASSOC);

// Recent completed visit logs
$stmtLogs = $pdo->query("
    SELECT vl.*, r.first_name, r.last_name, u.name AS bhw_name, h.household_number, h.purok AS zone_name
    FROM visit_logs vl
    JOIN residents r ON vl.resident_id = r.id
    JOIN users u ON vl.bhw_user_id = u.id
    LEFT JOIN households h ON r.household_id = h.id
    ORDER BY vl.captured_at DESC
    LIMIT 4
");
$recentVisits = $stmtLogs->fetchAll(PDO::FETCH_ASSOC);

// Lists for quick action modals
$residentsList = $pdo->query("
    SELECT r.id, r.first_name, r.last_name, h.household_number, h.purok 
    FROM residents r 
    JOIN households h ON r.household_id = h.id 
    ORDER BY r.last_name ASC 
    LIMIT 200
")->fetchAll(PDO::FETCH_ASSOC);

$bhwsList = $pdo->query("
    SELECT u.id, u.name, COALESCE(a.purok, 'Unassigned') AS purok 
    FROM users u 
    LEFT JOIN bhw_assignments a ON u.id = a.user_id AND a.status = 'active' 
    WHERE u.role = 'bhw' AND u.is_active = 1 
    ORDER BY u.name ASC
")->fetchAll(PDO::FETCH_ASSOC);

$currentUser = current_user();
$isResident = has_role('resident');

// If resident, fetch assigned BHW
$residentBhw = null;
if ($isResident) {
    $resPurok = $currentUser['purok'] ?? 'Zone 1 - Sitio Turil';
    $stmtBhw = $pdo->prepare("
        SELECT u.id, u.name, u.phone_number, a.purok
        FROM bhw_assignments a
        JOIN users u ON a.user_id = u.id
        WHERE a.purok = ? AND a.status = 'active'
        LIMIT 1
    ");
    $stmtBhw->execute([$resPurok]);
    $residentBhw = $stmtBhw->fetch(PDO::FETCH_ASSOC);
}

include __DIR__ . '/header.php';
?>

<div class="space-y-6 w-full" x-data="{
    scheduleModalOpen: false,
    logModalOpen: false,
    householdModalOpen: false
}">
    <!-- 1. Executive Streamlined Header -->
    <div class="bg-white rounded-xl border border-slate-200/90 p-5 sm:p-6 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs sm:text-sm font-semibold text-emerald-800 uppercase tracking-wide mb-1 font-sans">
                <i class="fa-solid fa-shield-heart text-emerald-600 text-sm"></i>
                <span>Barangay <?= e($setting['barangay_name']) ?> Health Station</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mb-0 tracking-tight font-sans">
                <?= $isResident ? 'Resident Health Portal' : 'Clinical Operations Console' ?>
            </h1>
            <p class="text-sm text-slate-500 mb-0 mt-1.5">
                <?= $isResident 
                    ? 'Logged in as <strong class="text-slate-800">' . e($currentUser['name']) . '</strong> &bull; ' . e($currentUser['purok'] ?: 'Resident') 
                    : 'Community healthcare surveillance &bull; Coverage: 7 Purok Sectors &bull; New Lucena, Iloilo' ?>
            </p>
        </div>

        <div class="flex items-center flex-wrap gap-2.5">
            <?php if ($isResident): ?>
                <a href="<?= base_url('services/request.php') ?>" class="btn btn-sm btn-success text-sm px-4 py-2.5 rounded-xl font-semibold shadow-xs d-inline-flex align-items-center gap-2 text-decoration-none">
                    <i class="fa-solid fa-hand-holding-medical"></i>
                    <span>Request Home Visit</span>
                </a>
            <?php else: ?>
                <button type="button" @click="scheduleModalOpen = true" class="btn btn-sm btn-light border border-slate-200 text-sm px-3.5 py-2.5 rounded-xl font-semibold text-slate-700 hover:text-emerald-800 hover:bg-slate-50 shadow-2xs d-inline-flex align-items-center gap-2">
                    <i class="fa-regular fa-calendar-plus text-emerald-700"></i>
                    <span>Schedule Visit</span>
                </button>
                <button type="button" @click="logModalOpen = true; captureDashGPS();" class="btn btn-sm btn-light border border-slate-200 text-sm px-3.5 py-2.5 rounded-xl font-semibold text-slate-700 hover:text-blue-800 hover:bg-slate-50 shadow-2xs d-inline-flex align-items-center gap-2">
                    <i class="fa-solid fa-location-crosshairs text-blue-700"></i>
                    <span>Log Check-In</span>
                </button>
                <button type="button" @click="householdModalOpen = true" class="btn btn-sm text-sm px-4 py-2.5 rounded-xl font-semibold text-white bg-emerald-800 hover:bg-emerald-900 border-0 shadow-xs d-inline-flex align-items-center gap-2">
                    <i class="fa-solid fa-plus text-xs"></i>
                    <span>New Household</span>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Announcement Callout if any -->
    <?php if (!empty($setting['system_announcement'])): ?>
        <div class="p-4 rounded-xl bg-amber-50/90 border border-amber-200/80 text-amber-950 text-sm flex items-center space-x-3.5 shadow-2xs">
            <i class="fa-solid fa-bullhorn text-amber-700 text-lg flex-shrink-0"></i>
            <div>
                <span class="font-bold">Barangay Notice:</span>
                <span class="ml-1 text-slate-800"><?= e($setting['system_announcement']) ?></span>
            </div>
        </div>
    <?php endif; ?>

    <!-- Resident Assigned BHW Banner (Only for residents) -->
    <?php if ($isResident && $residentBhw): ?>
        <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3.5">
            <div class="flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-800 flex items-center justify-center font-bold text-lg border border-emerald-200 flex-shrink-0">
                    <i class="fa-solid fa-user-nurse"></i>
                </div>
                <div>
                    <span class="text-xs font-bold uppercase tracking-wide text-emerald-800">Your Assigned Barangay Health Worker</span>
                    <h3 class="font-bold text-base text-slate-900 mb-0.5"><?= e($residentBhw['name']) ?></h3>
                    <p class="text-sm text-slate-500 mb-0">Assigned Purok: <strong class="text-slate-700"><?= e($residentBhw['purok']) ?></strong> &bull; Contact: <strong class="text-slate-700"><?= e($residentBhw['phone_number'] ?: '(033) 540-1234') ?></strong></p>
                </div>
            </div>
            <a href="<?= base_url('services/request.php') ?>" class="btn btn-sm btn-outline-success text-sm px-3.5 py-2 rounded-xl font-semibold text-decoration-none">
                Request Home Visit &rarr;
            </a>
        </div>
    <?php endif; ?>

    <!-- 2. Core Operational KPIs (4 Clean Cards) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
        <!-- Residents -->
        <a href="<?= base_url('residents/index.php') ?>" class="bg-white rounded-xl border border-slate-200/90 p-4 sm:p-5 shadow-xs hover:border-slate-300 transition text-decoration-none group">
            <div class="flex items-center justify-between mb-2.5">
                <span class="text-xs sm:text-sm font-semibold text-slate-600 uppercase tracking-wide">Residents</span>
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-users"></i>
                </div>
            </div>
            <div class="text-3xl font-extrabold text-slate-900 group-hover:text-blue-700 transition">
                <?= number_format($totalResidents) ?>
            </div>
            <div class="text-xs text-slate-400 mt-1.5 flex items-center justify-between">
                <span>Master Registry</span>
                <span class="text-slate-600 font-semibold">View &rarr;</span>
            </div>
        </a>

        <!-- Households -->
        <a href="<?= base_url('households/index.php') ?>" class="bg-white rounded-xl border border-slate-200/90 p-4 sm:p-5 shadow-xs hover:border-slate-300 transition text-decoration-none group">
            <div class="flex items-center justify-between mb-2.5">
                <span class="text-xs sm:text-sm font-semibold text-slate-600 uppercase tracking-wide">Households</span>
                <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-house-chimney"></i>
                </div>
            </div>
            <div class="text-3xl font-extrabold text-slate-900 group-hover:text-emerald-700 transition">
                <?= number_format($totalHouseholds) ?>
            </div>
            <div class="text-xs text-slate-400 mt-1.5 flex items-center justify-between">
                <span>7 Purok Sectors</span>
                <span class="text-slate-600 font-semibold">View &rarr;</span>
            </div>
        </a>

        <!-- Pending Visits -->
        <a href="<?= base_url('visits/index.php') ?>" class="bg-white rounded-xl border border-slate-200/90 p-4 sm:p-5 shadow-xs hover:border-slate-300 transition text-decoration-none group">
            <div class="flex items-center justify-between mb-2.5">
                <span class="text-xs sm:text-sm font-semibold text-slate-600 uppercase tracking-wide">Pending Visits</span>
                <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-calendar-check"></i>
                </div>
            </div>
            <div class="text-3xl font-extrabold text-amber-700">
                <?= number_format($pendingVisits) ?>
            </div>
            <div class="text-xs text-slate-400 mt-1.5 flex items-center justify-between">
                <span><?= number_format($completedVisits) ?> Completed</span>
                <span class="text-slate-600 font-semibold">Schedule &rarr;</span>
            </div>
        </a>

        <!-- Active BHW Personnel -->
        <a href="<?= base_url('bhw/index.php') ?>" class="bg-white rounded-xl border border-slate-200/90 p-4 sm:p-5 shadow-xs hover:border-slate-300 transition text-decoration-none group">
            <div class="flex items-center justify-between mb-2.5">
                <span class="text-xs sm:text-sm font-semibold text-slate-600 uppercase tracking-wide">Active BHWs</span>
                <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-700 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-user-nurse"></i>
                </div>
            </div>
            <div class="text-3xl font-extrabold text-slate-900 group-hover:text-indigo-700 transition">
                <?= number_format($totalBhws) ?>
            </div>
            <div class="text-xs text-slate-400 mt-1.5 flex items-center justify-between">
                <span>Field Corps</span>
                <span class="text-slate-600 font-semibold">Directory &rarr;</span>
            </div>
        </a>
    </div>

    <!-- 3. High-Priority Care Groups (Minimalist Surveillance Strip) -->
    <div class="bg-white rounded-xl border border-slate-200/90 p-4 sm:p-5 shadow-xs">
        <div class="flex items-center justify-between pb-3.5 mb-3.5 border-b border-slate-100">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-heart-pulse text-rose-500 text-base"></i>
                <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider mb-0 font-sans">High-Priority Care Groups</h3>
            </div>
            <a href="<?= base_url('residents/index.php') ?>" class="text-xs sm:text-sm font-semibold text-emerald-700 hover:text-emerald-900 text-decoration-none">
                Master Directory &rarr;
            </a>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5">
            <!-- Maternal Care -->
            <a href="<?= base_url('residents/index.php?vulnerability=pregnant') ?>" class="p-3.5 rounded-xl border border-slate-100 bg-slate-50/50 hover:bg-slate-100/70 hover:border-slate-200 transition text-decoration-none text-slate-800">
                <div class="flex items-center justify-between text-xs sm:text-sm text-rose-700 font-semibold mb-1">
                    <span>Maternal Care</span>
                    <i class="fa-solid fa-person-breastfeeding text-sm"></i>
                </div>
                <div class="text-2xl font-extrabold text-slate-900 font-mono"><?= $pregnantCount ?></div>
                <div class="text-xs text-slate-500 mt-1">Prenatal monitoring</div>
            </a>

            <!-- Infants -->
            <a href="<?= base_url('residents/index.php?vulnerability=infant') ?>" class="p-3.5 rounded-xl border border-slate-100 bg-slate-50/50 hover:bg-slate-100/70 hover:border-slate-200 transition text-decoration-none text-slate-800">
                <div class="flex items-center justify-between text-xs sm:text-sm text-emerald-700 font-semibold mb-1">
                    <span>Infants (0-12m)</span>
                    <i class="fa-solid fa-baby text-sm"></i>
                </div>
                <div class="text-2xl font-extrabold text-slate-900 font-mono"><?= $infantCount ?></div>
                <div class="text-xs text-slate-500 mt-1">Immunization tracking</div>
            </a>

            <!-- Seniors -->
            <a href="<?= base_url('residents/index.php?vulnerability=senior') ?>" class="p-3.5 rounded-xl border border-slate-100 bg-slate-50/50 hover:bg-slate-100/70 hover:border-slate-200 transition text-decoration-none text-slate-800">
                <div class="flex items-center justify-between text-xs sm:text-sm text-amber-700 font-semibold mb-1">
                    <span>Seniors (60+)</span>
                    <i class="fa-solid fa-person-cane text-sm"></i>
                </div>
                <div class="text-2xl font-extrabold text-slate-900 font-mono"><?= $seniorCount ?></div>
                <div class="text-xs text-slate-500 mt-1">Wellness check-ups</div>
            </a>

            <!-- PWD -->
            <a href="<?= base_url('residents/index.php?vulnerability=pwd') ?>" class="p-3.5 rounded-xl border border-slate-100 bg-slate-50/50 hover:bg-slate-100/70 hover:border-slate-200 transition text-decoration-none text-slate-800">
                <div class="flex items-center justify-between text-xs sm:text-sm text-indigo-700 font-semibold mb-1">
                    <span>PWD Patients</span>
                    <i class="fa-solid fa-wheelchair text-sm"></i>
                </div>
                <div class="text-2xl font-extrabold text-slate-900 font-mono"><?= $pwdCount ?></div>
                <div class="text-xs text-slate-500 mt-1">Assistance & care</div>
            </a>

            <!-- Chronic / Hypertension -->
            <a href="<?= base_url('residents/index.php?vulnerability=chronic') ?>" class="p-3.5 rounded-xl border border-slate-100 bg-slate-50/50 hover:bg-slate-100/70 hover:border-slate-200 transition text-decoration-none text-slate-800 col-span-2 sm:col-span-1">
                <div class="flex items-center justify-between text-xs sm:text-sm text-red-700 font-semibold mb-1">
                    <span>Hypertension / NCD</span>
                    <i class="fa-solid fa-stethoscope text-sm"></i>
                </div>
                <div class="text-2xl font-extrabold text-slate-900 font-mono"><?= $chronicCount ?></div>
                <div class="text-xs text-slate-500 mt-1">BP & maintenance</div>
            </a>
        </div>
    </div>

    <!-- 4. Operations Grid: Health Programs (Left) & Recent Field Visits (Right) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Upcoming Health Programs (7 cols) -->
        <div class="lg:col-span-7 bg-white rounded-xl border border-slate-200/90 p-4 sm:p-5 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-3.5 mb-3.5 border-b border-slate-100">
                    <div class="flex items-center gap-2.5">
                        <i class="fa-solid fa-bullhorn text-emerald-700 text-base"></i>
                        <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider mb-0 font-sans">Active Health Programs</h3>
                    </div>
                    <a href="<?= base_url('services/index.php') ?>" class="text-xs sm:text-sm font-semibold text-emerald-700 hover:text-emerald-900 text-decoration-none">
                        View All (<?= count($upcomingServices) ?>) &rarr;
                    </a>
                </div>

                <div class="space-y-3.5">
                    <?php if (empty($upcomingServices)): ?>
                        <div class="py-8 text-center text-slate-400">
                            <i class="fa-regular fa-calendar-xmark text-3xl mb-2 d-block text-slate-300"></i>
                            <p class="text-sm mb-0">No upcoming health outreach programs scheduled at this time.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($upcomingServices as $us): ?>
                            <div class="p-4 rounded-xl border border-slate-200/80 bg-slate-50/40 hover:bg-white hover:border-slate-300 transition flex items-start justify-between gap-3.5">
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center flex-wrap gap-2 mb-1.5">
                                        <span class="badge bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs px-2 py-0.5 rounded font-medium">
                                            <?= e($us['category']) ?>
                                        </span>
                                        <span class="text-xs text-slate-500">
                                            <i class="fa-solid fa-location-dot me-1 text-slate-400"></i><?= e($us['target_purok']) ?>
                                        </span>
                                    </div>
                                    <h4 class="text-sm sm:text-base font-bold text-slate-900 mb-1 leading-snug"><?= e($us['title']) ?></h4>
                                    <p class="text-xs sm:text-sm text-slate-600 mb-0 line-clamp-1"><?= e($us['description']) ?></p>
                                </div>
                                <div class="text-right flex-shrink-0">
                                    <div class="text-xs sm:text-sm font-bold text-slate-700 font-mono">
                                        <?= date('M d, Y', strtotime($us['event_date'])) ?>
                                    </div>
                                    <a href="<?= base_url('services/index.php') ?>" class="text-xs sm:text-sm font-semibold text-emerald-700 hover:text-emerald-900 text-decoration-none mt-1 d-inline-block">
                                        Details &rarr;
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="pt-3.5 mt-3.5 border-t border-slate-100 flex items-center justify-between text-xs sm:text-sm text-slate-500">
                <span>Direct community outreach</span>
                <a href="<?= base_url('services/create.php') ?>" class="text-emerald-700 font-semibold hover:text-emerald-900 text-decoration-none">
                    + Publish Program
                </a>
            </div>
        </div>

        <!-- Recent Field Activity & Check-Ins (5 cols) -->
        <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200/90 p-4 sm:p-5 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-3.5 mb-3.5 border-b border-slate-100">
                    <div class="flex items-center gap-2.5">
                        <i class="fa-solid fa-clock-rotate-left text-slate-500 text-base"></i>
                        <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider mb-0 font-sans">Recent Field Visits</h3>
                    </div>
                    <a href="<?= base_url('visit_logs/index.php') ?>" class="text-xs sm:text-sm font-semibold text-emerald-700 hover:text-emerald-900 text-decoration-none">
                        All Logs &rarr;
                    </a>
                </div>

                <div class="divide-y divide-slate-100">
                    <?php if (empty($recentVisits)): ?>
                        <div class="py-8 text-center text-slate-400">
                            <p class="text-sm mb-0">No field check-in logs recorded yet.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recentVisits as $vl): ?>
                            <div class="py-3 flex items-center justify-between gap-3 text-sm">
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-800 truncate mb-0.5 text-sm">
                                        <?= e($vl['first_name'] . ' ' . $vl['last_name']) ?>
                                    </div>
                                    <div class="text-xs text-slate-500 font-mono">
                                        <span>BP: <strong class="text-slate-800"><?= e($vl['vitals_bp'] ?: 'N/A') ?></strong></span>
                                        <span class="mx-1.5">&bull;</span>
                                        <span><?= e($vl['zone_name'] ?? 'Pasil') ?></span>
                                    </div>
                                </div>
                                <div class="text-right flex-shrink-0">
                                    <span class="badge text-xs px-2 py-0.5 rounded font-medium <?= $vl['geo_verified'] ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600' ?>">
                                        <?= $vl['geo_verified'] ? 'GPS Verified' : 'Standard' ?>
                                    </span>
                                    <div class="text-xs text-slate-500 mt-1 font-mono">
                                        <?= date('M d, H:i', strtotime($vl['captured_at'])) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="pt-3.5 mt-3.5 border-t border-slate-100 flex items-center justify-between text-xs sm:text-sm text-slate-500">
                <span>Follow-ups required: <strong class="text-slate-700"><?= $pendingFollowups ?></strong></span>
                <a href="<?= base_url('visits/index.php') ?>" class="text-emerald-700 font-semibold hover:text-emerald-900 text-decoration-none">
                    View Schedules &rarr;
                </a>
            </div>
        </div>
    </div>

    <!-- Quick Action Modal: Schedule Visit -->
    <div x-show="scheduleModalOpen" class="fixed inset-0 z-50 overflow-y-auto" style="display: none;">
        <div class="flex items-center justify-center min-h-screen p-4 bg-slate-900/40">
            <div @click.away="scheduleModalOpen = false" class="bg-white rounded-xl max-w-lg w-full p-6 border border-slate-200 shadow-xl space-y-4">
                <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                    <h3 class="font-bold text-sm text-slate-900 flex items-center mb-0">
                        <i class="fa-solid fa-calendar-plus text-emerald-700 mr-2"></i> Schedule Health Visit
                    </h3>
                    <button @click="scheduleModalOpen = false" class="btn-close text-xs" aria-label="Close"></button>
                </div>
                <form method="POST" action="<?= base_url('visits/store.php') ?>" class="space-y-3 text-xs">
                    <?= csrf_field() ?>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Target Resident *</label>
                        <select name="resident_id" required class="form-select form-select-sm text-xs">
                            <option value="">-- Select Resident --</option>
                            <?php foreach ($residentsList as $r): ?>
                                <option value="<?= $r['id'] ?>"><?= e($r['last_name'] . ', ' . $r['first_name']) ?> (<?= e($r['purok']) ?> - <?= e($r['household_number']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Assigned BHW *</label>
                        <select name="bhw_user_id" required class="form-select form-select-sm text-xs">
                            <option value="">-- Select Health Worker --</option>
                            <?php foreach ($bhwsList as $b): ?>
                                <option value="<?= $b['id'] ?>"><?= e($b['name']) ?> (<?= e($b['purok']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Scheduled Date *</label>
                            <input type="date" name="scheduled_date" value="<?= date('Y-m-d') ?>" required class="form-control form-control-sm text-xs">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Scheduled Time</label>
                            <input type="time" name="scheduled_time" value="09:00" class="form-control form-control-sm text-xs">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Visit Type *</label>
                            <select name="visit_type" required class="form-select form-select-sm text-xs">
                                <option value="routine_monitoring">Routine Monitoring</option>
                                <option value="maternal_checkup">Maternal Checkup</option>
                                <option value="child_immunization">Child Immunization</option>
                                <option value="senior_wellness">Senior Wellness</option>
                                <option value="tb_followup">TB / Chronic Follow-up</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Priority Level *</label>
                            <select name="priority" required class="form-select form-select-sm text-xs">
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Notes / Instructions</label>
                        <textarea name="notes" rows="2" placeholder="e.g. Bring maintenance medications or vaccine kit" class="form-control form-control-sm text-xs"></textarea>
                    </div>
                    <div class="pt-2 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" @click="scheduleModalOpen = false" class="btn btn-sm btn-light border">Cancel</button>
                        <button type="submit" class="btn btn-sm btn-success">Save Schedule</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Quick Action Modal: Field Check-in GPS -->
    <div x-show="logModalOpen" class="fixed inset-0 z-50 overflow-y-auto" style="display: none;">
        <div class="flex items-center justify-center min-h-screen p-4 bg-slate-900/40">
            <div @click.away="logModalOpen = false" class="bg-white rounded-xl max-w-lg w-full p-6 border border-slate-200 shadow-xl space-y-4">
                <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                    <h3 class="font-bold text-sm text-slate-900 flex items-center mb-0">
                        <i class="fa-solid fa-location-crosshairs text-blue-700 mr-2"></i> Log Field Check-In
                    </h3>
                    <button @click="logModalOpen = false" class="btn-close text-xs" aria-label="Close"></button>
                </div>
                <form method="POST" action="<?= base_url('visit_logs/store.php') ?>" class="space-y-3 text-xs">
                    <?= csrf_field() ?>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Target Resident *</label>
                        <select name="resident_id" required class="form-select form-select-sm text-xs">
                            <option value="">-- Select Resident --</option>
                            <?php foreach ($residentsList as $r): ?>
                                <option value="<?= $r['id'] ?>"><?= e($r['last_name'] . ', ' . $r['first_name']) ?> (<?= e($r['purok']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <input type="hidden" name="bhw_user_id" value="<?= current_user()['id'] ?>">

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Blood Pressure</label>
                            <input type="text" name="vitals_bp" placeholder="e.g. 120/80" class="form-control form-control-sm text-xs">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Weight (kg)</label>
                            <input type="number" step="0.1" name="vitals_weight_kg" placeholder="e.g. 60.5" class="form-control form-control-sm text-xs">
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Services Rendered *</label>
                        <input type="text" name="services_rendered" required placeholder="e.g. BP screening, prenatal checkup, Vitamin A" class="form-control form-control-sm text-xs">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Health Findings / Notes *</label>
                        <textarea name="health_notes" required rows="2" placeholder="Describe resident wellness and recommendations" class="form-control form-control-sm text-xs"></textarea>
                    </div>

                    <!-- GPS Coordinates display -->
                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-[11px] text-slate-700 flex items-center">
                                <i class="fa-solid fa-satellite text-emerald-700 mr-1.5"></i> GPS Coordinates
                            </span>
                            <button type="button" onclick="captureDashGPS()" class="text-[10px] font-semibold text-emerald-700 underline bg-transparent border-0 p-0">Refresh GPS</button>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-[11px] font-mono">
                            <input type="text" id="dash_lat" name="latitude" value="10.8875" required class="form-control form-control-sm text-xs">
                            <input type="text" id="dash_lon" name="longitude" value="122.6108" required class="form-control form-control-sm text-xs">
                        </div>
                        <input type="hidden" id="dash_acc" name="accuracy_meters" value="5.0">
                        <p id="dash_gps_status" class="text-[10px] text-slate-500 mb-0">Ready</p>
                    </div>

                    <div class="pt-2 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" @click="logModalOpen = false" class="btn btn-sm btn-light border">Cancel</button>
                        <button type="submit" class="btn btn-sm btn-primary">Submit Check-In</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Quick Action Modal: Register Household -->
    <div x-show="householdModalOpen" class="fixed inset-0 z-50 overflow-y-auto" style="display: none;">
        <div class="flex items-center justify-center min-h-screen p-4 bg-slate-900/40">
            <div @click.away="householdModalOpen = false" class="bg-white rounded-xl max-w-lg w-full p-6 border border-slate-200 shadow-xl space-y-4">
                <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                    <h3 class="font-bold text-sm text-slate-900 flex items-center mb-0">
                        <i class="fa-solid fa-house-chimney-medical text-emerald-700 mr-2"></i> Register New Household
                    </h3>
                    <button @click="householdModalOpen = false" class="btn-close text-xs" aria-label="Close"></button>
                </div>
                <form method="POST" action="<?= base_url('households/create.php') ?>" class="space-y-3 text-xs">
                    <?= csrf_field() ?>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Household # *</label>
                            <input type="text" name="household_number" value="HH-PAS-<?= str_pad((string)($totalHouseholds + 1), 3, '0', STR_PAD_LEFT) ?>" required class="form-control form-control-sm text-xs font-mono">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Zone / Sitio *</label>
                            <select name="purok" required class="form-select form-select-sm text-xs">
                                <?php foreach ($zones as $z): ?>
                                    <option value="<?= e($z) ?>"><?= e($z) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Head of Household (Full Name) *</label>
                        <input type="text" name="head_name" required placeholder="e.g. Juan C. Dela Cruz" class="form-control form-control-sm text-xs">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Water Source *</label>
                        <select name="water_source" required class="form-select form-select-sm text-xs">
                            <option value="Level III - Waterworks System">Level III - Waterworks System</option>
                            <option value="Level II - Communal Faucet" selected>Level II - Communal Faucet</option>
                            <option value="Level I - Protected Well">Level I - Protected Well</option>
                            <option value="Unprotected Well / Spring">Unprotected Well / Spring</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Sanitary Toilet Facility *</label>
                        <select name="sanitary_toilet" required class="form-select form-select-sm text-xs">
                            <option value="Water-sealed Sanitary Toilet" selected>Water-sealed Sanitary Toilet</option>
                            <option value="Pour Flush Toilet">Pour Flush Toilet</option>
                            <option value="Pit Latrine">Pit Latrine</option>
                            <option value="No Toilet Facility">No Toilet Facility</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Income Bracket *</label>
                        <select name="income_bracket" required class="form-select form-select-sm text-xs">
                            <option value="Low-Income / NTHP">Low-Income / NTHP</option>
                            <option value="4Ps Beneficiary">4Ps Beneficiary</option>
                            <option value="Middle Class">Middle Class</option>
                            <option value="Upper Class">Upper Class</option>
                        </select>
                    </div>
                    <div class="pt-2 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" @click="householdModalOpen = false" class="btn btn-sm btn-light border">Cancel</button>
                        <button type="submit" class="btn btn-sm btn-success">Save Household</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function captureDashGPS() {
        const statusEl = document.getElementById('dash_gps_status');
        if (!navigator.geolocation) {
            if (statusEl) statusEl.innerText = 'Geolocation not supported by your browser.';
            return;
        }
        if (statusEl) statusEl.innerText = 'Acquiring GPS fix...';
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                const latEl = document.getElementById('dash_lat');
                const lonEl = document.getElementById('dash_lon');
                const accEl = document.getElementById('dash_acc');
                if (latEl) latEl.value = pos.coords.latitude.toFixed(7);
                if (lonEl) lonEl.value = pos.coords.longitude.toFixed(7);
                if (accEl) accEl.value = pos.coords.accuracy.toFixed(1);
                if (statusEl) statusEl.innerText = 'GPS locked (Accuracy: ' + pos.coords.accuracy.toFixed(1) + 'm)';
            },
            (err) => {
                if (statusEl) statusEl.innerText = 'Defaulting to Pasil coordinates (' + err.message + ')';
            },
            { enableHighAccuracy: true, timeout: 8000 }
        );
    }
</script>

<?php include __DIR__ . '/footer.php'; ?>
