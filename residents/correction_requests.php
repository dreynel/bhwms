<?php
/**
 * Resident Profile Correction Requests Review Queue (Option A)
 * Allows BHWs (scoped to assigned Sitio) and Barangay Admins/Staff to verify
 * requested identity corrections against uploaded Valid ID & Selfie photos and
 * apply them atomically across users, residents, and households.
 */
require_once __DIR__ . '/../includes/functions.php';
require_login();

if (has_role('resident')) {
    redirect('portal_resident.php');
}

define('PAGE_TITLE', 'Profile Correction Requests');
define('ACTIVE_NAV', 'correction_requests');

$pdo = get_db_connection();
ensure_profile_correction_requests_table($pdo);

$currentUser = current_user();
$isBhw = has_role('bhw') && !has_role(['admin', 'captain', 'secretary', 'health_officer']);
$assignedZones = $isBhw ? get_bhw_assigned_zones() : [];

// Handle Approve / Reject POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Security session expired. Please refresh and try again.');
        redirect('residents/correction_requests.php');
    }

    $reqId = (int)($_POST['request_id'] ?? 0);
    $decision = trim($_POST['decision'] ?? '');
    $reviewNotes = trim($_POST['review_notes'] ?? '');

    if ($reqId <= 0 || !in_array($decision, ['approve', 'reject'], true)) {
        set_flash('error', 'Invalid correction request action.');
        redirect('residents/correction_requests.php');
    }

    $stmtReq = $pdo->prepare("
        SELECT pcr.*, u.name AS user_name, u.email AS user_email, u.purok AS user_purok
        FROM profile_correction_requests pcr
        JOIN users u ON pcr.resident_user_id = u.id
        WHERE pcr.id = ?
        LIMIT 1
    ");
    $stmtReq->execute([$reqId]);
    $req = $stmtReq->fetch(PDO::FETCH_ASSOC);

    if (!$req) {
        set_flash('error', 'Correction request not found.');
        redirect('residents/correction_requests.php');
    }

    if ($req['status'] !== 'pending') {
        set_flash('warning', 'This correction request has already been reviewed.');
        redirect('residents/correction_requests.php');
    }

    if ($isBhw && !in_array($req['current_purok'], $assignedZones, true)) {
        set_flash('error', 'Unauthorized: You can only review requests from your assigned Sitio/Zone.');
        redirect('residents/correction_requests.php');
    }

    if ($decision === 'reject') {
        $finalNote = $reviewNotes !== '' ? $reviewNotes : 'Request did not match uploaded Valid ID details.';
        $stmtRej = $pdo->prepare("
            UPDATE profile_correction_requests
            SET status = 'rejected', reviewed_by = ?, review_notes = ?, reviewed_at = NOW(), updated_at = NOW()
            WHERE id = ?
        ");
        $stmtRej->execute([$currentUser['id'], $finalNote, $reqId]);

        create_notification(
            (int)$req['resident_user_id'],
            null,
            'Profile Correction Request Rejected',
            "Your profile correction request was not approved. Staff note: {$finalNote}",
            'general',
            'portal_resident.php'
        );
        log_audit('PROFILE_CORRECTION_REJECTED', 'residents', (string)$reqId, "Rejected correction request #{$reqId} for {$req['user_name']}. Note: {$finalNote}");
        set_flash('info', "Correction request #{$reqId} for {$req['user_name']} has been rejected.");
        redirect('residents/correction_requests.php');
    }

    // Approve & Apply Atomically
    try {
        $pdo->beginTransaction();

        // Locate linked resident record if present
        $residentRow = null;
        if (!empty($req['resident_id'])) {
            $stmtR = $pdo->prepare("SELECT * FROM residents WHERE id = ? LIMIT 1");
            $stmtR->execute([$req['resident_id']]);
            $residentRow = $stmtR->fetch(PDO::FETCH_ASSOC);
        }
        if (!$residentRow) {
            $stmtR = $pdo->prepare("SELECT * FROM residents WHERE linked_user_id = ? ORDER BY id DESC LIMIT 1");
            $stmtR->execute([$req['resident_user_id']]);
            $residentRow = $stmtR->fetch(PDO::FETCH_ASSOC);
        }

        $newFullName = $req['user_name'];
        $nameChanged = false;

        if ($residentRow) {
            $newFirst = !empty($req['requested_first_name']) ? $req['requested_first_name'] : $residentRow['first_name'];
            $newMiddle = !empty($req['requested_middle_name']) ? $req['requested_middle_name'] : ($residentRow['middle_name'] ?? '');
            $newLast = !empty($req['requested_last_name']) ? $req['requested_last_name'] : $residentRow['last_name'];
            $newSuffix = !empty($req['requested_suffix']) ? $req['requested_suffix'] : ($residentRow['suffix'] ?? '');
            $newDob = !empty($req['requested_date_of_birth']) ? $req['requested_date_of_birth'] : $residentRow['date_of_birth'];
            $newSex = !empty($req['requested_sex']) ? $req['requested_sex'] : $residentRow['sex'];

            $stmtUpRes = $pdo->prepare("
                UPDATE residents
                SET first_name = ?, middle_name = ?, last_name = ?, suffix = ?, date_of_birth = ?, sex = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmtUpRes->execute([$newFirst, $newMiddle, $newLast, $newSuffix, $newDob, $newSex, $residentRow['id']]);

            $computedFullName = trim($newFirst . ' ' . ($newMiddle !== '' ? $newMiddle . ' ' : '') . $newLast . ($newSuffix !== '' ? ' ' . $newSuffix : ''));
            if ($computedFullName !== '') {
                $newFullName = $computedFullName;
                $nameChanged = true;
            }
        } else {
            // No resident row yet — assemble name from requested fields if provided
            $parts = array_filter([
                $req['requested_first_name'] ?? '',
                $req['requested_middle_name'] ?? '',
                $req['requested_last_name'] ?? '',
                $req['requested_suffix'] ?? ''
            ], fn($v) => trim((string)$v) !== '');
            if (!empty($parts)) {
                $newFullName = implode(' ', $parts);
                $nameChanged = true;
            }
        }

        // Update users table
        $newPurok = !empty($req['requested_purok']) ? $req['requested_purok'] : $req['user_purok'];
        $stmtUpUser = $pdo->prepare("UPDATE users SET name = ?, purok = ?, updated_at = NOW() WHERE id = ?");
        $stmtUpUser->execute([$newFullName, $newPurok, $req['resident_user_id']]);

        // Update households table (purok and/or head_name if resident is head)
        $targetHhId = $residentRow['household_id'] ?? ($req['household_id'] ?? null);
        if (!empty($targetHhId)) {
            if (!empty($req['requested_purok'])) {
                $pdo->prepare("UPDATE households SET purok = ?, updated_at = NOW() WHERE id = ?")
                    ->execute([$req['requested_purok'], $targetHhId]);
            }
            if ($nameChanged && (!empty($residentRow['is_head']))) {
                $pdo->prepare("UPDATE households SET head_name = ?, updated_at = NOW() WHERE id = ?")
                    ->execute([$newFullName, $targetHhId]);
            }
        }

        // Mark request approved
        $finalNote = $reviewNotes !== '' ? $reviewNotes : 'Verified against Valid ID and applied to official records.';
        $stmtApp = $pdo->prepare("
            UPDATE profile_correction_requests
            SET status = 'approved', reviewed_by = ?, review_notes = ?, reviewed_at = NOW(), updated_at = NOW()
            WHERE id = ?
        ");
        $stmtApp->execute([$currentUser['id'], $finalNote, $reqId]);

        create_notification(
            (int)$req['resident_user_id'],
            null,
            'Profile Correction Approved',
            "Your verified identity details have been updated and synced across your Barangay Health records. Staff note: {$finalNote}",
            'general',
            'portal_resident.php'
        );

        log_audit('PROFILE_CORRECTION_APPROVED', 'residents', (string)$reqId, "Approved & applied correction request #{$reqId} for {$newFullName}. Note: {$finalNote}");

        $pdo->commit();
        set_flash('success', "Correction request #{$reqId} approved! Resident profile, user account, and household records have been synced.");
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', 'Failed to apply correction: ' . $e->getMessage());
    }

    redirect('residents/correction_requests.php');
}

// Filter handling
$statusFilter = trim($_GET['status'] ?? 'pending');
if (!in_array($statusFilter, ['pending', 'approved', 'rejected', 'all'], true)) {
    $statusFilter = 'pending';
}

$sql = "
    SELECT pcr.*,
           u.name AS current_user_name, u.email AS current_user_email, u.phone_number AS current_user_phone,
           u.id_type, u.valid_id_photo, u.selfie_photo, u.purok AS current_user_purok,
           r.first_name AS cur_first_name, r.middle_name AS cur_middle_name, r.last_name AS cur_last_name,
           r.suffix AS cur_suffix, r.date_of_birth AS cur_dob, r.sex AS cur_sex, r.resident_code,
           h.household_number,
           rev.name AS reviewer_name
    FROM profile_correction_requests pcr
    JOIN users u ON pcr.resident_user_id = u.id
    LEFT JOIN residents r ON pcr.resident_id = r.id
    LEFT JOIN households h ON pcr.household_id = h.id
    LEFT JOIN users rev ON pcr.reviewed_by = rev.id
    WHERE 1=1
";
$params = [];

if ($statusFilter !== 'all') {
    $sql .= " AND pcr.status = :status";
    $params['status'] = $statusFilter;
}

if ($isBhw) {
    if (!empty($assignedZones)) {
        $zonePlaceholders = [];
        foreach ($assignedZones as $idx => $z) {
            $k = 'z_' . $idx;
            $zonePlaceholders[] = ':' . $k;
            $params[$k] = $z;
        }
        $sql .= " AND pcr.current_purok IN (" . implode(',', $zonePlaceholders) . ")";
    } else {
        $sql .= " AND 1=0";
    }
}

$sql .= " ORDER BY (pcr.status = 'pending') DESC, pcr.created_at DESC LIMIT 100";
$stmtList = $pdo->prepare($sql);
$stmtList->execute($params);
$requests = $stmtList->fetchAll(PDO::FETCH_ASSOC);

$pendingCount = get_pending_correction_requests_count();

include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-5xl mx-auto space-y-5">
    <!-- Page Header -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 text-xs font-semibold text-emerald-700 uppercase tracking-wide mb-1">
                <i class="fa-solid fa-id-card-clip text-amber-600"></i>
                <span>Verified Identity Governance &bull; Option A</span>
            </div>
            <h1 class="h4 font-bold text-slate-900 mb-0">Resident Profile Correction Requests</h1>
            <p class="text-xs text-slate-500 mb-0 mt-1">
                Review resident requests to fix typos in ID-verified fields (Name, Birthdate, Sex, Sitio/Zone) and apply updates atomically.
            </p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <?php if ($pendingCount > 0): ?>
                <span class="badge bg-warning text-dark px-3 py-2 rounded-pill fw-bold">
                    <i class="fa-solid fa-clock me-1"></i> <?= $pendingCount ?> Pending
                </span>
            <?php endif; ?>
            <a href="<?= base_url('residents/index.php') ?>" class="btn btn-sm btn-outline-secondary">
                <i class="fa-solid fa-users me-1"></i> Residents Masterlist
            </a>
        </div>
    </div>

    <!-- Filter Tabs -->
    <div class="d-flex flex-wrap gap-2">
        <?php
        $tabs = [
            'pending' => 'Pending Review',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'all' => 'All Requests',
        ];
        foreach ($tabs as $key => $label):
            $active = ($statusFilter === $key);
        ?>
            <a href="<?= base_url('residents/correction_requests.php?status=' . $key) ?>"
               class="btn btn-sm <?= $active ? 'btn-lgu' : 'btn-outline-secondary bg-white' ?> rounded-pill px-3 fw-semibold text-xs">
                <?= $label ?>
                <?php if ($key === 'pending' && $pendingCount > 0): ?>
                    <span class="badge bg-warning text-dark ms-1"><?= $pendingCount ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Requests List -->
    <?php if (empty($requests)): ?>
        <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-slate-500">
            <i class="fa-solid fa-circle-check text-3xl text-emerald-500 mb-2 d-block"></i>
            <h6 class="fw-bold text-slate-800 mb-1">No <?= $statusFilter === 'all' ? '' : e($statusFilter) . ' ' ?>correction requests</h6>
            <p class="text-xs mb-0">
                <?= $isBhw ? 'All resident identity records in your assigned Sitio/Zone are up to date.' : 'All resident identity correction requests have been handled.' ?>
            </p>
        </div>
    <?php else: ?>
        <div class="space-y-4">
            <?php foreach ($requests as $r):
                $curFullName = !empty($r['cur_first_name'])
                    ? trim($r['cur_first_name'] . ' ' . ($r['cur_middle_name'] ? $r['cur_middle_name'] . ' ' : '') . $r['cur_last_name'] . ($r['cur_suffix'] ? ' ' . $r['cur_suffix'] : ''))
                    : $r['current_user_name'];

                $diffs = [];
                if (!empty($r['requested_first_name'])) $diffs[] = ['label' => 'First Name', 'old' => $r['cur_first_name'] ?: '—', 'new' => $r['requested_first_name']];
                if (!empty($r['requested_middle_name'])) $diffs[] = ['label' => 'Middle Name', 'old' => $r['cur_middle_name'] ?: '—', 'new' => $r['requested_middle_name']];
                if (!empty($r['requested_last_name'])) $diffs[] = ['label' => 'Last Name', 'old' => $r['cur_last_name'] ?: '—', 'new' => $r['requested_last_name']];
                if (!empty($r['requested_suffix'])) $diffs[] = ['label' => 'Suffix', 'old' => $r['cur_suffix'] ?: '—', 'new' => $r['requested_suffix']];
                if (!empty($r['requested_date_of_birth'])) $diffs[] = ['label' => 'Date of Birth', 'old' => $r['cur_dob'] ? date('M d, Y', strtotime($r['cur_dob'])) : '—', 'new' => date('M d, Y', strtotime($r['requested_date_of_birth']))];
                if (!empty($r['requested_sex'])) $diffs[] = ['label' => 'Sex', 'old' => $r['cur_sex'] ?: '—', 'new' => $r['requested_sex']];
                if (!empty($r['requested_purok'])) $diffs[] = ['label' => 'Sitio / Zone', 'old' => $r['current_purok'] ?: '—', 'new' => $r['requested_purok']];

                $hasIdImg = !empty($r['valid_id_photo']) && file_exists(__DIR__ . '/../' . $r['valid_id_photo']);
                $hasSelfieImg = !empty($r['selfie_photo']) && file_exists(__DIR__ . '/../' . $r['selfie_photo']);
            ?>
                <div class="bg-white rounded-xl border <?= $r['status'] === 'pending' ? 'border-amber-300' : 'border-slate-200' ?> shadow-xs overflow-hidden">
                    <div class="px-4 py-3 bg-slate-50 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <span class="fw-bold text-slate-900 text-sm"><?= e($curFullName) ?></span>
                            <span class="badge bg-emerald-100 text-emerald-800 text-[10px]"><?= e($r['current_purok'] ?: 'Unassigned') ?></span>
                            <?php if (!empty($r['household_number'])): ?>
                                <span class="badge bg-light text-dark border font-monospace text-[10px]"><?= e($r['household_number']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex align-items-center gap-2 text-xs">
                            <span class="text-muted">Submitted <?= date('M d, Y g:i A', strtotime($r['created_at'])) ?></span>
                            <?php if ($r['status'] === 'pending'): ?>
                                <span class="badge bg-warning text-dark">Pending Verification</span>
                            <?php elseif ($r['status'] === 'approved'): ?>
                                <span class="badge bg-success text-white">Approved &amp; Applied</span>
                            <?php else: ?>
                                <span class="badge bg-danger text-white">Rejected</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="p-4">
                        <div class="row g-4">
                            <!-- Left: Requested Field Changes + Reason -->
                            <div class="col-12 col-lg-7 space-y-3 text-xs">
                                <div class="table-responsive border rounded-3">
                                    <table class="table table-sm mb-0 align-middle">
                                        <thead class="bg-light text-muted text-uppercase" style="font-size: 0.68rem;">
                                            <tr>
                                                <th class="ps-3">Field</th>
                                                <th>Current Record</th>
                                                <th>Requested Correction</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($diffs as $d): ?>
                                                <tr>
                                                    <td class="ps-3 fw-bold text-slate-700"><?= e($d['label']) ?></td>
                                                    <td class="text-muted text-decoration-line-through"><?= e($d['old']) ?></td>
                                                    <td class="fw-bold text-emerald-800 bg-emerald-50/50"><?= e($d['new']) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <div class="p-3 rounded-3 bg-amber-50/60 border border-amber-200">
                                    <div class="fw-bold text-amber-950 mb-1"><i class="fa-solid fa-comment-dots me-1 text-amber-600"></i>Resident's Reason:</div>
                                    <p class="mb-0 text-slate-800"><?= nl2br(e($r['reason'])) ?></p>
                                </div>

                                <?php if ($r['status'] !== 'pending'): ?>
                                    <div class="p-3 rounded-3 bg-light border text-xs">
                                        <strong>Reviewed by:</strong> <?= e($r['reviewer_name'] ?: 'Barangay Staff') ?>
                                        <?php if (!empty($r['reviewed_at'])): ?>
                                            <span class="text-muted ms-2">(<?= date('M d, Y g:i A', strtotime($r['reviewed_at'])) ?>)</span>
                                        <?php endif; ?>
                                        <?php if (!empty($r['review_notes'])): ?>
                                            <div class="mt-1 text-slate-700"><strong>Notes:</strong> <?= e($r['review_notes']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <form method="POST" action="<?= base_url('residents/correction_requests.php') ?>" class="pt-2 border-top space-y-2.5">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
                                        <div>
                                            <label class="form-label fw-bold text-slate-700 mb-1">Staff Verification Remarks (Optional)</label>
                                            <input type="text" name="review_notes" placeholder="e.g. Verified spelling against uploaded PhilSys ID." class="form-control form-control-sm">
                                        </div>
                                        <div class="d-flex flex-wrap gap-2">
                                            <button type="submit" name="decision" value="approve" class="btn btn-sm btn-success fw-bold px-3" onclick="return confirm('Approve this request and apply the updated details to the resident, user, and household records?');">
                                                <i class="fa-solid fa-circle-check me-1"></i> Approve &amp; Apply Changes
                                            </button>
                                            <button type="submit" name="decision" value="reject" class="btn btn-sm btn-outline-danger fw-bold px-3" onclick="return confirm('Reject this profile correction request?');">
                                                <i class="fa-solid fa-circle-xmark me-1"></i> Reject Request
                                            </button>
                                            <?php if (!empty($r['resident_id'])): ?>
                                                <a href="<?= base_url('residents/show.php?id=' . (int)$r['resident_id']) ?>" class="btn btn-sm btn-outline-secondary ms-auto">
                                                    <i class="fa-solid fa-eye me-1"></i> View Resident Record
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </form>
                                <?php endif; ?>
                            </div>

                            <!-- Right: Uploaded Valid ID & Selfie for Verification -->
                            <div class="col-12 col-lg-5">
                                <div class="p-3 rounded-3 bg-slate-50 border h-100">
                                    <div class="fw-bold text-xs text-slate-700 mb-2 d-flex align-items-center justify-content-between">
                                        <span><i class="fa-solid fa-shield-halved text-emerald-600 me-1"></i>Uploaded Verification Docs</span>
                                        <span class="badge bg-white text-dark border"><?= e($r['id_type'] ?: 'Valid ID') ?></span>
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-7">
                                            <div class="text-[10px] text-muted fw-semibold mb-1">Valid ID Photo</div>
                                            <?php if ($hasIdImg): ?>
                                                <a href="<?= base_url($r['valid_id_photo']) ?>" target="_blank" title="Open full Valid ID image">
                                                    <img src="<?= base_url($r['valid_id_photo']) ?>" alt="Valid ID" class="w-100 rounded border shadow-2xs" style="height: 120px; object-fit: cover;">
                                                </a>
                                            <?php else: ?>
                                                <div class="rounded border bg-white text-muted d-flex align-items-center justify-content-center text-[11px]" style="height: 120px;">No ID uploaded</div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-5">
                                            <div class="text-[10px] text-muted fw-semibold mb-1">Live Selfie</div>
                                            <?php if ($hasSelfieImg): ?>
                                                <a href="<?= base_url($r['selfie_photo']) ?>" target="_blank" title="Open full Selfie image">
                                                    <img src="<?= base_url($r['selfie_photo']) ?>" alt="Selfie" class="w-100 rounded border shadow-2xs" style="height: 120px; object-fit: cover;">
                                                </a>
                                            <?php else: ?>
                                                <div class="rounded border bg-white text-muted d-flex align-items-center justify-content-center text-[11px]" style="height: 120px;">No selfie</div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="text-[11px] text-muted mt-2">
                                        <i class="fa-solid fa-envelope me-1"></i><?= e($r['current_user_email']) ?>
                                        <?php if (!empty($r['current_user_phone'])): ?>
                                            &bull; <i class="fa-solid fa-phone me-1"></i><?= e($r['current_user_phone']) ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
