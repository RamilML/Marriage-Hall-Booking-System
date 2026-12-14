<div class="page-header">
    <div>
        <h1 class="page-title"><?= $e($t('cabinet.title')) ?></h1>
        <p class="subtitle"><?= $e($t('cabinet.greeting', ['name' => (string) ($user['full_name'] ?? ''), 'email' => (string) ($user['email'] ?? '')])) ?></p>
    </div>
    <div class="row-actions">
        <a class="btn btn-primary" href="<?= $e($url('/booking/my_bookings.php')) ?>"><?= $e($t('nav.bookings')) ?></a>
        <a class="btn btn-secondary" href="<?= $e($url('/client/notifications.php')) ?>"><?= $e($t('nav.notifications')) ?></a>
        <a class="btn btn-secondary" href="<?= $e($url('/client/settings.php')) ?>"><?= $e($t('cabinet.settings_btn')) ?></a>
    </div>
</div>

<?php $verifyRedirect = '/client/profile.php'; require __DIR__ . '/_verify_banner.php'; ?>

<div class="grid grid-4 mb-3">
    <div class="stat-card">
        <div class="stat-label"><?= $e($t('cabinet.total_bookings')) ?></div>
        <div class="stat-value"><?= (int) ($bookingCounts['total'] ?? 0) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label"><?= $e($t('cabinet.active_bookings')) ?></div>
        <div class="stat-value"><?= (int) (($bookingCounts['pending'] ?? 0) + ($bookingCounts['confirmed'] ?? 0)) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label"><?= $e($t('cabinet.completed_bookings')) ?></div>
        <div class="stat-value"><?= (int) ($bookingCounts['completed'] ?? 0) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label"><?= $e($t('cabinet.cancelled_bookings')) ?></div>
        <div class="stat-value"><?= (int) ($bookingCounts['cancelled'] ?? 0) ?></div>
    </div>
</div>

<div class="grid grid-2">
    <section class="card">
        <div class="page-header mb-2">
            <h2 class="card-title" style="margin:0;"><?= $e($t('cabinet.recent_bookings')) ?></h2>
            <a href="<?= $e($url('/booking/my_bookings.php')) ?>"><?= $e($t('cabinet.all_bookings')) ?></a>
        </div>
        <?php if (empty($recentBookings)): ?>
            <p class="text-muted"><?= $e($t('cabinet.no_bookings')) ?></p>
        <?php else: ?>
            <div class="stack-sm">
                <?php foreach ($recentBookings as $b): ?>
                    <?php $st = (string) ($b['status'] ?? 'pending'); ?>
                    <div class="row-actions" style="justify-content: space-between; border-bottom: 1px solid var(--border); padding-bottom: 8px;">
                        <div>
                            <a href="<?= $e($url('/booking/my_bookings.php?id=' . (int) $b['id'])) ?>"><strong>#<?= (int) $b['id'] ?> — <?= $e($localized($b, 'venue_name')) ?></strong></a>
                            <div class="text-muted" style="font-size:0.86rem;"><?= $e($b['hall_name'] ?? '') ?> • <?= $e($b['event_date'] ?? '') ?></div>
                        </div>
                        <span class="badge badge-<?= $e($st) ?>"><?= $e($t('status.' . $st)) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="page-header mb-2">
            <h2 class="card-title" style="margin:0;"><?= $e($t('cabinet.recent_notifications')) ?></h2>
            <a href="<?= $e($url('/client/notifications.php')) ?>"><?= $e($t('cabinet.all_notifications')) ?></a>
        </div>
        <?php if (empty($recentNotifications)): ?>
            <p class="text-muted"><?= $e($t('cabinet.no_notifications')) ?></p>
        <?php else: ?>
            <div class="stack-sm">
                <?php foreach ($recentNotifications as $n): ?>
                    <div style="border-bottom: 1px solid var(--border); padding-bottom: 8px;">
                        <strong><?= $e($n['title'] ?? '') ?></strong>
                        <?php if ((int) ($n['is_read'] ?? 0) === 0): ?>
                            <span class="badge badge-pending"><?= $e($t('notif.badge_new')) ?></span>
                        <?php endif; ?>
                        <div class="text-muted" style="font-size:0.86rem;"><?= $e($n['created_at'] ?? '') ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
