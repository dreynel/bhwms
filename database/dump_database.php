<?php
/**
 * Export current database schema and data to bhwms_database.sql
 */
require_once __DIR__ . '/../config/database.php';

$pdo = get_db_connection();

$tables = [
    'barangay_settings',
    'users',
    'households',
    'residents',
    'bhw_assignments',
    'health_services',
    'service_requests',
    'visit_schedules',
    'visit_logs',
    'followup_tasks',
    'inventory_items',
    'inventory_movements',
    'notifications',
    'notification_preferences',
    'audit_logs',
    'iso_evaluations',
    'email_otps',
    'profile_correction_requests'
];

$output = "-- =====================================================================\n";
$output .= "-- Barangay Health Worker Management System (BHWMS)\n";
$output .= "-- Database Dump for Hostinger & Local XAMPP Deployment\n";
$output .= "-- Barangay Pasil, Municipality of New Lucena, Province of Iloilo\n";
$output .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
$output .= "-- =====================================================================\n\n";
$output .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";

foreach ($tables as $table) {
    // Check if table exists
    $check = $pdo->query("SHOW TABLES LIKE '$table'")->fetch();
    if (!$check) continue;

    $createTable = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM)[1];
    $output .= "DROP TABLE IF EXISTS `$table`;\n";
    $output .= $createTable . ";\n\n";

    $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($rows)) {
        $cols = array_keys($rows[0]);
        $escapedCols = array_map(function($c) { return "`$c`"; }, $cols);
        $output .= "INSERT INTO `$table` (" . implode(', ', $escapedCols) . ") VALUES\n";
        
        $rowValues = [];
        foreach ($rows as $row) {
            $vals = array_map(function($v) use ($pdo) {
                if ($v === null) return "NULL";
                return $pdo->quote($v);
            }, array_values($row));
            $rowValues[] = "(" . implode(', ', $vals) . ")";
        }
        $output .= implode(",\n", $rowValues) . ";\n\n";
    }
}

$output .= "SET FOREIGN_KEY_CHECKS = 1;\n";

file_put_contents(__DIR__ . '/bhwms_database.sql', $output);
file_put_contents(__DIR__ . '/../bhwms_database.sql', $output);

echo "Successfully exported complete database dump to bhwms_database.sql (" . strlen($output) . " bytes)\n";

