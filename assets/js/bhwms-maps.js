/**
 * BHWMS Free Satellite & Geolocation Map Helper
 * Uses Leaflet + Esri World Imagery (Satellite Hybrid) + OpenStreetMap
 * Zero API keys, zero billing accounts required.
 */
(function (window) {
    'use strict';

    /**
     * Attaches free Satellite Hybrid (default), OpenStreetMap Street, and Clean Satellite
     * base layers with a Leaflet layer switcher control.
     *
     * @param {L.Map} map Leaflet map instance
     * @param {Object} [options] Optional settings ({ defaultLayer: 'hybrid'|'street'|'satellite' })
     * @returns {Object} Created base layers and control
     */
    function attachBaseLayers(map, options) {
        if (!window.L || !map) return null;
        options = options || {};
        var defaultLayer = options.defaultLayer || 'hybrid';

        // Esri World Imagery (High-res satellite rooftops, free, no API key)
        var esriImageryForHybrid = L.tileLayer(
            'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
            {
                maxNativeZoom: 18,
                maxZoom: 20,
                attribution: 'Tiles &copy; Esri &mdash; Source: Esri, Maxar, Earthstar Geographics'
            }
        );

        // Esri Reference Labels overlay (roads, sitios, barangay & place labels)
        var esriReferenceLabels = L.tileLayer(
            'https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}',
            {
                maxNativeZoom: 18,
                maxZoom: 20,
                attribution: '&copy; Esri Reference Labels',
                pane: 'overlayPane'
            }
        );

        var satelliteHybrid = L.layerGroup([esriImageryForHybrid, esriReferenceLabels]);

        var openStreetMap = L.tileLayer(
            'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
            {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors | BHWMS Pasil'
            }
        );

        var satelliteClean = L.tileLayer(
            'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
            {
                maxNativeZoom: 18,
                maxZoom: 20,
                attribution: 'Tiles &copy; Esri &mdash; Source: Esri, Maxar, Earthstar Geographics'
            }
        );

        if (defaultLayer === 'street') {
            openStreetMap.addTo(map);
        } else if (defaultLayer === 'satellite') {
            satelliteClean.addTo(map);
        } else {
            satelliteHybrid.addTo(map);
        }

        var baseMaps = {
            'Satellite Hybrid (Recommended)': satelliteHybrid,
            'OpenStreetMap (Street)': openStreetMap,
            'Satellite (Clean)': satelliteClean
        };

        var layerControl = L.control.layers(baseMaps, null, { position: 'topright' }).addTo(map);

        return {
            satelliteHybrid: satelliteHybrid,
            openStreetMap: openStreetMap,
            satelliteClean: satelliteClean,
            layerControl: layerControl
        };
    }

    /**
     * Multi-sample high-accuracy GPS acquisition using watchPosition.
     * Waits up to maxWaitMs (default 6000ms) or resolves early as soon as
     * GPS accuracy reaches targetAccuracyMeters (default 15m).
     */
    function acquireHighAccuracyGps(onSuccess, onError, options) {
        options = options || {};
        var targetAccuracy = options.targetAccuracyMeters || 15;
        var maxWaitMs = options.maxWaitMs || 6000;
        var onProgress = typeof options.onProgress === 'function' ? options.onProgress : null;

        if (!navigator.geolocation) {
            if (typeof onError === 'function') {
                onError(new Error('Geolocation is not supported by this browser or device.'));
            }
            return;
        }

        var bestPosition = null;
        var settled = false;
        var watchId = null;
        var timerId = null;

        function finishWithBest() {
            if (settled) return;
            settled = true;
            if (watchId !== null) {
                navigator.geolocation.clearWatch(watchId);
                watchId = null;
            }
            if (timerId !== null) {
                clearTimeout(timerId);
                timerId = null;
            }
            if (bestPosition) {
                if (typeof onSuccess === 'function') onSuccess(bestPosition);
            } else if (typeof onError === 'function') {
                onError(new Error('GPS timed out before acquiring a location. Try stepping outdoors or pinning manually on Satellite view.'));
            }
        }

        timerId = setTimeout(finishWithBest, maxWaitMs);

        watchId = navigator.geolocation.watchPosition(
            function (position) {
                if (settled) return;

                if (!bestPosition || position.coords.accuracy < bestPosition.coords.accuracy) {
                    bestPosition = position;
                }

                if (onProgress) {
                    onProgress(bestPosition);
                }

                if (bestPosition.coords.accuracy <= targetAccuracy) {
                    finishWithBest();
                }
            },
            function (err) {
                if (settled) return;
                // If we already got at least one reading, use it instead of failing
                if (bestPosition) {
                    finishWithBest();
                    return;
                }
                settled = true;
                if (watchId !== null) {
                    navigator.geolocation.clearWatch(watchId);
                    watchId = null;
                }
                if (timerId !== null) {
                    clearTimeout(timerId);
                    timerId = null;
                }
                if (typeof onError === 'function') {
                    onError(err);
                }
            },
            {
                enableHighAccuracy: true,
                timeout: maxWaitMs + 4000,
                maximumAge: 0
            }
        );
    }

    /**
     * Renders or updates a GPS accuracy radius circle on a Leaflet map.
     */
    function renderAccuracyCircle(map, lat, lon, accuracyMeters, existingCircle) {
        if (!window.L || !map) return null;
        if (existingCircle && map.hasLayer(existingCircle)) {
            map.removeLayer(existingCircle);
        }
        var radius = Math.max(5, Math.min(Number(accuracyMeters) || 0, 500));
        var isGood = radius <= 25;
        return L.circle([lat, lon], {
            radius: radius,
            color: isGood ? '#10b981' : '#f59e0b',
            fillColor: isGood ? '#10b981' : '#f59e0b',
            fillOpacity: 0.14,
            weight: 1.5,
            dashArray: '4, 4'
        }).addTo(map);
    }

    /**
     * Builds a free Google Maps deep-link URL for turn-by-turn phone navigation.
     * Does not require any API key or billing account.
     */
    function navigationUrl(lat, lon) {
        return 'https://www.google.com/maps/dir/?api=1&destination=' +
            encodeURIComponent(Number(lat).toFixed(7) + ',' + Number(lon).toFixed(7));
    }

    window.BhwmsMaps = {
        attachBaseLayers: attachBaseLayers,
        acquireHighAccuracyGps: acquireHighAccuracyGps,
        renderAccuracyCircle: renderAccuracyCircle,
        navigationUrl: navigationUrl
    };
})(window);
