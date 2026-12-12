<?php
/**
 * Resident Service Inquiries & Home Visit Requests Manager
 * BHWMS - Barangay Health Worker Management System
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/mailer.php';
require_login();

define('PAGE_TITLE', 'Resident Health Inquiries & Requests');
define('ACTIVE_NAV', 'services');

$pdo = get_db_connection();
$currentUser = current_user();
$zones = get_zones();

$isStaff = has_role(['admin', 'captain', 'secretary', 'supervisor', 'health_officer', 'bhw']);
$isResident = has_role('resident');

// Handle status updates from staff
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isStaff) {
    if (!verify_csrf()) {
        set_flash('error', 'Security session expired. Please try again.');
        redirect('services/inquiries.php');
    }

    $reqId = (int)($_POST['id'] ?? 0);
    $newStatus = trim($_POST['status'] ?? 'scheduled');
    $assignedBhw = !empty($_POST['assigned_bhw_user_id']) ? (int)$_POST['assigned_bhw_user_id'] : null;
    $notes = trim($_POST['response_notes'] ?? '');

    // Fetch existing request details for notification & email
    $stmtReq = $pdo->prepare("
        SELECT r.*, u.email AS resident_email, u.name AS resident_account_name,
               bhw.name AS bhw_name, bhw.phone_number AS bhw_phone
        FROM service_requests r
        LEFT JOIN users u ON r.resident_user_id = u.id
        LEFT JOIN users bhw ON COALESCE(?, r.assigned_bhw_user_id) = bhw.id
        WHERE r.id = ?
    ");
    $stmtReq->execute([$assignedBhw, $reqId]);
    $existingReq = $stmtReq->fetch(PDO::FETCH_ASSOC);

    if ($existingReq) {
        $upd = $pdo->prepare("
            UPDATE service_requests 
            SET status = ?, 
                assigned_bhw_user_id = COALESCE(?, assigned_bhw_user_id), 
                response_notes = ?, 
                updated_at = NOW()
            WHERE id = ?
        ");
        $upd->execute([$newStatus, $assignedBhw, $notes, $reqId]);

        // Audit log
        log_audit('UPDATE_SERVICE_REQUEST', 'services', (string)$reqId, "Updated request #{$reqId} status to {$newStatus}");

        // In-app Notification for resident
        if (!empty($existingReq['resident_user_id'])) {
            $statusLabel = ucfirst($newStatus);
            if ($newStatus === 'scheduled') $statusLabel = 'Scheduled for Home Visit';
            if ($newStatus === 'completed') $statusLabel = 'Completed';
            
            create_notification(
                (int)$existingReq['resident_user_id'],
                null,
                "Health Request #{$reqId} Updated",
                "Your request for '{$existingReq['request_type']}' is now {$statusLabel}. Staff notes: " . ($notes ?: 'Check details in your portal.'),
                'appointment',
                'portal_resident.php'
            );
        }

        // Brevo Email notification to resident if email is available
        $emailRecipient = $existingReq['resident_email'] ?? '';
        if (empty($emailRecipient) && !empty($existingReq['contact_number'])) {
            $stmtUserPhone = $pdo->prepare("SELECT email FROM users WHERE phone_number = ? AND email IS NOT NULL AND email != '' LIMIT 1");
            $stmtUserPhone->execute([$existingReq['contact_number']]);
            $emailRecipient = $stmtUserPhone->fetchColumn() ?: '';
        }

        if (!empty($emailRecipient)) {
            $reqPayload = array_merge($existingReq, [
                'status' => $newStatus,
                'response_notes' => $notes,
                'bhw_name' => $existingReq['bhw_name'] ?? 'Barangay Pasil Health Station Staff',
                'bhw_phone' => $existingReq['bhw_phone'] ?? ''
            ]);
            send_service_request_status_email($emailRecipient, $existingReq['resident_name'], $reqPayload);
        }

        set_flash('success', "Resident request #{$reqId} status successfully updated to " . ucfirst($newStatus) . ".");
    } else {
        set_flash('error', 'Request record not found.');
    }

    redirect('services/inquiries.php');
}

// Fetch requests
$statusFilter = trim($_GET['status'] ?? '');
$sql = "SELECT r.*, u.name AS bhw_name, u.phone_number AS bhw_phone, s.title AS service_title
        FROM service_requests r
        LEFT JOIN users u ON r.assigned_bhw_user_id = u.id
        LEFT JOIN health_services s ON r.service_id = s.id
        WHERE 1=1";
$params = [];

if ($isResident) {
    $sql .= " AND r.resident_user_id = :uid";
    $params['uid'] = $currentUser['id'];
} elseif ($currentUser['role'] === 'bhw' && !empty($currentUser['purok'])) {
    // Show requests in their assigned purok or assigned to them directly
    $sql .= " AND (r.assigned_bhw_user_id = :uid OR r.purok = :purok)";
    $params['uid'] = $currentUser['id'];
    $params['purok'] = $currentUser['purok'];
}

if (!empty($statusFilter)) {
    if ($statusFilter === 'scheduled') {
        $sql .= " AND r.status IN ('scheduled', 'confirmed')";
    } else {
        $sql .= " AND r.status = :st";
        $params['st'] = $statusFilter;
    }
}

$sql .= " ORDER BY r.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Active BHWs for assignment dropdown
$bhws = $pdo->query("SELECT id, name, purok FROM users WHERE role = 'bhw' AND is_active = 1 ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 sm:p-6 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2 text-xs font-semibold text-emerald-700 uppercase tracking-wide mb-1">
                <i class="fa-solid fa-inbox text-emerald-600"></i>
                <span>Barangay Health Station &bull; Resident Inquiries Desk</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900">
                <?= $isResident ? 'My Health Assistance Requests' : 'Resident Health Requests & Inquiries' ?>
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                <?= $isResident 
                    ? 'Track the status of your home visit requests and health inquiries submitted to your assigned BHW.' 
                    : 'Review and dispatch home visits, vital signs checkups, and health assistance requests from residents.' ?>
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="<?= base_url('services/index.php') ?>" class="px-3.5 py-2 rounded-lg bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 font-semibold text-xs shadow-sm flex items-center space-x-1.5 transition">
                <i class="fa-solid fa-notes-medical text-emerald-700"></i>
                <span>Health Services Offered</span>
            </a>
            <a href="<?= base_url('services/request.php') ?>" class="px-3.5 py-2 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white font-semibold text-xs shadow-sm flex items-center space-x-1.5 transition">
                <i class="fa-solid fa-plus"></i>
                <span>New Request</span>
            </a>
        </div>
    </div>

    <!-- Status Filters -->
    <div class="flex flex-wrap items-center gap-2">
        <a href="<?= base_url('services/inquiries.php') ?>" class="btn btn-sm <?= empty($statusFilter) ? 'btn-lgu' : 'btn-outline-secondary' ?> rounded-pill px-3 py-1 font-semibold" style="font-size: 0.75rem;">
            All Requests (<?= count($requests) ?>)
        </a>
        <a href="<?= base_url('services/inquiries.php?status=pending') ?>" class="btn btn-sm <?= $statusFilter === 'pending' ? 'btn-lgu' : 'btn-outline-secondary' ?> rounded-pill px-3 py-1 font-semibold" style="font-size: 0.75rem;">
            Pending Action
        </a>
        <a href="<?= base_url('services/inquiries.php?status=scheduled') ?>" class="btn btn-sm <?= $statusFilter === 'scheduled' ? 'btn-lgu' : 'btn-outline-secondary' ?> rounded-pill px-3 py-1 font-semibold" style="font-size: 0.75rem;">
            Scheduled Visits
        </a>
        <a href="<?= base_url('services/inquiries.php?status=completed') ?>" class="btn btn-sm <?= $statusFilter === 'completed' ? 'btn-lgu' : 'btn-outline-secondary' ?> rounded-pill px-3 py-1 font-semibold" style="font-size: 0.75rem;">
            Completed
        </a>
    </div>

    <!-- Requests Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-bold text-sm text-slate-900 flex items-center">
                <i class="fa-solid fa-clipboard-list text-emerald-700 me-2"></i>
                <span>Request Logs (<?= count($requests) ?>)</span>
            </h3>
        </div>

        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th class="ps-4">Resident Requester</th>
                        <th>Sitio / Zone</th>
                        <th>Request Type & Details</th>
                        <th>Preferred Date</th>
                        <th>Assigned BHW</th>
                        <th>Status</th>
                        <?php if ($isStaff): ?>
                            <th class="text-end pe-4">Action</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($requests)): ?>
                        <tr>
                            <td colspan="<?= $isStaff ? '7' : '6' ?>" class="text-center py-5 text-muted small">
                                <i class="fa-solid fa-inbox fs-3 d-block mb-2 text-slate-300"></i>
                                No resident assistance requests found in this category.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($requests as $r): ?>
                            <tr>
                                <td class="ps-4">
                                    <span class="fw-bold text-dark d-block"><?= e($r['resident_name']) ?></span>
                                    <span class="text-muted" style="font-size: 0.72rem;">
                                        <i class="fa-solid fa-phone me-1"></i><?= e($r['contact_number']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-emerald-50 text-emerald-800 border border-emerald-200 fw-bold">
                                        <i class="fa-solid fa-location-dot me-1"></i><?= e($r['purok']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="fw-bold text-slate-900 d-block"><?= e($r['request_type']) ?></span>
                                    <span class="text-secondary small d-block" style="max-width: 280px;"><?= e($r['description']) ?></span>
                                    <?php if (!empty($r['service_title'])): ?>
                                        <span class="badge bg-light text-muted border mt-1" style="font-size: 0.68rem;">
                                            Program: <?= e($r['service_title']) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted font-monospace small">
                                    <?= !empty($r['preferred_date']) ? date('M d, Y', strtotime($r['preferred_date'])) : 'As soon as possible' ?>
                                </td>
                                <td>
                                    <?php if (!empty($r['bhw_name'])): ?>
                                        <span class="fw-semibold text-slate-800 d-block"><?= e($r['bhw_name']) ?></span>
                                        <span class="text-muted" style="font-size: 0.7rem;"><?= e($r['bhw_phone'] ?: '') ?></span>
                                    <?php else: ?>
                                        <span class="text-danger small italic">Unassigned</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($r['status'] === 'pending'): ?>
                                        <span class="badge bg-warning text-dark border border-warning-subtle">Pending</span>
                                    <?php elseif (in_array($r['status'], ['scheduled', 'confirmed'])): ?>
                                        <span class="badge bg-info text-white">Scheduled</span>
                                    <?php elseif ($r['status'] === 'completed'): ?>
                                        <span class="badge bg-success text-white">Completed</span>
                                    <?php elseif ($r['status'] === 'cancelled'): ?>
                                        <span class="badge bg-secondary text-white">Cancelled</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary text-white"><?= ucfirst($r['status']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <?php if ($isStaff): ?>
                                    <td class="text-end pe-4">
                                        <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2.5" data-bs-toggle="modal" data-bs-target="#updateModal<?= $r['id'] ?>">
                                            Update
                                        </button>

                                        <!-- Update Modal -->
                                        <div class="modal fade text-start" id="updateModal<?= $r['id'] ?>" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
                                            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title fs-6 fw-bold">Update Request #<?= $r['id'] ?></h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <form method="POST" action="<?= base_url('services/inquiries.php') ?>">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                                        <div class="modal-body space-y-3 text-xs">
                                                            <div>
                                                                <label class="form-label fw-bold text-secondary mb-1">Status</label>
                                                                <select name="status" class="form-select">
                                                                    <option value="pending" <?= $r['status'] === 'pending' ? 'selected' : '' ?>>Pending Review</option>
                                                                    <option value="scheduled" <?= in_array($r['status'], ['scheduled', 'confirmed']) ? 'selected' : '' ?>>Scheduled for Home Visit</option>
                                                                    <option value="completed" <?= $r['status'] === 'completed' ? 'selected' : '' ?>>Completed / Visited</option>
                                                                    <option value="cancelled" <?= $r['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                                                </select>
                                                            </div>

                                                            <div>
                                                                <label class="form-label fw-bold text-secondary mb-1">Assigned BHW</label>
                                                                <select name="assigned_bhw_user_id" class="form-select">
                                                                    <option value="">-- Keep Current --</option>
                                                                    <?php foreach ($bhws as $b): ?>
                                                                        <option value="<?= $b['id'] ?>" <?= $r['assigned_bhw_user_id'] == $b['id'] ? 'selected' : '' ?>>
                                                                            <?= e($b['name']) ?> (<?= e($b['purok'] ?: 'All') ?>)
                                                                        </option>
                                                                    <?php endforeach; ?>
                                                                </select>
                                                            </div>

                                                            <div>
                                                                <label class="form-label fw-bold text-secondary mb-1">Response / Health Notes</label>
                                                                <textarea name="response_notes" rows="2" class="form-control" placeholder="e.g. Scheduled for Wednesday morning BP monitoring and meds delivery"><?= e($r['response_notes'] ?? '') ?></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
                                                            <button type="submit" class="btn btn-sm btn-lgu">Save Updates</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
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

<?php include __DIR__ . '/../includes/footer.php'; ?>
