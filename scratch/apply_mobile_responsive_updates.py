import os

print("Starting Mobile Responsive Updates across BHWMS...")

def replace_in_file(path, old_text, new_text):
    with open(path, 'r', encoding='utf-8') as f:
        content = f.read()

    if old_text in content:
        content = content.replace(old_text, new_text)
    elif old_text.replace('\r\n', '\n') in content.replace('\r\n', '\n'):
        content_norm = content.replace('\r\n', '\n')
        old_norm = old_text.replace('\r\n', '\n')
        new_norm = new_text.replace('\r\n', '\n')
        content = content_norm.replace(old_norm, new_norm)
    else:
        print(f"FAILED to find target in {path}")
        return False

    with open(path, 'w', encoding='utf-8') as f:
        f.write(content)
    print(f"SUCCESS: Updated {path}")
    return True

# =============================================================================
# 1. Update assets/css/app.css - Add Comprehensive Mobile Responsiveness Rules
# =============================================================================
css_path = r'd:\xampp\htdocs\BHWMS\assets\css\app.css'
with open(css_path, 'r', encoding='utf-8') as f:
    css_content = f.read()

mobile_css = """
/* =============================================================
 * Comprehensive Mobile Responsiveness & Touch Optimization
 * Modern Web Guidance: Dynamic viewport units, fluid scaling,
 * mobile drawer overlays, responsive tables, and modal bounds.
 * ============================================================= */

/* Mobile touch target safeguards */
button, .btn, .form-check-input, .nav-link, .dropdown-item, .spa-nav-link {
    touch-action: manipulation;
}

/* Fluid responsive typography and layout */
@media (max-width: 767.98px) {
    /* Main container mobile padding */
    main {
        padding: 0.75rem !important;
    }

    /* Dynamic viewport container adjustments */
    body {
        min-height: 100dvh;
    }

    /* Header banner typography */
    .h4 {
        font-size: 1.15rem !important;
        line-height: 1.35 !important;
    }

    /* Responsive filter bars and form controls */
    .input-group, .form-select, .form-control {
        font-size: 0.8125rem !important;
    }

    /* Modal Mobile Optimization (Prevent overflow & handle mobile browser bars) */
    .modal-dialog {
        margin: 0.5rem auto !important;
        max-width: calc(100% - 1rem) !important;
    }
    .modal-content {
        border-radius: 1rem !important;
        max-height: calc(100dvh - 1rem) !important;
        display: flex !important;
        flex-direction: column !important;
    }
    .modal-body {
        max-height: calc(100dvh - 130px) !important;
        overflow-y: auto !important;
        -webkit-overflow-scrolling: touch !important;
        padding: 1rem !important;
    }
    .modal-header, .modal-footer {
        padding: 0.75rem 1rem !important;
    }

    /* Responsive header buttons stacking */
    .header-actions {
        width: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        gap: 0.5rem !important;
    }
    .header-actions .btn {
        width: 100% !important;
        justify-content: center !important;
    }

    /* Mobile Table Scroll Container & Touch Momentum */
    .table-responsive {
        border-radius: 0.75rem;
        border: 1px solid #e2e8f0;
        position: relative;
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch !important;
    }
    .table td, .table th {
        padding: 0.6rem 0.5rem !important;
    }

    /* Metric counter cards mobile sizing */
    .row.g-2 > [class*="col-"],
    .row.g-3 > [class*="col-"] {
        padding-left: 0.25rem !important;
        padding-right: 0.25rem !important;
    }

    /* Camera viewports on signup */
    .camera-viewport {
        max-height: 220px !important;
    }
}

@media (min-width: 768px) and (max-width: 1023.98px) {
    main {
        padding: 1.25rem !important;
    }
    .modal-dialog {
        max-width: 90% !important;
    }
}
"""

if "Comprehensive Mobile Responsiveness" not in css_content:
    with open(css_path, 'a', encoding='utf-8') as f:
        f.write(mobile_css)
    print("SUCCESS: Appended mobile responsive rules to assets/css/app.css")
else:
    print("Notice: assets/css/app.css already contains mobile responsiveness rules.")

# =============================================================================
# 2. Update includes/header.php - Add Mobile Drawer Backdrop Overlay
# =============================================================================
header_path = r'd:\xampp\htdocs\BHWMS\includes\header.php'
header_target = """    <div class="flex-1 flex overflow-hidden">
        <!-- Modular Sidebar Component -->
        <?php include __DIR__ . '/sidebar.php'; ?>"""

header_replacement = """    <div class="flex-1 flex overflow-hidden relative">
        <!-- Mobile Drawer Backdrop Overlay -->
        <div x-show="sidebarOpen" 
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
        <?php include __DIR__ . '/sidebar.php'; ?>"""
replace_in_file(header_path, header_target, header_replacement)

# =============================================================================
# 3. Update includes/sidebar.php - Add Mobile Header & Dismiss Button
# =============================================================================
sidebar_path = r'd:\xampp\htdocs\BHWMS\includes\sidebar.php'
sidebar_target = """<!-- Sidebar Navigation -->
<aside id="spa-sidebar" :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" class="no-print fixed inset-y-0 left-0 z-30 w-64 bg-white border-r border-slate-200 transition-transform duration-300 lg:translate-x-0 lg:static lg:z-auto flex flex-col justify-between shadow-sm">
    <div class="py-4 px-3 space-y-1 overflow-y-auto">"""

sidebar_replacement = """<!-- Sidebar Navigation -->
<aside id="spa-sidebar" :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" class="no-print fixed inset-y-0 left-0 z-30 w-64 bg-white border-r border-slate-200 transition-transform duration-300 lg:translate-x-0 lg:static lg:z-auto flex flex-col justify-between shadow-sm">
    <!-- Mobile Close Header -->
    <div class="flex items-center justify-between px-4 py-3 border-b border-slate-100 lg:hidden">
        <div class="flex items-center space-x-2">
            <div class="w-7 h-7 rounded-lg bg-emerald-700 text-white flex items-center justify-center font-bold text-xs">
                <i class="fa-solid fa-heart-pulse"></i>
            </div>
            <span class="font-bold text-xs text-slate-800">Navigation Menu</span>
        </div>
        <button @click="sidebarOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition" aria-label="Close navigation menu">
            <i class="fa-solid fa-xmark text-sm"></i>
        </button>
    </div>

    <div class="py-3 px-3 space-y-1 overflow-y-auto">"""
replace_in_file(sidebar_path, sidebar_target, sidebar_replacement)

print("Mobile responsive updates successfully scripted.")

