<?php

/**

 * =====================================================================

 * Barangay Health Worker Management System (BHWMS)

 * Master Public Community Health Services Portal

 * =====================================================================

 * Primary Mission: Informing Pasil residents of health services offered,

 * clinic schedules, infant vaccinations, maternal care, and BHW home visits.

 * =====================================================================

 * Native PHP 8.x - Zero External Framework Overhead

 * =====================================================================

 */



require_once __DIR__ . '/includes/functions.php';



// If an official is navigating with a dynamic route, forward cleanly to /admin/

$rawRoute = trim($_GET['route'] ?? $_GET['page'] ?? '');

if (!empty($rawRoute)) {

    if (is_logged_in() && has_role(['admin', 'secretary', 'bhw'])) {

        redirect('admin/index.php?route=' . urlencode($rawRoute));

    }

}



$pdo = get_db_connection();

$settings = get_barangay_settings();

$zones = get_zones();

$currentUser = current_user();



// Query Health Services Offered

$categoryFilter = trim($_GET['category'] ?? '');

$searchQuery = trim($_GET['search'] ?? '');



$sqlServices = "SELECT * FROM health_services WHERE status NOT IN ('draft', 'archived')";

$params = [];

if (!empty($categoryFilter)) {

    $sqlServices .= " AND category = :cat";

    $params['cat'] = $categoryFilter;

}

if (!empty($searchQuery)) {

    $sqlServices .= " AND (title LIKE :q OR description LIKE :q OR target_audience LIKE :q OR venue LIKE :q)";

    $params['q'] = "%{$searchQuery}%";

}

$sqlServices .= " ORDER BY is_featured DESC, event_date ASC, start_time ASC";



$stmtServices = $pdo->prepare($sqlServices);

$stmtServices->execute($params);

$services = $stmtServices->fetchAll(PDO::FETCH_ASSOC);



// Total Counts for Public Stats Strip

$totalServicesCount = (int)$pdo->query("SELECT COUNT(*) FROM health_services WHERE status != 'cancelled'")->fetchColumn();

$totalBhwCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'bhw' AND is_active = 1")->fetchColumn();



// Query Sitios and assigned BHWs

$sitiosDirectory = [];

foreach ($zones as $zoneName) {

    $stmtBhw = $pdo->prepare("

        SELECT u.id, u.name, u.phone_number, u.email, a.purok, a.notes

        FROM bhw_assignments a

        JOIN users u ON a.user_id = u.id

        WHERE a.purok = ? AND a.status = 'active'

        LIMIT 1

    ");

    $stmtBhw->execute([$zoneName]);

    $bhwInfo = $stmtBhw->fetch(PDO::FETCH_ASSOC);

    $sitiosDirectory[$zoneName] = $bhwInfo;

}



$categoriesList = [

    'All' => ['icon' => 'fa-hospital', 'label' => 'All Health Services'],

    'Immunization' => ['icon' => 'fa-syringe', 'label' => 'Infant Immunization'],

    'Maternal & Child Care' => ['icon' => 'fa-person-breastfeeding', 'label' => 'Maternal & Prenatal'],

    'Senior Wellness' => ['icon' => 'fa-heart-pulse', 'label' => 'Senior Wellness & BP'],

    'Nutrition & Feeding' => ['icon' => 'fa-apple-whole', 'label' => 'Nutrition & Feeding'],

    'Disease Prevention' => ['icon' => 'fa-shield-virus', 'label' => 'Disease Prevention & TB-DOTS'],

    'Dental Care' => ['icon' => 'fa-tooth', 'label' => 'Dental & Hygiene'],

];

?>

<!DOCTYPE html>

<html lang="en" class="scroll-smooth">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token" content="<?= csrf_token() ?>">

    <title>Barangay Health Services Portal &bull; Pasil, New Lucena, Iloilo</title>

    <meta name="description" content="Official Public Health Services Portal of Barangay Pasil, New Lucena, Iloilo. Maternal care, infant immunization, senior citizen checkups, and BHW home visit requests.">



    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400;1,600&family=Fraunces:ital,opsz,wght@0,9..144,500;0,9..144,600;0,9..144,700;1,9..144,500;1,600&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Custom Theme & Health Portal Stylesheet -->
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('assets/css/app.css') ?>">

    <!-- Bootstrap 5.3 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root {
            --lgu-primary: #15803d;
            --lgu-dark: #0e3b2a;
            --lgu-deep: #072318;
            --lgu-accent: #0284c7;
            --lgu-gold: #c69234;
        }

        html, body {
            height: auto !important;
            min-height: 100%;
        }

        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background-color: #f6f8f5;
            color: #0f1f18;
            display: block !important;
        }

        .font-heading {
            font-family: 'Fraunces', Georgia, serif;
            letter-spacing: -0.015em;
        }

        .hero-banner {

            background: linear-gradient(135deg, #064e3b 0%, #166534 50%, #065f46 100%);

            position: relative;

            overflow: hidden;

            padding-top: 4rem;

            padding-bottom: 4.5rem;

            z-index: 1;

        }

        .hero-banner::before {

            content: '';

            position: absolute;

            inset: 0;

            background: radial-gradient(circle at 85% 15%, rgba(52, 211, 153, 0.18) 0%, transparent 60%);

            pointer-events: none;

        }

        .service-card {

            transition: transform 0.25s ease, box-shadow 0.25s ease;

            border: 1px solid #e2e8f0;

            border-radius: 1rem;

            overflow: hidden;

            background: #ffffff;

        }

        .service-card:hover {

            transform: translateY(-4px);

            box-shadow: 0 12px 24px -6px rgba(15, 23, 42, 0.08), 0 4px 8px -4px rgba(15, 23, 42, 0.04);

            border-color: #cbd5e1;

        }

        .sitio-badge {

            background: #ecfdf5;

            color: #065f46;

            border: 1px solid #a7f3d0;

            font-weight: 600;

        }

        .schedule-table th {

            background-color: #f1f5f9;

            font-weight: 700;

            text-transform: uppercase;

            font-size: 0.72rem;

            letter-spacing: 0.05em;

            color: #475569;

        }

        .ph-topbar {

            background-color: #0038a8;

            color: #ffffff;

            font-size: 0.75rem;

            padding: 0.4rem 1rem;

            border-bottom: 2px solid #002570;

            letter-spacing: 0.01em;

        }

        .glass-nav {
            background-color: #ffffff !important;
            background: #ffffff !important;
            border-bottom: 1px solid #e2e8e2 !important;
            box-shadow: 0 2px 10px rgba(10, 30, 20, 0.05) !important;
        }

        .brand-badge {

            background: linear-gradient(135deg, #15803d 0%, #047857 100%);

            box-shadow: 0 4px 10px rgba(21, 128, 61, 0.22);

        }

        .nav-link-custom {

            color: #334155;

            font-size: 0.825rem;

            font-weight: 600;

            padding: 0.4rem 0.65rem !important;

            border-radius: 0.5rem;

            transition: all 0.15s ease-in-out;

            text-decoration: none;

            display: inline-flex;

            align-items: center;

            white-space: nowrap;

        }

        .nav-link-custom:hover {

            color: #15803d;

            background-color: #f0fdf4;

        }

        @media (max-width: 1199.98px) {

            .navbar-mobile-card {

                background: #ffffff;

                border: 1px solid #e2e8f0;

                border-radius: 1rem;

                padding: 1.25rem;

                margin-top: 0.75rem;

                box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.08);

            }

            #navbarPublicLanding .nav-link-custom {

                padding: 0.65rem 0.85rem !important;

                border-radius: 0.5rem;

                font-size: 0.9rem;

            }

            .navbar-mobile-actions {

                display: flex;

                flex-direction: column;

                gap: 0.5rem;

                width: 100%;

            }

            .navbar-mobile-actions .btn {

                width: 100%;

                justify-content: center;

                padding: 0.6rem 1rem;

            }

        }

        @media (min-width: 1200px) {

            .d-xl-contents {

                display: contents !important;

            }

        }

    </style>

</head>

<body class="bg-[#f6f8f5] text-[#0f1f18]">

    <!-- Official Philippine Republic Master Masthead -->
    <div class="master-civic-masthead text-white shadow-2xs">
        <div class="container-fluid px-3 px-lg-4 px-xxl-5 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="text-amber-300 fw-bold d-flex align-items-center gap-1.5 font-technical">
                    <i class="fa-solid fa-sun crest-sun"></i> REPUBLIC OF THE PHILIPPINES
                </span>
                <span class="text-emerald-700 d-none d-sm-inline">&bull;</span>
                <span class="d-none d-sm-inline text-slate-300 font-technical">Province of <?= e($settings['province']) ?></span>
                <span class="text-emerald-700 d-none d-md-inline">&bull;</span>
                <span class="d-none d-md-inline text-slate-300 font-technical">Municipality of <?= e($settings['municipality']) ?></span>
                <span class="text-emerald-700">&bull;</span>
                <span class="fw-bold text-amber-300 font-technical">Barangay <?= e($settings['barangay_name']) ?></span>
            </div>
            <div class="d-flex align-items-center gap-3">
                <span class="text-slate-300 font-technical">
                    <i class="fa-regular fa-calendar me-1 text-amber-300"></i> <?= date('F d, Y') ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Master Public Header & Navigation -->
    <header class="navbar navbar-expand-xl sticky-top master-civic-nav py-2.5" style="background-color: #ffffff !important; background: #ffffff !important; position: sticky !important; top: 0 !important; z-index: 1040 !important;">
        <div class="container-fluid px-3 px-lg-4 px-xxl-5">
            <!-- Branding -->
            <a href="<?= base_url('index.php') ?>" class="navbar-brand d-flex align-items-center gap-3 text-decoration-none text-dark py-0 me-3 me-xxl-4">
                <div class="civic-seal flex items-center justify-center flex-shrink-0" style="width: 44px; height: 44px;">
                    <i class="fa-solid fa-hand-holding-medical text-amber-300 fs-5"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="font-editorial fw-bold text-dark fs-5 tracking-tight mb-0">Barangay Health Services</span>
                        <span class="badge bg-emerald-50 text-emerald-900 border border-emerald-200 text-xs font-technical uppercase px-2 d-none d-sm-inline-block">Public Portal</span>
                    </div>
                    <p class="text-slate-500 mb-0 font-technical text-truncate" style="font-size: 0.8125rem;">
                        Pasil, New Lucena, Iloilo &bull; 7 Purok Sectors
                    </p>
                </div>
            </a>

            <!-- Mobile Toggler -->
            <button class="navbar-toggler border-0 p-1.5 shadow-none rounded-lg" id="navbarTogglerLanding" type="button" data-bs-toggle="collapse" data-bs-target="#navbarPublicLanding" aria-controls="navbarPublicLanding" aria-expanded="false" aria-label="Toggle navigation">
                <i class="fa-solid fa-bars fs-5 text-slate-800" style="pointer-events: none;"></i>
            </button>

            <!-- Collapsible Navigation & Actions -->
            <div class="collapse navbar-collapse" id="navbarPublicLanding">
                <div class="navbar-mobile-card d-xl-contents">
                    <!-- Center/Right Navigation Links -->
                    <ul class="navbar-nav ms-xl-auto me-xl-3 mb-2 mb-xl-0 gap-1 gap-xxl-2 font-sans-ui">
                        <li class="nav-item">
                            <a href="#services" class="civic-nav-link"><i class="fa-solid fa-notes-medical text-emerald-700"></i>Health Programs</a>
                        </li>
                        <li class="nav-item">
                            <a href="#schedules" class="civic-nav-link"><i class="fa-regular fa-calendar-check text-emerald-700"></i>Clinic Schedule</a>
                        </li>
                        <li class="nav-item">
                            <a href="#sitios" class="civic-nav-link"><i class="fa-solid fa-map-location-dot text-emerald-700"></i>7 Sitios Directory</a>
                        </li>
                        <li class="nav-item">
                            <a href="#hotlines" class="civic-nav-link"><i class="fa-solid fa-phone text-emerald-700"></i>Hotlines</a>
                        </li>
                    </ul>

                    <!-- Action Buttons -->
                    <div class="d-flex align-items-center flex-nowrap gap-2 pt-2 pt-xl-0 border-top border-xl-0 border-slate-200 navbar-mobile-actions">
                        <!-- Quick Request Assistance Button (opens modal) -->
                        <button type="button" class="btn btn-outline-success btn-sm px-3 fw-bold d-flex align-items-center gap-1.5 shadow-2xs rounded-xl text-nowrap font-sans-ui border-emerald-600 text-emerald-800 hover:bg-emerald-50" data-bs-toggle="modal" data-bs-target="#publicRequestModal">
                            <i class="fa-solid fa-heart-pulse"></i>
                            <span>Request Visit</span>
                        </button>

                        <?php if (!is_logged_in()): ?>
                            <!-- Resident Login Button -->
                            <a href="<?= base_url('login.php') ?>" class="btn btn-outline-secondary btn-sm px-3 fw-bold d-flex align-items-center gap-1.5 shadow-2xs rounded-xl text-nowrap text-slate-700 border-slate-300 hover:bg-slate-100 font-sans-ui" title="Resident Health Records Sign In">
                                <i class="fa-solid fa-right-to-bracket text-emerald-700"></i>
                                <span>Sign In</span>
                            </a>

                            <!-- Resident Sign Up Button -->
                            <a href="<?= base_url('signup_resident.php') ?>" class="btn btn-sm px-3.5 fw-bold d-flex align-items-center gap-1.5 shadow-2xs rounded-xl text-nowrap text-white font-sans-ui bg-[#0d3b2a] hover:bg-[#135039] border-0" title="Create Resident Health Account">
                                <i class="fa-solid fa-user-plus text-amber-300"></i>
                                <span>Sign Up</span>
                            </a>
                        <?php else: ?>
                            <!-- Logged In Direct Access Cluster -->
                            <div class="d-flex align-items-center gap-2">
                                <?php if (has_role('resident')): ?>
                                    <a href="<?= base_url('portal_resident.php') ?>" class="btn btn-sm px-3.5 fw-bold d-flex align-items-center gap-1.5 shadow-2xs rounded-xl text-nowrap text-white font-sans-ui bg-[#0d3b2a] hover:bg-[#135039]">
                                        <i class="fa-solid fa-house-user text-amber-300"></i>
                                        <span>Resident Portal</span>
                                    </a>
                                <?php else: ?>
                                    <a href="<?= base_url('admin/index.php') ?>" class="btn btn-dark btn-sm px-3.5 fw-bold d-flex align-items-center gap-1.5 shadow-2xs rounded-xl text-nowrap font-sans-ui">
                                        <i class="fa-solid fa-gauge-high text-amber-300"></i>
                                        <span>Admin Console</span>
                                    </a>
                                <?php endif; ?>
                                <a href="<?= base_url('logout.php') ?>" class="btn btn-outline-danger btn-sm p-1.5 rounded-lg" title="Sign Out">
                                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Master Civic Health Bulletin Hero -->
    <section class="civic-hero-board text-white py-5">
        <div class="container position-relative z-10 py-lg-4">
            <div class="row align-items-center g-4 g-lg-5">
                <div class="col-lg-7">
                    <div class="d-inline-flex align-items-center gap-2 px-3 py-1.5 rounded-pill bg-white/10 border border-white/20 text-amber-300 text-xs font-technical uppercase tracking-wider mb-3.5 backdrop-blur-md">
                        <i class="fa-solid fa-shield-heart text-amber-300"></i>
                        <span>Official LGU Health Station &bull; Barangay Pasil, New Lucena</span>
                    </div>
                    <h1 class="font-editorial display-4 fw-bold tracking-tight mb-3 text-white">
                        Community Health Services &amp; Field Dispatch Portal
                    </h1>
                    <p class="lead text-emerald-100 fs-6 mb-4 max-w-2xl font-sans-ui" style="opacity: 0.92; line-height: 1.6;">
                        Accredited public health consultations, infant vaccination programs, senior hypertension maintenance, and GPS-verified Barangay Health Worker home visits across all seven designated Sitios.
                    </p>

                    <!-- 3 Tactile Clinical Action Pods -->
                    <div class="row g-2.5 mb-4">
                        <div class="col-sm-4">
                            <a href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#publicRequestModal" class="action-pod text-decoration-none h-100">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <i class="fa-solid fa-hand-holding-medical text-amber-300"></i>
                                    <span class="fw-bold text-xs text-white">Request Visit</span>
                                </div>
                                <p class="small text-emerald-100 mb-0 font-sans-ui" style="font-size: 0.72rem; opacity: 0.85;">Home checkup dispatch for family members</p>
                            </a>
                        </div>
                        <div class="col-sm-4">
                            <a href="#services" class="action-pod text-decoration-none h-100">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <i class="fa-solid fa-syringe text-emerald-300"></i>
                                    <span class="fw-bold text-xs text-white">Free Services</span>
                                </div>
                                <p class="small text-emerald-100 mb-0 font-sans-ui" style="font-size: 0.72rem; opacity: 0.85;">Immunization, vitamins &amp; prenatal clinic</p>
                            </a>
                        </div>
                        <div class="col-sm-4">
                            <a href="#sitios" class="action-pod text-decoration-none h-100">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <i class="fa-solid fa-map-location-dot text-amber-300"></i>
                                    <span class="fw-bold text-xs text-white">Sitio BHWs</span>
                                </div>
                                <p class="small text-emerald-100 mb-0 font-sans-ui" style="font-size: 0.72rem; opacity: 0.85;">Find assigned health worker by zone</p>
                            </a>
                        </div>
                    </div>

                    <!-- Direct Access CTA -->
                    <div class="d-flex flex-wrap gap-2.5">
                        <button type="button" class="btn btn-light btn-sm px-4 py-2.5 fw-bold text-emerald-950 rounded-xl fs-6 d-flex align-items-center gap-2 shadow-sm font-sans-ui" data-bs-toggle="modal" data-bs-target="#publicRequestModal">
                            <i class="fa-solid fa-paper-plane text-emerald-800"></i>
                            <span>Submit Health Inquiry</span>
                        </button>
                        <?php if (!is_logged_in()): ?>
                            <a href="<?= base_url('signup_resident.php') ?>" class="btn btn-emerald btn-sm px-4 py-2.5 fw-bold rounded-xl fs-6 d-flex align-items-center gap-2 text-white bg-emerald-600 hover:bg-emerald-500 border-0 shadow-sm font-sans-ui">
                                <i class="fa-solid fa-user-plus"></i>
                                <span>Resident Registration</span>
                            </a>
                        <?php else: ?>
                            <a href="<?= has_role('resident') ? base_url('portal_resident.php') : base_url('admin/index.php') ?>" class="btn btn-outline-light btn-sm px-4 py-2.5 fw-bold rounded-xl fs-6 d-flex align-items-center gap-2 font-sans-ui">
                                <i class="fa-solid fa-gauge-high"></i>
                                <span>Go to Dashboard</span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Right Column: Live Sitio Operations & Dispatch Board -->
                <div class="col-lg-5">
                    <div class="bg-white/10 backdrop-blur-xl border border-white/20 rounded-2xl p-4 sm:p-5 text-white shadow-xl">
                        <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom border-white/15">
                            <div>
                                <span class="badge bg-amber-400 text-slate-950 font-technical font-bold px-2.5 py-1 text-[10px] uppercase">Station Desk Active</span>
                                <h6 class="font-editorial fw-bold mb-0 mt-1.5 text-white fs-5">Health Center Operating Hours</h6>
                            </div>
                            <div class="text-end font-technical">
                                <span class="fs-5 fw-extrabold text-amber-300">Mon &ndash; Fri</span>
                                <p class="small text-emerald-200 mb-0" style="font-size: 0.72rem;">8:00 AM &ndash; 5:00 PM</p>
                            </div>
                        </div>

                        <!-- 7 Official Sitios Coverage Matrix -->
                        <p class="small font-technical font-bold text-amber-200 text-uppercase tracking-wider mb-2" style="font-size: 0.72rem;">
                            <i class="fa-solid fa-map-location-dot me-1"></i> 7 Covered Sitios (Pasil):
                        </p>
                        <div class="d-flex flex-wrap gap-1.5 mb-3.5">
                            <span class="badge bg-white/15 text-white font-technical py-1.5 px-2.5 rounded-lg border border-white/10">1 &bull; Turil</span>
                            <span class="badge bg-white/15 text-white font-technical py-1.5 px-2.5 rounded-lg border border-white/10">2 &bull; Ubos</span>
                            <span class="badge bg-white/15 text-white font-technical py-1.5 px-2.5 rounded-lg border border-white/10">3 &bull; Takas</span>
                            <span class="badge bg-white/15 text-white font-technical py-1.5 px-2.5 rounded-lg border border-white/10">4 &bull; Bangga</span>
                            <span class="badge bg-white/15 text-white font-technical py-1.5 px-2.5 rounded-lg border border-white/10">5 &bull; Kakugnan</span>
                            <span class="badge bg-white/15 text-white font-technical py-1.5 px-2.5 rounded-lg border border-white/10">6 &bull; Kigyan</span>
                            <span class="badge bg-white/15 text-white font-technical py-1.5 px-2.5 rounded-lg border border-white/10">7 &bull; Kanyugan</span>
                        </div>

                        <!-- Emergency Contact Highlight -->
                        <div class="p-3 rounded-xl bg-slate-950/70 border border-emerald-500/30">
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <div class="d-flex align-items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-lg bg-emerald-500/20 text-emerald-300 d-flex align-items-center justify-center font-bold flex-shrink-0">
                                        <i class="fa-solid fa-phone-volume"></i>
                                    </div>
                                    <div>
                                        <p class="text-[10px] text-amber-300 uppercase font-technical font-bold mb-0">Emergency Health Desk</p>
                                        <p class="fw-bold fs-6 mb-0 text-white font-technical">(033) 528-2101 / 0917-890-1234</p>
                                    </div>
                                </div>
                                <a href="tel:09178901234" class="btn btn-sm btn-light rounded-xl px-3 fw-bold text-emerald-950 text-nowrap font-sans-ui" style="font-size: 0.75rem;">
                                    Call Now
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Precision Health Operations Metrics Strip -->
    <section class="bg-white border-bottom border-slate-200/90 py-3.5 shadow-2xs">
        <div class="container">
            <div class="row g-3 text-center align-items-center font-technical">
                <div class="col-6 col-md-3 border-end border-slate-200">
                    <span class="text-[9px] text-emerald-800 uppercase font-bold tracking-widest d-block">// PUROK SECTORS</span>
                    <p class="fs-4 fw-extrabold text-[#0d3b2a] mb-0">7 SITIOS</p>
                    <p class="text-[10px] text-slate-500 mb-0 uppercase tracking-wider">100% Field Coverage</p>
                </div>
                <div class="col-6 col-md-3 border-end border-slate-200">
                    <span class="text-[9px] text-emerald-800 uppercase font-bold tracking-widest d-block">// HEALTH PROGRAMS</span>
                    <p class="fs-4 fw-extrabold text-[#0d3b2a] mb-0"><?= $totalServicesCount ?> ACCREDITED</p>
                    <p class="text-[10px] text-slate-500 mb-0 uppercase tracking-wider">Clinical Services</p>
                </div>
                <div class="col-6 col-md-3 border-end border-slate-200">
                    <span class="text-[9px] text-emerald-800 uppercase font-bold tracking-widest d-block">// FIELD CORPS</span>
                    <p class="fs-4 fw-extrabold text-[#0d3b2a] mb-0"><?= $totalBhwCount ?> BHW WORKERS</p>
                    <p class="text-[10px] text-slate-500 mb-0 uppercase tracking-wider">Dedicated Responders</p>
                </div>
                <div class="col-6 col-md-3">
                    <span class="text-[9px] text-emerald-800 uppercase font-bold tracking-widest d-block">// LGU SUBSIDY</span>
                    <p class="fs-4 fw-extrabold text-[#0d3b2a] mb-0">100% FREE</p>
                    <p class="text-[10px] text-slate-500 mb-0 uppercase tracking-wider">Public Healthcare</p>
                </div>
            </div>
        </div>
    </section>



    <!-- Main Section: Available Health Services Offered -->
    <section id="services" class="py-5 bg-[#f6f8f5]">
        <div class="container">
            <div class="text-center max-w-2xl mx-auto mb-4">
                <div class="d-inline-flex align-items-center gap-1.5 px-3 py-1 rounded-pill bg-emerald-50 text-emerald-900 border border-emerald-200 text-xs font-technical font-bold uppercase mb-2">
                    <i class="fa-solid fa-bullhorn text-emerald-700"></i>
                    <span>Primary Public Health Mission</span>
                </div>
                <h2 class="font-editorial fw-bold text-slate-900 display-6 mb-2">Health Programs Offered to Residents</h2>
                <p class="text-slate-600 text-sm font-sans-ui">
                    Official clinical schedules, service requirements, and target beneficiaries provided at Barangay Pasil Health Station.
                </p>
            </div>

            <!-- Filter Categories & Search Bar -->
            <div class="bg-white p-3 rounded-2xl border border-slate-200/90 shadow-2xs mb-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <!-- Category Pills -->
                    <div class="d-flex flex-wrap align-items-center gap-1.5">
                        <?php foreach ($categoriesList as $catKey => $catData): ?>
                            <?php 
                            $isActive = ($categoryFilter === $catKey) || ($catKey === 'All' && empty($categoryFilter));
                            $catUrl = $catKey === 'All' ? base_url('index.php#services') : base_url('index.php?category=' . urlencode($catKey) . '#services');
                            ?>
                            <a href="<?= $catUrl ?>" class="btn btn-sm rounded-xl px-3 py-1.5 font-technical font-semibold text-xs d-flex align-items-center gap-1.5 <?= $isActive ? 'bg-[#0d3b2a] text-[#fef3c7] shadow-2xs border border-[#0d3b2a]' : 'btn-outline-secondary border-slate-200 text-slate-700 hover:bg-slate-50' ?>">
                                <i class="fa-solid <?= $catData['icon'] ?> <?= $isActive ? 'text-amber-300' : 'text-slate-400' ?>"></i>
                                <span><?= e($catData['label']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <!-- Search Form -->
                    <form method="GET" action="<?= base_url('index.php') ?>#services" class="d-flex align-items-center gap-2">
                        <?php if (!empty($categoryFilter)): ?>
                            <input type="hidden" name="category" value="<?= e($categoryFilter) ?>">
                        <?php endif; ?>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white border-end-0 text-slate-400">
                                <i class="fa-solid fa-magnifying-glass"></i>
                            </span>
                            <input type="text" name="search" class="form-control border-start-0 ps-0 font-sans-ui" placeholder="Search service..." value="<?= e($searchQuery) ?>">
                            <button type="submit" class="btn btn-emerald btn-sm font-semibold text-white bg-[#0d3b2a] hover:bg-[#135039]">Search</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Services Grid -->
            <?php if (empty($services)): ?>
                <div class="bg-white rounded-2xl p-5 text-center border border-slate-200 shadow-2xs my-4">
                    <div class="w-16 h-16 rounded-full bg-slate-100 text-slate-400 d-flex align-items-center justify-center mx-auto text-2xl mb-3">
                        <i class="fa-solid fa-folder-open"></i>
                    </div>
                    <h5 class="fw-bold text-slate-800 font-sans-ui">No Health Services Found</h5>
                    <p class="text-muted small font-sans-ui">No health programs match your current filter. Please clear search or check back soon.</p>
                    <a href="<?= base_url('index.php#services') ?>" class="btn btn-outline-success btn-sm rounded-xl px-4 font-sans-ui">
                        View All Health Services
                    </a>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($services as $srv): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="medical-service-card h-100 <?= !empty($srv['is_featured']) ? 'border-amber-400 ring-2 ring-amber-400/20' : '' ?>">
                                <div>
                                    <!-- Header Badges -->
                                    <div class="d-flex align-items-center justify-content-between mb-2.5 flex-wrap gap-1">
                                        <div class="d-flex align-items-center gap-1.5">
                                            <span class="medical-chip">
                                                <?= e($srv['category']) ?>
                                            </span>
                                            <?php if (!empty($srv['is_featured'])): ?>
                                                <span class="badge bg-amber-500 text-white text-[9px] font-bold px-2 py-0.5 rounded-lg shadow-2xs font-technical">
                                                    <i class="fa-solid fa-star me-1"></i> Featured
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="d-flex align-items-center gap-1">
                                            <span class="badge bg-slate-100 text-slate-600 font-medium text-[10px] font-technical">
                                                <i class="fa-solid fa-location-dot text-emerald-700 me-0.5"></i> <?= e($srv['target_purok'] ?? 'All 7 Sitios') ?>
                                            </span>
                                            <?php if ($srv['status'] === 'rescheduled'): ?>
                                                <span class="badge bg-purple-600 text-white text-[9px] font-bold uppercase font-technical">Rescheduled</span>
                                            <?php elseif ($srv['status'] === 'cancelled'): ?>
                                                <span class="badge bg-rose-600 text-white text-[9px] font-bold uppercase font-technical">Cancelled</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <!-- Service Title -->

                                    <h5 class="fw-bold text-slate-900 mb-2 font-heading">

                                        <?= e($srv['title']) ?>

                                    </h5>



                                    <!-- Notices if Rescheduled or Cancelled -->

                                    <?php if ($srv['status'] === 'rescheduled' && !empty($srv['reschedule_notes'])): ?>

                                        <div class="p-2.5 bg-purple-50 border border-purple-200 rounded-xl text-xs text-purple-900 mb-3 d-flex items-start gap-2">

                                            <i class="fa-solid fa-clock-rotate-left text-purple-600 mt-0.5"></i>

                                            <div>

                                                <strong class="d-block text-purple-950 font-bold">Reschedule Notice:</strong>

                                                <span><?= e($srv['reschedule_notes']) ?></span>

                                            </div>

                                        </div>

                                    <?php elseif ($srv['status'] === 'cancelled' && !empty($srv['cancellation_reason'])): ?>

                                        <div class="p-2.5 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-900 mb-3 d-flex items-start gap-2">

                                            <i class="fa-solid fa-triangle-exclamation text-rose-600 mt-0.5"></i>

                                            <div>

                                                <strong class="d-block text-rose-950 font-bold">Event Cancelled:</strong>

                                                <span><?= e($srv['cancellation_reason']) ?></span>

                                            </div>

                                        </div>

                                    <?php endif; ?>



                                    <!-- Service Description -->

                                    <p class="text-muted small mb-3" style="line-height: 1.5;">

                                        <?= nl2br(e($srv['description'])) ?>

                                    </p>



                                    <!-- Requirements & Beneficiaries List -->

                                    <div class="bg-slate-50 rounded-xl p-3 border border-slate-100 mb-3 space-y-1.5 text-xs text-slate-600">

                                        <div class="d-flex align-items-start gap-2">

                                            <i class="fa-solid fa-users text-emerald-600 mt-0.5"></i>

                                            <div>

                                                <strong class="text-slate-800">Target Group:</strong> <?= e($srv['target_audience'] ?: 'All Pasil Residents') ?>

                                            </div>

                                        </div>

                                        <div class="d-flex align-items-start gap-2">

                                            <i class="fa-regular fa-calendar-check text-emerald-600 mt-0.5"></i>

                                            <div>

                                                <strong class="text-slate-800">Date & Schedule:</strong> 

                                                <?= date('M d, Y (l)', strtotime($srv['event_date'])) ?>

                                                <?php if (!empty($srv['start_time'])): ?>

                                                    &bull; <?= date('h:i A', strtotime($srv['start_time'])) ?> - <?= date('h:i A', strtotime($srv['end_time'])) ?>

                                                <?php endif; ?>

                                            </div>

                                        </div>

                                        <div class="d-flex align-items-start gap-2">

                                            <i class="fa-solid fa-location-dot text-emerald-600 mt-0.5"></i>

                                            <div>

                                                <strong class="text-slate-800">Venue:</strong> <?= e($srv['venue'] ?: 'Barangay Health Center') ?>

                                            </div>

                                        </div>

                                        <?php if (!empty($srv['requirements'])): ?>

                                            <div class="d-flex align-items-start gap-2 pt-1 border-top border-slate-200">

                                                <i class="fa-solid fa-id-card text-amber-600 mt-0.5"></i>

                                                <div>

                                                    <strong class="text-slate-800">Requirements:</strong> <?= e($srv['requirements']) ?>

                                                </div>

                                            </div>

                                        <?php endif; ?>

                                    </div>

                                </div>



                                <!-- Action Buttons (View Details & Request) -->

                                <div class="pt-2 d-flex flex-column gap-2">

                                    <button type="button" 

                                            class="btn btn-outline-secondary btn-sm w-100 fw-bold d-flex align-items-center justify-content-center gap-2 rounded-lg py-1.5 btn-view-service-details"

                                            onclick='openPublicServiceModal(<?= json_encode($srv) ?>)'>

                                        <i class="fa-solid fa-circle-info text-emerald-700"></i>

                                        <span>View Full Announcement Details</span>

                                    </button>

                                    <?php if ($srv['status'] !== 'cancelled'): ?>

                                    <button type="button" 

                                            class="btn btn-outline-success btn-sm w-100 fw-bold d-flex align-items-center justify-content-center gap-2 rounded-lg py-1.5 btn-request-this"

                                            data-service-id="<?= $srv['id'] ?>"

                                            data-service-title="<?= e($srv['title']) ?>"

                                            data-bs-toggle="modal" 

                                            data-bs-target="#publicRequestModal">

                                        <i class="fa-solid fa-hand-holding-medical"></i>

                                        <span>Request / Inquire for this Program</span>

                                    </button>

                                    <?php endif; ?>

                                </div>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </div>

    </section>



    <!-- Weekly Health Station Schedule Matrix -->

    <section id="schedules" class="py-5 bg-white border-top border-b border-slate-200">

        <div class="container">

            <div class="text-center max-w-2xl mx-auto mb-4">

                <span class="badge bg-emerald-100 text-emerald-800 text-xs font-bold uppercase px-3 py-1 rounded-pill mb-2">

                    Official Station Calendar

                </span>

                <h3 class="font-heading fw-bold text-slate-900 display-7">Regular Weekly Clinic Schedule</h3>

                <p class="text-muted text-sm">

                    Residents are encouraged to arrive during morning triage hours (8:00 AM &ndash; 11:30 AM) for registration and vital signs monitoring.

                </p>

            </div>



            <div class="table-responsive rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

                <table class="table table-hover align-middle mb-0 schedule-table">

                    <thead>

                        <tr>

                            <th class="ps-4">Day of Week</th>

                            <th>Health Program / Focus</th>

                            <th>Target Beneficiaries</th>

                            <th>Assigned Team</th>

                            <th class="pe-4 text-end">Action</th>

                        </tr>

                    </thead>

                    <tbody class="text-xs">

                        <tr>

                            <td class="ps-4 font-bold text-slate-900">

                                <span class="badge bg-emerald-700 text-white me-2">MON</span> Monday

                            </td>

                            <td>

                                <strong class="text-emerald-800">Maternal & Prenatal Healthcare</strong>

                                <p class="text-muted mb-0">Prenatal checkups, iron & folic acid supplementation, tetanus toxoid</p>

                            </td>

                            <td>Pregnant & Lactating Mothers</td>

                            <td>Sitio Turil & Ubos BHWs</td>

                            <td class="pe-4 text-end">

                                <button type="button" class="btn btn-outline-success btn-sm py-1 px-3 rounded-pill" data-bs-toggle="modal" data-bs-target="#publicRequestModal" data-service-title="Maternal & Prenatal Healthcare">Inquire</button>

                            </td>

                        </tr>

                        <tr>

                            <td class="ps-4 font-bold text-slate-900">

                                <span class="badge bg-emerald-700 text-white me-2">TUE</span> Tuesday

                            </td>

                            <td>

                                <strong class="text-emerald-800">Non-Communicable Chronic Disease Screening</strong>

                                <p class="text-muted mb-0">Hypertension BP check, Blood sugar test, Maintenance medicine refill</p>

                            </td>

                            <td>Senior Citizens (60+) & Adults with NCDs</td>

                            <td>Sitio Takas & Bangga BHWs</td>

                            <td class="pe-4 text-end">

                                <button type="button" class="btn btn-outline-success btn-sm py-1 px-3 rounded-pill" data-bs-toggle="modal" data-bs-target="#publicRequestModal" data-service-title="Senior Citizen & Chronic Disease Monitoring">Inquire</button>

                            </td>

                        </tr>

                        <tr>

                            <td class="ps-4 font-bold text-slate-900">

                                <span class="badge bg-emerald-700 text-white me-2">WED</span> Wednesday

                            </td>

                            <td>

                                <strong class="text-emerald-800">Expanded Program on Immunization (EPI)</strong>

                                <p class="text-muted mb-0">Infant vaccines (BCG, Pentavalent, OPV/IPV, PCV, MMR), Vitamin A drops</p>

                            </td>

                            <td>Infants & Children 0 - 23 months</td>

                            <td>Sitio Kakugnan & Kigyan BHWs</td>

                            <td class="pe-4 text-end">

                                <button type="button" class="btn btn-outline-success btn-sm py-1 px-3 rounded-pill" data-bs-toggle="modal" data-bs-target="#publicRequestModal" data-service-title="Infant Immunization (EPI)">Inquire</button>

                            </td>

                        </tr>

                        <tr>

                            <td class="ps-4 font-bold text-slate-900">

                                <span class="badge bg-emerald-700 text-white me-2">THU</span> Thursday

                            </td>

                            <td>

                                <strong class="text-emerald-800">TB-DOTS & Family Planning Counseling</strong>

                                <p class="text-muted mb-0">Sputum smear coordination, daily medicine adherence, modern family planning</p>

                            </td>

                            <td>TB Patients, Couples of Reproductive Age</td>

                            <td>Sitio Kanyugan BHW & Secretary</td>

                            <td class="pe-4 text-end">

                                <button type="button" class="btn btn-outline-success btn-sm py-1 px-3 rounded-pill" data-bs-toggle="modal" data-bs-target="#publicRequestModal" data-service-title="TB-DOTS / Family Planning">Inquire</button>

                            </td>

                        </tr>

                        <tr>

                            <td class="ps-4 font-bold text-slate-900">

                                <span class="badge bg-emerald-700 text-white me-2">FRI</span> Friday

                            </td>

                            <td>

                                <strong class="text-emerald-800">Field Visits & Bedridden Patient Care</strong>

                                <p class="text-muted mb-0">Door-to-door home visits, bedridden senior checkups, Sitio outreach</p>

                            </td>

                            <td>Bedridden Residents in all 7 Sitios</td>

                            <td>All 7 Designated Barangay BHWs</td>

                            <td class="pe-4 text-end">

                                <button type="button" class="btn btn-outline-success btn-sm py-1 px-3 rounded-pill" data-bs-toggle="modal" data-bs-target="#publicRequestModal" data-service-title="Bedridden Home Visit">Request Visit</button>

                            </td>

                        </tr>

                    </tbody>

                </table>

            </div>

        </div>

    </section>



    <!-- 7 Designated Sitios & Assigned BHW Directory -->

    <section id="sitios" class="py-5 bg-slate-50">

        <div class="container">

            <div class="text-center max-w-2xl mx-auto mb-4">

                <span class="badge bg-emerald-100 text-emerald-800 text-xs font-bold uppercase px-3 py-1 rounded-pill mb-2">

                    Local Zone Leadership

                </span>

                <h3 class="font-heading fw-bold text-slate-900 display-7">7 Official Sitios & Assigned BHWs</h3>

                <p class="text-muted text-sm">

                    Barangay Pasil is divided into 7 standardized Sitios. Each Sitio is assigned a dedicated Barangay Health Worker for direct community health monitoring.

                </p>

            </div>



            <div class="row g-3">

                <?php foreach ($sitiosDirectory as $sitioName => $bhw): ?>

                    <div class="col-sm-6 col-lg-4 col-xl-3">

                        <div class="card h-100 border-slate-200 rounded-2xl shadow-sm p-3 bg-white">

                            <div class="d-flex align-items-center justify-content-between mb-2">

                                <span class="badge sitio-badge text-xs px-2.5 py-1 rounded-pill">

                                    <i class="fa-solid fa-map-pin me-1"></i> <?= e($sitioName) ?>

                                </span>

                                <span class="badge bg-success-subtle text-success text-[10px] uppercase font-semibold">Active</span>

                            </div>



                            <div class="d-flex align-items-center gap-3 my-2">

                                <div class="w-11 h-11 rounded-circle bg-emerald-100 text-emerald-800 d-flex align-items-center justify-center font-bold text-sm shadow-sm flex-shrink-0" style="width: 42px; height: 42px;">

                                    <?= $bhw ? strtoupper(substr($bhw['name'], 0, 1)) : '?' ?>

                                </div>

                                <div class="truncate">

                                    <h6 class="fw-bold text-slate-900 mb-0 font-heading text-sm truncate">

                                        <?= $bhw ? e($bhw['name']) : 'BHW Assigned' ?>

                                    </h6>

                                    <p class="text-xs text-muted mb-0">Designated Health Worker</p>

                                </div>

                            </div>



                            <div class="bg-slate-50 rounded-xl p-2.5 text-xs text-slate-600 space-y-1 mb-3">

                                <div class="d-flex align-items-center gap-1.5">

                                    <i class="fa-solid fa-phone text-emerald-600"></i>

                                    <a href="tel:<?= $bhw ? e($bhw['phone_number']) : '09170000000' ?>" class="text-slate-700 text-decoration-none fw-semibold">

                                        <?= $bhw ? e($bhw['phone_number']) : 'Contact Station' ?>

                                    </a>

                                </div>

                                <div class="d-flex align-items-center gap-1.5 text-slate-500">

                                    <i class="fa-solid fa-house-chimney text-slate-400"></i>

                                    <span>Coverage: <?= e($sitioName) ?></span>

                                </div>

                            </div>



                            <button type="button" 

                                    class="btn btn-outline-success btn-sm w-100 fw-bold rounded-lg py-1.5 btn-request-sitio"

                                    data-sitio="<?= e($sitioName) ?>"

                                    data-bs-toggle="modal" 

                                    data-bs-target="#publicRequestModal">

                                <i class="fa-solid fa-house-medical me-1"></i> Request Visit in this Sitio

                            </button>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        </div>

    </section>



    <!-- Emergency Hotlines & Health Advisories -->

    <section id="hotlines" class="py-5 bg-white border-top border-slate-200">

        <div class="container">

            <div class="row g-4 align-items-center">

                <div class="col-lg-6">

                    <span class="badge bg-danger-subtle text-danger text-xs font-bold uppercase px-3 py-1 rounded-pill mb-2">

                        Emergency Preparedness

                    </span>

                    <h3 class="font-heading fw-bold text-slate-900 mb-3">Health Station Emergency Hotlines</h3>

                    <p class="text-muted text-sm mb-4">

                        In case of severe medical emergencies, childbirth labor, or rapid ambulance dispatch, contact these 24/7 hotline numbers immediately.

                    </p>



                    <div class="row g-2 text-xs">

                        <div class="col-sm-6">

                            <div class="p-3 rounded-xl border border-slate-200 bg-slate-50">

                                <p class="text-muted uppercase fw-bold mb-1" style="font-size: 0.65rem;">Barangay Pasil Health Station</p>

                                <p class="fw-bold fs-6 mb-0 text-emerald-800">(033) 528-2101</p>

                                <p class="text-muted mb-0 font-monospace">0917-890-1234</p>

                            </div>

                        </div>

                        <div class="col-sm-6">

                            <div class="p-3 rounded-xl border border-slate-200 bg-slate-50">

                                <p class="text-muted uppercase fw-bold mb-1" style="font-size: 0.65rem;">New Lucena Rural Health Unit (RHU)</p>

                                <p class="fw-bold fs-6 mb-0 text-emerald-800">(033) 528-1122</p>

                                <p class="text-muted mb-0 font-monospace">0920-987-6543</p>

                            </div>

                        </div>

                        <div class="col-sm-6">

                            <div class="p-3 rounded-xl border border-slate-200 bg-slate-50">

                                <p class="text-muted uppercase fw-bold mb-1" style="font-size: 0.65rem;">MDRRMO Rescue Ambulance</p>

                                <p class="fw-bold fs-6 mb-0 text-rose-700">911 / (033) 528-1199</p>

                                <p class="text-muted mb-0 font-monospace">0919-456-7890</p>

                            </div>

                        </div>

                        <div class="col-sm-6">

                            <div class="p-3 rounded-xl border border-slate-200 bg-slate-50">

                                <p class="text-muted uppercase fw-bold mb-1" style="font-size: 0.65rem;">PNP New Lucena Police Station</p>

                                <p class="fw-bold fs-6 mb-0 text-slate-800">(033) 528-1111</p>

                                <p class="text-muted mb-0 font-monospace">0998-598-6231</p>

                            </div>

                        </div>

                    </div>

                </div>



                <div class="col-lg-6">

                    <div class="bg-emerald-900 text-white rounded-3xl p-4 sm:p-5 shadow-lg position-relative overflow-hidden">

                        <div class="d-flex align-items-center gap-2 mb-3">

                            <i class="fa-solid fa-notes-medical text-emerald-400 fs-4"></i>

                            <h5 class="fw-bold font-heading mb-0 text-white">Community Health Advisories</h5>

                        </div>

                        <ul class="space-y-3 text-xs text-emerald-100 ps-0 list-unstyled">

                            <li class="d-flex align-items-start gap-2.5 pb-2 border-b border-emerald-800">

                                <i class="fa-solid fa-check text-emerald-400 mt-1"></i>

                                <div>

                                    <strong class="text-white">Dengue 4S Strategy:</strong> Search and destroy mosquito breeding sites; Self-protection clothing; Seek early medical consultation; Support fogging during outbreaks.

                                </div>

                            </li>

                            <li class="d-flex align-items-start gap-2.5 pb-2 border-b border-emerald-800">

                                <i class="fa-solid fa-check text-emerald-400 mt-1"></i>

                                <div>

                                    <strong class="text-white">Infant Vaccination (EPI):</strong> Bring your child's Mother and Child Booklet (Yellow Card) every Wednesday at 8:00 AM.

                                </div>

                            </li>

                            <li class="d-flex align-items-start gap-2.5">

                                <i class="fa-solid fa-check text-emerald-400 mt-1"></i>

                                <div>

                                    <strong class="text-white">Senior Maintenance Refill:</strong> Free Losartan, Amlodipine, and Metformin distribution every Tuesday with a valid doctor prescription.

                                </div>

                            </li>

                        </ul>

                    </div>

                </div>

            </div>

        </div>

    </section>



    <!-- Master Public Footer -->

    <footer class="bg-slate-900 text-slate-400 py-5 border-top border-slate-800 text-xs">

        <div class="container">

            <div class="row g-4 justify-content-between">

                <div class="col-md-5">

                    <div class="d-flex align-items-center gap-2.5 mb-2">

                        <div class="w-8 h-8 rounded-xl bg-emerald-600 text-white d-flex align-items-center justify-center font-bold text-sm">

                            <i class="fa-solid fa-hand-holding-medical"></i>

                        </div>

                        <span class="font-heading fw-bold text-white fs-6">Barangay Health Services Portal</span>

                    </div>

                    <p class="text-slate-400 leading-relaxed mb-3">

                        Official community health portal for Barangay Pasil, Municipality of New Lucena, Province of Iloilo. Providing transparent health information, immunization schedules, and BHW home care.

                    </p>

                    <p class="text-slate-500 text-[11px] mb-0">

                        Republic of the Philippines &bull; Province of Iloilo &bull; Municipality of New Lucena

                    </p>

                </div>



                <div class="col-md-3">

                    <h6 class="text-white font-bold text-xs uppercase tracking-wider mb-3">Quick Navigation</h6>

                    <ul class="list-unstyled space-y-2 mb-0">

                        <li><a href="#services" class="text-slate-400 hover:text-emerald-400 text-decoration-none">Health Services Offered</a></li>

                        <li><a href="#schedules" class="text-slate-400 hover:text-emerald-400 text-decoration-none">Clinic Weekly Schedule</a></li>

                        <li><a href="#sitios" class="text-slate-400 hover:text-emerald-400 text-decoration-none">7 Sitios Directory</a></li>

                        <li><a href="#hotlines" class="text-slate-400 hover:text-emerald-400 text-decoration-none">Emergency Numbers</a></li>

                    </ul>

                </div>



                <div class="col-md-3">

                    <h6 class="text-white font-bold text-xs uppercase tracking-wider mb-3">Resident Services</h6>

                    <div class="space-y-2">

                        <a href="<?= base_url('signup_resident.php') ?>" class="btn btn-outline-success text-emerald-400 btn-sm w-100 d-flex align-items-center justify-content-between px-3 py-2 rounded-xl text-xs font-semibold border-emerald-500 hover:bg-emerald-950">

                            <span><i class="fa-solid fa-user-plus text-emerald-400 me-2"></i> Register / Resident Sign Up</span>

                            <i class="fa-solid fa-arrow-right text-[10px]"></i>

                        </a>

                        <a href="<?= base_url('login.php') ?>" class="btn btn-outline-light btn-sm w-100 d-flex align-items-center justify-content-between px-3 py-2 rounded-xl text-xs font-semibold">

                            <span><i class="fa-solid fa-house-user text-emerald-400 me-2"></i> Resident Portal Sign In</span>

                            <i class="fa-solid fa-arrow-right text-[10px]"></i>

                        </a>

                        <button type="button" class="btn btn-emerald-700 text-white btn-sm w-100 d-flex align-items-center justify-content-between px-3 py-2 rounded-xl text-xs font-semibold bg-emerald-700 hover:bg-emerald-600 border-0" data-bs-toggle="modal" data-bs-target="#publicRequestModal">

                            <span><i class="fa-solid fa-hand-holding-medical me-2"></i> Request Home Visit</span>

                            <i class="fa-solid fa-plus text-[10px]"></i>

                        </button>

                    </div>

                </div>

            </div>



            <div class="pt-4 mt-4 border-top border-slate-800 d-flex flex-wrap justify-content-between align-items-center gap-2 text-[11px]">

                <div>

                    &copy; <?= date('Y') ?> Barangay Pasil, New Lucena, Iloilo. All Rights Reserved.

                </div>

                <div class="d-flex align-items-center gap-3">

                    <a href="#top" class="text-emerald-400 hover:underline text-decoration-none"><i class="fa-solid fa-arrow-up"></i> Back to Top</a>

                </div>

            </div>

        </div>

    </footer>



    <!-- Public Health Service / Home Visit Request Modal -->

    <div class="modal fade" id="publicRequestModal" tabindex="-1" aria-labelledby="publicRequestModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">

        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">

            <div class="modal-content border-0 shadow-xl rounded-2xl overflow-hidden">

                <div class="modal-header bg-emerald-800 text-white px-4 py-3 border-0">

                    <div class="d-flex align-items-center gap-2.5">

                        <div class="w-8 h-8 rounded-lg bg-emerald-700 text-emerald-200 d-flex align-items-center justify-center font-bold">

                            <i class="fa-solid fa-hand-holding-medical"></i>

                        </div>

                        <div>

                            <h5 class="modal-title font-heading fw-bold fs-6 mb-0 text-white" id="publicRequestModalLabel">

                                Request Health Service / BHW Home Visit

                            </h5>

                            <p class="text-emerald-200 text-xs mb-0">Barangay Pasil Health Station &bull; Free Resident Assistance</p>

                        </div>

                    </div>

                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>

                </div>



                <?php if (is_logged_in() && has_role('resident')): ?>

                <!-- LOGGED-IN RESIDENT FORM -->

                <div class="px-4 pt-3 pb-0">

                    <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 d-flex align-items-center justify-content-between">

                        <div class="d-flex align-items-center gap-2">

                            <i class="fa-solid fa-circle-check text-emerald-600 fs-5"></i>

                            <div>

                                <span class="text-[10px] text-emerald-700 text-uppercase fw-bold d-block">Verified Resident Account</span>

                                <strong class="text-emerald-950 fs-6"><?= e($currentUser['name']) ?></strong>

                                <span class="text-emerald-700 text-xs ms-1">(<?= e($currentUser['purok'] ?? 'Barangay Pasil') ?>)</span>

                            </div>

                        </div>

                        <a href="<?= base_url('portal_resident.php') ?>" class="btn btn-xs btn-outline-success">

                            <i class="fa-solid fa-gauge me-1"></i> My Portal

                        </a>

                    </div>

                </div>



                <form id="publicRequestForm" action="<?= base_url('services/public_request.php') ?>" method="POST" class="p-4 pt-3">

                    <?= csrf_field() ?>

                    <input type="hidden" name="service_id" id="modal_service_id" value="">

                    <input type="hidden" name="resident_name" value="<?= e($currentUser['name']) ?>">



                    <div class="row g-3 text-xs">

                        <!-- Resident Name (Display Only) -->

                        <div class="col-md-6">

                            <label class="form-label fw-bold text-slate-700">Resident / Patient Full Name</label>

                            <input type="text" class="form-control form-control-sm bg-light fw-bold text-dark" value="<?= e($currentUser['name']) ?>" readonly>

                        </div>



                        <!-- Contact Phone Number -->

                        <div class="col-md-6">

                            <label class="form-label fw-bold text-slate-700">Active Mobile Number <span class="text-danger">*</span></label>

                            <input type="tel" name="contact_number" id="modal_contact_number" class="form-control form-control-sm" placeholder="e.g., 0917 123 4567" value="<?= e($currentUser['phone_number'] ?? '') ?>" required>

                        </div>



                        <!-- Sitio Selection (7 Designated Sitios) -->

                        <div class="col-md-6">

                            <label class="form-label fw-bold text-slate-700">Resident Sitio / Zone <span class="text-danger">*</span></label>

                            <select name="purok" id="modal_purok" class="form-select form-select-sm" required>

                                <?php foreach ($zones as $zone): ?>

                                    <option value="<?= e($zone) ?>" <?= (($currentUser['purok'] ?? '') === $zone) ? 'selected' : '' ?>>

                                        <?= e($zone) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <div class="form-text text-[11px] text-emerald-700">

                                <i class="fa-solid fa-info-circle"></i> Directly dispatched to the active BHW assigned to your Sitio.

                            </div>

                        </div>



                        <!-- Assistance Type / Urgency -->

                        <div class="col-md-6">

                            <label class="form-label fw-bold text-slate-700">Priority Level / Urgency</label>

                            <select name="urgency" id="modal_urgency" class="form-select form-select-sm">

                                <option value="Routine">Routine Health Inquiry / Clinic Consultation</option>

                                <option value="Home Visit">Home Visit Request (Patient Unable to Travel)</option>

                                <option value="Priority / Bedridden">Priority / Bedridden Senior Care</option>

                                <option value="Medicine Delivery">Prescription Maintenance Medicine Delivery</option>

                            </select>

                        </div>



                        <!-- Program / Inquired Service -->

                        <div class="col-md-6">

                            <label class="form-label fw-bold text-slate-700">Health Program Inquired</label>

                            <input type="text" name="request_type" id="modal_request_type" class="form-control form-control-sm" placeholder="e.g., Infant Immunization, BP Checkup, Maternal Care" value="General Health Assistance">

                        </div>



                        <!-- Preferred Schedule Date -->

                        <div class="col-md-6">

                            <label class="form-label fw-bold text-slate-700">Preferred Visit / Consultation Date</label>

                            <input type="date" name="preferred_date" id="modal_preferred_date" class="form-control form-control-sm" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+1 day')) ?>">

                        </div>



                        <!-- Reason / Notes -->

                        <div class="col-12">

                            <label class="form-label fw-bold text-slate-700">Details / Specific Needs / Patient Symptoms <span class="text-danger">*</span></label>

                            <textarea name="description" id="modal_description" rows="3" class="form-control form-control-sm" placeholder="Please describe the assistance needed, specific address landmark, or health condition..." required></textarea>

                        </div>

                    </div>



                    <div class="mt-4 pt-3 border-top border-slate-200 d-flex justify-content-between align-items-center">

                        <button type="button" class="btn btn-outline-secondary btn-sm px-3 rounded-pill" data-bs-dismiss="modal">Cancel</button>

                        <button type="submit" id="btnSubmitRequest" class="btn btn-emerald-700 text-white btn-sm px-4 fw-bold rounded-pill shadow-sm bg-emerald-700 hover:bg-emerald-600">

                            <i class="fa-solid fa-paper-plane me-1"></i> Submit Request to BHW

                        </button>

                    </div>

                </form>



                <?php elseif (is_logged_in() && !has_role('resident')): ?>

                <!-- LOGGED-IN STAFF GATE -->

                <div class="p-4 p-sm-5 text-center">

                    <div class="w-16 h-16 rounded-3xl bg-blue-100 text-blue-700 d-inline-flex align-items-center justify-center mb-3 fs-3 shadow-sm" style="width: 64px; height: 64px;">

                        <i class="fa-solid fa-user-tie"></i>

                    </div>

                    <h4 class="font-heading fw-bold text-slate-900 mb-2">Logged in as Barangay Staff</h4>

                    <p class="text-slate-600 text-xs max-w-md mx-auto mb-4 leading-relaxed">

                        You are signed in as <strong><?= e($currentUser['name']) ?> (<?= e(ucfirst($currentUser['role'])) ?>)</strong>. Health assistance requests are submitted by residents, while BHWs and Barangay Officials manage and schedule visits directly through the management console.

                    </p>

                    <div class="d-flex justify-content-center gap-2">

                        <a href="<?= base_url('admin/index.php') ?>" class="btn btn-lgu btn-sm px-4 py-2 fw-bold rounded-xl">

                            <i class="fa-solid fa-gauge me-1"></i> Open BHWMS Dashboard

                        </a>

                        <a href="<?= base_url('visits/index.php') ?>" class="btn btn-outline-secondary btn-sm px-4 py-2 fw-bold rounded-xl">

                            <i class="fa-solid fa-calendar-check me-1"></i> Manage Home Visits

                        </a>

                    </div>

                </div>



                <?php else: ?>

                <!-- GUEST / ANONYMOUS RESIDENT LOGIN REQUIRED GATE -->

                <div class="p-4 p-sm-5 text-center">

                    <div class="w-16 h-16 rounded-3xl bg-emerald-100 text-emerald-700 d-inline-flex align-items-center justify-center mb-3 fs-3 shadow-sm" style="width: 64px; height: 64px;">

                        <i class="fa-solid fa-user-lock"></i>

                    </div>

                    <h4 class="font-heading fw-bold text-slate-900 mb-2">Resident Sign In Required</h4>

                    <p class="text-slate-600 text-xs max-w-md mx-auto mb-4 leading-relaxed">

                        To protect resident health privacy and ensure requests are accurately routed to the assigned BHW in your Sitio, <strong>Requesting Health Services & BHW Home Visits</strong> is exclusively reserved for registered residents of Barangay Pasil.

                    </p>



                    <div class="d-flex flex-column flex-sm-row justify-content-center gap-2.5 max-w-sm mx-auto mb-3">

                        <a href="<?= base_url('login.php?redirect=' . urlencode('portal_resident.php')) ?>" class="btn btn-emerald-700 text-white btn-sm px-4 py-2.5 fw-bold rounded-xl shadow-sm bg-emerald-700 hover:bg-emerald-600 d-flex align-items-center justify-content-center gap-1.5">

                            <i class="fa-solid fa-right-to-bracket"></i>

                            <span>Resident Portal Sign In</span>

                        </a>

                        <a href="<?= base_url('signup_resident.php') ?>" class="btn btn-outline-success btn-sm px-4 py-2.5 fw-bold rounded-xl d-flex align-items-center justify-content-center gap-1.5">

                            <i class="fa-solid fa-user-plus"></i>

                            <span>Register as Resident</span>

                        </a>

                    </div>



                    <div class="pt-3 border-top border-slate-100 text-[11px] text-slate-400">

                        <i class="fa-solid fa-shield-halved text-emerald-600 me-1"></i>

                        For emergency health assistance, call the Barangay Pasil Hotlines: <strong>0917-123-4567 / (033) 531-8000</strong>

                    </div>

                </div>

                <?php endif; ?>

            </div>

        </div>

    </div>



    <!-- Interactive Scripts for Public Modal Auto-Fill & Submission -->

    <script>

        document.addEventListener('DOMContentLoaded', function () {

            // Pre-fill modal when clicking on a service card

            document.querySelectorAll('.btn-request-this').forEach(function (button) {

                button.addEventListener('click', function () {

                    const srvId = this.getAttribute('data-service-id') || '';

                    const srvTitle = this.getAttribute('data-service-title') || 'Health Service';

                    document.getElementById('modal_service_id').value = srvId;

                    document.getElementById('modal_request_type').value = srvTitle;

                    document.getElementById('modal_description').value = 'Requesting assistance/consultation for program: ' + srvTitle;

                });

            });



            // Pre-fill modal when clicking on a Sitio card

            document.querySelectorAll('.btn-request-sitio').forEach(function (button) {

                button.addEventListener('click', function () {

                    const sitio = this.getAttribute('data-sitio') || '';

                    if (sitio) {

                        document.getElementById('modal_purok').value = sitio;

                        document.getElementById('modal_urgency').value = 'Home Visit';

                        document.getElementById('modal_description').value = 'Requesting BHW home visit for resident in ' + sitio;

                    }

                });

            });



            // AJAX Form Submission for seamless resident experience

            const reqForm = document.getElementById('publicRequestForm');

            if (reqForm) {

                reqForm.addEventListener('submit', function (e) {

                    e.preventDefault();

                    const submitBtn = document.getElementById('btnSubmitRequest');

                    const originalBtnText = submitBtn.innerHTML;

                    submitBtn.disabled = true;

                    submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Submitting...';



                    const formData = new FormData(reqForm);



                    fetch(reqForm.action, {

                        method: 'POST',

                        body: formData,

                        headers: {

                            'X-Requested-With': 'XMLHttpRequest',

                            'Accept': 'application/json'

                        }

                    })

                    .then(response => response.json())

                    .then(data => {

                        submitBtn.disabled = false;

                        submitBtn.innerHTML = originalBtnText;



                        if (data.require_login) {

                            Swal.fire({

                                icon: 'info',

                                title: 'Resident Sign In Required',

                                text: data.message,

                                showCancelButton: true,

                                confirmButtonColor: '#059669',

                                confirmButtonText: 'Go to Resident Login',

                                cancelButtonText: 'Cancel'

                            }).then((result) => {

                                if (result.isConfirmed) {

                                    window.location.href = data.login_url || 'login.php';

                                }

                            });

                        } else if (data.success) {

                            // Close modal

                            const modalInstance = bootstrap.Modal.getInstance(document.getElementById('publicRequestModal'));

                            if (modalInstance) modalInstance.hide();



                            reqForm.reset();



                            Swal.fire({

                                icon: 'success',

                                title: 'Health Request Submitted!',

                                html: `<p class="text-sm mb-2">${data.message}</p><p class="text-xs text-muted">Reference #: <strong>#REQ-${data.request_id}</strong><br>Routed to: <strong>${data.bhw_name}</strong> (${data.sitio})</p>`,

                                confirmButtonColor: '#15803d',

                                confirmButtonText: 'Great, Thank You!'

                            });

                        } else {

                            Swal.fire({

                                icon: 'error',

                                title: 'Notice',

                                text: data.message || 'Unable to submit request. Please verify inputs.',

                                confirmButtonColor: '#e11d48'

                            });

                        }

                    })

                    .catch(err => {

                        submitBtn.disabled = false;

                        submitBtn.innerHTML = originalBtnText;

                        console.error('Request submission error:', err);

                        // Fallback to normal submit

                        reqForm.submit();

                    });

                });

            }

        });

    </script>



    <!-- Public Health Announcement Detailed View Modal (NO LOGIN REQUIRED) -->

    <div class="modal fade" id="serviceDetailsModal" tabindex="-1" aria-labelledby="serviceDetailsModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">

        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">

            <div class="modal-content border-0 shadow-2xl rounded-2xl overflow-hidden">

                <div class="modal-header bg-slate-900 text-white px-4 py-3 border-0">

                    <div class="d-flex align-items-center gap-2.5">

                        <div class="w-9 h-9 rounded-xl bg-emerald-600 text-white d-flex align-items-center justify-center font-bold text-base">

                            <i class="fa-solid fa-bullhorn"></i>

                        </div>

                        <div>

                            <span class="badge bg-emerald-400 text-emerald-950 font-bold px-2 py-0.5 text-[10px] text-uppercase" id="dtl_category">Category</span>

                            <h5 class="modal-title font-heading fw-bold fs-6 mb-0 text-white mt-0.5" id="dtl_title">Health Program Title</h5>

                        </div>

                    </div>

                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>

                </div>

                <div class="modal-body p-4 space-y-3 text-xs">

                    <!-- Reschedule / Cancel Notice Box -->

                    <div id="dtl_alert_box" style="display: none;" class="p-3 rounded-xl border mb-3"></div>



                    <!-- Program Description -->

                    <div>

                        <h6 class="font-bold text-slate-800 text-xs uppercase tracking-wider mb-1">

                            <i class="fa-solid fa-align-left me-1 text-emerald-600"></i> Program Overview & Purpose

                        </h6>

                        <p class="text-slate-600 leading-relaxed mb-0" id="dtl_description"></p>

                    </div>



                    <!-- Schedule & Venue Information Matrix -->

                    <div class="row g-2 pt-2">

                        <div class="col-sm-6">

                            <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl">

                                <span class="text-slate-400 text-[10px] font-bold uppercase d-block">Date & Time</span>

                                <span class="font-bold text-slate-900 fs-6 d-block" id="dtl_date_time"></span>

                                <span class="text-slate-500 text-[11px]" id="dtl_slots"></span>

                            </div>

                        </div>

                        <div class="col-sm-6">

                            <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl">

                                <span class="text-slate-400 text-[10px] font-bold uppercase d-block">Location & Coverage</span>

                                <span class="font-bold text-slate-900 fs-6 d-block" id="dtl_venue"></span>

                                <span class="text-emerald-700 text-[11px] font-medium" id="dtl_purok"></span>

                            </div>

                        </div>

                    </div>



                    <!-- Eligibility & Requirements -->

                    <div class="row g-2 pt-1">

                        <div class="col-sm-6">

                            <div class="p-3 bg-emerald-50/50 border border-emerald-200 rounded-xl h-100">

                                <span class="text-emerald-900 text-[11px] font-bold uppercase d-block mb-1">

                                    <i class="fa-solid fa-user-check me-1"></i> Target Group & Eligibility

                                </span>

                                <p class="text-slate-700 mb-1" id="dtl_audience"></p>

                                <p class="text-slate-500 text-[11px] mb-0" id="dtl_eligibility"></p>

                            </div>

                        </div>

                        <div class="col-sm-6">

                            <div class="p-3 bg-amber-50/50 border border-amber-200 rounded-xl h-100">

                                <span class="text-amber-900 text-[11px] font-bold uppercase d-block mb-1">

                                    <i class="fa-solid fa-id-card me-1"></i> Required Documents & Things to Bring

                                </span>

                                <p class="text-slate-700 mb-0" id="dtl_requirements"></p>

                            </div>

                        </div>

                    </div>



                    <!-- Registration Instructions & Contact Info -->

                    <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl">

                        <div class="row g-2">

                            <div class="col-sm-7">

                                <span class="text-slate-500 text-[10px] font-bold uppercase d-block">How to Avail / Register</span>

                                <span class="text-slate-800 font-medium" id="dtl_instructions">Walk-in during program hours or submit an inquiry through this portal.</span>

                            </div>

                            <div class="col-sm-5 border-start-sm border-slate-200">

                                <span class="text-slate-500 text-[10px] font-bold uppercase d-block">Inquiries / Contact Person</span>

                                <span class="text-slate-900 font-bold d-block" id="dtl_contact_person">Barangay Pasil Health Center</span>

                                <span class="text-emerald-700 font-mono text-[11px]" id="dtl_contact_phone">(033) 528-2101</span>

                            </div>

                        </div>

                    </div>

                </div>



                <div class="modal-footer bg-slate-50 border-t border-slate-200 px-4 py-2.5 d-flex justify-content-between align-items-center">

                    <button type="button" class="btn btn-outline-secondary btn-sm px-4 rounded-pill" data-bs-dismiss="modal">Close</button>

                    <button type="button" id="btnDtlRequest" class="btn btn-emerald-700 text-white btn-sm px-4 fw-bold rounded-pill shadow-sm bg-emerald-700 hover:bg-emerald-600">

                        <i class="fa-solid fa-hand-holding-medical me-1"></i> Request Assistance for this Service

                    </button>

                </div>

            </div>

        </div>

    </div>



    <script>

    function openPublicServiceModal(srv) {

        document.getElementById('dtl_title').textContent = srv.title;

        document.getElementById('dtl_category').textContent = srv.category;

        document.getElementById('dtl_description').textContent = srv.description;

        document.getElementById('dtl_date_time').textContent = srv.event_date + (srv.start_time ? ' (' + srv.start_time.substring(0,5) + ' - ' + srv.end_time.substring(0,5) + ')' : '');

        document.getElementById('dtl_slots').textContent = 'Slots Available: ' + (srv.slots_available || 'Open to all');

        document.getElementById('dtl_venue').textContent = srv.venue || 'Barangay Health Station';

        document.getElementById('dtl_purok').textContent = 'Coverage: ' + (srv.target_purok || 'All 7 Sitios');

        document.getElementById('dtl_audience').textContent = srv.target_audience || 'All Residents';

        document.getElementById('dtl_eligibility').textContent = srv.eligibility_criteria ? ('Criteria: ' + srv.eligibility_criteria) : 'Open to all residents of Barangay Pasil.';

        document.getElementById('dtl_requirements').textContent = srv.requirements || 'No special documents required. Please bring any valid ID.';

        document.getElementById('dtl_instructions').textContent = srv.registration_instructions || 'Walk-in accepted. For home-bound patients, request a BHW home visit below.';

        document.getElementById('dtl_contact_person').textContent = srv.contact_person || 'Barangay Pasil Health Center';

        document.getElementById('dtl_contact_phone').textContent = srv.contact_phone || '(033) 528-2101 / 0917-890-1234';



        const alertBox = document.getElementById('dtl_alert_box');

        if (srv.status === 'rescheduled' && srv.reschedule_notes) {

            alertBox.className = 'p-3 rounded-xl border mb-3 bg-purple-50 border-purple-200 text-purple-900';

            alertBox.innerHTML = '<strong class="d-block text-purple-950"><i class="fa-solid fa-clock-rotate-left me-1"></i> Reschedule Announcement:</strong>' + srv.reschedule_notes;

            alertBox.style.display = 'block';

        } else if (srv.status === 'cancelled' && srv.cancellation_reason) {

            alertBox.className = 'p-3 rounded-xl border mb-3 bg-rose-50 border-rose-200 text-rose-900';

            alertBox.innerHTML = '<strong class="d-block text-rose-950"><i class="fa-solid fa-triangle-exclamation me-1"></i> Official Cancellation Notice:</strong>' + srv.cancellation_reason;

            alertBox.style.display = 'block';

        } else {

            alertBox.style.display = 'none';

        }



        const btnReq = document.getElementById('btnDtlRequest');

        if (srv.status === 'cancelled') {

            btnReq.style.display = 'none';

        } else {

            btnReq.style.display = 'inline-block';

            btnReq.onclick = function() {

                const dtlModal = bootstrap.Modal.getInstance(document.getElementById('serviceDetailsModal'));

                if (dtlModal) dtlModal.hide();

                document.getElementById('modal_service_id').value = srv.id;

                document.getElementById('modal_request_type').value = srv.title;

                document.getElementById('modal_description').value = 'Requesting assistance/consultation for program: ' + srv.title;

                new bootstrap.Modal(document.getElementById('publicRequestModal')).show();

            };

        }



        new bootstrap.Modal(document.getElementById('serviceDetailsModal')).show();

    }

    </script>



</body>

</html>

