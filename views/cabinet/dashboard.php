<div class="page-header">
    <div>
        <h1 class="page-title"><?= $e($t('cabinet.title')) ?></h1>
        <p class="subtitle"><?= $e($t('cabinet.greeting', ['name' => (string) ($user['full_name'] ?? ''), 'email' => (string) ($user['email'] ?? '')])) ?></p>
    </div>
    <div class="row-actions">
        <a class="btn btn-primary" href="<?= $e($url('/booking/my_bookings.php')) ?>"><?= $e($t('nav.bookings')) ?></a>
        <a class="btn btn-secondary" href="<?= $e($url('/client/notifications.php')) ?>"><?= $e($t('nav.notifications')) ?></a>
    </div>
</div>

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

<div class="grid grid-2 mb-3">
    <section class="card">
        <h2 class="card-title"><?= $e($t('cabinet.edit_profile')) ?></h2>
        <form method="post" action="<?= $e($url('/client/profile.php')) ?>">
            <?= $csrfField ?>
            <input type="hidden" name="action" value="profile">

            <div class="form-group">
                <label class="form-label" for="prof_name"><?= $e($t('auth.full_name')) ?></label>
                <input class="form-control" type="text" id="prof_name" name="full_name" value="<?= $e($oldVal('full_name', (string) ($user['full_name'] ?? ''))) ?>" required>
                <?php if ($err = $fieldError('full_name')): ?>
                    <div class="form-error"><?= $e($err) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="prof_email"><?= $e($t('auth.email')) ?></label>
                <input class="form-control" type="email" id="prof_email" name="email" value="<?= $e($oldVal('email', (string) ($user['email'] ?? ''))) ?>" required>
                <?php if ($err = $fieldError('email')): ?>
                    <div class="form-error"><?= $e($err) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="prof_phone"><?= $e($t('auth.phone')) ?></label>
                <input class="form-control" type="tel" id="prof_phone" name="phone" value="<?= $e($oldVal('phone', (string) ($user['phone'] ?? ''))) ?>">
                <?php if ($err = $fieldError('phone')): ?>
                    <div class="form-error"><?= $e($err) ?></div>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-primary"><?= $e($t('cabinet.save_profile')) ?></button>
        </form>
    </section>

    <section class="card">
        <h2 class="card-title"><?= $e($t('cabinet.change_password')) ?></h2>
        <form method="post" action="<?= $e($url('/client/profile.php')) ?>">
            <?= $csrfField ?>
            <input type="hidden" name="action" value="password">

            <div class="form-group">
                <label class="form-label" for="cur_pass"><?= $e($t('cabinet.current_password')) ?></label>
                <input class="form-control" type="password" id="cur_pass" name="current_password" required>
                <?php if ($err = $fieldError('current_password')): ?>
                    <div class="form-error"><?= $e($err) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="new_pass"><?= $e($t('cabinet.new_password')) ?></label>
                <input class="form-control" type="password" id="new_pass" name="new_password" required minlength="8">
                <?php if ($err = $fieldError('new_password')): ?>
                    <div class="form-error"><?= $e($err) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="conf_pass"><?= $e($t('cabinet.confirm_new_password')) ?></label>
                <input class="form-control" type="password" id="conf_pass" name="new_password_confirmation" required minlength="8">
                <?php if ($err = $fieldError('new_password_confirmation')): ?>
                    <div class="form-error"><?= $e($err) ?></div>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-secondary"><?= $e($t('cabinet.update_password')) ?></button>
        </form>
    </section>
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
