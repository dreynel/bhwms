<?php
$activeNav = defined('ACTIVE_NAV') ? ACTIVE_NAV : '';
if (!$activeNav) {
    $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $dir = basename(dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    if ($script === 'index.php' && ($dir === 'BHWMS' || $dir === 'public_html' || $dir === 'htdocs' || $dir === '')) {
        $activeNav = 'dashboard';
    } else {
        $activeNav = $dir;
    }
}
$currentUser = current_user();
$role = $currentUser['role'] ?? 'resident';
$settings = get_barangay_settings();

function nav_active_class(bool $isActive): string {
    return $isActive ? 'active-item' : '';
}
function nav_icon_color(bool $isActive): string {
    return $isActive ? 'text-amber-300' : 'text-emerald-400';
}
?>
<!-- Executive Civic Spruce & Brass Sidebar -->
<aside id="spa-sidebar" :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" class="no-print fixed inset-y-0 left-0 z-30 w-64 civic-sidebar transition-transform duration-300 lg:translate-x-0 lg:static lg:z-auto flex flex-col justify-between">
    <!-- Mobile Close Header -->
    <div class="sidebar-mobile-header flex items-center justify-between px-4 py-3.5 border-b border-emerald-900/30 lg:hidden">
        <div class="flex items-center space-x-3">
            <div class="civic-seal flex items-center justify-center flex-shrink-0" style="width: 36px; height: 36px;">
                <i class="fa-solid fa-shield-heart text-amber-300 text-sm"></i>
            </div>
            <div>
                <span class="font-bold text-sm brand-title font-sans-ui block leading-tight">Barangay Pasil</span>
                <span class="text-xs brand-subtitle font-technical">Health Station Console</span>
            </div>
        </div>
        <button @click="sidebarOpen = false" data-close-sidebar id="sidebar-close-btn" class="close-btn p-1.5 rounded-lg transition" aria-label="Close navigation menu">
            <i class="fa-solid fa-xmark text-base"></i>
        </button>
    </div>

    <div class="flex-1 py-3 px-3 space-y-1 overflow-y-auto">

        <!-- 01. PRIMARY CLINICAL SERVICES -->
        <div class="sidebar-section-label">
            // 01 HEALTH SERVICES
        </div>

        <a href="<?= base_url('services/index.php') ?>" data-nav-id="services" class="spa-nav-link <?= nav_active_class($activeNav === 'services') ?>">
            <i class="fa-solid fa-bullhorn w-4 text-center <?= nav_icon_color($activeNav === 'services') ?>"></i>
            <span class="flex-1 font-semibold">Health Programs Offered</span>
            <?php if ($activeNav === 'services'): ?><span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span><?php endif; ?>
        </a>

        <a href="<?= base_url('services/inquiries.php') ?>" data-nav-id="inquiries" class="spa-nav-link <?= nav_active_class($activeNav === 'inquiries') ?>">
            <i class="fa-solid fa-inbox w-4 text-center <?= nav_icon_color($activeNav === 'inquiries') ?>"></i>
            <span class="flex-1"><?= $role === 'resident' ? 'My Visit Requests' : 'Resident Inquiries' ?></span>
        </a>

        <?php if ($role === 'resident'): ?>
            <!-- Resident-Specific Actions -->
            <a href="<?= base_url('services/request.php') ?>" class="spa-nav-link sidebar-resident-action transition mt-2 font-semibold">
                <i class="fa-solid fa-hand-holding-medical w-4 text-center text-amber-300"></i>
                <span>Request Home Visit</span>
            </a>

            <div class="sidebar-section-label">
                // 02 MY RESIDENT PROFILE
            </div>

            <a href="<?= base_url('households/index.php') ?>" data-nav-id="households" class="spa-nav-link <?= nav_active_class($activeNav === 'households') ?>">
                <i class="fa-solid fa-house-user w-4 text-center <?= nav_icon_color($activeNav === 'households') ?>"></i>
                <span>Household Profile</span>
            </a>

            <a href="<?= base_url('notifications.php') ?>" data-nav-id="notifications" class="spa-nav-link <?= nav_active_class($activeNav === 'notifications') ?>">
                <i class="fa-solid fa-bell w-4 text-center <?= nav_icon_color($activeNav === 'notifications') ?>"></i>
                <span>Station Bulletins</span>
            </a>

        <?php else: ?>
            <!-- Executive Overview for Admin, Secretary & BHW Staff -->
            <a href="<?= base_url('admin/index.php') ?>" data-nav-id="dashboard" class="spa-nav-link <?= nav_active_class($activeNav === 'dashboard') ?>">
                <i class="fa-solid fa-chart-pie w-4 text-center <?= nav_icon_color($activeNav === 'dashboard') ?>"></i>
                <span class="flex-1">Executive Dashboard</span>
                <?php if ($activeNav === 'dashboard'): ?><span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span><?php endif; ?>
            </a>

            <?php if (has_role('admin')): ?>
                <div class="sidebar-section-label">
                    // 02 PERSONNEL & JURISDICTION
                </div>

                <a href="<?= base_url('users/index.php') ?>" data-nav-id="users" class="spa-nav-link <?= nav_active_class($activeNav === 'users') ?>">
                    <i class="fa-solid fa-users-gear w-4 text-center <?= nav_icon_color($activeNav === 'users') ?>"></i>
                    <span class="flex-1 font-semibold">BHW & Staff Registry</span>
                </a>

                <a href="<?= base_url('assignments/index.php') ?>" data-nav-id="assignments" class="spa-nav-link <?= nav_active_class($activeNav === 'assignments') ?>">
                    <i class="fa-solid fa-map-location-dot w-4 text-center <?= nav_icon_color($activeNav === 'assignments') ?>"></i>
                    <span class="flex-1 font-semibold">7 Sitios Deployments</span>
                </a>
            <?php elseif (has_role('secretary')): ?>
                <div class="sidebar-section-label">
                    // 02 SECRETARIAT DISPATCH
                </div>

                <a href="<?= base_url('assignments/index.php') ?>" data-nav-id="assignments" class="spa-nav-link <?= nav_active_class($activeNav === 'assignments') ?>">
                    <i class="fa-solid fa-map-location-dot w-4 text-center <?= nav_icon_color($activeNav === 'assignments') ?>"></i>
                    <span class="flex-1">BHW Sector Deployments</span>
                </a>
            <?php elseif (has_role('bhw')): ?>
                <div class="sidebar-section-label">
                    // 02 SECTOR COVERAGE
                </div>

                <a href="<?= base_url('assignments/index.php') ?>" data-nav-id="assignments" class="spa-nav-link <?= nav_active_class($activeNav === 'assignments') ?>">
                    <i class="fa-solid fa-map-pin w-4 text-center <?= nav_icon_color($activeNav === 'assignments') ?>"></i>
                    <span class="flex-1">My Assigned Sitio</span>
                </a>
            <?php endif; ?>

            <!-- 03. POPULATION HEALTH DIRECTORY -->
            <div class="sidebar-section-label">
                // 03 POPULATION REGISTRY
            </div>

            <a href="<?= base_url('households/index.php') ?>" data-nav-id="households" class="spa-nav-link <?= nav_active_class($activeNav === 'households') ?>">
                <i class="fa-solid fa-house-chimney-medical w-4 text-center <?= nav_icon_color($activeNav === 'households') ?>"></i>
                <span class="flex-1">Households Directory</span>
            </a>

            <a href="<?= base_url('residents/index.php') ?>" data-nav-id="residents" class="spa-nav-link <?= nav_active_class($activeNav === 'residents') ?>">
                <i class="fa-solid fa-users w-4 text-center <?= nav_icon_color($activeNav === 'residents') ?>"></i>
                <span class="flex-1">Residents Masterlist</span>
            </a>

            <?php $pendingCorrectionsBadge = get_pending_correction_requests_count(); ?>
            <a href="<?= base_url('residents/correction_requests.php') ?>" data-nav-id="correction_requests" class="spa-nav-link <?= nav_active_class($activeNav === 'correction_requests') ?>">
                <i class="fa-solid fa-id-card-clip w-4 text-center <?= nav_icon_color($activeNav === 'correction_requests') ?>"></i>
                <span class="flex-1">Profile Corrections</span>
                <?php if ($pendingCorrectionsBadge > 0): ?>
                    <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-amber-400 text-slate-950"><?= $pendingCorrectionsBadge ?></span>
                <?php endif; ?>
            </a>

            <!-- 04. FIELD VISITS & GPS DISPATCH -->
            <div class="sidebar-section-label">
                // 04 FIELD CARE & GPS
            </div>

            <a href="<?= base_url('tasks/index.php') ?>" data-nav-id="tasks" class="spa-nav-link <?= nav_active_class($activeNav === 'tasks') ?>">
                <i class="fa-solid fa-list-check w-4 text-center <?= nav_icon_color($activeNav === 'tasks') ?>"></i>
                <span class="flex-1 font-semibold">Priority Follow-up Tasks</span>
            </a>

            <a href="<?= base_url('visits/index.php') ?>" data-nav-id="visits" class="spa-nav-link <?= nav_active_class($activeNav === 'visits') ?>">
                <i class="fa-solid fa-calendar-check w-4 text-center <?= nav_icon_color($activeNav === 'visits') ?>"></i>
                <span class="flex-1">Visit Schedules</span>
            </a>

            <a href="<?= base_url('visit_logs/index.php') ?>" data-nav-id="visit_logs" class="spa-nav-link <?= nav_active_class($activeNav === 'visit_logs') ?>">
                <i class="fa-solid fa-notes-medical w-4 text-center <?= nav_icon_color($activeNav === 'visit_logs') ?>"></i>
                <span class="flex-1">Field Clinical Logs</span>
            </a>

            <a href="<?= base_url('map/index.php') ?>" data-nav-id="map" class="spa-nav-link <?= nav_active_class($activeNav === 'map') ?>">
                <i class="fa-solid fa-map-location-dot w-4 text-center <?= nav_icon_color($activeNav === 'map') ?>"></i>
                <span class="flex-1">Interactive Sitio Map</span>
            </a>

            <!-- 05. AUDIT & LGU COMPLIANCE -->
            <?php if (has_role(['admin', 'secretary', 'health_officer'])): ?>
                <div class="sidebar-section-label">
                    // 05 STATS & LGU AUDIT
                </div>

                <a href="<?= base_url('reports/index.php') ?>" data-nav-id="reports" class="spa-nav-link <?= nav_active_class($activeNav === 'reports') ?>">
                    <i class="fa-solid fa-file-lines w-4 text-center <?= nav_icon_color($activeNav === 'reports') ?>"></i>
                    <span class="flex-1">LGU Health Summaries</span>
                </a>

                <a href="<?= base_url('forms/index.php') ?>" data-nav-id="forms" class="spa-nav-link <?= nav_active_class($activeNav === 'forms') ?>">
                    <i class="fa-solid fa-file-medical w-4 text-center <?= nav_icon_color($activeNav === 'forms') ?>"></i>
                    <span class="flex-1">DOH Target Client Lists</span>
                </a>

                <a href="<?= base_url('admin/audit_logs.php') ?>" data-nav-id="audit_logs" class="spa-nav-link <?= nav_active_class($activeNav === 'audit_logs') ?>">
                    <i class="fa-solid fa-shield-halved w-4 text-center <?= nav_icon_color($activeNav === 'audit_logs') ?>"></i>
                    <span class="flex-1 font-semibold">Data Privacy Logs</span>
                </a>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Official Barangay Health Station Info -->
    <div class="sidebar-footer-card flex-shrink-0">
        <div class="flex items-center space-x-3">
            <div class="w-8 h-8 rounded-lg station-seal-box flex items-center justify-center text-sm font-bold flex-shrink-0">
                <i class="fa-solid fa-shield-heart text-amber-300"></i>
            </div>
            <div class="truncate">
                <p class="font-bold location-primary text-xs sm:text-sm leading-tight mb-0.5 truncate font-sans-ui">Brgy. <?= e($settings['barangay_name']) ?> Health Desk</p>
                <p class="text-xs location-secondary mb-0 truncate"><?= e($settings['municipality']) ?>, <?= e($settings['province']) ?></p>
            </div>
        </div>
        <div class="mt-2.5 pt-2 border-t border-emerald-900/30 text-xs text-slate-300 font-technical flex items-center justify-between">
            <span>Jurisdiction</span>
            <span class="location-secondary font-semibold text-xs">7 Purok Sectors</span>
        </div>
    </div>
</aside>
