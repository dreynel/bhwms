<?php
require_once __DIR__ . '/../includes/functions.php';
require_role(['admin', 'secretary']);

$pdo = get_db_connection();
$id = (int)($_GET['id'] ?? 0);
$token = $_GET['csrf_token'] ?? '';

if (!hash_equals(csrf_token(), $token)) {
    die('Invalid CSRF token.');
}

$stmt = $pdo->prepare("SELECT first_name, last_name FROM residents WHERE id = :id LIMIT 1");
$stmt->execute(['id' => $id]);
$res = $stmt->fetch();

if ($res) {
    $stmtDel = $pdo->prepare("DELETE FROM residents WHERE id = :id");
    $stmtDel->execute(['id' => $id]);
    set_flash('success', "Resident {$res['first_name']} {$res['last_name']} has been removed.");
} else {
    set_flash('error', 'Resident record not found.');
}

redirect('residents/index.php');

