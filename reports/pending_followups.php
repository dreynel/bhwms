<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

define('PAGE_TITLE', 'Pending Follow-Ups Report');
define('ACTIVE_NAV', 'reports');

$pdo = get_db_connection();
$setting = get_barangay_settings();
$zones = get_zones();

$zoneFilter = trim($_GET['purok'] ?? '');

$sql = "
    SELECT vl.*, r.first_name, r.last_name, r.contact_number,
           h.household_number, h.head_name, h.purok, u.name AS bhw_name
    FROM visit_logs vl
    JOIN residents r ON vl.resident_id = r.id
    JOIN households h ON r.household_id = h.id
    JOIN users u ON vl.bhw_user_id = u.id
    WHERE vl.follow_up_needed = 1
";
$params = [];

if ($zoneFilter !== '') {
    $sql .= " AND h.purok = :purok";
    $params['purok'] = $zoneFilter;
}

$sql .= " ORDER BY vl.follow_up_date ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$followups = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6">
    <div class="no-print flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="font-heading text-2xl font-black text-slate-900 dark:text-white">Pending Health Follow-Ups Summary</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Surveillance roster of residents requiring continued medical monitoring</p>
        </div>
        <div class="flex items-center space-x-2">
            <button onclick="window.print()" class="px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs shadow-md shadow-amber-900/20 flex items-center space-x-2 transition">
                <i class="fa-solid fa-print"></i>
                <span>Print Action Roster</span>
            </button>
            <a href="<?= base_url('reports/index.php') ?>" class="px-3.5 py-2.5 rounded-xl bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold text-xs hover:bg-slate-300 transition">
                &larr; Hub
            </a>
        </div>
    </div>

    <!-- Official Printable Document Container -->
    <div class="bg-white text-slate-900 p-8 sm:p-12 rounded-3xl border border-slate-200 shadow-xl space-y-6 card-box">
        <div class="text-center border-b-2 border-slate-900 pb-4 space-y-1">
            <p class="text-xs uppercase tracking-widest font-serif font-semibold">Republic of the Philippines</p>
            <p class="text-xs uppercase tracking-wider font-serif">Province of <?= e($setting['province']) ?> &bull; Municipality of <?= e($setting['municipality']) ?></p>
            <h2 class="font-heading text-xl font-black uppercase tracking-tight text-slate-900">Barangay <?= e($setting['barangay_name']) ?> Health Station</h2>
            <p class="text-xs font-serif font-bold text-amber-800 uppercase tracking-widest pt-1">Priority Health Follow-Up Surveillance Roster</p>
            <p class="text-[10px] text-slate-500">Generated on <?= date('F d, Y') ?></p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border border-slate-300 divide-y divide-slate-300">
                <thead class="bg-slate-100 uppercase text-[9px] font-black tracking-wider text-slate-700">
                    <tr>
                        <th class="p-2 border-r border-slate-300">Follow-up Target</th>
                        <th class="p-2 border-r border-slate-300">Resident Name</th>
                        <th class="p-2 border-r border-slate-300">Zone / Household</th>
                        <th class="p-2 border-r border-slate-300">Contact #</th>
                        <th class="p-2 border-r border-slate-300">Clinical Reason & Instructions</th>
                        <th class="p-2">Assigned BHW</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <?php if (empty($followups)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-6 text-slate-500 italic">No pending follow-ups currently flagged in the system.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($followups as $f): ?>
                            <tr>
                                <td class="p-2 font-mono font-bold text-amber-700 border-r border-slate-200 whitespace-nowrap">
                                    <?= date('M d, Y', strtotime($f['follow_up_date'])) ?>
                                </td>
                                <td class="p-2 font-bold border-r border-slate-200">
                                    <?= e($f['first_name'] . ' ' . $f['last_name']) ?>
                                </td>
                                <td class="p-2 border-r border-slate-200">
                                    <?= e($f['purok']) ?><br>
                                    <span class="font-mono text-[10px] text-slate-500"><?= e($f['household_number']) ?></span>
                                </td>
                                <td class="p-2 font-mono text-[11px] border-r border-slate-200">
                                    <?= e($f['contact_number'] ?: 'N/A') ?>
                                </td>
                                <td class="p-2 border-r border-slate-200">
                                    <span class="font-semibold text-slate-900"><?= e($f['follow_up_reason']) ?></span>
                                    <p class="text-[10px] text-slate-500">Last BP: <?= e($f['vitals_bp'] ?: 'N/A') ?></p>
                                </td>
                                <td class="p-2 font-medium">
                                    <?= e($f['bhw_name']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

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
                    <span><?= strtoupper(e($setting['health_officer_name'])) ?></span>
                    <p class="text-[10px] font-normal text-slate-600">Municipal Health Officer / Rural Health Unit</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

