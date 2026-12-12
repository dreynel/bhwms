<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        die('Invalid CSRF token.');
    }

    $pdo = get_db_connection();

    $scheduleId = !empty($_POST['visit_schedule_id']) ? (int)$_POST['visit_schedule_id'] : null;
    $residentId = (int)($_POST['resident_id'] ?? 0);
    $bhwUserId = (int)($_POST['bhw_user_id'] ?? current_user()['id']);
    
    $vitalsBp = trim($_POST['vitals_bp'] ?? '');
    $vitalsWeight = !empty($_POST['vitals_weight_kg']) ? (float)$_POST['vitals_weight_kg'] : null;
    $vitalsTemp = !empty($_POST['vitals_temp_c']) ? (float)$_POST['vitals_temp_c'] : null;
    $vitalsBloodSugar = trim($_POST['vitals_blood_sugar'] ?? '');
    
    $servicesRendered = trim($_POST['services_rendered'] ?? '');
    $healthNotes = trim($_POST['health_notes'] ?? '');
    
    $followUpNeeded = isset($_POST['follow_up_needed']) ? 1 : 0;
    $followUpDate = !empty($_POST['follow_up_date']) ? $_POST['follow_up_date'] : null;
    $followUpReason = trim($_POST['follow_up_reason'] ?? '');
    
    $latitude = !empty($_POST['latitude']) ? (float)$_POST['latitude'] : 10.8875000;
    $longitude = !empty($_POST['longitude']) ? (float)$_POST['longitude'] : 122.6108000;
    $accuracy = !empty($_POST['accuracy_meters']) ? (float)$_POST['accuracy_meters'] : 5.0;

    if (empty($residentId) || empty($servicesRendered) || empty($healthNotes)) {
        set_flash('error', 'Please fill in all required health check-in fields.');
        redirect('visit_logs/create.php');
    }

    // Haversine Verification against registered Household perimeter
    $geoVerified = 1;
    $stmtHousehold = $pdo->prepare("
        SELECT h.latitude, h.longitude 
        FROM residents r 
        JOIN households h ON r.household_id = h.id 
        WHERE r.id = :rid LIMIT 1
    ");
    $stmtHousehold->execute(['rid' => $residentId]);
    $hh = $stmtHousehold->fetch();

    if ($hh && !empty($hh['latitude']) && !empty($hh['longitude'])) {
        $distanceMeters = calculate_distance((float)$latitude, (float)$longitude, (float)$hh['latitude'], (float)$hh['longitude']);
        // Threshold: 300 meters
        $geoVerified = ($distanceMeters <= 300.0) ? 1 : 0;
    }

    $stmtInsert = $pdo->prepare("
        INSERT INTO visit_logs
        (visit_schedule_id, resident_id, bhw_user_id, vitals_bp, vitals_weight_kg, vitals_temp_c, vitals_blood_sugar, health_notes, services_rendered, follow_up_needed, follow_up_date, follow_up_reason, latitude, longitude, accuracy_meters, geo_permission_granted, geo_verified, captured_at, created_at, updated_at)
        VALUES
        (:sid, :rid, :buid, :bp, :weight, :temp, :sugar, :notes, :services, :fup, :fdate, :freason, :lat, :lon, :acc, 1, :verified, NOW(), NOW(), NOW())
    ");
    $stmtInsert->execute([
        'sid' => $scheduleId,
        'rid' => $residentId,
        'buid' => $bhwUserId,
        'bp' => $vitalsBp,
        'weight' => $vitalsWeight,
        'temp' => $vitalsTemp,
        'sugar' => $vitalsBloodSugar,
        'notes' => $healthNotes,
        'services' => $servicesRendered,
        'fup' => $followUpNeeded,
        'fdate' => $followUpDate,
        'freason' => $followUpReason,
        'lat' => $latitude,
        'lon' => $longitude,
        'acc' => $accuracy,
        'verified' => $geoVerified,
    ]);

    $logId = $pdo->lastInsertId();

    // Mark visit schedule as completed if linked
    if ($scheduleId > 0) {
        $stmtSchedUpdate = $pdo->prepare("UPDATE visit_schedules SET status = 'completed', updated_at = NOW() WHERE id = :sid");
        $stmtSchedUpdate->execute(['sid' => $scheduleId]);
    }

    $statusMsg = $geoVerified ? 'Check-in recorded and verified within household perimeter!' : 'Check-in recorded (Warning: GPS coordinates outside 300m threshold).';
    set_flash($geoVerified ? 'success' : 'warning', $statusMsg);
    redirect('visit_logs/show.php?id=' . $logId);
}

redirect('visit_logs/index.php');

