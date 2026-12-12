<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

define('PAGE_TITLE', 'DOH Digitized Forms & Barangay Settings');
define('ACTIVE_NAV', 'forms');

$pdo = get_db_connection();
$setting = get_barangay_settings();

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6">
    <div>
        <h1 class="font-heading text-2xl font-black text-slate-900 dark:text-white">DOH Baseline Digitized Forms & Configuration</h1>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Specific Objective 1: Standardized Field Instruments Aligned with Rural Health Unit Standards</p>
    </div>

    <!-- Forms Directory Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Target Client List Maternal -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 border border-slate-200 dark:border-slate-800 shadow-md flex flex-col justify-between space-y-4 hover:border-pink-500/50 transition">
            <div class="space-y-2">
                <div class="w-12 h-12 rounded-2xl bg-pink-50 dark:bg-pink-950/60 border border-pink-200 dark:border-pink-800 text-pink-600 dark:text-pink-400 flex items-center justify-center text-xl shadow-sm">
                    <i class="fa-solid fa-person-pregnant"></i>
                </div>
                <h3 class="font-heading font-black text-base text-slate-900 dark:text-white">DOH Target Client List (TCL)</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Digitized Maternal Care register tracking prenatal trimesters, tetanus toxoid status, iron-folic acid intake, and delivery planning.
                </p>
            </div>
            <a href="<?= base_url('forms/target_client_maternal.php') ?>" class="w-full py-2.5 rounded-xl bg-pink-600 hover:bg-pink-500 text-white font-bold text-xs text-center transition">
                Open Maternal TCL Form &rarr;
            </a>
        </div>

        <!-- Child Immunization Tracker -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 border border-slate-200 dark:border-slate-800 shadow-md flex flex-col justify-between space-y-4 hover:border-cyan-500/50 transition">
            <div class="space-y-2">
                <div class="w-12 h-12 rounded-2xl bg-cyan-50 dark:bg-cyan-950/60 border border-cyan-200 dark:border-cyan-800 text-cyan-600 dark:text-cyan-400 flex items-center justify-center text-xl shadow-sm">
                    <i class="fa-solid fa-syringe"></i>
                </div>
                <h3 class="font-heading font-black text-base text-slate-900 dark:text-white">Child Immunization Tracker</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    EPI (Expanded Program on Immunization) register monitoring BCG, Hepatitis B, Pentavalent 1-3, OPV, PCV, and MMR completion.
                </p>
            </div>
            <a href="<?= base_url('forms/child_immunization.php') ?>" class="w-full py-2.5 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white font-bold text-xs text-center transition">
                Open Immunization Tracker &rarr;
            </a>
        </div>

        <!-- Household Environmental Survey -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 border border-slate-200 dark:border-slate-800 shadow-md flex flex-col justify-between space-y-4 hover:border-teal-500/50 transition">
            <div class="space-y-2">
                <div class="w-12 h-12 rounded-2xl bg-teal-50 dark:bg-teal-950/60 border border-teal-200 dark:border-teal-800 text-teal-600 dark:text-teal-400 flex items-center justify-center text-xl shadow-sm">
                    <i class="fa-solid fa-faucet-drip"></i>
                </div>
                <h3 class="font-heading font-black text-base text-slate-900 dark:text-white">Environmental Health Survey</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Sanitation monitoring covering safe water access levels I-III, sanitary toilet facilities, and household solid waste disposal.
                </p>
            </div>
            <a href="<?= base_url('forms/household_survey.php') ?>" class="w-full py-2.5 rounded-xl bg-teal-600 hover:bg-teal-500 text-white font-bold text-xs text-center transition">
                Open Sanitation Survey &rarr;
            </a>
        </div>
    </div>

    <!-- Barangay System Configuration Form -->
    <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 sm:p-8 border border-slate-200 dark:border-slate-800 shadow-xl space-y-4">
        <div>
            <h3 class="font-heading font-black text-lg text-slate-900 dark:text-white flex items-center">
                <i class="fa-solid fa-gears text-emerald-600 mr-2"></i> Barangay LGU & Health Station Settings
            </h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">Configure official letterhead details, municipal partner, and health announcements</p>
        </div>

        <form method="POST" action="settings.php" class="space-y-4 text-xs">
            <?= csrf_field() ?>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Barangay Name *</label>
                    <input type="text" name="barangay_name" value="<?= e($setting['barangay_name']) ?>" required class="w-full p-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Municipality *</label>
                    <input type="text" name="municipality" value="<?= e($setting['municipality']) ?>" required class="w-full p-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Province *</label>
                    <input type="text" name="province" value="<?= e($setting['province']) ?>" required class="w-full p-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Punong Barangay (Captain) *</label>
                    <input type="text" name="captain_name" value="<?= e($setting['captain_name']) ?>" required class="w-full p-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Health Officer / Doctor *</label>
                    <input type="text" name="health_officer_name" value="<?= e($setting['health_officer_name']) ?>" required class="w-full p-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Contact Phone</label>
                    <input type="text" name="contact_phone" value="<?= e($setting['contact_phone']) ?>" class="w-full p-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Office Address</label>
                    <input type="text" name="office_address" value="<?= e($setting['office_address']) ?>" class="w-full p-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Barangay Public Health Announcement</label>
                <textarea name="system_announcement" rows="2" class="w-full p-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white"><?= e($setting['system_announcement']) ?></textarea>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-md shadow-emerald-700/20 transition">
                    Save Barangay Settings
                </button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

