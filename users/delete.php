<?php
/**
 * Delete / Deactivate User Account (Captain / Admin Only)
 * BHWMS - Barangay Health Worker Management System
 */
require_once __DIR__ . '/../includes/functions.php';
require_login();
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Security session expired. Please try again.');
        redirect('users/index.php');
    }

    $userId = (int)($_POST['id'] ?? 0);
    $current = current_user();

    if ($userId === (int)$current['id']) {
        set_flash('error', 'You cannot delete your own logged-in administrator account.');
        redirect('users/index.php');
    }

    $pdo = get_db_connection();
    $stmt = $pdo->prepare("SELECT name FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user) {
        set_flash('error', 'User account not found.');
        redirect('users/index.php');
    }

    // Check if user has dependent visit logs or schedules
    $hasVisits = (int)$pdo->query("SELECT COUNT(*) FROM visit_logs WHERE bhw_user_id = {$userId}")->fetchColumn();
    $hasSchedules = (int)$pdo->query("SELECT COUNT(*) FROM visit_schedules WHERE bhw_user_id = {$userId}")->fetchColumn();

    if ($hasVisits > 0 || $hasSchedules > 0) {
        // Soft delete / deactivate to preserve health audit history
        $del = $pdo->prepare("UPDATE users SET is_active = 0 WHERE id = ?");
        $del->execute([$userId]);
        set_flash('warning', "User {$user['name']} has logged visit records, so the account was deactivated to preserve medical audit logs.");
    } else {
        $del = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $del->execute([$userId]);
        set_flash('success', "User account {$user['name']} successfully deleted.");
    }
}

redirect('users/index.php');
