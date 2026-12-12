<?php
/**
 * =====================================================================
 * My Residence Geolocation Mapping (Google Maps & GPS Pinning)
 * BHWMS - Barangay Health Worker Management System
 * =====================================================================
 * Allows logged-in residents and users to visually map where they live
 * in Barangay Pasil, New Lucena, Iloilo.
 * =====================================================================
 */
require_once __DIR__ . '/../includes/functions.php';
require_login();

define('PAGE_TITLE', 'My Residence Geolocation Mapping');
define('ACTIVE_NAV', 'map');

$currentUser = current_user();
$pdo = get_db_connection();
$zones = get_zones();
$googleMapsApiKey = google_maps_api_key();

// Fetch existing household coordinates
$stmtHh = $pdo->prepare("
    SELECT h.* 
    FROM households h
    LEFT JOIN residents r ON r.household_id = h.id
    WHERE r.linked_user_id = ? OR r.contact_number = ? OR r.first_name LIKE ? OR h.head_name LIKE ? OR h.created_by = ?
    ORDER BY (r.linked_user_id = ?) DESC, h.updated_at DESC
    LIMIT 1
");
$stmtHh->execute([
    $currentUser['id'],
    $currentUser['phone_number'] ?? '',
    '%' . explode(' ', $currentUser['name'])[0] . '%',
    '%' . $currentUser['name'] . '%',
    $currentUser['id'],
    $currentUser['id']
]);
$household = $stmtHh->fetch(PDO::FETCH_ASSOC);

// Default coordinates: Barangay Pasil, New Lucena (10.8875000, 122.6108000)
$initialLat = $household && !empty($household['latitude']) ? (float)$household['latitude'] : 10.8875000;
$initialLon = $household && !empty($household['longitude']) ? (float)$household['longitude'] : 122.6108000;
$hasSavedLocation = $household && !empty($household['latitude']) && !empty($household['longitude']);

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-4">
    <!-- Breadcrumb & Header -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="d-flex align-items-center gap-2 text-xs font-semibold text-emerald-700 uppercase tracking-wide mb-1">
                <i class="fa-solid fa-map-location-dot text-emerald-600"></i>
                <span>Barangay Geolocation & Spatial Registry &bull; Specific Objective 4</span>
            </div>
            <h1 class="h4 font-bold text-slate-900 mb-0">My Residence Geolocation Mapping</h1>
            <p class="text-xs text-slate-500 mb-0 mt-1">
                Map and pin where you live in Barangay Pasil. This allows your assigned Barangay Health Worker to accurately navigate to your home for healthcare visits and emergency response.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <button type="button" onclick="detectDeviceLocation()" class="btn btn-outline-success btn-sm d-flex align-items-center gap-1.5 shadow-sm rounded-lg px-3 py-2 font-semibold">
                <i class="fa-solid fa-crosshairs"></i>
                <span>Detect My GPS Location</span>
            </button>
            <?php if (has_role('resident')): ?>
                <a href="<?= base_url('portal_resident.php') ?>" class="btn btn-light btn-sm border d-flex align-items-center gap-1.5 rounded-lg px-3 py-2 text-slate-700">
                    <i class="fa-solid fa-house-user"></i>
                    <span>Back to Resident Portal</span>
                </a>
            <?php else: ?>
                <a href="<?= base_url('admin/index.php') ?>" class="btn btn-light btn-sm border d-flex align-items-center gap-1.5 rounded-lg px-3 py-2 text-slate-700">
                    <i class="fa-solid fa-gauge"></i>
                    <span>Admin Console</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Free Satellite Hybrid & GPS Geolocation Status Strip -->
    <div class="alert alert-light border border-slate-200 rounded-xl p-3 text-xs shadow-sm d-flex flex-column sm:flex-row align-items-sm-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-700 d-flex align-items-center justify-center font-bold flex-shrink-0">
                <i class="fa-solid fa-satellite text-emerald-600"></i>
            </div>
            <div>
                <span class="fw-bold text-slate-800">Geolocation &amp; Satellite Mapping:</span>
                <span class="text-slate-500 ms-1">Leaflet + Esri Satellite Hybrid &amp; OpenStreetMap</span>
                <span class="badge bg-emerald-100 text-emerald-800 border border-emerald-300 ms-2">Active (No Billing Required)</span>
            </div>
        </div>
        <div class="text-[11px] text-muted">
            Tip: Switch layers at top-right &amp; drag pin onto your exact rooftop
        </div>
    </div>

    <!-- Main Map & Control Grid -->
    <div class="row g-4">
        <!-- Map Column -->
        <div class="col-12 col-lg-8">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden p-3">
                <div class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fa-solid fa-map text-emerald-700"></i>
                        <span class="fw-bold text-xs text-slate-800">Interactive Residence Pinning Map</span>
                        <span class="text-[11px] text-muted">(Click or drag marker to pinpoint your home)</span>
                    </div>

                    <!-- Map Engine Switch Indicator -->
                    <div id="map-engine-badge" class="badge bg-slate-100 text-slate-700 text-[10px] font-monospace">
                        Initializing Map...
                    </div>
                </div>

                <!-- Map Canvas -->
                <div id="user-residence-map" style="height: 480px; width: 100%; border-radius: 0.75rem; background: #e2e8f0;" class="position-relative">
                    <div id="map-loading-spinner" class="position-absolute top-50 start-50 translate-middle text-center text-muted">
                        <div class="spinner-border text-success spinner-border-sm mb-2" role="status"></div>
                        <p class="text-xs mb-0">Loading Pasil Geolocation Map...</p>
                    </div>
                </div>

                <!-- Sitio Jump Presets -->
                <div class="mt-3 pt-2 border-top d-flex flex-wrap align-items-center gap-1.5 text-xs">
                    <span class="text-muted text-[11px] fw-bold uppercase me-1">Jump to Sitio:</span>
                    <button type="button" onclick="jumpToCoordinates(10.8875, 122.6108, 'Zone 1 - Sitio Turil')" class="btn btn-light btn-sm border py-0.5 px-2 text-[11px]">Sitio Turil</button>
                    <button type="button" onclick="jumpToCoordinates(10.8881, 122.6115, 'Zone 2 - Sitio Ubos')" class="btn btn-light btn-sm border py-0.5 px-2 text-[11px]">Sitio Ubos</button>
                    <button type="button" onclick="jumpToCoordinates(10.8869, 122.6098, 'Zone 3 - Sitio Takas')" class="btn btn-light btn-sm border py-0.5 px-2 text-[11px]">Sitio Takas</button>
                    <button type="button" onclick="jumpToCoordinates(10.8865, 122.6130, 'Zone 4 - Sitio Bangga')" class="btn btn-light btn-sm border py-0.5 px-2 text-[11px]">Sitio Bangga</button>
                    <button type="button" onclick="jumpToCoordinates(10.8892, 122.6122, 'Zone 5 - Sitio Kakugnan')" class="btn btn-light btn-sm border py-0.5 px-2 text-[11px]">Sitio Kakugnan</button>
                    <button type="button" onclick="jumpToCoordinates(10.8858, 122.6085, 'Zone 6 - Sitio Kigyan')" class="btn btn-light btn-sm border py-0.5 px-2 text-[11px]">Sitio Kigyan</button>
                    <button type="button" onclick="jumpToCoordinates(10.8899, 122.6145, 'Zone 7 - Sitio Kanyugan')" class="btn btn-light btn-sm border py-0.5 px-2 text-[11px]">Sitio Kanyugan</button>
                </div>
            </div>
        </div>

        <!-- Coordinates & Details Form Column -->
        <div class="col-12 col-lg-4">
            <div class="card bg-white rounded-2xl border border-slate-200 shadow-sm p-4 space-y-4">
                <div class="border-bottom pb-3">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <h2 class="h6 fw-bold text-slate-900 mb-0 font-heading">Residence Coordinates</h2>
                        <?php if ($hasSavedLocation): ?>
                            <span class="badge bg-success-subtle text-success border border-success-subtle text-[10px]">
                                <i class="fa-solid fa-circle-check me-1"></i> Mapped
                            </span>
                        <?php else: ?>
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle text-[10px]">
                                <i class="fa-solid fa-triangle-exclamation me-1"></i> Not Pinned Yet
                            </span>
                        <?php endif; ?>
                    </div>
                    <p class="text-[11px] text-muted mb-0">
                        Resident: <strong class="text-slate-800"><?= e($currentUser['name']) ?></strong> &bull; <?= e($currentUser['purok'] ?: 'Barangay Pasil') ?>
                    </p>
                </div>

                <form id="saveResidenceLocationForm" action="<?= base_url('map/save_user_location.php') ?>" method="POST" class="space-y-3 text-xs">
                    <?= csrf_field() ?>
                    <input type="hidden" name="household_id" value="<?= $household ? (int)$household['id'] : '' ?>">

                    <div>
                        <label class="form-label fw-bold text-slate-700">Latitude Coordinate</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light text-slate-500 font-monospace">LAT</span>
                            <input type="text" id="pin_latitude" name="latitude" class="form-control font-monospace fw-bold" value="<?= number_format($initialLat, 7, '.', '') ?>" readonly required>
                        </div>
                    </div>

                    <div>
                        <label class="form-label fw-bold text-slate-700">Longitude Coordinate</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light text-slate-500 font-monospace">LON</span>
                            <input type="text" id="pin_longitude" name="longitude" class="form-control font-monospace fw-bold" value="<?= number_format($initialLon, 7, '.', '') ?>" readonly required>
                        </div>
                    </div>

                    <div>
                        <label class="form-label fw-bold text-slate-700">Sitio / Zone</label>
                        <input type="text" class="form-control form-control-sm bg-light" value="<?= e($currentUser['purok'] ?: 'Zone 1 - Sitio Turil') ?>" readonly>
                    </div>

                    <div>
                        <label class="form-label fw-bold text-slate-700">Specific Street / Landmark Details</label>
                        <textarea name="address_details" id="pin_address_details" rows="2" class="form-control form-control-sm" placeholder="e.g., Yellow gate near Sitio Turil Day Care Center, Sitio Turil, Pasil..."><?= e($household['address_details'] ?? '') ?></textarea>
                    </div>

                    <!-- Distance from Pasil Health Station Readout -->
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span class="text-muted text-[11px] fw-bold uppercase">Proximity to Health Station:</span>
                            <span id="distance-readout" class="fw-bold text-emerald-800 text-xs">Computing...</span>
                        </div>
                        <div class="progress" style="height: 5px;">
                            <div id="distance-progress-bar" class="progress-bar bg-success" style="width: 25%;"></div>
                        </div>
                        <p class="text-[10px] text-muted mb-0 mt-1.5">
                            Barangay Health Center centerpoint: <code>10.8875, 122.6108</code>
                        </p>
                    </div>

                    <button type="submit" id="btnSaveResidenceLocation" class="btn btn-lgu w-100 py-2.5 text-xs font-bold shadow-sm d-flex align-items-center justify-content-center gap-2">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Save My Residence Geolocation Pin</span>
                    </button>

                    <a id="btnOpenDirections" href="https://www.google.com/maps/dir/?api=1&destination=<?= number_format($initialLat, 7, '.', '') ?>,<?= number_format($initialLon, 7, '.', '') ?>" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm w-100 py-2 text-xs font-semibold d-flex align-items-center justify-content-center gap-2">
                        <i class="fa-solid fa-diamond-turn-right"></i>
                        <span>Preview Turn-by-Turn Directions</span>
                    </a>
                </form>

                <div id="save-status-alert" class="d-none"></div>
            </div>
        </div>
    </div>
</div>

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    // State variables
    let currentLat = <?= json_encode($initialLat) ?>;
    let currentLon = <?= json_encode($initialLon) ?>;
    const centerStationLat = 10.8875000;
    const centerStationLon = 122.6108000;

    let lMap = null;
    let lMarker = null;
    let lAccuracyCircle = null;

    /**
     * Updates coordinate readouts, directions link, and calculates Haversine distance
     */
    function updateCoordinates(lat, lon) {
        currentLat = parseFloat(lat);
        currentLon = parseFloat(lon);

        document.getElementById('pin_latitude').value = currentLat.toFixed(7);
        document.getElementById('pin_longitude').value = currentLon.toFixed(7);

        const dirBtn = document.getElementById('btnOpenDirections');
        if (dirBtn && window.BhwmsMaps) {
            dirBtn.href = window.BhwmsMaps.navigationUrl(currentLat, currentLon);
        }

        // Calculate Haversine distance
        const R = 6371000; // meters
        const dLat = (currentLat - centerStationLat) * Math.PI / 180;
        const dLon = (currentLon - centerStationLon) * Math.PI / 180;
        const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
                  Math.cos(centerStationLat * Math.PI / 180) * Math.cos(currentLat * Math.PI / 180) *
                  Math.sin(dLon/2) * Math.sin(dLon/2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
        const distMeters = Math.round(R * c);

        const readout = document.getElementById('distance-readout');
        const progressBar = document.getElementById('distance-progress-bar');

        if (distMeters >= 1000) {
            readout.innerText = (distMeters / 1000).toFixed(2) + ' km away';
        } else {
            readout.innerText = distMeters + ' meters away';
        }

        const pct = Math.min(100, Math.max(10, Math.round((distMeters / 1500) * 100)));
        progressBar.style.width = pct + '%';
        if (distMeters <= 500) {
            progressBar.className = 'progress-bar bg-success';
        } else if (distMeters <= 1200) {
            progressBar.className = 'progress-bar bg-primary';
        } else {
            progressBar.className = 'progress-bar bg-warning';
        }
    }

    /**
     * Initializes Free Satellite Hybrid & OpenStreetMap Leaflet Map
     */
    function initLeafletMap() {
        if (lMap) return;

        const spinner = document.getElementById('map-loading-spinner');
        if (spinner) spinner.remove();

        document.getElementById('map-engine-badge').innerHTML = '<i class="fa-solid fa-satellite text-emerald-600 me-1"></i> Satellite Hybrid / OSM Active';
        document.getElementById('map-engine-badge').className = 'badge bg-emerald-100 text-emerald-800 border border-emerald-300 text-[10px]';

        lMap = L.map('user-residence-map').setView([currentLat, currentLon], 17);

        if (window.BhwmsMaps) {
            window.BhwmsMaps.attachBaseLayers(lMap, { defaultLayer: 'hybrid' });
        } else {
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors | BHWMS Pasil'
            }).addTo(lMap);
        }

        // Custom home icon
        const homeIcon = L.divIcon({
            html: '<div style="background:#15803d; color:#fff; width:34px; height:34px; border-radius:50%; display:flex; align-items:center; justify-content:center; box-shadow:0 3px 8px rgba(0,0,0,0.35); border:2px solid #fff;"><i class="fa-solid fa-house" style="font-size:14px;"></i></div>',
            className: 'residence-custom-pin',
            iconSize: [34, 34],
            iconAnchor: [17, 17]
        });

        lMarker = L.marker([currentLat, currentLon], {
            draggable: true,
            icon: homeIcon
        }).addTo(lMap);

        lMarker.bindPopup('<strong>My Residence Pin</strong><br>Drag this pin or click your rooftop on the map.').openPopup();

        // Drag end event
        lMarker.on('dragend', function (e) {
            const pos = e.target.getLatLng();
            if (lAccuracyCircle && lMap.hasLayer(lAccuracyCircle)) {
                lMap.removeLayer(lAccuracyCircle);
                lAccuracyCircle = null;
            }
            updateCoordinates(pos.lat, pos.lng);
        });

        // Click on map to set position
        lMap.on('click', function (e) {
            lMarker.setLatLng(e.latlng);
            if (lAccuracyCircle && lMap.hasLayer(lAccuracyCircle)) {
                lMap.removeLayer(lAccuracyCircle);
                lAccuracyCircle = null;
            }
            updateCoordinates(e.latlng.lat, e.latlng.lng);
        });

        updateCoordinates(currentLat, currentLon);
    }

    /**
     * Detects Device Geolocation (Multi-sample High-Accuracy GPS)
     */
    function detectDeviceLocation() {
        if (!navigator.geolocation) {
            Swal.fire({
                icon: 'warning',
                title: 'GPS Not Supported',
                text: 'Your browser or device does not support HTML5 Geolocation.'
            });
            return;
        }

        Swal.fire({
            title: 'Locking High-Accuracy GPS...',
            text: 'Sampling device GPS for the most accurate position (up to 6s). Step outdoors for best accuracy.',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        const onGpsSuccess = function (position) {
            Swal.close();
            const lat = position.coords.latitude;
            const lon = position.coords.longitude;
            const acc = Math.round(position.coords.accuracy);

            updateCoordinates(lat, lon);

            if (lMap && lMarker) {
                lMap.setView([lat, lon], acc <= 25 ? 18 : 17);
                lMarker.setLatLng([lat, lon]);
                if (window.BhwmsMaps) {
                    lAccuracyCircle = window.BhwmsMaps.renderAccuracyCircle(lMap, lat, lon, acc, lAccuracyCircle);
                }
            }

            const accuracyTip = acc > 25
                ? '<p class="text-[11px] text-amber-700 mt-1 mb-0"><strong>Tip:</strong> Signal accuracy is ±' + acc + 'm. Zoom in on Satellite view and drag the pin directly onto your rooftop.</p>'
                : '<p class="text-[11px] text-muted mb-0">High accuracy: ±' + acc + ' meters. Drag the pin to fine-tune if needed.</p>';

            Swal.fire({
                icon: 'success',
                title: 'GPS Location Detected!',
                html: `<p class="text-xs mb-1">Coordinates: <strong>${lat.toFixed(7)}, ${lon.toFixed(7)}</strong></p>${accuracyTip}`,
                confirmButtonColor: '#15803d'
            });
        };

        const onGpsError = function (error) {
            Swal.fire({
                icon: 'error',
                title: 'Location Error',
                text: 'Unable to acquire GPS coordinates: ' + error.message,
                confirmButtonColor: '#e11d48'
            });
        };

        if (window.BhwmsMaps) {
            window.BhwmsMaps.acquireHighAccuracyGps(onGpsSuccess, onGpsError, {
                targetAccuracyMeters: 15,
                maxWaitMs: 6000
            });
        } else {
            navigator.geolocation.getCurrentPosition(onGpsSuccess, onGpsError, {
                enableHighAccuracy: true,
                timeout: 10000,
                maximumAge: 0
            });
        }
    }

    /**
     * Jumps to preset Sitio coordinates
     */
    function jumpToCoordinates(lat, lon, label) {
        updateCoordinates(lat, lon);
        if (lMap && lMarker) {
            lMap.setView([lat, lon], 17);
            lMarker.setLatLng([lat, lon]);
        }
    }

    // Initialize Map on Page Load
    document.addEventListener('DOMContentLoaded', function () {
        updateCoordinates(currentLat, currentLon);
        initLeafletMap();

        // Form submission via AJAX
        const form = document.getElementById('saveResidenceLocationForm');
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const btn = document.getElementById('btnSaveResidenceLocation');
            const originalBtnText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Saving Location...';

            const formData = new FormData(form);

            fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = originalBtnText;

                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Residence Geolocation Saved!',
                        html: `<p class="text-xs mb-2">${data.message}</p><p class="text-[11px] text-muted">Pinned at: <strong>${data.latitude.toFixed(7)}, ${data.longitude.toFixed(7)}</strong><br>Distance to Station: <strong>${data.distance_formatted}</strong></p>`,
                        confirmButtonColor: '#15803d'
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Notice',
                        text: data.message || 'Unable to save residence location.',
                        confirmButtonColor: '#e11d48'
                    });
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = originalBtnText;
                console.error(err);
                form.submit();
            });
        });
    });
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
