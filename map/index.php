<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

define('PAGE_TITLE', 'Restricted GPS Map');
define('ACTIVE_NAV', 'map');

$pdo = get_db_connection();
$zones = get_zones();

$zoneFilter = trim($_GET['purok'] ?? '');
$bhwFilter = (int)($_GET['bhw_id'] ?? 0);
$dateFilter = trim($_GET['date'] ?? '');

// Fetch visit logs with coordinates
$sqlLogs = "
    SELECT vl.*, r.first_name, r.last_name, h.household_number, h.purok, u.name AS bhw_name
    FROM visit_logs vl
    JOIN residents r ON vl.resident_id = r.id
    JOIN households h ON r.household_id = h.id
    JOIN users u ON vl.bhw_user_id = u.id
    WHERE vl.latitude IS NOT NULL AND vl.longitude IS NOT NULL
";
$paramsLogs = [];

if ($zoneFilter !== '') {
    $sqlLogs .= " AND h.purok = :purok";
    $paramsLogs['purok'] = $zoneFilter;
}

if ($bhwFilter > 0) {
    $sqlLogs .= " AND vl.bhw_user_id = :bhw";
    $paramsLogs['bhw'] = $bhwFilter;
}

if ($dateFilter !== '') {
    $sqlLogs .= " AND DATE(vl.captured_at) = :date";
    $paramsLogs['date'] = $dateFilter;
}

$sqlLogs .= " ORDER BY vl.captured_at DESC";
$stmtLogs = $pdo->prepare($sqlLogs);
$stmtLogs->execute($paramsLogs);
$visitLogs = $stmtLogs->fetchAll();

// Fetch households with coordinates
$sqlHh = "SELECT id, household_number, head_name, purok, latitude, longitude FROM households WHERE latitude IS NOT NULL AND longitude IS NOT NULL";
if ($zoneFilter !== '') {
    $sqlHh .= " AND purok = " . $pdo->quote($zoneFilter);
}
$households = $pdo->query($sqlHh)->fetchAll();

// Health workers for filter
$bhws = $pdo->query("SELECT id, name FROM users WHERE role = 'bhw' AND is_active = 1 ORDER BY name")->fetchAll();

// Center coordinates: Pasil, New Lucena (10.8875, 122.6108)
$centerLat = 10.8875;
$centerLon = 122.6108;
if (!empty($visitLogs)) {
    $centerLat = (float)$visitLogs[0]['latitude'];
    $centerLon = (float)$visitLogs[0]['longitude'];
} elseif (!empty($households)) {
    $centerLat = (float)$households[0]['latitude'];
    $centerLon = (float)$households[0]['longitude'];
}

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="font-heading text-2xl font-black text-slate-900 dark:text-white">Restricted Barangay Geolocation Map</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Specific Objective 4: Audited Spatial Verification of Healthcare Deliveries</p>
        </div>
        <div class="flex items-center space-x-2 text-xs font-bold">
            <span class="flex items-center text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/60 px-3 py-1.5 rounded-xl border border-emerald-200 dark:border-emerald-800">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 mr-2 animate-pulse"></span>
                <?= count($visitLogs) ?> Check-in Points
            </span>
            <span class="flex items-center text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-950/60 px-3 py-1.5 rounded-xl border border-blue-200 dark:border-blue-800">
                <i class="fa-solid fa-house-chimney mr-1.5"></i>
                <?= count($households) ?> Households Pinned
            </span>
            <a href="<?= base_url('map/my_location.php') ?>" class="flex items-center text-emerald-800 bg-emerald-100 dark:bg-emerald-900/60 px-3.5 py-1.5 rounded-xl border border-emerald-300 font-bold hover:bg-emerald-200 transition text-decoration-none">
                <i class="fa-solid fa-location-crosshairs mr-1.5"></i>
                Map My Residence Pin
            </a>
        </div>
    </div>

    <!-- Free Satellite Hybrid & GPS Map Status Strip -->
    <div class="bg-white dark:bg-slate-900 p-3 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
        <div class="flex items-center space-x-2.5">
            <div class="w-7 h-7 rounded-lg bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold">
                <i class="fa-solid fa-satellite text-emerald-700"></i>
            </div>
            <div>
                <span class="font-bold text-slate-800 dark:text-white">Geolocation Map Engine:</span>
                <span class="text-slate-500 text-[11px] ml-1">Leaflet + Esri Satellite Hybrid &amp; OpenStreetMap</span>
                <span class="ml-2 px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-800 border border-emerald-300 text-[10px] font-bold">Active (No Billing Required)</span>
            </div>
        </div>
        <div class="text-[11px] text-slate-400">
            Use the top-right layer switcher to toggle Satellite Hybrid / Street view
        </div>
    </div>

    <!-- Filters Bar -->
    <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-md">
        <form method="GET" action="index.php" class="grid grid-cols-1 sm:grid-cols-4 gap-3 text-xs">
            <div>
                <select name="purok" class="w-full p-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                    <option value="">All Zones / Sitios</option>
                    <?php foreach ($zones as $z): ?>
                        <option value="<?= e($z) ?>" <?= $zoneFilter === $z ? 'selected' : '' ?>><?= e($z) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <select name="bhw_id" class="w-full p-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                    <option value="">All Health Workers</option>
                    <?php foreach ($bhws as $b): ?>
                        <option value="<?= $b['id'] ?>" <?= $bhwFilter === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <input type="date" name="date" value="<?= e($dateFilter) ?>" class="w-full p-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
            </div>
            <div class="flex items-center space-x-2">
                <button type="submit" class="w-full py-2.5 bg-slate-800 hover:bg-slate-700 text-white font-semibold rounded-xl transition">
                    <i class="fa-solid fa-filter mr-1"></i> Apply Filters
                </button>
                <?php if ($zoneFilter !== '' || $bhwFilter > 0 || $dateFilter !== ''): ?>
                    <a href="index.php" class="px-3.5 py-2.5 bg-slate-100 dark:bg-slate-950 text-slate-600 dark:text-slate-400 hover:text-white rounded-xl border border-slate-200 dark:border-slate-800"><i class="fa-solid fa-rotate-left"></i></a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Map & Legend Container -->
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
        <!-- Interactive Map Frame -->
        <div class="lg:col-span-3 bg-white dark:bg-slate-900 rounded-3xl p-4 border border-slate-200 dark:border-slate-800 shadow-xl overflow-hidden relative">
            <div id="barangay_map" class="w-full h-[580px] rounded-2xl z-0"></div>
        </div>

        <!-- Map Sidebar & Activity Feeds -->
        <div class="space-y-4">
            <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-md space-y-3">
                <h3 class="font-heading font-black text-xs uppercase tracking-wider text-slate-900 dark:text-white flex items-center">
                    <i class="fa-solid fa-layer-group text-emerald-600 mr-2"></i> Map Legend
                </h3>
                <div class="space-y-2 text-xs">
                    <div class="flex items-center space-x-2.5">
                        <span class="w-3.5 h-3.5 rounded-full bg-emerald-500 border-2 border-white shadow-sm"></span>
                        <span class="text-slate-700 dark:text-slate-300 font-medium">Verified Field Check-In (&le; 300m)</span>
                    </div>
                    <div class="flex items-center space-x-2.5">
                        <span class="w-3.5 h-3.5 rounded-full bg-rose-500 border-2 border-white shadow-sm"></span>
                        <span class="text-slate-700 dark:text-slate-300 font-medium">Out-of-Bounds Check-In (&gt; 300m)</span>
                    </div>
                    <div class="flex items-center space-x-2.5">
                        <span class="w-3.5 h-3.5 rounded-full bg-blue-600 border-2 border-white shadow-sm"></span>
                        <span class="text-slate-700 dark:text-slate-300 font-medium">Registered Household Location</span>
                    </div>
                </div>
            </div>

            <!-- Feed of Pinned Logs -->
            <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-md space-y-3 max-h-[380px] overflow-y-auto">
                <h3 class="font-heading font-black text-xs uppercase tracking-wider text-slate-900 dark:text-white flex items-center justify-between">
                    <span>Recent Spatial Audits</span>
                    <span class="text-[10px] text-slate-400"><?= count($visitLogs) ?> entries</span>
                </h3>

                <div class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                    <?php if (empty($visitLogs)): ?>
                        <p class="py-4 text-center text-slate-400 italic">No check-in logs with GPS found.</p>
                    <?php else: ?>
                        <?php foreach (array_slice($visitLogs, 0, 8) as $vl): ?>
                            <div class="py-2.5 space-y-0.5 cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-800/40 p-1.5 rounded-xl transition" onclick="panToPoint(<?= (float)$vl['latitude'] ?>, <?= (float)$vl['longitude'] ?>)">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-slate-900 dark:text-white"><?= e($vl['first_name'] . ' ' . $vl['last_name']) ?></span>
                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-black uppercase <?= $vl['geo_verified'] ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' ?>">
                                        <?= $vl['geo_verified'] ? 'OK' : 'OUT' ?>
                                    </span>
                                </div>
                                <p class="text-[10px] text-slate-500"><?= e($vl['purok']) ?> &bull; <?= date('M d, H:i', strtotime($vl['captured_at'])) ?></p>
                                <p class="text-[10px] text-emerald-600 font-semibold truncate"><?= e($vl['services_rendered']) ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    let mapInstance = null;

    document.addEventListener('DOMContentLoaded', function() {
        const centerLat = <?= $centerLat ?>;
        const centerLon = <?= $centerLon ?>;

        mapInstance = L.map('barangay_map').setView([centerLat, centerLon], 16);

        if (window.BhwmsMaps) {
            window.BhwmsMaps.attachBaseLayers(mapInstance, { defaultLayer: 'hybrid' });
        } else {
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(mapInstance);
        }

        const markersGroup = L.featureGroup();

        // 1. Plot households (blue circle markers)
        <?php foreach ($households as $h): ?>
            L.circleMarker([<?= (float)$h['latitude'] ?>, <?= (float)$h['longitude'] ?>], {
                radius: 7,
                fillColor: '#0038a8',
                color: '#ffffff',
                weight: 2,
                opacity: 1,
                fillOpacity: 0.9
            }).addTo(markersGroup)
              .bindPopup('<b>Household: <?= addslashes(e($h['household_number'])) ?></b><br>Head: <?= addslashes(e($h['head_name'])) ?><br><?= addslashes(e($h['purok'])) ?><br><a href="https://www.google.com/maps/dir/?api=1&destination=<?= (float)$h['latitude'] ?>,<?= (float)$h['longitude'] ?>" target="_blank" rel="noopener" style="color:#0284c7;font-weight:bold;">Navigate via Google Maps &rarr;</a>');
        <?php endforeach; ?>

        // 2. Plot check-in visit logs (green or red markers)
        <?php foreach ($visitLogs as $vl): ?>
            L.circleMarker([<?= (float)$vl['latitude'] ?>, <?= (float)$vl['longitude'] ?>], {
                radius: 8,
                fillColor: '<?= $vl['geo_verified'] ? '#10b981' : '#f43f5e' ?>',
                color: '#ffffff',
                weight: 2,
                opacity: 1,
                fillOpacity: 0.95
            }).addTo(markersGroup)
              .bindPopup('<b>Check-In: <?= addslashes(e($vl['first_name'] . ' ' . $vl['last_name'])) ?></b><br>BHW: <?= addslashes(e($vl['bhw_name'])) ?><br>Services: <?= addslashes(e($vl['services_rendered'])) ?><br>Vitals BP: <?= e($vl['vitals_bp'] ?: 'N/A') ?><br>Date: <?= date('M d, Y h:i A', strtotime($vl['captured_at'])) ?><br><a href="<?= base_url('visit_logs/show.php?id=' . $vl['id']) ?>" style="color:#059669;font-weight:bold;">View Details &rarr;</a> &nbsp;|&nbsp; <a href="https://www.google.com/maps/dir/?api=1&destination=<?= (float)$vl['latitude'] ?>,<?= (float)$vl['longitude'] ?>" target="_blank" rel="noopener" style="color:#0284c7;font-weight:bold;">Navigate &rarr;</a>');
        <?php endforeach; ?>

        markersGroup.addTo(mapInstance);

        if (markersGroup.getLayers().length > 0) {
            mapInstance.fitBounds(markersGroup.getBounds().pad(0.15));
        }
    });

    function panToPoint(lat, lon) {
        if (mapInstance) {
            mapInstance.flyTo([lat, lon], 17, { animate: true, duration: 1.2 });
        }
    }
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

