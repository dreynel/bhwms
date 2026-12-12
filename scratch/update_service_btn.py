import os

path = r'd:\xampp\htdocs\BHWMS\services\index.php'
with open(path, 'r', encoding='utf-8') as f:
    c = f.read()

old_badge = """                            <span class="badge <?= $badgeBg ?> text-white font-semibold" style="font-size: 0.68rem;">
                                <?= $badgeText ?>
                            </span>"""

new_badge = """                            <div class="d-flex align-items-center gap-1.5">
                                <button type="button" class="btn btn-xs btn-outline-light text-white py-0.5 px-2 text-[10px] fw-bold js-view-service-btn border-white/40 shadow-2xs"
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
                                    data-status="<?= $badgeText ?>"
                                    title="View Announcement Details">
                                    <i class="fa-solid fa-eye me-1"></i> Details
                                </button>
                                <span class="badge <?= $badgeBg ?> text-white font-semibold" style="font-size: 0.68rem;">
                                    <?= $badgeText ?>
                                </span>
                            </div>"""

if old_badge in c:
    c = c.replace(old_badge, new_badge)
elif old_badge.replace('\r\n', '\n') in c.replace('\r\n', '\n'):
    c = c.replace('\r\n', '\n').replace(old_badge.replace('\r\n', '\n'), new_badge.replace('\r\n', '\n'))

with open(path, 'w', encoding='utf-8') as f:
    f.write(c)

print("Updated service details modal trigger button.")

