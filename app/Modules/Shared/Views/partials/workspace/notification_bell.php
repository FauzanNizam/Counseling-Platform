<?php
use Modules\Shared\Models\NotificationModel;

$notificationUserId = (int) session()->get('user_id');
$notificationUnread = (new NotificationModel())->unreadCount($notificationUserId);
?>
<a class="notification-bell" href="<?= site_url('notifications') ?>" aria-label="Notifikasi, <?= $notificationUnread ?> belum dibaca" title="Notifikasi">
    <i class="bi bi-bell" aria-hidden="true"></i>
    <?php if ($notificationUnread > 0): ?>
        <span class="notification-badge"><?= $notificationUnread > 99 ? '99+' : $notificationUnread ?></span>
    <?php endif; ?>
</a>
<style>
    .notification-bell{position:relative;display:grid;place-items:center;width:40px;height:40px;border:1px solid #eeeaf3;border-radius:12px;color:#4c1d95;background:#fff}
    .notification-bell:hover{background:#f5f0ff}
    .notification-bell .bi{font-size:19px}
    .notification-badge{position:absolute;top:-5px;right:-5px;min-width:18px;height:18px;padding:0 4px;display:grid;place-items:center;border-radius:999px;background:#dc2626;color:#fff;font-size:10px;font-weight:700}
</style>
