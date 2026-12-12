<?php
/**
 * =====================================================================
 * Public Service & Home Visit Request Handler
 * BHWMS - Barangay Health Worker Management System
 * =====================================================================
 * Allows residents and community members to submit health assistance,
 * home visit, and immunization inquiry requests directly from the Public Portal.
 * =====================================================================
 */
require_once __DIR__ . '/../includes/functions.php';

$pdo = get_db_connection();
$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
    || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
        exit;
    }
    redirect('index.php#services');
}

// Verify CSRF
if (!verify_csrf()) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Security token expired. Please reload and try again.']);
        exit;
    }
    set_flash('error', 'Security token expired. Please try submitting again.');
    redirect('index.php#request-modal');
}

// Strict Authorization: Only logged-in residents can request health services or home visits
if (!is_logged_in() || !has_role('resident')) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'require_login' => true,
            'login_url' => base_url('login.php?redirect=' . urlencode('portal_resident.php')),
            'message' => 'Resident Authentication Required: You must be logged in as a verified Resident of Barangay Pasil to request health services or BHW home visits.'
        ]);
        exit;
    }
    set_flash('error', 'Only logged-in residents of Barangay Pasil can request health services or BHW home visits. Please sign in to your resident account.');
    redirect('login.php?redirect=' . urlencode('portal_resident.php'));
}

$currentUser = current_user();
$residentUserId = (int)$currentUser['id'];

// Extract inputs (verified resident bound)
$residentName  = !empty($currentUser['name']) ? $currentUser['name'] : trim($_POST['resident_name'] ?? '');
$contactNumber = !empty($_POST['contact_number']) ? trim($_POST['contact_number']) : ($currentUser['phone_number'] ?? '');
$purok         = !empty($_POST['purok']) ? trim($_POST['purok']) : ($currentUser['purok'] ?? '');
$serviceId     = !empty($_POST['service_id']) ? (int)$_POST['service_id'] : null;
$requestType   = trim($_POST['request_type'] ?? 'BHW Home Visit');
$urgency       = trim($_POST['urgency'] ?? 'Routine');
$preferredDate = trim($_POST['preferred_date'] ?? date('Y-m-d', strtotime('+1 day')));
$notes         = trim($_POST['description'] ?? '');

// Validation
$errors = [];
if (empty($residentName)) {
    $errors[] = 'Full Name is required.';
}
if (empty($contactNumber)) {
    $errors[] = 'Contact Number is required.';
}
if (empty($purok)) {
    $errors[] = 'Please select your Sitio/Zone.';
}
if (empty($notes)) {
    $errors[] = 'Please provide details or reason for the health visit request.';
}

if (!empty($errors)) {
    $errorMsg = implode(' ', $errors);
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $errorMsg]);
        exit;
    }
    set_flash('error', $errorMsg);
    redirect('index.php#services');
}

// Locate assigned BHW for this Sitio
$assignedBhwId = null;
$stmtBhw = $pdo->prepare("
    SELECT u.id, u.name, u.phone_number 
    FROM bhw_assignments a
    JOIN users u ON a.user_id = u.id
    WHERE a.purok = ? AND a.status = 'active'
    LIMIT 1
");
$stmtBhw->execute([$purok]);
$bhwRow = $stmtBhw->fetch(PDO::FETCH_ASSOC);

if ($bhwRow) {
    $assignedBhwId = (int)$bhwRow['id'];
} else {
    // Fallback: pick any active BHW
    $stmtFallback = $pdo->query("SELECT id FROM users WHERE role = 'bhw' AND is_active = 1 LIMIT 1");
    $assignedBhwId = $stmtFallback->fetchColumn() ?: null;
}

// Check logged in user (if resident signed in)
$residentUserId = null;
if (is_logged_in() && has_role('resident')) {
    $residentUserId = current_user()['id'];
}

// Combine description with urgency
$combinedDescription = "[Priority: " . $urgency . "] " . $notes;

try {
    $ins = $pdo->prepare("
        INSERT INTO service_requests (
            resident_user_id, service_id, resident_name, contact_number, purok, 
            request_type, description, preferred_date, status, assigned_bhw_user_id, created_at
        ) VALUES (
            ?, ?, ?, ?, ?, 
            ?, ?, ?, 'pending', ?, NOW()
        )
    ");
    $ins->execute([
        $residentUserId,
        $serviceId,
        $residentName,
        $contactNumber,
        $purok,
        $requestType,
        $combinedDescription,
        $preferredDate,
        $assignedBhwId
    ]);

    $requestId = $pdo->lastInsertId();
    $bhwName = $bhwRow ? $bhwRow['name'] : 'the designated Sitio BHW';

    $successMsg = "Success! Your health service request (#REQ-" . str_pad($requestId, 5, '0', STR_PAD_LEFT) . ") has been submitted. It has been routed to {$bhwName} for {$purok}.";

    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => $successMsg,
            'request_id' => $requestId,
            'bhw_name' => $bhwName,
            'sitio' => $purok
        ]);
        exit;
    }

    set_flash('success', $successMsg);
    redirect('index.php#services');

} catch (PDOException $e) {
    error_log("Public request error: " . $e->getMessage());
    $failMsg = "Database error while processing your request. Please try again or visit the health station.";
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $failMsg]);
        exit;
    }
    set_flash('error', $failMsg);
    redirect('index.php#services');
}
