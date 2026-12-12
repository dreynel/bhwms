<?php
/**
 * =====================================================================
 * Barangay Health Worker Management System (BHWMS)
 * Route /admin - Master Executive & Field Management Console
 * =====================================================================
 * Accessible exclusively to:
 * 1. Captain / Admin (User Accounts, Sitio Assignments, Executive Overviews)
 * 2. Secretary (Health Bulletins, Official Records, Resident Requests)
 * 3. BHW Workers (Sitio Household Profiling, GPS Field Visit Logs)
 * =====================================================================
 */
require_once __DIR__ . '/../includes/functions.php';

// Authentication Gate: Only official roles allowed in /admin
if (!is_logged_in()) {
    set_flash('info', 'Please sign in with your official Barangay personnel credentials.');
    redirect('login');
}

if (has_role('resident')) {
    set_flash('error', 'Access restricted to Barangay Officials and Health Workers.');
    redirect('portal_resident.php');
}

$currentUser = current_user();
$settings = get_barangay_settings();

// Route resolution for admin dynamic requests
$rawRoute = trim($_GET['route'] ?? $_GET['page'] ?? '');
if (strpos($rawRoute, '?') !== false) {
    [$routeFile, $queryStr] = explode('?', $rawRoute, 2);
    parse_str($queryStr, $parsedParams);
    $_GET = array_merge($_GET, $parsedParams);
    $currentRoute = $routeFile;
} else {
    $currentRoute = $rawRoute;
}

if ($currentRoute === '' || $currentRoute === 'index.php' || $currentRoute === 'dashboard') {
    $currentRoute = 'dashboard';
}

/**
 * Renders module content inside the container div
 */
function render_admin_page(string $route): void
{
    if (!defined('INSIDE_MAIN_CONTAINER')) {
        define('INSIDE_MAIN_CONTAINER', true);
    }

    if ($route === 'dashboard') {
        require __DIR__ . '/../includes/dashboard_view.php';
        return;
    }

    // Clean relative path
    $cleanRoute = ltrim(str_replace(['..', '\\'], ['', '/'], $route), '/');
    $targetPath = __DIR__ . '/../' . $cleanRoute;

    if (is_dir($targetPath)) {
        $targetPath = rtrim($targetPath, '/') . '/index.php';
    }

    if (file_exists($targetPath) && is_file($targetPath)) {
        require $targetPath;
    } else {
        ?>
        <div class="p-8 text-center bg-white rounded-2xl border border-slate-200 shadow-sm max-w-lg mx-auto mt-12 space-y-3">
            <div class="w-12 h-12 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center mx-auto text-xl font-bold">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <h2 class="text-lg font-bold text-slate-800">Module Not Found</h2>
            <p class="text-xs text-slate-500">The requested section <code><?= e($route) ?></code> could not be loaded.</p>
            <div class="pt-2">
                <a href="<?= base_url('admin/index.php') ?>" class="btn btn-lgu btn-sm px-4">
                    Return to Dashboard
                </a>
            </div>
        </div>
        <?php
    }
}

// If this is an AJAX/SPA fetch request for dynamic content loading:
if (is_spa_request()) {
    render_admin_page($currentRoute);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-100" x-data="{ sidebarOpen: false }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <title id="app-page-title">Executive & Field Console - BHWMS | <?= e($settings['municipality']) ?>, <?= e($settings['province']) ?></title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Custom Theme & Health Portal Stylesheet -->
    <link rel="stylesheet" href="<?= asset_url('assets/css/app.css') ?>">

    <!-- Bootstrap 5.3 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Alpine.js -->
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="<?= asset_url('assets/js/bhwms-maps.js') ?>"></script>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background-color: #f1f5f9;
            color: #1e293b;
        }
        #spa-progress-bar {
            position: fixed;
            top: 0;
            left: 0;
            height: 3px;
            width: 0%;
            background: linear-gradient(90deg, #10b981, #059669, #34d399);
            z-index: 99999;
            transition: width 0.25s ease, opacity 0.3s ease;
            opacity: 0;
            pointer-events: none;
            box-shadow: 0 0 10px rgba(16, 185, 129, 0.7);
        }
    </style>
</head>
<body class="h-full flex flex-col font-sans bg-[var(--lgu-canvas)] text-slate-800 antialiased">

    <!-- Top SPA Dynamic Loading Progress Bar -->
    <div id="spa-progress-bar"></div>

    <!-- Official Philippine Republic Master Masthead -->
    <div class="no-print master-civic-masthead flex items-center justify-between px-4 sm:px-6 lg:px-8 py-2">
        <div class="flex items-center space-x-2.5 text-xs sm:text-sm">
            <span class="font-bold tracking-wider text-amber-300 flex items-center font-technical">
                <i class="fa-solid fa-sun mr-1.5 text-xs sm:text-sm crest-sun"></i>
                <span class="tracking-widest">REPUBLIC OF THE PHILIPPINES</span>
            </span>
            <span class="text-emerald-700">&bull;</span>
            <span class="text-slate-300 hidden sm:inline">Province of <?= e($settings['province']) ?></span>
            <span class="text-emerald-700 hidden sm:inline">&bull;</span>
            <span class="text-slate-300 hidden sm:inline">Municipality of <?= e($settings['municipality']) ?></span>
            <span class="text-emerald-700 hidden sm:inline">&bull;</span>
            <span class="text-amber-300 font-bold">Barangay <?= e($settings['barangay_name']) ?></span>
        </div>
        <div class="flex items-center space-x-3 text-xs sm:text-sm">
            <span class="font-technical text-slate-300 font-medium"><i class="fa-regular fa-calendar mr-1.5 text-amber-300"></i> <?= date('F d, Y') ?></span>
        </div>
    </div>

    <!-- Official Top Navigation Bar - Matching Deep Spruce & Brass Sidebar -->
    <header class="master-civic-nav flex-shrink-0">
        <div class="flex items-center justify-between h-16 w-full">
            <!-- Left Brand Column: Exactly aligned with 256px Sidebar (w-64) on desktop -->
            <div class="w-auto lg:w-64 lg:min-w-[16rem] lg:max-w-[16rem] h-full flex items-center px-4 lg:px-5 lg:border-r border-[rgba(16,185,129,0.22)] flex-shrink-0">
                <div class="flex items-center space-x-3 min-w-0">
                    <button @click="sidebarOpen = !sidebarOpen" data-toggle-sidebar id="sidebar-toggle-btn" class="lg:hidden p-2 mr-1 rounded-xl text-emerald-300 hover:text-white hover:bg-emerald-900/50 transition focus:outline-none" aria-label="Toggle navigation sidebar">
                        <i class="fa-solid fa-bars text-lg"></i>
                    </button>
                    <a href="<?= base_url('admin/index.php') ?>" class="flex items-center space-x-3 text-decoration-none min-w-0">
                        <div class="civic-seal flex items-center justify-center flex-shrink-0" style="width: 38px; height: 38px; background: rgba(16, 185, 129, 0.16); border: 1px solid rgba(223, 175, 73, 0.45); border-radius: 10px;">
                            <i class="fa-solid fa-shield-halved text-amber-300 text-sm"></i>
                        </div>
                        <div class="min-w-0">
                            <span class="font-bold text-sm sm:text-base tracking-tight text-white font-editorial block truncate leading-tight">Barangay Pasil</span>
                            <span class="text-xs text-emerald-300 font-medium font-technical block truncate tracking-wide">Health Desk &bull; Console</span>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Right Content & Action Controls: Exactly aligned with Main Workspace (flex-1) -->
            <div class="flex-1 h-full flex items-center justify-end sm:justify-between px-4 sm:px-6 lg:px-8 gap-4 min-w-0">
                <div class="hidden md:flex items-center gap-2.5 px-3.5 py-1.5 rounded-xl border border-emerald-500/25 bg-emerald-950/40 text-emerald-200 text-xs sm:text-sm font-technical">
                    <i class="fa-solid fa-compass text-amber-300 text-sm"></i>
                    <span>Executive Health Console &bull; New Lucena, Iloilo</span>
                </div>

                <!-- Right Action Buttons -->
                <div class="flex items-center gap-2.5 sm:gap-3.5 flex-shrink-0">
                    <!-- Link to Public Portal -->
                    <a href="<?= base_url('index.php') ?>" target="_blank" class="hidden sm:inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-technical font-semibold transition text-decoration-none hover:text-white" style="background: rgba(16, 185, 129, 0.16); border: 1px solid rgba(16, 185, 129, 0.32); color: #e2e8f0;" title="Open Resident & Public Portal in New Tab">
                        <i class="fa-solid fa-globe text-emerald-400"></i>
                        <span>Public Portal &nearr;</span>
                    </a>

                    <?php 
                    $notifUnreadCount = get_unread_notifications_count($currentUser['id']);
                    ?>
                    <!-- Notification Bell -->
                    <a href="<?= base_url('notifications.php') ?>" class="notif-btn" style="background: rgba(16, 185, 129, 0.16) !important; border: 1px solid rgba(16, 185, 129, 0.32) !important; color: #e2e8f0 !important;" title="Notifications" aria-label="Notifications">
                        <i class="fa-solid fa-bell text-base"></i>
                        <?php if ($notifUnreadCount > 0): ?>
                            <span class="notif-badge">
                                <?= $notifUnreadCount > 9 ? '9+' : $notifUnreadCount ?>
                            </span>
                        <?php endif; ?>
                    </a>

                    <!-- User Profile Dropdown -->
                    <div class="relative" x-data="{ open: false }" data-profile-container>
                        <button @click="open = !open" data-toggle-profile id="profile-toggle-btn" class="flex items-center gap-2.5 p-1.5 pr-3 pl-2 sm:px-3 rounded-xl transition text-left cursor-pointer" style="background: rgba(16, 185, 129, 0.16); border: 1px solid rgba(16, 185, 129, 0.32); color: #ffffff;" aria-label="User profile options" aria-haspopup="true" :aria-expanded="open.toString()" title="Profile & Sign Out Menu">
                            <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl font-bold flex items-center justify-center text-sm font-technical flex-shrink-0" style="background: #061c13; color: #fef3c7; border: 1px solid rgba(223, 175, 73, 0.5);">
                                <?= strtoupper(substr($currentUser['name'], 0, 1)) ?>
                            </div>
                            <div class="hidden sm:block text-left">
                                <span class="block font-bold text-xs sm:text-sm text-white leading-tight"><?= e($currentUser['name']) ?></span>
                                <span class="text-xs font-bold font-technical uppercase tracking-wider block" style="color: #34d399;"><?= strtoupper(e($currentUser['role'])) ?></span>
                            </div>
                            <i class="fa-solid fa-chevron-down text-xs text-emerald-400 ml-0.5"></i>
                        </button>
                        <div x-show="open" data-profile-menu id="profile-dropdown-menu" @click.away="open = false" x-transition class="absolute right-0 mt-2.5 w-64 rounded-2xl shadow-2xl py-2 z-50" style="background: #08261a; border: 1px solid rgba(16, 185, 129, 0.35); box-shadow: 0 16px 36px rgba(0, 0, 0, 0.55);">
                            <div class="px-4 py-3 border-b" style="border-color: rgba(16, 185, 129, 0.15);">
                                <p class="text-xs text-emerald-400 uppercase font-bold font-technical mb-1">Signed In As</p>
                                <p class="text-sm font-bold text-white truncate mb-1.5"><?= e($currentUser['name']) ?></p>
                                <span class="inline-block text-xs font-bold uppercase px-2.5 py-0.5 rounded font-technical" style="background: rgba(16, 185, 129, 0.2); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.3);">
                                    <?= strtoupper(e($currentUser['role'])) ?>
                                </span>
                            </div>
                            <?php if ($currentUser['role'] === 'admin'): ?>
                                <a href="<?= base_url('users/index.php') ?>" class="w-full text-left px-4 py-2.5 text-sm flex items-center gap-2.5 font-medium transition text-decoration-none" style="color: #cbd5e1;" onmouseover="this.style.background='rgba(16,185,129,0.15)';this.style.color='#ffffff';" onmouseout="this.style.background='transparent';this.style.color='#cbd5e1';">
                                    <i class="fa-solid fa-users-gear text-emerald-400 text-sm"></i>
                                    <span>Staff & Accounts</span>
                                </a>
                            <?php endif; ?>
                            <a href="<?= base_url('notifications.php') ?>" class="w-full text-left px-4 py-2.5 text-sm flex items-center gap-2.5 font-medium transition text-decoration-none" style="color: #cbd5e1;" onmouseover="this.style.background='rgba(16,185,129,0.15)';this.style.color='#ffffff';" onmouseout="this.style.background='transparent';this.style.color='#cbd5e1';">
                                <i class="fa-solid fa-bell text-emerald-400 text-sm"></i>
                                <span>Notifications (<?= $notifUnreadCount ?>)</span>
                            </a>
                            <a href="<?= base_url('logout.php') ?>" data-no-spa="true" class="w-full text-left px-4 py-2.5 text-sm flex items-center gap-2.5 font-semibold transition text-decoration-none border-t" style="border-color: rgba(16, 185, 129, 0.15); color: #f87171;" onmouseover="this.style.background='rgba(239,68,68,0.15)';" onmouseout="this.style.background='transparent';">
                                <i class="fa-solid fa-arrow-right-from-bracket text-sm"></i>
                                <span>Log Out</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="flex-1 flex overflow-hidden relative">
        <!-- Mobile Drawer Backdrop Overlay -->
        <div id="sidebar-backdrop"
             data-close-sidebar
             x-show="sidebarOpen" 
             @click="sidebarOpen = false" 
             x-transition:enter="transition-opacity ease-linear duration-200" 
             x-transition:enter-start="opacity-0" 
             x-transition:enter-end="opacity-100" 
             x-transition:leave="transition-opacity ease-linear duration-200" 
             x-transition:leave-start="opacity-100" 
             x-transition:leave-end="opacity-0" 
             class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-20 lg:hidden" 
             aria-hidden="true" 
             style="display: none;"></div>

        <!-- Modular Sidebar Component -->
        <?php include __DIR__ . '/../includes/sidebar.php'; ?>

        <!-- Main Content Area with Dynamic Container Div -->
        <main id="spa-main-scroll" class="flex-1 overflow-y-auto bg-slate-100 p-4 sm:p-6 lg:p-8">
            <div id="app-dynamic-container" class="w-full transition-opacity duration-150">
                <?php
                // Initial server-side render inside this container div
                render_admin_page($currentRoute);
                ?>
            </div>
        </main>
    </div>

    <!-- Modular SweetAlert2 Notifications & Confirmation Handler -->
    <?php include __DIR__ . '/../includes/swal.php'; ?>

    <!-- SPA Client-Side Dynamic Loader & Router -->
    <script src="<?= asset_url('assets/js/spa-router.js') ?>"></script>
</body>
</html>
