<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

define('PAGE_TITLE', 'Environmental Health & Sanitation Survey');
define('ACTIVE_NAV', 'forms');

$pdo = get_db_connection();
$setting = get_barangay_settings();

// Water source distribution
$waterDist = $pdo->query("SELECT water_source, COUNT(*) AS count FROM households GROUP BY water_source")->fetchAll();

// Toilet facility distribution
$toiletDist = $pdo->query("SELECT sanitary_toilet, COUNT(*) AS count FROM households GROUP BY sanitary_toilet")->fetchAll();

// Households full list
$households = $pdo->query("SELECT * FROM households ORDER BY purok, household_number")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6">
    <div class="no-print flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="font-heading text-2xl font-black text-slate-900 dark:text-white">Environmental Health & Sanitation Survey</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">DOH Water & Sanitation Hygiene (WASH) Baseline Surveillance</p>
        </div>
        <div class="flex items-center space-x-2">
            <button onclick="window.print()" class="px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-500 text-white font-bold text-xs shadow-md shadow-teal-700/20 flex items-center space-x-2 transition">
                <i class="fa-solid fa-print"></i>
                <span>Print Sanitation Survey</span>
            </button>
            <a href="<?= base_url('forms/index.php') ?>" class="px-3.5 py-2.5 rounded-xl bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold text-xs hover:bg-slate-300 transition">
                &larr; Forms
            </a>
        </div>
    </div>

    <!-- Official Printable Document Container -->
    <div class="bg-white text-slate-900 p-8 sm:p-12 rounded-3xl border border-slate-200 shadow-xl space-y-6 card-box">
        <div class="text-center border-b-2 border-slate-900 pb-4 space-y-1">
            <p class="text-xs uppercase tracking-widest font-serif font-semibold">Department of Health &bull; Republic of the Philippines</p>
            <p class="text-xs uppercase tracking-wider font-serif">Rural Health Unit &bull; Municipality of <?= e($setting['municipality']) ?>, Iloilo</p>
            <h2 class="font-heading text-xl font-black uppercase tracking-tight text-slate-900">Barangay <?= e($setting['barangay_name']) ?> Health Station</h2>
            <p class="text-xs font-serif font-bold text-teal-800 uppercase tracking-widest pt-1">Community Environmental Health & Sanitation Master Survey</p>
            <p class="text-[10px] text-slate-500">As of <?= date('F d, Y') ?></p>
        </div>

        <!-- Metrics Comparison Grid -->
        <div class="grid grid-cols-2 gap-4 text-xs">
            <div class="p-4 border border-slate-300 rounded-xl space-y-2">
                <h4 class="font-bold uppercase text-[10px] tracking-wider text-teal-900 border-b border-slate-200 pb-1">Water Supply Distribution</h4>
                <?php foreach ($waterDist as $w): ?>
                    <div class="flex justify-between items-center">
                        <span><?= e($w['water_source']) ?></span>
                        <strong class="font-mono"><?= $w['count'] ?> HH</strong>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="p-4 border border-slate-300 rounded-xl space-y-2">
                <h4 class="font-bold uppercase text-[10px] tracking-wider text-teal-900 border-b border-slate-200 pb-1">Sanitary Toilet Facility Types</h4>
                <?php foreach ($toiletDist as $t): ?>
                    <div class="flex justify-between items-center">
                        <span><?= e($t['sanitary_toilet']) ?></span>
                        <strong class="font-mono"><?= $t['count'] ?> HH</strong>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border border-slate-300 divide-y divide-slate-300">
                <thead class="bg-slate-100 uppercase text-[9px] font-black tracking-wider text-slate-700">
                    <tr>
                        <th class="p-2 border-r border-slate-300">Household #</th>
                        <th class="p-2 border-r border-slate-300">Head of Family</th>
                        <th class="p-2 border-r border-slate-300">Zone / Sitio</th>
                        <th class="p-2 border-r border-slate-300">Water Source</th>
                        <th class="p-2 border-r border-slate-300">Sanitary Toilet</th>
                        <th class="p-2">Socioeconomic Bracket</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <?php foreach ($households as $h): ?>
                        <tr>
                            <td class="p-2 font-mono font-bold border-r border-slate-200"><?= e($h['household_number']) ?></td>
                            <td class="p-2 font-semibold border-r border-slate-200"><?= e($h['head_name']) ?></td>
                            <td class="p-2 border-r border-slate-200"><?= e($h['purok']) ?></td>
                            <td class="p-2 border-r border-slate-200"><?= e($h['water_source']) ?></td>
                            <td class="p-2 border-r border-slate-200"><?= e($h['sanitary_toilet']) ?></td>
                            <td class="p-2"><?= e($h['income_bracket']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="pt-8 grid grid-cols-2 gap-8 text-xs font-serif">
            <div>
                <p class="text-slate-500 text-[10px] uppercase">Surveyed by:</p>
                <div class="mt-8 border-t border-slate-800 pt-1 text-center font-bold">
                    <span>SANITATION INSPECTOR / BHW</span>
                    <p class="text-[10px] font-normal text-slate-600">Environmental Health Officer</p>
                </div>
            </div>
            <div>
                <p class="text-slate-500 text-[10px] uppercase">Approved by:</p>
                <div class="mt-8 border-t border-slate-800 pt-1 text-center font-bold">
                    <span><?= strtoupper(e($setting['captain_name'])) ?></span>
                    <p class="text-[10px] font-normal text-slate-600">Punong Barangay, Pasil</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

