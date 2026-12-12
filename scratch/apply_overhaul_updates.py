import os

def replace_in_file(path, old_text, new_text):
    with open(path, 'r', encoding='utf-8') as f:
        content = f.read()

    if old_text in content:
        content = content.replace(old_text, new_text)
    elif old_text.replace('\r\n', '\n') in content.replace('\r\n', '\n'):
        content_norm = content.replace('\r\n', '\n')
        old_norm = old_text.replace('\r\n', '\n')
        new_norm = new_text.replace('\r\n', '\n')
        content = content_norm.replace(old_norm, new_norm)
    else:
        print(f"FAILED: Target not found in {path}")
        return False

    with open(path, 'w', encoding='utf-8') as f:
        f.write(content)
    print(f"SUCCESS: Updated {path}")
    return True

# 1. residents/index.php - Add Profile button
res_idx_path = r'd:\xampp\htdocs\BHWMS\residents\index.php'
idx_target = """                                    <div class="d-inline-flex gap-1">
                                        <!-- Quick Modal View Button -->"""

idx_replacement = """                                    <div class="d-inline-flex gap-1">
                                        <?php if (strpos($r['medical_notes'] ?? '', 'Pending in-person clinical profiling') !== false && ($canProfile && (!$isBhw || in_array($r['purok'], $assignedZones)))): ?>
                                            <a href="<?= base_url('residents/edit.php?id=' . $r['id'] . '&profiling=1') ?>" class="btn btn-sm btn-warning py-1 px-2.5 text-slate-900 font-semibold shadow-2xs" title="Complete In-Person Health Profiling">
                                                <i class="fa-solid fa-clipboard-user me-1"></i> Profile Resident
                                            </a>
                                        <?php endif; ?>
                                        <!-- Quick Modal View Button -->"""
replace_in_file(res_idx_path, idx_target, idx_replacement)

# 2. residents/edit.php - Logging & Banner
res_edit_path = r'd:\xampp\htdocs\BHWMS\residents\edit.php'
edit_target1 = """        set_flash('success', "Resident profile updated successfully.");
        redirect('residents/show.php?id=' . $id);"""

edit_replacement1 = """        $isProfilingMode = isset($_GET['profiling']) || (strpos($resident['medical_notes'] ?? '', 'Pending in-person clinical profiling') !== false);
        if ($isProfilingMode) {
            log_audit('RESIDENT_PROFILED', 'residents', $id, "Completed in-person clinical health profiling for resident {$firstName} {$lastName} by BHW {$currentUser['name']}");
            set_flash('success', "In-person clinical health profile for {$firstName} {$lastName} successfully completed and saved!");
        } else {
            log_audit('UPDATE_RESIDENT', 'residents', $id, "Updated resident {$firstName} {$lastName}");
            set_flash('success', "Resident profile updated successfully.");
        }
        redirect('residents/show.php?id=' . $id);"""
replace_in_file(res_edit_path, edit_target1, edit_replacement1)

edit_target2 = """<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="font-heading text-2xl font-black text-slate-900 dark:text-white">Edit Resident Record</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1"><?= e($resident['first_name'] . ' ' . $resident['last_name']) ?></p>
        </div>"""

edit_replacement2 = """<div class="max-w-3xl mx-auto space-y-6">
    <?php $isProfilingSurvey = isset($_GET['profiling']) || (strpos($resident['medical_notes'] ?? '', 'Pending in-person clinical profiling') !== false); ?>
    <?php if ($isProfilingSurvey): ?>
        <div class="bg-amber-50 border border-amber-300 rounded-2xl p-4 text-xs shadow-xs text-amber-950">
            <div class="d-flex align-items-start gap-3">
                <div class="w-9 h-9 rounded-xl bg-amber-500 text-slate-950 font-bold d-flex align-items-center justify-content-center flex-shrink-0 fs-5">
                    <i class="fa-solid fa-clipboard-user"></i>
                </div>
                <div>
                    <h3 class="font-bold text-sm text-slate-900 mb-0.5">In-Person Clinical Health Profiling Survey</h3>
                    <p class="text-slate-700 mb-0 leading-relaxed">
                        Resident <strong><?= e($resident['first_name'] . ' ' . $resident['last_name']) ?></strong> registered online and is awaiting your official in-person clinical profiling in <strong><?= e($currentPurok) ?></strong>. Check all verified health categories (Maternal, Infant, Senior, PWD, Hypertension, Diabetes, Malnutrition) and record clinical notes below.
                    </p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="flex items-center justify-between">
        <div>
            <h1 class="font-heading text-2xl font-black text-slate-900 dark:text-white"><?= $isProfilingSurvey ? 'Conduct In-Person Health Profiling' : 'Edit Resident Record' ?></h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1"><?= e($resident['first_name'] . ' ' . $resident['last_name']) ?></p>
        </div>"""
replace_in_file(res_edit_path, edit_target2, edit_replacement2)

# 3. portal_resident.php - Add JS function before </body>
portal_path = r'd:\xampp\htdocs\BHWMS\portal_resident.php'
portal_target = """</body>
</html>"""

portal_replacement = """    <script>
    function updatePortalGpsLocation() {
        const btn = document.getElementById('btnPortalQuickGps');
        const alertBox = document.getElementById('portalGpsAlert');
        if (!navigator.geolocation) {
            alert('Geolocation is not supported by your browser.');
            return;
        }
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Detecting GPS...';
        
        navigator.geolocation.getCurrentPosition(
            function(pos) {
                const lat = pos.coords.latitude;
                const lon = pos.coords.longitude;
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Saving Location...';

                const fd = new FormData();
                fd.append('latitude', lat);
                fd.append('longitude', lon);
                fd.append('csrf_token', '<?= csrf_token() ?>');

                fetch('<?= base_url('map/save_user_location.php') ?>', {
                    method: 'POST',
                    body: fd
                })
                .then(r => r.json())
                .then(data => {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fa-solid fa-check me-1"></i> Location Saved!';
                    if (data.success) {
                        alertBox.className = 'text-[11px] text-emerald-800 mt-1 d-block fw-semibold';
                        alertBox.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i> Geolocation updated successfully: ' + lat.toFixed(5) + ', ' + lon.toFixed(5);
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        alertBox.className = 'text-[11px] text-danger mt-1 d-block fw-semibold';
                        alertBox.innerHTML = '<i class="fa-solid fa-triangle-exclamation me-1"></i> ' + data.message;
                    }
                })
                .catch(err => {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fa-solid fa-crosshairs me-1"></i> Detect & Save My Live GPS';
                    alert('Network error while saving location.');
                });
            },
            function(err) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-crosshairs me-1"></i> Detect & Save My Live GPS';
                alert('GPS Error: ' + err.message);
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
        );
    }
    </script>
</body>
</html>"""
replace_in_file(portal_path, portal_target, portal_replacement)

