<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

$pdo = get_db_connection();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT vl.*, r.first_name, r.last_name, r.date_of_birth, r.sex, r.civil_status,
           h.household_number, h.head_name, h.purok, h.address_details,
           h.latitude AS hh_latitude, h.longitude AS hh_longitude,
           u.name AS bhw_name, u.role AS bhw_role,
           vs.visit_type, vs.scheduled_date
    FROM visit_logs vl
    JOIN residents r ON vl.resident_id = r.id
    JOIN households h ON r.household_id = h.id
    JOIN users u ON vl.bhw_user_id = u.id
    LEFT JOIN visit_schedules vs ON vl.visit_schedule_id = vs.id
    WHERE vl.id = :id
    LIMIT 1
");
$stmt->execute(['id' => $id]);
$log = $stmt->fetch();

if (!$log) {
    set_flash('error', 'Visit activity log not found.');
    redirect('visit_logs/index.php');
}

// Distance computation
$distanceMeters = null;
if (!empty($log['latitude']) && !empty($log['longitude']) && !empty($log['hh_latitude']) && !empty($log['hh_longitude'])) {
    $distanceMeters = calculate_distance(
        (float)$log['latitude'],
        (float)$log['longitude'],
        (float)$log['hh_latitude'],
        (float)$log['hh_longitude']
    );
}

define('PAGE_TITLE', 'Visit Activity Audit #' . $log['id']);
define('ACTIVE_NAV', 'visit_logs');

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase <?= $log['geo_verified'] ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-rose-100 text-rose-800' ?>">
                    <i class="fa-solid fa-satellite-dish mr-1"></i> <?= $log['geo_verified'] ? 'Audit Verified' : 'Out of Bounds' ?>
                </span>
                <span class="text-xs font-mono text-slate-500 font-bold">LOG-<?= str_pad((string)$log['id'], 5, '0', STR_PAD_LEFT) ?></span>
            </div>
            <h1 class="font-heading text-2xl font-black text-slate-900 dark:text-white mt-1">Field Health Check-In Record</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">Captured on <?= date('F d, Y \a\t h:i A', strtotime($log['captured_at'])) ?> by <?= e($log['bhw_name']) ?></p>
        </div>

        <div class="flex items-center space-x-2">
            <a href="<?= base_url('visit_logs/index.php') ?>" class="px-4 py-2 bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold rounded-xl text-xs hover:bg-slate-300 transition">
                &larr; Back to Logs
            </a>
            <button onclick="window.print()" class="px-4 py-2 bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold rounded-xl text-xs transition flex items-center space-x-1.5 shadow-sm">
                <i class="fa-solid fa-print"></i>
                <span>Print Record</span>
            </button>
        </div>
    </div>

    <!-- Details & Map Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Vitals & Notes Card -->
        <div class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-3xl p-6 border border-slate-200 dark:border-slate-800 shadow-md space-y-5">
            <div>
                <h3 class="font-heading font-black text-sm uppercase tracking-wider text-slate-900 dark:text-white flex items-center">
                    <i class="fa-solid fa-heart-pulse text-emerald-600 mr-2"></i> Clinical Interventions & Vitals Audit
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">Recorded measurements and observations at resident's location</p>
            </div>

            <!-- Vitals Grid -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                <div class="p-3.5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/40 text-center">
                    <span class="block text-[10px] font-bold uppercase text-emerald-700 dark:text-emerald-400">Blood Pressure</span>
                    <span class="font-heading font-black text-xl text-emerald-800 dark:text-emerald-200 mt-1 block"><?= e($log['vitals_bp'] ?: 'N/A') ?></span>
                </div>
                <div class="p-3.5 rounded-2xl bg-blue-50 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800/40 text-center">
                    <span class="block text-[10px] font-bold uppercase text-blue-700 dark:text-blue-400">Weight</span>
                    <span class="font-heading font-black text-xl text-blue-800 dark:text-blue-200 mt-1 block"><?= e($log['vitals_weight_kg'] ? $log['vitals_weight_kg'] . ' kg' : 'N/A') ?></span>
                </div>
                <div class="p-3.5 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/40 text-center">
                    <span class="block text-[10px] font-bold uppercase text-amber-700 dark:text-amber-400">Temperature</span>
                    <span class="font-heading font-black text-xl text-amber-800 dark:text-amber-200 mt-1 block"><?= e($log['vitals_temp_c'] ? $log['vitals_temp_c'] . ' °C' : 'N/A') ?></span>
                </div>
                <div class="p-3.5 rounded-2xl bg-purple-50 dark:bg-purple-950/30 border border-purple-200 dark:border-purple-800/40 text-center">
                    <span class="block text-[10px] font-bold uppercase text-purple-700 dark:text-purple-400">Blood Sugar</span>
                    <span class="font-heading font-black text-xl text-purple-800 dark:text-purple-200 mt-1 block"><?= e($log['vitals_blood_sugar'] ?: 'N/A') ?></span>
                </div>
            </div>

            <div class="space-y-3 text-xs">
                <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800/60">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Services Rendered</span>
                    <p class="font-bold text-slate-900 dark:text-white"><?= e($log['services_rendered']) ?></p>
                </div>

                <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800/60">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Clinical Findings & Health Observations</span>
                    <p class="text-slate-800 dark:text-slate-200 leading-relaxed"><?= nl2br(e($log['health_notes'])) ?></p>
                </div>

                <?php if ($log['follow_up_needed']): ?>
                    <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/40">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-amber-800 dark:text-amber-300 mb-1">
                            <i class="fa-solid fa-clock mr-1"></i> Follow-up Required on <?= date('F d, Y', strtotime($log['follow_up_date'])) ?>
                        </span>
                        <p class="text-slate-800 dark:text-slate-200 font-medium"><?= e($log['follow_up_reason']) ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Haversine GPS Verification & Map -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 border border-slate-200 dark:border-slate-800 shadow-md space-y-4 flex flex-col justify-between">
            <div class="space-y-3">
                <h3 class="font-heading font-black text-sm uppercase tracking-wider text-slate-900 dark:text-white flex items-center">
                    <i class="fa-solid fa-satellite-dish text-emerald-600 mr-2"></i> Geolocation Audit
                </h3>

                <!-- Distance badge -->
                <div class="p-3.5 rounded-2xl <?= $log['geo_verified'] ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800' : 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800' ?> border text-xs">
                    <div class="flex items-center justify-between font-bold">
                        <span>Haversine Distance:</span>
                        <span class="font-mono text-sm"><?= $distanceMeters !== null ? number_format($distanceMeters, 1) . ' m' : 'Household Unpinned' ?></span>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-1">
                        <?= $log['geo_verified'] ? '✓ Within allowable 300-meter sector perimeter.' : '⚠ Outside verified sector boundary.' ?>
                    </p>
                </div>

                <!-- Leaflet Verification Map -->
                <?php if ($log['latitude'] && $log['longitude']): ?>
                    <div id="audit_map" class="w-full h-52 rounded-2xl overflow-hidden border border-slate-200 dark:border-slate-800 shadow-inner z-0"></div>
                <?php endif; ?>

                <div class="text-[11px] font-mono text-slate-400 space-y-1">
                    <p>Visit GPS: <?= e($log['latitude']) ?>, <?= e($log['longitude']) ?></p>
                    <?php if ($log['hh_latitude']): ?>
                        <p>House GPS: <?= e($log['hh_latitude']) ?>, <?= e($log['hh_longitude']) ?></p>
                    <?php endif; ?>
                    <p>Reported Accuracy: ±<?= e($log['accuracy_meters'] ?? '4.0') ?> meters</p>
                </div>
            </div>

            <!-- Link to Resident & Household -->
            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 text-xs space-y-1">
                <span class="text-[10px] uppercase font-bold text-slate-400">Target Profile</span>
                <p class="font-bold text-slate-900 dark:text-white"><?= e($log['first_name'] . ' ' . $log['last_name']) ?></p>
                <p class="text-slate-500"><?= e($log['purok']) ?> (<?= e($log['household_number']) ?>)</p>
            </div>
        </div>
    </div>
</div>

<?php if ($log['latitude'] && $log['longitude']): ?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const visitLat = <?= (float)$log['latitude'] ?>;
        const visitLon = <?= (float)$log['longitude'] ?>;
        const map = L.map('audit_map').setView([visitLat, visitLon], 17);

        if (window.BhwmsMaps) {
            window.BhwmsMaps.attachBaseLayers(map, { defaultLayer: 'hybrid' });
        } else {
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);
        }

        // Visit Check-in marker
        const visitMarker = L.marker([visitLat, visitLon]).addTo(map)
            .bindPopup('<b>Field Check-In Point</b><br><?= addslashes(e($log['services_rendered'])) ?><br>Accuracy: ±<?= e($log['accuracy_meters']) ?>m<br><a href="https://www.google.com/maps/dir/?api=1&destination=' + visitLat.toFixed(7) + ',' + visitLon.toFixed(7) + '" target="_blank" rel="noopener" style="color:#0284c7;font-weight:bold;">Navigate via Google Maps &rarr;</a>');

        <?php if ($log['hh_latitude'] && $log['hh_longitude']): ?>
            const houseLat = <?= (float)$log['hh_latitude'] ?>;
            const houseLon = <?= (float)$log['hh_longitude'] ?>;

            // Household marker
            const houseMarker = L.circleMarker([houseLat, houseLon], {
                radius: 8,
                fillColor: '#0038a8',
                color: '#ffffff',
                weight: 2,
                opacity: 1,
                fillOpacity: 0.8
            }).addTo(map).bindPopup('<b>Registered Household</b><br><?= addslashes(e($log['head_name'])) ?><br><?= addslashes(e($log['household_number'])) ?>');

            // 300m threshold boundary circle
            L.circle([houseLat, houseLon], {
                radius: 300,
                color: '<?= $log['geo_verified'] ? '#10b981' : '#f43f5e' ?>',
                fillColor: '<?= $log['geo_verified'] ? '#10b981' : '#f43f5e' ?>',
                fillOpacity: 0.1,
                weight: 1
            }).addTo(map);

            // Connect with dashed line
            L.polyline([[visitLat, visitLon], [houseLat, houseLon]], {
                color: '#64748b',
                dashArray: '4, 4'
            }).addTo(map);

            const group = new L.featureGroup([visitMarker, houseMarker]);
            map.fitBounds(group.getBounds().pad(0.3));
        <?php else: ?>
            visitMarker.openPopup();
        <?php endif; ?>
    });
</script>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>

