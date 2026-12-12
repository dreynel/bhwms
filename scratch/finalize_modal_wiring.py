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
        print(f"FAILED to find target in {path}")
        return False

    with open(path, 'w', encoding='utf-8') as f:
        f.write(content)
    print(f"SUCCESS: Updated {path}")
    return True

# 1. households/index.php - Edit button modal trigger
hh_path = r'd:\xampp\htdocs\BHWMS\households\index.php'
hh_target = """                                        <a href="<?= base_url('households/edit.php?id=' . $hh['id']) ?>" class="btn btn-sm btn-outline-secondary py-1 px-2" title="Edit Household">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>"""

hh_replacement = """                                        <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2 js-edit-hh"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editHouseholdModal"
                                            data-id="<?= $hh['id'] ?>"
                                            data-number="<?= e($hh['household_number']) ?>"
                                            data-head="<?= e($hh['head_name']) ?>"
                                            data-purok="<?= e($hh['purok']) ?>"
                                            data-address="<?= e($hh['address_details'] ?? '') ?>"
                                            data-toilet="<?= e($hh['sanitary_toilet']) ?>"
                                            data-water="<?= e($hh['water_source']) ?>"
                                            data-income="<?= e($hh['income_bracket'] ?? '') ?>"
                                            data-lat="<?= e($hh['latitude'] ?? '') ?>"
                                            data-lng="<?= e($hh['longitude'] ?? '') ?>"
                                            title="Edit Household (Modal)">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>"""
replace_in_file(hh_path, hh_target, hh_replacement)

# 2. users/index.php - Edit button modal trigger
users_path = r'd:\xampp\htdocs\BHWMS\users\index.php'
users_target = """                                        <a href="<?= base_url('users/edit.php?id=' . $u['id']) ?>" class="btn btn-sm btn-outline-secondary py-1 px-2" title="Edit User">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>"""

users_replacement = """                                        <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2 js-edit-user-btn"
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
                                        </button>"""
replace_in_file(users_path, users_target, users_replacement)

# 3. inventory/index.php - Change data-bs-target to #addItemModal
inv_path = r'd:\xampp\htdocs\BHWMS\inventory\index.php'
inv_target = """data-bs-target="#createItemModal" """
inv_replacement = """data-bs-target="#addItemModal" """
replace_in_file(inv_path, inv_target, inv_replacement)

# Also check without trailing space
replace_in_file(inv_path, 'data-bs-target="#createItemModal"', 'data-bs-target="#addItemModal"')

# 4. services/index.php - Add View Details Modal & Button
services_path = r'd:\xampp\htdocs\BHWMS\services\index.php'

# Add Quick View button on card header
srv_btn_target = """                                <span class="badge border fw-bold text-uppercase px-2 py-1" style="<?= $statusBadgeStyle ?>">
                                    <?= ucfirst($srv['status']) ?>
                                </span>"""

srv_btn_replacement = """                                <div class="d-flex align-items-center gap-1.5">
                                    <button type="button" class="btn btn-xs btn-outline-primary py-0.5 px-2 text-[10px] fw-bold js-view-service-btn"
                                        data-bs-toggle="modal"
                                        data-bs-target="#viewServiceModal"
                                        data-id="<?= $srv['id'] ?>"
                                        data-title="<?= e($srv['title']) ?>"
                                        data-category="<?= e($srv['category']) ?>"
                                        data-date="<?= $formattedDate ?>"
                                        data-time="<?= $timeSlot ?>"
                                        data-venue="<?= e($srv['venue']) ?>"
                                        data-audience="<?= e($srv['target_audience']) ?>"
                                        data-requirements="<?= e($srv['requirements'] ?? 'None specified') ?>"
                                        data-slots="<?= e($srv['slots_available'] ?: 'Open Capacity') ?>"
                                        data-description="<?= e($srv['description'] ?? 'No additional guidelines recorded.') ?>"
                                        data-status="<?= ucfirst($srv['status']) ?>"
                                        title="View Announcement Details">
                                        <i class="fa-solid fa-eye me-1"></i> Details
                                    </button>
                                    <span class="badge border fw-bold text-uppercase px-2 py-1" style="<?= $statusBadgeStyle ?>">
                                        <?= ucfirst($srv['status']) ?>
                                    </span>
                                </div>"""
replace_in_file(services_path, srv_btn_target, srv_btn_replacement)

# Add #viewServiceModal before script in services/index.php
srv_modal_target = """<script>
document.addEventListener('DOMContentLoaded', function () {"""

srv_modal_replacement = """<!-- ========================================== -->
<!-- MODAL 3: VIEW SERVICE ANNOUNCEMENT DETAILS -->
<!-- ========================================== -->
<div class="modal fade" id="viewServiceModal" tabindex="-1" aria-labelledby="viewServiceModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-xl rounded-2xl overflow-hidden">
            <div class="modal-header bg-slate-900 text-white p-4">
                <div class="d-flex align-items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-teal-600 text-white d-flex align-items-center justify-content-center">
                        <i class="fa-solid fa-bullhorn"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold fs-6 mb-0" id="vsrv_title">Health Service Announcement</h5>
                        <span class="badge bg-teal-600 text-[10px]" id="vsrv_category">Category</span>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4 text-xs space-y-3">
                <div class="bg-light p-3 rounded-xl border space-y-1.5">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted"><i class="fa-regular fa-calendar text-emerald-700 me-1"></i> Date:</span>
                        <strong class="text-dark" id="vsrv_date">—</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted"><i class="fa-regular fa-clock text-blue-600 me-1"></i> Schedule:</span>
                        <span class="text-dark font-medium" id="vsrv_time">—</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted"><i class="fa-solid fa-building-circle-check text-amber-600 me-1"></i> Venue / Station:</span>
                        <strong class="text-dark text-end" id="vsrv_venue">—</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted"><i class="fa-solid fa-users text-indigo-600 me-1"></i> Intended Beneficiaries:</span>
                        <span class="text-dark font-semibold" id="vsrv_audience">—</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted"><i class="fa-solid fa-ticket text-teal-600 me-1"></i> Capacity / Slots:</span>
                        <span class="badge bg-secondary font-monospace" id="vsrv_slots">—</span>
                    </div>
                </div>

                <div class="p-3 bg-emerald-50 rounded-xl border border-emerald-200">
                    <span class="fw-bold text-emerald-950 text-[11px] d-block mb-1">
                        <i class="fa-solid fa-clipboard-list text-emerald-700 me-1"></i> What Residents Must Bring & Prepare:
                    </span>
                    <p class="mb-0 text-emerald-900 leading-relaxed font-medium" id="vsrv_requirements">—</p>
                </div>

                <div class="p-3 bg-slate-50 rounded-xl border">
                    <span class="fw-bold text-slate-800 text-[11px] d-block mb-1">
                        <i class="fa-solid fa-circle-info text-teal-700 me-1"></i> Guidelines & Service Description:
                    </span>
                    <p class="mb-0 text-slate-700 leading-relaxed" id="vsrv_description">—</p>
                </div>
            </div>

            <div class="modal-footer bg-light p-3 d-flex justify-content-between">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-sm btn-lgu js-modal-req-trigger" data-bs-toggle="modal" data-bs-target="#requestVisitModal">
                    <i class="fa-solid fa-hand-holding-medical me-1"></i> Request This Service
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const viewButtons = document.querySelectorAll('.js-view-service-btn');
    viewButtons.forEach(btn => {
        btn.onclick = function () {
            document.getElementById('vsrv_title').textContent = this.getAttribute('data-title');
            document.getElementById('vsrv_category').textContent = this.getAttribute('data-category');
            document.getElementById('vsrv_date').textContent = this.getAttribute('data-date');
            document.getElementById('vsrv_time').textContent = this.getAttribute('data-time');
            document.getElementById('vsrv_venue').textContent = this.getAttribute('data-venue');
            document.getElementById('vsrv_audience').textContent = this.getAttribute('data-audience');
            document.getElementById('vsrv_slots').textContent = this.getAttribute('data-slots');
            document.getElementById('vsrv_requirements').textContent = this.getAttribute('data-requirements');
            document.getElementById('vsrv_description').textContent = this.getAttribute('data-description');

            const srvId = this.getAttribute('data-id');
            const reqTrigger = document.querySelector('.js-modal-req-trigger');
            if (reqTrigger && srvId) {
                reqTrigger.onclick = function () {
                    const sel = document.getElementById('req_service_select');
                    if (sel) sel.value = srvId;
                };
            }
        };
    });"""
replace_in_file(services_path, srv_modal_target, srv_modal_replacement)

print("Final modal wiring complete.")

