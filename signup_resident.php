<?php
/**
 * Resident Account Registration & Portal Sign Up with Brevo Email OTP Verification
 * Dedicated for Barangay Pasil, New Lucena, Iloilo residents
 * Includes Real-Time Valid ID Camera Capture, Live Selfie Verification & Brevo Email OTP
 * BHWMS - Barangay Health Worker Management System
 */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/mailer.php';

// If already logged in
if (is_logged_in()) {
    if (has_role('resident')) {
        redirect('portal_resident.php');
    } else {
        redirect('admin/index.php');
    }
}

$pdo = get_db_connection();
$settings = get_barangay_settings();
$zones = get_zones();

$error = '';
$step = $_GET['step'] ?? 'register';

$formData = [
    'first_name' => '',
    'middle_name' => '',
    'last_name' => '',
    'suffix' => '',
    'date_of_birth' => '',
    'sex' => 'Female',
    'civil_status' => 'Single',
    'purok' => 'Zone 1 - Sitio Turil',
    'address_details' => '',
    'latitude' => '10.8875000',
    'longitude' => '122.6108000',
    'id_type' => 'PhilSys National ID',
    'phone_number' => '',
    'email' => '',
];

// Helper: Save base64 captured data URL or uploaded file
function save_resident_verification_image($dataUrl, $fileKey, $prefix = 'doc') {
    $targetDir = __DIR__ . '/uploads/verifications/';
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    // 1. Process base64 data URL from live camera capture
    if (!empty($dataUrl) && preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/i', $dataUrl, $matches)) {
        $rawImage = base64_decode($matches[2]);
        if ($rawImage !== false && strlen($rawImage) > 400) {
            $ext = strtolower($matches[1]) === 'png' ? 'png' : (strtolower($matches[1]) === 'webp' ? 'webp' : 'jpg');
            $fileName = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $fullPath = $targetDir . $fileName;
            if (file_put_contents($fullPath, $rawImage) !== false) {
                return 'uploads/verifications/' . $fileName;
            }
        }
    }

    // 2. Process uploaded file fallback
    if (isset($_FILES[$fileKey]) && $_FILES[$fileKey]['error'] === UPLOAD_ERR_OK) {
        $tmp = $_FILES[$fileKey]['tmp_name'];
        $origName = $_FILES[$fileKey]['name'];
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            $fileName = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $fullPath = $targetDir . $fileName;
            if (move_uploaded_file($tmp, $fullPath)) {
                return 'uploads/verifications/' . $fileName;
            }
        }
    }

    return null;
}

// -------------------------------------------------------------
// ACTION: Edit details from OTP page
// -------------------------------------------------------------
if ($step === 'edit') {
    if (!empty($_SESSION['pending_resident_signup'])) {
        $pending = $_SESSION['pending_resident_signup'];
        foreach ($formData as $k => $v) {
            if (isset($pending[$k])) {
                $formData[$k] = $pending[$k];
            }
        }
    }
    $step = 'register';
}

// -------------------------------------------------------------
// ACTION: Resend OTP Code
// -------------------------------------------------------------
if ($step === 'resend') {
    if (empty($_SESSION['pending_resident_signup'])) {
        redirect('signup_resident.php');
    }
    $pending = $_SESSION['pending_resident_signup'];
    $lastSent = $_SESSION['resident_signup_otp']['created_at'] ?? 0;
    if (time() - $lastSent < 20) {
        set_flash('warning', 'Please wait a moment before requesting another verification code.');
    } else {
        $otpRes = generate_and_send_signup_otp($pending['email'], $pending['full_name']);
        $_SESSION['otp_send_status'] = $otpRes;
        set_flash('info', 'A fresh 6-digit verification code has been dispatched to ' . htmlspecialchars($pending['email']) . '.');
    }
    redirect('signup_resident.php?step=otp');
}

// -------------------------------------------------------------
// STEP: OTP Verification Submission (POST)
// -------------------------------------------------------------
if ($step === 'otp') {
    if (empty($_SESSION['pending_resident_signup'])) {
        redirect('signup_resident.php');
    }
    $pending = $_SESSION['pending_resident_signup'];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verify_csrf()) {
            $error = 'Security session expired. Please refresh and try again.';
        } else {
            $enteredOtp = trim($_POST['otp_code'] ?? '');
            if (empty($enteredOtp)) {
                $enteredOtp = trim(
                    ($_POST['otp_1'] ?? '') .
                    ($_POST['otp_2'] ?? '') .
                    ($_POST['otp_3'] ?? '') .
                    ($_POST['otp_4'] ?? '') .
                    ($_POST['otp_5'] ?? '') .
                    ($_POST['otp_6'] ?? '')
                );
            }

            $verifyResult = verify_resident_signup_otp($pending['email'], $enteredOtp);
            if (!$verifyResult['valid']) {
                $error = $verifyResult['message'];
            } else {
                // OTP is valid! Commit to database inside atomic transaction
                $pdo->beginTransaction();
                try {
                    $fullName = $pending['full_name'];
                    $email = $pending['email'];

                    // 1. Insert into users table
                    $stmtUser = $pdo->prepare("
                        INSERT INTO users (
                            name, email, password, role, phone_number, purok, id_type, valid_id_photo, selfie_photo, verification_status, assigned_barangay, is_active, created_at, updated_at
                        ) VALUES (?, ?, ?, 'resident', ?, ?, ?, ?, ?, 'Verified', 'Pasil', 1, NOW(), NOW())
                    ");
                    $stmtUser->execute([
                        $fullName,
                        $email,
                        $pending['password_hash'],
                        $pending['phone_number'],
                        $pending['purok'],
                        $pending['id_type'],
                        $pending['id_photo_path'],
                        $pending['selfie_photo_path']
                    ]);
                    $userId = (int)$pdo->lastInsertId();

                    // 2. Create Household in households table
                    $nextHhSeq = (int)$pdo->query("SELECT IFNULL(MAX(id), 0) + 1 FROM households")->fetchColumn();
                    $hhNumber = 'HH-PAS-' . str_pad($nextHhSeq, 3, '0', STR_PAD_LEFT);
                    $checkHh = $pdo->prepare("SELECT id FROM households WHERE household_number = ?");
                    $checkHh->execute([$hhNumber]);
                    if ($checkHh->fetch()) {
                        $hhNumber .= '-' . $userId;
                    }

                    $stmtHh = $pdo->prepare("
                        INSERT INTO households (
                            household_number, head_name, purok, barangay, municipality, province,
                            address_details, water_source, sanitary_toilet, income_bracket,
                            latitude, longitude, created_by, created_at, updated_at
                        ) VALUES (
                            ?, ?, ?, 'Pasil', 'New Lucena', 'Iloilo',
                            ?, 'Level II - Communal Faucet', 'Water-sealed Sanitary Toilet', 'Low-Income / NTHP',
                            ?, ?, ?, NOW(), NOW()
                        )
                    ");
                    $stmtHh->execute([
                        $hhNumber,
                        $fullName,
                        $pending['purok'],
                        $pending['address_details'] ?: ($pending['purok'] . ', Barangay Pasil'),
                        $pending['latitude'],
                        $pending['longitude'],
                        $userId
                    ]);
                    $householdId = (int)$pdo->lastInsertId();

                    // 3. Register resident record
                    $nextResSeq = (int)$pdo->query("SELECT IFNULL(MAX(id), 0) + 1 FROM residents")->fetchColumn();
                    $resCode = 'RES-PAS-' . str_pad($nextResSeq, 4, '0', STR_PAD_LEFT);
                    $famCode = 'FAM-' . str_pad($householdId, 3, '0', STR_PAD_LEFT);

                    $stmtResident = $pdo->prepare("
                        INSERT INTO residents (
                            household_id, family_code, resident_code, first_name, middle_name, last_name, suffix,
                            date_of_birth, sex, civil_status, contact_number, philhealth_number,
                            id_type, valid_id_photo, selfie_photo, verification_status, status, linked_user_id,
                            is_head, is_pregnant, is_lactating, is_infant, is_senior, is_pwd,
                            has_hypertension, has_diabetes, has_malnutrition, immunization_status,
                            medical_notes, created_at, updated_at
                        ) VALUES (
                            ?, ?, ?, ?, ?, ?, ?,
                            ?, ?, ?, ?, NULL,
                            ?, ?, ?, 'Verified', 'active', ?,
                            1, 0, 0, 0, 0, 0,
                            0, 0, 0, NULL,
                            'Self-registered online with Brevo email OTP verification. Pending in-person clinical profiling by assigned BHW.',
                            NOW(), NOW()
                        )
                    ");
                    $stmtResident->execute([
                        $householdId,
                        $famCode,
                        $resCode,
                        $pending['first_name'],
                        $pending['middle_name'],
                        $pending['last_name'],
                        $pending['suffix'],
                        $pending['date_of_birth'],
                        $pending['sex'],
                        $pending['civil_status'],
                        $pending['phone_number'],
                        $pending['id_type'],
                        $pending['id_photo_path'],
                        $pending['selfie_photo_path'],
                        $userId
                    ]);

                    log_audit('RESIDENT_SIGNUP_OTP_VERIFIED', 'users', (string)$userId, "Resident online signup with OTP: {$fullName} ({$email}) in {$pending['purok']}. Resident #{$resCode} under Household {$hhNumber} created.");

                    $pdo->commit();

                    // Clean up OTP sessions
                    unset($_SESSION['pending_resident_signup']);
                    unset($_SESSION['resident_signup_otp']);
                    unset($_SESSION['otp_send_status']);

                    // Retrieve user & auto-login
                    $stmtFetch = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
                    $stmtFetch->execute([$userId]);
                    $newUser = $stmtFetch->fetch(PDO::FETCH_ASSOC);

                    login_user($newUser);
                    set_flash('success', 'Email verified and account registration complete! Welcome to your official Resident Health Portal, ' . htmlspecialchars($fullName) . '.');
                    redirect('portal_resident.php');

                } catch (Exception $e) {
                    $pdo->rollBack();
                    $error = 'Failed to complete registration due to database error: ' . $e->getMessage();
                }
            }
        }
    }
}

// -------------------------------------------------------------
// STEP: Primary Registration Form Submission (POST)
// -------------------------------------------------------------
if ($step === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Security session expired. Please refresh and try again.';
    } else {
        $firstName = trim($_POST['first_name'] ?? '');
        $middleName = trim($_POST['middle_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $suffix = trim($_POST['suffix'] ?? '');
        $dob = trim($_POST['date_of_birth'] ?? '');
        $sex = trim($_POST['sex'] ?? 'Female');
        $civilStatus = trim($_POST['civil_status'] ?? 'Single');
        $purok = trim($_POST['purok'] ?? '');
        $addressDetails = trim($_POST['address_details'] ?? '');
        $idType = trim($_POST['id_type'] ?? 'PhilSys National ID');
        $idPhotoData = trim($_POST['id_photo_data'] ?? '');
        $selfiePhotoData = trim($_POST['selfie_photo_data'] ?? '');
        $phone = trim($_POST['phone_number'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $latitude = !empty($_POST['latitude']) ? (float)$_POST['latitude'] : 10.8875000;
        $longitude = !empty($_POST['longitude']) ? (float)$_POST['longitude'] : 122.6108000;
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        $formData = [
            'first_name' => $firstName,
            'middle_name' => $middleName,
            'last_name' => $lastName,
            'suffix' => $suffix,
            'date_of_birth' => $dob,
            'sex' => $sex,
            'civil_status' => $civilStatus,
            'purok' => $purok,
            'address_details' => $addressDetails,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'id_type' => $idType,
            'phone_number' => $phone,
            'email' => $email,
        ];

        // Validation
        if (empty($firstName) || empty($lastName)) {
            $error = 'Please enter your complete First Name and Last Name.';
        } elseif (empty($dob)) {
            $error = 'Please provide your Date of Birth.';
        } elseif (empty($purok) || !in_array($purok, $zones)) {
            $error = 'Please select a valid designated Sitio/Zone in Barangay Pasil.';
        } elseif (empty($idType)) {
            $error = 'Please select your Government or Valid ID type.';
        } elseif (empty($idPhotoData) && empty($_FILES['id_photo_file']['tmp_name']) && empty($_SESSION['pending_resident_signup']['id_photo_path'])) {
            $error = 'Real-time Valid ID capture is required. Please capture a clear photo of your ID using your camera.';
        } elseif (empty($selfiePhotoData) && empty($_FILES['selfie_photo_file']['tmp_name']) && empty($_SESSION['pending_resident_signup']['selfie_photo_path'])) {
            $error = 'Real-time Selfie capture is required. Please capture your selfie to verify identity.';
        } elseif (empty($phone)) {
            $error = 'Please enter an active mobile contact number for BHW coordination.';
        } elseif (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please provide a valid email address.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters long.';
        } elseif ($password !== $confirmPassword) {
            $error = 'Password confirmation does not match.';
        } else {
            // Check if email already exists in users table
            $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
            $stmtCheck->execute([$email]);
            if ($stmtCheck->fetchColumn() > 0) {
                $error = 'The email address ' . htmlspecialchars($email) . ' is already registered. Please sign in or use another email.';
            } else {
                // Process and save ID and Selfie photos (or reuse if re-editing)
                $idPhotoPath = save_resident_verification_image($idPhotoData, 'id_photo_file', 'valid_id');
                if (!$idPhotoPath && !empty($_SESSION['pending_resident_signup']['id_photo_path'])) {
                    $idPhotoPath = $_SESSION['pending_resident_signup']['id_photo_path'];
                }

                $selfiePhotoPath = save_resident_verification_image($selfiePhotoData, 'selfie_photo_file', 'selfie');
                if (!$selfiePhotoPath && !empty($_SESSION['pending_resident_signup']['selfie_photo_path'])) {
                    $selfiePhotoPath = $_SESSION['pending_resident_signup']['selfie_photo_path'];
                }

                if (!$idPhotoPath) {
                    $error = 'Failed to process your Valid ID capture. Please ensure your camera snapshot is clear and try again.';
                } elseif (!$selfiePhotoPath) {
                    $error = 'Failed to process your Selfie capture. Please retake your selfie using your camera and try again.';
                } else {
                    $fullName = trim($firstName . ' ' . ($middleName ? $middleName . ' ' : '') . $lastName . ($suffix ? ' ' . $suffix : ''));
                    
                    // Store registration details in session awaiting OTP verification
                    $_SESSION['pending_resident_signup'] = [
                        'first_name' => $firstName,
                        'middle_name' => $middleName,
                        'last_name' => $lastName,
                        'suffix' => $suffix,
                        'full_name' => $fullName,
                        'date_of_birth' => $dob,
                        'sex' => $sex,
                        'civil_status' => $civilStatus,
                        'purok' => $purok,
                        'address_details' => $addressDetails,
                        'latitude' => $latitude,
                        'longitude' => $longitude,
                        'id_type' => $idType,
                        'id_photo_path' => $idPhotoPath,
                        'selfie_photo_path' => $selfiePhotoPath,
                        'phone_number' => $phone,
                        'email' => $email,
                        'password_hash' => password_hash($password, PASSWORD_BCRYPT)
                    ];

                    // Generate & dispatch 6-digit OTP via Brevo
                    $otpResult = generate_and_send_signup_otp($email, $fullName);
                    $_SESSION['otp_send_status'] = $otpResult;

                    redirect('signup_resident.php?step=otp');
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="h-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resident Registration & Verification - Barangay Pasil Health Station</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">

    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Custom Theme CSS -->
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('assets/css/app.css') ?>">

    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background: linear-gradient(135deg, #f0fdf4 0%, #e0f2fe 100%);
            min-height: 100vh;
        }
        .font-heading {
            font-family: 'Outfit', 'Inter', sans-serif;
        }
        .ph-topbar {
            background-color: #0f766e;
            color: #ffffff;
            font-size: 0.75rem;
            padding: 0.4rem 1rem;
        }
        .signup-card {
            border: 1px solid #cbd5e1;
            border-radius: 1.25rem;
            box-shadow: 0 15px 35px -5px rgba(15, 118, 110, 0.15);
            background: #ffffff;
            overflow: hidden;
            max-width: 760px;
            width: 100%;
        }
        .otp-card {
            max-width: 540px !important;
        }
        .brand-icon {
            width: 3.5rem;
            height: 3.5rem;
            background-color: #0d9488;
            color: #ffffff;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            box-shadow: 0 4px 10px rgba(13, 148, 136, 0.35);
        }
        .btn-resident {
            background-color: #0d9488;
            color: #ffffff;
            font-weight: 600;
        }
        .btn-resident:hover {
            background-color: #0f766e;
            color: #ffffff;
        }
        .form-section-title {
            font-size: 0.75rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #0f766e;
            border-bottom: 2px solid #ccfbf1;
            padding-bottom: 0.35rem;
            margin-bottom: 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* Camera Viewport Styling */
        .camera-viewport {
            position: relative;
            width: 100%;
            height: 240px;
            background: #0f172a;
            border-radius: 0.75rem;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #e2e8f0;
            transition: border-color 0.2s ease;
        }
        .camera-video {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .mirror-video {
            transform: scaleX(-1);
        }
        .camera-captured-preview {
            width: 100%;
            height: 100%;
            object-fit: cover;
            position: absolute;
            inset: 0;
            z-index: 5;
        }
        .camera-placeholder {
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(15, 23, 42, 0.95), rgba(15, 23, 42, 0.88));
            z-index: 10;
        }
        .id-guide-box {
            position: absolute;
            width: 82%;
            height: 70%;
            border: 2px dashed rgba(56, 189, 248, 0.85);
            border-radius: 10px;
            pointer-events: none;
            z-index: 4;
            display: flex;
            align-items: flex-end;
            justify-content: center;
            padding-bottom: 6px;
        }
        .selfie-guide-oval {
            position: absolute;
            width: 150px;
            height: 190px;
            border: 2px dashed rgba(52, 211, 153, 0.85);
            border-radius: 50%;
            pointer-events: none;
            z-index: 4;
            display: flex;
            align-items: flex-end;
            justify-content: center;
            padding-bottom: 10px;
        }
        .guide-text {
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.05em;
            color: #ffffff;
            background: rgba(15, 23, 42, 0.7);
            padding: 2px 8px;
            border-radius: 20px;
            text-transform: uppercase;
        }
        .corner-tl, .corner-tr, .corner-bl, .corner-br {
            position: absolute;
            width: 14px;
            height: 14px;
            border-color: #38bdf8;
            border-style: solid;
        }
        .corner-tl { top: -2px; left: -2px; border-width: 3px 0 0 3px; }
        .corner-tr { top: -2px; right: -2px; border-width: 3px 3px 0 0; }
        .corner-bl { bottom: -2px; left: -2px; border-width: 0 0 3px 3px; }
        .corner-br { bottom: -2px; right: -2px; border-width: 0 3px 3px 0; }
        .btn-teal {
            background-color: #0d9488;
            color: #ffffff;
            border: none;
        }
        .btn-teal:hover {
            background-color: #0f766e;
            color: #ffffff;
        }

        /* OTP Input Boxes */
        .otp-box {
            width: 52px;
            height: 60px;
            font-size: 26px;
            font-weight: 800;
            text-align: center;
            border: 2px solid #cbd5e1;
            border-radius: 12px;
            background-color: #f8fafc;
            color: #064e3b;
            transition: all 0.2s ease;
            font-family: 'Outfit', 'Inter', monospace;
        }
        .otp-box:focus {
            border-color: #0d9488;
            background-color: #ffffff;
            box-shadow: 0 0 0 4px rgba(13, 148, 136, 0.18);
            outline: none;
        }
        .step-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }
    </style>
</head>
<body class="d-flex flex-column h-100">

    <!-- Top PH Flag Accent Bar -->
    <div style="height: 4px; background: linear-gradient(90deg, #0038a8 0%, #ce1126 100%);"></div>

    <!-- Official PH Masthead Bar -->
    <header class="master-civic-masthead">
        <div class="container d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2 font-technical text-amber-300">
                <i class="fa-solid fa-sun crest-sun"></i>
                <span class="tracking-widest">REPUBLIC OF THE PHILIPPINES &bull; BARANGAY PASIL HEALTH STATION</span>
            </div>
            <a href="<?= base_url('login.php') ?>" class="text-slate-300 text-decoration-none hover:text-white font-technical text-xs d-flex align-items-center gap-1.5">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Back to Login</span>
            </a>
        </div>
    </header>

    <!-- Main Container -->
    <main class="container my-auto py-4">
        <div class="row justify-content-center">
            <div class="col-12 d-flex justify-content-center">

                <?php if ($step === 'otp'): ?>
                    <!-- ============================================================= -->
                    <!-- STEP 2: BREVO EMAIL OTP VERIFICATION SCREEN                   -->
                    <!-- ============================================================= -->
                    <?php 
                        $otpStatus = $_SESSION['otp_send_status'] ?? [];
                        $devHint = $otpStatus['dev_hint'] ?? null;
                    ?>
                    <div class="signup-card otp-card p-4 p-sm-5 text-center">
                        
                        <!-- Header Branding & Steps -->
                        <div class="mb-4">
                            <div class="d-flex justify-content-center gap-2 mb-3">
                                <span class="step-pill bg-light text-muted border">
                                    <i class="fa-solid fa-check text-success"></i> 1. Profile Details
                                </span>
                                <span class="step-pill bg-emerald-100 text-emerald-800 border border-emerald-300">
                                    <i class="fa-solid fa-envelope"></i> 2. Email OTP
                                </span>
                            </div>

                            <div class="brand-icon mb-3" style="background: linear-gradient(135deg, #0d9488 0%, #064e3b 100%);">
                                <i class="fa-solid fa-envelope-circle-check"></i>
                            </div>
                            <h1 class="h4 font-heading fw-bold text-slate-900 mb-1">Verify Your Email Address</h1>
                            <p class="text-xs text-muted mb-0">
                                We sent a 6-digit One-Time Password (OTP) via <strong>Brevo Email Service</strong> to:
                            </p>
                            <div class="mt-1">
                                <span class="badge bg-emerald-50 text-emerald-800 border border-emerald-200 px-3 py-1.5 text-xs fw-bold">
                                    <i class="fa-solid fa-at me-1"></i> <?= e($pending['email']) ?>
                                </span>
                            </div>
                        </div>

                        <!-- Flash Messages -->
                        <?php foreach (get_flashes() as $fl): ?>
                            <div class="alert alert-<?= $fl['type'] === 'error' ? 'danger' : ($fl['type'] === 'warning' ? 'warning' : 'success') ?> py-2 px-3 rounded-xl text-xs mb-3 text-start d-flex align-items-center gap-2">
                                <i class="fa-solid fa-circle-info flex-shrink-0"></i>
                                <div><?= e($fl['message']) ?></div>
                            </div>
                        <?php endforeach; ?>

                        <!-- Error Alert -->
                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger py-2.5 px-3 rounded-xl text-xs d-flex align-items-center gap-2 mb-3 text-start" role="alert">
                                <i class="fa-solid fa-triangle-exclamation flex-shrink-0 text-base"></i>
                                <div><?= e($error) ?></div>
                            </div>
                        <?php endif; ?>

                        <!-- Brevo Developer / Fallback Banner (if IP authorization pending in Brevo) -->
                        <?php if ($devHint): ?>
                            <div class="alert alert-warning py-2.5 px-3 rounded-xl text-xs text-start mb-3 border border-warning" role="alert">
                                <div class="fw-bold d-flex align-items-center gap-1.5 text-amber-900">
                                    <i class="fa-solid fa-shield-halved"></i>
                                    <span>Brevo Email Infrastructure Note:</span>
                                </div>
                                <div class="mt-1 text-slate-700" style="font-size: 11px; line-height: 1.4;">
                                    <?= e($devHint) ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- OTP Submission Form -->
                        <form method="POST" action="signup_resident.php?step=otp" id="otpVerificationForm" class="mt-4">
                            <?= csrf_field() ?>
                            <input type="hidden" name="otp_code" id="fullOtpCode" value="">

                            <!-- 6 Individual Digit Boxes -->
                            <label class="form-label text-xs fw-bold text-slate-700 mb-2">
                                Enter 6-Digit Verification Code:
                            </label>

                            <div class="d-flex justify-content-center gap-2 mb-3" id="otpBoxContainer">
                                <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="otp-box" id="otp_1" name="otp_1" autocomplete="one-time-code" autofocus>
                                <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="otp-box" id="otp_2" name="otp_2">
                                <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="otp-box" id="otp_3" name="otp_3">
                                <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="otp-box" id="otp_4" name="otp_4">
                                <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="otp-box" id="otp_5" name="otp_5">
                                <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="otp-box" id="otp_6" name="otp_6">
                            </div>

                            <!-- Countdown & Resend Option -->
                            <div class="d-flex justify-content-between align-items-center text-xs text-muted mb-4 px-2">
                                <span class="d-flex align-items-center gap-1">
                                    <i class="fa-regular fa-clock text-emerald-700"></i>
                                    Expires in: <strong id="otpTimerDisplay" class="text-slate-800">10:00</strong>
                                </span>
                                <span>
                                    Didn't get code? 
                                    <a href="signup_resident.php?step=resend" class="fw-bold text-teal-700 text-decoration-none hover-underline">
                                        Resend Code
                                    </a>
                                </span>
                            </div>

                            <!-- Submit Button -->
                            <button type="submit" id="btnVerifyOtp" class="btn btn-resident w-100 py-2.5 text-xs shadow-sm d-flex align-items-center justify-content-center gap-2">
                                <i class="fa-solid fa-circle-check"></i>
                                <span>Verify Code & Complete Registration</span>
                            </button>
                        </form>

                        <!-- Change Email / Back Link -->
                        <div class="mt-4 pt-3 border-top text-center text-xs">
                            <a href="signup_resident.php?step=edit" class="text-muted text-decoration-none hover-underline d-inline-flex align-items-center gap-1">
                                <i class="fa-solid fa-arrow-left"></i>
                                <span>Change email address or edit registration details</span>
                            </a>
                        </div>
                    </div>

                    <!-- OTP Script for Auto-Advancing & Pasting -->
                    <script>
                        const otpBoxes = [
                            document.getElementById('otp_1'),
                            document.getElementById('otp_2'),
                            document.getElementById('otp_3'),
                            document.getElementById('otp_4'),
                            document.getElementById('otp_5'),
                            document.getElementById('otp_6')
                        ];

                        otpBoxes.forEach((box, index) => {
                            box.addEventListener('input', (e) => {
                                const val = e.target.value.replace(/[^0-9]/g, '');
                                e.target.value = val ? val[0] : '';
                                if (e.target.value && index < 5) {
                                    otpBoxes[index + 1].focus();
                                }
                                updateFullOtp();
                            });

                            box.addEventListener('keydown', (e) => {
                                if (e.key === 'Backspace' && !box.value && index > 0) {
                                    otpBoxes[index - 1].focus();
                                }
                            });

                            box.addEventListener('paste', (e) => {
                                e.preventDefault();
                                const pasteData = (e.clipboardData || window.clipboardData).getData('text').replace(/[^0-9]/g, '');
                                if (pasteData.length > 0) {
                                    for (let i = 0; i < 6; i++) {
                                        otpBoxes[i].value = pasteData[i] || '';
                                    }
                                    if (pasteData.length >= 6) {
                                        otpBoxes[5].focus();
                                    } else {
                                        otpBoxes[pasteData.length].focus();
                                    }
                                    updateFullOtp();
                                }
                            });
                        });

                        function updateFullOtp() {
                            const full = otpBoxes.map(b => b.value).join('');
                            document.getElementById('fullOtpCode').value = full;
                        }

                        document.getElementById('otpVerificationForm').addEventListener('submit', function (e) {
                            updateFullOtp();
                            const code = document.getElementById('fullOtpCode').value;
                            if (code.length !== 6) {
                                e.preventDefault();
                                alert('Please enter all 6 digits of your verification code.');
                                return false;
                            }
                            const btn = document.getElementById('btnVerifyOtp');
                            btn.disabled = true;
                            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i> Verifying Code...';
                        });

                        // 10-Minute Countdown Timer
                        let remainingSeconds = 600;
                        const timerDisplay = document.getElementById('otpTimerDisplay');
                        const interval = setInterval(() => {
                            remainingSeconds--;
                            if (remainingSeconds <= 0) {
                                clearInterval(interval);
                                timerDisplay.textContent = 'Expired';
                                timerDisplay.className = 'text-danger fw-bold';
                            } else {
                                const m = Math.floor(remainingSeconds / 60).toString().padStart(2, '0');
                                const s = (remainingSeconds % 60).toString().padStart(2, '0');
                                timerDisplay.textContent = `${m}:${s}`;
                            }
                        }, 1000);
                    </script>

                <?php else: ?>
                    <!-- ============================================================= -->
                    <!-- STEP 1: RESIDENT SIGNUP & CAMERA CAPTURE FORM                 -->
                    <!-- ============================================================= -->
                    <div class="signup-card p-4 p-sm-5">
                        
                        <!-- Header Branding & Steps -->
                        <div class="text-center mb-4">
                            <div class="d-flex justify-content-center gap-2 mb-3">
                                <span class="step-pill bg-emerald-100 text-emerald-800 border border-emerald-300">
                                    <i class="fa-solid fa-pen-to-square"></i> 1. Profile Details & Camera
                                </span>
                                <span class="step-pill bg-light text-muted border">
                                    <i class="fa-solid fa-envelope"></i> 2. Email OTP
                                </span>
                            </div>

                            <div class="brand-icon mb-3">
                                <i class="fa-solid fa-user-plus"></i>
                            </div>
                            <h1 class="h4 font-heading fw-bold text-slate-900 mb-1">Resident Account Registration</h1>
                            <p class="text-xs text-muted mb-0">
                                Create your verified resident profile for Barangay Pasil, New Lucena, Iloilo with instant Brevo Email OTP verification.
                            </p>
                        </div>

                        <!-- Flash / Error Alert -->
                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger py-2.5 px-3 rounded-xl text-xs d-flex align-items-center gap-2 mb-4" role="alert">
                                <i class="fa-solid fa-triangle-exclamation flex-shrink-0 text-base"></i>
                                <div><?= e($error) ?></div>
                            </div>
                        <?php endif; ?>

                        <!-- Registration Form -->
                        <form method="POST" action="signup_resident.php?step=register" id="residentSignupForm" enctype="multipart/form-data" class="text-start">
                            <?= csrf_field() ?>

                            <!-- 1. Personal Identity Section -->
                            <div class="form-section-title">
                                <i class="fa-solid fa-id-card"></i>
                                <span>1. Personal Information</span>
                            </div>

                            <div class="row g-2.5 mb-3 text-xs">
                                <div class="col-12 col-md-5">
                                    <label for="first_name" class="form-label fw-bold text-dark">First Name <span class="text-danger">*</span></label>
                                    <input type="text" name="first_name" id="first_name" class="form-control form-control-sm" placeholder="e.g., Juan" value="<?= e($formData['first_name']) ?>" required>
                                </div>
                                <div class="col-12 col-md-3">
                                    <label for="middle_name" class="form-label fw-bold text-muted">Middle Name</label>
                                    <input type="text" name="middle_name" id="middle_name" class="form-control form-control-sm" placeholder="e.g., Cruz" value="<?= e($formData['middle_name']) ?>">
                                </div>
                                <div class="col-12 col-md-4">
                                    <label for="last_name" class="form-label fw-bold text-dark">Last Name <span class="text-danger">*</span></label>
                                    <input type="text" name="last_name" id="last_name" class="form-control form-control-sm" placeholder="e.g., Dela Cruz" value="<?= e($formData['last_name']) ?>" required>
                                </div>
                            </div>

                            <div class="row g-2.5 mb-3 text-xs">
                                <div class="col-6 col-md-3">
                                    <label for="suffix" class="form-label fw-bold text-muted">Suffix</label>
                                    <select name="suffix" id="suffix" class="form-select form-select-sm">
                                        <option value="" <?= empty($formData['suffix']) ? 'selected' : '' ?>>None</option>
                                        <option value="Jr." <?= $formData['suffix'] === 'Jr.' ? 'selected' : '' ?>>Jr.</option>
                                        <option value="Sr." <?= $formData['suffix'] === 'Sr.' ? 'selected' : '' ?>>Sr.</option>
                                        <option value="II" <?= $formData['suffix'] === 'II' ? 'selected' : '' ?>>II</option>
                                        <option value="III" <?= $formData['suffix'] === 'III' ? 'selected' : '' ?>>III</option>
                                        <option value="IV" <?= $formData['suffix'] === 'IV' ? 'selected' : '' ?>>IV</option>
                                    </select>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label for="date_of_birth" class="form-label fw-bold text-dark">Date of Birth <span class="text-danger">*</span></label>
                                    <input type="date" name="date_of_birth" id="date_of_birth" class="form-control form-control-sm" max="<?= date('Y-m-d') ?>" value="<?= e($formData['date_of_birth']) ?>" required>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label for="sex" class="form-label fw-bold text-dark">Biological Sex <span class="text-danger">*</span></label>
                                    <select name="sex" id="sex" class="form-select form-select-sm" required>
                                        <option value="Female" <?= $formData['sex'] === 'Female' ? 'selected' : '' ?>>Female</option>
                                        <option value="Male" <?= $formData['sex'] === 'Male' ? 'selected' : '' ?>>Male</option>
                                    </select>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label for="civil_status" class="form-label fw-bold text-dark">Civil Status</label>
                                    <select name="civil_status" id="civil_status" class="form-select form-select-sm">
                                        <option value="Single" <?= $formData['civil_status'] === 'Single' ? 'selected' : '' ?>>Single</option>
                                        <option value="Married" <?= $formData['civil_status'] === 'Married' ? 'selected' : '' ?>>Married</option>
                                        <option value="Widowed" <?= $formData['civil_status'] === 'Widowed' ? 'selected' : '' ?>>Widowed</option>
                                        <option value="Separated" <?= $formData['civil_status'] === 'Separated' ? 'selected' : '' ?>>Separated</option>
                                    </select>
                                </div>
                            </div>

                            <!-- 2. Barangay Residence & Sitio Section -->
                            <div class="form-section-title mt-4">
                                <i class="fa-solid fa-map-location-dot"></i>
                                <span>2. Barangay Pasil Residence & Sitio</span>
                            </div>

                            <div class="row g-2.5 mb-3 text-xs">
                                <div class="col-12 col-md-6">
                                    <label for="purok" class="form-label fw-bold text-dark">Designated Sitio / Zone <span class="text-danger">*</span></label>
                                    <select name="purok" id="purok" class="form-select form-select-sm" required>
                                        <?php foreach ($zones as $zone): ?>
                                            <option value="<?= e($zone) ?>" <?= $formData['purok'] === $zone ? 'selected' : '' ?>>
                                                <?= e($zone) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <span class="text-[10px] text-muted mt-1 d-block">
                                        Your assigned Barangay Health Worker will be automatically linked based on this Sitio.
                                    </span>
                                </div>

                                <div class="col-12 col-md-6">
                                    <label for="address_details" class="form-label fw-bold text-dark">House No. / Street Details</label>
                                    <input type="text" name="address_details" id="address_details" class="form-control form-control-sm" placeholder="e.g., Near Chapel, Purok 2" value="<?= e($formData['address_details']) ?>">
                                    <span class="text-[10px] text-muted mt-1 d-block">
                                        Provide landmark or house description to guide BHW home visit visits.
                                    </span>
                                </div>
                            </div>

                            <!-- Residence Coordinates -->
                            <div class="bg-light p-2.5 rounded-xl border border-slate-200 mb-3 text-xs">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold text-dark"><i class="fa-solid fa-location-crosshairs text-teal-700 me-1"></i> Household Geolocation Tag</span>
                                    <button type="button" class="btn btn-sm btn-outline-teal text-xs py-0.5 px-2 d-flex align-items-center gap-1" id="btnDetectGps" onclick="detectSignupGps()">
                                        <i class="fa-solid fa-crosshairs"></i>
                                        <span>Detect My GPS</span>
                                    </button>
                                </div>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text bg-white text-[11px] text-muted">Lat</span>
                                            <input type="text" name="latitude" id="signup_latitude" class="form-control form-control-sm font-monospace text-xs" value="<?= e($formData['latitude']) ?>" readonly>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text bg-white text-[11px] text-muted">Long</span>
                                            <input type="text" name="longitude" id="signup_longitude" class="form-control form-control-sm font-monospace text-xs" value="<?= e($formData['longitude']) ?>" readonly>
                                        </div>
                                    </div>
                                </div>
                                <small class="text-[10px] text-success d-none mt-1" id="gpsStatusMessage">
                                    <i class="fa-solid fa-circle-check"></i> Accurate GPS location captured for field worker navigation.
                                </small>
                            </div>

                            <!-- 3. Identity Verification Section (Valid ID & Selfie) -->
                            <div class="form-section-title mt-4">
                                <i class="fa-solid fa-camera"></i>
                                <span>3. Real-Time Identity Capture & Verification</span>
                            </div>

                            <p class="text-[11px] text-muted mb-3">
                                As required by Barangay Health Station protocols, residents must verify their identity using a live camera snapshot of an accepted government ID and a matching selfie photo.
                            </p>

                            <div class="mb-3 text-xs">
                                <label for="id_type" class="form-label fw-bold text-dark">Valid ID Type <span class="text-danger">*</span></label>
                                <select name="id_type" id="id_type" class="form-select form-select-sm" required>
                                    <option value="PhilSys National ID" <?= $formData['id_type'] === 'PhilSys National ID' ? 'selected' : '' ?>>PhilSys National ID (Digital or Card)</option>
                                    <option value="Barangay ID" <?= $formData['id_type'] === 'Barangay ID' ? 'selected' : '' ?>>Barangay Pasil Resident ID</option>
                                    <option value="Driver's License" <?= $formData['id_type'] === 'Driver\'s License' ? 'selected' : '' ?>>Driver's License (LTO)</option>
                                    <option value="Voter's ID / Certificate" <?= $formData['id_type'] === 'Voter\'s ID / Certificate' ? 'selected' : '' ?>>COMELEC Voter's ID / Certificate</option>
                                    <option value="Senior Citizen ID" <?= $formData['id_type'] === 'Senior Citizen ID' ? 'selected' : '' ?>>Senior Citizen ID (OSCA)</option>
                                    <option value="PWD ID" <?= $formData['id_type'] === 'PWD ID' ? 'selected' : '' ?>>Persons with Disability (PWD) ID</option>
                                    <option value="4Ps / DSWD ID" <?= $formData['id_type'] === '4Ps / DSWD ID' ? 'selected' : '' ?>>4Ps Pantawid Pamilya Member ID</option>
                                    <option value="PhilHealth ID" <?= $formData['id_type'] === 'PhilHealth ID' ? 'selected' : '' ?>>PhilHealth Member ID</option>
                                    <option value="Passport" <?= $formData['id_type'] === 'Passport' ? 'selected' : '' ?>>Philippine Passport</option>
                                    <option value="Student ID" <?= $formData['id_type'] === 'Student ID' ? 'selected' : '' ?>>School / Student ID (For Minors/Dependents)</option>
                                </select>
                            </div>

                            <div class="row g-3 mb-4">
                                <!-- A. Real-Time Valid ID Capture -->
                                <div class="col-12 col-md-6">
                                    <div class="p-3 bg-light rounded-xl border border-slate-200 h-100 d-flex flex-column">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="text-xs fw-bold text-dark">
                                                <i class="fa-solid fa-address-card text-teal-700 me-1"></i> A. Valid ID Photo <span class="text-danger">*</span>
                                            </span>
                                            <span class="badge bg-secondary text-white text-[10px]" id="badgeIdStatus">
                                                <i class="fa-solid fa-circle-exclamation me-1"></i> Not Captured
                                            </span>
                                        </div>

                                        <div class="camera-viewport mb-2" id="idViewportContainer">
                                            <video id="idVideo" class="camera-video d-none" autoplay playsinline muted></video>
                                            <canvas id="idCanvas" class="d-none"></canvas>
                                            <img id="idCapturedImg" class="camera-captured-preview d-none" alt="Captured ID Photo">
                                            
                                            <div class="id-guide-box d-none" id="idGuideBox">
                                                <div class="corner-tl"></div><div class="corner-tr"></div>
                                                <div class="corner-bl"></div><div class="corner-br"></div>
                                                <span class="guide-text">Align ID within Frame</span>
                                            </div>

                                            <div class="camera-placeholder d-flex flex-column align-items-center justify-content-center p-3 text-center" id="idCameraOverlay">
                                                <i class="fa-solid fa-id-card text-slate-400 fs-1 mb-2"></i>
                                                <p class="text-white text-xs fw-semibold mb-1">Real-Time ID Camera</p>
                                                <p class="text-slate-400 text-[10px] mb-3">Align your ID flat in front of the lens.</p>
                                                <button type="button" class="btn btn-sm btn-teal text-xs py-1 px-3" onclick="startIdCamera()">
                                                    <i class="fa-solid fa-video me-1"></i> Open Camera
                                                </button>
                                            </div>
                                        </div>

                                        <input type="hidden" name="id_photo_data" id="idPhotoData" value="">

                                        <div class="d-flex gap-1.5 mt-auto">
                                            <button type="button" class="btn btn-sm btn-danger text-xs py-1 px-2.5 flex-grow-1 d-none" id="btnSnapId" onclick="snapIdPhoto()">
                                                <i class="fa-solid fa-camera me-1"></i> Capture ID
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-secondary text-xs py-1 px-2.5 d-none" id="btnFlipId" onclick="flipIdCamera()" title="Switch Camera">
                                                <i class="fa-solid fa-camera-rotate"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger text-xs py-1 px-2.5 flex-grow-1 d-none" id="btnRetakeId" onclick="retakeIdPhoto()">
                                                <i class="fa-solid fa-rotate-left me-1"></i> Retake
                                            </button>
                                        </div>

                                        <div class="mt-2 text-center">
                                            <small class="text-[10px] text-muted">
                                                Camera unavailable? <a href="javascript:void(0)" onclick="toggleIdUploadFallback()" class="text-teal-700 fw-semibold text-decoration-none">Upload ID file instead</a>
                                            </small>
                                            <div id="idUploadFallbackContainer" class="d-none mt-1">
                                                <input type="file" name="id_photo_file" id="idPhotoFile" class="form-control form-control-sm text-xs" accept="image/*" onchange="handleIdFileSelect(this)">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- B. Real-Time Live Selfie Verification -->
                                <div class="col-12 col-md-6">
                                    <div class="p-3 bg-light rounded-xl border border-slate-200 h-100 d-flex flex-column">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="text-xs fw-bold text-dark">
                                                <i class="fa-solid fa-user-check text-teal-700 me-1"></i> B. Live Selfie Photo <span class="text-danger">*</span>
                                            </span>
                                            <span class="badge bg-secondary text-white text-[10px]" id="badgeSelfieStatus">
                                                <i class="fa-solid fa-circle-exclamation me-1"></i> Not Captured
                                            </span>
                                        </div>

                                        <div class="camera-viewport mb-2" id="selfieViewportContainer">
                                            <video id="selfieVideo" class="camera-video mirror-video d-none" autoplay playsinline muted></video>
                                            <canvas id="selfieCanvas" class="d-none"></canvas>
                                            <img id="selfieCapturedImg" class="camera-captured-preview d-none" alt="Captured Selfie Photo">
                                            
                                            <div class="selfie-guide-oval d-none" id="selfieGuideOval">
                                                <span class="guide-text">Position Face Here</span>
                                            </div>

                                            <div class="camera-placeholder d-flex flex-column align-items-center justify-content-center p-3 text-center" id="selfieCameraOverlay">
                                                <i class="fa-solid fa-user-astronaut text-slate-400 fs-1 mb-2"></i>
                                                <p class="text-white text-xs fw-semibold mb-1">Live Selfie Verification</p>
                                                <p class="text-slate-400 text-[10px] mb-3">Ensure your face is well-lit and clearly visible.</p>
                                                <button type="button" class="btn btn-sm btn-teal text-xs py-1 px-3" onclick="startSelfieCamera()">
                                                    <i class="fa-solid fa-video me-1"></i> Open Front Camera
                                                </button>
                                            </div>
                                        </div>

                                        <input type="hidden" name="selfie_photo_data" id="selfiePhotoData" value="">

                                        <div class="d-flex gap-1.5 mt-auto">
                                            <button type="button" class="btn btn-sm btn-success text-xs py-1 px-2.5 flex-grow-1 d-none" id="btnSnapSelfie" onclick="snapSelfiePhoto()">
                                                <i class="fa-solid fa-camera me-1"></i> Capture Selfie
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger text-xs py-1 px-2.5 flex-grow-1 d-none" id="btnRetakeSelfie" onclick="retakeSelfiePhoto()">
                                                <i class="fa-solid fa-rotate-left me-1"></i> Retake
                                            </button>
                                        </div>

                                        <div class="mt-2 text-center">
                                            <small class="text-[10px] text-muted">
                                                Camera unavailable? <a href="javascript:void(0)" onclick="toggleSelfieUploadFallback()" class="text-teal-700 fw-semibold text-decoration-none">Upload selfie file instead</a>
                                            </small>
                                            <div id="selfieUploadFallbackContainer" class="d-none mt-1">
                                                <input type="file" name="selfie_photo_file" id="selfiePhotoFile" class="form-control form-control-sm text-xs" accept="image/*" onchange="handleSelfieFileSelect(this)">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 4. Account Access & Credentials Section -->
                            <div class="form-section-title mt-4">
                                <i class="fa-solid fa-lock"></i>
                                <span>4. Contact Information & Portal Credentials</span>
                            </div>

                            <div class="row g-2.5 mb-3 text-xs">
                                <div class="col-12 col-md-6">
                                    <label for="phone_number" class="form-label fw-bold text-dark">Mobile Contact Number <span class="text-danger">*</span></label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-light text-muted"><i class="fa-solid fa-phone"></i></span>
                                        <input type="tel" name="phone_number" id="phone_number" class="form-control form-control-sm" placeholder="e.g., 0917 123 4567" value="<?= e($formData['phone_number']) ?>" required>
                                    </div>
                                </div>

                                <div class="col-12 col-md-6">
                                    <label for="email" class="form-label fw-bold text-dark">Email Address (Brevo OTP Destination) <span class="text-danger">*</span></label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-light text-muted"><i class="fa-solid fa-envelope"></i></span>
                                        <input type="email" name="email" id="email" class="form-control form-control-sm" placeholder="e.g., juan.delacruz@gmail.com" value="<?= e($formData['email']) ?>" required>
                                    </div>
                                    <span class="text-[10px] text-teal-800 mt-1 d-block fw-semibold">
                                        <i class="fa-solid fa-shield-check me-1"></i> A 6-digit OTP will be sent to this email to verify registration.
                                    </span>
                                </div>
                            </div>

                            <div class="row g-2.5 mb-4 text-xs">
                                <div class="col-12 col-md-6">
                                    <label for="password" class="form-label fw-bold text-dark">Create Password <span class="text-danger">*</span></label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-light text-muted"><i class="fa-solid fa-key"></i></span>
                                        <input type="password" name="password" id="password" class="form-control form-control-sm" placeholder="Minimum 6 characters" minlength="6" required>
                                    </div>
                                </div>

                                <div class="col-12 col-md-6">
                                    <label for="confirm_password" class="form-label fw-bold text-dark">Confirm Password <span class="text-danger">*</span></label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-light text-muted"><i class="fa-solid fa-shield-check"></i></span>
                                        <input type="password" name="confirm_password" id="confirm_password" class="form-control form-control-sm" placeholder="Re-enter your password" minlength="6" required>
                                    </div>
                                </div>
                            </div>

                            <!-- Data Privacy Act Consent Notice -->
                            <div class="bg-light p-3 rounded-xl border border-slate-200 text-[11px] text-muted mb-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="privacy_consent" required checked>
                                    <label class="form-check-label text-slate-700" for="privacy_consent">
                                        I certify that I am a resident of Barangay Pasil, New Lucena, Iloilo. I confirm that the Valid ID and Selfie presented belong to me. I agree to receive a verification OTP via email and share my health and contact information with the Barangay Health Station in accordance with the Data Privacy Act of 2012 (RA 10173).
                                    </label>
                                </div>
                            </div>

                            <!-- Submit Button -->
                            <button type="submit" id="btnResidentSignupSubmit" class="btn btn-resident w-100 py-2.5 text-xs shadow-sm d-flex align-items-center justify-content-center gap-2">
                                <i class="fa-solid fa-envelope-circle-check"></i>
                                <span>Proceed to Email OTP Verification &rarr;</span>
                            </button>
                        </form>

                        <!-- Link to Sign In -->
                        <div class="mt-4 pt-3 border-top text-center text-xs text-muted">
                            Already registered as a resident?
                            <a href="<?= base_url('login.php') ?>" class="text-teal-700 fw-bold text-decoration-none ms-1">
                                Sign In to Resident Portal &rarr;
                            </a>
                        </div>
                    </div>

                    <!-- Real-Time Camera Capture Scripts -->
                    <script>
                        let idStream = null;
                        let selfieStream = null;
                        let idFacingMode = 'environment';

                        // -------------------------------------------------------------
                        // A. Valid ID Camera Functions
                        // -------------------------------------------------------------
                        async function startIdCamera() {
                            stopIdCamera();
                            const video = document.getElementById('idVideo');
                            const overlay = document.getElementById('idCameraOverlay');
                            const btnSnap = document.getElementById('btnSnapId');
                            const btnFlip = document.getElementById('btnFlipId');
                            const guide = document.getElementById('idGuideBox');

                            try {
                                idStream = await navigator.mediaDevices.getUserMedia({
                                    video: { facingMode: idFacingMode, width: { ideal: 1280 }, height: { ideal: 720 } }
                                });
                                video.srcObject = idStream;
                                video.classList.remove('d-none');
                                overlay.classList.add('d-none');
                                guide.classList.remove('d-none');
                                btnSnap.classList.remove('d-none');
                                btnFlip.classList.remove('d-none');
                            } catch (err) {
                                alert('Camera access denied or unavailable: ' + err.message + '. You may upload an ID image file instead.');
                                toggleIdUploadFallback(true);
                            }
                        }

                        function stopIdCamera() {
                            if (idStream) {
                                idStream.getTracks().forEach(track => track.stop());
                                idStream = null;
                            }
                        }

                        function flipIdCamera() {
                            idFacingMode = idFacingMode === 'environment' ? 'user' : 'environment';
                            startIdCamera();
                        }

                        function snapIdPhoto() {
                            const video = document.getElementById('idVideo');
                            const canvas = document.getElementById('idCanvas');
                            const photoInput = document.getElementById('idPhotoData');
                            const capturedImg = document.getElementById('idCapturedImg');
                            const btnSnap = document.getElementById('btnSnapId');
                            const btnFlip = document.getElementById('btnFlipId');
                            const btnRetake = document.getElementById('btnRetakeId');
                            const guide = document.getElementById('idGuideBox');
                            const badge = document.getElementById('badgeIdStatus');

                            canvas.width = video.videoWidth || 640;
                            canvas.height = video.videoHeight || 480;
                            const ctx = canvas.getContext('2d');
                            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

                            const dataUrl = canvas.toDataURL('image/jpeg', 0.92);
                            photoInput.value = dataUrl;
                            capturedImg.src = dataUrl;
                            capturedImg.classList.remove('d-none');

                            guide.classList.add('d-none');
                            btnSnap.classList.add('d-none');
                            btnFlip.classList.add('d-none');
                            btnRetake.classList.remove('d-none');

                            badge.className = 'badge bg-success text-white text-[10px]';
                            badge.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i> ID Captured';

                            stopIdCamera();
                        }

                        function retakeIdPhoto() {
                            document.getElementById('idPhotoData').value = '';
                            document.getElementById('idCapturedImg').classList.add('d-none');
                            document.getElementById('btnRetakeId').classList.add('d-none');
                            document.getElementById('btnSnapId').classList.remove('d-none');
                            document.getElementById('btnFlipId').classList.remove('d-none');

                            const badge = document.getElementById('badgeIdStatus');
                            badge.className = 'badge bg-secondary text-white text-[10px]';
                            badge.innerHTML = '<i class="fa-solid fa-circle-exclamation me-1"></i> Not Captured';

                            startIdCamera();
                        }

                        function toggleIdUploadFallback(forceOpen = false) {
                            const container = document.getElementById('idUploadFallbackContainer');
                            if (forceOpen) {
                                container.classList.remove('d-none');
                            } else {
                                container.classList.toggle('d-none');
                            }
                        }

                        function handleIdFileSelect(input) {
                            if (input.files && input.files[0]) {
                                const reader = new FileReader();
                                reader.onload = function (e) {
                                    const dataUrl = e.target.result;
                                    document.getElementById('idPhotoData').value = dataUrl;
                                    const capturedImg = document.getElementById('idCapturedImg');
                                    capturedImg.src = dataUrl;
                                    capturedImg.classList.remove('d-none');

                                    document.getElementById('idCameraOverlay').classList.add('d-none');
                                    document.getElementById('idGuideBox').classList.add('d-none');
                                    document.getElementById('btnSnapId').classList.add('d-none');
                                    document.getElementById('btnFlipId').classList.add('d-none');
                                    document.getElementById('btnRetakeId').classList.remove('d-none');

                                    const badge = document.getElementById('badgeIdStatus');
                                    badge.className = 'badge bg-success text-white text-[10px]';
                                    badge.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i> ID File Loaded';
                                };
                                reader.readAsDataURL(input.files[0]);
                            }
                        }

                        // -------------------------------------------------------------
                        // B. Live Selfie Camera Functions
                        // -------------------------------------------------------------
                        async function startSelfieCamera() {
                            stopSelfieCamera();
                            const video = document.getElementById('selfieVideo');
                            const overlay = document.getElementById('selfieCameraOverlay');
                            const btnSnap = document.getElementById('btnSnapSelfie');
                            const guide = document.getElementById('selfieGuideOval');

                            try {
                                selfieStream = await navigator.mediaDevices.getUserMedia({
                                    video: { facingMode: 'user', width: { ideal: 720 }, height: { ideal: 720 } }
                                });
                                video.srcObject = selfieStream;
                                video.classList.remove('d-none');
                                overlay.classList.add('d-none');
                                guide.classList.remove('d-none');
                                btnSnap.classList.remove('d-none');
                            } catch (err) {
                                alert('Front camera access denied or unavailable: ' + err.message + '. You may upload a selfie image file instead.');
                                toggleSelfieUploadFallback(true);
                            }
                        }

                        function stopSelfieCamera() {
                            if (selfieStream) {
                                selfieStream.getTracks().forEach(track => track.stop());
                                selfieStream = null;
                            }
                        }

                        function snapSelfiePhoto() {
                            const video = document.getElementById('selfieVideo');
                            const canvas = document.getElementById('selfieCanvas');
                            const photoInput = document.getElementById('selfiePhotoData');
                            const capturedImg = document.getElementById('selfieCapturedImg');
                            const btnSnap = document.getElementById('btnSnapSelfie');
                            const btnRetake = document.getElementById('btnRetakeSelfie');
                            const guide = document.getElementById('selfieGuideOval');
                            const badge = document.getElementById('badgeSelfieStatus');

                            const width = video.videoWidth || 480;
                            const height = video.videoHeight || 480;
                            canvas.width = width;
                            canvas.height = height;
                            const ctx = canvas.getContext('2d');

                            // Mirror flip canvas to match user preview
                            ctx.translate(width, 0);
                            ctx.scale(-1, 1);
                            ctx.drawImage(video, 0, 0, width, height);

                            const dataUrl = canvas.toDataURL('image/jpeg', 0.92);
                            photoInput.value = dataUrl;
                            capturedImg.src = dataUrl;
                            capturedImg.classList.remove('d-none');

                            guide.classList.add('d-none');
                            btnSnap.classList.add('d-none');
                            btnRetake.classList.remove('d-none');

                            badge.className = 'badge bg-success text-white text-[10px]';
                            badge.innerHTML = '<i class="fa-solid fa-face-smile me-1"></i> Selfie Captured';

                            stopSelfieCamera();
                        }

                        function retakeSelfiePhoto() {
                            document.getElementById('selfiePhotoData').value = '';
                            document.getElementById('selfieCapturedImg').classList.add('d-none');
                            document.getElementById('btnRetakeSelfie').classList.add('d-none');
                            document.getElementById('btnSnapSelfie').classList.remove('d-none');

                            const badge = document.getElementById('badgeSelfieStatus');
                            badge.className = 'badge bg-secondary text-white text-[10px]';
                            badge.innerHTML = '<i class="fa-solid fa-circle-exclamation me-1"></i> Not Captured';

                            startSelfieCamera();
                        }

                        function toggleSelfieUploadFallback(forceOpen = false) {
                            const container = document.getElementById('selfieUploadFallbackContainer');
                            if (forceOpen) {
                                container.classList.remove('d-none');
                            } else {
                                container.classList.toggle('d-none');
                            }
                        }

                        function handleSelfieFileSelect(input) {
                            if (input.files && input.files[0]) {
                                const reader = new FileReader();
                                reader.onload = function (e) {
                                    const dataUrl = e.target.result;
                                    document.getElementById('selfiePhotoData').value = dataUrl;
                                    const capturedImg = document.getElementById('selfieCapturedImg');
                                    capturedImg.src = dataUrl;
                                    capturedImg.classList.remove('d-none');

                                    document.getElementById('selfieCameraOverlay').classList.add('d-none');
                                    document.getElementById('selfieGuideOval').classList.add('d-none');
                                    document.getElementById('btnSnapSelfie').classList.add('d-none');
                                    document.getElementById('btnRetakeSelfie').classList.remove('d-none');

                                    const badge = document.getElementById('badgeSelfieStatus');
                                    badge.className = 'badge bg-success text-white text-[10px]';
                                    badge.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i> Selfie File Loaded';
                                };
                                reader.readAsDataURL(input.files[0]);
                            }
                        }

                        // Form Submission & Validation Enforcement
                        document.getElementById('residentSignupForm').addEventListener('submit', function (e) {
                            const idData = document.getElementById('idPhotoData').value.trim();
                            const idFile = document.getElementById('idPhotoFile')?.files?.length || 0;
                            const selfieData = document.getElementById('selfiePhotoData').value.trim();
                            const selfieFile = document.getElementById('selfiePhotoFile')?.files?.length || 0;

                            if (!idData && !idFile) {
                                e.preventDefault();
                                alert('Real-time Valid ID capture is required. Please capture or upload your Valid ID photo to proceed.');
                                const container = document.getElementById('idViewportContainer');
                                container.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                container.style.borderColor = '#ef4444';
                                return false;
                            }

                            if (!selfieData && !selfieFile) {
                                e.preventDefault();
                                alert('Real-time Selfie capture is required. Please capture or upload your selfie for identity verification.');
                                const container = document.getElementById('selfieViewportContainer');
                                container.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                container.style.borderColor = '#ef4444';
                                return false;
                            }

                            const submitBtn = document.getElementById('btnResidentSignupSubmit');
                            if (submitBtn) {
                                submitBtn.disabled = true;
                                submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i> Generating & Sending Brevo OTP...';
                            }
                        });

                        // GPS detection for residence
                        function detectSignupGps() {
                            const btn = document.getElementById('btnDetectGps');
                            const msg = document.getElementById('gpsStatusMessage');
                            if (!navigator.geolocation) {
                                alert('Geolocation is not supported by your browser.');
                                return;
                            }
                            btn.disabled = true;
                            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Detecting GPS...';
                            navigator.geolocation.getCurrentPosition(
                                function (pos) {
                                    document.getElementById('signup_latitude').value = pos.coords.latitude.toFixed(7);
                                    document.getElementById('signup_longitude').value = pos.coords.longitude.toFixed(7);
                                    btn.disabled = false;
                                    btn.innerHTML = '<i class="fa-solid fa-check me-1"></i> GPS Detected';
                                    btn.className = 'btn btn-sm btn-teal text-xs py-1 px-2.5 d-flex align-items-center gap-1 shadow-2xs';
                                    msg.classList.remove('d-none');
                                },
                                function (err) {
                                    btn.disabled = false;
                                    btn.innerHTML = '<i class="fa-solid fa-crosshairs me-1"></i> Detect My GPS';
                                    alert('Unable to retrieve GPS coordinates: ' + err.message + '. Default Barangay Pasil coordinates will be used.');
                                },
                                { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
                            );
                        }

                        // Clean shutdown on unload
                        window.addEventListener('beforeunload', () => {
                            stopIdCamera();
                            stopSelfieCamera();
                        });
                    </script>
                <?php endif; ?>

            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="text-center py-3 text-xs text-slate-500">
        Barangay Pasil Health Center &bull; Municipality of New Lucena, Province of Iloilo
    </footer>
</body>
</html>
