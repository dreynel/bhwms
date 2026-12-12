<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
require_role(['admin', 'secretary']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        die('Invalid CSRF token.');
    }

    $userId = (int)($_POST['user_id'] ?? 0);
    $purok = trim($_POST['purok'] ?? '');
    $assignedDate = trim($_POST['assigned_date'] ?? date('Y-m-d'));
    $notes = trim($_POST['notes'] ?? '');

    if (empty($userId) || empty($purok)) {
        set_flash('error', 'Please select both a Health Worker and a Zone.');
    } else {
        $pdo = get_db_connection();
        $stmt = $pdo->prepare("
            INSERT INTO bhw_assignments (user_id, purok, barangay, assigned_date, status, notes, created_at, updated_at)
            VALUES (:uid, :purok, 'Pasil', :adate, 'active', :notes, NOW(), NOW())
        ");
        $stmt->execute([
            'uid' => $userId,
            'purok' => $purok,
            'adate' => $assignedDate,
            'notes' => $notes
        ]);

        set_flash('success', 'BHW Zone assignment created successfully.');
    }
}

redirect('assignments/index.php');

