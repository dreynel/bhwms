<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

// Authorization: Admin & Secretary / Health Officer only (compliance with RA 10173 Data Privacy Act)
if (!has_role(['admin', 'secretary', 'health_officer'])) {
    set_flash('error', 'Access restricted to authorized Administrative Privacy Officers.');
    redirect('index.php');
}

define('PAGE_TITLE', 'Data Privacy Audit Logs');
define('ACTIVE_NAV', 'audit_logs');

$pdo = get_db_connection();

// Filters
$userFilter = (int)($_GET['user_id'] ?? 0);
$actionFilter = trim($_GET['action_type'] ?? '');
$moduleFilter = trim($_GET['module'] ?? '');
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');

$sql = "
    SELECT a.*, u.name AS actor_name, u.role AS actor_role
    FROM audit_logs a
    LEFT JOIN users u ON a.user_id = u.id
    WHERE 1=1
";
$params = [];

if ($userFilter > 0) {
    $sql .= " AND a.user_id = :user_id";
    $params['user_id'] = $userFilter;
}

if ($actionFilter !== '') {
    $sql .= " AND a.action = :action";
    $params['action'] = $actionFilter;
}

if ($moduleFilter !== '') {
    $sql .= " AND a.module = :module";
    $params['module'] = $moduleFilter;
}

if ($dateFrom !== '') {
    $sql .= " AND a.created_at >= :date_from";
    $params['date_from'] = $dateFrom . ' 00:00:00';
}

if ($dateTo !== '') {
    $sql .= " AND a.created_at <= :date_to";
    $params['date_to'] = $dateTo . ' 23:59:59';
}

$sql .= " ORDER BY a.created_at DESC LIMIT 300";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Lists for filter
$users = $pdo->query("SELECT id, name, role FROM users ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$modules = $pdo->query("SELECT DISTINCT module FROM audit_logs ORDER BY module")->fetchAll(PDO::FETCH_COLUMN);
$actions = $pdo->query("SELECT DISTINCT action FROM audit_logs ORDER BY action")->fetchAll(PDO::FETCH_COLUMN);

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-4">
    <!-- Header Banner -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 text-xs font-semibold text-blue-700 uppercase tracking-wide mb-1">
                <i class="fa-solid fa-user-shield text-blue-600"></i>
                <span>Republic Act 10173 &bull; Data Privacy Compliance</span>
            </div>
            <h1 class="h4 font-bold text-slate-900 mb-0">System Security & Audit Trail</h1>
            <p class="text-xs text-slate-500 mb-0 mt-1">
                Immutable operational log tracking resident record accesses, data modifications, medical dispensations, and account activities.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <span class="badge bg-emerald-100 text-emerald-800 border border-emerald-200 p-2 text-xs flex items-center gap-1.5 font-mono">
                <i class="fa-solid fa-lock text-emerald-600"></i>
                <span>Audit Trail Active</span>
            </span>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-xl border border-slate-200 p-3 sm:p-4 shadow-sm">
        <form method="GET" action="<?= base_url('admin/audit_logs.php') ?>" class="row g-2 align-items-center">
            <div class="col-12 col-sm-3 col-lg-2">
                <label class="text-[11px] font-bold text-slate-500 uppercase">User / Actor</label>
                <select name="user_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="0">All Personnel</option>
                    <?php foreach ($users as $u): ?>
                        <option value="<?= $u['id'] ?>" <?= $userFilter == $u['id'] ? 'selected' : '' ?>>
                            <?= e($u['name']) ?> (<?= strtoupper($u['role']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-6 col-sm-3 col-lg-2">
                <label class="text-[11px] font-bold text-slate-500 uppercase">Module</label>
                <select name="module" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All Modules</option>
                    <?php foreach ($modules as $m): ?>
                        <option value="<?= e($m) ?>" <?= $moduleFilter === $m ? 'selected' : '' ?>><?= strtoupper(e($m)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-6 col-sm-3 col-lg-2">
                <label class="text-[11px] font-bold text-slate-500 uppercase">Action</label>
                <select name="action_type" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All Actions</option>
                    <?php foreach ($actions as $a): ?>
                        <option value="<?= e($a) ?>" <?= $actionFilter === $a ? 'selected' : '' ?>><?= e($a) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-6 col-sm-3 col-lg-2">
                <label class="text-[11px] font-bold text-slate-500 uppercase">From Date</label>
                <input type="date" name="date_from" value="<?= e($dateFrom) ?>" class="form-control form-control-sm">
            </div>

            <div class="col-6 col-sm-3 col-lg-2">
                <label class="text-[11px] font-bold text-slate-500 uppercase">To Date</label>
                <input type="date" name="date_to" value="<?= e($dateTo) ?>" class="form-control form-control-sm">
            </div>

            <div class="col-12 col-lg-2 d-flex gap-2 align-self-end">
                <button type="submit" class="btn btn-sm btn-primary w-100"><i class="fa-solid fa-filter me-1"></i> Filter</button>
                <a href="<?= base_url('admin/audit_logs.php') ?>" class="btn btn-sm btn-outline-secondary" title="Reset Filters" aria-label="Reset Filters"><i class="fa-solid fa-rotate-left"></i></a>
            </div>
        </form>
    </div>

    <!-- Logs Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <span class="text-xs font-bold text-slate-700 uppercase tracking-wider">
                <i class="fa-solid fa-fingerprint me-1 text-slate-500"></i> Event Audit Trail (<?= count($logs) ?> records)
            </span>
            <span class="text-[11px] text-slate-500">
                Logged with client IP and exact timestamp
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 text-xs">
                <thead class="bg-slate-50 text-slate-600 font-semibold uppercase text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-2.5 px-3">Timestamp</th>
                        <th class="py-2.5 px-3">Actor & Role</th>
                        <th class="py-2.5 px-3">Action</th>
                        <th class="py-2.5 px-3">Module & Record</th>
                        <th class="py-2.5 px-3">Activity Details</th>
                        <th class="py-2.5 px-3">IP Address</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400">
                                <i class="fa-solid fa-shield-halved text-3xl mb-2 text-slate-300 d-block"></i>
                                No audit events found matching the filters.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): 
                            $act = $log['action'] ?? '';
                            if (strpos($act, 'CREATE') !== false) {
                                $badgeColor = 'bg-emerald-100 text-emerald-800 border-emerald-300';
                            } elseif (strpos($act, 'DELETE') !== false) {
                                $badgeColor = 'bg-rose-100 text-rose-800 border-rose-300';
                            } elseif (strpos($act, 'UPDATE') !== false) {
                                $badgeColor = 'bg-blue-100 text-blue-800 border-blue-300';
                            } elseif (strpos($act, 'LOGIN') !== false) {
                                $badgeColor = 'bg-indigo-100 text-indigo-800 border-indigo-300';
                            } elseif (strpos($act, 'DISPENSE') !== false) {
                                $badgeColor = 'bg-amber-100 text-amber-800 border-amber-300';
                            } else {
                                $badgeColor = 'bg-slate-100 text-slate-700 border-slate-300';
                            }
                        ?>
                            <tr>
                                <td class="px-3 py-2.5 whitespace-nowrap font-mono text-[11px] text-slate-600">
                                    <?= date('Y-m-d H:i:s', strtotime($log['created_at'])) ?>
                                </td>
                                <td class="px-3 py-2.5 whitespace-nowrap">
                                    <div class="font-bold text-slate-800"><?= e($log['actor_name'] ?? 'System / Anonymous') ?></div>
                                    <div class="text-[10px] text-slate-400 uppercase font-semibold">
                                        <?= strtoupper(e($log['user_role'] ?? 'guest')) ?>
                                    </div>
                                </td>
                                <td class="px-3 py-2.5 whitespace-nowrap">
                                    <span class="badge border <?= $badgeColor ?> font-mono text-[10px] uppercase px-2 py-0.5">
                                        <?= e($log['action']) ?>
                                    </span>
                                </td>
                                <td class="px-3 py-2.5 whitespace-nowrap">
                                    <span class="font-bold uppercase text-slate-700"><?= e($log['module']) ?></span>
                                    <?php if ($log['record_id']): ?>
                                        <span class="text-slate-400 font-mono text-[11px]">#<?= e($log['record_id']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-3 py-2.5">
                                    <div class="text-slate-700 font-medium line-clamp-2"><?= e($log['details']) ?></div>
                                </td>
                                <td class="px-3 py-2.5 whitespace-nowrap font-mono text-[11px] text-slate-500">
                                    <?= e($log['ip_address'] ?? '127.0.0.1') ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

