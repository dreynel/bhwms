<?php
/**
 * =====================================================================
 * Save Resident / User Residence Geolocation Pin
 * BHWMS - Barangay Health Worker Management System
 * =====================================================================
 * Allows logged-in users and residents to pin and save where they live.
 * Updates the latitude and longitude of their household profile.
 * =====================================================================
 */
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=UTF-8');

if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Please sign in to update your home geolocation.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

// Verify CSRF
if (!verify_csrf()) {
    echo json_encode(['success' => false, 'message' => 'Security token expired. Please refresh and try again.']);
    exit;
}

$currentUser = current_user();
$pdo = get_db_connection();

$lat = isset($_POST['latitude']) ? (float)$_POST['latitude'] : null;
$lon = isset($_POST['longitude']) ? (float)$_POST['longitude'] : null;
$addressDetails = trim($_POST['address_details'] ?? '');

// Validate coordinates range
if ($lat === null || $lon === null || $lat < -90 || $lat > 90 || $lon < -180 || $lon > 180) {
    echo json_encode(['success' => false, 'message' => 'Invalid GPS coordinates provided.']);
    exit;
}

// Validation bounds for Iloilo / Panay region check (warn/log if outside Philippines, but allow saving)
$inIloiloArea = ($lat >= 10.0 && $lat <= 12.0 && $lon >= 121.5 && $lon <= 123.5);

try {
    // 1. Check if resident has a linked household via residents table
    $stmtRes = $pdo->prepare("
        SELECT r.id AS resident_id, r.household_id, h.id AS hh_id, h.household_number, h.head_name
        FROM residents r
        JOIN households h ON r.household_id = h.id
        WHERE r.linked_user_id = ? 
           OR (r.contact_number = ? AND r.contact_number != '') 
           OR r.first_name LIKE ?
        ORDER BY (r.linked_user_id = ?) DESC
        LIMIT 1
    ");
    $stmtRes->execute([
        $currentUser['id'],
        $currentUser['phone_number'] ?? '',
        '%' . explode(' ', $currentUser['name'])[0] . '%',
        $currentUser['id']
    ]);
    $resRow = $stmtRes->fetch(PDO::FETCH_ASSOC);

    $householdId = null;

    if ($resRow && !empty($resRow['household_id'])) {
        $householdId = (int)$resRow['household_id'];
    } else {
        // Fallback: check if household exists with head_name = user name or user_id
        $stmtHh = $pdo->prepare("SELECT id FROM households WHERE head_name LIKE ? OR purok = ? LIMIT 1");
        $stmtHh->execute(['%' . $currentUser['name'] . '%', $currentUser['purok'] ?? '']);
        $householdId = $stmtHh->fetchColumn();
    }

    if (!$householdId) {
        // Auto-create a household for this resident so their residence is permanently mapped
        $purok = $currentUser['purok'] ?: 'Zone 1 - Sitio Turil';
        $newHhNum = 'HH-' . strtoupper(substr(str_replace(' ', '', $purok), 0, 5)) . '-' . str_pad($currentUser['id'], 3, '0', STR_PAD_LEFT);
        
        $insHh = $pdo->prepare("
            INSERT INTO households (
                household_number, head_name, purok, barangay, municipality, province, 
                address_details, latitude, longitude, created_by, created_at, updated_at
            ) VALUES (
                ?, ?, ?, 'Pasil', 'New Lucena', 'Iloilo',
                ?, ?, ?, ?, NOW(), NOW()
            )
        ");
        $insHh->execute([
            $newHhNum,
            $currentUser['name'],
            $purok,
            $addressDetails ?: 'Resident Pinned Residence, ' . $purok,
            $lat,
            $lon,
            $currentUser['id']
        ]);
        $householdId = (int)$pdo->lastInsertId();
    } else {
        // Update existing household coordinates
        $sqlUp = "UPDATE households SET latitude = :lat, longitude = :lon, updated_at = NOW()";
        $upParams = ['lat' => $lat, 'lon' => $lon, 'id' => $householdId];
        
        if (!empty($addressDetails)) {
            $sqlUp .= ", address_details = :addr";
            $upParams['addr'] = $addressDetails;
        }
        $sqlUp .= " WHERE id = :id";

        $stmtUp = $pdo->prepare($sqlUp);
        $stmtUp->execute($upParams);
    }

    // Distance from Barangay Hall / Pasil Center (10.8875, 122.6108)
    $distFromStation = calculate_distance($lat, $lon, 10.8875, 122.6108);

    echo json_encode([
        'success' => true,
        'message' => 'Your residence geolocation has been mapped and saved successfully!',
        'latitude' => $lat,
        'longitude' => $lon,
        'household_id' => $householdId,
        'distance_to_station_meters' => $distFromStation,
        'distance_formatted' => $distFromStation >= 1000 
            ? round($distFromStation / 1000, 2) . ' km' 
            : round($distFromStation) . ' meters'
    ]);

} catch (PDOException $e) {
    error_log("Error saving user geolocation: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error while saving location. Please try again.'
    ]);
}
