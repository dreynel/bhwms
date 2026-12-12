<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

$pdo = get_db_connection();

$scheduleId = (int)($_GET['schedule_id'] ?? 0);
$residentId = (int)($_GET['resident_id'] ?? 0);

$schedule = null;
if ($scheduleId > 0) {
    $stmtSchedule = $pdo->prepare("
        SELECT vs.*, r.first_name, r.last_name, h.household_number, h.purok, h.latitude, h.longitude
        FROM visit_schedules vs
        JOIN residents r ON vs.resident_id = r.id
        JOIN households h ON r.household_id = h.id
        WHERE vs.id = :id
        LIMIT 1
    ");
    $stmtSchedule->execute(['id' => $scheduleId]);
    $schedule = $stmtSchedule->fetch();
    if ($schedule) {
        $residentId = (int)$schedule['resident_id'];
    }
}

// Fetch residents
$residents = $pdo->query("
    SELECT r.id, r.first_name, r.last_name, h.household_number, h.purok, h.latitude, h.longitude
    FROM residents r
    JOIN households h ON r.household_id = h.id
    ORDER BY r.last_name
")->fetchAll();

define('PAGE_TITLE', 'Log Field Health Visit (GPS)');
define('ACTIVE_NAV', 'visit_logs');

include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="font-heading text-2xl font-black text-slate-900 dark:text-white">Log Field Visit Check-In</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Specific Objective 4: Real-Time Field Verification & GPS Capture</p>
        </div>
        <a href="<?= base_url('visit_logs/index.php') ?>" class="px-4 py-2 bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 rounded-xl text-xs font-bold hover:bg-slate-300 transition">
            &larr; Back to Logs
        </a>
    </div>

    <?php if ($schedule): ?>
        <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/40 text-xs text-amber-900 dark:text-amber-200 flex items-center justify-between">
            <div>
                <span class="font-bold uppercase tracking-wider text-[10px] text-amber-700 dark:text-amber-400">Linked to Schedule #<?= $schedule['id'] ?></span>
                <p class="font-bold text-sm mt-0.5"><?= e($schedule['first_name'] . ' ' . $schedule['last_name']) ?> &bull; <?= str_replace('_', ' ', e($schedule['visit_type'])) ?></p>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-amber-200 text-amber-900 font-black text-[10px] uppercase">
                <?= e($schedule['priority']) ?> Priority
            </span>
        </div>
    <?php endif; ?>

    <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 sm:p-8 border border-slate-200 dark:border-slate-800 shadow-xl">
        <form method="POST" action="store.php" class="space-y-4 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="visit_schedule_id" value="<?= $scheduleId ?>">
            <input type="hidden" name="bhw_user_id" value="<?= current_user()['id'] ?>">

            <div>
                <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Target Resident *</label>
                <select name="resident_id" id="resident_select" required onchange="updateHouseholdCoords(this)" class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                    <option value="">-- Choose Resident --</option>
                    <?php foreach ($residents as $r): ?>
                        <option value="<?= $r['id'] ?>" 
                                data-lat="<?= e($r['latitude'] ?? '') ?>" 
                                data-lon="<?= e($r['longitude'] ?? '') ?>"
                                <?= ($residentId === (int)$r['id']) ? 'selected' : '' ?>>
                            <?= e($r['last_name'] . ', ' . $r['first_name']) ?> (<?= e($r['purok']) ?> - <?= e($r['household_number']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Vital Signs Section -->
            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 space-y-3">
                <h4 class="font-bold text-xs uppercase tracking-wider text-slate-800 dark:text-slate-200 flex items-center">
                    <i class="fa-solid fa-heart-pulse text-emerald-600 mr-2"></i> Clinical Vital Signs Monitoring
                </h4>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Blood Pressure</label>
                        <input type="text" name="vitals_bp" placeholder="e.g. 120/80" class="w-full p-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white font-mono">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Weight (kg)</label>
                        <input type="number" step="0.1" name="vitals_weight_kg" placeholder="e.g. 62.5" class="w-full p-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white font-mono">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Temperature (°C)</label>
                        <input type="number" step="0.1" name="vitals_temp_c" placeholder="e.g. 36.5" class="w-full p-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white font-mono">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Blood Sugar</label>
                        <input type="text" name="vitals_blood_sugar" placeholder="e.g. 95 mg/dL" class="w-full p-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white font-mono">
                    </div>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Services Rendered & Interventions *</label>
                <input type="text" name="services_rendered" required placeholder="e.g. Prenatal BP monitoring, Iron supplements turnover, Health counseling" class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
            </div>

            <div>
                <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Health Observations & Clinical Findings *</label>
                <textarea name="health_notes" required rows="3" placeholder="Describe the resident's physical condition, symptoms, and dietary guidance..." class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white"></textarea>
            </div>

            <!-- Follow-up Section -->
            <div x-data="{ needFollowup: false }" class="p-4 rounded-2xl bg-amber-50/50 dark:bg-amber-950/20 border border-amber-200/60 dark:border-amber-800/40 space-y-3">
                <label class="flex items-center space-x-2 cursor-pointer">
                    <input type="checkbox" name="follow_up_needed" x-model="needFollowup" class="rounded text-amber-600">
                    <span class="font-bold text-slate-800 dark:text-slate-200">Requires Scheduled Follow-up Health Visit</span>
                </label>
                <div x-show="needFollowup" class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2" style="display: none;">
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Follow-up Target Date</label>
                        <input type="date" name="follow_up_date" value="<?= date('Y-m-d', strtotime('+7 days')) ?>" class="w-full p-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Reason for Follow-up</label>
                        <input type="text" name="follow_up_reason" placeholder="e.g. Recheck blood pressure after 1 week" class="w-full p-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white">
                    </div>
                </div>
            </div>

            <!-- Live GPS Coordinate Verification Box (Specific Objective 4) -->
            <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <h4 class="font-bold text-xs text-emerald-900 dark:text-emerald-200 flex items-center">
                            <i class="fa-solid fa-satellite-dish text-emerald-600 mr-2"></i> Field Geolocation Capture & Haversine Audit
                        </h4>
                        <p class="text-[11px] text-emerald-700 dark:text-emerald-400">Coordinates validated against registered household perimeter (threshold: 300m)</p>
                    </div>
                    <button type="button" onclick="acquireGPS()" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs flex items-center space-x-1.5 shadow-sm">
                        <i class="fa-solid fa-crosshairs"></i>
                        <span>Detect Location</span>
                    </button>
                </div>

                <div class="grid grid-cols-3 gap-2 font-mono text-[11px]">
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Latitude</label>
                        <input type="number" step="0.0000001" id="log_lat" name="latitude" value="10.8875000" required class="w-full p-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Longitude</label>
                        <input type="number" step="0.0000001" id="log_lon" name="longitude" value="122.6108000" required class="w-full p-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Accuracy (m)</label>
                        <input type="number" step="0.1" id="log_acc" name="accuracy_meters" value="4.0" required class="w-full p-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white">
                    </div>
                </div>

                <div class="flex items-center justify-between text-[11px] pt-1">
                    <span id="gps_msg" class="text-emerald-700 dark:text-emerald-400 font-medium">Ready to record verified check-in.</span>
                    <span class="text-slate-500">Center: Pasil, New Lucena</span>
                </div>
            </div>

            <div class="pt-4 flex items-center justify-end space-x-3">
                <a href="<?= base_url('visit_logs/index.php') ?>" class="px-5 py-2.5 rounded-xl bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold hover:bg-slate-300 transition">Cancel</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-black shadow-lg shadow-emerald-700/20 transition">Save Field Check-In Log</button>
            </div>
        </form>
    </div>
</div>

<script>
    function acquireGPS() {
        const msg = document.getElementById('gps_msg');
        if (!navigator.geolocation) {
            msg.innerText = 'Geolocation API not supported in your browser.';
            return;
        }
        msg.innerText = 'Acquiring satellite coordinate lock...';
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                document.getElementById('log_lat').value = pos.coords.latitude.toFixed(7);
                document.getElementById('log_lon').value = pos.coords.longitude.toFixed(7);
                document.getElementById('log_acc').value = pos.coords.accuracy.toFixed(1);
                msg.innerText = 'Coordinates locked with accuracy ±' + pos.coords.accuracy.toFixed(1) + 'm';
            },
            (err) => {
                msg.innerText = 'Using default center (' + err.message + ')';
            },
            { enableHighAccuracy: true, timeout: 8000 }
        );
    }

    // Auto acquire on page load
    document.addEventListener('DOMContentLoaded', function() {
        acquireGPS();
    });
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

