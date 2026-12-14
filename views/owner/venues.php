<?php require __DIR__ . '/_nav.php'; ?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= $e($t('owner.venues_title')) ?></h1>
        <p class="subtitle"><?= $e($t('owner.venues_subtitle')) ?></p>
    </div>
    <a class="btn btn-primary" href="<?= $e($url('/owner/venue_edit.php')) ?>"><?= $e($t('owner.add_venue')) ?></a>
</div>

<?php if (empty($venues)): ?>
    <div class="card">
        <h2 class="card-title"><?= $e($t('owner.empty_title')) ?></h2>
        <p class="text-muted"><?= $e($t('owner.empty_text')) ?></p>
        <a class="btn btn-primary" href="<?= $e($url('/owner/venue_edit.php')) ?>"><?= $e($t('owner.add_venue')) ?></a>
    </div>
<?php else: ?>
    <div class="stack-md">
        <?php foreach ($venues as $v): ?>
            <?php
            $vid = (int) $v['id'];
            $st = (string) ($v['status'] ?? 'pending');
            ?>
            <article class="card owner-venue">
                <div class="owner-venue-thumb">
                    <?php if (!empty($v['main_photo'])): ?>
                        <img src="<?= $e($url('/' . ltrim((string) $v['main_photo'], '/'))) ?>" alt="<?= $e($localized($v, 'name')) ?>">
                    <?php else: ?>
                        <span class="owner-venue-nophoto"><?= $e($t('owner.no_photo')) ?></span>
                    <?php endif; ?>
                </div>

                <div class="owner-venue-body">
                    <div class="page-header mb-2">
                        <div>
                            <h2 class="card-title" style="margin:0;">#<?= $vid ?> — <?= $e($localized($v, 'name')) ?></h2>
                            <div class="text-muted" style="font-size:0.9rem;">
                                <?= $e($v['city'] ?? '') ?><?= !empty($v['district']) ? ', ' . $e($v['district']) : '' ?>, <?= $e($v['address'] ?? '') ?>
                            </div>
                        </div>
                        <span class="badge badge-<?= $e($st) ?>"><?= $e($t('status.' . $st)) ?></span>
                    </div>

                    <p class="text-muted" style="font-size:0.9rem;">
                        <?= $e($t('home.capacity')) ?>: <?= (int) $v['capacity_min'] ?>–<?= (int) $v['capacity_max'] ?> ·
                        <?= $e($t('booking.price_line', ['price' => number_format((float) $v['price_per_person'], 0, '.', ' ')])) ?> ·
                        <?= $e($t('owner.deposit')) ?>: <?= number_format((float) ($v['deposit_amount'] ?? 0), 0, '.', ' ') ?> <?= $e($t('common.currency')) ?> ·
                        <?= $e($t('owner.photos_count', ['count' => (int) $v['photos_count']])) ?>
                    </p>

                    <?php if ($st === 'pending'): ?>
                        <div class="alert alert-info mb-2"><?= $e($t('owner.hint_pending')) ?></div>
                    <?php elseif ($st === 'rejected'): ?>
                        <div class="alert alert-error mb-2">
                            <strong><?= $e($t('owner.rejected_reason')) ?>:</strong> <?= $e($v['rejection_reason'] ?? '—') ?><br>
                            <?= $e($t('owner.hint_rejected')) ?>
                        </div>
                    <?php endif; ?>

                    <div class="row-actions">
                        <a class="btn btn-primary btn-sm" href="<?= $e($url('/owner/venue_edit.php?id=' . $vid)) ?>"><?= $e($t('owner.btn_edit')) ?></a>
                        <a class="btn btn-secondary btn-sm" href="<?= $e($url('/owner/photos.php?venue_id=' . $vid)) ?>"><?= $e($t('owner.btn_photos')) ?></a>
                        <a class="btn btn-secondary btn-sm" href="<?= $e($url('/owner/calendar.php?venue_id=' . $vid)) ?>"><?= $e($t('owner.btn_calendar')) ?></a>
                        <a class="btn btn-secondary btn-sm" href="<?= $e($url('/owner/bookings.php?venue_id=' . $vid)) ?>">
                            <?= $e($t('owner.btn_requests')) ?><?= (int) $v['pending_count'] > 0 ? ' (' . (int) $v['pending_count'] . ')' : '' ?>
                        </a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>