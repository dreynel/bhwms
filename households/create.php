<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

$pdo = get_db_connection();
$currentUser = current_user();
$isBhw = has_role('bhw') && !has_role(['admin', 'captain', 'secretary', 'health_officer']);
$assignedZones = $isBhw ? get_bhw_assigned_zones() : [];
$canProfile = !$isBhw || !empty($assignedZones);

// For BHWs, restrict selection strictly to their assigned zone(s).
$zones = ($isBhw && !empty($assignedZones)) ? $assignedZones : get_zones();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        die('Invalid CSRF token.');
    }

    if ($isBhw && empty($assignedZones)) {
        die('Unauthorized: You do not have an assigned Sitio/Zone. Contact the Barangay Captain.');
    }

    $householdNumber = trim($_POST['household_number'] ?? '');
    $purok = trim($_POST['purok'] ?? '');
    $addressDetails = trim($_POST['address_details'] ?? '');
    $waterSource = trim($_POST['water_source'] ?? 'Level II - Communal Faucet');
    $sanitaryToilet = trim($_POST['sanitary_toilet'] ?? 'Water-sealed Sanitary Toilet');
    $incomeBracket = trim($_POST['income_bracket'] ?? 'Low-Income / NTHP');
    $latitude = !empty($_POST['latitude']) ? (float)$_POST['latitude'] : null;
    $longitude = !empty($_POST['longitude']) ? (float)$_POST['longitude'] : null;
    $createdBy = $currentUser['id'];

    if (empty($householdNumber) || empty($purok)) {
        $error = 'Please fill in all required fields (Household # and Zone).';
    } elseif ($isBhw && !in_array($purok, $assignedZones)) {
        $error = 'You are only authorized to register households in your assigned zone: ' . implode(', ', $assignedZones);
    } else {
        // Check uniqueness
        $stmtCheck = $pdo->prepare("SELECT id FROM households WHERE household_number = :hh_num");
        $stmtCheck->execute(['hh_num' => $householdNumber]);
        if ($stmtCheck->fetch()) {
            $error = "Household number '{$householdNumber}' is already registered.";
        } else {
            $headName = 'Pending Head Assignment';
            $stmtInsert = $pdo->prepare("
                INSERT INTO households 
                (household_number, head_name, purok, barangay, municipality, province, address_details, water_source, sanitary_toilet, income_bracket, latitude, longitude, created_by, created_at, updated_at)
                VALUES
                (:hh_num, :head, :purok, 'Pasil', 'New Lucena', 'Iloilo', :addr, :water, :toilet, :income, :lat, :lon, :uid, NOW(), NOW())
            ");
            $stmtInsert->execute([
                'hh_num' => $householdNumber,
                'head' => $headName,
                'purok' => $purok,
                'addr' => $addressDetails,
                'water' => $waterSource,
                'toilet' => $sanitaryToilet,
                'income' => $incomeBracket,
                'lat' => $latitude,
                'lon' => $longitude,
                'uid' => $createdBy
            ]);

            $newHhId = (int)$pdo->lastInsertId();
            log_audit('CREATE_HOUSEHOLD', 'households', $newHhId, "Registered household {$householdNumber} in {$purok}");

            set_flash('success', "Household {$householdNumber} created with GPS pin! Step 2: Now add residents and designate the Household Head.");
            redirect('residents/create.php?household_id=' . $newHhId . '&new_hh=1');
        }
    }
}

define('PAGE_TITLE', 'Register Household');
define('ACTIVE_NAV', 'households');

include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="font-heading text-2xl font-black text-slate-900 dark:text-white">Register Household Profile</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Barangay Pasil Central Health Registry &bull; BHW Field Profiling</p>
        </div>
        <a href="<?= base_url('households/index.php') ?>" class="px-4 py-2 bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 rounded-xl text-xs font-bold hover:bg-slate-300 dark:hover:bg-slate-700 transition">
            &larr; Back to Registry
        </a>
    </div>

    <!-- Process Workflow Stepper Banner -->
    <div class="bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
        <div class="flex items-center space-x-3">
            <span class="w-8 h-8 rounded-full bg-emerald-600 text-white font-bold flex items-center justify-center text-xs shadow-sm flex-shrink-0">1</span>
            <div>
                <h4 class="font-bold text-xs text-emerald-950 dark:text-emerald-200 mb-0">Step 1: Household Structure & Geolocation Pin</h4>
                <p class="text-[11px] text-emerald-800 dark:text-emerald-400 mb-0">Save the dwelling and GPS coordinates first. Next, you will profile all family members living here.</p>
            </div>
        </div>
        <div class="text-xs">
            <span class="px-2.5 py-1 rounded-full font-bold <?= $isBhw ? 'bg-emerald-200/80 text-emerald-900' : 'bg-slate-200 text-slate-800' ?>">
                <i class="fa-solid fa-map-location-dot me-1"></i>
                <?= $isBhw ? 'Assigned: ' . e(implode(', ', $assignedZones)) : 'Full Barangay Jurisdiction' ?>
            </span>
        </div>
    </div>

    <?php if ($isBhw && empty($assignedZones)): ?>
        <div class="p-6 rounded-3xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-amber-900 dark:text-amber-200 space-y-3">
            <div class="flex items-center space-x-3">
                <i class="fa-solid fa-triangle-exclamation text-3xl text-amber-600"></i>
                <div>
                    <h3 class="font-bold text-base mb-0">Zone Assignment Required</h3>
                    <p class="text-xs text-amber-800 dark:text-amber-300 mt-1">
                        You are logged in as a Barangay Health Worker (BHW) but do not currently have an assigned Sitio/Zone. BHWs can only profile households and residents in their assigned Sitio.
                    </p>
                </div>
            </div>
            <p class="text-xs font-medium">Please coordinate with the Barangay Captain or Administrator to have your Sitio assignment configured.</p>
            <div>
                <a href="<?= base_url('households/index.php') ?>" class="btn btn-secondary text-xs font-bold">Return to Registry</a>
            </div>
        </div>
    <?php else: ?>

        <?php if ($error): ?>
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-xs font-semibold">
                <i class="fa-solid fa-circle-exclamation mr-1.5 text-rose-500"></i> <?= e($error) ?>
            </div>
        <?php endif; ?>

        <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 sm:p-8 border border-slate-200 dark:border-slate-800 shadow-xl">
            <form method="POST" action="create.php" class="space-y-4 text-xs">
                <?= csrf_field() ?>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Household Control Number *</label>
                        <input type="text" name="household_number" value="<?= e($_POST['household_number'] ?? 'HH-PAS-' . date('ymd-His')) ?>" required class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl font-mono text-slate-900 dark:text-white focus:outline-none focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Zone / Sitio Assignment *</label>
                        <select name="purok" required class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:border-emerald-500">
                            <?php foreach ($zones as $z): ?>
                                <option value="<?= e($z) ?>" <?= (isset($_POST['purok']) && $_POST['purok'] === $z) ? 'selected' : '' ?>><?= e($z) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($isBhw): ?>
                            <span class="text-[10px] text-emerald-600 font-medium mt-1 block">Scoped to your active BHW assignment</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/40 flex items-start space-x-3">
                    <div class="w-8 h-8 rounded-xl bg-amber-100 dark:bg-amber-900/60 text-amber-700 dark:text-amber-300 flex items-center justify-center flex-shrink-0 mt-0.5">
                        <i class="fa-solid fa-crown text-sm"></i>
                    </div>
                    <div>
                        <h4 class="font-bold text-xs text-amber-950 dark:text-amber-200 mb-0.5">Household Head Designation</h4>
                        <p class="text-[11px] text-amber-800 dark:text-amber-400 mb-0">
                            The Household Head is assigned during resident entry and clinical profiling. Once this physical dwelling structure and GPS coordinates are saved, you will immediately proceed to profile its residents and designate the head of family.
                        </p>
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Street Address / Landmark Details</label>
                    <input type="text" name="address_details" value="<?= e($_POST['address_details'] ?? '') ?>" placeholder="e.g. Near Sitio Chapel, Beside Mango Tree" class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:border-emerald-500">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Primary Water Source</label>
                        <select name="water_source" class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:border-emerald-500">
                            <option value="Level III - Waterworks System">Level III - Waterworks System</option>
                            <option value="Level II - Communal Faucet" selected>Level II - Communal Faucet</option>
                            <option value="Level I - Protected Well">Level I - Protected Well</option>
                            <option value="Unprotected Well / Spring">Unprotected Well / Spring</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Sanitary Toilet Facility</label>
                        <select name="sanitary_toilet" class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:border-emerald-500">
                            <option value="Water-sealed Sanitary Toilet" selected>Water-sealed Sanitary Toilet</option>
                            <option value="Pour Flush Toilet">Pour Flush Toilet</option>
                            <option value="Pit Latrine">Pit Latrine</option>
                            <option value="No Toilet Facility">No Toilet Facility</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Socioeconomic Bracket</label>
                        <select name="income_bracket" class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:border-emerald-500">
                            <option value="Low-Income / NTHP" selected>Low-Income / NTHP</option>
                            <option value="4Ps Beneficiary">4Ps Beneficiary</option>
                            <option value="Middle Class">Middle Class</option>
                            <option value="Upper Class">Upper Class</option>
                        </select>
                    </div>
                </div>

                <!-- Geolocation Coordinates -->
                <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <h4 class="font-bold text-xs text-emerald-900 dark:text-emerald-200 flex items-center">
                                <i class="fa-solid fa-map-pin text-emerald-600 mr-2"></i> Household Geolocation Pin
                            </h4>
                            <p class="text-[11px] text-emerald-700 dark:text-emerald-400">Used for field visit verification & distance auditing</p>
                        </div>
                        <button type="button" onclick="acquireCurrentLocation()" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs flex items-center space-x-1.5 shadow-sm">
                            <i class="fa-solid fa-crosshairs"></i>
                            <span>Detect GPS</span>
                        </button>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Latitude</label>
                            <input type="number" step="0.0000001" id="hh_lat" name="latitude" value="<?= e($_POST['latitude'] ?? '10.8875000') ?>" class="w-full p-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl font-mono text-slate-900 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Longitude</label>
                            <input type="number" step="0.0000001" id="hh_lon" name="longitude" value="<?= e($_POST['longitude'] ?? '122.6108000') ?>" class="w-full p-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl font-mono text-slate-900 dark:text-white">
                        </div>
                    </div>
                    <div id="hh_map_picker" style="height: 260px; width: 100%; border-radius: 0.75rem; border: 1px solid #cbd5e1; margin-top: 0.5rem; z-index: 1;"></div>
                    <p id="geo_status" class="text-[11px] text-emerald-700 dark:text-emerald-400 font-medium"></p>
                </div>

                <div class="pt-4 flex items-center justify-between">
                    <span class="text-xs text-slate-500">
                        <i class="fa-solid fa-arrow-right text-emerald-600 me-1"></i> Saving will take you directly to <strong>Step 2: Profile Residents</strong>
                    </span>
                    <div class="flex items-center space-x-3">
                        <a href="<?= base_url('households/index.php') ?>" class="px-5 py-2.5 rounded-xl bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold hover:bg-slate-300 transition">Cancel</a>
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-black shadow-lg shadow-emerald-700/20 transition flex items-center space-x-1.5">
                            <span>Save & Proceed to Residents</span>
                            <i class="fa-solid fa-arrow-right"></i>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<script>
    let hhMap = null;
    let hhMarker = null;
    let hhAccuracyCircle = null;

    function initHhMapPicker() {
        const latInput = document.getElementById('hh_lat');
        const lonInput = document.getElementById('hh_lon');
        if (!latInput || !lonInput) return;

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
