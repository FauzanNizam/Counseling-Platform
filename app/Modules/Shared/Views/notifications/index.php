<?php
$notificationLayout = match (session()->get('user_role')) {
    'admin' => 'admin',
    'psychologist' => 'psychologist',
    default => 'client',
};
?>
<?= $this->extend("Modules\\Shared\\Views\\layouts\\" . $notificationLayout) ?>
<?= $this->section('content') ?>

<style>
    .notifications-page{max-width:920px;margin:0 auto;color:#292436}
    .notifications-heading{display:flex;justify-content:space-between;align-items:center;gap:16px;margin-bottom:22px}
    .notifications-heading h1{font-size:26px;color:#3b1678;margin:0 0 6px}
    .notifications-heading p{color:#817b8d;margin:0}
    .notifications-list{display:grid;gap:12px}
    .notification-card{display:flex;justify-content:space-between;align-items:center;gap:20px;padding:18px 20px;border:1px solid #eeeaf3;border-radius:14px;background:#fff}
    .notification-card.unread{border-left:4px solid #6d28d9;background:#fcfaff}
    .notification-card h2{font-size:16px;margin:0 0 6px}
    .notification-status{display:inline-block;margin:0 0 7px;padding:3px 8px;border-radius:999px;background:#ede9fe;color:#5b21b6;font-size:11px;font-weight:700}
    .notification-card:not(.unread) .notification-status{background:#f1f5f9;color:#64748b}
    .notification-card p{margin:0 0 8px;color:#5d5868;line-height:1.5}
    .notification-card time{color:#817b8d;font-size:12px}
    .notification-actions{display:flex;align-items:center;gap:10px;flex-shrink:0}
    .notification-actions a{border:0;border-radius:8px;padding:9px 12px;background:#f1eaff;color:#5420a3;font-weight:600;cursor:pointer}
    .notification-actions a:hover{background:#e7d8ff}
    .notifications-empty{padding:44px 20px;text-align:center;background:#fff;border:1px solid #eeeaf3;border-radius:14px;color:#817b8d}
    .notifications-success{padding:12px 16px;margin-bottom:16px;background:#ecfdf3;border:1px solid #bbf7d0;border-radius:10px;color:#166534}
    @media(max-width:600px){.notifications-heading{align-items:flex-start}.notification-card{align-items:flex-start;flex-direction:column}.notification-actions{width:100%}}
</style>

<div class="notifications-page">
    <div class="notifications-heading">
        <div>
            <h1>Notifikasi</h1>
            <p><?= (int) $unreadCount ?> belum dibaca</p>
        </div>
    </div>

    <?php if ($message = session()->getFlashdata('success')): ?>
        <div class="notifications-success" role="status"><?= esc($message) ?></div>
    <?php endif; ?>

    <?php if (empty($notifications)): ?>
        <div class="notifications-empty">Belum ada notifikasi.</div>
    <?php else: ?>
        <div class="notifications-list">
            <?php foreach ($notifications as $notification): ?>
                <article class="notification-card <?= empty($notification['read_at']) ? 'unread' : '' ?>">
                    <div>
                        <?php if (empty($notification['read_at'])): ?>
                            <span class="notification-status">Belum dibaca</span>
                        <?php else: ?>
                            <span class="notification-status">Sudah dibaca</span>
                        <?php endif; ?>
                        <h2><?= esc($notification['title']) ?></h2>
                        <p><?= esc($notification['message']) ?></p>
                        <time datetime="<?= esc($notification['created_at'], 'attr') ?>"><?= esc($notification['created_at']) ?></time>
                    </div>
                    <div class="notification-actions">
                        <a href="<?= site_url('notifications/' . (int) $notification['id_notification'] . '/open') ?>">Lihat</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
