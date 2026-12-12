<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

define('PAGE_TITLE', 'Worker Activities Report');
define('ACTIVE_NAV', 'reports');

$pdo = get_db_connection();
$setting = get_barangay_settings();

// Aggregate stats per BHW
$stmt = $pdo->query("
    SELECT u.id, u.name, u.email, u.phone_number, u.purok,
           (SELECT COUNT(*) FROM visit_logs vl WHERE vl.bhw_user_id = u.id) AS total_logs,
           (SELECT COUNT(*) FROM visit_schedules vs WHERE vs.bhw_user_id = u.id AND vs.status = 'completed') AS completed_schedules,
           (SELECT COUNT(*) FROM visit_schedules vs WHERE vs.bhw_user_id = u.id AND vs.status = 'scheduled') AS pending_schedules,
           (SELECT COUNT(*) FROM bhw_assignments a WHERE a.user_id = u.id AND a.status = 'active') AS total_assignments
    FROM users u
    WHERE u.role = 'bhw' AND u.is_active = 1
    ORDER BY total_logs DESC, u.name ASC
");
$workers = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6">
    <div class="no-print flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="font-heading text-2xl font-black text-slate-900 dark:text-white">BHW Worker Deployments & Output</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Official accountability breakdown of field interventions and sector monitoring</p>
        </div>
        <div class="flex items-center space-x-2">
            <button onclick="window.print()" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs shadow-md shadow-indigo-700/20 flex items-center space-x-2 transition">
                <i class="fa-solid fa-print"></i>
                <span>Print Worker Summary</span>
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
            <p class="text-xs font-serif font-bold text-indigo-900 uppercase tracking-widest pt-1">Barangay Health Worker (BHW) Field Output & Performance Summary</p>
            <p class="text-[10px] text-slate-500">As of <?= date('F d, Y') ?></p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border border-slate-300 divide-y divide-slate-300">
                <thead class="bg-slate-100 uppercase text-[9px] font-black tracking-wider text-slate-700">
                    <tr>
                        <th class="p-2.5 border-r border-slate-300">Health Worker Name</th>
                        <th class="p-2.5 border-r border-slate-300">Official Sector</th>
                        <th class="p-2.5 border-r border-slate-300 text-center">Assigned Zones</th>
                        <th class="p-2.5 border-r border-slate-300 text-center">Completed Visits</th>
                        <th class="p-2.5 border-r border-slate-300 text-center">Pending Schedules</th>
                        <th class="p-2.5 text-center">Total Field Logs</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <?php if (empty($workers)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-6 text-slate-500 italic">No health workers found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($workers as $w): ?>
                            <tr>
                                <td class="p-2.5 font-bold border-r border-slate-200">
                                    <?= e($w['name']) ?>
                                    <span class="block text-[10px] text-slate-500 font-mono"><?= e($w['email']) ?></span>
                                </td>
                                <td class="p-2.5 border-r border-slate-200">
                                    <?= e($w['purok'] ?: 'Barangay Pasil') ?>
                                </td>
                                <td class="p-2.5 border-r border-slate-200 text-center font-bold">
                                    <?= $w['total_assignments'] ?> Sector(s)
                                </td>
                                <td class="p-2.5 border-r border-slate-200 text-center font-bold text-emerald-700">
                                    <?= $w['completed_schedules'] ?>
                                </td>
                                <td class="p-2.5 border-r border-slate-200 text-center font-bold text-amber-700">
                                    <?= $w['pending_schedules'] ?>
                                </td>
                                <td class="p-2.5 text-center font-heading font-black text-sm text-indigo-700">
                                    <?= $w['total_logs'] ?>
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
                    <span><?= strtoupper(e($setting['health_officer_name'])) ?></span>
                    <p class="text-[10px] font-normal text-slate-600">Barangay Secretary / LGU Health Desk</p>
                </div>
            </div>
            <div>
                <p class="text-slate-500 text-[10px] uppercase">Approved by:</p>
                <div class="mt-8 border-t border-slate-800 pt-1 text-center font-bold">
                    <span><?= strtoupper(e($setting['captain_name'])) ?></span>
                    <p class="text-[10px] font-normal text-slate-600">Punong Barangay, Pasil, New Lucena</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

