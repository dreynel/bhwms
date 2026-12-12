<?php
require_once __DIR__ . '/../includes/functions.php';
require_role(['admin', 'secretary']);

$pdo = get_db_connection();
$id = (int)($_GET['id'] ?? 0);
$token = $_GET['csrf_token'] ?? '';

if (!hash_equals(csrf_token(), $token)) {
    die('Invalid CSRF token.');
}

$stmt = $pdo->prepare("DELETE FROM bhw_assignments WHERE id = :id");
$stmt->execute(['id' => $id]);

set_flash('success', 'BHW Zone assignment removed.');
redirect('assignments/index.php');

