<?php
/**
 * Personalized Resident Health Portal
 * Accessible by authenticated residents of Barangay Pasil
 * BHWMS - Barangay Health Worker Management System
 */
require_once __DIR__ . '/includes/functions.php';
require_login();

$currentUser = current_user();
$pdo = get_db_connection();
$settings = get_barangay_settings();
$zones = get_zones();

// If user is official, redirect to admin
if (!has_role('resident')) {
    redirect('admin/index.php');
}

// Keep resident session fresh (reflects approved corrections immediately)
refresh_current_user_session($pdo, (int)$currentUser['id']);
$currentUser = current_user();

// Ensure correction requests table exists
ensure_profile_correction_requests_table($pdo);

// Check if this resident user has an official BHW field profile in residents/households table
$stmtRes = $pdo->prepare("
    SELECT r.*, h.id AS household_id, h.household_number, h.head_name, h.purok, h.address_details, h.water_source, h.sanitary_toilet, h.latitude, h.longitude
    FROM residents r
    JOIN households h ON r.household_id = h.id
    WHERE r.linked_user_id = ?
       OR (r.contact_number = ? AND r.contact_number != '') 
       OR (CONCAT(r.first_name, ' ', r.last_name) = ? AND h.purok = ?)
    ORDER BY (r.linked_user_id = ?) DESC, r.id DESC
    LIMIT 1
");
$stmtRes->execute([$currentUser['id'], $currentUser['phone_number'] ?? '', $currentUser['name'], $currentUser['purok'] ?? '', $currentUser['id']]);
$residentProfile = $stmtRes->fetch(PDO::FETCH_ASSOC);

// Resident's Purok
$residentPurok = $currentUser['purok'] ?: ($residentProfile['purok'] ?? 'Zone 1 - Sitio Turil');

// Fetch assigned BHW for resident's Sitio
$stmtBhw = $pdo->prepare("
    SELECT u.id, u.name, u.phone_number, u.email, a.purok, a.assigned_date
    FROM bhw_assignments a
    JOIN users u ON a.user_id = u.id
    WHERE a.purok = ? AND a.status = 'active'
    LIMIT 1
");
$stmtBhw->execute([$residentPurok]);
$assignedBhw = $stmtBhw->fetch(PDO::FETCH_ASSOC);

// -------------------------------------------------------------
// HANDLE POST ACTIONS: Self-Edit Contact & Request Correction
// -------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Security session expired. Please refresh and try again.');
        redirect('portal_resident.php');
    }

    $postAction = trim($_POST['action'] ?? '');

    // 1. Resident Self-Edit: Contact, Civil Status, Address & Optional Password
    if ($postAction === 'update_contact_profile') {
        $phone = trim($_POST['phone_number'] ?? '');
        $civilStatus = trim($_POST['civil_status'] ?? 'Single');
        $addressDetails = trim($_POST['address_details'] ?? '');
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        $allowedCivilStatuses = ['Single', 'Married', 'Widowed', 'Separated', 'Live-in'];
        if (!in_array($civilStatus, $allowedCivilStatuses, true)) {
            $civilStatus = 'Single';
        }

        if (empty($phone)) {
            set_flash('error', 'Mobile contact number is required.');
            redirect('portal_resident.php');
        }

        $changePassword = ($newPassword !== '' || $confirmPassword !== '');
        if ($changePassword) {
            $stmtPw = $pdo->prepare("SELECT password FROM users WHERE id = ? LIMIT 1");
            $stmtPw->execute([$currentUser['id']]);
            $currentHash = $stmtPw->fetchColumn();

            if (empty($currentPassword) || !$currentHash || !password_verify($currentPassword, $currentHash)) {
                set_flash('error', 'Current password is incorrect. Password was not changed.');
                redirect('portal_resident.php');
            }
            if (strlen($newPassword) < 6) {
                set_flash('error', 'New password must be at least 6 characters long.');
                redirect('portal_resident.php');
            }
            if ($newPassword !== $confirmPassword) {
                set_flash('error', 'New password confirmation does not match.');
                redirect('portal_resident.php');
            }
        }

        try {
            $pdo->beginTransaction();

            if ($changePassword) {
                $stmtUpUser = $pdo->prepare("UPDATE users SET phone_number = ?, password = ?, updated_at = NOW() WHERE id = ?");
                $stmtUpUser->execute([$phone, password_hash($newPassword, PASSWORD_BCRYPT), $currentUser['id']]);
            } else {
                $stmtUpUser = $pdo->prepare("UPDATE users SET phone_number = ?, updated_at = NOW() WHERE id = ?");
                $stmtUpUser->execute([$phone, $currentUser['id']]);
            }

            if ($residentProfile && !empty($residentProfile['id'])) {
                $stmtUpRes = $pdo->prepare("UPDATE residents SET contact_number = ?, civil_status = ?, updated_at = NOW() WHERE id = ?");
                $stmtUpRes->execute([$phone, $civilStatus, $residentProfile['id']]);
            }

            if ($residentProfile && !empty($residentProfile['household_id']) && $addressDetails !== '') {
                $stmtUpHh = $pdo->prepare("UPDATE households SET address_details = ?, updated_at = NOW() WHERE id = ?");
                $stmtUpHh->execute([$addressDetails, $residentProfile['household_id']]);
            }

            log_audit(
                'RESIDENT_SELF_UPDATE',
                'residents',
                (string)($residentProfile['id'] ?? $currentUser['id']),
                "Resident {$currentUser['name']} updated contact details" . ($changePassword ? ' and password' : '') . '.'
            );

            $pdo->commit();
            refresh_current_user_session($pdo, (int)$currentUser['id']);
            set_flash('success', 'Your contact and account details have been updated and synced.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('error', 'Unable to save profile updates. Please try again.');
        }
        redirect('portal_resident.php');
    }

    // 2. Option A: Request Correction for Verified Identity Fields
    if ($postAction === 'submit_correction_request') {
        $stmtPending = $pdo->prepare("SELECT COUNT(*) FROM profile_correction_requests WHERE resident_user_id = ? AND status = 'pending'");
        $stmtPending->execute([$currentUser['id']]);
        if ((int)$stmtPending->fetchColumn() > 0) {
            set_flash('warning', 'You already have a pending profile correction request under review. Please wait for your BHW or Barangay Admin to process it.');
            redirect('portal_resident.php');
        }

        $reqFirst = trim($_POST['requested_first_name'] ?? '');
        $reqMiddle = trim($_POST['requested_middle_name'] ?? '');
        $reqLast = trim($_POST['requested_last_name'] ?? '');
        $reqSuffix = trim($_POST['requested_suffix'] ?? '');
        $reqDob = trim($_POST['requested_date_of_birth'] ?? '');
        $reqSex = trim($_POST['requested_sex'] ?? '');
        $reqPurok = trim($_POST['requested_purok'] ?? '');
        $reason = trim($_POST['reason'] ?? '');

        if ($reqSex !== '' && !in_array($reqSex, ['Male', 'Female'], true)) {
            $reqSex = '';
        }
        if ($reqPurok !== '' && !in_array($reqPurok, $zones, true)) {
            $reqPurok = '';
        }
        if ($reqDob !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $reqDob)) {
            $reqDob = '';
        }

        $hasAnyChange = ($reqFirst !== '' || $reqMiddle !== '' || $reqLast !== '' || $reqSuffix !== '' || $reqDob !== '' || $reqSex !== '' || $reqPurok !== '');
        if (!$hasAnyChange) {
            set_flash('error', 'Please fill in at least one identity field that you want corrected.');
            redirect('portal_resident.php');
        }
        if ($reason === '') {
            set_flash('error', 'Please state the reason for your profile correction request.');
            redirect('portal_resident.php');
        }

        try {
            $stmtIns = $pdo->prepare("
                INSERT INTO profile_correction_requests (
                    resident_user_id, resident_id, household_id, current_purok,
                    requested_first_name, requested_middle_name, requested_last_name, requested_suffix,
                    requested_date_of_birth, requested_sex, requested_purok,
                    reason, status, created_at, updated_at
                ) VALUES (
                    ?, ?, ?, ?,
                    ?, ?, ?, ?,
                    ?, ?, ?,
                    ?, 'pending', NOW(), NOW()
                )
            ");
            $stmtIns->execute([
                $currentUser['id'],
                $residentProfile['id'] ?? null,
                $residentProfile['household_id'] ?? null,
                $residentPurok,
                $reqFirst !== '' ? $reqFirst : null,
                $reqMiddle !== '' ? $reqMiddle : null,
                $reqLast !== '' ? $reqLast : null,
                $reqSuffix !== '' ? $reqSuffix : null,
                $reqDob !== '' ? $reqDob : null,
                $reqSex !== '' ? $reqSex : null,
                $reqPurok !== '' ? $reqPurok : null,
                $reason
            ]);
            $reqId = (int)$pdo->lastInsertId();

            // Notify assigned BHW and Barangay Admins
            $notifTitle = 'Profile Correction Request';
            $notifMsg = "Resident {$currentUser['name']} ({$residentPurok}) requested a correction to their verified identity details. Reason: {$reason}";
            if (!empty($assignedBhw['id'])) {
                create_notification((int)$assignedBhw['id'], null, $notifTitle, $notifMsg, 'general', 'residents/correction_requests.php');
            }
            create_notification(null, 'admin', $notifTitle, $notifMsg, 'general', 'residents/correction_requests.php');

            log_audit('PROFILE_CORRECTION_REQUESTED', 'residents', (string)$reqId, "Resident {$currentUser['name']} submitted profile correction request #{$reqId}");
            set_flash('success', 'Your profile correction request has been submitted! Your assigned BHW or Barangay Admin will verify it against your uploaded ID and apply the update.');
        } catch (Throwable $e) {
            set_flash('error', 'Failed to submit correction request. Please try again.');
        }
        redirect('portal_resident.php');
    }
}

// Fetch this resident's profile correction requests
$stmtMyCorrections = $pdo->prepare("
    SELECT pcr.*, u.name AS reviewer_name
    FROM profile_correction_requests pcr
    LEFT JOIN users u ON pcr.reviewed_by = u.id
    WHERE pcr.resident_user_id = ?
    ORDER BY pcr.created_at DESC
    LIMIT 10
");
$stmtMyCorrections->execute([$currentUser['id']]);
$myCorrectionRequests = $stmtMyCorrections->fetchAll(PDO::FETCH_ASSOC);
$hasPendingCorrection = false;
foreach ($myCorrectionRequests as $cr) {
    if ($cr['status'] === 'pending') {
        $hasPendingCorrection = true;
        break;
    }
}

// Fetch upcoming health services for this resident's Sitio or All Zones
$stmtServices = $pdo->prepare("
    SELECT * FROM health_services 
    WHERE (target_purok = ? OR target_purok = 'All Zones')
      AND event_date >= CURDATE()
      AND status != 'cancelled'
    ORDER BY event_date ASC, start_time ASC
    LIMIT 4
");
$stmtServices->execute([$residentPurok]);
$upcomingServices = $stmtServices->fetchAll(PDO::FETCH_ASSOC);

// Fetch this resident's submitted service requests
$stmtRequests = $pdo->prepare("
    SELECT sr.*, hs.title AS service_title, u.name AS bhw_name
    FROM service_requests sr
    LEFT JOIN health_services hs ON sr.service_id = hs.id
    LEFT JOIN users u ON sr.assigned_bhw_user_id = u.id
    WHERE sr.resident_user_id = ? OR sr.contact_number = ?
    ORDER BY sr.created_at DESC
");
$stmtRequests->execute([$currentUser['id'], $currentUser['phone_number'] ?? '']);
$myRequests = $stmtRequests->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Resident Health Portal - Barangay Pasil, New Lucena</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400;1,600&family=Fraunces:ital,opsz,wght@0,9..144,500;0,9..144,600;0,9..144,700;1,9..144,500;1,600&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Custom Theme CSS -->
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('assets/css/app.css') ?>">

    <!-- Bootstrap 5.3 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <style>
        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background-color: #f6f8f5;
            color: #0f1f18;
        }
        .card-custom {
            background-color: #ffffff;
            border: 1px solid #e2e8e2;
            border-radius: 1rem;
            box-shadow: 0 1px 3px 0 rgba(9, 40, 28, 0.04);
        }
        .resident-profile-dropdown {
            --bs-dropdown-bg: #08261a;
            --bs-dropdown-color: #e2e8f0;
            --bs-dropdown-border-color: rgba(16, 185, 129, 0.35);
            --bs-dropdown-divider-bg: rgba(16, 185, 129, 0.18);
            --bs-dropdown-link-color: #e2e8f0;
            --bs-dropdown-link-hover-color: #ffffff;
            --bs-dropdown-link-hover-bg: rgba(16, 185, 129, 0.18);
            --bs-dropdown-link-active-color: #ffffff;
            --bs-dropdown-link-active-bg: rgba(16, 185, 129, 0.28);
            background-color: #08261a !important;
            border-color: rgba(16, 185, 129, 0.35) !important;
            box-shadow: 0 16px 36px rgba(0, 0, 0, 0.55) !important;
            min-width: 240px;
            padding-top: 0.25rem;
            padding-bottom: 0.35rem;
        }
        .resident-profile-dropdown .dropdown-item {
            color: #e2e8f0 !important;
            background-color: transparent;
            transition: background-color 0.15s ease, color 0.15s ease;
        }
        .resident-profile-dropdown .dropdown-item:hover,
        .resident-profile-dropdown .dropdown-item:focus {
            background-color: rgba(16, 185, 129, 0.18) !important;
            color: #ffffff !important;
        }
        .resident-profile-dropdown .dropdown-item.dropdown-item-danger {
            color: #fca5a5 !important;
        }
        .resident-profile-dropdown .dropdown-item.dropdown-item-danger:hover,
        .resident-profile-dropdown .dropdown-item.dropdown-item-danger:focus {
            background-color: rgba(239, 68, 68, 0.18) !important;
            color: #fecaca !important;
        }
    </style>
</head>
<body class="bg-[#f6f8f5]">

    <!-- Top Philippine Republic Master Masthead -->
    <div class="master-civic-masthead py-2">
        <div class="container d-flex justify-content-between align-items-center text-xs sm:text-sm">
            <div class="d-flex align-items-center gap-2 font-technical text-amber-300">
                <i class="fa-solid fa-sun crest-sun text-xs sm:text-sm"></i>
                <span class="tracking-widest fw-bold">REPUBLIC OF THE PHILIPPINES &bull; BARANGAY PASIL HEALTH STATION</span>
            </div>
            <div>
                <a href="<?= base_url('index.php') ?>" class="text-slate-200 text-decoration-none hover:text-white font-technical text-xs sm:text-sm">
                    <i class="fa-solid fa-globe me-1 text-amber-300"></i> Public Health Services Portal &nearr;
                </a>
            </div>
        </div>
    </div>

    <!-- Main Navigation Bar - Matching Deep Spruce & Brass Palette -->
    <nav class="master-civic-nav">
        <div class="container py-3">
            <div class="d-flex align-items-center justify-content-between">
                <a class="navbar-brand d-flex align-items-center gap-3 text-decoration-none" href="<?= base_url('portal_resident.php') ?>">
                    <div class="civic-seal flex items-center justify-center flex-shrink-0" style="width: 42px; height: 42px; background: rgba(16, 185, 129, 0.16); border: 1px solid rgba(223, 175, 73, 0.45); border-radius: 12px;">
                        <i class="fa-solid fa-heart-pulse text-amber-300 fs-5"></i>
                    </div>
                    <div>
                        <span class="fw-bold text-white fs-5 d-block leading-tight font-editorial">Resident Health Portal</span>
                        <span class="text-emerald-300/90 font-technical text-xs">Barangay Pasil, New Lucena</span>
                    </div>
                </a>

            <div class="d-flex align-items-center gap-2.5">
                <a href="<?= base_url('map/my_location.php') ?>" class="btn btn-sm d-flex align-items-center gap-2 py-2 px-3.5 rounded-xl text-xs sm:text-sm font-semibold text-decoration-none" style="background: rgba(16, 185, 129, 0.16); border: 1px solid rgba(16, 185, 129, 0.32); color: #e2e8f0;">
                    <i class="fa-solid fa-map-location-dot text-emerald-400"></i>
                    <span class="d-none sm:inline">Map My Residence</span>
                </a>

                <div class="dropdown">
                    <button class="btn btn-sm border d-flex align-items-center gap-2.5 py-1.5 px-3 rounded-xl dropdown-toggle text-white" style="background: rgba(16, 185, 129, 0.16); border-color: rgba(16, 185, 129, 0.32) !important;" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <?php if (!empty($currentUser['selfie_photo']) && file_exists(__DIR__ . '/' . $currentUser['selfie_photo'])): ?>
                            <img src="<?= base_url($currentUser['selfie_photo']) ?>" style="width: 32px; height: 32px; object-fit: cover;" class="rounded-circle border border-teal-500 shadow-2xs" alt="Profile">
                        <?php else: ?>
                            <div class="rounded-xl font-bold flex items-center justify-center text-sm font-technical" style="width: 32px; height: 32px; background: #061c13; color: #fef3c7; border: 1px solid rgba(223, 175, 73, 0.5);">
                                <?= strtoupper(substr($currentUser['name'], 0, 1)) ?>
                            </div>
                        <?php endif; ?>
                        <span class="fw-bold text-xs sm:text-sm text-white"><?= e($currentUser['name']) ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end resident-profile-dropdown shadow-2xl border text-sm">
                        <li class="px-3.5 py-2.5 border-bottom" style="border-color: rgba(16, 185, 129, 0.15) !important;">
                            <span class="d-block text-xs text-uppercase font-bold font-technical" style="color: #34d399;">Resident Beneficiary</span>
                            <span class="fw-bold text-white d-block text-sm mb-1"><?= e($currentUser['name']) ?></span>
                            <span class="badge text-xs" style="background: rgba(16, 185, 129, 0.2); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.3);"><?= e($residentPurok) ?></span>
                        </li>
                        <li><button type="button" class="dropdown-item py-2.5" data-bs-toggle="modal" data-bs-target="#residentProfileModal"><i class="fa-solid fa-user-pen me-2" style="color: #fcd34d;"></i>Edit Profile &amp; Corrections</button></li>
                        <li><a class="dropdown-item py-2.5" href="<?= base_url('map/my_location.php') ?>"><i class="fa-solid fa-map-location-dot me-2" style="color: #34d399;"></i>Map My Residence Pin</a></li>
                        <li><a class="dropdown-item py-2.5" href="<?= base_url('index.php') ?>"><i class="fa-solid fa-globe me-2" style="color: #34d399;"></i>View Public Health Portal</a></li>
                        <li><hr class="dropdown-divider" style="border-color: rgba(16, 185, 129, 0.18) !important;"></li>
                        <li><a class="dropdown-item dropdown-item-danger py-2.5 fw-semibold" href="<?= base_url('logout.php') ?>"><i class="fa-solid fa-right-from-bracket me-2"></i>Sign Out</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    </nav>

    <!-- Main Content Container -->
    <main class="container py-4 space-y-4">
        <?php foreach (get_flashes() as $flash):
            $fType = $flash['type'] ?? 'info';
            $alertClass = 'alert-info';
            $alertIcon = 'fa-circle-info';
            if ($fType === 'success') { $alertClass = 'alert-success'; $alertIcon = 'fa-circle-check'; }
            elseif ($fType === 'error' || $fType === 'danger') { $alertClass = 'alert-danger'; $alertIcon = 'fa-circle-exclamation'; }
            elseif ($fType === 'warning') { $alertClass = 'alert-warning'; $alertIcon = 'fa-triangle-exclamation'; }
        ?>
            <div class="alert <?= $alertClass ?> alert-dismissible fade show d-flex align-items-center gap-2 rounded-3 shadow-xs small mb-0" role="alert">
                <i class="fa-solid <?= $alertIcon ?>"></i>
                <div class="flex-grow-1"><?= e($flash['message']) ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endforeach; ?>

        <!-- Welcome Hero Banner -->
        <div class="card-custom p-4 p-sm-5 bg-white border-teal-200">
            <div class="row align-items-center g-3">
                <div class="col-12 col-md-8">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <span class="badge bg-teal-100 text-teal-800 border border-teal-200 uppercase fw-bold px-2 py-0.5" style="font-size: 0.68rem;">
                            <i class="fa-solid fa-location-dot me-1"></i> <?= e($residentPurok) ?> Resident
                        </span>
                        <?php if (!empty($currentUser['verification_status'])): ?>
                            <span class="badge bg-emerald-50 text-emerald-800 border border-emerald-300 px-2 py-0.5 fw-semibold d-inline-flex align-items-center gap-1 shadow-2xs" style="font-size: 0.68rem;">
                                <i class="fa-solid fa-circle-check text-emerald-600"></i>
                                <span>Verified: <?= e($currentUser['id_type'] ?: 'PhilSys ID') ?> & Live Selfie</span>
                            </span>
                        <?php endif; ?>
                    </div>
                    <h1 class="h4 fw-bold text-slate-900 mb-1">
                        Maayong adlaw, <?= e($currentUser['name']) ?>!
                    </h1>
                    <p class="text-xs text-slate-600 mb-0">
                        Stay proactively informed on upcoming immunization drives, maternal care, and senior health missions in Barangay Pasil. Submit visit requests directly to your assigned BHW.
                    </p>
                </div>
                <div class="col-12 col-md-4 text-md-end d-flex flex-wrap justify-content-md-end gap-2">
                    <button type="button" class="btn btn-outline-success shadow-xs d-inline-flex align-items-center gap-1.5 text-xs py-2 px-3" data-bs-toggle="modal" data-bs-target="#residentProfileModal">
                        <i class="fa-solid fa-user-pen"></i>
                        <span>Edit Profile</span>
                        <?php if ($hasPendingCorrection): ?>
                            <span class="badge bg-warning text-dark ms-1" style="font-size: 0.65rem;">1 Pending</span>
                        <?php endif; ?>
                    </button>
                    <button type="button" class="btn btn-lgu shadow-sm d-inline-flex align-items-center gap-1.5 text-xs py-2 px-3.5" data-bs-toggle="modal" data-bs-target="#residentRequestModal">
                        <i class="fa-solid fa-hand-holding-medical"></i>
                        <span>Request Home Visit</span>
                    </button>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Left Column: Assigned BHW & Household Summary -->
            <div class="col-12 col-lg-4 space-y-4">
                <!-- Assigned BHW Card -->
                <div class="card-custom p-4 bg-white border-emerald-300">
                    <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">
                        <h2 class="h6 fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                            <i class="fa-solid fa-user-nurse text-emerald-600"></i>
                            <span>My Assigned BHW</span>
                        </h2>
                        <span class="badge bg-emerald-100 text-emerald-800 text-[10px]">Your Sector Monitor</span>
                    </div>

                    <?php if ($assignedBhw): ?>
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="w-12 h-12 rounded-circle bg-emerald-700 text-white d-flex align-items-center justify-content-center fs-4 fw-bold shadow-sm flex-shrink-0">
                                <?= strtoupper(substr($assignedBhw['name'], 0, 1)) ?>
                            </div>
                            <div>
                                <h3 class="h6 fw-bold text-dark mb-0"><?= e($assignedBhw['name']) ?></h3>
                                <span class="text-muted text-xs d-block">Barangay Health Worker</span>
                                <span class="badge bg-emerald-50 text-emerald-800 border border-emerald-200 mt-1" style="font-size: 0.7rem;">
                                    <i class="fa-solid fa-map-pin me-1"></i> <?= e($assignedBhw['purok']) ?>
                                </span>
                            </div>
                        </div>

                        <div class="bg-light p-2.5 rounded border text-xs space-y-1.5 mb-3">
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Official Phone:</span>
                                <span class="fw-bold text-dark"><?= e($assignedBhw['phone_number'] ?: '(033) 540-1234') ?></span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Email Contact:</span>
                                <span class="text-dark font-monospace" style="font-size: 0.7rem;"><?= e($assignedBhw['email']) ?></span>
                            </div>
                        </div>

                        <a href="tel:<?= e($assignedBhw['phone_number'] ?: '') ?>" class="btn btn-outline-success btn-sm w-100 d-flex align-items-center justify-content-center gap-1.5 text-xs py-1.5">
                            <i class="fa-solid fa-phone"></i>
                            <span>Call Health Worker</span>
                        </a>
                    <?php else: ?>
                        <p class="text-xs text-muted mb-0">
                            No dedicated BHW currently assigned to this sector. The Barangay Health Station desk handles your requests directly.
                        </p>
                    <?php endif; ?>
                </div>

                <!-- Official BHW Household Profile Card -->
                <div class="card-custom p-4 bg-white">
                    <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">
                        <h2 class="h6 fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                            <i class="fa-solid fa-house-chimney text-teal-600"></i>
                            <span>BHW Household Profile</span>
                        </h2>
                        <?php if (!empty($residentProfile['household_number'])): ?>
                            <span class="badge bg-success-subtle text-success font-monospace text-[10px]"><?= e($residentProfile['household_number']) ?></span>
                        <?php else: ?>
                            <span class="badge bg-warning-subtle text-warning-emphasis text-[10px]">Pending BHW Profiling</span>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($residentProfile['household_number'])): ?>
                        <?php 
                        $isPendingBhw = (strpos($residentProfile['medical_notes'] ?? '', 'Pending in-person clinical profiling') !== false);
                        ?>
                        <div class="text-xs space-y-2">
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Clinical Profiling:</span>
                                <?php if ($isPendingBhw): ?>
                                    <span class="badge bg-amber-100 text-amber-800 border border-amber-300">
                                        <i class="fa-solid fa-clock-rotate-left me-1"></i> Awaiting BHW Home Visit
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-emerald-100 text-emerald-800 border border-emerald-300">
                                        <i class="fa-solid fa-circle-check me-1"></i> Profiled by BHW
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Family Head:</span>
                                <span class="fw-bold text-dark"><?= e($residentProfile['head_name']) ?></span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Sector / Sitio:</span>
                                <span class="fw-semibold text-emerald-800"><?= e($residentProfile['purok']) ?></span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Water Source:</span>
                                <span class="text-slate-700"><?= e($residentProfile['water_source']) ?></span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Sanitary Toilet:</span>
                                <span class="text-slate-700"><?= e($residentProfile['sanitary_toilet']) ?></span>
                            </div>
                        </div>
                        <?php if ($isPendingBhw): ?>
                            <div class="mt-2.5 p-2 bg-amber-50 rounded border border-amber-200 text-[11px] text-amber-900 leading-snug">
                                <i class="fa-solid fa-circle-info text-amber-600 me-1"></i>
                                You are registered as an official resident. Your assigned Sitio BHW will visit your household to conduct in-person health profiling (Maternal, Senior, PWD, Infant, or Chronic care).
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="p-3 bg-amber-50 rounded border border-amber-200 text-xs text-amber-900 space-y-1.5">
                            <div class="d-flex align-items-center gap-2">
                                <i class="fa-solid fa-clipboard-user text-amber-600"></i>
                                <span class="fw-bold">Awaiting Field Visit</span>
                            </div>
                            <p class="text-[11px] text-amber-800 mb-0">
                                Your resident user account is active in <strong><?= e($residentPurok) ?></strong>. Your official health profile will be recorded by your assigned BHW during community field visits.
                            </p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Residence Geolocation Pin Card -->
                <div class="card-custom p-4 bg-white border-emerald-300">
                    <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">
                        <h2 class="h6 fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                            <i class="fa-solid fa-map-location-dot text-emerald-600"></i>
                            <span>My Residence Geolocation</span>
                        </h2>
                        <span class="badge bg-emerald-100 text-emerald-800 text-[10px]">Google Maps Ready</span>
                    </div>

                    <?php 
                    $resLat = !empty($residentProfile['latitude']) ? (float)$residentProfile['latitude'] : 10.8875000;
                    $resLon = !empty($residentProfile['longitude']) ? (float)$residentProfile['longitude'] : 122.6108000;
                    $isPinned = !empty($residentProfile['latitude']) && !empty($residentProfile['longitude']);
                    $distFromStation = calculate_distance($resLat, $resLon, 10.8875, 122.6108);
                    ?>

                    <div class="space-y-2.5 text-xs">
                        <div class="d-flex align-items-center justify-content-between">
                            <span class="text-muted">Mapping Status:</span>
                            <?php if ($isPinned): ?>
                                <span class="badge bg-success text-white">
                                    <i class="fa-solid fa-circle-check me-1"></i> House Pinned
                                </span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark">
                                    <i class="fa-solid fa-triangle-exclamation me-1"></i> Default Station Pin
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="bg-light p-2.5 rounded border space-y-1 font-monospace text-[11px]">
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Latitude:</span>
                                <strong class="text-dark"><?= number_format($resLat, 7) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Longitude:</span>
                                <strong class="text-dark"><?= number_format($resLon, 7) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between pt-1 border-top">
                                <span class="text-muted">Distance to Center:</span>
                                <strong class="text-emerald-700 font-sans"><?= round($distFromStation) ?> meters</strong>
                            </div>
                        </div>

                        <p class="text-[11px] text-muted mb-0">
                            Your pinned coordinates ensure your assigned BHW can locate your home for checkups and emergency medicine delivery.
                        </p>

                        <div class="pt-2 d-flex flex-column gap-2">
                            <button type="button" class="btn btn-outline-success btn-sm w-100 d-flex align-items-center justify-content-center gap-1.5 py-1.5 font-semibold" id="btnPortalQuickGps" onclick="updatePortalGpsLocation()">
                                <i class="fa-solid fa-crosshairs"></i>
                                <span>Detect & Save My Live GPS</span>
                            </button>
                            <a href="<?= base_url('map/my_location.php') ?>" class="btn btn-emerald-700 btn-sm text-white w-100 d-flex align-items-center justify-content-center gap-1.5 py-2 font-semibold shadow-sm" style="background-color: #15803d;">
                                <i class="fa-solid fa-map-pin"></i>
                                <span>Open Interactive Residence Map</span>
                            </a>
                        </div>
                        <div id="portalGpsAlert" class="text-[11px] text-emerald-800 mt-1 d-none fw-semibold"></div>
                    </div>
                </div>
            </div>

            <!-- Right Column: My Health Requests & Upcoming Services -->
            <div class="col-12 col-lg-8 space-y-4">
                <!-- My Submitted Health Requests -->
                <div class="card-custom bg-white overflow-hidden">
                    <div class="p-3 border-bottom d-flex align-items-center justify-content-between">
                        <h3 class="h6 fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                            <i class="fa-solid fa-inbox text-blue-600"></i>
                            <span>My Health Assistance & Visit Requests (<?= count($myRequests) ?>)</span>
                        </h3>
                        <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2.5 text-xs" data-bs-toggle="modal" data-bs-target="#residentRequestModal">
                            <i class="fa-solid fa-plus me-1"></i> New Request
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle text-xs">
                            <thead class="bg-light text-uppercase tracking-wider text-muted border-bottom" style="font-size: 0.68rem;">
                                <tr>
                                    <th class="ps-3">Request / Service</th>
                                    <th>Preferred Date</th>
                                    <th>Assigned BHW</th>
                                    <th>Status</th>
                                    <th class="text-end pe-3">Date Submitted</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($myRequests)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted">
                                            <i class="fa-solid fa-file-circle-check fs-3 d-block mb-1 text-slate-300"></i>
                                            You have no active health requests. Need a home visit checkup? Click <strong>New Request</strong> above!
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($myRequests as $req): ?>
                                        <tr>
                                            <td class="ps-3">
                                                <div class="fw-bold text-dark"><?= e($req['service_title'] ?: $req['request_type']) ?></div>
                                                <div class="text-muted text-[11px] text-truncate" style="max-width: 200px;"><?= e($req['description']) ?></div>
                                            </td>
                                            <td class="fw-semibold text-dark">
                                                <?= $req['preferred_date'] ? date('M d, Y', strtotime($req['preferred_date'])) : 'Anytime' ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark border">
                                                    <i class="fa-solid fa-user-nurse me-1 text-emerald-600"></i> <?= e($req['bhw_name'] ?: 'Barangay Health Desk') ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($req['status'] === 'completed'): ?>
                                                    <span class="badge bg-success text-white">Completed</span>
                                                <?php elseif ($req['status'] === 'scheduled'): ?>
                                                    <span class="badge bg-info text-white">Scheduled</span>
                                                <?php elseif ($req['status'] === 'cancelled'): ?>
                                                    <span class="badge bg-danger">Cancelled</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning text-dark">Pending Review</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end pe-3 text-muted">
                                                <?= date('M d, Y', strtotime($req['created_at'])) ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- My Profile Correction Requests (if any) -->
                <?php if (!empty($myCorrectionRequests)): ?>
                <div class="card-custom bg-white overflow-hidden border-amber-200">
                    <div class="p-3 border-bottom d-flex align-items-center justify-content-between">
                        <h3 class="h6 fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                            <i class="fa-solid fa-id-card-clip text-amber-600"></i>
                            <span>My Profile Correction Requests (<?= count($myCorrectionRequests) ?>)</span>
                        </h3>
                        <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2.5 text-xs" data-bs-toggle="modal" data-bs-target="#residentProfileModal" onclick="openCorrectionTab()">
                            <i class="fa-solid fa-pen-to-square me-1"></i> Manage Profile
                        </button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle text-xs">
                            <thead class="bg-light text-uppercase tracking-wider text-muted border-bottom" style="font-size: 0.68rem;">
                                <tr>
                                    <th class="ps-3">Requested Changes</th>
                                    <th>Reason &amp; Remarks</th>
                                    <th>Status</th>
                                    <th class="text-end pe-3">Submitted</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($myCorrectionRequests as $cr):
                                    $changes = [];
                                    if (!empty($cr['requested_first_name'])) $changes[] = 'First Name: ' . $cr['requested_first_name'];
                                    if (!empty($cr['requested_middle_name'])) $changes[] = 'Middle Name: ' . $cr['requested_middle_name'];
                                    if (!empty($cr['requested_last_name'])) $changes[] = 'Last Name: ' . $cr['requested_last_name'];
                                    if (!empty($cr['requested_suffix'])) $changes[] = 'Suffix: ' . $cr['requested_suffix'];
                                    if (!empty($cr['requested_date_of_birth'])) $changes[] = 'DOB: ' . date('M d, Y', strtotime($cr['requested_date_of_birth']));
                                    if (!empty($cr['requested_sex'])) $changes[] = 'Sex: ' . $cr['requested_sex'];
                                    if (!empty($cr['requested_purok'])) $changes[] = 'Sitio/Zone: ' . $cr['requested_purok'];
                                ?>
                                    <tr>
                                        <td class="ps-3">
                                            <div class="fw-semibold text-dark"><?= e(implode(' • ', $changes)) ?></div>
                                        </td>
                                        <td>
                                            <div class="text-slate-700"><?= e($cr['reason']) ?></div>
                                            <?php if (!empty($cr['review_notes'])): ?>
                                                <div class="text-[11px] text-emerald-800 mt-1">
                                                    <i class="fa-solid fa-comment-dots me-1"></i><strong>Staff Note:</strong> <?= e($cr['review_notes']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($cr['status'] === 'approved'): ?>
                                                <span class="badge bg-success text-white">Approved &amp; Applied</span>
                                            <?php elseif ($cr['status'] === 'rejected'): ?>
                                                <span class="badge bg-danger text-white">Rejected</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark">Pending Verification</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end pe-3 text-muted">
                                            <?= date('M d, Y', strtotime($cr['created_at'])) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Upcoming Health Services Offered in Resident's Area -->
                <div class="card-custom bg-white p-4">
                    <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">
                        <div>
                            <h3 class="h6 fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                                <i class="fa-solid fa-bullhorn text-emerald-600"></i>
                                <span>Health Services Scheduled for <?= e($residentPurok) ?></span>
                            </h3>
                            <span class="text-muted text-[11px]">Upcoming clinic caravans and wellness missions in your sector</span>
                        </div>
                        <a href="<?= base_url('index.php#services-section') ?>" class="btn btn-sm btn-link text-emerald-700 text-xs p-0 text-decoration-none">
                            View All Programs &rarr;
                        </a>
                    </div>

                    <div class="row g-3">
                        <?php if (empty($upcomingServices)): ?>
                            <div class="col-12 text-center py-4 text-muted small">
                                No upcoming schedules specifically for this zone. Check the public portal for barangay-wide programs.
                            </div>
                        <?php else: ?>
                            <?php foreach ($upcomingServices as $srv): ?>
                                <div class="col-12 col-md-6">
                                    <div class="p-3 rounded border bg-light h-100 d-flex flex-column justify-content-between text-xs">
                                        <div>
                                            <div class="d-flex justify-content-between align-items-start gap-1 mb-1">
                                                <span class="badge bg-emerald-100 text-emerald-800 text-[10px]"><?= e($srv['category']) ?></span>
                                                <span class="text-muted font-monospace text-[10px]"><?= date('M d, Y', strtotime($srv['event_date'])) ?></span>
                                            </div>
                                            <h4 class="h6 fw-bold text-dark mb-1 leading-snug"><?= e($srv['title']) ?></h4>
                                            <p class="text-muted text-[11px] line-clamp-2 mb-2"><?= e($srv['description']) ?></p>
                                        </div>
                                        <div class="pt-2 border-top text-[11px]">
                                            <span class="fw-semibold text-dark"><i class="fa-solid fa-location-dot me-1 text-emerald-700"></i><?= e($srv['venue']) ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Modal: Request Home Visit / Health Assistance -->
    <div class="modal fade" id="residentRequestModal" tabindex="-1" aria-labelledby="residentRequestModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg rounded-2xl overflow-hidden">
                <div class="modal-header bg-teal-800 text-white p-4">
                    <div class="d-flex align-items-center gap-2">
                        <div class="w-8 h-8 rounded bg-white/20 d-flex align-items-center justify-content-center">
                            <i class="fa-solid fa-hand-holding-medical"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold fs-6 mb-0" id="residentRequestModalLabel">Request Health Assistance or Home Visit</h5>
                            <p class="text-white/80 small mb-0" style="font-size: 0.72rem;">Submit a direct health request to your assigned Barangay Health Worker</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <form method="POST" action="<?= base_url('services/request.php') ?>" class="p-4 text-xs">
                    <?= csrf_field() ?>
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark">Resident Name *</label>
                            <input type="text" name="resident_name" required value="<?= e($currentUser['name']) ?>" class="form-control">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark">Contact Phone Number *</label>
                            <input type="text" name="contact_number" required value="<?= e($currentUser['phone_number']) ?>" placeholder="09xxxxxxxxx" class="form-control">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark">Sector / Sitio *</label>
                            <input type="text" name="purok" readonly value="<?= e($residentPurok) ?>" class="form-control bg-light">
                            <span class="text-muted" style="font-size: 0.7rem;">Auto-assigned to BHW <?= e($assignedBhw['name'] ?? 'Health Desk') ?></span>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark">Preferred Date for Visit</label>
                            <input type="date" name="preferred_date" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" class="form-control">
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold text-dark">Request Type *</label>
                            <select name="request_type" required class="form-select">
                                <option value="BHW Home Visit" selected>BHW Routine Home Visit & Checkup</option>
                                <option value="Blood Pressure & Glucose Screening">Senior BP & Blood Sugar Screening</option>
                                <option value="Prenatal & Maternal Care">Maternal & Prenatal Checkup</option>
                                <option value="Infant Immunization Follow-Up">Infant Immunization Follow-Up</option>
                                <option value="Maintenance Medicine Turn-Over">Maintenance Medicine Turn-Over</option>
                                <option value="PWD Mobility Assistance">PWD Mobility & Healthcare Support</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold text-dark">Health Concern Details / Description *</label>
                            <textarea name="description" rows="3" required placeholder="Please describe what healthcare assistance or vital monitoring you need..." class="form-control"></textarea>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                        <button type="button" class="btn btn-light px-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-lgu px-4">
                            <i class="fa-solid fa-paper-plane me-1"></i> Submit Request
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal: My Profile & Identity Correction (Option A) -->
    <div class="modal fade" id="residentProfileModal" tabindex="-1" aria-labelledby="residentProfileModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg rounded-2xl overflow-hidden">
                <div class="modal-header bg-teal-800 text-white p-4">
                    <div class="d-flex align-items-center gap-2">
                        <div class="w-8 h-8 rounded bg-white/20 d-flex align-items-center justify-content-center">
                            <i class="fa-solid fa-user-shield"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold fs-6 mb-0" id="residentProfileModalLabel">My Resident Profile &amp; Account Details</h5>
                            <p class="text-white/80 small mb-0" style="font-size: 0.72rem;">Update contact details directly, or request a BHW/Admin correction for ID-verified fields</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="p-4 text-xs">
                    <!-- Profile Modal Tabs -->
                    <ul class="nav nav-pills nav-fill gap-2 mb-4 bg-light p-1.5 rounded-3 border" id="residentProfileTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active fw-bold text-xs py-2" id="tab-contact-btn" data-bs-toggle="pill" data-bs-target="#tab-contact-pane" type="button" role="tab">
                                <i class="fa-solid fa-address-book me-1.5"></i>Contact &amp; Account
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-bold text-xs py-2" id="tab-correction-btn" data-bs-toggle="pill" data-bs-target="#tab-correction-pane" type="button" role="tab">
                                <i class="fa-solid fa-id-card me-1.5"></i>Verified Identity &amp; Correction
                                <?php if ($hasPendingCorrection): ?>
                                    <span class="badge bg-warning text-dark ms-1">Pending</span>
                                <?php endif; ?>
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <!-- TAB 1: Self-Editable Contact & Account -->
                        <div class="tab-pane fade show active" id="tab-contact-pane" role="tabpanel">
                            <form method="POST" action="<?= base_url('portal_resident.php') ?>" class="space-y-3">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update_contact_profile">

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold text-dark">Email Address (Login)</label>
                                        <input type="email" value="<?= e($currentUser['email']) ?>" readonly class="form-control bg-light text-muted">
                                        <span class="text-muted" style="font-size: 0.68rem;">Contact Barangay Health Desk to change login email.</span>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold text-dark">Mobile Contact Number *</label>
                                        <input type="text" name="phone_number" required value="<?= e($currentUser['phone_number'] ?: ($residentProfile['contact_number'] ?? '')) ?>" placeholder="09xxxxxxxxx" class="form-control">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold text-dark">Civil Status</label>
                                        <?php $curCivil = $residentProfile['civil_status'] ?? 'Single'; ?>
                                        <select name="civil_status" class="form-select">
                                            <?php foreach (['Single', 'Married', 'Widowed', 'Separated', 'Live-in'] as $cs): ?>
                                                <option value="<?= $cs ?>" <?= $curCivil === $cs ? 'selected' : '' ?>><?= $cs ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold text-dark">Address / House Landmark</label>
                                        <input type="text" name="address_details" value="<?= e($residentProfile['address_details'] ?? '') ?>" placeholder="House #, Street, or Landmark" class="form-control">
                                    </div>
                                </div>

                                <div class="p-3 rounded-3 bg-light border mt-3">
                                    <div class="fw-bold text-dark mb-2"><i class="fa-solid fa-key me-1.5 text-emerald-700"></i>Change Password <span class="text-muted fw-normal">(Optional — leave blank to keep current password)</span></div>
                                    <div class="row g-2">
                                        <div class="col-md-4">
                                            <label class="form-label text-muted mb-1">Current Password</label>
                                            <input type="password" name="current_password" class="form-control form-control-sm" autocomplete="current-password">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label text-muted mb-1">New Password</label>
                                            <input type="password" name="new_password" class="form-control form-control-sm" minlength="6" autocomplete="new-password">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label text-muted mb-1">Confirm New Password</label>
                                            <input type="password" name="confirm_password" class="form-control form-control-sm" minlength="6" autocomplete="new-password">
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                                    <button type="button" class="btn btn-light px-3" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-lgu px-4">
                                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Changes
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- TAB 2: Verified Identity (Locked) + Request Correction -->
                        <div class="tab-pane fade" id="tab-correction-pane" role="tabpanel">
                            <div class="p-3 rounded-3 bg-emerald-50 border border-emerald-200 mb-3">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="fw-bold text-emerald-900"><i class="fa-solid fa-lock me-1.5 text-emerald-700"></i>ID-Verified Identity Record</span>
                                    <span class="badge bg-emerald-100 text-emerald-800 border border-emerald-300"><?= e($currentUser['id_type'] ?: 'Valid ID Verified') ?></span>
                                </div>
                                <div class="row g-2 text-xs">
                                    <div class="col-sm-6">
                                        <span class="text-muted d-block">Full Name:</span>
                                        <strong class="text-dark">
                                            <?php
                                            if ($residentProfile) {
                                                echo e(trim($residentProfile['first_name'] . ' ' . ($residentProfile['middle_name'] ? $residentProfile['middle_name'] . ' ' : '') . $residentProfile['last_name'] . ($residentProfile['suffix'] ? ' ' . $residentProfile['suffix'] : '')));
                                            } else {
                                                echo e($currentUser['name']);
                                            }
                                            ?>
                                        </strong>
                                    </div>
                                    <div class="col-sm-3">
                                        <span class="text-muted d-block">Date of Birth:</span>
                                        <strong class="text-dark"><?= !empty($residentProfile['date_of_birth']) ? date('M d, Y', strtotime($residentProfile['date_of_birth'])) : 'Not set' ?></strong>
                                    </div>
                                    <div class="col-sm-3">
                                        <span class="text-muted d-block">Sex:</span>
                                        <strong class="text-dark"><?= e($residentProfile['sex'] ?? 'Not set') ?></strong>
                                    </div>
                                    <div class="col-12">
                                        <span class="text-muted d-block">Registered Sitio / Zone:</span>
                                        <strong class="text-emerald-800"><?= e($residentPurok) ?></strong>
                                    </div>
                                </div>
                            </div>

                            <?php if ($hasPendingCorrection): ?>
                                <div class="alert alert-warning d-flex align-items-start gap-2 rounded-3 small mb-0">
                                    <i class="fa-solid fa-clock-rotate-left mt-0.5"></i>
                                    <div>
                                        <strong>Correction Request Pending Review:</strong> You already have an active request waiting for verification by your assigned BHW or Barangay Admin. Once reviewed, you will see the update right here on your portal.
                                    </div>
                                </div>
                            <?php else: ?>
                                <form method="POST" action="<?= base_url('portal_resident.php') ?>" class="space-y-3">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="submit_correction_request">

                                    <p class="text-muted mb-2">
                                        Spotted a typo from sign up? Fill in <strong>only the field(s)</strong> that need correction below. Your assigned BHW or Barangay Admin will verify your request against your uploaded ID and apply the update.
                                    </p>

                                    <div class="row g-2.5">
                                        <div class="col-sm-4">
                                            <label class="form-label fw-bold text-dark mb-1">Correct First Name</label>
                                            <input type="text" name="requested_first_name" placeholder="<?= e($residentProfile['first_name'] ?? 'Leave blank if correct') ?>" class="form-control form-control-sm">
                                        </div>
                                        <div class="col-sm-3">
                                            <label class="form-label fw-bold text-dark mb-1">Correct Middle Name</label>
                                            <input type="text" name="requested_middle_name" placeholder="<?= e($residentProfile['middle_name'] ?? 'Leave blank') ?>" class="form-control form-control-sm">
                                        </div>
                                        <div class="col-sm-3">
                                            <label class="form-label fw-bold text-dark mb-1">Correct Last Name</label>
                                            <input type="text" name="requested_last_name" placeholder="<?= e($residentProfile['last_name'] ?? 'Leave blank') ?>" class="form-control form-control-sm">
                                        </div>
                                        <div class="col-sm-2">
                                            <label class="form-label fw-bold text-dark mb-1">Suffix</label>
                                            <input type="text" name="requested_suffix" placeholder="<?= e($residentProfile['suffix'] ?: 'Jr./III') ?>" class="form-control form-control-sm">
                                        </div>
                                        <div class="col-sm-4">
                                            <label class="form-label fw-bold text-dark mb-1">Correct Date of Birth</label>
                                            <input type="date" name="requested_date_of_birth" class="form-control form-control-sm">
                                        </div>
                                        <div class="col-sm-3">
                                            <label class="form-label fw-bold text-dark mb-1">Correct Sex</label>
                                            <select name="requested_sex" class="form-select form-select-sm">
                                                <option value="">-- No change --</option>
                                                <option value="Male">Male</option>
                                                <option value="Female">Female</option>
                                            </select>
                                        </div>
                                        <div class="col-sm-5">
                                            <label class="form-label fw-bold text-dark mb-1">Correct Sitio / Zone</label>
                                            <select name="requested_purok" class="form-select form-select-sm">
                                                <option value="">-- No change --</option>
                                                <?php foreach ($zones as $z): ?>
                                                    <option value="<?= e($z) ?>"><?= e($z) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label fw-bold text-dark mb-1">Reason for Correction *</label>
                                            <textarea name="reason" rows="2" required placeholder="e.g. Typo in my last name during registration; should match my PhilSys ID." class="form-control form-control-sm"></textarea>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                                        <button type="button" class="btn btn-light px-3" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-warning text-dark fw-bold px-4">
                                            <i class="fa-solid fa-paper-plane me-1"></i> Submit Correction Request
                                        </button>
                                    </div>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-white border-top py-3 text-center text-xs text-muted mt-5">
        Barangay Pasil Health Station &bull; Municipality of New Lucena, Province of Iloilo
    </footer>

    <script>
    function openCorrectionTab() {
        const tabBtn = document.getElementById('tab-correction-btn');
        if (tabBtn && window.bootstrap) {
            bootstrap.Tab.getOrCreateInstance(tabBtn).show();
        }
    }

    function updatePortalGpsLocation() {
        const btn = document.getElementById('btnPortalQuickGps');
        const alertBox = document.getElementById('portalGpsAlert');
        if (!navigator.geolocation) {
            alert('Geolocation is not supported by your browser.');
            return;
        }
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Detecting GPS...';
        
        navigator.geolocation.getCurrentPosition(
            function(pos) {
                const lat = pos.coords.latitude;
                const lon = pos.coords.longitude;
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Saving Location...';

                const fd = new FormData();
                fd.append('latitude', lat);
                fd.append('longitude', lon);
                fd.append('csrf_token', '<?= csrf_token() ?>');

                fetch('<?= base_url('map/save_user_location.php') ?>', {
                    method: 'POST',
                    body: fd
                })
                .then(r => r.json())
                .then(data => {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fa-solid fa-check me-1"></i> Location Saved!';
                    if (data.success) {
                        alertBox.className = 'text-[11px] text-emerald-800 mt-1 d-block fw-semibold';
                        alertBox.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i> Geolocation updated successfully: ' + lat.toFixed(5) + ', ' + lon.toFixed(5);
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        alertBox.className = 'text-[11px] text-danger mt-1 d-block fw-semibold';
                        alertBox.innerHTML = '<i class="fa-solid fa-triangle-exclamation me-1"></i> ' + data.message;
                    }
                })
                .catch(err => {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fa-solid fa-crosshairs me-1"></i> Detect & Save My Live GPS';
                    alert('Network error while saving location.');
                });
            },
            function(err) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-crosshairs me-1"></i> Detect & Save My Live GPS';
                alert('GPS Error: ' + err.message);
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
        );
    }
    </script>
</body>
</html>
