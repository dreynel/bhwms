<?php
/**
 * Delete Health Service Announcement (Captain / Admin Only)
 * BHWMS - Barangay Health Worker Management System
 */
require_once __DIR__ . '/../includes/functions.php';
require_login();
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Security session expired. Please try again.');
        redirect('services/index.php');
    }

    $serviceId = (int)($_POST['id'] ?? 0);
    $pdo = get_db_connection();

    $stmt = $pdo->prepare("SELECT title FROM health_services WHERE id = ? LIMIT 1");
    $stmt->execute([$serviceId]);
    $srv = $stmt->fetch();

    if ($srv) {
        $del = $pdo->prepare("DELETE FROM health_services WHERE id = ?");
        $del->execute([$serviceId]);
        set_flash('success', "Health service '{$srv['title']}' was removed.");
    } else {
        set_flash('error', 'Health service announcement not found.');
    }
}

redirect('services/index.php');
