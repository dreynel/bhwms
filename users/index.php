<?php
/**
 * User Accounts Management (Captain / Admin Only)
 * BHWMS - Barangay Health Worker Management System
 */
require_once __DIR__ . '/../includes/functions.php';
require_login();
require_role('admin');

define('PAGE_TITLE', 'User Accounts & Personnel Management');
define('ACTIVE_NAV', 'users');

$pdo = get_db_connection();
$zones = get_zones();

// Handle In-Place Edit User Account Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_user') {
    if (!verify_csrf()) {
        die('Invalid CSRF token.');
    }
    $targetUserId = (int)($_POST['user_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = trim($_POST['role'] ?? 'bhw');
    $phone = trim($_POST['phone_number'] ?? '');
    $purok = trim($_POST['purok'] ?? '');
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    $stmtUp = $pdo->prepare("
        UPDATE users SET
            name = ?, email = ?, role = ?, phone_number = ?, purok = ?, is_active = ?, updated_at = NOW()
        WHERE id = ?
    ");
    $stmtUp->execute([$name, $email, $role, $phone, $purok, $isActive, $targetUserId]);

    log_audit('UPDATE_USER', 'users', $targetUserId, "Updated user account for {$name} ({$email}) via modal by Admin");
    set_flash('success', "User account for {$name} updated successfully!");
    redirect('users/index.php');
}

$roleFilter = trim($_GET['role'] ?? '');
$search = trim($_GET['search'] ?? '');

$sql = "SELECT * FROM users WHERE 1=1";
$params = [];

if (!empty($roleFilter)) {
    $sql .= " AND role = :role";
    $params['role'] = $roleFilter;
}

if (!empty($search)) {
    $sql .= " AND (name LIKE :search OR email LIKE :search OR phone_number LIKE :search OR purok LIKE :search)";
    $params['search'] = "%{$search}%";
}

$sql .= " ORDER BY CASE role WHEN 'admin' THEN 1 WHEN 'secretary' THEN 2 WHEN 'bhw' THEN 3 ELSE 4 END, name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Counts per role
$countTotal = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$countBhws = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'bhw'")->fetchColumn();
$countSec = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'secretary'")->fetchColumn();
$countResidents = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'resident'")->fetchColumn();

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-4">
    <!-- Top Header Banner -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 text-xs font-semibold text-emerald-700 uppercase tracking-wide mb-1">
                <i class="fa-solid fa-user-shield text-emerald-600"></i>
                <span>Barangay Executive Office &bull; Punong Barangay Access</span>
            </div>
            <h1 class="h4 font-bold text-slate-900 mb-0">User Accounts & Personnel Management</h1>
            <p class="text-xs text-slate-500 mb-0 mt-1">
                Manage official access credentials for Barangay Health Workers (BHWs), Barangay Secretary, and Registered Residents.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="<?= base_url('assignments/index.php') ?>" class="btn btn-outline-secondary d-flex align-items-center gap-1.5">
                <i class="fa-solid fa-map-location-dot text-emerald-700"></i>
                <span>BHW Zone Assignments</span>
            </a>
            <button type="button" class="btn btn-lgu shadow-sm d-flex align-items-center gap-1.5" data-bs-toggle="modal" data-bs-target="#addUserModal">
                <i class="fa-solid fa-user-plus"></i>
                <span>Add New Account</span>
            </button>
        </div>
    </div>

    <!-- Quick Role Summary Counters -->
    <div class="row g-2 g-md-3">
        <div class="col-6 col-md-3">
            <a href="<?= base_url('users/index.php') ?>" class="bg-white p-3 rounded-xl border <?= empty($roleFilter) ? 'border-emerald-600 ring-2 ring-emerald-600/20' : 'border-slate-200' ?> shadow-sm d-block text-decoration-none">
                <span class="text-muted text-[11px] d-block fw-semibold uppercase">Total Accounts</span>
                <h4 class="font-bold text-slate-900 mb-0"><?= $countTotal ?></h4>
                <span class="text-[10px] text-emerald-700 fw-semibold">All Personnel & Users</span>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="<?= base_url('users/index.php?role=bhw') ?>" class="bg-white p-3 rounded-xl border <?= $roleFilter === 'bhw' ? 'border-emerald-600 ring-2 ring-emerald-600/20' : 'border-slate-200' ?> shadow-sm d-block text-decoration-none">
                <span class="text-muted text-[11px] d-block fw-semibold uppercase">Barangay Health Workers</span>
                <h4 class="font-bold text-slate-900 mb-0"><?= $countBhws ?></h4>
                <span class="text-[10px] text-emerald-700 fw-semibold">Frontline Field Workers</span>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="<?= base_url('users/index.php?role=secretary') ?>" class="bg-white p-3 rounded-xl border <?= $roleFilter === 'secretary' ? 'border-emerald-600 ring-2 ring-emerald-600/20' : 'border-slate-200' ?> shadow-sm d-block text-decoration-none">
                <span class="text-muted text-[11px] d-block fw-semibold uppercase">Barangay Secretary</span>
                <h4 class="font-bold text-slate-900 mb-0"><?= $countSec ?></h4>
                <span class="text-[10px] text-blue-700 fw-semibold">Records & Health Services</span>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="<?= base_url('users/index.php?role=resident') ?>" class="bg-white p-3 rounded-xl border <?= $roleFilter === 'resident' ? 'border-emerald-600 ring-2 ring-emerald-600/20' : 'border-slate-200' ?> shadow-sm d-block text-decoration-none">
                <span class="text-muted text-[11px] d-block fw-semibold uppercase">Resident Users</span>
                <h4 class="font-bold text-slate-900 mb-0"><?= $countResidents ?></h4>
                <span class="text-[10px] text-indigo-700 fw-semibold">Beneficiary Accounts</span>
            </a>
        </div>
    </div>

    <!-- Search & Filter Controls -->
    <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm">
        <form method="GET" action="<?= base_url('users/index.php') ?>" class="row g-2 align-items-center text-xs">
            <div class="col-12 col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search by name, email, phone or sitio..." class="form-control border-start-0 ps-0 text-xs">
                </div>
            </div>

            <div class="col-12 col-md-4">
                <select name="role" class="form-select text-xs">
                    <option value="">-- All Roles --</option>
                    <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Captain / Admin</option>
                    <option value="secretary" <?= $roleFilter === 'secretary' ? 'selected' : '' ?>>Barangay Secretary</option>
                    <option value="bhw" <?= $roleFilter === 'bhw' ? 'selected' : '' ?>>Barangay Health Worker (BHW)</option>
                    <option value="resident" <?= $roleFilter === 'resident' ? 'selected' : '' ?>>Resident</option>
                </select>
            </div>

            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-lgu w-100 d-flex align-items-center justify-content-center gap-1.5 text-xs py-2">
                    <i class="fa-solid fa-filter"></i>
                    <span>Apply Filter</span>
                </button>
                <?php if (!empty($search) || !empty($roleFilter)): ?>
                    <a href="<?= base_url('users/index.php') ?>" class="btn btn-outline-secondary d-flex align-items-center justify-content-center px-3 text-xs" title="Clear Filters">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- User Accounts Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-3 border-b border-slate-100 d-flex justify-content-between align-items-center">
            <h3 class="font-bold text-sm text-slate-900 mb-0 d-flex align-items-center gap-2">
                <i class="fa-solid fa-users text-emerald-700"></i>
                <span>Registered Personnel & Users (<?= count($users) ?>)</span>
            </h3>
            <span class="text-xs text-muted">Use <strong>View</strong> to open quick account summary</span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle text-xs">
                <thead class="bg-light text-uppercase tracking-wider text-muted border-bottom" style="font-size: 0.68rem;">
                    <tr>
                        <th class="ps-4">Personnel / User</th>
                        <th>Role Privileges</th>
                        <th>Official Email</th>
                        <th>Contact Number</th>
                        <th>Assigned Sector / Sitio</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-user-slash fs-2 d-block mb-2 text-slate-300"></i>
                                No user accounts match the selected criteria.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="w-8 h-8 rounded-circle text-white d-flex align-items-center justify-content-center fw-bold text-xs" style="background-color: <?= $u['role'] === 'admin' ? '#d97706' : ($u['role'] === 'secretary' ? '#2563eb' : ($u['role'] === 'bhw' ? '#15803d' : '#64748b')) ?>;">
                                            <?= strtoupper(substr($u['name'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <span class="fw-bold text-dark d-block"><?= e($u['name']) ?></span>
                                            <span class="text-muted" style="font-size: 0.7rem;">ID #<?= $u['id'] ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($u['role'] === 'admin'): ?>
                                        <span class="badge bg-warning text-dark border border-warning-subtle fw-bold">
                                            <i class="fa-solid fa-shield-halved me-1"></i> Captain / Admin
                                        </span>
                                    <?php elseif ($u['role'] === 'secretary'): ?>
                                        <span class="badge bg-primary text-white border border-primary-subtle fw-bold">
                                            <i class="fa-solid fa-pen-nib me-1"></i> Secretary
                                        </span>
                                    <?php elseif ($u['role'] === 'bhw'): ?>
                                        <span class="badge bg-success text-white border border-success-subtle fw-bold">
                                            <i class="fa-solid fa-user-nurse me-1"></i> BHW Worker
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary text-white border border-secondary-subtle fw-bold">
                                            <i class="fa-solid fa-house-user me-1"></i> Resident
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted font-monospace"><?= e($u['email']) ?></td>
                                <td class="text-secondary"><?= e($u['phone_number'] ?: '—') ?></td>
                                <td>
                                    <?php if (!empty($u['purok'])): ?>
                                        <span class="badge bg-emerald-50 text-emerald-800 border border-emerald-200">
                                            <i class="fa-solid fa-location-dot me-1"></i> <?= e($u['purok']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">Barangay-wide</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($u['is_active']): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex gap-1">
                                        <!-- Quick Modal View Button -->
                                        <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2.5 js-quick-view-user"
                                            data-bs-toggle="modal"
                                            data-bs-target="#viewUserModal"
                                            data-id="<?= $u['id'] ?>"
                                            data-name="<?= e($u['name']) ?>"
                                            data-role="<?= e($u['role']) ?>"
                                            data-email="<?= e($u['email']) ?>"
                                            data-phone="<?= e($u['phone_number'] ?? 'None recorded') ?>"
                                            data-purok="<?= e($u['purok'] ?? 'Barangay-wide coverage') ?>"
                                            data-active="<?= $u['is_active'] ? '1' : '0' ?>"
                                            title="Quick View Account">
                                            <i class="fa-solid fa-eye me-1"></i> View
                                        </button>

                                        <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2 js-edit-user-btn"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editUserModal"
                                            data-id="<?= $u['id'] ?>"
                                            data-name="<?= e($u['name']) ?>"
                                            data-email="<?= e($u['email']) ?>"
                                            data-role="<?= e($u['role']) ?>"
                                            data-phone="<?= e($u['phone_number'] ?? '') ?>"
                                            data-purok="<?= e($u['purok'] ?? '') ?>"
                                            data-active="<?= $u['is_active'] ? '1' : '0' ?>"
                                            title="Edit User (Modal)">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>

                                        <?php if ($u['id'] != current_user()['id']): ?>
                                            <form method="POST" action="<?= base_url('users/delete.php') ?>" class="d-inline" onsubmit="return confirm('Are you sure you want to delete or deactivate account <?= e($u['name']) ?>?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" title="Delete User">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="p-3 bg-light border-top d-flex justify-content-between align-items-center text-xs text-muted">
            <span>Showing <?= count($users) ?> personnel record(s)</span>
            <span class="fw-semibold text-emerald-700">Barangay Executive Roster</span>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL 1: ADD NEW USER ACCOUNT (MODULAR)    -->
<!-- ========================================== -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-2xl overflow-hidden">
            <div class="modal-header bg-emerald-800 text-white p-4">
                <div class="d-flex align-items-center gap-2">
                    <div class="w-8 h-8 rounded bg-white/20 d-flex align-items-center justify-content-center">
                        <i class="fa-solid fa-user-plus"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold fs-6 mb-0" id="addUserModalLabel">Create New User Account</h5>
                        <p class="text-white/80 small mb-0" style="font-size: 0.72rem;">Add official personnel or registered resident credentials</p>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form method="POST" action="<?= base_url('users/create.php') ?>" class="p-4 text-xs">
                <?= csrf_field() ?>
                
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Full Name *</label>
                        <input type="text" name="name" required placeholder="e.g. Maria C. Santos" class="form-control">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Official Email Address *</label>
                        <input type="email" name="email" required placeholder="e.g. maria@newlucena.gov.ph" class="form-control font-monospace">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Default Password *</label>
                        <input type="text" name="password" value="password" required class="form-control font-monospace">
                        <span class="text-muted" style="font-size: 0.7rem;">Default is 'password' (user can change later)</span>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">System Access Role *</label>
                        <select name="role" required class="form-select">
                            <option value="bhw" selected>Barangay Health Worker (BHW)</option>
                            <option value="secretary">Barangay Secretary</option>
                            <option value="resident">Resident Beneficiary</option>
                            <option value="admin">Captain / Administrator</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Contact Phone Number</label>
                        <input type="text" name="phone_number" placeholder="09xxxxxxxxx" class="form-control">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Assigned Sector / Sitio</label>
                        <select name="purok" class="form-select">
                            <option value="">-- Barangay-wide (No specific Sitio) --</option>
                            <?php foreach ($zones as $z): ?>
                                <option value="<?= e($z) ?>"><?= e($z) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="text-muted" style="font-size: 0.7rem;">If BHW, assigns initial coverage zone</span>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                    <button type="button" class="btn btn-light px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-lgu px-4">
                        <i class="fa-solid fa-user-plus me-1"></i> Create Account
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL 2: QUICK VIEW USER SUMMARY           -->
<!-- ========================================== -->
<div class="modal fade" id="viewUserModal" tabindex="-1" aria-labelledby="viewUserModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-2xl overflow-hidden">
            <div class="modal-header bg-slate-900 text-white p-3">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa-solid fa-user-shield text-emerald-400 fs-5"></i>
                    <div>
                        <h6 class="modal-title fw-bold mb-0" id="viewUserModalLabel">Personnel Account Card</h6>
                        <span id="vu_role_badge" class="badge bg-emerald-600 text-xs">Role</span>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4 text-xs space-y-3">
                <div>
                    <span class="text-muted d-block" style="font-size: 0.7rem;">Personnel Name</span>
                    <h5 class="fw-bold text-dark mb-0" id="vu_name">—</h5>
                    <span class="font-monospace text-muted" id="vu_email">—</span>
                </div>

                <div class="bg-light p-3 rounded border space-y-2">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Assigned Zone / Sitio:</span>
                        <span class="fw-bold text-emerald-800" id="vu_purok">—</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Phone Number:</span>
                        <span class="text-dark" id="vu_phone">—</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Account Status:</span>
                        <span class="badge" id="vu_status">Active</span>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-light p-3 d-flex justify-content-between">
                <a href="#" id="vu_edit_link" class="btn btn-sm btn-outline-secondary">
                    <i class="fa-solid fa-pen-to-square me-1"></i> Edit Account
                </a>
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL 3: EDIT USER ACCOUNT (MODULAR)       -->
<!-- ========================================== -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-xl rounded-2xl overflow-hidden">
            <div class="modal-header bg-slate-900 text-white p-4">
                <div class="d-flex align-items-center gap-2">
                    <div class="w-8 h-8 rounded bg-white/20 d-flex align-items-center justify-content-center">
                        <i class="fa-solid fa-user-pen text-emerald-400"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold fs-6 mb-0" id="editUserModalLabel">Edit Personnel Account</h5>
                        <p class="text-white/80 small mb-0" style="font-size: 0.72rem;">Update profile, access role, and zone deployment</p>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form method="POST" action="<?= base_url('users/index.php') ?>" class="p-4 text-xs">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_user">
                <input type="hidden" name="user_id" id="eu_id" value="">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Full Name *</label>
                        <input type="text" name="name" id="eu_name" required class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Official Email Address *</label>
                        <input type="email" name="email" id="eu_email" required class="form-control font-monospace">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">System Access Role *</label>
                        <select name="role" id="eu_role" required class="form-select">
                            <option value="bhw">Barangay Health Worker (BHW)</option>
                            <option value="secretary">Barangay Secretary</option>
                            <option value="resident">Resident Beneficiary</option>
                            <option value="admin">Captain / Administrator</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Assigned Sitio / Sector</label>
                        <select name="purok" id="eu_purok" class="form-select">
                            <option value="">-- Barangay-wide (No specific Sitio) --</option>
                            <?php foreach ($zones as $z): ?>
                                <option value="<?= e($z) ?>"><?= e($z) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Mobile Contact Number</label>
                        <input type="text" name="phone_number" id="eu_phone" class="form-control">
                    </div>
                    <div class="col-md-6 d-flex align-items-center">
                        <div class="form-check form-switch mt-3">
                            <input class="form-check-input" type="checkbox" name="is_active" id="eu_active" value="1">
                            <label class="form-check-label fw-bold text-dark" for="eu_active">Account Active & Authorized</label>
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
    </div>
</div>

<script>
// Modular JavaScript event binding for Quick View User Modal
function initUserEvents() {
    // Edit user modal handlers
    const editUserButtons = document.querySelectorAll('.js-edit-user-btn');
    editUserButtons.forEach(btn => {
        btn.onclick = function () {
            document.getElementById('eu_id').value = this.getAttribute('data-id');
            document.getElementById('eu_name').value = this.getAttribute('data-name');
            document.getElementById('eu_email').value = this.getAttribute('data-email');
            document.getElementById('eu_role').value = this.getAttribute('data-role');
            document.getElementById('eu_phone').value = this.getAttribute('data-phone');
            document.getElementById('eu_purok').value = this.getAttribute('data-purok');
            document.getElementById('eu_active').checked = this.getAttribute('data-active') === '1';
        };
    });

    const quickViewButtons = document.querySelectorAll('.js-quick-view-user');
    quickViewButtons.forEach(btn => {
        btn.onclick = function () {
            const id = this.getAttribute('data-id');
            const name = this.getAttribute('data-name');
            const role = this.getAttribute('data-role');
            const email = this.getAttribute('data-email');
            const phone = this.getAttribute('data-phone');
            const purok = this.getAttribute('data-purok');
            const active = this.getAttribute('data-active') === '1';

            const nameEl = document.getElementById('vu_name');
            if (nameEl) nameEl.textContent = name;
            const emailEl = document.getElementById('vu_email');
            if (emailEl) emailEl.textContent = email;
            const phoneEl = document.getElementById('vu_phone');
            if (phoneEl) phoneEl.textContent = phone;
            const purEl = document.getElementById('vu_purok');
            if (purEl) purEl.textContent = purok;

            // Role badge
            const roleBadge = document.getElementById('vu_role_badge');
            if (roleBadge) {
                roleBadge.textContent = role.toUpperCase();
                roleBadge.className = 'badge ' + (role === 'admin' ? 'bg-warning text-dark' : (role === 'secretary' ? 'bg-primary' : (role === 'bhw' ? 'bg-success' : 'bg-secondary')));
            }

            // Status badge
            const statBadge = document.getElementById('vu_status');
            if (statBadge) {
                statBadge.textContent = active ? 'ACTIVE' : 'INACTIVE';
                statBadge.className = 'badge ' + (active ? 'bg-success' : 'bg-danger');
            }

            const editLink = document.getElementById('vu_edit_link');
            if (editLink) editLink.href = '<?= base_url('users/edit.php?id=') ?>' + id;
        };
    });
}

document.addEventListener('DOMContentLoaded', initUserEvents);
document.addEventListener('bhwms:page-loaded', initUserEvents);
initUserEvents();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
