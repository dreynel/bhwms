<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

define('PAGE_TITLE', 'DOH Target Client List - Maternal Care');
define('ACTIVE_NAV', 'forms');

$pdo = get_db_connection();
$setting = get_barangay_settings();

// Fetch pregnant residents
$stmt = $pdo->query("
    SELECT r.*, h.household_number, h.head_name, h.purok, h.address_details
    FROM residents r
    JOIN households h ON r.household_id = h.id
    WHERE r.is_pregnant = 1
    ORDER BY h.purok ASC, r.last_name ASC
");
$mothers = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6">
    <div class="no-print flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="font-heading text-2xl font-black text-slate-900 dark:text-white">Target Client List (TCL) for Maternal Care</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">DOH-Standardized Prenatal & Postpartum Surveillance Registry</p>
        </div>
        <div class="flex items-center space-x-2">
            <button onclick="window.print()" class="px-5 py-2.5 rounded-xl bg-pink-600 hover:bg-pink-500 text-white font-bold text-xs shadow-md shadow-pink-700/20 flex items-center space-x-2 transition">
                <i class="fa-solid fa-print"></i>
                <span>Print Official TCL</span>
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
            <p class="text-xs font-serif font-bold text-pink-800 uppercase tracking-widest pt-1">Target Client List for Maternal Care (Form M-1)</p>
            <p class="text-[10px] text-slate-500">As of <?= date('F d, Y') ?></p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border border-slate-300 divide-y divide-slate-300">
                <thead class="bg-slate-100 uppercase text-[9px] font-black tracking-wider text-slate-700">
                    <tr>
                        <th class="p-2 border-r border-slate-300">Reg. Date</th>
                        <th class="p-2 border-r border-slate-300">Mother's Full Name</th>
                        <th class="p-2 border-r border-slate-300">Age / DOB</th>
                        <th class="p-2 border-r border-slate-300">Zone / Household</th>
                        <th class="p-2 border-r border-slate-300">PhilHealth ID</th>
                        <th class="p-2 border-r border-slate-300">Prenatal Trimester / Clinical Findings</th>
                        <th class="p-2 text-right no-print">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <?php if (empty($mothers)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-6 text-slate-500 italic">No pregnant mothers currently registered in the database.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($mothers as $m): ?>
                            <?php 
                                $birthDate = new DateTime($m['date_of_birth']);
                                $now = new DateTime();
                                $age = $now->diff($birthDate)->y;
                            ?>
                            <tr>
                                <td class="p-2 font-mono text-[11px] border-r border-slate-200 whitespace-nowrap">
                                    <?= date('Y-m-d', strtotime($m['created_at'])) ?>
                                </td>
                                <td class="p-2 font-bold border-r border-slate-200">
                                    <?= e($m['first_name'] . ' ' . $m['middle_name'] . ' ' . $m['last_name']) ?>
                                    <span class="block text-[10px] text-slate-500 font-normal"><?= e($m['contact_number'] ?: 'No phone') ?></span>
                                </td>
                                <td class="p-2 border-r border-slate-200">
                                    <?= $age ?> yrs old<br>
                                    <span class="text-[10px] text-slate-500"><?= date('M d, Y', strtotime($m['date_of_birth'])) ?></span>
                                </td>
                                <td class="p-2 border-r border-slate-200">
                                    <?= e($m['purok']) ?><br>
                                    <span class="font-mono text-[10px] text-slate-500"><?= e($m['household_number']) ?></span>
                                </td>
                                <td class="p-2 font-mono text-[11px] border-r border-slate-200">
                                    <?= e($m['philhealth_number'] ?: 'N/A') ?>
                                </td>
                                <td class="p-2 border-r border-slate-200">
                                    <p class="font-semibold text-pink-700"><?= e($m['medical_notes'] ?: 'Standard Prenatal Monitoring') ?></p>
                                </td>
                                <td class="p-2 text-right no-print">
                                    <a href="<?= base_url('residents/show.php?id=' . $m['id']) ?>" class="text-teal-600 font-bold hover:underline">Profile</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="pt-8 grid grid-cols-2 gap-8 text-xs font-serif">
            <div>
                <p class="text-slate-500 text-[10px] uppercase">Recorded by:</p>
                <div class="mt-8 border-t border-slate-800 pt-1 text-center font-bold">
                    <span>BARANGAY HEALTH WORKER / MIDWIFE</span>
                    <p class="text-[10px] font-normal text-slate-600">Maternal Health Coordinator</p>
                </div>
            </div>
            <div>
                <p class="text-slate-500 text-[10px] uppercase">Reviewed by:</p>
                <div class="mt-8 border-t border-slate-800 pt-1 text-center font-bold">
                    <span><?= strtoupper(e($setting['health_officer_name'])) ?></span>
                    <p class="text-[10px] font-normal text-slate-600">Rural Health Physician / MHO</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

