<?php
/**
 * Create New User Account (Captain / Admin Only)
 * BHWMS - Barangay Health Worker Management System
 */
require_once __DIR__ . '/../includes/functions.php';
require_login();
require_role('admin');

define('PAGE_TITLE', 'Add New User Account');
define('ACTIVE_NAV', 'users');

$pdo = get_db_connection();
$zones = get_zones();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Security session expired. Please try again.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = trim($_POST['role'] ?? 'bhw');
        $phone = trim($_POST['phone_number'] ?? '');
        $purok = trim($_POST['purok'] ?? '');

        if (empty($name) || empty($email) || empty($password)) {
            $error = 'Please complete all required fields (Name, Email, and Password).';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            // Check email uniqueness
            $chk = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $chk->execute([$email]);
            if ($chk->fetch()) {
                $error = 'A user account with this email address already exists.';
            } else {
                $hashed = password_hash($password, PASSWORD_BCRYPT);
                $ins = $pdo->prepare("
                    INSERT INTO users (name, email, password, role, phone_number, purok, assigned_barangay, is_active, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, 'Pasil', 1, NOW())
                ");
                $ins->execute([$name, $email, $hashed, $role, $phone, $purok]);

                // If BHW role, create initial zone assignment if specified
                $newUserId = $pdo->lastInsertId();
                if ($role === 'bhw' && !empty($purok)) {
                    $insAss = $pdo->prepare("
                        INSERT INTO bhw_assignments (user_id, purok, barangay, assigned_date, status, notes, created_at)
                        VALUES (?, ?, 'Pasil', CURDATE(), 'active', 'Initial zone assignment upon account creation', NOW())
                    ");
                    $insAss->execute([$newUserId, $purok]);
                }

                set_flash('success', "User account for {$name} ({$role}) successfully created!");
                redirect('users/index.php');
            }
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-2xl mx-auto space-y-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 sm:p-6 shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4 mb-4">
            <div>
                <h1 class="text-xl font-bold text-slate-900">Add New System Account</h1>
                <p class="text-xs text-slate-500 mt-0.5">Register a new BHW, Barangay Secretary, or Resident user</p>
            </div>
            <a href="<?= base_url('users/index.php') ?>" class="btn btn-sm btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Accounts
            </a>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger py-2 px-3 small d-flex align-items-center mb-4 rounded-3" role="alert">
                <i class="fa-solid fa-circle-exclamation me-2 fs-6"></i>
                <div><?= e($error) ?></div>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= base_url('users/create.php') ?>" class="space-y-4 text-xs">
            <?= csrf_field() ?>

            <div class="row g-3">
                <div class="col-12 col-sm-6">
                    <label class="form-label fw-bold text-secondary mb-1">Full Name *</label>
                    <input type="text" name="name" required class="form-control" placeholder="e.g. Maria Clara Santos">
                </div>

                <div class="col-12 col-sm-6">
                    <label class="form-label fw-bold text-secondary mb-1">Role Privileges *</label>
                    <select name="role" required class="form-select">
                        <option value="bhw" selected>Barangay Health Worker (BHW)</option>
                        <option value="secretary">Barangay Secretary</option>
                        <option value="resident">Resident Beneficiary</option>
                        <option value="admin">Captain / Administrator</option>
                    </select>
                </div>

                <div class="col-12 col-sm-6">
                    <label class="form-label fw-bold text-secondary mb-1">Official Email Address *</label>
                    <input type="email" name="email" required class="form-control" placeholder="user@newlucena.gov.ph">
                </div>

                <div class="col-12 col-sm-6">
                    <label class="form-label fw-bold text-secondary mb-1">Default Password *</label>
                    <input type="password" name="password" required value="password" class="form-control" placeholder="Min. 8 characters">
                </div>

                <div class="col-12 col-sm-6">
                    <label class="form-label fw-bold text-secondary mb-1">Contact Phone Number</label>
                    <input type="text" name="phone_number" class="form-control" placeholder="0919 123 4567">
                </div>

                <div class="col-12 col-sm-6">
                    <label class="form-label fw-bold text-secondary mb-1">Assigned Zone / Sitio</label>
                    <select name="purok" class="form-select">
                        <option value="">-- None / Barangay-wide --</option>
                        <?php foreach ($zones as $z): ?>
                            <option value="<?= e($z) ?>"><?= e($z) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text" style="font-size: 0.7rem;">For BHWs, this establishes their primary zone deployment.</div>
                </div>
            </div>

            <div class="pt-3 border-top d-flex justify-content-end gap-2">
                <a href="<?= base_url('users/index.php') ?>" class="btn btn-outline-secondary px-4">Cancel</a>
                <button type="submit" class="btn btn-lgu px-4 d-flex align-items-center gap-1.5">
                    <i class="fa-solid fa-user-check"></i>
                    <span>Save User Account</span>
                </button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
