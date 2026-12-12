<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

$pdo = get_db_connection();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT r.*, h.household_number, h.head_name, h.purok, h.address_details, h.latitude, h.longitude
    FROM residents r
    JOIN households h ON r.household_id = h.id
    WHERE r.id = :id
    LIMIT 1
");
$stmt->execute(['id' => $id]);
$resident = $stmt->fetch();

if (!$resident) {
    set_flash('error', 'Resident record not found.');
    redirect('residents/index.php');
}

// Fetch visit history logs
$stmtLogs = $pdo->prepare("
    SELECT vl.*, u.name AS bhw_name
    FROM visit_logs vl
    JOIN users u ON vl.bhw_user_id = u.id
    WHERE vl.resident_id = :id
    ORDER BY vl.captured_at DESC
");
$stmtLogs->execute(['id' => $id]);
$logs = $stmtLogs->fetchAll();

// Fetch upcoming schedules
$stmtSchedules = $pdo->prepare("
    SELECT vs.*, u.name AS bhw_name
    FROM visit_schedules vs
    JOIN users u ON vs.bhw_user_id = u.id
    WHERE vs.resident_id = :id
    ORDER BY vs.scheduled_date DESC
");
$stmtSchedules->execute(['id' => $id]);
$schedules = $stmtSchedules->fetchAll();

$birthDate = new DateTime($resident['date_of_birth']);
$now = new DateTime();
$age = $now->diff($birthDate)->y;

define('PAGE_TITLE', 'Resident Profile - ' . $resident['first_name'] . ' ' . $resident['last_name']);
define('ACTIVE_NAV', 'residents');

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-teal-100 dark:bg-teal-950 text-teal-800 dark:text-teal-300">
                    <?= e($resident['purok']) ?>
                </span>
                <span class="text-xs font-mono text-slate-500 font-bold"><?= e($resident['family_code'] ?: 'FAM') ?></span>
                <?php if ($resident['is_head']): ?>
                    <span class="px-2 py-0.5 rounded-md bg-amber-100 text-amber-800 text-[10px] font-black uppercase">Household Head</span>
                <?php endif; ?>
            </div>
            <h1 class="font-heading text-2xl font-black text-slate-900 dark:text-white mt-1"><?= e($resident['first_name'] . ' ' . $resident['middle_name'] . ' ' . $resident['last_name'] . ' ' . $resident['suffix']) ?></h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                <?= e($resident['sex']) ?>, <?= $age ?> yrs old (Born: <?= date('F d, Y', strtotime($resident['date_of_birth'])) ?>) &bull; <?= e($resident['civil_status']) ?>
            </p>
        </div>

        <div class="flex items-center space-x-2">
            <a href="<?= base_url('visit_logs/create.php?resident_id=' . $id) ?>" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs transition flex items-center space-x-1.5 shadow-sm">
                <i class="fa-solid fa-location-crosshairs"></i>
                <span>Log Field Visit</span>
            </a>
            <a href="<?= base_url('visits/create.php?resident_id=' . $id) ?>" class="px-4 py-2 bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold rounded-xl text-xs transition flex items-center space-x-1.5 shadow-sm">
                <i class="fa-solid fa-calendar-plus"></i>
                <span>Schedule Visit</span>
            </a>
            <a href="<?= base_url('residents/edit.php?id=' . $id) ?>" class="px-3.5 py-2 bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold rounded-xl text-xs hover:bg-slate-300 transition">
                <i class="fa-solid fa-pen-to-square"></i>
            </a>
        </div>
    </div>

    <!-- Health Overview & Household Cards -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Health & Demographics Details -->
        <div class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-3xl p-6 border border-slate-200 dark:border-slate-800 shadow-md space-y-4">
            <h3 class="font-heading font-black text-sm uppercase tracking-wider text-slate-900 dark:text-white flex items-center">
                <i class="fa-solid fa-notes-medical text-teal-600 mr-2"></i> Clinical & Vulnerability Profile
            </h3>

            <div class="flex flex-wrap gap-1.5 pt-1">
                <?php if ($resident['is_pregnant']): ?>
                    <span class="px-3 py-1 rounded-full bg-pink-100 dark:bg-pink-950/80 text-pink-700 dark:text-pink-300 text-xs font-bold flex items-center">
                        <i class="fa-solid fa-baby mr-1.5"></i> Pregnant Mother
                    </span>
                <?php endif; ?>
                <?php if ($resident['is_lactating']): ?>
                    <span class="px-3 py-1 rounded-full bg-pink-100 dark:bg-pink-950/80 text-pink-700 dark:text-pink-300 text-xs font-bold">
                        Lactating Mother
                    </span>
                <?php endif; ?>
                <?php if ($resident['is_infant']): ?>
                    <span class="px-3 py-1 rounded-full bg-cyan-100 dark:bg-cyan-950/80 text-cyan-700 dark:text-cyan-300 text-xs font-bold">
                        Infant (0-12 months)
                    </span>
                <?php endif; ?>
                <?php if ($resident['is_senior']): ?>
                    <span class="px-3 py-1 rounded-full bg-amber-100 dark:bg-amber-950/80 text-amber-800 dark:text-amber-300 text-xs font-bold">
                        Senior Citizen (60+)
                    </span>
                <?php endif; ?>
                <?php if ($resident['is_pwd']): ?>
                    <span class="px-3 py-1 rounded-full bg-purple-100 dark:bg-purple-950/80 text-purple-700 dark:text-purple-300 text-xs font-bold">
                        PWD Individual
                    </span>
                <?php endif; ?>
                <?php if ($resident['has_hypertension']): ?>
                    <span class="px-3 py-1 rounded-full bg-rose-100 dark:bg-rose-950/80 text-rose-700 dark:text-rose-300 text-xs font-bold">
                        Hypertension Case
                    </span>
                <?php endif; ?>
                <?php if ($resident['has_diabetes']): ?>
                    <span class="px-3 py-1 rounded-full bg-orange-100 dark:bg-orange-950/80 text-orange-700 dark:text-orange-300 text-xs font-bold">
                        Diabetes Mellitus
                    </span>
                <?php endif; ?>
                <?php if ($resident['has_malnutrition']): ?>
                    <span class="px-3 py-1 rounded-full bg-amber-100 dark:bg-amber-950/80 text-amber-800 dark:text-amber-300 text-xs font-bold">
                        Malnourished / Underweight
                    </span>
                <?php endif; ?>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs pt-2">
                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800/60">
                    <span class="block text-[10px] font-bold uppercase text-slate-400">PhilHealth Number</span>
                    <span class="font-mono font-bold text-slate-800 dark:text-slate-200 text-sm mt-0.5 block"><?= e($resident['philhealth_number'] ?: 'No PhilHealth Registered') ?></span>
                </div>
                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800/60">
                    <span class="block text-[10px] font-bold uppercase text-slate-400">Contact Number</span>
                    <span class="font-bold text-slate-800 dark:text-slate-200 text-sm mt-0.5 block"><?= e($resident['contact_number'] ?: 'No phone provided') ?></span>
                </div>
                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800/60">
                    <span class="block text-[10px] font-bold uppercase text-slate-400">Immunization Status</span>
                    <span class="font-semibold text-teal-600 dark:text-teal-400 mt-0.5 block"><?= e($resident['immunization_status'] ?: 'N/A') ?></span>
                </div>
                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800/60">
                    <span class="block text-[10px] font-bold uppercase text-slate-400">Registered Date</span>
                    <span class="font-semibold text-slate-800 dark:text-slate-200 mt-0.5 block"><?= date('F d, Y', strtotime($resident['created_at'])) ?></span>
                </div>
            </div>

            <?php if (!empty($resident['medical_notes'])): ?>
                <div class="p-4 rounded-2xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/40 text-xs">
                    <span class="font-bold uppercase tracking-wider text-[10px] text-amber-800 dark:text-amber-400 block mb-1">
                        <i class="fa-solid fa-clipboard-user mr-1"></i> Medical History & Maintenance Notes
                    </span>
                    <p class="text-slate-800 dark:text-slate-200"><?= nl2br(e($resident['medical_notes'])) ?></p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Household Reference Card -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 border border-slate-200 dark:border-slate-800 shadow-md space-y-4 flex flex-col justify-between">
            <div class="space-y-3">
                <h3 class="font-heading font-black text-sm uppercase tracking-wider text-slate-900 dark:text-white flex items-center">
                    <i class="fa-solid fa-house-chimney-medical text-emerald-600 mr-2"></i> Household Unit
                </h3>

                <div class="space-y-2 text-xs">
                    <div>
                        <span class="text-[10px] uppercase font-bold text-slate-400">Household Number</span>
                        <a href="<?= base_url('households/show.php?id=' . $resident['household_id']) ?>" class="font-mono font-bold text-emerald-600 dark:text-emerald-400 hover:underline block text-sm">
                            <?= e($resident['household_number']) ?> &rarr;
                        </a>
                    </div>
                    <div>
                        <span class="text-[10px] uppercase font-bold text-slate-400">Head of Family</span>
                        <p class="font-semibold text-slate-800 dark:text-slate-200"><?= e($resident['head_name']) ?></p>
                    </div>
                    <div>
                        <span class="text-[10px] uppercase font-bold text-slate-400">Zone / Sitio</span>
                        <p class="font-semibold text-slate-800 dark:text-slate-200"><?= e($resident['purok']) ?></p>
                    </div>
                    <div>
                        <span class="text-[10px] uppercase font-bold text-slate-400">Address / Landmarks</span>
                        <p class="text-slate-600 dark:text-slate-400"><?= e($resident['address_details'] ?: 'Barangay Pasil') ?></p>
                    </div>
                </div>
            </div>

            <a href="<?= base_url('households/show.php?id=' . $resident['household_id']) ?>" class="w-full py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-emerald-50 dark:hover:bg-slate-700 text-emerald-700 dark:text-emerald-300 font-bold text-xs text-center transition">
                View Full Household Record
            </a>
        </div>
    </div>

    <!-- Health Visit Logs & Check-In History -->
    <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 border border-slate-200 dark:border-slate-800 shadow-md space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
            <div>
                <h3 class="font-heading font-black text-base text-slate-900 dark:text-white flex items-center">
                    <i class="fa-solid fa-clock-rotate-left text-emerald-600 mr-2"></i> Field Visit & Vital Signs History
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">Audited health check-ins recorded by Barangay Health Workers</p>
            </div>
            <a href="<?= base_url('visit_logs/create.php?resident_id=' . $id) ?>" class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs flex items-center space-x-1.5">
                <i class="fa-solid fa-plus"></i>
                <span>Log Visit</span>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700 dark:text-slate-300">
                <thead class="bg-slate-50 dark:bg-slate-950 uppercase text-[10px] tracking-wider text-slate-500 border-b border-slate-200 dark:border-slate-800">
                    <tr>
                        <th class="py-3 px-4">Visit Date</th>
                        <th class="py-3 px-4">Vital Signs (BP / Wt / Temp)</th>
                        <th class="py-3 px-4">Services Rendered & Notes</th>
                        <th class="py-3 px-4">Health Worker</th>
                        <th class="py-3 px-4">GPS Verification</th>
                        <th class="py-3 px-4 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-8 text-slate-400 italic">No field visits recorded for this resident yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                <td class="py-3 px-4 font-semibold text-slate-800 dark:text-slate-200 whitespace-nowrap">
                                    <?= date('M d, Y', strtotime($log['captured_at'])) ?>
                                    <span class="block text-[10px] text-slate-400 font-mono"><?= date('h:i A', strtotime($log['captured_at'])) ?></span>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="font-bold text-slate-900 dark:text-white">BP: <?= e($log['vitals_bp'] ?: 'N/A') ?></span>
                                    <div class="text-[11px] text-slate-500">
                                        <span>Wt: <?= e($log['vitals_weight_kg'] ? $log['vitals_weight_kg'] . ' kg' : '-') ?></span> &bull;
                                        <span>Temp: <?= e($log['vitals_temp_c'] ? $log['vitals_temp_c'] . ' °C' : '-') ?></span>
                                    </div>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="font-semibold text-emerald-700 dark:text-emerald-300"><?= e($log['services_rendered']) ?></span>
                                    <p class="text-slate-500 text-[11px] mt-0.5 line-clamp-1"><?= e($log['health_notes']) ?></p>
                                </td>
                                <td class="py-3 px-4 font-semibold text-slate-700 dark:text-slate-300"><?= e($log['bhw_name']) ?></td>
                                <td class="py-3 px-4">
                                    <?php if ($log['geo_verified']): ?>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-emerald-100 text-emerald-800">
                                            <i class="fa-solid fa-satellite-dish mr-1"></i> Verified
                                        </span>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-slate-100 text-slate-600">Manual</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <a href="<?= base_url('visit_logs/show.php?id=' . $log['id']) ?>" class="text-blue-600 dark:text-blue-400 font-bold hover:underline">Details</a>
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

