<?php
require 'includes/functions.php';
$pdo = get_db_connection();
$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
print_r($tables);

