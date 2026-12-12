<?php
require_once __DIR__ . '/includes/functions.php';
$pdo = get_db_connection();
$cols = $pdo->query("DESCRIBE service_requests")->fetchAll(PDO::FETCH_ASSOC);
print_r($cols);

