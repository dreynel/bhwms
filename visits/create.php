<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

$pdo = get_db_connection();
$selectedResId = (int)($_GET['resident_id'] ?? 0);

$residents = $pdo->query("SELECT r.id, r.first_name, r.last_name, h.household_number, h.purok FROM residents r JOIN households h ON r.household_id = h.id ORDER BY r.last_name")->fetchAll();
$bhws = $pdo->query("SELECT id, name FROM users WHERE role = 'bhw' AND is_active = 1 ORDER BY name")->fetchAll();

define('PAGE_TITLE', 'Schedule Health Visit');
define('ACTIVE_NAV', 'visits');

include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="font-heading text-2xl font-black text-slate-900 dark:text-white">Schedule Field Visit</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Barangay Pasil Healthcare Monitoring Plan</p>
        </div>
        <a href="<?= base_url('visits/index.php') ?>" class="px-4 py-2 bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 rounded-xl text-xs font-bold hover:bg-slate-300 transition">
            &larr; Back to Schedules
        </a>
    </div>

    <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 sm:p-8 border border-slate-200 dark:border-slate-800 shadow-xl">
        <form method="POST" action="store.php" class="space-y-4 text-xs">
            <?= csrf_field() ?>

            <div>
                <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Target Resident *</label>
                <select name="resident_id" required class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                    <option value="">-- Choose Resident --</option>
                    <?php foreach ($residents as $r): ?>
                        <option value="<?= $r['id'] ?>" <?= ($selectedResId === (int)$r['id']) ? 'selected' : '' ?>>
                            <?= e($r['last_name'] . ', ' . $r['first_name']) ?> (<?= e($r['purok']) ?> - <?= e($r['household_number']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Assigned Barangay Health Worker *</label>
                <select name="bhw_user_id" required class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                    <option value="">-- Choose BHW --</option>
                    <?php foreach ($bhws as $b): ?>
                        <option value="<?= $b['id'] ?>"><?= e($b['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Scheduled Date *</label>
                    <input type="date" name="scheduled_date" value="<?= date('Y-m-d') ?>" required class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Scheduled Time</label>
                    <input type="time" name="scheduled_time" value="09:00" class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Visit Type *</label>
                    <select name="visit_type" required class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                        <option value="routine_monitoring">Routine Monitoring</option>
                        <option value="maternal_checkup">Maternal Checkup</option>
                        <option value="child_immunization">Child Immunization</option>
                        <option value="senior_wellness">Senior Wellness</option>
                        <option value="tb_followup">TB / Chronic Follow-up</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Priority Level *</label>
                    <select name="priority" required class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                        <option value="low">Low</option>
                        <option value="medium" selected>Medium</option>
                        <option value="high">High</option>
                        <option value="urgent">Urgent</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Notes & Specific Instructions</label>
                <textarea name="notes" rows="3" placeholder="Provide instructions for the visit (e.g. Check fasting blood sugar, bring Vitamin A drops)..." class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white"></textarea>
            </div>

            <div class="pt-4 flex items-center justify-end space-x-3">
                <a href="<?= base_url('visits/index.php') ?>" class="px-5 py-2.5 rounded-xl bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold hover:bg-slate-300 transition">Cancel</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black shadow-lg shadow-amber-900/20 transition">Schedule Visit</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

