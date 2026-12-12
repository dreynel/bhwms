<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

define('PAGE_TITLE', 'Completed Visits Report');
define('ACTIVE_NAV', 'reports');

$pdo = get_db_connection();
$setting = get_barangay_settings();
$zones = get_zones();

$startDate = trim($_GET['start_date'] ?? '');
$endDate = trim($_GET['end_date'] ?? '');
$zoneFilter = trim($_GET['purok'] ?? '');
$bhwFilter = (int)($_GET['bhw_id'] ?? 0);

$sql = "
    SELECT vl.*, r.first_name, r.last_name, r.sex, r.date_of_birth,
           h.household_number, h.head_name, h.purok, u.name AS bhw_name
    FROM visit_logs vl
    JOIN residents r ON vl.resident_id = r.id
    JOIN households h ON r.household_id = h.id
    JOIN users u ON vl.bhw_user_id = u.id
    WHERE 1=1
";
$params = [];

if ($startDate !== '') {
    $sql .= " AND DATE(vl.captured_at) >= :sdate";
    $params['sdate'] = $startDate;
}
if ($endDate !== '') {
    $sql .= " AND DATE(vl.captured_at) <= :edate";
    $params['edate'] = $endDate;
}
if ($zoneFilter !== '') {
    $sql .= " AND h.purok = :purok";
    $params['purok'] = $zoneFilter;
}
if ($bhwFilter > 0) {
    $sql .= " AND vl.bhw_user_id = :bhw";
    $params['bhw'] = $bhwFilter;
}

$sql .= " ORDER BY vl.captured_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

$bhws = $pdo->query("SELECT id, name FROM users WHERE role = 'bhw' AND is_active = 1 ORDER BY name")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6">
    <!-- Action Controls (Hidden on print) -->
    <div class="no-print flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="font-heading text-2xl font-black text-slate-900 dark:text-white">Completed Field Visits Report</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Printable official summary of healthcare check-ins & vitals monitoring</p>
        </div>
        <div class="flex items-center space-x-2">
            <button onclick="window.print()" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-md shadow-emerald-700/20 flex items-center space-x-2 transition">
                <i class="fa-solid fa-print"></i>
                <span>Print Official Summary</span>
            </button>
            <a href="<?= base_url('reports/index.php') ?>" class="px-3.5 py-2.5 rounded-xl bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold text-xs hover:bg-slate-300 transition">
                &larr; Hub
            </a>
        </div>
    </div>

    <!-- Filters (Hidden on print) -->
    <div class="no-print bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-md">
        <form method="GET" action="completed_visits.php" class="grid grid-cols-1 sm:grid-cols-4 gap-3 text-xs">
            <div>
                <label class="block font-bold text-slate-500 mb-1">From Date</label>
                <input type="date" name="start_date" value="<?= e($startDate) ?>" class="w-full p-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
            </div>
            <div>
                <label class="block font-bold text-slate-500 mb-1">To Date</label>
                <input type="date" name="end_date" value="<?= e($endDate) ?>" class="w-full p-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
            </div>
            <div>
                <label class="block font-bold text-slate-500 mb-1">Zone / Sitio</label>
                <select name="purok" class="w-full p-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                    <option value="">All Zones</option>
                    <?php foreach ($zones as $z): ?>
                        <option value="<?= e($z) ?>" <?= $zoneFilter === $z ? 'selected' : '' ?>><?= e($z) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex items-end space-x-2">
                <button type="submit" class="w-full py-2 bg-slate-800 hover:bg-slate-700 text-white font-semibold rounded-xl transition">
                    <i class="fa-solid fa-filter mr-1"></i> Filter
                </button>
                <?php if ($startDate !== '' || $endDate !== '' || $zoneFilter !== ''): ?>
                    <a href="completed_visits.php" class="px-3 py-2 bg-slate-100 dark:bg-slate-950 text-slate-600 rounded-xl border border-slate-200 dark:border-slate-800"><i class="fa-solid fa-rotate-left"></i></a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Official Printable Document Container -->
    <div class="bg-white text-slate-900 p-8 sm:p-12 rounded-3xl border border-slate-200 shadow-xl space-y-6 card-box">
        <!-- Philippine LGU Header Letterhead -->
        <div class="text-center border-b-2 border-slate-900 pb-4 space-y-1">
            <p class="text-xs uppercase tracking-widest font-serif font-semibold">Republic of the Philippines</p>
            <p class="text-xs uppercase tracking-wider font-serif">Province of <?= e($setting['province']) ?> &bull; Municipality of <?= e($setting['municipality']) ?></p>
            <h2 class="font-heading text-xl font-black uppercase tracking-tight text-slate-900">Barangay <?= e($setting['barangay_name']) ?> Health Station</h2>
            <p class="text-xs font-serif font-bold text-emerald-800 uppercase tracking-widest pt-1">Field Health Worker Monthly Surveillance & Check-In Log</p>
            <p class="text-[10px] text-slate-500">As of <?= date('F d, Y') ?> &bull; Partner Rural Health Unit</p>
        </div>

        <div class="flex justify-between items-center text-xs font-semibold">
            <span>Report Period: <strong><?= $startDate ? date('M d, Y', strtotime($startDate)) : 'All Historical' ?> - <?= $endDate ? date('M d, Y', strtotime($endDate)) : 'Present' ?></strong></span>
            <span>Total Logged Entries: <strong><?= count($logs) ?></strong></span>
        </div>

        <!-- Printable Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border border-slate-300 divide-y divide-slate-300">
                <thead class="bg-slate-100 uppercase text-[9px] font-black tracking-wider text-slate-700">
                    <tr>
                        <th class="p-2 border-r border-slate-300">Date/Time</th>
                        <th class="p-2 border-r border-slate-300">Resident Name</th>
                        <th class="p-2 border-r border-slate-300">Zone / HH #</th>
                        <th class="p-2 border-r border-slate-300">Vitals (BP/Wt)</th>
                        <th class="p-2 border-r border-slate-300">Services & Interventions</th>
                        <th class="p-2 border-r border-slate-300">Health Worker</th>
                        <th class="p-2 text-center">GPS Audit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-6 text-slate-500 italic">No completed visits recorded for this criteria.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $l): ?>
                            <tr>
                                <td class="p-2 font-mono text-[11px] border-r border-slate-200 whitespace-nowrap">
                                    <?= date('Y-m-d', strtotime($l['captured_at'])) ?><br>
                                    <span class="text-[10px] text-slate-500"><?= date('h:i A', strtotime($l['captured_at'])) ?></span>
                                </td>
                                <td class="p-2 font-bold border-r border-slate-200">
                                    <?= e($l['first_name'] . ' ' . $l['last_name']) ?>
                                </td>
                                <td class="p-2 border-r border-slate-200">
                                    <?= e($l['purok']) ?><br>
                                    <span class="font-mono text-[10px] text-slate-500"><?= e($l['household_number']) ?></span>
                                </td>
                                <td class="p-2 border-r border-slate-200 font-mono text-[11px]">
                                    BP: <?= e($l['vitals_bp'] ?: '-') ?><br>
                                    Wt: <?= e($l['vitals_weight_kg'] ? $l['vitals_weight_kg'] . 'kg' : '-') ?>
                                </td>
                                <td class="p-2 border-r border-slate-200">
                                    <span class="font-semibold"><?= e($l['services_rendered']) ?></span>
                                    <p class="text-[10px] text-slate-600"><?= e($l['health_notes']) ?></p>
                                </td>
                                <td class="p-2 border-r border-slate-200 font-medium">
                                    <?= e($l['bhw_name']) ?>
                                </td>
                                <td class="p-2 text-center font-bold text-[10px]">
                                    <?= $l['geo_verified'] ? '✓ VERIFIED' : 'OUT' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Signatures Section -->
        <div class="pt-8 grid grid-cols-2 gap-8 text-xs font-serif">
            <div>
                <p class="text-slate-500 text-[10px] uppercase">Prepared by:</p>
                <div class="mt-8 border-t border-slate-800 pt-1 text-center font-bold">
                    <span>BARANGAY HEALTH WORKER / SECRETARY</span>
                    <p class="text-[10px] font-normal text-slate-600">BHS Staff Pasil</p>
                </div>
            </div>
            <div>
                <p class="text-slate-500 text-[10px] uppercase">Noted by:</p>
                <div class="mt-8 border-t border-slate-800 pt-1 text-center font-bold">
                    <span><?= strtoupper(e($setting['captain_name'])) ?></span>
                    <p class="text-[10px] font-normal text-slate-600">Punong Barangay, Pasil, New Lucena</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

