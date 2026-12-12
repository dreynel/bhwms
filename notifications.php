<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

define('PAGE_TITLE', 'System Notifications & Alerts');
define('ACTIVE_NAV', 'notifications');

$pdo = get_db_connection();
$currentUser = current_user();
$userId = (int)$currentUser['id'];
$role = $currentUser['role'];

// Handle Mark As Read
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('danger', 'Security token expired. Please try again.');
        redirect('notifications.php');
    }

    $action = trim($_POST['action'] ?? '');
    if ($action === 'mark_all_read') {
        $stmt = $pdo->prepare("
            UPDATE notifications 
            SET is_read = 1 
            WHERE is_read = 0 AND (user_id = :uid OR target_role = :role OR target_role = 'all')
        ");
        $stmt->execute(['uid' => $userId, 'role' => $role]);
        set_flash('success', 'All notifications marked as read.');
        redirect('notifications.php');
    }

    if ($action === 'mark_single') {
        $notifId = (int)($_POST['notification_id'] ?? 0);
        if ($notifId > 0) {
            $stmt = $pdo->prepare("
                UPDATE notifications 
                SET is_read = 1 
                WHERE id = :id AND (user_id = :uid OR target_role = :role OR target_role = 'all')
            ");
            $stmt->execute(['id' => $notifId, 'uid' => $userId, 'role' => $role]);
            set_flash('success', 'Notification marked as read.');
        }
        redirect('notifications.php');
    }
}

// Fetch user notifications (scoped to individual user or broadcast target_role)
$stmt = $pdo->prepare("
    SELECT * FROM notifications 
    WHERE (user_id = :uid OR target_role = :role OR target_role = 'all')
    ORDER BY created_at DESC 
    LIMIT 100
");
$stmt->execute(['uid' => $userId, 'role' => $role]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

$unreadCount = get_unread_notifications_count($userId);

// Notification Type Display Config
$typeMeta = [
    'announcement' => [
        'icon' => 'fa-bullhorn',
        'badge' => 'Announcement',
        'badge_class' => 'bg-emerald-50 text-emerald-800 border border-emerald-200',
        'icon_class' => 'text-emerald-700 bg-emerald-50 border border-emerald-200'
    ],
    'schedule_change' => [
        'icon' => 'fa-calendar-days',
        'badge' => 'Schedule Change',
        'badge_class' => 'bg-amber-50 text-amber-800 border border-amber-200',
        'icon_class' => 'text-amber-700 bg-amber-50 border border-amber-200'
    ],
    'cancellation' => [
        'icon' => 'fa-circle-xmark',
        'badge' => 'Cancellation',
        'badge_class' => 'bg-rose-50 text-rose-800 border border-rose-200',
        'icon_class' => 'text-rose-700 bg-rose-50 border border-rose-200'
    ],
    'appointment' => [
        'icon' => 'fa-calendar-check',
        'badge' => 'Appointment',
        'badge_class' => 'bg-blue-50 text-blue-800 border border-blue-200',
        'icon_class' => 'text-blue-700 bg-blue-50 border border-blue-200'
    ],
    'reminder' => [
        'icon' => 'fa-bell',
        'badge' => 'Reminder',
        'badge_class' => 'bg-amber-50 text-amber-800 border border-amber-200',
        'icon_class' => 'text-amber-700 bg-amber-50 border border-amber-200'
    ],
    'task' => [
        'icon' => 'fa-clipboard-check',
        'badge' => 'Assigned Task',
        'badge_class' => 'bg-indigo-50 text-indigo-800 border border-indigo-200',
        'icon_class' => 'text-indigo-700 bg-indigo-50 border border-indigo-200'
    ],
    'general' => [
        'icon' => 'fa-info-circle',
        'badge' => 'System Notice',
        'badge_class' => 'bg-slate-100 text-slate-700 border border-slate-200',
        'icon_class' => 'text-slate-600 bg-slate-50 border border-slate-200'
    ],
];

include __DIR__ . '/includes/header.php';
?>

<div class="max-w-4xl mx-auto space-y-4">
    <!-- Header Banner -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 text-xs font-semibold text-emerald-700 uppercase tracking-wide mb-1">
                <i class="fa-solid fa-bell text-emerald-600"></i>
                <span>Activity Stream &bull; Notifications</span>
            </div>
            <h1 class="h4 font-bold text-slate-900 mb-0">Notifications & System Alerts</h1>
            <p class="text-xs text-slate-500 mb-0 mt-1">
                Real-time updates on clinical tasks, inventory alerts, scheduled programs, and resident consultations.
            </p>
        </div>

        <?php if ($unreadCount > 0): ?>
            <form method="POST" action="<?= base_url('notifications.php') ?>" class="m-0">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="mark_all_read">
                <button type="submit" class="btn btn-sm btn-outline-primary shadow-xs d-flex align-items-center gap-1.5 font-medium">
                    <i class="fa-solid fa-check-double"></i>
                    <span>Mark All as Read (<?= $unreadCount ?>)</span>
                </button>
            </form>
        <?php endif; ?>
    </div>

    <!-- Notification List -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden divide-y divide-slate-100">
        <?php if (empty($notifications)): ?>
            <div class="p-10 text-center text-slate-400">
                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                    <i class="fa-regular fa-bell-slash text-xl"></i>
                </div>
                <h6 class="text-sm font-semibold text-slate-700 mb-1">No Notifications Yet</h6>
                <p class="text-xs text-slate-500 mb-0">You're all caught up! New tasks, notices, and activity alerts will appear here.</p>
            </div>
        <?php else: ?>
            <?php foreach ($notifications as $n): 
                $meta = $typeMeta[$n['type']] ?? $typeMeta['general'];
                $isUnread = !$n['is_read'];
            ?>
                <div class="p-4 flex items-start justify-between gap-3 transition-colors <?= $isUnread ? 'bg-emerald-50/20' : 'bg-white hover:bg-slate-50/50' ?>">
                    <div class="flex items-start space-x-3.5 flex-1 min-w-0">
                        <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 text-sm shadow-2xs <?= $meta['icon_class'] ?>">
                            <i class="fa-solid <?= $meta['icon'] ?>"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center flex-wrap gap-2 mb-1">
                                <h6 class="text-xs font-bold text-slate-900 mb-0 leading-snug"><?= e($n['title']) ?></h6>
                                <span class="badge text-[10px] px-2 py-0.5 rounded-full font-medium <?= $meta['badge_class'] ?>">
                                    <?= $meta['badge'] ?>
                                </span>
                                <?php if ($isUnread): ?>
                                    <span class="badge bg-emerald-600 text-white text-[9px] uppercase px-1.5 py-0.5 rounded font-bold">New</span>
                                <?php endif; ?>
                            </div>
                            <p class="text-xs text-slate-600 mb-2 leading-relaxed break-words"><?= e($n['message']) ?></p>
                            
                            <div class="flex items-center flex-wrap gap-3 text-[11px] text-slate-400 font-mono">
                                <span>
                                    <i class="fa-regular fa-clock me-1 text-slate-400"></i><?= date('M d, Y &bull; h:i A', strtotime($n['created_at'])) ?>
                                </span>
                                <?php if (!empty($n['link_url'])): ?>
                                    <a href="<?= base_url($n['link_url']) ?>" class="text-emerald-700 hover:text-emerald-900 font-sans font-semibold inline-flex items-center gap-1 text-decoration-none">
                                        <span>View Details</span>
                                        <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <?php if ($isUnread): ?>
                        <form method="POST" action="<?= base_url('notifications.php') ?>" class="flex-shrink-0 m-0">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="mark_single">
                            <input type="hidden" name="notification_id" value="<?= (int)$n['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-light border border-slate-200 text-[11px] py-1 px-2.5 text-slate-600 hover:text-emerald-700 hover:bg-emerald-50 shadow-2xs" title="Mark as read">
                                <i class="fa-solid fa-check me-1"></i>Mark Read
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
