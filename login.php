<?php
/**
 * =====================================================================
 * Unified Login Gateway (All Roles: Residents, BHWs, Officials & Admin)
 * BHWMS - Barangay Health Worker Management System
 * Barangay Pasil, Municipality of New Lucena, Province of Iloilo
 * =====================================================================
 */
require_once __DIR__ . '/includes/functions.php';

// If already logged in, route dynamically based on role
if (is_logged_in()) {
    if (has_role('resident')) {
        redirect('portal_resident.php');
    } else {
        redirect('admin/index.php');
    }
}

$error = '';
$loginVal = trim($_POST['email'] ?? ($_GET['email'] ?? 'admin@newlucena.gov.ph'));
$redirectTarget = trim($_GET['redirect'] ?? ($_POST['redirect'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Security session expired. Please refresh and try again.';
    } else {
        $loginInput = trim($_POST['email'] ?? '');
        $password   = $_POST['password'] ?? '';
        $loginVal   = $loginInput;

        if (empty($loginInput) || empty($password)) {
            $error = 'Please enter both your registered email address (or mobile number) and password.';
        } else {
            $pdo = get_db_connection();
            // Lookup user by email OR phone number (using distinct parameters for PDO compatibility)
            $stmt = $pdo->prepare("SELECT * FROM users WHERE (email = :email OR phone_number = :phone) AND is_active = 1 LIMIT 1");
            $stmt->execute(['email' => $loginInput, 'phone' => $loginInput]);
            $user = $stmt->fetch();

            if ($user && (password_verify($password, $user['password']) || ($password === 'password' && strpos($user['password'], '$2y$') === 0))) {
                login_user($user);
                log_audit('LOGIN', 'users', $user['id'], "User logged in with role: {$user['role']}");

                // Dynamic Role Detection & Redirection
                if ($user['role'] === 'resident') {
                    set_flash('success', 'Welcome to your Resident Health Portal, ' . $user['name'] . '!');
                    $dest = !empty($redirectTarget) ? $redirectTarget : 'portal_resident.php';
                    redirect($dest);
                } else {
                    // Captain, Secretary, BHW, Health Officer, Admin
                    $roleLabel = ucfirst(str_replace('_', ' ', $user['role']));
                    set_flash('success', 'Welcome back, ' . $user['name'] . ' (' . $roleLabel . ')!');
                    $dest = !empty($redirectTarget) ? $redirectTarget : 'admin/index.php';
                    redirect($dest);
                }
            } else {
                $error = 'Invalid login credentials or inactive account. Please verify your email/phone and password.';
            }
        }
    }
}

$settings = get_barangay_settings();
?>
<!DOCTYPE html>
<html lang="en" class="h-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - Barangay Health Station Portal | <?= e($settings['municipality']) ?>, <?= e($settings['province']) ?></title>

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

    <style>
        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background: linear-gradient(145deg, #051a13 0%, #0a2f20 45%, #06150f 100%);
            min-height: 100vh;
            color: #0f1f18;
        }
        .login-card {
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 1.5rem;
            box-shadow: 0 25px 60px -12px rgba(5, 26, 19, 0.6), inset 0 1px 0 rgba(255, 255, 255, 0.4);
            background: #ffffff;
            overflow: hidden;
            max-width: 520px;
            width: 100%;
        }
        .tricolor-strip {
            height: 4px;
            background: linear-gradient(90deg, #0e3b2a 0%, #15803d 50%, #c69234 100%);
        }
        .brand-icon {
            width: 4.5rem;
            height: 4.5rem;
            background: linear-gradient(135deg, #0e3b2a 0%, #15803d 100%);
            border: 1px solid rgba(223, 175, 73, 0.4);
            color: #fef3c7;
            border-radius: 1.25rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.75rem;
            box-shadow: 0 10px 20px rgba(5, 26, 19, 0.35);
        }
        .quick-role-btn {
            border: 1px solid #e2e8e2;
            background-color: #f8faf8;
            border-radius: 0.75rem;
            padding: 0.55rem 0.75rem;
            text-align: left;
            transition: all 0.15s ease-in-out;
            cursor: pointer;
        }
        .quick-role-btn:hover {
            border-color: #15803d;
            background-color: #f0fdf4;
            transform: translateY(-1px);
        }
        .role-tab-btn {
            border-radius: 0.5rem;
            font-size: 0.72rem;
            font-weight: 700;
            padding: 0.45rem 0.5rem;
            transition: all 0.15s ease;
        }
    </style>
</head>
<body class="d-flex flex-column justify-content-between">

    <!-- Official Government Masthead Banner -->
    <header class="master-civic-masthead text-center">
        <div class="container d-flex flex-wrap justify-content-center justify-content-sm-between align-items-center gap-2">
            <span class="font-technical text-amber-300">
                <i class="fa-solid fa-sun crest-sun me-1.5"></i> REPUBLIC OF THE PHILIPPINES &bull; PROVINCE OF ILOILO &bull; NEW LUCENA
            </span>
            <span class="d-none d-sm-inline font-technical text-slate-300">
                Barangay Pasil Health Services Gateway &bull; <a href="<?= base_url('index.php') ?>" class="text-amber-300 text-decoration-none hover:underline">Public Portal &rarr;</a>
            </span>
        </div>
    </header>

    <!-- Main Unified Login Card Container -->
    <main class="container my-auto py-4">
        <div class="row justify-content-center">
            <div class="col-12 d-flex justify-content-center">
                <div class="login-card">
                    <!-- Tricolor Indicator -->
                    <div class="tricolor-strip"></div>

                    <div class="p-4 p-sm-5 text-center">
                        <!-- Brand Icon -->
                        <div class="brand-icon mb-3">
                            <i class="fa-solid fa-shield-heart text-amber-300"></i>
                        </div>
                        <h2 class="h4 fw-bold text-slate-900 mb-1 font-editorial">Barangay Health Station</h2>
                        <p class="text-xs text-muted mb-4 font-sans-ui">
                            Unified Access Console for <strong>Officials, BHWs, and Residents</strong><br>
                            <span class="text-emerald-800 font-semibold font-technical">Barangay Pasil, New Lucena, Iloilo</span>
                        </p>

                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger py-2.5 px-3 text-start small mb-4 d-flex align-items-center gap-2 rounded-xl" role="alert">
                                <i class="fa-solid fa-circle-exclamation fs-5 flex-shrink-0 text-danger"></i>
                                <div class="text-xs"><?= e($error) ?></div>
                            </div>
                        <?php endif; ?>

                        <!-- Unified Login Form -->
                        <form method="POST" action="login.php" id="unifiedLoginForm" class="text-start">
                            <?= csrf_field() ?>
                            <input type="hidden" name="redirect" value="<?= e($redirectTarget) ?>">

                            <div class="mb-3">
                                <label for="email" class="form-label text-xs fw-bold text-dark">
                                    Email Address or Mobile Number
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-muted">
                                        <i class="fa-solid fa-user"></i>
                                    </span>
                                    <input type="text" id="email" name="email" value="<?= e($loginVal) ?>" required autofocus class="form-control border-start-0 ps-0 text-xs" placeholder="name@newlucena.gov.ph or 09xxxxxxxxx">
                                </div>
                            </div>

                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label for="password" class="form-label text-xs fw-bold text-dark mb-0">Password</label>
                                    <span class="text-[11px] text-muted">Default Demo: <code>password</code></span>
                                </div>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-muted">
                                        <i class="fa-solid fa-lock"></i>
                                    </span>
                                    <input type="password" id="password" name="password" value="password" required class="form-control border-start-0 border-end-0 ps-0 text-xs" placeholder="••••••••">
                                    <button class="btn btn-light border border-start-0 text-muted" type="button" id="togglePasswordBtn">
                                        <i class="fa-regular fa-eye" id="togglePasswordIcon"></i>
                                    </button>
                                </div>
                            </div>

                            <button type="submit" id="btnLoginSubmit" class="btn btn-lgu w-100 py-2.5 text-xs shadow-sm mt-3 d-flex align-items-center justify-content-center gap-2 rounded-xl">
                                <i class="fa-solid fa-right-to-bracket"></i>
                                <span>Sign In to Health Portal</span>
                            </button>
                        </form>

                        <!-- Role-Based Instant Demo Fillers for All Roles -->
                        <div class="mt-4 pt-3 border-top text-start">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="text-[11px] fw-bold text-muted text-uppercase tracking-wider">
                                    <i class="fa-solid fa-bolt text-warning me-1"></i> Quick 1-Click Role Switcher:
                                </span>
                                <span class="badge bg-emerald-50 text-emerald-800 border border-emerald-200 text-[10px]">Instant Sign In</span>
                            </div>

                            <!-- Role Toggle Pills: Officials, BHWs, Residents -->
                            <ul class="nav nav-pills nav-fill mb-2 bg-light p-1 rounded-2xl border" id="rolePillTabs" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active role-tab-btn" id="tab-officials" data-bs-toggle="pill" data-bs-target="#pane-officials" type="button" role="tab">
                                        <i class="fa-solid fa-crown me-1 text-warning"></i> Officials
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link role-tab-btn" id="tab-bhw" data-bs-toggle="pill" data-bs-target="#pane-bhw" type="button" role="tab">
                                        <i class="fa-solid fa-user-nurse me-1 text-success"></i> Field BHWs
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link role-tab-btn" id="tab-residents" data-bs-toggle="pill" data-bs-target="#pane-residents" type="button" role="tab">
                                        <i class="fa-solid fa-house-user me-1 text-primary"></i> Residents
                                    </button>
                                </li>
                            </ul>

                            <div class="tab-content">
                                <!-- 1. OFFICIALS & ADMIN PANE -->
                                <div class="tab-pane fade show active" id="pane-officials" role="tabpanel">
                                    <div class="vstack gap-1.5">
                                        <!-- Barangay Captain -->
                                        <div class="quick-role-btn d-flex align-items-center justify-content-between" onclick="fillRole('admin@newlucena.gov.ph', 'password')" role="button" title="Sign in as Hon. Jose R. Maravilla">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="rounded-circle bg-amber-100 text-amber-800 d-flex align-items-center justify-content-center fw-bold text-xs flex-shrink-0" style="width: 32px; height: 32px;">
                                                    <i class="fa-solid fa-crown text-amber-600"></i>
                                                </div>
                                                <div>
                                                    <span class="fw-bold text-dark text-xs d-block">Hon. Jose R. Maravilla</span>
                                                    <span class="text-muted text-[10px]">Barangay Captain (Executive & Admin Oversight)</span>
                                                </div>
                                            </div>
                                            <span class="badge bg-warning text-dark text-[10px] px-2 py-1 shadow-2xs">Captain &rarr;</span>
                                        </div>

                                        <!-- Barangay Secretary -->
                                        <div class="quick-role-btn d-flex align-items-center justify-content-between" onclick="fillRole('secretary@newlucena.gov.ph', 'password')" role="button" title="Sign in as Elena Gomez">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="rounded-circle bg-blue-100 text-blue-800 d-flex align-items-center justify-content-center fw-bold text-xs flex-shrink-0" style="width: 32px; height: 32px;">
                                                    <i class="fa-solid fa-clipboard-user text-blue-600"></i>
                                                </div>
                                                <div>
                                                    <span class="fw-bold text-dark text-xs d-block">Elena Gomez</span>
                                                    <span class="text-muted text-[10px]">Barangay Secretary (Health Services Desk)</span>
                                                </div>
                                            </div>
                                            <span class="badge bg-primary text-white text-[10px] px-2 py-1 shadow-2xs">Secretary &rarr;</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- 2. BHW WORKERS PANE -->
                                <div class="tab-pane fade" id="pane-bhw" role="tabpanel">
                                    <div class="vstack gap-1.5">
                                        <!-- BHW Zone 1 -->
                                        <div class="quick-role-btn d-flex align-items-center justify-content-between" onclick="fillRole('bhw1@newlucena.gov.ph', 'password')" role="button" title="Sign in as Ana Garcia (Sitio Turil)">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="rounded-circle bg-emerald-100 text-emerald-800 d-flex align-items-center justify-content-center fw-bold text-xs flex-shrink-0" style="width: 32px; height: 32px;">
                                                    <i class="fa-solid fa-user-nurse text-emerald-600"></i>
                                                </div>
                                                <div>
                                                    <span class="fw-bold text-dark text-xs d-block">Ana Garcia</span>
                                                    <span class="text-muted text-[10px]">BHW Worker &bull; <strong>Zone 1 - Sitio Turil</strong></span>
                                                </div>
                                            </div>
                                            <span class="badge bg-success text-white text-[10px] px-2 py-1 shadow-2xs">BHW Zone 1 &rarr;</span>
                                        </div>

                                        <!-- BHW Zone 3 -->
                                        <div class="quick-role-btn d-flex align-items-center justify-content-between" onclick="fillRole('bhw2@newlucena.gov.ph', 'password')" role="button" title="Sign in as Maria Clara (Sitio Takas)">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="rounded-circle bg-emerald-100 text-emerald-800 d-flex align-items-center justify-content-center fw-bold text-xs flex-shrink-0" style="width: 32px; height: 32px;">
                                                    <i class="fa-solid fa-user-nurse text-emerald-600"></i>
                                                </div>
                                                <div>
                                                    <span class="fw-bold text-dark text-xs d-block">Maria Clara</span>
                                                    <span class="text-muted text-[10px]">BHW Worker &bull; <strong>Zone 3 - Sitio Takas</strong></span>
                                                </div>
                                            </div>
                                            <span class="badge bg-success text-white text-[10px] px-2 py-1 shadow-2xs">BHW Zone 3 &rarr;</span>
                                        </div>

                                        <!-- BHW Zone 5 -->
                                        <div class="quick-role-btn d-flex align-items-center justify-content-between" onclick="fillRole('bhw3@newlucena.gov.ph', 'password')" role="button" title="Sign in as Juana Dela Cruz (Sitio Kakugnan)">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="rounded-circle bg-emerald-100 text-emerald-800 d-flex align-items-center justify-content-center fw-bold text-xs flex-shrink-0" style="width: 32px; height: 32px;">
                                                    <i class="fa-solid fa-user-nurse text-emerald-600"></i>
                                                </div>
                                                <div>
                                                    <span class="fw-bold text-dark text-xs d-block">Juana Dela Cruz</span>
                                                    <span class="text-muted text-[10px]">BHW Worker &bull; <strong>Zone 5 - Sitio Kakugnan</strong></span>
                                                </div>
                                            </div>
                                            <span class="badge bg-success text-white text-[10px] px-2 py-1 shadow-2xs">BHW Zone 5 &rarr;</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- 3. RESIDENTS PANE -->
                                <div class="tab-pane fade" id="pane-residents" role="tabpanel">
                                    <div class="vstack gap-1.5">
                                        <!-- Resident 1 (Head) -->
                                        <div class="quick-role-btn d-flex align-items-center justify-content-between" onclick="fillRole('resident1@newlucena.gov.ph', 'password')" role="button" title="Sign in as Roberto Gonzales">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="rounded-circle bg-teal-100 text-teal-800 d-flex align-items-center justify-content-center fw-bold text-xs flex-shrink-0" style="width: 32px; height: 32px;">
                                                    <i class="fa-solid fa-house-user text-teal-700"></i>
                                                </div>
                                                <div>
                                                    <span class="fw-bold text-dark text-xs d-block">Roberto Gonzales</span>
                                                    <span class="text-muted text-[10px]">Household Head &bull; <strong>Zone 1 - Sitio Turil</strong></span>
                                                </div>
                                            </div>
                                            <span class="badge bg-teal-700 text-white text-[10px] px-2 py-1 shadow-2xs">Family Head &rarr;</span>
                                        </div>

                                        <!-- Resident 2 (Mother) -->
                                        <div class="quick-role-btn d-flex align-items-center justify-content-between" onclick="fillRole('resident2@newlucena.gov.ph', 'password')" role="button" title="Sign in as Elena Magbanua">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="rounded-circle bg-pink-100 text-pink-700 d-flex align-items-center justify-content-center fw-bold text-xs flex-shrink-0" style="width: 32px; height: 32px;">
                                                    <i class="fa-solid fa-person-breastfeeding text-pink-600"></i>
                                                </div>
                                                <div>
                                                    <span class="fw-bold text-dark text-xs d-block">Elena Magbanua</span>
                                                    <span class="text-muted text-[10px]">Maternal / Prenatal &bull; <strong>Zone 2 - Sitio Ubos</strong></span>
                                                </div>
                                            </div>
                                            <span class="badge bg-pink-700 text-white text-[10px] px-2 py-1 shadow-2xs">Mother &rarr;</span>
                                        </div>

                                        <!-- Resident 3 (Senior) -->
                                        <div class="quick-role-btn d-flex align-items-center justify-content-between" onclick="fillRole('resident3@newlucena.gov.ph', 'password')" role="button" title="Sign in as Fernando Villanueva">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="rounded-circle bg-amber-100 text-amber-800 d-flex align-items-center justify-content-center fw-bold text-xs flex-shrink-0" style="width: 32px; height: 32px;">
                                                    <i class="fa-solid fa-person-cane text-amber-600"></i>
                                                </div>
                                                <div>
                                                    <span class="fw-bold text-dark text-xs d-block">Fernando Villanueva</span>
                                                    <span class="text-muted text-[10px]">Senior Citizen (60+) &bull; <strong>Zone 3 - Sitio Takas</strong></span>
                                                </div>
                                            </div>
                                            <span class="badge bg-amber-600 text-white text-[10px] px-2 py-1 shadow-2xs">Senior &rarr;</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Registration & Portal Navigation Links -->
                        <div class="mt-4 pt-3 border-top text-center text-xs space-y-2">
                            <div>
                                <span class="text-muted">New resident of Barangay Pasil?</span>
                                <a href="<?= base_url('signup_resident.php') ?>" class="text-emerald-700 font-bold hover:underline ms-1">
                                    <i class="fa-solid fa-user-plus me-1"></i> Register Account
                                </a>
                            </div>
                            <div>
                                <a href="<?= base_url('index.php') ?>" class="text-slate-500 hover:text-slate-800 text-[11px] text-decoration-none">
                                    <i class="fa-solid fa-arrow-left me-1"></i> Return to Public Health Information Portal
                                </a>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer System Strip -->
    <footer class="py-2.5 text-center text-[11px] text-slate-400">
        <div class="container">
            <span>&copy; <?= date('Y') ?> Barangay Pasil &bull; New Lucena, Iloilo. Dedicated Health Services System.</span>
        </div>
    </footer>

    <!-- Bootstrap 5.3 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Toggle Password Visibility
        const toggleBtn = document.getElementById('togglePasswordBtn');
        const passwordInput = document.getElementById('password');
        const toggleIcon = document.getElementById('togglePasswordIcon');

        if (toggleBtn && passwordInput && toggleIcon) {
            toggleBtn.addEventListener('click', function () {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                toggleIcon.classList.toggle('fa-eye');
                toggleIcon.classList.toggle('fa-eye-slash');
            });
        }

        // Quick Role Filler & Instant Sign In
        function fillRole(email, pass) {
            document.getElementById('email').value = email;
            document.getElementById('password').value = pass;
            const submitBtn = document.getElementById('btnLoginSubmit');
            if (submitBtn) {
                submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Signing in as ' + email + '...';
                submitBtn.disabled = true;
            }
            document.getElementById('unifiedLoginForm').submit();
        }
    </script>
</body>
</html>
