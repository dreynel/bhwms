<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        die('Invalid CSRF token.');
    }

    $residentId = (int)($_POST['resident_id'] ?? 0);
    $bhwUserId = (int)($_POST['bhw_user_id'] ?? 0);
    $scheduledDate = trim($_POST['scheduled_date'] ?? date('Y-m-d'));
    $scheduledTime = trim($_POST['scheduled_time'] ?? '09:00:00');
    $visitType = trim($_POST['visit_type'] ?? 'routine_monitoring');
    $priority = trim($_POST['priority'] ?? 'medium');
    $notes = trim($_POST['notes'] ?? '');

    if (empty($residentId) || empty($bhwUserId) || empty($scheduledDate)) {
        set_flash('error', 'Please fill in all required fields.');
    } else {
        $pdo = get_db_connection();
        $stmt = $pdo->prepare("
            INSERT INTO visit_schedules
            (resident_id, bhw_user_id, scheduled_date, scheduled_time, visit_type, priority, notes, status, created_at, updated_at)
            VALUES
            (:rid, :buid, :sdate, :stime, :vtype, :priority, :notes, 'scheduled', NOW(), NOW())
        ");
        $stmt->execute([
            'rid' => $residentId,
            'buid' => $bhwUserId,
            'sdate' => $scheduledDate,
            'stime' => $scheduledTime,
            'vtype' => $visitType,
            'priority' => $priority,
            'notes' => $notes,
        ]);

        set_flash('success', 'Health visit schedule saved successfully.');
    }
}

redirect('visits/index.php');

