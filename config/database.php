<?php
/**
 * =====================================================================
 * Database Configuration & Connection (PDO)
 * BHWMS - Barangay Health Worker Management System
 * =====================================================================
 * Local XAMPP / MySQL Setup (Default):
 * 1. Start Apache and MySQL in XAMPP Control Panel
 * 2. Open http://localhost/phpmyadmin and create a database named `bhwms`
 * 3. Import `bhwms_database.sql` into the `bhwms` database
 * 4. Open http://localhost/BHWMS/ (or run `run.bat` for http://localhost:8000)
 *
 * Optional: Override credentials via environment variables (DB_HOST, DB_PORT,
 * DB_NAME, DB_USER, DB_PASS) or by creating `config/database.local.php`.
 * =====================================================================
 */

// Optional local/deployment override file (ignored by git)
if (file_exists(__DIR__ . '/database.local.php')) {
    require_once __DIR__ . '/database.local.php';
}

// Database Credentials (Defaults to Local XAMPP / MySQL)
if (!defined('DB_HOST')) define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
if (!defined('DB_PORT')) define('DB_PORT', getenv('DB_PORT') ?: '3306');
if (!defined('DB_NAME')) define('DB_NAME', getenv('DB_NAME') ?: 'bhwms');
if (!defined('DB_USER')) define('DB_USER', getenv('DB_USER') ?: 'root');
if (!defined('DB_PASS')) define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

// Optional Base URL Override (Leave empty string '' for automatic detection)
if (!defined('BASE_URL')) define('BASE_URL', getenv('BASE_URL') ?: '');

// Google Maps JavaScript API Configuration (Optional; Leaflet/OpenStreetMap works out-of-the-box)
if (!defined('GOOGLE_MAPS_API_KEY')) define('GOOGLE_MAPS_API_KEY', getenv('GOOGLE_MAPS_API_KEY') ?: 'YOUR_GOOGLE_MAPS_API_KEY_HERE');

/**
 * Returns a shared PDO database connection instance.
 *
 * @return PDO
 */
function get_db_connection(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Local fallback between 127.0.0.1 and localhost (e.g., socket vs TCP on XAMPP/Linux/macOS)
            if (in_array(DB_HOST, ['127.0.0.1', 'localhost'], true)) {
                $altHost = DB_HOST === '127.0.0.1' ? 'localhost' : '127.0.0.1';
                try {
                    $localDsn = "mysql:host=" . $altHost . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
                    $pdo = new PDO($localDsn, DB_USER, DB_PASS, $options);
                    return $pdo;
                } catch (Throwable $localEx) {
                    // Alternate local host also failed; proceed to report error
                }
            }

            // Friendly error message for users/examiners
            die("<div style='font-family:sans-serif;padding:30px;background:#fef2f2;border:1px solid #f87171;color:#991b1b;border-radius:12px;max-width:640px;margin:50px auto;box-shadow:0 10px 15px -3px rgba(0,0,0,0.1);'>"
                . "<h2 style='margin-top:0;'>⚠️ Database Connection Notice</h2>"
                . "<p>Unable to connect to MySQL database <code>" . htmlspecialchars(DB_NAME) . "</code> on <code>" . htmlspecialchars(DB_HOST) . ":" . htmlspecialchars(DB_PORT) . "</code>.</p>"
                . "<ol style='line-height:1.7;padding-left:20px;'>"
                . "<li>Make sure <strong>MySQL</strong> is running in XAMPP Control Panel.</li>"
                . "<li>Open <strong>phpMyAdmin</strong> (<code>http://localhost/phpmyadmin</code>), create a database named <code>" . htmlspecialchars(DB_NAME) . "</code>, and import <code>bhwms_database.sql</code>.</li>"
                . "<li>If your local MySQL uses a different user/password, update <code>config/database.php</code> (or create <code>config/database.local.php</code>).</li>"
                . "</ol>"
                . "<p><strong>Error details:</strong> " . htmlspecialchars($e->getMessage()) . "</p>"
                . "</div>");
        }
    }

    return $pdo;
}

// Global convenience accessor
$pdo = get_db_connection();
