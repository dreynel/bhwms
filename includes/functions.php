<?php
/**
 * =====================================================================
 * System Helper Functions & Core Utilities
 * BHWMS - Barangay Health Worker Management System
 * Barangay Pasil, New Lucena, Iloilo
 * =====================================================================
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

/**
 * Escapes HTML characters for output security.
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Returns the application base URL with dynamic host and subdirectory detection.
 * Resolves the application subfolder relative to web document root.
 * Works seamlessly across XAMPP localhost and Hostinger hPanel/cPanel.
 */
function get_app_subfolder(): string
{
    static $subDir = null;
    if ($subDir !== null) {
        return $subDir;
    }

    $projectRoot = str_replace('\\', '/', realpath(dirname(__DIR__)) ?: dirname(__DIR__));
    $scriptFilename = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: ($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');

    if ($scriptFilename && $projectRoot && strpos($scriptFilename, $projectRoot) === 0) {
        $rel = substr($scriptFilename, strlen($projectRoot));
        if ($rel !== '' && substr($scriptName, -strlen($rel)) === $rel) {
            $subDir = trim(substr($scriptName, 0, strlen($scriptName) - strlen($rel)), '/');
            return $subDir;
        }
    }

    $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: ($_SERVER['DOCUMENT_ROOT'] ?? ''));
    if ($docRoot && strpos($projectRoot, $docRoot) === 0) {
        $subDir = trim(substr($projectRoot, strlen($docRoot)), '/');
        return $subDir;
    }

    $parts = explode('/', trim($scriptName, '/'));
    if (!empty($parts) && strtolower($parts[0]) === 'bhwms') {
        $subDir = 'BHWMS';
        return $subDir;
    }

    $subDir = '';
    return $subDir;
}

/**
 * Returns the application base URL with dynamic host, reverse-proxy SSL, and subdirectory detection.
 */
function base_url(string $path = ''): string
{
    static $baseUrl = null;

    if ($baseUrl === null) {
        if (defined('BASE_URL') && BASE_URL) {
            $baseUrl = rtrim(BASE_URL, '/');
        } else {
            // Full proxy-aware HTTPS detection (Hostinger, Cloudflare, LiteSpeed, Nginx)
            $isHttps = false;
            if (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') {
                $isHttps = true;
            } elseif (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
                $isHttps = true;
            } elseif (isset($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower($_SERVER['HTTP_X_FORWARDED_SSL']) === 'on') {
                $isHttps = true;
            } elseif (isset($_SERVER['HTTP_CF_VISITOR']) && strpos($_SERVER['HTTP_CF_VISITOR'], 'https') !== false) {
                $isHttps = true;
            } elseif (isset($_SERVER['HTTP_X_FORWARDED_PORT']) && (int)$_SERVER['HTTP_X_FORWARDED_PORT'] === 443) {
                $isHttps = true;
            } elseif (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) {
                $isHttps = true;
            }

            $protocol = $isHttps ? 'https://' : 'http://';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $subDir = get_app_subfolder();

            $baseUrl = rtrim($protocol . $host . ($subDir !== '' ? '/' . $subDir : ''), '/');
        }
    }

    $cleanPath = ltrim($path, '/');
    return $cleanPath !== '' ? $baseUrl . '/' . $cleanPath : $baseUrl;
}

/**
 * Root-relative asset URL helper for stylesheets, scripts, and media.
 * Guaranteed 0% Mixed Content (HTTP/HTTPS) issues on Hostinger and includes
 * automatic timestamp-based cache busting (?v=timestamp) to bypass LiteSpeed/CDN caches.
 */
function asset_url(string $path = ''): string
{
    static $assetSub = null;
    if ($assetSub === null) {
        $assetSub = get_app_subfolder();
    }
    $cleanPath = ltrim($path, '/');
    $prefix = $assetSub !== '' ? '/' . $assetSub : '';
    $url = $cleanPath !== '' ? $prefix . '/' . $cleanPath : ($prefix ?: '/');

    // Add cache busting version query string if local file exists
    $localFile = dirname(__DIR__) . '/' . $cleanPath;
    if ($cleanPath !== '' && file_exists($localFile)) {
        $url .= '?v=' . filemtime($localFile);
    }
    return $url;
}

/**
 * Convenience URL generator.
 */
function url(string $path = ''): string
{
    return base_url($path);
}

/**
 * Redirects to a relative or absolute URL and exits.
 */
function redirect(string $path): void
{
    if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0) {
        header("Location: " . $path);
    } else {
        header("Location: " . base_url($path));
    }
    exit;
}

/**
 * Detects if the current HTTP request is an AJAX / SPA dynamic fragment request.
 */
function is_spa_request(): bool
{
    if (!empty($_SERVER['HTTP_X_SPA_REQUEST'])) {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        return true;
    }
    if (isset($_GET['spa']) && $_GET['spa'] === '1') {
        return true;
    }
    return false;
}

/**
 * Flash message management.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash_messages'][] = [
        'type' => $type, // success, warning, error, info
        'message' => $message,
    ];
}

function get_flashes(): array
{
    if (!empty($_SESSION['flash_messages'])) {
        $flashes = $_SESSION['flash_messages'];
        unset($_SESSION['flash_messages']);
        return $flashes;
    }
    return [];
}

/**
 * Authentication & Role Utilities.
 */
function is_logged_in(): bool
{
    return !empty($_SESSION['user']) && !empty($_SESSION['user']['id']);
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function has_role($roles): bool
{
    if (!is_logged_in()) {
        return false;
    }
    $userRole = $_SESSION['user']['role'] ?? '';
    if (is_array($roles)) {
        foreach ($roles as $r) {
            if ($userRole === $r) return true;
            if ($r === 'health_officer' && in_array($userRole, ['health_officer', 'supervisor', 'secretary'])) return true;
            if ($r === 'admin' && in_array($userRole, ['admin', 'captain'])) return true;
        }
        return false;
    }
    if ($roles === 'health_officer' && in_array($userRole, ['health_officer', 'supervisor', 'secretary'])) return true;
    if ($roles === 'admin' && in_array($userRole, ['admin', 'captain'])) return true;
    return $userRole === $roles;
}

function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('error', 'Please log in to access this page.');
        redirect('login.php');
    }
}

function require_role($roles): void
{
    require_login();
    if (!has_role($roles)) {
        set_flash('error', 'Unauthorized access. You do not have permission for this section.');
        redirect('index.php');
    }
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role'],
        'phone_number' => $user['phone_number'] ?? '',
        'purok' => $user['purok'] ?? '',
        'assigned_barangay' => $user['assigned_barangay'] ?? 'Pasil',
    ];
    log_audit('LOGIN', 'Authentication', (string)$user['id'], 'User logged in successfully');
}

function logout_user(): void
{
    if (is_logged_in()) {
        log_audit('LOGOUT', 'Authentication', (string)($_SESSION['user']['id'] ?? ''), 'User logged out');
    }
    unset($_SESSION['user']);
    session_destroy();
    session_start();
}

/**
 * CSRF Protection Token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function verify_csrf(): bool
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        return !empty($token) && hash_equals($_SESSION['csrf_token'] ?? '', $token);
    }
    return true;
}

function verify_csrf_token(): bool
{
    return verify_csrf();
}

/**
 * Geolocation & Haversine Distance Calculation (Specific Objective 4)
 * Calculates distance between two coordinates in meters.
 */
function calculate_distance(float $lat1, float $lon1, float $lat2, float $lon2): float
{
    $earthRadius = 6371000; // in meters

    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);

    $a = sin($dLat / 2) * sin($dLat / 2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon / 2) * sin($dLon / 2);

    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

    return round($earthRadius * $c, 2);
}

function calculate_distance_meters(float $lat1, float $lon1, float $lat2, float $lon2): float
{
    return calculate_distance($lat1, $lon1, $lat2, $lon2);
}

function is_within_threshold(float $lat1, float $lon1, float $lat2, float $lon2, float $maxDistanceMeters = 300.0): bool
{
    $dist = calculate_distance($lat1, $lon1, $lat2, $lon2);
    return $dist <= $maxDistanceMeters;
}

/**
 * Returns the Google Maps API Key from configuration or environment.
 *
 * @return string
 */
function google_maps_api_key(): string
{
    if (defined('GOOGLE_MAPS_API_KEY')) {
        return GOOGLE_MAPS_API_KEY;
    }
    return getenv('GOOGLE_MAPS_API_KEY') ?: 'YOUR_GOOGLE_MAPS_API_KEY_HERE';
}

/**
 * ISO/IEC 25010:2011 Metric Calculation Utilities (Specific Objective 6)
 */
function calculate_iso_mean(array $scores): float
{
    $cleanScores = array_filter($scores, 'is_numeric');
    if (empty($cleanScores)) {
        return 0.0;
    }
    return round(array_sum($cleanScores) / count($cleanScores), 2);
}

function get_iso_interpretation(float $mean): string
{
    if ($mean >= 4.50) return 'Excellent (Very High Quality)';
    if ($mean >= 3.50) return 'Very Satisfactory (High Quality)';
    if ($mean >= 2.50) return 'Satisfactory (Moderate Quality)';
    if ($mean >= 1.50) return 'Fair (Needs Improvement)';
    return 'Poor (Unacceptable Quality)';
}

/**
 * Barangay Settings & Zone Directory Helper.
 */
function get_barangay_settings(): array
{
    static $settings = null;
    if ($settings === null) {
        $pdo = get_db_connection();
        $stmt = $pdo->query("SELECT * FROM barangay_settings LIMIT 1");
        $row = $stmt->fetch();
        if ($row) {
            $settings = $row;
            if (!empty($settings['purok_list'])) {
                $decoded = json_decode($settings['purok_list'], true);
                $settings['zones'] = is_array($decoded) ? $decoded : [];
            }
        } else {
            $settings = [
                'barangay_name' => 'Pasil',
                'municipality' => 'New Lucena',
                'province' => 'Iloilo',
                'captain_name' => 'Hon. Jose R. Maravilla',
                'health_officer_name' => 'Dr. Maria Santos, MD',
                'contact_phone' => '(033) 540-1234',
                'office_address' => 'Barangay Health Station, Pasil, New Lucena, 5005 Iloilo',
                'system_announcement' => 'BHW Health Caravan & Maternal Care Immunization scheduled this Thursday at Barangay Hall.',
                'zones' => []
            ];
        }

        if (empty($settings['zones'])) {
            $settings['zones'] = [
                'Zone 1 - Sitio Turil',
                'Zone 2 - Sitio Ubos',
                'Zone 3 - Sitio Takas',
                'Zone 4 - Sitio Bangga',
                'Zone 5 - Sitio Kakugnan',
                'Zone 6 - Sitio Kigyan',
                'Zone 7 - Sitio Kanyugan'
            ];
        }
    }
    return $settings;
}

function get_zones(): array
{
    $settings = get_barangay_settings();
    return $settings['zones'];
}

/**
 * =====================================================================
 * OVERHAUL ENHANCEMENTS: Audit, Notifications, Permissions & Privacy
 * Philippine Data Privacy Act of 2012 (RA 10173) Compliance
 * =====================================================================
 */

/**
 * Records an immutable audit log entry for sensitive data operations.
 */
function log_audit(string $action, string $module, ?string $recordId = null, ?string $details = null): void
{
    try {
        $pdo = get_db_connection();
        $currentUser = current_user();
        $userId = $currentUser['id'] ?? null;
        $userName = $currentUser['name'] ?? 'System / Anonymous';
        $userRole = $currentUser['role'] ?? 'public';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        $stmt = $pdo->prepare("
            INSERT INTO audit_logs (user_id, user_name, user_role, action, module, record_id, details, ip_address, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$userId, $userName, $userRole, $action, $module, $recordId, $details, $ip]);
    } catch (Throwable $e) {
        // Silently prevent audit logger failure from blocking core transaction
    }
}

/**
 * Creates in-app and optional SMS notification for users or roles.
 * Supports both 6-arg ($userId, $targetRole, $title, $message, $type, $linkUrl)
 * and 5-arg ($userId, $title, $message, $type, $linkUrl) invocation signatures.
 */
function create_notification(?int $userId, $arg2 = null, $arg3 = '', $arg4 = '', $arg5 = 'general', $arg6 = null): bool
{
    try {
        $validRoles = ['admin', 'secretary', 'bhw', 'resident', 'health_officer', 'all'];

        // Determine whether $arg2 is a targetRole or a title
        if ($arg2 !== null && !in_array($arg2, $validRoles, true) && func_num_args() <= 5) {
            // Invocation: ($userId, $title, $message, $type, $linkUrl)
            $targetRole = null;
            $title = (string)$arg2;
            $message = (string)$arg3;
            $type = (string)$arg4;
            $linkUrl = ($arg5 !== 'general' && $arg5 !== null) ? (string)$arg5 : null;
        } else {
            // Invocation: ($userId, $targetRole, $title, $message, $type, $linkUrl)
            $targetRole = $arg2 !== null ? (string)$arg2 : null;
            $title = (string)$arg3;
            $message = (string)$arg4;
            $type = (string)$arg5;
            $linkUrl = $arg6 !== null ? (string)$arg6 : null;
        }

        // Sanitize link_url if numeric (e.g. entity ID passed instead of route)
        if ($linkUrl !== null && is_numeric($linkUrl)) {
            if ($type === 'inventory') {
                $linkUrl = 'inventory/index.php';
            } elseif ($type === 'task') {
                $linkUrl = 'tasks/index.php';
            } elseif ($type === 'service') {
                $linkUrl = 'services/index.php';
            } else {
                $linkUrl = null;
            }
        }

        // Map and validate ENUM type: enum('announcement','schedule_change','cancellation','appointment','reminder','task','general')
        $typeMap = [
            'inventory' => 'reminder',
            'service' => 'announcement',
            'service_request' => 'appointment',
            'rescheduled' => 'schedule_change',
            'cancelled' => 'cancellation',
        ];
        $cleanType = strtolower(trim((string)$type));
        if (isset($typeMap[$cleanType])) {
            $cleanType = $typeMap[$cleanType];
        }
        $allowedTypes = ['announcement', 'schedule_change', 'cancellation', 'appointment', 'reminder', 'task', 'general'];
        if (!in_array($cleanType, $allowedTypes, true)) {
            $cleanType = 'general';
        }

        $pdo = get_db_connection();
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, target_role, title, message, type, link_url, is_read, created_at)
            VALUES (?, ?, ?, ?, ?, ?, 0, NOW())
        ");
        $stmt->execute([$userId, $targetRole, $title, $message, $cleanType, $linkUrl]);

        // If target is a specific user with a verified phone, check SMS preference
        if ($userId) {
            $stmtUser = $pdo->prepare("SELECT phone_number FROM users WHERE id = ?");
            $stmtUser->execute([$userId]);
            $phone = $stmtUser->fetchColumn();
            if ($phone) {
                send_sms_notification($phone, "$title: $message");
            }
        }
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * Dispatches health service announcements to targeted residents.
 */
function dispatch_announcement_to_targets(int $serviceId, array $eventData): array
{
    try {
        $pdo = get_db_connection();
        $title = $eventData['title'] ?? 'Health Program';
        $targetPurok = $eventData['target_purok'] ?? '';
        $venue = $eventData['venue'] ?? 'Barangay Health Station';
        $eventDate = $eventData['event_date'] ?? date('Y-m-d');
        $message = "Announcement: {$title} scheduled on {$eventDate} at {$venue}.";

        if (!empty($targetPurok) && strcasecmp($targetPurok, 'all') !== 0 && strcasecmp($targetPurok, 'all puroks') !== 0) {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE role = 'resident' AND purok = ? AND is_active = 1");
            $stmt->execute([$targetPurok]);
        } else {
            $stmt = $pdo->query("SELECT id FROM users WHERE role = 'resident' AND is_active = 1");
        }
        $residents = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $totalTargets = count($residents);
        $sentCount = 0;

        // Create broadcast notification for resident role
        create_notification(null, 'resident', "Health Notice: {$title}", $message, 'announcement', 'services/index.php');

        // Create individual notifications for matching residents
        foreach ($residents as $rId) {
            create_notification((int)$rId, null, "Health Notice: {$title}", $message, 'announcement', 'services/index.php');
            $sentCount++;
        }

        return [
            'sent' => $sentCount,
            'total' => $totalTargets,
            'success' => true
        ];
    } catch (Throwable $e) {
        return [
            'sent' => 0,
            'total' => 0,
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}

/**
 * Dispatches SMS notification via configured provider (Semaphore, PhilSMS, or Generic API).
 * Implements Section 7: If not configured, gracefully logs and continues.
 */
function send_sms_notification(string $phoneNumber, string $messageText): array
{
    $settings = get_barangay_settings();
    $smsEnabled = !empty($settings['sms_enabled']);
    $apiKey = $settings['sms_api_key'] ?? '';
    $provider = strtolower($settings['sms_provider'] ?? 'semaphore');
    $senderName = $settings['sms_sender_name'] ?? 'BHWMS';

    if (!$smsEnabled || empty($apiKey)) {
        return [
            'success' => false,
            'message' => 'SMS Gateway is not enabled or API key is not configured in Barangay Settings.'
        ];
    }

    // Clean phone number (format: 09XXXXXXXXX)
    $cleanPhone = preg_replace('/[^0-9]/', '', $phoneNumber);
    if (strlen($cleanPhone) === 12 && substr($cleanPhone, 0, 2) === '63') {
        $cleanPhone = '0' . substr($cleanPhone, 2);
    }

    if (strlen($cleanPhone) !== 11) {
        return ['success' => false, 'message' => 'Invalid Philippine mobile number format.'];
    }

    try {
        if ($provider === 'semaphore') {
            $url = 'https://api.semaphore.co/api/v4/messages';
            $postData = [
                'apikey' => $apiKey,
                'number' => $cleanPhone,
                'message' => $messageText,
                'sendername' => $senderName
            ];

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            return [
                'success' => ($httpCode >= 200 && $httpCode < 300),
                'response' => $response
            ];
        }

        return ['success' => false, 'message' => 'Configured SMS provider is not supported.'];
    } catch (Throwable $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Returns unread notifications count for specified or current authenticated user.
 */
function get_unread_notifications_count(?int $userId = null): int
{
    if (!$userId && is_logged_in()) {
        $userId = (int)current_user()['id'];
    }
    if (!$userId) return 0;

    try {
        $pdo = get_db_connection();
        $role = '';
        if (is_logged_in() && (int)current_user()['id'] === $userId) {
            $role = current_user()['role'];
        } else {
            $stmtUser = $pdo->prepare("SELECT role FROM users WHERE id = ?");
            $stmtUser->execute([$userId]);
            $role = (string)$stmtUser->fetchColumn();
        }

        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM notifications
            WHERE is_read = 0 AND (user_id = ? OR target_role = ? OR target_role = 'all')
        ");
        $stmt->execute([$userId, $role]);
        return (int)$stmt->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

/**
 * Returns BHW's assigned puroks/sitios.
 * Enforces Section 2.C: BHW scoped access.
 */
function get_bhw_assigned_zones(?int $userId = null): array
{
    if (!$userId && is_logged_in()) {
        $userId = current_user()['id'];
    }
    if (!$userId) return [];

    try {
        $pdo = get_db_connection();
        $stmt = $pdo->prepare("
            SELECT purok FROM bhw_assignments 
            WHERE user_id = ? AND status = 'active'
        ");
        $stmt->execute([$userId]);
        $zones = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // Also check default purok in user record
        if (empty($zones)) {
            $stmtUser = $pdo->prepare("SELECT purok FROM users WHERE id = ?");
            $stmtUser->execute([$userId]);
            $defaultPurok = $stmtUser->fetchColumn();
            if ($defaultPurok) $zones[] = $defaultPurok;
        }
        return $zones;
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * Validates if the current user can access data for a specific Purok/Sitio.
 * Admins & Health Officers have global access; BHWs have assigned zone access.
 */
function can_access_purok(?string $purok): bool
{
    if (!is_logged_in()) return false;
    if (has_role(['admin', 'health_officer', 'secretary'])) return true;
    if (empty($purok)) return true;

    $assigned = get_bhw_assigned_zones();
    return in_array($purok, $assigned);
}

/**
 * Ensures the profile_correction_requests table exists (safe auto-migration).
 */
function ensure_profile_correction_requests_table(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `profile_correction_requests` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `resident_user_id` INT UNSIGNED NOT NULL,
                `resident_id` INT UNSIGNED DEFAULT NULL,
                `household_id` INT UNSIGNED DEFAULT NULL,
                `current_purok` VARCHAR(100) DEFAULT NULL,
                `requested_first_name` VARCHAR(100) DEFAULT NULL,
                `requested_middle_name` VARCHAR(100) DEFAULT NULL,
                `requested_last_name` VARCHAR(100) DEFAULT NULL,
                `requested_suffix` VARCHAR(20) DEFAULT NULL,
                `requested_date_of_birth` DATE DEFAULT NULL,
                `requested_sex` VARCHAR(20) DEFAULT NULL,
                `requested_purok` VARCHAR(100) DEFAULT NULL,
                `reason` TEXT NOT NULL,
                `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
                `reviewed_by` INT UNSIGNED DEFAULT NULL,
                `review_notes` TEXT DEFAULT NULL,
                `reviewed_at` DATETIME DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_pcr_user` (`resident_user_id`),
                KEY `idx_pcr_resident` (`resident_id`),
                KEY `idx_pcr_status` (`status`),
                KEY `idx_pcr_purok` (`current_purok`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        $checked = true;
    } catch (Throwable $e) {
        // Ignore if table already exists or cannot be altered
    }
}

/**
 * Counts pending resident profile correction requests visible to the current staff user.
 */
function get_pending_correction_requests_count(): int
{
    if (!is_logged_in() || has_role('resident')) {
        return 0;
    }
    try {
        $pdo = get_db_connection();
        ensure_profile_correction_requests_table($pdo);

        $isBhw = has_role('bhw') && !has_role(['admin', 'captain', 'secretary', 'health_officer']);
        if ($isBhw) {
            $zones = get_bhw_assigned_zones();
            if (empty($zones)) {
                return 0;
            }
            $placeholders = implode(',', array_fill(0, count($zones), '?'));
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM profile_correction_requests WHERE status = 'pending' AND current_purok IN ($placeholders)");
            $stmt->execute($zones);
            return (int)$stmt->fetchColumn();
        }

        return (int)$pdo->query("SELECT COUNT(*) FROM profile_correction_requests WHERE status = 'pending'")->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

/**
 * Refreshes the logged-in user's session data from the database.
 */
function refresh_current_user_session(PDO $pdo, int $userId): void
{
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user) {
        $_SESSION['user'] = [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'phone_number' => $user['phone_number'] ?? '',
            'purok' => $user['purok'] ?? '',
            'assigned_barangay' => $user['assigned_barangay'] ?? 'Pasil',
            'id_type' => $user['id_type'] ?? '',
            'valid_id_photo' => $user['valid_id_photo'] ?? '',
            'selfie_photo' => $user['selfie_photo'] ?? '',
            'verification_status' => $user['verification_status'] ?? '',
        ];
    }
}

// ==========================================
// PHP 7.4 / 8.x Compatibility Polyfills
// ==========================================
if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

if (!function_exists('str_starts_with')) {
    function str_starts_with(string $haystack, string $needle): bool {
        return $needle === '' || strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}

if (!function_exists('str_ends_with')) {
    function str_ends_with(string $haystack, string $needle): bool {
        if ($needle === '') return true;
        $diff = strlen($haystack) - strlen($needle);
        return $diff >= 0 && strpos($haystack, $needle, $diff) !== false;
    }
}
