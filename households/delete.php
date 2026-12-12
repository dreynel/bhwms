<?php
require_once __DIR__ . '/../includes/functions.php';
require_role(['admin', 'secretary']);

$pdo = get_db_connection();
$id = (int)($_GET['id'] ?? 0);
$token = $_GET['csrf_token'] ?? '';

if (!hash_equals(csrf_token(), $token)) {
    die('Invalid CSRF token.');
}

$stmt = $pdo->prepare("SELECT household_number FROM households WHERE id = :id LIMIT 1");
$stmt->execute(['id' => $id]);
$hh = $stmt->fetch();

if ($hh) {
    $stmtDel = $pdo->prepare("DELETE FROM households WHERE id = :id");
    $stmtDel->execute(['id' => $id]);
    set_flash('success', 'Household ' . $hh['household_number'] . ' has been removed.');
} else {
    set_flash('error', 'Household not found.');
}

redirect('households/index.php');

