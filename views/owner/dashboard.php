<?php require __DIR__ . '/_nav.php'; ?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= $e($t('owner.dash_title')) ?></h1>
        <p class="subtitle"><?= $e($t('owner.dash_subtitle', ['name' => (string) ($currentUser['full_name'] ?? '')])) ?></p>
    </div>
    <a class="btn btn-primary" href="<?= $e($url('/owner/venue_edit.php')) ?>"><?= $e($t('owner.add_venue')) ?></a>
</div>

<div class="grid grid-4 mb-3">
    <div class="stat-card">
        <div class="stat-label"><?= $e($t('owner.stat_venues')) ?></div>
        <div class="stat-value"><?= (int) $venueCounts['total'] ?></div>
        <div class="text-muted" style="font-size:0.84rem;">
            <?= $e($t('status.approved')) ?>: <?= (int) $venueCounts['approved'] ?> ·
            <?= $e($t('status.pending')) ?>: <?= (int) $venueCounts['pending'] ?> ·
            <?= $e($t('status.rejected')) ?>: <?= (int) $venueCounts['rejected'] ?>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-label"><?= $e($t('owner.stat_new_requests')) ?></div>
        <div class="stat-value"><?= (int) $bookingCounts['pending'] ?></div>
        <div class="text-muted" style="font-size:0.84rem;"><a href="<?= $e($url('/owner/bookings.php?status=pending')) ?>"><?= $e($t('owner.stat_open')) ?> →</a></div>
    </div>
    <div class="stat-card">
        <div class="stat-label"><?= $e($t('owner.stat_confirmed')) ?></div>
        <div class="stat-value"><?= (int) $bookingCounts['confirmed'] ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label"><?= $e($t('owner.stat_completed')) ?></div>
        <div class="stat-value"><?= (int) $bookingCounts['completed'] ?></div>
        <div class="text-muted" style="font-size:0.84rem;"><?= $e($t('owner.stat_total')) ?>: <?= (int) $bookingCounts['total'] ?></div>
    </div>
</div>

<?php if (empty($venues)): ?>
    <div class="card">
        <h2 class="card-title"><?= $e($t('owner.empty_title')) ?></h2>
        <p class="text-muted"><?= $e($t('owner.empty_text')) ?></p>
        <a class="btn btn-primary" href="<?= $e($url('/owner/venue_edit.php')) ?>"><?= $e($t('owner.add_venue')) ?></a>
    </div>
<?php else: ?>
    <div class="grid grid-2">
        <section class="card">
            <div class="page-header mb-2">
                <h2 class="card-title" style="margin:0;"><?= $e($t('owner.dash_pending')) ?></h2>
                <a href="<?= $e($url('/owner/bookings.php?status=pending')) ?>"><?= $e($t('common.all')) ?> →</a>
            </div>
            <?php if (empty($pendingBookings)): ?>
                <p class="text-muted"><?= $e($t('owner.dash_pending_empty')) ?></p>
            <?php else: ?>
                <ul class="owner-list">
                    <?php foreach ($pendingBookings as $b): ?>
                        <li>
                            <strong>#<?= (int) $b['id'] ?> · <?= $e($localized($b, 'venue_name')) ?></strong><br>
                            <span class="text-muted"><?= $e(substr((string) $b['event_date'], 0, 16)) ?> · <?= (int) $b['guests_count'] ?> <?= $e($t('common.guests_short')) ?> · <?= $e($b['client_name'] ?? '') ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <section class="card">
            <div class="page-header mb-2">
                <h2 class="card-title" style="margin:0;"><?= $e($t('owner.dash_upcoming')) ?></h2>
                <a href="<?= $e($url('/owner/bookings.php?status=confirmed')) ?>"><?= $e($t('common.all')) ?> →</a>
            </div>
            <?php if (empty($upcomingBookings)): ?>
                <p class="text-muted"><?= $e($t('owner.dash_upcoming_empty')) ?></p>
            <?php else: ?>
                <ul class="owner-list">
                    <?php foreach ($upcomingBookings as $b): ?>
                        <li>
                            <strong><?= $e(substr((string) $b['event_date'], 0, 16)) ?> · <?= $e($localized($b, 'venue_name')) ?></strong><br>
                            <span class="text-muted"><?= (int) $b['guests_count'] ?> <?= $e($t('common.guests_short')) ?> · <?= $e($b['client_name'] ?? '') ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>
<?php endif; ?>