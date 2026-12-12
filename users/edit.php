<?php
/**
 * Edit User Account (Captain / Admin Only)
 * BHWMS - Barangay Health Worker Management System
 */
require_once __DIR__ . '/../includes/functions.php';
require_login();
require_role('admin');

define('PAGE_TITLE', 'Edit User Account');
define('ACTIVE_NAV', 'users');

$pdo = get_db_connection();
$zones = get_zones();
$error = '';

$userId = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    set_flash('error', 'User account not found.');
    redirect('users/index.php');
}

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
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if (empty($name) || empty($email)) {
            $error = 'Please complete all required fields (Name and Email).';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            // Check email uniqueness excluding current user
            $chk = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1");
            $chk->execute([$email, $userId]);
            if ($chk->fetch()) {
                $error = 'A user account with this email address already exists.';
            } else {
                if (!empty($password)) {
                    $hashed = password_hash($password, PASSWORD_BCRYPT);
                    $upd = $pdo->prepare("
                        UPDATE users 
                        SET name = ?, email = ?, password = ?, role = ?, phone_number = ?, purok = ?, is_active = ?, updated_at = NOW()
                        WHERE id = ?
                    ");
                    $upd->execute([$name, $email, $hashed, $role, $phone, $purok, $isActive, $userId]);
                } else {
                    $upd = $pdo->prepare("
                        UPDATE users 
                        SET name = ?, email = ?, role = ?, phone_number = ?, purok = ?, is_active = ?, updated_at = NOW()
                        WHERE id = ?
                    ");
                    $upd->execute([$name, $email, $role, $phone, $purok, $isActive, $userId]);
                }

                // If BHW role and zone changed, update assignment
                if ($role === 'bhw' && !empty($purok)) {
                    $checkAss = $pdo->prepare("SELECT id FROM bhw_assignments WHERE user_id = ? LIMIT 1");
                    $checkAss->execute([$userId]);
                    $ass = $checkAss->fetch();
                    if ($ass) {
                        $updAss = $pdo->prepare("UPDATE bhw_assignments SET purok = ?, status = 'active' WHERE id = ?");
                        $updAss->execute([$purok, $ass['id']]);
                    } else {
                        $insAss = $pdo->prepare("INSERT INTO bhw_assignments (user_id, purok, barangay, assigned_date, status, created_at) VALUES (?, ?, 'Pasil', CURDATE(), 'active', NOW())");
                        $insAss->execute([$userId, $purok]);
                    }
                }

                // If resident role, sync contact number & household zone to linked resident record
                if ($role === 'resident') {
                    $stmtLinked = $pdo->prepare("SELECT id, household_id, is_head FROM residents WHERE linked_user_id = ? LIMIT 1");
                    $stmtLinked->execute([$userId]);
                    $linkedRes = $stmtLinked->fetch(PDO::FETCH_ASSOC);
                    if ($linkedRes) {
                        if ($phone !== '') {
                            $pdo->prepare("UPDATE residents SET contact_number = ?, updated_at = NOW() WHERE id = ?")
                                ->execute([$phone, $linkedRes['id']]);
                        }
                        if (!empty($linkedRes['household_id'])) {
                            if ($purok !== '') {
                                $pdo->prepare("UPDATE households SET purok = ?, updated_at = NOW() WHERE id = ?")
                                    ->execute([$purok, $linkedRes['household_id']]);
                            }
                            if (!empty($linkedRes['is_head'])) {
                                $pdo->prepare("UPDATE households SET head_name = ?, updated_at = NOW() WHERE id = ?")
                                    ->execute([$name, $linkedRes['household_id']]);
                            }
                        }
                    }
                }

                set_flash('success', "User account for {$name} successfully updated!");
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
                <h1 class="text-xl font-bold text-slate-900">Edit System Account</h1>
                <p class="text-xs text-slate-500 mt-0.5">Modify profile, privileges, or zone deployment for <?= e($user['name']) ?></p>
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

        <form method="POST" action="<?= base_url('users/edit.php?id=' . $userId) ?>" class="space-y-4 text-xs">
            <?= csrf_field() ?>

            <div class="row g-3">
                <div class="col-12 col-sm-6">
                    <label class="form-label fw-bold text-secondary mb-1">Full Name *</label>
                    <input type="text" name="name" value="<?= e($user['name']) ?>" required class="form-control">
                </div>

                <div class="col-12 col-sm-6">
                    <label class="form-label fw-bold text-secondary mb-1">Role Privileges *</label>
                    <select name="role" required class="form-select">
                        <option value="bhw" <?= $user['role'] === 'bhw' ? 'selected' : '' ?>>Barangay Health Worker (BHW)</option>
                        <option value="secretary" <?= $user['role'] === 'secretary' ? 'selected' : '' ?>>Barangay Secretary</option>
                        <option value="resident" <?= $user['role'] === 'resident' ? 'selected' : '' ?>>Resident Beneficiary</option>
                        <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Captain / Administrator</option>
                    </select>
                </div>

                <div class="col-12 col-sm-6">
                    <label class="form-label fw-bold text-secondary mb-1">Official Email Address *</label>
                    <input type="email" name="email" value="<?= e($user['email']) ?>" required class="form-control">
                </div>

                <div class="col-12 col-sm-6">
                    <label class="form-label fw-bold text-secondary mb-1">New Password (leave blank to keep current)</label>
                    <input type="password" name="password" class="form-control" placeholder="••••••••">
                </div>

                <div class="col-12 col-sm-6">
                    <label class="form-label fw-bold text-secondary mb-1">Contact Phone Number</label>
                    <input type="text" name="phone_number" value="<?= e($user['phone_number']) ?>" class="form-control">
                </div>

                <div class="col-12 col-sm-6">
                    <label class="form-label fw-bold text-secondary mb-1">Assigned Zone / Sitio</label>
                    <select name="purok" class="form-select">
                        <option value="">-- None / Barangay-wide --</option>
                        <?php foreach ($zones as $z): ?>
                            <option value="<?= e($z) ?>" <?= $user['purok'] === $z ? 'selected' : '' ?>><?= e($z) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12">
                    <div class="form-check form-switch pt-2">
                        <input class="form-check-input" type="checkbox" name="is_active" id="isActiveCheck" <?= $user['is_active'] ? 'checked' : '' ?>>
                        <label class="form-check-label fw-bold text-secondary" for="isActiveCheck">
                            Account is Active (Allow login and access to BHWMS)
                        </label>
                    </div>
                </div>
            </div>

            <div class="pt-3 border-top d-flex justify-content-end gap-2">
                <a href="<?= base_url('users/index.php') ?>" class="btn btn-outline-secondary px-4">Cancel</a>
                <button type="submit" class="btn btn-lgu px-4 d-flex align-items-center gap-1.5">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Update Account</span>
                </button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
