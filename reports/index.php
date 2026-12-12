<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

define('PAGE_TITLE', 'Printable LGU Summaries & Reports');
define('ACTIVE_NAV', 'reports');

$pdo = get_db_connection();
$setting = get_barangay_settings();

// Summary counters
$totalCompleted = (int)$pdo->query("SELECT COUNT(*) FROM visit_logs")->fetchColumn();
$totalPendingFollowups = (int)$pdo->query("SELECT COUNT(*) FROM visit_logs WHERE follow_up_needed = 1")->fetchColumn();
$totalActiveBhws = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'bhw' AND is_active = 1")->fetchColumn();

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6">
    <div>
        <h1 class="font-heading text-2xl font-black text-slate-900 dark:text-white">Printable LGU Summaries & Reports Hub</h1>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Generate official community health surveillance reports and DOH municipal submissions</p>
    </div>

    <!-- Quick Report Navigation Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Completed Visits -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 border border-slate-200 dark:border-slate-800 shadow-md flex flex-col justify-between space-y-4 hover:border-emerald-500/50 transition">
            <div class="space-y-2">
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-xl shadow-sm">
                    <i class="fa-solid fa-clipboard-check"></i>
                </div>
                <h3 class="font-heading font-black text-base text-slate-900 dark:text-white">Completed Field Visits Summary</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Comprehensive log of all verified health checks, blood pressure screenings, maternal visits, and interventions with GPS audit data.
                </p>
            </div>
            <div class="pt-2 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between">
                <span class="text-xs font-bold text-slate-400"><?= $totalCompleted ?> logs available</span>
                <a href="<?= base_url('reports/completed_visits.php') ?>" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-sm transition">
                    Open Report &rarr;
                </a>
            </div>
        </div>

        <!-- Pending Follow-ups -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 border border-slate-200 dark:border-slate-800 shadow-md flex flex-col justify-between space-y-4 hover:border-amber-500/50 transition">
            <div class="space-y-2">
                <div class="w-12 h-12 rounded-2xl bg-amber-50 dark:bg-amber-950/60 border border-amber-200 dark:border-amber-800 text-amber-600 dark:text-amber-400 flex items-center justify-center text-xl shadow-sm">
                    <i class="fa-solid fa-clock"></i>
                </div>
                <h3 class="font-heading font-black text-base text-slate-900 dark:text-white">Pending Health Follow-Ups</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Priority roster of residents requiring urgent clinical follow-ups, elevated blood pressure monitoring, or repeat prenatal checks.
                </p>
            </div>
            <div class="pt-2 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between">
                <span class="text-xs font-bold text-amber-600 dark:text-amber-400"><?= $totalPendingFollowups ?> action items</span>
                <a href="<?= base_url('reports/pending_followups.php') ?>" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs shadow-sm transition">
                    Open Report &rarr;
                </a>
            </div>
        </div>

        <!-- Worker Activities -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 border border-slate-200 dark:border-slate-800 shadow-md flex flex-col justify-between space-y-4 hover:border-indigo-500/50 transition">
            <div class="space-y-2">
                <div class="w-12 h-12 rounded-2xl bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-200 dark:border-indigo-800 text-indigo-600 dark:text-indigo-400 flex items-center justify-center text-xl shadow-sm">
                    <i class="fa-solid fa-user-nurse"></i>
                </div>
                <h3 class="font-heading font-black text-base text-slate-900 dark:text-white">BHW Worker Deployments & Output</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Accountability breakdown showing visit volume, sector assignments, and field intervention metrics across all health workers.
                </p>
            </div>
            <div class="pt-2 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between">
                <span class="text-xs font-bold text-slate-400"><?= $totalActiveBhws ?> active workers</span>
                <a href="<?= base_url('reports/worker_activities.php') ?>" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs shadow-sm transition">
                    Open Report &rarr;
                </a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

