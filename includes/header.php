<?php
if (!defined('PAGE_TITLE')) {
    $pageTitle = 'Barangay Health Worker Information Management System';
} else {
    $pageTitle = PAGE_TITLE . ' - BHWMS | New Lucena, Iloilo';
}
$currentUser = current_user();
$settings = get_barangay_settings();
$activeNav = defined('ACTIVE_NAV') ? ACTIVE_NAV : '';

// 1. If this is an SPA dynamic load request OR running inside index.php main container:
if (is_spa_request() || defined('INSIDE_MAIN_CONTAINER')) {
    if (!headers_sent()) {
        header('X-Page-Title: ' . rawurlencode($pageTitle));
        header('X-Active-Nav: ' . rawurlencode($activeNav));
    }
    ?>
    <div id="spa-page-fragment" data-page-title="<?= e($pageTitle) ?>" data-active-nav="<?= e($activeNav) ?>">
    <?php
    return;
}

// 2. If a sub-page was opened directly in browser (not via SPA AJAX and not inside main container):
// Redirect to index.php?route=... so that index.php is ALWAYS the single main container with <!DOCTYPE html>!
$scriptFile = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
$projectRoot = realpath(__DIR__ . '/..');
if ($scriptFile && $projectRoot && strpos($scriptFile, $projectRoot) === 0) {
    $rel = str_replace('\\', '/', substr($scriptFile, strlen($projectRoot) + 1));
    $exemptFiles = [
        'index.php', 'login.php', 'login.php', 'login.php', 
        'portal_resident.php', 'admin/index.php', 'check_hostinger.php', 
        'validate_all_modules.php', 'services/public_request.php',
        'map/my_location.php', 'services/request.php', 'services/inquiries.php',
        'signup_resident.php', 'notifications.php'
    ];
    if (!in_array($rel, $exemptFiles, true)) {
        $qs = $_SERVER['QUERY_STRING'] ?? '';
        $target = $rel . ($qs !== '' ? '?' . $qs : '');
        if (is_logged_in() && has_role(['admin', 'secretary', 'health_officer', 'bhw'])) {
            redirect('admin/index.php?route=' . urlencode($target));
        } else {
            redirect('index.php?route=' . urlencode($target));
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-100" x-data="{ sidebarOpen: false }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <title><?= e($pageTitle) ?></title>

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

    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background-color: #f1f5f9;
            color: #1e293b;
        }
        .card-box {
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
        }
        @media print {
            .no-print { display: none !important; }
            .print-only { display: block !important; }
            body { background: white !important; color: black !important; font-size: 11pt; }
            .card-box { border: 1px solid #cbd5e1 !important; background: white !important; color: black !important; box-shadow: none !important; }
            a { text-decoration: none !important; color: black !important; }
        }
    </style>
</head>
<body class="h-full flex flex-col font-sans bg-slate-100 text-slate-800 antialiased">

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

    <!-- Official Clinical Navigation Bar - Matching Deep Spruce & Brass Sidebar -->
    <header class="no-print master-civic-nav flex-shrink-0">
        <div class="flex items-center justify-between h-16 w-full">
            <!-- Left Brand Column: Exactly aligned with 256px Sidebar (w-64) on desktop -->
            <div class="w-auto lg:w-64 lg:min-w-[16rem] lg:max-w-[16rem] h-full flex items-center px-4 lg:px-5 lg:border-r border-[rgba(16,185,129,0.22)] flex-shrink-0">
                <div class="flex items-center space-x-3 min-w-0">
                    <button @click="sidebarOpen = !sidebarOpen" data-toggle-sidebar id="sidebar-toggle-btn" class="lg:hidden p-2 mr-1 rounded-xl text-emerald-300 hover:text-white hover:bg-emerald-900/50 transition focus:outline-none" aria-label="Toggle navigation menu">
                        <i class="fa-solid fa-bars text-lg"></i>
                    </button>
                    <a href="<?= base_url('admin/index.php') ?>" class="flex items-center space-x-3 text-decoration-none min-w-0">
                        <div class="civic-seal flex items-center justify-center flex-shrink-0" style="width: 38px; height: 38px; background: rgba(16, 185, 129, 0.16); border: 1px solid rgba(223, 175, 73, 0.45); border-radius: 10px;">
                            <i class="fa-solid fa-shield-heart text-amber-300 text-sm"></i>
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
                    <span>Barangay Pasil Health Operations &bull; New Lucena, Iloilo</span>
                </div>

                <!-- User Profile & Action -->
                <div class="flex items-center gap-2.5 sm:gap-3.5 flex-shrink-0">
                    <!-- Quick Portal Viewer for Staff -->
                    <a href="<?= base_url('index.php') ?>" target="_blank" class="hidden sm:inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-technical font-semibold transition text-decoration-none hover:text-white" style="background: rgba(16, 185, 129, 0.16); border: 1px solid rgba(16, 185, 129, 0.32); color: #e2e8f0;" title="Open Public Health Portal in New Tab">
                        <i class="fa-solid fa-globe text-emerald-400"></i>
                        <span>Public Portal &nearr;</span>
                    </a>

                    <?php if ($currentUser): 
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
                    <?php else: ?>
                        <a href="<?= base_url('login.php') ?>" class="px-4 py-2 text-sm font-bold rounded-xl text-white shadow-sm transition" style="background: #08261a; border: 1px solid rgba(16, 185, 129, 0.3);">Sign In</a>
                    <?php endif; ?>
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
        <?php include __DIR__ . '/sidebar.php'; ?>

        <!-- Main Content Area -->
        <main id="spa-main-scroll" class="flex-1 overflow-y-auto bg-slate-100 p-4 sm:p-6 lg:p-8">
            <div id="app-dynamic-container" class="w-full transition-opacity duration-150">
