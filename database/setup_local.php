<?php
/**
 * =====================================================================
 * Automatic Local Database Setup Script (Used by setuprun.bat)
 * BHWMS - Barangay Health Worker Management System
 * =====================================================================
 * - Connects to local MySQL using config/database.php settings
 * - Creates the database (`bhwms`) if it does not exist
 * - Imports `bhwms_database.sql` if tables are not yet initialized
 * - Safe to run repeatedly: never overwrites existing data
 * =====================================================================
 */

// Load credentials without triggering get_db_connection() die() on missing DB
if (file_exists(__DIR__ . '/../config/database.local.php')) {
    require_once __DIR__ . '/../config/database.local.php';
}

$dbHost = defined('DB_HOST') ? DB_HOST : (getenv('DB_HOST') ?: '127.0.0.1');
$dbPort = defined('DB_PORT') ? DB_PORT : (getenv('DB_PORT') ?: '3306');
$dbName = defined('DB_NAME') ? DB_NAME : (getenv('DB_NAME') ?: 'bhwms');
$dbUser = defined('DB_USER') ? DB_USER : (getenv('DB_USER') ?: 'root');
$dbPass = defined('DB_PASS') ? DB_PASS : (getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

$pdo = null;
$hostsToTry = [$dbHost];
if ($dbHost === '127.0.0.1') {
    $hostsToTry[] = 'localhost';
} elseif ($dbHost === 'localhost') {
    $hostsToTry[] = '127.0.0.1';
}

$lastError = '';
foreach ($hostsToTry as $host) {
    try {
        $pdo = new PDO("mysql:host={$host};port={$dbPort};charset=utf8mb4", $dbUser, $dbPass, $options);
        break;
    } catch (PDOException $e) {
        $lastError = $e->getMessage();
    }
}

if ($pdo === null) {
    fwrite(STDERR, "[ERROR] Could not connect to MySQL ({$dbHost}:{$dbPort} as '{$dbUser}').\n");
    fwrite(STDERR, "        Details: {$lastError}\n");
    if (stripos($lastError, 'Access denied') !== false || strpos($lastError, '[1045]') !== false) {
        fwrite(STDERR, "        Your local MySQL requires a different username/password.\n");
        fwrite(STDERR, "        Create config/database.local.php with your local DB_USER / DB_PASS (ignored by git).\n");
    } else {
        fwrite(STDERR, "        Please start MySQL in XAMPP Control Panel and try again.\n");
    }
    exit(1);
}

try {
    // 1. Create database if not exists
    $safeDbName = str_replace('`', '``', $dbName);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$safeDbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `{$safeDbName}`");

    // 2. Check if already initialized
    $existingTables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    $isInitialized = in_array('users', $existingTables, true) && in_array('barangay_settings', $existingTables, true);

    if ($isInitialized) {
        echo "[OK] Database `{$dbName}` is already set up (" . count($existingTables) . " tables found).\n";

        // Ensure newer profile_correction_requests table exists if upgrading an older local DB
        if (!in_array('profile_correction_requests', $existingTables, true)) {
            $migrationFile = __DIR__ . '/migrations/add_profile_correction_requests.sql';
            if (file_exists($migrationFile)) {
                $pdo->exec(file_get_contents($migrationFile));
                echo "[OK] Applied missing table: profile_correction_requests.\n";
            }
        }
        exit(0);
    }

    // 3. Import bhwms_database.sql
    $sqlPath = __DIR__ . '/../bhwms_database.sql';
    if (!file_exists($sqlPath)) {
        $sqlPath = __DIR__ . '/bhwms_database.sql';
    }
    if (!file_exists($sqlPath)) {
        fwrite(STDERR, "[ERROR] Could not find bhwms_database.sql to import.\n");
        exit(1);
    }

    echo "[SETUP] Initializing database `{$dbName}` from " . basename($sqlPath) . "...\n";
    $sql = file_get_contents($sqlPath);

    // Split SQL safely respecting single/double quotes and comments
    $statements = [];
    $buffer = '';
    $inSingle = false;
    $inDouble = false;
    $inBacktick = false;
    $len = strlen($sql);

    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        $next = ($i + 1 < $len) ? $sql[$i + 1] : '';

        // Skip -- single-line comments when not inside quotes
        if (!$inSingle && !$inDouble && !$inBacktick && $ch === '-' && $next === '-') {
            while ($i < $len && $sql[$i] !== "\n") {
                $i++;
            }
            continue;
        }

        // Skip /* ... */ block comments when not inside quotes
        if (!$inSingle && !$inDouble && !$inBacktick && $ch === '/' && $next === '*') {
            $i += 2;
            while ($i < $len && !($sql[$i] === '*' && (($i + 1 < $len) ? $sql[$i + 1] : '') === '/')) {
                $i++;
            }
            $i++;
            continue;
        }

        if ($ch === '\\' && ($inSingle || $inDouble)) {
            $buffer .= $ch;
            if ($i + 1 < $len) {
                $buffer .= $sql[++$i];
            }
            continue;
        }

        if ($ch === "'" && !$inDouble && !$inBacktick) {
            $inSingle = !$inSingle;
        } elseif ($ch === '"' && !$inSingle && !$inBacktick) {
            $inDouble = !$inDouble;
        } elseif ($ch === '`' && !$inSingle && !$inDouble) {
            $inBacktick = !$inBacktick;
        }

        if ($ch === ';' && !$inSingle && !$inDouble && !$inBacktick) {
            $trimmed = trim($buffer);
            if ($trimmed !== '') {
                $statements[] = $trimmed;
            }
            $buffer = '';
        } else {
            $buffer .= $ch;
        }
    }

    $trimmed = trim($buffer);
    if ($trimmed !== '') {
        $statements[] = $trimmed;
    }

    foreach ($statements as $stmt) {
        $pdo->exec($stmt);
    }

    $finalTables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "[OK] Database `{$dbName}` initialized successfully (" . count($finalTables) . " tables created).\n";
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, "[ERROR] Database setup failed: " . $e->getMessage() . "\n");
    exit(1);
}
