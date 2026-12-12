<?php
/**
 * Resident Request for BHW Home Visit / Health Service Assistance
 * Primary Objective: Direct resident connection to health station
 * BHWMS - Barangay Health Worker Management System
 */
require_once __DIR__ . '/../includes/functions.php';
require_login();

if (!has_role('resident')) {
    set_flash('error', 'Only registered residents of Barangay Pasil can request health services or home visits.');
    redirect('services/index.php');
}

define('PAGE_TITLE', 'Request Health Assistance / Home Visit');
define('ACTIVE_NAV', 'services');

$pdo = get_db_connection();
$zones = get_zones();
$currentUser = current_user();
$error = '';

$serviceId = (int)($_GET['service_id'] ?? 0);
$selectedService = null;
if ($serviceId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM health_services WHERE id = ? LIMIT 1");
    $stmt->execute([$serviceId]);
    $selectedService = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Check if resident has an assigned BHW based on their purok
$residentPurok = $currentUser['purok'] ?? 'Zone 1 - Sitio Turil';
$stmtBhw = $pdo->prepare("
    SELECT u.id, u.name, u.phone_number, a.purok
    FROM bhw_assignments a
    JOIN users u ON a.user_id = u.id
    WHERE a.purok = ? AND a.status = 'active'
    LIMIT 1
");
$stmtBhw->execute([$residentPurok]);
$assignedBhw = $stmtBhw->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Security session expired. Please try again.';
    } else {
        $residentName = trim($_POST['resident_name'] ?? $currentUser['name']);
        $contactNumber = trim($_POST['contact_number'] ?? $currentUser['phone_number']);
        $purok = trim($_POST['purok'] ?? $residentPurok);
        $requestType = trim($_POST['request_type'] ?? 'BHW Home Visit');
        $description = trim($_POST['description'] ?? '');
        $preferredDate = trim($_POST['preferred_date'] ?? date('Y-m-d', strtotime('+1 day')));
        $srvId = !empty($_POST['service_id']) ? (int)$_POST['service_id'] : null;

        // Auto-assign to BHW of this zone
        $bhwUserId = $assignedBhw ? $assignedBhw['id'] : null;
        if (!$bhwUserId) {
            $stmtFallback = $pdo->prepare("SELECT user_id FROM bhw_assignments WHERE purok = ? LIMIT 1");
            $stmtFallback->execute([$purok]);
            $bhwUserId = $stmtFallback->fetchColumn() ?: 3; // Default to BHW 1
        }

        if (empty($residentName) || empty($contactNumber) || empty($description)) {
            $error = 'Please provide your name, contact number, and reason for the health visit request.';
        } else {
            $ins = $pdo->prepare("
                INSERT INTO service_requests (resident_user_id, service_id, resident_name, contact_number, purok, request_type, description, preferred_date, status, assigned_bhw_user_id, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, NOW())
            ");
            $ins->execute([
                $currentUser['id'], $srvId, $residentName, $contactNumber, $purok,
                $requestType, $description, $preferredDate, $bhwUserId
            ]);

            set_flash('success', 'Your health assistance request has been submitted to your assigned Barangay Health Worker! We will coordinate with you shortly.');
            redirect('services/inquiries.php');
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-3xl mx-auto space-y-6">
    <!-- Informative Header -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 sm:p-6 shadow-sm">
        <div class="flex items-center space-x-2 text-xs font-semibold text-emerald-700 uppercase tracking-wide mb-1">
            <i class="fa-solid fa-hand-holding-medical text-emerald-600"></i>
            <span>Barangay Health Station &bull; Resident Assistance Desk</span>
        </div>
        <h1 class="text-2xl font-bold text-slate-900">Request a Home Visit or Health Assistance</h1>
        <p class="text-xs text-slate-500 mt-1">
            Are you or a family member in need of blood pressure checkup, infant immunization guidance, maintenance medicine delivery, or prenatal checkup at home?
        </p>
    </div>

    <!-- Assigned BHW Callout Card -->
    <?php if ($assignedBhw): ?>
        <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-emerald-700 text-white flex items-center justify-center font-bold text-sm shadow-sm flex-shrink-0">
                    <i class="fa-solid fa-user-nurse"></i>
                </div>
                <div>
                    <span class="text-[10px] text-emerald-800 font-bold uppercase tracking-wider block">Your Assigned Barangay Health Worker</span>
                    <span class="fw-bold text-slate-900 text-sm"><?= e($assignedBhw['name']) ?></span>
                    <span class="text-xs text-slate-600 ms-2">&bull; <i class="fa-solid fa-phone text-emerald-700 me-1"></i> <?= e($assignedBhw['phone_number'] ?: '(033) 540-1234') ?></span>
                </div>
            </div>
            <span class="badge bg-white text-emerald-800 border border-emerald-300 py-1.5 px-3">
                <i class="fa-solid fa-location-dot me-1"></i> <?= e($assignedBhw['purok']) ?>
            </span>
        </div>
    <?php endif; ?>

    <!-- Selected Service Bulletin if applicable -->
    <?php if ($selectedService): ?>
        <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-blue-600 text-white flex items-center justify-center text-sm flex-shrink-0">
                <i class="fa-solid fa-calendar-check"></i>
            </div>
            <div class="text-xs">
                <span class="text-blue-800 font-bold uppercase" style="font-size: 0.68rem;">Selected Program Inquiry:</span>
                <p class="font-bold text-slate-900 mb-0"><?= e($selectedService['title']) ?></p>
                <span class="text-slate-600">Event Date: <?= date('F d, Y', strtotime($selectedService['event_date'])) ?> &bull; Venue: <?= e($selectedService['venue']) ?></span>
            </div>
        </div>
    <?php endif; ?>

    <!-- Request Form -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 sm:p-6 shadow-sm">
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger py-2 px-3 small d-flex align-items-center mb-4 rounded-3" role="alert">
                <i class="fa-solid fa-circle-exclamation me-2 fs-6"></i>
                <div><?= e($error) ?></div>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= base_url('services/request.php' . ($serviceId ? '?service_id=' . $serviceId : '')) ?>" class="space-y-4 text-xs">
            <?= csrf_field() ?>
            <?php if ($selectedService): ?>
                <input type="hidden" name="service_id" value="<?= $selectedService['id'] ?>">
            <?php endif; ?>

            <div class="row g-3">
                <div class="col-12 col-sm-6">
                    <label class="form-label fw-bold text-secondary mb-1">Your Full Name *</label>
                    <input type="text" name="resident_name" value="<?= e($currentUser['name']) ?>" required class="form-control">
                </div>

                <div class="col-12 col-sm-6">
                    <label class="form-label fw-bold text-secondary mb-1">Mobile Contact Number *</label>
                    <input type="text" name="contact_number" value="<?= e($currentUser['phone_number'] ?: '0917 123 4567') ?>" required class="form-control" placeholder="0919 123 4567">
                </div>

                <div class="col-12 col-sm-6">
                    <label class="form-label fw-bold text-secondary mb-1">Your Sitio / Zone Location *</label>
                    <select name="purok" required class="form-select">
                        <?php foreach ($zones as $z): ?>
                            <option value="<?= e($z) ?>" <?= ($currentUser['purok'] === $z) ? 'selected' : '' ?>><?= e($z) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12 col-sm-6">
                    <label class="form-label fw-bold text-secondary mb-1">Assistance / Request Type *</label>
                    <select name="request_type" required class="form-select">
                        <option value="BHW Home Visit" <?= empty($selectedService) ? 'selected' : '' ?>>Routine BHW Home Visit & Vitals Check</option>
                        <option value="Maternal & Infant Checkup" <?= ($selectedService && $selectedService['category'] === 'Maternal & Child Care') ? 'selected' : '' ?>>Maternal Checkup / Infant Immunization</option>
                        <option value="Senior BP & Maintenance Medicine" <?= ($selectedService && $selectedService['category'] === 'Senior Wellness') ? 'selected' : '' ?>>Senior Citizen Maintenance Meds & BP Monitoring</option>
                        <option value="Bedridden Patient Assistance">Bedridden Patient Monitoring</option>
                        <option value="General Health Inquiry">General Health Program Inquiry</option>
                    </select>
                </div>

                <div class="col-12 col-sm-6">
                    <label class="form-label fw-bold text-secondary mb-1">Preferred Visit Date</label>
                    <input type="date" name="preferred_date" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" min="<?= date('Y-m-d') ?>" class="form-control">
                </div>

                <div class="col-12">
                    <label class="form-label fw-bold text-secondary mb-1">Details of Your Request / Health Concern *</label>
                    <textarea name="description" rows="3" required class="form-control" placeholder="Please describe your health situation (e.g. Grandma has high blood pressure and needs medicine refill; baby is due for 2nd vaccine; etc.)..."></textarea>
                </div>
            </div>

            <div class="pt-3 border-top d-flex justify-content-end gap-2">
                <a href="<?= base_url('services/index.php') ?>" class="btn btn-outline-secondary px-4">Cancel</a>
                <button type="submit" class="btn btn-lgu px-4 d-flex align-items-center gap-1.5">
                    <i class="fa-solid fa-paper-plane"></i>
                    <span>Submit Request to BHW</span>
                </button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
