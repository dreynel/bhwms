<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

$pdo = get_db_connection();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM households WHERE id = :id LIMIT 1");
$stmt->execute(['id' => $id]);
$household = $stmt->fetch();

if (!$household) {
    set_flash('error', 'Household not found.');
    redirect('households/index.php');
}

$currentUser = current_user();
$isBhw = has_role('bhw') && !has_role(['admin', 'captain', 'secretary', 'health_officer']);
$assignedZones = $isBhw ? get_bhw_assigned_zones() : [];

if ($isBhw && !in_array($household['purok'], $assignedZones)) {
    set_flash('error', 'Unauthorized: You are only permitted to edit households in your assigned zone: ' . implode(', ', $assignedZones));
    redirect('households/index.php');
}

$zones = ($isBhw && !empty($assignedZones)) ? $assignedZones : get_zones();
$error = '';

// Fetch registered residents in this household
$stmtResidents = $pdo->prepare("SELECT id, first_name, middle_name, last_name, suffix, is_head FROM residents WHERE household_id = ? ORDER BY is_head DESC, first_name ASC");
$stmtResidents->execute([$id]);
$members = $stmtResidents->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        die('Invalid CSRF token.');
    }

    $householdNumber = trim($_POST['household_number'] ?? '');
    $purok = trim($_POST['purok'] ?? '');
    $addressDetails = trim($_POST['address_details'] ?? '');
    $waterSource = trim($_POST['water_source'] ?? '');
    $sanitaryToilet = trim($_POST['sanitary_toilet'] ?? '');
    $incomeBracket = trim($_POST['income_bracket'] ?? '');
    $latitude = !empty($_POST['latitude']) ? (float)$_POST['latitude'] : null;
    $longitude = !empty($_POST['longitude']) ? (float)$_POST['longitude'] : null;

    $headResidentId = (int)($_POST['head_resident_id'] ?? 0);
    $headName = $household['head_name'];

    if (!empty($members) && $headResidentId > 0) {
        $pdo->prepare("UPDATE residents SET is_head = 0 WHERE household_id = ?")->execute([$id]);
        $pdo->prepare("UPDATE residents SET is_head = 1 WHERE id = ?")->execute([$headResidentId]);
        $headRes = $pdo->prepare("SELECT first_name, middle_name, last_name, suffix FROM residents WHERE id = ?");
        $headRes->execute([$headResidentId]);
        $hr = $headRes->fetch(PDO::FETCH_ASSOC);
        if ($hr) {
            $headName = trim($hr['first_name'] . ' ' . ($hr['middle_name'] ? $hr['middle_name'] . ' ' : '') . $hr['last_name'] . ($hr['suffix'] ? ' ' . $hr['suffix'] : ''));
        }
    } elseif (empty($members)) {
        $headName = 'Pending Head Assignment';
    }

    if (empty($householdNumber) || empty($purok)) {
        $error = 'Please fill in all required fields.';
    } else {
        // Check uniqueness excluding self
        $stmtCheck = $pdo->prepare("SELECT id FROM households WHERE household_number = :hh_num AND id != :id");
        $stmtCheck->execute(['hh_num' => $householdNumber, 'id' => $id]);
        if ($stmtCheck->fetch()) {
            $error = "Household number '{$householdNumber}' is already in use by another record.";
        } else {
            $stmtUpdate = $pdo->prepare("
                UPDATE households 
                SET household_number = :hh_num,
                    head_name = :head,
                    purok = :purok,
                    address_details = :addr,
                    water_source = :water,
                    sanitary_toilet = :toilet,
                    income_bracket = :income,
                    latitude = :lat,
                    longitude = :lon,
                    updated_at = NOW()
                WHERE id = :id
            ");
            $stmtUpdate->execute([
                'hh_num' => $householdNumber,
                'head' => $headName,
                'purok' => $purok,
                'addr' => $addressDetails,
                'water' => $waterSource,
                'toilet' => $sanitaryToilet,
                'income' => $incomeBracket,
                'lat' => $latitude,
                'lon' => $longitude,
                'id' => $id
            ]);

            set_flash('success', 'Household ' . $householdNumber . ' updated successfully!');
            redirect('households/show.php?id=' . $id);
        }
    }
}

define('PAGE_TITLE', 'Edit Household ' . $household['household_number']);
define('ACTIVE_NAV', 'households');

include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="font-heading text-2xl font-black text-slate-900 dark:text-white">Edit Household Profile</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Control # <?= e($household['household_number']) ?></p>
        </div>
        <a href="<?= base_url('households/show.php?id=' . $id) ?>" class="px-4 py-2 bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 rounded-xl text-xs font-bold hover:bg-slate-300 transition">
            &larr; Back to Details
        </a>
    </div>

    <?php if ($error): ?>
        <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-xs font-semibold">
            <i class="fa-solid fa-circle-exclamation mr-1.5 text-rose-500"></i> <?= e($error) ?>
        </div>
    <?php endif; ?>

    <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 sm:p-8 border border-slate-200 dark:border-slate-800 shadow-xl">
        <form method="POST" action="edit.php?id=<?= $id ?>" class="space-y-4 text-xs">
            <?= csrf_field() ?>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Household Control Number *</label>
                    <input type="text" name="household_number" value="<?= e($household['household_number']) ?>" required class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl font-mono text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Zone / Sitio Assignment *</label>
                    <select name="purok" required class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                        <?php foreach ($zones as $z): ?>
                            <option value="<?= e($z) ?>" <?= $household['purok'] === $z ? 'selected' : '' ?>><?= e($z) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <?php if (empty($members)): ?>
                <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/40 flex items-start space-x-3 text-xs text-amber-900 dark:text-amber-200">
                    <div class="w-8 h-8 rounded-xl bg-amber-100 dark:bg-amber-900/60 text-amber-700 dark:text-amber-300 flex items-center justify-center flex-shrink-0 mt-0.5">
                        <i class="fa-solid fa-crown text-sm"></i>
                    </div>
                    <div>
                        <h4 class="font-bold text-xs text-amber-950 dark:text-amber-200 mb-0.5">No Registered Residents Yet</h4>
                        <p class="text-[11px] text-amber-800 dark:text-amber-400 mb-0">
                            Household Head is assigned when entering and profiling residents. Once saved, add family members to select the designated head.
                        </p>
                    </div>
                </div>
            <?php else: ?>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Designated Head of Household</label>
                    <select name="head_resident_id" class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white font-medium">
                        <?php foreach ($members as $m): ?>
                            <?php 
                                $mName = trim($m['first_name'] . ' ' . ($m['middle_name'] ? $m['middle_name'] . ' ' : '') . $m['last_name'] . ($m['suffix'] ? ' ' . $m['suffix'] : ''));
                            ?>
                            <option value="<?= $m['id'] ?>" <?= $m['is_head'] ? 'selected' : '' ?>>
                                <?= e($mName) ?> <?= $m['is_head'] ? '★ (Current Head)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="text-[10px] text-slate-400 mt-1 block">Selected family member is designated as the official household head</span>
                </div>
            <?php endif; ?>

            <div>
                <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Street Address / Landmark Details</label>
                <input type="text" name="address_details" value="<?= e($household['address_details']) ?>" class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Primary Water Source</label>
                    <select name="water_source" class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                        <option value="Level III - Waterworks System" <?= $household['water_source'] === 'Level III - Waterworks System' ? 'selected' : '' ?>>Level III - Waterworks System</option>
                        <option value="Level II - Communal Faucet" <?= $household['water_source'] === 'Level II - Communal Faucet' ? 'selected' : '' ?>>Level II - Communal Faucet</option>
                        <option value="Level I - Protected Well" <?= $household['water_source'] === 'Level I - Protected Well' ? 'selected' : '' ?>>Level I - Protected Well</option>
                        <option value="Unprotected Well / Spring" <?= $household['water_source'] === 'Unprotected Well / Spring' ? 'selected' : '' ?>>Unprotected Well / Spring</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Sanitary Toilet Facility</label>
                    <select name="sanitary_toilet" class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                        <option value="Water-sealed Sanitary Toilet" <?= $household['sanitary_toilet'] === 'Water-sealed Sanitary Toilet' ? 'selected' : '' ?>>Water-sealed Sanitary Toilet</option>
                        <option value="Pour Flush Toilet" <?= $household['sanitary_toilet'] === 'Pour Flush Toilet' ? 'selected' : '' ?>>Pour Flush Toilet</option>
                        <option value="Pit Latrine" <?= $household['sanitary_toilet'] === 'Pit Latrine' ? 'selected' : '' ?>>Pit Latrine</option>
                        <option value="No Toilet Facility" <?= $household['sanitary_toilet'] === 'No Toilet Facility' ? 'selected' : '' ?>>No Toilet Facility</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Socioeconomic Bracket</label>
                    <select name="income_bracket" class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white">
                        <option value="Low-Income / NTHP" <?= $household['income_bracket'] === 'Low-Income / NTHP' ? 'selected' : '' ?>>Low-Income / NTHP</option>
                        <option value="4Ps Beneficiary" <?= $household['income_bracket'] === '4Ps Beneficiary' ? 'selected' : '' ?>>4Ps Beneficiary</option>
                        <option value="Middle Class" <?= $household['income_bracket'] === 'Middle Class' ? 'selected' : '' ?>>Middle Class</option>
                        <option value="Upper Class" <?= $household['income_bracket'] === 'Upper Class' ? 'selected' : '' ?>>Upper Class</option>
                    </select>
                </div>
            </div>

            <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <h4 class="font-bold text-xs text-emerald-900 dark:text-emerald-200 flex items-center">
                            <i class="fa-solid fa-map-pin text-emerald-600 mr-2"></i> Household Geolocation Pin
                        </h4>
                        <p class="text-[11px] text-emerald-700 dark:text-emerald-400">Used for field visit verification & distance auditing</p>
                    </div>
                    <button type="button" onclick="acquireCurrentLocation()" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs flex items-center space-x-1.5">
                        <i class="fa-solid fa-crosshairs"></i>
                        <span>Detect GPS</span>
                    </button>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Latitude</label>
                        <input type="number" step="0.0000001" id="hh_lat" name="latitude" value="<?= e($household['latitude'] ?? '') ?>" class="w-full p-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl font-mono text-slate-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Longitude</label>
                        <input type="number" step="0.0000001" id="hh_lon" name="longitude" value="<?= e($household['longitude'] ?? '') ?>" class="w-full p-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl font-mono text-slate-900 dark:text-white">
                    </div>
                </div>
                <div id="hh_map_picker" style="height: 260px; width: 100%; border-radius: 0.75rem; border: 1px solid #cbd5e1; margin-top: 0.5rem; z-index: 1;"></div>
                <p id="geo_status" class="text-[11px] text-emerald-700 dark:text-emerald-400 font-medium"></p>
            </div>

            <div class="pt-4 flex items-center justify-end space-x-3">
                <a href="<?= base_url('households/show.php?id=' . $id) ?>" class="px-5 py-2.5 rounded-xl bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold hover:bg-slate-300 transition">Cancel</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-black shadow-lg shadow-emerald-700/20 transition">Update Household Profile</button>
            </div>
        </form>
    </div>
</div>

<script>
    let hhMap = null;
    let hhMarker = null;
    let hhAccuracyCircle = null;

    function initHhMapPicker() {
        const latInput = document.getElementById('hh_lat');
        const lonInput = document.getElementById('hh_lon');
        let initialLat = parseFloat(latInput.value) || 10.8875000;
        let initialLon = parseFloat(lonInput.value) || 122.6108000;

        if (window.L && document.getElementById('hh_map_picker')) {
            hhMap = L.map('hh_map_picker').setView([initialLat, initialLon], 17);
            if (window.BhwmsMaps) {
                window.BhwmsMaps.attachBaseLayers(hhMap, { defaultLayer: 'hybrid' });
            } else {
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap | BHWMS'
                }).addTo(hhMap);
            }

            hhMarker = L.marker([initialLat, initialLon], { draggable: true }).addTo(hhMap);
            hhMarker.bindPopup('<strong>Household Residence Pin</strong><br>Drag pin or click rooftop on Satellite view.').openPopup();

            hhMarker.on('dragend', function (e) {
                const pos = e.target.getLatLng();
                latInput.value = pos.lat.toFixed(7);
                lonInput.value = pos.lng.toFixed(7);
                if (hhAccuracyCircle && hhMap.hasLayer(hhAccuracyCircle)) {
                    hhMap.removeLayer(hhAccuracyCircle);
                    hhAccuracyCircle = null;
                }
            });

            hhMap.on('click', function (e) {
                hhMarker.setLatLng(e.latlng);
                latInput.value = e.latlng.lat.toFixed(7);
                lonInput.value = e.latlng.lng.toFixed(7);
                if (hhAccuracyCircle && hhMap.hasLayer(hhAccuracyCircle)) {
                    hhMap.removeLayer(hhAccuracyCircle);
                    hhAccuracyCircle = null;
                }
            });
        }
    }

    function acquireCurrentLocation() {
        const status = document.getElementById('geo_status');
        if (!navigator.geolocation) {
            status.innerText = 'Geolocation is not supported by your browser.';
            return;
        }
        status.innerText = 'Locking high-accuracy GPS (sampling up to 6s)...';

        const onSuccess = (position) => {
            const lat = position.coords.latitude;
            const lon = position.coords.longitude;
            const acc = position.coords.accuracy;
            document.getElementById('hh_lat').value = lat.toFixed(7);
            document.getElementById('hh_lon').value = lon.toFixed(7);
            status.innerText = 'Coordinates detected with ±' + acc.toFixed(1) + 'm accuracy.' + (acc > 25 ? ' Drag pin onto the rooftop if needed.' : '');
            if (hhMap && hhMarker) {
                hhMap.setView([lat, lon], acc <= 25 ? 18 : 17);
                hhMarker.setLatLng([lat, lon]);
                if (window.BhwmsMaps) {
                    hhAccuracyCircle = window.BhwmsMaps.renderAccuracyCircle(hhMap, lat, lon, acc, hhAccuracyCircle);
                }
            }
        };

        const onError = (err) => {
            status.innerText = 'Could not acquire GPS: ' + err.message;
        };

        if (window.BhwmsMaps) {
            window.BhwmsMaps.acquireHighAccuracyGps(onSuccess, onError, { targetAccuracyMeters: 15, maxWaitMs: 6000 });
        } else {
            navigator.geolocation.getCurrentPosition(onSuccess, onError, { enableHighAccuracy: true, timeout: 8000 });
        }
    }

    document.addEventListener('DOMContentLoaded', initHhMapPicker);
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

