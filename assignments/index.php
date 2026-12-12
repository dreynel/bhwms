<?php
/**
 * BHW Zone & Sitio Assignments Management
 * Captain / Admin & Secretary Management
 * BHWMS - Barangay Health Worker Management System
 */
require_once __DIR__ . '/../includes/functions.php';
require_login();

define('PAGE_TITLE', 'BHW Zone & Sitio Assignments');
define('ACTIVE_NAV', 'assignments');

$pdo = get_db_connection();
$zones = get_zones();

// Fetch assignments
$stmtAssignments = $pdo->query("
    SELECT a.*, u.name AS bhw_name, u.email, u.phone_number
    FROM bhw_assignments a
    JOIN users u ON a.user_id = u.id
    ORDER BY a.purok ASC, u.name ASC
");
$assignments = $stmtAssignments->fetchAll(PDO::FETCH_ASSOC);

// Fetch active BHW users
$bhws = $pdo->query("SELECT id, name, email, purok FROM users WHERE role = 'bhw' AND is_active = 1 ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

$canManage = has_role(['admin', 'secretary']);

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-4">
    <!-- Header Banner -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="d-flex align-items-center gap-2 text-xs font-semibold text-emerald-700 uppercase tracking-wide mb-1">
                <i class="fa-solid fa-map-location-dot text-emerald-600"></i>
                <span>Barangay Health Station &bull; 7 Designated Sitios</span>
            </div>
            <h1 class="h4 font-bold text-slate-900 mb-0">BHW Zone & Sitio Deployments</h1>
            <p class="text-xs text-slate-500 mb-0 mt-1">
                Designate and manage assigned Barangay Health Workers across the 7 official zones of Barangay Pasil.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <?php if ($canManage): ?>
                <button type="button" class="btn btn-lgu shadow-sm d-flex align-items-center gap-1.5" data-bs-toggle="modal" data-bs-target="#assignBhwModal">
                    <i class="fa-solid fa-user-tag"></i>
                    <span>Deploy BHW to Zone</span>
                </button>
            <?php endif; ?>
            <?php if (has_role('admin')): ?>
                <a href="<?= base_url('users/index.php') ?>" class="btn btn-outline-secondary d-flex align-items-center gap-1.5">
                    <i class="fa-solid fa-users-gear text-emerald-700"></i>
                    <span>Manage Accounts</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- 7 Official Zones Reference Banner -->
    <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-3">
        <p class="text-xs font-bold text-emerald-900 uppercase tracking-wide mb-2 d-flex align-items-center">
            <i class="fa-solid fa-compass text-emerald-700 me-2"></i>
            <span>Official Barangay Pasil Health Zones / Sitios (7 Sectors):</span>
        </p>
        <div class="d-flex flex-wrap gap-2">
            <?php foreach ($zones as $idx => $z): ?>
                <span class="badge bg-white text-emerald-800 border border-emerald-300 py-1.5 px-2.5 fw-semibold" style="font-size: 0.75rem;">
                    <i class="fa-solid fa-location-pin text-emerald-600 me-1"></i> <?= e($z) ?>
                </span>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="row g-4">
        <!-- Assignments Table (Full width or split) -->
        <div class="col-12 <?= $canManage ? 'col-lg-8' : 'col-12' ?>">
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-3 border-b border-slate-100 d-flex justify-content-between align-items-center">
                    <h3 class="font-bold text-sm text-slate-900 mb-0 d-flex align-items-center gap-2">
                        <i class="fa-solid fa-clipboard-user text-emerald-700"></i>
                        <span>Current Sector Deployments (<?= count($assignments) ?>)</span>
                    </h3>
                    <span class="text-xs text-muted">Active assignments</span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle text-xs">
                        <thead class="bg-light text-uppercase tracking-wider text-muted border-bottom" style="font-size: 0.68rem;">
                            <tr>
                                <th class="ps-4">Sitio / Sector</th>
                                <th>Assigned BHW Worker</th>
                                <th>Assigned Since</th>
                                <th>Deployment Notes</th>
                                <?php if ($canManage): ?>
                                    <th class="text-end pe-4">Action</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($assignments)): ?>
                                <tr>
                                    <td colspan="<?= $canManage ? '5' : '4' ?>" class="text-center py-5 text-muted small">
                                        <i class="fa-solid fa-map-location fs-3 d-block mb-2 text-slate-300"></i>
                                        No active BHW sector assignments recorded yet.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($assignments as $a): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <span class="badge bg-emerald-50 text-emerald-800 border border-emerald-200 fw-bold py-1 px-2">
                                                <i class="fa-solid fa-location-dot me-1"></i> <?= e($a['purok']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="w-7 h-7 rounded-circle bg-emerald-700 text-white d-flex align-items-center justify-content-center fw-bold text-xs">
                                                    <?= strtoupper(substr($a['bhw_name'], 0, 1)) ?>
                                                </div>
                                                <div>
                                                    <span class="fw-bold text-dark d-block"><?= e($a['bhw_name']) ?></span>
                                                    <span class="text-muted" style="font-size: 0.72rem;"><?= e($a['phone_number'] ?: $a['email']) ?></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-muted font-monospace">
                                            <?= date('M d, Y', strtotime($a['assigned_date'])) ?>
                                        </td>
                                        <td class="text-secondary">
                                            <?= e($a['notes'] ?: 'Standard Zone Monitoring') ?>
                                        </td>
                                        <?php if ($canManage): ?>
                                            <td class="text-end pe-4">
                                                <a href="<?= base_url('assignments/delete.php?id=' . $a['id'] . '&csrf_token=' . csrf_token()) ?>" onclick="return confirm('Remove deployment for <?= e($a['bhw_name']) ?> in <?= e($a['purok']) ?>?')" class="btn btn-sm btn-outline-danger py-1 px-2" title="Remove Assignment">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </a>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <?php if ($canManage): ?>
            <!-- Quick Deploy Side Card -->
            <div class="col-12 col-lg-4">
                <div class="bg-white rounded-xl p-4 border border-slate-200 shadow-sm space-y-3">
                    <div>
                        <h3 class="font-bold text-sm text-slate-900 d-flex align-items-center">
                            <i class="fa-solid fa-user-tag text-emerald-600 me-2"></i>
                            <span>Quick Zone Deployment</span>
                        </h3>
                        <p class="text-xs text-slate-500 mb-0 mt-0.5">Pair a registered health worker with their assigned Sitio</p>
                    </div>

                    <form method="POST" action="<?= base_url('assignments/store.php') ?>" class="space-y-3 text-xs">
                        <?= csrf_field() ?>

                        <div>
                            <label class="form-label fw-bold text-dark mb-1">Select Health Worker *</label>
                            <select name="user_id" required class="form-select form-select-sm">
                                <option value="">-- Choose BHW --</option>
                                <?php foreach ($bhws as $b): ?>
                                    <option value="<?= $b['id'] ?>"><?= e($b['name']) ?> (<?= e($b['purok'] ?: 'No primary zone') ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="form-label fw-bold text-dark mb-1">Target Zone / Sitio *</label>
                            <select name="purok" required class="form-select form-select-sm">
                                <option value="">-- Choose Zone --</option>
                                <?php foreach ($zones as $z): ?>
                                    <option value="<?= e($z) ?>"><?= e($z) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="form-label fw-bold text-dark mb-1">Effective Deployment Date *</label>
                            <input type="date" name="assigned_date" value="<?= date('Y-m-d') ?>" required class="form-control form-control-sm">
                        </div>

                        <div>
                            <label class="form-label fw-bold text-dark mb-1">Deployment Scope / Notes</label>
                            <textarea name="notes" rows="2" placeholder="e.g. Primary care monitoring for Sitio Turil households..." class="form-control form-control-sm"></textarea>
                        </div>

                        <button type="submit" class="btn btn-lgu w-100 py-2 d-flex align-items-center justify-content-center gap-1.5 font-bold">
                            <i class="fa-solid fa-map-pin"></i>
                            <span>Confirm Sector Assignment</span>
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL: DEPLOY BHW TO ZONE (MODULAR)        -->
<!-- ========================================== -->
<?php if ($canManage): ?>
<div class="modal fade" id="assignBhwModal" tabindex="-1" aria-labelledby="assignBhwModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-2xl overflow-hidden">
            <div class="modal-header bg-emerald-800 text-white p-3">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa-solid fa-user-tag text-emerald-400 fs-5"></i>
                    <div>
                        <h6 class="modal-title fw-bold mb-0" id="assignBhwModalLabel">Deploy BHW to Official Sitio</h6>
                        <span class="text-white/80" style="font-size: 0.7rem;">Zone & Field Coverage Assignment</span>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form method="POST" action="<?= base_url('assignments/store.php') ?>" class="p-4 text-xs">
                <?= csrf_field() ?>
                
                <div class="space-y-3">
                    <div>
                        <label class="form-label fw-bold text-dark">Barangay Health Worker *</label>
                        <select name="user_id" required class="form-select">
                            <option value="">-- Choose BHW --</option>
                            <?php foreach ($bhws as $b): ?>
                                <option value="<?= $b['id'] ?>"><?= e($b['name']) ?> (<?= e($b['purok'] ?: 'No primary zone') ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="form-label fw-bold text-dark">Assigned Zone / Sitio *</label>
                        <select name="purok" required class="form-select">
                            <option value="">-- Choose Zone --</option>
                            <?php foreach ($zones as $z): ?>
                                <option value="<?= e($z) ?>"><?= e($z) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="form-label fw-bold text-dark">Deployment Date *</label>
                        <input type="date" name="assigned_date" value="<?= date('Y-m-d') ?>" required class="form-control">
                    </div>

                    <div>
                        <label class="form-label fw-bold text-dark">Deployment Scope / Instructions</label>
                        <textarea name="notes" rows="2" placeholder="e.g. Primary care coverage for households in this sector..." class="form-control"></textarea>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                    <button type="button" class="btn btn-light px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-lgu px-4">
                        <i class="fa-solid fa-map-pin me-1"></i> Deploy Worker
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
