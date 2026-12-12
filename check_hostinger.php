<?php
/**
 * Hostinger Environment & Connectivity Diagnostic Tool
 * BHWMS - Barangay Health Worker Management System
 * Hostinger & Production Environment Diagnostics Tool
 * Access via browser: https://yourdomain.com/check_hostinger.php
 * Or locally: http://localhost/BHWMS/check_hostinger.php
 * 
 * Tests:
 * 1. Base URL & Asset URL computation
 * 2. HTTPS / Reverse Proxy Header detection
 * 3. File existence & permissions for CSS/JS
 * 4. CSS file accessibility and visual test
 * 5. Database connectivity
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('display_errors', 1);

$phpVersion = PHP_VERSION;
$serverSoftware = $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown';
$docRoot = $_SERVER['DOCUMENT_ROOT'] ?? 'Unknown';
$currentDir = __DIR__;
$pdoInstalled = extension_loaded('pdo') && extension_loaded('pdo_mysql');
require_once __DIR__ . '/includes/functions.php';

// Test DB Connection
$appSubfolder = get_app_subfolder();
$baseUrl = base_url();
$cssUrl = asset_url('assets/css/app.css');
$cssPhysicalPath = __DIR__ . '/assets/css/app.css';
$cssExists = file_exists($cssPhysicalPath);
$cssSize = $cssExists ? filesize($cssPhysicalPath) : 0;
$cssMtime = $cssExists ? date('Y-m-d H:i:s', filemtime($cssPhysicalPath)) : 'N/A';

// Check DB connection
$dbStatus = 'Not tested';
$dbMessage = '';
$dbConfigPath = __DIR__ . '/config/database.php';
$hasDbConfig = file_exists($dbConfigPath);

if ($hasDbConfig) {
$dbColor = 'secondary';
if (file_exists(__DIR__ . '/config/database.php')) {
    try {
        require_once $dbConfigPath;
        $pdo = get_db_connection();
        $stmt = $pdo->query("SELECT COUNT(*) FROM users");
        $userCount = $stmt->fetchColumn();
        $dbStatus = 'Connected Successfully';
        $dbMessage = "Database is online! Found {$userCount} user accounts in the master database.";
    } catch (Throwable $e) {
        $dbStatus = 'Connection Failed';
        $dbMessage = $e->getMessage();
        require_once __DIR__ . '/config/database.php';
        $db = getDB();
        if ($db) {
            $dbStatus = 'Connected successfully';
            $dbColor = 'success';
        } else {
            $dbStatus = 'Connection returned null';
            $dbColor = 'warning';
        }
    } catch (\Throwable $e) {
        $dbStatus = 'Connection failed: ' . htmlspecialchars($e->getMessage());
        $dbColor = 'danger';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hostinger Environment Diagnostic - BHWMS</title>
    <!-- Bootstrap 5.3 CSS -->
    <title>BHWMS - Hostinger Diagnostic & CSS Validator</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/app.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- BHWMS Custom App CSS (Tested with asset_url) -->
    <link rel="stylesheet" href="<?php echo htmlspecialchars($cssUrl); ?>">

    <style>
        .diag-badge { font-family: monospace; font-size: 0.9rem; }
        .code-box { background: #1e293b; color: #f8fafc; padding: 1rem; border-radius: 0.5rem; font-family: monospace; font-size: 0.85rem; max-height: 250px; overflow-y: auto; }
        /* Verification box using app.css styles if loaded */
        .test-card {
            border: 2px dashed #0d9488;
            background: rgba(13, 148, 136, 0.05);
            border-radius: 12px;
            padding: 1.5rem;
        }
    </style>
</head>
<body class="bg-slate-900 text-slate-100 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-xl w-full bg-slate-800 border border-slate-700 rounded-3xl p-6 sm:p-8 shadow-2xl space-y-6">
        <div class="flex items-center space-x-3 border-b border-slate-700 pb-4">
            <div class="w-12 h-12 rounded-2xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-2xl font-bold">
                <i class="fa-solid fa-server"></i>
            </div>
            <div>
                <h1 class="text-xl font-bold text-white">Hostinger Diagnostic Check</h1>
                <p class="text-xs text-slate-400">BHWMS Native PHP Deployment</p>
            </div>
<body class="bg-light">

<div class="container py-5" style="max-width: 900px;">

    <!-- Header -->
    <div class="d-flex align-items-center justify-content-between pb-3 mb-4 border-bottom">
        <div>
            <h1 class="h3 fw-bold text-dark mb-1">
                <i class="bi bi-shield-check text-teal me-2" style="color: #0d9488;"></i>Hostinger & CSS Diagnostic Tool
            </h1>
            <p class="text-muted mb-0 small">Validates SSL proxy, path resolution, and asset delivery for BHWMS</p>
        </div>
        <a href="<?php echo htmlspecialchars($baseUrl); ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to Home
        </a>
    </div>

        <div class="space-y-3 text-xs">
            <!-- PHP Web Server Status -->
            <div class="p-3.5 rounded-xl bg-slate-900/80 border border-slate-700/60 flex items-center justify-between">
                <div>
                    <p class="font-bold text-slate-300">PHP Native Engine</p>
                    <p class="text-[11px] text-slate-400">Version <?= htmlspecialchars($phpVersion) ?> (<?= htmlspecialchars($serverSoftware) ?>)</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-300 flex items-center">
                    <i class="fa-solid fa-circle-check mr-1.5"></i> Active
                </span>
            </div>
    <!-- Live CSS Verification Alert -->
    <div class="test-card mb-4">
        <h5 class="fw-bold mb-2">
            <i class="bi bi-palette me-2 text-teal" style="color: #0d9488;"></i>Visual CSS Test Box
        </h5>
        <p class="mb-2 text-muted small">
            This card tests custom classes defined in <code>assets/css/app.css</code>. If custom CSS is working, the badges and buttons below will show rounded pills, teal gradients, and smooth typography:
        </p>
        <div class="d-flex flex-wrap gap-2 align-items-center pt-2">
            <span class="badge bg-teal" style="background-color: #0d9488; padding: 8px 14px; font-weight: 600;">Teal Badge</span>
            <span class="btn-theme-gradient" style="padding: 6px 16px; border-radius: 8px; font-size: 0.85rem;">Theme Gradient</span>
            <button class="btn btn-primary btn-sm rounded-pill px-3 shadow-sm">Bootstrap Button</button>
            <span class="text-success small fw-semibold">
                <i class="bi bi-check-circle-fill me-1"></i>CSS URL: <code><?php echo htmlspecialchars($cssUrl); ?></code>
            </span>
        </div>
    </div>

            <!-- PDO MySQL Extension -->
            <div class="p-3.5 rounded-xl bg-slate-900/80 border border-slate-700/60 flex items-center justify-between">
                <div>
                    <p class="font-bold text-slate-300">PDO MySQL Extension</p>
                    <p class="text-[11px] text-slate-400">Required for database operations</p>
    <!-- Status Cards Grid -->
    <div class="row g-3 mb-4">
        <!-- CSS File Status -->
        <div class="col-md-6">
            <div class="card h-100 shadow-sm border-0">
                <div class="card-body">
                    <h6 class="card-subtitle text-muted mb-2">CSS File on Disk</h6>
                    <div class="d-flex align-items-center mb-2">
                        <?php if ($cssExists && $cssSize > 0): ?>
                            <span class="badge bg-success me-2">FOUND</span>
                            <span class="fw-bold text-dark"><?php echo number_format($cssSize); ?> bytes</span>
                        <?php else: ?>
                            <span class="badge bg-danger me-2">MISSING</span>
                            <span class="fw-bold text-danger">File not found!</span>
                        <?php endif; ?>
                    </div>
                    <small class="text-muted d-block">
                        <strong>Last Modified:</strong> <?php echo htmlspecialchars($cssMtime); ?>
                    </small>
                    <small class="text-muted text-break d-block mt-1">
                        <strong>Path:</strong> <?php echo htmlspecialchars($cssPhysicalPath); ?>
                    </small>
                </div>
                <?php if ($pdoInstalled): ?>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-300 flex items-center">
                        <i class="fa-solid fa-circle-check mr-1.5"></i> Installed
                    </span>
                <?php else: ?>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-500/20 text-rose-300 flex items-center">
                        <i class="fa-solid fa-circle-xmark mr-1.5"></i> Missing
                    </span>
                <?php endif; ?>
            </div>
        </div>

            <!-- Database Status -->
            <div class="p-3.5 rounded-xl bg-slate-900/80 border border-slate-700/60 space-y-1.5">
                <div class="flex items-center justify-between">
                    <p class="font-bold text-slate-300">MySQL Database Connection</p>
                    <?php if ($dbStatus === 'Connected Successfully'): ?>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-300 flex items-center">
                            <i class="fa-solid fa-circle-check mr-1.5"></i> Online
                        </span>
                    <?php else: ?>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-300 flex items-center">
                            <i class="fa-solid fa-triangle-exclamation mr-1.5"></i> Needs Config
                        </span>
                    <?php endif; ?>
        <!-- Database Status -->
        <div class="col-md-6">
            <div class="card h-100 shadow-sm border-0">
                <div class="card-body">
                    <h6 class="card-subtitle text-muted mb-2">Database Connection</h6>
                    <div class="d-flex align-items-center mb-2">
                        <span class="badge bg-<?php echo $dbColor; ?> me-2"><?php echo strtoupper($dbColor); ?></span>
                        <span class="fw-bold text-dark"><?php echo htmlspecialchars($dbStatus); ?></span>
                    </div>
                    <small class="text-muted d-block">Config loaded from <code>config/database.php</code></small>
                </div>
                <p class="text-[11px] text-slate-400"><?= htmlspecialchars($dbMessage) ?></p>
                <?php if ($dbStatus !== 'Connected Successfully'): ?>
                    <p class="text-[11px] text-amber-400/90 pt-1 border-t border-slate-800">
                        Edit <code>config/database.php</code> with your Hostinger MySQL Database name, username, and password created in hPanel.
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </div>

            <!-- Path Resolution -->
            <div class="p-3.5 rounded-xl bg-slate-900/80 border border-slate-700/60 space-y-1">
                <p class="font-bold text-slate-300">Folder & Document Root</p>
                <p class="text-[11px] text-slate-400 truncate">Document Root: <span class="font-mono text-emerald-400"><?= htmlspecialchars($docRoot) ?></span></p>
                <p class="text-[11px] text-slate-400 truncate">BHWMS Path: <span class="font-mono text-cyan-400"><?= htmlspecialchars($currentDir) ?></span></p>
            </div>
    <!-- Detailed Server Diagnostics -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white py-3">
            <h6 class="card-title fw-bold mb-0">Path & URL Diagnostic Details</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-striped mb-0 align-middle">
                <tbody>
                    <tr>
                        <th class="ps-3" style="width: 35%;">Calculated Subfolder</th>
                        <td><code><?php echo htmlspecialchars($appSubfolder !== '' ? $appSubfolder : '(Root / domain root)'); ?></code></td>
                    </tr>
                    <tr>
                        <th class="ps-3">Base URL</th>
                        <td><code><?php echo htmlspecialchars($baseUrl); ?></code></td>
                    </tr>
                    <tr>
                        <th class="ps-3">Asset URL for app.css</th>
                        <td><code><?php echo htmlspecialchars($cssUrl); ?></code></td>
                    </tr>
                    <tr>
                        <th class="ps-3">Protocol Detected</th>
                        <td>
                            <span class="badge bg-info text-dark">
                                <?php echo is_https() ? 'HTTPS (Secure)' : 'HTTP (Insecure or Local)'; ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th class="ps-3">Host ($_SERVER['HTTP_HOST'])</th>
                        <td><code><?php echo htmlspecialchars($_SERVER['HTTP_HOST'] ?? 'undefined'); ?></code></td>
                    </tr>
                    <tr>
                        <th class="ps-3">Document Root</th>
                        <td><small><code><?php echo htmlspecialchars($_SERVER['DOCUMENT_ROOT'] ?? 'undefined'); ?></code></small></td>
                    </tr>
                    <tr>
                        <th class="ps-3">Script Filename</th>
                        <td><small><code><?php echo htmlspecialchars($_SERVER['SCRIPT_FILENAME'] ?? 'undefined'); ?></code></small></td>
                    </tr>
                    <tr>
                        <th class="ps-3">Reverse Proxy Headers</th>
                        <td>
                            <small>
                                X-Forwarded-Proto: <code><?php echo htmlspecialchars($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? 'None'); ?></code> |
                                CF-Visitor: <code><?php echo htmlspecialchars($_SERVER['HTTP_CF_VISITOR'] ?? 'None'); ?></code>
                            </small>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

        <div class="pt-2 flex flex-col sm:flex-row gap-3">
            <a href="login.php" class="flex-1 py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs text-center transition flex items-center justify-center space-x-2">
                <span>Go to BHWMS Login</span>
                <i class="fa-solid fa-arrow-right"></i>
            </a>
            <a href="index.php" class="flex-1 py-3 px-4 rounded-xl bg-slate-700 hover:bg-slate-600 text-white font-bold text-xs text-center transition">
                Go to Dashboard
            </a>
    <!-- Instructions for Hostinger Deployment -->
    <div class="card shadow-sm border-0 border-start border-4 border-info">
        <div class="card-body">
            <h6 class="fw-bold text-dark mb-2"><i class="bi bi-info-circle-fill text-info me-2"></i>Hostinger Deployment Checklist</h6>
            <ol class="small text-muted mb-0 ps-3">
                <li class="mb-1">Make sure you uploaded all files inside the <code>public_html</code> directory on Hostinger (or your subfolder if using one).</li>
                <li class="mb-1">Verify that <code>assets/css/app.css</code> exists and has file permissions <code>644</code>.</li>
                <li class="mb-1">If your Hostinger site runs with LiteSpeed Cache or Cloudflare, purge the cache after uploading new CSS.</li>
                <li class="mb-1">If your domain is at the root (e.g., <code>https://yourbarangay.com/</code>), <code>get_app_subfolder()</code> will automatically evaluate to <code>""</code>, generating root-relative paths like <code>/assets/css/app.css?v=...</code>.</li>
                <li>Once verified, you may delete or restrict access to <code>check_hostinger.php</code> for security.</li>
            </ol>
        </div>
    </div>

</div>

</body>
</html>
