<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

define('PAGE_TITLE', 'Follow-up Tasks & Referrals');
define('ACTIVE_NAV', 'tasks');

$pdo = get_db_connection();
$currentUser = current_user();

// Authorization: BHW, Admin, Secretary, Health Officer
if (!has_role(['admin', 'secretary', 'health_officer', 'bhw'])) {
    set_flash('error', 'Unauthorized access.');
    redirect('index.php');
}

// Handle Form Submissions (Create Task, Update Status)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = trim($_POST['action'] ?? '');
    
    // 1. Create New Task
    if ($action === 'create_task') {
        $residentId = !empty($_POST['resident_id']) ? (int)$_POST['resident_id'] : null;
        $householdId = !empty($_POST['household_id']) ? (int)$_POST['household_id'] : null;
        $assignedUserId = !empty($_POST['assigned_user_id']) ? (int)$_POST['assigned_user_id'] : (!empty($_POST['bhw_user_id']) ? (int)$_POST['bhw_user_id'] : $currentUser['id']);
        $taskType = trim($_POST['task_type'] ?? 'Routine Visit Follow-up');
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $priority = trim($_POST['priority'] ?? 'medium');
        $dueDate = trim($_POST['due_date'] ?? date('Y-m-d'));
        $scheduledTime = !empty($_POST['scheduled_time']) ? trim($_POST['scheduled_time']) : null;
        $referralFacility = !empty($_POST['referral_facility']) ? trim($_POST['referral_facility']) : null;
        $referralReason = !empty($_POST['referral_reason']) ? trim($_POST['referral_reason']) : null;

        if (!empty($scheduledTime)) {
            $description = trim($description . "
Target Time: " . $scheduledTime);
        }
        if (!empty($referralReason)) {
            $description = trim($description . "
Referral Reason: " . $referralReason);
        }

        // Auto-resolve household from resident if not provided
        if ($residentId && !$householdId) {
            $stmtRes = $pdo->prepare("SELECT household_id FROM residents WHERE id = :id");
            $stmtRes->execute(['id' => $residentId]);
            $householdId = $stmtRes->fetchColumn() ?: null;
        }

        if (empty($title)) {
            set_flash('error', 'Task title is required.');
        } else {
            $initialStatus = ($taskType === 'referral_followup' || !empty($referralFacility)) ? 'scheduled' : 'pending';
            
            $stmtInsert = $pdo->prepare("
                INSERT INTO followup_tasks (
                    resident_id, household_id, bhw_user_id, task_type, 
                    title, description, priority, due_date, 
                    status, referral_facility, created_at, updated_at
                ) VALUES (
                    :resident_id, :household_id, :bhw_user_id, :task_type,
                    :title, :description, :priority, :due_date,
                    :status, :referral_facility, NOW(), NOW()
                )
            ");
            $stmtInsert->execute([
                'resident_id' => $residentId,
                'household_id' => $householdId,
                'bhw_user_id' => $assignedUserId,
                'task_type' => $taskType,
                'title' => $title,
                'description' => $description,
                'priority' => $priority,
                'due_date' => $dueDate,
                'status' => $initialStatus,
                'referral_facility' => $referralFacility
            ]);

            $taskId = $pdo->lastInsertId();
            log_audit('CREATE_TASK', 'tasks', $taskId, "Created task: {$title} for user ID {$assignedUserId}");

            // Notify assigned user if different from creator
            if ($assignedUserId && $assignedUserId != $currentUser['id']) {
                create_notification(
                    $assignedUserId,
                    null,
                    "New Task Assigned: {$title}",
                    "You have been assigned a {$priority} priority {$taskType} task due on {$dueDate}.",
                    'task',
                    'tasks/index.php'
                );
            }

            set_flash('success', 'Follow-up task created successfully.');
            redirect('tasks/index.php');
        }
    }

    // 2. Update Task Status & Outcome
    if ($action === 'update_status') {
        $taskId = (int)($_POST['task_id'] ?? 0);
        $newStatus = trim($_POST['status'] ?? '');
        $outcomeNotes = trim($_POST['outcome_notes'] ?? '');
        $rescheduleDate = trim($_POST['reschedule_date'] ?? '');
        $referralFacility = trim($_POST['referral_facility'] ?? '');
        $referralReason = trim($_POST['referral_reason'] ?? '');

        $validStatuses = ['pending', 'scheduled', 'in_progress', 'completed', 'rescheduled', 'unable_to_contact', 'referred'];
        
        if ($taskId > 0 && in_array($newStatus, $validStatuses, true)) {
            $completedAt = ($newStatus === 'completed') ? date('Y-m-d H:i:s') : null;
            $dueDateUpdate = ($newStatus === 'rescheduled' && !empty($rescheduleDate)) ? $rescheduleDate : null;

            $updateSql = "
                UPDATE followup_tasks 
                SET status = :status, 
                    outcome_notes = CONCAT(COALESCE(outcome_notes, ''), :outcome_notes),
                    updated_at = NOW()
            ";
            $updateParams = [
                'status' => $newStatus,
                'outcome_notes' => "\n[" . date('Y-m-d H:i') . "] Status changed to " . strtoupper($newStatus) . ($outcomeNotes ? ": {$outcomeNotes}" : ''),
                'id' => $taskId
            ];

            if ($completedAt) {
                $updateSql .= ", completed_at = :completed_at";
                $updateParams['completed_at'] = $completedAt;
            }
            if ($dueDateUpdate) {
                $updateSql .= ", due_date = :due_date";
                $updateParams['due_date'] = $dueDateUpdate;
            }
            if (!empty($referralFacility)) {
                $updateSql .= ", referral_facility = :referral_facility";
                $updateParams['referral_facility'] = $referralFacility;
                if (!empty($referralReason)) {
                    $updateParams['outcome_notes'] .= "\nReferral Reason: " . $referralReason;
                }
            }

            $updateSql .= " WHERE id = :id";
            $stmtUpd = $pdo->prepare($updateSql);
            $stmtUpd->execute($updateParams);

            log_audit('UPDATE_TASK_STATUS', 'tasks', $taskId, "Task status changed to {$newStatus}");
            set_flash('success', "Task marked as " . ucwords(str_replace('_', ' ', $newStatus)) . ".");
            redirect('tasks/index.php');
        } else {
            set_flash('error', 'Invalid status update request.');
        }
    }
}

// Filtering
$statusFilter = trim($_GET['status'] ?? '');
$typeFilter = trim($_GET['task_type'] ?? '');
$priorityFilter = trim($_GET['priority'] ?? '');
$assignedFilter = (int)($_GET['assigned_to'] ?? 0);

// BHW Data Scoping: if user is BHW, scope to their assigned tasks or assigned puroks
$isBhw = has_role('bhw') && !has_role(['admin', 'secretary', 'health_officer']);
$assignedZones = $isBhw ? get_bhw_assigned_zones($currentUser['id']) : [];

$sql = "
    SELECT t.*, 
           r.first_name, r.last_name, r.resident_code, r.contact_number AS resident_phone,
           h.household_number, h.purok,
           u.name AS assigned_worker_name
    FROM followup_tasks t
    LEFT JOIN residents r ON t.resident_id = r.id
    LEFT JOIN households h ON t.household_id = h.id
    LEFT JOIN users u ON t.bhw_user_id = u.id
    WHERE 1=1
";
$params = [];

if ($isBhw) {
    if (!empty($assignedZones)) {
        $inPlaceholders = implode(',', array_fill(0, count($assignedZones), '?'));
        $sql .= " AND (t.bhw_user_id = ? OR h.purok IN ($inPlaceholders) OR t.bhw_user_id IS NULL)";
        $params[] = $currentUser['id'];
        foreach ($assignedZones as $z) {
            $params[] = $z;
        }
    } else {
        $sql .= " AND (t.bhw_user_id = ? OR t.bhw_user_id IS NULL)";
        $params[] = $currentUser['id'];
    }
}

if ($statusFilter !== '') {
    $sql .= " AND t.status = ?";
    $params[] = $statusFilter;
}

if ($typeFilter !== '') {
    $sql .= " AND t.task_type = ?";
    $params[] = $typeFilter;
}

if ($priorityFilter !== '') {
    $sql .= " AND t.priority = ?";
    $params[] = $priorityFilter;
}

if ($assignedFilter > 0) {
    $sql .= " AND t.bhw_user_id = ?";
    $params[] = $assignedFilter;
}

$sql .= " ORDER BY 
    CASE t.priority 
        WHEN 'urgent' THEN 1 
        WHEN 'high' THEN 2 
        WHEN 'medium' THEN 3 
        WHEN 'low' THEN 4 
    END ASC,
    t.due_date ASC, 
    t.id DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Metrics
$countTotal = (int)$pdo->query("SELECT COUNT(*) FROM followup_tasks")->fetchColumn();
$countPending = (int)$pdo->query("SELECT COUNT(*) FROM followup_tasks WHERE status IN ('pending', 'scheduled', 'in_progress')")->fetchColumn();
$countOverdue = (int)$pdo->query("SELECT COUNT(*) FROM followup_tasks WHERE status IN ('pending', 'scheduled', 'in_progress') AND due_date < CURDATE()")->fetchColumn();
$countReferrals = (int)$pdo->query("SELECT COUNT(*) FROM followup_tasks WHERE status = 'referred' OR task_type = 'referral_followup'")->fetchColumn();
$countCompleted = (int)$pdo->query("SELECT COUNT(*) FROM followup_tasks WHERE status = 'completed'")->fetchColumn();

// Helpers for options
$bhws = $pdo->query("SELECT id, name FROM users WHERE role IN ('bhw', 'secretary', 'health_officer') AND is_active = 1 ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$residents = $pdo->query("
    SELECT r.id, r.first_name, r.last_name, r.resident_code, h.household_number, h.purok 
    FROM residents r 
    LEFT JOIN households h ON r.household_id = h.id 
    ORDER BY r.last_name, r.first_name
    LIMIT 200
")->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-4">
    <!-- Header Banner -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 text-xs font-semibold text-emerald-700 uppercase tracking-wide mb-1">
                <i class="fa-solid fa-list-check text-emerald-600"></i>
                <span>BHW Operations &bull; Continuum of Care</span>
            </div>
            <h1 class="h4 font-bold text-slate-900 mb-0">Follow-up Tasks & Clinical Referrals</h1>
            <p class="text-xs text-slate-500 mb-0 mt-1">
                Manage proactive resident follow-ups for maternal-child care, immunization tracking, hypertension/diabetes monitoring, and RHU clinic referrals.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-lgu shadow-sm d-flex align-items-center gap-1.5" data-bs-toggle="modal" data-bs-target="#addTaskModal">
                <i class="fa-solid fa-plus-circle"></i>
                <span>Create Follow-up Task</span>
            </button>
            <a href="<?= base_url('visits/index.php') ?>" class="btn btn-outline-secondary d-flex align-items-center gap-1.5">
                <i class="fa-solid fa-calendar-days text-emerald-700"></i>
                <span>Visits Calendar</span>
            </a>
        </div>
    </div>

    <!-- Quick Metric Counters -->
    <div class="row g-2 g-md-3">
        <div class="col-6 col-md-2">
            <a href="<?= base_url('tasks/index.php') ?>" class="bg-white p-3 rounded-xl border <?= (empty($statusFilter) && empty($typeFilter) && empty($priorityFilter)) ? 'border-emerald-600 ring-2 ring-emerald-600/20' : 'border-slate-200' ?> shadow-sm d-block text-decoration-none">
                <span class="text-muted text-[11px] d-block fw-semibold uppercase">Total Tasks</span>
                <h4 class="font-bold text-slate-900 mb-0"><?= $countTotal ?></h4>
                <span class="text-[10px] text-muted">All active & past</span>
            </a>
        </div>
        <div class="col-6 col-md-2">
            <a href="<?= base_url('tasks/index.php?status=pending') ?>" class="bg-white p-3 rounded-xl border <?= $statusFilter === 'pending' ? 'border-amber-500 ring-2 ring-amber-500/20' : 'border-slate-200' ?> shadow-sm d-block text-decoration-none">
                <span class="text-amber-600 text-[11px] d-block fw-semibold uppercase"><i class="fa-solid fa-clock me-1"></i> Pending</span>
                <h4 class="font-bold text-slate-900 mb-0"><?= $countPending ?></h4>
                <span class="text-[10px] text-amber-600 fw-semibold">Action required</span>
            </a>
        </div>
        <div class="col-6 col-md-2">
            <a href="<?= base_url('tasks/index.php?status=pending&overdue=1') ?>" class="bg-white p-3 rounded-xl border <?= $countOverdue > 0 ? 'border-rose-400 bg-rose-50/30' : 'border-slate-200' ?> shadow-sm d-block text-decoration-none">
                <span class="text-rose-600 text-[11px] d-block fw-semibold uppercase"><i class="fa-solid fa-triangle-exclamation me-1"></i> Overdue</span>
                <h4 class="font-bold text-rose-700 mb-0"><?= $countOverdue ?></h4>
                <span class="text-[10px] text-rose-600 fw-semibold">Past target date</span>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="<?= base_url('tasks/index.php?status=referred') ?>" class="bg-white p-3 rounded-xl border <?= $statusFilter === 'referred' ? 'border-purple-500 ring-2 ring-purple-500/20' : 'border-slate-200' ?> shadow-sm d-block text-decoration-none">
                <span class="text-purple-600 text-[11px] d-block fw-semibold uppercase"><i class="fa-solid fa-hospital-user me-1"></i> Referrals</span>
                <h4 class="font-bold text-slate-900 mb-0"><?= $countReferrals ?></h4>
                <span class="text-[10px] text-purple-600 fw-semibold">Referred to RHU / Hospital</span>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="<?= base_url('tasks/index.php?status=completed') ?>" class="bg-white p-3 rounded-xl border <?= $statusFilter === 'completed' ? 'border-emerald-600 ring-2 ring-emerald-600/20' : 'border-slate-200' ?> shadow-sm d-block text-decoration-none">
                <span class="text-emerald-700 text-[11px] d-block fw-semibold uppercase"><i class="fa-solid fa-circle-check me-1"></i> Completed</span>
                <h4 class="font-bold text-emerald-800 mb-0"><?= $countCompleted ?></h4>
                <span class="text-[10px] text-emerald-700 fw-semibold">Accomplished care logs</span>
            </a>
        </div>
    </div>

    <!-- Filter & Search Bar -->
    <div class="bg-white rounded-xl border border-slate-200 p-3 sm:p-4 shadow-sm">
        <form method="GET" action="<?= base_url('tasks/index.php') ?>" class="row g-2 align-items-center">
            <div class="col-12 col-sm-3 col-lg-2">
                <label class="text-[11px] font-bold text-slate-500 uppercase">Status</label>
                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="scheduled" <?= $statusFilter === 'scheduled' ? 'selected' : '' ?>>Scheduled</option>
                    <option value="in_progress" <?= $statusFilter === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                    <option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>>Completed</option>
                    <option value="rescheduled" <?= $statusFilter === 'rescheduled' ? 'selected' : '' ?>>Rescheduled</option>
                    <option value="referred" <?= $statusFilter === 'referred' ? 'selected' : '' ?>>Referred</option>
                    <option value="unable_to_contact" <?= $statusFilter === 'unable_to_contact' ? 'selected' : '' ?>>Unable to Contact</option>
                </select>
            </div>

            <div class="col-12 col-sm-3 col-lg-3">
                <label class="text-[11px] font-bold text-slate-500 uppercase">Task Category</label>
                <select name="task_type" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All Care Types</option>
                    <option value="prenatal" <?= $typeFilter === 'prenatal' ? 'selected' : '' ?>>Prenatal Checkup Follow-up</option>
                    <option value="postpartum" <?= $typeFilter === 'postpartum' ? 'selected' : '' ?>>Postpartum / Newborn Visit</option>
                    <option value="immunization" <?= $typeFilter === 'immunization' ? 'selected' : '' ?>>EPI Child Immunization Catch-up</option>
                    <option value="tb_dots" <?= $typeFilter === 'tb_dots' ? 'selected' : '' ?>>TB-DOTS Medication Compliance</option>
                    <option value="hypertension" <?= $typeFilter === 'hypertension' ? 'selected' : '' ?>>Hypertension BP Monitoring</option>
                    <option value="diabetes" <?= $typeFilter === 'diabetes' ? 'selected' : '' ?>>Diabetes Care & Maintenance</option>
                    <option value="senior_care" <?= $typeFilter === 'senior_care' ? 'selected' : '' ?>>Senior Citizen Wellness</option>
                    <option value="malnutrition" <?= $typeFilter === 'malnutrition' ? 'selected' : '' ?>>Operation Timbang / Nutrition</option>
                    <option value="pwd_check" <?= $typeFilter === 'pwd_check' ? 'selected' : '' ?>>PWD Health Assessment</option>
                    <option value="referral_followup" <?= $typeFilter === 'referral_followup' ? 'selected' : '' ?>>RHU / Hospital Referral Follow-up</option>
                    <option value="general" <?= $typeFilter === 'general' ? 'selected' : '' ?>>General Household Follow-up</option>
                </select>
            </div>

            <div class="col-6 col-sm-3 col-lg-2">
                <label class="text-[11px] font-bold text-slate-500 uppercase">Priority</label>
                <select name="priority" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All Priorities</option>
                    <option value="urgent" <?= $priorityFilter === 'urgent' ? 'selected' : '' ?>>Urgent</option>
                    <option value="high" <?= $priorityFilter === 'high' ? 'selected' : '' ?>>High</option>
                    <option value="medium" <?= $priorityFilter === 'medium' ? 'selected' : '' ?>>Medium</option>
                    <option value="low" <?= $priorityFilter === 'low' ? 'selected' : '' ?>>Low</option>
                </select>
            </div>

            <?php if (!has_role('bhw') || has_role(['admin', 'secretary'])): ?>
            <div class="col-6 col-sm-3 col-lg-3">
                <label class="text-[11px] font-bold text-slate-500 uppercase">Assigned Worker</label>
                <select name="assigned_to" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="0">All Health Workers</option>
                    <?php foreach ($bhws as $b): ?>
                        <option value="<?= $b['id'] ?>" <?= $assignedFilter == $b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <div class="col-12 col-sm-12 col-lg-2 d-flex gap-2 align-self-end">
                <button type="submit" class="btn btn-sm btn-emerald w-100"><i class="fa-solid fa-filter me-1"></i> Filter</button>
                <a href="<?= base_url('tasks/index.php') ?>" class="btn btn-sm btn-outline-secondary" title="Reset Filters" aria-label="Reset Filters"><i class="fa-solid fa-rotate-left"></i></a>
            </div>
        </form>
    </div>

    <!-- Task List Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <span class="text-xs font-bold text-slate-700 uppercase tracking-wider">
                <i class="fa-solid fa-table-list me-1 text-slate-500"></i> Follow-up Task Register (<?= count($tasks) ?>)
            </span>
            <span class="text-[11px] text-slate-500">
                Sorted by priority & due date
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 text-xs">
                <thead class="bg-slate-50 text-slate-600 font-semibold uppercase text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-2.5 px-3">Priority / Type</th>
                        <th class="py-2.5 px-3">Task Title & Details</th>
                        <th class="py-2.5 px-3">Target Resident & Purok</th>
                        <th class="py-2.5 px-3">Assigned To</th>
                        <th class="py-2.5 px-3">Due Date</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                        <th class="py-2.5 px-3 text-end">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($tasks)): ?>
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400">
                                <i class="fa-regular fa-clipboard text-3xl mb-2 text-slate-300 d-block"></i>
                                No follow-up tasks found matching the criteria.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($tasks as $task): 
                            $isOverdue = in_array($task['status'], ['pending', 'scheduled', 'in_progress']) && strtotime($task['due_date']) < strtotime(date('Y-m-d'));
                            $isDueToday = $task['due_date'] === date('Y-m-d');
                            
                            $priorityColors = [
                                'urgent' => 'bg-rose-100 text-rose-800 border-rose-300',
                                'high' => 'bg-amber-100 text-amber-800 border-amber-300',
                                'medium' => 'bg-blue-100 text-blue-800 border-blue-300',
                            ];
                            $priorityBadge = $priorityColors[$task['priority']] ?? 'bg-slate-100 text-slate-700 border-slate-300';

                            $statusColors = [
                                'completed' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                                'in_progress' => 'bg-blue-100 text-blue-800 border-blue-300',
                                'scheduled' => 'bg-indigo-100 text-indigo-800 border-indigo-300',
                                'rescheduled' => 'bg-purple-100 text-purple-800 border-purple-300',
                                'referred' => 'bg-fuchsia-100 text-fuchsia-800 border-fuchsia-300',
                                'unable_to_contact' => 'bg-slate-200 text-slate-700 border-slate-300',
                            ];
                            $statusBadge = $statusColors[$task['status']] ?? 'bg-amber-100 text-amber-800 border-amber-300';
                        ?>
                            <tr class="<?= $isOverdue ? 'bg-rose-50/20' : '' ?>">
                                <td class="px-3 py-3 whitespace-nowrap">
                                    <span class="badge border <?= $priorityBadge ?> font-semibold uppercase text-[10px] px-2 py-0.5">
                                        <?= strtoupper($task['priority']) ?>
                                    </span>
                                    <div class="text-[10px] text-slate-500 font-medium mt-1">
                                        <?= ucwords(str_replace('_', ' ', $task['task_type'])) ?>
                                    </div>
                                </td>
                                <td class="px-3 py-3">
                                    <div class="font-bold text-slate-900"><?= e($task['title']) ?></div>
                                    <?php if (!empty($task['description'])): ?>
                                        <div class="text-[11px] text-slate-500 line-clamp-1"><?= e($task['description']) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($task['referral_facility'])): ?>
                                        <div class="mt-1 text-[11px] text-purple-700 font-medium">
                                            <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Facility: <strong><?= e($task['referral_facility']) ?></strong>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($task['outcome_notes'])): ?>
                                        <div class="mt-1 text-[10px] text-emerald-800 bg-emerald-50/60 p-1 rounded border border-emerald-200 font-mono">
                                            <?= nl2br(e(trim($task['outcome_notes']))) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap">
                                    <?php if ($task['resident_id']): ?>
                                        <div class="font-bold text-slate-800"><?= e($task['last_name'] . ', ' . $task['first_name']) ?></div>
                                        <div class="text-[11px] text-slate-500">
                                            <span>HH #<?= e($task['household_number'] ?? 'N/A') ?></span> &bull; 
                                            <span class="text-emerald-700 font-medium"><?= e($task['purok'] ?? 'Barangay Pasil') ?></span>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-slate-400 italic">General / Unassigned Resident</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap">
                                    <div class="text-slate-800 font-medium">
                                        <i class="fa-solid fa-user-nurse text-emerald-600 me-1"></i>
                                        <?= e($task['assigned_worker_name'] ?? 'Unassigned') ?>
                                    </div>
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap">
                                    <div class="font-bold <?= $isOverdue ? 'text-rose-600' : ($isDueToday ? 'text-amber-600' : 'text-slate-800') ?>">
                                        <?= date('M d, Y', strtotime($task['due_date'])) ?>
                                    </div>
                                    <?php if ($isOverdue): ?>
                                        <span class="badge bg-rose-500 text-white text-[9px] uppercase px-1.5 py-0.2">OVERDUE</span>
                                    <?php elseif ($isDueToday): ?>
                                        <span class="badge bg-amber-500 text-white text-[9px] uppercase px-1.5 py-0.2">DUE TODAY</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-3 py-3 text-center whitespace-nowrap">
                                    <span class="badge border <?= $statusBadge ?> font-semibold uppercase text-[10px] px-2 py-1">
                                        <?= ucwords(str_replace('_', ' ', $task['status'])) ?>
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-end whitespace-nowrap">
                                    <button type="button" 
                                            class="btn btn-sm btn-outline-primary py-1 px-2 text-xs"
                                            onclick='openUpdateModal(<?= json_encode($task) ?>)'>
                                        <i class="fa-solid fa-pen-to-square me-1"></i> Update Status
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Create New Task -->
<div class="modal fade" id="addTaskModal" tabindex="-1" aria-labelledby="addTaskModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="<?= base_url('tasks/index.php') ?>" class="modal-content">
            <input type="hidden" name="action" value="create_task">
            <div class="modal-header bg-slate-50 border-b border-slate-200">
                <h5 class="modal-title font-bold text-slate-800 text-base" id="addTaskModalLabel">
                    <i class="fa-solid fa-plus-circle text-emerald-600 me-2"></i> Create Follow-up Task or Referral
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 space-y-3">
                <div class="row g-3">
                    <div class="col-12 col-md-8">
                        <label class="form-label text-xs font-bold uppercase text-slate-600">Task Title <span class="text-rose-500">*</span></label>
                        <input type="text" name="title" required placeholder="e.g. Conduct Prenatal Follow-up Visit & BP Check" class="form-control form-control-sm">
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label text-xs font-bold uppercase text-slate-600">Care Category <span class="text-rose-500">*</span></label>
                        <select name="task_type" id="task_type_select" required class="form-select form-select-sm" onchange="toggleReferralFields(this.value)">
                            <option value="prenatal">Prenatal Follow-up</option>
                            <option value="postpartum">Postpartum Care</option>
                            <option value="immunization">Child Immunization Catch-up</option>
                            <option value="tb_dots">TB-DOTS Compliance</option>
                            <option value="hypertension">Hypertension BP Check</option>
                            <option value="diabetes">Diabetes Care</option>
                            <option value="senior_care">Senior Citizen Wellness</option>
                            <option value="malnutrition">Malnutrition Monitoring</option>
                            <option value="pwd_check">PWD Health Check</option>
                            <option value="referral_followup">RHU / Hospital Referral</option>
                            <option value="general">General Task</option>
                        </select>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label text-xs font-bold uppercase text-slate-600">Target Resident</label>
                        <select name="resident_id" class="form-select form-select-sm">
                            <option value="">-- Optional / General Barangay Activity --</option>
                            <?php foreach ($residents as $r): ?>
                                <option value="<?= $r['id'] ?>">
                                    <?= e($r['last_name'] . ', ' . $r['first_name']) ?> (<?= e($r['purok'] ?? 'Purok') ?> - HH #<?= e($r['household_number'] ?? 'N/A') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label text-xs font-bold uppercase text-slate-600">Assigned Health Worker</label>
                        <select name="assigned_user_id" class="form-select form-select-sm">
                            <?php foreach ($bhws as $b): ?>
                                <option value="<?= $b['id'] ?>" <?= $b['id'] == $currentUser['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label text-xs font-bold uppercase text-slate-600">Target Due Date <span class="text-rose-500">*</span></label>
                        <input type="date" name="due_date" required value="<?= date('Y-m-d') ?>" class="form-control form-control-sm">
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label text-xs font-bold uppercase text-slate-600">Target Time (Optional)</label>
                        <input type="time" name="scheduled_time" class="form-control form-control-sm">
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label text-xs font-bold uppercase text-slate-600">Priority Level <span class="text-rose-500">*</span></label>
                        <select name="priority" required class="form-select form-select-sm">
                            <option value="low">Low</option>
                            <option value="medium" selected>Medium</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label text-xs font-bold uppercase text-slate-600">Instructions / Clinical Description</label>
                        <textarea name="description" rows="2" placeholder="Specific notes, medications to inspect, warning signs to watch for..." class="form-control form-control-sm"></textarea>
                    </div>

                    <!-- Referral Specific Fields -->
                    <div id="referralFields" class="col-12 border-t border-slate-200 pt-3" style="display: none;">
                        <div class="p-3 bg-purple-50 rounded-xl border border-purple-200 space-y-2">
                            <h6 class="text-xs font-bold text-purple-900 mb-2 uppercase">
                                <i class="fa-solid fa-hospital me-1"></i> Clinical Referral Information (RHU / Hospital)
                            </h6>
                            <div class="row g-2">
                                <div class="col-12 col-md-6">
                                    <label class="form-label text-[11px] font-bold uppercase text-purple-800">Referral Facility</label>
                                    <input type="text" name="referral_facility" placeholder="e.g. New Lucena Rural Health Unit / Iloilo Provincial Hospital" class="form-control form-control-sm">
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label text-[11px] font-bold uppercase text-purple-800">Reason for Referral</label>
                                    <input type="text" name="referral_reason" placeholder="e.g. Elevated BP (160/100), Persistent cough > 2 weeks" class="form-control form-control-sm">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-slate-50 border-t border-slate-200">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-emerald font-semibold px-4"><i class="fa-solid fa-save me-1"></i> Save Task</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Update Task Status & Record Outcome -->
<div class="modal fade" id="updateStatusModal" tabindex="-1" aria-labelledby="updateStatusModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="<?= base_url('tasks/index.php') ?>" class="modal-content">
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="task_id" id="modal_task_id">
            
            <div class="modal-header bg-slate-50 border-b border-slate-200">
                <h5 class="modal-title font-bold text-slate-800 text-sm" id="updateStatusModalLabel">
                    <i class="fa-solid fa-clipboard-check text-emerald-600 me-2"></i> Update Task Status & Outcome
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 space-y-3">
                <div>
                    <h6 class="font-bold text-slate-900 mb-0" id="modal_task_title"></h6>
                    <p class="text-xs text-slate-500 mb-0 mt-0.5" id="modal_task_sub"></p>
                </div>

                <div>
                    <label class="form-label text-xs font-bold uppercase text-slate-600">New Status <span class="text-rose-500">*</span></label>
                    <select name="status" id="modal_status_select" required class="form-select form-select-sm" onchange="handleStatusChange(this.value)">
                        <option value="pending">Pending</option>
                        <option value="scheduled">Scheduled</option>
                        <option value="in_progress">In Progress</option>
                        <option value="completed">Completed / Care Provided</option>
                        <option value="rescheduled">Rescheduled</option>
                        <option value="referred">Referred to Clinic / RHU</option>
                        <option value="unable_to_contact">Unable to Contact / Not at Home</option>
                    </select>
                </div>

                <!-- Reschedule Date Input -->
                <div id="rescheduleField" style="display: none;">
                    <label class="form-label text-xs font-bold uppercase text-purple-700">New Target Due Date</label>
                    <input type="date" name="reschedule_date" value="<?= date('Y-m-d', strtotime('+3 days')) ?>" class="form-control form-control-sm">
                </div>

                <!-- Referral Fields -->
                <div id="modalReferralFields" style="display: none;" class="p-3 bg-purple-50 rounded border border-purple-200 space-y-2">
                    <label class="form-label text-[11px] font-bold uppercase text-purple-900">Referral Destination & Notes</label>
                    <input type="text" name="referral_facility" id="modal_referral_facility" placeholder="Facility (e.g. New Lucena RHU)" class="form-control form-control-sm mb-2">
                    <input type="text" name="referral_reason" id="modal_referral_reason" placeholder="Reason for referral" class="form-control form-control-sm">
                </div>

                <div>
                    <label class="form-label text-xs font-bold uppercase text-slate-600">Outcome Notes / Findings</label>
                    <textarea name="outcome_notes" rows="3" placeholder="e.g. Resident was visited, BP measured 120/80. Vitamins provided. Next visit scheduled next month." class="form-control form-control-sm"></textarea>
                </div>
            </div>
            <div class="modal-footer bg-slate-50 border-t border-slate-200">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary font-semibold px-4"><i class="fa-solid fa-check me-1"></i> Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleReferralFields(val) {
    const el = document.getElementById('referralFields');
    if (val === 'referral_followup') {
        el.style.display = 'block';
    } else {
        el.style.display = 'none';
    }
}

function handleStatusChange(val) {
    const resched = document.getElementById('rescheduleField');
    const ref = document.getElementById('modalReferralFields');
    
    if (val === 'rescheduled') {
        resched.style.display = 'block';
    } else {
        resched.style.display = 'none';
    }

    if (val === 'referred') {
        ref.style.display = 'block';
    } else {
        ref.style.display = 'none';
    }
}

function openUpdateModal(task) {
    document.getElementById('modal_task_id').value = task.id;
    document.getElementById('modal_task_title').textContent = task.title;
    document.getElementById('modal_task_sub').textContent = 'Due: ' + task.due_date + ' • Type: ' + task.task_type;
    document.getElementById('modal_status_select').value = task.status;
    document.getElementById('modal_referral_facility').value = task.referral_facility || '';
    document.getElementById('modal_referral_reason').value = task.referral_reason || '';
    
    handleStatusChange(task.status);
    new bootstrap.Modal(document.getElementById('updateStatusModal')).show();
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

