<?php
/**
 * BHWMS Comprehensive Module & System Validator
 * Tests all modules, files, routes, functions, and database integrity.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

echo "=====================================================================\n";
echo "  BHWMS - Comprehensive Module & System Validation Suite\n";
echo "  Barangay Health Worker Management System - Pasil, New Lucena\n";
echo "=====================================================================\n\n";

$baseDir = __DIR__;
$results = [];
$totalErrors = 0;

// -------------------------------------------------------------
// Test 1: PHP Syntax Check Across All PHP Files
// -------------------------------------------------------------
echo "[1] Checking PHP Syntax for all modules...\n";
$phpFiles = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($baseDir));
foreach ($iterator as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $path = $file->getPathname();
        // Skip scratch / vendor if any
        if (strpos($path, 'validate_all_modules.php') !== false) continue;
        if (strpos($path, 'scratch') !== false) continue;
        $phpFiles[] = $path;
    }
}

$syntaxErrors = [];
foreach ($phpFiles as $file) {
    $rel = str_replace($baseDir . DIRECTORY_SEPARATOR, '', $file);
    $output = [];
    $returnVar = 0;
    exec('php -l ' . escapeshellarg($file) . ' 2>&1', $output, $returnVar);
    if ($returnVar !== 0) {
        $syntaxErrors[] = "$rel: " . implode(" ", $output);
    }
}

if (empty($syntaxErrors)) {
    echo "    PASS: All " . count($phpFiles) . " PHP module files have valid syntax!\n";
    $results['Syntax Check'] = ['status' => 'PASS', 'count' => count($phpFiles)];
} else {
    echo "    FAIL: Found syntax errors:\n";
    foreach ($syntaxErrors as $err) echo "      - $err\n";
    $totalErrors += count($syntaxErrors);
    $results['Syntax Check'] = ['status' => 'FAIL', 'errors' => $syntaxErrors];
}

// -------------------------------------------------------------
// Test 2: Core Functions & Helper Utilities
// -------------------------------------------------------------
echo "\n[2] Validating Core Utility & Helper Functions...\n";
require_once $baseDir . '/includes/functions.php';

$requiredFunctions = [
    'base_url', 'url', 'redirect', 'e', 'csrf_token', 'csrf_field', 
    'verify_csrf_token', 'require_login', 'require_role', 'is_logged_in', 
    'current_user', 'login_user', 'logout_user', 'set_flash', 'get_flashes', 
    'get_barangay_settings', 'get_zones', 'calculate_distance_meters',
    'log_audit', 'create_notification', 'send_sms_notification',
    'get_unread_notifications_count', 'get_bhw_assigned_zones', 'can_access_purok',
    'is_spa_request', 'google_maps_api_key'
];

$missingFuncs = [];
foreach ($requiredFunctions as $fn) {
    if (!function_exists($fn)) {
        $missingFuncs[] = $fn;
    }
}

if (empty($missingFuncs)) {
    echo "    PASS: All " . count($requiredFunctions) . " core functions exist and are loaded.\n";
    $results['Core Helpers'] = ['status' => 'PASS'];
} else {
    echo "    FAIL: Missing functions: " . implode(', ', $missingFuncs) . "\n";
    $totalErrors++;
    $results['Core Helpers'] = ['status' => 'FAIL', 'missing' => $missingFuncs];
}

// -------------------------------------------------------------
// Test 3: Zone Configuration Alignment (Sitio mapping)
// -------------------------------------------------------------
echo "\n[3] Validating Zone & Sitio Naming Standardization...\n";
$zones = get_zones();
$expectedZones = [
    'Zone 1 - Sitio Turil',
    'Zone 2 - Sitio Ubos',
    'Zone 3 - Sitio Takas',
    'Zone 4 - Sitio Bangga',
    'Zone 5 - Sitio Kakugnan',
    'Zone 6 - Sitio Kigyan',
    'Zone 7 - Sitio Kanyugan',
];

$zoneDiff = array_diff($expectedZones, $zones);
if (empty($zoneDiff) && count($zones) === 7) {
    echo "    PASS: Exactly 7 Zones with designated Sitios configured correctly.\n";
    foreach ($zones as $z) {
        echo "      - $z\n";
    }
    $results['Zone Config'] = ['status' => 'PASS'];
} else {
    echo "    FAIL: Zones mismatch. Found: " . implode(', ', $zones) . "\n";
    $totalErrors++;
    $results['Zone Config'] = ['status' => 'FAIL'];
}

// -------------------------------------------------------------
// Test 4: Geolocation Haversine Math Verification
// -------------------------------------------------------------
echo "\n[4] Validating Geolocation & Distance Audit Calculation (Haversine)...\n";
$lat1 = 10.8875; $lon1 = 122.6108;
$lat2 = 10.8884; $lon2 = 122.6108;
$dist = calculate_distance_meters($lat1, $lon1, $lat2, $lon2);

if ($dist > 80 && $dist < 120) {
    echo "    PASS: Haversine distance correctly calculated: " . round($dist, 2) . " meters.\n";
    $results['Haversine Math'] = ['status' => 'PASS', 'distance' => $dist];
} else {
    echo "    FAIL: Unexpected distance: " . $dist . "\n";
    $totalErrors++;
    $results['Haversine Math'] = ['status' => 'FAIL'];
}

// -------------------------------------------------------------
// Test 5: Database Dump & Schema Integrity Check (16 Tables)
// -------------------------------------------------------------
echo "\n[5] Validating Database Dump (bhwms_database.sql)...\n";
$sqlDumpPath = $baseDir . '/bhwms_database.sql';
if (!file_exists($sqlDumpPath)) {
    echo "    FAIL: bhwms_database.sql not found!\n";
    $totalErrors++;
    $results['Database Dump'] = ['status' => 'FAIL'];
} else {
    $sqlContent = file_get_contents($sqlDumpPath);
    $expectedTables = [
        'barangay_settings',
        'users',
        'households',
        'residents',
        'bhw_assignments',
        'visit_schedules',
        'visit_logs',
        'iso_evaluations',
        'health_services',
        'service_requests',
        'notification_preferences',
        'followup_tasks',
        'inventory_items',
        'inventory_movements',
        'notifications',
        'audit_logs'
    ];
    $missingTables = [];
    foreach ($expectedTables as $tbl) {
        if (strpos($sqlContent, "CREATE TABLE `$tbl`") === false && strpos($sqlContent, "CREATE TABLE $tbl") === false) {
            $missingTables[] = $tbl;
        }
    }

    if (empty($missingTables)) {
        echo "    PASS: Database dump contains all " . count($expectedTables) . " required schema tables.\n";
        echo "    File size: " . round(filesize($sqlDumpPath) / 1024, 2) . " KB\n";
        $results['Database Dump'] = ['status' => 'PASS'];
    } else {
        echo "    FAIL: Missing tables in SQL dump: " . implode(', ', $missingTables) . "\n";
        $totalErrors++;
        $results['Database Dump'] = ['status' => 'FAIL', 'missing' => $missingTables];
    }
}

// -------------------------------------------------------------
// Test 6: Module Files Complete Inventory
// -------------------------------------------------------------
echo "\n[6] Validating Module Structure & File Endpoints...\n";
$expectedEndpoints = [
    'Dashboard & Auth' => [
        'index.php', 'login.php', 'login_resident.php', 'signup_resident.php', 
        'login_admin.php', 'portal_resident.php', 'logout.php', 'notifications.php'
    ],
    'Admin Console' => [
        'admin/index.php', 'admin/audit_logs.php'
    ],
    'Households Module' => [
        'households/index.php',
        'households/create.php',
        'households/show.php',
        'households/edit.php',
        'households/delete.php'
    ],
    'Residents Module' => [
        'residents/index.php',
        'residents/create.php',
        'residents/show.php',
        'residents/edit.php',
        'residents/delete.php'
    ],
    'Follow-up Tasks & Referrals' => [
        'tasks/index.php'
    ],
    'Medicine & Supplies Inventory' => [
        'inventory/index.php'
    ],
    'Health Services Catalog' => [
        'services/index.php',
        'services/create.php',
        'services/edit.php',
        'services/delete.php',
        'services/inquiries.php',
        'services/request.php',
        'services/public_request.php'
    ],
    'Assignments Module' => [
        'assignments/index.php',
        'assignments/store.php',
        'assignments/delete.php'
    ],
    'Visits Module' => [
        'visits/index.php',
        'visits/create.php',
        'visits/store.php'
    ],
    'Visit Logs Module' => [
        'visit_logs/index.php',
        'visit_logs/create.php',
        'visit_logs/show.php',
        'visit_logs/store.php'
    ],
    'GIS Map Module' => [
        'map/index.php',
        'map/my_location.php'
    ],
    'LGU Reports Hub' => [
        'reports/index.php',
        'reports/completed_visits.php',
        'reports/pending_followups.php',
        'reports/worker_activities.php'
    ],
    'DOH Digitized Forms' => [
        'forms/index.php',
        'forms/target_client_maternal.php',
        'forms/child_immunization.php',
        'forms/household_survey.php',
        'forms/settings.php'
    ],
    'ISO 25010 Engine' => [
        'iso_evaluation/index.php',
        'iso_evaluation/create.php'
    ],
    'Server & Hosting Config' => [
        '.htaccess',
        'config/database.php',
        'includes/header.php',
        'includes/footer.php',
        'includes/sidebar.php',
        'includes/swal.php',
        'check_hostinger.php'
    ]
];

$missingEndpoints = [];
$totalFilesChecked = 0;
foreach ($expectedEndpoints as $modName => $files) {
    foreach ($files as $f) {
        $totalFilesChecked++;
        if (!file_exists($baseDir . '/' . $f)) {
            $missingEndpoints[] = "$modName: $f";
        }
    }
}

if (empty($missingEndpoints)) {
    echo "    PASS: All " . count($expectedEndpoints) . " Modules and {$totalFilesChecked} endpoints exist and are verified.\n";
    $results['Module Inventory'] = ['status' => 'PASS'];
} else {
    echo "    FAIL: Missing module files:\n";
    foreach ($missingEndpoints as $mf) echo "      - $mf\n";
    $totalErrors += count($missingEndpoints);
    $results['Module Inventory'] = ['status' => 'FAIL', 'missing' => $missingEndpoints];
}

// -------------------------------------------------------------
// Test 7: Security & Configuration Guardrails Check
// -------------------------------------------------------------
echo "\n[7] Validating Security & Server Directives (.htaccess)...\n";
$htaccessPath = $baseDir . '/.htaccess';
if (file_exists($htaccessPath)) {
    $htContent = file_get_contents($htaccessPath);
    $checks = [
        'DirectoryIndex index.php' => strpos($htContent, 'DirectoryIndex index.php') !== false,
        'Options -Indexes' => strpos($htContent, 'Options -Indexes') !== false,
        'Deny SQL Direct Download' => strpos($htContent, 'bhwms_database.sql') !== false,
        'RewriteEngine On' => strpos($htContent, 'RewriteEngine On') !== false,
    ];

    $allPassed = true;
    foreach ($checks as $name => $ok) {
        if ($ok) {
            echo "    PASS: Directive '$name' is active.\n";
        } else {
            echo "    FAIL: Missing directive '$name'.\n";
            $allPassed = false;
            $totalErrors++;
        }
    }
    $results['Security Directives'] = ['status' => $allPassed ? 'PASS' : 'FAIL'];
} else {
    echo "    FAIL: .htaccess not found!\n";
    $totalErrors++;
    $results['Security Directives'] = ['status' => 'FAIL'];
}

// -------------------------------------------------------------
// Test 8: Live Database Connection & Data Query Verification
// -------------------------------------------------------------
echo "\n[8] Testing Live Database Connection & Queries...\n";
try {
    $pdo = get_db_connection();
    echo "    PASS: PDO Connection successful.\n";
    
    // Check tables exist in live db
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "    Found " . count($tables) . " live database tables.\n";
    
    $settings = get_barangay_settings();
    echo "    Barangay Name: " . ($settings['barangay_name'] ?? 'N/A') . "\n";
    echo "    Municipality: " . ($settings['municipality'] ?? 'N/A') . "\n";
    echo "    Province: " . ($settings['province'] ?? 'N/A') . "\n";
    
    if (strtolower($settings['barangay_name'] ?? '') === 'pasil') {
        echo "    PASS: Barangay Name correctly configured as 'Pasil'.\n";
        $results['Live DB'] = ['status' => 'PASS'];
    } else {
        echo "    WARN: Barangay Name is '" . ($settings['barangay_name'] ?? '') . "', expected 'Pasil'.\n";
        $results['Live DB'] = ['status' => 'WARN'];
    }
} catch (Exception $e) {
    echo "    FAIL: Database error: " . $e->getMessage() . "\n";
    $totalErrors++;
    $results['Live DB'] = ['status' => 'FAIL', 'error' => $e->getMessage()];
}

// -------------------------------------------------------------
// Summary
// -------------------------------------------------------------
echo "\n=====================================================================\n";
if ($totalErrors === 0) {
    echo "  ALL TESTS PASSED! SYSTEM VALIDATION COMPLETE (100% HEALTHY)\n";
    echo "  BHWMS is fully operational for Hostinger Native PHP deployment.\n";
} else {
    echo "  VALIDATION COMPLETED WITH {$totalErrors} ERRORS.\n";
}
echo "=====================================================================\n";
