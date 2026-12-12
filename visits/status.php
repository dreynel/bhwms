<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$status = trim($_GET['status'] ?? '');
$token = $_GET['csrf_token'] ?? '';

if (!hash_equals(csrf_token(), $token)) {
    die('Invalid CSRF token.');
}

$validStatuses = ['scheduled', 'completed', 'rescheduled', 'cancelled'];
if ($id > 0 && in_array($status, $validStatuses)) {
    $pdo = get_db_connection();
    $stmt = $pdo->prepare("UPDATE visit_schedules SET status = :status, updated_at = NOW() WHERE id = :id");
    $stmt->execute(['status' => $status, 'id' => $id]);
    set_flash('success', 'Visit status updated to ' . ucfirst($status) . '.');
} else {
    set_flash('error', 'Invalid status update request.');
}

redirect('visits/index.php');

