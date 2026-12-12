<?php

require_once __DIR__ . '/../includes/functions.php';

require_login();



$pdo = get_db_connection();

$id = (int)($_GET['id'] ?? ($_POST['id'] ?? 0));



// Handle Quick Designate as Head

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'set_head') {

    if (!verify_csrf()) {

        die('Invalid CSRF token.');

    }

    $targetResId = (int)($_POST['resident_id'] ?? 0);

    $stmtFindRes = $pdo->prepare("SELECT * FROM residents WHERE id = ? AND household_id = ?");

    $stmtFindRes->execute([$targetResId, $id]);

    $resTarget = $stmtFindRes->fetch();



    if ($resTarget) {

        $pdo->prepare("UPDATE residents SET is_head = 0 WHERE household_id = ?")->execute([$id]);

        $pdo->prepare("UPDATE residents SET is_head = 1 WHERE id = ?")->execute([$targetResId]);

        $fullName = trim($resTarget['first_name'] . ' ' . ($resTarget['middle_name'] ? $resTarget['middle_name'] . ' ' : '') . $resTarget['last_name'] . ($resTarget['suffix'] ? ' ' . $resTarget['suffix'] : ''));

        $pdo->prepare("UPDATE households SET head_name = ?, updated_at = NOW() WHERE id = ?")->execute([$fullName, $id]);



        log_audit('SET_HOUSEHOLD_HEAD', 'households', $id, "Designated {$fullName} as Household Head");

        set_flash('success', "Resident {$fullName} successfully designated as Head of Household!");

        redirect('households/show.php?id=' . $id);

    }

}



$stmt = $pdo->prepare("SELECT * FROM households WHERE id = :id LIMIT 1");

$stmt->execute(['id' => $id]);

$household = $stmt->fetch();



if (!$household) {

    set_flash('error', 'Household record not found.');

    redirect('households/index.php');

}



// Fetch residents in this household

$stmtResidents = $pdo->prepare("SELECT * FROM residents WHERE household_id = :hid ORDER BY is_head DESC, date_of_birth ASC");

$stmtResidents->execute(['hid' => $id]);

$residents = $stmtResidents->fetchAll();



define('PAGE_TITLE', 'Household ' . $household['household_number']);

define('ACTIVE_NAV', 'households');



include __DIR__ . '/../includes/header.php';

?>



<div class="space-y-6">

    <!-- Header -->

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">

        <div>

            <div class="flex items-center space-x-2">

                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-emerald-100 dark:bg-emerald-950 text-emerald-800 dark:text-emerald-300">

                    <?= e($household['purok']) ?>

                </span>

                <span class="text-xs font-mono text-slate-500 font-bold"><?= e($household['household_number']) ?></span>

            </div>

            <h1 class="font-heading text-2xl font-black text-slate-900 dark:text-white mt-1">

                <?= (empty($household['head_name']) || $household['head_name'] === 'Pending Head Assignment') ? '<span class="text-amber-600 dark:text-amber-400">Pending Head Assignment</span>' : e($household['head_name']) . "'s Family" ?>

            </h1>

            <p class="text-xs text-slate-500 dark:text-slate-400">Registered Household Profile &bull; Barangay <?= e($household['barangay']) ?>, <?= e($household['municipality']) ?></p>

        </div>



        <div class="flex items-center space-x-2">

            <a href="<?= base_url('households/edit.php?id=' . $id) ?>" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs transition flex items-center space-x-1.5">

                <i class="fa-solid fa-pen-to-square"></i>

                <span>Edit Profile</span>

            </a>

            <a href="<?= base_url('residents/create.php?household_id=' . $id) ?>" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white font-bold rounded-xl text-xs transition flex items-center space-x-1.5">

                <i class="fa-solid fa-user-plus"></i>

                <span>Add Family Member</span>

            </a>

            <a href="<?= base_url('households/index.php') ?>" class="px-3.5 py-2 bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold rounded-xl text-xs hover:bg-slate-300 transition">

                &larr; Back

            </a>

        </div>

    </div>



    <!-- Household Info Card & Mini Map Grid -->

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Details Card -->

        <div class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-3xl p-6 border border-slate-200 dark:border-slate-800 shadow-md space-y-4">

            <h3 class="font-heading font-black text-sm uppercase tracking-wider text-slate-900 dark:text-white flex items-center">

                <i class="fa-solid fa-house-chimney text-emerald-600 mr-2"></i> Household Characteristics

            </h3>



            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">

                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800/60">

                    <span class="block text-[10px] font-bold uppercase text-slate-400">Head of Family</span>

                    <span class="font-bold text-slate-800 dark:text-slate-200 text-sm mt-0.5 block">

                        <?= (empty($household['head_name']) || $household['head_name'] === 'Pending Head Assignment') ? '<span class="text-amber-600 dark:text-amber-400 italic font-semibold text-xs"><i class="fa-solid fa-user-clock me-1"></i> Pending Head Assignment</span>' : '<i class="fa-solid fa-crown text-amber-500 mr-1.5"></i>' . e($household['head_name']) ?>

                    </span>

                </div>

                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800/60">

                    <span class="block text-[10px] font-bold uppercase text-slate-400">Zone / Sitio Location</span>

                    <span class="font-bold text-emerald-600 dark:text-emerald-400 text-sm mt-0.5 block"><?= e($household['purok']) ?></span>

                </div>

                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800/60">

                    <span class="block text-[10px] font-bold uppercase text-slate-400">Primary Water Source</span>

                    <span class="font-semibold text-slate-800 dark:text-slate-200 mt-0.5 block"><?= e($household['water_source']) ?></span>

                </div>

                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800/60">

                    <span class="block text-[10px] font-bold uppercase text-slate-400">Sanitary Facility</span>

                    <span class="font-semibold text-slate-800 dark:text-slate-200 mt-0.5 block"><?= e($household['sanitary_toilet']) ?></span>

                </div>

                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800/60">

                    <span class="block text-[10px] font-bold uppercase text-slate-400">Socioeconomic Bracket</span>

                    <span class="font-semibold text-amber-600 dark:text-amber-400 mt-0.5 block"><?= e($household['income_bracket']) ?></span>

                </div>

                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800/60">

                    <span class="block text-[10px] font-bold uppercase text-slate-400">Address / Landmarks</span>

                    <span class="font-semibold text-slate-800 dark:text-slate-200 mt-0.5 block"><?= e($household['address_details'] ?: 'Barangay Pasil') ?></span>

                </div>

            </div>

        </div>



        <!-- Geolocation Mini-Map -->

        <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 border border-slate-200 dark:border-slate-800 shadow-md space-y-3 flex flex-col justify-between">

            <div>

                <h3 class="font-heading font-black text-sm uppercase tracking-wider text-slate-900 dark:text-white flex items-center">

                    <i class="fa-solid fa-map-location-dot text-emerald-600 mr-2"></i> Household Geolocation

                </h3>

                <p class="text-xs text-slate-500 mt-0.5">Audited coordinates for GPS validation</p>

            </div>



            <?php if ($household['latitude'] && $household['longitude']): ?>

                <div id="hh_map" class="w-full h-48 rounded-2xl overflow-hidden border border-slate-200 dark:border-slate-800 shadow-inner z-0"></div>

                <div class="text-[11px] font-mono text-slate-500 dark:text-slate-400 flex items-center justify-between">

                    <span>Lat: <?= e($household['latitude']) ?></span>

                    <span>Lon: <?= e($household['longitude']) ?></span>

                </div>

            <?php else: ?>

                <div class="h-48 rounded-2xl bg-slate-100 dark:bg-slate-800 flex flex-col items-center justify-center text-slate-400 text-xs italic p-4 text-center">

                    <i class="fa-solid fa-location-crosshairs text-3xl mb-2 text-slate-300 dark:text-slate-600"></i>

                    <span>No GPS coordinates set for this household.</span>

                    <a href="<?= base_url('households/edit.php?id=' . $id) ?>" class="mt-2 text-emerald-600 underline font-bold not-italic">Set GPS Coordinates &rarr;</a>

                </div>

            <?php endif; ?>

        </div>

    </div>



    <!-- Family Members List -->

    <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 border border-slate-200 dark:border-slate-800 shadow-md space-y-4">

        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">

            <div>

                <h3 class="font-heading font-black text-base text-slate-900 dark:text-white flex items-center">

                    <i class="fa-solid fa-users text-teal-600 mr-2"></i> Household Members & Health Profiles

                </h3>

                <p class="text-xs text-slate-500 dark:text-slate-400">Total <?= count($residents) ?> registered resident(s) in this household</p>

            </div>

            <a href="<?= base_url('residents/create.php?household_id=' . $id) ?>" class="px-3.5 py-1.5 rounded-xl bg-teal-600 hover:bg-teal-500 text-white font-bold text-xs shadow-sm flex items-center space-x-1.5">

                <i class="fa-solid fa-plus"></i>

                <span>Register Member</span>

            </a>

        </div>



        <?php 
            $hasHeadResident = false;
            foreach ($residents as $r) {
                if ($r['is_head']) { $hasHeadResident = true; break; }
            }
        ?>
        <?php if (!empty($residents) && !$hasHeadResident): ?>
            <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 flex items-center justify-between text-xs text-amber-900 dark:text-amber-200 mb-3">
                <div class="flex items-center space-x-2.5">
                    <i class="fa-solid fa-triangle-exclamation text-amber-600 text-lg"></i>
                    <div>
                        <strong class="block">No Household Head Designated</strong>
                        <span class="text-[11px] text-amber-800 dark:text-amber-300">Click <strong>"Set as Head"</strong> next to any member below to designate the official family head.</span>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="overflow-x-auto">

            <table class="w-full text-left text-xs text-slate-700 dark:text-slate-300">

                <thead class="bg-slate-50 dark:bg-slate-950 uppercase text-[10px] tracking-wider text-slate-500 border-b border-slate-200 dark:border-slate-800">

                    <tr>

                        <th class="py-3 px-4">Resident Name</th>

                        <th class="py-3 px-4">Sex / Age</th>

                        <th class="py-3 px-4">Civil Status</th>

                        <th class="py-3 px-4">Health & Vulnerability Flags</th>

                        <th class="py-3 px-4">PhilHealth #</th>

                        <th class="py-3 px-4 text-right">Actions</th>

                    </tr>

                </thead>

                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">

                    <?php if (empty($residents)): ?>

                        <tr>

                            <td colspan="6" class="text-center py-8">

                                <div class="max-w-md mx-auto p-4 bg-amber-50 dark:bg-amber-950/40 rounded-2xl border border-amber-200 dark:border-amber-800 text-amber-900 dark:text-amber-200 space-y-2">

                                    <i class="fa-solid fa-users-slash text-3xl text-amber-500"></i>

                                    <h5 class="font-bold text-xs uppercase mb-0">No Profiled Residents Yet</h5>

                                    <p class="text-[11px] text-amber-800 dark:text-amber-300 mb-0">

                                        Under BHW field guidelines, every registered household must have individual family member profiles recorded.

                                    </p>

                                    <div class="pt-2">

                                        <a href="<?= base_url('residents/create.php?household_id=' . $id . '&new_hh=1') ?>" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs inline-flex items-center space-x-1.5 shadow-sm">

                                            <i class="fa-solid fa-user-plus"></i>

                                            <span>Start Profiling Family Members</span>

                                        </a>

                                    </div>

                                </div>

                            </td>

                        </tr>

                    <?php else: ?>

                        <?php foreach ($residents as $res): ?>

                            <?php 

                                $birthDate = new DateTime($res['date_of_birth']);

                                $now = new DateTime();

                                $age = $now->diff($birthDate)->y;

                            ?>

                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">

                                <td class="py-3 px-4">

                                    <span class="font-bold text-slate-900 dark:text-white"><?= e($res['first_name'] . ' ' . $res['last_name']) ?></span>

                                    <?php if ($res['is_head']): ?>

                                        <span class="ml-1.5 px-2 py-0.5 rounded-md bg-amber-100 dark:bg-amber-950 text-amber-800 dark:text-amber-300 text-[10px] font-black uppercase">Head</span>

                                    <?php endif; ?>

                                </td>

                                <td class="py-3 px-4"><?= e($res['sex']) ?>, <?= $age ?> yrs old</td>

                                <td class="py-3 px-4"><?= e($res['civil_status']) ?></td>

                                <td class="py-3 px-4">

                                    <div class="flex flex-wrap gap-1">

                                        <?php if ($res['is_pregnant']): ?>

                                            <span class="px-2 py-0.5 rounded bg-pink-100 text-pink-700 text-[10px] font-bold">Pregnant</span>

                                        <?php endif; ?>

                                        <?php if ($res['is_infant']): ?>

                                            <span class="px-2 py-0.5 rounded bg-cyan-100 text-cyan-700 text-[10px] font-bold">Infant</span>

                                        <?php endif; ?>

                                        <?php if ($res['is_senior']): ?>

                                            <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">Senior (60+)</span>

                                        <?php endif; ?>

                                        <?php if ($res['is_pwd']): ?>

                                            <span class="px-2 py-0.5 rounded bg-purple-100 text-purple-700 text-[10px] font-bold">PWD</span>

                                        <?php endif; ?>

                                        <?php if ($res['has_hypertension']): ?>

                                            <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-bold">HPN</span>

                                        <?php endif; ?>

                                        <?php if ($res['has_diabetes']): ?>

                                            <span class="px-2 py-0.5 rounded bg-orange-100 text-orange-700 text-[10px] font-bold">Diabetes</span>

                                        <?php endif; ?>

                                        <?php if (!$res['is_pregnant'] && !$res['is_infant'] && !$res['is_senior'] && !$res['is_pwd'] && !$res['has_hypertension'] && !$res['has_diabetes']): ?>

                                            <span class="text-slate-400 italic text-[11px]">General Wellness</span>

                                        <?php endif; ?>

                                    </div>

                                </td>

                                <td class="py-3 px-4 font-mono text-[11px] text-slate-500"><?= e($res['philhealth_number'] ?: 'N/A') ?></td>

                                <td class="py-3 px-4 text-right space-x-2">

                                    <?php if (!$res['is_head']): ?>

                                        <form method="POST" action="<?= base_url('households/show.php?id=' . $id) ?>" class="inline-block">

                                            <?= csrf_field() ?>

                                            <input type="hidden" name="action" value="set_head">

                                            <input type="hidden" name="resident_id" value="<?= $res['id'] ?>">

                                            <button type="submit" class="px-2 py-1 text-[11px] font-bold text-amber-700 hover:text-amber-900 bg-amber-50 hover:bg-amber-100 dark:bg-amber-950/40 dark:text-amber-300 rounded-lg border border-amber-200 dark:border-amber-800 transition" title="Designate as Household Head">

                                                <i class="fa-solid fa-crown me-1"></i> Set as Head

                                            </button>

                                        </form>

                                    <?php endif; ?>

                                    <a href="<?= base_url('residents/show.php?id=' . $res['id']) ?>" class="text-blue-600 dark:text-blue-400 font-semibold hover:underline">Profile</a>

                                    <a href="<?= base_url('residents/edit.php?id=' . $res['id']) ?>" class="text-slate-500 hover:text-slate-800 dark:hover:text-white">Edit</a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>



<?php if ($household['latitude'] && $household['longitude']): ?>

<script>

    document.addEventListener('DOMContentLoaded', function() {

        const lat = <?= (float)$household['latitude'] ?>;

        const lon = <?= (float)$household['longitude'] ?>;

        const map = L.map('hh_map').setView([lat, lon], 17);

        if (window.BhwmsMaps) {
            window.BhwmsMaps.attachBaseLayers(map, { defaultLayer: 'hybrid' });
        } else {
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);
        }

        L.marker([lat, lon]).addTo(map)
            .bindPopup('<b><?= addslashes(e($household['head_name'])) ?></b><br><?= addslashes(e($household['household_number'])) ?><br><?= addslashes(e($household['purok'])) ?><br><a href="https://www.google.com/maps/dir/?api=1&destination=' + lat.toFixed(7) + ',' + lon.toFixed(7) + '" target="_blank" rel="noopener" style="color:#0284c7;font-weight:bold;">Navigate via Google Maps &rarr;</a>')
            .openPopup();

    });

</script>

<?php endif; ?>



<?php include __DIR__ . '/../includes/footer.php'; ?>



